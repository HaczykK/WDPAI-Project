<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Reprezentuje udział gracza w ustawce z tabeli game_participants (relacja M:N).
 */
final class GameParticipant
{
    public const STATUS_SQUAD = 'squad';
    public const STATUS_BENCH = 'bench';

    public function __construct(
        private ?int $id,
        private int $gameId,
        private int $userId,
        private string $status = self::STATUS_SQUAD,
        private bool $isPaid = false,
        private ?string $note = null,
        private ?string $joinedAt = null,
        private ?string $userNickname = null,
        private ?int $userLevel = null,
    ) {
    }

    /**
     * Buduje obiekt GameParticipant na podstawie wiersza zwróconego przez PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $rawNote = $row['note'] ?? null;
        $note = $rawNote !== null && (string) $rawNote !== '' ? (string) $rawNote : null;

        $rawNickname = $row['user_nickname'] ?? $row['nickname'] ?? null;
        $userNickname = $rawNickname !== null && (string) $rawNickname !== '' ? (string) $rawNickname : null;

        $rawLevel = $row['user_level'] ?? $row['level'] ?? null;
        $userLevel = $rawLevel !== null ? (int) $rawLevel : null;

        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            gameId: (int) ($row['game_id'] ?? 0),
            userId: (int) ($row['user_id'] ?? 0),
            status: (string) ($row['status'] ?? self::STATUS_SQUAD),
            isPaid: self::toBool($row['is_paid'] ?? false),
            note: $note,
            joinedAt: isset($row['joined_at']) && $row['joined_at'] !== '' ? (string) $row['joined_at'] : null,
            userNickname: $userNickname,
            userLevel: $userLevel,
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGameId(): int
    {
        return $this->gameId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isSquad(): bool
    {
        return $this->status === self::STATUS_SQUAD;
    }

    public function isBench(): bool
    {
        return $this->status === self::STATUS_BENCH;
    }

    public function isPaid(): bool
    {
        return $this->isPaid;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getJoinedAt(): ?string
    {
        return $this->joinedAt;
    }

    public function getUserNickname(): ?string
    {
        return $this->userNickname;
    }

    public function getUserLevel(): ?int
    {
        return $this->userLevel;
    }

    private static function toBool(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 't', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'f', 'no', 'off', ''], true)) {
                return false;
            }
        }

        return $default;
    }
}
