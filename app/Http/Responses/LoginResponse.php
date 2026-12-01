<?php

namespace App\Http\Responses;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse as ContractsLoginResponse;
use Spatie\Permission\Models\Role;

class LoginResponse implements ContractsLoginResponse
{
    public function toResponse($request)
    {
        $user = auth()->user();

        // The portal is for staff only: app users (and accounts without a role) can't sign in here.
        if (!\App\Services\AuditLog::isStaff($user)) {
            \App\Services\AuditLog::record('auth', 'login_failed', 'Sign-in refused (no portal role)',
                'user', optional($user)->id, optional($user)->email, [], ['email' => optional($user)->email], $user);
            Auth::guard('web')->logout();
            Auth::forgetGuards(); // the default guard (sanctum) also cached the user
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', "This account doesn't have access to the portal. Contact your portal administrator.")
                ->with('email', optional($user)->email);
        }

        try{

            // Prefer a portal role over the app-user role when an account holds both.
            $roles = $user->getRoleNames();
            $primaryRole = $roles->first(fn ($role) => $role !== 'Mobile App User') ?? $roles->first();

            $user_session = [
                'details'=> [
                    'id'=> $user->id,
                    'name'=> $user->name,
                    'email'=> $user->email,
                    'phone'=> $user->phone,
                    'roles'=> $user->getRoleNames(),
                    'primary_role'=> $primaryRole,
                ],
                "filters" => [],
            ];

            session()->put('user_session', $user_session);
            session()->put("role", Role::findByName($primaryRole, "web"));
            session()->put("user", $user);

            $user->total_web_logins = (int)$user->total_web_logins + 1;
            $user->save();
        }
        catch (\Exception $e) {
            Auth::logout();
            return redirect()->to('/login')->with('status', $e->getMessage());
        }

        return redirect()->intended('dashboard');
    }
}
