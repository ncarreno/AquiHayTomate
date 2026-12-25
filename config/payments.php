<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment driver
    |--------------------------------------------------------------------------
    |
    | "fake" activates a 24-hour pass without charging a card. It is meant for
    | local development. Adult content cannot use Stripe; production should
    | switch to a specialist processor such as Verotel FlexPay.
    |
    */

    'driver' => env('PAYMENT_DRIVER', 'fake'),

    'verotel' => [
        'shop_id' => env('VEROTEL_SHOP_ID'),
        'signature_key' => env('VEROTEL_SIGNATURE_KEY'),
        'base_url' => env('VEROTEL_BASE_URL', 'https://secure.verotel.com'),
    ],

];
