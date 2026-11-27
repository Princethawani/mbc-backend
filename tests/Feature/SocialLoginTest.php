<?php

namespace Tests\Feature;

use App\Models\User;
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
 * Google is faked: tokens are signed with a local RSA key whose public JWK is
 * served from a faked Google JWKS endpoint.
 */
class SocialLoginTest extends TestCase
{
    use DatabaseTransactions;

    const CLIENT_ID = 'test-android-client.apps.googleusercontent.com';
    const KID = 'test-kid';

    private $privateKey;
    private $otherPrivateKey;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.client_ids' => [self::CLIENT_ID]]);
        Cache::forget(GoogleIdTokenVerifier::CACHE_KEY);

        $this->privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->otherPrivateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        $details = openssl_pkey_get_details($this->privateKey)['rsa'];
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');

        Http::fake([
            GoogleIdTokenVerifier::JWKS_URL => Http::response(['keys' => [[
                'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => self::KID,
                'n' => $b64($details['n']), 'e' => $b64($details['e']),
            ]]], 200, ['Cache-Control' => 'public, max-age=3600']),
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

    /** 9. Logout works for social users */
    public function test_logout_works_for_social_users()
    {
        $token = $this->socialLogin($this->token())->json('data.access_token');

        $this->withToken($token)->postJson('/api/logout')->assertStatus(201)->assertJsonPath('status', 1);
    }
}
