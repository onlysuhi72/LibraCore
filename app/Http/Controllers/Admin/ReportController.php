<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\FineStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\Category;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): Response
    {
        $copiesByCategory = DB::table('book_copies')
            ->join('books', 'books.id', '=', 'book_copies.book_id')
            ->selectRaw('books.category_id, count(*) as copies, sum(case when book_copies.status = ? then 1 else 0 end) as available', ['available'])
            ->groupBy('books.category_id')
            ->get()
            ->keyBy('category_id');

        $inventory = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'category' => $category->name,
                'titles' => $category->books_count,
                'copies' => (int) ($copiesByCategory[$category->id]->copies ?? 0),
                'available' => (int) ($copiesByCategory[$category->id]->available ?? 0),
            ]);

        return Inertia::render('Admin/Reports/Index', [
            'summary' => [
                'titles' => Book::count(),
                'copies' => BookCopy::count(),
                'available' => BookCopy::where('status', 'available')->count(),
                'borrowed' => BookCopy::where('status', 'borrowed')->count(),
                'borrowers' => User::where('role', 'borrower')->count(),
                'transactions' => BorrowingTransaction::count(),
                'returned' => BorrowingTransaction::where('status', BorrowingStatus::Returned)->count(),
                'overdue' => BorrowingTransaction::overdue()->count(),
                'fines_collected' => (float) Fine::where('status', FineStatus::Paid)->sum('amount'),
                'fines_outstanding' => (float) Fine::where('status', FineStatus::Unpaid)->sum('amount'),
            ],
            'inventory' => $inventory,
            'mostBorrowed' => Book::query()
                ->withCount(['transactions as borrow_count' => fn (Builder $query) => $query->whereNotNull('borrowed_at')])
                ->orderByDesc('borrow_count')
                ->limit(10)
                ->get(['id', 'title', 'author']),
            'overdue' => BorrowingTransaction::query()
                ->overdue()
                ->with(['user:id,name,membership_code', 'book:id,title'])
                ->orderBy('due_date')
                ->limit(20)
                ->get()
                ->map(fn (BorrowingTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'borrower' => $transaction->user->name,
                    'membership_code' => $transaction->user->membership_code,
                    'book' => $transaction->book->title,
                    'due_date' => $transaction->due_date,
                    'days_late' => $transaction->daysLateCount(),
                ]),
            'borrowerActivity' => User::query()
                ->where('role', 'borrower')
                ->withCount([
                    'borrowings as total_loans',
                    'borrowings as active_loans' => fn (Builder $query) => $query->whereIn('status', [
                        BorrowingStatus::Approved,
                        BorrowingStatus::Overdue,
                    ]),
                    'borrowings as overdue_loans' => fn (Builder $query) => $query
                        ->whereIn('status', [BorrowingStatus::Approved, BorrowingStatus::Overdue])
                        ->whereDate('due_date', '<', today()),
                ])
                ->orderByDesc('total_loans')
                ->limit(10)
                ->get(['id', 'name', 'membership_code']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $type = (string) $request->input('type', 'inventory');
        $filename = "libracore-{$type}-".now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($type): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                throw new RuntimeException('Unable to open the report output stream.');
            }

            fwrite($handle, "\xEF\xBB\xBF");

            match ($type) {
                'borrowings' => $this->exportBorrowings($handle),
                'overdue' => $this->exportOverdue($handle),
                'borrowers' => $this->exportBorrowers($handle),
                'popular' => $this->exportPopular($handle),
                default => $this->exportInventory($handle),
            };

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $handle
     */
    private function exportInventory($handle): void
    {
        fputcsv($handle, ['Category', 'Title', 'ISBN', 'Author', 'Copies', 'Available']);

        Book::query()
            ->with('category:id,name')
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn (Builder $query) => $query->where('status', BookCopyStatus::Available),
            ])
            ->orderBy('title')
            ->chunk(200, function ($books) use ($handle): void {
                foreach ($books as $book) {
                    fputcsv($handle, [
                        $book->category->name ?? 'Uncategorized',
                        $book->title,
                        $book->isbn,
                        $book->author,
                        $book->copies_count,
                        $book->available_copies_count,
                    ]);
                }
            });
    }

    /**
     * @param  resource  $handle
     */
    private function exportBorrowings($handle): void
    {
        fputcsv($handle, ['Borrower', 'Membership', 'Book', 'Borrowed', 'Due', 'Returned', 'Status']);

        BorrowingTransaction::query()
            ->with(['user:id,name,membership_code', 'book:id,title'])
            ->latest('requested_at')
            ->chunk(200, function ($transactions) use ($handle): void {
                foreach ($transactions as $transaction) {
                    fputcsv($handle, [
                        $transaction->user->name,
                        $transaction->user->membership_code,
                        $transaction->book->title,
                        $transaction->borrowed_at?->toDateString(),
                        $transaction->due_date?->toDateString(),
                        $transaction->returned_at?->toDateString(),
                        $transaction->status->label(),
                    ]);
                }
            });
    }

    /**
     * @param  resource  $handle
     */
    private function exportOverdue($handle): void
    {
        fputcsv($handle, ['Borrower', 'Membership', 'Book', 'Due date', 'Days late']);

        BorrowingTransaction::query()
            ->overdue()
            ->with(['user:id,name,membership_code', 'book:id,title'])
            ->orderBy('due_date')
            ->chunk(200, function ($transactions) use ($handle): void {
                foreach ($transactions as $transaction) {
                    fputcsv($handle, [
                        $transaction->user->name,
                        $transaction->user->membership_code,
                        $transaction->book->title,
                        $transaction->due_date?->toDateString(),
                        $transaction->daysLateCount(),
                    ]);
                }
            });
    }

    /**
     * @param  resource  $handle
     */
    private function exportBorrowers($handle): void
    {
        fputcsv($handle, ['Name', 'Membership', 'Email', 'Active loans', 'Total loans', 'Unpaid fines']);

        User::query()
            ->where('role', 'borrower')
            ->withCount([
                'borrowings as total_loans',
                'borrowings as active_loans' => fn (Builder $query) => $query->whereIn('status', [
                    BorrowingStatus::Approved,
                    BorrowingStatus::Overdue,
                ]),
            ])
            ->withSum([
                'fines as unpaid_total' => fn (Builder $query) => $query->where('status', 'unpaid'),
            ], 'amount')
            ->orderBy('name')
            ->chunk(200, function ($users) use ($handle): void {
                foreach ($users as $user) {
                    fputcsv($handle, [
                        $user->name,
                        $user->membership_code,
                        $user->email,
                        $user->active_loans,
                        $user->total_loans,
                        $user->unpaid_total ?? '0.00',
                    ]);
                }
            });
    }

    /**
     * @param  resource  $handle
     */
    private function exportPopular($handle): void
    {
        fputcsv($handle, ['Title', 'Author', 'Times borrowed']);

        Book::query()
            ->withCount(['transactions as borrow_count' => fn (Builder $query) => $query->whereNotNull('borrowed_at')])
            ->orderByDesc('borrow_count')
            ->chunk(200, function ($books) use ($handle): void {
                foreach ($books as $book) {
                    fputcsv($handle, [$book->title, $book->author, $book->borrow_count]);
                }
            });
    }
}
