<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccountDeletionConfirmation;

class DeleteAccountController extends Controller
{
    //
    public  function delete() {

        return view('delete-accounts.index');
    }
    public function get_email(Request $request) {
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

        if($user) {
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

}
