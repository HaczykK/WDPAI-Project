<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Repozytorium jednorazowych 6-cyfrowych kodów 2FA wysyłanych na adres e-mail.
 * Kody są zapisywane wyłącznie w postaci hasha (password_hash), wygasają po 10 minutach
 * i posiadają twardy limit prób weryfikacji.
 */
final class TwoFactorCodeRepository
{
    public const CODE_TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    public const RESULT_VALID = 'valid';
    public const RESULT_INVALID = 'invalid';
    public const RESULT_EXPIRED_OR_MISSING = 'expired';
    public const RESULT_TOO_MANY_ATTEMPTS = 'too_many_attempts';

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * Unieważnia poprzednie kody 2FA użytkownika i generuje nowy 6-cyfrowy kod.
     * Zwraca jawny kod (np. "048291") wyłącznie na potrzeby wysyłki e-mailem.
     */
    public function createCode(int $userId, int $ttlMinutes = self::CODE_TTL_MINUTES): string
    {
        $this->invalidateAllForUser($userId);

        $rawCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codeHash = password_hash($rawCode, PASSWORD_DEFAULT);
        $safeTtl = max(2, $ttlMinutes);

        $statement = $this->connection->prepare(
            "INSERT INTO two_factor_codes (user_id, code_hash, expires_at)
             VALUES (
                 :user_id,
                 :code_hash,
                 CURRENT_TIMESTAMP + (:ttl_minutes * INTERVAL '1 minute')
             )",
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':code_hash', $codeHash, PDO::PARAM_STR);
        $statement->bindValue(':ttl_minutes', $safeTtl, PDO::PARAM_INT);
        $statement->execute();

        return $rawCode;
    }

    /**
     * Weryfikuje podany 6-cyfrowy kod dla najnowszego aktywnego rekordu 2FA użytkownika.
     */
    public function verifyCode(int $userId, string $submittedCode): string
    {
        $statement = $this->connection->prepare(
            'SELECT id, code_hash, attempts
             FROM two_factor_codes
             WHERE user_id = :user_id
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP
             ORDER BY created_at DESC, id DESC
             LIMIT 1',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return self::RESULT_EXPIRED_OR_MISSING;
        }

        $codeId = (int) $row['id'];
        $attempts = (int) $row['attempts'];
        $codeHash = (string) $row['code_hash'];

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->markUsed($codeId);

            return self::RESULT_TOO_MANY_ATTEMPTS;
        }

        $normalizedCode = preg_replace('/\s+/', '', trim($submittedCode)) ?? '';
        if (preg_match('/^\d{6}$/', $normalizedCode) === 1 && password_verify($normalizedCode, $codeHash)) {
            $this->markUsed($codeId);

            return self::RESULT_VALID;
        }

        $newAttempts = $attempts + 1;
        if ($newAttempts >= self::MAX_ATTEMPTS) {
            $update = $this->connection->prepare(
                'UPDATE two_factor_codes
                 SET attempts = :attempts,
                     used_at = CURRENT_TIMESTAMP
                 WHERE id = :id',
            );
            $update->bindValue(':attempts', $newAttempts, PDO::PARAM_INT);
            $update->bindValue(':id', $codeId, PDO::PARAM_INT);
            $update->execute();

            return self::RESULT_TOO_MANY_ATTEMPTS;
        }

        $update = $this->connection->prepare(
            'UPDATE two_factor_codes
             SET attempts = :attempts
             WHERE id = :id',
        );
        $update->bindValue(':attempts', $newAttempts, PDO::PARAM_INT);
        $update->bindValue(':id', $codeId, PDO::PARAM_INT);
        $update->execute();

        return self::RESULT_INVALID;
    }

    public function invalidateAllForUser(int $userId): void
    {
        $statement = $this->connection->prepare(
            'UPDATE two_factor_codes
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND used_at IS NULL',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function deleteExpired(): int
    {
        $statement = $this->connection->prepare(
            "DELETE FROM two_factor_codes
             WHERE expires_at < CURRENT_TIMESTAMP
                OR (used_at IS NOT NULL AND used_at < (CURRENT_TIMESTAMP - INTERVAL '7 days'))",
        );
        $statement->execute();

        return $statement->rowCount();
    }

    private function markUsed(int $codeId): void
    {
        $statement = $this->connection->prepare(
            'UPDATE two_factor_codes
             SET used_at = CURRENT_TIMESTAMP
             WHERE id = :id AND used_at IS NULL',
        );
        $statement->bindValue(':id', $codeId, PDO::PARAM_INT);
        $statement->execute();
    }
}
