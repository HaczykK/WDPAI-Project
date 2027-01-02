<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Game;
use App\Model\GameParticipant;
use App\Repository\GameParticipantRepository;
use App\Repository\NotificationRepository;
use App\Repository\StickerRepository;
use App\Repository\UserRepository;

/**
 * Serwis grywalizacji w domenie organizacji ustawek (bez statystyk meczowych):
 * - przyznaje punkty XP i awanse poziomów za tworzenie ustawek i odblokowywanie vlepek,
 * - automatycznie odblokowuje vlepki #02–#06 (ON CONFLICT DO NOTHING, odporne na farmienie),
 * - wysyła powiadomienia VLEPKA i POZIOM do dzwonka gracza.
 */
final class GamificationService
{
    public const XP_CREATE_GAME = 150;
    public const XP_STICKER_BONUS = 250;
    public const NIGHT_GAME_START_HOUR = 20;
    public const BLOCK_CLASSIC_MIN_ENTRIES = 3;

    public function __construct(
        private UserRepository $userRepository,
        private StickerRepository $stickerRepository,
        private GameParticipantRepository $gameParticipantRepository,
        private NotificationRepository $notificationRepository,
    ) {
    }

    /**
     * Wywoływane po utworzeniu nowej ustawki przez organizatora.
     */
    public function onGameCreated(int $organizerId, Game $game): void
    {
        if ($organizerId <= 0) {
            return;
        }

        $this->grantXp($organizerId, self::XP_CREATE_GAME);
        $this->unlockStickerAndReward($organizerId, StickerRepository::HOST_STICKER_CODE);

        if ($this->isNightGame($game)) {
            $this->unlockStickerAndReward($organizerId, StickerRepository::NIGHT_OWL_STICKER_CODE);
        }

        $this->checkBlockClassicSticker($organizerId);
    }

    /**
     * Wywoływane po dołączeniu gracza do składu lub na ławkę rezerwowych.
     */
    public function onGameJoined(int $userId, Game $game, string $status): void
    {
        if ($userId <= 0) {
            return;
        }

        if ($status === GameParticipant::STATUS_BENCH) {
            $this->unlockStickerAndReward($userId, StickerRepository::SQUAD_SAVIOR_STICKER_CODE);
        }

        if ($this->isNightGame($game)) {
            $this->unlockStickerAndReward($userId, StickerRepository::NIGHT_OWL_STICKER_CODE);
        }

        $this->checkBlockClassicSticker($userId);
    }

    /**
     * Wywoływane po potwierdzeniu wpłaty BLIK gracza w Szatni.
     */
    public function onPaymentSettled(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        if ($this->gameParticipantRepository->calculateUnpaidDebtForUser($userId) === 0) {
            $this->unlockStickerAndReward($userId, StickerRepository::CLEAN_SHEET_STICKER_CODE);
        }
    }

    private function checkBlockClassicSticker(int $userId): void
    {
        if ($this->gameParticipantRepository->countByUserId($userId) >= self::BLOCK_CLASSIC_MIN_ENTRIES) {
            $this->unlockStickerAndReward($userId, StickerRepository::REGULAR_BLOCK_STICKER_CODE);
        }
    }

    private function isNightGame(Game $game): bool
    {
        $startsAt = $game->getStartsAtDateTime();
        if ($startsAt === null) {
            return false;
        }

        return (int) $startsAt->format('G') >= self::NIGHT_GAME_START_HOUR;
    }

    private function unlockStickerAndReward(int $userId, string $stickerCode): void
    {
        $unlocked = $this->stickerRepository->awardByCode($userId, $stickerCode);
        if (!$unlocked) {
            return;
        }

        $sticker = $this->stickerRepository->findByCode($stickerCode);
        $stickerName = $sticker !== null ? $sticker->getName() : ('Vlepka ' . $stickerCode);
        $stickerIcon = $sticker !== null ? $sticker->getIcon() : '🏅';

        $this->notificationRepository->create(
            userId: $userId,
            category: NotificationRepository::CATEGORY_STICKER,
            title: 'Nowa vlepka: ' . $stickerName . ' ' . $stickerIcon,
            body: sprintf(
                'Odblokowano %s (+%d XP). Sprawdź swoją Ścianę Sław w Profilu!',
                $stickerCode,
                self::XP_STICKER_BONUS,
            ),
            linkUrl: '/profile',
        );

        $this->grantXp($userId, self::XP_STICKER_BONUS);
    }

    private function grantXp(int $userId, int $deltaXp): void
    {
        $result = $this->userRepository->addXp($userId, $deltaXp);
        if ($result === null || !$result['leveledUp']) {
            return;
        }

        $this->notificationRepository->create(
            userId: $userId,
            category: NotificationRepository::CATEGORY_LEVEL,
            title: 'Awans na Poziom ' . $result['newLevel'] . '! 🏆',
            body: 'Twoja aktualna ranga: ' . $result['rankTitle'] . '. Tak trzymaj na boisku!',
            linkUrl: '/home',
        );
    }
}
