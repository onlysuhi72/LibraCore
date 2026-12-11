<?php

use App\Models\BorrowingTransaction;
use App\Models\LibrarySetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

test('administrators see the admin dashboard', function () {
    $admin = User::factory()->admin()->create();
    BorrowingTransaction::factory()->create();
    BorrowingTransaction::factory()->overdue()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('pendingRequests', 1)
            ->where('pendingRequests.0.status_label', 'Pending')
            ->where('pendingRequests.0.days_late', 0)
            ->has('overdueLoans', 1)
            ->where('overdueLoans.0.status_label', 'Overdue')
            ->where('overdueLoans.0.days_late', 6));
});

test('borrowers see the borrower dashboard', function () {
    $borrower = User::factory()->create();

    $this->actingAs($borrower)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Borrower/Dashboard'));
});

test('borrowers cannot reach administration routes', function () {
    $borrower = User::factory()->create();

    $this->actingAs($borrower)
        ->get(route('admin.books.index'))
        ->assertForbidden();

    $this->actingAs($borrower)
        ->get(route('admin.settings.edit'))
        ->assertForbidden();
});

test('administrators can reach administration routes', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.books.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Books/Index'));
});

test('administrators can load settings when the cache contains an incomplete model', function () {
    config(['cache.default' => 'database']);

    $setting = LibrarySetting::query()->create([
        'borrowing_limit' => 5,
        'borrowing_period_days' => 14,
        'max_renewals' => 1,
        'fine_per_day' => 5.00,
        'grace_period_days' => 0,
    ]);
    Cache::put('library-settings', $setting);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Settings/Index')
            ->where('settings.borrowing_limit', 5));
});

test('deactivated borrowers are logged out and redirected to login', function () {
    $borrower = User::factory()->inactive()->create();

    $this->actingAs($borrower)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
