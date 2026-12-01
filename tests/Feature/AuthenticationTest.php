<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_staff_can_authenticate_using_the_login_screen()
    {
        $user = $this->userWithRole('Newsroom');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_accounts_without_a_portal_role_cannot_sign_in()
    {
        foreach ([null, 'Mobile App User'] as $role) {
            $user = $this->userWithRole($role);

            $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

            $this->assertGuest();
            $response->assertRedirect('/login');
            $response->assertSessionHas('status');
        }
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }
}
