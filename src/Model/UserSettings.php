<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Reprezentuje preferencje gracza z tabeli user_settings (relacja 1:1 z users).
 */
final class UserSettings
{
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_SQUAD = 'squad';
    public const MIN_SEARCH_RADIUS = 1;
    public const MAX_SEARCH_RADIUS = 10;

    public function __construct(
        private int $userId,
        private string $city = 'Kraków',
        private string $district = 'Krowodrza / Błonia',
        private string $sector = 'Rejon 04',
        private int $searchRadius = 3,
        private string $profileVisibility = self::VISIBILITY_PUBLIC,
        private ?string $blikNumber = null,
        private bool $notifyAssistant = true,
        private bool $notifyMatchAlarm = true,
        private bool $notifyBlikPings = true,
        private ?string $updatedAt = null,
    ) {
    }

    public static function defaultsForUser(int $userId): self
    {
        return new self(userId: $userId);
    }

    /**
     * Buduje obiekt UserSettings na podstawie wiersza zwróconego przez PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $blik = isset($row['blik_number']) ? trim((string) $row['blik_number']) : '';

        return new self(
            userId: (int) ($row['user_id'] ?? 0),
            city: (string) ($row['city'] ?? 'Kraków'),
            district: (string) ($row['district'] ?? 'Krowodrza / Błonia'),
            sector: (string) ($row['sector'] ?? 'Rejon 04'),
            searchRadius: (int) ($row['search_radius'] ?? 3),
            profileVisibility: (string) ($row['profile_visibility'] ?? self::VISIBILITY_PUBLIC),
            blikNumber: $blik !== '' ? $blik : null,
            notifyAssistant: self::toBool($row['notify_assistant'] ?? true),
            notifyMatchAlarm: self::toBool($row['notify_match_alarm'] ?? true),
            notifyBlikPings: self::toBool($row['notify_blik_pings'] ?? true),
            updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
        );
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getDistrict(): string
    {
        return $this->district;
    }

    public function getSector(): string
    {
        return $this->sector;
    }

    public function getSearchRadius(): int
    {
        return $this->searchRadius;
    }

    public function getProfileVisibility(): string
    {
        return $this->profileVisibility;
    }

    public function getBlikNumber(): ?string
    {
        return $this->blikNumber;
    }

    public function isNotifyAssistant(): bool
    {
        return $this->notifyAssistant;
    }

    public function isNotifyMatchAlarm(): bool
    {
        return $this->notifyMatchAlarm;
    }

    public function isNotifyBlikPings(): bool
    {
        return $this->notifyBlikPings;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    private static function toBool(mixed $value, bool $default = true): bool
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
