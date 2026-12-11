<?php

namespace App\Models;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $book_id
 * @property string $copy_code
 * @property string|null $shelf_location
 * @property BookCondition $condition
 * @property BookCopyStatus $status
 * @property string|null $notes
 */
#[Fillable(['book_id', 'copy_code', 'shelf_location', 'condition', 'status', 'notes'])]
class BookCopy extends Model
{
    /** @use HasFactory<BookCopyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'condition' => BookCondition::class,
            'status' => BookCopyStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return HasMany<BorrowingTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(BorrowingTransaction::class);
    }

    /**
     * @param  Builder<BookCopy>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', BookCopyStatus::Available);
    }

    public function isAvailable(): bool
    {
        return $this->status === BookCopyStatus::Available;
    }
}
