<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\BorrowingService;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function __construct(
        private readonly BorrowingService $borrowings,
        private readonly ReservationService $reservations,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->input('status', 'active');

        $reservations = Reservation::query()
            ->with(['user:id,name,membership_code,email', 'book:id,title,author'])
            ->when($status === 'active', fn ($query) => $query->whereIn('status', [
                ReservationStatus::Pending,
                ReservationStatus::Ready,
            ]))
            ->when($status === 'history', fn ($query) => $query->whereIn('status', [
                ReservationStatus::Fulfilled,
                ReservationStatus::Cancelled,
                ReservationStatus::Rejected,
                ReservationStatus::Expired,
            ]))
            ->orderByRaw("CASE WHEN status = 'ready' THEN 0 ELSE 1 END")
            ->orderBy('requested_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Reservation $reservation): array => [
                'id' => $reservation->id,
                'status' => $reservation->status->value,
                'status_label' => $reservation->status->label(),
                'requested_at' => $reservation->requested_at,
                'ready_at' => $reservation->ready_at,
                'expires_at' => $reservation->expires_at,
                'position' => $reservation->queuePosition(),
                'user' => $reservation->user,
                'book' => $reservation->book,
            ]);

        return Inertia::render('Admin/Reservations/Index', [
            'reservations' => $reservations,
            'status' => $status,
            'counts' => [
                'pending' => Reservation::where('status', ReservationStatus::Pending)->count(),
                'ready' => Reservation::where('status', ReservationStatus::Ready)->count(),
                'history' => Reservation::whereIn('status', [
                    ReservationStatus::Fulfilled,
                    ReservationStatus::Cancelled,
                    ReservationStatus::Rejected,
                    ReservationStatus::Expired,
                ])->count(),
            ],
        ]);
    }

    public function approve(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->reservations->approve($reservation, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Reservation marked as ready for pickup.',
        ]);
    }

    public function pickup(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->borrowings->pickupReservation($reservation, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Reservation picked up and borrowing started.',
        ]);
    }

    public function reject(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->reservations->reject($reservation, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Reservation rejected.',
        ]);
    }
}
