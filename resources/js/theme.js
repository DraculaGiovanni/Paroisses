/* Gestion du thème clair / sombre, partagée par toutes les pages. */

const STORAGE_KEY = 'paroisses_theme';

export function getStoredTheme() {
  try {
    const value = localStorage.getItem(STORAGE_KEY);

    return value === 'dark' || value === 'light' ? value : null;
  } catch (error) {
    return null;
  }
}

export function systemPrefersDark() {
  return typeof window !== 'undefined'
    && window.matchMedia('(prefers-color-scheme: dark)').matches;
}

export function currentTheme() {
  return getStoredTheme() || (systemPrefersDark() ? 'dark' : 'light');
}

export function applyTheme(theme) {
  const isDark = theme === 'dark';

  document.documentElement.classList.toggle('dark', isDark);
  document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
}

export function setTheme(theme) {
  try {
    localStorage.setItem(STORAGE_KEY, theme);
  } catch (error) {
    // Le thème reste appliqué pour cette session même si le stockage est indisponible.
  }

  applyTheme(theme);
}

export function toggleTheme() {
  const next = currentTheme() === 'dark' ? 'light' : 'dark';
  setTheme(next);

  return next;
}
