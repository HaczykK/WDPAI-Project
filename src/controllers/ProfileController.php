<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Sticker;
use App\Repository\GameParticipantRepository;
use App\Repository\StickerRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;
use DateTimeImmutable;
use DateTimeZone;

final class ProfileController extends AppController
{
    public function __construct(
        private AuthService $authService,
        private UserSettingsRepository $userSettingsRepository,
        private StickerRepository $stickerRepository,
        private GameParticipantRepository $gameParticipantRepository,
    ) {
    }

    public function show(): void
    {
        $user = $this->authService->requireAuthenticated();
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
            'sector' => $settings->getSector(),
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
                '%s — %s (%s). Aktywne zapisy w bazie: %d.',
                $settings->getSector(),
                $settings->getDistrict(),
                $settings->getCity(),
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
        ]);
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
