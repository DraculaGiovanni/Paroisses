<?php

/*
 * Fonctionnalités suivies pour les statistiques d'utilisation de la plateforme.
 *
 * - 'routes' : motifs de noms de routes (Request::routeIs).
 * - 'financier' => true : l'usage est collecté mais JAMAIS exposé au super admin
 *   (il ne voit aucune donnée financière, même sous forme de simple compteur d'usage).
 */
return [

    /* Désactivé dans phpunit.xml : les tests de performance comptent les requêtes SQL de chaque page. */
    'suivi_actif' => env('STATISTIQUES_SUIVI', true),

    'retention_jours' => 400,

    'fuseau' => 'Africa/Porto-Novo',

    'fonctionnalites' => [
        'page_paroisse' => ['label' => 'Page de la paroisse et horaires', 'routes' => ['paroisse.show', 'admin.horaires.*'], 'financier' => false],
        'annonces' => ['label' => 'Annonces', 'routes' => ['paroisse.annonces.*', 'admin.annonces.*'], 'financier' => false],
        'intentions' => ['label' => 'Demandes de messe', 'routes' => ['paroisse.intentions.*', 'admin.intentions.*'], 'financier' => false],
        'rendez-vous' => ['label' => 'Rendez-vous', 'routes' => ['paroisse.rendezvous.*', 'admin.rendezvous.*', 'admin.creneaux.*'], 'financier' => false],
        'agenda' => ['label' => 'Agenda personnel', 'routes' => ['agenda.*'], 'financier' => false],
        'messagerie' => ['label' => 'Messages au curé', 'routes' => ['compte.messages*', 'admin.messagerie.*', 'paroisse.message-cure.*'], 'financier' => false],
        'lectures' => ['label' => 'Lectures du jour', 'routes' => ['paroisse.lectures'], 'financier' => false],
        'prieres' => ['label' => 'Prières et pages pédagogiques', 'routes' => ['paroisse.prieres', 'paroisse.decouvrir'], 'financier' => false],
        'chapelet' => ['label' => 'Chapelet', 'routes' => ['paroisse.chapelet'], 'financier' => false],
        'calendrier' => ['label' => 'Calendrier liturgique', 'routes' => ['paroisse.calendrier', 'compte.calendrier', 'admin.calendrier.*', 'admin.liturgie.*'], 'financier' => false],
        'carte' => ['label' => 'Carte des paroisses', 'routes' => ['paroisses.proches', 'paroisses.choisir'], 'financier' => false],
        'sacrements' => ['label' => 'Demandes de sacrements', 'routes' => ['paroisse.sacrements.*', 'admin.sacrements.*'], 'financier' => false],
        'avis' => ['label' => 'Avis', 'routes' => ['paroisse.avis.*', 'admin.avis.*'], 'financier' => false],
        'aide' => ['label' => 'Aide et support', 'routes' => ['aide.tickets.*'], 'financier' => false],

        'dons' => ['label' => 'Dons', 'routes' => ['paroisse.dons.*', 'admin.dons.*', 'compte.dons'], 'financier' => true],
        'quetes' => ['label' => 'Quêtes', 'routes' => ['admin.quetes.*'], 'financier' => true],
        'paiements' => ['label' => 'Tarifs, paiements et finances', 'routes' => ['admin.paiements.*', 'admin.finances.*'], 'financier' => true],
    ],

];
