<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use App\Models\Role;

// Main Homepage
Route::view('/', 'home')->name('home');

// Temporary event index route for the visual prototype
Route::redirect('/events', '/#events')->name('events.index');


// =====================================
// AUTHENTICATION ROUTES
// =====================================

Route::middleware('guest')->group(function () {

    // Registration
    Route::get('/register', [
        RegisteredUserController::class,
        'create'
    ])->name('register');

    Route::post('/register', [
        RegisteredUserController::class,
        'store'
    ])->name('register.store');


    // Login
    Route::get('/login', [
        AuthenticatedSessionController::class,
        'create'
    ])->name('login');

    Route::post('/login', [
        AuthenticatedSessionController::class,
        'store'
    ])->name('login.store');

});


// Logout - only authenticated users
Route::post('/logout', [
    AuthenticatedSessionController::class,
    'destroy'
])->middleware('auth')->name('logout');


// =====================================
// USER MANAGEMENT (MODULE 4)
// =====================================

Route::middleware('auth')->group(function () {

    // Profile management for every signed-in user
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

});

Route::middleware(['auth', 'role:'.Role::ADMINISTRATOR])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');

    });
