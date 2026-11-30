<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Intention\TransitionIntentionRequest;
use App\Models\Horaire;
use App\Models\IntentionMesse;
use App\Models\MoyenPaiement;
use App\Models\TypeMesse;
use App\Support\HoraireOption;
use App\Support\PreuvePaiement;
use App\Support\SmsMobileMoney;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IntentionController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', IntentionMesse::class);

        $statut = $request->string('statut')->toString();
        $date = $request->string('date')->toString();

        $query = IntentionMesse::query()
            ->with(['horaire', 'horaireProgramme']);

        if (array_key_exists($statut, IntentionMesse::STATUTS)) {
            $query->where('statut', $statut);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $query->whereDate('date_souhaitee', $date);
        }

        return Inertia::render('Admin/Intentions/Index', [
            'intentions' => $query->orderByDesc('created_at')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (IntentionMesse $intention): array => $this->resume($intention)),
            'statuts' => $this->statuts(),
            'types' => IntentionMesse::TYPES + TypeMesse::optionsPourParoisse((int) ($request->user()->paroisse_id ?? 0)),
            'filters' => ['statut' => $statut, 'date' => $date],
            'nouvelles' => IntentionMesse::query()->where('statut', 'recue')->count(),
            'aujourdhui' => Carbon::today('Africa/Porto-Novo')->toDateString(),
        ]);
    }

    public function show(IntentionMesse $intention): Response
    {
        Gate::authorize('view', $intention);

        $intention->load(['horaire', 'horaireProgramme', 'traiteePar']);

        return Inertia::render('Admin/Intentions/Show', [
            'intention' => [
                'id' => $intention->id,
                'code_suivi' => $intention->code_suivi,
                'nom_demandeur' => $intention->nom_demandeur,
                'telephone' => $intention->telephone,
                'type' => $intention->type,
                'type_label' => $intention->typeLabel(),
                'intention' => $intention->intention,
                'date_souhaitee' => $intention->date_souhaitee?->toDateString(),
                'horaire_souhaite' => $this->horaireLabel($intention->horaire),
                'statut' => $intention->statut,
                'statut_label' => IntentionMesse::STATUTS[$intention->statut] ?? $intention->statut,
                'date_programmee' => $intention->date_programmee?->toDateString(),
                'horaire_programme' => $this->horaireLabel($intention->horaireProgramme),
                'motif_refus' => $intention->motif_refus,
                'traitee_par' => $intention->traiteePar?->name,
                'created_at' => $intention->created_at?->toIso8601String(),
                'paiement' => [
                    'montant' => $intention->montant,
                    'statut' => $intention->paiement_statut,
                    'statut_label' => IntentionMesse::PAIEMENT_STATUTS[$intention->paiement_statut] ?? $intention->paiement_statut,
                    'a_preuve' => $intention->preuve_chemin !== null,
                    'reference' => $intention->reference_paiement,
                    'numero_payeur' => $intention->numero_payeur,
                    'sms' => $intention->sms_paiement,
                    'verification_sms' => $intention->sms_paiement !== null
                        ? SmsMobileMoney::verifier(
                            $intention->sms_paiement,
                            (int) $intention->montant,
                            MoyenPaiement::forParoisse($intention->paroisse_id)->get(['id', 'paroisse_id', 'numero', 'titulaire']),
                            $intention->reference_paiement,
                            $intention->preuve_envoyee_le ?? $intention->created_at ?? now(),
                        )
                        : null,
                    'preuve_envoyee_le' => $intention->preuve_envoyee_le?->toIso8601String(),
                    'verifie_le' => $intention->paiement_verifie_le?->toIso8601String(),
                    'motif_refus' => $intention->paiement_motif_refus,
                ],
            ],
            'transitions' => collect($intention->transitionsDisponibles())
                ->map(fn (string $statut): array => [
                    'value' => $statut,
                    'label' => IntentionMesse::STATUTS[$statut] ?? $statut,
                ])
                ->values()
                ->all(),
            'horaires' => HoraireOption::pourParoisse($intention->paroisse_id),
            'aujourdhui' => Carbon::today('Africa/Porto-Novo')->toDateString(),
            'whatsapp_url' => $this->whatsappUrl($intention),
        ]);
    }

    public function updateStatut(TransitionIntentionRequest $request, IntentionMesse $intention): RedirectResponse
    {
        Gate::authorize('update', $intention);

        $data = $request->validated();
        $statut = $data['statut'];

        // Une demande avec offrande n'avance qu'une fois le paiement vérifié par la paroisse.
        if (in_array($statut, ['confirmee', 'programmee'], true)
            && ! in_array($intention->paiement_statut, ['non_requis', 'valide'], true)) {
            throw ValidationException::withMessages([
                'statut' => 'Validez d’abord le paiement de l’offrande avant de confirmer ou programmer cette demande.',
            ]);
        }

        $attributs = [
            'statut' => $statut,
            'traitee_par' => $request->user()?->id,
        ];

        if ($statut === 'programmee') {
            $attributs['date_programmee'] = $data['date_programmee'];
            $attributs['horaire_programme_id'] = $data['horaire_programme_id'];
            $attributs['motif_refus'] = null;
        }

        if ($statut === 'refusee') {
            $attributs['motif_refus'] = $data['motif_refus'];
        }

        if (in_array($statut, ['confirmee', 'celebree', 'annulee'], true)) {
            $attributs['motif_refus'] = null;
        }

        $intention->update($attributs);

        return back()->with('success', 'Statut de la demande mis à jour.');
    }

    /**
     * Valide le paiement (preuve reçue, ou offrande remise autrement) ou refuse la preuve.
     */
    public function decisionPaiement(Request $request, IntentionMesse $intention): RedirectResponse
    {
        Gate::authorize('update', $intention);

        $donnees = $request->validate([
            'decision' => ['required', Rule::in(['valider', 'refuser'])],
            'motif_refus' => ['nullable', 'required_if:decision,refuser', 'string', 'max:200'],
            'releve_verifie' => $request->input('decision') === 'valider' && $intention->paiement_statut === 'preuve_envoyee'
                ? ['required', 'accepted']
                : ['nullable'],
        ], [
            'motif_refus.required_if' => 'Indiquez pourquoi la preuve est refusée.',
            'releve_verifie.required' => 'Confirmez que vous avez retrouvé cette transaction sur le relevé de la paroisse.',
            'releve_verifie.accepted' => 'Confirmez que vous avez retrouvé cette transaction sur le relevé de la paroisse.',
        ]);

        if ($intention->paiement_statut === 'non_requis') {
            return back()->withErrors(['decision' => "Aucune offrande n'est demandée pour cette demande."]);
        }

        if ($donnees['decision'] === 'refuser' && $intention->paiement_statut !== 'preuve_envoyee') {
            return back()->withErrors(['decision' => "Il n'y a aucune preuve à refuser."]);
        }

        $valider = $donnees['decision'] === 'valider';

        $intention->update([
            'paiement_statut' => $valider ? 'valide' : 'refuse',
            'paiement_motif_refus' => $valider ? null : $donnees['motif_refus'],
            'paiement_verifie_le' => now(),
            'paiement_verifie_par' => $request->user()->id,
        ]);

        return back()->with('success', $valider ? 'Paiement validé.' : 'Preuve refusée : le demandeur peut en envoyer une autre.');
    }

    public function preuve(IntentionMesse $intention): HttpResponse
    {
        Gate::authorize('view', $intention);

        $preuve = PreuvePaiement::lire($intention->preuve_chemin);
        abort_if($preuve === null, 404);

        return response($preuve['contenu'], 200, [
            'Content-Type' => $preuve['mime'],
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function feuille(Request $request): Response
    {
        Gate::authorize('viewAny', IntentionMesse::class);

        $date = $request->string('date')->toString();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $date = Carbon::today('Africa/Porto-Novo')->toDateString();
        }

        $intentions = IntentionMesse::query()
            ->where('statut', 'programmee')
            ->whereDate('date_programmee', $date)
            ->with('horaireProgramme')
            ->orderBy('created_at')
            ->get();

        $groupes = $intentions
            ->groupBy(fn (IntentionMesse $intention): string => (string) ($intention->horaire_programme_id ?? 'sans'))
            ->sortBy(fn ($groupe): string => $groupe->first()->horaireProgramme?->heure?->format('H:i') ?? '99:99')
            ->map(function ($groupe): array {
                $horaire = $groupe->first()->horaireProgramme;

                return [
                    'horaire' => $this->horaireLabel($horaire) ?? 'Messe non précisée',
                    'heure' => $horaire?->heure?->format('H:i'),
                    'lieu' => $horaire?->lieu,
                    'intentions' => $groupe->map(fn (IntentionMesse $intention): array => [
                        'id' => $intention->id,
                        'code_suivi' => $intention->code_suivi,
                        'nom_demandeur' => $intention->nom_demandeur,
                        'type_label' => $intention->typeLabel(),
                        'intention' => $intention->intention,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Admin/Intentions/Feuille', [
            'date' => $date,
            'groupes' => $groupes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resume(IntentionMesse $intention): array
    {
        return [
            'id' => $intention->id,
            'code_suivi' => $intention->code_suivi,
            'nom_demandeur' => $intention->nom_demandeur,
            'telephone' => $intention->telephone,
            'type_label' => $intention->typeLabel(),
            'date_souhaitee' => $intention->date_souhaitee?->toDateString(),
            'statut' => $intention->statut,
            'statut_label' => IntentionMesse::STATUTS[$intention->statut] ?? $intention->statut,
            'montant' => $intention->montant,
            'paiement_statut' => $intention->paiement_statut,
            'paiement_label' => IntentionMesse::PAIEMENT_STATUTS[$intention->paiement_statut] ?? $intention->paiement_statut,
            'date_programmee' => $intention->date_programmee?->toDateString(),
            'horaire_programme' => $this->horaireLabel($intention->horaireProgramme),
            'created_at' => $intention->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function statuts(): array
    {
        return collect(IntentionMesse::STATUTS)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    private function horaireLabel(?Horaire $horaire): ?string
    {
        if ($horaire === null) {
            return null;
        }

        $jour = Horaire::JOURS[$horaire->jour_semaine] ?? '';
        $heure = $horaire->heure?->format('H:i') ?? '';
        $lieu = $horaire->lieu !== null && $horaire->lieu !== '' ? ' — '.$horaire->lieu : '';

        return trim($jour.' — '.$heure.$lieu);
    }

    private function whatsappUrl(IntentionMesse $intention): ?string
    {
        if ($intention->telephone === null || $intention->telephone === '') {
            return null;
        }

        $numero = preg_replace('/\D+/', '', $intention->telephone);

        if ($numero === null || $numero === '') {
            return null;
        }

        $message = sprintf(
            'Bonjour %s, je vous contacte au sujet de votre demande de messe %s déposée auprès de la paroisse %s.',
            $intention->nom_demandeur,
            $intention->code_suivi,
            $intention->paroisse?->nom ?? ''
        );

        return 'https://wa.me/'.$numero.'?text='.rawurlencode($message);
    }
}
