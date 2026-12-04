<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AppleIdTokenVerifier;
use App\Services\GoogleIdTokenVerifier;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * POST /api/social-login
 *
 * Uses DatabaseTransactions (rolled back after each test), NOT RefreshDatabase.
 * Google and Apple are faked: tokens are signed with a local RSA key whose public
 * JWK is served from faked Google / Apple JWKS endpoints.
 */
class SocialLoginTest extends TestCase
{
    use DatabaseTransactions;

    const CLIENT_ID = 'test-android-client.apps.googleusercontent.com';
    const APPLE_CLIENT_ID = 'mw.co.mbc.app';
    const KID = 'test-kid';

    private $privateKey;
    private $otherPrivateKey;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_ids' => [self::CLIENT_ID],
            'services.apple.client_ids' => [self::APPLE_CLIENT_ID],
        ]);
        Cache::forget(GoogleIdTokenVerifier::CACHE_KEY);
        Cache::forget(AppleIdTokenVerifier::CACHE_KEY);

        $this->privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->otherPrivateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        $details = openssl_pkey_get_details($this->privateKey)['rsa'];
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');

        $jwks = ['keys' => [[
            'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => self::KID,
            'n' => $b64($details['n']), 'e' => $b64($details['e']),
        ]]];

        Http::fake([
            GoogleIdTokenVerifier::JWKS_URL => Http::response($jwks, 200, ['Cache-Control' => 'public, max-age=3600']),
            AppleIdTokenVerifier::JWKS_URL => Http::response($jwks, 200),
        ]);
    }

    private function token(array $overrides = [], $key = null): string
    {
        openssl_pkey_export($key ?: $this->privateKey, $pem);

        $claims = array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => 'google-' . Str::random(16),
            'email' => strtolower(Str::random(10)) . '@example.com',
            'email_verified' => true,
            'name' => 'Google Tester',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $overrides);

        return JWT::encode($claims, $pem, 'RS256', self::KID);
    }

    private function socialLogin(string $idToken)
    {
        return $this->postJson('/api/social-login', ['provider' => 'google', 'id_token' => $idToken]);
    }

    /** Apple identity token: no name claim; email_verified is a string */
    private function appleToken(array $overrides = [], $key = null): string
    {
        return $this->token(array_merge([
            'iss' => 'https://appleid.apple.com',
            'aud' => self::APPLE_CLIENT_ID,
            'sub' => '001234.' . Str::random(32) . '.1234',
            'email_verified' => 'true',
            'is_private_email' => 'false',
            'name' => null,
        ], $overrides), $key);
    }

    private function appleLogin(string $idToken, array $extra = [])
    {
        return $this->postJson('/api/social-login', array_merge(['provider' => 'apple', 'id_token' => $idToken], $extra));
    }

    private function makeEmailUser(string $email, bool $verified, string $status = ACTIVE): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Email User', 'email' => $email, 'password' => bcrypt('secret123'),
            'country' => 'MW', 'city' => 'Blantyre', 'gender' => 'male', 'dob' => '1990-01-01',
            'status' => $status, 'role' => 5,
            'email_verified_at' => $verified ? now() : null,
        ])->save();

        return $user;
    }

    /** 1. Brand-new Google user */
    public function test_new_google_user_is_created_and_needs_country()
    {
        $email = 'new-' . strtolower(Str::random(8)) . '@example.com';
        $response = $this->socialLogin($this->token(['sub' => 'sub-new-1', 'email' => $email]));

        $response->assertStatus(201)
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.is_new_user', true)
            ->assertJsonPath('data.needs_country', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['access_token', 'session_token', 'headers' => ['Accept', 'Authorization']]]);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertSame('google', $user->provider);
        $this->assertSame('sub-new-1', $user->google_id);
        $this->assertSame('', $user->country);
        $this->assertSame(ACTIVE, $user->status);
        $this->assertNotNull($user->email_verified_at);
    }

    /** 2 + 3 + 4. Country gate, optional fields skipped, returning user */
    public function test_after_setting_country_returning_user_does_not_need_country()
    {
        $idToken = $this->token(['sub' => 'sub-return-1']);
        $token = $this->socialLogin($idToken)->json('data.access_token');

        // Profile tolerates empty country and returns a parseable email_verified_at
        $profile = $this->withToken($token)->getJson('/api/get-user-profile');
        $profile->assertStatus(201)->assertJsonPath('data.profile.country', '');
        $this->assertNotFalse(strtotime($profile->json('data.profile.email_verified_at')));

        // Each real HTTP request loads a fresh user; tests reuse the guard's cached
        // user (which get-user-profile decorated with a non-column "paid" attribute)
        $this->app['auth']->forgetGuards();

        // Country-only update (all other fields skipped)
        $this->withToken($token)->postJson('/api/update-profile', ['country' => 'mw'])
            ->assertStatus(201)->assertJsonPath('status', 1);

        $this->assertSame('MW', User::where('google_id', 'sub-return-1')->value('country'));

        $this->socialLogin($idToken)
            ->assertStatus(201)
            ->assertJsonPath('data.is_new_user', false)
            ->assertJsonPath('data.needs_country', false);

        $this->assertSame(1, User::where('google_id', 'sub-return-1')->count());
    }

    /** 5. Existing verified email user is linked, no duplicate */
    public function test_existing_verified_email_user_is_linked()
    {
        $email = 'verified-' . strtolower(Str::random(8)) . '@example.com';
        $existing = $this->makeEmailUser($email, true);

        $this->socialLogin($this->token(['sub' => 'sub-link-1', 'email' => strtoupper($email)]))
            ->assertStatus(201)
            ->assertJsonPath('data.is_new_user', false)
            ->assertJsonPath('data.needs_country', false);

        $this->assertSame(1, User::where('email', $email)->count());
        $existing->refresh();
        $this->assertSame('google', $existing->provider);
        $this->assertSame('sub-link-1', $existing->google_id);
    }

    /** 6. Existing unverified email user is rejected, no duplicate */
    public function test_existing_unverified_email_user_is_rejected()
    {
        $email = 'unverified-' . strtolower(Str::random(8)) . '@example.com';
        $existing = $this->makeEmailUser($email, false, PENDING);

        $this->socialLogin($this->token(['email' => $email]))
            ->assertStatus(403)
            ->assertExactJson(['status' => 0, 'msg' => 'Please verify your email before linking Google', 'data' => null]);

        $this->assertSame(1, User::where('email', $email)->count());
        $this->assertNull($existing->fresh()->google_id);
    }

    /** 7. Invalid signature / expired / wrong audience / wrong issuer */
    public function test_invalid_tokens_are_rejected()
    {
        $cases = [
            'bad signature' => $this->token([], $this->otherPrivateKey),
            'expired' => $this->token(['iat' => time() - 7200, 'exp' => time() - 3600]),
            'wrong audience' => $this->token(['aud' => 'someone-else.apps.googleusercontent.com']),
            'wrong issuer' => $this->token(['iss' => 'https://evil.example.com']),
            'garbage' => 'not-a-jwt',
        ];

        foreach ($cases as $label => $idToken) {
            $this->socialLogin($idToken)
                ->assertStatus(401)
                ->assertJsonPath('msg', 'Invalid Google token', $label);
        }
    }

    /** 8. Unverified Google email */
    public function test_unverified_google_email_is_rejected()
    {
        $email = 'gunverified-' . strtolower(Str::random(8)) . '@example.com';

        $this->socialLogin($this->token(['email' => $email, 'email_verified' => false]))
            ->assertStatus(401)
            ->assertJsonPath('msg', 'Google email is not verified');

        $this->assertSame(0, User::where('email', $email)->count());
    }

    public function test_missing_email_and_bad_request_are_rejected()
    {
        $this->socialLogin($this->token(['email' => '']))
            ->assertStatus(401)->assertJsonPath('msg', 'Unable to sign in with Google');

        $this->postJson('/api/social-login', ['provider' => 'facebook', 'id_token' => 'x'])
            ->assertStatus(422)->assertJsonPath('msg', 'Invalid request');

        $this->postJson('/api/social-login', ['provider' => 'google'])
            ->assertStatus(422)->assertJsonPath('msg', 'Invalid request');
    }

    public function test_inactive_account_is_unavailable()
    {
        $email = 'inactive-' . strtolower(Str::random(8)) . '@example.com';
        $this->makeEmailUser($email, true, INACTIVE);

        $this->socialLogin($this->token(['email' => $email]))
            ->assertStatus(403)->assertJsonPath('msg', 'Account unavailable');
    }

    /** Country gate: PATCH /api/profile/country */
    public function test_patch_country_completes_onboarding()
    {
        $idToken = $this->token(['sub' => 'sub-country-1']);
        $token = $this->socialLogin($idToken)->json('data.access_token');

        $this->withToken($token)->patchJson('/api/profile/country', ['country' => 'mw'])
            ->assertStatus(201)
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.needs_country', false)
            ->assertJsonPath('data.profile.country', 'MW');

        $this->app['auth']->forgetGuards();

        $this->socialLogin($idToken)
            ->assertJsonPath('data.is_new_user', false)
            ->assertJsonPath('data.needs_country', false);
    }

    public function test_patch_country_validates_and_requires_auth()
    {
        $this->patchJson('/api/profile/country', ['country' => 'MW'])->assertStatus(401);

        $token = $this->socialLogin($this->token())->json('data.access_token');

        foreach ([[], ['country' => ''], ['country' => 'M'], ['country' => 'MALAWI'], ['country' => "M'1"]] as $body) {
            $this->withToken($token)->patchJson('/api/profile/country', $body)
                ->assertStatus(422)->assertJsonPath('status', 0);
        }
    }

    /** Apple: new user gets the name the app sends, and the Apple id */
    public function test_new_apple_user_is_created_with_name_from_request()
    {
        $email = 'apple-' . strtolower(Str::random(8)) . '@privaterelay.appleid.com';

        $this->appleLogin($this->appleToken(['sub' => 'apple-sub-new', 'email' => $email]), ['name' => 'Apple Tester'])
            ->assertStatus(201)
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.is_new_user', true)
            ->assertJsonPath('data.needs_country', true);

        $user = User::where('email', $email)->first();
        $this->assertSame('apple', $user->provider);
        $this->assertSame('apple-sub-new', $user->apple_id);
        $this->assertNull($user->google_id);
        $this->assertSame('Apple Tester', $user->name);
        $this->assertSame(ACTIVE, $user->status);
    }

    /** Apple: later sign-ins may carry no email; the Apple id is enough */
    public function test_returning_apple_user_signs_in_without_email()
    {
        $email = 'apple-' . strtolower(Str::random(8)) . '@example.com';
        $this->appleLogin($this->appleToken(['sub' => 'apple-sub-return', 'email' => $email]))->assertStatus(201);

        $this->appleLogin($this->appleToken(['sub' => 'apple-sub-return', 'email' => null, 'email_verified' => null]))
            ->assertStatus(201)
            ->assertJsonPath('data.is_new_user', false);

        $this->assertSame(1, User::where('apple_id', 'apple-sub-return')->count());
    }

    /** Apple without email scope: account is keyed on the Apple id alone */
    public function test_new_apple_user_without_email_is_created()
    {
        $this->appleLogin($this->appleToken(['sub' => 'apple-sub-noemail', 'email' => null, 'email_verified' => null]), [
            'authorization_code' => 'c' . Str::random(40),
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.is_new_user', true)
            ->assertJsonPath('data.needs_country', true);

        $token = User::where('apple_id', 'apple-sub-noemail')->first()->createToken('t')->plainTextToken;
        $this->withToken($token)->getJson('/api/get-user-profile')
            ->assertStatus(201)->assertJsonPath('data.profile.email', null);

        $user = User::where('apple_id', 'apple-sub-noemail')->first();
        $this->assertNull($user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('Apple User', $user->name);
    }

    /** Email sent by the app (not in the token) is kept, but unverified */
    public function test_apple_email_from_request_is_stored_unverified()
    {
        $email = 'sent-' . strtolower(Str::random(8)) . '@example.com';

        $this->appleLogin($this->appleToken(['sub' => 'apple-sub-sent', 'email' => null, 'email_verified' => null]), [
            'email' => strtoupper($email), 'name' => 'Sent Name',
        ])->assertStatus(201)->assertJsonPath('data.is_new_user', true);

        $user = User::where('apple_id', 'apple-sub-sent')->first();
        $this->assertSame($email, $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('Sent Name', $user->name);
    }

    /** An email the app sends never links to (takes over) an existing account */
    public function test_apple_email_from_request_does_not_link_existing_account()
    {
        $email = 'victim-' . strtolower(Str::random(8)) . '@example.com';
        $victim = $this->makeEmailUser($email, true);

        $this->appleLogin($this->appleToken(['sub' => 'apple-sub-attacker', 'email' => null, 'email_verified' => null]), [
            'email' => $email,
        ])->assertStatus(201)->assertJsonPath('data.is_new_user', true);

        $this->assertNull($victim->fresh()->apple_id);
        $this->assertNull(User::where('apple_id', 'apple-sub-attacker')->value('email'));
        $this->assertSame(1, User::where('email', $email)->count());
    }

    public function test_google_token_without_email_is_still_rejected()
    {
        $this->socialLogin($this->token(['email' => null]))
            ->assertStatus(401)->assertJsonPath('msg', 'Unable to sign in with Google');
    }

    /** Apple: a Google user with the same email gets Apple linked, no duplicate */
    public function test_apple_links_to_existing_google_user()
    {
        $email = 'both-' . strtolower(Str::random(8)) . '@example.com';
        $this->socialLogin($this->token(['sub' => 'google-both', 'email' => $email]))->assertStatus(201);

        $this->appleLogin($this->appleToken(['sub' => 'apple-both', 'email' => $email]))
            ->assertStatus(201)->assertJsonPath('data.is_new_user', false);

        $user = User::where('email', $email)->first();
        $this->assertSame(1, User::where('email', $email)->count());
        $this->assertSame('google', $user->provider);
        $this->assertSame('google-both', $user->google_id);
        $this->assertSame('apple-both', $user->apple_id);

        // Both providers keep working
        $this->socialLogin($this->token(['sub' => 'google-both', 'email' => $email]))->assertStatus(201);
        $this->appleLogin($this->appleToken(['sub' => 'apple-both', 'email' => null]))->assertStatus(201);
    }

    public function test_invalid_apple_tokens_are_rejected()
    {
        $cases = [
            'bad signature' => $this->appleToken([], $this->otherPrivateKey),
            'expired' => $this->appleToken(['iat' => time() - 7200, 'exp' => time() - 3600]),
            'wrong audience' => $this->appleToken(['aud' => 'com.someone.else']),
            'google token' => $this->token(),
            'garbage' => 'not-a-jwt',
        ];

        foreach ($cases as $label => $idToken) {
            $this->appleLogin($idToken)
                ->assertStatus(401)
                ->assertJsonPath('msg', 'Invalid Apple token', $label);
        }
    }

    public function test_unverified_apple_email_is_rejected()
    {
        $this->appleLogin($this->appleToken(['email_verified' => 'false']))
            ->assertStatus(401)->assertJsonPath('msg', 'Apple email is not verified');
    }

    /** 9. Logout works for social users */
    public function test_logout_works_for_social_users()
    {
        $token = $this->socialLogin($this->token())->json('data.access_token');

        $this->withToken($token)->postJson('/api/logout')->assertStatus(201)->assertJsonPath('status', 1);
    }
}
