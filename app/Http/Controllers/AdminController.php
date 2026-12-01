<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use App\Mail\StaffWelcome;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    /** Roles held by app users rather than portal staff. */
    private const NON_STAFF_ROLES = ['Mobile App User'];

    /**
     * Roles that can be given to portal staff: web-guard roles other than the app-user role.
     * (Mobile-guard roles cannot be assigned to web users; assignRole() would throw.)
     */
    public static function portalRoles(): \Illuminate\Support\Collection
    {
        return Role::where('guard_name', 'web')
            ->whereNotIn('name', self::NON_STAFF_ROLES)
            ->orderBy('name')
            ->pluck('name');
    }

    public function display()
    {
        $roles = self::portalRoles();

        // Only staff accounts (users holding a portal role) belong on this page, not app users.
        $staff = $roles->isEmpty() ? collect() : User::whereHas('roles', fn ($q) => $q->whereIn('name', $roles->all())->where('guard_name', 'web'))
            ->with('roles:id,name')->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'status', 'created_at']);

        return view('dashboard.super-user', compact('staff', 'roles'));
    }

    public function AddAdmin(Request $request)
    {
        Log::info('AddAdmin request received', ['payload' => $request->except('password','password_confirmation')]);

        // ✅ 1. Validate input (ROLE IS STRING)
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'required|string|max:20',
            'dob'      => 'required|date',
            'gender'   => 'required|string',
            'role'     => ['required', 'string', \Illuminate\Validation\Rule::in(self::portalRoles()->all())],
            // Optional: leave empty and the person chooses their own via the welcome email.
            'password' => 'nullable|string|min:6|confirmed',
        ], [
            'email.unique' => 'An account already uses this email. To make that person staff, use "Grant access to an existing account" instead.',
        ]);

        Log::info('Validation passed', ['email' => $request->email]);

        try {
            // ✅ 2. Create user (MATCH WORKING USER)
            $user = User::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'phone'     => $request->phone,
                'gender'    => $request->gender,
                'dob'       => $request->dob,
                'status'    => 'active', // 🔥 MUST BE STRING
                'country'   => 'MW',
                'city'      => 'Blantyre',
                'unique_id' => uniqid('USR_'),
                // No password given → an unguessable one; they set theirs from the welcome email.
                'password'  => Hash::make($request->filled('password') ? $request->password : Str::random(40)),
            ]);

            // ✅ 3. Assign Spatie role SAFELY
            $user->assignRole($request->role);

            Log::info('Role assigned successfully', [
                'user_id' => $user->id,
                'role'    => $request->role
            ]);

            $emailed = $this->sendWelcome($user, $request->role, false);
            \App\Services\AuditLog::record('accounts', 'created', "Created staff account for {$user->name} ({$request->role})",
                'user', $user->id, $user->name, [], ['email' => $user->email, 'role' => $request->role,
                'welcome_email' => $emailed ? 'sent' : 'failed',
                'sign_in_set_up_by' => $request->filled('password') ? 'admin (typed a password)' : 'the person (via the email link)']);

            return redirect()->back()->with($emailed ? 'success' : 'error', $emailed
                ? "{$user->name} was added. A welcome email with a link to set their password is on its way to {$user->email}."
                : "{$user->name} was added, but the welcome email could not be sent. Ask them to use \"Forgot password\" on the sign-in page.");

        } catch (\Throwable $e) {
            Log::error('Failed to create user', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'Failed to create user. Check logs.');
        }
    }

    /**
     * Give a portal role to an account that already exists (e.g. a mobile app user who joins staff).
     * Existing roles, password and app access are left as they are.
     */
    public function grantRole(Request $request)
    {
        $request->validate([
            'grant_email' => 'required|email|exists:users,email',
            'grant_role'  => ['required', 'string', \Illuminate\Validation\Rule::in(self::portalRoles()->all())],
        ], [
            'grant_email.exists' => 'No account uses this email. Use the form above to create one.',
        ]);

        $user = User::where('email', $request->grant_email)->firstOrFail();

        if ($user->hasRole($request->grant_role)) {
            return redirect()->back()->with('error', "{$user->name} already has the {$request->grant_role} role.");
        }

        $user->assignRole($request->grant_role);

        Log::info('Portal role granted to existing user', [
            'user_id'    => $user->id,
            'role'       => $request->grant_role,
            'granted_by' => auth()->id(),
        ]);

        $emailed = $this->sendWelcome($user, $request->grant_role, true);
        \App\Services\AuditLog::record('accounts', 'granted', "Gave {$user->name} the {$request->grant_role} role",
            'user', $user->id, $user->name, [], ['email' => $user->email, 'role' => $request->grant_role,
            'welcome_email' => $emailed ? 'sent' : 'failed']);

        return redirect()->back()->with($emailed ? 'success' : 'error', $emailed
            ? "{$user->name} now has the {$request->grant_role} role and can sign in with their existing password. An email is on its way to {$user->email}."
            : "{$user->name} now has the {$request->grant_role} role, but the email could not be sent. They can sign in with their existing app password.");
    }

    /**
     * Email the person their role and a one-time "set your password" link.
     * Returns false (and logs) if sending fails; the account is kept either way.
     */
    private function sendWelcome(User $user, string $role, bool $existingAccount): bool
    {
        try {
            $token = Password::broker()->createToken($user);
            $setPasswordUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            $hours = (int) round(config('auth.passwords.users.expire', 1440) / 60);

            Mail::to($user->email, $user->name)->send(
                new StaffWelcome($user, $role, $setPasswordUrl, route('login'), $existingAccount, max(1, $hours))
            );

            // Queued (ShouldQueue): the queue worker sends it; failures end up in failed_jobs.
            Log::info('Staff welcome email queued', ['user_id' => $user->id, 'role' => $role, 'by' => auth()->id()]);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Staff welcome email failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
