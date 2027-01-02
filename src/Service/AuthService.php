<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\UserRepository;
use Closure;
use LogicException;

/**
 * Zarządza sesją PHP oraz odczytem aktualnie zalogowanego użytkownika.
 */
final class AuthService
{
    private const SESSION_USER_ID_KEY = 'auth_user_id';
    private const SESSION_USER_ROLE_KEY = 'auth_user_role';
    private const SESSION_PENDING_2FA_USER_ID_KEY = 'pending_2fa_user_id';
    private const SESSION_PENDING_2FA_CREATED_AT_KEY = 'pending_2fa_created_at';
    private const SESSION_PENDING_2FA_REMEMBER_KEY = 'pending_2fa_remember_me';
    private const SESSION_OAUTH_STATE_KEY = 'google_oauth_state';
    private const SESSION_OAUTH_STATE_CREATED_AT_KEY = 'google_oauth_state_created_at';
    private const PENDING_2FA_TTL_SECONDS = 600;
    private const OAUTH_STATE_TTL_SECONDS = 600;
    private const REMEMBER_ME_LIFETIME_SECONDS = 1209600; // 14 dni

    private ?UserRepository $userRepository = null;
    private ?User $resolvedUser = null;
    private bool $userResolved = false;
    private bool $loggedOutBecauseBanned = false;

    /**
     * @param Closure(): UserRepository $userRepositoryProvider
     */
    public function __construct(
        private Closure $userRepositoryProvider,
    ) {
    }

    /**
     * Wykrywa połączenie HTTPS bezpośrednio lub za reverse proxy (X-Forwarded-Proto).
     */
    public static function isHttpsRequest(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return true;
        }

        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($forwardedProto) && trim($forwardedProto) !== '') {
            $firstProto = strtolower(trim(explode(',', $forwardedProto)[0]));
            if ($firstProto === 'https') {
                return true;
            }
        }

        $forwardedSsl = $_SERVER['HTTP_X_FORWARDED_SSL'] ?? '';
        if (is_string($forwardedSsl) && strtolower(trim($forwardedSsl)) === 'on') {
            return true;
        }

        return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    public function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $isHttps = self::isHttpsRequest();

        ini_set('session.gc_maxlifetime', (string) self::REMEMBER_ME_LIFETIME_SECONDS);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public function login(User $user, bool $rememberMe = false): void
    {
        $userId = $user->getId();
        if ($userId === null || $userId <= 0) {
            throw new LogicException('Nie można zalogować użytkownika bez zapisanego identyfikatora.');
        }

        $this->startSession();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $this->applySessionCookieLifetime($rememberMe ? self::REMEMBER_ME_LIFETIME_SECONDS : 0);
        }

        unset(
            $_SESSION[self::SESSION_PENDING_2FA_USER_ID_KEY],
            $_SESSION[self::SESSION_PENDING_2FA_CREATED_AT_KEY],
            $_SESSION[self::SESSION_PENDING_2FA_REMEMBER_KEY],
        );

        $_SESSION[self::SESSION_USER_ID_KEY] = $userId;
        $_SESSION[self::SESSION_USER_ROLE_KEY] = $user->getRole();

        $this->resolvedUser = $user;
        $this->userResolved = true;
        $this->loggedOutBecauseBanned = false;
    }

    /**
     * Rozpoczyna etap pośredni logowania 2FA (użytkownik NIE otrzymuje jeszcze pełnej sesji).
     */
    public function startPendingTwoFactor(User $user, bool $rememberMe = false): void
    {
        $userId = $user->getId();
        if ($userId === null || $userId <= 0) {
            throw new LogicException('Nie można rozpocząć weryfikacji 2FA dla użytkownika bez identyfikatora.');
        }

        $this->startSession();

        unset(
            $_SESSION[self::SESSION_USER_ID_KEY],
            $_SESSION[self::SESSION_USER_ROLE_KEY],
        );

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_PENDING_2FA_USER_ID_KEY] = $userId;
        $_SESSION[self::SESSION_PENDING_2FA_CREATED_AT_KEY] = time();
        $_SESSION[self::SESSION_PENDING_2FA_REMEMBER_KEY] = $rememberMe;

        $this->resolvedUser = null;
        $this->userResolved = false;
        $this->loggedOutBecauseBanned = false;
    }

    public function isPendingTwoFactorRememberMe(): bool
    {
        $this->startSession();

        return !empty($_SESSION[self::SESSION_PENDING_2FA_REMEMBER_KEY]);
    }

    public function getPendingTwoFactorUserId(): ?int
    {
        $this->startSession();

        $rawId = $_SESSION[self::SESSION_PENDING_2FA_USER_ID_KEY] ?? null;
        $createdAt = $_SESSION[self::SESSION_PENDING_2FA_CREATED_AT_KEY] ?? null;

        $userId = null;
        if (is_int($rawId) && $rawId > 0) {
            $userId = $rawId;
        } elseif (is_string($rawId) && ctype_digit($rawId) && (int) $rawId > 0) {
            $userId = (int) $rawId;
        }

        if ($userId === null || !is_int($createdAt) || (time() - $createdAt) > self::PENDING_2FA_TTL_SECONDS) {
            $this->clearPendingTwoFactor();

            return null;
        }

        return $userId;
    }

    public function clearPendingTwoFactor(): void
    {
        $this->startSession();

        unset(
            $_SESSION[self::SESSION_PENDING_2FA_USER_ID_KEY],
            $_SESSION[self::SESSION_PENDING_2FA_CREATED_AT_KEY],
            $_SESSION[self::SESSION_PENDING_2FA_REMEMBER_KEY],
        );
    }

    private function applySessionCookieLifetime(int $lifetimeSeconds): void
    {
        if (PHP_SAPI === 'cli' || headers_sent() || !ini_get('session.use_cookies')) {
            return;
        }

        $sessionId = session_id();
        if ($sessionId === '') {
            return;
        }

        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            $sessionId,
            [
                'expires' => $lifetimeSeconds > 0 ? time() + $lifetimeSeconds : 0,
                'path' => (string) ($params['path'] ?? '/'),
                'domain' => (string) ($params['domain'] ?? ''),
                'secure' => self::isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ],
        );
    }

    /**
     * Generuje jednorazowy losowy parametr state do ochrony przepływu OAuth 2.0 przed CSRF.
     */
    public function createOAuthState(): string
    {
        $this->startSession();

        $state = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_OAUTH_STATE_KEY] = $state;
        $_SESSION[self::SESSION_OAUTH_STATE_CREATED_AT_KEY] = time();

        return $state;
    }

    /**
     * Weryfikuje i natychmiast unieważnia jednorazowy parametr state z callbacka OAuth 2.0.
     */
    public function consumeAndVerifyOAuthState(?string $submittedState): bool
    {
        $this->startSession();

        $storedState = $_SESSION[self::SESSION_OAUTH_STATE_KEY] ?? null;
        $createdAt = $_SESSION[self::SESSION_OAUTH_STATE_CREATED_AT_KEY] ?? null;

        unset(
            $_SESSION[self::SESSION_OAUTH_STATE_KEY],
            $_SESSION[self::SESSION_OAUTH_STATE_CREATED_AT_KEY],
        );

        if (
            !is_string($storedState)
            || $storedState === ''
            || !is_int($createdAt)
            || (time() - $createdAt) > self::OAUTH_STATE_TTL_SECONDS
            || !is_string($submittedState)
            || trim($submittedState) === ''
        ) {
            return false;
        }

        return hash_equals($storedState, trim($submittedState));
    }

    public function logout(): void
    {
        $this->startSession();

        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => (string) ($params['path'] ?? '/'),
                        'domain' => (string) ($params['domain'] ?? ''),
                        'secure' => (bool) ($params['secure'] ?? false),
                        'httponly' => (bool) ($params['httponly'] ?? true),
                        'samesite' => (string) ($params['samesite'] ?? 'Lax'),
                    ],
                );
            }

            session_destroy();
        }

        $this->resolvedUser = null;
        $this->userResolved = false;
    }

    public function getUserId(): ?int
    {
        $this->startSession();

        $rawId = $_SESSION[self::SESSION_USER_ID_KEY] ?? null;
        if (is_int($rawId) && $rawId > 0) {
            return $rawId;
        }

        if (is_string($rawId) && ctype_digit($rawId) && (int) $rawId > 0) {
            return (int) $rawId;
        }

        return null;
    }

    public function getUserRole(): ?string
    {
        $this->startSession();

        $role = $_SESSION[self::SESSION_USER_ROLE_KEY] ?? null;

        return is_string($role) && $role !== '' ? $role : null;
    }

    public function isAuthenticated(): bool
    {
        return $this->getUserId() !== null;
    }

    public function getCurrentUser(): ?User
    {
        if ($this->userResolved) {
            return $this->resolvedUser;
        }

        $userId = $this->getUserId();
        if ($userId === null) {
            $this->resolvedUser = null;
            $this->userResolved = true;

            return null;
        }

        $user = $this->resolveUserRepository()->findById($userId);
        if ($user === null) {
            $this->logout();

            return null;
        }

        if ($user->isBanned()) {
            $this->logout();
            $this->loggedOutBecauseBanned = true;

            return null;
        }

        $_SESSION[self::SESSION_USER_ROLE_KEY] = $user->getRole();
        $this->resolvedUser = $user;
        $this->userResolved = true;

        return $user;
    }

    /**
     * Wymaga aktywnej sesji; niezalogowanych przekierowuje na ekran logowania (PRG 303).
     */
    public function requireAuthenticated(): User
    {
        $user = $this->getCurrentUser();
        if ($user !== null) {
            return $user;
        }

        $errorCode = $this->loggedOutBecauseBanned ? 'account_banned' : 'auth_required';
        header('Location: /login?error=' . $errorCode, true, 303);
        exit;
    }

    public function wasLoggedOutBecauseBanned(): bool
    {
        return $this->loggedOutBecauseBanned;
    }

    public function hasRole(string ...$roles): bool
    {
        $user = $this->getCurrentUser();

        return $user !== null && $user->hasRole(...$roles);
    }

    private function resolveUserRepository(): UserRepository
    {
        $this->userRepository ??= ($this->userRepositoryProvider)();

        return $this->userRepository;
    }
}
