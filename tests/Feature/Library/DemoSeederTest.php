<?php

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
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

test('the demo seeder installs a cover image for every catalog title', function () {
    expect(Book::whereNotNull('cover_image')->count())->toBe(24);

    $book = Book::where('title', 'Project Hail Mary')->sole();

    expect($book->cover_image)->toBe('covers/project-hail-mary.jpg')
        ->and(Storage::disk('public')->exists($book->cover_image))->toBeTrue();
});
