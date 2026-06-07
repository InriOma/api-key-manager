<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

require_once __DIR__ . '/../config/database.php';

$sql = file_get_contents(__DIR__ . '/../migrations/init.sql');

try {
    Capsule::connection()->getPdo()->exec($sql);
    echo "Migrations executed successfully.\n";
} catch (\Exception $e) {
    echo "Error executing migrations: " . $e->getMessage() . "\n";
}
