<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public function display()
    {
        // Only staff accounts (users with a role) belong on this page, not every app user.
        $staff = User::has('roles')->with('roles:id,name')->orderBy('name')->get(['id', 'name', 'email', 'phone', 'status', 'created_at']);

        // assignRole() throws for unknown roles, so offer exactly the roles that exist.
        $roles = Role::orderBy('name')->pluck('name');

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
            'role'     => 'required|string|exists:roles,name',
            'password' => 'required|string|min:6|confirmed',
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
                'password'  => Hash::make($request->password),
            ]);

            // ✅ 3. Assign Spatie role SAFELY
            $user->assignRole($request->role);

            Log::info('Role assigned successfully', [
                'user_id' => $user->id,
                'role'    => $request->role
            ]);

            return redirect()->back()->with('success', 'User added successfully');

        } catch (\Throwable $e) {
            Log::error('Failed to create user', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'Failed to create user. Check logs.');
        }
    }
}
