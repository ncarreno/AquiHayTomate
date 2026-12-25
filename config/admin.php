<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Internal content panel
    |--------------------------------------------------------------------------
    |
    | The panel stays closed unless ADMIN_PASSWORD is set. There is no public
    | registration. Keep the password only in the environment.
    |
    */

    'password' => env('ADMIN_PASSWORD'),

    'session_key' => 'admin_authenticated',

];
