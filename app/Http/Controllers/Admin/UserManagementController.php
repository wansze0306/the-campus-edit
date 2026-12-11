<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserAccountRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Patterns\UserAccount\Creators\UserAccountCreator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ]);

        $users = User::query()
            ->with('assignedRole')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? null, function ($query, string $role) {
                $query->whereHas('assignedRole', fn ($query) => $query->where('name', $role));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('id')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    /**
     * Creates any account type through its Factory Method creator.
     */
    public function store(StoreUserAccountRequest $request): RedirectResponse
    {
        /** @var UserAccountCreator $creator */
        $creator = app(config('accounts.creators.'.$request->validated('role')));

        $user = $creator->register(
            $request->only('name', 'email', 'password', 'password_confirmation')
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Account for {$user->name} created as {$user->assignedRole->label}.");
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $role = Role::query()->findOrFail($request->validated('role_id'));

        DB::transaction(function () use ($user, $role) {
            $user->assignRole($role);
            $user->save();
        });

        return redirect()
            ->back()
            ->with('status', "{$user->name} is now assigned the {$role->label} role.");
    }
}
