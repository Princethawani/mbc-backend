<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * deleted_comments is the archive of removed comments, but its foreign key to
 * comments was ON DELETE CASCADE: deleting a comment also deleted its archive row.
 *  - drop that foreign key (the comment_id index stays)
 *  - add deleted_by: the staff member who removed it (null = the comment's author, via the app)
 *
 * No rows are removed. Each step is guarded so a re-run after a partial failure is safe.
 */
class KeepDeletedCommentsArchive extends Migration
{
    public function up()
    {
        foreach ($this->foreignKeysToComments() as $name) {
            DB::statement("ALTER TABLE `deleted_comments` DROP FOREIGN KEY `{$name}`");
        }

        if (!Schema::hasColumn('deleted_comments', 'deleted_by')) {
            Schema::table('deleted_comments', function (Blueprint $table) {
                $table->unsignedBigInteger('deleted_by')->nullable()->after('user_id');
            });
        }
    }

    public function down()
    {
        // The foreign key is not restored: it would delete the archive along with each comment.
        if (Schema::hasColumn('deleted_comments', 'deleted_by')) {
            Schema::table('deleted_comments', function (Blueprint $table) {
                $table->dropColumn('deleted_by');
            });
        }
    }

    /** Names of foreign keys on deleted_comments that point at comments. */
    private function foreignKeysToComments(): array
    {
        if (DB::getDriverName() !== 'mysql') {
            return [];
        }

        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'deleted_comments')
            ->where('REFERENCED_TABLE_NAME', 'comments')
            ->pluck('CONSTRAINT_NAME')
            ->unique()
            ->all();
    }
}
