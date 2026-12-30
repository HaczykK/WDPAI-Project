<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Pitch;
use PDO;

/**
 * Repozytorium dostępu do tabeli pitches w bazie PostgreSQL.
 */
final class PitchRepository
{
    private const BASE_SELECT = '
        SELECT id, name, short_label, sport_key, city, district, street_address,
               surface, has_lighting, notes, lat, lng, is_free, created_at
        FROM pitches
    ';

    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * @return list<Pitch>
     */
    public function findAll(): array
    {
        $statement = $this->connection->query(self::BASE_SELECT . ' ORDER BY id ASC');
        $rows = $statement !== false ? $statement->fetchAll() : [];

        return array_map(
            static fn (array $row): Pitch => Pitch::fromRow($row),
            $rows,
        );
    }

    public function findById(int $id): ?Pitch
    {
        $statement = $this->connection->prepare(
            self::BASE_SELECT . ' WHERE id = :id LIMIT 1',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? Pitch::fromRow($row) : null;
    }

    /**
     * Zwraca mapę obiektów [id => Pitch] dla podanych identyfikatorów (bez zapytań N+1).
     *
     * @param list<int> $ids
     * @return array<int, Pitch>
     */
    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            $ids,
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $statement = $this->connection->prepare(
            self::BASE_SELECT . ' WHERE id IN (' . $placeholders . ')',
        );

        foreach ($cleanIds as $index => $id) {
            $statement->bindValue($index + 1, $id, PDO::PARAM_INT);
        }

        $statement->execute();

        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $pitch = Pitch::fromRow($row);
            $pitchId = $pitch->getId();
            if ($pitchId !== null) {
                $result[$pitchId] = $pitch;
            }
        }

        return $result;
    }

    /**
     * Wyszukuje istniejący obiekt pasujący do adresu lub nazwy, dyscypliny
     * oraz (opcjonalnie) zbliżonych współrzędnych GPS.
     */
    public function findMatching(
        string $locationText,
        string $sportKey,
        ?float $lat = null,
        ?float $lng = null,
    ): ?Pitch {
        $normalized = trim($locationText);
        if ($normalized === '') {
            return null;
        }

        $sql = self::BASE_SELECT . "
            WHERE sport_key = :sport_key
              AND (
                  LOWER(street_address) = LOWER(:location)
                  OR LOWER(name) = LOWER(:location)
                  OR LOWER(street_address || ', ' || city) = LOWER(:location)
              )";

        if ($lat !== null && $lng !== null) {
            $sql .= '
              AND ABS(lat - :lat) <= 0.0015
              AND ABS(lng - :lng) <= 0.0020';
        }

        $sql .= '
            ORDER BY id ASC
            LIMIT 1';

        $statement = $this->connection->prepare($sql);
        $statement->bindValue(':sport_key', $sportKey, PDO::PARAM_STR);
        $statement->bindValue(':location', $normalized, PDO::PARAM_STR);

        if ($lat !== null && $lng !== null) {
            $statement->bindValue(':lat', $lat);
            $statement->bindValue(':lng', $lng);
        }

        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? Pitch::fromRow($row) : null;
    }

    public function create(Pitch $pitch): Pitch
    {
        $statement = $this->connection->prepare(
            'INSERT INTO pitches (
                name,
                short_label,
                sport_key,
                city,
                district,
                street_address,
                surface,
                has_lighting,
                notes,
                lat,
                lng,
                is_free
            ) VALUES (
                :name,
                :short_label,
                :sport_key,
                :city,
                :district,
                :street_address,
                :surface,
                :has_lighting,
                :notes,
                :lat,
                :lng,
                :is_free
            )
            RETURNING id, name, short_label, sport_key, city, district, street_address,
                      surface, has_lighting, notes, lat, lng, is_free, created_at',
        );

        $district = $pitch->getDistrict();
        $surface = $pitch->getSurface();
        $notes = $pitch->getNotes();

        $statement->bindValue(':name', $pitch->getName(), PDO::PARAM_STR);
        $statement->bindValue(':short_label', $pitch->getShortLabel(), PDO::PARAM_STR);
        $statement->bindValue(':sport_key', $pitch->getSportKey(), PDO::PARAM_STR);
        $statement->bindValue(':city', $pitch->getCity(), PDO::PARAM_STR);
        $statement->bindValue(':district', $district, $district === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':street_address', $pitch->getStreetAddress(), PDO::PARAM_STR);
        $statement->bindValue(':surface', $surface, $surface === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':has_lighting', $pitch->hasLighting(), PDO::PARAM_BOOL);
        $statement->bindValue(':notes', $notes, $notes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':lat', $pitch->getLat());
        $statement->bindValue(':lng', $pitch->getLng());
        $statement->bindValue(':is_free', $pitch->isFree(), PDO::PARAM_BOOL);

        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? Pitch::fromRow($row) : $pitch;
    }
}
