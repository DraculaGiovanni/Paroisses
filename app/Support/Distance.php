<?php

namespace App\Support;

class Distance
{
    /**
     * Distance à vol d'oiseau en kilomètres (formule haversine).
     */
    public static function km(float $latitude1, float $longitude1, float $latitude2, float $longitude2): float
    {
        $rayon = 6371.0;
        $lat1 = deg2rad($latitude1);
        $lat2 = deg2rad($latitude2);
        $deltaLat = deg2rad($latitude2 - $latitude1);
        $deltaLon = deg2rad($longitude2 - $longitude1);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;

        return $rayon * 2 * asin(min(1.0, sqrt($a)));
    }
}
