/**
 * Règles de visibilité du menu d'administration, sans dépendance à Vue (testées avec Node).
 * Une page à laquelle la personne n'a pas droit n'apparaît PAS dans son menu : ni grisée, ni avec un cadenas.
 */
export function aLaPermission({ role, permissions = [] }, permission) {
  return role === 'super_admin' || role === 'admin' || permissions.includes(permission);
}

/**
 * @param {object} item  Entrée du menu : superOnly, scope, adminOnly, permission, roles.
 * @param {{ role: string, permissions?: string[], hasParoisse?: boolean }} contexte
 */
export function estVisible(item, contexte) {
  const { role, hasParoisse = false } = contexte;
  const superAdmin = role === 'super_admin';
  const admin = role === 'admin';

  if (item.superOnly && !superAdmin) {
    return false;
  }

  if (item.scope === 'paroisse' && !hasParoisse) {
    return false;
  }

  if (item.adminOnly && !superAdmin && !admin) {
    return false;
  }

  if (item.permission && !aLaPermission(contexte, item.permission)) {
    return false;
  }

  return !item.roles || item.roles.includes(role);
}
