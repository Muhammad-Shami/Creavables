<?php

return [

    /*
    | Default mailer. In local development this points at the Mailtrap
    | Email Sandbox (see MAIL_* in .env), so every email is captured in the
    | Mailtrap inbox and never reaches a real customer.
    | Use MAIL_MAILER=log to write emails to storage/logs/laravel.log instead.
    */
    'default' => env('MAIL_MAILER', 'log'),

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', 'sandbox.smtp.mailtrap.io'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => 10,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],
    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@craveable.test'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Craveable')),
    ],

    // Where new order, contact and custom cake notifications for the shop team are sent.
    'admin_address' => env('MAIL_ADMIN_ADDRESS', 'admin@craveable.test'),

];
