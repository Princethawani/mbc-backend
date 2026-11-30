<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Department approval workflow (see App\Services\Approvals).
 *
 * - approval_requests: one row per submission (new item or edit) and its decision.
 * - approval_status on each content table:
 *     approved         visible in the app
 *     changes_pending  visible in the app, an edit awaits review
 *     pending          new item awaiting review, hidden from the app
 *     rejected         hidden from the app until fixed and resubmitted
 *   Existing rows become "approved" (they are already live); new rows default to "pending".
 * - Approver roles for Programmes and Commercial ("News Editor" already exists).
 */
class CreateApprovalWorkflow extends Migration
{
    private const CONTENT_TABLES = ['news', 'programs', 'advertisements', 'radio_adverts', 'promo_adverts'];
    private const NEW_ROLES = ['Programmes Approver', 'Commercial Approver'];

    public function up()
    {
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('approvable_type', 40);          // news, program, advert, radio_advert, promo_advert
            $table->unsignedBigInteger('approvable_id');
            $table->string('department', 30);               // news, programmes, commercial
            $table->string('action', 10);                   // create | update
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | withdrawn
            $table->json('changes')->nullable();            // for edits: {field: {old, new}}
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->timestamps();

            $table->index(['approvable_type', 'approvable_id']);
            $table->index(['department', 'status']);
        });

        foreach (self::CONTENT_TABLES as $table) {
            if (!Schema::hasColumn($table, 'approval_status')) {
                // Default "approved" backfills existing rows: everything already published stays live.
                Schema::table($table, function (Blueprint $t) {
                    $t->string('approval_status', 20)->default('approved')->index();
                });
            }
            // From now on, anything created outside the approval flow starts hidden.
            DB::statement("ALTER TABLE `{$table}` ALTER COLUMN `approval_status` SET DEFAULT 'pending'");
        }

        foreach (self::NEW_ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        foreach (self::CONTENT_TABLES as $table) {
            if (Schema::hasColumn($table, 'approval_status')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropIndex(['approval_status']);
                    $t->dropColumn('approval_status');
                });
            }
        }
        Schema::dropIfExists('approval_requests');

        Role::whereIn('name', self::NEW_ROLES)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
