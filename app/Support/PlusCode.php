<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Décodage des Plus Codes (Open Location Code), ex. « 9C8H+G7J ».
 * Un code court (sans préfixe) se résout à partir d'un point de référence,
 * typiquement le centre de la ville.
 */
final class PlusCode
{
    private const ALPHABET = '23456789CFGHJMPQRVWX';

    private const SEPARATEUR_POSITION = 8;

    private const LONGUEUR_PAIRES = 10;

    private const LIGNES_GRILLE = 5;

    private const COLONNES_GRILLE = 4;

    private const MOTIF = '/^[23456789CFGHJMPQRVWX]{2,8}\+[23456789CFGHJMPQRVWX]{0,5}$/';

    public static function estValide(string $code): bool
    {
        return preg_match(self::MOTIF, strtoupper(trim($code))) === 1;
    }

    public static function estComplet(string $code): bool
    {
        return strpos(strtoupper(trim($code)), '+') === self::SEPARATEUR_POSITION;
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    public static function decoder(string $code): array
    {
        $code = strtoupper(trim($code));

        if (! self::estValide($code) || ! self::estComplet($code)) {
            throw new InvalidArgumentException('Plus Code complet invalide.');
        }

        $chiffres = str_replace('+', '', $code);
        $latitude = -90.0;
        $longitude = -180.0;
        $resolution = 20.0;
        $tailleLatitude = $resolution;
        $tailleLongitude = $resolution;
        $paires = min(strlen($chiffres), self::LONGUEUR_PAIRES);

        for ($i = 0; $i < $paires; $i += 2) {
            $latitude += strpos(self::ALPHABET, $chiffres[$i]) * $resolution;
            $longitude += strpos(self::ALPHABET, $chiffres[$i + 1] ?? self::ALPHABET[0]) * $resolution;
            $tailleLatitude = $tailleLongitude = $resolution;
            $resolution /= 20;
        }

        for ($i = self::LONGUEUR_PAIRES; $i < strlen($chiffres); $i++) {
            $indice = strpos(self::ALPHABET, $chiffres[$i]);
            $tailleLatitude /= self::LIGNES_GRILLE;
            $tailleLongitude /= self::COLONNES_GRILLE;
            $latitude += intdiv($indice, self::COLONNES_GRILLE) * $tailleLatitude;
            $longitude += ($indice % self::COLONNES_GRILLE) * $tailleLongitude;
        }

        return [
            'latitude' => round($latitude + $tailleLatitude / 2, 7),
            'longitude' => round($longitude + $tailleLongitude / 2, 7),
        ];
    }

    /**
     * Résout un code court à partir d'un point de référence proche.
     *
     * @return array{latitude: float, longitude: float}
     */
    public static function decoderProche(string $code, float $latitudeReference, float $longitudeReference): array
    {
        $code = strtoupper(trim($code));

        if (! self::estValide($code)) {
            throw new InvalidArgumentException('Plus Code invalide.');
        }

        if (self::estComplet($code)) {
            return self::decoder($code);
        }

        $chiffresManquants = self::SEPARATEUR_POSITION - strpos($code, '+');
        $resolution = 20 ** (2 - $chiffresManquants / 2);
        $demi = $resolution / 2;

        $latitudeReference = min(89.999999, max(-90.0, $latitudeReference));
        $complet = self::prefixe($latitudeReference, $longitudeReference, $chiffresManquants).$code;
        $centre = self::decoder($complet);

        if ($latitudeReference + $demi < $centre['latitude'] && $centre['latitude'] - $resolution >= -90) {
            $centre['latitude'] -= $resolution;
        } elseif ($latitudeReference - $demi > $centre['latitude'] && $centre['latitude'] + $resolution <= 90) {
            $centre['latitude'] += $resolution;
        }

        if ($longitudeReference + $demi < $centre['longitude']) {
            $centre['longitude'] -= $resolution;
        } elseif ($longitudeReference - $demi > $centre['longitude']) {
            $centre['longitude'] += $resolution;
        }

        return ['latitude' => round($centre['latitude'], 7), 'longitude' => round($centre['longitude'], 7)];
    }

    private static function prefixe(float $latitude, float $longitude, int $longueur): string
    {
        $latitude += 90;
        $longitude = fmod($longitude + 180 + 360, 360);
        $resolution = 20.0;
        $prefixe = '';

        for ($i = 0; $i < $longueur; $i += 2) {
            $chiffreLatitude = (int) floor($latitude / $resolution);
            $chiffreLongitude = (int) floor($longitude / $resolution);
            $latitude -= $chiffreLatitude * $resolution;
            $longitude -= $chiffreLongitude * $resolution;
            $prefixe .= self::ALPHABET[min(19, $chiffreLatitude)].self::ALPHABET[min(19, $chiffreLongitude)];
            $resolution /= 20;
        }

        return $prefixe;
    }
}
