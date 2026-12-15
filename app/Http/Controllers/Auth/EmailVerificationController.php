<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class EmailVerificationController extends Controller
{
    public function __construct(private EmailVerificationService $emailVerification) {}

    public function show(Request $request): InertiaResponse|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user instanceof RedirectResponse) {
            return $user;
        }

        return Inertia::render('auth/VerifyEmail', [
            'email' => $user->email,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user instanceof RedirectResponse) {
            return $user;
        }

        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $code = $request->string('code')->toString();

        if (! $this->emailVerification->verifyCode($user, $code)) {
            throw ValidationException::withMessages([
                'code' => 'That code is invalid or has expired. Request a new code and try again.',
            ]);
        }

        $request->session()->forget('pending_email_verification_user_id');

        return redirect()
            ->route('login')
            ->with('status', 'Your email has been verified. Your account is ready. Please log in.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user instanceof RedirectResponse) {
            return $user;
        }

        $this->emailVerification->sendCode($user);

        return redirect()
            ->route('email-verification.notice')
            ->with('status', 'A new verification code has been sent to your email.');
    }

    private function pendingUser(Request $request): User|RedirectResponse
    {
        $pendingUserId = $request->session()->get('pending_email_verification_user_id');

        if (! is_int($pendingUserId)) {
            return $this->redirectToRegistration($request);
        }

        $user = User::query()->find($pendingUserId);

        if (! $user) {
            return $this->redirectToRegistration($request);
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget('pending_email_verification_user_id');

            return redirect()
                ->route('login')
                ->with('status', 'Your email is already verified. Please log in.');
        }

        return $user;
    }

    private function redirectToRegistration(Request $request): RedirectResponse
    {
        $request->session()->forget('pending_email_verification_user_id');

        return redirect()
            ->route('register')
            ->withErrors(['email' => 'Your verification session has expired. Please create your account again.']);
    }
}
