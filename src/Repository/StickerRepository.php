<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Sticker;
use PDO;

/**
 * Repozytorium dostępu do tabel stickers oraz user_stickers.
 */
final class StickerRepository
{
    public const WELCOME_STICKER_CODE = '#01';
    public const CLEAN_SHEET_STICKER_CODE = '#02';
    public const SQUAD_SAVIOR_STICKER_CODE = '#03';
    public const HOST_STICKER_CODE = '#04';
    public const NIGHT_OWL_STICKER_CODE = '#05';
    public const REGULAR_BLOCK_STICKER_CODE = '#06';

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * Zwraca vlepki zdobyte przez wskazanego gracza (od najnowszych).
     *
     * @return list<Sticker>
     */
    public function findByUserId(int $userId, ?int $limit = null): array
    {
        $sql = 'SELECT s.id, s.code, s.category, s.tag, s.tone, s.icon, s.name,
                       s.short_desc, s.long_desc, s.created_at, us.awarded_at
                FROM user_stickers us
                INNER JOIN stickers s ON s.id = us.sticker_id
                WHERE us.user_id = :user_id
                ORDER BY us.awarded_at DESC, s.code ASC';

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT :limit';
        }

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);

        if ($limit !== null && $limit > 0) {
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        }

        $statement->execute();

        $rows = $statement->fetchAll();

        return array_map(
            static fn (array $row): Sticker => Sticker::fromRow($row),
            $rows,
        );
    }

    public function countByUserId(int $userId): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM user_stickers WHERE user_id = :user_id',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function countAll(): int
    {
        $statement = $this->connection->query('SELECT COUNT(*) FROM stickers');

        return $statement !== false ? (int) $statement->fetchColumn() : 0;
    }

    public function findByCode(string $code): ?Sticker
    {
        $statement = $this->connection->prepare(
            'SELECT id, code, category, tag, tone, icon, name, short_desc, long_desc, created_at
             FROM stickers
             WHERE code = :code
             LIMIT 1',
        );
        $statement->bindValue(':code', trim($code), PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? Sticker::fromRow($row) : null;
    }

    /**
     * Przyznaje graczowi vlepkę o wskazanym kodzie (np. #01 przy rejestracji).
     */
    public function awardByCode(int $userId, string $code): bool
    {
        $statement = $this->connection->prepare(
            'INSERT INTO user_stickers (user_id, sticker_id)
             SELECT :user_id, s.id
             FROM stickers s
             WHERE s.code = :code
             ON CONFLICT (user_id, sticker_id) DO NOTHING',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':code', trim($code), PDO::PARAM_STR);
        $statement->execute();

        return $statement->rowCount() > 0;
    }
}
