<?php

// Ações, com o prefixo /api. Usam o grupo "web" (sessão e CSRF), ver bootstrap/app.php.

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::post('login', 'login');
        Route::post('forgot-password', 'sendResetLink')->middleware('throttle:6,1,forgot-password')->name('password.email');
        Route::post('reset-password', 'resetPassword')->middleware('throttle:6,1,reset-password')->name('password.update');

        Route::get('auth/{provider}', 'redirectToProvider')
            ->whereIn('provider', ['google', 'microsoft'])
            ->name('social.redirect');
    });

    Route::post('logout', 'logout')->middleware('auth')->name('logout');
});

Route::controller(UserController::class)->middleware('auth')->prefix('profile')->group(function () {
    Route::put('/', 'updateProfile')->middleware('throttle:10,1,profile')->name('profile.update');
    Route::put('password', 'updatePassword')->middleware('throttle:6,1,profile-password')->name('profile.password');
    Route::delete('sessions', 'destroyOtherSessions')->middleware('throttle:6,1,profile-sessions')->name('profile.sessions.destroy');
    Route::get('photo', 'photo')->name('profile.photo');
    Route::post('photo', 'updatePhoto')->name('profile.photo.update');
    Route::delete('photo', 'destroyPhoto')->name('profile.photo.destroy');
});
