<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Exposes the User Information API consumed by Event Management (Module 1)
 * and Event Registration (Module 2).
 */

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserInfoResource;
use App\Models\User;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserInfoController extends Controller
{
    /**
     * GET /api/v1/users/{userID}
     */
    public function show(Request $request, int $userId): JsonResponse
    {
        $user = User::query()->with('assignedRole')->find($userId);

        if ($user === null) {
            return ApiResponse::fail("User {$userId} was not found.", 404);
        }

        return ApiResponse::success(
            (new UserInfoResource($user))->resolve($request),
            'User information retrieved successfully.'
        );
    }
}
