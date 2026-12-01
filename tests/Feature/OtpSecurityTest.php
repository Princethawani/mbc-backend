<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** One-time codes are only delivered by SMS/email/push, never returned in API responses. */
class OtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_response_does_not_contain_the_code()
    {
        Mail::fake();
        $this->seedRoles();

        $response = $this->postJson('/api/register', [
            'name' => 'Otp Person', 'email' => 'otp.person@example.test', 'password' => 'Passw0rd!1',
            'country' => 'MW', 'city' => 'Lilongwe', 'gender' => 'female', 'dob' => '1995-01-01',
        ]);

        $code = DB::table('user_pincodes')->where('username', 'otp.person@example.test')->value('code');
        $this->assertNotEmpty($code, 'a code should have been created: ' . $response->getContent());
        $this->assertStringNotContainsString((string) $code, $response->getContent());
        $this->assertFalse((bool) $response->json('data.autofill'));
    }

    public function test_password_reset_code_is_not_returned()
    {
        Mail::fake();
        $user = $this->userWithRole('Mobile App User');

        $response = $this->postJson('/api/new-auth-otp', ['action' => 'password', 'username' => $user->email]);

        $code = DB::table('user_pincodes')->where('username', $user->email)->orderByDesc('id')->value('code');
        $this->assertNotEmpty($code, 'a code should have been created: ' . $response->getContent());
        $this->assertStringNotContainsString((string) $code, $response->getContent());
    }
}
