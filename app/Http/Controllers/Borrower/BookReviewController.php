<?php

namespace App\Http\Controllers\Borrower;

use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Borrower\BookReviewRequest;
use App\Models\Book;
use App\Models\BookReview;
use App\Services\AdminNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookReviewController extends Controller
{
    public function __construct(private readonly AdminNotificationService $adminNotifications) {}

    public function store(BookReviewRequest $request, Book $book): RedirectResponse
    {
        $borrower = $request->user();

        if ($borrower->bookReviews()->where('book_id', $book->id)->exists()) {
            throw ValidationException::withMessages([
                'body' => 'You have already reviewed this book.',
            ]);
        }

        $hasReturnedLoan = $borrower->borrowings()
            ->where('book_id', $book->id)
            ->where('status', BorrowingStatus::Returned)
            ->exists();
        $hasOpenLoan = $borrower->borrowings()
            ->where('book_id', $book->id)
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Approved, BorrowingStatus::Overdue])
            ->exists();

        if (! $hasReturnedLoan || $hasOpenLoan) {
            throw ValidationException::withMessages([
                'body' => 'You can review this book after your borrowing is complete and returned.',
            ]);
        }

        $review = BookReview::create([
            'book_id' => $book->id,
            'user_id' => $borrower->id,
            'rating' => $request->integer('rating'),
            'body' => $request->string('body')->toString(),
        ]);

        $this->adminNotifications->notifyAdmins(
            type: 'book.reviewed',
            title: 'New book review',
            message: "{$borrower->name} left a {$review->rating}-star review for \"{$book->title}\".",
            url: route('admin.books.show', $book),
            meta: [
                'review_id' => $review->id,
                'book_id' => $book->id,
                'borrower_id' => $borrower->id,
                'rating' => $review->rating,
            ],
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Your review has been submitted.',
        ]);
    }

    public function update(BookReviewRequest $request, Book $book, BookReview $review): RedirectResponse
    {
        $borrower = $request->user();

        abort_unless($review->book_id === $book->id && $review->user_id === $borrower->id, 404);

        $review->update([
            'rating' => $request->integer('rating'),
            'body' => $request->string('body')->toString(),
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Your review has been updated.',
        ]);
    }

    public function destroy(Request $request, Book $book, BookReview $review): RedirectResponse
    {
        $borrower = $request->user();

        abort_unless($borrower?->isBorrower(), 403);
        abort_unless($review->book_id === $book->id && $review->user_id === $borrower->id, 404);

        $review->delete();

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Your review has been deleted.',
        ]);
    }
}
