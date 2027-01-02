<?php

declare(strict_types=1);

$appEnv = strtolower(trim((string) (getenv('APP_ENV') ?: 'production')));
$isProduction = $appEnv === 'production';

ini_set('log_errors', '1');
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('display_startup_errors', $isProduction ? '0' : '1');

$renderServerError = static function (string $errorRef): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $acceptHeader = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $wantsJson = str_starts_with($requestPath, '/api/')
        || (str_contains($acceptHeader, 'application/json') && !str_contains($acceptHeader, 'text/html'));

    if (!headers_sent()) {
        http_response_code(500);
        header('Cache-Control: no-store');
    }

    if ($wantsJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode(
            [
                'ok' => false,
                'code' => 'internal_server_error',
                'error' => 'Wystąpił wewnętrzny błąd serwera. Spróbuj ponownie później.',
                'ref' => $errorRef,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
        return;
    }

    $pageTitle = 'DoGrywka - 500 Błąd serwera';
    $templatePath = __DIR__ . '/views/server-error.html.php';
    if (is_file($templatePath)) {
        require $templatePath;
        return;
    }

    echo '<h1>500 - Błąd serwera</h1>';
};

set_exception_handler(static function (\Throwable $exception) use ($renderServerError): void {
    $errorRef = bin2hex(random_bytes(4));
    error_log(sprintf(
        '[DOGRYWKA_ERROR ref=%s] %s: %s in %s:%d%s%s',
        $errorRef,
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        PHP_EOL,
        $exception->getTraceAsString(),
    ));

    $renderServerError($errorRef);
});

register_shutdown_function(static function () use ($renderServerError): void {
    $lastError = error_get_last();
    if ($lastError === null) {
        return;
    }

    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (!in_array($lastError['type'], $fatalTypes, true)) {
        return;
    }

    $errorRef = bin2hex(random_bytes(4));
    error_log(sprintf(
        '[DOGRYWKA_FATAL ref=%s] %s in %s:%d',
        $errorRef,
        (string) ($lastError['message'] ?? 'Fatal error'),
        (string) ($lastError['file'] ?? 'unknown'),
        (int) ($lastError['line'] ?? 0),
    ));

    $renderServerError($errorRef);
});

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controller\AppController;
use App\Controller\DefaultController;
use App\Controller\GameController;
use App\Controller\LockerRoomController;
use App\Controller\ModerationController;
use App\Controller\NotificationController;
use App\Controller\ProfileController;
use App\Controller\RegionController;
use App\Controller\SecurityController;
use App\Controller\SettingsController;
use App\Database;
use App\Repository\GameParticipantRepository;
use App\Repository\GameRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\NotificationRepository;
use App\Repository\PasswordResetRepository;
use App\Repository\PitchRepository;
use App\Repository\StickerRepository;
use App\Repository\TwoFactorCodeRepository;
use App\Repository\UserRepository;
use App\Repository\UserSettingsRepository;
use App\Routing;
use App\Service\AuthService;
use App\Service\AvatarUploadService;
use App\Service\CsrfService;
use App\Service\GamificationService;
use App\Service\GoogleOAuthService;
use App\Service\MailerService;

$forceHttps = in_array(
    strtolower(trim((string) (getenv('APP_FORCE_HTTPS') ?: ''))),
    ['1', 'true', 'yes', 'on'],
    true,
);

if ($forceHttps && !AuthService::isHttpsRequest()) {
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $requestPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');
    $isAuthRoute = in_array($requestPath, ['/', '/login', '/register', '/forgot-password', '/reset-password'], true)
        || str_starts_with($requestPath, '/login/')
        || str_starts_with($requestPath, '/auth/');

    if ($isAuthRoute) {
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $statusCode = in_array($method, ['GET', 'HEAD'], true) ? 301 : 308;
        header('Location: https://' . $host . $requestUri, true, $statusCode);
        exit;
    }
}

$database = null;
$getConnection = static function () use (&$database): PDO {
    $database ??= new Database();

    return $database->connect();
};

$userRepository = null;
$getUserRepository = static function () use (&$userRepository, $getConnection): UserRepository {
    $userRepository ??= new UserRepository($getConnection());

    return $userRepository;
};

$authService = null;
$getAuthService = static function () use (&$authService, $getUserRepository): AuthService {
    $authService ??= new AuthService($getUserRepository);

    return $authService;
};

$csrfService = null;
$getCsrfService = static function () use (&$csrfService, $getAuthService): CsrfService {
    $csrfService ??= new CsrfService($getAuthService());

    return $csrfService;
};

$mailerService = null;
$getMailerService = static function () use (&$mailerService): MailerService {
    $mailerService ??= new MailerService();

    return $mailerService;
};

$googleOAuthService = null;
$getGoogleOAuthService = static function () use (&$googleOAuthService): GoogleOAuthService {
    $googleOAuthService ??= new GoogleOAuthService();

    return $googleOAuthService;
};

$avatarUploadService = null;
$getAvatarUploadService = static function () use (&$avatarUploadService): AvatarUploadService {
    $avatarUploadService ??= new AvatarUploadService(__DIR__ . '/uploads/avatars');

    return $avatarUploadService;
};

$gamificationService = null;
$getGamificationService = static function () use (&$gamificationService, $getConnection, $getUserRepository): GamificationService {
    if ($gamificationService === null) {
        $connection = $getConnection();
        $gamificationService = new GamificationService(
            $getUserRepository(),
            new StickerRepository($connection),
            new GameParticipantRepository($connection),
            new NotificationRepository($connection),
        );
    }

    return $gamificationService;
};

$attachCsrf = static function (AppController $controller) use ($getCsrfService): AppController {
    $controller->setCsrfService($getCsrfService());

    return $controller;
};

$routing = new Routing([
    DefaultController::class => static fn (): DefaultController => new DefaultController(),
    SecurityController::class => static function () use ($getConnection, $getUserRepository, $getAuthService, $getMailerService, $getGoogleOAuthService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new SecurityController(
            $getUserRepository(),
            new UserSettingsRepository($connection),
            new StickerRepository($connection),
            $getAuthService(),
            new LoginAttemptRepository($connection),
            $getMailerService(),
            new PasswordResetRepository($connection),
            new TwoFactorCodeRepository($connection),
            $getGoogleOAuthService(),
        ));
    },
    RegionController::class => static function () use ($getConnection, $getAuthService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new RegionController(
            $getAuthService(),
            new UserSettingsRepository($connection),
            new GameRepository($connection),
            new GameParticipantRepository($connection),
        ));
    },
    LockerRoomController::class => static function () use ($getConnection, $getAuthService, $getMailerService, $getGamificationService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new LockerRoomController(
            $getAuthService(),
            new GameRepository($connection),
            new GameParticipantRepository($connection),
            new NotificationRepository($connection),
            $getMailerService(),
            $getGamificationService(),
        ));
    },
    NotificationController::class => static function () use ($getConnection, $getAuthService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new NotificationController(
            $getAuthService(),
            new NotificationRepository($connection),
        ));
    },
    ProfileController::class => static function () use ($getConnection, $getUserRepository, $getAuthService, $getAvatarUploadService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new ProfileController(
            $getAuthService(),
            $getUserRepository(),
            new StickerRepository($connection),
            new GameRepository($connection),
            new GameParticipantRepository($connection),
            $getAvatarUploadService(),
        ));
    },
    SettingsController::class => static function () use ($getConnection, $getUserRepository, $getAuthService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new SettingsController(
            $getAuthService(),
            new UserSettingsRepository($connection),
            new GameParticipantRepository($connection),
            $getUserRepository(),
        ));
    },
    GameController::class => static function () use ($getConnection, $getAuthService, $getGamificationService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new GameController(
            $getAuthService(),
            new UserSettingsRepository($connection),
            new PitchRepository($connection),
            new GameRepository($connection),
            new GameParticipantRepository($connection),
            new NotificationRepository($connection),
            $getGamificationService(),
        ));
    },
    ModerationController::class => static function () use ($getConnection, $getUserRepository, $getAuthService, $attachCsrf): AppController {
        $connection = $getConnection();

        return $attachCsrf(new ModerationController(
            $getAuthService(),
            new GameRepository($connection),
            $getUserRepository(),
        ));
    },
]);

$routing->get('/', SecurityController::class, 'login');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/login/verify', SecurityController::class, 'verifyTwoFactor');
$routing->post('/login/verify', SecurityController::class, 'verifyTwoFactor');
$routing->get('/auth/google', SecurityController::class, 'googleRedirect');
$routing->get('/auth/google/callback', SecurityController::class, 'googleCallback');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->get('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->post('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->get('/reset-password', SecurityController::class, 'resetPassword');
$routing->post('/reset-password', SecurityController::class, 'resetPassword');
$routing->get('/home', DefaultController::class, 'index', static function () use ($getConnection, $getAuthService, $attachCsrf): AppController {
    $connection = $getConnection();

    return $attachCsrf(new DefaultController(
        $getAuthService(),
        new StickerRepository($connection),
        new GameRepository($connection),
        new GameParticipantRepository($connection),
    ));
});
$routing->get('/region', RegionController::class, 'show');
$routing->get('/api/games', RegionController::class, 'apiGames');
$routing->get('/locker-room', LockerRoomController::class, 'show');
$routing->post('/locker-room', LockerRoomController::class, 'handleAction');
$routing->post('/api/locker-room/payment', LockerRoomController::class, 'apiTogglePayment');
$routing->post('/api/locker-room/remind', LockerRoomController::class, 'apiRemindUnpaid');
$routing->get('/api/notifications', NotificationController::class, 'index');
$routing->post('/api/notifications/read', NotificationController::class, 'markRead');
$routing->get('/profile', ProfileController::class, 'show');
$routing->post('/profile', ProfileController::class, 'update');
$routing->get('/settings', SettingsController::class, 'show');
$routing->post('/settings', SettingsController::class, 'update');
$routing->get('/game-create', GameController::class, 'create');
$routing->post('/game-create', GameController::class, 'store');
$routing->get('/game/{id}', GameController::class, 'show');
$routing->post('/game/{id}/join', GameController::class, 'join');
$routing->post('/api/games/{id}/join', GameController::class, 'apiJoin');
$routing->post('/game/{id}/delete', GameController::class, 'delete');
$routing->get('/moderation', ModerationController::class, 'index');
$routing->post('/moderation', ModerationController::class, 'handleAction');
$routing->get('/faq', DefaultController::class, 'faq');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}
