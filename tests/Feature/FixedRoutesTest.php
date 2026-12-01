<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Routes that previously pointed at missing controller methods / models.
 * DatabaseTransactions (rolled back), NOT RefreshDatabase.
 */
class FixedRoutesTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(array $attrs = []): User
    {
        $user = new User();
        $user->forceFill(array_merge([
            'name' => 'Route Tester', 'email' => 'rt-' . strtolower(Str::random(10)) . '@example.com',
            'password' => bcrypt('secret123'), 'country' => 'MW', 'city' => 'Blantyre',
            'status' => ACTIVE, 'role' => 5,
        ], $attrs))->save();

        return $user;
    }

    private function makeTransaction(User $user, array $attrs = []): Transaction
    {
        $tx = new Transaction();
        $tx->forceFill(array_merge([
            'reference' => 'TEST' . strtoupper(Str::random(12)), 'amount' => 100, 'currency_code' => 'MWK',
            'channel' => 'airtel-money', 'source_account' => '+265999000000', 'payer_user_id' => $user->id,
            'tier_duration' => 1, 'tier_type' => 'months', 'is_sandbox' => false, 'status' => 'pending',
        ], $attrs))->save();

        return $tx;
    }

    private function adminSession(User $admin): array
    {
        return ['user_session' => ['details' => [
            'id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'phone' => $admin->phone,
            'roles' => collect(['Super Admin']), 'primary_role' => 'Super Admin',
        ], 'filters' => []]];
    }

    /* ---------------- API ---------------- */

    public function test_available_countries()
    {
        $this->getJson('/api/available-countries')
            ->assertOk()
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.0.code', 'MW');
    }

    public function test_subscription_status_and_transactions()
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $this->makeTransaction($user, ['status' => 'success']);
        $this->makeTransaction($other);
        Sanctum::actingAs($user);

        $this->getJson('/api/check-user-subscription-status')
            ->assertOk()
            ->assertJsonPath('status', 1)
            ->assertJsonStructure(['data' => ['paid', 'subscription']]);

        $res = $this->postJson('/api/payment/user/transactions')->assertOk()->assertJsonPath('data.total', 1);
        $this->assertSame('success', $res->json('data.transactions.0.status'));
    }

    public function test_payment_callback_creates_subscription()
    {
        $user = $this->makeUser();
        $tx = $this->makeTransaction($user);

        $this->postJson('/api/payment/service/airtelmoney/callback/mibawa', ['transaction' => [
            'id' => $tx->reference, 'status_code' => 'TS', 'airtel_money_id' => 'MP123', 'message' => 'ok',
        ]])->assertOk()->assertJsonPath('status', 1);

        $this->assertSame('success', $tx->fresh()->status);
        $subscription = Subscription::where('transaction_id', $tx->id)->first();
        $this->assertNotNull($subscription);
        $this->assertSame($user->id, (int) $subscription->user_id);
        $this->assertTrue($subscription->end_date->gt(now()->addDays(29)));

        Sanctum::actingAs($user);
        $this->getJson('/api/check-user-subscription-status')
            ->assertJsonPath('data.paid', true)
            ->assertJsonStructure(['data' => ['subscription' => ['start_date', 'end_date', 'days_left']]]);
    }

    public function test_app_content_routes_do_not_error()
    {
        Sanctum::actingAs($this->makeUser());

        foreach (['/api/programs-data', '/api/get-programs-data', '/api/programs-info'] as $uri) {
            $this->assertContains($this->getJson($uri)->status(), [200, 404], $uri);
        }

        $categoryId = DB::table('category')->value('id');
        if ($categoryId) {
            $this->assertContains($this->getJson("/api/categories-app/{$categoryId}/subcategories")->status(), [200, 404]);
        }

        $this->getJson('/api/programs-data')->assertOk()->assertJsonStructure(['data' => ['programs', 'total']]);
    }

    public function test_app_message_and_edit_profile()
    {
        $this->postJson('/api/app-message')->assertOk()->assertJsonPath('status', 1);

        $user = $this->makeUser();
        Sanctum::actingAs($user);
        $this->postJson('/api/edit/profile', ['name' => 'renamed user'])->assertStatus(201)->assertJsonPath('status', 1);
        $this->assertSame('Renamed User', $user->fresh()->name);
    }

    public function test_removed_dead_payment_routes_are_gone()
    {
        foreach (['/api/user-subscription-payment-callback', '/api/airtel-money/pay', '/api/payment/callback'] as $uri) {
            $this->postJson($uri)->assertStatus(404);
        }
    }

    /* ---------------- Web dashboard ---------------- */

    public function test_dashboard_shows_management_analytics_without_payments()
    {
        $admin = $this->makeUser();
        $this->seedRoles();
        $admin->assignRole('Super Admin'); // portal routes require a staff role
        $res = $this->actingAs($admin)->withSession($this->adminSession($admin))->get('/dashboard');

        $res->assertOk()
            // top cards
            ->assertSee('Total Users')->assertSee('Active Users (24h)')->assertSee('App Installs')->assertSee('Programs')
            ->assertSee('href="' . route('user_index') . '"', false)
            ->assertSee('href="' . route('reports') . '"', false)
            ->assertSee('href="' . route('programs') . '"', false)
            // analytics sections
            ->assertSee('Growth &mdash; last 30 days', false)
            ->assertSee('Engagement &mdash; last 7 days', false)
            ->assertSee('Users by Country')
            ->assertSee('Most Watched Programs', false)
            ->assertSee('App Platforms')
            ->assertSee('App Versions in Use')
            ->assertSee('Users Online')
            // no payment / revenue (free platform) and no hardcoded /mbc links
            ->assertDontSee('Revenue')
            ->assertDontSee('Payment Transactions')
            ->assertDontSee('Subscription Status')
            ->assertDontSee('href="/mbc/', false);
    }

    public function test_web_routes_that_were_missing_methods()
    {
        $admin = $this->makeUser();
        $this->seedRoles();
        $admin->assignRole('Super Admin'); // portal routes require a staff role
        $this->actingAs($admin)->withSession($this->adminSession($admin));

        // Category delete (AJAX DELETE)
        $categoryId = DB::table('category')->insertGetId(['name' => 'Tmp Cat', 'uploader' => $admin->id]);
        $this->deleteJson("/categories/{$categoryId}")->assertOk();
        $this->assertNull(DB::table('category')->find($categoryId));

        // Poll page + searches
        $poll = Voting::create(['title' => 'Best show?', 'link' => 'https://example.com', 'uploader' => $admin->id,
            'startDate' => now()->toDateString(), 'endDate' => now()->addWeek()->toDateString()]);
        $this->get("/voting/{$poll->id}")->assertOk()->assertSee('Best show?');
        $this->from('/voting')->post('/search-poll', ['searchText' => 'Best'])->assertRedirect('/voting');
        $this->from('/push-messages')->post('/search-push-message', ['searchText' => 'x'])->assertRedirect('/push-messages');

        // Podcasts page renders even with no feed configured
        DB::table('podcasts')->delete();
        $this->get('/podcasts')->assertOk();
    }
}
