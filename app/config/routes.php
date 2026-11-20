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

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/register', [AuthController::class, 'register']);
    $router->post('/register', [AuthController::class, 'registerPost']);
    $router->get('/verify-email', [AuthController::class, 'verifyEmail']);
    $router->get('/login', [AuthController::class, 'login']);
    $router->post('/login', [AuthController::class, 'loginPost']);

    $router->group('', function (Router $router) {
        $router->get('/resume/@uid', [BookController::class, 'resume']);
        $router->get('/library', [LibraryController::class, 'index']);
        $router->get('/bookshop', [BookshopController::class, 'index']);
        $router->post('/bookshop/@id/add', [BookshopController::class, 'add']);
        $router->get('/logout', [AuthController::class, 'logout']);
        $router->get('/read/@id', [ReaderController::class, 'read']);
        $router->post('/read/branching/@id/choice', [BranchingReaderController::class, 'choose']);
        $router->post('/read/branching/@id/start', [BranchingReaderController::class, 'start']);

    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
