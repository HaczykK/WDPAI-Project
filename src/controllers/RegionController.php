<?php

declare(strict_types=1);

namespace App\Controller;

final class RegionController extends AppController
{
    public function show(): void
    {
        $allSpots = $this->getMockSpots();
        $searchQuery = trim((string) ($_GET['q'] ?? ''));
        $selectedSport = trim((string) ($_GET['sport'] ?? 'all'));

        $categories = [
            'all' => 'Wszystkie',
            'football' => 'Piłka nożna',
            'basketball' => 'Koszykówka',
            'volleyball' => 'Siatkówka',
            'boardgames' => 'Planszówki',
        ];

        if (!array_key_exists($selectedSport, $categories)) {
            $selectedSport = 'all';
        }

        $filteredSpots = $this->filterSpots($allSpots, $searchQuery, $selectedSport);
        $featuredSpot = $this->pickFeaturedSpot($filteredSpots);

        $otherSpots = array_values(array_filter(
            $filteredSpots,
            static fn (array $spot): bool => $featuredSpot === null || $spot['id'] !== $featuredSpot['id'],
        ));

        $this->render('region', [
            'pageTitle' => 'DoGrywka - Rejon',
            'activeNav' => 'region',
            'player' => [
                'nickname' => 'Kapi',
                'level' => 7,
            ],
            'regionMeta' => [
                'sector' => 'Rejon 04',
                'city' => 'Warszawa, Praga-Północ',
                'centerLat' => 52.2555,
                'centerLng' => 21.0365,
                'lighting' => 'Włączone (do 22:30)',
                'moderator' => 'Młody_Koks (On-Duty)',
                'totalSpotsCount' => count($allSpots),
                'playersInGameCount' => 28,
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

    private function filterSpots(array $spots, string $query, string $sport): array
    {
        $needle = mb_strtolower($query);

        return array_values(array_filter(
            $spots,
            static function (array $spot) use ($needle, $sport): bool {
                if ($sport !== 'all' && $spot['sportKey'] !== $sport) {
                    return false;
                }

                if ($needle === '') {
                    return true;
                }

                $haystack = mb_strtolower(
                    $spot['title'] . ' ' . $spot['address'] . ' ' . $spot['description'] . ' ' . $spot['sportLabel'],
                );

                return str_contains($haystack, $needle);
            },
        ));
    }

    private function pickFeaturedSpot(array $spots): ?array
    {
        foreach ($spots as $spot) {
            if (!empty($spot['isFeatured'])) {
                return $spot;
            }
        }

        return $spots[0] ?? null;
    }

    private function countByCategory(array $spots): array
    {
        $counts = ['all' => count($spots)];

        foreach ($spots as $spot) {
            $key = (string) $spot['sportKey'];
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    private function getMockSpots(): array
    {
        return [
            [
                'id' => 1,
                'gameId' => 1,
                'pitchId' => 1,
                'isFeatured' => true,
                'sportKey' => 'football',
                'sportLabel' => 'Piłka nożna',
                'sportIcon' => '⚽',
                'badgeTone' => 'primary',
                'title' => 'Orlik przy SP 42',
                'shortPinLabel' => 'ORLIK SP 42',
                'address' => 'ul. Szarych Szeregów 12, Warszawa',
                'facilityNote' => 'Sztuczna trawa (korki lane / turfy) • Oświetlenie włączone',
                'description' => 'Szybkie 5 na 5 na sztucznej murawie, brakuje 1 osoby do kompletu.',
                'distanceLabel' => '350 m',
                'startTime' => '19:30',
                'slotsFilled' => 9,
                'slotsTotal' => 10,
                'costPerPerson' => 0,
                'costLabel' => '0 PLN // FREE ORLIK',
                'lat' => 52.2564,
                'lng' => 21.0338,
            ],
            [
                'id' => 2,
                'gameId' => 2,
                'pitchId' => 2,
                'isFeatured' => false,
                'sportKey' => 'basketball',
                'sportLabel' => '3v3 Kosz',
                'sportIcon' => '🏀',
                'badgeTone' => 'accent',
                'title' => 'Klatka Parkowa 3v3',
                'shortPinLabel' => 'KLATKA 3v3',
                'address' => 'Park Praski, Boisko Tartanowe, Warszawa',
                'facilityNote' => 'Nawierzchnia tartanowa, kosze łańcuchowe',
                'description' => 'Nawierzchnia tartanowa, kosze łańcuchowe. Gramy do 11 pkt.',
                'distanceLabel' => '700 m',
                'startTime' => '18:45',
                'slotsFilled' => 6,
                'slotsTotal' => 8,
                'costPerPerson' => 0,
                'costLabel' => '0 PLN',
                'lat' => 52.2542,
                'lng' => 21.0285,
            ],
            [
                'id' => 3,
                'gameId' => 3,
                'pitchId' => 3,
                'isFeatured' => false,
                'sportKey' => 'volleyball',
                'sportLabel' => 'Otwarte',
                'sportIcon' => '🏐',
                'badgeTone' => 'success',
                'title' => 'Siatkówka Parkowa',
                'shortPinLabel' => 'SIATKÓWKA',
                'address' => 'Skwer Hallera, Boisko Piaskowe, Warszawa',
                'facilityNote' => 'Dwa oświetlone boiska piaskowe, siatka naciągnięta',
                'description' => 'Dwa oświetlone boiska piaskowe, siatka naciągnięta. Zapraszamy na rekreacyjne granie.',
                'distanceLabel' => '450 m',
                'startTime' => '19:00',
                'slotsFilled' => 4,
                'slotsTotal' => 8,
                'costPerPerson' => 0,
                'costLabel' => '0 PLN',
                'lat' => 52.2588,
                'lng' => 21.0394,
            ],
            [
                'id' => 4,
                'gameId' => 1,
                'pitchId' => 4,
                'isFeatured' => false,
                'sportKey' => 'boardgames',
                'sportLabel' => 'Planszówki',
                'sportIcon' => '🎲',
                'badgeTone' => 'neutral',
                'title' => 'Klubokawiarnia // Catan + RPG',
                'shortPinLabel' => 'CATAN + RPG',
                'address' => 'ul. Ząbkowska 18, Warszawa',
                'facilityNote' => 'Ciepła miejscówka, duży stół na 7 osób',
                'description' => 'Ciepła miejscówka, 3 wolne krzesła przy stole, zrzutka na herbatę i salę.',
                'distanceLabel' => '500 m',
                'startTime' => '20:00',
                'slotsFilled' => 4,
                'slotsTotal' => 7,
                'costPerPerson' => 10,
                'costLabel' => '10 PLN',
                'lat' => 52.2531,
                'lng' => 21.0419,
            ],
            [
                'id' => 5,
                'gameId' => 3,
                'pitchId' => 5,
                'isFeatured' => false,
                'sportKey' => 'football',
                'sportLabel' => 'Dziś 20:30',
                'sportIcon' => '🎮',
                'badgeTone' => 'neutral',
                'title' => 'Świetlica Bloku 14',
                'shortPinLabel' => 'BLOK 14',
                'address' => 'ul. Brzeska 14, Klatka C, Warszawa',
                'facilityNote' => 'Salka osiedlowa z rzutnikiem i kanapami',
                'description' => 'Klatka C, salka młodzieżowa: wspólne granie kanapowe, zrzutka na napoje.',
                'distanceLabel' => '1.1 km',
                'startTime' => '20:30',
                'slotsFilled' => 12,
                'slotsTotal' => 16,
                'costPerPerson' => 5,
                'costLabel' => '5 PLN',
                'lat' => 52.2518,
                'lng' => 21.0442,
            ],
        ];
    }
}
