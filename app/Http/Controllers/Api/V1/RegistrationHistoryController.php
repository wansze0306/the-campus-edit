<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Exposes the Registration History API (all registrations of one user),
 * consumed by User Management (Module 4) for the profile page.
 */

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RegistrationInfoResource;
use App\Models\Registration;
use App\Models\User;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationHistoryController extends Controller
{
    /**
     * GET /api/v1/users/{userID}/registrations
     */
    public function index(Request $request, int $userId): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([Registration::STATUS_REGISTERED, Registration::STATUS_CANCELLED])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if (! User::query()->whereKey($userId)->exists()) {
            return ApiResponse::fail("User {$userId} was not found.", 404);
        }

        $registrations = Registration::query()
            ->where('user_id', $userId)
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->with(['event:id,title,status,start_at,end_at,venue_id', 'event.venue:id,name'])
            ->latest('registered_at')
            ->latest('id')
            ->limit((int) ($filters['limit'] ?? 50))
            ->get();

        return ApiResponse::success([
            'userID' => $userId,
            'registrations' => RegistrationInfoResource::collection($registrations)->resolve($request),
        ], $registrations->isEmpty() ? 'This user has no registrations.' : 'Registration history retrieved successfully.');
    }
}
