<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Sticker;
use App\Model\User;
use App\Repository\GameParticipantRepository;
use App\Repository\StickerRepository;
use App\Repository\UserRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;
use DateTimeImmutable;
use DateTimeZone;
use PDOException;

final class ProfileController extends AppController
{
    private const STATUS_MESSAGES = [
        'profile_updated' => 'Zmiany w profilu zostały zapisane w bazie danych.',
    ];

    public function __construct(
        private AuthService $authService,
        private UserRepository $userRepository,
        private UserSettingsRepository $userSettingsRepository,
        private StickerRepository $stickerRepository,
        private GameParticipantRepository $gameParticipantRepository,
    ) {
    }

    public function show(): void
    {
        $user = $this->authService->requireAuthenticated();
        $statusKey = trim((string) ($_GET['status'] ?? ''));
        $editOpen = (string) ($_GET['edit'] ?? '') === '1';

        $this->renderProfile(
            user: $user,
            editOpen: $editOpen,
            editForm: [
                'nickname' => $user->getNickname(),
                'bio' => $user->getBio() ?? '',
            ],
            statusMessage: self::STATUS_MESSAGES[$statusKey] ?? null,
        );
    }

    public function update(): void
    {
        $user = $this->authService->requireAuthenticated();
        if (!$this->requireValidCsrf()) {
            return;
        }

        $userId = (int) $user->getId();

        $nickname = trim((string) ($_POST['nickname'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));

        $editForm = [
            'nickname' => $nickname,
            'bio' => $bio,
        ];

        $errorMessage = $this->validateProfileUpdate($nickname, $bio);

        if ($errorMessage === null && $this->userRepository->existsByNicknameExcludingUser($nickname, $userId)) {
            $errorMessage = 'Ten nick jest już zajęty przez innego gracza.';
        }

        if ($errorMessage !== null) {
            $this->renderProfile(
                user: $user,
                editOpen: true,
                editForm: $editForm,
                errorMessage: $errorMessage,
            );
            return;
        }

        try {
            $this->userRepository->updateProfile(
                userId: $userId,
                nickname: $nickname,
                bio: $bio !== '' ? $bio : null,
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                $this->renderProfile(
                    user: $user,
                    editOpen: true,
                    editForm: $editForm,
                    errorMessage: 'Ten nick jest już zajęty przez innego gracza.',
                );
                return;
            }

            throw $exception;
        }

        header('Location: /profile?status=profile_updated', true, 303);
        exit;
    }

    /**
     * @param array{nickname: string, bio: string} $editForm
     */
    private function renderProfile(
        User $user,
        bool $editOpen,
        array $editForm,
        ?string $statusMessage = null,
        ?string $errorMessage = null,
    ): void {
        $userId = (int) $user->getId();
        $settings = $this->userSettingsRepository->findOrDefaultByUserId($userId);
        $stickerModels = $this->stickerRepository->findByUserId($userId);
        $totalStickersAvailable = max(count($stickerModels), $this->stickerRepository->countAll());
        $attendanceCount = $this->gameParticipantRepository->countByUserId($userId);

        $stickers = array_map(
            static fn (Sticker $sticker): array => [
                'code' => $sticker->getCode(),
                'category' => $sticker->getCategory(),
                'tag' => $sticker->getTag(),
                'tone' => $sticker->getTone(),
                'icon' => $sticker->getIcon(),
                'name' => $sticker->getName(),
                'shortDesc' => $sticker->getShortDesc(),
                'longDesc' => $sticker->getLongDesc(),
            ],
            $stickerModels,
        );

        $player = [
            'nickname' => $user->getNickname(),
            'rank' => $user->getRankTitle(),
            'roleLabel' => $user->getRoleLabel(),
            'isModerator' => $user->isModerator(),
            'level' => $user->getLevel(),
            'sector' => $settings->getCity(),
            'block' => $settings->getDistrict(),
            'leagueBadge' => 'LIVE',
            'attendanceCount' => $attendanceCount,
            'availability' => '100% Dyspozycyjność',
            'note' => $user->getBio() ?? '',
            'reputation' => 'SZTYWNA',
            'debt' => '0.00 PLN',
            'squadName' => 'Dzikie Boiska',
            'squadStatus' => 'AKTYWNY',
            'squadDescription' => sprintf(
                '%s — %s. Zasięg radaru: do %d km. Aktywne zapisy w bazie: %d.',
                $settings->getCity(),
                $settings->getDistrict(),
                $settings->getSearchRadius(),
                $attendanceCount,
            ),
        ];

        $this->render('profile', [
            'pageTitle' => 'DoGrywka - Twój Profil',
            'activeNav' => 'profile',
            'player' => $player,
            'stickers' => $stickers,
            'totalStickersAvailable' => $totalStickersAvailable,
            'lastUnlockedLabel' => $this->formatLastUnlockedLabel($stickerModels),
            'editOpen' => $editOpen,
            'editForm' => $editForm,
            'statusMessage' => $statusMessage,
            'errorMessage' => $errorMessage,
        ]);
    }

    private function validateProfileUpdate(string $nickname, string $bio): ?string
    {
        $nickLen = mb_strlen($nickname);
        if ($nickname === '' || $nickLen < 3 || $nickLen > 30) {
            return 'Nick musi mieć od 3 do 30 znaków.';
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $nickname)) {
            return 'Nick może zawierać tylko litery, cyfry i podkreślnik (_).';
        }

        if (mb_strlen($bio) > 240) {
            return 'Notatka ze składu nie może przekraczać 240 znaków.';
        }

        return null;
    }

    /**
     * @param list<Sticker> $stickers
     */
    private function formatLastUnlockedLabel(array $stickers): string
    {
        if ($stickers === []) {
            return 'BRAK ODBLOKOWAŃ';
        }

        $awardedAt = $stickers[0]->getAwardedAt();
        if ($awardedAt === null) {
            return 'AKTYWNA KOLEKCJA';
        }

        try {
            $date = (new DateTimeImmutable($awardedAt))
                ->setTimezone(new DateTimeZone('Europe/Warsaw'));

            return $date->format('d.m.Y');
        } catch (\Throwable) {
            return 'AKTYWNA KOLEKCJA';
        }
    }
}
