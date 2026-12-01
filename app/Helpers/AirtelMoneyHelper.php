<?php


namespace App\Helpers;

use Exception;
use App\Models\Project;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;

class AirtelMoneyHelper extends PaymentsHelper
{
    public static $channel = "Airtel Money";

    /**
     * @param $request
     * @return bool
     * @payload:
     * {"transaction":{"status_code":"TF","code":"DP008001013","id":"63db5bcbd63ee","message":"Transaction id is invalid"}}
     */
    public static function Callback($request){
        try {
            $filename = "airtel/".date("Y-m-d-H:i:s") . ".log";
            $callbackData = $request->transaction;
            Storage::put("{$filename}", json_encode($callbackData));
        } catch (Exception $e) {

        }

        $callbackData = is_string($callbackData) ? json_decode($callbackData) : $callbackData;
        $callbackData = (object) $callbackData;

        self::$reference = $callbackData->id;
        self::$status = FAILED;

        if(!empty($callbackData->airtel_money_id)) {
            self:$providerReference = $callbackData->airtel_money_id;
        }

        if($callbackData->status_code === "TS") {
            self::$status = SUCCESS;
            return true;
        }

        return false;
    }


    public static function PushPayment($account, $amount, $description, $currency="MWK", $countryCode="MW") {
        try {
            // Try to get Authentication code
            try {
                $id = config('mbc.payments.airtel.id');
                $password= config('mbc.payments.airtel.secret');
                $authURL = config('mbc.payments.airtel.auth_url');
                $pushURL = config('mbc.payments.airtel.push_url');

                $authHeader = [
                    'Accept'=> 'application/json',
                    'Content-Type' => 'application/json'
                ];

                $authData = [
                    "client_id"=> $id,
                    "client_secret"=> $password,
                    "grant_type"=> "client_credentials",
                ];

                $client = new Client([
                    'headers' =>  $authHeader,
                    'allow_redirects' => false,
                ]);

                $authRequest = $client->post($authURL, ['form_params' => $authData]);

                $authResponse =  json_decode($authRequest->getBody());
            }
            catch (Exception $exception) {
                throw new ("Failed payment authentication");
            }

            if(empty($authResponse->token_type) || empty($authResponse->access_token) || empty($authResponse->expires_in)) {
                throw new Exception("Authentication failed; please try again later.");
            }

            try {
                // Prepare Payment api data
                $msisdn = $account;
                $amount = $amount;
                $description = $description;
                $trans_id = "AIRTEL2KANEMA{$description}";
                $tokenType = ucfirst($authResponse->token_type);

                $paymentPushHeader = [
                    'Accept'=> '*/*',
                    'Content-Type' => 'application/json',
                    'X-Country'=> 'MW',
                    'X-Currency'=> 'MWK',
                    'Authorization'=> "{$tokenType} {$authResponse->access_token}",
                ];

                // prepare subscriber data
                $subscriber =  [
                    "country"=> $countryCode,
                    "currency"=> $currency,
                    "msisdn"=> Helper::RemovePhoneIntlCode($msisdn),
                ];

                // prepare transaction data
                $transaction =  [
                    "country"=> $countryCode,
                    "currency"=> $currency,
                    "amount"=> $amount,
                    "id"=> "{$trans_id}"
                ];

                // Payment Request Data
                $paymentPushData = [
                    "reference"=> $description,
                    "subscriber"=> $subscriber,
                    "transaction"=> $transaction,
                ];

                // make payment push request
                $paymentPushClient = new Client([
                    'headers' =>  $paymentPushHeader,
                    #'allow_redirects' => false,
                ]);

                $paymentPushRequest = $paymentPushClient->post($pushURL, ['body' => json_encode($paymentPushData)]);
            }
            catch (Exception $exception) {
               self::$exception = $exception->getMessage();
               throw new Exception("Push payment failed");
            }

            // process response
            $paymentPushStatusCode = (int) $paymentPushRequest->getStatusCode();

            if($paymentPushStatusCode == 200) {
                $paymentPushResponse = json_decode($paymentPushRequest->getBody());

                switch ($paymentPushResponse->status->success) {
                    case true:
                        break;
                    case false: default:
                        self::$exception = $paymentPushResponse->status->message;
                        throw new Exception("Push payment failed");
                }
            }
            else{
                throw new Exception("Push payment failed");
            }
        }
        catch (Exception $exception) {
            self::$message = $exception->getMessage();
            return false;
        }

        self::$reference= $trans_id;
        return true;
    }
}
