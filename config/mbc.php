<?php

/*
|--------------------------------------------------------------------------
| MBC app settings
|--------------------------------------------------------------------------
| Every app-specific .env value is read here (and only here), so the app also
| works with `php artisan config:cache`. In code use config('mbc.…'), never env().
| Defaults belong HERE: config('key', $default) ignores $default when the key exists with a null value.
| After changing .env on a server with cached config, run `php artisan config:cache` again.
*/

return [

    // Page meta tags (layouts/app, layouts/guest)
    'header' => [
        'description' => env('HEADER_DESCRIPTION'),
        'keywords'    => env('HEADER_KEYWORDS'),
        'canonical'   => env('HEADER_CANONICAL'),
    ],

    // Footer credit
    'footer' => [
        'developer'         => env('DEVELOPER'),
        'developer_website' => env('DEVELOPER_WEBSITE'),
        'powered_by'        => env('POWERED_BY'),
    ],

    // App accounts
    'deny_access'                    => env('DENY_ACCESS'),
    'force_international_user_email' => env('FORCE_INTERNATIONAL_USER_EMAIL'),

    // One-time passwords
    'otp' => [
        'email_enabled'      => env('OTP_EMAIL_ENABLED'),
        'sms_enabled'        => env('OTP_SMS_ENABLED'),
        'in_app_enabled'     => env('OTP_IN_APP_ENABLED'),
        // Local development only (APP_ENV=local): include the code in API responses.
        'return_in_response' => env('OTP_RETURN_IN_RESPONSE', false),
        // Local development only (APP_ENV=local or development): print codes in the terminal and log instead of sending SMS/email.
        'console'            => env('OTP_CONSOLE', false),
    ],

    'subscription_enabled' => env('SUBSCRIPTION_ENABLED'),

    // Payments
    'payments' => [
        'airtel' => [
            'id'       => env('AIRTEL_MONEY_ID'),
            'secret'   => env('AIRTEL_MONEY_SECRET'),
            'auth_url' => env('AIRTEL_MONEY_AUTH_URL'),
            'push_url' => env('AIRTEL_MONEY_PUSH_URL'),
            'sandbox'  => env('AIRTEL_MONEY_SANDBOX'),
            'disabled' => env('AIRTEL_MONEY_DISABLED'),
        ],
        'mpamba' => [
            'access_token'    => env('MPAMBA_ACCESS_TOKEN'),
            'api_caller'      => env('MPAMBA_API_CALLER'),
            'push_url'        => env('MPAMBA_PUSH_URL'),
            'sandbox'         => env('MPAMBA_SANDBOX'),
            'sandbox_enabled' => env('MPAMBA_SANDBOX_ENABLED'),
            'disabled'        => env('MPAMBA_DISABLED'),
        ],
        'paystack_disabled' => env('PAYSTACK_DISABLED'),
        'visa_disabled'     => env('VISA_DISABLED'),
    ],

    // Firebase Cloud Messaging (push notifications)
    'firebase' => [
        'project_id'   => env('FIREBASE_MESSAGING_PROJECT_ID'),
        'access_token' => env('FIREBASE_MESSAGING_ACCESS_TOKEN'),
    ],

    // Dashboard figures cache, in minutes (0 = no cache)
    'dashboard_cache_minutes' => env('DASHBOARD_CACHE_MINUTES', 5),

    // Emails about unexpected errors (App\Services\ErrorAlerts)
    'error_alerts' => [
        'emails'           => env('ERROR_ALERT_EMAILS', ''),
        'throttle_minutes' => env('ERROR_ALERT_THROTTLE_MINUTES', 30),
    ],

    // Proxies whose X-Forwarded-* headers are trusted (App\Http\Middleware\TrustProxies)
    'trusted_proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1'),
];
