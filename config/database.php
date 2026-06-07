<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Pagination\Paginator;

$capsule = new Capsule;

$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?? '127.0.0.1',
    'database'  => $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?? 'api_key_manager',
    'username'  => $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?? 'user',
    'password'  => $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?? 'password',
    'charset'   => 'utf8',
    'collation' => 'utf8_unicode_ci',
    'prefix'    => '',
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();

// Set current page resolver for pagination to work outside Laravel
Paginator::currentPathResolver(function () {
    return $_SERVER['REQUEST_URI'] ?? '/';
});

Paginator::currentPageResolver(function ($pageName = 'page') {
    return (int) ($_GET[$pageName] ?? 1);
});

return $capsule;
