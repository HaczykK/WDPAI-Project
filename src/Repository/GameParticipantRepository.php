<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\GameParticipant;
use PDO;

/**
 * Repozytorium dostępu do tabeli game_participants (składy i ławka rezerwowych).
 */
final class GameParticipantRepository
{
    public const JOIN_RESULT_SQUAD = 'squad';
    public const JOIN_RESULT_BENCH = 'bench';
    public const JOIN_RESULT_ALREADY_JOINED = 'already_joined';

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * Pobiera listę uczestników ustawki wraz z nickiem i poziomem gracza.
     *
     * @return list<GameParticipant>
     */
    public function findByGameId(int $gameId): array
    {
        $statement = $this->connection->prepare(
            'SELECT gp.id, gp.game_id, gp.user_id, gp.status, gp.is_paid, gp.note, gp.joined_at,
                    u.nickname AS user_nickname, u.level AS user_level
             FROM game_participants gp
             INNER JOIN users u ON u.id = gp.user_id
             WHERE gp.game_id = :game_id
             ORDER BY
                 CASE WHEN gp.status = \'squad\' THEN 0 ELSE 1 END ASC,
                 gp.joined_at ASC,
                 gp.id ASC',
        );
        $statement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            static fn (array $row): GameParticipant => GameParticipant::fromRow($row),
            $statement->fetchAll(),
        );
    }

    public function findByGameAndUser(int $gameId, int $userId): ?GameParticipant
    {
        $statement = $this->connection->prepare(
            'SELECT gp.id, gp.game_id, gp.user_id, gp.status, gp.is_paid, gp.note, gp.joined_at,
                    u.nickname AS user_nickname, u.level AS user_level
             FROM game_participants gp
             INNER JOIN users u ON u.id = gp.user_id
             WHERE gp.game_id = :game_id AND gp.user_id = :user_id
             LIMIT 1',
        );
        $statement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? GameParticipant::fromRow($row) : null;
    }

    /**
     * Zwraca mapę [gameId => status ('squad'|'bench')] dla wskazanego gracza i zestawu ustawek.
     *
     * @param list<int> $gameIds
     * @return array<int, string>
     */
    public function findUserParticipationMap(int $userId, array $gameIds): array
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn (int $id): int => $id, $gameIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($userId <= 0 || $normalizedIds === []) {
            return [];
        }

        $placeholders = [];
        foreach ($normalizedIds as $index => $gameId) {
            $placeholders[] = ':g' . $index;
        }

        $statement = $this->connection->prepare(
            'SELECT game_id, status
             FROM game_participants
             WHERE user_id = :user_id
               AND game_id IN (' . implode(', ', $placeholders) . ')',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        foreach ($normalizedIds as $index => $gameId) {
            $statement->bindValue(':g' . $index, $gameId, PDO::PARAM_INT);
        }
        $statement->execute();

        $map = [];
        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['game_id']] = (string) $row['status'];
        }

        return $map;
    }

    public function countByUserId(int $userId): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM game_participants WHERE user_id = :user_id',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * Oblicza łączną kwotę nierozliczonych zrzutek BLIK (PLN) danego gracza w składach.
     */
    public function calculateUnpaidDebtForUser(int $userId): int
    {
        $statement = $this->connection->prepare(
            "SELECT COALESCE(
                 SUM(CEIL(g.total_cost::numeric / NULLIF(g.players_limit, 0))),
                 0
             )
             FROM game_participants gp
             INNER JOIN games g ON g.id = gp.game_id
             WHERE gp.user_id = :user_id
               AND gp.status = 'squad'
               AND gp.is_paid = FALSE
               AND g.total_cost > 0
               AND g.players_limit > 0",
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return max(0, (int) $statement->fetchColumn());
    }

    public function countSquadMembers(int $gameId): int
    {
        $statement = $this->connection->prepare(
            "SELECT COUNT(*) FROM game_participants WHERE game_id = :game_id AND status = 'squad'",
        );
        $statement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function addOrUpdateParticipant(
        int $gameId,
        int $userId,
        string $status,
        bool $isPaid = false,
        ?string $note = null,
    ): GameParticipant {
        $statement = $this->connection->prepare(
            'INSERT INTO game_participants (game_id, user_id, status, is_paid, note)
             VALUES (:game_id, :user_id, :status, :is_paid, :note)
             ON CONFLICT (game_id, user_id) DO UPDATE SET
                 status = EXCLUDED.status,
                 is_paid = EXCLUDED.is_paid,
                 note = EXCLUDED.note
             RETURNING id, game_id, user_id, status, is_paid, note, joined_at',
        );

        $statement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':status', $status, PDO::PARAM_STR);
        $statement->bindValue(':is_paid', $isPaid, PDO::PARAM_BOOL);
        $statement->bindValue(':note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row)
            ? GameParticipant::fromRow($row)
            : new GameParticipant(null, $gameId, $userId, $status, $isPaid, $note);
    }

    /**
     * Dopisuje gracza do składu lub na ławkę rezerwowych (z blokadą wiersza gry).
     */
    public function joinGame(
        int $gameId,
        int $userId,
        int $playersLimit,
        ?string $note = null,
        ?string $forcedStatus = null,
    ): string {
        $ownsTransaction = !$this->connection->inTransaction();
        if ($ownsTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $lockStatement = $this->connection->prepare(
                'SELECT players_limit FROM games WHERE id = :game_id FOR UPDATE',
            );
            $lockStatement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
            $lockStatement->execute();
            $dbLimit = $lockStatement->fetchColumn();
            $effectiveLimit = $dbLimit !== false ? (int) $dbLimit : $playersLimit;

            if ($this->findByGameAndUser($gameId, $userId) !== null) {
                if ($ownsTransaction) {
                    $this->connection->commit();
                }

                return self::JOIN_RESULT_ALREADY_JOINED;
            }

            if ($forcedStatus === GameParticipant::STATUS_BENCH) {
                $status = GameParticipant::STATUS_BENCH;
            } else {
                $squadCount = $this->countSquadMembers($gameId);
                $status = $squadCount < $effectiveLimit
                    ? GameParticipant::STATUS_SQUAD
                    : GameParticipant::STATUS_BENCH;
            }

            $this->addOrUpdateParticipant($gameId, $userId, $status, false, $note);

            if ($ownsTransaction) {
                $this->connection->commit();
            }

            return $status;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Wypisuje gracza z ustawki i w razie zwolnienia miejsca awansuje pierwszą osobę z ławki.
     */
    public function leaveGame(int $gameId, int $userId): bool
    {
        return $this->leaveGameWithPromotion($gameId, $userId)['removed'];
    }

    /**
     * Wypisuje gracza z ustawki i zwraca ID ewentualnego gracza awansowanego z ławki do składu.
     *
     * @return array{removed: bool, promotedUserId: ?int}
     */
    public function leaveGameWithPromotion(int $gameId, int $userId): array
    {
        $ownsTransaction = !$this->connection->inTransaction();
        if ($ownsTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $deleteStatement = $this->connection->prepare(
                'DELETE FROM game_participants
                 WHERE game_id = :game_id AND user_id = :user_id
                 RETURNING status',
            );
            $deleteStatement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
            $deleteStatement->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $deleteStatement->execute();

            $deletedStatus = $deleteStatement->fetchColumn();
            if ($deletedStatus === false) {
                if ($ownsTransaction) {
                    $this->connection->commit();
                }

                return ['removed' => false, 'promotedUserId' => null];
            }

            $promotedUserId = null;
            if ($deletedStatus === GameParticipant::STATUS_SQUAD) {
                $promotedUserId = $this->promoteFirstBenchPlayer($gameId);
            }

            if ($ownsTransaction) {
                $this->connection->commit();
            }

            return ['removed' => true, 'promotedUserId' => $promotedUserId];
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Zwraca nieopłaconych uczestników w składzie ustawki wraz z ich e-mailem i preferencją notify_blik_pings.
     *
     * @return list<array{
     *     userId: int,
     *     nickname: string,
     *     email: string,
     *     notifyBlikPings: bool
     * }>
     */
    public function findUnpaidSquadMembersWithSettings(int $gameId, ?int $onlyUserId = null): array
    {
        $sql = "SELECT
                    u.id AS user_id,
                    u.nickname,
                    u.email,
                    COALESCE(us.notify_blik_pings, TRUE) AS notify_blik_pings
                FROM game_participants gp
                INNER JOIN users u ON u.id = gp.user_id
                LEFT JOIN user_settings us ON us.user_id = u.id
                WHERE gp.game_id = :game_id
                  AND gp.status = 'squad'
                  AND gp.is_paid = FALSE
                  AND u.is_banned = FALSE";

        if ($onlyUserId !== null && $onlyUserId > 0) {
            $sql .= ' AND gp.user_id = :only_user_id';
        }

        $sql .= ' ORDER BY gp.joined_at ASC, gp.id ASC';

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        if ($onlyUserId !== null && $onlyUserId > 0) {
            $statement->bindValue(':only_user_id', $onlyUserId, PDO::PARAM_INT);
        }
        $statement->execute();

        $results = [];
        foreach ($statement->fetchAll() as $row) {
            $results[] = [
                'userId' => (int) $row['user_id'],
                'nickname' => (string) $row['nickname'],
                'email' => (string) $row['email'],
                'notifyBlikPings' => (bool) ($row['notify_blik_pings'] ?? true),
            ];
        }

        return $results;
    }

    public function markPaid(int $gameId, int $userId, bool $isPaid = true): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE game_participants
             SET is_paid = :is_paid
             WHERE game_id = :game_id AND user_id = :user_id',
        );
        $statement->bindValue(':is_paid', $isPaid, PDO::PARAM_BOOL);
        $statement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * Pobiera zapisanych graczy (ze składu), którzy mają włączony alarm meczowy
     * i nie otrzymali jeszcze przypomnienia dla ustawki startującej w ciągu najbliższych $withinHours godz.
     *
     * @return list<array{
     *     participantId: int,
     *     userId: int,
     *     gameId: int,
     *     gameTitle: string,
     *     startsAt: string,
     *     pitchName: string,
     *     pitchAddress: string,
     *     userEmail: string,
     *     userNickname: string,
     *     costPerPerson: int,
     *     isPaid: bool
     * }>
     */
    public function findPendingMatchReminders(int $withinHours = 2): array
    {
        $safeHours = max(1, min(48, $withinHours));

        $statement = $this->connection->prepare(
            "SELECT
                 gp.id AS participant_id,
                 gp.user_id,
                 gp.is_paid,
                 g.id AS game_id,
                 g.title AS game_title,
                 g.starts_at,
                 g.total_cost,
                 g.players_limit,
                 p.name AS pitch_name,
                 p.street_address AS pitch_address,
                 p.city AS pitch_city,
                 u.email AS user_email,
                 u.nickname AS user_nickname
             FROM game_participants gp
             INNER JOIN games g ON g.id = gp.game_id
             INNER JOIN pitches p ON p.id = g.pitch_id
             INNER JOIN users u ON u.id = gp.user_id
             LEFT JOIN user_settings us ON us.user_id = u.id
             WHERE gp.status = 'squad'
               AND gp.reminder_sent_at IS NULL
               AND u.is_banned = FALSE
               AND COALESCE(us.notify_match_alarm, TRUE) = TRUE
               AND g.starts_at > CURRENT_TIMESTAMP
               AND g.starts_at <= (CURRENT_TIMESTAMP + (:within_hours * INTERVAL '1 hour'))
             ORDER BY g.starts_at ASC, gp.id ASC",
        );
        $statement->bindValue(':within_hours', $safeHours, PDO::PARAM_INT);
        $statement->execute();

        $results = [];
        foreach ($statement->fetchAll() as $row) {
            $totalCost = (int) ($row['total_cost'] ?? 0);
            $playersLimit = (int) ($row['players_limit'] ?? 0);
            $costPerPerson = ($totalCost > 0 && $playersLimit > 0)
                ? (int) ceil($totalCost / $playersLimit)
                : 0;
            $street = trim((string) ($row['pitch_address'] ?? ''));
            $city = trim((string) ($row['pitch_city'] ?? ''));
            $fullAddress = $city !== '' && !str_contains(mb_strtolower($street), mb_strtolower($city))
                ? $street . ', ' . $city
                : $street;

            $results[] = [
                'participantId' => (int) $row['participant_id'],
                'userId' => (int) $row['user_id'],
                'gameId' => (int) $row['game_id'],
                'gameTitle' => (string) $row['game_title'],
                'startsAt' => (string) $row['starts_at'],
                'pitchName' => (string) $row['pitch_name'],
                'pitchAddress' => $fullAddress,
                'userEmail' => (string) $row['user_email'],
                'userNickname' => (string) $row['user_nickname'],
                'costPerPerson' => $costPerPerson,
                'isPaid' => (bool) ($row['is_paid'] ?? false),
            ];
        }

        return $results;
    }

    public function markReminderSent(int $participantId): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE game_participants
             SET reminder_sent_at = CURRENT_TIMESTAMP
             WHERE id = :id AND reminder_sent_at IS NULL',
        );
        $statement->bindValue(':id', $participantId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    private function promoteFirstBenchPlayer(int $gameId): ?int
    {
        $promoteStatement = $this->connection->prepare(
            "UPDATE game_participants
             SET status = 'squad'
             WHERE id = (
                 SELECT id
                 FROM game_participants
                 WHERE game_id = :game_id AND status = 'bench'
                 ORDER BY joined_at ASC, id ASC
                 LIMIT 1
             )
             RETURNING user_id",
        );
        $promoteStatement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $promoteStatement->execute();

        $promotedUserId = $promoteStatement->fetchColumn();

        return $promotedUserId !== false ? (int) $promotedUserId : null;
    }
}
