<?php

namespace App\Services;

use App\Models\VersionCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Chaque correction faite en ligne est aussi commitée sur UNE branche de correction, puis proposée dans UNE
 * pull request que le propriétaire relit et fusionne : le déploiement suivant ne l'écrase donc jamais.
 * Le jeton vient du .env ; il n'apparaît ni dans les journaux, ni dans l'audit, ni dans l'interface.
 */
class GithubSyncService
{
    public function actif(): bool
    {
        return filled(config('support.github.token')) && filled(config('support.github.repo'));
    }

    /**
     * Synchronise une version enregistrée. Ne lève jamais : en cas d'échec le fichier reste enregistré
     * localement et la version passe à « echec » (bannière rouge + bouton « Réessayer »).
     */
    public function synchroniser(VersionCode $version): void
    {
        if (! $this->actif()) {
            return;
        }

        try {
            $sha = $this->commiter($version->chemin, $version->contenu, '[support] '.basename($version->chemin).' : '.$version->message);
            $this->ouvrirOuMettreAJourPullRequest($version->chemin, $version->message);

            $version->forceFill(['github_statut' => 'synchronise', 'github_commit' => $sha, 'github_message' => null])->save();
        } catch (\Throwable $exception) {
            $version->forceFill(['github_statut' => 'echec', 'github_message' => $this->messageLisible($exception)])->save();
        }
    }

    /**
     * Fichier de niveau B : AUCUNE écriture sur le serveur, seulement un commit sur la branche de correction.
     *
     * @return string Le sha du commit.
     */
    public function proposer(string $chemin, string $contenu, string $message): string
    {
        if (! $this->actif()) {
            throw new CodeException('GitHub n’est pas configuré sur ce serveur.', 422);
        }

        try {
            $sha = $this->commiter($chemin, $contenu, '[support] '.basename($chemin).' : '.$message);
            $this->ouvrirOuMettreAJourPullRequest($chemin, $message);

            return $sha;
        } catch (\Throwable $exception) {
            throw new CodeException($this->messageLisible($exception), 502);
        }
    }

    /**
     * Rattrape les versions non synchronisées (une par fichier, la plus récente).
     *
     * @return int Nombre de fichiers resynchronisés avec succès.
     */
    public function reessayer(): int
    {
        $reussis = 0;

        $chemins = VersionCode::query()->whereIn('github_statut', ['en_attente', 'echec'])->distinct()->pluck('chemin');

        foreach ($chemins as $chemin) {
            $derniere = VersionCode::query()->where('chemin', $chemin)->orderByDesc('id')->first();

            if ($derniere === null) {
                continue;
            }

            $this->synchroniser($derniere);

            if ($derniere->fresh()->github_statut === 'synchronise') {
                $reussis++;
                VersionCode::query()->where('chemin', $chemin)->whereIn('github_statut', ['en_attente', 'echec'])->update(['github_statut' => 'synchronise']);
            }
        }

        return $reussis;
    }

    /**
     * Compare chaque fichier modifié en ligne avec sa version sur la branche principale de GitHub.
     *
     * @return list<array{chemin: string, etat: string}> etat : identique, different, absent, inconnu
     */
    public function ecarts(CodeFileService $fichiers): array
    {
        if (! $this->actif()) {
            throw new CodeException('GitHub n’est pas configuré sur ce serveur.', 422);
        }

        $resultats = [];

        foreach (VersionCode::query()->where('origine', '!=', 'origine')->distinct()->limit(40)->pluck('chemin') as $chemin) {
            try {
                $local = $fichiers->lire($chemin)['hash'];
                $reponse = $this->client()->get($this->depot('/contents/'.implode('/', array_map('rawurlencode', explode('/', $chemin)))), ['ref' => config('support.github.branche_base')]);

                $etat = match (true) {
                    $reponse->status() === 404 => 'absent',
                    ! $reponse->successful() => 'inconnu',
                    hash('sha256', (string) base64_decode(str_replace('
', '', (string) $reponse->json('content')), true)) === $local => 'identique',
                    default => 'different',
                };
            } catch (\Throwable) {
                $etat = 'inconnu';
            }

            $resultats[] = ['chemin' => $chemin, 'etat' => $etat];
        }

        return $resultats;
    }

    public function nonSynchronisees(): int
    {
        return VersionCode::query()->whereIn('github_statut', ['en_attente', 'echec'])->count();
    }

    private function commiter(string $chemin, string $contenu, string $message): string
    {
        $branche = (string) config('support.github.branche_correction');
        $this->assurerBranche($branche);

        $url = $this->depot('/contents/'.implode('/', array_map('rawurlencode', explode('/', $chemin))));

        $existant = $this->client()->get($url, ['ref' => $branche]);
        $charge = ['message' => Str::limit($message, 200, ''), 'content' => base64_encode($contenu), 'branch' => $branche];

        if ($existant->successful()) {
            $charge['sha'] = $existant->json('sha');
        } elseif ($existant->status() !== 404) {
            $this->exiger($existant);
        }

        $reponse = $this->client()->put($url, $charge);
        $this->exiger($reponse);

        return (string) $reponse->json('commit.sha');
    }

    private function assurerBranche(string $branche): void
    {
        $existe = $this->client()->get($this->depot('/git/ref/heads/'.rawurlencode($branche)));

        if ($existe->successful()) {
            return;
        }

        if ($existe->status() !== 404) {
            $this->exiger($existe);
        }

        $base = $this->client()->get($this->depot('/git/ref/heads/'.rawurlencode((string) config('support.github.branche_base'))));
        $this->exiger($base);

        $this->exiger($this->client()->post($this->depot('/git/refs'), ['ref' => "refs/heads/{$branche}", 'sha' => $base->json('object.sha')]));
    }

    private function ouvrirOuMettreAJourPullRequest(string $chemin, string $message): void
    {
        $branche = (string) config('support.github.branche_correction');
        $proprietaire = Str::before((string) config('support.github.repo'), '/');
        $ligne = '- `'.$chemin.'` : '.Str::limit(str_replace(["\r", "\n"], ' ', $message), 150, '').' ('.now('Africa/Porto-Novo')->format('d/m/Y H:i').')';

        $ouvertes = $this->client()->get($this->depot('/pulls'), ['head' => "{$proprietaire}:{$branche}", 'base' => config('support.github.branche_base'), 'state' => 'open']);
        $this->exiger($ouvertes);

        if (($ouvertes->json()[0] ?? null) !== null) {
            $pr = $ouvertes->json()[0];
            $corps = Str::limit(((string) ($pr['body'] ?? '')).($ligne === '' ? '' : "\n{$ligne}"), 60000, '');
            $this->exiger($this->client()->patch($this->depot('/pulls/'.$pr['number']), ['body' => $corps]));

            return;
        }

        $this->exiger($this->client()->post($this->depot('/pulls'), [
            'title' => 'Corrections du support',
            'head' => $branche,
            'base' => config('support.github.branche_base'),
            'body' => "Corrections faites en ligne par le support. À relire puis fusionner : le prochain déploiement ne les écrasera pas.\n\n{$ligne}",
        ]));
    }

    private function client(): PendingRequest
    {
        return Http::withToken((string) config('support.github.token'))
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->withUserAgent('paroisses-support')
            ->timeout((int) config('support.github.delai_secondes'));
    }

    private function depot(string $suite): string
    {
        return 'https://api.github.com/repos/'.config('support.github.repo').$suite;
    }

    private function exiger(Response $reponse): void
    {
        if ($reponse->successful()) {
            return;
        }

        $detail = (string) ($reponse->json('message') ?? '');

        throw new \RuntimeException(match ($reponse->status()) {
            401, 403 => 'GitHub a refusé l’accès (jeton expiré ou droits insuffisants).',
            404 => 'Dépôt ou branche introuvable sur GitHub.',
            409, 422 => 'Conflit GitHub : '.Str::limit($detail, 160, '').'. Corrigez-le sur GitHub puis réessayez.',
            default => 'GitHub a répondu avec une erreur ('.$reponse->status().').',
        });
    }

    /** Message affichable : jamais le jeton, jamais de détail technique inutile. */
    private function messageLisible(\Throwable $exception): string
    {
        $texte = $exception instanceof ConnectionException
            ? 'GitHub est injoignable depuis ce serveur.'
            : $exception->getMessage();
        $jeton = (string) config('support.github.token');

        return Str::limit($jeton !== '' ? str_replace($jeton, '***', $texte) : $texte, 250, '');
    }
}
