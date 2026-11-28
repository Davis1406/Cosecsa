<?php

namespace App\Http\Middleware;

use Closure;
use App\Http\Middleware\Concerns\RefusesOtherRole;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Auth;

class FellowMiddleware
{
    use RefusesOtherRole;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole(7) && $user->getActiveRole() == 7) {
                return $next($request);
            } else {
                return $this->refuse($request, 7);
            }
        } else {
            Auth::logout();
            return redirect('')->with('error', 'Session expired. Please log in again.');
        }
    }
}
