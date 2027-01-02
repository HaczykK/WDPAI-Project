<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Game;
use App\Model\GameParticipant;
use App\Model\Pitch;
use App\Model\User;
use App\Repository\GameParticipantRepository;
use App\Repository\GameRepository;
use App\Repository\NotificationRepository;
use App\Repository\PitchRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;
use App\Service\GamificationService;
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
        'join_code_required' => 'Ta ustawka jest prywatna — podaj hasło dostępu od organizatora.',
        'invalid_join_code' => 'Nieprawidłowe hasło dostępu do prywatnego lobby.',
        'leave_blocked_started' => 'Nie możesz wypisać się z ustawki, która już się rozpoczęła.',
        'leave_blocked_paid' => 'Masz już potwierdzoną wpłatę za tę ustawkę — skontaktuj się z organizatorem w sprawie rezygnacji i rozliczenia.',
    ];

    public function __construct(
        private AuthService $authService,
        private UserSettingsRepository $userSettingsRepository,
        private PitchRepository $pitchRepository,
        private GameRepository $gameRepository,
        private GameParticipantRepository $gameParticipantRepository,
        private ?NotificationRepository $notificationRepository = null,
        private ?GamificationService $gamificationService = null,
    ) {
    }

    public function create(): void
    {
        $user = $this->authService->requireAuthenticated();
        $formData = $this->getDefaultCreateData();

        $pitchParam = isset($_GET['pitch']) && ctype_digit((string) $_GET['pitch'])
            ? (int) $_GET['pitch']
            : 0;

        if ($pitchParam > 0) {
            $pitch = $this->pitchRepository->findById($pitchParam);
            if ($pitch !== null) {
                $formData['location'] = $pitch->getFullAddress();
                $formData['sport'] = $pitch->getSportKey();
                $formData['latitude'] = $pitch->getLat();
                $formData['longitude'] = $pitch->getLng();
            }
        }

        $this->renderGameCreate($user, $formData);
    }

    public function store(): void
    {
        $organizer = $this->authService->requireAuthenticated();
        if (!$this->requireValidCsrf()) {
            return;
        }

        $rawDuration = (string) ($_POST['duration'] ?? '90');
        $rawPlayers = (string) ($_POST['players_limit'] ?? '');
        $rawCost = (string) ($_POST['total_cost'] ?? '');
        $rawLat = (string) ($_POST['latitude'] ?? '');
        $rawLng = (string) ($_POST['longitude'] ?? '');

        $joinCode = trim((string) ($_POST['join_code'] ?? ''));

        $formData = [
            'visibility' => trim((string) ($_POST['visibility'] ?? '')),
            'join_code' => $joinCode,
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
        unset($formData['join_code']);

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

            $this->renderGameCreate($organizer, $formData, errorMessage: $errorMessage);
            return;
        }

        $organizerId = (int) $organizer->getId();
        $settings = $this->userSettingsRepository->findOrDefaultByUserId($organizerId);

        $timezone = new DateTimeZone('Europe/Warsaw');
        $startsAt = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i',
            $formData['date'] . ' ' . $formData['time'],
            $timezone,
        );
        $startsAtIso = $startsAt !== false
            ? $startsAt->format('c')
            : (new DateTimeImmutable('+1 day', $timezone))->format('c');

        $title = $formData['title'] !== ''
            ? $formData['title']
            : Game::sportLabelFor($formData['sport']) . ' // ' . mb_substr($formData['location'], 0, 70);

        $joinCodeHash = $formData['visibility'] === Game::VISIBILITY_PRIVATE
            ? password_hash($joinCode, PASSWORD_DEFAULT)
            : null;

        $createdGame = $this->gameRepository->runInTransaction(function () use (
            $formData,
            $organizerId,
            $settings,
            $startsAtIso,
            $title,
            $joinCodeHash,
        ): Game {
            $pitch = $this->pitchRepository->findMatching(
                $formData['location'],
                $formData['sport'],
                (float) $formData['latitude'],
                (float) $formData['longitude'],
            );

            if ($pitch === null) {
                $shortBase = trim(explode(',', $formData['location'])[0] ?? $formData['location']);
                $shortLabel = mb_strtoupper(mb_substr($shortBase !== '' ? $shortBase : 'SPOT', 0, 40));

                $pitch = $this->pitchRepository->create(new Pitch(
                    id: null,
                    name: mb_substr($formData['location'], 0, 120),
                    shortLabel: $shortLabel,
                    sportKey: $formData['sport'],
                    city: $settings->getCity(),
                    district: $settings->getDistrict(),
                    streetAddress: mb_substr($formData['location'], 0, 120),
                    surface: null,
                    hasLighting: false,
                    notes: null,
                    lat: (float) $formData['latitude'],
                    lng: (float) $formData['longitude'],
                    isFree: $formData['total_cost'] === 0,
                ));
            }

            $game = $this->gameRepository->create(new Game(
                id: null,
                organizerId: $organizerId,
                pitchId: (int) $pitch->getId(),
                title: mb_substr($title, 0, 120),
                sportKey: $formData['sport'],
                startsAt: $startsAtIso,
                durationMinutes: (int) $formData['duration'],
                playersLimit: (int) $formData['players_limit'],
                totalCost: (int) $formData['total_cost'],
                visibility: $formData['visibility'],
                description: $formData['description'] !== '' ? $formData['description'] : null,
                joinCodeHash: $joinCodeHash,
            ));

            $this->gameParticipantRepository->addOrUpdateParticipant(
                gameId: (int) $game->getId(),
                userId: $organizerId,
                status: GameParticipant::STATUS_SQUAD,
                isPaid: true,
                note: 'Organizator ustawki',
            );

            return $game;
        });

        $this->gamificationService?->onGameCreated($organizerId, $createdGame);

        header('Location: /game/' . (int) $createdGame->getId() . '?status=created', true, 303);
        exit;
    }

    private function renderGameCreate(
        User $user,
        array $formData,
        ?string $errorMessage = null,
        ?string $successMessage = null,
    ): void {
        $settings = $this->userSettingsRepository->findOrDefaultByUserId((int) $user->getId());

        $this->render('game-create', [
            'pageTitle' => 'DoGrywka - Stwórz ustawkę',
            'activeNav' => 'game-create',
            'player' => [
                'nickname' => $user->getNickname(),
                'avatarPath' => $user->getAvatarPath(),
                'level' => $user->getLevel(),
                'blikPhone' => $settings->getBlikNumber() ?? 'Do uzupełnienia w Ustawieniach',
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

        if ($data['visibility'] === Game::VISIBILITY_PRIVATE) {
            $joinCodeLen = mb_strlen((string) ($data['join_code'] ?? ''));
            if ($joinCodeLen < 4 || $joinCodeLen > 32) {
                return 'Podaj hasło lub kod dostępu dla zamkniętego lobby (od 4 do 32 znaków).';
            }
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
        $currentUser = $this->authService->requireAuthenticated();
        $details = $this->gameRepository->findDetailsById($id);

        if ($details === null) {
            $this->renderNotFound();
            return;
        }

        $participants = $this->gameParticipantRepository->findByGameId($id);

        $statusKey = trim((string) ($_GET['status'] ?? ''));
        $errorKey = trim((string) ($_GET['error'] ?? ''));

        $this->renderGameDetails(
            $this->mapDetailsToView(
                $details['game'],
                $details['pitch'],
                $details['organizer'],
                $participants,
                $currentUser,
            ),
            actionMessage: self::STATUS_MESSAGES[$statusKey] ?? null,
            errorMessage: self::ERROR_STATUS_MESSAGES[$errorKey] ?? null,
        );
    }

    public function delete(int $id): void
    {
        $currentUser = $this->authService->requireAuthenticated();
        if (!$this->requireValidCsrf()) {
            return;
        }

        $game = $this->gameRepository->findById($id);

        if ($game === null) {
            $this->renderNotFound();
            return;
        }

        if (!$currentUser->canManageGame($game->getOrganizerId())) {
            $this->renderForbidden('Tylko organizator tej ustawki lub moderator rejonu może ją odwołać lub usunąć.');
            return;
        }

        $this->gameRepository->delete($id);

        header('Location: /home?status=game_deleted', true, 303);
        exit;
    }

    public function join(int $id): void
    {
        $currentUser = $this->authService->requireAuthenticated();
        if (!$this->requireValidCsrf()) {
            return;
        }

        $game = $this->gameRepository->findById($id);

        if ($game === null) {
            $this->renderNotFound();
            return;
        }

        $userId = (int) $currentUser->getId();
        $action = trim((string) ($_POST['action'] ?? 'join'));

        if ($action === 'join') {
            $codeError = $this->verifyJoinCodeForUser(
                $game,
                $currentUser,
                (string) ($_POST['join_code'] ?? ''),
            );
            if ($codeError !== null) {
                header('Location: /game/' . $id . '?error=' . $codeError, true, 303);
                exit;
            }

            $result = $this->gameParticipantRepository->joinGame(
                $id,
                $userId,
                $game->getPlayersLimit(),
            );

            if ($result === GameParticipantRepository::JOIN_RESULT_SQUAD || $result === GameParticipantRepository::JOIN_RESULT_BENCH) {
                $this->gamificationService?->onGameJoined($userId, $game, $result);
            }

            $redirectQuery = match ($result) {
                GameParticipantRepository::JOIN_RESULT_ALREADY_JOINED => 'error=already_joined',
                GameParticipantRepository::JOIN_RESULT_BENCH => 'status=bench',
                default => 'status=joined',
            };

            header('Location: /game/' . $id . '?' . $redirectQuery, true, 303);
            exit;
        }

        if ($action === 'leave') {
            $existing = $this->gameParticipantRepository->findByGameAndUser($id, $userId);
            if ($existing === null) {
                header('Location: /game/' . $id . '?error=not_joined', true, 303);
                exit;
            }

            $blockCode = $this->getLeaveBlockErrorCode($game, $existing);
            if ($blockCode !== null) {
                header('Location: /game/' . $id . '?error=' . $blockCode, true, 303);
                exit;
            }

            $leaveResult = $this->gameParticipantRepository->leaveGameWithPromotion($id, $userId);
            if ($leaveResult['promotedUserId'] !== null) {
                $this->notifyBenchPromoted($game, $leaveResult['promotedUserId']);
            }
            $redirectQuery = $leaveResult['removed'] ? 'status=left' : 'error=not_joined';

            header('Location: /game/' . $id . '?' . $redirectQuery, true, 303);
            exit;
        }

        header('Location: /game/' . $id . '?error=invalid_action', true, 303);
        exit;
    }

    /**
     * Endpoint JSON (POST /api/games/{id}/join) do asynchronicznego dołączania i wypisywania.
     */
    public function apiJoin(int $id): void
    {
        $currentUser = $this->requireApiUser($this->authService);
        if ($currentUser === null) {
            return;
        }

        if (!$this->requireValidApiCsrf()) {
            return;
        }

        $game = $this->gameRepository->findById($id);
        if ($game === null) {
            $this->jsonError('Nie znaleziono wskazanej ustawki.', 404, 'game_not_found');
            return;
        }

        $payload = $this->readJsonBody();
        if ($payload === null) {
            $this->jsonError('Nieprawidłowy format danych JSON.', 400, 'invalid_json');
            return;
        }

        $action = is_string($payload['action'] ?? null) ? trim($payload['action']) : '';
        if (!in_array($action, ['join', 'leave'], true)) {
            $this->jsonError(self::ERROR_STATUS_MESSAGES['invalid_action'], 422, 'invalid_action');
            return;
        }

        $userId = (int) $currentUser->getId();
        $statusKey = '';

        if ($action === 'join') {
            $providedCode = is_string($payload['join_code'] ?? null) ? $payload['join_code'] : '';
            $codeError = $this->verifyJoinCodeForUser($game, $currentUser, $providedCode);
            if ($codeError !== null) {
                $statusCode = $codeError === 'join_code_required' ? 422 : 403;
                $this->jsonError(self::ERROR_STATUS_MESSAGES[$codeError], $statusCode, $codeError);
                return;
            }

            $result = $this->gameParticipantRepository->joinGame(
                $id,
                $userId,
                $game->getPlayersLimit(),
            );

            if ($result === GameParticipantRepository::JOIN_RESULT_ALREADY_JOINED) {
                $this->jsonError(self::ERROR_STATUS_MESSAGES['already_joined'], 409, 'already_joined');
                return;
            }

            $this->gamificationService?->onGameJoined($userId, $game, $result);

            $statusKey = $result === GameParticipantRepository::JOIN_RESULT_BENCH
                ? 'bench'
                : 'joined';
        } else {
            $existing = $this->gameParticipantRepository->findByGameAndUser($id, $userId);
            if ($existing === null) {
                $this->jsonError(self::ERROR_STATUS_MESSAGES['not_joined'], 409, 'not_joined');
                return;
            }

            $blockCode = $this->getLeaveBlockErrorCode($game, $existing);
            if ($blockCode !== null) {
                $this->jsonError(self::ERROR_STATUS_MESSAGES[$blockCode], 409, $blockCode);
                return;
            }

            $leaveResult = $this->gameParticipantRepository->leaveGameWithPromotion($id, $userId);
            if (!$leaveResult['removed']) {
                $this->jsonError(self::ERROR_STATUS_MESSAGES['not_joined'], 409, 'not_joined');
                return;
            }

            if ($leaveResult['promotedUserId'] !== null) {
                $this->notifyBenchPromoted($game, $leaveResult['promotedUserId']);
            }

            $statusKey = 'left';
        }

        $participants = $this->gameParticipantRepository->findByGameId($id);
        $squadNames = [];
        $isJoined = false;
        $myStatus = null;

        foreach ($participants as $participant) {
            if ($participant->getUserId() === $userId) {
                $isJoined = true;
                $myStatus = $participant->getStatus();
            }

            if ($participant->isSquad()) {
                $squadNames[] = $participant->getUserNickname() ?? ('Gracz #' . $participant->getUserId());
            }
        }

        $slotsFilled = count($squadNames);
        $slotsTotal = $game->getPlayersLimit();
        $missingPlayers = max(0, $slotsTotal - $slotsFilled);
        $fillPercent = $slotsTotal > 0 ? (int) round(($slotsFilled / $slotsTotal) * 100) : 0;

        $this->json([
            'ok' => true,
            'status' => $statusKey,
            'message' => self::STATUS_MESSAGES[$statusKey] ?? 'Zaktualizowano Twój udział w ustawce.',
            'game' => [
                'id' => $id,
                'isPrivate' => $game->isPrivate(),
                'requiresJoinCode' => $this->requiresJoinCodeForUser($game, $currentUser),
                'slotsFilled' => $slotsFilled,
                'slotsTotal' => $slotsTotal,
                'missingPlayers' => $missingPlayers,
                'fillPercent' => $fillPercent,
                'participants' => $squadNames,
                'isJoined' => $isJoined,
                'myStatus' => $myStatus,
            ],
        ]);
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
        User $currentUser,
    ): array {
        $currentUserId = (int) $currentUser->getId();
        $canManage = $currentUser->canManageGame($game->getOrganizerId());
        $isModeratorAction = $currentUser->isModerator() && $currentUserId !== $game->getOrganizerId();
        $squadNames = [];
        $isJoined = false;
        $myStatus = null;
        $currentUserParticipant = null;

        foreach ($participantModels as $participant) {
            if ($participant->getUserId() === $currentUserId) {
                $isJoined = true;
                $myStatus = $participant->getStatus();
                $currentUserParticipant = $participant;
            }

            if ($participant->isSquad()) {
                $squadNames[] = $participant->getUserNickname() ?? ('Gracz #' . $participant->getUserId());
            }
        }

        $leaveBlockCode = $currentUserParticipant !== null
            ? $this->getLeaveBlockErrorCode($game, $currentUserParticipant)
            : null;
        $canLeave = $currentUserParticipant !== null && $leaveBlockCode === null;
        $leaveBlockedReason = $leaveBlockCode !== null
            ? (self::ERROR_STATUS_MESSAGES[$leaveBlockCode] ?? null)
            : null;

        $slotsFilled = count($squadNames);
        $slotsTotal = $game->getPlayersLimit();
        $missingPlayers = max(0, $slotsTotal - $slotsFilled);
        $startsAt = $game->getStartsAtDateTime();

        return [
            'id' => (int) $game->getId(),
            'title' => $game->getTitle(),
            'sport' => $game->getSportLabel(),
            'isPrivate' => $game->isPrivate(),
            'requiresJoinCode' => $this->requiresJoinCodeForUser($game, $currentUser),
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
            'myStatus' => $myStatus,
            'canLeave' => $canLeave,
            'leaveBlockedReason' => $leaveBlockedReason,
            'canManage' => $canManage,
            'isModeratorAction' => $isModeratorAction,
        ];
    }

    private function notifyBenchPromoted(Game $game, int $promotedUserId): void
    {
        if ($this->notificationRepository === null) {
            return;
        }

        $gameId = (int) $game->getId();
        $this->notificationRepository->create(
            userId: $promotedUserId,
            category: NotificationRepository::CATEGORY_SQUAD,
            title: 'Wskoczyłeś z ławki do składu! 🎉',
            body: $game->getTitle() . ' • Zwolniło się miejsce i jesteś już w głównym składzie.',
            linkUrl: '/locker-room?game=' . $gameId,
        );
    }

    private function getLeaveBlockErrorCode(Game $game, GameParticipant $participant): ?string
    {
        $startsAt = $game->getStartsAtDateTime();
        if ($startsAt !== null && $startsAt->getTimestamp() <= time()) {
            return 'leave_blocked_started';
        }

        if ($participant->isSquad() && $game->getCostPerPerson() > 0 && $participant->isPaid()) {
            return 'leave_blocked_paid';
        }

        return null;
    }

    private function requiresJoinCodeForUser(Game $game, User $user): bool
    {
        return $game->requiresJoinCode() && !$user->canManageGame($game->getOrganizerId());
    }

    private function verifyJoinCodeForUser(Game $game, User $user, string $providedCode): ?string
    {
        if (!$this->requiresJoinCodeForUser($game, $user)) {
            return null;
        }

        $trimmed = trim($providedCode);
        if ($trimmed === '') {
            return 'join_code_required';
        }

        $hash = $game->getJoinCodeHash();
        if ($hash === null || !password_verify($trimmed, $hash)) {
            return 'invalid_join_code';
        }

        return null;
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
}
