<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Jeton de la route /rappels/cron
    |--------------------------------------------------------------------------
    |
    | Appelée chaque minute par un service cron externe. Vide = route
    | désactivée (403). Générer : php -r "echo bin2hex(random_bytes(32));"
    |
    */
    'cron_token' => env('REMINDERS_CRON_TOKEN'),
];
