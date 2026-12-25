<?php

return [

    'pass_price_cents' => (int) env('GAME_PASS_PRICE_CENTS', 200),

    'pass_currency' => env('GAME_PASS_CURRENCY', 'EUR'),

    'pass_hours' => (int) env('GAME_PASS_HOURS', 24),

    'cookie_name' => 'access_pass',

    'age_session_key' => 'age_verified',

];
