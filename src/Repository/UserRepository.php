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
    /**
     * Minimalny zestaw kolumn użytkownika (bez password_hash) używany poza logowaniem.
     */
    private const PUBLIC_SELECT = '
        SELECT id, nickname, email, google_id, role, is_banned, two_factor_enabled, level, xp, bio, avatar_path, created_at, updated_at
        FROM users
    ';

    /**
     * Rozszerzony zestaw kolumn (z password_hash) używany wyłącznie podczas weryfikacji logowania.
     */
    private const AUTH_SELECT = '
        SELECT id, nickname, email, google_id, password_hash, role, is_banned, two_factor_enabled, level, xp, bio, avatar_path, created_at, updated_at
        FROM users
    ';

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * Wykonuje przekazaną operację w transakcji PostgreSQL.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function runInTransaction(callable $callback): mixed
    {
        $ownsTransaction = !$this->connection->inTransaction();
        if ($ownsTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $result = $callback();

            if ($ownsTransaction) {
                $this->connection->commit();
            }

            return $result;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function findById(int $id): ?User
    {
        return $this->findOneWhere('id = :value', $id, PDO::PARAM_INT);
    }

    public function findByNickname(string $nickname): ?User
    {
        return $this->findOneWhere('LOWER(nickname) = LOWER(:value)', trim($nickname), PDO::PARAM_STR);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneWhere('LOWER(email) = LOWER(:value)', trim($email), PDO::PARAM_STR);
    }

    public function findByGoogleId(string $googleId): ?User
    {
        $normalized = trim($googleId);
        if ($normalized === '') {
            return null;
        }

        return $this->findOneWhere('google_id = :value', $normalized, PDO::PARAM_STR);
    }

    /**
     * Wyszukuje użytkownika po adresie e-mail lub nicku (bez rozróżniania wielkości liter).
     */
    public function findByLogin(string $login): ?User
    {
        $normalized = trim($login);
        if ($normalized === '') {
            return null;
        }

        $statement = $this->connection->prepare(
            self::AUTH_SELECT . ' WHERE LOWER(email) = LOWER(:email_login) OR LOWER(nickname) = LOWER(:nickname_login) LIMIT 1',
        );
        $statement->bindValue(':email_login', $normalized, PDO::PARAM_STR);
        $statement->bindValue(':nickname_login', $normalized, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? User::fromRow($row) : null;
    }

    public function existsByNickname(string $nickname): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM users WHERE LOWER(nickname) = LOWER(:nickname) LIMIT 1',
        );
        $statement->bindValue(':nickname', trim($nickname), PDO::PARAM_STR);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function existsByNicknameExcludingUser(string $nickname, int $excludeUserId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM users WHERE LOWER(nickname) = LOWER(:nickname) AND id <> :exclude_id LIMIT 1',
        );
        $statement->bindValue(':nickname', trim($nickname), PDO::PARAM_STR);
        $statement->bindValue(':exclude_id', $excludeUserId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function existsByEmail(string $email): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1',
        );
        $statement->bindValue(':email', trim($email), PDO::PARAM_STR);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function create(User $user): User
    {
        $statement = $this->connection->prepare(
            'INSERT INTO users (
                nickname,
                email,
                google_id,
                password_hash,
                role,
                level,
                xp,
                bio,
                avatar_path
            ) VALUES (
                :nickname,
                :email,
                :google_id,
                :password_hash,
                :role,
                :level,
                :xp,
                :bio,
                :avatar_path
            )
            RETURNING id, nickname, email, google_id, role, is_banned, two_factor_enabled, level, xp, bio, avatar_path, created_at, updated_at',
        );

        $googleId = $user->getGoogleId();
        $bio = $user->getBio();
        $avatarPath = $user->getAvatarPath();

        $statement->bindValue(':nickname', trim($user->getNickname()), PDO::PARAM_STR);
        $statement->bindValue(':email', mb_strtolower(trim($user->getEmail())), PDO::PARAM_STR);
        $statement->bindValue(':google_id', $googleId, $googleId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':password_hash', $user->getPasswordHash(), PDO::PARAM_STR);
        $statement->bindValue(':role', $user->getRole(), PDO::PARAM_STR);
        $statement->bindValue(':level', $user->getLevel(), PDO::PARAM_INT);
        $statement->bindValue(':xp', $user->getXp(), PDO::PARAM_INT);
        $statement->bindValue(':bio', $bio, $bio === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':avatar_path', $avatarPath, $avatarPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $statement->execute();
        $row = $statement->fetch();

        if (!is_array($row)) {
            throw new RuntimeException('Nie udało się utworzyć konta użytkownika w bazie danych.');
        }

        return User::fromRow($row);
    }

    public function findFirstByRole(string $role): ?User
    {
        $statement = $this->connection->prepare(
            self::PUBLIC_SELECT . ' WHERE role = :role ORDER BY id ASC LIMIT 1',
        );
        $statement->bindValue(':role', $role, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? User::fromRow($row) : null;
    }

    /**
     * Zwraca wszystkich użytkowników (moderatorzy na górze listy).
     *
     * @return list<User>
     */
    public function findAll(): array
    {
        $statement = $this->connection->query(
            self::PUBLIC_SELECT . "
            ORDER BY
                CASE WHEN role = 'moderator' THEN 0 ELSE 1 END ASC,
                id ASC",
        );

        if ($statement === false) {
            return [];
        }

        return array_map(
            static fn (array $row): User => User::fromRow($row),
            $statement->fetchAll(),
        );
    }

    public function updateRole(int $userId, string $role): bool
    {
        if (!in_array($role, [User::ROLE_PLAYER, User::ROLE_MODERATOR], true)) {
            return false;
        }

        $statement = $this->connection->prepare(
            'UPDATE users
             SET role = :role,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':role', $role, PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function setBanned(int $userId, bool $isBanned): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET is_banned = :is_banned,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':is_banned', $isBanned, PDO::PARAM_BOOL);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function updateProfile(int $userId, string $nickname, ?string $bio): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET nickname = :nickname,
                 bio = :bio,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':nickname', trim($nickname), PDO::PARAM_STR);
        $statement->bindValue(':bio', $bio, $bio === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function updateAvatarPath(int $userId, ?string $avatarPath): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET avatar_path = :avatar_path,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':avatar_path', $avatarPath, $avatarPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * Atomowo dopisuje punkty XP graczowi i przelicza awanse poziomów po przekroczeniu progów 1000 XP.
     *
     * @return array{
     *     oldLevel: int,
     *     newLevel: int,
     *     oldXp: int,
     *     newXp: int,
     *     leveledUp: bool,
     *     rankTitle: string
     * }|null
     */
    public function addXp(int $userId, int $deltaXp): ?array
    {
        if ($userId <= 0 || $deltaXp <= 0) {
            return null;
        }

        $ownsTransaction = !$this->connection->inTransaction();
        if ($ownsTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $select = $this->connection->prepare(
                'SELECT id, nickname, email, google_id, role, is_banned, two_factor_enabled,
                        level, xp, bio, avatar_path, created_at, updated_at
                 FROM users
                 WHERE id = :id
                 FOR UPDATE',
            );
            $select->bindValue(':id', $userId, PDO::PARAM_INT);
            $select->execute();
            $row = $select->fetch();

            if (!is_array($row)) {
                if ($ownsTransaction) {
                    $this->connection->commit();
                }

                return null;
            }

            $oldLevel = max(1, (int) ($row['level'] ?? 1));
            $oldXp = max(0, (int) ($row['xp'] ?? 0));
            $newXp = $oldXp + $deltaXp;

            $oldStep = intdiv($oldXp, User::XP_PER_LEVEL_STEP);
            $newStep = intdiv($newXp, User::XP_PER_LEVEL_STEP);
            $levelUps = max(0, $newStep - $oldStep);
            $newLevel = $oldLevel + $levelUps;

            $update = $this->connection->prepare(
                'UPDATE users
                 SET xp = :xp,
                     level = :level,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id',
            );
            $update->bindValue(':xp', $newXp, PDO::PARAM_INT);
            $update->bindValue(':level', $newLevel, PDO::PARAM_INT);
            $update->bindValue(':id', $userId, PDO::PARAM_INT);
            $update->execute();

            if ($ownsTransaction) {
                $this->connection->commit();
            }

            $row['level'] = $newLevel;
            $row['xp'] = $newXp;
            $updatedUser = User::fromRow($row);

            return [
                'oldLevel' => $oldLevel,
                'newLevel' => $newLevel,
                'oldXp' => $oldXp,
                'newXp' => $newXp,
                'leveledUp' => $newLevel > $oldLevel,
                'rankTitle' => $updatedUser->getRankTitle(),
            ];
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function updatePasswordHash(int $userId, string $passwordHash): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function setTwoFactorEnabled(int $userId, bool $enabled): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE users
             SET two_factor_enabled = :enabled,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':enabled', $enabled, PDO::PARAM_BOOL);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function linkGoogleId(int $userId, string $googleId): bool
    {
        $normalized = trim($googleId);
        if ($normalized === '') {
            return false;
        }

        $statement = $this->connection->prepare(
            'UPDATE users
             SET google_id = :google_id,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
        );
        $statement->bindValue(':google_id', $normalized, PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    private function findOneWhere(string $condition, int|string $value, int $paramType): ?User
    {
        $statement = $this->connection->prepare(
            self::PUBLIC_SELECT . ' WHERE ' . $condition . ' LIMIT 1',
        );
        $statement->bindValue(':value', $value, $paramType);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? User::fromRow($row) : null;
    }
}
