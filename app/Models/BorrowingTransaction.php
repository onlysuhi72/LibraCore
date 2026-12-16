<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use Database\Factories\BorrowingTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $book_id
 * @property int|null $book_copy_id
 * @property BorrowingStatus $status
 * @property Carbon $requested_at
 * @property Carbon|null $approved_at
 * @property Carbon|null $borrowed_at
 * @property Carbon|null $due_date
 * @property Carbon|null $returned_at
 * @property Carbon|null $due_reminder_sent_at
 * @property Carbon|null $overdue_reminder_sent_at
 * @property string|null $rejection_reason
 * @property int $renewal_count
 * @property Carbon|null $renewal_requested_at
 * @property string|null $notes
 */
#[Fillable([
    'user_id',
    'book_id',
    'book_copy_id',
    'status',
    'requested_at',
    'approved_at',
    'borrowed_at',
    'due_date',
    'returned_at',
    'due_reminder_sent_at',
    'overdue_reminder_sent_at',
    'rejection_reason',
    'renewal_count',
    'renewal_requested_at',
    'notes',
])]
class BorrowingTransaction extends Model
{
    /** @use HasFactory<BorrowingTransactionFactory> */
    use HasFactory;

    protected $appends = [
        'status_label',
        'is_overdue',
        'days_late',
        'days_remaining',
        'renewal_requested',
        'can_renew',
    ];

    protected function casts(): array
    {
        return [
            'status' => BorrowingStatus::class,
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'borrowed_at' => 'date',
            'due_date' => 'date',
            'returned_at' => 'datetime',
            'due_reminder_sent_at' => 'datetime',
            'overdue_reminder_sent_at' => 'datetime',
            'renewal_requested_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<BookCopy, $this>
     */
    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    /**
     * @return HasOne<Fine, $this>
     */
    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    /**
     * @param  Builder<BorrowingTransaction>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [BorrowingStatus::Approved, BorrowingStatus::Overdue]);
    }

    /**
     * @param  Builder<BorrowingTransaction>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereIn('status', [BorrowingStatus::Approved, BorrowingStatus::Overdue])
            ->whereDate('due_date', '<', today());
    }

    public function isCurrentlyOverdue(): bool
    {
        return $this->due_date !== null
            && $this->returned_at === null
            && in_array($this->status, [BorrowingStatus::Approved, BorrowingStatus::Overdue], true)
            && $this->due_date->isBefore(today());
    }

    public function daysLateCount(): int
    {
        if (! $this->isCurrentlyOverdue()) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(today());
    }

    /**
     * @return Attribute<string, never>
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->status->label());
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn (): bool => $this->isCurrentlyOverdue());
    }

    /**
     * @return Attribute<int, never>
     */
    protected function daysLate(): Attribute
    {
        return Attribute::get(fn (): int => $this->daysLateCount());
    }

    /**
     * @return Attribute<int, never>
     */
    protected function daysRemaining(): Attribute
    {
        return Attribute::get(fn (): int => $this->due_date
            ? (int) today()->diffInDays($this->due_date, false)
            : 0);
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function renewalRequested(): Attribute
    {
        return Attribute::get(fn (): bool => $this->renewal_requested_at !== null);
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function canRenew(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status->isActive()
            && $this->renewal_requested_at === null);
    }
}
