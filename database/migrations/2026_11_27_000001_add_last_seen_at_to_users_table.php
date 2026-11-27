<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile presence: updated by POST /api/heartbeat while the app is in the foreground.
 */
class AddLastSeenAtToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('total_app_logins');
            $table->index('last_seen_at', 'users_last_seen_at_index');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_last_seen_at_index');
            $table->dropColumn('last_seen_at');
        });
    }
}
