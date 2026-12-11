<?php

namespace Database\Factories;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'copy_code' => 'CP-'.strtoupper(fake()->unique()->bothify('??####')),
            'shelf_location' => strtoupper(fake()->bothify('A-##')),
            'condition' => BookCondition::Good,
            'status' => BookCopyStatus::Available,
            'notes' => null,
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookCopyStatus::Borrowed,
        ]);
    }
}
