/**
 * Montant en francs CFA, avec séparateur de milliers : 12 500 FCFA.
 *
 * @param {number|string|null|undefined} montant
 */
export function formatFcfa(montant) {
  const valeur = Number(montant ?? 0);

  return `${valeur.toLocaleString('fr-FR').replace(/ | /g, ' ')} FCFA`;
}
