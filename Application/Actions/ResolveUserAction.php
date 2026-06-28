<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Attributes\ServiceClients\AsServiceAction;
use App\Contracts\ServiceClients\ServiceAction;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;
use App\Modules\Identity\Infrastructure\Persistence\UserRepository;

/**
 * Internal-only action for cross-module user resolution.
 *
 * Called by other modules (Community, Discussion, etc.) to validate
 * that a user exists and get minimal safe fields, without accessing
 * the Identity database directly.
 */
#[AsServiceAction(
    action: 'identity.users.resolve',
    visibility: 'internal',
    allowedTransports: ['local'],
)]
final readonly class ResolveUserAction implements ServiceAction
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

        $resolved = $this->users->resolve($userId);

        if ($resolved === null) {
            return ServiceResponse::failure('USER_NOT_FOUND', "User [{$userId}] was not found.", 404);
        }

        return ServiceResponse::success($resolved);
    }
}
