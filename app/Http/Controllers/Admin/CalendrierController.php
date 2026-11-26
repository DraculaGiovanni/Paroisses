<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\HoraireResource;
use App\Models\CouleurExceptionnelle;
use App\Models\Horaire;
use App\Services\LiturgicalDayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CalendrierController extends Controller
{
    /**
     * Vue lecture du calendrier pour l'équipe : mêmes données que la page
     * publique, limitées à la paroisse de l'utilisateur.
     */
    public function index(Request $request, LiturgicalDayService $liturgy): Response
    {
        $user = $request->user();
        abort_unless($user->paroisse_id !== null, 403);

        $horaires = Horaire::forParoisse($user->paroisse_id)
            ->actifs()
            ->orderBy('jour_semaine')
            ->orderBy('heure')
            ->get();

        return Inertia::render('Admin/Calendrier/Index', [
            'calendrier' => $liturgy->calendarProps($user->paroisse_id, $request->query('mois')),
            'horaires' => array_values(HoraireResource::collection($horaires)->resolve($request)),
            'peutGererExceptions' => Gate::allows('create', CouleurExceptionnelle::class),
            'paroisseSlug' => $user->paroisse?->slug,
        ]);
    }
}
