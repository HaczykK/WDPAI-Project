<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Repozytorium audytu nieudanych prób logowania oraz mechanizmu rate limitingu (HTTP 429).
 * Nigdy nie zapisuje haseł — wyłącznie identyfikator logowania, IP, User-Agent, powód i czas.
 */
final class LoginAttemptRepository
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MINUTES = 15;

    public const REASON_INVALID_CREDENTIALS = 'invalid_credentials';
    public const REASON_ACCOUNT_BANNED = 'account_banned';
    public const REASON_RATE_LIMITED = 'rate_limited';

    public function __construct(
        private PDO $connection,
    ) {
    }

    public function recordFailure(
        string $loginIdentifier,
        string $ipAddress,
        string $reason,
        ?string $userAgent = null,
    ): void {
        $normalizedLogin = mb_substr(mb_strtolower(trim($loginIdentifier)), 0, 255);
        $normalizedIp = mb_substr(trim($ipAddress), 0, 45);
        if ($normalizedIp === '') {
            $normalizedIp = '0.0.0.0';
        }

        $normalizedAgent = $userAgent !== null && trim($userAgent) !== ''
            ? mb_substr(trim($userAgent), 0, 255)
            : null;

        $statement = $this->connection->prepare(
            'INSERT INTO login_attempts (
                login_identifier,
                ip_address,
                user_agent,
                reason
            ) VALUES (
                :login_identifier,
                :ip_address,
                :user_agent,
                :reason
            )',
        );

        $statement->bindValue(':login_identifier', $normalizedLogin, PDO::PARAM_STR);
        $statement->bindValue(':ip_address', $normalizedIp, PDO::PARAM_STR);
        $statement->bindValue(':user_agent', $normalizedAgent, $normalizedAgent === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':reason', $reason, PDO::PARAM_STR);
        $statement->execute();
    }

    /**
     * Zlicza aktywne nieudane próby logowania (w oknie czasowym) dla danego IP lub loginu.
     */
    public function countRecentFailures(
        string $loginIdentifier,
        string $ipAddress,
        int $windowMinutes = self::WINDOW_MINUTES,
    ): int {
        $normalizedLogin = mb_strtolower(trim($loginIdentifier));
        $normalizedIp = trim($ipAddress) !== '' ? trim($ipAddress) : '0.0.0.0';

        $statement = $this->connection->prepare(
            "SELECT COUNT(*)
             FROM login_attempts
             WHERE cleared_at IS NULL
               AND reason IN ('invalid_credentials', 'account_banned')
               AND attempted_at >= (CURRENT_TIMESTAMP - (:window_minutes * INTERVAL '1 minute'))
               AND (
                   ip_address = :ip_address
                   OR (:login_identifier <> '' AND LOWER(login_identifier) = :login_match)
               )",
        );

        $statement->bindValue(':window_minutes', max(1, $windowMinutes), PDO::PARAM_INT);
        $statement->bindValue(':ip_address', $normalizedIp, PDO::PARAM_STR);
        $statement->bindValue(':login_identifier', $normalizedLogin, PDO::PARAM_STR);
        $statement->bindValue(':login_match', $normalizedLogin, PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * Wyznacza przybliżony czas (w sekundach) pozostały do wygaśnięcia blokady czasowej.
     */
    public function secondsUntilUnlock(
        string $loginIdentifier,
        string $ipAddress,
        int $windowMinutes = self::WINDOW_MINUTES,
    ): int {
        $normalizedLogin = mb_strtolower(trim($loginIdentifier));
        $normalizedIp = trim($ipAddress) !== '' ? trim($ipAddress) : '0.0.0.0';
        $safeWindow = max(1, $windowMinutes);

        $statement = $this->connection->prepare(
            "SELECT GREATEST(
                 0,
                 CEIL(EXTRACT(EPOCH FROM (
                     (MIN(attempted_at) + (:window_minutes_add * INTERVAL '1 minute')) - CURRENT_TIMESTAMP
                 )))
             )::INTEGER AS seconds_left
             FROM (
                 SELECT attempted_at
                 FROM login_attempts
                 WHERE cleared_at IS NULL
                   AND reason IN ('invalid_credentials', 'account_banned')
                   AND attempted_at >= (CURRENT_TIMESTAMP - (:window_minutes_filter * INTERVAL '1 minute'))
                   AND (
                       ip_address = :ip_address
                       OR (:login_identifier <> '' AND LOWER(login_identifier) = :login_match)
                   )
                 ORDER BY attempted_at DESC
                 LIMIT :max_attempts
             ) AS recent_failures",
        );

        $statement->bindValue(':window_minutes_add', $safeWindow, PDO::PARAM_INT);
        $statement->bindValue(':window_minutes_filter', $safeWindow, PDO::PARAM_INT);
        $statement->bindValue(':ip_address', $normalizedIp, PDO::PARAM_STR);
        $statement->bindValue(':login_identifier', $normalizedLogin, PDO::PARAM_STR);
        $statement->bindValue(':login_match', $normalizedLogin, PDO::PARAM_STR);
        $statement->bindValue(':max_attempts', self::MAX_ATTEMPTS, PDO::PARAM_INT);
        $statement->execute();

        $seconds = $statement->fetchColumn();

        return is_numeric($seconds) ? max(1, (int) $seconds) : $safeWindow * 60;
    }

    /**
     * Resetuje okno limitu po udanym logowaniu, zachowując wpisy historyczne dla audytu.
     */
    public function clearActiveWindow(string $loginIdentifier, string $ipAddress): void
    {
        $normalizedLogin = mb_strtolower(trim($loginIdentifier));
        $normalizedIp = trim($ipAddress) !== '' ? trim($ipAddress) : '0.0.0.0';

        $statement = $this->connection->prepare(
            "UPDATE login_attempts
             SET cleared_at = CURRENT_TIMESTAMP
             WHERE cleared_at IS NULL
               AND (
                   ip_address = :ip_address
                   OR (:login_identifier <> '' AND LOWER(login_identifier) = :login_match)
               )",
        );

        $statement->bindValue(':ip_address', $normalizedIp, PDO::PARAM_STR);
        $statement->bindValue(':login_identifier', $normalizedLogin, PDO::PARAM_STR);
        $statement->bindValue(':login_match', $normalizedLogin, PDO::PARAM_STR);
        $statement->execute();
    }

    public function deleteOlderThanDays(int $days = 30): int
    {
        $statement = $this->connection->prepare(
            "DELETE FROM login_attempts
             WHERE attempted_at < (CURRENT_TIMESTAMP - (:days * INTERVAL '1 day'))",
        );
        $statement->bindValue(':days', max(1, $days), PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}
