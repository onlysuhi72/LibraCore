<?php

namespace App\Http\Controllers\Borrower;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): Response
    {
        $reservations = $request->user()->reservations()
            ->with('book:id,title,author,cover_image,isbn')
            ->latest('requested_at')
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
                'book' => $reservation->book,
            ]);

        return Inertia::render('Borrower/Reservations/Index', [
            'reservations' => $reservations,
        ]);
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $this->reservations->create($request->user(), $book);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "You joined the reservation queue for \"{$book->title}\".",
        ]);
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->reservations->cancel($reservation, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Reservation cancelled.',
        ]);
    }
}
