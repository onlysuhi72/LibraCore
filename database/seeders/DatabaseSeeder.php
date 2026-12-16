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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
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
            ['name' => 'Rosa Villanueva', 'email' => 'rosa@libracore.test', 'address' => 'Makati City, Metro Manila'],
            ['name' => 'Marco Bautista', 'email' => 'marco@libracore.test', 'address' => 'Pasig City, Metro Manila'],
            ['name' => 'Grace Lim', 'email' => 'grace@libracore.test', 'address' => 'Taguig City, Metro Manila'],
            ['name' => 'Ben Torres', 'email' => 'ben@libracore.test', 'address' => 'Mandaluyong City, Metro Manila'],
        ])->map(fn (array $attributes): User => User::factory()->create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'phone' => '0917'.random_int(1000000, 9999999),
            'address' => $attributes['address'] ?? 'Quezon City, Metro Manila',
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
                'cover_image' => $this->seedCoverImage($title),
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

        $this->seedDemoCirculation($admin, $borrowers);
        $this->seedAdditionalScenarios($borrowers);
        $this->call(BookReviewSeeder::class);

        Activity::create([
            'user_id' => $admin->id,
            'action' => 'settings.updated',
            'description' => 'Initialized the library catalog and borrowing policies.',
        ]);
    }

    /**
     * @param  Collection<int, User>  $borrowers
     */
    private function seedDemoCirculation(User $admin, $borrowers): void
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

    private function seedCoverImage(string $title): ?string
    {
        $slug = Str::slug($title);
        $disk = Storage::disk('public');

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $source = database_path("seeders/covers/{$slug}.{$extension}");

            if (! File::exists($source)) {
                continue;
            }

            $path = "covers/{$slug}.{$extension}";

            if (! $disk->exists($path)) {
                $disk->put($path, File::get($source));
            }

            return $path;
        }

        return null;
    }

    /**
     * @param  Collection<int, User>  $borrowers
     */
    private function seedAdditionalScenarios($borrowers): void
    {
        $this->seedDueSoonAndRenewalLoans($borrowers[5]);
        $this->seedSecondOverdueBorrower($borrowers[6]);
        $this->seedReadyReservationBorrower($borrowers[7]);
        $this->seedNewMemberWithHistory($borrowers[8]);
    }

    private function seedDueSoonAndRenewalLoans(User $borrower): void
    {
        $dueSoonBook = Book::where('title', 'Project Hail Mary')->firstOrFail();
        $dueSoonCopy = $dueSoonBook->copies()->firstOrFail();
        $dueSoonCopy->update(['status' => BookCopyStatus::Borrowed]);

        BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $dueSoonBook->id,
            'book_copy_id' => $dueSoonCopy->id,
            'status' => BorrowingStatus::Approved,
            'requested_at' => now()->subDays(14),
            'approved_at' => now()->subDays(13),
            'borrowed_at' => today()->subDays(13),
            'due_date' => today()->addDay(),
        ]);

        $renewalBook = Book::where('title', 'Deep Work')->firstOrFail();
        $renewalCopy = $renewalBook->copies()->firstOrFail();
        $renewalCopy->update(['status' => BookCopyStatus::Borrowed]);

        BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $renewalBook->id,
            'book_copy_id' => $renewalCopy->id,
            'status' => BorrowingStatus::Approved,
            'requested_at' => now()->subDays(7),
            'approved_at' => now()->subDays(6),
            'borrowed_at' => today()->subDays(6),
            'due_date' => today()->addDays(8),
            'renewal_requested_at' => now()->subDay(),
        ]);

        Activity::create([
            'user_id' => $borrower->id,
            'action' => 'borrowing.renewal_requested',
            'description' => "{$borrower->name} requested a renewal for \"{$renewalBook->title}\".",
        ]);
    }

    private function seedSecondOverdueBorrower(User $borrower): void
    {
        $overdueBook = Book::where('title', 'The Hobbit')->firstOrFail();
        $overdueCopy = $overdueBook->copies()->firstOrFail();
        $overdueCopy->update(['status' => BookCopyStatus::Borrowed]);

        $overdue = BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $overdueBook->id,
            'book_copy_id' => $overdueCopy->id,
            'status' => BorrowingStatus::Overdue,
            'requested_at' => now()->subDays(20),
            'approved_at' => now()->subDays(19),
            'borrowed_at' => today()->subDays(19),
            'due_date' => today()->subDays(5),
        ]);

        Fine::create([
            'user_id' => $borrower->id,
            'borrowing_transaction_id' => $overdue->id,
            'amount' => 25.00,
            'days_late' => 5,
            'status' => FineStatus::Unpaid,
            'assessed_at' => now()->subDay(),
        ]);

        $activeBook = Book::where('title', '1984')->firstOrFail();
        $activeCopy = $activeBook->copies()->firstOrFail();
        $activeCopy->update(['status' => BookCopyStatus::Borrowed]);

        BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $activeBook->id,
            'book_copy_id' => $activeCopy->id,
            'status' => BorrowingStatus::Approved,
            'requested_at' => now()->subDays(11),
            'approved_at' => now()->subDays(10),
            'borrowed_at' => today()->subDays(10),
            'due_date' => today()->addDays(4),
        ]);

        Activity::create([
            'user_id' => $borrower->id,
            'action' => 'borrowing.overdue',
            'description' => "{$borrower->name}'s loan of \"{$overdueBook->title}\" became overdue.",
        ]);
    }

    private function seedReadyReservationBorrower(User $borrower): void
    {
        $returnedBook = Book::where('title', 'The Little Prince')->firstOrFail();
        $returned = BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $returnedBook->id,
            'book_copy_id' => $returnedBook->copies()->firstOrFail()->id,
            'status' => BorrowingStatus::Returned,
            'requested_at' => now()->subDays(26),
            'approved_at' => now()->subDays(25),
            'borrowed_at' => today()->subDays(25),
            'due_date' => today()->subDays(11),
            'returned_at' => now()->subDays(9),
        ]);

        Fine::create([
            'user_id' => $borrower->id,
            'borrowing_transaction_id' => $returned->id,
            'amount' => 10.00,
            'days_late' => 2,
            'status' => FineStatus::Waived,
            'assessed_at' => now()->subDays(9),
        ]);

        $readyBook = Book::where('title', 'Educated')->firstOrFail();
        Reservation::create([
            'user_id' => $borrower->id,
            'book_id' => $readyBook->id,
            'status' => ReservationStatus::Ready,
            'requested_at' => now()->subDays(4),
            'ready_at' => now()->subHours(8),
            'notified_at' => now()->subHours(8),
            'expires_at' => now()->addDays(2),
        ]);

        Activity::create([
            'user_id' => null,
            'action' => 'reservation.ready',
            'description' => "\"{$readyBook->title}\" is available for {$borrower->name}'s reservation.",
        ]);
    }

    private function seedNewMemberWithHistory(User $borrower): void
    {
        $pendingBook = Book::where('title', 'Thinking, Fast and Slow')->firstOrFail();
        BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $pendingBook->id,
            'status' => BorrowingStatus::Pending,
            'requested_at' => now()->subHours(3),
        ]);

        $queuedBook = Book::where('title', 'The Silent Patient')->firstOrFail();
        Reservation::create([
            'user_id' => $borrower->id,
            'book_id' => $queuedBook->id,
            'status' => ReservationStatus::Pending,
            'requested_at' => now()->subHours(4),
        ]);

        $rejectedBook = Book::where('title', 'Cosmos')->firstOrFail();
        BorrowingTransaction::create([
            'user_id' => $borrower->id,
            'book_id' => $rejectedBook->id,
            'status' => BorrowingStatus::Rejected,
            'requested_at' => now()->subDays(9),
            'rejection_reason' => 'All copies were on loan at the time of review.',
        ]);
    }
}
