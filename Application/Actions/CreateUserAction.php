<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Attributes\ServiceClients\AsServiceAction;
use App\Contracts\ServiceClients\ServiceAction;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;
use App\Modules\Identity\Infrastructure\Persistence\UserRepository;

#[AsServiceAction(
    action: 'identity.users.create',
    visibility: 'public',
    allowedTransports: ['local', 'http'],
)]
final readonly class CreateUserAction implements ServiceAction
{
    public function __construct(
        private UserRepository $users,
    ) {}

    public function handle(ServiceCall $call): ServiceResponse
    {
        $payload = $call->payload;

        if (empty($payload['name'])) {
            return ServiceResponse::failure('INVALID_INPUT', 'name is required', 422);
        }

        if (empty($payload['email'])) {
            return ServiceResponse::failure('INVALID_INPUT', 'email is required', 422);
        }

        $user = $this->users->create($payload);

        return ServiceResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'locale' => $user->locale,
            'createdAt' => $user->createdAt,
        ], 201);
    }
}
