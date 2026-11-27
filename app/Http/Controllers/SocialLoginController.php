<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Models\User;
use App\Services\GoogleIdTokenVerifier;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * POST /api/social-login
 * Sign in (and auto-register) with a Google ID token. Skips OTP.
 */
class SocialLoginController extends Controller
{
    const PROVIDER_GOOGLE = 'google';
    const CUSTOMER_ROLE_ID = 5;            // same as registerAPI
    const MOBILE_ROLE = 'Mobile App User'; // same as OTP verification

    public function login(Request $request, GoogleIdTokenVerifier $verifier)
    {
        $validator = Validator::make($request->all(), [
            'provider'  => 'required|string|in:' . self::PROVIDER_GOOGLE,
            'id_token'  => 'required|string|max:4096',
            'latitude'  => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error('Invalid request', HTTP_UNPROCESSABLE);
        }

        // 1-3. Verify the token and its claims; never trust client-sent identity
        try {
            $claims = $verifier->verify($request->id_token);
        } catch (Exception $exception) {
            Log::info('Google token rejected: ' . $exception->getMessage());
            return $this->error('Invalid Google token', HTTP_UNAUTHORIZED);
        }

        $googleId = (string) $claims->sub;
        $email = strtolower(trim((string) ($claims->email ?? '')));

        if ($email === '') {
            return $this->error('Unable to sign in with Google', HTTP_UNAUTHORIZED);
        }

        if (!filter_var($claims->email_verified ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->error('Google email is not verified', HTTP_UNAUTHORIZED);
        }

        // 4. Find or create
        DB::beginTransaction();
        try {
            $isNewUser = false;

            // 4.1 Existing social user
            $user = User::where('provider', self::PROVIDER_GOOGLE)
                ->where('google_id', $googleId)
                ->lockForUpdate()
                ->first();

            if (!$user) {
                // 4.2 Existing email user -> link only if their email is verified
                $user = User::where('email', $email)->lockForUpdate()->first();

                if ($user) {
                    if (!empty($user->google_id) && $user->google_id !== $googleId) {
                        DB::rollBack();
                        return $this->error('Unable to sign in with Google', HTTP_UNAUTHORIZED);
                    }

                    if (empty($user->email_verified_at)) {
                        DB::rollBack();
                        return $this->error('Please verify your email before linking Google', HTTP_FORBIDDEN);
                    }

                    $user->forceFill([
                        'provider'  => self::PROVIDER_GOOGLE,
                        'google_id' => $googleId,
                    ]);
                }
            }

            if ($user && $user->status === INACTIVE) {
                DB::rollBack();
                return $this->error('Account unavailable', HTTP_FORBIDDEN);
            }

            // 4.3 New user
            if (!$user) {
                $isNewUser = true;
                $name = trim((string) ($claims->name ?? ''));

                $user = new User();
                $user->forceFill([
                    'name'              => $name !== '' ? $name : Str::before($email, '@'),
                    'email'             => $email,
                    'email_verified_at' => Helper::Now(),
                    // No usable password: a random secret nobody knows
                    'password'          => Hash::make(Str::random(64)),
                    'provider'          => self::PROVIDER_GOOGLE,
                    'google_id'         => $googleId,
                    'country'           => '',
                    'city'              => '',
                    'status'            => ACTIVE,
                    'role'              => self::CUSTOMER_ROLE_ID,
                    'unique_id'         => uniqid('USR_'),
                ]);
            }

            // Google has verified the address, so a linked pending account becomes active
            if ($user->status !== ACTIVE) {
                $user->status = ACTIVE;
            }

            // 5. Issue the normal app session (same as loginAPI)
            $user->total_app_logins = (int) $user->total_app_logins + 1;
            $user->save();

            if ($user->getRoleNames()->isEmpty()) {
                try {
                    $user->assignRole(self::MOBILE_ROLE);
                } catch (\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
                    Log::warning('Role "' . self::MOBILE_ROLE . '" does not exist; social user created without a role');
                }
            }

            $access_token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();
        } catch (Exception $exception) {
            DB::rollBack();
            Log::error('Social login failed: ' . $exception->getMessage());
            return $this->error('Unable to sign in with Google', HTTP_FAILED);
        }

        // 6. Login-shaped response + onboarding flags
        $token_type = 'Bearer';
        $session_token = "{$token_type} {$access_token}";
        $headers = [
            'Accept'        => 'application/json',
            'Authorization' => $session_token,
        ];
        $role_type = (int) $user->role === 4 ? 'Mobile Admin' : 'Customer';
        $is_new_user = $isNewUser;
        $needs_country = trim((string) $user->country) === '';

        $data = compact('headers', 'role_type', 'access_token', 'token_type', 'session_token', 'is_new_user', 'needs_country');

        return Helper::APIResponse(1, 'Success', HTTP_SUCCESS, $data);
    }

    private function error(string $message, int $code)
    {
        return response()->json(['status' => 0, 'msg' => $message, 'data' => null], $code);
    }
}
