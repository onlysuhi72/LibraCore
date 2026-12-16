<?php

namespace App\Http\Controllers\Borrower;

use App\Enums\FineStatus;
use App\Http\Controllers\Controller;
use App\Models\Fine;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FineController extends Controller
{
    public function index(Request $request): Response
    {
        $fines = $request->user()->fines()
            ->with('transaction.book:id,title')
            ->latest('assessed_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Borrower/Fines/Index', [
            'fines' => $fines,
            'summary' => [
                'unpaid_total' => $request->user()->unpaidFinesTotal(),
                'paid_total' => (float) $request->user()->fines()->where('status', 'paid')->sum('amount'),
            ],
        ]);
    }

    public function receipt(Request $request, Fine $fine): Response
    {
        abort_unless(
            $request->user()->isBorrower()
                && $fine->user_id === $request->user()->id
                && $fine->status === FineStatus::Paid,
            404,
        );

        $fine->load('transaction.book:id,title');

        return Inertia::render('Borrower/Fines/Receipt', [
            'fine' => [
                'id' => $fine->id,
                'amount' => $fine->amount,
                'days_late' => $fine->days_late,
                'paid_at' => $fine->paid_at,
                'book_title' => $fine->transaction?->book?->title,
            ],
            'borrower' => $request->user()->only(['name', 'email', 'membership_code']),
            'backUrl' => route('fines.index'),
        ]);
    }
}
