<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'infobip' => [
        'api_key' => env('INFOBIP_API_KEY'),
        'base_url' => env('INFOBIP_BASE_URL', 'https://api.infobip.com'),
        'sender' => env('INFOBIP_SENDER'),
        'whatsapp_template' => env('INFOBIP_WHATSAPP_TEMPLATE', 'test_whatsapp_template_en'),
    ],

    'openweather' => [
        'api_key' => env('OPENWEATHER_API_KEY'),
    ],

    'ai' => [
        'endpoint' => env('AI_MODEL_ENDPOINT', 'http://fastapi:3658/api/v1/analyze'),
        'timeout' => (int) env('AI_MODEL_TIMEOUT', 15),
    ],

    'iot' => [
        'api_key' => env('IOT_API_KEY'),
    ],

];
