<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sign in with Apple: stores the Apple user id ("sub"), one account per Apple ID.
 */
class AddAppleIdToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('apple_id', 255)->nullable()->after('google_id');
            $table->unique('apple_id', 'users_apple_id_unique');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_apple_id_unique');
            $table->dropColumn('apple_id');
        });
    }
}
