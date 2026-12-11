<?php

namespace Database\Seeders;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Enums\BorrowingStatus;
use App\Enums\FineStatus;
use App\Enums\ReservationStatus;
use App\Models\Activity;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingTransaction;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        LibrarySetting::current();

        $admin = User::factory()->admin()->create([
            'name' => 'LibraCore Admin',
            'email' => 'admin@libracore.test',
            'role' => 'admin',
        ]);

        $borrowers = collect([
            ['name' => 'Maria Santos', 'email' => 'maria@libracore.test'],
            ['name' => 'Juan Dela Cruz', 'email' => 'juan@libracore.test'],
            ['name' => 'Ana Reyes', 'email' => 'ana@libracore.test'],
            ['name' => 'Carlos Mendoza', 'email' => 'carlos@libracore.test'],
            ['name' => 'Liza Fernandez', 'email' => 'liza@libracore.test'],
        ])->map(fn (array $attributes): User => User::factory()->create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'phone' => '0917'.random_int(1000000, 9999999),
            'address' => 'Quezon City, Metro Manila',
        ]));

        $categories = collect([
            'Fiction', 'Science', 'History', 'Technology',
            'Business', 'Children', 'Biography', 'Mystery',
        ])->mapWithKeys(fn (string $name): array => [
            $name => Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => "Books in the {$name} collection.",
            ]),
        ]);

        $books = collect([
            ['The Midnight Library', 'Matt Haig', 'Fiction', 2020],
            ['Klara and the Sun', 'Kazuo Ishiguro', 'Fiction', 2021],
            ['Project Hail Mary', 'Andy Weir', 'Fiction', 2021],
            ['Sapiens', 'Yuval Noah Harari', 'History', 2011],
            ['Thinking, Fast and Slow', 'Daniel Kahneman', 'Science', 2011],
            ['Clean Code', 'Robert C. Martin', 'Technology', 2008],
            ['The Pragmatic Programmer', 'Andrew Hunt', 'Technology', 1999],
            ['Atomic Habits', 'James Clear', 'Business', 2018],
            ['Deep Work', 'Cal Newport', 'Business', 2016],
            ['The Hobbit', 'J.R.R. Tolkien', 'Fiction', 1937],
            ['Educated', 'Tara Westover', 'Biography', 2018],
            ['The Silent Patient', 'Alex Michaelides', 'Mystery', 2019],
            ['A Brief History of Time', 'Stephen Hawking', 'Science', 1988],
            ['Guns, Germs, and Steel', 'Jared Diamond', 'History', 1997],
            ['The Little Prince', 'Antoine de Saint-Exupéry', 'Children', 1943],
            ["Harry Potter and the Sorcerer's Stone", 'J.K. Rowling', 'Children', 1997],
            ['The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 1925],
            ['1984', 'George Orwell', 'Fiction', 1949],
            ['The Lean Startup', 'Eric Ries', 'Business', 2011],
            ['Cosmos', 'Carl Sagan', 'Science', 1980],
            ['Steve Jobs', 'Walter Isaacson', 'Biography', 2011],
            ['The Martian', 'Andy Weir', 'Fiction', 2011],
            ['Design Patterns', 'Erich Gamma', 'Technology', 1994],
            ["Man's Search for Meaning", 'Viktor E. Frankl', 'Biography', 1946],
        ]);

        $copySequence = 1;

        $books->each(function (array $row, int $index) use ($categories, &$copySequence): void {
            [$title, $author, $category, $year] = $row;

            $book = Book::create([
                'category_id' => $categories[$category]->id,
                'title' => $title,
                'isbn' => '978-0-'.str_pad((string) ($index + 1), 9, '0', STR_PAD_LEFT),
                'author' => $author,
                'publisher' => 'LibraCore Press',
                'publication_year' => $year,
                'description' => "{$title} by {$author}. A featured title in our {$category} collection.",
            ]);

            $copyCount = 2 + ($index % 3);

            for ($copy = 1; $copy <= $copyCount; $copy++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'copy_code' => 'CP-'.str_pad((string) $copySequence++, 4, '0', STR_PAD_LEFT),
                    'shelf_location' => chr(65 + ($index % 6)).'-'.str_pad((string) ($copy + 1), 2, '0', STR_PAD_LEFT),
                    'condition' => $copy === $copyCount && $index % 4 === 0
                        ? BookCondition::Fair
                        : BookCondition::Good,
                    'status' => BookCopyStatus::Available,
                ]);
            }
        });

        $this->seedDemoCirculation($admin, $borrowers, $books);

        Activity::create([
            'user_id' => $admin->id,
            'action' => 'settings.updated',
            'description' => 'Initialized the library catalog and borrowing policies.',
        ]);
    }

    /**
     * @param  Collection<int, User>  $borrowers
     * @param  Collection<int, array<int, mixed>>  $books
     */
    private function seedDemoCirculation(User $admin, $borrowers, $books): void
    {
        $activeBook = Book::where('title', 'The Midnight Library')->firstOrFail();
        $overdueBook = Book::where('title', 'Sapiens')->firstOrFail();
        $returnedBook = Book::where('title', 'Atomic Habits')->firstOrFail();
        $pendingBook = Book::where('title', 'Clean Code')->firstOrFail();
        $reservedBook = Book::where('title', 'The Silent Patient')->firstOrFail();

        $activeCopy = $activeBook->copies()->firstOrFail();
        $activeCopy->update(['status' => BookCopyStatus::Borrowed]);
        BorrowingTransaction::create([
            'user_id' => $borrowers[0]->id,
            'book_id' => $activeBook->id,
            'book_copy_id' => $activeCopy->id,
            'status' => BorrowingStatus::Approved,
            'requested_at' => now()->subDays(5),
            'approved_at' => now()->subDays(4),
            'borrowed_at' => today()->subDays(4),
            'due_date' => today()->addDays(10),
        ]);

        $overdueCopy = $overdueBook->copies()->firstOrFail();
        $overdueCopy->update(['status' => BookCopyStatus::Borrowed]);
        $overdue = BorrowingTransaction::create([
            'user_id' => $borrowers[1]->id,
            'book_id' => $overdueBook->id,
            'book_copy_id' => $overdueCopy->id,
            'status' => BorrowingStatus::Overdue,
            'requested_at' => now()->subDays(30),
            'approved_at' => now()->subDays(29),
            'borrowed_at' => today()->subDays(29),
            'due_date' => today()->subDays(15),
        ]);
        Fine::create([
            'user_id' => $borrowers[1]->id,
            'borrowing_transaction_id' => $overdue->id,
            'amount' => 75.00,
            'days_late' => 15,
            'status' => FineStatus::Unpaid,
            'assessed_at' => now()->subDays(2),
        ]);

        $returnedCopy = $returnedBook->copies()->firstOrFail();
        $returned = BorrowingTransaction::create([
            'user_id' => $borrowers[2]->id,
            'book_id' => $returnedBook->id,
            'book_copy_id' => $returnedCopy->id,
            'status' => BorrowingStatus::Returned,
            'requested_at' => now()->subDays(25),
            'approved_at' => now()->subDays(24),
            'borrowed_at' => today()->subDays(24),
            'due_date' => today()->subDays(10),
            'returned_at' => now()->subDays(13),
        ]);
        Fine::create([
            'user_id' => $borrowers[2]->id,
            'borrowing_transaction_id' => $returned->id,
            'amount' => 15.00,
            'days_late' => 3,
            'status' => FineStatus::Paid,
            'assessed_at' => now()->subDays(13),
            'paid_at' => now()->subDays(12),
        ]);

        BorrowingTransaction::create([
            'user_id' => $borrowers[3]->id,
            'book_id' => $pendingBook->id,
            'status' => BorrowingStatus::Pending,
            'requested_at' => now()->subHours(6),
        ]);

        BorrowingTransaction::create([
            'user_id' => $borrowers[4]->id,
            'book_id' => $activeBook->id,
            'status' => BorrowingStatus::Pending,
            'requested_at' => now()->subHours(2),
        ]);

        $reservedBook->copies()->update(['status' => BookCopyStatus::Borrowed]);

        Reservation::create([
            'user_id' => $borrowers[4]->id,
            'book_id' => $reservedBook->id,
            'status' => ReservationStatus::Pending,
            'requested_at' => now()->subDays(3),
        ]);

        Reservation::create([
            'user_id' => $borrowers[2]->id,
            'book_id' => $reservedBook->id,
            'status' => ReservationStatus::Pending,
            'requested_at' => now()->subDays(1),
        ]);

        Activity::create([
            'user_id' => $admin->id,
            'action' => 'book.created',
            'description' => 'Added the initial LibraCore catalog with 24 titles.',
        ]);

        Activity::create([
            'user_id' => $borrowers[1]->id,
            'action' => 'borrowing.overdue',
            'description' => "{$borrowers[1]->name}'s loan of \"{$overdueBook->title}\" became overdue.",
        ]);
    }
}
