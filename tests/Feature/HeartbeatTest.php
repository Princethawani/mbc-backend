<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * POST /api/heartbeat — uses DatabaseTransactions (rolled back), NOT RefreshDatabase.
 */
class HeartbeatTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Heartbeat User', 'email' => 'hb-' . strtolower(Str::random(10)) . '@example.com',
            'password' => bcrypt('secret123'), 'country' => 'MW', 'city' => 'Blantyre',
            'status' => ACTIVE, 'role' => 5,
        ])->save();

        return $user;
    }

    public function test_heartbeat_requires_auth()
    {
        $this->postJson('/api/heartbeat')->assertStatus(401);
    }

    public function test_heartbeat_marks_user_online_without_touching_updated_at()
    {
        $user = $this->makeUser();
        $updatedAt = $user->fresh()->updated_at;
        $this->assertFalse($user->fresh()->is_online);

        Sanctum::actingAs($user);
        $this->travel(5)->seconds();

        $this->postJson('/api/heartbeat')
            ->assertOk()
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.next_heartbeat_in', 60)
            ->assertJsonStructure(['data' => ['last_seen_at']]);

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->last_seen_at);
        $this->assertTrue($fresh->is_online);
        $this->assertEquals((string) $updatedAt, (string) $fresh->updated_at);
        $this->assertTrue(User::online()->whereKey($user->id)->exists());
    }

    public function test_user_goes_offline_after_window()
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);
        $this->postJson('/api/heartbeat')->assertOk();

        $this->travel(User::ONLINE_WINDOW_SECONDS + 1)->seconds();

        $this->assertFalse($user->fresh()->is_online);
        $this->assertFalse(User::online()->whereKey($user->id)->exists());
    }
}
