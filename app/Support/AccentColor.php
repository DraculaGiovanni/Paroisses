<?php

namespace App\Support;

/**
 * Convertit la couleur d'accent d'une paroisse en variables CSS.
 *
 * Les variables sont exprimées en triplets RGB afin d'alimenter les classes
 * Tailwind `rgb(var(--accent) / <alpha-value>)` définies dans tailwind.config.js.
 */
class AccentColor
{
    public const DEFAULT = '#1E40AF';

    public static function normalize(?string $hex): string
    {
        if ($hex !== null && preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) === 1) {
            return strtoupper($hex);
        }

        return self::DEFAULT;
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function channels(?string $hex): array
    {
        $normalized = self::normalize($hex);

        return [
            hexdec(substr($normalized, 1, 2)),
            hexdec(substr($normalized, 3, 2)),
            hexdec(substr($normalized, 5, 2)),
        ];
    }

    /** Retourne la couleur sous forme de triplet « r g b ». */
    public static function triplet(?string $hex): string
    {
        return implode(' ', self::channels($hex));
    }

    /** Variante légèrement plus foncée pour le survol (~10 %). */
    public static function hover(?string $hex): string
    {
        return implode(' ', array_map(
            static fn (int $channel): int => (int) round($channel * 0.9),
            self::channels($hex),
        ));
    }

    /** Fond clair dérivé de l'accent (12 % d'accent, 88 % de blanc). */
    public static function soft(?string $hex): string
    {
        return implode(' ', array_map(
            static fn (int $channel): int => (int) round($channel * 0.12 + 255 * 0.88),
            self::channels($hex),
        ));
    }

    /**
     * @return array<string, string>
     */
    public static function vars(?string $hex): array
    {
        return [
            '--accent' => self::triplet($hex),
            '--accent-hover' => self::hover($hex),
            '--accent-soft' => self::soft($hex),
            '--on-accent' => '255 255 255',
        ];
    }

    /** Déclarations CSS prêtes à être posées sur l'élément <html>. */
    public static function cssDeclarations(?string $hex): string
    {
        return collect(self::vars($hex))
            ->map(static fn (string $value, string $name): string => $name.': '.$value)
            ->implode('; ');
    }
}
