#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'This script can only be executed from the command line.';
    exit(1);
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Database;
use App\Repository\GameParticipantRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\NotificationRepository;
use App\Repository\PasswordResetRepository;
use App\Repository\TwoFactorCodeRepository;
use App\Service\CronTaskService;
use App\Service\MailerService;

$logFile = dirname(__DIR__) . '/storage/logs/cron.log';
$writeLog = static function (string $level, string $message, array $context = []) use ($logFile): void {
    $entry = sprintf(
        '[%s] [%s] %s %s%s',
        (new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')))->format('Y-m-d H:i:s'),
        $level,
        $message,
        $context !== [] ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
        PHP_EOL,
    );

    fwrite(STDOUT, $entry);

    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
};

try {
    $connection = (new Database())->connect();

    $cronService = new CronTaskService(
        new PasswordResetRepository($connection),
        new TwoFactorCodeRepository($connection),
        new LoginAttemptRepository($connection),
        new GameParticipantRepository($connection),
        new MailerService(),
        new NotificationRepository($connection),
    );

    $summary = $cronService->runAll(reminderWindowHours: 2, auditRetentionDays: 30);
    $writeLog('INFO', 'CRON run completed', $summary);
    exit(0);
} catch (\Throwable $exception) {
    $writeLog('ERROR', 'CRON run failed', [
        'exception' => $exception::class,
        'message' => $exception->getMessage(),
    ]);
    exit(1);
}
