<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Mail\AccountDeletionConfirmation;

class DeleteAccountController extends Controller
{
    /* ------------------------------------------------------------------
     |  Web flow (routes/web.php)
     * ------------------------------------------------------------------ */

    public function delete()
    {
        return view('delete-accounts.index');
    }

    public function get_email(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->with('error', 'Invalid email address. Please try again.');
        }

        // Generate a dynamic token for the deletion link
        $token = bin2hex(random_bytes(32));

        // Store the token and user_id in the delete_account_requests table
        DB::table('delete_account_requests')->insert([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        // Send the dynamic link to the user's email
        Mail::to($user->email)->send(new AccountDeletionConfirmation($token));

        return redirect()->route('delete-account')->with('success', 'A confirmation link has been sent to your email. Please check your inbox.');
    }

    public function showConfirmAccountDeletion($token)
    {
        $request = DB::table('delete_account_requests')->where('token', $token)->first();

        if (!$request || $request->status === 'deleted' || $this->isLinkExpired($request)) {
            return redirect()->route('delete-account')->with('error', 'Invalid or expired link. Please request a new confirmation link.');
        }

        return view('delete-accounts.confirm', compact('token'));
    }

    public function confirmAccountDeletion(Request $request, $token)
    {
        $request->validate([
            'confirmation_code' => 'required',
        ]);

        $request = DB::table('delete_account_requests')->where('token', $token)->first();

        if (!$request || $request->status === 'deleted' || $this->isLinkExpired($request)) {
            return redirect()->route('delete-account')->with('error', 'Invalid or expired link. Please request a new confirmation link.');
        }

        $user = User::find($request->user_id);

        if ($user) {
            DB::table('users')->where('id', $request->user_id)->update(['status' => 'inactive']);
            DB::table('delete_account_requests')->where('token', $token)->update(['status' => 'deleted']);

            return redirect()->route('delete-account')->with('success', 'Account deleted successfully.');
        }

        return back()->with('error', 'Invalid confirmation code. Please try again.');
    }

    private function isLinkExpired($request)
    {
        return now()->diffInMinutes($request->created_at) > 5;
    }

    /* ------------------------------------------------------------------
     |  Mobile API (routes/api.php, auth:sanctum)
     * ------------------------------------------------------------------ */

    /**
     * Delete the authenticated user's account.
     */
    public function deleteAccount(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in again.',
                'status' => 0
            ], 401);
        }

        DB::beginTransaction();

        try {
            // Backup user data before deletion
            DB::table('deleted_users')->insert([
                'id' => $user->id,
                'role' => $user->role,
                'name' => $user->name,
                'gender' => $user->gender,
                'dob' => $user->dob,
                'phone' => $user->phone,
                'age' => $user->age,
                'city' => $user->city,
                'country' => $user->country,
                'phone_verified_at' => $user->phone_verified_at,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'password' => $user->password,
                'two_factor_secret' => $user->two_factor_secret,
                'two_factor_recovery_codes' => $user->two_factor_recovery_codes,
                'two_factor_confirmed_at' => $user->two_factor_confirmed_at,
                'remember_token' => $user->remember_token,
                'current_team_id' => $user->current_team_id,
                'profile_photo_path' => $user->profile_photo_path,
                'unique_id' => $user->unique_id,
                'firebase_token' => $user->firebase_token,
                'total_web_logins' => $user->total_web_logins,
                'total_app_logins' => $user->total_app_logins,
                'status' => 0, // mark as deleted
                'created_at' => $user->created_at,
                'updated_at' => now(),
            ]);

            // Delete all related records
            DB::table('comments')->where('userId', $user->id)->delete();
            DB::table('reactions')->where('userId', $user->id)->delete();
            DB::table('news_reactions')->where('userId', $user->id)->delete();
            DB::table('news_comments_reactions')->where('userId', $user->id)->delete();
            DB::table('replies')->where('userId', $user->id)->delete();

            // Delete uploaded profile photo if exists
            if ($user->profile_photo_path && Storage::exists($user->profile_photo_path)) {
                Storage::delete($user->profile_photo_path);
            }

            // Delete access tokens (if using Sanctum or Passport)
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            // Finally, delete user record
            $user->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Account and all related data deleted successfully.',
                'status' => 1
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete account. Please try again.',
                'error' => $e->getMessage(),
                'status' => 0
            ], 500);
        }
    }
}
