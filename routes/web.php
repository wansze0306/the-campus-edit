
<?php

use Illuminate\Support\Facades\Route;

// Main Homepage
Route::get('/', function () {
    return view('home');
})->name('home');

// Event Gallery
Route::get('/events', function () {
    return redirect('/#events');
})->name('events.index');
