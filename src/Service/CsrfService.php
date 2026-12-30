<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Zarządza tokenami anty-CSRF przechowywanymi w sesji PHP
 * (wspiera zarówno formularze POST, jak i nagłówek X-CSRF-Token dla fetch API).
 */
final class CsrfService
{
    public const FORM_FIELD = '_csrf_token';
    public const HEADER_NAME = 'X-CSRF-Token';

    private const SESSION_KEY = '_csrf_token';

    public function __construct(
        private AuthService $authService,
    ) {
    }

    public function getToken(): string
    {
        $this->authService->startSession();

        $existing = $_SESSION[self::SESSION_KEY] ?? null;
        if (is_string($existing) && preg_match('/^[a-f0-9]{64}$/', $existing) === 1) {
            return $existing;
        }

        return $this->rotateToken();
    }

    public function rotateToken(): string
    {
        $this->authService->startSession();

        $token = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY] = $token;

        return $token;
    }

    public function validateToken(?string $submittedToken): bool
    {
        $this->authService->startSession();

        $stored = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($stored) || $stored === '') {
            return false;
        }

        if (!is_string($submittedToken)) {
            return false;
        }

        $trimmed = trim($submittedToken);
        if ($trimmed === '') {
            return false;
        }

        return hash_equals($stored, $trimmed);
    }

    public function validateRequest(): bool
    {
        return $this->validateToken($this->extractTokenFromRequest());
    }

    public function extractTokenFromRequest(): ?string
    {
        $postToken = $_POST[self::FORM_FIELD] ?? null;
        if (is_string($postToken) && trim($postToken) !== '') {
            return trim($postToken);
        }

        $serverHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (is_string($serverHeader) && trim($serverHeader) !== '') {
            return trim($serverHeader);
        }

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (is_string($name) && strcasecmp($name, self::HEADER_NAME) === 0 && is_string($value)) {
                        $trimmed = trim($value);
                        if ($trimmed !== '') {
                            return $trimmed;
                        }
                    }
                }
            }
        }

        return null;
    }
}
