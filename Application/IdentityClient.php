<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Contracts\ServiceClients\ServiceResponse;
use App\Services\ServiceClients\ServiceCaller;

final readonly class IdentityClient
{
    public function __construct(
        private ServiceCaller $services,
    ) {}

    public function ping(): ServiceResponse
    {
        return $this->services->call(logicalService: 'identity', action: 'identity.ping');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data): ServiceResponse
    {
        return $this->services->call(
            logicalService: 'identity',
            action: 'identity.users.create',
            payload: $data,
        );
    }

    public function showUser(int $userId): ServiceResponse
    {
        return $this->services->call(
            logicalService: 'identity',
            action: 'identity.users.show',
            payload: ['userId' => $userId],
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listUsers(array $filters = []): ServiceResponse
    {
        return $this->services->call(
            logicalService: 'identity',
            action: 'identity.users.list',
            payload: $filters,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(int $userId, array $data): ServiceResponse
    {
        $data['userId'] = $userId;

        return $this->services->call(
            logicalService: 'identity',
            action: 'identity.users.update',
            payload: $data,
        );
    }

    public function deleteUser(int $userId): ServiceResponse
    {
        return $this->services->call(
            logicalService: 'identity',
            action: 'identity.users.delete',
            payload: ['userId' => $userId],
        );
    }

    /**
     * Internal-only: resolve a user's minimal safe fields.
     * Used by other modules for cross-module validation.
     */
    public function resolveUser(int $userId): ServiceResponse
    {
        return $this->services->call(
            logicalService: 'identity',
            action: 'identity.users.resolve',
            payload: ['userId' => $userId],
        );
    }
}
