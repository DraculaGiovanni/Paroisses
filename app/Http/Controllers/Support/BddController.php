<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Services\AuditSupport;
use App\Services\ExplorateurBdd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Explorateur de base de données du support : pas de SQL libre, tables et colonnes encadrées par
 * config/support-bdd.php, lectures sensibles et modifications toujours journalisées.
 */
class BddController extends Controller
{
    public function __construct(
        private readonly ExplorateurBdd $bdd,
        private readonly AuditSupport $audit,
    ) {}

    public function index(Request $request): Response
    {
        $debloquees = $this->debloquees($request);

        return Inertia::render('Support/Bdd/Index', [
            'tables' => array_map(fn (array $table): array => $table + ['debloquee' => isset($debloquees[$table['nom']])], $this->bdd->tables()),
            'deblocage_minutes' => config('support-bdd.deblocage_minutes'),
        ]);
    }

    public function table(Request $request, string $nom): Response
    {
        $table = $this->ouvrir($request, $nom);

        $options = $request->validate([
            'tri' => ['nullable', 'string', 'max:64'],
            'sens' => ['nullable', 'in:asc,desc'],
            'colonne' => ['nullable', 'string', 'max:64'],
            'operateur' => ['nullable', 'in:'.implode(',', array_keys(ExplorateurBdd::OPERATEURS))],
            'valeur' => ['nullable', 'string', 'max:200'],
        ]);

        return Inertia::render('Support/Bdd/Table', [
            'table' => [
                'nom' => $table['nom'],
                'etat' => $table['etat'],
                'colonnes' => $this->bdd->colonnesLisibles($table),
                'masquees' => $table['masquees'],
                'partielles' => $table['partielles'],
                'modifiable' => $table['modifiables'] !== [] && $table['cle_primaire'],
                'avec_cle' => $table['cle_primaire'],
            ],
            'lignes' => $this->bdd->lignes($table, $options, $request->integer('page', 1))->withQueryString(),
            'filtres' => $options,
            'operateurs' => ExplorateurBdd::OPERATEURS,
        ]);
    }

    public function ligne(Request $request, string $nom, int $id): Response
    {
        $table = $this->ouvrir($request, $nom);
        $ligne = $this->bdd->ligne($table, $id);
        abort_if($ligne === null, 404);

        return Inertia::render('Support/Bdd/Ligne', [
            'table' => ['nom' => $table['nom'], 'masquees' => $table['masquees'], 'secretes' => $table['secretes']],
            'ligne' => $ligne,
            'modifiables' => $table['modifiables'],
            'confirmation' => "Je confirme modifier la ligne {$id} de la table {$table['nom']}",
        ]);
    }

    public function debloquer(Request $request, string $nom): RedirectResponse
    {
        $table = $this->bdd->table($nom);
        abort_if($table === null || $table['etat'] !== 'cachee', 404);

        $motif = $request->validate(['motif' => ['required', 'string', 'min:10', 'max:255']], [
            'motif.required' => 'Indiquez le motif (10 caractères au moins).',
            'motif.min' => 'Indiquez le motif (10 caractères au moins).',
        ])['motif'];

        $minutes = (int) config('support-bdd.deblocage_minutes');
        $request->session()->put("bdd_debloque.{$nom}", now()->addMinutes($minutes)->timestamp);
        $this->audit->enregistrer('bdd.debloquer', ['type' => 'table', 'id' => $nom], apres: ['minutes' => $minutes], motif: $motif);

        return redirect()->route('support.bdd.table', $nom)->with('success', "Table débloquée pour {$minutes} minutes.");
    }

    public function reveler(Request $request, string $nom, int $id): JsonResponse
    {
        $table = $this->ouvrir($request, $nom, auditer: false);

        $donnees = $request->validate([
            'colonne' => ['required', 'string', 'max:64'],
            'motif' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        $valeur = $this->bdd->reveler($table, $id, $donnees['colonne']);

        // Le motif et la cellule sont journalisés, jamais la valeur.
        $this->audit->enregistrer('bdd.reveler', ['type' => $nom, 'id' => $id], apres: ['colonne' => $donnees['colonne']], motif: $donnees['motif']);

        return response()->json(['valeur' => is_scalar($valeur) || $valeur === null ? $valeur : json_encode($valeur)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function modifier(Request $request, string $nom, int $id): RedirectResponse
    {
        $table = $this->ouvrir($request, $nom, auditer: false);

        $donnees = $request->validate([
            'valeurs' => ['required', 'array', 'min:1'],
            'confirmation' => ['required', 'string'],
        ]);

        if ($donnees['confirmation'] !== "Je confirme modifier la ligne {$id} de la table {$nom}") {
            return back()->withErrors(['confirmation' => 'Recopiez exactement la phrase de confirmation.']);
        }

        $resultat = $this->bdd->modifier($table, $id, $donnees['valeurs']);

        $this->audit->enregistrer('bdd.modifier', ['type' => $nom, 'id' => $id], $resultat['avant'], $resultat['apres']);

        return back()->with('success', 'Ligne modifiée.');
    }

    public function exporter(Request $request, string $nom): StreamedResponse
    {
        $table = $this->ouvrir($request, $nom, auditer: false);
        abort_unless($request->user()->isSupport(), 403);

        $this->audit->enregistrer('bdd.export', ['type' => 'table', 'id' => $nom], apres: ['lignes' => $this->bdd->nombreExportable($table)]);

        $fichier = "{$nom}-".now('Africa/Porto-Novo')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($table): void {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");

            foreach ($this->bdd->exporter($table, []) as $ligne) {
                fputcsv($sortie, $ligne, ';');
            }

            fclose($sortie);
        }, $fichier, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    /**
     * @return array<string, mixed>
     */
    private function ouvrir(Request $request, string $nom, bool $auditer = true): array
    {
        $table = $this->bdd->table($nom);
        abort_if($table === null, 404);

        if ($table['etat'] === 'cachee') {
            // Une table cachée n'existe pas tant qu'elle n'est pas débloquée.
            abort_unless(isset($this->debloquees($request)[$nom]), 404);

            if ($auditer) {
                $this->audit->enregistrer('bdd.consulter_cachee', ['type' => 'table', 'id' => $nom], apres: ['methode' => $request->method()]);
            }
        }

        return $table;
    }

    /**
     * @return array<string, int>
     */
    private function debloquees(Request $request): array
    {
        return array_filter((array) $request->session()->get('bdd_debloque', []), fn ($fin): bool => is_int($fin) && $fin > now()->timestamp);
    }
}
