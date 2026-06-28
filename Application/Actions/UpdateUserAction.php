<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Attributes\ServiceClients\AsServiceAction;
use App\Contracts\ServiceClients\ServiceAction;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;
use App\Modules\Identity\Infrastructure\Persistence\UserRepository;

#[AsServiceAction(
    action: 'identity.users.update',
    visibility: 'public',
    allowedTransports: ['local', 'http'],
    authMode: 'user',
)]
final readonly class UpdateUserAction implements ServiceAction
{
    public function __construct(
        private UserRepository $users,
    ) {}

    public function handle(ServiceCall $call): ServiceResponse
    {
        $userId = (int) ($call->payload['userId'] ?? $call->payload['id'] ?? 0);

        if ($userId <= 0) {
            return ServiceResponse::failure('INVALID_INPUT', 'userId is required', 422);
        }

        if (! $this->users->exists($userId)) {
            return ServiceResponse::failure('USER_NOT_FOUND', 'The user was not found.', 404);
        }

        $updated = $this->users->update($userId, $call->payload);

        if ($updated === null) {
            return ServiceResponse::failure('USER_NOT_FOUND', 'The user was not found.', 404);
        }

        return ServiceResponse::success([
            'id' => $updated->id,
            'name' => $updated->name,
            'email' => $updated->email,
            'role' => $updated->role,
            'bio' => $updated->bio,
            'locale' => $updated->locale,
            'updatedAt' => $updated->updatedAt,
        ]);
    }
}
