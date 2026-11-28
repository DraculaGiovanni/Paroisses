<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Services\StatistiquesPlateformeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord de la plateforme pour le super admin : utilisation uniquement, aucune finance.
 */
class StatistiquesController extends Controller
{
    public function index(Request $request, StatistiquesPlateformeService $service): Response
    {
        return Inertia::render('Super/Statistiques', [
            'stats' => $service->pour($request->integer('periode', 30), $request->boolean('rafraichir')),
        ]);
    }
}
