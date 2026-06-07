<?php

declare(strict_types=1);

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtMiddleware
{
    public function handle(callable $next)
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            header('Content-Type: application/json', true, 401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $jwt = $matches[1];

        try {
            $decoded = JWT::decode($jwt, new Key($_ENV['JWT_SECRET'], $_ENV['JWT_ALGO']));
            // Optionally attach user to request or global state
            return $next($decoded);
        } catch (\Exception $e) {
            header('Content-Type: application/json', true, 401);
            echo json_encode(['error' => 'Invalid token']);
            exit;
        }
    }
}
