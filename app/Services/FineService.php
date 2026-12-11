<?php

namespace App\Services;

use App\Enums\FineStatus;
use App\Models\BorrowingTransaction;
use App\Models\Fine;
use App\Models\LibrarySetting;
use Illuminate\Support\Carbon;

class FineService
{
    public function assessForReturn(BorrowingTransaction $transaction): ?Fine
    {
        if ($transaction->due_date === null || $transaction->returned_at === null) {
            return null;
        }

        $returnedOn = Carbon::parse($transaction->returned_at)->startOfDay();
        $daysLate = (int) $transaction->due_date->diffInDays($returnedOn, false);

        if ($daysLate <= 0) {
            return null;
        }

        $settings = LibrarySetting::current();
        $chargeableDays = max(0, $daysLate - $settings->grace_period_days);

        if ($chargeableDays === 0) {
            return null;
        }

        if ($transaction->fine()->exists()) {
            return $transaction->fine;
        }

        return Fine::create([
            'user_id' => $transaction->user_id,
            'borrowing_transaction_id' => $transaction->id,
            'amount' => $chargeableDays * (float) $settings->fine_per_day,
            'days_late' => $daysLate,
            'status' => FineStatus::Unpaid,
            'assessed_at' => now(),
        ]);
    }

    public function markPaid(Fine $fine): Fine
    {
        $fine->update([
            'status' => FineStatus::Paid,
            'paid_at' => now(),
        ]);

        return $fine;
    }

    public function waive(Fine $fine): Fine
    {
        $fine->update([
            'status' => FineStatus::Waived,
            'paid_at' => null,
        ]);

        return $fine;
    }
}
