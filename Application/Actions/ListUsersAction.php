<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Attributes\ServiceClients\AsServiceAction;
use App\Contracts\ServiceClients\ServiceAction;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;
use App\Modules\Identity\Infrastructure\Persistence\UserRepository;

#[AsServiceAction(
    action: 'identity.users.list',
    visibility: 'public',
    allowedTransports: ['local', 'http'],
)]
final readonly class ListUsersAction implements ServiceAction
{
    public function __construct(
        private UserRepository $users,
    ) {}

    public function handle(ServiceCall $call): ServiceResponse
    {
        $limit = min((int) ($call->payload['limit'] ?? 20), 100);
        $offset = max((int) ($call->payload['offset'] ?? 0), 0);

        $users = $this->users->listAll($limit, $offset);

        return ServiceResponse::success([
            'data' => array_map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'isBanned' => $u->isBanned,
                'createdAt' => $u->createdAt,
            ], $users),
        ]);
    }
}
