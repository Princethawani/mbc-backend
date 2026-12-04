<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Comments page: a Super Admin deletes a viewer's comment; it is archived and logged. */
class CommentModerationTest extends TestCase
{
    use RefreshDatabase;

    private function comment(int $authorId, string $content = 'Bad words here'): int
    {
        $id = DB::table('comments')->insertGetId([
            'userId' => $authorId, 'programId' => 1, 'content' => $content,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('replies')->insert(['userId' => $authorId, 'commentId' => $id, 'content' => 'a reply', 'created_at' => now()]);
        DB::table('reactions')->insert(['userId' => $authorId, 'commentId' => $id, 'reaction' => 'like', 'created_at' => now()]);

        return $id;
    }

    public function test_super_admin_deletes_a_comment_and_it_is_archived_and_logged()
    {
        $viewer = $this->userWithRole('Newsroom');
        $admin = $this->userWithRole('Super Admin');
        $id = $this->comment($viewer->id);

        $this->signInAs($admin)->deleteJson("/comments/$id/delete")->assertOk();

        $this->assertDatabaseMissing('comments', ['id' => $id]);
        $this->assertDatabaseMissing('replies', ['commentId' => $id]);
        $this->assertDatabaseMissing('reactions', ['commentId' => $id]);
        // The archive row survives the delete (its foreign key used to cascade it away).
        $this->assertDatabaseHas('deleted_comments', [
            'comment_id' => $id, 'user_id' => $viewer->id, 'deleted_by' => $admin->id, 'content' => 'Bad words here',
        ]);

        $entry = Activity::where('log_name', 'comments')->latest('id')->firstOrFail();
        $this->assertSame($admin->id, $entry->causer_id);
        $this->assertStringContainsString('Bad words here', $entry->description);
    }

    public function test_other_staff_cannot_delete_comments()
    {
        $id = $this->comment($this->userWithRole('Newsroom')->id);

        $this->signInAs($this->userWithRole('News Editor'))->deleteJson("/comments/$id/delete")->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $id]);
    }

    public function test_deleting_a_missing_comment_says_so()
    {
        $this->signInAs($this->userWithRole('Super Admin'))->deleteJson('/comments/999999/delete')
            ->assertNotFound()->assertJsonPath('error', 'This comment was already deleted.');
    }

    public function test_comment_list_includes_ids_for_the_delete_button()
    {
        $id = $this->comment($this->userWithRole('Newsroom')->id);

        $this->signInAs($this->userWithRole('Super Admin'))->getJson('/programs/comments/1')
            ->assertOk()->assertJsonPath('0.id', $id);
    }
}
