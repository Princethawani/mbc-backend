<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Staff actions are recorded (App\Services\AuditLog) and only Super Admins can read the log. */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_ins_are_logged_without_passwords()
    {
        $staff = $this->userWithRole('Newsroom');

        $this->post('/login', ['email' => $staff->email, 'password' => 'wrong-pass-123']);
        $failed = Activity::where('log_name', 'auth')->latest('id')->first();
        $this->assertSame('login_failed', $failed->properties['action']);
        $this->assertStringNotContainsString('wrong-pass-123', json_encode($failed->properties));

        $this->post('/login', ['email' => $staff->email, 'password' => 'password']);
        $this->assertTrue(Activity::where('log_name', 'auth')->where('causer_id', $staff->id)
            ->where('properties->action', 'login')->exists());
    }

    public function test_content_changes_are_logged_with_before_and_after()
    {
        $staff = $this->userWithRole('Newsroom');
        $this->signInAs($staff)->post('/store-news', ['title' => 'Original', 'content' => 'x', 'author' => 'x']);
        $id = \App\Models\News::where('title', 'Original')->value('id');

        $this->signInAs($staff)->put("/news/$id/update", ['title' => 'Renamed', 'content' => 'x', 'author' => 'x']);

        $entry = Activity::where('log_name', 'news')->where('properties->action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame($staff->id, $entry->causer_id);
        $this->assertEquals(['old' => 'Original', 'new' => 'Renamed'], $entry->properties['changes']['title']);
    }

    public function test_other_portal_changes_are_caught_by_the_safety_net()
    {
        $admin = $this->userWithRole('Super Admin');
        $this->signInAs($admin)->post('/store-push-message', ['message' => 'Hello listeners', 'channel' => 'app']);

        $entry = Activity::where('log_name', 'push_messages')->latest('id')->firstOrFail();
        $this->assertStringContainsString('Hello listeners', $entry->description);
    }

    public function test_only_super_admins_can_open_the_log()
    {
        $this->signInAs($this->userWithRole('Super Admin'))->get('/activity-log')->assertOk();
        $this->signInAs($this->userWithRole('News Editor'))->get('/activity-log')->assertForbidden();
    }
}
