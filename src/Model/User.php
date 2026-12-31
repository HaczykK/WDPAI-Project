<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Reprezentuje rekord gracza z tabeli users.
 */
final class User
{
    public const ROLE_PLAYER = 'player';
    public const ROLE_MODERATOR = 'moderator';

    private const XP_PER_LEVEL_STEP = 1000;

    public function __construct(
        private ?int $id,
        private string $nickname,
        private string $email,
        private string $passwordHash,
        private string $role = self::ROLE_PLAYER,
        private int $level = 1,
        private int $xp = 0,
        private ?string $bio = null,
        private ?string $avatarPath = null,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
        private bool $isBanned = false,
        private bool $twoFactorEnabled = false,
        private ?string $googleId = null,
    ) {
    }

    /**
     * Buduje obiekt User na podstawie wiersza zwróconego przez PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            nickname: (string) ($row['nickname'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            passwordHash: (string) ($row['password_hash'] ?? ''),
            role: (string) ($row['role'] ?? self::ROLE_PLAYER),
            level: (int) ($row['level'] ?? 1),
            xp: (int) ($row['xp'] ?? 0),
            bio: isset($row['bio']) ? (string) $row['bio'] : null,
            avatarPath: isset($row['avatar_path']) ? (string) $row['avatar_path'] : null,
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            isBanned: (bool) ($row['is_banned'] ?? false),
            twoFactorEnabled: (bool) ($row['two_factor_enabled'] ?? false),
            googleId: isset($row['google_id']) && (string) $row['google_id'] !== '' ? (string) $row['google_id'] : null,
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNickname(): string
    {
        return $this->nickname;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function isBanned(): bool
    {
        return $this->isBanned;
    }

    public function isTwoFactorEnabled(): bool
    {
        return $this->twoFactorEnabled;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function isPlayer(): bool
    {
        return $this->role === self::ROLE_PLAYER;
    }

    public function isModerator(): bool
    {
        return $this->role === self::ROLE_MODERATOR;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_MODERATOR => 'Moderator rejonu',
            default => 'Gracz rejonu',
        };
    }

    public function canManageGame(int $organizerId): bool
    {
        return $this->isModerator() || ($this->id !== null && $this->id === $organizerId);
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getXp(): int
    {
        return $this->xp;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function getRankTitle(): string
    {
        return match (true) {
            $this->level >= 10 => 'Szef Betonu',
            $this->level >= 8 => 'Weteran Orlika',
            $this->level >= 6 => 'Kierownik Orlika',
            $this->level >= 3 => 'Gracz Rejonu',
            default => 'Świeżak Boiskowy',
        };
    }

    public function getNextRankTitle(): string
    {
        return match (true) {
            $this->level >= 10 => 'Legenda Rejonu',
            $this->level >= 8 => 'Szef Betonu',
            $this->level >= 6 => 'Weteran Orlika',
            $this->level >= 3 => 'Kierownik Orlika',
            default => 'Gracz Rejonu',
        };
    }

    public function getCurrentLevelXp(): int
    {
        if ($this->xp <= 0) {
            return 0;
        }

        return $this->xp % self::XP_PER_LEVEL_STEP;
    }

    public function getXpLevelTarget(): int
    {
        return self::XP_PER_LEVEL_STEP;
    }

    public function getRemainingXpToNextLevel(): int
    {
        return self::XP_PER_LEVEL_STEP - $this->getCurrentLevelXp();
    }

    public function getXpProgressPercent(): int
    {
        return min(
            100,
            max(0, (int) round(($this->getCurrentLevelXp() / self::XP_PER_LEVEL_STEP) * 100)),
        );
    }
}
