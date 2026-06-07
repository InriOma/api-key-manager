<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\MerchantRepository;
use App\Enums\MerchantStatus;
use Ramsey\Uuid\Uuid;

use OpenApi\Attributes as OA;

class MerchantController
{
    public function __construct(private readonly MerchantRepository $repository) {}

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
            $this->json(['error' => 'Missing required fields', 'received' => $input], 400);
            return;
        }

        try {
            $merchant = $this->repository->create([
                'id' => Uuid::uuid4()->toString(),
                'name' => $input['name'],
                'email' => $input['email'],
                'status' => MerchantStatus::ACTIVE->value,
            ]);

            // Verify persistence immediately
            $verified = $this->repository->findById($merchant->id);
            
            $dbConfig = \Illuminate\Database\Capsule\Manager::connection()->getConfig();

            $this->json([
                'status' => 'success',
                'data' => $merchant,
                'debug' => [
                    'persisted' => $verified !== null,
                    'database' => $dbConfig['database'] ?? 'unknown',
                    'host' => $dbConfig['host'] ?? 'unknown',
                    'connection' => \Illuminate\Database\Capsule\Manager::connection()->getName()
                ]
            ], 201);
        } catch (\Exception $e) {
            $this->json([
                'error' => 'Failed to create merchant',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function list(): void
    {
        $page = (int) ($_GET['page'] ?? 1);
        $merchants = $this->repository->getAll();
        $this->json($merchants);
    }

    public function show(string $id): void
    {
        $merchant = $this->repository->findById($id);
        if (!$merchant) {
            $this->json(['error' => 'Merchant not found'], 404);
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
