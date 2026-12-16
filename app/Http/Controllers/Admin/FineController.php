<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FineStatus;
use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\ActivityLogger;
use App\Services\FineService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FineController extends Controller
{
    public function __construct(
        private readonly FineService $fines,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->input('status', 'unpaid');
        $search = trim((string) $request->input('search'));

        $fines = Fine::query()
            ->with([
                'user:id,name,membership_code,email',
                'transaction.book:id,title',
            ])
            ->when($status === 'unpaid', fn (Builder $query) => $query->where('status', FineStatus::Unpaid))
            ->when($status === 'paid', fn (Builder $query) => $query->where('status', FineStatus::Paid))
            ->when($status === 'waived', fn (Builder $query) => $query->where('status', FineStatus::Waived))
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'user',
                fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('membership_code', 'like', "%{$search}%"),
            ))
            ->latest('assessed_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Fines/Index', [
            'fines' => $fines,
            'status' => $status,
            'filters' => ['search' => $search],
            'summary' => [
                'unpaid_total' => (float) Fine::where('status', FineStatus::Unpaid)->sum('amount'),
                'paid_total' => (float) Fine::where('status', FineStatus::Paid)->sum('amount'),
                'unpaid_count' => Fine::where('status', FineStatus::Unpaid)->count(),
            ],
        ]);
    }

    public function receipt(Fine $fine): Response
    {
        abort_unless($fine->status === FineStatus::Paid, 404);

        $fine->load('transaction.book:id,title');
        $borrower = $fine->user()->firstOrFail(['id', 'name', 'email', 'membership_code']);

        return Inertia::render('Borrower/Fines/Receipt', [
            'fine' => [
                'id' => $fine->id,
                'amount' => $fine->amount,
                'days_late' => $fine->days_late,
                'paid_at' => $fine->paid_at,
                'book_title' => $fine->transaction?->book?->title,
            ],
            'borrower' => $borrower->only(['name', 'email', 'membership_code']),
            'backUrl' => route('admin.fines.index'),
        ]);
    }

    public function pay(Request $request, Fine $fine): RedirectResponse
    {
        if ($fine->status !== FineStatus::Unpaid) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'Only unpaid fines can be recorded as paid.',
            ]);
        }

        $this->fines->markPaid($fine);

        $this->activity->log(
            $request->user(),
            'fine.paid',
            "Recorded fine payment of ₱{$fine->amount} for {$fine->user->name}.",
            $fine,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Payment of ₱{$fine->amount} recorded.",
        ]);
    }

    public function waive(Request $request, Fine $fine): RedirectResponse
    {
        if ($fine->status !== FineStatus::Unpaid) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'Only unpaid fines can be waived.',
            ]);
        }

        $this->fines->waive($fine);

        $this->activity->log(
            $request->user(),
            'fine.waived',
            "Waived fine of ₱{$fine->amount} for {$fine->user->name}.",
            $fine,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Fine waived.',
        ]);
    }
}
