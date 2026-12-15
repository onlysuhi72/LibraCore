<?php

use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::get('sign-in', SignInController::class)->name('sign-in');

Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])
    ->middleware(['auth', 'active'])
    ->name('notifications.read');

require __DIR__.'/library.php';

require __DIR__.'/settings.php';
