<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::get('sign-in', SignInController::class)->name('sign-in');

Route::get('email/verify', [EmailVerificationController::class, 'show'])
    ->name('email-verification.notice');
Route::post('email/verify', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:email-verification')
    ->name('email-verification.verify');
Route::post('email/verify/resend', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:email-verification')
    ->name('email-verification.resend');

Route::patch('notifications/{notification}/read', [NotificationController::class, 'read'])
    ->middleware(['auth', 'active'])
    ->name('notifications.read');

require __DIR__.'/library.php';

require __DIR__.'/settings.php';
