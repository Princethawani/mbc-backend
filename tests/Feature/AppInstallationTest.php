<?php

namespace Tests\Feature;

use App\Models\AppInstallation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * POST /api/register-app-installation — uses DatabaseTransactions (rolled back), NOT RefreshDatabase.
 */
class AppInstallationTest extends TestCase
{
    use DatabaseTransactions;

    private function device(array $overrides = []): array
    {
        return array_merge([
            'serial' => 'test-' . Str::random(12),
            'platform' => 'android',
            'brand' => 'samsung',
            'model' => 'SM-A145F',
            'app_version' => '2.0.0',
            'os_version' => '14',
        ], $overrides);
    }

    private function makeUser(): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Install User', 'email' => 'inst-' . strtolower(Str::random(10)) . '@example.com',
            'password' => bcrypt('secret123'), 'country' => 'MW', 'city' => 'Blantyre',
            'status' => ACTIVE, 'role' => 5,
        ])->save();

        return $user;
    }

    public function test_new_device_is_recorded()
    {
        $device = $this->device();

        $response = $this->postJson('/api/register-app-installation', $device)
            ->assertStatus(201)
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.payload.serial', $device['serial']);

        $row = AppInstallation::where('serial_code', $device['serial'])->first();
        $this->assertNotNull($row);
        $response->assertJsonPath('data.installation_id', $row->id);
        $this->assertSame('2.0.0', $row->first_app_version);
        $this->assertSame(1, $row->open_count);
        $this->assertNotNull($row->last_seen_at);
        $this->assertNull($row->user_id);
    }

    public function test_same_device_updates_its_row_instead_of_adding_one()
    {
        $device = $this->device();
        $this->postJson('/api/register-app-installation', $device)->assertStatus(201);

        $this->travel(2)->days();
        $this->postJson('/api/register-app-installation', array_merge($device, ['app_version' => '2.1.0', 'os_version' => '15']))
            ->assertStatus(201);

        $rows = AppInstallation::where('serial_code', $device['serial'])->get();
        $this->assertCount(1, $rows);
        $row = $rows->first();
        $this->assertSame(2, $row->open_count);
        $this->assertSame('2.1.0', $row->app_version);
        $this->assertSame('15', $row->os_version);
        $this->assertSame('2.0.0', $row->first_app_version);
        $this->assertTrue($row->last_seen_at->isToday());
    }

    public function test_signed_in_call_links_the_device_and_keeps_it_after_sign_out()
    {
        $device = $this->device();
        $user = $this->makeUser();

        Sanctum::actingAs($user);
        $this->postJson('/api/register-app-installation', $device)->assertStatus(201);
        $this->assertSame($user->id, (int) AppInstallation::where('serial_code', $device['serial'])->value('user_id'));

        // Signed out (no token): the last known owner stays
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/register-app-installation', $device)->assertStatus(201);
        $this->assertSame($user->id, (int) AppInstallation::where('serial_code', $device['serial'])->value('user_id'));
    }

    public function test_long_values_are_cut_to_fit_instead_of_failing()
    {
        $device = $this->device(['brand' => str_repeat('b', 60), 'os_version' => str_repeat('9', 40)]);

        $this->postJson('/api/register-app-installation', $device)->assertStatus(201);

        $row = AppInstallation::where('serial_code', $device['serial'])->first();
        $this->assertSame(30, strlen($row->brand));
        $this->assertSame(20, strlen($row->os_version));
    }

    public function test_missing_fields_are_rejected()
    {
        $this->postJson('/api/register-app-installation', ['serial' => 'x'])
            ->assertStatus(422)
            ->assertJsonPath('status', 0);
    }

    public function test_one_device_is_rate_limited()
    {
        $device = $this->device();
        RateLimiter::clear(md5('app-installations' . '127.0.0.1|' . $device['serial']));

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/register-app-installation', $device)->assertStatus(201);
        }
        $this->postJson('/api/register-app-installation', $device)->assertStatus(429);

        // A different device on the same IP is not blocked
        $this->postJson('/api/register-app-installation', $this->device())->assertStatus(201);
    }
}
