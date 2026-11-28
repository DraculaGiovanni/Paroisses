<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Paroisse;
use App\Support\Distance;
use App\Support\ProchainesMesses;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class CarteController extends Controller
{
    public function index(Request $request): Response
    {
        $latitude = $request->query('lat');
        $longitude = $request->query('lng');
        $centre = null;

        if (is_numeric($latitude) && is_numeric($longitude)) {
            $lat = (float) $latitude;
            $lng = (float) $longitude;

            if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                $centre = ['lat' => $lat, 'lng' => $lng];
            }
        }

        $ville = $request->string('ville')->toString();
        $maintenant = Carbon::now('Africa/Porto-Novo');

        $paroisses = Paroisse::query()
            ->publiques()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($ville !== '', fn ($query) => $query->where('ville', $ville))
            ->orderBy('nom')
            ->limit(30)
            ->get(['id', 'nom', 'slug', 'diocese', 'ville', 'adresse', 'latitude', 'longitude', 'couleur_principale'])
            ->map(function (Paroisse $paroisse) use ($centre, $maintenant): array {
                return [
                    'nom' => $paroisse->nom,
                    'slug' => $paroisse->slug,
                    'diocese' => $paroisse->diocese,
                    'ville' => $paroisse->ville,
                    'adresse' => $paroisse->adresse,
                    'latitude' => $paroisse->latitude,
                    'longitude' => $paroisse->longitude,
                    'couleur_principale' => $paroisse->couleur_principale,
                    'distance_km' => $centre === null
                        ? null
                        : round(Distance::km(
                            $centre['lat'],
                            $centre['lng'],
                            (float) $paroisse->latitude,
                            (float) $paroisse->longitude
                        ), 1),
                    'prochaines_messes' => ProchainesMesses::pourParoisse($paroisse->id, $maintenant),
                ];
            })
            ->all();

        if ($centre !== null) {
            usort($paroisses, static fn (array $a, array $b): int => ($a['distance_km'] ?? PHP_FLOAT_MAX) <=> ($b['distance_km'] ?? PHP_FLOAT_MAX));
        }

        $annuaire = Paroisse::query()
            ->publiques()
            ->orderBy('nom')
            ->get(['nom', 'slug', 'diocese', 'ville', 'couleur_principale'])
            ->all();

        $villes = Paroisse::query()
            ->publiques()
            ->whereNotNull('ville')
            ->distinct()
            ->orderBy('ville')
            ->pluck('ville')
            ->all();

        return Inertia::render('Public/Carte', [
            'paroisses' => $paroisses,
            'villes' => $villes,
            'centre' => $centre,
            'ville' => $ville !== '' ? $ville : null,
            'annuaire' => $annuaire,
        ]);
    }
}
