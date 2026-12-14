<?php

namespace App\Http\Controllers;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\Reservation;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        $totalCopies = BookCopy::count();
        $availableCopies = BookCopy::where('status', BookCopyStatus::Available)->count();

        return Inertia::render('Welcome', [
            'overview' => [
                'booksOnLoan' => BookCopy::where('status', BookCopyStatus::Borrowed)->count(),
                'pendingRequests' => BorrowingTransaction::where('status', BorrowingStatus::Pending)->count(),
                'availableCopies' => $availableCopies,
                'reservations' => Reservation::where('status', ReservationStatus::Pending)->count(),
                'availabilityPercentage' => $totalCopies === 0
                    ? 0
                    : (int) round($availableCopies / $totalCopies * 100),
            ],
        ]);
    }
}
