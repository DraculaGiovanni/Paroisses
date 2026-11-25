<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Clés VAPID
    |--------------------------------------------------------------------------
    |
    | Générées avec : php artisan webpush:keys
    | Les valeurs sont à reporter dans .env (voir .env.example). La clé
    | privée ne doit jamais être versionnée ni journalisée.
    |
    */
    'vapid' => [
        'public_key' => env('WEBPUSH_VAPID_PUBLIC_KEY'),
        'private_key' => env('WEBPUSH_VAPID_PRIVATE_KEY'),
        'subject' => env('WEBPUSH_VAPID_SUBJECT') ?: 'mailto:no-reply@localhost',
    ],

    /*
    |--------------------------------------------------------------------------
    | Hôtes de destinations autorisés (protection SSRF)
    |--------------------------------------------------------------------------
    |
    | Les points d'envoi ne sont acceptés que chez les fournisseurs de
    | notifications connus. Les motifs utilisent la syntaxe Str::is().
    |
    */
    'allowed_hosts' => [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'web.push.apple.com',
        '*.push.apple.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Libellés des notifications
    |--------------------------------------------------------------------------
    */
    'notification' => [
        'title' => 'Actualité de votre paroisse',
        'icon' => '/icons/icon-192.png',
        'badge' => '/icons/badge-72.png',
    ],
];
