<?php

// Rotas que entregam páginas. Ações ficam em api.php.

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Landing'))->name('home');

Route::controller(AuthController::class)->middleware('guest')->group(function () {
    Route::get('login', 'showLogin')->name('login');
    Route::get('forgot-password', 'showForgotPassword')->name('password.request');
    Route::get('reset-password/{token}', 'showResetPassword')->name('password.reset');
});

Route::get('dashboard', fn () => Inertia::render('Dashboard'))->middleware('auth')->name('dashboard');
