<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * POST /api/reset-password must only work after the account owner proved access with
 * a one-time code (POST /new-auth-otp -> /otp-verification1 -> /reset-password).
 */
class ApiPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = $this->activeAppUser();
    }

    /** status isn't mass-assignable, so userWithRole() leaves it "pending". */
    private function activeAppUser(): User
    {
        $user = $this->userWithRole('Mobile App User');
        $user->forceFill(['status' => ACTIVE])->save();

        return $user;
    }

    private function requestCode(): string
    {
        $this->postJson('/api/new-auth-otp', ['action' => 'password', 'username' => $this->user->email]);

        $code = DB::table('user_pincodes')->where('username', $this->user->email)
            ->where('action', 'password')->orderByDesc('id')->value('code');
        $this->assertNotEmpty($code, 'a reset code should have been created');

        return (string) $code;
    }

    private function verify(string $code)
    {
        return $this->postJson('/api/otp-verification1', [
            'username' => $this->user->email, 'code' => $code, 'action' => 'password',
        ]);
    }

    private function reset(array $extra = [])
    {
        return $this->postJson('/api/reset-password', array_merge([
            'username' => $this->user->email, 'new_password' => 'NewSecret123',
        ], $extra));
    }

    private function passwordIs(string $password): bool
    {
        return Hash::check($password, $this->user->fresh()->password);
    }

    public function test_reset_without_a_code_is_refused()
    {
        $this->reset()->assertStatus(424)->assertJsonPath('status', 0);

        $this->assertTrue($this->passwordIs('password'), 'password must not change');
    }

    public function test_a_code_that_was_only_requested_is_not_enough()
    {
        $this->requestCode();

        $this->reset()->assertStatus(424);
        $this->assertTrue($this->passwordIs('password'));
    }

    public function test_full_flow_resets_the_password_and_signs_out_devices()
    {
        $this->user->createToken('phone');
        $code = $this->requestCode();
        $this->verify($code)->assertStatus(201)->assertJsonPath('status', 1);

        $response = $this->reset()->assertStatus(201)->assertJsonPath('status', 1)
            ->assertJsonPath('data.next_page', 'login');

        $this->assertStringNotContainsString('NewSecret123', $response->getContent(), 'the password must not be echoed back');
        $this->assertTrue($this->passwordIs('NewSecret123'));
        $this->assertSame(0, $this->user->tokens()->count(), 'existing sessions must be revoked');

        // The new password works for login
        $this->postJson('/api/login', ['username' => $this->user->email, 'password' => 'NewSecret123'])
            ->assertJsonPath('status', 1);
    }

    public function test_a_code_can_only_be_used_once()
    {
        $this->verify($this->requestCode())->assertStatus(201);
        $this->reset()->assertStatus(201);

        $this->reset(['new_password' => 'Attacker999'])->assertStatus(424);
        $this->assertTrue($this->passwordIs('NewSecret123'));
    }

    public function test_the_code_can_be_sent_with_the_reset_instead()
    {
        $code = $this->requestCode();

        $this->reset(['code' => '000000' === $code ? '111111' : '000000'])->assertStatus(424);
        $this->assertTrue($this->passwordIs('password'), 'a wrong code must not work');

        $this->reset(['code' => $code])->assertStatus(201);
        $this->assertTrue($this->passwordIs('NewSecret123'));
    }

    public function test_a_verification_older_than_ten_minutes_is_refused()
    {
        $this->verify($this->requestCode())->assertStatus(201);
        DB::table('user_pincodes')->where('username', $this->user->email)
            ->update(['updated_at' => DB::raw('NOW() - INTERVAL 11 MINUTE')]);

        $this->reset()->assertStatus(424);
        $this->assertTrue($this->passwordIs('password'));
    }

    public function test_a_code_for_another_account_does_not_work()
    {
        $other = $this->activeAppUser();
        $this->verify($this->requestCode())->assertStatus(201);

        $this->postJson('/api/reset-password', ['username' => $other->email, 'new_password' => 'NewSecret123'])
            ->assertStatus(424);
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    public function test_unknown_account_gets_the_same_answer_as_a_missing_code()
    {
        $unknown = $this->postJson('/api/reset-password', ['username' => 'nobody@example.test', 'new_password' => 'NewSecret123']);
        $noCode = $this->reset();

        $this->assertSame($noCode->json('msg'), $unknown->json('msg'));
    }

    public function test_verifying_a_password_code_through_otp_verification_keeps_the_password()
    {
        // Codes from /new-auth-otp carry no password; this used to wipe the user's password.
        $code = $this->requestCode();

        $this->postJson('/api/otp-verification', [
            'username' => $this->user->email, 'code' => $code, 'action' => 'password',
        ])->assertJsonPath('status', 1);

        $this->assertTrue($this->passwordIs('password'));
        $this->reset()->assertStatus(201);
    }

    public function test_change_password_does_not_echo_passwords()
    {
        $this->user->forceFill(['password' => Hash::make('OldSecret123')])->save();
        $token = $this->user->createToken('phone')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/change-password', ['current_password' => 'OldSecret123', 'new_password' => 'Changed12345']);

        $this->assertStringNotContainsString('OldSecret123', $response->getContent());
        $this->assertStringNotContainsString('Changed12345', $response->getContent());
    }
}
