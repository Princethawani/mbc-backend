<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Mobile app: reacting to, un-reacting from and replying to program comments. */
class CommentInteractionsTest extends TestCase
{
    use RefreshDatabase;

    private int $programId = 502;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('live_stream_settings')->insert([
            'programId' => $this->programId, 'channel' => 'MBC TV', 'fallback_channel' => 'MBC TV',
        ]);
        DB::table('unwanted_comment_words')->insert(['word' => 'rubbish']);
    }

    private function comment(User $author): int
    {
        return DB::table('comments')->insertGetId([
            'userId' => $author->id, 'programId' => $this->programId, 'content' => 'Nice',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_reacting_again_replaces_the_reaction()
    {
        $me = $this->userWithRole(null);
        $id = $this->comment($me);
        Sanctum::actingAs($me);

        $this->postJson('/api/reaction', ['commentId' => $id, 'reaction' => 'like'])->assertStatus(201);
        $this->postJson('/api/reaction', ['commentId' => $id, 'reaction' => 'love'])->assertStatus(201)
            ->assertJsonPath('data.userReaction', 'love')
            ->assertJsonPath('data.totalReactions', 1);

        $this->assertSame(1, DB::table('reactions')->where('commentId', $id)->count());
    }

    public function test_unknown_reaction_is_a_validation_error_not_a_crash()
    {
        $me = $this->userWithRole(null);
        $id = $this->comment($me);
        Sanctum::actingAs($me);

        $this->postJson('/api/reaction', ['commentId' => $id, 'reaction' => 'heart'])->assertStatus(422);
        $this->assertSame(0, DB::table('reactions')->count());
    }

    public function test_a_user_can_remove_their_reaction()
    {
        $me = $this->userWithRole(null);
        $other = $this->userWithRole(null);
        $id = $this->comment($me);
        DB::table('reactions')->insert([
            ['userId' => $me->id, 'commentId' => $id, 'reaction' => 'like', 'created_at' => now()],
            ['userId' => $other->id, 'commentId' => $id, 'reaction' => 'wow', 'created_at' => now()],
        ]);
        Sanctum::actingAs($me);

        $this->deleteJson("/api/comments/$id/reaction")->assertOk()
            ->assertJsonPath('data.userReaction', null)
            ->assertJsonPath('data.totalReactions', 1);

        $this->assertDatabaseMissing('reactions', ['commentId' => $id, 'userId' => $me->id]);
        $this->assertDatabaseHas('reactions', ['commentId' => $id, 'userId' => $other->id]);

        // Removing again is harmless.
        $this->deleteJson("/api/comments/$id/reaction")->assertOk();
        $this->deleteJson('/api/comments/999999/reaction')->assertNotFound();
    }

    public function test_reply_returns_the_new_reply()
    {
        $me = $this->userWithRole(null);
        $id = $this->comment($this->userWithRole(null));
        Sanctum::actingAs($me);

        $this->postJson('/api/reply', ['commentId' => $id, 'content' => 'Agreed'])->assertStatus(201)
            ->assertJsonPath('status', 1)
            ->assertJsonPath('data.commentId', $id)
            ->assertJsonPath('data.content', 'Agreed')
            ->assertJsonPath('data.is_mine', true)
            ->assertJsonPath('data.user.id', $me->id);

        $this->getJson("/api/comments/$id/replies")->assertOk()->assertJsonPath('data.0.content', 'Agreed');
    }

    public function test_replies_and_comments_with_blocked_words_are_refused()
    {
        $me = $this->userWithRole(null);
        $id = $this->comment($me);
        Sanctum::actingAs($me);

        $this->postJson('/api/reply', ['commentId' => $id, 'content' => 'Total RUBBISH!'])->assertStatus(400)
            ->assertJsonPath('status', 0);
        $this->postJson('/api/comments', ['programId' => $this->programId, 'content' => 'rubbish, really'])
            ->assertStatus(400);

        $this->assertSame(0, DB::table('replies')->count());
        $this->assertSame(1, DB::table('comments')->count());
    }

    public function test_text_longer_than_the_column_is_a_validation_error()
    {
        $me = $this->userWithRole(null);
        $id = $this->comment($me);
        Sanctum::actingAs($me);
        $long = Str::random(256);

        $this->postJson('/api/reply', ['commentId' => $id, 'content' => $long])->assertStatus(422);
        $this->postJson('/api/comments', ['programId' => $this->programId, 'content' => $long])->assertStatus(422);
    }
}
