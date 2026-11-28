import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Palette douce des graphiques : les couleurs viennent des variables CSS (--stat-1 à --stat-6),
 * jamais d'une valeur codée dans un composant, et suivent le thème clair ou sombre.
 */
function lire() {
  const style = getComputedStyle(document.documentElement);
  const valeur = (nom, defaut) => style.getPropertyValue(nom).trim() || defaut;

  return {
    palette: [1, 2, 3, 4, 5, 6].map((n) => valeur(`--stat-${n}`, '#4C5F8F')),
    texte: valeur('--stat-texte', '#4B5563'),
    grille: valeur('--stat-grille', '#E7DFCF'),
  };
}

export function useStatsTheme() {
  // Lue tout de suite (application côté navigateur) : le premier tracé a déjà les bonnes couleurs.
  const theme = ref(typeof document === 'undefined' ? { palette: [], texte: '', grille: '' } : lire());
  let observateur = null;

  onMounted(() => {
    theme.value = lire();
    observateur = new MutationObserver(() => { theme.value = lire(); });
    observateur.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'style', 'data-theme'] });
  });

  onBeforeUnmount(() => observateur?.disconnect());

  return { theme };
}

/** Ajoute de la transparence à une couleur hexadécimale (#RRGGBB) ; toute autre notation est renvoyée telle quelle. */
export const avecAlpha = (couleur, alpha = '33') => (/^#[0-9a-f]{6}$/i.test(couleur) ? `${couleur}${alpha}` : couleur);

export const nombre = (valeur) => new Intl.NumberFormat('fr-FR').format(valeur);

export const mouvementReduit = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
