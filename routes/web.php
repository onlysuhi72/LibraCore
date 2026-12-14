<?php

use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::get('sign-in', SignInController::class)->name('sign-in');

require __DIR__.'/library.php';

require __DIR__.'/settings.php';
