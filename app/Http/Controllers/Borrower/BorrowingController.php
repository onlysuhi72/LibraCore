<?php

namespace App\Http\Controllers\Borrower;

use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BorrowingTransaction;
use App\Services\BorrowingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowingController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowings) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tab = (string) $request->input('tab', 'active');

        $query = $user->borrowings()->with(['book:id,title,author,cover_image', 'book.category:id,name', 'copy:id,copy_code,shelf_location', 'fine']);

        $query = match ($tab) {
            'pending' => $query->where('status', BorrowingStatus::Pending),
            'history' => $query->whereIn('status', [BorrowingStatus::Returned, BorrowingStatus::Rejected, BorrowingStatus::Cancelled]),
            default => $query->active(),
        };

        $borrowings = $query->latest('requested_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (BorrowingTransaction $transaction): array => $this->present($transaction));

        return Inertia::render('Borrower/Borrowings/Index', [
            'borrowings' => $borrowings,
            'tab' => $tab,
            'counts' => [
                'active' => $user->borrowings()->active()->count(),
                'pending' => $user->borrowings()->where('status', BorrowingStatus::Pending)->count(),
                'history' => $user->borrowings()->whereIn('status', [
                    BorrowingStatus::Returned,
                    BorrowingStatus::Rejected,
                    BorrowingStatus::Cancelled,
                ])->count(),
            ],
        ]);
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $this->borrowings->request($request->user(), $book);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Your request for \"{$book->title}\" has been submitted.",
        ]);
    }

    public function cancel(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $this->borrowings->cancel($transaction, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Borrowing request cancelled.',
        ]);
    }

    public function renew(Request $request, BorrowingTransaction $transaction): RedirectResponse
    {
        $this->borrowings->requestRenewal($transaction, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Renewal request submitted for approval.',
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
            'can_renew' => $transaction->status->isActive() && $transaction->renewal_requested_at === null,
            'book' => $transaction->book,
            'copy' => $transaction->copy,
            'fine' => $transaction->fine,
        ];
    }
}
