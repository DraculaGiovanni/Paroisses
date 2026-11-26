<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\HoraireResource;
use App\Http\Resources\PublicParoisseResource;
use App\Models\Horaire;
use App\Models\Paroisse;
use App\Services\LiturgicalDayService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendrierController extends Controller
{
    public function show(Request $request, Paroisse $paroisse, LiturgicalDayService $liturgy): Response
    {
        $horaires = Horaire::forParoisse($paroisse->id)
            ->actifs()
            ->orderBy('jour_semaine')
            ->orderBy('heure')
            ->get();

        return Inertia::render('Public/Calendrier', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'calendrier' => $liturgy->calendarProps($paroisse->id, $request->query('mois')),
            'horaires' => array_values(HoraireResource::collection($horaires)->resolve($request)),
        ]);
    }
}
