<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Game;
use App\Model\GameParticipant;
use App\Model\Pitch;
use App\Repository\GameParticipantRepository;
use App\Repository\GameRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;

final class RegionController extends AppController
{
    private const CENTER_LAT = 50.0647;
    private const CENTER_LNG = 19.9165;

    public function __construct(
        private AuthService $authService,
        private UserSettingsRepository $userSettingsRepository,
        private GameRepository $gameRepository,
        private GameParticipantRepository $gameParticipantRepository,
    ) {
    }

    public function show(): void
    {
        $user = $this->authService->requireAuthenticated();
        $userId = (int) $user->getId();
        $settings = $this->userSettingsRepository->findOrDefaultByUserId($userId);

        $categories = ['all' => 'Wszystkie'] + Game::SPORT_LABELS;
        $filters = $this->parseFilters($settings->getSearchRadius(), $categories);
        $dataset = $this->buildRegionDataset($filters, $userId);

        $this->render('region', [
            'pageTitle' => 'DoGrywka - Rejon',
            'activeNav' => 'region',
            'player' => [
                'nickname' => $user->getNickname(),
                'avatarPath' => $user->getAvatarPath(),
                'level' => $user->getLevel(),
            ],
            'regionMeta' => [
                'searchRadius' => $filters['radiusKm'],
                'centerLat' => $filters['originLat'],
                'centerLng' => $filters['originLng'],
                'totalSpotsCount' => $dataset['totalSpotsCount'],
                'playersInGameCount' => $dataset['playersInGameCount'],
            ],
            'categories' => $categories,
            'categoryCounts' => $dataset['categoryCounts'],
            'searchQuery' => $filters['q'],
            'selectedSport' => $filters['sport'],
            'onlyFree' => $filters['onlyFree'],
            'onlyAvailable' => $filters['onlyAvailable'],
            'withinRadius' => $filters['withinRadius'],
            'featuredSpot' => $dataset['featuredSpot'],
            'otherSpots' => $dataset['otherSpots'],
            'mapSpots' => $dataset['spots'],
        ]);
    }

    /**
     * Endpoint JSON (GET /api/games) dla dynamicznego filtrowania mapy i listy w /region.
     */
    public function apiGames(): void
    {
        $user = $this->requireApiUser($this->authService);
        if ($user === null) {
            return;
        }

        $userId = (int) $user->getId();
        $settings = $this->userSettingsRepository->findOrDefaultByUserId($userId);
        $categories = ['all' => 'Wszystkie'] + Game::SPORT_LABELS;
        $filters = $this->parseFilters($settings->getSearchRadius(), $categories);
        $dataset = $this->buildRegionDataset($filters, $userId);

        $this->json([
            'ok' => true,
            'filters' => $filters,
            'meta' => [
                'totalSpotsCount' => $dataset['totalSpotsCount'],
                'filteredSpotsCount' => count($dataset['spots']),
                'playersInGameCount' => $dataset['playersInGameCount'],
                'searchRadius' => $filters['radiusKm'],
            ],
            'categoryCounts' => $dataset['categoryCounts'],
            'featuredSpot' => $dataset['featuredSpot'],
            'otherSpots' => $dataset['otherSpots'],
            'spots' => $dataset['spots'],
        ]);
    }

    /**
     * @param array<string, string> $categories
     * @return array{
     *     q: string,
     *     sport: string,
     *     onlyFree: bool,
     *     onlyAvailable: bool,
     *     withinRadius: bool,
     *     radiusKm: int,
     *     originLat: float,
     *     originLng: float
     * }
     */
    private function parseFilters(int $defaultRadiusKm, array $categories): array
    {
        $searchQuery = trim((string) ($_GET['q'] ?? ''));
        $selectedSport = trim((string) ($_GET['sport'] ?? 'all'));
        if (!array_key_exists($selectedSport, $categories)) {
            $selectedSport = 'all';
        }

        $onlyFree = $this->parseBoolParam($_GET['free'] ?? null, false);
        $onlyAvailable = $this->parseBoolParam($_GET['available'] ?? null, false);
        $withinRadius = $this->parseBoolParam($_GET['within_radius'] ?? null, true);

        $radiusKm = $defaultRadiusKm;
        $rawRadius = $_GET['radius'] ?? null;
        if (is_string($rawRadius) && ctype_digit($rawRadius)) {
            $parsedRadius = (int) $rawRadius;
            if ($parsedRadius >= 1 && $parsedRadius <= 50) {
                $radiusKm = $parsedRadius;
            }
        }

        $originLat = self::CENTER_LAT;
        $originLng = self::CENTER_LNG;
        $rawLat = $_GET['lat'] ?? null;
        $rawLng = $_GET['lng'] ?? null;
        if (is_numeric($rawLat) && is_numeric($rawLng)) {
            $lat = (float) $rawLat;
            $lng = (float) $rawLng;
            if ($lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0) {
                $originLat = $lat;
                $originLng = $lng;
            }
        }

        return [
            'q' => $searchQuery,
            'sport' => $selectedSport,
            'onlyFree' => $onlyFree,
            'onlyAvailable' => $onlyAvailable,
            'withinRadius' => $withinRadius,
            'radiusKm' => $radiusKm,
            'originLat' => $originLat,
            'originLng' => $originLng,
        ];
    }

    /**
     * @param array{
     *     q: string,
     *     sport: string,
     *     onlyFree: bool,
     *     onlyAvailable: bool,
     *     withinRadius: bool,
     *     radiusKm: int,
     *     originLat: float,
     *     originLng: float
     * } $filters
     * @return array{
     *     spots: list<array<string, mixed>>,
     *     featuredSpot: array<string, mixed>|null,
     *     otherSpots: list<array<string, mixed>>,
     *     categoryCounts: array<string, int>,
     *     totalSpotsCount: int,
     *     playersInGameCount: int
     * }
     */
    private function buildRegionDataset(array $filters, int $userId): array
    {
        $originLat = $filters['originLat'];
        $originLng = $filters['originLng'];
        $maxDistanceMeters = $filters['radiusKm'] * 1000;

        $baseRows = $this->gameRepository->findUpcomingPublic(
            sportKey: null,
            searchQuery: $filters['q'],
            limit: null,
            onlyFree: $filters['onlyFree'],
            onlyAvailable: $filters['onlyAvailable'],
            includePrivate: true,
        );

        $gameIds = array_values(array_filter(
            array_map(
                static fn (array $row): int => (int) ($row['game']->getId() ?? 0),
                $baseRows,
            ),
            static fn (int $id): bool => $id > 0,
        ));
        $participationMap = $this->gameParticipantRepository->findUserParticipationMap($userId, $gameIds);

        $baseSpots = array_map(
            fn (array $row): array => $this->mapGameRowToSpot(
                $row['game'],
                $row['pitch'],
                $row['squadCount'],
                $originLat,
                $originLng,
                $participationMap[(int) ($row['game']->getId() ?? 0)] ?? null,
            ),
            $baseRows,
        );

        if ($filters['withinRadius']) {
            $baseSpots = array_values(array_filter(
                $baseSpots,
                static fn (array $spot): bool => (int) $spot['distanceMeters'] <= $maxDistanceMeters,
            ));
        }

        $categoryCounts = $this->countByCategory($baseSpots);

        $filteredSpots = $filters['sport'] === 'all'
            ? $baseSpots
            : array_values(array_filter(
                $baseSpots,
                static fn (array $spot): bool => (string) $spot['sportKey'] === $filters['sport'],
            ));

        $featuredSpot = $this->pickFeaturedSpot($filteredSpots);
        $otherSpots = array_values(array_filter(
            $filteredSpots,
            static fn (array $spot): bool => $featuredSpot === null || $spot['id'] !== $featuredSpot['id'],
        ));

        $playersInGameCount = array_sum(array_map(
            static fn (array $spot): int => (int) $spot['slotsFilled'],
            $filteredSpots,
        ));

        return [
            'spots' => $filteredSpots,
            'featuredSpot' => $featuredSpot,
            'otherSpots' => $otherSpots,
            'categoryCounts' => $categoryCounts,
            'totalSpotsCount' => count($filteredSpots),
            'playersInGameCount' => $playersInGameCount,
        ];
    }

    private function parseBoolParam(mixed $raw, bool $default): bool
    {
        if ($raw === null || $raw === '') {
            return $default;
        }

        $normalized = strtolower(trim((string) $raw));
        if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        return $default;
    }

    /**
     * @param list<array<string, mixed>> $spots
     * @return array<string, mixed>|null
     */
    private function pickFeaturedSpot(array $spots): ?array
    {
        foreach ($spots as $spot) {
            if (!empty($spot['isFeatured']) && empty($spot['isPrivate'])) {
                return $spot;
            }
        }

        foreach ($spots as $spot) {
            if (empty($spot['isPrivate'])) {
                return $spot;
            }
        }

        return $spots[0] ?? null;
    }

    /**
     * @param list<array<string, mixed>> $spots
     * @return array<string, int>
     */
    private function countByCategory(array $spots): array
    {
        $counts = ['all' => count($spots)];

        foreach ($spots as $spot) {
            $key = (string) $spot['sportKey'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapGameRowToSpot(
        Game $game,
        Pitch $pitch,
        int $squadCount,
        float $originLat,
        float $originLng,
        ?string $myStatus,
    ): array {
        $sportKey = $game->getSportKey();
        $slotsTotal = $game->getPlayersLimit();
        $missing = max(0, $slotsTotal - $squadCount);
        $costPerPerson = $game->getCostPerPerson();
        $startsAt = $game->getStartsAtDateTime();
        $isJoined = $myStatus === GameParticipant::STATUS_SQUAD || $myStatus === GameParticipant::STATUS_BENCH;
        $distanceMeters = $this->calculateDistanceMeters(
            $originLat,
            $originLng,
            $pitch->getLat(),
            $pitch->getLng(),
        );

        $badgeTone = match (true) {
            $missing > 0 && $missing <= 2 => 'primary',
            $missing > 2 => 'accent',
            default => 'neutral',
        };

        $facilityParts = array_filter([
            $pitch->getSurface(),
            $pitch->hasLighting() ? 'Oświetlenie włączone' : null,
            $pitch->getNotes(),
        ]);

        return [
            'id' => (int) $game->getId(),
            'gameId' => (int) $game->getId(),
            'pitchId' => (int) $pitch->getId(),
            'isFeatured' => $game->isFeatured(),
            'visibility' => $game->getVisibility(),
            'isPrivate' => $game->isPrivate(),
            'hasLighting' => $pitch->hasLighting(),
            'myStatus' => $myStatus,
            'isJoined' => $isJoined,
            'sportKey' => $sportKey,
            'sportLabel' => $game->getSportLabel(),
            'sportIcon' => $this->sportIconFor($sportKey),
            'badgeTone' => $badgeTone,
            'title' => $game->getTitle(),
            'shortPinLabel' => $pitch->getShortLabel(),
            'address' => $pitch->getFullAddress(),
            'facilityNote' => implode(' • ', $facilityParts),
            'description' => $game->getDescription() ?? '',
            'distanceMeters' => $distanceMeters,
            'distanceLabel' => $this->formatDistanceMeters($distanceMeters),
            'startTime' => $startsAt?->format('H:i') ?? '18:00',
            'slotsFilled' => $squadCount,
            'slotsTotal' => $slotsTotal,
            'slotsMissing' => $missing,
            'costPerPerson' => $costPerPerson,
            'costLabel' => $costPerPerson > 0
                ? $costPerPerson . ' PLN'
                : ($pitch->isFree() ? '0 PLN // FREE ORLIK' : '0 PLN'),
            'lat' => $pitch->getLat(),
            'lng' => $pitch->getLng(),
        ];
    }

    private function sportIconFor(string $sportKey): string
    {
        return match ($sportKey) {
            'football' => '⚽',
            'basketball' => '🏀',
            'volleyball' => '🏐',
            'boardgames' => '🎲',
            'pingpong' => '🏓',
            'running' => '🏃',
            default => '🏟️',
        };
    }

    private function calculateDistanceMeters(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
    ): int {
        $earthRadiusMeters = 6371000.0;
        $dLat = deg2rad($toLat - $fromLat);
        $dLng = deg2rad($toLng - $fromLng);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($dLng / 2) ** 2;

        return (int) round(2 * $earthRadiusMeters * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function formatDistanceMeters(int $meters): string
    {
        if ($meters < 1000) {
            return max(10, (int) round($meters / 10) * 10) . ' m';
        }

        return number_format($meters / 1000, 1, '.', '') . ' km';
    }
}
