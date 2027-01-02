<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\GameParticipantRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\NotificationRepository;
use App\Repository\PasswordResetRepository;
use App\Repository\TwoFactorCodeRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Serwis cyklicznych zadań porządkowych i powiadomień (CRON):
 * - usuwanie wygasłych tokenów resetu hasła, kodów 2FA i starych wpisów login_attempts,
 * - idempotentna wysyłka przypomnień meczowych (2h przed startem) przez MailerService oraz dzwonek powiadomień.
 */
final class CronTaskService
{
    public function __construct(
        private PasswordResetRepository $passwordResetRepository,
        private TwoFactorCodeRepository $twoFactorCodeRepository,
        private LoginAttemptRepository $loginAttemptRepository,
        private GameParticipantRepository $gameParticipantRepository,
        private MailerService $mailerService,
        private ?NotificationRepository $notificationRepository = null,
    ) {
    }

    /**
     * Uruchamia pełny cykl zadań CRON. Odporne na wielokrotne wywołanie (idempotentne).
     *
     * @return array{
     *     expiredResetTokensDeleted: int,
     *     expiredTwoFactorCodesDeleted: int,
     *     oldLoginAttemptsDeleted: int,
     *     remindersFound: int,
     *     remindersSent: int,
     *     remindersFailed: int
     * }
     */
    public function runAll(int $reminderWindowHours = 2, int $auditRetentionDays = 30): array
    {
        $expiredResetTokensDeleted = $this->passwordResetRepository->deleteExpired();
        $expiredTwoFactorCodesDeleted = $this->twoFactorCodeRepository->deleteExpired();
        $oldLoginAttemptsDeleted = $this->loginAttemptRepository->deleteOlderThanDays($auditRetentionDays);

        $pendingReminders = $this->gameParticipantRepository->findPendingMatchReminders($reminderWindowHours);
        $remindersSent = 0;
        $remindersFailed = 0;

        foreach ($pendingReminders as $item) {
            $startsAtLabel = $this->formatStartsAt($item['startsAt']);
            $locationLabel = trim($item['pitchName'] . ' (' . $item['pitchAddress'] . ')');

            $sent = $this->mailerService->sendMatchReminderEmail(
                toEmail: $item['userEmail'],
                nickname: $item['userNickname'],
                gameId: $item['gameId'],
                gameTitle: $item['gameTitle'],
                startsAtLabel: $startsAtLabel,
                locationLabel: $locationLabel,
                costPerPerson: $item['costPerPerson'],
                isPaid: $item['isPaid'],
            );

            if ($sent) {
                $this->gameParticipantRepository->markReminderSent($item['participantId']);
                if ($this->notificationRepository !== null) {
                    $this->notificationRepository->create(
                        userId: $item['userId'],
                        category: NotificationRepository::CATEGORY_ALARM,
                        title: 'Zbiórka za mniej niż 2h! ⏰',
                        body: $item['gameTitle'] . ' • ' . $startsAtLabel . ' • ' . $item['pitchName'],
                        linkUrl: '/locker-room?game=' . $item['gameId'],
                    );
                }
                $remindersSent++;
            } else {
                $remindersFailed++;
            }
        }

        return [
            'expiredResetTokensDeleted' => $expiredResetTokensDeleted,
            'expiredTwoFactorCodesDeleted' => $expiredTwoFactorCodesDeleted,
            'oldLoginAttemptsDeleted' => $oldLoginAttemptsDeleted,
            'remindersFound' => count($pendingReminders),
            'remindersSent' => $remindersSent,
            'remindersFailed' => $remindersFailed,
        ];
    }

    private function formatStartsAt(string $rawStartsAt): string
    {
        try {
            $date = (new DateTimeImmutable($rawStartsAt))
                ->setTimezone(new DateTimeZone('Europe/Warsaw'));

            return $date->format('d.m.Y, H:i');
        } catch (\Throwable) {
            return $rawStartsAt;
        }
    }
}
