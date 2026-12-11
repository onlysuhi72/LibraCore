<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Models\BorrowingTransaction;
use App\Services\BorrowingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowingController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowings) {}

    public function index(Request $request): Response
    {
        $tab = (string) $request->input('tab', 'pending');
        $search = trim((string) $request->input('search'));

        $query = BorrowingTransaction::query()
            ->with([
                'user:id,name,membership_code,email',
                'book:id,title,author',
                'copy:id,copy_code,shelf_location',
                'fine',
            ]);

        $query = match ($tab) {
            'active' => $query->active(),
            'overdue' => $query->overdue(),
            'renewals' => $query->whereNotNull('renewal_requested_at'),
            'history' => $query->whereIn('status', [
                BorrowingStatus::Returned,
                BorrowingStatus::Rejected,
                BorrowingStatus::Cancelled,
            ]),
            default => $query->where('status', BorrowingStatus::Pending),
        };

        $transactions = $query
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereHas('user', fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('membership_code', 'like', "%{$search}%"))
                    ->orWhereHas('book', fn (Builder $query) => $query
                        ->where('title', 'like', "%{$search}%")),
            ))
            ->latest('requested_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (BorrowingTransaction $transaction): array => $this->present($transaction));

        return Inertia::render('Admin/Borrowings/Index', [
            'transactions' => $transactions,
            'tab' => $tab,
            'filters' => ['search' => $search],
            'counts' => [
                'pending' => BorrowingTransaction::where('status', BorrowingStatus::Pending)->count(),
                'active' => BorrowingTransaction::active()->count(),
                'overdue' => BorrowingTransaction::overdue()->count(),
                'renewals' => BorrowingTransaction::whereNotNull('renewal_requested_at')->count(),
                'history' => BorrowingTransaction::whereIn('status', [
                    BorrowingStatus::Returned,
                    BorrowingStatus::Rejected,
                    BorrowingStatus::Cancelled,
                ])->count(),
            ],
        ]);
    }

    public function approve(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $this->borrowings->approve($transaction, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Borrowing request approved.',
        ]);
    }

    public function reject(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->borrowings->reject($transaction, $request->user(), $validated['reason'] ?? null);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Borrowing request rejected.',
        ]);
    }

    public function returnBook(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $this->borrowings->returnBook($transaction, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Book return processed.',
        ]);
    }

    public function approveRenewal(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $this->borrowings->approveRenewal($transaction, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Renewal approved.',
        ]);
    }

    public function rejectRenewal(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $this->borrowings->rejectRenewal($transaction, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Renewal declined.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(BorrowingTransaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'status' => $transaction->status->value,
            'status_label' => $transaction->status->label(),
            'requested_at' => $transaction->requested_at,
            'borrowed_at' => $transaction->borrowed_at,
            'due_date' => $transaction->due_date,
            'returned_at' => $transaction->returned_at,
            'rejection_reason' => $transaction->rejection_reason,
            'renewal_count' => $transaction->renewal_count,
            'renewal_requested' => $transaction->renewal_requested_at !== null,
            'is_overdue' => $transaction->isCurrentlyOverdue(),
            'days_late' => $transaction->daysLateCount(),
            'user' => $transaction->user,
            'book' => $transaction->book,
            'copy' => $transaction->copy,
            'fine' => $transaction->fine,
        ];
    }
}
