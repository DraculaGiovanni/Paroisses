<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Intention\ExportIntentionRequest;
use App\Models\IntentionMesse;
use App\Services\IntentionExportService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class IntentionExportController extends Controller
{
    public function export(ExportIntentionRequest $request, IntentionExportService $service): Response
    {
        Gate::authorize('viewAny', IntentionMesse::class);

        $statut = $request->validated('statut');
        $type = $request->validated('type');
        $debut = $request->validated('debut');
        $fin = $request->validated('fin');

        $intentions = IntentionMesse::query()
            ->with('horaireProgramme')
            ->when($statut !== null, fn ($query) => $query->where('statut', $statut))
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->orderBy('date_souhaitee')
            ->orderBy('created_at')
            ->limit(1000)
            ->get()
            ->filter(function (IntentionMesse $intention) use ($debut, $fin): bool {
                if ($debut === null && $fin === null) {
                    return true;
                }

                $dateEffective = $this->dateEffective($intention);

                return ($debut === null || $dateEffective >= $debut)
                    && ($fin === null || $dateEffective <= $fin);
            })
            ->map(fn (IntentionMesse $intention): array => [
                'nom_demandeur' => $intention->nom_demandeur,
                'intention' => $intention->intention,
                'date' => $this->dateEffective($intention),
                'type' => $intention->typeLabel(),
                'statut' => IntentionMesse::STATUTS[$intention->statut] ?? $intention->statut,
            ])
            ->values()
            ->all();

        $paroisse = $request->user()->paroisse;
        $nomParoisse = $paroisse?->nom ?? 'Toutes les paroisses';

        return $request->validated('format') === 'docx'
            ? $service->docx($nomParoisse, $intentions)
            : $service->pdf($nomParoisse, $intentions);
    }

    private function dateEffective(IntentionMesse $intention): string
    {
        $date = $intention->date_programmee ?? $intention->date_souhaitee ?? $intention->created_at;

        return $date instanceof Carbon ? $date->toDateString() : (string) $date;
    }
}
