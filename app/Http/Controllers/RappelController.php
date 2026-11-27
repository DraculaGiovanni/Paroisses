<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Services\RappelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Rappels de l'utilisateur connecté, consommés par le minuteur côté navigateur.
 */
class RappelController extends Controller
{
    public function index(Request $request, RappelService $service): JsonResponse
    {
        $maintenant = $service->maintenant();

        $rappels = Reminder::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('acquitte_le')
            ->whereBetween('declenche_le', [$maintenant->copy()->subHours(2), $maintenant->copy()->addHours(24)])
            ->with('tache')
            ->orderBy('declenche_le')
            ->limit(50)
            ->get()
            ->map(function (Reminder $reminder) use ($service): array {
                [$titre, $message] = $service->textes($reminder);

                return [
                    'id' => $reminder->id,
                    'type' => $reminder->type,
                    'titre' => $titre,
                    'message' => $message,
                    'declenche_le' => $reminder->declenche_le->toIso8601String(),
                    'url' => route('agenda.index', ['date' => $reminder->evenement_le->toDateString(), 'vue' => 'jour']),
                ];
            })
            ->values();

        return response()->json(['maintenant' => $maintenant->toIso8601String(), 'rappels' => $rappels])
            ->header('Cache-Control', 'no-store');
    }

    public function reporter(Reminder $reminder, RappelService $service): JsonResponse
    {
        Gate::authorize('update', $reminder);

        $nouveau = $service->reporter($reminder);

        return response()->json(['declenche_le' => $nouveau->declenche_le->toIso8601String()]);
    }

    public function terminer(Reminder $reminder, RappelService $service): JsonResponse
    {
        Gate::authorize('update', $reminder);

        $tache = $reminder->tache;

        if ($tache !== null) {
            $date = $reminder->evenement_le->toDateString();
            $tache->definirFaite($date, true);
            $tache->rappels()->whereNull('acquitte_le')->whereDate('evenement_le', $date)
                ->update(['acquitte_le' => $service->maintenant()]);
            $service->synchroniserTache($tache);
        }

        $reminder->forceFill(['acquitte_le' => $reminder->acquitte_le ?? $service->maintenant()])->save();

        return response()->json(['ok' => true]);
    }
}
