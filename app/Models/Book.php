<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $title
 * @property string $isbn
 * @property string $author
 * @property string|null $publisher
 * @property int|null $publication_year
 * @property string|null $description
 * @property string|null $cover_image
 * @property-read int|null $copies_count
 * @property-read int|null $available_copies_count
 * @property-read int|null $borrowed_copies_count
 * @property-read int|null $borrow_count
 * @property-read int|null $reviews_count
 * @property-read float|string|null $reviews_avg_rating
 */
#[Fillable([
    'category_id',
    'title',
    'isbn',
    'author',
    'publisher',
    'publication_year',
    'description',
    'cover_image',
])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $appends = ['cover_url'];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<BookCopy, $this>
     */
    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /**
     * @return HasMany<BorrowingTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(BorrowingTransaction::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * @return HasMany<BookReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    /**
     * @return HasMany<BookCopy, $this>
     */
    public function availableCopies(): HasMany
    {
        return $this->copies()->where('status', 'available');
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->cover_image
                ? Storage::disk('public')->url($this->cover_image)
                : null,
        );
    }
}
