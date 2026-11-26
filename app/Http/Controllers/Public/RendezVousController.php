<?php

namespace App\Http\Controllers\Public;

use App\Events\RendezVousCree;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreRendezVousRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Jobs\SendNotificationPush;
use App\Models\Creneau;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Support\CreneauOccurrences;
use App\Support\CureContact;
use App\Support\PublicFormToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RendezVousController extends Controller
{
    public function show(Request $request, Paroisse $paroisse): Response
    {
        $occurrences = CreneauOccurrences::pourParoisse(
            $paroisse->id,
            Carbon::today('Africa/Porto-Novo'),
            Carbon::today('Africa/Porto-Novo')->addDays(14)
        );

        $mesDemandes = RendezVous::forParoisse($paroisse->id)
            ->where('user_id', $request->user()->id)
            ->with('creneau:id,jour_semaine,date,heure_debut')
            ->orderByDesc('date_rdv')
            ->limit(30)
            ->get()
            ->map(fn (RendezVous $rendezVous): array => [
                'id' => $rendezVous->id,
                'date' => $rendezVous->date_rdv->toDateString(),
                'heure' => $rendezVous->heure_debut,
                'statut' => $rendezVous->statut,
                'statut_label' => RendezVous::STATUTS[$rendezVous->statut] ?? $rendezVous->statut,
            ])
            ->all();

        return Inertia::render('Public/RendezVous/Index', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'occurrences' => $occurrences,
            'mes_demandes' => $mesDemandes,
            'form_token' => PublicFormToken::issue(),
            'cure_whatsapp_url' => CureContact::whatsappUrl($paroisse->id),
        ]);
    }

    public function store(StoreRendezVousRequest $request, Paroisse $paroisse): RedirectResponse
    {
        $creneau = Creneau::forParoisse($paroisse->id)->findOrFail($request->validated('creneau_id'));
        $date = Carbon::parse($request->validated('date_rdv'), 'Africa/Porto-Novo')->toDateString();

        if (! CreneauOccurrences::estDisponible($creneau, $date)) {
            throw ValidationException::withMessages([
                'creneau_id' => 'Ce créneau n’est plus disponible à cette date.',
            ]);
        }

        if ($request->user()->isFidele() && $request->user()->paroisse_suivie_id === null) {
            $request->user()->forceFill(['paroisse_suivie_id' => $paroisse->id])->save();
        }

        // Le fidèle n'a pas de paroisse : on contourne l'événement de création
        // du trait BelongsToParoisse en fournissant explicitement le tenant.
        $rendezVous = RendezVous::withoutEvents(fn () => RendezVous::create([
            'paroisse_id' => $paroisse->id,
            'creneau_id' => $creneau->id,
            'user_id' => $request->user()->id,
            'date_rdv' => $date,
            'heure_debut' => $creneau->heure_debut,
            'heure_fin' => $creneau->heure_fin,
            'motif' => $request->validated('motif'),
            'statut' => 'en_attente',
        ]));

        RendezVousCree::dispatch($rendezVous);
        SendNotificationPush::dispatch(
            $paroisse->id,
            'Nouvelle demande de rendez-vous',
            'Un fidèle a envoyé une demande de rencontre.',
            route('admin.rendezvous.index'),
            'rendezvous-demande-'.$rendezVous->id
        );

        return back()->with('success', 'Votre demande a été envoyée au curé.');
    }
}
