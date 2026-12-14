<?php

use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\Reservation;
use Inertia\Testing\AssertableInertia as Assert;

test('the landing page shows current library overview counts', function () {
    $book = Book::factory()->create();
    BookCopy::factory()->for($book, 'book')->create();
    BookCopy::factory()->for($book, 'book')->borrowed()->create();
    BookCopy::factory()->for($book, 'book')->create([
        'status' => BookCopyStatus::Maintenance,
    ]);
    BorrowingTransaction::factory()->for($book, 'book')->create();
    Reservation::factory()->for($book, 'book')->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('overview.booksOnLoan', 1)
            ->where('overview.pendingRequests', 1)
            ->where('overview.availableCopies', 1)
            ->where('overview.reservations', 1)
            ->where('overview.availabilityPercentage', 33));
});
