<?php

namespace Tests\Feature;

use App\Models\LiveStreamSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Live feed monitor page. DatabaseTransactions (rolled back), NOT RefreshDatabase. */
class FeedMonitorTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        LiveStreamSetting::query()->delete();
        $i = 1;
        foreach ([
            ['channel' => 'tv1', 'hls_base_url' => 'https://cdn.example.com/tv1/playlist.m3u8', 'fallback_url' => 'https://cdn.example.com/tv1-backup/playlist.m3u8', 'mode' => 'main'],
            ['channel' => 'tv2', 'hls_base_url' => 'https://cdn.example.com/tv2/playlist.m3u8', 'fallback_url' => null, 'mode' => 'main'],
            ['channel' => 'radio 1', 'hls_base_url' => 'http://radio.example.com:88/broadwave.mp3?src=1&rate=1', 'fallback_url' => null, 'mode' => 'main'],
        ] as $row) {
            $s = new LiveStreamSetting();
            $s->forceFill($row + ['programId' => 900 + $i++, 'fallback_channel' => '', 'stream_protocol' => 'hls', 'main_key' => 'SECRET-MAIN-' . Str::random(6), 'fallback_key' => 'SECRET-FB-' . Str::random(6)])->save();
        }

        $this->admin = new User();
        $this->admin->forceFill(['name' => 'Admin', 'email' => 'fm-' . strtolower(Str::random(8)) . '@example.com',
            'password' => bcrypt('x'), 'country' => 'MW', 'city' => 'B', 'status' => ACTIVE, 'role' => 1])->save();
        $this->seedRoles();
        $this->admin->assignRole('Super Admin'); // portal routes require a staff role

        $this->actingAs($this->admin)->withSession(['user_session' => ['details' => [
            'id' => $this->admin->id, 'name' => 'Admin', 'email' => $this->admin->email, 'phone' => null,
            'roles' => collect(['Super Admin']), 'primary_role' => 'Super Admin'], 'filters' => []]]);
    }

    public function test_page_lists_every_channel_without_leaking_stream_keys()
    {
        $res = $this->get(route('live_feed_monitor'));

        $res->assertOk()
            ->assertSee('Television 1')->assertSee('Television 2')->assertSee('Radio 1')
            ->assertSee('data-src="https://cdn.example.com/tv1/playlist.m3u8"', false)
            ->assertSee('broadwave.mp3?src=1&amp;rate=1', false) // HTML-escaped, decoded by the browser
            ->assertSee('Not HTTPS')
            ->assertDontSee('SECRET-MAIN')->assertDontSee('SECRET-FB');
    }

    public function test_switch_to_fallback_and_back()
    {
        $this->post(route('live_feed_update_channel_mode'), ['station' => 'tv1', 'channel' => 'fallback'])
            ->assertRedirect()->assertSessionHas('message');
        $this->assertSame('fallback', LiveStreamSetting::where('channel', 'tv1')->value('mode'));

        $this->post(route('live_feed_update_channel_mode'), ['station' => 'tv1', 'channel' => 'main'])->assertRedirect();
        $this->assertSame('main', LiveStreamSetting::where('channel', 'tv1')->value('mode'));
    }

    public function test_switch_rejects_missing_fallback_and_invalid_mode()
    {
        $this->post(route('live_feed_update_channel_mode'), ['station' => 'tv2', 'channel' => 'fallback'])
            ->assertSessionHasErrors('channel');
        $this->post(route('live_feed_update_channel_mode'), ['station' => 'tv1', 'channel' => 'rm -rf'])
            ->assertSessionHasErrors('channel');
        $this->assertSame('main', LiveStreamSetting::where('channel', 'tv2')->value('mode'));
        $this->assertSame('main', LiveStreamSetting::where('channel', 'tv1')->value('mode'));
    }

    public function test_edit_urls_updates_existing_channel()
    {
        LiveStreamSetting::where('channel', 'tv1')->update(['mode' => 'fallback']);
        $count = LiveStreamSetting::count();

        $this->post(route('live_feed_update_channel_urls'), [
            'station' => 'tv1', 'hls_base_url' => 'https://new.example.com/tv1.m3u8', 'fallback_url' => '',
        ])->assertRedirect(route('live_feed_monitor', 'tv1'));

        $tv1 = LiveStreamSetting::where('channel', 'tv1')->first();
        $this->assertSame('https://new.example.com/tv1.m3u8', $tv1->hls_base_url);
        $this->assertNull($tv1->fallback_url);
        $this->assertSame('main', $tv1->mode); // fallback removed -> back to main
        $this->assertSame($count, LiveStreamSetting::count()); // no new rows

        $this->post(route('live_feed_update_channel_urls'), ['station' => 'tv1', 'hls_base_url' => 'not a url'])
            ->assertSessionHasErrors('hls_base_url');
    }

    public function test_deep_link_opens_channel_tab()
    {
        $this->get(route('live_feed_monitor', 'radio-1'))
            ->assertOk()
            ->assertSee('class="nav-link active" id="tab-radio-1"', false);
    }
}
