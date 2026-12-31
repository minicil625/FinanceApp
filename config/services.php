<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    // Groq API (Primary Vision & Text LLM for Receipt Parsing)
    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'vision_model' => env('GROQ_VISION_MODEL', 'meta-llama/llama-4-scout-17b-16e-instruct'),
        'text_model' => env('GROQ_TEXT_MODEL', 'llama-3.3-70b-versatile'),
    ],

    // Together AI (Secondary Vision LLM Fallback)
    'together' => [
        'api_key' => env('TOGETHER_API_KEY'),
        'vision_model' => env('TOGETHER_VISION_MODEL', 'meta-llama/Llama-4-Scout-17B-16E-Instruct'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
