<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Mail\ForgetPasswordMail;
use App\Services\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        if (!session()->has('pending_role')) {
            if ($request->route()->getName() !== 'select.role') {
                return redirect()->route('select.role');
            }
        }

        if (Auth::check()) {
            return $this->redirectToDashboard();
        }

        return view('auth.login');
    }

    public function AuthLogin(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
            'role' => 'required|numeric'
        ]);

        $role = (int) $request->role;
        $remember = $request->has('remember');
        $inputValue = $request->email;

        if (preg_match('/^\d{1,4}$/', $inputValue)) {
            // Fellow ID login — 1–4 digit number, look up in fellows table
            $fellowIdNumber = str_pad($inputValue, 4, '0', STR_PAD_LEFT);
            $fellow = DB::table('fellows')
                ->where('fellow_id_number', $fellowIdNumber)
                ->whereNotNull('user_id')
                ->first();

            if (!$fellow) {
                return redirect()->back()->with('error', 'Invalid credentials');
            }

            $user = User::find($fellow->user_id);
            if (!$user || !Hash::check($request->password, $user->password)) {
                return redirect()->back()->with('error', 'Invalid credentials');
            }

            Auth::login($user, $remember);
        } elseif ($role == 9) {
            // Examiner login — by email, name, or Examiner ID (as in the mobile
            // app). An Examiner ID held by more than one examiner is ignored, so
            // nobody can land in someone else's account.
            $examinerIdUsers = DB::table('examiners')->where('examiner_id', $inputValue)->pluck('user_id')->unique();
            $user = User::where(function ($query) use ($inputValue, $examinerIdUsers) {
                    $query->where('email', $inputValue)
                          ->orWhere('name', $inputValue);
                    if ($examinerIdUsers->count() === 1) {
                        $query->orWhere('id', $examinerIdUsers->first());
                    }
                })
                ->whereHas('roles', function ($query) {
                    $query->where('role_type', 9);
                })
                ->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return redirect()->back()->with('error', 'Invalid credentials');
            }

            Auth::login($user, $remember);
        } else {
            // Other roles — email or name depending on input format
            $loginField = filter_var($inputValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
            $credentials = [$loginField => $inputValue, 'password' => $request->password];

            if (!Auth::attempt($credentials, $remember)) {
                return redirect()->back()->with('error', 'Invalid credentials');
            }
        }

        $user = Auth::user();

        // The Fellowship ID (or an email) can belong to a login that does not hold the role picked on the
        // previous screen while the same person's other login does (Fellow login on one email, Examiner
        // login on their Gmail): sign in to that one, using the same password.
        if (!$user->hasRole($role)) {
            $other = \App\Services\PersonLogins::loginHoldingRole($user, $role, (string) $request->password);
            if ($other) {
                Auth::login($other, $remember);
                $user = $other;
            }
        }

        if (!$user->hasRole($role)) {
            Auth::logout();
            return redirect()->back()->with('error', 'You are not assigned to the selected role.');
        }
        if ($role === 9 && \App\Services\ExaminerAccess::isRevoked($user->id)) {
            Auth::logout();
            return redirect()->back()->with('error', \App\Services\ExaminerAccess::MESSAGE);
        }

        session(['active_role' => $role]);
        session()->forget('pending_role');

        return $this->redirectToDashboard();
    }

    public function showRoleSelection()
    {
        if (Auth::check()) {
            return $this->redirectToDashboard();
        }

        $roleNames = [
            9 => 'Examiner',
            1 => 'Admin',
            4 => 'Programme Director',
            5 => 'Country Representative',
            7 => 'Fellow',
            8 => 'Member'
        ];

        $availableRoles = collect($roleNames)->map(function ($name, $id) {
            return [
                'id' => $id,
                'name' => $name
            ];
        })->values()->toArray();

        return view('auth.role-selection', compact('availableRoles'));
    }

    public function selectRole(Request $request)
    {
        $role = (int) $request->role;

        if (!in_array($role, [1, 2, 3, 4, 5, 7, 8, 9])) {
            return redirect()->route('select.role')->with('error', 'Invalid role selection');
        }

        session(['pending_role' => $role]);

        return redirect()->route('login');
    }

    // "Change role" on the login page: forget the role picked on the
    // role-selection page so another one can be chosen. pending_role
    // otherwise stays in the session and / keeps showing that login.
    public function changeRole()
    {
        session()->flash('previous_role', session('pending_role'));
        session()->forget('pending_role');

        return redirect()->route('select.role');
    }

    public function switchRole(Request $request)
    {
        $role = (int) $request->role;

        if (!Auth::user()->hasRole($role)) {
            return redirect()->back()->with('error', 'You are not assigned to this role.');
        }
        if ($role === 9 && !session('impersonator_id') && \App\Services\ExaminerAccess::isRevoked(Auth::id())) {
            return redirect()->back()->with('error', \App\Services\ExaminerAccess::MESSAGE);
        }

        session(['active_role' => $role]);

        return $this->redirectToDashboard();
    }

    public function logout()
    {
        Auth::logout();
        session()->flush();
        return redirect()->route('login');
    }

    // GET forget-password
    public function forgetpassword()
    {
        return view('auth.forget');
    }

    // POST forget-password: the same answer whether or not the email belongs to an account.
    public function PostForgetPassword(Request $request, PasswordReset $reset)
    {
        $request->validate(['email' => 'required|email']);

        $reset->request($request->email);

        return redirect('forget-password')->with('success', 'If that email address belongs to a COSECSA MIS account, we have sent a password reset link to it from '.ForgetPasswordMail::FROM_ADDRESS.'. The link works once and for '.PasswordReset::TTL_MINUTES.' minutes. If it does not arrive, check your spam folder.');
    }

    // GET reset/{token}
    public function ResetPassword(string $token, PasswordReset $reset)
    {
        return view('auth.reset', ['account' => $reset->accountFor($token)]);
    }

    // POST reset/{token}
    public function PostReset(Request $request, string $token, PasswordReset $reset)
    {
        $request->validate(['password' => 'required|string|min:8|confirmed']);

        if (! $reset->reset($token, $request->password)) {
            return redirect('forget-password')->with('error', 'This reset link is no longer valid. Enter your email to get a new one.');
        }

        return redirect()->route('select.role')->with('success', 'Your password has been changed. Choose your role and log in with the new password.');
    }

    // Where an examiner opens first after logging in: the dashboard, the Examiner Training or the profile settings,
    // as chosen by an admin on Exams Settings (app_settings `examiner_landing`; the dashboard if unset).
    private function examinerLanding(): string
    {
        $key = \Illuminate\Support\Facades\Schema::hasTable('app_settings')
            ? DB::table('app_settings')->where('key', 'examiner_landing')->value('value')
            : null;

        return ['learning' => 'examiner/learning', 'profile' => 'examiner/profile_settings'][$key] ?? 'examiner/dashboard';
    }

    private function redirectToDashboard()
    {
        $activeRole = Auth::user()->getActiveRole();

        switch ($activeRole) {
            case 1: return redirect('admin/dashboard');
            case 2: return redirect('trainee/dashboard');
            case 3: return redirect('candidate/dashboard');
            // Programme Directors whose country has no Country Representative open on the applications shared with them
            case 4: return redirect(\App\Http\Controllers\ApplicationReviewController::sharedWithProgrammeDirector() ? 'programme-director/applications' : 'programme-director/dashboard');
            // Country Representatives open on the applications to review (their dashboard is one click away)
            case 5: return redirect('country-rep/applications');
            case 7: return redirect('fellow/dashboard');
            case 8: return redirect('member/dashboard');
            case 9: return redirect($this->examinerLanding());
            default:
                Auth::logout();
                return redirect('login')->with('error', 'Invalid user role');
        }
    }
}
