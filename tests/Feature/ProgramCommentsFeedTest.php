<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Mobile app: GET /api/programs/{programId}/comments and GET /api/comments/{commentId}/replies. */
class ProgramCommentsFeedTest extends TestCase
{
    use RefreshDatabase;

    private int $programId = 501;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('live_stream_settings')->insert([
            'programId' => $this->programId, 'channel' => 'MBC TV', 'fallback_channel' => 'MBC TV',
        ]);
    }

    /** profile_photo_path is not mass assignable, so set it directly. */
    private function viewer(?string $photo = null): User
    {
        $user = $this->userWithRole(null);
        $user->forceFill(['profile_photo_path' => $photo])->save();

        return $user;
    }

    private function comment(User $author, string $content, ?int $programId = null): int
    {
        return DB::table('comments')->insertGetId([
            'userId' => $author->id, 'programId' => $programId ?? $this->programId, 'content' => $content,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function react(User $user, int $commentId, string $reaction): void
    {
        DB::table('reactions')->insert([
            'userId' => $user->id, 'commentId' => $commentId, 'reaction' => $reaction, 'created_at' => now(),
        ]);
    }

    private function reply(User $user, int $commentId, string $content): int
    {
        return DB::table('replies')->insertGetId([
            'userId' => $user->id, 'commentId' => $commentId, 'content' => $content, 'created_at' => now(),
        ]);
    }

    public function test_comments_come_newest_first_with_reactions_and_reply_counts()
    {
        $me = $this->viewer('https://cdn.example.test/users/avatars/me.jpg');
        $other = $this->userWithRole(null);

        $old = $this->comment($other, 'First!');
        $new = $this->comment($me, 'Great show');
        $this->comment($other, 'Another program', 999);
        $this->react($me, $old, 'like');
        $this->react($other, $old, 'like');
        $this->react($other, $old, 'love');
        $this->reply($me, $old, 'Agreed');

        Sanctum::actingAs($me);
        $this->getJson("/api/programs/{$this->programId}/comments")
            ->assertStatus(200)
            ->assertJsonPath('status', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new)
            ->assertJsonPath('data.0.is_mine', true)
            ->assertJsonPath('data.0.user.avatar_url', 'https://cdn.example.test/users/avatars/me.jpg')
            ->assertJsonPath('data.0.userReaction', null)
            ->assertJsonPath('data.0.totalReactions', 0)
            ->assertJsonPath('data.0.replies_count', 0)
            ->assertJsonPath('data.1.id', $old)
            ->assertJsonPath('data.1.is_mine', false)
            ->assertJsonPath('data.1.user.avatar_url', null)
            ->assertJsonPath('data.1.userReaction', 'like')
            ->assertJsonPath('data.1.totalReactions', 3)
            ->assertJsonPath('data.1.reactionCounts', ['like' => 2, 'love' => 1])
            ->assertJsonPath('data.1.replies_count', 1)
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('meta.next_cursor', null);
    }

    public function test_empty_reaction_counts_are_an_object_not_null()
    {
        $me = $this->userWithRole(null);
        $this->comment($me, 'Hello');

        Sanctum::actingAs($me);
        $body = $this->getJson("/api/programs/{$this->programId}/comments")->assertOk()->getContent();

        $this->assertStringContainsString('"reactionCounts":{}', $body);
    }

    public function test_comments_are_paged_with_a_cursor()
    {
        $me = $this->userWithRole(null);
        $ids = [];
        foreach (range(1, 5) as $i) {
            $ids[] = $this->comment($me, "Comment $i");
        }

        Sanctum::actingAs($me);
        $first = $this->getJson("/api/programs/{$this->programId}/comments?limit=2")->assertOk()
            ->assertJsonPath('data.0.id', $ids[4])
            ->assertJsonPath('data.1.id', $ids[3])
            ->assertJsonPath('meta.has_more', true);

        $cursor = $first->json('meta.next_cursor');
        $this->assertNotNull($cursor);

        $this->getJson("/api/programs/{$this->programId}/comments?limit=2&cursor=" . urlencode($cursor))->assertOk()
            ->assertJsonPath('data.0.id', $ids[2])
            ->assertJsonPath('data.1.id', $ids[1]);
    }

    public function test_since_id_returns_only_newer_comments()
    {
        $me = $this->userWithRole(null);
        $seen = $this->comment($me, 'Seen');
        $fresh = $this->comment($me, 'Fresh');

        Sanctum::actingAs($me);
        $this->getJson("/api/programs/{$this->programId}/comments?since_id=$seen")->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $fresh);
    }

    public function test_unknown_program_and_bad_limit_are_rejected()
    {
        Sanctum::actingAs($this->userWithRole(null));

        $this->getJson('/api/programs/123456/comments')->assertStatus(422)
            ->assertJsonPath('status', 0)
            ->assertJsonStructure(['data' => ['errors' => ['programId']]]);
        $this->getJson("/api/programs/{$this->programId}/comments?limit=500")->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => ['limit']]]);
    }

    public function test_guests_cannot_read_comments()
    {
        $this->getJson("/api/programs/{$this->programId}/comments")->assertUnauthorized();
    }

    public function test_replies_come_oldest_first()
    {
        $me = $this->userWithRole(null);
        $other = $this->viewer('uploads/users/avatars/x.jpg');
        $commentId = $this->comment($me, 'Question?');
        $a = $this->reply($other, $commentId, 'Answer');
        $b = $this->reply($me, $commentId, 'Thanks');

        Sanctum::actingAs($me);
        $this->getJson("/api/comments/$commentId/replies")
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $a)
            ->assertJsonPath('data.0.is_mine', false)
            ->assertJsonPath('data.0.user.name', $other->name)
            ->assertJsonPath('data.0.user.avatar_url', asset('uploads/users/avatars/x.jpg'))
            ->assertJsonPath('data.1.id', $b)
            ->assertJsonPath('data.1.is_mine', true)
            ->assertJsonPath('meta.has_more', false);
    }

    public function test_replies_for_a_missing_comment_is_404()
    {
        Sanctum::actingAs($this->userWithRole(null));

        $this->getJson('/api/comments/999999/replies')->assertNotFound()->assertJsonPath('status', 0);
    }
}
