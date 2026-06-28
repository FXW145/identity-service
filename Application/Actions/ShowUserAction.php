<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Attributes\ServiceClients\AsServiceAction;
use App\Contracts\ServiceClients\ServiceAction;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;
use App\Modules\Identity\Infrastructure\Persistence\UserRepository;

#[AsServiceAction(
    action: 'identity.users.show',
    visibility: 'public',
    allowedTransports: ['local', 'http'],
)]
final readonly class ShowUserAction implements ServiceAction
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

        $user = $this->users->find($userId);

        if ($user === null) {
            return ServiceResponse::failure('USER_NOT_FOUND', 'The user was not found.', 404);
        }

        return ServiceResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'locale' => $user->locale,
            'bio' => $user->bio,
            'isSuspended' => $user->isSuspended,
            'isBanned' => $user->isBanned,
            'emailVerifiedAt' => $user->emailVerifiedAt,
            'lastLoginAt' => $user->lastLoginAt,
            'createdAt' => $user->createdAt,
            'updatedAt' => $user->updatedAt,
        ]);
    }
}
