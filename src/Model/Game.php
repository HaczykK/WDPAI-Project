<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Reprezentuje ustawkę sportową z tabeli games.
 */
final class Game
{
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';

    public const SPORT_LABELS = [
        'football' => 'Piłka nożna',
        'basketball' => 'Koszykówka',
        'volleyball' => 'Siatkówka',
        'boardgames' => 'Planszówki',
        'pingpong' => 'Ping-pong',
        'running' => 'Bieganie',
    ];

    public function __construct(
        private ?int $id,
        private int $organizerId,
        private int $pitchId,
        private string $title,
        private string $sportKey,
        private string $startsAt,
        private int $durationMinutes = 90,
        private int $playersLimit = 10,
        private int $totalCost = 0,
        private string $visibility = self::VISIBILITY_PUBLIC,
        private ?string $description = null,
        private ?string $equipment = null,
        private ?string $reservationCode = null,
        private ?string $alertBanner = null,
        private ?string $organizerNote = null,
        private bool $isFeatured = false,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
        private ?string $joinCodeHash = null,
    ) {
    }

    /**
     * Buduje obiekt Game na podstawie wiersza zwróconego przez PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            organizerId: (int) ($row['organizer_id'] ?? 0),
            pitchId: (int) ($row['pitch_id'] ?? 0),
            title: (string) ($row['title'] ?? ''),
            sportKey: (string) ($row['sport_key'] ?? 'football'),
            startsAt: (string) ($row['starts_at'] ?? ''),
            durationMinutes: (int) ($row['duration_minutes'] ?? 90),
            playersLimit: (int) ($row['players_limit'] ?? 10),
            totalCost: (int) ($row['total_cost'] ?? 0),
            visibility: (string) ($row['visibility'] ?? self::VISIBILITY_PUBLIC),
            description: self::nullableString($row['description'] ?? null),
            equipment: self::nullableString($row['equipment'] ?? null),
            reservationCode: self::nullableString($row['reservation_code'] ?? null),
            alertBanner: self::nullableString($row['alert_banner'] ?? null),
            organizerNote: self::nullableString($row['organizer_note'] ?? null),
            isFeatured: self::toBool($row['is_featured'] ?? false),
            createdAt: self::nullableString($row['created_at'] ?? null),
            updatedAt: self::nullableString($row['updated_at'] ?? null),
            joinCodeHash: self::nullableString($row['join_code_hash'] ?? null),
        );
    }

    public static function sportLabelFor(string $sportKey): string
    {
        return self::SPORT_LABELS[$sportKey] ?? $sportKey;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrganizerId(): int
    {
        return $this->organizerId;
    }

    public function getPitchId(): int
    {
        return $this->pitchId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSportKey(): string
    {
        return $this->sportKey;
    }

    public function getSportLabel(): string
    {
        return self::sportLabelFor($this->sportKey);
    }

    public function getStartsAt(): string
    {
        return $this->startsAt;
    }

    public function getStartsAtDateTime(): ?DateTimeImmutable
    {
        if ($this->startsAt === '') {
            return null;
        }

        try {
            return (new DateTimeImmutable($this->startsAt))
                ->setTimezone(new DateTimeZone('Europe/Warsaw'));
        } catch (\Throwable) {
            return null;
        }
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function getPlayersLimit(): int
    {
        return $this->playersLimit;
    }

    public function getTotalCost(): int
    {
        return $this->totalCost;
    }

    public function getCostPerPerson(): int
    {
        if ($this->totalCost <= 0 || $this->playersLimit <= 0) {
            return 0;
        }

        return (int) ceil($this->totalCost / $this->playersLimit);
    }

    public function getVisibility(): string
    {
        return $this->visibility;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    public function getJoinCodeHash(): ?string
    {
        return $this->joinCodeHash;
    }

    public function requiresJoinCode(): bool
    {
        return $this->isPrivate() && $this->joinCodeHash !== null && $this->joinCodeHash !== '';
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getEquipment(): ?string
    {
        return $this->equipment;
    }

    public function getReservationCode(): ?string
    {
        return $this->reservationCode;
    }

    public function getAlertBanner(): ?string
    {
        return $this->alertBanner;
    }

    public function getOrganizerNote(): ?string
    {
        return $this->organizerNote;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = (string) $value;

        return $text !== '' ? $text : null;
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
