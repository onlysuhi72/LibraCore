<?php

namespace Database\Seeders;

use App\Enums\BorrowingStatus;
use App\Models\BookReview;
use App\Models\BorrowingTransaction;
use Illuminate\Database\Seeder;

class BookReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $returnedBorrowing = BorrowingTransaction::query()
            ->where('status', BorrowingStatus::Returned)
            ->first();

        if ($returnedBorrowing === null) {
            return;
        }

        BookReview::query()->firstOrCreate(
            [
                'book_id' => $returnedBorrowing->book_id,
                'user_id' => $returnedBorrowing->user_id,
            ],
            [
                'rating' => 5,
                'body' => 'A memorable read that I would happily recommend to other library members.',
            ],
        );
    }
}
