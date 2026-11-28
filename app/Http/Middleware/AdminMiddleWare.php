<?php

namespace App\Http\Middleware;

use Closure;
use App\Http\Middleware\Concerns\RefusesOtherRole;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Auth;

class AdminMiddleware
{
    use RefusesOtherRole;

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Define routes that should bypass admin authentication (for QR code access)
        $publicRoutes = [
            'admin/exams/confirm-attendance/*',
            'admin/exams/confirm-attendance-registration/*'
        ];

        // Check if current route should bypass authentication
        foreach ($publicRoutes as $route) {
            if ($request->is($route)) {
                return $next($request);
            }
        }

        // Regular admin authentication check
          if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole(1) && $user->getActiveRole() == 1) {
                // Force a password change before anything else is reachable —
                // used for temporary passwords issued to staff. The change
                // page itself (and its POST target) must stay reachable, or
                // no one could ever get past this redirect.
                if ($user->must_change_password && ! $request->is('profile/change_password')) {
                    return redirect('profile/change_password')
                        ->with('error', 'Please set a new password before continuing.');
                }

                return $next($request);
            } else {
                return $this->refuse($request, 1);
            }
        } else {
            Auth::logout();
            return redirect('')->with('error', 'Session expired. Please log in again.');
        }
    }
}