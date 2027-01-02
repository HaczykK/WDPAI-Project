<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Obsługuje przepływ autoryzacji Google OAuth 2.0 (Authorization Code Flow):
 * budowanie URL zgody, wymianę kodu na access_token i pobranie zweryfikowanego profilu użytkownika.
 */
final class GoogleOAuthService
{
    private const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    private const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;

    public function __construct()
    {
        $this->clientId = $this->readEnv('GOOGLE_CLIENT_ID', '');
        $this->clientSecret = $this->readEnv('GOOGLE_CLIENT_SECRET', '');

        $appUrl = rtrim($this->readEnv('APP_URL', 'http://localhost:8080'), '/');
        $this->redirectUri = $this->readEnv('GOOGLE_REDIRECT_URI', $appUrl . '/auth/google/callback');
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== ''
            && $this->clientSecret !== ''
            && $this->redirectUri !== '';
    }

    public function buildAuthorizationUrl(string $state): string
    {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ];

        return self::AUTH_ENDPOINT . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Wymienia kod autoryzacyjny Google na profil użytkownika (wyłącznie ze zweryfikowanym adresem e-mail).
     *
     * @return array{googleId: string, email: string, name: string}|null
     */
    public function exchangeCodeForUserProfile(string $code): ?array
    {
        $trimmedCode = trim($code);
        if (!$this->isConfigured() || $trimmedCode === '') {
            return null;
        }

        $tokenResponse = $this->httpRequest(
            url: self::TOKEN_ENDPOINT,
            method: 'POST',
            headers: ['Content-Type: application/x-www-form-urlencoded'],
            body: http_build_query([
                'code' => $trimmedCode,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'redirect_uri' => $this->redirectUri,
                'grant_type' => 'authorization_code',
            ]),
        );

        if ($tokenResponse === null) {
            return null;
        }

        $accessToken = is_string($tokenResponse['access_token'] ?? null)
            ? trim($tokenResponse['access_token'])
            : '';

        if ($accessToken === '') {
            error_log('[DOGRYWKA_GOOGLE_OAUTH] Missing access_token in Google token response.');

            return null;
        }

        $userInfo = $this->httpRequest(
            url: self::USERINFO_ENDPOINT,
            method: 'GET',
            headers: ['Authorization: Bearer ' . $accessToken],
        );

        if ($userInfo === null) {
            return null;
        }

        $googleId = is_string($userInfo['sub'] ?? null) ? trim($userInfo['sub']) : '';
        $email = is_string($userInfo['email'] ?? null) ? mb_strtolower(trim($userInfo['email'])) : '';
        $emailVerified = ($userInfo['email_verified'] ?? false) === true;
        $name = is_string($userInfo['name'] ?? null) ? trim($userInfo['name']) : '';

        if ($googleId === '' || $email === '' || !$emailVerified || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            error_log('[DOGRYWKA_GOOGLE_OAUTH] Incomplete or unverified Google user profile.');

            return null;
        }

        return [
            'googleId' => $googleId,
            'email' => $email,
            'name' => $name,
        ];
    }

    /**
     * @param list<string> $headers
     * @return array<string, mixed>|null
     */
    private function httpRequest(
        string $url,
        string $method,
        array $headers = [],
        ?string $body = null,
    ): ?array {
        if (!function_exists('curl_init')) {
            error_log('[DOGRYWKA_GOOGLE_OAUTH] cURL extension is not available.');

            return null;
        }

        $handle = curl_init($url);
        if ($handle === false) {
            return null;
        }

        $requestHeaders = array_merge(['Accept: application/json'], $headers);

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $requestHeaders,
        ]);

        if ($method === 'POST') {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body ?? '');
        }

        $rawResponse = curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if (!is_string($rawResponse) || $rawResponse === '' || $statusCode < 200 || $statusCode >= 300) {
            error_log(sprintf(
                '[DOGRYWKA_GOOGLE_OAUTH] HTTP error status=%d url=%s curl_err="%s"',
                $statusCode,
                $url,
                $curlError,
            ));

            return null;
        }

        $decoded = json_decode($rawResponse, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function readEnv(string $name, string $default): string
    {
        $value = getenv($name);
        if ($value === false) {
            return $default;
        }

        return trim($value);
    }
}
