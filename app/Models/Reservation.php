<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $book_id
 * @property ReservationStatus $status
 * @property Carbon $requested_at
 * @property Carbon|null $ready_at
 * @property Carbon|null $notified_at
 * @property Carbon|null $expires_at
 * @property string|null $notes
 */
#[Fillable([
    'user_id',
    'book_id',
    'status',
    'requested_at',
    'ready_at',
    'notified_at',
    'expires_at',
    'notes',
])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'requested_at' => 'datetime',
            'ready_at' => 'datetime',
            'notified_at' => 'datetime',
            'expires_at' => 'datetime',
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

    public function queuePosition(): ?int
    {
        if (! $this->status->isActive()) {
            return null;
        }

        return static::query()
            ->where('book_id', $this->book_id)
            ->where('status', ReservationStatus::Pending)
            ->where('requested_at', '<=', $this->requested_at)
            ->count();
    }
}
