<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $borrowing_limit
 * @property int $borrowing_period_days
 * @property int $max_renewals
 * @property string $fine_per_day
 * @property int $grace_period_days
 */
#[Fillable([
    'borrowing_limit',
    'borrowing_period_days',
    'max_renewals',
    'fine_per_day',
    'grace_period_days',
])]
class LibrarySetting extends Model
{
    protected function casts(): array
    {
        return [
            'borrowing_limit' => 'integer',
            'borrowing_period_days' => 'integer',
            'max_renewals' => 'integer',
            'fine_per_day' => 'decimal:2',
            'grace_period_days' => 'integer',
        ];
    }

    public static function current(): self
    {
        $attributes = Cache::get('library-settings');

        if (! is_array($attributes)) {
            Cache::forget('library-settings');

            $attributes = Cache::rememberForever('library-settings', function (): array {
                return static::query()->firstOrCreate([], [
                    'borrowing_limit' => 5,
                    'borrowing_period_days' => 14,
                    'max_renewals' => 1,
                    'fine_per_day' => 5.00,
                    'grace_period_days' => 0,
                ])->getAttributes();
            });
        }

        return (new static)->newFromBuilder($attributes);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('library-settings'));
        static::deleted(fn () => Cache::forget('library-settings'));
    }
}
