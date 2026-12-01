<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The signed-in user types their own password again before an action that changes many records (clearing exam marks,
 * finalizing results), so it cannot happen by a stray click or on a screen left open. The field is `current_password`; it is checked here and
 * goes no further (it is not sent on to cosecsa-api).
 */
class PasswordConfirm
{
    private const TRIES = 5;

    private const SECONDS = 600;

    /** Null when the password given is the user's own; otherwise the reply to send back, and nothing may be done. */
    public static function refused(Request $request, string $to = 'clear marks', string $nothing = 'Nothing was cleared.'): ?JsonResponse
    {
        $user = Auth::user();
        $key = 'confirm-password:' . $user->id;
        $no = fn (string $message, int $status = 422) => response()->json(['message' => $message, 'password' => true], $status);

        if (RateLimiter::tooManyAttempts($key, self::TRIES)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return $no("Too many wrong passwords. Try again in $minutes minute" . ($minutes === 1 ? '' : 's') . ". $nothing", 429);
        }
        $password = $request->input('current_password');
        if (! is_string($password) || $password === '') {
            return $no("Enter your password to $to. $nothing");
        }
        if (! Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($key, self::SECONDS);

            return $no("That is not your password. $nothing");
        }
        RateLimiter::clear($key);

        return null;
    }
}
