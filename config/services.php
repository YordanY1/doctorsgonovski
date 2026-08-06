<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Google tracking — GA4 + Google Ads conversion tracking. All values are
    | optional: when they are empty, no tracking scripts are rendered, so the
    | site ships safely before the accounts exist. Fill these in .env once the
    | Google Ads / GA4 accounts are created.
    */
    'google' => [
        'analytics_id' => env('GOOGLE_ANALYTICS_ID'),   // GA4 measurement id, e.g. G-XXXXXXXXXX
        'ads_id' => env('GOOGLE_ADS_ID'),               // Google Ads id, e.g. AW-XXXXXXXXXX
        'ads_call_label' => env('GOOGLE_ADS_CALL_LABEL'),
        'ads_form_label' => env('GOOGLE_ADS_FORM_LABEL'),
        'ads_book_label' => env('GOOGLE_ADS_BOOK_LABEL'),
    ],

];
