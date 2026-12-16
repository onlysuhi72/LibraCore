<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole $role
 * @property string|null $membership_code
 * @property string|null $phone
 * @property string|null $address
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $active_loans
 * @property-read int|null $total_loans
 * @property-read int|null $overdue_loans
 * @property-read int|null $active_loans_count
 * @property-read int|null $total_loans_count
 * @property-read int|float|string|null $unpaid_total
 */
#[Fillable(['name', 'email', 'password', 'role', 'membership_code', 'phone', 'address', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The model's default attribute values.
     *
     * Keeps newly created users active in memory, matching the column default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<BorrowingTransaction, $this>
     */
    public function borrowings(): HasMany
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
     * @return HasMany<Fine, $this>
     */
    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    /**
     * @return HasMany<BookReview, $this>
     */
    public function bookReviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isBorrower(): bool
    {
        return $this->role === UserRole::Borrower;
    }

    public function activeBorrowingsCount(): int
    {
        return $this->borrowings()->active()->count();
    }

    public function unpaidFinesTotal(): float
    {
        return (float) $this->fines()->where('status', 'unpaid')->sum('amount');
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $role = $user->role ?? UserRole::Borrower;

            if ($role === UserRole::Borrower && blank($user->membership_code)) {
                $user->membership_code = 'LIB-'.Str::upper(Str::random(6));
            }
        });
    }
}
