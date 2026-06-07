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
            $this->json(['error' => 'Missing required fields'], 400);
            return;
        }

        $merchant = $this->repository->create([
            'id' => Uuid::uuid4()->toString(),
            'name' => $input['name'],
            'email' => $input['email'],
            'status' => MerchantStatus::ACTIVE->value,
        ]);

        $this->json($merchant, 201);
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
