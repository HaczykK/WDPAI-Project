<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Repozytorium jednorazowych tokenów resetu hasła (przechowuje wyłącznie hash SHA-256 tokenu).
 */
final class PasswordResetRepository
{
    public const TOKEN_TTL_MINUTES = 30;

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * Unieważnia poprzednie aktywne tokeny użytkownika i tworzy nowy jednorazowy token.
     * Zwraca surowy token (64 znaki hex) przeznaczony wyłącznie do wysyłki e-mailem.
     */
    public function createToken(int $userId, int $ttlMinutes = self::TOKEN_TTL_MINUTES): string
    {
        $this->invalidateAllForUser($userId);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $safeTtl = max(5, $ttlMinutes);

        $statement = $this->connection->prepare(
            "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (
                 :user_id,
                 :token_hash,
                 CURRENT_TIMESTAMP + (:ttl_minutes * INTERVAL '1 minute')
             )",
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $statement->bindValue(':ttl_minutes', $safeTtl, PDO::PARAM_INT);
        $statement->execute();

        return $rawToken;
    }

    /**
     * Weryfikuje token (nieużyty i niewygasły) na podstawie jego hasha SHA-256.
     *
     * @return array{id: int, user_id: int}|null
     */
    public function findValidToken(string $rawToken): ?array
    {
        $trimmed = trim($rawToken);
        if (preg_match('/^[a-f0-9]{64}$/', $trimmed) !== 1) {
            return null;
        }

        $tokenHash = hash('sha256', $trimmed);

        $statement = $this->connection->prepare(
            'SELECT id, user_id
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP
             LIMIT 1',
        );
        $statement->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
        ];
    }

    public function markUsed(int $tokenId): void
    {
        $statement = $this->connection->prepare(
            'UPDATE password_reset_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE id = :id AND used_at IS NULL',
        );
        $statement->bindValue(':id', $tokenId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function invalidateAllForUser(int $userId): void
    {
        $statement = $this->connection->prepare(
            'UPDATE password_reset_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND used_at IS NULL',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function deleteExpired(): int
    {
        $statement = $this->connection->prepare(
            "DELETE FROM password_reset_tokens
             WHERE expires_at < CURRENT_TIMESTAMP
                OR (used_at IS NOT NULL AND used_at < (CURRENT_TIMESTAMP - INTERVAL '7 days'))",
        );
        $statement->execute();

        return $statement->rowCount();
    }
}
