<?php


namespace App\Helpers;


use App\Models\MpambaPaymentCallback;
use App\Models\Project;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;

class MpambaHelper extends PaymentsHelper
{
    public static $channel = "Mpamba";

    public static function Callback($request) {
        $error_code = HTTP_INTERNAL_SERVER_ERROR;
        try {
            $filename = "mpamba/".date("Ymdhis") . ".log";
            Storage::put("{$filename}", json_encode($request->all()));
        } catch (Exception $exception) {

        }

        self::$reference = $request->external_ref;
        self::$providerReference =  $request->transaction_id;
        self::$status = FAILED;

        if((int) $request->result_code === 200) {
            self::$status = SUCCESS;
            return true;
        }

        return false;
    }

    /**
     * @param $account
     * @param $amount
     * @param $description
     * @param string $currency
     * @param string $countryCode
     * @param false $sandbox
     * @return \Illuminate\Http\JsonResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @payload:
     * {
            "msisdn": "265888313788",
            "amount": "50",
            "receiver_type": 4,
            "receiver_identifier": "500574",
            "tran_id": "F509897",
            "remark": "football ticket payment - VIP"
        }
     */
    public static function PushPayment($account, $amount, $description, $currency="MWK", $countryCode="MW") {
        $sandbox = config('mbc.payments.mpamba.sandbox_enabled');

        $id = config('mbc.payments.mpamba.api_caller');
        $password= config('mbc.payments.mpamba.access_token');
        $pushURL = 'https://openapi.tnmmpamba.co.mw/api/USSDPush/';

        $trans_id = "MPAMBA2KANEMA{$description}";

        if($sandbox) {
            $pushURL = 'https://openapi.tnmmpamba.co.mw/api/USSDPush/';
        }

        try {
            // Prepare Payment api data
            $data = [
                "msisdn"=> "{$account}",
                "amount"=> "{$amount}",
                "receiver_type"=> 4,
                "receiver_identifier"=> "500574",
                "tran_id"=> "{$trans_id}",
                "remark"=> "{$description}"
            ];

            // Push request
            $client = new Client([
                'headers' => [
                    'Api_caller'=> $id,
                    'Access_Token'=> $password,
                    'Content-Type' => 'application/json'
                ]
            ]);

            $response = $client->post($pushURL, ['body' => json_encode($data)]);
        }
        catch (Exception $exception) {
            self::$exception = $exception->getMessage();
            self::$message = "Push payment failed.";
            return false;
        }

        self::$reference = $trans_id;
        self::$message = "Payment pushed successfully";
        return true;
    }
}
