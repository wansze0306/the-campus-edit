<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Registration history on the profile page added by Module 2 - Event
 * Registration (Gan Li Hui): consumed over HTTP from the Registration
 * History API through RegistrationServiceClient.
 */

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Api\RegistrationServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, RegistrationServiceClient $registrations): View
    {
        $user = $request->user()->load(['assignedRole', 'organisation']);

        return view('profile.edit', [
            'user' => $user,
            'registrationHistory' => $user->isStudent() ? $registrations->getUserRegistrations($user->id, ['limit' => 5]) : null,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your profile has been updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        // Issue a new session ID after a credential change.
        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Your password has been changed.');
    }
}
