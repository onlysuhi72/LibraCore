<?php

namespace App\Models;

use App\Enums\FineStatus;
use Database\Factories\FineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $borrowing_transaction_id
 * @property string $amount
 * @property int $days_late
 * @property FineStatus $status
 * @property Carbon $assessed_at
 * @property Carbon|null $paid_at
 */
#[Fillable([
    'user_id',
    'borrowing_transaction_id',
    'amount',
    'days_late',
    'status',
    'assessed_at',
    'paid_at',
])]
class Fine extends Model
{
    /** @use HasFactory<FineFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => FineStatus::class,
            'assessed_at' => 'datetime',
            'paid_at' => 'datetime',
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
     * @return BelongsTo<BorrowingTransaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(BorrowingTransaction::class, 'borrowing_transaction_id');
    }
}
