<?php

namespace App\Services;

use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Collecte légère de l'utilisation de la plateforme : au plus une écriture par utilisateur et par heure
 * (et par fonctionnalité et par jour). Aucune IP, aucun contenu, aucune donnée financière.
 */
class SuiviUtilisation
{
    /** Le support et les comptes ou paroisses de test ne comptent jamais dans les statistiques. */
    public function doitSuivre(User $utilisateur): bool
    {
        if ($utilisateur->isSupport() || $utilisateur->compte_test_de !== null) {
            return false;
        }

        $paroisseId = $this->paroisseDe($utilisateur);

        if ($paroisseId === null) {
            return true;
        }

        $estTest = Cache::remember("paroisse-test:{$paroisseId}", 600, fn (): bool => (bool) Paroisse::query()->whereKey($paroisseId)->value('est_test'));

        return ! $estTest;
    }

    public function paroisseDe(User $utilisateur): ?int
    {
        return $utilisateur->paroisse_id ?? $utilisateur->paroisse_suivie_id;
    }

    public function enregistrerConnexion(User $utilisateur, ?string $agent): void
    {
        if (! $this->doitSuivre($utilisateur)) {
            return;
        }

        DB::table('connexions')->insert([
            'user_id' => $utilisateur->id,
            'role' => $utilisateur->role,
            'paroisse_id' => $this->paroisseDe($utilisateur),
            'appareil' => $this->appareil($agent),
            'connecte_le' => now(config('statistiques.fuseau'))->format('Y-m-d H:i:s'),
        ]);
    }

    public function enregistrerRequete(Request $request, User $utilisateur): void
    {
        if (! $this->doitSuivre($utilisateur) || $this->estSondage($request)) {
            return;
        }

        $maintenant = now(config('statistiques.fuseau'));
        $jour = $maintenant->toDateString();
        $paroisseId = $this->paroisseDe($utilisateur);

        if (Cache::add("act:{$utilisateur->id}:{$jour}:{$maintenant->hour}", 1, 3600)) {
            DB::table('activite_horaire')->insertOrIgnore([
                'user_id' => $utilisateur->id,
                'jour' => $jour,
                'heure' => $maintenant->hour,
                'role' => $utilisateur->role,
                'paroisse_id' => $paroisseId,
            ]);
        }

        $fonctionnalite = $this->fonctionnalite($request);

        if ($fonctionnalite !== null && Cache::add("use:{$utilisateur->id}:{$jour}:{$fonctionnalite}", 1, 86400)) {
            DB::table('usage_fonctionnalites')->insertOrIgnore([
                'jour' => $jour,
                'fonctionnalite' => $fonctionnalite,
                'user_id' => $utilisateur->id,
                'paroisse_id' => $paroisseId,
            ]);
        }
    }

    public function purger(?Carbon $reference = null): int
    {
        $limite = ($reference ?? now(config('statistiques.fuseau')))->copy()->subDays((int) config('statistiques.retention_jours'));
        $supprimees = 0;

        $supprimees += DB::table('connexions')->where('connecte_le', '<', $limite->format('Y-m-d H:i:s'))->delete();
        $supprimees += DB::table('activite_horaire')->where('jour', '<', $limite->toDateString())->delete();
        $supprimees += DB::table('usage_fonctionnalites')->where('jour', '<', $limite->toDateString())->delete();

        return $supprimees;
    }

    public function appareil(?string $agent): string
    {
        $agent = (string) $agent;

        return match (true) {
            preg_match('/iPad|Tablet/i', $agent) === 1 => 'tablette',
            preg_match('/Mobi|Android|iPhone/i', $agent) === 1 => 'mobile',
            $agent === '' => 'inconnu',
            default => 'ordinateur',
        };
    }

    private function fonctionnalite(Request $request): ?string
    {
        foreach ((array) config('statistiques.fonctionnalites') as $cle => $definition) {
            if ($request->routeIs(...$definition['routes'])) {
                return (string) $cle;
            }
        }

        return null;
    }

    /** Rafraîchissements automatiques : ils ne disent rien de l'usage réel. */
    private function estSondage(Request $request): bool
    {
        return $request->header('X-Inertia-Partial-Component') !== null
            || $request->routeIs('agenda.rappels.*', 'rappels.*')
            || $request->is('up');
    }
}
