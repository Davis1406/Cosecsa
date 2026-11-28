<?php

namespace App\Http\Middleware\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * What a role's area does with someone who is signed in as something else. They are refused, and stay signed in:
 * one browser has one session, so a tab left open for another role (an admin page that polls, a background download
 * of examiner pages) must not sign out the person now using it, such as an admin "viewing as" an examiner.
 */
trait RefusesOtherRole
{
    /** $needsRole is the active role this area is for. */
    protected function refuse(Request $request, int $needsRole): Response
    {
        // Working as this very role but not allowed in: there is nowhere to send them ("/" would come straight back).
        if ((int) Auth::user()->getActiveRole() === $needsRole) {
            Auth::logout();

            return redirect('')->with('error', 'You are not authorized to access this page.');
        }
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'The account now signed in on this browser cannot use this page. Reload it.'], 403);
        }

        // "/" sends a signed-in person to their own dashboard
        return redirect('')->with('error', 'You are not authorized to access this page.');
    }
}
