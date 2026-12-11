<?php

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::forget('library-settings');
});

test('a borrower can join the queue when no copies are available', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->borrowed()->create();

    $this->actingAs($borrower)
        ->post(route('catalog.reserve', $book))
        ->assertRedirect();

    $reservation = Reservation::sole();

    expect($reservation->user_id)->toBe($borrower->id)
        ->and($reservation->status)->toBe(ReservationStatus::Pending);
});

test('a borrower cannot reserve a book that has available copies', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->create();

    $this->actingAs($borrower)
        ->post(route('catalog.reserve', $book))
        ->assertSessionHasErrors('book');

    expect(Reservation::count())->toBe(0);
});

test('a borrower cannot reserve the same book twice', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->borrowed()->create();
    Reservation::factory()->for($book)->create(['user_id' => $borrower->id]);

    $this->actingAs($borrower)
        ->post(route('catalog.reserve', $book))
        ->assertSessionHasErrors('book');

    expect(Reservation::count())->toBe(1);
});

test('queue positions follow the order reservations were placed', function () {
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->borrowed()->create();

    $first = Reservation::factory()->for($book)->create([
        'requested_at' => now()->subHours(3),
    ]);
    $second = Reservation::factory()->for($book)->create([
        'requested_at' => now()->subHour(),
    ]);

    expect($first->queuePosition())->toBe(1)
        ->and($second->queuePosition())->toBe(2);
});

test('returning a book marks the next reservation ready', function () {
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->for($book)->borrowed()->create();
    BorrowingTransaction::factory()->create([
        'book_id' => $book->id,
        'book_copy_id' => $copy->id,
        'status' => BorrowingStatus::Approved,
        'borrowed_at' => today(),
        'due_date' => today()->addDays(10),
    ]);

    $first = Reservation::factory()->for($book)->create([
        'requested_at' => now()->subHours(3),
    ]);
    $second = Reservation::factory()->for($book)->create([
        'requested_at' => now()->subHour(),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.borrowings.return', BorrowingTransaction::sole()))
        ->assertRedirect();

    expect($first->refresh()->status)->toBe(ReservationStatus::Ready)
        ->and($first->expires_at)->not->toBeNull()
        ->and($second->refresh()->status)->toBe(ReservationStatus::Pending)
        ->and($copy->refresh()->status)->toBe(BookCopyStatus::Available);
});

test('a borrower cannot cancel another borrower\'s reservation', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $reservation = Reservation::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($other)
        ->post(route('reservations.cancel', $reservation))
        ->assertForbidden();

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Pending);
});
