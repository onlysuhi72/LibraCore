<?php

namespace Database\Factories;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BorrowingTransaction>
 */
class BorrowingTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'book_copy_id' => null,
            'status' => BorrowingStatus::Pending,
            'requested_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(function (array $attributes): array {
            $copy = BookCopy::factory()->borrowed()->create();

            return [
                'book_id' => $copy->book_id,
                'book_copy_id' => $copy->id,
                'status' => BorrowingStatus::Approved,
                'approved_at' => now(),
                'borrowed_at' => today(),
                'due_date' => today()->addDays(14),
            ];
        });
    }

    public function overdue(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'status' => BorrowingStatus::Overdue,
            'borrowed_at' => today()->subDays(20),
            'due_date' => today()->subDays(6),
        ]);
    }
}
