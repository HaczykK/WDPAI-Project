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

    public function countByUserId(int $userId): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM game_participants WHERE user_id = :user_id',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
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

                return false;
            }

            if ($deletedStatus === GameParticipant::STATUS_SQUAD) {
                $this->promoteFirstBenchPlayer($gameId);
            }

            if ($ownsTransaction) {
                $this->connection->commit();
            }

            return true;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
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

    private function promoteFirstBenchPlayer(int $gameId): void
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
             )",
        );
        $promoteStatement->bindValue(':game_id', $gameId, PDO::PARAM_INT);
        $promoteStatement->execute();
    }
}
