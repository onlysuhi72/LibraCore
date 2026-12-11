<?php

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\User;
use App\Services\BorrowingService;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::forget('library-settings');
});

test('a borrower can request an available book', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->create();

    $this->actingAs($borrower)
        ->post(route('catalog.borrow', $book))
        ->assertRedirect();

    $transaction = BorrowingTransaction::sole();

    expect($transaction->user_id)->toBe($borrower->id)
        ->and($transaction->book_id)->toBe($book->id)
        ->and($transaction->status)->toBe(BorrowingStatus::Pending);
});

test('a borrower cannot request a book that is out of copies', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->borrowed()->create();

    $this->actingAs($borrower)
        ->post(route('catalog.borrow', $book))
        ->assertSessionHasErrors('book');

    expect(BorrowingTransaction::count())->toBe(0);
});

test('a borrower cannot submit a duplicate pending request for the same book', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->for($book)->create();

    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
    ]);

    $this->actingAs($borrower)
        ->post(route('catalog.borrow', $book))
        ->assertSessionHasErrors('book');

    expect(BorrowingTransaction::count())->toBe(1);
});

test('approving a request assigns an available copy and sets a due date', function () {
    $admin = User::factory()->admin()->create();
    $transaction = BorrowingTransaction::factory()->create();
    BookCopy::factory()->for($transaction->book)->create();

    $this->actingAs($admin)
        ->post(route('admin.borrowings.approve', $transaction))
        ->assertRedirect();

    $transaction->refresh();

    expect($transaction->status)->toBe(BorrowingStatus::Approved)
        ->and($transaction->book_copy_id)->not->toBeNull()
        ->and($transaction->borrowed_at)->not->toBeNull()
        ->and($transaction->due_date)->not->toBeNull()
        ->and($transaction->copy->status)->toBe(BookCopyStatus::Borrowed);
});

test('a request cannot be approved when no copies remain', function () {
    $admin = User::factory()->admin()->create();
    $transaction = BorrowingTransaction::factory()->create();
    BookCopy::factory()->for($transaction->book)->borrowed()->create();

    $this->actingAs($admin)
        ->post(route('admin.borrowings.approve', $transaction))
        ->assertSessionHasErrors('transaction');

    expect($transaction->refresh()->status)->toBe(BorrowingStatus::Pending);
});

test('returning a book frees its copy', function () {
    $admin = User::factory()->admin()->create();
    $transaction = BorrowingTransaction::factory()->approved()->create();

    $this->actingAs($admin)
        ->post(route('admin.borrowings.return', $transaction))
        ->assertRedirect();

    $transaction->refresh();

    expect($transaction->status)->toBe(BorrowingStatus::Returned)
        ->and($transaction->returned_at)->not->toBeNull()
        ->and($transaction->copy->status)->toBe(BookCopyStatus::Available)
        ->and($transaction->fine)->toBeNull();
});

test('an overdue return assesses a daily fine', function () {
    $admin = User::factory()->admin()->create();
    $transaction = BorrowingTransaction::factory()->overdue()->create();

    $this->actingAs($admin)
        ->post(route('admin.borrowings.return', $transaction))
        ->assertRedirect();

    $fine = $transaction->refresh()->fine;

    expect($fine)->not->toBeNull()
        ->and($fine->days_late)->toBe(6)
        ->and((float) $fine->amount)->toBe(30.0);
});

test('a borrower cannot cancel another borrower\'s request', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $transaction = BorrowingTransaction::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($other)
        ->post(route('borrowings.cancel', $transaction))
        ->assertForbidden();

    expect($transaction->refresh()->status)->toBe(BorrowingStatus::Pending);
});

test('a borrower can request a renewal and an administrator can approve it', function () {
    $borrower = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $transaction = BorrowingTransaction::factory()->approved()->create([
        'user_id' => $borrower->id,
    ]);
    $originalDueDate = $transaction->due_date;

    $this->actingAs($borrower)
        ->post(route('borrowings.renew', $transaction))
        ->assertRedirect();

    expect($transaction->refresh()->renewal_requested_at)->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.borrowings.renewal.approve', $transaction))
        ->assertRedirect();

    $transaction->refresh();

    expect($transaction->renewal_requested_at)->toBeNull()
        ->and($transaction->renewal_count)->toBe(1)
        ->and($transaction->due_date->greaterThan($originalDueDate))->toBeTrue();
});

test('marking a loan overdue notifies the borrower only once', function () {
    $transaction = BorrowingTransaction::factory()->create([
        'status' => BorrowingStatus::Approved,
        'borrowed_at' => today()->subDays(4),
        'due_date' => today()->subDay(),
    ]);

    $service = app(BorrowingService::class);

    expect($service->markOverdue())->toBe(1)
        ->and($transaction->refresh()->status)->toBe(BorrowingStatus::Overdue)
        ->and($transaction->user->notifications()->count())->toBe(1);

    expect($service->markOverdue())->toBe(0)
        ->and($transaction->user->notifications()->count())->toBe(1);
});

test('due reminders are sent only for loans due tomorrow', function () {
    $dueTomorrow = BorrowingTransaction::factory()->approved()->create([
        'due_date' => today()->addDay(),
    ]);
    $dueLater = BorrowingTransaction::factory()->approved()->create([
        'due_date' => today()->addDays(5),
    ]);

    expect(app(BorrowingService::class)->sendDueReminders())->toBe(1)
        ->and($dueTomorrow->user->notifications()->count())->toBe(1)
        ->and($dueLater->user->notifications()->count())->toBe(0);
});
