<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::forget('library-settings');

    $this->seed();
});

test('the demo seeder creates a borrower for every circulation scenario', function () {
    expect(User::where('role', 'borrower')->count())->toBe(9);

    $rosa = User::where('email', 'rosa@libracore.test')->sole();

    expect($rosa->borrowings()->active()->count())->toBe(2)
        ->and($rosa->borrowings()->active()->whereDate('due_date', today()->addDay())->exists())->toBeTrue()
        ->and($rosa->borrowings()->whereNotNull('renewal_requested_at')->exists())->toBeTrue();

    $marco = User::where('email', 'marco@libracore.test')->sole();

    expect($marco->borrowings()->overdue()->exists())->toBeTrue()
        ->and((float) $marco->fines()->where('status', 'unpaid')->sum('amount'))->toBe(25.0);

    $grace = User::where('email', 'grace@libracore.test')->sole();

    expect($grace->reservations()->where('status', 'ready')->exists())->toBeTrue()
        ->and((float) $grace->fines()->where('status', 'waived')->sum('amount'))->toBe(10.0);

    $ben = User::where('email', 'ben@libracore.test')->sole();

    expect($ben->borrowings()->where('status', 'pending')->exists())->toBeTrue()
        ->and($ben->borrowings()->where('status', 'rejected')->whereNotNull('rejection_reason')->exists())->toBeTrue()
        ->and($ben->reservations()->where('status', 'pending')->exists())->toBeTrue();
});
