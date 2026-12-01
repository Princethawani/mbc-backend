<?php

namespace Tests\Feature;

use App\Mail\ApprovalNotification;
use App\Models\ApprovalRequest;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Department approvals: staff submit, the department approver decides (App\Services\Approvals). */
class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function appNewsIds(): array
    {
        Sanctum::actingAs($this->userWithRole('Mobile App User'));
        $this->flushSession();
        $json = $this->getJson('/api/news')->assertSuccessful()->json();

        return collect($json['data'] ?? $json)->pluck('id')->all();
    }

    private function submitNews($staff, string $title): News
    {
        $this->signInAs($staff)->post('/store-news', ['title' => $title, 'content' => 'Body', 'author' => 'Desk'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Submitted for approval'));

        return News::where('title', $title)->firstOrFail();
    }

    public function test_full_news_approval_cycle()
    {
        Mail::fake();
        $staff = $this->userWithRole('Newsroom');
        $editor = $this->userWithRole('News Editor');

        // 1. staff submits → pending, hidden from the app, editor emailed
        $news = $this->submitNews($staff, 'Budget explained');
        $this->assertSame('pending', $news->approval_status);
        $this->assertNotContains($news->id, $this->appNewsIds());
        Mail::assertQueued(ApprovalNotification::class, fn ($m) => $m->hasTo($editor->email) && str_contains($m->subject, 'Budget explained'));
        Mail::assertNotQueued(ApprovalNotification::class, fn ($m) => $m->hasTo($staff->email));

        // 2. editor approves → visible, submitter emailed
        $request = ApprovalRequest::where('approvable_id', $news->id)->where('status', 'pending')->firstOrFail();
        $this->signInAs($editor)->post("/approvals/{$request->id}/approve")->assertRedirect();
        $this->assertSame('approved', $news->fresh()->approval_status);
        $this->assertContains($news->id, $this->appNewsIds());
        Mail::assertQueued(ApprovalNotification::class, fn ($m) => $m->hasTo($staff->email) && str_starts_with($m->subject, 'Approved:'));

        // 3. staff edits the live article → changes pending, still visible, diff recorded
        $this->signInAs($staff)->put("/news/{$news->id}/update", ['title' => 'Budget explained simply', 'content' => 'Body', 'author' => 'Desk']);
        $this->assertSame('changes_pending', $news->fresh()->approval_status);
        $this->assertContains($news->id, $this->appNewsIds());
        $edit = ApprovalRequest::where('approvable_id', $news->id)->where('status', 'pending')->firstOrFail();
        $this->assertEquals(['old' => 'Budget explained', 'new' => 'Budget explained simply'], $edit->changes['title']);

        // 4. sending back needs a reason, then hides it
        $this->signInAs($editor)->post("/approvals/{$edit->id}/reject", ['comment' => ''])->assertSessionHasErrors('comment');
        $this->signInAs($editor)->post("/approvals/{$edit->id}/reject", ['comment' => 'Headline is misleading']);
        $this->assertSame('rejected', $news->fresh()->approval_status);
        $this->assertNotContains($news->id, $this->appNewsIds());
        $this->assertSame('Headline is misleading', $edit->fresh()->review_comment);
    }

    public function test_only_the_departments_approver_can_decide()
    {
        $news = $this->submitNews($this->userWithRole('Newsroom'), 'Needs approval');
        $request = ApprovalRequest::where('approvable_id', $news->id)->firstOrFail();

        $this->signInAs($this->userWithRole('Programmes Approver'))->post("/approvals/{$request->id}/approve")->assertForbidden();
        $this->signInAs($this->userWithRole('Newsroom'))->post("/approvals/{$request->id}/approve")->assertForbidden();
        $this->assertSame('pending', $news->fresh()->approval_status);
    }

    public function test_approvers_and_super_admins_publish_directly()
    {
        Mail::fake();
        foreach (['News Editor', 'Super Admin'] as $role) {
            $this->signInAs($this->userWithRole($role))->post('/store-news', ['title' => "By $role", 'content' => 'x', 'author' => 'x']);
            $this->assertSame('approved', News::where('title', "By $role")->value('approval_status'));
        }
        Mail::assertNothingQueued();
    }
}
