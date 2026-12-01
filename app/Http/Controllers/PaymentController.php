<?php

namespace App\Http\Controllers;

use App\Helpers\SubscriptionHelper;
use App\Models\Transaction;
use App\Models\Subscription;
use App\Helpers\Helper;
use App\Helpers\UserSession;
use App\Models\User;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    //
    public function index () {

            // $payments = User::query()
            //     ->join('payments', 'users.id', '=', 'payments.userId')
            //     ->select(
            //         'users.id',
            //         'users.name as name',
            //         'users.phone as phone',
            //         'users.city as city',
            //         'users.country as country',
            //         'payments.paymentDate as paymentDate',
            //         'payments.paymentMethod as paymentMethod',
            //         'payments.amount as amount'
            //     )->get();

            $payments = DB::table('transactions')
                ->join('users', 'transactions.payer_user_id', '=', 'users.id')
                ->select(
                    'users.id',
                    'users.name as name',
                    'users.phone as phone',
                    'users.city as city',
                    'users.country as country',
                    DB::raw('DATE(transactions.created_at) as paymentDate'),
                    'transactions.channel as paymentMethod',
                    'transactions.source_account',
                    'transactions.amount as amount',
                    DB::raw('CONCAT(transactions.tier_duration, " ", transactions.tier_type) as duration'),
                    'transactions.status as status',
                )
                ->get();

        return view("payments.index", compact('payments'));
    }

    public function serviceProvidersAPI(Request $request) {
        $validationRules = [
            'longitude'  => 'required',
            'latitude' => 'required',
            'country' => 'required',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        $user = $request->user();
        $scope = UserSession::RegisteredInMalawi($user) ? "MW" : "INTERNATIONAL";

        $ignore = "";
        if(config('mbc.payments.visa_disabled')){
            $ignore = "/VISA";
        }

        if(config('mbc.payments.airtel.disabled')){
            $ignore = empty($ignore) ?  "/Airtel Money" : "{$ignore}-Airtel Money";
        }

        if(config('mbc.payments.mpamba.disabled')){
            $ignore = empty($ignore) ?  "/Mpamba" : "{$ignore}-Mpamba";
        }

        if(config('mbc.payments.paystack_disabled')){
            $ignore = empty($ignore) ?  "/Paystack" : "{$ignore}-Paystack";
        }

        $url_path = "api/get-active-payment-providers/{$scope}{$ignore}";

        $response =  Helper::Get("https://payments.imosys.mw", "{$url_path}");

        # FIXME: PAYMENT_API_BASE_URL should point to digital ocean
        # $url_path = PAYMENT_API_BASE_PATH . "get-active-payment-providers/{$scope}";
        # $response =  Helper::Get(PAYMENT_API_BASE_URL, "{$url_path}");
        $data = $response['data'];
        $data['status'] = DISABLED;
        $data['payment_link'] = [
            'url'=> "push-user-payment",
            'type'=>'post',
        ];
        return Helper::APIResponse(1, "request completed successfully", $data);
    }

    /**
     * GET /api/check-user-subscription-status
     * Whether the logged-in user has an active subscription, and until when.
     */
    public function checkUserSubscriptionStatusAPI(Request $request) {
        $user = $request->user();

        $current = Subscription::where('user_id', $user->id)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->orderByDesc('end_date')
            ->first();

        $paid = SubscriptionHelper::UserHasActiveSubscription($user);

        return Helper::APIResponse(1, $paid ? "Subscription is active" : "No active subscription", HTTP_OK, [
            'paid' => $paid,
            'subscription' => $current ? [
                'start_date' => $current->start_date->toIso8601String(),
                'end_date' => $current->end_date->toIso8601String(),
                'days_left' => now()->diffInDays($current->end_date),
            ] : null,
        ]);
    }

    /**
     * POST /api/payment/user/transactions
     * The logged-in user's payment transactions, newest first (paginated, ?page=N).
     */
    public function userTransactionsAPI(Request $request) {
        $transactions = Transaction::where('payer_user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20, ['id', 'reference', 'amount', 'currency_code', 'channel', 'status',
                'tier_duration', 'tier_type', 'peer_identifier', 'created_at']);

        return Helper::APIResponse(1, "Transactions retrieved", HTTP_OK, [
            'transactions' => $transactions->items(),
            'current_page' => $transactions->currentPage(),
            'last_page' => $transactions->lastPage(),
            'total' => $transactions->total(),
        ]);
    }
}
