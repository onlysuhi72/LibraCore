<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * Sign the newly registered user out and send them to the login screen.
     */
    public function toResponse($request)
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->wantsJson()) {
            return new JsonResponse([
                'message' => 'Your account has been created. Please sign in.',
            ], 201);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Your account has been created successfully. Please sign in to continue.');
    }
}
