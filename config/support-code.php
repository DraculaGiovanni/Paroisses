<?php

/*
 * Éditeur de code en ligne du support.
 *
 * Tout chemin qui ne correspond à aucun niveau est refusé (liste d'autorisation, pas de liste d'interdiction seule).
 * Les chemins sont toujours relatifs à la racine du projet, en minuscules pour la comparaison.
 *
 * - A : modifiable en ligne (chaque version est conservée, puis synchronisée avec GitHub).
 * - B : lecture seule en ligne ; modification par commit GitHub seulement (le front est compilé par GitHub Actions).
 * - C : interdit, même en lecture. Toujours prioritaire sur A et B.
 */
return [

    /* Racine du projet ; vide = base_path(). Ne sert qu'aux tests. */
    'racine' => null,

    'taille_max_octets' => 512 * 1024,

    'extensions' => ['php', 'js', 'vue', 'css', 'json', 'md'],

    'niveau_a' => [
        'app/http/controllers/',
        'app/http/requests/',
        'app/http/resources/',
        'app/models/',
        'app/services/',
        'app/support/',
        'app/policies/',
        'app/observers/',
        'app/listeners/',
        'app/jobs/',
        'resources/views/',
        'lang/',
        'config/',
    ],

    'niveau_b' => [
        'resources/js/',
        'resources/css/',
        'tailwind.config.js',
        'vite.config.js',
    ],

    /* Dossiers parcourus par la recherche, avec leur casse réelle (le disque du serveur distingue les majuscules). */
    'racines_recherche' => [
        'app/Http/Controllers', 'app/Http/Requests', 'app/Http/Resources', 'app/Models', 'app/Services', 'app/Support',
        'app/Policies', 'app/Observers', 'app/Listeners', 'app/Jobs', 'resources/views', 'lang', 'config',
        'resources/js', 'resources/css', 'tailwind.config.js', 'vite.config.js',
        'app/Http/Middleware', 'app/Providers', 'app/Console', 'app/Actions', 'app/Notifications', 'app/Mail', 'app/Rules', 'app/Enums', 'app/Events',
        'routes', 'database/migrations', 'database/seeders', 'bootstrap/app.php', 'bootstrap/providers.php', 'composer.json', 'package.json',
    ],

    /* Motifs interdits (préfixe, ou joker * avec fnmatch). Le plus fort l'emporte. */
    'niveau_c' => [
        '.env*', '*/.env*',
        '.git/', 'storage/', 'vendor/', 'node_modules/', 'bootstrap/cache/', 'public/', 'database/content/',
        'composer.lock', 'package-lock.json', 'auth.json',
    ],

    'niveau_l' => [
        'routes/', 'database/', 'tests/', 'bootstrap/', 'app/console/', 'app/providers/',
        'composer.json', 'package.json',
        // Le module support lui-même et tout ce qui protège l'accès.
        'app/http/controllers/support/', 'app/http/controllers/super/', 'app/http/controllers/auth/',
        'app/http/middleware/', 'app/http/requests/auth/',
        'app/services/*support*', 'app/services/auditsupport.php', 'app/services/codefileservice.php',
        'app/services/codeeditorservice.php', 'app/services/githubsyncservice.php', 'app/services/explorateurbdd.php',
        'app/services/comptetestservice.php', 'app/support/totp.php', 'app/support/authredirect.php',
        'app/models/user.php', 'app/models/journalauditsupport.php',
        'app/policies/ticketsupportpolicy.php', 'app/policies/userpolicy.php',
        'config/app.php', 'config/auth.php', 'config/database.php', 'config/filesystems.php', 'config/services.php',
        'config/mail.php', 'config/session.php', 'config/cache.php', 'config/queue.php', 'config/logging.php',
        'config/support*.php', 'config/statistiques.php',
        'resources/js/pages/support/', 'resources/js/components/support/', 'resources/js/pages/super/',
        'resources/views/app.blade.php',
    ],

    /* Adresse prévenue à chaque enregistrement en ligne (vide : aucun e-mail). */
    'alerte_email' => env('SUPPORT_ALERTE_EMAIL'),

    'verification_urls' => ['/up', '/'],
];
