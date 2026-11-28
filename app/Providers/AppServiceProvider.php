<?php

namespace App\Providers;

use App\Models\Activite;
use App\Models\Annonce;
use App\Models\Avis;
use App\Models\CauseDon;
use App\Models\CouleurExceptionnelle;
use App\Models\Creneau;
use App\Models\DemandeSacrement;
use App\Models\Don;
use App\Models\Horaire;
use App\Models\Indisponibilite;
use App\Models\IntentionMesse;
use App\Models\MessageCure;
use App\Models\MessagePrive;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\PushSubscription;
use App\Models\Quete;
use App\Models\Reminder;
use App\Models\RendezVous;
use App\Models\Tache;
use App\Models\TicketSupport;
use App\Models\TypeMesse;
use App\Models\User;
use App\Observers\ActiviteObserver;
use App\Observers\AnnonceObserver;
use App\Observers\AvisObserver;
use App\Observers\HoraireObserver;
use App\Observers\ParoisseObserver;
use App\Observers\RendezVousObserver;
use App\Policies\ActivitePolicy;
use App\Policies\AvisPolicy;
use App\Policies\CouleurExceptionnellePolicy;
use App\Policies\CreneauPolicy;
use App\Policies\DemandeSacrementPolicy;
use App\Policies\DonPolicy;
use App\Policies\IndisponibilitePolicy;
use App\Policies\IntentionMessePolicy;
use App\Policies\MessageCurePolicy;
use App\Policies\MessagePrivePolicy;
use App\Policies\NotificationFidelePolicy;
use App\Policies\PushSubscriptionPolicy;
use App\Policies\QuetePolicy;
use App\Policies\ReminderPolicy;
use App\Policies\RendezVousPolicy;
use App\Policies\TachePolicy;
use App\Policies\TicketSupportPolicy;
use App\Policies\TypeMessePolicy;
use App\Policies\UserPolicy;
use App\Services\AuditSupport;
use App\Services\SuiviUtilisation;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Liens absolus corrects dans les e-mails derrière un proxy HTTPS
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Gate pour la gestion des paroisses (super admin uniquement)
        Gate::define('manage-paroisses', fn (User $user) => $user->isSuperAdmin());
        Gate::define('gerer-supports', fn (User $user) => $user->isSuperAdmin()
            && $user->compte_test_de === null
            && ! session()->has('support_origine_id'));
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(CouleurExceptionnelle::class, CouleurExceptionnellePolicy::class);
        Gate::policy(IntentionMesse::class, IntentionMessePolicy::class);
        Gate::policy(MessagePrive::class, MessagePrivePolicy::class);
        Gate::policy(PushSubscription::class, PushSubscriptionPolicy::class);
        Gate::policy(Activite::class, ActivitePolicy::class);
        Gate::policy(Avis::class, AvisPolicy::class);
        Gate::policy(Creneau::class, CreneauPolicy::class);
        Gate::policy(Indisponibilite::class, IndisponibilitePolicy::class);
        Gate::policy(RendezVous::class, RendezVousPolicy::class);
        Gate::policy(NotificationFidele::class, NotificationFidelePolicy::class);
        Gate::policy(MessageCure::class, MessageCurePolicy::class);
        Gate::policy(TypeMesse::class, TypeMessePolicy::class);
        Gate::policy(Tache::class, TachePolicy::class);
        $this->auditerAuthentificationSupport();

        Event::listen(Login::class, function (Login $evenement): void {
            if ($evenement->user instanceof User) {
                app(SuiviUtilisation::class)->enregistrerConnexion($evenement->user, request()?->userAgent());
            }
        });

        Gate::policy(Don::class, DonPolicy::class);
        Gate::policy(Quete::class, QuetePolicy::class);
        Gate::policy(DemandeSacrement::class, DemandeSacrementPolicy::class);
        Gate::policy(CauseDon::class, DonPolicy::class);
        Gate::policy(Reminder::class, ReminderPolicy::class);
        Gate::policy(TicketSupport::class, TicketSupportPolicy::class);

        // Enregistrement des observers pour invalidation du cache
        Horaire::observe(HoraireObserver::class);
        Annonce::observe(AnnonceObserver::class);
        Paroisse::observe(ParoisseObserver::class);
        Avis::observe(AvisObserver::class);
        RendezVous::observe(RendezVousObserver::class);

        // Journal des actions des utilisateurs connectés
        $activityObserver = new ActiviteObserver;
        Annonce::observe($activityObserver);
        Horaire::observe($activityObserver);
        IntentionMesse::observe($activityObserver);
        CouleurExceptionnelle::observe($activityObserver);
        User::observe($activityObserver);
        Creneau::observe($activityObserver);
        Indisponibilite::observe($activityObserver);
        RendezVous::observe($activityObserver);
        MessageCure::observe($activityObserver);
        TypeMesse::observe($activityObserver);

        // Monitoring des performances en environnement local uniquement
        if ($this->app->environment('local')) {
            // Mode strict : détecte lazy loading, mass assignment non protégé, etc.
            Model::shouldBeStrict();

            // Log des requêtes lentes (> 100ms)
            DB::listen(function ($query) {
                if ($query->time > 100) {
                    Log::channel('daily')->warning('Slow query detected', [
                        'sql' => $query->sql,
                        'bindings_count' => count($query->bindings),
                        'time' => $query->time.'ms',
                    ]);
                }
            });
        }
    }

    /**
     * Connexions, échecs et déconnexions du rôle support : toujours enregistrés dans l'audit.
     */
    private function auditerAuthentificationSupport(): void
    {
        Event::listen(Login::class, function (Login $evenement): void {
            if ($evenement->user instanceof User && $evenement->user->isSupport()) {
                app(AuditSupport::class)->enregistrer('support.connexion', $evenement->user, acteur: $evenement->user);
            }
        });

        Event::listen(Failed::class, function (Failed $evenement): void {
            $email = $evenement->credentials['email'] ?? null;
            $utilisateur = is_string($email) ? User::query()->where('email', $email)->first() : null;

            if ($utilisateur?->isSupport()) {
                app(AuditSupport::class)->enregistrer('support.echec_connexion', $utilisateur, nomActeur: $utilisateur->name);
            }
        });

        Event::listen(Logout::class, function (Logout $evenement): void {
            if ($evenement->user instanceof User && $evenement->user->isSupport()) {
                app(AuditSupport::class)->enregistrer('support.deconnexion', $evenement->user, acteur: $evenement->user);
            }
        });
    }
}
