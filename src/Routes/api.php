<?php

declare(strict_types=1);

use FastRoute\RouteCollector;
use App\Controllers\MerchantController;
use App\Controllers\ApiKeyController;
use App\Controllers\AuthController;
use App\Controllers\SwaggerController;
use App\Controllers\StatsController;
use App\Middleware\JwtMiddleware;

return function (RouteCollector $r) {
    // Docs
    $r->addRoute('GET', '/api/docs', [SwaggerController::class, 'ui']);
    $r->addRoute('GET', '/api/docs/json', [SwaggerController::class, 'json']);

    // Auth
    $r->addRoute('POST', '/api/admin/login', [AuthController::class, 'login']);

    // Protected Routes
    $r->addGroup('/api', function (RouteCollector $r) {
        // Merchants
        $r->addRoute('POST', '/merchants', [MerchantController::class, 'create']);
        $r->addRoute('GET', '/merchants', [MerchantController::class, 'list']);
        $r->addRoute('GET', '/merchants/{id}', [MerchantController::class, 'show']);
        
        // Stats
        $r->addRoute('GET', '/dashboard/stats', [StatsController::class, 'getDashboardStats']);

        // API Keys (Merchant specific)
        $r->addRoute('POST', '/merchants/{merchantId}/keys', [ApiKeyController::class, 'create']);
        $r->addRoute('GET', '/merchants/{merchantId}/keys', [ApiKeyController::class, 'listByMerchant']);

        // API Keys (General)
        $r->addRoute('GET', '/keys/{id}', [ApiKeyController::class, 'show']);
        $r->addRoute('POST', '/keys/{id}/revoke', [ApiKeyController::class, 'revoke']);
        $r->addRoute('POST', '/keys/{id}/rotate', [ApiKeyController::class, 'rotate']);
    });

    // Public validation (internal rate limit)
    $r->addRoute('POST', '/api/keys/validate', [ApiKeyController::class, 'validate']);
};
