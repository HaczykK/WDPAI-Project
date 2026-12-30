<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Service\AuthService;
use App\Service\CsrfService;

abstract class AppController
{
    private ?CsrfService $csrfService = null;

    public function setCsrfService(CsrfService $csrfService): void
    {
        $this->csrfService = $csrfService;
    }

    protected function getCsrfToken(): string
    {
        return $this->csrfService !== null ? $this->csrfService->getToken() : '';
    }

    protected function isCsrfValid(): bool
    {
        return $this->csrfService !== null && $this->csrfService->validateRequest();
    }

    /**
     * Weryfikuje token CSRF dla formularzy POST (zwraca 403 Forbidden przy niezgodności).
     */
    protected function requireValidCsrf(
        string $message = 'Token bezpieczeństwa formularza (CSRF) wygasł lub jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.',
    ): bool {
        if ($this->isCsrfValid()) {
            return true;
        }

        $this->renderForbidden($message);

        return false;
    }

    /**
     * Weryfikuje token CSRF dla endpointów JSON POST (zwraca 403 JSON przy niezgodności).
     */
    protected function requireValidApiCsrf(): bool
    {
        if ($this->isCsrfValid()) {
            return true;
        }

        $this->jsonError(
            'Nieprawidłowy lub brakujący token bezpieczeństwa CSRF. Odśwież stronę i spróbuj ponownie.',
            403,
            'invalid_csrf',
        );

        return false;
    }

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        if ($this->csrfService !== null && !array_key_exists('csrfToken', $variables)) {
            $variables['csrfToken'] = $this->csrfService->getToken();
        }

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    protected function renderForbidden(string $message = 'Nie masz uprawnień do wykonania tej operacji.'): void
    {
        http_response_code(403);
        $this->render('forbidden', [
            'pageTitle' => 'DoGrywka - 403 Brak uprawnień',
            'message' => $message,
        ]);
    }

    /**
     * Wysyła odpowiedź JSON z właściwym kodem HTTP i nagłówkami.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Wysyła spójną odpowiedź błędu JSON dla endpointów API.
     *
     * @param array<string, mixed> $extra
     */
    protected function jsonError(
        string $message,
        int $statusCode = 400,
        string $code = 'bad_request',
        array $extra = [],
    ): void {
        $this->json(
            array_merge(
                [
                    'ok' => false,
                    'code' => $code,
                    'error' => $message,
                ],
                $extra,
            ),
            $statusCode,
        );
    }

    /**
     * Odczytuje i dekoduje ciało żądania JSON jako tablicę asocjacyjną.
     *
     * @return array<string, mixed>|null
     */
    protected function readJsonBody(): ?array
    {
        $rawBody = file_get_contents('php://input');
        if (!is_string($rawBody) || trim($rawBody) === '') {
            return null;
        }

        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return null;
        }

        return $decoded;
    }

    /**
     * Weryfikuje aktywną sesję dla endpointów JSON (zwraca 401/403 JSON zamiast redirectu 303).
     */
    protected function requireApiUser(AuthService $authService): ?User
    {
        $user = $authService->getCurrentUser();
        if ($user !== null) {
            return $user;
        }

        if ($authService->wasLoggedOutBecauseBanned()) {
            $this->jsonError(
                'To konto zostało zablokowane przez moderatora rejonu.',
                403,
                'account_banned',
            );

            return null;
        }

        $this->jsonError(
            'Sesja wygasła lub nie jesteś zalogowany. Zaloguj się ponownie.',
            401,
            'auth_required',
        );

        return null;
    }
}
