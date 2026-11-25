<?php

namespace App\Support;

/**
 * Source unique de vérité des couleurs d'accent proposées dans l'interface.
 *
 * Chaque valeur est validée WCAG AA (ratio >= 4.5 avec du texte blanc).
 * La même liste est partagée avec le frontend via Inertia.
 */
class AccentColors
{
    public const ERREUR_CONTRASTE = 'La couleur choisie est trop claire. Veuillez choisir une couleur plus foncée pour assurer la lisibilité du texte blanc.';

    /** @return array<int, array{value: string, label: string}> */
    public static function all(): array
    {
        return [
            ['value' => '#1E40AF', 'label' => 'Bleu Royal'],
            ['value' => '#7C3AED', 'label' => 'Violet'],
            ['value' => '#DB2777', 'label' => 'Rose Foncé'],
            ['value' => '#DC2626', 'label' => 'Rouge'],
            ['value' => '#C2410C', 'label' => 'Orange Foncé'],
            ['value' => '#A16207', 'label' => 'Or Foncé'],
            ['value' => '#4D7C0F', 'label' => 'Vert Lime'],
            ['value' => '#047857', 'label' => 'Vert Émeraude'],
            ['value' => '#155E75', 'label' => 'Cyan Foncé'],
            ['value' => '#0E7490', 'label' => 'Bleu Ciel Foncé'],
            ['value' => '#4338CA', 'label' => 'Indigo'],
            ['value' => '#6D28D9', 'label' => 'Violet Profond'],
            ['value' => '#86198F', 'label' => 'Fuchsia Foncé'],
            ['value' => '#BE123C', 'label' => 'Rose Rouge'],
            ['value' => '#B91C1C', 'label' => 'Rouge Foncé'],
            ['value' => '#92400E', 'label' => 'Ambre Foncé'],
            ['value' => '#065F46', 'label' => 'Vert Forêt'],
            ['value' => '#115E59', 'label' => 'Sarcelle Foncé'],
        ];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::all(), 'value');
    }

    public static function contains(string $hex): bool
    {
        return in_array(strtoupper($hex), self::values(), true);
    }
}
