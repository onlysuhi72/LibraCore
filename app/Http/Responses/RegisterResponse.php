<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * Sign the newly registered user out and send them to email verification.
     */
    public function toResponse($request)
    {
        $pendingUserId = $request->session()->get('pending_email_verification_user_id');

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($pendingUserId !== null) {
                $request->session()->put('pending_email_verification_user_id', $pendingUserId);
            }
        }

        if ($request->wantsJson()) {
            return new JsonResponse([
                'message' => 'Your account has been created. Verify your email to continue.',
                'verification_url' => route('email-verification.notice'),
            ], 201);
        }

        return redirect()->route('email-verification.notice');
    }
}
