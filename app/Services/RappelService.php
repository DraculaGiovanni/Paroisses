<?php

namespace App\Services;

use App\Events\RappelDeclenche;
use App\Jobs\SendUserPush;
use App\Models\NotificationFidele;
use App\Models\Reminder;
use App\Models\RendezVous;
use App\Models\Tache;
use App\Models\User;
use App\Support\Permission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Calcul, resynchronisation et envoi des rappels (tâches et rendez-vous validés).
 *
 * Chaque rappel porte une clé déterministe unique : recalculer ne crée jamais
 * de doublon et un rappel déjà envoyé ne repart pas.
 */
class RappelService
{
    public const STATUTS_RENDEZ_VOUS_ACTIFS = ['valide', 'deplace'];

    public const DELAI_RENDEZ_VOUS_MINUTES = 15;

    public const REPORT_MINUTES = 5;

    public function maintenant(): Carbon
    {
        return Carbon::now(Tache::TIMEZONE);
    }

    /**
     * Recalcule les rappels d'une tâche : supprime ceux qui ne correspondent
     * plus (tâche modifiée, terminée) et crée les manquants.
     */
    public function synchroniserTache(Tache $tache): void
    {
        $souhaites = [];
        $depuis = $this->maintenant()->subMinutes(Reminder::RATTRAPAGE_MINUTES);

        foreach ($tache->prochainesOccurrences($depuis) as $debut) {
            $souhaites = array_merge($souhaites, $this->specs(
                "t{$tache->id}",
                (int) $tache->user_id,
                ['tache_id' => $tache->id],
                $debut,
                (int) $tache->rappel_minutes,
                $depuis,
            ));
        }

        $this->appliquer(['tache_id' => $tache->id], $souhaites);
    }

    /**
     * Recalcule les rappels d'un rendez-vous pour tous les utilisateurs
     * qui le voient dans leur agenda. Annulé, refusé ou en attente : aucun rappel.
     */
    public function synchroniserRendezVous(RendezVous $rendezVous): void
    {
        $souhaites = [];

        if (in_array($rendezVous->statut, self::STATUTS_RENDEZ_VOUS_ACTIFS, true)) {
            $debut = $this->debutRendezVous($rendezVous);
            $depuis = $this->maintenant()->subMinutes(Reminder::RATTRAPAGE_MINUTES);

            foreach ($this->destinatairesRendezVous($rendezVous) as $utilisateurId) {
                $souhaites = array_merge($souhaites, $this->specs(
                    "r{$rendezVous->id}:u{$utilisateurId}",
                    $utilisateurId,
                    ['rendez_vous_id' => $rendezVous->id],
                    $debut,
                    self::DELAI_RENDEZ_VOUS_MINUTES,
                    $depuis,
                ));
            }
        }

        $this->appliquer(['rendez_vous_id' => $rendezVous->id], $souhaites);
    }

    /**
     * Identifiants des utilisateurs qui voient ce rendez-vous : le fidèle,
     * le curé et le secrétariat habilité de la paroisse.
     *
     * @return list<int>
     */
    public function destinatairesRendezVous(RendezVous $rendezVous): array
    {
        $equipe = User::query()
            ->where('paroisse_id', $rendezVous->paroisse_id)
            ->where('actif', true)
            ->whereIn('role', ['admin', 'secretariat'])
            ->get(['id', 'role', 'permissions'])
            ->filter(fn (User $user): bool => $user->hasPermission(Permission::RendezVousGerer))
            ->pluck('id')
            ->all();

        return collect([(int) $rendezVous->user_id, ...$equipe])->unique()->values()->all();
    }

    /**
     * Report d'un rappel : une nouvelle alarme est programmée dans quelques minutes.
     */
    public function reporter(Reminder $reminder, ?Carbon $maintenant = null): Reminder
    {
        $maintenant ??= $this->maintenant();
        $declenche = $maintenant->copy()->addMinutes(self::REPORT_MINUTES)->startOfMinute();

        $reminder->forceFill(['acquitte_le' => $maintenant])->save();

        return Reminder::query()->firstOrCreate(
            ['cle' => explode(':snooze:', $reminder->cle)[0].':snooze:'.$declenche->timestamp],
            [
                'user_id' => $reminder->user_id,
                'tache_id' => $reminder->tache_id,
                'rendez_vous_id' => $reminder->rendez_vous_id,
                'type' => Reminder::ALARME,
                'declenche_le' => $declenche,
                'evenement_le' => $reminder->evenement_le,
            ],
        );
    }

    /**
     * Envoie les rappels dus, y compris ceux manqués dans les dernières
     * minutes. Idempotent : chaque rappel est réservé de façon atomique
     * avant l'envoi, deux exécutions ne l'envoient jamais deux fois.
     *
     * @return array{envoyes: int, ignores: int, verrouille: bool}
     */
    public function envoyerRappelsDus(?Carbon $maintenant = null): array
    {
        $maintenant ??= $this->maintenant();
        $verrou = Cache::lock('reminders:dispatch', 120);

        if (! $verrou->get()) {
            return ['envoyes' => 0, 'ignores' => 0, 'verrouille' => true];
        }

        try {
            return $this->traiter($maintenant) + ['verrouille' => false];
        } finally {
            $verrou->release();
        }
    }

    /**
     * @return array{envoyes: int, ignores: int}
     */
    private function traiter(Carbon $maintenant): array
    {
        $this->rafraichirRecurrentes();

        $dus = Reminder::query()
            ->whereNull('envoye_le')
            ->where('declenche_le', '<=', $maintenant)
            ->where('declenche_le', '>=', $maintenant->copy()->subMinutes(Reminder::RATTRAPAGE_MINUTES))
            ->orderBy('declenche_le')
            ->get();

        $envoyes = 0;
        $ignores = 0;
        $taches = [];

        foreach ($dus as $reminder) {
            $reserve = Reminder::query()
                ->whereKey($reminder->id)
                ->whereNull('envoye_le')
                ->update(['envoye_le' => $maintenant]);

            if ($reserve === 0) {
                continue;
            }

            $reminder->envoye_le = $maintenant;

            if (! $this->estEncoreValide($reminder)) {
                $ignores++;

                continue;
            }

            try {
                $this->livrer($reminder);
                $envoyes++;
            } catch (Throwable $exception) {
                Log::channel('daily')->warning('Rappel : échec de livraison', ['reminder' => $reminder->id]);
            }

            if ($reminder->tache_id !== null) {
                $taches[$reminder->tache_id] = true;
            }
        }

        foreach (array_keys($taches) as $tacheId) {
            $tache = Tache::query()->find($tacheId);

            if ($tache !== null) {
                $this->synchroniserTache($tache);
            }
        }

        Reminder::query()
            ->where('declenche_le', '<', $maintenant->copy()->subDays(2))
            ->delete();

        return ['envoyes' => $envoyes, 'ignores' => $ignores];
    }

    /**
     * Les tâches récurrentes sans rappel en attente reçoivent leur prochaine occurrence.
     */
    private function rafraichirRecurrentes(): void
    {
        Tache::query()
            ->where('recurrence', '!=', 'aucune')
            ->whereDoesntHave('rappels', fn ($query) => $query->whereNull('envoye_le'))
            ->get()
            ->each(fn (Tache $tache) => $this->synchroniserTache($tache));
    }

    private function estEncoreValide(Reminder $reminder): bool
    {
        if ($reminder->tache_id !== null) {
            $tache = $reminder->tache;

            return $tache !== null
                && ! $tache->estFaitePour($reminder->evenement_le->toDateString());
        }

        $rendezVous = RendezVous::query()->withoutGlobalScope('paroisse')->find($reminder->rendez_vous_id);

        return $rendezVous !== null
            && in_array($rendezVous->statut, self::STATUTS_RENDEZ_VOUS_ACTIFS, true)
            && $this->debutRendezVous($rendezVous)->equalTo($reminder->evenement_le);
    }

    /**
     * Livre un rappel : notification dans l'application, diffusion temps réel
     * sur le canal privé de l'utilisateur et Web Push. Un canal indisponible
     * n'empêche pas les suivants.
     */
    private function livrer(Reminder $reminder): void
    {
        $utilisateur = User::query()->find($reminder->user_id);

        if ($utilisateur === null) {
            return;
        }

        [$titre, $message] = $this->textes($reminder);
        $url = route('agenda.index', ['date' => $reminder->evenement_le->toDateString(), 'vue' => 'jour']);

        if ($utilisateur->isFidele()) {
            NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
                'paroisse_id' => $utilisateur->paroisse_suivie_id,
                'user_id' => $utilisateur->id,
                'type' => 'rappel',
                'titre' => $titre,
                'message' => $message,
                'donnees' => ['urls' => ['agenda' => $url]],
            ]));
        }

        try {
            RappelDeclenche::dispatch($reminder, $titre, $message, $url);
        } catch (Throwable $exception) {
            Log::channel('daily')->warning('Rappel : diffusion temps réel indisponible');
        }

        try {
            SendUserPush::dispatch($utilisateur->id, $titre, $message, $url, 'rappel-'.$reminder->id, [
                'vibrate' => [200, 100, 200, 100, 400],
                'requireInteraction' => true,
            ]);
        } catch (Throwable $exception) {
            Log::channel('daily')->warning('Rappel : Web Push indisponible');
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function textes(Reminder $reminder): array
    {
        $heure = $reminder->evenement_le->format('H:i');

        if ($reminder->tache_id !== null) {
            $nom = $reminder->tache?->titre ?? 'Tâche';
        } else {
            $rendezVous = RendezVous::query()->withoutGlobalScope('paroisse')
                ->with('user:id,name')
                ->find($reminder->rendez_vous_id);
            $nom = $rendezVous !== null && (int) $rendezVous->user_id !== (int) $reminder->user_id
                ? 'Rendez-vous avec '.($rendezVous->user?->name ?? 'un fidèle')
                : 'Votre rendez-vous';
        }

        if ($reminder->type === Reminder::AVANT) {
            $minutes = max(1, (int) round($reminder->declenche_le->diffInMinutes($reminder->evenement_le, true)));

            return ['Rappel : dans '.$minutes.' min', $nom.' à '.$heure.'.'];
        }

        return ['C’est l’heure', $nom.' — '.$heure.'.'];
    }

    private function debutRendezVous(RendezVous $rendezVous): Carbon
    {
        return Carbon::parse($rendezVous->date_rdv->toDateString().' '.$rendezVous->heure_debut, Tache::TIMEZONE);
    }

    /**
     * @param  array<string, int>  $source
     * @return list<array<string, mixed>>
     */
    private function specs(string $racine, int $userId, array $source, Carbon $debut, int $delaiMinutes, Carbon $depuis): array
    {
        $specs = [];
        $base = ['user_id' => $userId, ...$source, 'evenement_le' => $debut];
        $cle = $racine.':'.$debut->format('YmdHi');

        if ($delaiMinutes > 0) {
            $avant = $debut->copy()->subMinutes($delaiMinutes);

            if ($avant->greaterThanOrEqualTo($depuis)) {
                $specs[] = $base + ['type' => Reminder::AVANT, 'declenche_le' => $avant, 'cle' => $cle.':avant'];
            }
        }

        if ($debut->greaterThanOrEqualTo($depuis)) {
            $specs[] = $base + ['type' => Reminder::ALARME, 'declenche_le' => $debut, 'cle' => $cle.':alarme'];
        }

        return $specs;
    }

    /**
     * Aligne les rappels existants d'une source sur ceux souhaités.
     * Un report en cours est conservé tant que son événement existe encore.
     *
     * @param  array<string, int>  $source
     * @param  list<array<string, mixed>>  $souhaites
     */
    private function appliquer(array $source, array $souhaites): void
    {
        $cles = array_column($souhaites, 'cle');
        $evenements = array_map(fn (array $spec): string => $spec['evenement_le']->format('Y-m-d H:i'), $souhaites);

        foreach (Reminder::query()->where($source)->whereNull('acquitte_le')->get() as $existant) {
            if (in_array($existant->cle, $cles, true)) {
                continue;
            }

            $reportEnCours = str_contains($existant->cle, ':snooze:')
                && in_array($existant->evenement_le->format('Y-m-d H:i'), $evenements, true);

            if ($reportEnCours) {
                continue;
            }

            if ($existant->envoye_le === null) {
                $existant->delete();
            } else {
                $existant->forceFill(['acquitte_le' => $this->maintenant()])->save();
            }
        }

        foreach ($souhaites as $spec) {
            $cle = $spec['cle'];
            unset($spec['cle']);

            Reminder::query()->firstOrCreate(['cle' => $cle], $spec);
        }
    }
}
