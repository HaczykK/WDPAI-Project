<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Reprezentuje vlepkę z tabeli stickers (z opcjonalną datą przyznania z user_stickers).
 */
final class Sticker
{
    public const ALLOWED_TONES = [
        'danger',
        'success',
        'warning',
        'orange',
        'gold',
        'neutral',
        'primary',
        'accent',
    ];

    public function __construct(
        private ?int $id,
        private string $code,
        private string $category,
        private string $tag,
        private string $tone,
        private string $icon,
        private string $name,
        private string $shortDesc,
        private string $longDesc,
        private ?string $createdAt = null,
        private ?string $awardedAt = null,
    ) {
    }

    /**
     * Buduje obiekt Sticker na podstawie wiersza zwróconego przez PDO.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $tone = (string) ($row['tone'] ?? 'neutral');
        if (!in_array($tone, self::ALLOWED_TONES, true)) {
            $tone = 'neutral';
        }

        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            code: (string) ($row['code'] ?? ''),
            category: (string) ($row['category'] ?? ''),
            tag: (string) ($row['tag'] ?? ''),
            tone: $tone,
            icon: (string) ($row['icon'] ?? '🏅'),
            name: (string) ($row['name'] ?? ''),
            shortDesc: (string) ($row['short_desc'] ?? ''),
            longDesc: (string) ($row['long_desc'] ?? ''),
            createdAt: isset($row['created_at']) && $row['created_at'] !== '' ? (string) $row['created_at'] : null,
            awardedAt: isset($row['awarded_at']) && $row['awarded_at'] !== '' ? (string) $row['awarded_at'] : null,
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getTag(): string
    {
        return $this->tag;
    }

    public function getTone(): string
    {
        return $this->tone;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getShortDesc(): string
    {
        return $this->shortDesc;
    }

    public function getLongDesc(): string
    {
        return $this->longDesc;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getAwardedAt(): ?string
    {
        return $this->awardedAt;
    }
}
