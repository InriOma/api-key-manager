<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;

class AuditService
{
    public function log(string $action, ?string $merchantId = null, array $payload = []): void
    {
        AuditLog::create([
            'merchant_id' => $merchantId,
            'action' => $action,
            'payload' => $payload,
        ]);
    }
}
