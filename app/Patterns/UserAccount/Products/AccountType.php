<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Design Pattern: Factory Method - Product interface.
 */

namespace App\Patterns\UserAccount\Products;

use App\Models\User;

interface AccountType
{
    /**
     * Name of the Role record assigned to this account type.
     */
    public function roleName(): string;

    /**
     * Validation rules specific to this account type. Keys override the
     * shared rules defined by the creator.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;

    /**
     * Apply account-type specific settings before the user is saved.
     *
     * @param  array<string, mixed>  $data  Validated input.
     */
    public function prepare(User $user, array $data): void;

    /**
     * Route name the user should land on after the account is created.
     */
    public function homeRoute(): string;
}
