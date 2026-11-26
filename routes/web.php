<?php

use App\Http\Controllers\Admin\ActiviteController;
use App\Http\Controllers\Admin\AnnonceController;
use App\Http\Controllers\Admin\AvisController;
use App\Http\Controllers\Admin\CalendrierController as AdminCalendrierController;
use App\Http\Controllers\Admin\ConversationController as AdminConversationController;
use App\Http\Controllers\Admin\CreneauController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HoraireController;
use App\Http\Controllers\Admin\IntentionController;
use App\Http\Controllers\Admin\IntentionExportController;
use App\Http\Controllers\Admin\LiturgieController;
use App\Http\Controllers\Admin\ParoisseSettingsController;
use App\Http\Controllers\Admin\RendezVousController as AdminRendezVousController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TypeMesseController;
use App\Http\Controllers\FichierMessagerieController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\AccueilController;
use App\Http\Controllers\Public\AppInstallController;
use App\Http\Controllers\Public\AvisController as PublicAvisController;
use App\Http\Controllers\Public\CalendrierController;
use App\Http\Controllers\Public\CarteController;
use App\Http\Controllers\Public\ContenuController as PublicContenuController;
use App\Http\Controllers\Public\FideleController;
use App\Http\Controllers\Public\LecturesController;
use App\Http\Controllers\Public\MessageCureController as PublicMessageCureController;
use App\Http\Controllers\Public\MessageFideleController;
use App\Http\Controllers\Public\NotificationController as PublicNotificationController;
use App\Http\Controllers\Public\RendezVousController as PublicRendezVousController;
use App\Http\Controllers\PublicIntentionController;
use App\Http\Controllers\PublicParoisseController;
use App\Http\Controllers\Super\ContenuController as SuperContenuController;
use App\Http\Controllers\Super\ParoisseController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AccueilController::class, 'index'])->name('welcome');
Route::get('/paroisses', [AccueilController::class, 'choisirParoisse'])->name('paroisses.choisir');
Route::get('/paroisses/proches', [CarteController::class, 'index'])->name('paroisses.proches');

Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // URL historique conservée (redirections et favoris) : elle renvoie vers
    // l'espace du rôle, /super pour le super admin, /admin pour l'équipe.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/admin/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::get('/super/profile', [ProfileController::class, 'edit'])
        ->middleware('can:manage-paroisses')
        ->name('super.profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/compte', [FideleController::class, 'dashboard'])->name('compte.edit');
    Route::get('/compte/calendrier', [FideleController::class, 'calendrier'])->name('compte.calendrier');
    Route::get('/compte/notifications', [FideleController::class, 'notifications'])->name('compte.notifications');
    Route::patch('/compte/notifications/tout-lire', [FideleController::class, 'toutMarquerLu'])->name('compte.notifications.tout-lire');
    Route::get('/compte/profil', [FideleController::class, 'profil'])->name('compte.profil');
    Route::post('/compte/paroisse/quitter', [FideleController::class, 'nePlusSuivre'])->name('compte.paroisse.quitter');
    Route::post('/compte/paroisse/{paroisse}', [FideleController::class, 'suivre'])->name('compte.paroisse.suivre');
    Route::get('/compte/messages', [MessageFideleController::class, 'index'])->name('compte.messages');
    Route::post('/compte/messages', [MessageFideleController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('compte.messages.store');
    Route::delete('/compte/messages/{message}', [MessageFideleController::class, 'destroy'])->name('compte.messages.supprimer');
    Route::get('/messagerie/fichier/{message}', FichierMessagerieController::class)->name('messagerie.fichier');
    Route::patch('/compte/notifications/{notification}/lue', [PublicNotificationController::class, 'marquerLue'])
        ->name('compte.notifications.lue');
});

Route::get('/p/{paroisse}', [PublicParoisseController::class, 'show'])->name('paroisse.show');
Route::get('/p/{paroisse}/calendrier', [CalendrierController::class, 'show'])->name('paroisse.calendrier');
Route::get('/p/{paroisse}/lectures', [LecturesController::class, 'show'])->name('paroisse.lectures');
Route::get('/p/{paroisse}/prieres', [PublicContenuController::class, 'prieres'])->name('paroisse.prieres');
Route::get('/p/{paroisse}/chapelet', [PublicContenuController::class, 'chapelet'])->name('paroisse.chapelet');
Route::get('/p/{paroisse}/decouvrir/{slug}', [PublicContenuController::class, 'page'])->name('paroisse.decouvrir');
Route::get('/p/{paroisse}/annonces', [PublicParoisseController::class, 'annonces'])->name('paroisse.annonces.index');
Route::get('/p/{paroisse}/annonces/{annonce}', [PublicParoisseController::class, 'annonce'])->name('paroisse.annonces.show');

Route::get('/p/{paroisse}/intentions/nouvelle', [PublicIntentionController::class, 'create'])->name('paroisse.intentions.nouvelle');
Route::post('/p/{paroisse}/intentions', [PublicIntentionController::class, 'store'])
    ->middleware('throttle:intentions.creation')
    ->name('paroisse.intentions.store');
Route::get('/p/{paroisse}/intentions/confirmation', [PublicIntentionController::class, 'confirmation'])->name('paroisse.intentions.confirmation');
Route::get('/p/{paroisse}/intentions/suivi', [PublicIntentionController::class, 'suiviForm'])->name('paroisse.intentions.suivi');
Route::post('/p/{paroisse}/intentions/suivi', [PublicIntentionController::class, 'suivi'])
    ->middleware('throttle:intentions.suivi')
    ->name('paroisse.intentions.suivi.rechercher');

Route::post('/p/{paroisse}/avis', [PublicAvisController::class, 'store'])
    ->middleware('throttle:avis.creation')
    ->name('paroisse.avis.store');

Route::middleware('auth')->group(function () {
    Route::get('/p/{paroisse}/rendez-vous', [PublicRendezVousController::class, 'show'])
        ->name('paroisse.rendezvous.index');
    Route::post('/p/{paroisse}/rendez-vous', [PublicRendezVousController::class, 'store'])
        ->middleware('throttle:rendezvous.creation')
        ->name('paroisse.rendezvous.store');

    Route::get('/p/{paroisse}/message-cure', [PublicMessageCureController::class, 'create'])
        ->name('paroisse.message-cure.create');
    Route::post('/p/{paroisse}/message-cure', [PublicMessageCureController::class, 'store'])
        ->middleware('throttle:message.cure.creation')
        ->name('paroisse.message-cure.store');
});

Route::get('/p/{paroisse}/app', [AppInstallController::class, 'show'])->name('paroisse.app.install');
Route::get('/p/{paroisse}/app/manifest.webmanifest', [AppInstallController::class, 'manifest'])->name('paroisse.app.manifest');
Route::post('/p/{paroisse}/app/abonnement', [AppInstallController::class, 'subscribe'])
    ->middleware('throttle:app.abonnement')
    ->name('paroisse.app.subscribe');
Route::delete('/p/{paroisse}/app/abonnement', [AppInstallController::class, 'unsubscribe'])
    ->name('paroisse.app.unsubscribe');

Route::middleware(['auth', 'paroisse.isolation'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/paroisse', [ParoisseSettingsController::class, 'edit'])->name('paroisse.edit');
    Route::put('/paroisse', [ParoisseSettingsController::class, 'update'])->name('paroisse.update');
    Route::get('/paroisse/qr-code', [ParoisseSettingsController::class, 'qrCode'])->name('paroisse.qr-code');
    Route::get('/paroisse/qr-code-app', [ParoisseSettingsController::class, 'qrCodeApp'])->name('paroisse.qr-code-app');

    Route::get('/equipe', [TeamController::class, 'index'])->name('equipe.index');
    Route::post('/equipe', [TeamController::class, 'store'])->name('equipe.store');
    Route::put('/equipe/{user}', [TeamController::class, 'update'])->name('equipe.update');
    Route::post('/equipe/{user}/reset-password', [TeamController::class, 'resetPassword'])->name('equipe.reset-password');
    Route::patch('/equipe/{user}/toggle-actif', [TeamController::class, 'toggleActif'])->name('equipe.toggle-actif');

    Route::resource('horaires', HoraireController::class)->except(['show', 'create', 'edit']);
    Route::resource('annonces', AnnonceController::class)->except(['show']);
    Route::patch('/annonces/{annonce}/archive', [AnnonceController::class, 'toggleArchive'])->name('annonces.toggle-archive');

    Route::get('/creneaux', [CreneauController::class, 'index'])->name('creneaux.index');
    Route::post('/creneaux', [CreneauController::class, 'store'])->name('creneaux.store');
    Route::put('/creneaux/{creneau}', [CreneauController::class, 'update'])->name('creneaux.update');
    Route::delete('/creneaux/{creneau}', [CreneauController::class, 'destroy'])->name('creneaux.destroy');
    Route::post('/creneaux/indisponibilites', [CreneauController::class, 'storeIndisponibilite'])
        ->name('creneaux.indisponibilites.store');
    Route::delete('/creneaux/indisponibilites/{indisponibilite}', [CreneauController::class, 'destroyIndisponibilite'])
        ->name('creneaux.indisponibilites.destroy');

    Route::get('/rendez-vous', [AdminRendezVousController::class, 'index'])->name('rendezvous.index');
    Route::get('/rendez-vous/calendrier', [AdminRendezVousController::class, 'calendrier'])->name('rendezvous.calendrier');
    Route::patch('/rendez-vous/{rendez_vous}/valider', [AdminRendezVousController::class, 'valider'])->name('rendezvous.valider');
    Route::patch('/rendez-vous/{rendez_vous}/refuser', [AdminRendezVousController::class, 'refuser'])->name('rendezvous.refuser');
    Route::patch('/rendez-vous/{rendez_vous}/annuler', [AdminRendezVousController::class, 'annuler'])->name('rendezvous.annuler');
    Route::patch('/rendez-vous/{rendez_vous}/deplacer', [AdminRendezVousController::class, 'deplacer'])->name('rendezvous.deplacer');
    Route::delete('/rendez-vous/{rendez_vous}', [AdminRendezVousController::class, 'destroy'])->name('rendezvous.destroy');

    Route::get('/messagerie', [AdminConversationController::class, 'index'])->name('messagerie.index');
    Route::get('/messagerie/{fidele}', [AdminConversationController::class, 'show'])->name('messagerie.show');
    Route::post('/messagerie/{fidele}', [AdminConversationController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('messagerie.store');
    Route::delete('/messagerie/message/{message}', [AdminConversationController::class, 'destroy'])->name('messagerie.supprimer');

    Route::get('/types-messe', [TypeMesseController::class, 'index'])->name('types-messe.index');
    Route::post('/types-messe', [TypeMesseController::class, 'store'])->name('types-messe.store');
    Route::put('/types-messe/{type_messe}', [TypeMesseController::class, 'update'])->name('types-messe.update');
    Route::delete('/types-messe/{type_messe}', [TypeMesseController::class, 'destroy'])->name('types-messe.destroy');

    Route::get('/activites', [ActiviteController::class, 'index'])->name('activites.index');

    Route::get('/avis', [AvisController::class, 'index'])->name('avis.index');
    Route::patch('/avis/{avis}', [AvisController::class, 'update'])->name('avis.update');
    Route::delete('/avis/{avis}', [AvisController::class, 'destroy'])->name('avis.destroy');

    Route::get('/calendrier', [AdminCalendrierController::class, 'index'])->name('calendrier.index');
    Route::get('/liturgie', [LiturgieController::class, 'index'])->name('liturgie.index');
    Route::post('/liturgie', [LiturgieController::class, 'store'])->name('liturgie.store');
    Route::delete('/liturgie/{couleurExceptionnelle}', [LiturgieController::class, 'destroy'])->name('liturgie.destroy');

    Route::get('/intentions', [IntentionController::class, 'index'])->name('intentions.index');
    Route::get('/intentions/feuille', [IntentionController::class, 'feuille'])->name('intentions.feuille');
    Route::get('/intentions/export', [IntentionExportController::class, 'export'])->name('intentions.export');
    Route::get('/intentions/{intention}', [IntentionController::class, 'show'])->name('intentions.show');
    Route::patch('/intentions/{intention}/statut', [IntentionController::class, 'updateStatut'])->name('intentions.statut');
});
Route::middleware(['auth', 'can:manage-paroisses'])
    ->prefix('super')->name('super.')->group(function () {
        Route::get('/paroisses', [ParoisseController::class, 'index'])->name('paroisses.index');
        Route::get('/paroisses/create', [ParoisseController::class, 'create'])->name('paroisses.create');
        Route::post('/paroisses', [ParoisseController::class, 'store'])->name('paroisses.store');
        Route::get('/contenus', [SuperContenuController::class, 'index'])->name('contenus.index');
        Route::put('/contenus/{contenu}', [SuperContenuController::class, 'update'])->name('contenus.update');
    });

require __DIR__.'/auth.php';
