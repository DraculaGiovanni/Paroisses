<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Dossier « laravel » de l'application : à côté du dossier public (htdocs), ou à l'intérieur.
// Ce fichier est copié en index.php pendant le déploiement (voir .github/workflows/deploy.yml).
$racine = null;

foreach ([__DIR__.'/../laravel', __DIR__.'/laravel'] as $candidat) {
    if (is_file($candidat.'/bootstrap/app.php')) {
        $racine = $candidat;

        break;
    }
}

if ($racine === null) {
    http_response_code(500);
    exit('Dossier "laravel" introuvable : envoyez-le à côté de htdocs, ou dans htdocs.');
}

// Mode maintenance
if (file_exists($maintenance = $racine.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $racine.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $racine.'/bootstrap/app.php';

// Le dossier public est celui-ci, pas « laravel/public » : build Vite, images, etc.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
