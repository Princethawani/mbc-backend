<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/** Activity Log page: who did what in the portal (Super Admins only). */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(optional($request->user())->hasRole('Super Admin'), 403, 'Only Super Admins can view the activity log.');

        $filters = [
            'section' => array_key_exists($request->query('section'), AuditLog::SECTIONS) ? $request->query('section') : null,
            'action'  => array_key_exists($request->query('action'), AuditLog::ACTIONS) ? $request->query('action') : null,
            'user'    => ctype_digit((string) $request->query('user')) ? (int) $request->query('user') : null,
            'from'    => $this->date($request->query('from')),
            'to'      => $this->date($request->query('to')),
            'q'       => trim((string) $request->query('q', '')),
        ];

        $activities = Activity::query()
            ->with('causer:id,name,email')
            ->when($filters['section'], fn ($q, $v) => $q->where('log_name', $v))
            ->when($filters['action'], fn ($q, $v) => $q->where('properties->action', $v))
            ->when($filters['user'], fn ($q, $v) => $q->where('causer_type', User::class)->where('causer_id', $v))
            ->when($filters['from'], fn ($q, $v) => $q->where('created_at', '>=', $v->copy()->startOfDay()))
            ->when($filters['to'], fn ($q, $v) => $q->where('created_at', '<=', $v->copy()->endOfDay()))
            ->when($filters['q'] !== '', fn ($q) => $q->where(function ($w) use ($filters) {
                $w->where('description', 'LIKE', '%' . $filters['q'] . '%')
                  ->orWhere('properties', 'LIKE', '%' . $filters['q'] . '%');
            }))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        // People who appear in the log, for the "Person" filter.
        $people = User::whereIn('id', DB::table('activity_log')->where('causer_type', User::class)->distinct()->pluck('causer_id'))
            ->orderBy('name')->get(['id', 'name']);

        return view('activity-log.index', [
            'activities' => $activities,
            'filters'    => $filters,
            'people'     => $people,
            'sections'   => AuditLog::SECTIONS,
            'actions'    => AuditLog::ACTIONS,
        ]);
    }

    private function date($value): ?Carbon
    {
        if (!is_string($value) || !preg_match('~^\d{4}-\d{2}-\d{2}$~', $value)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
