<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment driver
    |--------------------------------------------------------------------------
    |
    | "fake" activates a 24-hour pass without charging a card. It is meant for
    | local development. Adult content cannot use Stripe; production should
    | switch to a specialist processor such as Verotel.
    |
    */

    'driver' => env('PAYMENT_DRIVER', 'fake'),

];
