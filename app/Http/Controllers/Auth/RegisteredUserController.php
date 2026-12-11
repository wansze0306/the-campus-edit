<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Patterns\UserAccount\Creators\StudentAccountCreator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration page.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Register a new student.
     *
     * Public registration is bound to StudentAccountCreator, so a submitted
     * "role" field is ignored and no other account type can be created here.
     */
    public function store(Request $request, StudentAccountCreator $creator): RedirectResponse
    {
        $user = $creator->register(
            $request->only('name', 'email', 'password', 'password_confirmation')
        );

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->intended(route($creator->homeRoute()))
            ->with('status', 'Your account has been created successfully.');
    }
}
