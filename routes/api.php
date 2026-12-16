<?php

// Ações, com o prefixo /api. Usam o grupo "web" (sessão e CSRF), ver bootstrap/app.php.

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::post('login', 'login');
        Route::post('forgot-password', 'sendResetLink')->middleware('throttle:6,1')->name('password.email');
        Route::post('reset-password', 'resetPassword')->middleware('throttle:6,1')->name('password.update');

        Route::get('auth/{provider}', 'redirectToProvider')
            ->whereIn('provider', ['google', 'microsoft'])
            ->name('social.redirect');
    });

    Route::post('logout', 'logout')->middleware('auth')->name('logout');
});
