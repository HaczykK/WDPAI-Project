<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Reprezentuje obiekt sportowy / punkt spotkań z tabeli pitches.
 */
final class Pitch
{
    public const ALLOWED_SPORTS = [
        'football',
        'basketball',
        'volleyball',
        'boardgames',
        'pingpong',
        'running',
    ];

    public function __construct(
        private ?int $id,
        private string $name,
        private string $shortLabel,
        private string $sportKey,
        private string $city,
        private ?string $district,
        private string $streetAddress,
        private ?string $surface = null,
        private bool $hasLighting = false,
        private ?string $notes = null,
        private float $lat = 50.0647,
        private float $lng = 19.9165,
        private bool $isFree = true,
        private ?string $createdAt = null,
    ) {
    }

    /**
     * Buduje obiekt Pitch na podstawie wiersza zwróconego przez PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            name: (string) ($row['name'] ?? ''),
            shortLabel: (string) ($row['short_label'] ?? ''),
            sportKey: (string) ($row['sport_key'] ?? 'football'),
            city: (string) ($row['city'] ?? 'Kraków'),
            district: isset($row['district']) && $row['district'] !== '' ? (string) $row['district'] : null,
            streetAddress: (string) ($row['street_address'] ?? ''),
            surface: isset($row['surface']) && $row['surface'] !== '' ? (string) $row['surface'] : null,
            hasLighting: self::toBool($row['has_lighting'] ?? false),
            notes: isset($row['notes']) && $row['notes'] !== '' ? (string) $row['notes'] : null,
            lat: (float) ($row['lat'] ?? 50.0647),
            lng: (float) ($row['lng'] ?? 19.9165),
            isFree: self::toBool($row['is_free'] ?? true, true),
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getShortLabel(): string
    {
        return $this->shortLabel;
    }

    public function getSportKey(): string
    {
        return $this->sportKey;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getDistrict(): ?string
    {
        return $this->district;
    }

    public function getStreetAddress(): string
    {
        return $this->streetAddress;
    }

    public function getSurface(): ?string
    {
        return $this->surface;
    }

    public function hasLighting(): bool
    {
        return $this->hasLighting;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getLat(): float
    {
        return $this->lat;
    }

    public function getLng(): float
    {
        return $this->lng;
    }

    public function isFree(): bool
    {
        return $this->isFree;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getFullAddress(): string
    {
        if ($this->streetAddress === '') {
            return $this->city;
        }

        if ($this->city === '' || str_contains(mb_strtolower($this->streetAddress), mb_strtolower($this->city))) {
            return $this->streetAddress;
        }

        return $this->streetAddress . ', ' . $this->city;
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
