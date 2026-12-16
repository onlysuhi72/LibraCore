<?php

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\BookReview;
use App\Models\BorrowingTransaction;
use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('borrowers see titles related to books they borrowed or reviewed on the dashboard and catalog', function () {
    $borrower = User::factory()->create();
    $fantasy = Category::factory()->create(['name' => 'Fantasy']);
    $historyBook = Book::factory()->for($fantasy)->create(['title' => 'Dragon Tales']);
    $reviewedBook = Book::factory()->create(['title' => 'The River Path', 'author' => 'Avery Writer']);
    $similarByCategory = Book::factory()->for($fantasy)->create(['title' => 'Moonlit Kingdom']);
    $similarByAuthor = Book::factory()->create(['title' => 'The Quiet River', 'author' => 'Avery Writer']);
    Book::factory()->create(['title' => 'A Distant Machine']);

    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $historyBook->id,
        'status' => BorrowingStatus::Returned,
    ]);
    BookReview::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $reviewedBook->id,
    ]);

    foreach ([route('dashboard'), route('catalog.index')] as $url) {
        $this->actingAs($borrower)
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('recommendations', 2)
                ->where('recommendationsArePopular', false)
                ->where('recommendations.0.id', $similarByCategory->id)
                ->where('recommendations.1.id', $similarByAuthor->id)
                ->missing('recommendations.2.id'));
    }
});

test('borrowers without reading history see the most borrowed books on the dashboard and catalog', function () {
    $borrower = User::factory()->create();
    $popularBook = Book::factory()->create(['title' => 'Popular Title']);
    $lessPopularBook = Book::factory()->create(['title' => 'Less Popular Title']);

    foreach (range(1, 3) as $index) {
        BorrowingTransaction::factory()->create([
            'book_id' => $popularBook->id,
            'status' => BorrowingStatus::Returned,
        ]);
    }
    BorrowingTransaction::factory()->create([
        'book_id' => $lessPopularBook->id,
        'status' => BorrowingStatus::Returned,
    ]);

    foreach ([route('dashboard'), route('catalog.index')] as $url) {
        $this->actingAs($borrower)
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('recommendations', 2)
                ->where('recommendationsArePopular', true)
                ->where('recommendations.0.id', $popularBook->id)
                ->where('recommendations.1.id', $lessPopularBook->id));
    }
});

test('recommendations are limited to five books on the dashboard and catalog', function () {
    $borrower = User::factory()->create();
    $category = Category::factory()->create();
    $historyBook = Book::factory()->for($category)->create();

    BorrowingTransaction::factory()->create([
        'user_id' => $borrower->id,
        'book_id' => $historyBook->id,
        'status' => BorrowingStatus::Returned,
    ]);
    Book::factory()->for($category)->count(6)->create();

    foreach ([route('dashboard'), route('catalog.index')] as $url) {
        $this->actingAs($borrower)
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('recommendations', 5));
    }
});
