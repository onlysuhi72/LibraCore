<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LibraryNotification;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly AdminNotificationService $adminNotifications,
    ) {}

    public function create(User $borrower, Book $book): Reservation
    {
        if ($book->availableCopies()->count() > 0) {
            throw ValidationException::withMessages([
                'book' => 'Copies are available right now — place a borrowing request instead.',
            ]);
        }

        $existing = $borrower->reservations()
            ->where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Ready])
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'book' => 'You already have an active reservation for this book.',
            ]);
        }

        $reservation = Reservation::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => ReservationStatus::Pending,
            'requested_at' => now(),
        ]);

        $this->activity->log(
            $borrower,
            'reservation.created',
            "{$borrower->name} joined the reservation queue for \"{$book->title}\".",
            $reservation,
        );

        $this->adminNotifications->notifyAdmins(
            type: 'reservation.created',
            title: 'New reservation request',
            message: "{$borrower->name} joined the queue for \"{$book->title}\".",
            url: route('admin.reservations.index', ['status' => 'active']),
            meta: [
                'reservation_id' => $reservation->id,
                'book_id' => $book->id,
                'borrower_id' => $borrower->id,
            ],
        );

        return $reservation;
    }

    public function cancel(Reservation $reservation, User $user): Reservation
    {
        if ($reservation->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if (! $reservation->status->isActive()) {
            throw ValidationException::withMessages([
                'reservation' => 'This reservation can no longer be cancelled.',
            ]);
        }

        $reservation->update(['status' => ReservationStatus::Cancelled]);

        $this->activity->log(
            $user,
            'reservation.cancelled',
            "Cancelled reservation for \"{$reservation->book->title}\".",
            $reservation,
        );

        if ($reservation->book->availableCopies()->count() > 0) {
            $this->notifyNextAvailable($reservation->book);
        }

        return $reservation->refresh();
    }

    public function approve(Reservation $reservation, User $admin): Reservation
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            throw ValidationException::withMessages([
                'reservation' => 'Only queued reservations can be marked ready.',
            ]);
        }

        $reservation->update([
            'status' => ReservationStatus::Ready,
            'ready_at' => now(),
            'notified_at' => now(),
            'expires_at' => now()->addDays(3),
        ]);

        $this->activity->log(
            $admin,
            'reservation.ready',
            "Marked \"{$reservation->book->title}\" reservation ready for {$reservation->user->name}.",
            $reservation,
        );

        $this->notifyReady($reservation);

        return $reservation->refresh();
    }

    public function reject(Reservation $reservation, User $admin): Reservation
    {
        if (! $reservation->status->isActive()) {
            throw ValidationException::withMessages([
                'reservation' => 'Only active reservations can be rejected.',
            ]);
        }

        $reservation->update(['status' => ReservationStatus::Rejected]);

        $this->activity->log(
            $admin,
            'reservation.rejected',
            "Rejected reservation for \"{$reservation->book->title}\" by {$reservation->user->name}.",
            $reservation,
        );

        $reservation->user->notify(new LibraryNotification(
            type: 'reservation.rejected',
            title: 'Reservation declined',
            message: "Your reservation for \"{$reservation->book->title}\" was declined.",
            url: '/my-reservations',
            meta: ['reservation_id' => $reservation->id],
        ));

        return $reservation->refresh();
    }

    public function fulfillFor(User $user, Book $book): void
    {
        Reservation::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Ready])
            ->update(['status' => ReservationStatus::Fulfilled]);
    }

    public function notifyNextAvailable(Book $book): ?Reservation
    {
        $hasReady = Reservation::query()
            ->where('book_id', $book->id)
            ->where('status', ReservationStatus::Ready)
            ->exists();

        if ($hasReady) {
            return null;
        }

        $next = Reservation::query()
            ->where('book_id', $book->id)
            ->where('status', ReservationStatus::Pending)
            ->orderBy('requested_at')
            ->first();

        if ($next === null) {
            return null;
        }

        $next->update([
            'status' => ReservationStatus::Ready,
            'ready_at' => now(),
            'notified_at' => now(),
            'expires_at' => now()->addDays(3),
        ]);

        $this->notifyReady($next);

        $this->activity->log(
            null,
            'reservation.ready',
            "\"{$book->title}\" is available for {$next->user->name}'s reservation.",
            $next,
        );

        return $next;
    }

    public function expireStale(): int
    {
        return Reservation::query()
            ->where('status', ReservationStatus::Ready)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => ReservationStatus::Expired]);
    }

    private function notifyReady(Reservation $reservation): void
    {
        $reservation->user->notify(new LibraryNotification(
            type: 'reservation.ready',
            title: 'Reserved book available',
            message: "\"{$reservation->book->title}\" is ready for pickup. Please collect it before {$reservation->expires_at?->format('M j, Y')}.",
            url: '/my-reservations',
            meta: ['reservation_id' => $reservation->id],
        ));
    }
}
