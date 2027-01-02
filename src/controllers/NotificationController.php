<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\NotificationRepository;
use App\Service\AuthService;

final class NotificationController extends AppController
{
    public function __construct(
        private AuthService $authService,
        private NotificationRepository $notificationRepository,
    ) {
    }

    /**
     * GET /api/notifications — pobiera licznik nieprzeczytanych i ostatnie powiadomienia gracza.
     */
    public function index(): void
    {
        $user = $this->requireApiUser($this->authService);
        if ($user === null) {
            return;
        }

        $userId = (int) $user->getId();
        $notifications = $this->notificationRepository->findRecentForUser($userId, 12);
        $unreadCount = $this->notificationRepository->countUnreadForUser($userId);

        $this->json([
            'ok' => true,
            'unreadCount' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * POST /api/notifications/read — oznacza jedno lub wszystkie powiadomienia jako przeczytane.
     */
    public function markRead(): void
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

        $userId = (int) $user->getId();
        $markAll = !empty($payload['all']);

        if ($markAll) {
            $this->notificationRepository->markAllAsRead($userId);
        } else {
            $rawId = $payload['id'] ?? null;
            $notificationId = is_int($rawId)
                ? $rawId
                : (is_string($rawId) && ctype_digit($rawId) ? (int) $rawId : 0);

            if ($notificationId <= 0) {
                $this->jsonError('Podaj poprawny identyfikator powiadomienia lub flagę all.', 422, 'validation_error');
                return;
            }

            $this->notificationRepository->markAsRead($notificationId, $userId);
        }

        $this->json([
            'ok' => true,
            'unreadCount' => $this->notificationRepository->countUnreadForUser($userId),
        ]);
    }
}
