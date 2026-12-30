<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Game;
use App\Model\Pitch;
use App\Model\User;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use App\Service\AuthService;

final class ModerationController extends AppController
{
    private const STATUS_MESSAGES = [
        'game_deleted' => 'Ustawka została usunięta z rejonu.',
        'role_updated' => 'Rola użytkownika została zaktualizowana w bazie danych.',
        'user_banned' => 'Konto użytkownika zostało zablokowane.',
        'user_unbanned' => 'Blokada konta użytkownika została zdjęta.',
    ];

    private const ERROR_MESSAGES = [
        'not_found' => 'Nie znaleziono wskazanej ustawki.',
        'user_not_found' => 'Nie znaleziono wskazanego użytkownika.',
        'invalid_role' => 'Wybrano nieprawidłową rolę użytkownika.',
        'self_demote_forbidden' => 'Nie możesz odebrać sobie samemu uprawnień moderatora.',
        'self_ban_forbidden' => 'Nie możesz zbanować własnego konta.',
        'invalid_action' => 'Nieznana akcja panelu moderacji.',
    ];

    public function __construct(
        private AuthService $authService,
        private GameRepository $gameRepository,
        private UserRepository $userRepository,
    ) {
    }

    public function index(): void
    {
        $currentUser = $this->authService->requireAuthenticated();
        if (!$currentUser->isModerator()) {
            $this->renderForbidden('Dostęp do Panelu Moderatora Rejonu mają wyłącznie użytkownicy z rolą moderatora.');
            return;
        }

        $gameRows = $this->gameRepository->findAllForModeration();
        $userModels = $this->userRepository->findAll();

        $games = array_map(
            fn (array $row): array => $this->mapGameRow($row['game'], $row['pitch'], $row['organizer'], $row['squadCount'], $row['benchCount']),
            $gameRows,
        );

        $currentUserId = (int) $currentUser->getId();
        $users = array_map(
            static fn (User $user): array => [
                'id' => (int) $user->getId(),
                'nickname' => $user->getNickname(),
                'email' => $user->getEmail(),
                'role' => $user->getRole(),
                'roleLabel' => $user->getRoleLabel(),
                'level' => $user->getLevel(),
                'isBanned' => $user->isBanned(),
                'isSelf' => (int) $user->getId() === $currentUserId,
            ],
            $userModels,
        );

        $privateGamesCount = count(array_filter(
            $games,
            static fn (array $game): bool => $game['visibility'] === Game::VISIBILITY_PRIVATE,
        ));
        $moderatorsCount = count(array_filter(
            $userModels,
            static fn (User $user): bool => $user->isModerator(),
        ));
        $bannedCount = count(array_filter(
            $userModels,
            static fn (User $user): bool => $user->isBanned(),
        ));

        $statusKey = trim((string) ($_GET['status'] ?? ''));
        $errorKey = trim((string) ($_GET['error'] ?? ''));

        $this->render('moderation', [
            'pageTitle' => 'DoGrywka - Panel Moderatora',
            'activeNav' => 'profile',
            'moderator' => [
                'nickname' => $currentUser->getNickname(),
                'level' => $currentUser->getLevel(),
                'roleLabel' => $currentUser->getRoleLabel(),
            ],
            'stats' => [
                'gamesTotal' => count($games),
                'gamesPrivate' => $privateGamesCount,
                'usersTotal' => count($users),
                'moderatorsTotal' => $moderatorsCount,
                'bannedTotal' => $bannedCount,
            ],
            'games' => $games,
            'users' => $users,
            'statusMessage' => self::STATUS_MESSAGES[$statusKey] ?? null,
            'errorMessage' => self::ERROR_MESSAGES[$errorKey] ?? null,
        ]);
    }

    public function handleAction(): void
    {
        $currentUser = $this->authService->requireAuthenticated();
        if (!$currentUser->isModerator()) {
            $this->renderForbidden('Tylko moderator rejonu może wykonywać akcje w panelu moderacji.');
            return;
        }

        if (!$this->requireValidCsrf()) {
            return;
        }

        $action = trim((string) ($_POST['action'] ?? ''));

        if ($action === 'delete_game') {
            $rawGameId = (string) ($_POST['game_id'] ?? '');
            if (!ctype_digit($rawGameId)) {
                header('Location: /moderation?error=not_found', true, 303);
                exit;
            }

            $deleted = $this->gameRepository->delete((int) $rawGameId);
            $query = $deleted ? 'status=game_deleted' : 'error=not_found';

            header('Location: /moderation?' . $query, true, 303);
            exit;
        }

        if ($action === 'update_role') {
            $rawUserId = (string) ($_POST['user_id'] ?? '');
            $newRole = trim((string) ($_POST['role'] ?? ''));

            if (!ctype_digit($rawUserId)) {
                header('Location: /moderation?error=user_not_found', true, 303);
                exit;
            }

            if (!in_array($newRole, [User::ROLE_PLAYER, User::ROLE_MODERATOR], true)) {
                header('Location: /moderation?error=invalid_role', true, 303);
                exit;
            }

            $targetUserId = (int) $rawUserId;
            if ($targetUserId === (int) $currentUser->getId() && $newRole !== User::ROLE_MODERATOR) {
                header('Location: /moderation?error=self_demote_forbidden', true, 303);
                exit;
            }

            $updated = $this->userRepository->updateRole($targetUserId, $newRole);
            $query = $updated ? 'status=role_updated' : 'error=user_not_found';

            header('Location: /moderation?' . $query, true, 303);
            exit;
        }

        if ($action === 'toggle_ban') {
            $rawUserId = (string) ($_POST['user_id'] ?? '');
            $rawBanned = (string) ($_POST['banned'] ?? '');

            if (!ctype_digit($rawUserId)) {
                header('Location: /moderation?error=user_not_found', true, 303);
                exit;
            }

            if (!in_array($rawBanned, ['0', '1'], true)) {
                header('Location: /moderation?error=invalid_action', true, 303);
                exit;
            }

            $targetUserId = (int) $rawUserId;
            if ($targetUserId === (int) $currentUser->getId()) {
                header('Location: /moderation?error=self_ban_forbidden', true, 303);
                exit;
            }

            $shouldBan = $rawBanned === '1';
            $updated = $this->userRepository->setBanned($targetUserId, $shouldBan);
            $query = $updated
                ? ($shouldBan ? 'status=user_banned' : 'status=user_unbanned')
                : 'error=user_not_found';

            header('Location: /moderation?' . $query, true, 303);
            exit;
        }

        header('Location: /moderation?error=invalid_action', true, 303);
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapGameRow(
        Game $game,
        Pitch $pitch,
        User $organizer,
        int $squadCount,
        int $benchCount,
    ): array {
        $startsAt = $game->getStartsAtDateTime();

        return [
            'id' => (int) $game->getId(),
            'title' => $game->getTitle(),
            'sportLabel' => $game->getSportLabel(),
            'visibility' => $game->getVisibility(),
            'visibilityLabel' => $game->getVisibility() === Game::VISIBILITY_PRIVATE ? 'PRYWATNA' : 'PUBLICZNA',
            'startsAtLabel' => $startsAt?->format('d.m.Y, H:i') ?? 'Termin wkrótce',
            'pitchName' => $pitch->getName(),
            'address' => $pitch->getFullAddress(),
            'organizerNickname' => $organizer->getNickname(),
            'squadRatio' => $squadCount . '/' . $game->getPlayersLimit(),
            'benchCount' => $benchCount,
            'costPerPerson' => $game->getCostPerPerson(),
        ];
    }
}
