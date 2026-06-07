<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Predis\Client;
use App\Services\ApiKeyService;
use App\Repositories\ApiKeyRepository;
use App\Repositories\MerchantRepository;
use App\Services\AuditService;

$builder = new ContainerBuilder();

$builder->addDefinitions([
    Client::class => function () {
        return new Client([
            'scheme' => 'tcp',
            'host'   => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'port'   => $_ENV['REDIS_PORT'] ?? 6379,
        ]);
    },
    
    ApiKeyRepository::class => \DI\autowire(),
    MerchantRepository::class => \DI\autowire(),
    AuditService::class => \DI\autowire(),
    ApiKeyService::class => \DI\autowire(),
]);

return $builder->build();
