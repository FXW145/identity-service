<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Actions;

use App\Attributes\ServiceClients\AsServiceAction;
use App\Contracts\ServiceClients\ServiceAction;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;

#[AsServiceAction(
    action: 'identity.ping',
    visibility: 'public',
    allowedTransports: ['local'],
)]
final class PingIdentityAction implements ServiceAction
{
    public function handle(ServiceCall $call): ServiceResponse
    {
        return ServiceResponse::success([
            'service' => 'identity',
            'action' => $call->action,
            'ok' => true,
        ]);
    }
}
