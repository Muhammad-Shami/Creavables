<?php

return [

    /*
    | WhatsApp Cloud API (official Meta integration).
    | Business-initiated messages must use an approved message template.
    | The template body should have 3 variables: {{1}} customer name,
    | {{2}} order number, {{3}} update message.
    */
    'whatsapp' => [
        'token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'template' => env('WHATSAPP_TEMPLATE_NAME', 'order_update'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '92'),
    ],

    /*
    | Brevo transactional email (https://www.brevo.com).
    | Create an API key in Brevo > SMTP & API > API Keys, and verify the
    | sender address in Brevo > Senders, Domains & Dedicated IPs.
    */
    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
        'sender_email' => env('BREVO_SENDER_EMAIL'),
        'sender_name' => env('BREVO_SENDER_NAME', env('APP_NAME', 'Craveable')),
        'admin_email' => env('BREVO_ADMIN_EMAIL'),
        'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 5),
    ],

];
