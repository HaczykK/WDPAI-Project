<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controller\DefaultController;
use App\Controller\GameController;
use App\Controller\LockerRoomController;
use App\Controller\ProfileController;
use App\Controller\RegionController;
use App\Controller\SecurityController;
use App\Controller\SettingsController;
use App\Routing;

$routing = new Routing();

$routing->get('/', SecurityController::class, 'login');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'register');
$routing->get('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->post('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->get('/home', DefaultController::class, 'index');
$routing->get('/region', RegionController::class, 'show');
$routing->get('/locker-room', LockerRoomController::class, 'show');
$routing->post('/locker-room', LockerRoomController::class, 'handleAction');
$routing->get('/profile', ProfileController::class, 'show');
$routing->get('/settings', SettingsController::class, 'show');
$routing->post('/settings', SettingsController::class, 'update');
$routing->get('/game-create', GameController::class, 'create');
$routing->post('/game-create', GameController::class, 'store');
$routing->get('/game/{id}', GameController::class, 'show');
$routing->post('/game/{id}/join', GameController::class, 'join');
$routing->get('/faq', DefaultController::class, 'faq');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}
