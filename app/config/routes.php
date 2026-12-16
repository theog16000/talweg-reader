<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Controller\LibraryController;
use App\Controller\BookshopController;
use App\Controller\ReaderController;
use App\Controller\BranchingReaderController;
use App\Controller\BookController;
use App\Controller\AwardController;
use App\Controller\SettingController;
use App\Controller\AvatarController;
use App\Controller\ProfileController;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/register', [AuthController::class, 'register']);
    $router->post('/register', [AuthController::class, 'registerPost']);
    $router->get('/verify-email', [AuthController::class, 'verifyEmail']);
    $router->get('/login', [AuthController::class, 'login']);
    $router->post('/login', [AuthController::class, 'loginPost']);

    $router->group('', function (Router $router) {
        $router->get('/resume/@uid', [BookController::class, 'resume']);
        $router->get('/book/@uid', [BookController::class, 'resume']);
        $router->get('/library', [LibraryController::class, 'index']);
        $router->get('/logout', [AuthController::class, 'logout']);
        $router->get('/read/@id', [ReaderController::class, 'read']);
        $router->post('/read/branching/@id/choice', [BranchingReaderController::class, 'choose']);
        $router->post('/read/branching/@id/start', [BranchingReaderController::class, 'start']);
        $router->get('/award', [AwardController::class, 'index']);
        $router->get('/setting', [SettingController::class, 'index']);

        $router->get('/bookshop', [BookshopController::class, 'index']);
        $router->post('/bookshop/@id/add', [BookshopController::class, 'add']);
        $router->post('/bookshop/@id/remove', [BookshopController::class, 'remove']);

        $router->get('/avatar', [AvatarController::class, 'index']);
        $router->post('/avatar', [AvatarController::class, 'save']);
        $router->post('/avatar/save', [AvatarController::class, 'save']);

        $router->get('/profile', [ProfileController::class, 'index']);
        $router->post('/profile/buy', [ProfileController::class, 'buy']);
        $router->post('/profile/equip', [ProfileController::class, 'toggleEquip']);
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);