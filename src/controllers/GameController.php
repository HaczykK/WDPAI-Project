<?php

declare(strict_types=1);

namespace App\Controller;

final class GameController extends AppController
{
    public function show(int $id): void
    {
        $games = $this->getMockGames();

        if (!isset($games[$id])) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => 'DoGrywka - Nie znaleziono ustawki',
            ]);
            return;
        }

        $game = $games[$id];

        $this->render('game-details', [
            'pageTitle' => 'DoGrywka - ' . $game['title'],
            'activeNav' => 'home',
            'game' => $game,
        ]);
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
