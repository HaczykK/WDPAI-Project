<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use PDO;
use RuntimeException;

/**
 * Repozytorium dostępu do tabeli users w bazie PostgreSQL.
 */
final class UserRepository
{
    public const DEFAULT_PLAYER_NICKNAME = 'Kamil_10';

    private const BASE_SELECT = '
        SELECT id, nickname, email, password_hash, role, level, xp, bio, avatar_path, created_at, updated_at
        FROM users
    ';

    public function __construct(
        private PDO $connection,
    ) {
    }

    public function findById(int $id): ?User
    {
        return $this->findOneWhere('id = :value', $id, PDO::PARAM_INT);
    }

    public function findByNickname(string $nickname): ?User
    {
        return $this->findOneWhere('nickname = :value', trim($nickname), PDO::PARAM_STR);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneWhere('LOWER(email) = LOWER(:value)', trim($email), PDO::PARAM_STR);
    }

    public function findFirstByRole(string $role): ?User
    {
        $statement = $this->connection->prepare(
            self::BASE_SELECT . ' WHERE role = :role ORDER BY id ASC LIMIT 1',
        );
        $statement->bindValue(':role', $role, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? User::fromRow($row) : null;
    }

    /**
     * Zwraca tymczasowego gracza startowego (do czasu wdrożenia sesji w Etapie 4).
     */
    public function findDefaultPlayer(): User
    {
        $player = $this->findByNickname(self::DEFAULT_PLAYER_NICKNAME);
        if ($player !== null) {
            return $player;
        }

        $statement = $this->connection->query(self::BASE_SELECT . ' ORDER BY id ASC LIMIT 1');
        $row = $statement !== false ? $statement->fetch() : false;

        if (!is_array($row)) {
            throw new RuntimeException('Brak użytkowników w bazie danych.');
        }

        return User::fromRow($row);
    }

    private function findOneWhere(string $condition, int|string $value, int $paramType): ?User
    {
        $statement = $this->connection->prepare(
            self::BASE_SELECT . ' WHERE ' . $condition . ' LIMIT 1',
        );
        $statement->bindValue(':value', $value, $paramType);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? User::fromRow($row) : null;
    }
}
