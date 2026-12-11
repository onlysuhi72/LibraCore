<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $stats = [
            'total_books' => Book::count(),
            'total_copies' => BookCopy::count(),
            'available_copies' => BookCopy::where('status', BookCopyStatus::Available)->count(),
            'borrowed_copies' => BookCopy::where('status', BookCopyStatus::Borrowed)->count(),
            'total_borrowers' => User::where('role', 'borrower')->count(),
            'pending_requests' => BorrowingTransaction::where('status', BorrowingStatus::Pending)->count(),
            'overdue_books' => BorrowingTransaction::overdue()->count(),
            'active_loans' => BorrowingTransaction::active()->count(),
        ];

        $start = now()->startOfMonth()->subMonths(5);
        $transactions = BorrowingTransaction::query()
            ->where(fn ($query) => $query
                ->where('borrowed_at', '>=', $start)
                ->orWhere('returned_at', '>=', $start))
            ->get(['borrowed_at', 'returned_at']);

        $chart = collect(range(0, 5))->map(function (int $offset) use ($start, $transactions): array {
            $month = $start->copy()->addMonths($offset);

            return [
                'label' => $month->format('M'),
                'borrowed' => $transactions->filter(
                    fn (BorrowingTransaction $transaction): bool => $transaction->borrowed_at?->isSameMonth($month) ?? false,
                )->count(),
                'returned' => $transactions->filter(
                    fn (BorrowingTransaction $transaction): bool => $transaction->returned_at?->isSameMonth($month) ?? false,
                )->count(),
            ];
        })->values();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'chart' => $chart,
            'recentActivities' => Activity::with('user:id,name')
                ->latest()
                ->limit(8)
                ->get(),
            'pendingRequests' => BorrowingTransaction::with(['user:id,name', 'book:id,title'])
                ->where('status', BorrowingStatus::Pending)
                ->latest('requested_at')
                ->limit(5)
                ->get(),
            'overdueLoans' => BorrowingTransaction::with(['user:id,name', 'book:id,title'])
                ->overdue()
                ->orderBy('due_date')
                ->limit(5)
                ->get(),
        ]);
    }
}
