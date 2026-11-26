<?php

return [
    /*
    | Taille maximale d'une pièce jointe, en kilo-octets. L'hébergement mutualisé
    | limite souvent les envois à 10 Mo : ne pas dépasser upload_max_filesize.
    */
    'taille_max_ko' => (int) env('MESSAGERIE_TAILLE_MAX_KO', 10240),

    /* Durée maximale d'un message vocal, en secondes. */
    'duree_max_vocal' => 300,

    /* Fréquence d'actualisation de la conversation ouverte, en secondes. */
    'actualisation' => 6,
];
