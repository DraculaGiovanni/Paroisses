<?php

use App\Http\Controllers\Admin\ActiviteController;
use App\Http\Controllers\Admin\AnnonceController;
use App\Http\Controllers\Admin\AvisController;
use App\Http\Controllers\Admin\BanniereController;
use App\Http\Controllers\Admin\CalendrierController as AdminCalendrierController;
use App\Http\Controllers\Admin\ConversationController as AdminConversationController;
use App\Http\Controllers\Admin\CreneauController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonController as AdminDonController;
use App\Http\Controllers\Admin\FinancesController as AdminFinancesController;
use App\Http\Controllers\Admin\HoraireController;
use App\Http\Controllers\Admin\IntentionController;
use App\Http\Controllers\Admin\IntentionExportController;
use App\Http\Controllers\Admin\LiturgieController;
use App\Http\Controllers\Admin\PaiementController;
use App\Http\Controllers\Admin\ParoisseSettingsController;
use App\Http\Controllers\Admin\QueteController;
use App\Http\Controllers\Admin\RendezVousController as AdminRendezVousController;
use App\Http\Controllers\Admin\SacrementController as AdminSacrementController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TypeMesseController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Aide\TicketController as AideTicketController;
use App\Http\Controllers\FichierMessagerieController;
use App\Http\Controllers\ModeTestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\AccueilController;
use App\Http\Controllers\Public\AppInstallController;
use App\Http\Controllers\Public\AvisController as PublicAvisController;
use App\Http\Controllers\Public\CalendrierController;
use App\Http\Controllers\Public\CarteController;
use App\Http\Controllers\Public\ContenuController as PublicContenuController;
use App\Http\Controllers\Public\DonController as PublicDonController;
use App\Http\Controllers\Public\FideleController;
use App\Http\Controllers\Public\LecturesController;
use App\Http\Controllers\Public\MessageCureController as PublicMessageCureController;
use App\Http\Controllers\Public\MessageFideleController;
use App\Http\Controllers\Public\NotificationController as PublicNotificationController;
use App\Http\Controllers\Public\RendezVousController as PublicRendezVousController;
use App\Http\Controllers\Public\SacrementController as PublicSacrementController;
use App\Http\Controllers\PublicIntentionController;
use App\Http\Controllers\PublicParoisseController;
use App\Http\Controllers\RappelController;
use App\Http\Controllers\RappelCronController;
use App\Http\Controllers\Super\AuditSupportController as SuperAuditSupportController;
use App\Http\Controllers\Super\ContenuController as SuperContenuController;
use App\Http\Controllers\Super\ParoisseController;
use App\Http\Controllers\Super\StatistiquesController as SuperStatistiquesController;
use App\Http\Controllers\Super\SupportCompteController as SuperSupportCompteController;
use App\Http\Controllers\Support\AccueilController as SupportAccueilController;
use App\Http\Controllers\Support\AuditController as SupportAuditController;
use App\Http\Controllers\Support\BddController as SupportBddController;
use App\Http\Controllers\Support\CodeController as SupportCodeController;
use App\Http\Controllers\Support\CompteTestController as SupportCompteTestController;
use App\Http\Controllers\Support\DeuxFacteursController as SupportDeuxFacteursController;
use App\Http\Controllers\Support\DiagnosticController as SupportDiagnosticController;
use App\Http\Controllers\Support\TicketController as SupportTicketController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ShareInertiaData;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [AccueilController::class, 'index'])->name('welcome');
Route::get('/paroisses', [AccueilController::class, 'choisirParoisse'])->name('paroisses.choisir');
Route::get('/paroisses/proches', [CarteController::class, 'index'])->name('paroisses.proches');

Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/mode-test/quitter', [ModeTestController::class, 'quitter'])->name('mode-test.quitter');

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
    Route::get('/aide/tickets', [AideTicketController::class, 'index'])->name('aide.tickets.index');
    Route::get('/aide/tickets/nouveau', [AideTicketController::class, 'create'])->name('aide.tickets.create');
    Route::post('/aide/tickets', [AideTicketController::class, 'store'])->middleware('throttle:5,60')->name('aide.tickets.store');
    Route::get('/aide/tickets/{ticket}', [AideTicketController::class, 'show'])->name('aide.tickets.show');
    Route::post('/aide/tickets/{ticket}/messages', [AideTicketController::class, 'repondre'])->middleware('throttle:20,10')->name('aide.tickets.repondre');
    Route::patch('/aide/tickets/{ticket}/fermer', [AideTicketController::class, 'fermer'])->name('aide.tickets.fermer');
    Route::get('/aide/tickets/{ticket}/pieces/{piece}', [AideTicketController::class, 'piece'])->name('aide.tickets.piece');
    Route::get('/compte/mes-dons', [FideleController::class, 'mesDons'])->name('compte.dons');
    Route::get('/compte/messages', [MessageFideleController::class, 'index'])->name('compte.messages');
    Route::post('/compte/messages', [MessageFideleController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('compte.messages.store');
    Route::delete('/compte/messages/{message}', [MessageFideleController::class, 'destroy'])->name('compte.messages.supprimer');
    Route::get('/messagerie/fichier/{message}', FichierMessagerieController::class)->name('messagerie.fichier');
    Route::patch('/compte/notifications/{notification}/lue', [PublicNotificationController::class, 'marquerLue'])
        ->name('compte.notifications.lue');
});

// Agenda personnel, tâches privées et rappels : tous les profils connectés.
Route::middleware('auth')->prefix('agenda')->name('agenda.')->group(function () {
    Route::get('/', [AgendaController::class, 'index'])->name('index');
    Route::post('/taches', [AgendaController::class, 'store'])->middleware('throttle:60,1')->name('taches.store');
    Route::put('/taches/{tache}', [AgendaController::class, 'update'])->middleware('throttle:60,1')->name('taches.update');
    Route::delete('/taches/{tache}', [AgendaController::class, 'destroy'])->middleware('throttle:60,1')->name('taches.destroy');
    Route::patch('/taches/{tache}/basculer', [AgendaController::class, 'basculer'])->middleware('throttle:60,1')->name('taches.basculer');
    Route::get('/rappels', [RappelController::class, 'index'])->middleware('throttle:120,1')->name('rappels.index');
    Route::post('/rappels/{reminder}/reporter', [RappelController::class, 'reporter'])->middleware('throttle:60,1')->name('rappels.reporter');
    Route::post('/rappels/{reminder}/terminer', [RappelController::class, 'terminer'])->middleware('throttle:60,1')->name('rappels.terminer');
});

// Appelée chaque minute par un cron externe : ni session, ni CSRF, ni Inertia.
Route::get('/rappels/cron', RappelCronController::class)
    ->middleware('throttle:reminders.cron')
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        ValidateCsrfToken::class,
        HandleInertiaRequests::class,
        ShareInertiaData::class,
    ])
    ->name('rappels.cron');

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

Route::post('/p/{paroisse}/intentions/preuve', [PublicIntentionController::class, 'preuve'])
    ->middleware('throttle:intentions.preuve')
    ->name('paroisse.intentions.preuve');

Route::get('/p/{paroisse}/sacrements', [PublicSacrementController::class, 'show'])->name('paroisse.sacrements.index');
Route::post('/p/{paroisse}/sacrements', [PublicSacrementController::class, 'store'])
    ->middleware('throttle:sacrements.creation')
    ->name('paroisse.sacrements.store');

Route::get('/p/{paroisse}/dons', [PublicDonController::class, 'show'])->name('paroisse.dons.index');
Route::post('/p/{paroisse}/dons', [PublicDonController::class, 'store'])
    ->middleware('throttle:dons.creation')
    ->name('paroisse.dons.store');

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
    Route::post('/paroisse/bannieres', [BanniereController::class, 'store'])->name('paroisse.bannieres.store');
    Route::patch('/paroisse/bannieres/{banniere}', [BanniereController::class, 'update'])->name('paroisse.bannieres.update');
    Route::delete('/paroisse/bannieres/{banniere}', [BanniereController::class, 'destroy'])->name('paroisse.bannieres.destroy');
    Route::get('/paroisse/qr-code', [ParoisseSettingsController::class, 'qrCode'])->name('paroisse.qr-code');
    Route::get('/paroisse/qr-code-app', [ParoisseSettingsController::class, 'qrCodeApp'])->name('paroisse.qr-code-app');

    Route::get('/equipe', [TeamController::class, 'index'])->name('equipe.index');
    Route::post('/equipe', [TeamController::class, 'store'])->name('equipe.store');
    Route::put('/equipe/{user}', [TeamController::class, 'update'])->name('equipe.update');
    Route::post('/equipe/{user}/reset-password', [TeamController::class, 'resetPassword'])->name('equipe.reset-password');
    Route::delete('/equipe/{user}', [TeamController::class, 'destroy'])->name('equipe.destroy');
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
    Route::patch('/messagerie/{fidele}/decision', [AdminConversationController::class, 'decision'])->name('messagerie.decision');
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
    Route::patch('/intentions/{intention}/paiement', [IntentionController::class, 'decisionPaiement'])->name('intentions.paiement');
    Route::get('/intentions/{intention}/preuve', [IntentionController::class, 'preuve'])->name('intentions.preuve');

    Route::get('/paiements', [PaiementController::class, 'index'])->name('paiements.index');
    Route::put('/paiements/tarifs', [PaiementController::class, 'updateTarifs'])->name('paiements.tarifs');
    Route::post('/paiements/moyens', [PaiementController::class, 'storeMoyen'])->name('paiements.moyens.store');
    Route::put('/paiements/moyens/{moyen}', [PaiementController::class, 'updateMoyen'])->name('paiements.moyens.update');
    Route::delete('/paiements/moyens/{moyen}', [PaiementController::class, 'destroyMoyen'])->name('paiements.moyens.destroy');

    Route::get('/quetes', [QueteController::class, 'index'])->name('quetes.index');
    Route::post('/quetes', [QueteController::class, 'store'])->name('quetes.store');
    Route::put('/quetes/{quete}', [QueteController::class, 'update'])->name('quetes.update');
    Route::delete('/quetes/{quete}', [QueteController::class, 'destroy'])->name('quetes.destroy');

    Route::get('/sacrements', [AdminSacrementController::class, 'index'])->name('sacrements.index');
    Route::patch('/sacrements/{demande}', [AdminSacrementController::class, 'update'])->name('sacrements.update');

    Route::get('/finances', [AdminFinancesController::class, 'index'])->name('finances.index');

    Route::get('/dons', [AdminDonController::class, 'index'])->name('dons.index');
    Route::post('/dons/causes', [AdminDonController::class, 'storeCause'])->name('dons.causes.store');
    Route::put('/dons/causes/{cause}', [AdminDonController::class, 'updateCause'])->name('dons.causes.update');
    Route::delete('/dons/causes/{cause}', [AdminDonController::class, 'destroyCause'])->name('dons.causes.destroy');
    Route::patch('/dons/{don}/decision', [AdminDonController::class, 'decision'])->name('dons.decision');
    Route::get('/dons/{don}/preuve', [AdminDonController::class, 'preuve'])->name('dons.preuve');
});
// Espace réservé au rôle support (ni super admin, ni admin, ni autres rôles).
Route::middleware(['auth', 'support', 'audit.support'])->prefix('support')->name('support.')->group(function () {
    // Double authentification : accessible après le mot de passe, avant la validation du code.
    Route::prefix('2fa')->name('2fa.')->group(function () {
        Route::get('/activer', [SupportDeuxFacteursController::class, 'activer'])->name('activer');
        Route::get('/qr', [SupportDeuxFacteursController::class, 'qr'])->name('qr');
        Route::post('/activer', [SupportDeuxFacteursController::class, 'confirmerActivation'])
            ->middleware('throttle:6,1')->name('confirmer');
        Route::get('/codes', [SupportDeuxFacteursController::class, 'codes'])->name('codes');
        Route::get('/verifier', [SupportDeuxFacteursController::class, 'verifier'])->name('verifier');
        Route::post('/verifier', [SupportDeuxFacteursController::class, 'valider'])
            ->middleware('throttle:10,1')->name('valider');
    });

    // Tout le reste de l'espace exige la 2FA validée et se referme après 30 minutes d'inactivité.
    Route::middleware('2fa')->group(function () {
        Route::get('/', [SupportAccueilController::class, 'index'])->name('accueil');
        Route::get('/diagnostic', [SupportDiagnosticController::class, 'index'])->name('diagnostic');

        Route::get('/audit', [SupportAuditController::class, 'index'])->name('audit.index');
        Route::post('/audit/verifier', [SupportAuditController::class, 'verifier'])->name('audit.verifier');
        Route::get('/audit/export', [SupportAuditController::class, 'exporter'])->name('audit.export');

        Route::prefix('bdd')->name('bdd.')->where(['nom' => '[a-z_]+', 'id' => '[0-9]+'])->group(function () {
            Route::get('/', [SupportBddController::class, 'index'])->name('index');
            Route::get('/{nom}', [SupportBddController::class, 'table'])->name('table');
            Route::get('/{nom}/export', [SupportBddController::class, 'exporter'])->middleware('reauth:10')->name('export');
            Route::post('/{nom}/debloquer', [SupportBddController::class, 'debloquer'])->middleware('reauth:5')->name('debloquer');
            Route::get('/{nom}/{id}', [SupportBddController::class, 'ligne'])->name('ligne');
            Route::post('/{nom}/{id}/reveler', [SupportBddController::class, 'reveler'])->middleware(['reauth:5', 'throttle:30,1'])->name('reveler');
            Route::patch('/{nom}/{id}', [SupportBddController::class, 'modifier'])->middleware('reauth:10')->name('modifier');
        });

        Route::get('/editeur', [SupportCodeController::class, 'page'])->name('editeur');
        Route::prefix('code')->name('code.')->group(function () {
            Route::get('/arborescence', [SupportCodeController::class, 'arborescence'])->name('arborescence');
            Route::get('/fichier', [SupportCodeController::class, 'fichier'])->name('fichier');
            Route::get('/recherche', [SupportCodeController::class, 'rechercher'])->name('recherche');
            Route::post('/verifier', [SupportCodeController::class, 'verifier'])->name('verifier');
            Route::put('/fichier', [SupportCodeController::class, 'enregistrer'])->middleware(['reauth:10', 'throttle:30,1'])->name('enregistrer');
            Route::get('/versions', [SupportCodeController::class, 'versions'])->name('versions');
            Route::get('/versions/{version}', [SupportCodeController::class, 'version'])->whereNumber('version')->name('version');
            Route::post('/versions/{version}/restaurer', [SupportCodeController::class, 'restaurer'])->whereNumber('version')->middleware(['reauth:10', 'throttle:30,1'])->name('restaurer');
            Route::get('/versions-export', [SupportCodeController::class, 'exporterVersions'])->middleware('reauth:10')->name('versions.export');
            Route::get('/github', [SupportCodeController::class, 'github'])->name('github');
            Route::get('/ecarts', [SupportCodeController::class, 'ecarts'])->name('ecarts');
            Route::post('/github/reessayer', [SupportCodeController::class, 'reessayerGithub'])->middleware('reauth:10')->name('github.reessayer');
            Route::post('/proposer', [SupportCodeController::class, 'proposer'])->middleware(['reauth:10', 'throttle:30,1'])->name('proposer');
        });

        Route::get('/compte-test', [SupportCompteTestController::class, 'index'])->name('compte-test.index');
        Route::post('/compte-test', [SupportCompteTestController::class, 'creer'])->name('compte-test.creer');
        Route::patch('/compte-test/role', [SupportCompteTestController::class, 'changerRole'])->name('compte-test.role');
        Route::post('/compte-test/mot-de-passe', [SupportCompteTestController::class, 'reinitialiserMotDePasse'])->name('compte-test.mot-de-passe');
        Route::post('/compte-test/reactiver', [SupportCompteTestController::class, 'reactiver'])->name('compte-test.reactiver');
        Route::delete('/compte-test', [SupportCompteTestController::class, 'supprimer'])->name('compte-test.supprimer');
        Route::post('/compte-test/agir', [SupportCompteTestController::class, 'agir'])->name('compte-test.agir');

        Route::get('/tickets', [SupportTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [SupportTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/messages', [SupportTicketController::class, 'repondre'])->name('tickets.repondre');
        Route::patch('/tickets/{ticket}', [SupportTicketController::class, 'update'])->name('tickets.update');
        Route::get('/tickets/{ticket}/pieces/{piece}', [SupportTicketController::class, 'piece'])->name('tickets.piece');
    });
});

Route::middleware(['auth', 'can:manage-paroisses'])
    ->prefix('super')->name('super.')->group(function () {
        Route::get('/paroisses', [ParoisseController::class, 'index'])->name('paroisses.index');
        Route::get('/paroisses/create', [ParoisseController::class, 'create'])->name('paroisses.create');
        Route::post('/paroisses', [ParoisseController::class, 'store'])->name('paroisses.store');
        Route::get('/statistiques', [SuperStatistiquesController::class, 'index'])->name('statistiques.index');
        Route::get('/audit-support', [SuperAuditSupportController::class, 'index'])->name('audit-support.index');
        Route::post('/audit-support/verifier', [SupportAuditController::class, 'verifier'])->name('audit-support.verifier');
        Route::get('/contenus', [SuperContenuController::class, 'index'])->name('contenus.index');
        Route::post('/contenus', [SuperContenuController::class, 'store'])->name('contenus.store');
        Route::put('/contenus/{contenu}', [SuperContenuController::class, 'update'])->name('contenus.update');
        Route::delete('/contenus/{contenu}', [SuperContenuController::class, 'destroy'])->name('contenus.destroy');
    });

Route::middleware('auth')->prefix('super')->name('super.')->group(function () {
    Route::get('/supports', [SuperSupportCompteController::class, 'index'])->name('supports.index');
    Route::post('/supports', [SuperSupportCompteController::class, 'store'])->middleware('throttle:10,1')->name('supports.store');
    Route::patch('/supports/{utilisateur}', [SuperSupportCompteController::class, 'basculer'])->middleware('throttle:10,1')->name('supports.basculer');
});

require __DIR__.'/auth.php';
