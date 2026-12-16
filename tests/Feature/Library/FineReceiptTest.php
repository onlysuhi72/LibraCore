<?php

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\BorrowingTransaction;
use App\Models\Fine;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a borrower can open a receipt for their paid fine', function () {
    $borrower = User::factory()->create();
    $book = Book::factory()->create(['title' => 'The Library Book']);
    $transaction = BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $book->id,
        'status' => BorrowingStatus::Returned,
    ]);
    $fine = Fine::factory()->for($borrower)->paid()->create([
        'borrowing_transaction_id' => $transaction->id,
        'amount' => 12.50,
        'days_late' => 5,
    ]);

    $this->actingAs($borrower)
        ->get(route('fines.receipt', $fine))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Borrower/Fines/Receipt')
            ->where('fine.id', $fine->id)
            ->where('fine.book_title', 'The Library Book')
            ->where('borrower.name', $borrower->name)
            ->where('borrower.membership_code', $borrower->membership_code)
            ->where('backUrl', route('fines.index')));
});

test('an administrator can open a receipt for any borrower paid fine', function () {
    $admin = User::factory()->admin()->create();
    $borrower = User::factory()->create();
    $fine = Fine::factory()->for($borrower)->paid()->create();

    $this->actingAs($admin)
        ->get(route('admin.fines.receipt', $fine))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Borrower/Fines/Receipt')
            ->where('fine.id', $fine->id)
            ->where('borrower.name', $borrower->name)
            ->where('backUrl', route('admin.fines.index')));
});

test('an administrator cannot open a receipt for an unpaid fine', function () {
    $admin = User::factory()->admin()->create();
    $fine = Fine::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.fines.receipt', $fine))
        ->assertNotFound();
});

test('a borrower cannot use the administrator receipt route', function () {
    $borrower = User::factory()->create();
    $fine = Fine::factory()->paid()->create();

    $this->actingAs($borrower)
        ->get(route('admin.fines.receipt', $fine))
        ->assertForbidden();
});

test('a borrower cannot open a receipt for another borrower\'s fine', function () {
    $owner = User::factory()->create();
    $borrower = User::factory()->create();
    $fine = Fine::factory()->for($owner)->paid()->create();

    $this->actingAs($borrower)
        ->get(route('fines.receipt', $fine))
        ->assertNotFound();
});

test('a borrower cannot open a receipt for an unpaid fine', function () {
    $borrower = User::factory()->create();
    $fine = Fine::factory()->for($borrower)->create();

    $this->actingAs($borrower)
        ->get(route('fines.receipt', $fine))
        ->assertNotFound();
});

test('an administrator cannot open a borrower fine receipt', function () {
    $admin = User::factory()->admin()->create();
    $fine = Fine::factory()->paid()->create();

    $this->actingAs($admin)
        ->get(route('fines.receipt', $fine))
        ->assertNotFound();
});

test('a guest is redirected before opening a fine receipt', function () {
    $fine = Fine::factory()->paid()->create();

    $this->get(route('fines.receipt', $fine))
        ->assertRedirect(route('login'));
});
