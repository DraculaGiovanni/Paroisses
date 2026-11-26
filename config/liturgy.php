<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lectures du jour (AELF)
    |--------------------------------------------------------------------------
    |
    | La zone liturgique détermine le calendrier propre utilisé par AELF
    | (france, belgique, luxembourg, canada, suisse, afrique, romain).
    | « afrique » est retenu par défaut pour le Bénin : à valider auprès d'AELF.
    |
    */

    'aelf' => [
        'base_url' => env('AELF_BASE_URL', 'https://api.aelf.org/v1'),
        'zone' => env('AELF_ZONE', 'afrique'),
        'ttl_minutes' => (int) env('AELF_TTL_MINUTES', 720),
        'timeout' => (int) env('AELF_TIMEOUT', 5),
    ],

];
