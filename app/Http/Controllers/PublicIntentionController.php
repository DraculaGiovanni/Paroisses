<?php

namespace App\Http\Controllers;

use App\Events\IntentionMesseCree;
use App\Http\Requests\Public\EnvoyerPreuveIntentionRequest;
use App\Http\Requests\Public\StoreIntentionRequest;
use App\Http\Requests\Public\SuivreIntentionRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Jobs\SendNotificationPush;
use App\Models\IntentionMesse;
use App\Models\MoyenPaiement;
use App\Models\Paroisse;
use App\Models\TarifIntention;
use App\Models\TypeMesse;
use App\Support\HoraireOption;
use App\Support\IntentionCode;
use App\Support\PreuvePaiement;
use App\Support\PublicFormToken;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class PublicIntentionController extends Controller
{
    public function create(Paroisse $paroisse): Response
    {
        return Inertia::render('Public/Intentions/Nouvelle', [
            'paroisse' => $this->paroisseData($paroisse),
            'types' => IntentionMesse::TYPES + TypeMesse::optionsPourParoisse($paroisse->id),
            'horaires' => HoraireOption::pourParoisse($paroisse->id),
            'tarifs' => TarifIntention::parTypePourParoisse($paroisse->id),
            'moyens_paiement' => MoyenPaiement::publicsPourParoisse($paroisse->id),
            'date_min' => Carbon::today('Africa/Porto-Novo')->toDateString(),
            'form_token' => PublicFormToken::issue(),
        ]);
    }

    public function store(StoreIntentionRequest $request, Paroisse $paroisse): RedirectResponse
    {
        $data = $request->validated();

        $code = IntentionCode::generateUnique(
            fn (string $candidate): bool => IntentionMesse::withoutGlobalScopes()
                ->where('code_suivi', $candidate)
                ->exists()
        );

        $montant = TarifIntention::parTypePourParoisse($paroisse->id)[$data['type']] ?? null;
        $preuve = $montant !== null && $request->hasFile('preuve') ? $request->file('preuve') : null;
        $cheminPreuve = $preuve !== null ? PreuvePaiement::enregistrer($preuve, $paroisse->id, 'intentions') : null;

        try {
            // Le fidèle connecté n'a pas de paroisse : on fournit le tenant
            // explicitement en contournant l'événement de création du trait.
            $intention = IntentionMesse::withoutEvents(fn () => IntentionMesse::create([
                'paroisse_id' => $paroisse->id,
                'code_suivi' => $code,
                'nom_demandeur' => $data['nom_demandeur'],
                'telephone' => $data['telephone'] ?? null,
                'type' => $data['type'],
                'intention' => $data['intention'],
                'montant' => $montant,
                'paiement_statut' => $cheminPreuve !== null ? 'preuve_envoyee' : ($montant !== null ? 'en_attente' : 'non_requis'),
                'preuve_chemin' => $cheminPreuve,
                'preuve_envoyee_le' => $cheminPreuve !== null ? now() : null,
                'reference_paiement' => $cheminPreuve !== null ? PreuvePaiement::normaliserReference((string) $data['reference_paiement']) : null,
                'numero_payeur' => $cheminPreuve !== null ? ($data['numero_payeur'] ?? null) : null,
                'sms_paiement' => $cheminPreuve !== null ? ($data['sms_paiement'] ?? null) : null,
                'preuve_hash' => $preuve !== null ? PreuvePaiement::empreinte($preuve) : null,
                'date_souhaitee' => $data['date_souhaitee'] ?? null,
                'horaire_id' => $data['horaire_id'] ?? null,
                'statut' => 'recue',
            ]));

            IntentionMesseCree::dispatch($intention);
            SendNotificationPush::dispatch(
                $paroisse->id,
                'Nouvelle intention de messe',
                'Une demande vient d’être envoyée.',
                route('admin.intentions.show', $intention),
                'intention-'.$intention->id
            );
        } catch (QueryException $exception) {
            Log::error('Échec de l\'enregistrement d\'une intention de messe.', [
                'sql_state' => $exception->getCode(),
            ]);

            return back()
                ->withErrors(['intention' => 'La demande n\'a pas pu être enregistrée. Veuillez réessayer.'])
                ->withInput();
        }

        return redirect()
            ->route('paroisse.intentions.confirmation', $paroisse)
            ->with('success', 'Votre demande a bien été envoyée.')
            ->with('intention_code_suivi', $code);
    }

    public function confirmation(Request $request, Paroisse $paroisse): Response|RedirectResponse
    {
        $code = $request->session()->pull('intention_code_suivi');

        if (! is_string($code) || $code === '') {
            return redirect()->route('paroisse.intentions.nouvelle', $paroisse);
        }

        $intention = IntentionMesse::forParoisse($paroisse->id)->where('code_suivi', $code)->first();

        return Inertia::render('Public/Intentions/Confirmation', [
            'paroisse' => $this->paroisseData($paroisse),
            'code' => $code,
            'paiement' => $intention ? $this->paiementData($intention, $paroisse) : null,
        ]);
    }

    public function suiviForm(Paroisse $paroisse): Response
    {
        return Inertia::render('Public/Intentions/Suivi', [
            'paroisse' => $this->paroisseData($paroisse),
            'form_token' => PublicFormToken::issue(),
            'resultat' => null,
            'message' => null,
        ]);
    }

    public function suivi(SuivreIntentionRequest $request, Paroisse $paroisse): Response
    {
        $code = IntentionCode::normalize((string) $request->validated('code_suivi'));

        $intention = IntentionMesse::forParoisse($paroisse->id)
            ->with('horaireProgramme')
            ->where('code_suivi', $code)
            ->first();

        $resultat = null;

        if ($intention !== null) {
            $resultat = [
                'statut' => $intention->statut,
                'date_programmee' => $intention->date_programmee?->toDateString(),
                'heure_programmee' => $intention->horaireProgramme?->heure?->format('H:i'),
                'motif_refus' => $intention->motif_refus,
                'code_suivi' => $intention->code_suivi,
                'paiement' => $this->paiementData($intention, $paroisse),
            ];
        }

        return Inertia::render('Public/Intentions/Suivi', [
            'paroisse' => $this->paroisseData($paroisse),
            'form_token' => PublicFormToken::issue(),
            'resultat' => $resultat,
            'message' => $resultat === null
                ? 'Aucune demande ne correspond à ce code pour cette paroisse.'
                : null,
        ]);
    }

    /**
     * Reçoit la capture d'écran du paiement Mobile Money ou bancaire.
     */
    public function preuve(EnvoyerPreuveIntentionRequest $request, Paroisse $paroisse): RedirectResponse
    {
        $code = IntentionCode::normalize((string) $request->validated('code_suivi'));

        $intention = IntentionMesse::forParoisse($paroisse->id)->where('code_suivi', $code)->first();

        if ($intention === null || ! in_array($intention->paiement_statut, ['en_attente', 'refuse'], true)) {
            return redirect()
                ->route('paroisse.intentions.suivi', $paroisse)
                ->withErrors(['preuve' => "Aucun paiement n'est attendu pour cette demande."]);
        }

        $ancienne = $intention->preuve_chemin;
        $fichier = $request->file('preuve');
        $chemin = PreuvePaiement::enregistrer($fichier, $paroisse->id, 'intentions');

        $intention->update([
            'preuve_chemin' => $chemin,
            'reference_paiement' => PreuvePaiement::normaliserReference((string) $request->validated('reference_paiement')),
            'numero_payeur' => $request->validated('numero_payeur'),
            'sms_paiement' => $request->validated('sms_paiement'),
            'preuve_hash' => PreuvePaiement::empreinte($fichier),
            'preuve_envoyee_le' => now(),
            'paiement_statut' => 'preuve_envoyee',
            'paiement_motif_refus' => null,
        ]);
        PreuvePaiement::supprimer($ancienne);

        SendNotificationPush::dispatch(
            $paroisse->id,
            'Preuve de paiement reçue',
            'Une demande de messe a une capture de paiement à vérifier.',
            route('admin.intentions.show', $intention),
            'preuve-'.$intention->id
        );

        return redirect()
            ->route('paroisse.intentions.confirmation', $paroisse)
            ->with('success', 'Preuve de paiement envoyée : la paroisse va la vérifier.')
            ->with('intention_code_suivi', $intention->code_suivi);
    }

    /**
     * Informations de paiement montrées au demandeur (jamais le chemin du fichier).
     *
     * @return array<string, mixed>|null
     */
    private function paiementData(IntentionMesse $intention, Paroisse $paroisse): ?array
    {
        if ($intention->paiement_statut === 'non_requis' || $intention->montant === null) {
            return null;
        }

        return [
            'montant' => $intention->montant,
            'statut' => $intention->paiement_statut,
            'statut_label' => IntentionMesse::PAIEMENT_STATUTS[$intention->paiement_statut] ?? $intention->paiement_statut,
            'motif_refus' => $intention->paiement_motif_refus,
            'peut_envoyer' => in_array($intention->paiement_statut, ['en_attente', 'refuse'], true),
            'moyens' => MoyenPaiement::publicsPourParoisse($paroisse->id),
            'form_token' => PublicFormToken::issue(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paroisseData(Paroisse $paroisse): array
    {
        return PublicParoisseResource::make($paroisse)->resolve(request());
    }
}
