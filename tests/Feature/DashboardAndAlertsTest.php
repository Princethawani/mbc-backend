<?php

namespace Tests\Feature;

use App\Services\ErrorAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_on_an_empty_database()
    {
        // Used to crash ("property id on null") with no TV schedules / programs.
        $this->signInAs($this->userWithRole('Super Admin'))->get('/dashboard')
            ->assertOk()->assertSee('Figures updated');
    }

    public function test_dashboard_figures_are_cached()
    {
        config(['mbc.dashboard_cache_minutes' => 5]);
        $admin = $this->userWithRole('Super Admin');
        $this->signInAs($admin)->get('/dashboard')->assertOk();

        DB::enableQueryLog();
        $this->signInAs($admin)->get('/dashboard')->assertOk();
        $dashboardQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'payments'))->count();

        $this->assertSame(0, $dashboardQueries, 'the second load should come from the cache');
    }

    public function test_error_alerts_are_throttled_per_error()
    {
        // Alerts are sent with Mail::send() (not queued), so read the "array" mailer phpunit.xml configures.
        $this->app['env'] = 'production';
        config(['mbc.error_alerts.emails' => 'ops@example.test', 'mbc.error_alerts.throttle_minutes' => 30]);
        $transport = app('mailer')->getSwiftMailer()->getTransport();
        $transport->flush();

        $error = new \RuntimeException('Payment provider timed out');
        ErrorAlerts::notify($error);
        ErrorAlerts::notify($error);                          // same error again: suppressed
        ErrorAlerts::notify(new \LogicException('Something else'));

        $messages = $transport->messages();
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('Payment provider timed out', $messages[0]->getSubject());
        $this->assertArrayHasKey('ops@example.test', $messages[0]->getTo());
    }

    public function test_no_alerts_outside_production()
    {
        config(['mbc.error_alerts.emails' => 'ops@example.test']);
        $transport = app('mailer')->getSwiftMailer()->getTransport();
        $transport->flush();

        ErrorAlerts::notify(new \RuntimeException('testing env'));

        $this->assertCount(0, $transport->messages());
    }
}
