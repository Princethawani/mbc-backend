<?php

namespace App\Http\Controllers;



use App\Models\TvStreamPrograms;
use App\Models\RadioStreamPrograms;
use Carbon\Carbon;
use DB;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\AlertMessage;
use App\Models\payment;
use App\Models\Program;
use App\Models\Comment;
use App\Models\radioComments;
use App\Models\tvStreams;
use App\Models\radioStreams;
use App\Models\TV_Comments;
use App\Models\Stream;
use App\Models\Reaction;


class DashboardController extends Controller
{
    protected $userSubscriptionsTable = null;
    public function __construct()
    {
        $this->userSubscriptionsTable = DB::table('aa_user_subscriptions');
    }

    /**
     * Dashboard. Its ~75 queries are cached for DASHBOARD_CACHE_MINUTES (default 5);
     * "?refresh=1" rebuilds them now.
     */
    public function index(Request $request) {
        $minutes = max(0, (int) config('mbc.dashboard_cache_minutes', 5));
        $key = 'dashboard.data.v1';

        if ($request->boolean('refresh') || $minutes === 0) {
            \Illuminate\Support\Facades\Cache::forget($key);
        }

        $data = $minutes === 0
            ? $this->buildDashboardData()
            : \Illuminate\Support\Facades\Cache::remember($key, now()->addMinutes($minutes), fn () => $this->buildDashboardData());

        return view("dashboard.index", $data);
    }

    /** All dashboard numbers (expensive: many queries). */
    private function buildDashboardData(): array {
        // users
        $totalUsers = User::count();
        $totalPrograms = Program::count();

        // Top cards
        $newUsersThisMonth = User::where('created_at', '>=', now()->startOfMonth())->count();
        $newProgramsThisMonth = Program::where('created_at', '>=', now()->startOfMonth())->count();
        $streamsCount = DB::table('streams')->count();
        $subscribedUsers = payment::count();
        $unsubscribedUsers = $totalUsers - $subscribedUsers;
        $totalSubscribers = User::join('payments', 'users.id', '=', 'payments.userId')->count();

// Count the total inactive subscribers
        $totalActiveSubscribers = User::join('payments', 'users.id', '=', 'payments.userId')
            ->whereDate('payments.subStartDate', '<=', date('Y-m-d'))
            ->whereDate('payments.subEndDate', '>=', date('Y-m-d'))
            ->count();


// Count the total active subscribers
        $totalInactiveSubscribers = $totalSubscribers - $totalActiveSubscribers;

        // payments
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('m');

        $mostUsedPaymentMethod = DB::table('payments')
            ->select('paymentMethod', DB::raw('count(*) as total'))
            ->groupBy('paymentMethod')
            ->orderByDesc('total')
            ->first();
        $totalMonthRevenue = DB::table('payments')
            ->whereMonth('paymentDate',$currentMonth)
            ->whereYear('paymentDate', $currentYear)
            ->sum('amount');
        $totalYearRevenue = DB::table('payments')
            ->whereYear('paymentDate', $currentYear)
            ->sum('amount');

        // Get the current month and year
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;

        // Get the first and last day of the current month
        $startDate = Carbon::create($currentYear, $currentMonth, 1)->startOfMonth();
        $endDate = Carbon::create($currentYear, $currentMonth, 1)->endOfMonth();

        // Calculate the total amount for the current month
        $totalCurrentMonthAmount = Payment::whereBetween('created_at', [$startDate, $endDate])->sum('amount');
        // Get the current date
        $currentDate = Carbon::now();

        // Get the start and end dates of this week
        $thisWeekStart = $currentDate->startOfWeek();
        $thisWeekEnd = $currentDate->endOfWeek();

        // Get the start and end dates of next week
        $nextWeekStart = $currentDate->copy()->addWeek()->startOfWeek();
        $nextWeekEnd = $currentDate->copy()->addWeek()->endOfWeek();

        // Count the number of users whose subscription ends this week
        $usersEndingThisWeek = Payment::whereDate('subEndDate', '>=', $thisWeekStart)
            ->whereDate('subEndDate', '<=', $thisWeekEnd)
            ->count();

        // Count the number of users whose subscription ends next week
        $usersEndingNextWeek = Payment::whereDate('subEndDate', '>=', $nextWeekStart)
            ->whereDate('subEndDate', '<=', $nextWeekEnd)
            ->count();

        // Get the current time
        $currentDateTime = Carbon::now();

        // Define the session expiration time
        $sessionExpiration = config('session.lifetime') * 60;

        // Calculate the cutoff time for active sessions
        $cutoffTime = $currentDateTime->subSeconds($sessionExpiration);

        // Retrieve the total number of users who have active sessions
        // Mobile users online = heartbeat within the last 2 minutes (see POST /api/heartbeat)
        $totalUsersOnline = User::online()->count();
        $totalUsersOnlinePercentage = $totalUsers > 0 ? ($totalUsersOnline / $totalUsers) * 100 : 0;
        $paidUsersCount = DB::table('payments')->distinct('userId')->count();
        $unPaidUsersCount = $totalUsers - $paidUsersCount;
        $currentMonth = Carbon::now()->format('Y-m');
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        // Retrieve the daily amounts and payment methods for the current month
        $paymentData = DB::table('payments')
            ->selectRaw('DATE(created_at) AS payment_date, paymentMethod, SUM(amount) AS total_amount')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status','success')
            ->groupBy('payment_date', 'paymentMethod')
            ->orderBy('payment_date')
            ->get();
        $paymentData = json_encode($paymentData);
        // failed and success payments transactions
        $failedCount = DB::table('payments')->where('status', 'failed')->count();
        $successCount = DB::table('payments')->where('status', 'success')->count();

        // Get the latest live tv comment
        $latestProgram = TvStreamPrograms::latest()->first();

        $programId = optional($latestProgram)->id;

        // Count the comments for the programId of the latest live tv comment
        $tvCommentCount = TV_Comments::where('programId', $programId)->count();

        // Count the reactions for the programId of the latest live tv comment
        $tvReactionCount = TV_Comments::where('programId', $programId)
//            ->whereNotNull('reactionId')
            ->count();

        // Get the latest live stream
        $latestRadioProgram = Program::latest()->first();

        $radioProgramId = optional($latestRadioProgram)->id;
//        dd($radioProgramId);

        // Count the comments for the programId of the latest live stream comment
        $radioCommentCount = Comment::where('programId', $radioProgramId)->count();


        // Count the reactions for the programId of the latest live stream comment
          $radioReactionCount = DB::table('reactions')
            ->join('comments', 'reactions.commentId', '=', 'comments.id')
            ->where('comments.programId', $radioProgramId)
            ->count();
//        dd($radioReactionCount);



        // get the latest live tv view
        $latestTvView = tvStreams::latest()->first();
        if ($latestTvView) {
            $tvViewProgramId = $latestTvView->programId;
            $tvViewsCount = tv_stream::where('programId', $tvViewProgramId)->count();
        } else {
            $tvViewsCount = 0;
        }

        // get the latest live radio view
        $latestRadioView = radioStreams::latest()->first();
        if ($latestRadioView) {
            $radioViewProgramId = $latestRadioView->programId;
            $radioViewsCount = radioStreams::where('programId', $radioViewProgramId)->count();
        } else {
            $radioViewsCount = 0;
        }

        $app_version = DB::table('app_installations')->select('app_version')
            ->latest()->first();

             $liveTvStreamsCount = DB::table('stream_views')
                        ->count();


        $data = compact('totalUsers', 'subscribedUsers', 'unsubscribedUsers','mostUsedPaymentMethod'
            ,'totalYearRevenue','totalPrograms', 'totalSubscribers','totalActiveSubscribers',
            'totalInactiveSubscribers','totalCurrentMonthAmount','usersEndingNextWeek','usersEndingThisWeek','totalUsersOnlinePercentage','paidUsersCount',
            'unPaidUsersCount','paymentData','failedCount','tvViewsCount','radioViewsCount',
            'newUsersThisMonth','newProgramsThisMonth','streamsCount',
            'successCount','liveTvStreamsCount','totalUsersOnline','tvReactionCount','tvCommentCount','radioCommentCount','radioReactionCount','app_version'
        );

        $data = array_merge($data, $this->managementAnalytics());
        $data['dashboardGeneratedAt'] = now();

        return $data;
    }




    

    /**
     * By PRINCE 
     * Return the count of live TV and radio streams in the last two minutes
     *
     * @return \Illuminate\Http\JsonResponse
     */

    /**
     * Analytics for administrators / managers (the platform is free: no revenue metrics).
     * Every number is computed from existing tables; all queries are aggregates.
     */
    private function managementAnalytics(): array
    {
        $now = now();
        $weekAgo = $now->copy()->subDays(7);
        $twoWeeksAgo = $now->copy()->subDays(14);
        $monthAgo = $now->copy()->subDays(30);

        // Active users (mobile heartbeat, see POST /api/heartbeat)
        $activeUsers24h = User::where('last_seen_at', '>=', $now->copy()->subDay())->count();
        $activeUsers7d = User::where('last_seen_at', '>=', $weekAgo)->count();

        // App installs
        $installs = DB::table('app_installations');
        $totalInstalls = (clone $installs)->count();
        $installsThisMonth = (clone $installs)->where('created_at', '>=', $now->copy()->startOfMonth())->count();
        // Active = device checked in within the window (installs only ever grow; this doesn't)
        $activeSince = $now->copy()->subDays(\App\Models\AppInstallation::ACTIVE_WINDOW_DAYS);
        $activeInstalls = (clone $installs)->where('last_seen_at', '>=', $activeSince)->count();
        $installsWithAccount = (clone $installs)->whereNotNull('user_id')->count();

        // 30-day growth: new registrations vs new installs per day
        $days = collect(range(29, 0))->map(function ($ago) use ($now) {
            return $now->copy()->subDays($ago)->toDateString();
        });
        $dailyCounts = function ($table) use ($monthAgo) {
            return DB::table($table)
                ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
                ->where('created_at', '>=', $monthAgo->copy()->startOfDay())
                ->groupBy('day')
                ->pluck('total', 'day');
        };
        $registrationsByDay = $dailyCounts('users');
        $installsByDay = $dailyCounts('app_installations');
        $growth = [
            'labels' => $days->map(function ($d) { return Carbon::parse($d)->format('d M'); })->values(),
            'registrations' => $days->map(function ($d) use ($registrationsByDay) { return (int) ($registrationsByDay[$d] ?? 0); })->values(),
            'installs' => $days->map(function ($d) use ($installsByDay) { return (int) ($installsByDay[$d] ?? 0); })->values(),
        ];
        $registrations30d = array_sum($growth['registrations']->all());
        $installs30d = array_sum($growth['installs']->all());

        // Engagement: last 7 days vs the 7 days before
        $countBetween = function (array $tables, $from, $to) {
            return collect($tables)->sum(function ($table) use ($from, $to) {
                return DB::table($table)->whereBetween('created_at', [$from, $to])->count();
            });
        };
        $engagementMetrics = [
            'Comments' => ['comments', 'news_comments', 'radio_comments'],
            'Replies' => ['replies'],
            'Reactions' => ['reactions', 'news_reactions', 'news_comments_reactions'],
            'Content views' => ['program_views', 'vod_viewers', 'news_viewers', 'stream_views'],
        ];
        $engagement = [];
        foreach ($engagementMetrics as $label => $tables) {
            $tables = array_values(array_filter($tables, function ($t) { return \Schema::hasTable($t); }));
            $current = $countBetween($tables, $weekAgo, $now);
            $previous = $countBetween($tables, $twoWeeksAgo, $weekAgo);
            $engagement[] = [
                'label' => $label,
                'value' => $current,
                'change' => $previous > 0 ? round((($current - $previous) / $previous) * 100) : null,
            ];
        }

        // Users by country (top 5 + other)
        $byCountry = User::selectRaw("UPPER(COALESCE(NULLIF(TRIM(country), ''), '??')) as code, COUNT(*) as total")
            ->groupBy('code')
            ->orderByDesc('total')
            ->get();
        $countryNames = collect(config('countries.active', []))->pluck('name', 'code');
        $topCountries = $byCountry->take(5)->map(function ($row) use ($countryNames) {
            return ['label' => $row->code === '??' ? 'Not set' : ($countryNames[$row->code] ?? $row->code), 'total' => (int) $row->total];
        })->values();
        $otherCountries = (int) $byCountry->slice(5)->sum('total');
        if ($otherCountries > 0) {
            $topCountries->push(['label' => 'Other', 'total' => $otherCountries]);
        }

        // Most watched programs (last 30 days)
        $viewTables = array_values(array_filter(['vod_viewers', 'program_views'], function ($t) { return \Schema::hasTable($t); }));
        $views = null;
        foreach ($viewTables as $table) {
            $q = DB::table($table)->select('programId')->where('created_at', '>=', $monthAgo);
            $views = $views ? $views->unionAll($q) : $q;
        }
        $topPrograms = $views
            ? DB::query()->fromSub($views, 'v')
                ->join('programs', 'programs.id', '=', 'v.programId')
                ->selectRaw('programs.id, programs.title, COUNT(*) as views')
                ->groupBy('programs.id', 'programs.title')
                ->orderByDesc('views')
                ->limit(5)
                ->get()
            : collect();

        // App platforms (all devices) & versions in use (active devices only, so
        // phones that stopped using the app don't hold old versions on the chart)
        $platforms = DB::table('app_installations')
            ->selectRaw("LOWER(COALESCE(NULLIF(TRIM(platform), ''), 'unknown')) as label, COUNT(*) as total")
            ->groupBy('label')->orderByDesc('total')->limit(4)->get();
        $appVersions = DB::table('app_installations')
            ->where('last_seen_at', '>=', $activeSince)
            ->selectRaw("COALESCE(NULLIF(TRIM(app_version), ''), 'unknown') as version, COUNT(*) as total")
            ->groupBy('version')->orderByDesc('total')->limit(5)->get();

        return compact(
            'activeUsers24h', 'activeUsers7d', 'totalInstalls', 'installsThisMonth',
            'activeInstalls', 'installsWithAccount',
            'growth', 'registrations30d', 'installs30d', 'engagement',
            'topCountries', 'topPrograms', 'platforms', 'appVersions'
        );
    }

    /**
     * JSON for the dashboard "Users Online" card (polled every 60s).
     * Online = mobile heartbeat within User::ONLINE_WINDOW_SECONDS.
     */
    public function onlineUsers()
    {
        $total = User::count();
        $online = User::online()->count();

        $recent = User::whereNotNull('last_seen_at')
            ->orderByDesc('last_seen_at')
            ->limit(5)
            ->get(['id', 'name', 'last_seen_at'])
            ->map(function ($user) {
                return [
                    'name' => $user->name,
                    'online' => $user->is_online,
                    'last_seen' => $user->last_seen_at->diffForHumans(),
                ];
            });

        return response()->json([
            'online' => $online,
            'offline' => max(0, $total - $online),
            'total' => $total,
            'window_minutes' => intdiv(User::ONLINE_WINDOW_SECONDS, 60),
            'recent' => $recent,
            'updated_at' => now()->format('H:i:s'),
        ]);
    }

    public function liveTvRadioStreams()
    {
        $currentDateTime = now();
        $twoMinutesAgo = $currentDateTime->subMinutes(2)->format('Y-m-d H:i:s');

        $liveTvStreamsCount = DB::table('streams')
            ->where('created_at', '>=', $twoMinutesAgo)
            ->distinct()
            ->count();

        $liveRadioStreamsCount = DB::table('radio_streams')
            ->where('created_at', '>=', $twoMinutesAgo)
            ->distinct()
            ->count();

        return response()->json([
            'liveTvStreamsCount' => $liveTvStreamsCount,
            'liveRadioStreamsCount' => $liveRadioStreamsCount
        ]);
    }


}
