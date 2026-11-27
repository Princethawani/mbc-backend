<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Google social login:
 *  - stores the provider + provider user id (Google "sub"), unique per provider
 *  - makes gender / dob nullable, because Google sign-ups don't provide them
 *    (country / city stay NOT NULL and are stored as "" until the user sets them)
 */
class AddSocialLoginToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('provider', 20)->nullable()->after('password');
            $table->string('google_id', 255)->nullable()->after('provider');
            $table->unique(['provider', 'google_id'], 'users_provider_google_id_unique');
        });

        // Raw ALTERs: avoids requiring doctrine/dbal for ->change()
        DB::statement("ALTER TABLE users MODIFY gender ENUM('female','male') NULL DEFAULT NULL");
        DB::statement("ALTER TABLE users MODIFY dob DATE NULL DEFAULT NULL");
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_provider_google_id_unique');
            $table->dropColumn(['provider', 'google_id']);
        });

        // Will fail if social users with empty gender/dob exist; clean them up first.
        DB::statement("ALTER TABLE users MODIFY gender ENUM('female','male') NOT NULL");
        DB::statement("ALTER TABLE users MODIFY dob DATE NOT NULL");
    }
}
