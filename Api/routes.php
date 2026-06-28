<?php

declare(strict_types=1);

use App\Modules\Identity\Api\Http\Controllers\PingController;
use Illuminate\Support\Facades\Route;

Route::prefix('/api/v1/identity')
    ->name('api.v1.identity.')
    ->group(function (): void {
        Route::get('/ping', PingController::class)->name('ping');
    });
