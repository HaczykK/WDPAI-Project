<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Model\UserSettings;
use App\Repository\GameParticipantRepository;
use App\Repository\UserRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;

final class SettingsController extends AppController
{
    private const STATUS_MESSAGES = [
        'saved' => 'Ustawienia zostały zapisane w bazie danych.',
    ];

    public function __construct(
        private AuthService $authService,
        private UserSettingsRepository $userSettingsRepository,
        private GameParticipantRepository $gameParticipantRepository,
        private UserRepository $userRepository,
    ) {
    }

    public function show(): void
    {
        $user = $this->authService->requireAuthenticated();
        $userId = (int) $user->getId();
        $settingsModel = $this->userSettingsRepository->findOrDefaultByUserId($userId);

        $statusKey = trim((string) ($_GET['status'] ?? ''));
        $successMessage = self::STATUS_MESSAGES[$statusKey] ?? null;

        $this->renderSettings(
            $user,
            $this->mapSettingsToView($settingsModel, $user),
            successMessage: $successMessage,
        );
    }

    public function update(): void
    {
        $user = $this->authService->requireAuthenticated();
        if (!$this->requireValidCsrf()) {
            return;
        }

        $userId = (int) $user->getId();
        $existingSettings = $this->userSettingsRepository->findOrDefaultByUserId($userId);

        $rawRadius = (string) ($_POST['search_radius'] ?? '');
        $searchRadius = ctype_digit($rawRadius) ? (int) $rawRadius : 0;

        $formSettings = [
            'notify_match_alarm' => (string) ($_POST['notify_match_alarm'] ?? '') === '1',
            'notify_blik_pings' => (string) ($_POST['notify_blik_pings'] ?? '') === '1',
            'search_radius' => $searchRadius,
            'visibility' => trim((string) ($_POST['visibility'] ?? '')),
            'blik_number' => trim((string) ($_POST['blik_number'] ?? '')),
            'two_factor_enabled' => (string) ($_POST['two_factor_enabled'] ?? '') === '1',
        ];

        $errorMessage = $this->validateSettings($formSettings);

        if ($errorMessage !== null) {
            $formSettings['search_radius'] = max(
                UserSettings::MIN_SEARCH_RADIUS,
                min(UserSettings::MAX_SEARCH_RADIUS, $searchRadius > 0 ? $searchRadius : 3),
            );
            $this->renderSettings($user, $formSettings, errorMessage: $errorMessage);
            return;
        }

        $updatedSettings = new UserSettings(
            userId: $userId,
            city: $existingSettings->getCity(),
            district: $existingSettings->getDistrict(),
            sector: $existingSettings->getSector(),
            searchRadius: $formSettings['search_radius'],
            profileVisibility: $formSettings['visibility'],
            blikNumber: $formSettings['blik_number'] !== '' ? $formSettings['blik_number'] : null,
            notifyAssistant: $existingSettings->isNotifyAssistant(),
            notifyMatchAlarm: $formSettings['notify_match_alarm'],
            notifyBlikPings: $formSettings['notify_blik_pings'],
        );

        $this->userSettingsRepository->save($updatedSettings);
        $this->userRepository->setTwoFactorEnabled($userId, $formSettings['two_factor_enabled']);

        header('Location: /settings?status=saved', true, 303);
        exit;
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function renderSettings(
        User $user,
        array $settings,
        ?string $errorMessage = null,
        ?string $successMessage = null,
    ): void {
        $userId = (int) $user->getId();
        $liveMatches = $this->gameParticipantRepository->countByUserId($userId);

        $this->render('settings', [
            'pageTitle' => 'DoGrywka - Ustawienia',
            'activeNav' => 'settings',
            'player' => [
                'nickname' => $user->getNickname(),
                'avatarPath' => $user->getAvatarPath(),
                'email' => $user->getEmail(),
                'rank' => $user->getRankTitle(),
                'level' => $user->getLevel(),
                'badge' => mb_strtoupper($user->getRoleLabel()),
                'liveMatches' => $liveMatches,
            ],
            'settings' => $settings,
            'errorMessage' => $errorMessage,
            'successMessage' => $successMessage,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSettingsToView(UserSettings $settings, User $user): array
    {
        return [
            'notify_match_alarm' => $settings->isNotifyMatchAlarm(),
            'notify_blik_pings' => $settings->isNotifyBlikPings(),
            'search_radius' => $settings->getSearchRadius(),
            'visibility' => $settings->getProfileVisibility(),
            'blik_number' => $settings->getBlikNumber() ?? '',
            'two_factor_enabled' => $user->isTwoFactorEnabled(),
        ];
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function validateSettings(array $settings): ?string
    {
        $radius = (int) $settings['search_radius'];
        if ($radius < UserSettings::MIN_SEARCH_RADIUS || $radius > UserSettings::MAX_SEARCH_RADIUS) {
            return 'Promień wyszukiwania boisk musi mieścić się w zakresie 1–10 km.';
        }

        if (!in_array($settings['visibility'], [UserSettings::VISIBILITY_PUBLIC, UserSettings::VISIBILITY_SQUAD], true)) {
            return 'Wybierz poprawny tryb widoczności w składach.';
        }

        $rawBlik = trim((string) ($settings['blik_number'] ?? ''));
        if ($rawBlik !== '') {
            $blikDigits = preg_replace('/[\s-]+/', '', $rawBlik) ?? '';
            if (!preg_match('/^\d{9}$/', $blikDigits)) {
                return 'Numer telefonu do zrzutek BLIK musi składać się z 9 cyfr (np. 504 123 987).';
            }
        }

        return null;
    }
}
