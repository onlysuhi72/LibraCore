<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BorrowerUpdateRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BorrowerController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');

        $borrowers = User::query()
            ->where('role', 'borrower')
            ->withCount([
                'borrowings as active_loans_count' => fn (Builder $query) => $query->whereIn('status', [
                    BorrowingStatus::Approved,
                    BorrowingStatus::Overdue,
                ]),
                'borrowings as total_loans_count',
            ])
            ->withSum([
                'fines as unpaid_total' => fn (Builder $query) => $query->where('status', 'unpaid'),
            ], 'amount')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('membership_code', 'like', "%{$search}%"),
            ))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Borrowers/Index', [
            'borrowers' => $borrowers,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'counts' => [
                'total' => User::where('role', 'borrower')->count(),
                'active' => User::where('role', 'borrower')->where('is_active', true)->count(),
                'inactive' => User::where('role', 'borrower')->where('is_active', false)->count(),
            ],
        ]);
    }

    public function show(Request $request, User $borrower): Response
    {
        abort_unless($borrower->isBorrower(), 404);

        $tab = (string) $request->input('tab', 'active');

        $historyQuery = $borrower->borrowings()->with(['book:id,title,author', 'copy:id,copy_code']);

        $historyQuery = match ($tab) {
            'active' => $historyQuery->active(),
            'overdue' => $historyQuery->overdue(),
            default => $historyQuery->whereIn('status', [
                BorrowingStatus::Returned,
                BorrowingStatus::Rejected,
                BorrowingStatus::Cancelled,
            ]),
        };

        return Inertia::render('Admin/Borrowers/Show', [
            'borrower' => $borrower,
            'tab' => $tab,
            'stats' => [
                'active_loans' => $borrower->borrowings()->active()->count(),
                'overdue' => $borrower->borrowings()->overdue()->count(),
                'total_loans' => $borrower->borrowings()->count(),
                'unpaid_fines' => $borrower->unpaidFinesTotal(),
            ],
            'history' => $historyQuery->latest('requested_at')->paginate(8)->withQueryString(),
            'fines' => $borrower->fines()->with('transaction.book:id,title')->latest('assessed_at')->get(),
            'reservations' => $borrower->reservations()->with('book:id,title')->latest('requested_at')->get(),
        ]);
    }

    public function update(BorrowerUpdateRequest $request, User $borrower): RedirectResponse
    {
        abort_unless($borrower->isBorrower(), 404);

        $borrower->update($request->validated());

        $this->activity->log(
            $request->user(),
            'borrower.updated',
            "Updated borrower account for {$borrower->name}.",
            $borrower,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$borrower->name}'s details were updated.",
        ]);
    }

    public function toggle(Request $request, User $borrower): RedirectResponse
    {
        abort_unless($borrower->isBorrower(), 404);

        $borrower->update(['is_active' => ! $borrower->is_active]);

        $action = $borrower->is_active ? 'borrower.activated' : 'borrower.deactivated';

        $this->activity->log(
            $request->user(),
            $action,
            ($borrower->is_active ? 'Activated' : 'Deactivated')." borrower account for {$borrower->name}.",
            $borrower,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$borrower->name}'s account was ".($borrower->is_active ? 'activated' : 'deactivated').'.',
        ]);
    }
}
