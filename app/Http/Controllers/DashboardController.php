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
use App\Models\program;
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

    public function index(Request $request) {
        // users
        $totalUsers = User::count();
        $totalPrograms = program::count();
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
        $totalUsersOnline = DB::table('users')
            ->join('sessions', 'users.id', '=', 'sessions.user_id')
            ->where('last_activity', '>', $cutoffTime)
            ->distinct('users.id')
            ->count();
        $totalUsersOnlinePercentage = ($totalUsersOnline / $totalUsers) * 100;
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

        $programId = $latestProgram->id;

        // Count the comments for the programId of the latest live tv comment
        $tvCommentCount = TV_Comments::where('programId', $programId)->count();

        // Count the reactions for the programId of the latest live tv comment
        $tvReactionCount = TV_Comments::where('programId', $programId)
//            ->whereNotNull('reactionId')
            ->count();

        // Get the latest live stream
        $latestRadioProgram = program::latest()->first();

        $radioProgramId = $latestRadioProgram->id;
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
            dd($tvViewsCount);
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
            'successCount','liveTvStreamsCount','totalUsersOnline','tvReactionCount','tvCommentCount','radioCommentCount','radioReactionCount','app_version'
        );

        return view("dashboard.index", $data);
    }




    

    /**
     * By PRINCE 
     * Return the count of live TV and radio streams in the last two minutes
     *
     * @return \Illuminate\Http\JsonResponse
     */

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
