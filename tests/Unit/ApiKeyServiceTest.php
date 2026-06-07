<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\ApiKeyService;
use App\Repositories\ApiKeyRepository;
use App\Services\AuditService;
use App\Models\ApiKey;
use App\Enums\KeyStatus;
use Mockery;

class ApiKeyServiceTest extends TestCase
{
    private $repository;
    private $auditService;
    private $service;

    protected function setUp(): void
    {
        $this->repository = Mockery::mock(ApiKeyRepository::class);
        $this->auditService = Mockery::mock(AuditService::class);
        $this->service = new ApiKeyService($this->repository, $this->auditService);
        
        $_ENV['APP_KEY'] = 'test_key';
    }

    public function testCreateKey(): void
    {
        $merchantId = 'uuid-123';
        
        $this->repository->shouldReceive('create')
            ->once()
            ->andReturn(new ApiKey(['id' => 'key-123', 'merchant_id' => $merchantId, 'status' => 'active']));
            
        $this->auditService->shouldReceive('log')
            ->once();

        $result = $this->service->createKey($merchantId);

        $this->assertArrayHasKey('api_key', $result);
        $this->assertArrayHasKey('plain_key', $result);
        $this->assertEquals($merchantId, $result['api_key']->merchant_id);
    }

    public function testRevokeKey(): void
    {
        $id = 'key-123';
        $apiKey = new ApiKey(['id' => $id, 'merchant_id' => 'm-1']);
        
        $this->repository->shouldReceive('findById')->with($id)->andReturn($apiKey);
        $this->repository->shouldReceive('update')->once();
        $this->auditService->shouldReceive('log')->once();

        $this->service->revokeKey($id);
        $this->assertTrue(true);
    }

    protected function tearDown(): void
    {
        Mockery::close();
    }
}
