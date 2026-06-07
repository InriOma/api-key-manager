<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ApiKeyRepository;
use App\Models\ApiKey;
use App\Enums\KeyStatus;
use App\Exceptions\ApiKeyNotFoundException;
use App\Exceptions\InvalidApiKeyException;
use App\Services\AuditService;
use Ramsey\Uuid\Uuid;

class ApiKeyService
{
    private string $hashAlgo = 'sha256';

    public function __construct(
        private readonly ApiKeyRepository $repository,
        private readonly AuditService $auditService
    ) {}

    public function createKey(string $merchantId, \DateTime|string|null $expiresAt = null): array
    {
        $plainKey = bin2hex(random_bytes(32));
        $hash = $this->hashKey($plainKey);

        if (is_string($expiresAt)) {
            $expiresAt = new \DateTime($expiresAt);
        }

        $apiKey = $this->repository->create([
            'id' => Uuid::uuid4()->toString(),
            'merchant_id' => $merchantId,
            'key_hash' => $hash,
            'status' => KeyStatus::ACTIVE->value,
            'expires_at' => $expiresAt,
        ]);

        $this->auditService->log('api_key_created', $merchantId, ['api_key_id' => $apiKey->id]);

        return [
            'api_key' => $apiKey,
            'plain_key' => $plainKey,
        ];
    }

    public function validateKey(string $plainKey): ApiKey
    {
        $hash = $this->hashKey($plainKey);
        $apiKey = $this->repository->findByHash($hash);

        if (!$apiKey) {
            $this->auditService->log('api_key_validation_failed', null, ['reason' => 'not_found']);
            throw new InvalidApiKeyException('API Key inválida');
        }

        if ($apiKey->status !== KeyStatus::ACTIVE->value) {
            $this->auditService->log('api_key_validation_failed', $apiKey->merchant_id, ['reason' => 'inactive_status', 'status' => $apiKey->status]);
            throw new InvalidApiKeyException('La API Key está ' . ($apiKey->status === 'revoked' ? 'revocada' : 'expirada'));
        }

        if ($apiKey->expires_at && $apiKey->expires_at < new \DateTime()) {
            $this->repository->update($apiKey->id, ['status' => KeyStatus::EXPIRED->value]);
            $this->auditService->log('api_key_validation_failed', $apiKey->merchant_id, ['reason' => 'expired']);
            throw new InvalidApiKeyException('La API Key ha expirado');
        }

        return $apiKey;
    }

    public function revokeKey(string $id): void
    {
        $apiKey = $this->repository->findById($id);
        if (!$apiKey) {
            throw new ApiKeyNotFoundException('API Key no encontrada');
        }

        $this->repository->update($id, [
            'status' => KeyStatus::REVOKED->value,
            'revoked_at' => new \DateTime(),
        ]);

        $this->auditService->log('api_key_revoked', $apiKey->merchant_id, ['api_key_id' => $id]);
    }

    public function rotateKey(string $id): array
    {
        $oldKey = $this->repository->findById($id);
        if (!$oldKey) {
            throw new ApiKeyNotFoundException('API Key no encontrada');
        }

        $merchantId = $oldKey->merchant_id;
        $expiresAt = $oldKey->expires_at;

        // Revoke old key
        $this->revokeKey($id);

        // Create new key
        $result = $this->createKey($merchantId, $expiresAt);

        $this->auditService->log('api_key_rotated', $merchantId, [
            'old_api_key_id' => $id,
            'new_api_key_id' => $result['api_key']->id
        ]);

        return $result;
    }

    private function hashKey(string $plainKey): string
    {
        return hash_hmac($this->hashAlgo, $plainKey, $_ENV['APP_KEY'] ?? 'secret');
    }
}
