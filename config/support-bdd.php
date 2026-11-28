<?php

/*
 * Explorateur de base de données du support.
 *
 * Seules les tables listées ici sont accessibles : toute autre table, y compris celles d'autres
 * bases du même serveur, répond 404. Aucune requête SQL libre n'existe.
 *
 * - 'etat' : 'visible' (défaut) ou 'cachee' (404 tant que le support n'a pas « débloqué 15 minutes »).
 * - 'masquees' : colonnes jamais lues ; affichées '••••', révélables une cellule à la fois (motif + 2FA récente).
 * - 'secretes' : colonnes jamais révélables (mots de passe, jetons, contenus de messages, fichiers).
 * - 'partielles' : colonnes affichées en partie (« m••••@gmail.com »).
 * - 'modifiables' : colonnes modifiables, avec leurs valeurs permises si 'valeurs' est donné.
 * - Ni insertion ni suppression.
 */
return [

    'lignes_par_page' => 50,

    'export_max' => 5000,

    'deblocage_minutes' => 15,

    'tables' => [
        'users' => [
            'masquees' => ['password', 'remember_token', 'totp_secret', 'codes_secours', 'totp_dernier_pas', 'permissions'],
            'secretes' => ['password', 'remember_token', 'totp_secret', 'codes_secours', 'totp_dernier_pas'],
            'partielles' => ['email', 'telephone', 'whatsapp_cure_url'],
            'modifiables' => ['actif' => null, 'must_change_password' => null, 'role' => ['fidele', 'secretariat', 'admin']],
        ],
        'paroisses' => [
            'modifiables' => ['nom' => null, 'diocese' => null, 'ville' => null, 'adresse' => null, 'telephone' => null],
        ],
        'horaires' => ['modifiables' => ['actif' => null, 'lieu' => null]],
        'annonces' => ['modifiables' => ['actif' => null, 'epinglee' => null]],
        'activites' => ['masquees' => ['details', 'donnees', 'ip', 'user_agent']],
        'avis' => ['masquees' => ['message']],
        'creneaux' => [],
        'indisponibilites' => [],
        'rendez_vous' => ['masquees' => ['motif']],
        'types_messe' => [],
        'liturgical_days' => [],
        'couleurs_exceptionnelles' => [],
        'aelf_readings' => [],
        'contenus' => [],
        'taches' => ['masquees' => ['titre', 'description']],
        'reminders' => [],
        'connexions' => [],
        'activite_horaire' => [],
        'usage_fonctionnalites' => [],
        'conversations' => [],
        'conversation_messages' => [
            'masquees' => ['corps', 'fichier_chemin', 'fichier_nom', 'fichier_mime'],
            'secretes' => ['corps', 'fichier_chemin', 'fichier_nom', 'fichier_mime'],
        ],
        'messages_cure' => [
            'masquees' => ['message', 'reponse'],
            'secretes' => ['message', 'reponse'],
        ],
        'messages_prives' => [
            'masquees' => ['message', 'nom', 'contact'],
            'secretes' => ['message', 'nom', 'contact'],
        ],
        'notifications_fidele' => ['masquees' => ['message', 'donnees']],
        'demandes_sacrement' => [
            'masquees' => ['message'],
            'partielles' => ['telephone', 'nom_demandeur', 'nom_concerne'],
        ],
        'push_subscriptions' => [
            'masquees' => ['endpoint', 'p256dh_key', 'auth_token'],
            'secretes' => ['endpoint', 'p256dh_key', 'auth_token'],
        ],
        'tickets_support' => ['masquees' => ['description', 'contexte']],
        'ticket_messages' => [
            'masquees' => ['message'],
            'secretes' => ['message'],
        ],
        'ticket_pieces_jointes' => [
            'masquees' => ['chemin', 'nom'],
            'secretes' => ['chemin', 'nom'],
        ],
        'journal_audit_support' => [],

        // Tables financières : cachées. Les lire demande un déblocage de 15 minutes avec motif et code 2FA.
        'dons' => [
            'etat' => 'cachee',
            'masquees' => ['preuve_chemin', 'preuve_hash', 'reference_paiement', 'numero_payeur', 'nom_donateur'],
            'secretes' => ['preuve_chemin', 'preuve_hash'],
        ],
        'causes_don' => ['etat' => 'cachee'],
        'quetes' => ['etat' => 'cachee'],
        'moyens_paiement' => [
            'etat' => 'cachee',
            'masquees' => ['numero', 'titulaire', 'iban', 'instructions'],
            'secretes' => ['numero', 'titulaire', 'iban', 'instructions'],
        ],
        'tarifs_intention' => ['etat' => 'cachee'],
        'intentions_messe' => [
            'etat' => 'cachee',
            'masquees' => ['intention', 'montant', 'reference_paiement', 'numero_payeur', 'preuve_chemin', 'preuve_hash', 'paiement_motif_refus'],
            'secretes' => ['intention', 'preuve_chemin', 'preuve_hash'],
            'partielles' => ['telephone', 'nom_demandeur'],
        ],

        // Tables techniques : en lecture seule, contenus sensibles masqués.
        'migrations' => [],
        'jobs' => ['masquees' => ['payload'], 'secretes' => ['payload']],
        'failed_jobs' => ['masquees' => ['payload', 'exception'], 'secretes' => ['payload', 'exception']],
        'sessions' => ['masquees' => ['payload', 'ip_address'], 'secretes' => ['payload']],
    ],
];
