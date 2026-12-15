<?php

use App\Mail\EmailVerificationCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

function registerUserForEmailVerification(TestCase $test): User
{
    Mail::fake();

    $test->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'verify@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    return User::query()->where('email', 'verify@example.com')->firstOrFail();
}

function sentVerificationCode(User $user, ?string $differentFrom = null): string
{
    $code = '';

    Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use ($user, $differentFrom, &$code): bool {
        if (! $mail->hasTo($user->email) || $mail->code === $differentFrom) {
            return false;
        }

        $code = $mail->code;

        return true;
    });

    return $code;
}

test('verification screen is limited to the user who just registered', function () {
    Mail::fake();

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'verify@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->get(route('email-verification.notice'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/VerifyEmail')
            ->where('email', 'verify@example.com'));

    $this->flushSession();

    $this->get(route('email-verification.notice'))
        ->assertRedirect(route('register'));
});

test('users can verify their email with the code sent to them', function () {
    $user = registerUserForEmailVerification($this);
    $code = sentVerificationCode($user);

    $response = $this->post(route('email-verification.verify'), [
        'code' => $code,
    ]);

    $response->assertRedirect(route('login', absolute: false));
    $response->assertSessionHas(
        'status',
        'Your email has been verified. Your account is ready. Please log in.',
    );
    $this->assertGuest();
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('incorrect and expired codes do not verify an email', function () {
    $user = registerUserForEmailVerification($this);
    $code = sentVerificationCode($user);
    $incorrectCode = $code === '000000' ? '000001' : '000000';

    $this->post(route('email-verification.verify'), [
        'code' => $incorrectCode,
    ])->assertSessionHasErrors('code');

    expect($user->fresh()->email_verified_at)->toBeNull();

    $this->travel(11)->minutes();

    $this->post(route('email-verification.verify'), [
        'code' => $code,
    ])->assertSessionHasErrors('code');

    expect($user->fresh()->email_verified_at)->toBeNull();
});

test('unverified users cannot log in', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors([
        'email' => 'Please verify your email address using the code we sent before logging in.',
    ]);

    $this->assertGuest();
});

test('resending a code invalidates the previously sent code', function () {
    $user = registerUserForEmailVerification($this);
    $firstCode = sentVerificationCode($user);

    $this->post(route('email-verification.resend'))
        ->assertRedirect(route('email-verification.notice', absolute: false))
        ->assertSessionHas('status', 'A new verification code has been sent to your email.');

    $secondCode = sentVerificationCode($user, $firstCode);
    expect($secondCode)->not->toBe($firstCode);

    $this->post(route('email-verification.verify'), [
        'code' => $firstCode,
    ])->assertSessionHasErrors('code');

    $this->post(route('email-verification.verify'), [
        'code' => $secondCode,
    ])->assertRedirect(route('login', absolute: false));

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});
