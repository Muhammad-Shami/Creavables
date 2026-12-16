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

];
