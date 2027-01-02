<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Repozytorium powiadomień w aplikacji (tabela notifications).
 */
final class NotificationRepository
{
    public const CATEGORY_BLIK = 'ZRZUTKA BLIK';
    public const CATEGORY_SQUAD = 'SKŁAD';
    public const CATEGORY_ALARM = 'ALARM MECZOWY';
    public const CATEGORY_STICKER = 'VLEPKA';
    public const CATEGORY_LEVEL = 'POZIOM';

    private const POLISH_MONTHS_GENITIVE = [
        1 => 'stycznia',
        2 => 'lutego',
        3 => 'marca',
        4 => 'kwietnia',
        5 => 'maja',
        6 => 'czerwca',
        7 => 'lipca',
        8 => 'sierpnia',
        9 => 'września',
        10 => 'października',
        11 => 'listopada',
        12 => 'grudnia',
    ];

    public function __construct(
        private PDO $connection,
    ) {
    }

    public function create(
        int $userId,
        string $category,
        string $title,
        string $body,
        ?string $linkUrl = null,
    ): int {
        if ($userId <= 0) {
            return 0;
        }

        $safeCategory = mb_substr(trim($category), 0, 30);
        $safeTitle = mb_substr(trim($title), 0, 140);
        $safeBody = mb_substr(trim($body), 0, 280);
        $safeLink = $linkUrl !== null && trim($linkUrl) !== ''
            ? mb_substr(trim($linkUrl), 0, 255)
            : null;

        $statement = $this->connection->prepare(
            'INSERT INTO notifications (user_id, category, title, body, link_url)
             VALUES (:user_id, :category, :title, :body, :link_url)
             RETURNING id',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':category', $safeCategory !== '' ? $safeCategory : 'INFO', PDO::PARAM_STR);
        $statement->bindValue(':title', $safeTitle, PDO::PARAM_STR);
        $statement->bindValue(':body', $safeBody, PDO::PARAM_STR);
        $statement->bindValue(':link_url', $safeLink, $safeLink === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * @return list<array{
     *     id: int,
     *     category: string,
     *     title: string,
     *     body: string,
     *     linkUrl: ?string,
     *     isRead: bool,
     *     createdAt: string,
     *     timeLabel: string
     * }>
     */
    public function findRecentForUser(int $userId, int $limit = 12): array
    {
        $safeLimit = max(1, min(50, $limit));

        $statement = $this->connection->prepare(
            'SELECT id, category, title, body, link_url, is_read, created_at
             FROM notifications
             WHERE user_id = :user_id
             ORDER BY is_read ASC, created_at DESC, id DESC
             LIMIT :limit',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $statement->execute();

        $results = [];
        foreach ($statement->fetchAll() as $row) {
            $createdAt = (string) ($row['created_at'] ?? '');
            $results[] = [
                'id' => (int) $row['id'],
                'category' => (string) $row['category'],
                'title' => (string) $row['title'],
                'body' => (string) $row['body'],
                'linkUrl' => isset($row['link_url']) && $row['link_url'] !== '' ? (string) $row['link_url'] : null,
                'isRead' => (bool) ($row['is_read'] ?? false),
                'createdAt' => $createdAt,
                'timeLabel' => $this->formatTimeLabel($createdAt),
            ];
        }

        return $results;
    }

    public function countUnreadForUser(int $userId): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*)
             FROM notifications
             WHERE user_id = :user_id AND is_read = FALSE',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE notifications
             SET is_read = TRUE
             WHERE id = :id AND user_id = :user_id AND is_read = FALSE',
        );
        $statement->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function markAllAsRead(int $userId): int
    {
        $statement = $this->connection->prepare(
            'UPDATE notifications
             SET is_read = TRUE
             WHERE user_id = :user_id AND is_read = FALSE',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }

    private function formatTimeLabel(string $rawTimestamp): string
    {
        if ($rawTimestamp === '') {
            return '';
        }

        try {
            $timezone = new DateTimeZone('Europe/Warsaw');
            $date = (new DateTimeImmutable($rawTimestamp))->setTimezone($timezone);
            $today = (new DateTimeImmutable('today', $timezone))->format('Y-m-d');
            $yesterday = (new DateTimeImmutable('yesterday', $timezone))->format('Y-m-d');
            $dateKey = $date->format('Y-m-d');

            if ($dateKey === $today) {
                return $date->format('H:i');
            }

            if ($dateKey === $yesterday) {
                return 'Wczoraj, ' . $date->format('H:i');
            }

            $monthNum = (int) $date->format('n');
            $monthName = self::POLISH_MONTHS_GENITIVE[$monthNum] ?? $date->format('m');

            return sprintf(
                '%d %s %s, %s',
                (int) $date->format('j'),
                $monthName,
                $date->format('Y'),
                $date->format('H:i'),
            );
        } catch (\Throwable) {
            return '';
        }
    }
}
