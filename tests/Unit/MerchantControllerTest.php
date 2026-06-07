<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Controllers\MerchantController;
use App\Repositories\MerchantRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Mockery;

class MerchantControllerTest extends TestCase
{
    private $repository;
    private $controller;

    protected function setUp(): void
    {
        $this->repository = Mockery::mock(MerchantRepository::class);
        $this->controller = new MerchantController($this->repository);
    }

    public function testList(): void
    {
        $paginator = Mockery::mock(LengthAwarePaginator::class);
        
        $this->repository->shouldReceive('getAll')
            ->once()
            ->andReturn($paginator);

        ob_start();
        $this->controller->list();
        $output = ob_get_clean();

        $this->assertJson($output);
    }

    protected function tearDown(): void
    {
        Mockery::close();
    }
}
