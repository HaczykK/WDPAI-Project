<?php

declare(strict_types=1);

namespace App\Controller;

final class GameController extends AppController
{
    public function create(): void
    {
        $formData = $this->getDefaultCreateData();
        $pitches = $this->getKnownPitches();

        $pitchParam = isset($_GET['pitch']) && ctype_digit((string) $_GET['pitch'])
            ? (int) $_GET['pitch']
            : 0;

        if ($pitchParam > 0 && isset($pitches[$pitchParam])) {
            $pitch = $pitches[$pitchParam];
            $formData['location'] = $pitch['location'];
            $formData['sport'] = $pitch['sport'];
            $formData['latitude'] = $pitch['lat'];
            $formData['longitude'] = $pitch['lng'];
        }

        $this->render('game-create', [
            'pageTitle' => 'DoGrywka - Stwórz ustawkę',
            'activeNav' => 'game-create',
            'player' => [
                'nickname' => 'Kapi',
                'level' => 7,
                'blikPhone' => '504 123 987',
            ],
            'sports' => $this->getCreateSports(),
            'formData' => $formData,
        ]);
    }

    public function show(int $id): void
    {
        $games = $this->getMockGames();

        if (!isset($games[$id])) {
            $this->renderNotFound();
            return;
        }

        $this->renderGameDetails($games[$id]);
    }

    public function join(int $id): void
    {
        $games = $this->getMockGames();

        if (!isset($games[$id])) {
            $this->renderNotFound();
            return;
        }

        $game = $games[$id];
        $action = trim((string) ($_POST['action'] ?? 'join'));

        if ($action === 'join') {
            if (!empty($game['isJoined'])) {
                $this->renderGameDetails($game, errorMessage: 'Jesteś już zapisany na tę ustawkę.');
                return;
            }

            if ((int) ($game['missingPlayers'] ?? 0) <= 0) {
                $this->renderGameDetails($game, errorMessage: 'Brak wolnych miejsc w głównym składzie.');
                return;
            }

            // TODO: zapis uczestnika do PostgreSQL w etapie bazy danych
            $game['isJoined'] = true;
            $game['slotsFilled'] = (int) $game['slotsFilled'] + 1;
            $game['missingPlayers'] = max(0, (int) $game['missingPlayers'] - 1);
            $game['participants'][] = 'Kamil_10';

            $this->renderGameDetails(
                $game,
                actionMessage: 'Dołączono do składu! Trwały zapis w bazie podepniemy w kolejnym etapie.',
            );
            return;
        }

        if ($action === 'leave') {
            if (empty($game['isJoined'])) {
                $this->renderGameDetails($game, errorMessage: 'Nie jesteś jeszcze zapisany na tę ustawkę.');
                return;
            }

            // TODO: usunięcie uczestnika z PostgreSQL w etapie bazy danych
            $game['isJoined'] = false;
            $game['slotsFilled'] = max(0, (int) $game['slotsFilled'] - 1);
            $game['missingPlayers'] = (int) $game['missingPlayers'] + 1;
            $game['participants'] = array_values(array_filter(
                $game['participants'] ?? [],
                static fn (string $name): bool => $name !== 'Kamil_10',
            ));

            $this->renderGameDetails(
                $game,
                actionMessage: 'Wypisano ze składu tej ustawki. Zmianę w bazie podepniemy w kolejnym etapie.',
            );
            return;
        }

        $this->renderGameDetails($game, errorMessage: 'Nieznana akcja formularza.');
    }

    private function renderGameDetails(
        array $game,
        ?string $actionMessage = null,
        ?string $errorMessage = null,
    ): void {
        $this->render('game-details', [
            'pageTitle' => 'DoGrywka - ' . $game['title'],
            'activeNav' => 'home',
            'game' => $game,
            'actionMessage' => $actionMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => 'DoGrywka - Nie znaleziono ustawki',
        ]);
    }

    private function getDefaultCreateData(): array
    {
        return [
            'visibility' => 'public',
            'sport' => 'football',
            'title' => '',
            'location' => 'Orlik przy ul. Reymonta 22, Kraków',
            'date' => date('Y-m-d', strtotime('+1 day')),
            'time' => '18:30',
            'duration' => 90,
            'players_limit' => 10,
            'total_cost' => 140,
            'description' => '',
            'latitude' => 50.0649,
            'longitude' => 19.9135,
        ];
    }

    private function getCreateSports(): array
    {
        return [
            ['key' => 'football', 'name' => 'Piłka nożna', 'sub' => 'Orlik / Tarton', 'tag' => 'ORLIK', 'icon' => '⚽'],
            ['key' => 'basketball', 'name' => 'Koszykówka', 'sub' => 'Streetball 3x3', 'tag' => '3x3', 'icon' => '🏀'],
            ['key' => 'volleyball', 'name' => 'Siatkówka', 'sub' => 'Piach / Parkiet', 'tag' => 'HALA', 'icon' => '🏐'],
            ['key' => 'boardgames', 'name' => 'Planszówki', 'sub' => 'RPG / Karcianki / Pub', 'tag' => 'STÓŁ', 'icon' => '🎲'],
            ['key' => 'pingpong', 'name' => 'Ping-pong', 'sub' => 'Betonowy stół / Sala', 'tag' => 'PARK', 'icon' => '🏓'],
            ['key' => 'running', 'name' => 'Bieganie / Sztafeta', 'sub' => 'Błonia / Park', 'tag' => 'REJON', 'icon' => '🏃'],
        ];
    }

    private function getKnownPitches(): array
    {
        return [
            1 => ['location' => 'Orlik przy ul. Reymonta 22, Kraków', 'sport' => 'football', 'lat' => 50.0649, 'lng' => 19.9135],
            2 => ['location' => 'Park Jordana, Boisko B, Kraków', 'sport' => 'basketball', 'lat' => 50.0616, 'lng' => 19.9163],
            3 => ['location' => 'Hala Błonia, al. 3 Maja 5, Kraków', 'sport' => 'volleyball', 'lat' => 50.0595, 'lng' => 19.9102],
            4 => ['location' => 'Klubokawiarnia, ul. Czarnowiejska 42, Kraków', 'sport' => 'boardgames', 'lat' => 50.0668, 'lng' => 19.9205],
            5 => ['location' => 'Świetlica, ul. Juliusza Lea 18, Kraków', 'sport' => 'football', 'lat' => 50.0695, 'lng' => 19.9175],
        ];
    }

    private function getMockGames(): array
    {
        return [
            1 => [
                'id' => 1,
                'title' => 'Piłka nożna 6v6 // Orlik Reymonta',
                'sport' => 'Piłka nożna 6v6',
                'location' => 'ul. Reymonta 22, Kraków',
                'facility' => 'Orlik przy ul. Reymonta',
                'date' => '2026-11-10',
                'dateLabel' => '10.11 (Dziś)',
                'time' => '18:00',
                'duration' => '90 min',
                'slotsFilled' => 10,
                'slotsTotal' => 12,
                'missingPlayers' => 2,
                'costPerPerson' => 0,
                'organizer' => [
                    'initials' => 'SK',
                    'nickname' => 'Seba_Kapitan',
                    'rank' => 'Animator Rejonu',
                ],
                'equipment' => 'Mamy piłkę meczową i 6 znaczników. Zabierz korki na sztuczną trawę lub turfy.',
                'description' => 'Szukamy 2 graczy do szybkiej gry 6v6 na Orliku. Poziom rekreacyjny, tempo równe, gramy na zmianę co dwie akcje przy dużej liczbie zmian.',
                'participants' => [
                    'Seba_Kapitan',
                    'Kamil_10',
                    'Piotrek_Turbo',
                    'Mateusz_L89',
                    'Dzielnicowy_99',
                    'Bartas_Def',
                    'Wojtek_Snajper',
                    'Chudi_Street',
                    'Łukasz_Mur',
                    'Tomek_Wariat',
                ],
                'isJoined' => true,
            ],
            2 => [
                'id' => 2,
                'title' => 'Kosz 3v3 // Park Jordana',
                'sport' => 'Streetball 3x3',
                'location' => 'Park Jordana, Boisko B, Kraków',
                'facility' => 'Park Jordana — Boisko B (Tartan)',
                'date' => '2026-11-11',
                'dateLabel' => '11.11 (Jutro)',
                'time' => '17:30',
                'duration' => '75 min',
                'slotsFilled' => 5,
                'slotsTotal' => 6,
                'missingPlayers' => 1,
                'costPerPerson' => 0,
                'organizer' => [
                    'initials' => 'KO',
                    'nickname' => 'Kacper_Orlik',
                    'rank' => 'Weteran Boisk',
                ],
                'equipment' => 'Piłka Spalding 3x3 na miejscu. Przydadzą się dwie koszulki (jasna i ciemna).',
                'description' => 'Brakuje jednej osoby do pełnych dwóch trójek na boisku B w Parku Jordana. Gramy do 15 punktów, wygrany zostaje na placu.',
                'participants' => [
                    'Kacper_Orlik',
                    'Rogal_Skrzydło',
                    'Adrian_Turbo',
                    'Mati_3x3',
                    'Kuba_Blok',
                ],
                'isJoined' => false,
            ],
            3 => [
                'id' => 3,
                'title' => 'Siatkówka rekreacyjna // Hala Błonia',
                'sport' => 'Siatkówka',
                'location' => 'al. 3 Maja 5, Kraków',
                'facility' => 'Hala Błonia — Parkiet Główny',
                'date' => '2026-11-12',
                'dateLabel' => '12.11 (Czwartek)',
                'time' => '19:00',
                'duration' => '90 min',
                'slotsFilled' => 9,
                'slotsTotal' => 12,
                'missingPlayers' => 3,
                'costPerPerson' => 15,
                'organizer' => [
                    'initials' => 'ML',
                    'nickname' => 'Mateusz_L89',
                    'rank' => 'Kierownik Hali',
                ],
                'equipment' => 'Wymagane halówki z jasną podeszwą (non-marking). Siatka i piłki Mikasa zapewnione na hali.',
                'description' => 'Spokojna gierka 6 na 6 na pełnowymiarowym parkiecie. Zrzutka 15 PLN od osoby na wynajem hali (BLIK lub gotówka przed wejściem).',
                'participants' => [
                    'Mateusz_L89',
                    'Ola_Siatka',
                    'Krystian_Bramka',
                    'Bartas_Def',
                    'Ania_Blok',
                    'Piotrek_Turbo',
                    'Wiktoria_Set',
                    'Wojtek_Snajper',
                    'Karol_Libero',
                ],
                'isJoined' => false,
            ],
        ];
    }
}
