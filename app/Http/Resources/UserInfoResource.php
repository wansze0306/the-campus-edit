<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserInfoResource extends JsonResource
{
    /**
     * Public user information exposed to other modules.
     * Password hashes and remember tokens are never included.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'userID' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->assignedRole?->name,
            'roleLabel' => $this->assignedRole?->label,
            'emailVerified' => $this->email_verified_at !== null,
            'registeredAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
