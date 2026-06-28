<?php

declare(strict_types=1);

namespace App\Modules\Identity\Api\Http\Controllers;

use App\Http\Responses\ApiError;
use App\Http\Responses\ApiResponseFactory;
use App\Modules\Identity\Application\IdentityClient;
use Illuminate\Http\JsonResponse;

final readonly class PingController
{
    public function __construct(
        private ApiResponseFactory $responses,
        private IdentityClient $client,
    ) {}

    public function __invoke(): JsonResponse
    {
        $response = $this->client->ping();

        if (! $response->ok) {
            return $this->responses->error(new ApiError(
                code: $response->error->code,
                message: $response->error->message,
                status: $response->status,
            ));
        }

        return $this->responses->success($response->data ?? []);
    }
}
