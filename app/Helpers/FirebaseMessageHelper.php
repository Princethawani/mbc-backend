<?php


namespace App\Helpers;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
//use Google\Auth\ApplicationDefaultCredentials; # composer require google/auth


class FirebaseMessageHelper
{
    public static $projectID = "mibawa-mobile-app";
    public static $accessToken = "fdda5a11a93861135caeef7b399bc9c050d7f3f0";

    function getGoogleAccessToken() {
        $json_file = storage_path('app/google-service-account.json'); // Path to your service account JSON file
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $json_file);

        $google_credentials = ApplicationDefaultCredentials::getCredentials();
        $middleware = ApplicationDefaultCredentials::getMiddleware($google_credentials);
        $stack = HandlerStack::create();
        $stack->push($middleware);

        $client = new Client(['handler' => $stack]);

        $response = $client->request('POST', 'https://oauth2.googleapis.com/token', [
            'form_params' => [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $google_credentials->fetchAuthToken()['id_token'],
            ],
        ]);

        $token = json_decode($response->getBody()->getContents(), true);
        return $token['access_token'] ?? null;
    }


    public static function SendNotification($deviceToken, $title, $body, $data, $sound) {
//        $accessToken = getGoogleAccessToken();
        $projectID = env('FIREBASE_MESSAGING_PROJECT_ID');
        $accessToken = env('FIREBASE_MESSAGING_ACCESS_TOKEN');

        $client = new Client();
        $url = "https://fcm.googleapis.com/v1/projects/{$projectID}/messages:send";

        $response = $client->request('POST', $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'message' => [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body
                    ],
                    'android' => [
                        'notification' => [
                            'sound' => $sound,
                        ],
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => $sound,
                            ],
                        ],
                    ],
                    'data' => $data,
                ],
            ],
        ]);

        return json_decode($response->getBody()->getContents(), true);
    }
}
