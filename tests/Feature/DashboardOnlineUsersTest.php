<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Dashboard "Users Online" card. DatabaseTransactions (rolled back), NOT RefreshDatabase. */
class DashboardOnlineUsersTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $name, $lastSeen = null): User
    {
        $user = new User();
        $user->forceFill([
            'name' => $name, 'email' => 'dash-' . strtolower(Str::random(10)) . '@example.com',
            'password' => bcrypt('secret123'), 'country' => 'MW', 'city' => 'Blantyre',
            'status' => ACTIVE, 'role' => 5, 'last_seen_at' => $lastSeen,
        ])->save();

        return $user;
    }

    public function test_online_users_json()
    {
        DB::table('users')->update(['last_seen_at' => null]);
        $admin = $this->makeUser('Admin');
        $this->seedRoles();
        $admin->assignRole('Super Admin'); // portal routes require a staff role
        $this->makeUser('Online <b>Alice</b>', now()->subSeconds(30));
        $this->makeUser('Stale Bob', now()->subMinutes(10));

        $res = $this->actingAs($admin)->getJson('/dashboard/online-users');

        $res->assertOk()
            ->assertJsonPath('online', 1)
            ->assertJsonPath('total', User::count())
            ->assertJsonPath('offline', User::count() - 1)
            ->assertJsonPath('window_minutes', 2)
            ->assertJsonPath('recent.0.name', 'Online <b>Alice</b>')
            ->assertJsonPath('recent.0.online', true)
            ->assertJsonPath('recent.1.name', 'Stale Bob')
            ->assertJsonPath('recent.1.online', false);
    }

    public function test_online_users_requires_login()
    {
        $this->getJson('/dashboard/online-users')->assertStatus(401);
    }

    public function test_dashboard_page_renders_online_card()
    {
        $admin = $this->makeUser('Admin');
        $this->seedRoles();
        $admin->assignRole('Super Admin'); // portal routes require a staff role

        // Same session data LoginResponse puts in place on a real web login
        $session = ['user_session' => ['details' => [
            'id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'phone' => $admin->phone,
            'roles' => collect(['Super Admin']), 'primary_role' => 'Super Admin',
        ], 'filters' => []]];

        $res = $this->actingAs($admin)->withSession($session)->get('/dashboard');

        $res->assertOk()
            ->assertSee('Users Online', false)
            ->assertSee('id="onlineUsersRecent"', false)
            ->assertSee(route('dashboard.online-users'), false);
    }
}
