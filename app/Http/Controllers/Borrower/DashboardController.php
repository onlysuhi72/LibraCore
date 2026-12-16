<?php

namespace App\Http\Controllers\Borrower;

use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\BorrowingTransaction;
use App\Models\Reservation;
use App\Services\BookRecommendationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, BookRecommendationService $recommendationService): Response
    {
        $user = $request->user();
        $recommendations = $recommendationService->forBorrower($user);

        $currentBorrowings = $user->borrowings()
            ->with('book:id,title,author,cover_image')
            ->active()
            ->orderBy('due_date')
            ->get()
            ->map(fn (BorrowingTransaction $transaction): array => $this->presentLoan($transaction));

        $pendingRequests = $user->borrowings()
            ->with('book:id,title,author,cover_image')
            ->where('status', BorrowingStatus::Pending)
            ->latest('requested_at')
            ->get();

        $upcomingDue = $currentBorrowings
            ->filter(fn (array $loan): bool => ! $loan['is_overdue'] && $loan['days_remaining'] <= 7)
            ->values();

        $overdue = $currentBorrowings
            ->filter(fn (array $loan): bool => $loan['is_overdue'])
            ->values();

        return Inertia::render('Borrower/Dashboard', [
            'stats' => [
                'current_loans' => $currentBorrowings->count(),
                'pending_requests' => $pendingRequests->count(),
                'overdue' => $overdue->count(),
                'outstanding_fines' => $user->unpaidFinesTotal(),
                'reservations' => $user->reservations()
                    ->whereIn('status', ['pending', 'ready'])
                    ->count(),
            ],
            'currentBorrowings' => $currentBorrowings->take(5)->values(),
            'pendingRequests' => $pendingRequests->take(5)->values(),
            'upcomingDue' => $upcomingDue->take(5)->values(),
            'overdue' => $overdue->take(5)->values(),
            'fines' => $user->fines()
                ->with('transaction.book:id,title')
                ->latest('assessed_at')
                ->limit(5)
                ->get(),
            'reservations' => $user->reservations()
                ->with('book:id,title,author,cover_image')
                ->whereIn('status', ['pending', 'ready'])
                ->latest('requested_at')
                ->get()
                ->map(fn (Reservation $reservation): array => [
                    'id' => $reservation->id,
                    'status' => $reservation->status->value,
                    'status_label' => $reservation->status->label(),
                    'position' => $reservation->queuePosition(),
                    'expires_at' => $reservation->expires_at,
                    'book' => $reservation->book,
                ]),
            'recentActivities' => Activity::with('user:id,name')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(6)
                ->get(),
            'recommendations' => $recommendations['books'],
            'recommendationsArePopular' => ! $recommendations['is_personalized'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentLoan(BorrowingTransaction $transaction): array
    {
        $isOverdue = $transaction->isCurrentlyOverdue();

        return [
            'id' => $transaction->id,
            'status' => $transaction->status->value,
            'status_label' => $transaction->status->label(),
            'borrowed_at' => $transaction->borrowed_at,
            'due_date' => $transaction->due_date,
            'is_overdue' => $isOverdue,
            'days_late' => $transaction->daysLateCount(),
            'days_remaining' => $transaction->due_date
                ? (int) today()->diffInDays($transaction->due_date, false)
                : 0,
            'renewal_count' => $transaction->renewal_count,
            'renewal_requested' => $transaction->renewal_requested_at !== null,
            'book' => $transaction->book,
        ];
    }
}
