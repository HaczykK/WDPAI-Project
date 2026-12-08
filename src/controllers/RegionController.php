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
                'city' => 'Kraków, Krowodrza / Błonia',
                'centerLat' => 50.0647,
                'centerLng' => 19.9165,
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
                'title' => 'Orlik przy ul. Reymonta',
                'shortPinLabel' => 'ORLIK REYMONTA',
                'address' => 'ul. Reymonta 22, Kraków',
                'facilityNote' => 'Sztuczna trawa (korki lane / turfy) • Oświetlenie włączone',
                'description' => 'Szybkie 6 na 6 na sztucznej murawie, brakuje 2 osób do kompletu.',
                'distanceLabel' => '350 m',
                'startTime' => '18:00',
                'slotsFilled' => 10,
                'slotsTotal' => 12,
                'costPerPerson' => 0,
                'costLabel' => '0 PLN // FREE ORLIK',
                'lat' => 50.0649,
                'lng' => 19.9135,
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
                'title' => 'Kosz 3v3 // Park Jordana',
                'shortPinLabel' => 'PARK JORDANA 3v3',
                'address' => 'Park Jordana, Boisko B, Kraków',
                'facilityNote' => 'Nawierzchnia tartanowa, kosze łańcuchowe',
                'description' => 'Nawierzchnia tartanowa, kosze łańcuchowe. Gramy do 15 pkt.',
                'distanceLabel' => '420 m',
                'startTime' => '17:30',
                'slotsFilled' => 5,
                'slotsTotal' => 6,
                'costPerPerson' => 0,
                'costLabel' => '0 PLN',
                'lat' => 50.0616,
                'lng' => 19.9163,
            ],
            [
                'id' => 3,
                'gameId' => 3,
                'pitchId' => 3,
                'isFeatured' => false,
                'sportKey' => 'volleyball',
                'sportLabel' => 'Siatkówka',
                'sportIcon' => '🏐',
                'badgeTone' => 'success',
                'title' => 'Siatkówka // Hala Błonia',
                'shortPinLabel' => 'HALA BŁONIA',
                'address' => 'al. 3 Maja 5, Kraków',
                'facilityNote' => 'Pełnowymiarowy parkiet halowy, siatka naciągnięta',
                'description' => 'Rekreacyjne granie 6 na 6 na hali przy Błoniach, zrzutka na wynajem.',
                'distanceLabel' => '750 m',
                'startTime' => '19:00',
                'slotsFilled' => 9,
                'slotsTotal' => 12,
                'costPerPerson' => 15,
                'costLabel' => '15 PLN',
                'lat' => 50.0595,
                'lng' => 19.9102,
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
                'address' => 'ul. Czarnowiejska 42, Kraków',
                'facilityNote' => 'Ciepła miejscówka, duży stół na 7 osób',
                'description' => 'Ciepła miejscówka, 3 wolne krzesła przy stole, zrzutka na herbatę i salę.',
                'distanceLabel' => '480 m',
                'startTime' => '20:00',
                'slotsFilled' => 4,
                'slotsTotal' => 7,
                'costPerPerson' => 10,
                'costLabel' => '10 PLN',
                'lat' => 50.0668,
                'lng' => 19.9205,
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
                'title' => 'Świetlica // Krowodrza',
                'shortPinLabel' => 'KROWODRZA',
                'address' => 'ul. Juliusza Lea 18, Kraków',
                'facilityNote' => 'Salka osiedlowa z rzutnikiem i kanapami',
                'description' => 'Salka młodzieżowa przy Lea: wspólne granie kanapowe, zrzutka na napoje.',
                'distanceLabel' => '620 m',
                'startTime' => '20:30',
                'slotsFilled' => 12,
                'slotsTotal' => 16,
                'costPerPerson' => 5,
                'costLabel' => '5 PLN',
                'lat' => 50.0695,
                'lng' => 19.9175,
            ],
        ];
    }
}
