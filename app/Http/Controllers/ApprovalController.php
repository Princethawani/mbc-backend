<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Services\Approvals;
use Illuminate\Http\Request;

/** Approvals page: department approvers (and Super Admins) review submitted content. */
class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $departments = Approvals::departmentsFor($user);
        abort_if($departments === [], 403, 'Only approvers can open the approvals page.');

        $department = in_array($request->query('department'), $departments, true) ? $request->query('department') : null;
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true) ? $request->query('status') : 'pending';

        // Only content types that still exist (old radio advert requests are left out).
        $scope = fn ($q) => $q->whereIn('department', $department ? [$department] : $departments)
            ->whereIn('approvable_type', array_keys(Approvals::TYPES));

        $requests = ApprovalRequest::with(['submitter:id,name,email', 'reviewer:id,name'])
            ->where($scope)
            ->where('status', $status)
            ->when($status === 'pending', fn ($q) => $q->orderBy('updated_at'), fn ($q) => $q->orderByDesc('reviewed_at'))
            ->paginate(15)
            ->withQueryString();

        // Content rows for the requests on this page, grouped per type to keep queries few.
        $records = [];
        foreach ($requests->groupBy('approvable_type') as $type => $group) {
            $table = Approvals::type($type)['table'];
            $records[$type] = \DB::table($table)->whereIn('id', $group->pluck('approvable_id'))->get()->keyBy('id');
        }

        $counts = ApprovalRequest::where($scope)->where('status', 'pending')
            ->selectRaw('department, COUNT(*) AS n')->groupBy('department')->pluck('n', 'department');

        return view('approvals.index', compact('requests', 'records', 'departments', 'department', 'status', 'counts'));
    }

    public function approve(Request $request, ApprovalRequest $approvalRequest)
    {
        $data = $request->validate(['comment' => 'nullable|string|max:1000']);
        Approvals::decide($approvalRequest, $request->user(), true, $data['comment'] ?? null);

        return redirect()->back()->with('success', 'Approved. It is now visible in the app.');
    }

    public function reject(Request $request, ApprovalRequest $approvalRequest)
    {
        $data = $request->validate(['comment' => 'required|string|max:1000'], [
            'comment.required' => 'Please explain what needs to change.',
        ]);
        Approvals::decide($approvalRequest, $request->user(), false, $data['comment']);

        return redirect()->back()->with('success', 'Sent back to the submitter with your reason.');
    }
}
