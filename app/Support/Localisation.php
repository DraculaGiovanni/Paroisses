<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Transforme « 9C8H+G7J, Rue 203, Cotonou » en coordonnées, adresse et ville.
 */
final class Localisation
{
    /** Centres des villes du Bénin, points de référence des codes courts. */
    private const VILLES = [
        'cotonou' => [6.3703, 2.3912],
        'porto-novo' => [6.4969, 2.6289],
        'abomey-calavi' => [6.4485, 2.3556],
        'seme-kpodji' => [6.3833, 2.6167],
        'ouidah' => [6.3630, 2.0850],
        'allada' => [6.6650, 2.1514],
        'bohicon' => [7.1782, 2.0667],
        'abomey' => [7.1829, 1.9912],
        'lokossa' => [6.6386, 1.7162],
        'come' => [6.4000, 1.8833],
        'grand-popo' => [6.2833, 1.8167],
        'pobe' => [6.9833, 2.6667],
        'ketou' => [7.3583, 2.6000],
        'dassa-zoume' => [7.7500, 2.1833],
        'savalou' => [7.9283, 1.9758],
        'save' => [8.0333, 2.4833],
        'parakou' => [9.3372, 2.6303],
        'djougou' => [9.7085, 1.6660],
        'natitingou' => [10.3042, 1.3796],
        'kandi' => [11.1342, 2.9386],
    ];

    /**
     * @return array{latitude: float, longitude: float, ville: ?string, adresse: ?string}
     *
     * @throws InvalidArgumentException
     */
    public static function analyser(string $texte): array
    {
        $texte = trim($texte);

        if (! preg_match('/^([23456789CFGHJMPQRVWX]{2,8}\+[23456789CFGHJMPQRVWX]{0,5})(?:\s*,\s*|\s+|$)(.*)$/i', $texte, $morceaux)) {
            throw new InvalidArgumentException('Format attendu : « 9C8H+G7J, Rue 203, Cotonou » (Plus Code, adresse, ville).');
        }

        $code = strtoupper($morceaux[1]);

        if (! PlusCode::estValide($code)) {
            throw new InvalidArgumentException('Ce Plus Code n’est pas valide.');
        }

        $parties = array_values(array_filter(
            array_map('trim', explode(',', $morceaux[2])),
            fn (string $partie): bool => $partie !== '',
        ));

        if (count($parties) > 1 && in_array(Str::slug(end($parties)), ['benin', 'republique-du-benin'], true)) {
            array_pop($parties);
        }

        $ville = $parties === [] ? null : array_pop($parties);
        $adresse = $parties === [] ? null : implode(', ', $parties);

        if (PlusCode::estComplet($code)) {
            $coordonnees = PlusCode::decoder($code);
        } else {
            $reference = self::referenceDe($ville);
            $coordonnees = PlusCode::decoderProche($code, $reference[0], $reference[1]);
        }

        return $coordonnees + ['ville' => $ville, 'adresse' => $adresse];
    }

    /**
     * @return array{0: float, 1: float}
     *
     * @throws InvalidArgumentException
     */
    private static function referenceDe(?string $ville): array
    {
        if ($ville === null) {
            throw new InvalidArgumentException('Ajoutez la ville après le code (ex. « 9C8H+G7J, Rue 203, Cotonou »), ou saisissez le Plus Code complet.');
        }

        $cle = Str::slug($ville);

        if (isset(self::VILLES[$cle])) {
            return self::VILLES[$cle];
        }

        try {
            $reponse = Http::timeout(5)
                ->withHeaders(['User-Agent' => 'paroisses-app'])
                ->get('https://nominatim.openstreetmap.org/search', ['q' => $ville.', Bénin', 'format' => 'json', 'limit' => 1]);
            $resultat = $reponse->json(0);

            if ($reponse->successful() && isset($resultat['lat'], $resultat['lon'])) {
                return [(float) $resultat['lat'], (float) $resultat['lon']];
            }
        } catch (Throwable) {
            // Repli : message ci-dessous.
        }

        throw new InvalidArgumentException("Ville « {$ville} » introuvable : saisissez le Plus Code complet (avec le préfixe, ex. 6FRG9C8H+G7J).");
    }
}
