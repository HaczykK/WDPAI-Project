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
}
