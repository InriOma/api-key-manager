<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\MerchantRepository;
use App\Enums\MerchantStatus;
use Ramsey\Uuid\Uuid;

use OpenApi\Attributes as OA;

class MerchantController
{
    public function __construct(
        private readonly MerchantRepository $repository,
        private readonly \App\Services\AuditService $auditService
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
            $this->json(['error' => 'Missing required fields', 'received' => $input], 400);
            return;
        }

        // Habilitar log de queries para esta petición
        \Illuminate\Database\Capsule\Manager::enableQueryLog();

        try {
            $merchantId = Uuid::uuid4()->toString();
            $merchant = new \App\Models\Merchant();
            $merchant->id = $merchantId;
            $merchant->name = $input['name'];
            $merchant->email = $input['email'];
            $merchant->status = MerchantStatus::ACTIVE->value;
            
            $saved = $merchant->save();

            if ($saved) {
                $this->auditService->log('merchant_created', $merchantId, ['name' => $merchant->name]);
            }

            $queries = \Illuminate\Database\Capsule\Manager::getQueryLog();
            $dbConfig = \Illuminate\Database\Capsule\Manager::connection()->getConfig();

            $this->json([
                'status' => $saved ? 'success' : 'failed',
                'data' => $merchant,
                'debug' => [
                    'persisted' => $this->repository->findById($merchantId) !== null,
                    'database' => $dbConfig['database'],
                    'queries' => $queries,
                    'total_merchants' => \App\Models\Merchant::count()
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
