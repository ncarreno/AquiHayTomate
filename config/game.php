<?php

return [

    'pass_price_cents' => (int) env('GAME_PASS_PRICE_CENTS', 200),

    'pass_currency' => env('GAME_PASS_CURRENCY', 'EUR'),

    'pass_hours' => (int) env('GAME_PASS_HOURS', 24),

    'cookie_name' => 'access_pass',

    'age_session_key' => 'age_verified',

    'play_session_key' => 'play_session',

    'room_membership_key' => 'room_membership',

    'limits' => [
        'besos' => 'Besos y caricias',
        'masaje' => 'Masaje',
        'venda' => 'Ojos vendados',
        'roles' => 'Juego de roles entre adultos',
        'ordenes' => 'Órdenes suaves, siempre se puede parar',
        'conversacion' => 'Conversación íntima',
        'distancia' => 'Juego a distancia',
    ],

    'categories' => [
        'cartas' => 'Cartas',
        'azar' => 'Azar',
        'tiempo' => 'Tiempo',
        'sentidos' => 'Sentidos',
        'roles' => 'Roles',
        'conexion' => 'Conexión',
        'a-distancia' => 'A distancia',
    ],

];
