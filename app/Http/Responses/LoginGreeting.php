<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class LoginGreeting
{
    private const GREETINGS = [
        'Welcome back, %s!',
        'Good to see you again, %s!',
        "Glad you're here, %s!",
        'Ready for another great read, %s!',
    ];

    public static function flash(Request $request): void
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new \LogicException('A login greeting requires an authenticated user.');
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                self::GREETINGS[random_int(0, count(self::GREETINGS) - 1)],
                $user->name,
            ),
        ]);
    }
}
