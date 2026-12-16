<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookRequest;
use App\Models\Book;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(Request $request): Response
    {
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

        return Inertia::render('Admin/Books/Index', [
            'books' => $books,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'availability' => $availability,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Books/Create', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(BookRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('cover_image');

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $book = Book::create($data);

        $this->activity->log($request->user(), 'book.created', "Added the book \"{$book->title}\".", $book);

        return redirect()->route('admin.books.show', $book)->with('toast', [
            'type' => 'success',
            'message' => "\"{$book->title}\" was added to the catalog.",
        ]);
    }

    public function show(Book $book): Response
    {
        $book->load('category:id,name');
        $book->loadCount([
            'copies',
            'copies as available_copies_count' => fn (Builder $query) => $query->where('status', BookCopyStatus::Available),
            'copies as borrowed_copies_count' => fn (Builder $query) => $query->where('status', BookCopyStatus::Borrowed),
            'reviews',
        ]);
        $book->loadAvg('reviews', 'rating');

        return Inertia::render('Admin/Books/Show', [
            'book' => $book,
            'copies' => $book->copies()->orderBy('copy_code')->get(),
            'reviews' => $book->reviews()->with('user:id,name')->latest()->get(),
            'transactions' => $book->transactions()
                ->with(['user:id,name', 'copy:id,copy_code'])
                ->latest('requested_at')
                ->limit(10)
                ->get(),
            'activeLoans' => $book->transactions()
                ->whereIn('status', [BorrowingStatus::Approved, BorrowingStatus::Overdue])
                ->count(),
            'hasOpenLoans' => $book->transactions()
                ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Approved, BorrowingStatus::Overdue])
                ->exists(),
        ]);
    }

    public function edit(Book $book): Response
    {
        return Inertia::render('Admin/Books/Edit', [
            'book' => $book,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $data = $request->safe()->except('cover_image');

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }

            $data['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $book->update($data);

        $this->activity->log($request->user(), 'book.updated', "Updated the book \"{$book->title}\".", $book);

        return redirect()->route('admin.books.show', $book)->with('toast', [
            'type' => 'success',
            'message' => "\"{$book->title}\" was updated.",
        ]);
    }

    public function destroy(Request $request, Book $book): RedirectResponse
    {
        $hasActiveLoans = $book->transactions()
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Approved, BorrowingStatus::Overdue])
            ->exists();

        if ($hasActiveLoans) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'This book still has pending or active loans and cannot be deleted.',
            ]);
        }

        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }

        $title = $book->title;
        $book->delete();

        $this->activity->log($request->user(), 'book.deleted', "Removed the book \"{$title}\".");

        return redirect()->route('admin.books.index')->with('toast', [
            'type' => 'success',
            'message' => "\"{$title}\" was removed from the catalog.",
        ]);
    }
}
