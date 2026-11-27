<?php

namespace App\Http\Controllers;

use App\Helpers\AirtelMoneyHelper;
use App\Helpers\MpambaHelper;
use App\Helpers\SubscriptionHelper;
use App\Models\Subscription;
use App\Models\Transaction;
use Exception;
use App\Helpers\Helper;
use App\Models\payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use function GuzzleHttp\Promise\all;

class SubscriptionController extends Controller
{
    public function index() {


        $subscribers = User::query()
            ->join('payments', 'users.id', '=', 'payments.userId')
            ->select(
                'users.id',
                'users.name as name',
                'users.phone as phone',
                'users.city as city',
                'users.country as country',
                'payments.subStartDate as subStartDate',
                'payments.subEndDate as subEndDate'
            )
            ->get();

           return view('user_subscriptions.index', compact('subscribers'));
    }

    public function pushPaymentAPI(Request $request) {
        $validationRules = [
            'channel' => 'required|string',
            'account_number' => 'required|string',
            'amount' => 'required|string',
            'duration' => 'required|numeric',
            'period_type' => 'required|string|in:months,week',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Request Failed; {$validation_error}", HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }


        try {
            // Determine payee_user_id
            if($request->has('peer_identifier')) {
                $peer = User::where('email', $request->peer_identifier)->orWhere('phone', $request->peer_identifier)->first();
                if(!$peer) {
                    return Helper::APIResponse(0, "Peer identifier not found.", null, HTTP_NOT_FOUND);
                }
                $payee_user_id = $peer->id;

                $uid = "KUSP{$payee_user_id}".date("YmdHis"); //now()->timestamp;

            } else {
                $payee_user_id = $request->user()->id;
                $uid = "KUS{$payee_user_id}".now()->timestamp;
            }

            $account = $request->account_number;
            $amount = $request-> amount;
            $channel = $request->channel;

            try {
                switch (trim($channel)) {
                    case "airtel-money":
                        $sandbox = env('AIRTEL_MONEY_SANDBOX');
                        $paymentRequest = AirtelMoneyHelper::PushPayment(
                            $account,
                            $amount,
                            $uid
                        );
                        $reference= AirtelMoneyHelper::$reference;
                        $currency = AirtelMoneyHelper::$currency;
                        break;
                    case "mpamba":
                        $sandbox = env('MPAMBA_SANDBOX');
                        $paymentRequest = MpambaHelper::PushPayment(
                            $account,
                            $amount,
                            $uid
                        );

                        $reference= MpambaHelper::$reference;
                        $currency = MpambaHelper::$currency;
                        break;
                    default:
                        throw new Exception("Selected Channel is not supported currently");
                }
            }
            catch (Exception $exception) {
                throw new Exception($exception->getMessage());
            }


            if(!$paymentRequest) {
               throw new Exception("Failed to process your payment Exception: ". AirtelMoneyHelper::$exception. " Message: ". AirtelMoneyHelper::$message);
            }

            $transaction = new Transaction();
            $transaction->amount = $request->amount;
            $transaction->channel = $channel;
            $transaction->source_account = $account;
            $transaction->currency_code = $currency;
            $transaction->reference = $reference;
            $transaction->status = 'pending';
            $transaction->payer_user_id = $request->user()->id;
            $transaction->source_ip_address = $request->ip();
            $transaction->is_sandbox = $sandbox;
            $transaction->tier_duration = $request->duration;
            $transaction->tier_type = $request->period_type;

            if(!empty($request->peer_identifier)) {
                $transaction->peer_identifier = $request->peer_identifier;
            }

            return $transaction->save();

            // Create the Transaction
            $transaction = new Transaction();
            $transaction->amount = $request->amount;
            $transaction->channel = $request->channel;
            $transaction->source_account = $request->account_number;
            $transaction->payee_user_id = $payee_user_id;
            $transaction->status = 'pending';
            $transaction->currency_code = 'MWK';
            $transaction->source_ip_address = $request->ip(); // Laravel Request method to get IP address
            $transaction->save();
            /**
             * @Subscription will be created in callback method
             */

            return Helper::APIResponse(1, "Transaction and subscription processed successfully.", ['transaction_id' => $transaction->id, 'subscription_id' => $subscription->id], HTTP_OK);
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "Error processing request: " . $exception->getMessage(), ["payload"=> $request->all()]);
        }
    }

    public function paymentCallbackAPI(Request $request) {
        $validationRules = [
            'provider'  => 'required',
            'merchant'  => 'required',
        ];

        $validator = Validator::make([
            'provider'=> $request->provider,
            'merchant'=> $request->merchant
        ], $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        try {
            switch (trim(strtolower($request->provider))) {
                case "airtelmoney":
                    $callbackRequest = AirtelMoneyHelper::Callback($request);
                    $reference= AirtelMoneyHelper::$reference;
                    $providerReference = AirtelMoneyHelper::$providerReference;
                    $status = AirtelMoneyHelper::$status;
                    break;
                case "mpamba":
                    $callbackRequest = MpambaHelper::Callback($request->all());
                    $reference= MpambaHelper::$reference;
                    $providerReference = MpambaHelper::$providerReference;
                    $status = MpambaHelper::$status;
                    break;
                default:
                    throw new Exception("Selected Channel is not supported currently");
            }

            if (empty($reference)) {
                throw new Exception("Failed to handle callback request data, check payload $reference");
            }

            // Update Transaction
            // Retrieve the transaction by its reference ID
            $transaction = Transaction::where('reference', $reference)->first();

            if (!$transaction) {
                // Transaction not found, could log this or handle accordingly
                throw new Exception("Transaction record not found, check payload");
            }

            // Update the transaction's status
            $transaction->status = $status;
            $transaction->callback_ip_address = $request->ip();

            // Update the provider reference if provided
            if (!empty($providerReference)) {
                $transaction->payment_provider_reference = $providerReference;
            }

            // Save the changes to the database
            $transaction->save();

            // Create subscription record only when payment is successful
            if($callbackRequest) {
                // Get subscriber
                $payee_user_id = $transaction->payer_user_id;

                if(!empty($transaction->peer_identifier))
                {
                    $payee = $transaction->peer_identifier;
                    try {
                        $peer = User::where('email', $payee)->orWhere('phone', $payee)->first();
                        $payee_user_id = $peer->id;
                    }
                    catch (Exception $exception) {
                        // defaults to payer account
                    }
                }

                // Calculate subscription dates
                $duration = $transaction->tier_duration;
                $period_type = $transaction->tier_type;

                switch (strtolower($period_type)) {
                    case "months":
                        $periodDays = 30;
                        break;
                    case "week":
                        $periodDays = 7;
                        break;
                    default:
                        $periodDays = $duration;
                }

                $daysToAdd = $duration * $periodDays; // Assuming 'week' means 7 days
//                $lastSubscription->end_date->addDay()
                // Check for existing active subscription

                $subscribed = SubscriptionHelper::UserHasActiveSubscription(User::find($payee_user_id));
                $lastSubscription = Subscription::where('user_id', $payee_user_id)->orderBy('end_date', 'desc')->first();
                $startDate = $subscribed ?  $lastSubscription->end_date : Carbon::now();

                // Create the Subscription
                $subscription = new Subscription();
                $subscription->user_id = $payee_user_id;
                $subscription->start_date = $startDate;
                $subscription->end_date = $startDate->copy()->addDays($daysToAdd);
                $subscription->transaction_id = $transaction->id;
                $subscription->uid = $transaction->reference;
                $subscription->is_sandbox = $transaction->is_sandbox;
                $subscription->save();
            }
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "Failed to process the callback",HTTP_FAILED, ['errors'=> $exception->getMessage(), "payload"=> $request->all()]);
        }

        return Helper::APIResponse(1, "Callback processed successfully",HTTP_OK, ["payload"=> $request->all()]);
    }
}
