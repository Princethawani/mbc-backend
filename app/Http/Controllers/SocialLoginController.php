<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Models\User;
use App\Services\AppleIdTokenVerifier;
use App\Services\GoogleIdTokenVerifier;
use App\Services\IdTokenVerifier;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * POST /api/social-login
 * Sign in (and auto-register) with a Google ID token or an Apple identity token. Skips OTP.
 */
class SocialLoginController extends Controller
{
    const PROVIDER_GOOGLE = 'google';
    const PROVIDER_APPLE = 'apple';

    // provider => [token verifier, users column holding the provider's user id, label]
    const PROVIDERS = [
        self::PROVIDER_GOOGLE => [GoogleIdTokenVerifier::class, 'google_id', 'Google'],
        self::PROVIDER_APPLE  => [AppleIdTokenVerifier::class, 'apple_id', 'Apple'],
    ];
    const CUSTOMER_ROLE_ID = 5;            // same as registerAPI
    const MOBILE_ROLE = 'Mobile App User'; // same as OTP verification

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider'  => 'required|string|in:' . implode(',', array_keys(self::PROVIDERS)),
            'id_token'  => 'required|string|max:4096',
            // Apple puts no name in its token and gives name / email to the app on the first sign-in only
            'name'      => 'nullable|string|max:255',
            'email'     => 'nullable|email|max:255',
            // Accepted for the mobile spec; not used (no server-side Apple token exchange)
            'authorization_code' => 'nullable|string|max:4096',
            'latitude'  => 'nullable|string',
            'longitude' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->error('Invalid request', HTTP_UNPROCESSABLE);
        }

        $provider = $request->provider;
        [$verifierClass, $idColumn, $label] = self::PROVIDERS[$provider];

        // 1-3. Verify the token and its claims; never trust client-sent identity
        try {
            /** @var IdTokenVerifier $verifier */
            $verifier = app($verifierClass);
            $claims = $verifier->verify($request->id_token);
        } catch (Exception $exception) {
            Log::info("{$label} token rejected: " . $exception->getMessage());
            return $this->error("Invalid {$label} token", HTTP_UNAUTHORIZED);
        }

        $providerUserId = (string) $claims->sub;
        $email = strtolower(trim((string) ($claims->email ?? '')));

        // Apple sends "true" / "false" as strings; FILTER_VALIDATE_BOOLEAN reads both forms
        if ($email !== '' && !filter_var($claims->email_verified ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->error("{$label} email is not verified", HTTP_UNAUTHORIZED);
        }

        // 4. Find or create
        DB::beginTransaction();
        try {
            $isNewUser = false;

            // 4.1 Existing social user (one user per provider account)
            $user = User::where($idColumn, $providerUserId)->lockForUpdate()->first();

            // Email the app sent (Apple, no email in the token): unverified, so it is only
            // stored on a new account and never used to link to an existing one
            $unverifiedEmail = null;

            if (!$user && $email === '') {
                // Google always puts the email in its token; Apple may not (email scope not granted)
                if ($provider !== self::PROVIDER_APPLE) {
                    DB::rollBack();
                    return $this->error("Unable to sign in with {$label}", HTTP_UNAUTHORIZED);
                }

                $sentEmail = strtolower(trim((string) $request->input('email', '')));
                if ($sentEmail !== '' && !User::where('email', $sentEmail)->exists()) {
                    $unverifiedEmail = $sentEmail;
                }
            }

            if (!$user && $email !== '') {
                // 4.2 Existing email user -> link only if their email is verified
                $user = User::where('email', $email)->lockForUpdate()->first();

                if ($user) {
                    if (!empty($user->{$idColumn}) && $user->{$idColumn} !== $providerUserId) {
                        DB::rollBack();
                        return $this->error("Unable to sign in with {$label}", HTTP_UNAUTHORIZED);
                    }

                    if (empty($user->email_verified_at)) {
                        DB::rollBack();
                        return $this->error("Please verify your email before linking {$label}", HTTP_FORBIDDEN);
                    }

                    // provider keeps the first social sign-in method used
                    $user->forceFill([
                        'provider' => $user->provider ?: $provider,
                        $idColumn  => $providerUserId,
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
                $name = trim((string) ($claims->name ?? $request->input('name', '')));
                $newEmail = $email !== '' ? $email : $unverifiedEmail;

                if ($name === '') {
                    $name = $newEmail ? Str::before($newEmail, '@') : "{$label} User";
                }

                $user = new User();
                $user->forceFill([
                    'name'              => $name,
                    'email'             => $newEmail,
                    // Verified only when the provider asserted it in the token
                    'email_verified_at' => $email !== '' ? Helper::Now() : null,
                    // No usable password: a random secret nobody knows
                    'password'          => Hash::make(Str::random(64)),
                    'provider'          => $provider,
                    $idColumn           => $providerUserId,
                    'country'           => '',
                    'city'              => '',
                    'status'            => ACTIVE,
                    'role'              => self::CUSTOMER_ROLE_ID,
                    'unique_id'         => uniqid('USR_'),
                ]);
            }

            // The provider has verified the address, so a linked pending account becomes active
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
            return $this->error("Unable to sign in with {$label}", HTTP_FAILED);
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
