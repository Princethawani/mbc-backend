<?php


namespace App\Helpers;


use App\Models\Transaction;

class PaymentsHelper
{
    public static $message = "";
    public static $exception = "";
    public static $reference = "";
    public static $channel = "";
    public static $account ="";
    public static $currency = "MWK";
    public static $country = "MW";
    public static $status = "failed";
    public static $subscription = [];
    public static $providerReference = "";


    public static function Callback($request) {}

    public static function PushPayment($account, $amount, $description, $currency="MWK", $countryCode="MW") {}

    protected static function AddTransactionRecord($subscription, $account, $amount, $reference, $currency="MWK", $location="MW", $sandbox=false) {
        $transaction = new Transaction();
        $transaction->amount = $amount;
        $transaction->channel = self::$channel;
        $transaction->source_account = $account;
        $transaction->currency_code = $currency;
        $transaction->reference = $reference;
        $transaction->status = 'pending';
        $transaction->payee_user_id = request()->user()->id;
        $transaction->source_ip_address = request()->ip();
        $transaction->is_sandbox = $sandbox;
        $transaction->tier_duration = $subscription->duration;
        $transaction->tier_type = $subscription->type;

        if(!empty($subscription->peer)) {
            $transaction->peer_identifier = $subscription->peer;
        }

        return $transaction->save();
    }

    protected static function UpdateTransactionRecord($reference, $status, $providerReference="") {
        // Retrieve the transaction by its reference ID
        $transaction = Transaction::where('reference', $reference)->first();

        if (!$transaction) {
            // Transaction not found, could log this or handle accordingly
            return false;
        }

        // Update the transaction's status
        $transaction->status = $status;

        // Update the provider reference if provided
        if (!empty($providerReference)) {
            $transaction->provider_reference = $providerReference;
        }

        // Save the changes to the database
        if($transaction->save()) {
            self::$subscription =  (object)[
                "duration"=> $transaction->tier_duration,
                "type"=> $transaction->tier_type,
                "peer"=> $transaction->peer_identifier,
            ];

            return true;
        }

        return false;
    }
}
