<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Contracts\ServiceClients\HandlesServiceCall;
use App\Contracts\ServiceClients\ServiceCall;
use App\Contracts\ServiceClients\ServiceResponse;
use App\Services\ServiceClients\ServiceActionDispatcher;

final class IdentityServiceFacade implements HandlesServiceCall
{
    public function __construct(
        private readonly ServiceActionDispatcher $dispatcher,
    ) {}

    public function handleServiceCall(ServiceCall $call): ServiceResponse
    {
        return $this->dispatcher->dispatch($call, 'identity');
    }
}
