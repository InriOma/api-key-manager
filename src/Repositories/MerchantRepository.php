<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Merchant;
use App\Enums\MerchantStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MerchantRepository
{
    public function create(array $data): Merchant
    {
        return Merchant::create($data);
    }

    public function findById(string $id): ?Merchant
    {
        return Merchant::find($id);
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return Merchant::withCount('apiKeys')->paginate($perPage);
    }
}
