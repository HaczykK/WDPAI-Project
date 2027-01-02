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
use App\Service\AuthService;
use App\Service\GamificationService;
use App\Service\MailerService;

final class LockerRoomController extends AppController
{
    private const STATUS_MESSAGES = [
        'bench_joined' => 'Dopisano Cię na ławkę rezerwowych tej ustawki.',
        'payment_updated' => 'Zaktualizowano status rozliczenia zrzutki w składzie.',
        'left_game' => 'Wypisano Cię z ustawki. Zwolnione miejsce trafiło do kolejnej osoby z ławki (jeśli była).',
    ];

    private const ERROR_MESSAGES = [
        'not_found' => 'Nie znaleziono wskazanej szatni.',
        'invalid_action' => 'Nieznana akcja formularza szatni.',
        'already_in_squad' => 'Jesteś już w głównym składzie tej ustawki — nie musisz dopisywać się do ławki rezerwowych.',
        'already_in_bench' => 'Jesteś już zapisany na ławce rezerwowych tej ustawki.',
        'participant_not_found' => 'Nie znaleziono wskazanego gracza w tej szatni.',
        'not_joined' => 'Nie jesteś zapisany na tę ustawkę.',
        'leave_blocked_started' => 'Nie możesz wypisać się z ustawki, która już się rozpoczęła.',
        'leave_blocked_paid' => 'Masz już potwierdzoną wpłatę za tę ustawkę — skontaktuj się z organizatorem w sprawie rezygnacji i rozliczenia.',
    ];

    public function __construct(
        private AuthService $authService,
        private GameRepository $gameRepository,
        private GameParticipantRepository $gameParticipantRepository,
        private ?NotificationRepository $notificationRepository = null,
        private ?MailerService $mailerService = null,
        private ?GamificationService $gamificationService = null,
    ) {
    }

    public function show(): void
    {
        $user = $this->authService->requireAuthenticated();
        $userId = (int) $user->getId();
        $gameRows = $this->gameRepository->findForUser($userId);

        $statusKey = trim((string) ($_GET['status'] ?? ''));
        $errorKey = trim((string) ($_GET['error'] ?? ''));
        $actionMessage = self::STATUS_MESSAGES[$statusKey] ?? null;
        $errorMessage = self::ERROR_MESSAGES[$errorKey] ?? null;

        $requestedId = isset($_GET['game']) && ctype_digit((string) $_GET['game'])
            ? (int) $_GET['game']
            : 0;

        $selectedRow = null;
        foreach ($gameRows as $row) {
            if ((int) $row['game']->getId() === $requestedId) {
                $selectedRow = $row;
                break;
            }
        }

        if ($selectedRow === null && $requestedId > 0 && $user->isModerator()) {
            $moderatedGame = $this->gameRepository->findDetailsById($requestedId);
            if ($moderatedGame !== null) {
                $selectedRow = $moderatedGame;
                $gameRows[] = $moderatedGame;
            }
        }

        if ($gameRows === []) {
            $this->renderLockerRoom(
                user: $user,
                userGames: [],
                activeGame: [],
                actionMessage: $actionMessage,
                errorMessage: $errorMessage,
            );
            return;
        }

        $selectedRow ??= $gameRows[0];

        $userGames = array_map(
            fn (array $row): array => [
                'id' => (int) $row['game']->getId(),
                'shortLabel' => $this->formatShortTabLabel($row['game']),
            ],
            $gameRows,
        );

        $activeGameId = (int) $selectedRow['game']->getId();
        $participants = $this->gameParticipantRepository->findByGameId($activeGameId);

        $activeGame = $this->buildActiveGameData(
            game: $selectedRow['game'],
            pitch: $selectedRow['pitch'],
            organizer: $selectedRow['organizer'],
            organizerBlik: $selectedRow['organizerBlik'],
            participants: $participants,
            currentUser: $user,
        );

        $this->renderLockerRoom(
            user: $user,
            userGames: $userGames,
            activeGame: $activeGame,
            actionMessage: $actionMessage,
            errorMessage: $errorMessage,
        );
    }

    public function handleAction(): void
    {
        $user = $this->authService->requireAuthenticated();
        if (!$this->requireValidCsrf()) {
            return;
        }

        $rawGameId = (string) ($_POST['game_id'] ?? '');
        $action = trim((string) ($_POST['action'] ?? ''));

        if (!ctype_digit($rawGameId)) {
            header('Location: /locker-room?error=not_found', true, 303);
            exit;
        }

        $gameId = (int) $rawGameId;
        $game = $this->gameRepository->findById($gameId);

        if ($game === null) {
            header('Location: /locker-room?error=not_found', true, 303);
            exit;
        }

        if ($action === 'toggle_paid') {
            if (!$user->canManageGame($game->getOrganizerId())) {
                $this->renderForbidden('Tylko organizator tej ustawki lub moderator rejonu może rozliczać zrzutki BLIK.');
                return;
            }

            $rawParticipantId = (string) ($_POST['participant_user_id'] ?? '');
            $rawPaid = (string) ($_POST['paid'] ?? '');

            if (!ctype_digit($rawParticipantId) || !in_array($rawPaid, ['0', '1'], true)) {
                header('Location: /locker-room?game=' . $gameId . '&error=invalid_action', true, 303);
                exit;
            }

            $participantUserId = (int) $rawParticipantId;
            $isPaidNow = $rawPaid === '1';
            $updated = $this->gameParticipantRepository->markPaid(
                gameId: $gameId,
                userId: $participantUserId,
                isPaid: $isPaidNow,
            );

            if ($updated && $isPaidNow) {
                if ($participantUserId !== (int) $user->getId()) {
                    $this->notifyPaymentConfirmed($game, $participantUserId);
                }
                $this->gamificationService?->onPaymentSettled($participantUserId);
            }

            $query = $updated ? 'status=payment_updated' : 'error=participant_not_found';
            header('Location: /locker-room?game=' . $gameId . '&' . $query, true, 303);
            exit;
        }

        if ($action === 'leave_game') {
            $userId = (int) $user->getId();
            $existing = $this->gameParticipantRepository->findByGameAndUser($gameId, $userId);
            if ($existing === null) {
                header('Location: /locker-room?game=' . $gameId . '&error=not_joined', true, 303);
                exit;
            }

            $blockCode = $this->getLeaveBlockErrorCode($game, $existing);
            if ($blockCode !== null) {
                header('Location: /locker-room?game=' . $gameId . '&error=' . $blockCode, true, 303);
                exit;
            }

            $leaveResult = $this->gameParticipantRepository->leaveGameWithPromotion($gameId, $userId);
            if ($leaveResult['promotedUserId'] !== null) {
                $this->notifyBenchPromoted($game, $leaveResult['promotedUserId']);
            }
            header('Location: /locker-room?status=left_game', true, 303);
            exit;
        }

        if ($action !== 'join_bench') {
            header('Location: /locker-room?game=' . $gameId . '&error=invalid_action', true, 303);
            exit;
        }

        $userId = (int) $user->getId();
        $existing = $this->gameParticipantRepository->findByGameAndUser($gameId, $userId);

        if ($existing !== null) {
            $errorCode = $existing->isSquad() ? 'already_in_squad' : 'already_in_bench';
            header('Location: /locker-room?game=' . $gameId . '&error=' . $errorCode, true, 303);
            exit;
        }

        $this->gameParticipantRepository->joinGame(
            gameId: $gameId,
            userId: $userId,
            playersLimit: $game->getPlayersLimit(),
            note: 'Zgłoszony na rezerwę z poziomu Szatni',
            forcedStatus: GameParticipant::STATUS_BENCH,
        );

        $this->gamificationService?->onGameJoined($userId, $game, GameParticipant::STATUS_BENCH);

        header('Location: /locker-room?game=' . $gameId . '&status=bench_joined', true, 303);
        exit;
    }

    /**
     * Endpoint JSON (POST /api/locker-room/payment) do asynchronicznego rozliczania wpłat BLIK.
     */
    public function apiTogglePayment(): void
    {
        $user = $this->requireApiUser($this->authService);
        if ($user === null) {
            return;
        }

        if (!$this->requireValidApiCsrf()) {
            return;
        }

        $payload = $this->readJsonBody();
        if ($payload === null) {
            $this->jsonError('Nieprawidłowy format danych JSON.', 400, 'invalid_json');
            return;
        }

        $gameId = $this->parsePositiveInt($payload['game_id'] ?? null);
        $participantUserId = $this->parsePositiveInt($payload['participant_user_id'] ?? null);
        $isPaid = $this->parseStrictBool($payload['paid'] ?? null);

        if ($gameId === null || $participantUserId === null || $isPaid === null) {
            $this->jsonError(
                'Podaj poprawne dane rozliczenia (game_id, participant_user_id, paid).',
                422,
                'validation_error',
            );
            return;
        }

        $game = $this->gameRepository->findById($gameId);
        if ($game === null) {
            $this->jsonError('Nie znaleziono wskazanej szatni.', 404, 'game_not_found');
            return;
        }

        if (!$user->canManageGame($game->getOrganizerId())) {
            $this->jsonError(
                'Tylko organizator tej ustawki lub moderator rejonu może rozliczać zrzutki BLIK.',
                403,
                'forbidden',
            );
            return;
        }

        $costPerPerson = $game->getCostPerPerson();
        if ($costPerPerson <= 0) {
            $this->jsonError(
                'Ta ustawka jest bezpłatna i nie wymaga rozliczania zrzutki.',
                422,
                'free_game',
            );
            return;
        }

        $updated = $this->gameParticipantRepository->markPaid(
            gameId: $gameId,
            userId: $participantUserId,
            isPaid: $isPaid,
        );

        if (!$updated) {
            $this->jsonError(
                'Nie znaleziono wskazanego gracza w składzie tej szatni.',
                404,
                'participant_not_found',
            );
            return;
        }

        if ($isPaid) {
            if ($participantUserId !== (int) $user->getId()) {
                $this->notifyPaymentConfirmed($game, $participantUserId);
            }
            $this->gamificationService?->onPaymentSettled($participantUserId);
        }

        $participants = $this->gameParticipantRepository->findByGameId($gameId);
        $summary = $this->computeFinanceSummary($game, $participants);

        $updatedParticipant = null;
        $currentUserId = (int) $user->getId();
        foreach ($participants as $participant) {
            if ($participant->getUserId() === $participantUserId && $participant->isSquad()) {
                $nickname = $participant->getUserNickname() ?? ('Gracz #' . $participantUserId);
                $isMe = $participantUserId === $currentUserId;
                $paidNow = $participant->isPaid();
                $updatedParticipant = [
                    'userId' => $participantUserId,
                    'nickname' => mb_strtoupper($nickname),
                    'paid' => $paidNow,
                    'statusLabel' => $paidNow ? 'OPŁACONE' : 'CZEKA (' . $costPerPerson . ' PLN)',
                    'actionLabel' => $paidNow ? ($isMe ? 'POTWIERDZONE' : 'ROZLICZONY') : 'DO ROZLICZENIA',
                    'nextPaid' => $paidNow ? 0 : 1,
                ];
                break;
            }
        }

        $this->json([
            'ok' => true,
            'message' => $isPaid
                ? 'Potwierdzono rozliczenie wpłaty BLIK w składzie.'
                : 'Cofnięto potwierdzenie wpłaty gracza.',
            'gameId' => $gameId,
            'participant' => $updatedParticipant,
            'summary' => $summary,
        ]);
    }

    /**
     * Endpoint JSON (POST /api/locker-room/remind) do wysyłania prawdziwych przypomnień
     * o zaległej zrzutce BLIK (dzwonek powiadomień + e-mail przez MailerService).
     */
    public function apiRemindUnpaid(): void
    {
        $user = $this->requireApiUser($this->authService);
        if ($user === null) {
            return;
        }

        if (!$this->requireValidApiCsrf()) {
            return;
        }

        $payload = $this->readJsonBody();
        if ($payload === null) {
            $this->jsonError('Nieprawidłowy format danych JSON.', 400, 'invalid_json');
            return;
        }

        $gameId = $this->parsePositiveInt($payload['game_id'] ?? null);
        $targetUserId = $this->parsePositiveInt($payload['participant_user_id'] ?? null);
        $remindAll = !empty($payload['all']);

        if ($gameId === null || (!$remindAll && $targetUserId === null)) {
            $this->jsonError(
                'Podaj game_id oraz participant_user_id lub all=true.',
                422,
                'validation_error',
            );
            return;
        }

        $details = $this->gameRepository->findDetailsById($gameId);
        if ($details === null) {
            $this->jsonError('Nie znaleziono wskazanej szatni.', 404, 'game_not_found');
            return;
        }

        $game = $details['game'];
        if (!$user->canManageGame($game->getOrganizerId())) {
            $this->jsonError(
                'Tylko organizator tej ustawki lub moderator rejonu może wysyłać przypomnienia o zrzutce.',
                403,
                'forbidden',
            );
            return;
        }

        $costPerPerson = $game->getCostPerPerson();
        if ($costPerPerson <= 0) {
            $this->jsonError(
                'Ta ustawka jest bezpłatna i nie ma zrzutki do rozliczenia.',
                422,
                'free_game',
            );
            return;
        }

        $targets = $this->gameParticipantRepository->findUnpaidSquadMembersWithSettings(
            $gameId,
            $remindAll ? null : $targetUserId,
        );

        if ($targets === []) {
            $this->jsonError(
                $remindAll
                    ? 'Wszyscy gracze w składzie są już rozliczeni.'
                    : 'Ten gracz ma już potwierdzoną wpłatę lub nie należy do składu.',
                409,
                'nothing_to_remind',
            );
            return;
        }

        $organizer = $details['organizer'];
        $organizerBlik = $details['organizerBlik'] ?? 'Do uzgodnienia w Szatni';
        $notifiedCount = 0;
        $emailedCount = 0;
        $skippedOptOutCount = 0;

        foreach ($targets as $target) {
            if (!$target['notifyBlikPings']) {
                $skippedOptOutCount++;
                continue;
            }

            if ($this->notificationRepository !== null) {
                $this->notificationRepository->create(
                    userId: $target['userId'],
                    category: NotificationRepository::CATEGORY_BLIK,
                    title: 'Przypomnienie o zrzutce (' . $costPerPerson . ' PLN) 💳',
                    body: $game->getTitle() . ' • BLIK: ' . $organizerBlik . ' (' . $organizer->getNickname() . ')',
                    linkUrl: '/locker-room?game=' . $gameId,
                );
            }
            $notifiedCount++;

            if ($this->mailerService !== null) {
                $sent = $this->mailerService->sendBlikReminderEmail(
                    toEmail: $target['email'],
                    nickname: $target['nickname'],
                    gameId: $gameId,
                    gameTitle: $game->getTitle(),
                    costPerPerson: $costPerPerson,
                    organizerNickname: $organizer->getNickname(),
                    organizerBlik: $organizerBlik,
                );
                if ($sent) {
                    $emailedCount++;
                }
            }
        }

        if ($notifiedCount === 0 && $skippedOptOutCount > 0) {
            $this->json([
                'ok' => true,
                'notifiedCount' => 0,
                'emailedCount' => 0,
                'skippedOptOutCount' => $skippedOptOutCount,
                'message' => $remindAll
                    ? 'Żaden z nieopłaconych graczy nie ma włączonych przypomnień BLIK w Ustawieniach.'
                    : 'Ten gracz ma wyłączone przypomnienia o zrzutkach BLIK w Ustawieniach.',
            ]);
            return;
        }

        $message = $notifiedCount === 1
            ? 'Wysłano przypomnienie o zrzutce BLIK (dzwonek' . ($emailedCount > 0 ? ' + e-mail' : '') . ').'
            : sprintf(
                'Wysłano przypomnienie BLIK do %d graczy (dzwonek%s)%s.',
                $notifiedCount,
                $emailedCount > 0 ? ' + ' . $emailedCount . ' e-mail' : '',
                $skippedOptOutCount > 0 ? ', pominięto ' . $skippedOptOutCount . ' (wyłączone w ustawieniach)' : '',
            );

        $this->json([
            'ok' => true,
            'notifiedCount' => $notifiedCount,
            'emailedCount' => $emailedCount,
            'skippedOptOutCount' => $skippedOptOutCount,
            'message' => $message,
        ]);
    }

    private function notifyPaymentConfirmed(Game $game, int $participantUserId): void
    {
        if ($this->notificationRepository === null) {
            return;
        }

        $costPerPerson = $game->getCostPerPerson();
        $gameId = (int) $game->getId();
        $this->notificationRepository->create(
            userId: $participantUserId,
            category: NotificationRepository::CATEGORY_BLIK,
            title: 'Wpłata BLIK potwierdzona ✔',
            body: sprintf(
                '%s • Rozliczono zrzutkę (%d PLN). Do zobaczenia na boisku!',
                $game->getTitle(),
                $costPerPerson,
            ),
            linkUrl: '/locker-room?game=' . $gameId,
        );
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

    /**
     * @param list<array{id: int, shortLabel: string}> $userGames
     * @param array<string, mixed> $activeGame
     */
    private function renderLockerRoom(
        User $user,
        array $userGames,
        array $activeGame,
        ?string $actionMessage = null,
        ?string $errorMessage = null,
    ): void {
        $this->render('locker-room', [
            'pageTitle' => 'DoGrywka - Szatnia',
            'activeNav' => 'locker-room',
            'player' => [
                'nickname' => $user->getNickname(),
                'avatarPath' => $user->getAvatarPath(),
                'level' => $user->getLevel(),
            ],
            'userGames' => $userGames,
            'activeGame' => $activeGame,
            'actionMessage' => $actionMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    /**
     * @param list<GameParticipant> $participants
     * @return array<string, mixed>
     */
    private function buildActiveGameData(
        Game $game,
        Pitch $pitch,
        User $organizer,
        ?string $organizerBlik,
        array $participants,
        User $currentUser,
    ): array {
        $currentUserId = (int) $currentUser->getId();
        $canManage = $currentUser->canManageGame($game->getOrganizerId());
        $gameId = (int) $game->getId();
        $costPerPerson = $game->getCostPerPerson();

        $squad = [];
        $bench = [];
        $squadSlotIndex = 1;
        $benchIndex = 1;
        $isCurrentUserParticipant = false;
        $currentUserParticipant = null;

        foreach ($participants as $participant) {
            if ($participant->getUserId() === $currentUserId) {
                $isCurrentUserParticipant = true;
                $currentUserParticipant = $participant;
            }
            $nickname = $participant->getUserNickname() ?? ('Gracz #' . $participant->getUserId());
            $initials = $this->extractInitials($nickname);

            if ($participant->isBench()) {
                $bench[] = [
                    'code' => '#R' . $benchIndex,
                    'initials' => $initials,
                    'nickname' => mb_strtoupper($nickname),
                    'note' => $participant->getNote() ?? ($benchIndex . '. w kolejce na ławce rezerwowych'),
                ];
                $benchIndex++;
                continue;
            }

            $isPaid = $costPerPerson === 0 || $participant->isPaid();

            $isOrganizer = $participant->getUserId() === $game->getOrganizerId();
            $isMe = $participant->getUserId() === $currentUserId;

            $squad[] = [
                'userId' => $participant->getUserId(),
                'slot' => str_pad((string) $squadSlotIndex, 2, '0', STR_PAD_LEFT),
                'initials' => $initials,
                'nickname' => mb_strtoupper($nickname),
                'isMe' => $isMe,
                'roleBadge' => $isOrganizer ? 'KAPITAN' : '',
                'paid' => $isPaid,
                'statusLabel' => $costPerPerson > 0
                    ? ($isPaid ? 'OPŁACONE' : 'CZEKA (' . $costPerPerson . ' PLN)')
                    : 'ZAPISANY',
                'note' => $participant->getNote() ?? ($costPerPerson > 0 ? ($isPaid ? 'Potwierdzony w składzie' : 'Czeka na rozliczenie') : 'Potwierdzony w składzie'),
                'actionLabel' => $costPerPerson > 0
                    ? ($isPaid ? ($isMe ? 'POTWIERDZONE' : 'OPŁACONE') : 'DO ROZLICZENIA')
                    : 'BEZ ZRZUTKI',
            ];
            $squadSlotIndex++;
        }

        $leaveBlockCode = $currentUserParticipant !== null
            ? $this->getLeaveBlockErrorCode($game, $currentUserParticipant)
            : null;
        $canLeave = $currentUserParticipant !== null && $leaveBlockCode === null;
        $leaveBlockedReason = $leaveBlockCode !== null
            ? (self::ERROR_MESSAGES[$leaveBlockCode] ?? null)
            : null;

        $summary = $this->computeFinanceSummary($game, $participants);
        $startsAt = $game->getStartsAtDateTime();
        $timePrefix = $startsAt !== null ? mb_strtoupper($startsAt->format('d.m H:i')) . ' • ' : '';

        $roleContextBadge = match (true) {
            $currentUserId === $game->getOrganizerId() => 'ROLA: KAPITAN',
            $currentUser->isModerator() => 'TRYB MODERATORA',
            default => '',
        };

        return [
            'id' => $gameId,
            'canManage' => $canManage,
            'isCurrentUserParticipant' => $isCurrentUserParticipant,
            'currentUserStatus' => $currentUserParticipant?->getStatus(),
            'canLeave' => $canLeave,
            'leaveBlockedReason' => $leaveBlockedReason,
            'roleContextBadge' => $roleContextBadge,
            'code' => 'USTAWKA #' . str_pad((string) $gameId, 3, '0', STR_PAD_LEFT),
            'sportTag' => mb_strtoupper($game->getSportLabel()),
            'statusBadge' => $summary['statusBadge'],
            'alertBanner' => $game->getAlertBanner(),
            'reservationCode' => $game->getReservationCode() ?? ('USTAWKA #' . $gameId),
            'title' => $timePrefix . mb_strtoupper($game->getTitle()),
            'shortLabel' => $this->formatShortTabLabel($game),
            'location' => $pitch->getName() . ' (' . $pitch->getFullAddress() . ')',
            'costPerPerson' => $summary['costPerPerson'],
            'targetAmount' => $summary['targetAmount'],
            'collectedAmount' => $summary['collectedAmount'],
            'missingAmount' => $summary['missingAmount'],
            'progressPercent' => $summary['progressPercent'],
            'slotsFilled' => $summary['slotsFilled'],
            'slotsTotal' => $summary['slotsTotal'],
            'paidCount' => $summary['paidCount'],
            'unpaidCount' => $summary['unpaidCount'],
            'organizer' => [
                'initials' => $this->extractInitials($organizer->getNickname()),
                'nickname' => mb_strtoupper($organizer->getNickname()),
                'role' => $costPerPerson > 0 ? 'GOSPODARZ SZATNI • ZBIÓRKA KASY' : 'ORGANIZATOR ZBIÓRKI',
                'note' => $game->getOrganizerNote()
                    ?? ($game->getDescription() ?? 'Zbiórka na obiekcie 15 minut przed rozpoczęciem gry.'),
                'blikPhone' => $costPerPerson > 0
                    ? ($organizerBlik ?? 'Do uzgodnienia w szatni')
                    : 'Brak zrzutki (0 PLN)',
            ],
            'squad' => $squad,
            'bench' => $bench,
            'rules' => $this->buildRules($game, $pitch, $costPerPerson),
        ];
    }

    private function formatShortTabLabel(Game $game): string
    {
        $startsAt = $game->getStartsAtDateTime();
        $when = $startsAt !== null ? $startsAt->format('d.m H:i') : 'Wkrótce';
        $title = trim($game->getTitle());
        if (mb_strlen($title) > 36) {
            $title = rtrim(mb_substr($title, 0, 35)) . '…';
        }

        $prefix = $game->isPrivate() ? '🔒 ' : '';

        return $when . ' • ' . $prefix . $title;
    }

    /**
     * @return list<array{title: string, desc: string}>
     */
    private function buildRules(Game $game, Pitch $pitch, int $costPerPerson): array
    {
        $rules = [
            [
                'title' => 'Punktualność na zbiórce',
                'desc' => 'Pojawiamy się na obiekcie ' . $pitch->getName() . ' minimum 10 minut przed startem.',
            ],
        ];

        if ($pitch->getNotes() !== null) {
            $rules[] = [
                'title' => 'Wymagania obiektu',
                'desc' => $pitch->getNotes(),
            ];
        }

        if ($costPerPerson > 0) {
            $rules[] = [
                'title' => 'Rozliczenie zrzutki (' . $costPerPerson . ' PLN)',
                'desc' => 'Rezygnacja w ostatniej chwili wymaga znalezienia zastępcy z ławki rezerwowych lub uregulowania składki.',
            ];
        } else {
            $rules[] = [
                'title' => 'Fair-play i wczesne wypisanie',
                'desc' => 'Jeśli nie możesz przyjść, wypisz się wcześniej, żeby kolejna osoba z ławki mogła wejść do składu.',
            ];
        }

        return $rules;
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

    private function extractInitials(string $nickname): string
    {
        $parts = preg_split('/[_.\s-]+/', trim($nickname)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr(trim($nickname), 0, 2)) ?: 'GR';
    }

    /**
     * Oblicza aktualne podsumowanie finansowe i frekwencyjne szatni (wspólne dla SSR i API JSON).
     *
     * @param list<GameParticipant> $participants
     * @return array{
     *     costPerPerson: int,
     *     targetAmount: int,
     *     collectedAmount: int,
     *     missingAmount: int,
     *     progressPercent: int,
     *     slotsFilled: int,
     *     slotsTotal: int,
     *     paidCount: int,
     *     unpaidCount: int,
     *     statusBadge: string,
     *     isSettled: bool
     * }
     */
    private function computeFinanceSummary(Game $game, array $participants): array
    {
        $costPerPerson = $game->getCostPerPerson();
        $targetAmount = $costPerPerson > 0 ? $game->getTotalCost() : 0;
        $slotsFilled = 0;
        $paidCount = 0;
        $unpaidCount = 0;

        foreach ($participants as $participant) {
            if (!$participant->isSquad()) {
                continue;
            }

            $slotsFilled++;
            $isPaid = $costPerPerson === 0 || $participant->isPaid();
            if ($isPaid) {
                $paidCount++;
            } else {
                $unpaidCount++;
            }
        }

        $slotsTotal = $game->getPlayersLimit();
        $collectedAmount = $costPerPerson > 0 ? min($targetAmount, $paidCount * $costPerPerson) : 0;
        $missingAmount = max(0, $targetAmount - $collectedAmount);
        $progressPercent = $targetAmount > 0
            ? (int) min(100, round(($collectedAmount / $targetAmount) * 100))
            : 100;

        $startsAt = $game->getStartsAtDateTime();
        $endsAt = $startsAt?->modify('+' . $game->getDurationMinutes() . ' minutes');
        $isFinished = $endsAt !== null && $endsAt->getTimestamp() < time();

        $statusBadge = match (true) {
            $isFinished && $unpaidCount > 0 => 'ZAKOŃCZONA • DO ROZLICZENIA!',
            $unpaidCount > 0 => 'DO ROZLICZENIA!',
            $costPerPerson > 0 => 'OPŁACONO W CAŁOŚCI',
            default => 'ZBIÓRKA BEZPŁATNA',
        };

        return [
            'costPerPerson' => $costPerPerson,
            'targetAmount' => $targetAmount,
            'collectedAmount' => $collectedAmount,
            'missingAmount' => $missingAmount,
            'progressPercent' => $progressPercent,
            'slotsFilled' => $slotsFilled,
            'slotsTotal' => $slotsTotal,
            'paidCount' => $paidCount,
            'unpaidCount' => $unpaidCount,
            'statusBadge' => $statusBadge,
            'isSettled' => $unpaidCount === 0,
        ];
    }

    private function parsePositiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $parsed = (int) $value;

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }

    private function parseStrictBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === '1') {
            return true;
        }

        if ($value === 0 || $value === '0') {
            return false;
        }

        return null;
    }
}
