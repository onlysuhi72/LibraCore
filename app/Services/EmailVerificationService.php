<?php

namespace App\Services;

use App\Mail\EmailVerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailVerificationService
{
    public function sendCode(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $currentHash = EmailVerificationCode::query()
                ->where('user_id', $user->id)
                ->first()?->code;

            do {
                $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while ($currentHash !== null && Hash::check($code, $currentHash));

            EmailVerificationCode::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'code' => Hash::make($code),
                    'expires_at' => now()->addMinutes(10),
                ],
            );

            Mail::mailer('smtp')
                ->to($user->email)
                ->send(new EmailVerificationCodeMail($code));
        });
    }

    public function verifyCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $verificationCode = EmailVerificationCode::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $verificationCode || $verificationCode->expires_at->isPast()) {
                $verificationCode?->delete();

                return false;
            }

            if (! Hash::check($code, $verificationCode->code)) {
                return false;
            }

            $user->forceFill(['email_verified_at' => now()])->save();
            $verificationCode->delete();

            return true;
        });
    }
}
