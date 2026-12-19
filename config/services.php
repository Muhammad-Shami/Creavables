<?php

return [

    /*
    | WhatsApp through Brevo. Messages use templates approved in Brevo.
    | Update template variables: NAME, REFERENCE, MESSAGE.
    | Offer template variables: NAME, MESSAGE.
    */
    'whatsapp' => [
        'api_key' => env('BREVO_API_KEY'),
        'sender' => env('BREVO_WHATSAPP_SENDER'),
        'update_template' => env('BREVO_WHATSAPP_UPDATE_TEMPLATE_ID'),
        'offer_template' => env('BREVO_WHATSAPP_OFFER_TEMPLATE_ID'),
        'country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '92'),
        // Where customers send the advance, e.g. your Easypaisa or bank account.
        'advance_payment_details' => env('ADVANCE_PAYMENT_DETAILS'),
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
    'safepay' => [
        'env' => env('SAFEPAY_ENV', 'sandbox'),
        'public_key' => env('SAFEPAY_PUBLIC_KEY'),
        'secret_key' => env('SAFEPAY_SECRET_KEY'),
        'webhook_secret' => env('SAFEPAY_WEBHOOK_SECRET'),
    ],

    /*
    | SMS for phone number verification codes (https://www.twilio.com).
    | SMS_DRIVER=twilio sends real SMS. SMS_DRIVER=log only writes the code to
    | storage/logs/laravel.log for local testing and is refused in production.
    */
    'sms' => [
        // Turn on once an SMS provider is set up. While off, numbers are only format-checked.
        'phone_verification' => (bool) env('PHONE_VERIFICATION', false),
        'driver' => env('SMS_DRIVER', 'twilio'),
        'twilio' => [
            'sid' => env('TWILIO_ACCOUNT_SID'),
            'token' => env('TWILIO_AUTH_TOKEN'),
            'from' => env('TWILIO_FROM_NUMBER'),
            'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
        ],
    ],

];
