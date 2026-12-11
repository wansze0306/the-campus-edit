<?php

/**
 * Inter-module RESTful web services (JSON).
 * Every route requires the X-API-KEY header and a requestID or timestamp.
 */

use App\Http\Controllers\Api\V1\EventInfoController;
use App\Http\Controllers\Api\V1\UserInfoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['api.key', 'api.request-id', 'throttle:120,1'])
    ->group(function () {

        // Module 4 - User Management: User Information API
        Route::get('/users/{userId}', [UserInfoController::class, 'show'])
            ->whereNumber('userId')
            ->name('api.v1.users.show');

        // Module 1 - Event Management: Event Information API
        Route::get('/events', [EventInfoController::class, 'index'])
            ->name('api.v1.events.index');

        Route::get('/events/{eventId}', [EventInfoController::class, 'show'])
            ->whereNumber('eventId')
            ->name('api.v1.events.show');

    });
