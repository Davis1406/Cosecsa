<?php

namespace App\Http\Middleware;

use Closure;
use App\Http\Middleware\Concerns\RefusesOtherRole;
use App\Services\ExaminerAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Auth;

class ExaminerMiddleware
{
    use RefusesOtherRole;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Define routes that should bypass examiner authentication (for QR code access)
        $publicRoutes = [
            'examiner/confirm-attendance/*',
            'examiner/confirm-attendance-registration/*'
        ];

        // Check if current route should bypass authentication
        foreach ($publicRoutes as $route) {
            if ($request->is($route)) {
                return $next($request);
            }
        }

        // Regular examiner authentication check
if (Auth::check()) {
            $user = Auth::user();
            if ($user->hasRole(9) && $user->getActiveRole() == 9) {
                // revoked by the exams office (an admin "viewing as" them may still look)
                if (! session('impersonator_id') && ExaminerAccess::isRevoked($user->id)) {
                    return $this->revoked($request, $user);
                }
                return $next($request);
            } else {
                return $this->refuse($request, 9);
            }
        } else {
            Auth::logout();
            return redirect('')->with('error', 'Page expired. Please log in again.');
        }
    }

    /** Signed out of the examiner area; someone with another role stays signed in, in that role. */
    private function revoked(Request $request, $user): Response
    {
        $homes = [1 => 'admin/dashboard', 2 => 'trainee/dashboard', 3 => 'candidate/dashboard', 4 => 'programme-director/dashboard', 5 => 'country-rep/applications', 7 => 'fellow/dashboard', 8 => 'member/dashboard'];
        $other = collect($user->getRoles())->map(fn ($role) => (int) $role)->first(fn ($role) => isset($homes[$role]));
        if ($other) {
            session(['active_role' => $other]);
        } else {
            Auth::logout();
            session(['pending_role' => 9]);   // so "/" shows the sign-in form, and the message with it, in one step
        }
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => ExaminerAccess::MESSAGE], 403);
        }

        // straight to the page that will show the message: a second redirect would lose it
        return redirect($other ? $homes[$other] : '')->with('error', ExaminerAccess::MESSAGE);
    }
}