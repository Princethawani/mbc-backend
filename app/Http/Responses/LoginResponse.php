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

            $user_session = [
                'details'=> [
                    'id'=> $user->id,
                    'name'=> $user->name,
                    'email'=> $user->email,
                    'phone'=> $user->phone,
                    'roles'=> $user->getRoleNames(),
                    'primary_role'=> $user->getRoleNames()[0],
                ],
                "filters" => [],
            ];

            session()->put('user_session', $user_session);
            session()->put("role", Role::findByName($user->getRoleNames()[0], "web"));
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
