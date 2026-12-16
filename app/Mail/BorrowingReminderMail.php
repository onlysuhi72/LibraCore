<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BorrowingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $borrowerName,
        public string $bookTitle,
        public CarbonInterface $dueDate,
        public string $borrowingsUrl,
        public bool $isOverdue,
        public int $daysOverdue = 0,
        public int $gracePeriodDays = 0,
        public float $finePerDay = 0,
        public float $estimatedFine = 0,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->isOverdue
                ? "Overdue book reminder: {$this->bookTitle}"
                : "Your book is due in 2 days: {$this->bookTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.borrowing-reminder',
            with: [
                'borrowerName' => $this->borrowerName,
                'bookTitle' => $this->bookTitle,
                'dueDate' => $this->dueDate,
                'borrowingsUrl' => $this->borrowingsUrl,
                'isOverdue' => $this->isOverdue,
                'daysOverdue' => $this->daysOverdue,
                'gracePeriodDays' => $this->gracePeriodDays,
                'finePerDay' => $this->finePerDay,
                'estimatedFine' => $this->estimatedFine,
            ],
        );
    }
}
