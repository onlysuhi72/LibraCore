<?php

use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

require __DIR__.'/library.php';

require __DIR__.'/settings.php';
