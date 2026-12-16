<?php

namespace App\Services;

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Mail\BorrowingReminderMail;
use App\Models\Book;
use App\Models\BorrowingTransaction;
use App\Models\LibrarySetting;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LibraryNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class BorrowingService
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly FineService $fines,
        private readonly ReservationService $reservations,
        private readonly AdminNotificationService $adminNotifications,
    ) {}

    public function request(User $borrower, Book $book): BorrowingTransaction
    {
        $settings = LibrarySetting::current();

        if (! $borrower->is_active) {
            throw ValidationException::withMessages([
                'book' => 'Your account is not active. Please contact the library.',
            ]);
        }

        if ($borrower->borrowings()->overdue()->exists()) {
            throw ValidationException::withMessages([
                'book' => 'You have overdue books. Please return them before borrowing another book.',
            ]);
        }

        if ($borrower->activeBorrowingsCount() >= $settings->borrowing_limit) {
            throw ValidationException::withMessages([
                'book' => "You have reached the borrowing limit of {$settings->borrowing_limit} books.",
            ]);
        }

        if ($borrower->unpaidFinesTotal() > 0) {
            throw ValidationException::withMessages([
                'book' => 'Please settle your outstanding fines before borrowing.',
            ]);
        }

        $hasPending = $borrower->borrowings()
            ->where('book_id', $book->id)
            ->where('status', BorrowingStatus::Pending)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'book' => 'You already have a pending request for this book.',
            ]);
        }

        $available = $book->availableCopies()->count();

        if ($available === 0) {
            throw ValidationException::withMessages([
                'book' => 'No copies are currently available. You can reserve this book instead.',
            ]);
        }

        $transaction = BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $book->id,
            'status' => BorrowingStatus::Pending,
            'requested_at' => now(),
        ]);

        $this->activity->log(
            $borrower,
            'borrowing.requested',
            "{$borrower->name} requested \"{$book->title}\".",
            $transaction,
        );

        $this->adminNotifications->notifyAdmins(
            type: 'borrowing.requested',
            title: 'New borrowing request',
            message: "{$borrower->name} requested \"{$book->title}\".",
            url: route('admin.borrowings.index', ['tab' => 'pending']),
            meta: [
                'borrowing_id' => $transaction->id,
                'book_id' => $book->id,
                'borrower_id' => $borrower->id,
            ],
        );

        return $transaction;
    }

    public function approve(BorrowingTransaction $transaction, User $admin): BorrowingTransaction
    {
        if ($transaction->status !== BorrowingStatus::Pending) {
            throw ValidationException::withMessages([
                'transaction' => 'Only pending requests can be approved.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $admin): BorrowingTransaction {
            $copy = $transaction->book->copies()
                ->where('status', BookCopyStatus::Available)
                ->lockForUpdate()
                ->first();

            if ($copy === null) {
                throw ValidationException::withMessages([
                    'transaction' => 'No available copies remain for this book.',
                ]);
            }

            $settings = LibrarySetting::current();
            $borrowedOn = today();

            $copy->update(['status' => BookCopyStatus::Borrowed]);

            $transaction->update([
                'book_copy_id' => $copy->id,
                'status' => BorrowingStatus::Approved,
                'approved_at' => now(),
                'borrowed_at' => $borrowedOn,
                'due_date' => $borrowedOn->copy()->addDays($settings->borrowing_period_days),
            ]);

            $this->reservations->fulfillFor($transaction->user, $transaction->book);

            $this->activity->log(
                $admin,
                'borrowing.approved',
                "Approved borrowing of \"{$transaction->book->title}\" for {$transaction->user->name}.",
                $transaction,
            );

            $transaction->user->notify(new LibraryNotification(
                type: 'borrowing.approved',
                title: 'Borrowing approved',
                message: "Your request for \"{$transaction->book->title}\" was approved. Due {$transaction->due_date->format('M j, Y')}.",
                url: '/my-borrowings',
                meta: ['transaction_id' => $transaction->id],
            ));

            return $transaction->refresh();
        });
    }

    public function pickupReservation(Reservation $reservation, User $admin): BorrowingTransaction
    {
        return DB::transaction(function () use ($reservation, $admin): BorrowingTransaction {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            if ($reservation->status !== ReservationStatus::Ready) {
                throw ValidationException::withMessages([
                    'reservation' => 'Only ready reservations can be picked up.',
                ]);
            }

            $transaction = $reservation->user->borrowings()
                ->where('book_id', $reservation->book_id)
                ->where('status', BorrowingStatus::Pending)
                ->first();

            if ($transaction === null) {
                $transaction = $this->request($reservation->user, $reservation->book);
            }

            return $this->approve($transaction, $admin);
        });
    }

    public function reject(BorrowingTransaction $transaction, User $admin, ?string $reason = null): BorrowingTransaction
    {
        if ($transaction->status !== BorrowingStatus::Pending) {
            throw ValidationException::withMessages([
                'transaction' => 'Only pending requests can be rejected.',
            ]);
        }

        $transaction->update([
            'status' => BorrowingStatus::Rejected,
            'rejection_reason' => $reason ?: 'Request declined by the library.',
        ]);

        $this->activity->log(
            $admin,
            'borrowing.rejected',
            "Rejected borrowing request for \"{$transaction->book->title}\" by {$transaction->user->name}.",
            $transaction,
        );

        $transaction->user->notify(new LibraryNotification(
            type: 'borrowing.rejected',
            title: 'Borrowing request declined',
            message: "Your request for \"{$transaction->book->title}\" was declined.",
            url: '/my-borrowings',
            meta: ['transaction_id' => $transaction->id],
        ));

        return $transaction->refresh();
    }

    public function returnBook(BorrowingTransaction $transaction, User $admin): BorrowingTransaction
    {
        if (! $transaction->status->isActive()) {
            throw ValidationException::withMessages([
                'transaction' => 'Only borrowed books can be returned.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $admin): BorrowingTransaction {
            $transaction->update([
                'status' => BorrowingStatus::Returned,
                'returned_at' => now(),
            ]);

            $transaction->copy?->update(['status' => BookCopyStatus::Available]);

            $fine = $this->fines->assessForReturn($transaction->refresh());

            $this->activity->log(
                $admin,
                'borrowing.returned',
                "Processed return of \"{$transaction->book->title}\" from {$transaction->user->name}.",
                $transaction,
            );

            $message = "We received your return of \"{$transaction->book->title}\".";

            $hasReview = $transaction->user->bookReviews()
                ->where('book_id', $transaction->book_id)
                ->exists();
            $hasOpenLoan = $transaction->user->borrowings()
                ->where('book_id', $transaction->book_id)
                ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Approved, BorrowingStatus::Overdue])
                ->exists();
            $canReview = ! $hasReview && ! $hasOpenLoan;

            if ($canReview) {
                $message .= ' Please rate and review this book.';
            }

            if ($fine !== null) {
                $message .= " A fine of ₱{$fine->amount} was assessed for {$fine->days_late} overdue day(s).";
            }

            $transaction->user->notify(new LibraryNotification(
                type: 'borrowing.returned',
                title: 'Book returned',
                message: $message,
                url: $canReview ? route('catalog.show', $transaction->book_id) : route('fines.index'),
                meta: ['transaction_id' => $transaction->id, 'fine_id' => $fine?->id],
            ));

            $this->reservations->notifyNextAvailable($transaction->book);

            return $transaction->refresh();
        });
    }

    public function cancel(BorrowingTransaction $transaction, User $user): BorrowingTransaction
    {
        if ($transaction->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        if ($transaction->status !== BorrowingStatus::Pending) {
            throw ValidationException::withMessages([
                'transaction' => 'Only pending requests can be cancelled.',
            ]);
        }

        $transaction->update(['status' => BorrowingStatus::Cancelled]);

        $this->activity->log(
            $user,
            'borrowing.cancelled',
            "Cancelled borrowing request for \"{$transaction->book->title}\".",
            $transaction,
        );

        return $transaction->refresh();
    }

    public function requestRenewal(BorrowingTransaction $transaction, User $user): BorrowingTransaction
    {
        if ($transaction->user_id !== $user->id) {
            abort(403);
        }

        if (! $transaction->status->isActive()) {
            throw ValidationException::withMessages([
                'transaction' => 'Only active borrowings can be renewed.',
            ]);
        }

        if ($transaction->renewal_requested_at !== null) {
            throw ValidationException::withMessages([
                'transaction' => 'A renewal request is already pending.',
            ]);
        }

        if ($transaction->renewal_count >= LibrarySetting::current()->max_renewals) {
            throw ValidationException::withMessages([
                'transaction' => 'This borrowing has reached its renewal limit.',
            ]);
        }

        $transaction->update(['renewal_requested_at' => now()]);

        $this->activity->log(
            $user,
            'borrowing.renewal_requested',
            "{$user->name} requested a renewal for \"{$transaction->book->title}\".",
            $transaction,
        );

        $this->adminNotifications->notifyAdmins(
            type: 'borrowing.renewal_requested',
            title: 'New renewal request',
            message: "{$user->name} requested a renewal for \"{$transaction->book->title}\".",
            url: route('admin.borrowings.index', ['tab' => 'renewals']),
            meta: [
                'borrowing_id' => $transaction->id,
                'book_id' => $transaction->book_id,
                'borrower_id' => $user->id,
            ],
        );

        return $transaction->refresh();
    }

    public function approveRenewal(BorrowingTransaction $transaction, User $admin): BorrowingTransaction
    {
        if ($transaction->renewal_requested_at === null || $transaction->due_date === null) {
            throw ValidationException::withMessages([
                'transaction' => 'There is no renewal request to approve.',
            ]);
        }

        $settings = LibrarySetting::current();
        $newDueDate = $transaction->due_date->copy()->addDays($settings->borrowing_period_days);

        $transaction->update([
            'due_date' => $newDueDate,
            'renewal_count' => $transaction->renewal_count + 1,
            'renewal_requested_at' => null,
            'status' => BorrowingStatus::Approved,
            'due_reminder_sent_at' => null,
            'overdue_reminder_sent_at' => null,
        ]);

        $this->activity->log(
            $admin,
            'borrowing.renewed',
            "Approved renewal of \"{$transaction->book->title}\" for {$transaction->user->name}.",
            $transaction,
        );

        $transaction->user->notify(new LibraryNotification(
            type: 'borrowing.renewed',
            title: 'Renewal approved',
            message: "Your borrowing of \"{$transaction->book->title}\" was extended to {$newDueDate->format('M j, Y')}.",
            url: '/my-borrowings',
            meta: ['transaction_id' => $transaction->id],
        ));

        return $transaction->refresh();
    }

    public function rejectRenewal(BorrowingTransaction $transaction, User $admin): BorrowingTransaction
    {
        if ($transaction->renewal_requested_at === null) {
            throw ValidationException::withMessages([
                'transaction' => 'There is no renewal request to decline.',
            ]);
        }

        $transaction->update(['renewal_requested_at' => null]);

        $this->activity->log(
            $admin,
            'borrowing.renewal_rejected',
            "Declined renewal of \"{$transaction->book->title}\" for {$transaction->user->name}.",
            $transaction,
        );

        $transaction->user->notify(new LibraryNotification(
            type: 'borrowing.renewal_rejected',
            title: 'Renewal declined',
            message: "Your renewal request for \"{$transaction->book->title}\" was declined.",
            url: '/my-borrowings',
            meta: ['transaction_id' => $transaction->id],
        ));

        return $transaction->refresh();
    }

    public function markOverdue(): int
    {
        $loans = BorrowingTransaction::query()
            ->with(['user', 'book'])
            ->where('status', BorrowingStatus::Approved)
            ->whereNull('returned_at')
            ->whereDate('due_date', '<', today())
            ->get();

        $count = 0;

        foreach ($loans as $loan) {
            $wasMarkedOverdue = DB::transaction(function () use ($loan): bool {
                $lockedLoan = BorrowingTransaction::query()
                    ->with(['user', 'book'])
                    ->lockForUpdate()
                    ->find($loan->id);

                if ($lockedLoan === null
                    || $lockedLoan->status !== BorrowingStatus::Approved
                    || $lockedLoan->returned_at !== null
                    || $lockedLoan->due_date === null
                    || ! $lockedLoan->due_date->isBefore(today())) {
                    return false;
                }

                $settings = LibrarySetting::current();
                $daysOverdue = (int) $lockedLoan->due_date->diffInDays(today());
                $estimatedFine = max(0, $daysOverdue - $settings->grace_period_days)
                    * (float) $settings->fine_per_day;

                Mail::mailer('smtp')
                    ->to($lockedLoan->user->email)
                    ->send(new BorrowingReminderMail(
                        borrowerName: $lockedLoan->user->name,
                        bookTitle: $lockedLoan->book->title,
                        dueDate: $lockedLoan->due_date,
                        borrowingsUrl: route('borrowings.index'),
                        isOverdue: true,
                        daysOverdue: $daysOverdue,
                        gracePeriodDays: $settings->grace_period_days,
                        finePerDay: (float) $settings->fine_per_day,
                        estimatedFine: $estimatedFine,
                    ));

                $lockedLoan->update([
                    'status' => BorrowingStatus::Overdue,
                    'overdue_reminder_sent_at' => now(),
                ]);

                $this->activity->log(
                    null,
                    'borrowing.overdue',
                    "\"{$lockedLoan->book->title}\" borrowed by {$lockedLoan->user->name} is now overdue.",
                    $lockedLoan,
                );

                $lockedLoan->user->notify(new LibraryNotification(
                    type: 'borrowing.overdue',
                    title: 'Book overdue',
                    message: "Your loan of \"{$lockedLoan->book->title}\" is overdue. Please return it as soon as possible to avoid additional fines.",
                    url: '/my-borrowings',
                    meta: ['transaction_id' => $lockedLoan->id],
                ));

                return true;
            });

            if ($wasMarkedOverdue) {
                $count++;
            }
        }

        return $count;
    }

    public function sendDueReminders(): int
    {
        $loansDueInTwoDays = BorrowingTransaction::query()
            ->with(['user', 'book'])
            ->active()
            ->whereNull('returned_at')
            ->whereNull('due_reminder_sent_at')
            ->whereDate('due_date', today()->addDays(2))
            ->get();

        $emailCount = 0;

        foreach ($loansDueInTwoDays as $loan) {
            $wasSent = DB::transaction(function () use ($loan): bool {
                $lockedLoan = BorrowingTransaction::query()
                    ->with(['user', 'book'])
                    ->lockForUpdate()
                    ->find($loan->id);

                if ($lockedLoan === null
                    || ! $lockedLoan->status->isActive()
                    || $lockedLoan->returned_at !== null
                    || $lockedLoan->due_date === null
                    || ! $lockedLoan->due_date->isSameDay(today()->addDays(2))
                    || $lockedLoan->due_reminder_sent_at !== null) {
                    return false;
                }

                Mail::mailer('smtp')
                    ->to($lockedLoan->user->email)
                    ->send(new BorrowingReminderMail(
                        borrowerName: $lockedLoan->user->name,
                        bookTitle: $lockedLoan->book->title,
                        dueDate: $lockedLoan->due_date,
                        borrowingsUrl: route('borrowings.index'),
                        isOverdue: false,
                    ));

                $lockedLoan->update(['due_reminder_sent_at' => now()]);

                return true;
            });

            if ($wasSent) {
                $emailCount++;
            }
        }

        $loansDueTomorrow = BorrowingTransaction::query()
            ->with(['user', 'book'])
            ->active()
            ->whereNull('returned_at')
            ->whereDate('due_date', today()->addDay())
            ->get();

        foreach ($loansDueTomorrow as $loan) {
            $loan->user->notify(new LibraryNotification(
                type: 'borrowing.due',
                title: 'Book due tomorrow',
                message: "Reminder: \"{$loan->book->title}\" is due on {$loan->due_date->format('M j, Y')}. Renew it or return it to avoid fines.",
                url: '/my-borrowings',
                meta: ['transaction_id' => $loan->id],
            ));
        }

        return $emailCount;
    }
}
