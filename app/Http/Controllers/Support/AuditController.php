<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\JournalAuditSupport;
use App\Services\AuditSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response as Reponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Consultation du journal d'audit du support. Le super admin y accède en lecture seule
 * (voir Super\AuditSupportController) ; lui seul d'autre que le support.
 */
class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->afficher($request, [
            'index' => route('support.audit.index'),
            'verifier' => route('support.audit.verifier'),
            'export' => route('support.audit.export'),
        ], false);
    }

    /**
     * @param  array{index: string, verifier: string, export: ?string}  $urls
     */
    public function afficher(Request $request, array $urls, bool $lectureSeule): Response
    {
        $entrees = $this->requete($request)
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (JournalAuditSupport $ligne): array => [
                'id' => $ligne->id,
                'date' => $ligne->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i:s'),
                'acteur' => $ligne->acteur_nom,
                'action' => $ligne->action,
                'cible' => trim(($ligne->cible_type ?? '').' '.($ligne->cible_id ?? '')),
                'motif' => $ligne->motif,
                'ip' => $ligne->ip,
                'via_test' => $ligne->via_test,
                'avant' => $ligne->avant,
                'apres' => $ligne->apres,
            ]);

        return Inertia::render('Support/Audit', [
            'entrees' => $entrees,
            'filtres' => $request->only(['action', 'acteur', 'du', 'au']),
            'actions' => JournalAuditSupport::query()->distinct()->orderBy('action')->pluck('action'),
            'acteurs' => JournalAuditSupport::query()->distinct()->orderBy('acteur_nom')->pluck('acteur_nom'),
            'urls' => $urls,
            'lecture_seule' => $lectureSeule,
        ]);
    }

    public function verifier(AuditSupport $audit): RedirectResponse
    {
        $defaut = $audit->verifierChaine();

        return $defaut === null
            ? back()->with('success', 'Journal intact : la chaîne d’empreintes est cohérente.')
            : back()->with('error', "Intégrité compromise : la ligne n° {$defaut} ne correspond plus à son empreinte.");
    }

    public function exporter(Request $request, AuditSupport $audit): StreamedResponse
    {
        $audit->enregistrer('audit.export', ['type' => 'journal', 'id' => 'csv']);
        $requete = $this->requete($request)->orderByDesc('id')->limit(5000);

        return Reponse::streamDownload(function () use ($requete): void {
            $sortie = fopen('php://output', 'w');
            fputcsv($sortie, ['n°', 'date', 'acteur', 'action', 'cible', 'motif', 'ip', 'mode test']);

            foreach ($requete->cursor() as $ligne) {
                fputcsv($sortie, [
                    $ligne->id,
                    $ligne->created_at->timezone('Africa/Porto-Novo')->format('Y-m-d H:i:s'),
                    $ligne->acteur_nom,
                    $ligne->action,
                    trim(($ligne->cible_type ?? '').' '.($ligne->cible_id ?? '')),
                    $ligne->motif,
                    $ligne->ip,
                    $ligne->via_test ? 'oui' : 'non',
                ]);
            }

            fclose($sortie);
        }, 'audit-support-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function requete(Request $request)
    {
        return JournalAuditSupport::query()
            ->when($request->string('action')->toString() !== '', fn ($q) => $q->where('action', $request->string('action')->toString()))
            ->when($request->string('acteur')->toString() !== '', fn ($q) => $q->where('acteur_nom', $request->string('acteur')->toString()))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->string('du')->toString()) === 1, fn ($q) => $q->where('created_at', '>=', $request->string('du')->toString().' 00:00:00'))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->string('au')->toString()) === 1, fn ($q) => $q->where('created_at', '<=', $request->string('au')->toString().' 23:59:59'));
    }
}
