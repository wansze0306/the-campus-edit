<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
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
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        // Create student account
        $user = new User();

        $user->name = $validated['name'];
        $user->email = strtolower($validated['email']);
        $user->password = $validated['password'];

        // Public registration always assigns student role
        $user->role = 'student';

        $user->save();

        // Automatically authenticate the new student
        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->intended(route('home'))
            ->with(
                'status',
                'Your account has been created successfully.'
            );
    }
}
