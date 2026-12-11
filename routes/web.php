<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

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
