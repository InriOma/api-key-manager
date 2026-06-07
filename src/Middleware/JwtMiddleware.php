<?php

declare(strict_types=1);

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtMiddleware
{
    public function handle(callable $next)
    {
        $authHeader = $this->getAuthHeader();

        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            header('Content-Type: application/json', true, 401);
            echo json_encode(['error' => 'No autorizado', 'message' => 'Token no encontrado']);
            exit;
        }

        $jwt = $matches[1];
        $secret = $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?? '';
        $algo = $_ENV['JWT_ALGO'] ?? getenv('JWT_ALGO'] ?? 'HS256';

        if (empty($secret)) {
            header('Content-Type: application/json', true, 500);
            echo json_encode(['error' => 'Error Interno del Servidor', 'message' => 'Secret JWT no configurado']);
            exit;
        }

        try {
            $decoded = JWT::decode($jwt, new Key($secret, $algo));
            return $next($decoded);
        } catch (\Exception $e) {
            header('Content-Type: application/json', true, 401);
            echo json_encode([
                'error' => 'Token inválido',
                'message' => $e->getMessage()
            ]);
            exit;
        }

    }

    private function getAuthHeader(): ?string
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (isset($headers['Authorization'])) {
                return $headers['Authorization'];
            }
            if (isset($headers['authorization'])) {
                return $headers['authorization'];
            }
        }

        return $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
    }
}
