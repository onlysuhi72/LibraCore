<?php

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookReview;
use App\Models\BorrowingTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Cache::forget('library-settings');
});

test('a borrower can review a book after their borrowing is returned', function () {
    $borrower = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create();
    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Returned,
        'returned_at' => now(),
    ]);

    $this->actingAs($borrower)
        ->post(route('catalog.reviews.store', $book), [
            'rating' => 5,
            'body' => 'A thoughtful and enjoyable read.',
        ])
        ->assertRedirect();

    $review = BookReview::sole();

    expect($review->user_id)->toBe($borrower->id)
        ->and($review->book_id)->toBe($book->id)
        ->and($review->rating)->toBe(5)
        ->and($review->body)->toBe('A thoughtful and enjoyable read.');

    $notification = $admin->notifications()->sole();

    expect($notification->data['title'])->toBe('New book review')
        ->and($notification->data['message'])->toContain('5-star review')
        ->and($notification->data['url'])->toBe(route('admin.books.show', $book));

    $this->actingAs($admin)
        ->get(route('admin.books.show', $book))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Books/Show')
            ->has('reviews', 1)
            ->where('reviews.0.body', 'A thoughtful and enjoyable read.')
            ->where('book.reviews_avg_rating', 5));
});

test('a borrower cannot review a book before returning it', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Approved,
    ]);

    $this->actingAs($borrower)
        ->post(route('catalog.reviews.store', $book), [
            'rating' => 4,
            'body' => 'A good read.',
        ])
        ->assertSessionHasErrors([
            'body' => 'You can review this book after your borrowing is complete and returned.',
        ]);

    expect(BookReview::count())->toBe(0);
});

test('a borrower cannot review a book while another loan for it is still open', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Returned,
        'returned_at' => now(),
    ]);
    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Approved,
    ]);

    $this->actingAs($borrower)
        ->post(route('catalog.reviews.store', $book), [
            'rating' => 4,
            'body' => 'A good read.',
        ])
        ->assertSessionHasErrors([
            'body' => 'You can review this book after your borrowing is complete and returned.',
        ]);

    expect(BookReview::count())->toBe(0);
});

test('a borrower cannot submit a rating outside the one-to-five-star range', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Returned,
        'returned_at' => now(),
    ]);

    $this->actingAs($borrower)
        ->post(route('catalog.reviews.store', $book), [
            'rating' => 6,
            'body' => 'A good read.',
        ])
        ->assertSessionHasErrors('rating');

    expect(BookReview::count())->toBe(0);
});

test('a borrower cannot submit a second review for the same book', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Returned,
        'returned_at' => now(),
    ]);
    BookReview::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
    ]);

    $this->actingAs($borrower)
        ->post(route('catalog.reviews.store', $book), [
            'rating' => 3,
            'body' => 'Another review.',
        ])
        ->assertSessionHasErrors(['body' => 'You have already reviewed this book.']);

    expect(BookReview::count())->toBe(1);
});

test('a borrower can edit their own book review', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    $review = BookReview::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'rating' => 3,
        'body' => 'The first version of my review.',
    ]);

    $this->actingAs($borrower)
        ->put(route('catalog.reviews.update', [$book, $review]), [
            'rating' => 5,
            'body' => 'I changed my mind. This book is excellent.',
        ])
        ->assertRedirect();

    expect($review->refresh()->rating)->toBe(5)
        ->and($review->body)->toBe('I changed my mind. This book is excellent.');
});

test('a borrower cannot edit another borrower\'s book review', function () {
    $borrower = User::factory()->create();
    $reviewOwner = User::factory()->create();
    $book = Book::factory()->create();
    $review = BookReview::factory()->create([
        'user_id' => $reviewOwner->id,
        'book_id' => $book->id,
    ]);

    $this->actingAs($borrower)
        ->put(route('catalog.reviews.update', [$book, $review]), [
            'rating' => 1,
            'body' => 'Not my review.',
        ])
        ->assertNotFound();

    expect($review->refresh()->user_id)->toBe($reviewOwner->id);
});

test('a borrower can delete their own book review', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    $review = BookReview::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
    ]);

    $this->actingAs($borrower)
        ->delete(route('catalog.reviews.destroy', [$book, $review]))
        ->assertRedirect();

    expect(BookReview::count())->toBe(0);
});

test('a borrower cannot delete another borrower\'s book review', function () {
    $borrower = User::factory()->create();
    $reviewOwner = User::factory()->create();
    $book = Book::factory()->create();
    $review = BookReview::factory()->create([
        'user_id' => $reviewOwner->id,
        'book_id' => $book->id,
    ]);

    $this->actingAs($borrower)
        ->delete(route('catalog.reviews.destroy', [$book, $review]))
        ->assertNotFound();

    expect(BookReview::count())->toBe(1);
});

test('an administrator cannot submit a book review', function () {
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create();

    $this->actingAs($admin)
        ->post(route('catalog.reviews.store', $book), [
            'rating' => 5,
            'body' => 'An admin review.',
        ])
        ->assertForbidden();

    expect(BookReview::count())->toBe(0);
});

test('returning a book asks the borrower to review it', function () {
    $borrower = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->for($book)->borrowed()->create();
    $transaction = BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'book_copy_id' => $copy->id,
        'status' => BorrowingStatus::Approved,
        'borrowed_at' => today()->subDays(2),
        'due_date' => today()->addDays(12),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.borrowings.return', $transaction))
        ->assertRedirect();

    $notification = $borrower->notifications()->sole();

    expect($notification->data['message'])->toContain('Please rate and review this book.')
        ->and($notification->data['url'])->toBe(route('catalog.show', $book));
});
