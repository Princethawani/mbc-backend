<?php

namespace App\Http\Responses;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse as ContractsLoginResponse;
use Spatie\Permission\Models\Role;

class LoginResponse implements ContractsLoginResponse
{
    public function toResponse($request)
    {
        try{
            $user =  auth()->user();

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
