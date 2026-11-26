<?php

namespace App\Support;

/**
 * Couleurs liturgiques : clés françaises (celles de CouleurExceptionnelle),
 * libellés texte (jamais la couleur seule) et teintes d'affichage.
 */
final class LiturgicalColors
{
    public const KEYS = ['vert', 'violet', 'blanc', 'rouge', 'rose', 'noir'];

    /** @var array<string, array{label: string, hex: string}> */
    public const DEFINITIONS = [
        'vert' => ['label' => 'Vert', 'hex' => '#15803D'],
        'violet' => ['label' => 'Violet', 'hex' => '#7C3AED'],
        'blanc' => ['label' => 'Blanc ou doré', 'hex' => '#B8912F'],
        'rouge' => ['label' => 'Rouge', 'hex' => '#DC2626'],
        'rose' => ['label' => 'Rose', 'hex' => '#DB2777'],
        'noir' => ['label' => 'Noir', 'hex' => '#1F2937'],
    ];

    /** Correspondance avec les clés anglaises de l'ancien calcul. */
    private const LEGACY = ['green' => 'vert', 'white' => 'blanc', 'red' => 'rouge'];

    /**
     * @return array{key: string, label: string, hex: string}
     */
    public static function describe(string $key): array
    {
        $key = self::LEGACY[$key] ?? $key;

        if (! isset(self::DEFINITIONS[$key])) {
            $key = 'vert';
        }

        return ['key' => $key, ...self::DEFINITIONS[$key]];
    }
}
