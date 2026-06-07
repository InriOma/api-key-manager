<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ApiKeyService;
use App\Repositories\ApiKeyRepository;
use App\Repositories\MerchantRepository;
use App\Middleware\RateLimitMiddleware;
use App\Exceptions\InvalidApiKeyException;
use App\Exceptions\ApiKeyNotFoundException;
use OpenApi\Attributes as OA;

class ApiKeyController
{
    public function __construct(
        private readonly ApiKeyService $service,
        private readonly ApiKeyRepository $repository,
        private readonly MerchantRepository $merchantRepository,
        private readonly RateLimitMiddleware $rateLimiter
    ) {}

    #[OA\Post(
        path: "/api/merchants/{merchantId}/keys",
        summary: "Create an API Key for a merchant",
        tags: ["API Keys"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "merchantId", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        responses: [
            new OA\Response(response: 201, description: "API Key created"),
            new OA\Response(response: 404, description: "Merchant not found")
        ]
    )]
    public function create(string $merchantId): void
    {
        $merchant = $this->merchantRepository->findById($merchantId);
        if (!$merchant) {
            $this->json(['error' => 'Comercio no encontrado'], 404);
            return;
        }

        $result = $this->service->createKey($merchantId);
        
        $this->json([
            'id' => $result['api_key']->id,
            'merchant_id' => $result['api_key']->merchant_id,
            'status' => $result['api_key']->status,
            'api_key' => $result['plain_key'], // Shown only once
            'created_at' => $result['api_key']->created_at,
        ], 201);
    }

    public function listByMerchant(string $merchantId): void
    {
        $keys = $this->repository->getByMerchantId($merchantId);
        $this->json($keys);
    }

    public function show(string $id): void
    {
        $key = $this->repository->findById($id);
        if (!$key) {
            $this->json(['error' => 'API Key no encontrada'], 404);
            return;
        }
        $this->json($key);
    }

    public function revoke(string $id): void
    {
        try {
            $this->service->revokeKey($id);
            $this->json(['message' => 'API Key revocada con éxito']);
        } catch (ApiKeyNotFoundException $e) {
            $this->json(['error' => 'API Key no encontrada'], 404);
        }
    }

    public function rotate(string $id): void
    {
        try {
            $result = $this->service->rotateKey($id);
            $this->json([
                'id' => $result['api_key']->id,
                'api_key' => $result['plain_key'],
                'status' => $result['api_key']->status,
            ]);
        } catch (ApiKeyNotFoundException $e) {
            $this->json(['error' => 'API Key no encontrada'], 404);
        }
    }

    #[OA\Post(
        path: "/api/keys/validate",
        summary: "Validate an API Key",
        tags: ["API Keys"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "api_key", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Validation result"),
            new OA\Response(response: 401, description: "Invalid key"),
            new OA\Response(response: 429, description: "Too many requests")
        ]
    )]
    public function validate(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $plainKey = $input['api_key'] ?? '';

        if (empty($plainKey)) {
            $this->json(['error' => 'La API Key es obligatoria'], 400);
            return;
        }

        // Rate limiting: 100 requests per minute per API Key
        $this->rateLimiter->handle($plainKey, 100, 60, function() use ($plainKey) {
            try {
                $apiKey = $this->service->validateKey($plainKey);
                
                // Log successful validation
                \App\Models\AuditLog::create([
                    'merchant_id' => $apiKey->merchant_id,
                    'action' => 'api_key_validation_success',
                    'payload' => ['ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown']
                ]);

                $this->json([
                    'valid' => true,
                    'merchant_id' => $apiKey->merchant_id,
                    'status' => $apiKey->status
                ]);
            } catch (InvalidApiKeyException $e) {
                $this->json(['valid' => false, 'error' => $e->getMessage()], 401);
            }
        });
    }

    private function json(mixed $data, int $status = 200): void
    {
        header('Content-Type: application/json', true, $status);
        echo json_encode($data);
    }
}
