<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;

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

return $capsule;
