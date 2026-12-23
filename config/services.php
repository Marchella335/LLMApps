<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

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

    'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
        'default_model' => env('OLLAMA_DEFAULT_MODEL', 'llama3.2:3b'),
        'bank_model' => env('OLLAMA_BANK_MODEL'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 120),
        'system_prompt_file' => env('OLLAMA_SYSTEM_PROMPT_FILE'),
        'document_file' => env('OLLAMA_DOCUMENT_FILE'),
        'schema_file' => env('OLLAMA_SCHEMA_FILE'),
        'bank_persona_name' => env('OLLAMA_BANK_PERSONA_NAME'),
    ],

];