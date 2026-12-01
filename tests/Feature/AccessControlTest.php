<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Portal pages are limited by role (routes/web.php), not just hidden in the menu. */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /** url => roles allowed (Super Admin is always allowed). */
    private const PAGES = [
        '/dashboard/live/feed/monitoring' => self::STAFF_ROLES,   // every staff member
        '/comments'        => self::STAFF_ROLES,
        '/news'            => ['Newsroom', 'News Editor'],
        '/categories'      => ['Newsroom', 'News Editor'],
        '/programs'        => ['Production', 'Programmes Approver'],
        '/sales'           => ['Commercial Department', 'Commercial Approver'],
        '/subscribers'     => ['Commercial Department', 'Commercial Approver'],
        '/advertisements'  => ['Commercial Department', 'Commercial Approver'],
        '/approvals'       => ['News Editor', 'Programmes Approver', 'Commercial Approver'],
        '/user/index'      => [],
        '/super-user'      => [],
        '/reports'         => [],
        '/push-messages'   => [],
        '/activity-log'    => [],
        '/voting'          => [],
        '/tvStreamPrograms'=> [],
    ];

    private const STAFF_ROLES = ['Super Admin', 'Newsroom', 'News Editor', 'Production', 'Programmes Approver', 'Commercial Department', 'Commercial Approver'];

    public function test_each_page_is_open_only_to_its_roles()
    {
        $users = [];
        foreach (self::STAFF_ROLES as $role) {
            $users[$role] = $this->userWithRole($role);
        }

        $wrong = [];
        foreach (self::PAGES as $url => $allowed) {
            foreach ($users as $role => $user) {
                $expected = ($role === 'Super Admin' || in_array($role, $allowed, true)) ? 200 : 403;
                $status = $this->signInAs($user)->get($url)->status();
                if ($status !== $expected) {
                    $wrong[] = "$url as $role: got $status, expected $expected";
                }
            }
        }

        $this->assertSame([], $wrong, implode("\n", $wrong));
    }

    public function test_accounts_without_a_staff_role_are_signed_out()
    {
        foreach ([null, 'Mobile App User'] as $role) {
            $this->signInAs($this->userWithRole($role))->get('/news')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_signed_out_visitors_go_to_sign_in()
    {
        $this->get('/news')->assertRedirect(route('login'));
    }

    public function test_public_registration_is_off()
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@example.test', 'password' => 'Passw0rd!x', 'password_confirmation' => 'Passw0rd!x'])
            ->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }

    public function test_deletes_need_http_delete_and_the_right_role()
    {
        $newsroom = $this->userWithRole('Newsroom');
        $id = DB::table('news')->insertGetId(['title' => 'To delete', 'content' => 'x', 'author' => 'x', 'uploader' => $newsroom->id,
            'approval_status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);

        // a plain link can't delete anything
        $this->signInAs($newsroom)->get("/news/$id/delete")->assertStatus(405);
        $this->assertDatabaseHas('news', ['id' => $id]);

        // another department can't
        $this->signInAs($this->userWithRole('Production'))->deleteJson("/news/$id/delete")->assertForbidden();
        $this->assertDatabaseHas('news', ['id' => $id]);

        // the right department can
        $this->signInAs($newsroom)->deleteJson("/news/$id/delete")->assertOk();
        $this->assertDatabaseMissing('news', ['id' => $id]);
    }
}
