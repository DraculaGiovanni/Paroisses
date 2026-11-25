/**
 * Contraste WCAG et variables d'accent — équivalent côté navigateur de
 * App\Support\ColorContrast et App\Support\AccentColor (PHP).
 */

export const ACCENT_DEFAUT = '#1E40AF';

export function normalizeHex(hex) {
  return typeof hex === 'string' && /^#[0-9A-Fa-f]{6}$/.test(hex)
    ? hex.toUpperCase()
    : ACCENT_DEFAUT;
}

export function hexToRgb(hex) {
  const value = normalizeHex(hex).slice(1);

  return {
    r: parseInt(value.slice(0, 2), 16),
    g: parseInt(value.slice(2, 4), 16),
    b: parseInt(value.slice(4, 6), 16),
  };
}

function linearize(channel) {
  const value = channel / 255;

  return value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
}

export function relativeLuminance(hex) {
  const { r, g, b } = hexToRgb(hex);

  return 0.2126 * linearize(r) + 0.7152 * linearize(g) + 0.0722 * linearize(b);
}

/** Ratio de contraste entre deux couleurs quelconques. */
export function contrastRatio(firstHex, secondHex) {
  const first = relativeLuminance(firstHex);
  const second = relativeLuminance(secondHex);

  return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
}

/** Ratio de contraste avec du texte blanc (luminance 1). */
export function contrastWithWhite(hex) {
  return contrastRatio(hex, '#FFFFFF');
}

export function meetsMinimumContrast(hex, minRatio = 4.5) {
  return contrastWithWhite(hex) >= minRatio;
}

/** Variables CSS à poser sur un conteneur pour alimenter les classes `accent-*`. */
export function accentVars(hex) {
  const { r, g, b } = hexToRgb(hex);
  const assombrir = (channel) => Math.round(channel * 0.9);

  return {
    '--accent': `${r} ${g} ${b}`,
    '--accent-hover': `${assombrir(r)} ${assombrir(g)} ${assombrir(b)}`,
    '--accent-soft': `${Math.round(r * 0.12 + 255 * 0.88)} ${Math.round(g * 0.12 + 255 * 0.88)} ${Math.round(b * 0.12 + 255 * 0.88)}`,
    '--on-accent': '255 255 255',
  };
}
