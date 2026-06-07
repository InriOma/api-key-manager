<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Controllers\ApiKeyController;
use App\Services\ApiKeyService;
use App\Repositories\ApiKeyRepository;
use App\Repositories\MerchantRepository;
use App\Middleware\RateLimitMiddleware;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;

class ApiKeyControllerTest extends TestCase
{
    private $service;
    private $repository;
    private $merchantRepository;
    private $rateLimiter;
    private $controller;

    protected function setUp(): void
    {
        $this->service = Mockery::mock(ApiKeyService::class);
        $this->repository = Mockery::mock(ApiKeyRepository::class);
        $this->merchantRepository = Mockery::mock(MerchantRepository::class);
        $this->rateLimiter = Mockery::mock(RateLimitMiddleware::class);
        
        $this->controller = new ApiKeyController(
            $this->service,
            $this->repository,
            $this->merchantRepository,
            $this->rateLimiter
        );
    }

    public function testListByMerchant(): void
    {
        $merchantId = 'uuid-123';
        $paginator = Mockery::mock(LengthAwarePaginator::class);
        
        // Setup mock to return the paginator contract
        $this->repository->shouldReceive('getByMerchantId')
            ->with($merchantId)
            ->once()
            ->andReturn($paginator);

        // Expect the controller to output JSON.
        // We can capture the output buffer to verify.
        ob_start();
        $this->controller->listByMerchant($merchantId);
        $output = ob_get_clean();

        $this->assertJson($output);
    }

    protected function tearDown(): void
    {
        Mockery::close();
    }
}
