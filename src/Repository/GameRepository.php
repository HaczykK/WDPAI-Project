<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Game;
use App\Model\Pitch;
use App\Model\User;
use PDO;

/**
 * Repozytorium dostępu do tabeli games oraz powiązanych zestawień spotów i składów.
 */
final class GameRepository
{
    private const GAME_COLUMNS = '
        g.id, g.organizer_id, g.pitch_id, g.title, g.sport_key, g.starts_at,
        g.duration_minutes, g.players_limit, g.total_cost, g.visibility, g.join_code_hash,
        g.description, g.equipment, g.reservation_code, g.alert_banner,
        g.organizer_note, g.is_featured, g.created_at, g.updated_at
    ';

    private const ENRICHED_SELECT = '
        SELECT
            g.id, g.organizer_id, g.pitch_id, g.title, g.sport_key, g.starts_at,
            g.duration_minutes, g.players_limit, g.total_cost, g.visibility, g.join_code_hash,
            g.description, g.equipment, g.reservation_code, g.alert_banner,
            g.organizer_note, g.is_featured, g.created_at, g.updated_at,
            p.id AS pitch_row_id, p.name AS pitch_name, p.short_label AS pitch_short_label,
            p.sport_key AS pitch_sport_key, p.city AS pitch_city, p.district AS pitch_district,
            p.street_address AS pitch_street_address, p.surface AS pitch_surface,
            p.has_lighting AS pitch_has_lighting, p.notes AS pitch_notes,
            p.lat AS pitch_lat, p.lng AS pitch_lng, p.is_free AS pitch_is_free,
            p.created_at AS pitch_created_at,
            u.nickname AS organizer_nickname,
            u.email AS organizer_email,
            u.role AS organizer_role,
            u.level AS organizer_level,
            u.xp AS organizer_xp,
            u.bio AS organizer_bio,
            u.avatar_path AS organizer_avatar_path,
            us.blik_number AS organizer_blik,
            COALESCE(COUNT(gp.id) FILTER (WHERE gp.status = \'squad\'), 0) AS squad_count,
            COALESCE(COUNT(gp.id) FILTER (WHERE gp.status = \'bench\'), 0) AS bench_count
        FROM games g
        INNER JOIN pitches p ON p.id = g.pitch_id
        INNER JOIN users u ON u.id = g.organizer_id
        LEFT JOIN user_settings us ON us.user_id = u.id
        LEFT JOIN game_participants gp ON gp.game_id = g.id
    ';

    private const ENRICHED_GROUP_BY = '
        GROUP BY g.id, p.id, u.id, us.user_id
    ';

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * Wykonuje przekazaną operację w transakcji PostgreSQL.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function runInTransaction(callable $callback): mixed
    {
        $ownsTransaction = !$this->connection->inTransaction();
        if ($ownsTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $result = $callback();

            if ($ownsTransaction) {
                $this->connection->commit();
            }

            return $result;
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function findById(int $id): ?Game
    {
        $statement = $this->connection->prepare(
            'SELECT ' . self::GAME_COLUMNS . ' FROM games g WHERE g.id = :id LIMIT 1',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? Game::fromRow($row) : null;
    }

    /**
     * Pobiera szczegóły ustawki wraz z obiektem, organizatorem i liczbą miejsc.
     *
     * @return array{
     *     game: Game,
     *     pitch: Pitch,
     *     organizer: User,
     *     organizerBlik: ?string,
     *     squadCount: int,
     *     benchCount: int
     * }|null
     */
    public function findDetailsById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            self::ENRICHED_SELECT . ' WHERE g.id = :id ' . self::ENRICHED_GROUP_BY . ' LIMIT 1',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrateEnrichedRow($row) : null;
    }

    /**
     * Pobiera nadchodzące ustawki (domyślnie tylko publiczne, opcjonalnie także prywatne lobby)
     * z filtrowaniem po dyscyplinie, frazie, zerowym koszcie oraz dostępności wolnych miejsc.
     *
     * @return list<array{
     *     game: Game,
     *     pitch: Pitch,
     *     organizer: User,
     *     organizerBlik: ?string,
     *     squadCount: int,
     *     benchCount: int
     * }>
     */
    public function findUpcomingPublic(
        ?string $sportKey = null,
        string $searchQuery = '',
        ?int $limit = null,
        bool $onlyFree = false,
        bool $onlyAvailable = false,
        bool $includePrivate = false,
    ): array {
        $conditions = [
            "(g.starts_at + (g.duration_minutes * INTERVAL '1 minute')) >= CURRENT_TIMESTAMP",
        ];

        if (!$includePrivate) {
            $conditions[] = "g.visibility = 'public'";
        }
        $params = [];

        if ($sportKey !== null && $sportKey !== '' && $sportKey !== 'all') {
            $conditions[] = 'g.sport_key = :sport_key';
            $params[':sport_key'] = [$sportKey, PDO::PARAM_STR];
        }

        $trimmedQuery = trim($searchQuery);
        if ($trimmedQuery !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $trimmedQuery);
            $conditions[] = "CONCAT_WS(' ', g.title, g.description, p.name, p.street_address, p.district) ILIKE :query ESCAPE '\\'";
            $params[':query'] = ['%' . $escaped . '%', PDO::PARAM_STR];
        }

        if ($onlyFree) {
            $conditions[] = 'g.total_cost = 0';
        }

        $sql = self::ENRICHED_SELECT
            . ' WHERE ' . implode(' AND ', $conditions)
            . self::ENRICHED_GROUP_BY;

        if ($onlyAvailable) {
            $sql .= " HAVING COALESCE(COUNT(gp.id) FILTER (WHERE gp.status = 'squad'), 0) < g.players_limit";
        }

        $sql .= ' ORDER BY g.starts_at ASC, g.id ASC';

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT :limit';
        }

        $statement = $this->connection->prepare($sql);
        foreach ($params as $name => [$value, $type]) {
            $statement->bindValue($name, $value, $type);
        }

        if ($limit !== null && $limit > 0) {
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        }

        $statement->execute();

        return array_map(
            fn (array $row): array => $this->hydrateEnrichedRow($row),
            $statement->fetchAll(),
        );
    }

    /**
     * Pobiera wszystkie ustawki w bazie (publiczne i prywatne) na potrzeby panelu moderatora.
     *
     * @return list<array{
     *     game: Game,
     *     pitch: Pitch,
     *     organizer: User,
     *     organizerBlik: ?string,
     *     squadCount: int,
     *     benchCount: int
     * }>
     */
    public function findAllForModeration(): array
    {
        $sql = self::ENRICHED_SELECT
            . self::ENRICHED_GROUP_BY
            . ' ORDER BY g.starts_at ASC, g.id ASC';

        $statement = $this->connection->query($sql);
        if ($statement === false) {
            return [];
        }

        return array_map(
            fn (array $row): array => $this->hydrateEnrichedRow($row),
            $statement->fetchAll(),
        );
    }

    /**
     * Pobiera aktywne ustawki powiązane z graczem:
     * nadchodzące/trwające ORAZ zakończone, jeśli nadal mają nierozliczone zrzutki BLIK.
     *
     * @return list<array{
     *     game: Game,
     *     pitch: Pitch,
     *     organizer: User,
     *     organizerBlik: ?string,
     *     squadCount: int,
     *     benchCount: int
     * }>
     */
    public function findForUser(int $userId): array
    {
        $sql = self::ENRICHED_SELECT . "
            WHERE (
                g.organizer_id = :user_id
                OR EXISTS (
                    SELECT 1
                    FROM game_participants gp_filter
                    WHERE gp_filter.game_id = g.id
                      AND gp_filter.user_id = :user_id_exists
                )
            )
            AND (
                (g.starts_at + (g.duration_minutes * INTERVAL '1 minute')) >= CURRENT_TIMESTAMP
                OR (
                    g.total_cost > 0
                    AND EXISTS (
                        SELECT 1
                        FROM game_participants gp_unpaid
                        WHERE gp_unpaid.game_id = g.id
                          AND gp_unpaid.status = 'squad'
                          AND gp_unpaid.is_paid = FALSE
                    )
                )
            )
            " . self::ENRICHED_GROUP_BY . '
            ORDER BY g.starts_at ASC, g.id ASC';

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':user_id_exists', $userId, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            fn (array $row): array => $this->hydrateEnrichedRow($row),
            $statement->fetchAll(),
        );
    }

    public function countByOrganizerId(int $userId): int
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM games WHERE organizer_id = :user_id',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function create(Game $game): Game
    {
        $statement = $this->connection->prepare(
            'INSERT INTO games (
                organizer_id,
                pitch_id,
                title,
                sport_key,
                starts_at,
                duration_minutes,
                players_limit,
                total_cost,
                visibility,
                join_code_hash,
                description,
                equipment,
                reservation_code,
                alert_banner,
                organizer_note,
                is_featured
            ) VALUES (
                :organizer_id,
                :pitch_id,
                :title,
                :sport_key,
                :starts_at,
                :duration_minutes,
                :players_limit,
                :total_cost,
                :visibility,
                :join_code_hash,
                :description,
                :equipment,
                :reservation_code,
                :alert_banner,
                :organizer_note,
                :is_featured
            )
            RETURNING id, organizer_id, pitch_id, title, sport_key, starts_at,
                      duration_minutes, players_limit, total_cost, visibility, join_code_hash,
                      description, equipment, reservation_code, alert_banner,
                      organizer_note, is_featured, created_at, updated_at',
        );

        $statement->bindValue(':organizer_id', $game->getOrganizerId(), PDO::PARAM_INT);
        $statement->bindValue(':pitch_id', $game->getPitchId(), PDO::PARAM_INT);
        $statement->bindValue(':title', $game->getTitle(), PDO::PARAM_STR);
        $statement->bindValue(':sport_key', $game->getSportKey(), PDO::PARAM_STR);
        $statement->bindValue(':starts_at', $game->getStartsAt(), PDO::PARAM_STR);
        $statement->bindValue(':duration_minutes', $game->getDurationMinutes(), PDO::PARAM_INT);
        $statement->bindValue(':players_limit', $game->getPlayersLimit(), PDO::PARAM_INT);
        $statement->bindValue(':total_cost', $game->getTotalCost(), PDO::PARAM_INT);
        $statement->bindValue(':visibility', $game->getVisibility(), PDO::PARAM_STR);
        $this->bindNullableString($statement, ':join_code_hash', $game->getJoinCodeHash());
        $this->bindNullableString($statement, ':description', $game->getDescription());
        $this->bindNullableString($statement, ':equipment', $game->getEquipment());
        $this->bindNullableString($statement, ':reservation_code', $game->getReservationCode());
        $this->bindNullableString($statement, ':alert_banner', $game->getAlertBanner());
        $this->bindNullableString($statement, ':organizer_note', $game->getOrganizerNote());
        $statement->bindValue(':is_featured', $game->isFeatured(), PDO::PARAM_BOOL);

        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? Game::fromRow($row) : $game;
    }

    public function delete(int $id): bool
    {
        $statement = $this->connection->prepare('DELETE FROM games WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{
     *     game: Game,
     *     pitch: Pitch,
     *     organizer: User,
     *     organizerBlik: ?string,
     *     squadCount: int,
     *     benchCount: int
     * }
     */
    private function hydrateEnrichedRow(array $row): array
    {
        $game = Game::fromRow($row);

        $pitch = Pitch::fromRow([
            'id' => $row['pitch_row_id'] ?? $row['pitch_id'] ?? null,
            'name' => $row['pitch_name'] ?? '',
            'short_label' => $row['pitch_short_label'] ?? '',
            'sport_key' => $row['pitch_sport_key'] ?? $row['sport_key'] ?? 'football',
            'city' => $row['pitch_city'] ?? 'Kraków',
            'district' => $row['pitch_district'] ?? null,
            'street_address' => $row['pitch_street_address'] ?? '',
            'surface' => $row['pitch_surface'] ?? null,
            'has_lighting' => $row['pitch_has_lighting'] ?? false,
            'notes' => $row['pitch_notes'] ?? null,
            'lat' => $row['pitch_lat'] ?? 50.0647,
            'lng' => $row['pitch_lng'] ?? 19.9165,
            'is_free' => $row['pitch_is_free'] ?? true,
            'created_at' => $row['pitch_created_at'] ?? null,
        ]);

        $organizer = User::fromRow([
            'id' => $row['organizer_id'] ?? null,
            'nickname' => $row['organizer_nickname'] ?? '',
            'email' => $row['organizer_email'] ?? '',
            'role' => $row['organizer_role'] ?? User::ROLE_PLAYER,
            'level' => $row['organizer_level'] ?? 1,
            'xp' => $row['organizer_xp'] ?? 0,
            'bio' => $row['organizer_bio'] ?? null,
            'avatar_path' => $row['organizer_avatar_path'] ?? null,
        ]);

        $rawBlik = isset($row['organizer_blik']) ? trim((string) $row['organizer_blik']) : '';

        return [
            'game' => $game,
            'pitch' => $pitch,
            'organizer' => $organizer,
            'organizerBlik' => $rawBlik !== '' ? $rawBlik : null,
            'squadCount' => (int) ($row['squad_count'] ?? 0),
            'benchCount' => (int) ($row['bench_count'] ?? 0),
        ];
    }

    private function bindNullableString(\PDOStatement $statement, string $param, ?string $value): void
    {
        $statement->bindValue($param, $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    }
}
