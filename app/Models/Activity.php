<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string $description
 * @property string|null $subject_type
 * @property int|null $subject_id
 */
#[Fillable(['user_id', 'action', 'description', 'subject_type', 'subject_id'])]
class Activity extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function icon(): string
    {
        return match ($this->action) {
            'book.created', 'book.updated', 'book.deleted' => 'book',
            'borrowing.requested' => 'inbox',
            'borrowing.approved' => 'check',
            'borrowing.rejected' => 'x',
            'borrowing.returned' => 'undo',
            'borrowing.renewed' => 'refresh',
            'fine.paid', 'fine.assessed' => 'wallet',
            'reservation.created', 'reservation.ready' => 'clock',
            'borrower.updated', 'borrower.activated', 'borrower.deactivated' => 'user',
            default => 'activity',
        };
    }
}
