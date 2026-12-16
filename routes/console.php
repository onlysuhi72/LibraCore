<?php

use App\Services\BorrowingService;
use App\Services\ReservationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('library:mark-overdue', function (BorrowingService $borrowings): void {
    $count = $borrowings->markOverdue();
    $this->info("Marked {$count} borrowing(s) as overdue.");
})->purpose('Flag active loans past their due date as overdue');

Artisan::command('library:send-due-reminders', function (BorrowingService $borrowings): void {
    $count = $borrowings->sendDueReminders();
    $this->info("Sent {$count} due reminder(s).");
})->purpose('Email borrowers two days before due and notify them the day before');

Artisan::command('library:expire-reservations', function (ReservationService $reservations): void {
    $count = $reservations->expireStale();
    $this->info("Expired {$count} reservation(s).");
})->purpose('Expire reservations that were not collected in time');

Schedule::command('library:mark-overdue')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('library:send-due-reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('library:expire-reservations')->dailyAt('00:10');
