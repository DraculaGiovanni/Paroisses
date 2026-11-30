<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\VersionCode;
use App\Services\AuditSupport;
use App\Services\CodeEditorService;
use App\Services\CodeException;
use App\Services\CodeFileService;
use App\Services\GithubSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Éditeur de code en ligne (API JSON + page). Réservé au support avec 2FA ; toute erreur de l'éditeur
 * est renvoyée en JSON avec son statut, sans jamais exposer de chemin du serveur.
 */
class CodeController extends Controller
{
    public function __construct(
        private readonly CodeFileService $fichiers,
        private readonly CodeEditorService $editeur,
        private readonly GithubSyncService $github,
        private readonly AuditSupport $audit,
    ) {}

    public function page(Request $request): Response|SymfonyResponse
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location($request->fullUrl());
        }

        return Inertia::render('Support/Editeur', [
            'taille_max' => config('support-code.taille_max_octets'),
            'github_actif' => $this->github->actif(),
            'non_synchronisees' => $this->github->nonSynchronisees(),
            'verification_urls' => config('support-code.verification_urls'),
        ]);
    }

    public function arborescence(Request $request): JsonResponse
    {
        return $this->repondre(fn (): array => ['elements' => $this->fichiers->lister($request->string('dossier')->toString())]);
    }

    public function fichier(Request $request): JsonResponse
    {
        return $this->repondre(fn (): array => $this->fichiers->lire($request->string('chemin')->toString()));
    }

    public function rechercher(Request $request): JsonResponse
    {
        return $this->repondre(fn (): array => ['resultats' => $this->fichiers->rechercher(
            $request->string('q')->toString(),
            $request->string('type')->toString() === 'contenu',
        )]);
    }

    public function verifier(Request $request): JsonResponse
    {
        $donnees = $request->validate(['chemin' => ['required', 'string', 'max:400'], 'code' => ['present', 'string']]);

        return $this->repondre(fn (): array => $this->editeur->verifierSyntaxe($donnees['chemin'], $donnees['code']));
    }

    public function enregistrer(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'chemin' => ['required', 'string', 'max:400'],
            'code' => ['present', 'string'],
            'hash_avant' => ['required', 'string', 'size:64'],
            'message' => ['required', 'string', 'max:255'],
        ]);

        return $this->repondre(function () use ($request, $donnees): array {
            $resultat = $this->editeur->enregistrer($request->user(), $donnees['chemin'], $donnees['code'], $donnees['hash_avant'], $donnees['message']);

            return $this->resume($resultat);
        });
    }

    public function versions(Request $request): JsonResponse
    {
        return $this->repondre(function () use ($request): array {
            $chemin = $this->fichiers->normaliser($request->string('chemin')->toString());
            $this->exigerLisible($chemin);

            return ['versions' => VersionCode::query()->with('auteur:id,name')->where('chemin', $chemin)->orderByDesc('id')->limit(50)
                ->get(['id', 'chemin', 'user_id', 'origine', 'message', 'hash', 'taille', 'github_statut', 'github_message', 'created_at'])
                ->map(fn (VersionCode $version): array => $this->presenterVersion($version))->all()];
        });
    }

    public function version(VersionCode $version): JsonResponse
    {
        return $this->repondre(function () use ($version): array {
            $this->exigerLisible($version->chemin);

            return $this->presenterVersion($version) + ['contenu' => $version->contenu];
        });
    }

    public function restaurer(Request $request, VersionCode $version): JsonResponse
    {
        $donnees = $request->validate(['hash_avant' => ['required', 'string', 'size:64'], 'message' => ['nullable', 'string', 'max:255']]);

        return $this->repondre(fn (): array => $this->resume($this->editeur->restaurer($request->user(), $version, $donnees['hash_avant'], $donnees['message'] ?? null)));
    }

    /** Sauvegarde mensuelle : l'historique des versions (sans le contenu des fichiers) en CSV, à conserver hors du serveur. */
    public function exporterVersions(): StreamedResponse
    {
        $this->audit->enregistrer('code.export_versions', ['type' => 'versions', 'id' => 'csv']);

        return response()->streamDownload(function (): void {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, 'ï»¿');
            fputcsv($sortie, ['id', 'chemin', 'auteur', 'origine', 'message', 'empreinte', 'taille', 'github', 'date'], ';');

            VersionCode::query()->with('auteur:id,name')->orderBy('id')->select(['id', 'chemin', 'user_id', 'origine', 'message', 'hash', 'taille', 'github_statut', 'created_at'])
                ->chunkById(500, function ($versions) use ($sortie): void {
                    foreach ($versions as $version) {
                        fputcsv($sortie, array_map(fn ($valeur): string => preg_match('/^[=+\-@	]/', (string) $valeur) === 1 ? "'".$valeur : (string) $valeur, [
                            $version->id, $version->chemin, $version->auteur?->name, $version->origine, $version->message, $version->hash, $version->taille, $version->github_statut, $version->created_at?->toDateTimeString(),
                        ]), ';');
                    }
                });

            fclose($sortie);
        }, 'versions-code-'.now('Africa/Porto-Novo')->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    public function github(): JsonResponse
    {
        return response()->json(['actif' => $this->github->actif(), 'non_synchronisees' => $this->github->nonSynchronisees()]);
    }

    public function ecarts(): JsonResponse
    {
        return $this->repondre(fn (): array => ['ecarts' => $this->github->ecarts($this->fichiers)]);
    }

    public function reessayerGithub(): JsonResponse
    {
        return $this->repondre(function (): array {
            $reussis = $this->github->reessayer();
            $this->audit->enregistrer('code.github_reessayer', ['type' => 'github', 'id' => 'hotfix'], apres: ['fichiers' => $reussis]);

            return ['actif' => $this->github->actif(), 'non_synchronisees' => $this->github->nonSynchronisees()];
        });
    }

    /** Fichier de niveau B : commit sur la branche de correction seulement, rien n'est écrit sur le serveur. */
    public function proposer(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'chemin' => ['required', 'string', 'max:400'],
            'code' => ['present', 'string'],
            'hash_avant' => ['required', 'string', 'size:64'],
            'message' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        return $this->repondre(function () use ($donnees): array {
            $relatif = $this->fichiers->normaliser($donnees['chemin']);

            if ($this->fichiers->niveau($relatif) === CodeFileService::NIVEAU_C) {
                throw new CodeException('Fichier introuvable.', 404);
            }

            if ($this->fichiers->niveau($relatif) !== CodeFileService::NIVEAU_B) {
                throw new CodeException('Seuls les fichiers du front (niveau B) se proposent par GitHub.', 403);
            }

            $actuel = $this->fichiers->lire($relatif);

            if (! hash_equals($actuel['hash'], $donnees['hash_avant'])) {
                throw new CodeException('Le fichier a changé depuis votre lecture. Rechargez-le.', 409);
            }

            if (strlen($donnees['code']) > config('support-code.taille_max_octets')) {
                throw new CodeException('Fichier trop volumineux (512 Ko au plus).', 413);
            }

            $sha = $this->github->proposer($relatif, $donnees['code'], $donnees['message']);
            $this->audit->enregistrer('code.proposer', ['type' => 'fichier', 'id' => $relatif], ['hash' => $actuel['hash']], ['hash' => hash('sha256', $donnees['code']), 'commit' => $sha], $donnees['message']);

            return ['commit' => $sha, 'message' => 'Correction proposée sur GitHub. Elle sera en ligne après la fusion et le déploiement GitHub Actions.'];
        });
    }

    private function exigerLisible(string $chemin): void
    {
        if ($this->fichiers->niveau($chemin) === CodeFileService::NIVEAU_C) {
            throw new CodeException('Fichier introuvable.', 404);
        }
    }

    /**
     * @param  array{version: VersionCode, hash: string, verification: list<string>}  $resultat
     * @return array<string, mixed>
     */
    private function resume(array $resultat): array
    {
        return [
            'hash' => $resultat['hash'],
            'version' => $this->presenterVersion($resultat['version']),
            'verification' => $resultat['verification'],
            'non_synchronisees' => $this->github->nonSynchronisees(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presenterVersion(VersionCode $version): array
    {
        return [
            'id' => $version->id,
            'chemin' => $version->chemin,
            'origine' => $version->origine,
            'message' => $version->message,
            'auteur' => $version->auteur?->name,
            'hash' => $version->hash,
            'taille' => $version->taille,
            'github_statut' => $version->github_statut,
            'github_message' => $version->github_message,
            'date' => $version->created_at?->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
        ];
    }

    /**
     * @param  callable(): array<string, mixed>  $action
     */
    private function repondre(callable $action): JsonResponse
    {
        try {
            return response()->json($action())->header('Cache-Control', 'no-store, private');
        } catch (CodeException $exception) {
            return response()->json(['message' => $exception->getMessage()] + $exception->details, $exception->statut);
        }
    }
}
