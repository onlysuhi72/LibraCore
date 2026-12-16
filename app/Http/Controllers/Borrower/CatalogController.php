<?php

namespace App\Http\Controllers\Borrower;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Services\BookRecommendationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request, BookRecommendationService $recommendationService): Response
    {
        $recommendations = $recommendationService->forBorrower($request->user());
        $search = trim((string) $request->input('search'));
        $category = $request->input('category');
        $availability = $request->input('availability');
        $sort = $request->input('sort', 'title');

        $books = Book::query()
            ->with('category:id,name')
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn (Builder $query) => $query->where('status', BookCopyStatus::Available),
            ])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%"),
            ))
            ->when($category, fn (Builder $query) => $query->where('category_id', $category))
            ->when($availability === 'available', fn (Builder $query) => $query->whereHas(
                'copies',
                fn (Builder $query) => $query->where('status', 'available'),
            ))
            ->when($availability === 'unavailable', fn (Builder $query) => $query->whereDoesntHave(
                'copies',
                fn (Builder $query) => $query->where('status', 'available'),
            ))
            ->when(
                $sort === 'year',
                fn (Builder $query) => $query
                    ->orderByDesc('created_at')
                    ->orderByDesc('id'),
                fn (Builder $query) => $query->orderBy('title'),
            )
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Borrower/Catalog/Index', [
            'books' => $books,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'availability' => $availability,
                'sort' => $sort,
            ],
            'recommendations' => $recommendations['books'],
            'recommendationsArePopular' => ! $recommendations['is_personalized'],
        ]);
    }

    public function show(Request $request, Book $book): Response
    {
        $book->load('category:id,name');
        $book->loadCount([
            'copies',
            'copies as available_copies_count' => fn (Builder $query) => $query->where('status', BookCopyStatus::Available),
            'reviews',
        ]);
        $book->loadAvg('reviews', 'rating');

        $user = $request->user();

        $activeRequest = $user->borrowings()
            ->where('book_id', $book->id)
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Approved, BorrowingStatus::Overdue])
            ->first();

        $activeReservation = $user->reservations()
            ->where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Ready])
            ->first();
        $hasReturnedLoan = $user->borrowings()
            ->where('book_id', $book->id)
            ->where('status', BorrowingStatus::Returned)
            ->exists();
        $hasOpenLoan = $user->borrowings()
            ->where('book_id', $book->id)
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Approved, BorrowingStatus::Overdue])
            ->exists();
        $userReview = $user->bookReviews()
            ->with('user:id,name')
            ->where('book_id', $book->id)
            ->first();

        return Inertia::render('Borrower/Catalog/Show', [
            'book' => $book,
            'userRequest' => $activeRequest,
            'userReservation' => $activeReservation
                ? [
                    'id' => $activeReservation->id,
                    'status' => $activeReservation->status->value,
                    'status_label' => $activeReservation->status->label(),
                    'position' => $activeReservation->queuePosition(),
                    'expires_at' => $activeReservation->expires_at,
                ]
                : null,
            'queueLength' => $book->reservations()
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Ready])
                ->count(),
            'canReview' => $user->isBorrower() && $hasReturnedLoan && ! $hasOpenLoan && $userReview === null,
            'userReview' => $userReview,
            'reviews' => $book->reviews()->with('user:id,name')->latest()->get(),
        ]);
    }
}
