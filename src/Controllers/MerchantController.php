<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\MerchantRepository;
use App\Enums\MerchantStatus;
use Ramsey\Uuid\Uuid;
use App\Services\AuditService;
use OpenApi\Attributes as OA;

class MerchantController
{
    public function __construct(
        private readonly MerchantRepository $repository,
        private readonly AuditService $auditService
    ) {}

    #[OA\Post(
        path: "/api/merchants",
        summary: "Create a merchant",
        tags: ["Merchants"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "name", type: "string"),
                    new OA\Property(property: "email", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Merchant created"),
            new OA\Response(response: 400, description: "Missing fields")
        ]
    )]
    public function create(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['name'], $input['email'])) {
            $this->json(['error' => 'Faltan campos obligatorios'], 400);
            return;
        }

        try {
            $merchantId = Uuid::uuid4()->toString();
            $merchant = $this->repository->create([
                'id' => $merchantId,
                'name' => $input['name'],
                'email' => $input['email'],
                'status' => MerchantStatus::ACTIVE->value,
            ]);

            $this->auditService->log('merchant_created', $merchantId, ['name' => $merchant->name]);

            $this->json($merchant, 201);
        } catch (\Exception $e) {
            $this->json([
                'error' => 'Error al crear el comercio',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function list(): void
    {
        try {
            $merchants = $this->repository->getAll();
            // Eloquent pagination returns a LengthAwarePaginator object
            // which has a 'data' property when serialized to JSON.
            $this->json($merchants);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function show(string $id): void
    {
        $merchant = $this->repository->findById($id);
        if (!$merchant) {
            $this->json(['error' => 'Comercio no encontrado'], 404);
            return;
        }
        $this->json($merchant);
    }

    private function json(mixed $data, int $status = 200): void
    {
        header('Content-Type: application/json', true, $status);
        echo json_encode($data);
    }
}
