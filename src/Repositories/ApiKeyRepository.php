<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ApiKey;
use App\Enums\KeyStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApiKeyRepository
{
    public function create(array $data): ApiKey
    {
        return ApiKey::create($data);
    }

    public function findById(string $id): ?ApiKey
    {
        return ApiKey::find($id);
    }

    public function findByHash(string $hash): ?ApiKey
    {
        return ApiKey::where('key_hash', $hash)->first();
    }

    public function getByMerchantId(string $merchantId, int $perPage = 15): LengthAwarePaginator
    {
        return ApiKey::where('merchant_id', $merchantId)->paginate($perPage);
    }

    public function update(string $id, array $data): bool
    {
        return (bool) ApiKey::where('id', $id)->update($data);
    }
}
