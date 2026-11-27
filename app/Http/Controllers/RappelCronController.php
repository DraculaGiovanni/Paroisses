<?php

namespace App\Http\Controllers;

use App\Services\RappelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Point d'entrée appelé chaque minute par un service cron externe
 * (l'hébergement mutualisé n'offre ni cron ni worker).
 */
class RappelCronController extends Controller
{
    public function __invoke(Request $request, RappelService $service): JsonResponse
    {
        $attendu = (string) config('reminders.cron_token');
        $fourni = (string) ($request->bearerToken() ?? $request->header('X-Cron-Token') ?? $request->query('token', ''));

        if ($attendu === '' || ! hash_equals(hash('sha256', $attendu), hash('sha256', $fourni))) {
            abort(403, 'Jeton invalide.');
        }

        return response()->json($service->envoyerRappelsDus())->header('Cache-Control', 'no-store');
    }
}
