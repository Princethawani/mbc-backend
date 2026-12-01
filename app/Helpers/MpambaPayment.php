<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MpambaPayment
{
  private static $wallet;
  private static $password;
  private static $baseURL;

  public static function initialize()
  {
    self::$wallet = config('mbc.payments.mpamba.api_caller');
    self::$password = config('mbc.payments.mpamba.access_token');
    self::$baseURL = config('mbc.payments.mpamba.push_url');
  } // end initialize

  public static function authenticate()
  {
    self::initialize();
    if (Cache::has('mpamba_token')) {
      return Cache::get('mpamba_token');
    }

    $response = Http::post(self::$baseURL . '/authenticate', [
      'wallet' => self::$wallet,
      'password' => self::$password
    ]);

    if ($response->successful()) {
        $data = $response->json()['data'];
        // var_dump($data);
        $filename = "mpamba/" . date("Ymdhis") . ".auth.log";
        Storage::put("{$filename}", json_encode($data));
        $expiresAt = Carbon::parse($data['expires_at']);

      Cache::put('mpamba_token', $data['token'], $expiresAt);
      return $data['token'];
    }

    return null;
  } // end authenticate

  public static function getToken()
  {
    return self::authenticate();
  } // end getToken

  public static function makePayment($msisdn, $amount, $transaction_id, $narration)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    // Validate MSISDN
    $validationResponse = self::validateMsisdn($msisdn);
    if (!isset($validationResponse['full_name'])) {
      return ['error' => 'Invalid MSISDN', 'status' => 400];
    }

    // Make payment
    $response = Http::withToken($token)->post(self::$baseURL . '/payments', [
      'msisdn' => $msisdn,
      'amount' => $amount,
      'transaction_id' => $transaction_id,
      'narration' => $narration
    ]);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'transaction_id' => $data['data']['transaction_id'],
        'receipt_number' => $data['data']['receipt_number'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end makePayment

  public static function checkTransactionStatus($transaction_id)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    $response = Http::withToken($token)->get(self::$baseURL . '/payments/' . $transaction_id);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'transaction_id' => $data['data']['transaction_id'],
        'receipt_number' => $data['data']['receipt_number'],
        'success' => $data['data']['success'],
        'result_description' => $data['data']['result_description'],
        'result_code' => $data['data']['result_code'],
        'created_at' => $data['data']['created_at'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end checkTransactionStatus

  public static function validateMsisdn($msisdn)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    $response = Http::withToken($token)->get(self::$baseURL . '/payments/validate/' . $msisdn);

    if ($response->successful()) {
      $data = $response->json();
//      var_dump($data);
//      return;
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
//        'full_name' => $data['data']['full_name'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end validateMsisdn

  public static function pushUssdPayment($msisdn, $amount, $transaction_id, $description)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    // Validate MSISDN
    $validationResponse = self::validateMsisdn($msisdn);
    if (!isset($validationResponse['full_name'])) {
      return ['error' => 'Invalid MSISDN', 'status' => 400];
    }
      echo "Line 168";
    // Push USSD payment
    $response = Http::withToken($token)->post(self::$baseURL . '/invoices', [
      'invoice_number' => $transaction_id,
      'amount' => $amount,
      'msisdn' => $msisdn,
      'description' => $description
    ]);

    $headers = [
      'Authorization' => 'Bearer ' . $token,
      'Content-Type' => 'application/json',
    ];


    // Push USSD payment
    // $response = Http::withHeaders($headers)->post("https://payouts.tnmmpamba.co.mw/api" . '/invoices', [
    //  'invoice_number' => $transaction_id,
    //  'amount' => $amount,
    //  'msisdn' => $msisdn,
    //  'description' => $description
    // ]);

      var_dump($response);
    if ($response->status() == 202) {
      return [
        'message' => $response->json()['message'],
        'errors' => $response->json()['errors'],
        'trace' => $response->json()['trace'],
        'data' => $response->json()['data'],
        'status' => 202
      ];
    }

    return [
      'message' => 'Request failed: ' . $response->json()['message'],
      'errors' => $response->json()['errors'],
      'status' => $response->status(),
      'request_headers' => $headers
    ];
  } // end pushUssdPayment

  public static function checkUssdPushPaymentStatus($invoice_number)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    $response = Http::withToken($token)->get(self::$baseURL . '/invoices/' . $invoice_number);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'invoice_number' => $data['data']['invoice_number'],
        'amount' => $data['data']['amount'],
        'msisdn' => $data['data']['msisdn'],
        'receipt_number' => $data['data']['receipt_number'],
        'settled_at' => $data['data']['settled_at'],
        'paid' => $data['data']['paid'],
        'reversal_transaction_id' => $data['data']['reversal_transaction_id'],
        'reversed' => $data['data']['reversed'],
        'reversed_at' => $data['data']['reversed_at'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end checkUssdPushPaymentStatus

  public static function refund($receipt_number)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    $response = Http::withToken($token)->post(self::$baseURL . '/invoices/refund/' . $receipt_number);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'trace' => $data['trace'],
        'reversal_transaction_id' => $data['data']['reversal_transaction_id'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end refund

  public static function changePassword($new_password, $new_password_confirmation)
  {
    $token = self::getToken();

    if (!$token) {
      return ['error' => 'Authentication failed', 'status' => 401];
    }

    $response = Http::withToken($token)->patch(self::$baseURL . '/password', [
      'new_password' => $new_password,
      'new_password_confirmation' => $new_password_confirmation
    ]);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'trace' => $data['trace'],
        'data' => $data['data'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end changePassword

  public static function forgotPassword($wallet)
  {
    self::initialize();

    $response = Http::post(self::$baseURL . '/password/forgot', [
      'wallet' => $wallet
    ]);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'trace' => $data['trace'],
        'data' => $data['data'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end forgotPassword

  public static function resetPassword($wallet, $new_password, $new_password_confirmation, $reset_code)
  {
    self::initialize();

    $response = Http::post(self::$baseURL . '/password/reset', [
      'wallet' => $wallet,
      'new_password' => $new_password,
      'new_password_confirmation' => $new_password_confirmation,
      'reset_code' => $reset_code
    ]);

    if ($response->successful()) {
      $data = $response->json();
      return [
        'message' => $data['message'],
        'errors' => $data['errors'],
        'trace' => $data['trace'],
        'data' => $data['data'],
        'status' => 200
      ];
    }

    return [
      'message' => 'Request failed',
      'errors' => $response->json()['errors'],
      'status' => $response->status()
    ];
  } // end resetPassword

  public static function paymentCallback($request)
  {
    $data = $request->all();

    return [
      'receipt_number' => $data['receipt_number'],
      'result_description' => $data['result_description'],
      'result_code' => $data['result_code'],
      'result_time' => $data['result_time'],
      'transaction_id' => $data['transaction_id'],
      'success' => $data['success']
    ];
  } // end paymentCallback
} // end MpambaPayment
