<?php

use App\Controllers\HomeController;
use App\Controllers\UserController;

/** @var App\Core\Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/users', [UserController::class, 'index']);
$router->get('/users/{id}', [UserController::class, 'show']);
