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

test('an administrator can pick up a ready reservation and start a borrowing', function () {
    $admin = User::factory()->admin()->create();
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->for($book)->create();
    $reservation = Reservation::factory()->for($borrower)->for($book)->create([
        'status' => ReservationStatus::Ready,
        'ready_at' => now(),
        'expires_at' => now()->addDays(3),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.reservations.pickup', $reservation))
        ->assertRedirect();

    $transaction = BorrowingTransaction::sole();

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Fulfilled)
        ->and($transaction->status)->toBe(BorrowingStatus::Approved)
        ->and($transaction->book_copy_id)->toBe($copy->id)
        ->and($copy->refresh()->status)->toBe(BookCopyStatus::Borrowed);
});

test('picking up a reservation reuses an existing pending borrowing request', function () {
    $admin = User::factory()->admin()->create();
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->for($book)->create();
    $reservation = Reservation::factory()->for($borrower)->for($book)->create([
        'status' => ReservationStatus::Ready,
    ]);
    $transaction = BorrowingTransaction::factory()->for($borrower)->for($book)->create();

    $this->actingAs($admin)
        ->post(route('admin.reservations.pickup', $reservation))
        ->assertRedirect();

    expect(BorrowingTransaction::count())->toBe(1)
        ->and($transaction->refresh()->status)->toBe(BorrowingStatus::Approved)
        ->and($transaction->book_copy_id)->toBe($copy->id)
        ->and($reservation->refresh()->status)->toBe(ReservationStatus::Fulfilled);
});

test('a reservation cannot be picked up when no copy is available', function () {
    $admin = User::factory()->admin()->create();
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->borrowed()->create();
    $reservation = Reservation::factory()->for($borrower)->for($book)->create([
        'status' => ReservationStatus::Ready,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.reservations.pickup', $reservation))
        ->assertRedirect()
        ->assertSessionHasErrors('book');

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Ready)
        ->and(BorrowingTransaction::count())->toBe(0);
});

test('a borrower cannot pick up a reservation as library staff', function () {
    $borrower = User::factory()->create();
    $reservation = Reservation::factory()->for($borrower)->create([
        'status' => ReservationStatus::Ready,
    ]);

    $this->actingAs($borrower)
        ->post(route('admin.reservations.pickup', $reservation))
        ->assertForbidden();

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Ready);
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
