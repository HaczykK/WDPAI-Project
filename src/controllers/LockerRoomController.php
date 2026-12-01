<?php

declare(strict_types=1);

namespace App\Controller;

final class LockerRoomController extends AppController
{
    public function show(): void
    {
        $games = $this->getMockUserGames();
        $requestedId = isset($_GET['game']) && ctype_digit((string) $_GET['game'])
            ? (int) $_GET['game']
            : 48;

        $activeGame = $games[$requestedId] ?? reset($games);
        $this->renderLockerRoom($games, $activeGame);
    }

    public function handleAction(): void
    {
        $games = $this->getMockUserGames();
        $rawGameId = (string) ($_POST['game_id'] ?? '');
        $action = trim((string) ($_POST['action'] ?? ''));

        if (!ctype_digit($rawGameId) || !isset($games[(int) $rawGameId])) {
            $fallbackGame = reset($games);
            $this->renderLockerRoom(
                $games,
                $fallbackGame,
                errorMessage: 'Nie znaleziono wskazanej szatni.',
            );
            return;
        }

        $activeGame = $games[(int) $rawGameId];

        if ($action !== 'join_bench') {
            $this->renderLockerRoom(
                $games,
                $activeGame,
                errorMessage: 'Nieznana akcja formularza szatni.',
            );
            return;
        }

        if ($this->isPlayerInSquad($activeGame['squad'] ?? [])) {
            $this->renderLockerRoom(
                $games,
                $activeGame,
                errorMessage: 'Jesteś już w głównym składzie tej ustawki — nie musisz dopisywać się do ławki rezerwowych.',
            );
            return;
        }

        // TODO: zapis zgłoszenia na ławkę rezerwowych w PostgreSQL w etapie bazy danych
        $this->renderLockerRoom(
            $games,
            $activeGame,
            actionMessage: 'Zgłoszenie na ławkę rezerwowych jest poprawne! Zapis w bazie podepniemy w kolejnym etapie.',
        );
    }

    private function isPlayerInSquad(array $squad): bool
    {
        foreach ($squad as $member) {
            if (!empty($member['isMe'])) {
                return true;
            }
        }

        return false;
    }

    private function renderLockerRoom(
        array $games,
        array $activeGame,
        ?string $actionMessage = null,
        ?string $errorMessage = null,
    ): void {
        $this->render('locker-room', [
            'pageTitle' => 'DoGrywka - Szatnia',
            'activeNav' => 'locker-room',
            'player' => [
                'nickname' => 'Kapi',
                'level' => 7,
                'sector' => 'WARSZAWA // SEKTOR 04',
            ],
            'userGames' => array_values($games),
            'activeGame' => $activeGame,
            'actionMessage' => $actionMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    private function getMockUserGames(): array
    {
        return [
            48 => [
                'id' => 48,
                'code' => 'USTAWKA #048',
                'sportTag' => 'KLATKA',
                'statusBadge' => 'DO ROZLICZENIA!',
                'alertBanner' => 'Zbiórka zamyka się dziś o 18:00. Hala opłacona z góry na recepcji OSiR!',
                'reservationCode' => 'REZERWACJA OSIR #488291 POTWIERDZONA',
                'title' => 'CZWARTEK 20:00 • HALA OSIR ARENA',
                'shortLabel' => 'Czw 20:00 • Hala OSiR',
                'location' => 'Parkiet B, Sektor Północ (Rezerwacja #488)',
                'costPerPerson' => 14,
                'targetAmount' => 140,
                'collectedAmount' => 105,
                'missingAmount' => 35,
                'progressPercent' => 75,
                'slotsFilled' => 10,
                'slotsTotal' => 10,
                'paidCount' => 8,
                'unpaidCount' => 2,
                'deadline' => '18:00',
                'organizer' => [
                    'initials' => 'SK',
                    'nickname' => 'SEBA_KAPITAN',
                    'role' => 'GOSPODARZ SZATNI • ZBIÓRKA KASY',
                    'note' => 'Wysyłajcie z dopiskiem: OSIR CZWARTEK + NICK. O 18:00 przelewam całość na konto hali.',
                    'blikPhone' => '601 982 344',
                ],
                'squad' => [
                    ['slot' => '01', 'initials' => 'SK', 'nickname' => 'SEBA_KAPITAN', 'roleBadge' => 'KAPITAN', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'Wpłacono (Gospodarz kasy)', 'actionLabel' => 'ROZLICZONY'],
                    ['slot' => '02', 'initials' => 'KA', 'nickname' => 'KAPI', 'isMe' => true, 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'BLIK wczoraj o 21:40', 'actionLabel' => 'POTWIERDZONE'],
                    ['slot' => '03', 'initials' => 'KB', 'nickname' => 'KRYSTIAN_BRAMKA', 'paid' => false, 'statusLabel' => 'CZEKA (14 PLN)', 'note' => 'Brak wpłaty! Ostatnie przypomnienie 2h temu', 'actionLabel' => 'PINGNIJ'],
                    ['slot' => '04', 'initials' => 'ML', 'nickname' => 'MATEUSZ_L89', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'Przelew natychmiastowy • 12:10', 'actionLabel' => 'ROZLICZONY'],
                    ['slot' => '05', 'initials' => 'DZ', 'nickname' => 'DZIELNICOWY_99', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'Gotówka u Seby przed halą', 'actionLabel' => 'ROZLICZONY'],
                    ['slot' => '06', 'initials' => 'RS', 'nickname' => 'ROGAL_SKRZYDŁO', 'paid' => false, 'statusLabel' => 'CZEKA (14 PLN)', 'note' => 'Czeka na wypłatę • Przypomnij mu!', 'actionLabel' => 'PINGNIJ'],
                    ['slot' => '07', 'initials' => 'PT', 'nickname' => 'PIOTREK_TURBO', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'BLIK • 14:20', 'actionLabel' => 'ROZLICZONY'],
                    ['slot' => '08', 'initials' => 'CS', 'nickname' => 'CHUDI_STREET', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'BLIK • Wczoraj 19:28', 'actionLabel' => 'ROZLICZONY'],
                    ['slot' => '09', 'initials' => 'BD', 'nickname' => 'BARTAS_DEF', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'BLIK • Dziś 07:42', 'actionLabel' => 'ROZLICZONY'],
                    ['slot' => '10', 'initials' => 'WS', 'nickname' => 'WOJTEK_SNAJPER', 'paid' => true, 'statusLabel' => 'OPŁACONE', 'note' => 'BLIK • Dziś 10:03', 'actionLabel' => 'ROZLICZONY'],
                ],
                'bench' => [
                    ['code' => '#R1', 'initials' => 'TW', 'nickname' => 'TOMEK_WARIAT', 'note' => '1. w kolejce • Czeka na zwolnienie miejsca (1h)'],
                    ['code' => '#R2', 'initials' => 'KO', 'nickname' => 'KACPER_ORLIK', 'note' => '2. w kolejce • Gotowy do wlotu na halę'],
                ],
                'rules' => [
                    ['title' => 'Zasada 24h przed meczem', 'desc' => 'Odwołanie obecności poniżej 24h przed meczem wymaga pokrycia 14 PLN lub znalezienia zastępcy z ławki.'],
                    ['title' => 'Buty na halę (jasna podeszwa)', 'desc' => 'Zmiana obuwia obowiązkowa w strefie szatni przed wejściem na parkiet (non-marking).'],
                    ['title' => 'Termin kasy (do 18:00)', 'desc' => 'Brak zrzutki do godz. 18:00 oznacza oddanie miejsca pierwszemu chętnemu z ławki rezerwowych.'],
                ],
            ],
            52 => [
                'id' => 52,
                'code' => 'USTAWKA #052',
                'sportTag' => 'ORLIK 6v6',
                'statusBadge' => 'OPŁACONO W CAŁOŚCI',
                'alertBanner' => 'Oświetlenie opłacone! Zbiórka pod bramką wejściową 15 minut przed startem.',
                'reservationCode' => 'REZERWACJA ORLIK #51204 POTWIERDZONA',
                'title' => 'SOBOTA 11:00 • ORLIK UL. REYMONTA',
                'shortLabel' => 'Sob 11:00 • Orlik Reymonta',
                'location' => 'Orlik przy ul. Reymonta 22, Boisko A',
                'costPerPerson' => 0,
                'targetAmount' => 0,
                'collectedAmount' => 0,
                'missingAmount' => 0,
                'progressPercent' => 100,
                'slotsFilled' => 11,
                'slotsTotal' => 12,
                'paidCount' => 11,
                'unpaidCount' => 0,
                'deadline' => 'Sob 10:45',
                'organizer' => [
                    'initials' => 'KA',
                    'nickname' => 'KAPI',
                    'role' => 'ORGANIZATOR ZBIÓRKI',
                    'note' => 'Orlik darmowy z rezerwacji miejskiej – zabieramy po dwie koszulki (jasną i ciemną).',
                    'blikPhone' => 'Brak zrzutki (0 PLN)',
                ],
                'squad' => [
                    ['slot' => '01', 'initials' => 'KA', 'nickname' => 'KAPI', 'isMe' => true, 'roleBadge' => 'KAPITAN', 'paid' => true, 'statusLabel' => 'OBECNY', 'note' => 'Organizator • Ma piłkę i znaczniki', 'actionLabel' => 'POTWIERDZONE'],
                    ['slot' => '02', 'initials' => 'SK', 'nickname' => 'SEBA_KAPITAN', 'paid' => true, 'statusLabel' => 'OBECNY', 'note' => 'Potwierdzony na zbiórce', 'actionLabel' => 'POTWIERDZONE'],
                    ['slot' => '03', 'initials' => 'PT', 'nickname' => 'PIOTREK_TURBO', 'paid' => true, 'statusLabel' => 'OBECNY', 'note' => 'Potwierdzony wczoraj', 'actionLabel' => 'POTWIERDZONE'],
                    ['slot' => '04', 'initials' => 'ML', 'nickname' => 'MATEUSZ_L89', 'paid' => true, 'statusLabel' => 'OBECNY', 'note' => 'Potwierdzony dzisiaj', 'actionLabel' => 'POTWIERDZONE'],
                ],
                'bench' => [
                    ['code' => '#R1', 'initials' => 'ŁM', 'nickname' => 'ŁUKASZ_MUR', 'note' => 'Chętny w razie wolnego miejsca'],
                ],
                'rules' => [
                    ['title' => 'Punktualność na zbiórce', 'desc' => 'Zbiórka o 10:45 przy ławkach, startujemy równo o 11:00.'],
                    ['title' => 'Dwie koszulki do podziału', 'desc' => 'Każdy zabiera białą i czarną koszulkę do szybkiego podziału składów.'],
                ],
            ],
        ];
    }
}
