<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Policies\FinancesPolicy;
use App\Services\FinancesParoisseService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord financier de la paroisse (lecture seule, montants confirmés uniquement).
 */
class FinancesController extends Controller
{
    public function index(Request $request, FinancesParoisseService $service): Response
    {
        abort_unless((new FinancesPolicy)->voir($request->user()), 403);

        $nombreDeMois = in_array($request->integer('mois'), [6, 12, 24], true) ? $request->integer('mois') : 12;

        return Inertia::render('Admin/Finances/Index', [
            'finances' => $service->pour($request->user()->paroisse_id, $nombreDeMois),
            'periode' => $nombreDeMois,
            'sources' => FinancesParoisseService::SOURCES,
        ]);
    }
}
