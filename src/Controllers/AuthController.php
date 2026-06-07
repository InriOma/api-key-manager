<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Admin;
use Firebase\JWT\JWT;
use App\Services\AuditService;

use OpenApi\Attributes as OA;

#[OA\Info(title: "API Key Manager", version: "1.0.0")]
#[OA\Server(url: "http://localhost:8080", description: "Local server")]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT"
)]
class AuthController
{
    public function __construct(private readonly AuditService $auditService) {}

    #[OA\Post(
        path: "/api/admin/login",
        summary: "Admin login",
        tags: ["Auth"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "username", type: "string"),
                    new OA\Property(property: "password", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "token", type: "string")
                ]
            )),
            new OA\Response(response: 401, description: "Invalid credentials")
        ]
    )]
    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';

        $admin = Admin::where('username', $username)->first();

        if (!$admin || !password_verify($password, $admin->password_hash)) {
            $this->auditService->log('admin_login_failed', null, ['username' => $username]);
            $this->json(['error' => 'Credenciales inválidas'], 401);
            return;
        }

        $secret = $_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?? '';
        $algo = $_ENV['JWT_ALGO'] ?? getenv('JWT_ALGO') ?? 'HS256';
        $exp = (int)($_ENV['JWT_EXP'] ?? getenv('JWT_EXP') ?? 3600);

        $payload = [
            'iss' => $_ENV['APP_URL'] ?? getenv('APP_URL'),
            'sub' => $admin->id,
            'iat' => time(),
            'exp' => time() + $exp,
        ];

        $token = JWT::encode($payload, $secret, $algo);

        $this->auditService->log('admin_login_success', null, ['admin_id' => $admin->id]);

        $this->json(['token' => $token]);
    }

    private function json(mixed $data, int $status = 200): void
    {
        header('Content-Type: application/json', true, $status);
        echo json_encode($data);
    }
}
