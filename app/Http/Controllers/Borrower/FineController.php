<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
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
}
