<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Device tracking for POST /api/register-app-installation:
 *  - last_seen_at      last time the device called the endpoint ("active installs")
 *  - open_count        how many times it has called it
 *  - first_app_version version the device was first seen on
 *  - user_id           account last signed in on the device (null = no account yet)
 *
 * Only adds columns (no table rebuild, no rows removed). Each step is guarded so
 * a re-run after a partial failure picks up where it stopped.
 */
class AddTrackingToAppInstallationsTable extends Migration
{
    public function up()
    {
        Schema::table('app_installations', function (Blueprint $table) {
            if (!Schema::hasColumn('app_installations', 'first_app_version')) {
                $table->string('first_app_version', 20)->nullable()->after('app_version');
            }
            if (!Schema::hasColumn('app_installations', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
                $table->index('user_id', 'app_installations_user_id_index');
            }
            if (!Schema::hasColumn('app_installations', 'open_count')) {
                $table->unsignedInteger('open_count')->default(1);
            }
            if (!Schema::hasColumn('app_installations', 'last_seen_at')) {
                $table->dateTime('last_seen_at')->nullable();
                $table->index('last_seen_at', 'app_installations_last_seen_at_index');
            }
        });

        // Backfill existing rows from what we already know. Setting updated_at to
        // itself stops MySQL's ON UPDATE from changing it. Rows holding an invalid
        // zero date are skipped (strict mode would reject writing it back); they
        // simply stay without last_seen_at until the device checks in again.
        DB::statement("
            UPDATE app_installations
            SET first_app_version = COALESCE(first_app_version, app_version),
                last_seen_at      = COALESCE(last_seen_at, updated_at),
                updated_at        = updated_at
            WHERE (first_app_version IS NULL OR last_seen_at IS NULL)
              AND updated_at > '1970-01-02'
        ");
    }

    public function down()
    {
        Schema::table('app_installations', function (Blueprint $table) {
            $table->dropIndex('app_installations_user_id_index');
            $table->dropIndex('app_installations_last_seen_at_index');
            $table->dropColumn(['first_app_version', 'user_id', 'open_count', 'last_seen_at']);
        });
    }
}
