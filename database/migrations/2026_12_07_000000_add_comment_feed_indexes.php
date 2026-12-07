<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the mobile comment feed (GET /api/programs/{programId}/comments):
 * comments are read per program newest-first, and replies/reactions are counted per comment.
 * These tables had no index besides the primary key.
 */
class AddCommentFeedIndexes extends Migration
{
    private const INDEXES = [
        'comments'  => ['comments_program_id_index'   => ['programId', 'id']],
        'replies'   => ['replies_comment_id_index'    => ['commentId', 'id']],
        'reactions' => ['reactions_comment_user_index' => ['commentId', 'userId']],
    ];

    public function up()
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $name => $columns) {
                if (!$this->hasIndex($table, $name)) {
                    Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                        $t->index($columns, $name);
                    });
                }
            }
        }
    }

    public function down()
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach (array_keys($indexes) as $name) {
                if ($this->hasIndex($table, $name)) {
                    Schema::table($table, function (Blueprint $t) use ($name) {
                        $t->dropIndex($name);
                    });
                }
            }
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name]));
    }
}
