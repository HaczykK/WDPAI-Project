<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Game;
use App\Model\Pitch;
use App\Model\User;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;

final class RegionController extends AppController
{
    private const CENTER_LAT = 50.0647;
    private const CENTER_LNG = 19.9165;

    public function __construct(
        private AuthService $authService,
        private UserRepository $userRepository,
        private UserSettingsRepository $userSettingsRepository,
        private GameRepository $gameRepository,
    ) {
    }

    public function show(): void
    {
        $user = $this->authService->requireAuthenticated();
        $userId = (int) $user->getId();
        $settings = $this->userSettingsRepository->findOrDefaultByUserId($userId);
        $moderator = $this->userRepository->findFirstByRole(User::ROLE_MODERATOR);

        $searchQuery = trim((string) ($_GET['q'] ?? ''));
        $selectedSport = trim((string) ($_GET['sport'] ?? 'all'));

        $categories = ['all' => 'Wszystkie'] + Game::SPORT_LABELS;
        if (!array_key_exists($selectedSport, $categories)) {
            $selectedSport = 'all';
        }

        $allRows = $this->gameRepository->findUpcomingPublic();
        $allSpots = array_map(
            fn (array $row): array => $this->mapGameRowToSpot($row['game'], $row['pitch'], $row['squadCount']),
            $allRows,
        );

        $filteredRows = ($selectedSport === 'all' && $searchQuery === '')
            ? $allRows
            : $this->gameRepository->findUpcomingPublic($selectedSport, $searchQuery);

        $filteredSpots = array_map(
            fn (array $row): array => $this->mapGameRowToSpot($row['game'], $row['pitch'], $row['squadCount']),
            $filteredRows,
        );

        $featuredSpot = $this->pickFeaturedSpot($filteredSpots);

        $otherSpots = array_values(array_filter(
            $filteredSpots,
            static fn (array $spot): bool => $featuredSpot === null || $spot['id'] !== $featuredSpot['id'],
        ));

        $playersInGameCount = array_sum(array_map(
            static fn (array $spot): int => (int) $spot['slotsFilled'],
            $allSpots,
        ));

        $this->render('region', [
            'pageTitle' => 'DoGrywka - Rejon',
            'activeNav' => 'region',
            'player' => [
                'nickname' => $user->getNickname(),
                'level' => $user->getLevel(),
            ],
            'regionMeta' => [
                'cityShort' => $settings->getCity(),
                'searchRadius' => $settings->getSearchRadius(),
                'city' => $settings->getCity() . ', ' . $settings->getDistrict(),
                'centerLat' => self::CENTER_LAT,
                'centerLng' => self::CENTER_LNG,
                'lighting' => 'Włączone (do 22:30)',
                'moderator' => ($moderator?->getNickname() ?? 'Mlody_Koks') . ' (On-Duty)',
                'totalSpotsCount' => count($allSpots),
                'playersInGameCount' => $playersInGameCount,
            ],
            'categories' => $categories,
            'categoryCounts' => $this->countByCategory($allSpots),
            'searchQuery' => $searchQuery,
            'selectedSport' => $selectedSport,
            'featuredSpot' => $featuredSpot,
            'otherSpots' => $otherSpots,
            'mapSpots' => $filteredSpots,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $spots
     * @return array<string, mixed>|null
     */
    private function pickFeaturedSpot(array $spots): ?array
    {
        foreach ($spots as $spot) {
            if (!empty($spot['isFeatured'])) {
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
    private function mapGameRowToSpot(Game $game, Pitch $pitch, int $squadCount): array
    {
        $sportKey = $game->getSportKey();
        $slotsTotal = $game->getPlayersLimit();
        $missing = max(0, $slotsTotal - $squadCount);
        $costPerPerson = $game->getCostPerPerson();
        $startsAt = $game->getStartsAtDateTime();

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
            'sportKey' => $sportKey,
            'sportLabel' => $game->getSportLabel(),
            'sportIcon' => $this->sportIconFor($sportKey),
            'badgeTone' => $badgeTone,
            'title' => $game->getTitle(),
            'shortPinLabel' => $pitch->getShortLabel(),
            'address' => $pitch->getFullAddress(),
            'facilityNote' => implode(' • ', $facilityParts),
            'description' => $game->getDescription() ?? '',
            'distanceLabel' => $this->formatApproxDistance($pitch->getLat(), $pitch->getLng()),
            'startTime' => $startsAt?->format('H:i') ?? '18:00',
            'slotsFilled' => $squadCount,
            'slotsTotal' => $slotsTotal,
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

    private function formatApproxDistance(float $lat, float $lng): string
    {
        $earthRadiusMeters = 6371000.0;
        $dLat = deg2rad($lat - self::CENTER_LAT);
        $dLng = deg2rad($lng - self::CENTER_LNG);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad(self::CENTER_LAT)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $meters = (int) round(2 * $earthRadiusMeters * atan2(sqrt($a), sqrt(1 - $a)));

        if ($meters < 1000) {
            return max(10, (int) round($meters / 10) * 10) . ' m';
        }

        return number_format($meters / 1000, 1, '.', '') . ' km';
    }
}
