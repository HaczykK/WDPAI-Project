<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Game;
use App\Model\GameParticipant;
use App\Model\Pitch;
use App\Model\User;
use App\Repository\GameParticipantRepository;
use App\Repository\GameRepository;
use App\Repository\PitchRepository;
use App\Repository\UserRepository;
use DateTimeImmutable;
use DateTimeZone;

final class GameController extends AppController
{
    private const STATUS_MESSAGES = [
        'created' => 'Ustawka została utworzona i zapisana w bazie danych.',
        'joined' => 'Dołączono do głównego składu ustawki!',
        'bench' => 'Skład jest pełny — dopisano Cię na ławkę rezerwowych.',
        'left' => 'Wypisano Cię ze składu tej ustawki.',
    ];

    private const ERROR_STATUS_MESSAGES = [
        'already_joined' => 'Jesteś już zapisany na tę ustawkę.',
        'not_joined' => 'Nie jesteś jeszcze zapisany na tę ustawkę.',
        'invalid_action' => 'Nieznana akcja formularza.',
    ];

    public function __construct(
        private UserRepository $userRepository,
        private PitchRepository $pitchRepository,
        private GameRepository $gameRepository,
        private GameParticipantRepository $gameParticipantRepository,
    ) {
    }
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

        $this->renderGameCreate($formData);
    }

    public function store(): void
    {
        $rawDuration = (string) ($_POST['duration'] ?? '90');
        $rawPlayers = (string) ($_POST['players_limit'] ?? '');
        $rawCost = (string) ($_POST['total_cost'] ?? '');
        $rawLat = (string) ($_POST['latitude'] ?? '');
        $rawLng = (string) ($_POST['longitude'] ?? '');

        $formData = [
            'visibility' => trim((string) ($_POST['visibility'] ?? '')),
            'sport' => trim((string) ($_POST['sport'] ?? '')),
            'title' => trim((string) ($_POST['title'] ?? '')),
            'location' => trim((string) ($_POST['location'] ?? '')),
            'date' => trim((string) ($_POST['date'] ?? '')),
            'time' => trim((string) ($_POST['time'] ?? '')),
            'duration' => ctype_digit($rawDuration) ? (int) $rawDuration : 0,
            'players_limit' => ctype_digit($rawPlayers) ? (int) $rawPlayers : 0,
            'total_cost' => ctype_digit($rawCost) ? (int) $rawCost : -1,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'latitude' => is_numeric($rawLat) ? (float) $rawLat : 50.0649,
            'longitude' => is_numeric($rawLng) ? (float) $rawLng : 19.9135,
        ];

        $errorMessage = $this->validateGameCreate($formData);

        if ($errorMessage !== null) {
            if ($formData['players_limit'] < 2 || $formData['players_limit'] > 40) {
                $formData['players_limit'] = 10;
            }
            if ($formData['total_cost'] < 0) {
                $formData['total_cost'] = 0;
            }
            if (!in_array($formData['duration'], [60, 90, 120], true)) {
                $formData['duration'] = 90;
            }

            $this->renderGameCreate($formData, errorMessage: $errorMessage);
            return;
        }

        // TODO: zapis nowej ustawki ze współrzędnymi do PostgreSQL i przekierowanie do /game/{id} w Lab 07/08
        $perPerson = $formData['total_cost'] > 0
            ? (int) ceil($formData['total_cost'] / $formData['players_limit'])
            : 0;
        $costSummary = $perPerson > 0 ? $perPerson . ' PLN / os.' : 'darmowa (0 PLN)';

        $this->renderGameCreate(
            $formData,
            successMessage: sprintf(
                'Formularz ustawki jest poprawny (%s, zrzutka: %s). Zapis do PostgreSQL podepniemy w kolejnym etapie!',
                $formData['location'],
                $costSummary,
            ),
        );
    }

    private function renderGameCreate(
        array $formData,
        ?string $errorMessage = null,
        ?string $successMessage = null,
    ): void {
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
            'errorMessage' => $errorMessage,
            'successMessage' => $successMessage,
        ]);
    }

    private function validateGameCreate(array $data): ?string
    {
        if (!in_array($data['visibility'], ['public', 'private'], true)) {
            return 'Wybierz poprawny tryb dostępności szatni.';
        }

        $allowedSports = array_column($this->getCreateSports(), 'key');
        if (!in_array($data['sport'], $allowedSports, true)) {
            return 'Wybierz jedną z dostępnych dyscyplin sportowych.';
        }

        if (mb_strlen((string) $data['title']) > 100) {
            return 'Tytuł ustawki nie może przekraczać 100 znaków.';
        }

        $locationLen = mb_strlen((string) $data['location']);
        if ($locationLen < 3 || $locationLen > 120) {
            return 'Podaj nazwę boiska lub adres (od 3 do 120 znaków).';
        }

        $dateObj = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $data['date'] . ' ' . $data['time']);
        if ($dateObj === false) {
            return 'Podaj poprawną datę oraz godzinę rozpoczęcia ustawki.';
        }

        if ($dateObj->getTimestamp() < time() - 300) {
            return 'Termin ustawki nie może być w przeszłości.';
        }

        if (!in_array($data['duration'], [60, 90, 120], true)) {
            return 'Wybierz poprawny czas trwania ustawki.';
        }

        if ($data['players_limit'] < 2 || $data['players_limit'] > 40) {
            return 'Limit graczy musi wynosić od 2 do 40 osób.';
        }

        if ($data['total_cost'] < 0 || $data['total_cost'] > 5000) {
            return 'Koszt wynajęcia obiektu musi mieścić się w zakresie 0–5000 PLN.';
        }

        if ($data['latitude'] < -90 || $data['latitude'] > 90 || $data['longitude'] < -180 || $data['longitude'] > 180) {
            return 'Współrzędne lokalizacji na mapie są nieprawidłowe.';
        }

        return null;
    }

    public function show(int $id): void
    {
        $details = $this->gameRepository->findDetailsById($id);

        if ($details === null) {
            $this->renderNotFound();
            return;
        }

        $currentUser = $this->userRepository->findDefaultPlayer();
        $participants = $this->gameParticipantRepository->findByGameId($id);

        $statusKey = trim((string) ($_GET['status'] ?? ''));
        $errorKey = trim((string) ($_GET['error'] ?? ''));

        $this->renderGameDetails(
            $this->mapDetailsToView(
                $details['game'],
                $details['pitch'],
                $details['organizer'],
                $participants,
                (int) $currentUser->getId(),
            ),
            actionMessage: self::STATUS_MESSAGES[$statusKey] ?? null,
            errorMessage: self::ERROR_STATUS_MESSAGES[$errorKey] ?? null,
        );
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

    /**
     * @param list<GameParticipant> $participantModels
     * @return array<string, mixed>
     */
    private function mapDetailsToView(
        Game $game,
        Pitch $pitch,
        User $organizer,
        array $participantModels,
        int $currentUserId,
    ): array {
        $squadNames = [];
        $isJoined = false;

        foreach ($participantModels as $participant) {
            if ($participant->getUserId() === $currentUserId) {
                $isJoined = true;
            }

            if ($participant->isSquad()) {
                $squadNames[] = $participant->getUserNickname() ?? ('Gracz #' . $participant->getUserId());
            }
        }

        $slotsFilled = count($squadNames);
        $slotsTotal = $game->getPlayersLimit();
        $missingPlayers = max(0, $slotsTotal - $slotsFilled);
        $startsAt = $game->getStartsAtDateTime();

        return [
            'id' => (int) $game->getId(),
            'title' => $game->getTitle(),
            'sport' => $game->getSportLabel(),
            'location' => $pitch->getFullAddress(),
            'facility' => $pitch->getName(),
            'date' => $startsAt?->format('Y-m-d') ?? '',
            'dateLabel' => $this->formatDateLabel($startsAt),
            'time' => $startsAt?->format('H:i') ?? '18:00',
            'duration' => $game->getDurationMinutes() . ' min',
            'slotsFilled' => $slotsFilled,
            'slotsTotal' => $slotsTotal,
            'missingPlayers' => $missingPlayers,
            'costPerPerson' => $game->getCostPerPerson(),
            'organizer' => [
                'initials' => $this->extractInitials($organizer->getNickname()),
                'nickname' => $organizer->getNickname(),
                'rank' => $organizer->getRankTitle(),
            ],
            'equipment' => $game->getEquipment() ?? ($pitch->getNotes() ?? ''),
            'description' => $game->getDescription() ?? 'Brak dodatkowego opisu ustawki.',
            'participants' => $squadNames,
            'isJoined' => $isJoined,
        ];
    }

    private function formatDateLabel(?DateTimeImmutable $startsAt): string
    {
        if ($startsAt === null) {
            return 'Termin wkrótce';
        }

        $timezone = new DateTimeZone('Europe/Warsaw');
        $today = (new DateTimeImmutable('today', $timezone))->format('Y-m-d');
        $tomorrow = (new DateTimeImmutable('tomorrow', $timezone))->format('Y-m-d');
        $dateKey = $startsAt->format('Y-m-d');

        $suffix = match ($dateKey) {
            $today => ' (Dziś)',
            $tomorrow => ' (Jutro)',
            default => '',
        };

        return $startsAt->format('d.m') . $suffix;
    }

    private function extractInitials(string $nickname): string
    {
        $parts = preg_split('/[_.\s-]+/', trim($nickname)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr(trim($nickname), 0, 2)) ?: 'GR';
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
