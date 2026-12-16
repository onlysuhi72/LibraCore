<?php

namespace App\Services;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BookRecommendationService
{
    /**
     * @return array{books: Collection<int, Book>, is_personalized: bool}
     */
    public function forBorrower(User $user): array
    {
        $historyBooks = Book::query()
            ->whereHas('transactions', fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->whereIn('status', [BorrowingStatus::Approved, BorrowingStatus::Overdue, BorrowingStatus::Returned]))
            ->orWhereHas('reviews', fn (Builder $query) => $query->where('user_id', $user->id))
            ->get(['id', 'category_id', 'author']);

        $excludedBookIds = $user->borrowings()
            ->whereIn('status', [
                BorrowingStatus::Pending,
                BorrowingStatus::Approved,
                BorrowingStatus::Overdue,
                BorrowingStatus::Returned,
            ])
            ->pluck('book_id')
            ->merge($user->reservations()
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Ready])
                ->pluck('book_id'))
            ->merge($user->bookReviews()->pluck('book_id'))
            ->unique()
            ->values();

        if ($historyBooks->isEmpty()) {
            return [
                'books' => $this->popularBooks($excludedBookIds),
                'is_personalized' => false,
            ];
        }

        $categoryCounts = $historyBooks
            ->pluck('category_id')
            ->filter()
            ->countBy();
        $authorCounts = $historyBooks->pluck('author')->countBy();

        $candidates = $this->bookQuery()
            ->whereNotIn('id', $excludedBookIds)
            ->where(function (Builder $query) use ($categoryCounts, $authorCounts): void {
                if ($categoryCounts->isNotEmpty()) {
                    $query->whereIn('category_id', $categoryCounts->keys());
                }

                if ($authorCounts->isNotEmpty()) {
                    $method = $categoryCounts->isNotEmpty() ? 'orWhereIn' : 'whereIn';
                    $query->{$method}('author', $authorCounts->keys());
                }
            })
            ->get();

        if ($candidates->isEmpty()) {
            return [
                'books' => $this->popularBooks($excludedBookIds),
                'is_personalized' => false,
            ];
        }

        $rankedBooks = $candidates
            ->sort(function (Book $firstBook, Book $secondBook) use ($categoryCounts, $authorCounts): int {
                $firstScore = ($categoryCounts[$firstBook->category_id] ?? 0) * 3
                    + ($authorCounts[$firstBook->author] ?? 0) * 2
                    + $firstBook->borrow_count;
                $secondScore = ($categoryCounts[$secondBook->category_id] ?? 0) * 3
                    + ($authorCounts[$secondBook->author] ?? 0) * 2
                    + $secondBook->borrow_count;

                return $secondScore <=> $firstScore
                    ?: strcmp($firstBook->title, $secondBook->title);
            })
            ->take(5)
            ->values();

        return [
            'books' => $rankedBooks,
            'is_personalized' => true,
        ];
    }

    /**
     * @param  Collection<int, int>  $excludedBookIds
     * @return Collection<int, Book>
     */
    private function popularBooks(Collection $excludedBookIds): Collection
    {
        return $this->bookQuery()
            ->when($excludedBookIds->isNotEmpty(), fn (Builder $query) => $query->whereNotIn('id', $excludedBookIds))
            ->orderByDesc('borrow_count')
            ->orderByDesc('reviews_count')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    /**
     * @return Builder<Book>
     */
    private function bookQuery(): Builder
    {
        return Book::query()
            ->with('category:id,name')
            ->withCount([
                'transactions as borrow_count' => fn (Builder $query) => $query->whereIn(
                    'status',
                    [BorrowingStatus::Approved, BorrowingStatus::Overdue, BorrowingStatus::Returned],
                ),
                'reviews',
                'copies as available_copies_count' => fn (Builder $query) => $query->where('status', BookCopyStatus::Available),
            ]);
    }
}
