<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use App\Models\Admin;
use Ramsey\Uuid\Uuid;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

require_once __DIR__ . '/../config/database.php';

$username = 'admin';
$password = 'admin123';

if (Admin::where('username', $username)->exists()) {
    echo "Admin already exists.\n";
    exit;
}

Admin::create([
    'id' => Uuid::uuid4()->toString(),
    'username' => $username,
    'password_hash' => password_hash($password, PASSWORD_BCRYPT),
]);

echo "Admin seeded successfully. Username: $username, Password: $password\n";
