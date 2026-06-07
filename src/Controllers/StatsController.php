<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Enums\KeyStatus;
use Carbon\Carbon;

class StatsController
{
    public function getDashboardStats(): void
    {
        try {
            $activeKeys = ApiKey::where('status', KeyStatus::ACTIVE->value)->count();
            
            $totalRequests24h = AuditLog::whereIn('action', ['api_key_validation_success', 'api_key_validation_failed'])
                ->where('created_at', '>=', Carbon::now()->subDay())
                ->count();
            
            $this->json([
                'active_keys' => $activeKeys,
                'requests_24h' => $totalRequests24h
            ]);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    private function json(mixed $data, int $status = 200): void
    {
        header('Content-Type: application/json', true, $status);
        echo json_encode($data);
    }
}
