<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Design Pattern: Factory Method - abstract Creator.
 *
 * register() is the shared account-creation workflow. It depends only on
 * the AccountType interface; each concrete creator decides which product
 * is created by implementing the createAccountType() factory method.
 */

namespace App\Patterns\UserAccount\Creators;

use App\Models\Role;
use App\Models\User;
use App\Patterns\UserAccount\Products\AccountType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

abstract class UserAccountCreator
{
    /**
     * The factory method.
     */
    abstract protected function createAccountType(): AccountType;

    /**
     * Validate the input and create a user account of this creator's type.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function register(array $data): User
    {
        $accountType = $this->createAccountType();

        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = Str::lower(trim($data['email']));
        }

        $validated = Validator::make($data, $this->rulesFor($accountType))->validate();

        return DB::transaction(function () use ($accountType, $validated) {
            $user = new User;
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->password = $validated['password'];

            $user->assignRole(
                Role::query()->where('name', $accountType->roleName())->firstOrFail()
            );

            $accountType->prepare($user, $validated);

            $user->save();

            return $user;
        });
    }

    public function homeRoute(): string
    {
        return $this->createAccountType()->homeRoute();
    }

    public function roleName(): string
    {
        return $this->createAccountType()->roleName();
    }

    /**
     * Shared rules merged with the product-specific rules.
     *
     * @return array<string, mixed>
     */
    protected function rulesFor(AccountType $accountType): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], $accountType->rules());
    }
}
