<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Model\UserSettings;
use App\Repository\LoginAttemptRepository;
use App\Repository\StickerRepository;
use App\Repository\UserRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthService;
use PDOException;

final class SecurityController extends AppController
{
    private const LOGIN_STATUS_MESSAGES = [
        'registered' => 'Konto zostało utworzone! Otrzymałeś powitalną vlepkę #01 — możesz się teraz zalogować.',
        'logged_out' => 'Wylogowano pomyślnie. Do zobaczenia na boisku!',
    ];

    private const LOGIN_ERROR_MESSAGES = [
        'auth_required' => 'Zaloguj się, aby uzyskać dostęp do tej strony.',
        'account_banned' => 'To konto zostało zablokowane przez moderatora rejonu.',
    ];

    public function __construct(
        private UserRepository $userRepository,
        private UserSettingsRepository $userSettingsRepository,
        private StickerRepository $stickerRepository,
        private AuthService $authService,
        private LoginAttemptRepository $loginAttemptRepository,
    ) {
    }

    public function login(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            if ($this->authService->getCurrentUser() !== null) {
                header('Location: /home', true, 303);
                exit;
            }

            $statusKey = trim((string) ($_GET['status'] ?? ''));
            $errorKey = trim((string) ($_GET['error'] ?? ''));

            $this->render('login', [
                'pageTitle' => 'DoGrywka - Zaloguj się',
                'errorMessage' => self::LOGIN_ERROR_MESSAGES[$errorKey] ?? null,
                'successMessage' => self::LOGIN_STATUS_MESSAGES[$statusKey] ?? null,
            ]);
            return;
        }

        if (!$this->requireValidCsrf()) {
            return;
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $oldInput = [
            'login' => $login,
        ];

        $errorMessage = $this->validateLogin($login, $password);

        if ($errorMessage !== null) {
            http_response_code(422);
            $this->render('login', [
                'pageTitle' => 'DoGrywka - Zaloguj się',
                'errorMessage' => $errorMessage,
                'oldInput' => $oldInput,
            ]);
            return;
        }

        $clientIp = $this->resolveClientIp();
        $userAgent = is_string($_SERVER['HTTP_USER_AGENT'] ?? null) ? $_SERVER['HTTP_USER_AGENT'] : null;

        $recentFailures = $this->loginAttemptRepository->countRecentFailures($login, $clientIp);
        if ($recentFailures >= LoginAttemptRepository::MAX_ATTEMPTS) {
            $retryAfterSeconds = $this->loginAttemptRepository->secondsUntilUnlock($login, $clientIp);
            $this->auditFailedLogin($login, $clientIp, LoginAttemptRepository::REASON_RATE_LIMITED, $userAgent);
            $this->renderRateLimitedLogin($oldInput, $retryAfterSeconds);
            return;
        }

        $user = $this->userRepository->findByLogin($login);

        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            $this->auditFailedLogin($login, $clientIp, LoginAttemptRepository::REASON_INVALID_CREDENTIALS, $userAgent);

            if ($recentFailures + 1 >= LoginAttemptRepository::MAX_ATTEMPTS) {
                $retryAfterSeconds = $this->loginAttemptRepository->secondsUntilUnlock($login, $clientIp);
                $this->renderRateLimitedLogin($oldInput, $retryAfterSeconds);
                return;
            }

            http_response_code(401);
            $this->render('login', [
                'pageTitle' => 'DoGrywka - Zaloguj się',
                'errorMessage' => 'Nieprawidłowy e-mail/login lub hasło.',
                'oldInput' => $oldInput,
            ]);
            return;
        }

        if ($user->isBanned()) {
            $this->auditFailedLogin($login, $clientIp, LoginAttemptRepository::REASON_ACCOUNT_BANNED, $userAgent);
            http_response_code(403);
            $this->render('login', [
                'pageTitle' => 'DoGrywka - Zaloguj się',
                'errorMessage' => 'To konto zostało zablokowane przez moderatora rejonu.',
                'oldInput' => $oldInput,
            ]);
            return;
        }

        $this->loginAttemptRepository->clearActiveWindow($login, $clientIp);
        $this->authService->login($user);

        header('Location: /home', true, 303);
        exit;
    }

    public function logout(): void
    {
        if (!$this->requireValidCsrf()) {
            return;
        }

        $this->authService->logout();

        header('Location: /login?status=logged_out', true, 303);
        exit;
    }

    private function validateLogin(string $login, string $password): ?string
    {
        if ($login === '') {
            return 'Podaj adres e-mail lub login.';
        }

        if ($password === '') {
            return 'Podaj hasło.';
        }

        return null;
    }

    /**
     * @param array{login: string} $oldInput
     */
    private function renderRateLimitedLogin(array $oldInput, int $retryAfterSeconds): void
    {
        $waitMinutes = max(1, (int) ceil($retryAfterSeconds / 60));

        http_response_code(429);
        header('Retry-After: ' . max(1, $retryAfterSeconds));

        $this->render('login', [
            'pageTitle' => 'DoGrywka - Zaloguj się',
            'errorMessage' => sprintf(
                'Zbyt wiele nieudanych prób logowania. Konto zostało tymczasowo zablokowane — spróbuj ponownie za ok. %d min.',
                $waitMinutes,
            ),
            'oldInput' => $oldInput,
        ]);
    }

    private function auditFailedLogin(
        string $login,
        string $clientIp,
        string $reason,
        ?string $userAgent,
    ): void {
        $this->loginAttemptRepository->recordFailure($login, $clientIp, $reason, $userAgent);

        $safeLogin = preg_replace('/[\r\n\t]+/', ' ', mb_substr(trim($login), 0, 120)) ?? '';
        error_log(sprintf(
            '[DOGRYWKA_AUTH_AUDIT] failed_login login="%s" ip="%s" reason="%s"',
            $safeLogin,
            $clientIp,
            $reason,
        ));
    }

    private function resolveClientIp(): string
    {
        $forwardedFor = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null;
        if (is_string($forwardedFor) && trim($forwardedFor) !== '') {
            $firstHop = trim(explode(',', $forwardedFor)[0]);
            if (filter_var($firstHop, FILTER_VALIDATE_IP) !== false) {
                return $firstHop;
            }
        }

        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        if (is_string($remoteAddr) && filter_var(trim($remoteAddr), FILTER_VALIDATE_IP) !== false) {
            return trim($remoteAddr);
        }

        return '0.0.0.0';
    }

    public function forgotPassword(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->render('forgot-password', [
                'pageTitle' => 'DoGrywka - Odzyskiwanie hasła',
            ]);
            return;
        }

        if (!$this->requireValidCsrf()) {
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));

        $oldInput = [
            'email' => $email,
        ];

        $errorMessage = $this->validateForgotPassword($email);

        if ($errorMessage !== null) {
            $this->render('forgot-password', [
                'pageTitle' => 'DoGrywka - Odzyskiwanie hasła',
                'errorMessage' => $errorMessage,
                'oldInput' => $oldInput,
            ]);
            return;
        }

        // TODO: weryfikacja adresu w PostgreSQL i wysyłka tokenu resetującego przez Mailpit w kolejnym etapie
        $this->render('forgot-password', [
            'pageTitle' => 'DoGrywka - Odzyskiwanie hasła',
            'successMessage' => 'Jeśli podany adres istnieje w bazie, wyślemy na niego link resetujący (wysyłkę przez Mailpit podepniemy w kolejnym etapie).',
        ]);
    }

    private function validateForgotPassword(string $email): ?string
    {
        if ($email === '') {
            return 'Podaj adres e-mail przypisany do konta.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'Podaj poprawny adres e-mail.';
        }

        return null;
    }

    public function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            if ($this->authService->getCurrentUser() !== null) {
                header('Location: /home', true, 303);
                exit;
            }

            $this->render('register', [
                'pageTitle' => 'DoGrywka - Zarejestruj się',
            ]);
            return;
        }

        if (!$this->requireValidCsrf()) {
            return;
        }

        $nickname = trim((string) ($_POST['nickname'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $acceptTerms = (string) ($_POST['accept_terms'] ?? '') === '1';

        $oldInput = [
            'nickname' => $nickname,
            'email' => $email,
        ];

        $errorMessage = $this->validateRegistration(
            $nickname,
            $email,
            $password,
            $passwordConfirm,
            $acceptTerms,
        );

        if ($errorMessage !== null) {
            $this->render('register', [
                'pageTitle' => 'DoGrywka - Zarejestruj się',
                'errorMessage' => $errorMessage,
                'oldInput' => $oldInput,
            ]);
            return;
        }

        if ($this->userRepository->existsByNickname($nickname)) {
            $this->render('register', [
                'pageTitle' => 'DoGrywka - Zarejestruj się',
                'errorMessage' => 'Ten nick jest już zajęty. Wybierz inny.',
                'oldInput' => $oldInput,
            ]);
            return;
        }

        if ($this->userRepository->existsByEmail($email)) {
            $this->render('register', [
                'pageTitle' => 'DoGrywka - Zarejestruj się',
                'errorMessage' => 'Konto z tym adresem e-mail już istnieje.',
                'oldInput' => $oldInput,
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $this->userRepository->runInTransaction(function () use ($nickname, $email, $passwordHash): void {
                $createdUser = $this->userRepository->create(new User(
                    id: null,
                    nickname: $nickname,
                    email: mb_strtolower($email),
                    passwordHash: $passwordHash,
                    role: User::ROLE_PLAYER,
                    level: 1,
                    xp: 0,
                ));

                $userId = (int) $createdUser->getId();
                $this->userSettingsRepository->save(UserSettings::defaultsForUser($userId));
                $this->stickerRepository->awardByCode($userId, StickerRepository::WELCOME_STICKER_CODE);
            });
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                $this->render('register', [
                    'pageTitle' => 'DoGrywka - Zarejestruj się',
                    'errorMessage' => 'Konto o takim nicku lub adresie e-mail już istnieje.',
                    'oldInput' => $oldInput,
                ]);
                return;
            }

            throw $exception;
        }

        header('Location: /login?status=registered', true, 303);
        exit;
    }

    private function validateRegistration(
        string $nickname,
        string $email,
        string $password,
        string $passwordConfirm,
        bool $acceptTerms,
    ): ?string {
        if ($nickname === '' || mb_strlen($nickname) < 3 || mb_strlen($nickname) > 30) {
            return 'Nick musi mieć od 3 do 30 znaków.';
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $nickname)) {
            return 'Nick może zawierać tylko litery, cyfry i podkreślnik (_).';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'Podaj poprawny adres e-mail.';
        }

        if (mb_strlen($password) < 8) {
            return 'Hasło musi mieć co najmniej 8 znaków.';
        }

        if ($password !== $passwordConfirm) {
            return 'Podane hasła nie są takie same.';
        }

        if (!$acceptTerms) {
            return 'Musisz zaakceptować zasady rejonu i regulamin.';
        }

        return null;
    }
}
