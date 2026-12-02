<?php

declare(strict_types=1);

use App\Core\Router;

require __DIR__ . '/../vendor/autoload.php';

define('BASE_PATH', dirname(__DIR__));

$router = new Router();
require BASE_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
