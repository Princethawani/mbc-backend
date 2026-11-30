<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A submission (new item or edit) waiting for, or decided by, a department approver.
 * See App\Services\Approvals.
 */
class ApprovalRequest extends Model
{
    protected $table = 'approval_requests';

    protected $fillable = [
        'approvable_type', 'approvable_id', 'department', 'action', 'status',
        'changes', 'submitted_by', 'reviewed_by', 'reviewed_at', 'review_comment',
    ];

    protected $casts = [
        'changes' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
