<?php

/*
 * « Contacter le support » : tickets des fidèles, du secrétariat et des curés.
 */
return [

    'categories' => [
        'bug' => 'Un problème technique',
        'question' => 'Une question',
        'acces' => 'Un souci d’accès ou de compte',
        'suggestion' => 'Une suggestion',
    ],

    'priorites' => [
        'basse' => 'Basse',
        'normale' => 'Normale',
        'haute' => 'Urgente',
    ],

    'statuts' => [
        'ouvert' => 'Ouvert',
        'en_cours' => 'En cours',
        'attente_demandeur' => 'En attente de votre réponse',
        'resolu' => 'Résolu',
        'ferme' => 'Fermé',
    ],

    'captures_max' => 3,

    'capture_taille_ko' => 5120,

    /* Numéro WhatsApp du support, au format international sans « + » (ex. 22900000000). Vide : lien masqué. */
    'whatsapp' => env('SUPPORT_WHATSAPP'),

    /* Version affichée dans le contexte joint au ticket (ex. identifiant du commit déployé). Vide : non affichée. */
    'version' => env('APP_VERSION'),

    /* Synchronisation GitHub des corrections faites en ligne : jamais de valeur en dur, tout vient du .env. */
    'github' => [
        'token' => env('GITHUB_TOKEN'),
        'repo' => env('GITHUB_REPO'),
        'branche_base' => env('GITHUB_BASE_BRANCH', 'main'),
        'branche_correction' => env('GITHUB_HOTFIX_BRANCH', 'support/hotfix'),
        'delai_secondes' => 10,
    ],
];
