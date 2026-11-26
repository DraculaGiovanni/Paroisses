/**
 * Définition unique du menu d'administration, partagée par la sidebar et la
 * navigation mobile (barre du bas + panneau « Plus »).
 *
 * Chaque entrée porte son libellé, sa route, son icône, sa permission et son
 * périmètre (paroisse ou plateforme) : les deux menus ne peuvent plus diverger.
 */
import IconHome from '@/Components/Icons/IconHome.vue';
import IconActivity from '@/Components/Icons/IconActivity.vue';
import IconMessageSquareText from '@/Components/Icons/IconMessageSquareText.vue';
import IconBullhorn from '@/Components/Icons/IconBullhorn.vue';
import IconClock from '@/Components/Icons/IconClock.vue';
import IconChurch from '@/Components/Icons/IconChurch.vue';
import IconHeart from '@/Components/Icons/IconHeart.vue';
import IconBookOpen from '@/Components/Icons/IconBookOpen.vue';
import IconUsers from '@/Components/Icons/IconUsers.vue';
import IconSettings from '@/Components/Icons/IconSettings.vue';
import IconUser from '@/Components/Icons/IconUser.vue';

export const ENTREES_MOBILE_PRINCIPALES = ['dashboard', 'annonces', 'intentions', 'horaires'];

/**
 * @param {object} options
 * @param {string} options.role
 * @param {string[]} options.permissions
 * @param {boolean} options.hasParoisse
 * @param {number} options.intentionsNouvelles
 * @param {number} options.messagesCureNouveaux
 * @param {number} options.rendezVousNouveaux
 */
export function buildAdminNavigation({
  role = 'secretariat',
  permissions = [],
  hasParoisse = false,
  intentionsNouvelles = 0,
  messagesCureNouveaux = 0,
  rendezVousNouveaux = 0,
} = {}) {
  const superAdmin = role === 'super_admin';
  const admin = role === 'admin';
  const peut = (permission) => superAdmin || admin || permissions.includes(permission);

  const definitions = [
    {
      key: 'dashboard',
      label: 'Accueil',
      routeName: 'admin.dashboard',
      pattern: 'admin.dashboard',
      icon: IconHome,
      scope: 'plateforme',
    },
    {
      key: 'activites',
      label: superAdmin ? 'Journal global' : 'Activité',
      routeName: 'admin.activites.index',
      pattern: 'admin.activites.*',
      icon: IconActivity,
      scope: 'plateforme',
      adminOnly: true,
    },
    {
      key: 'avis',
      label: 'Avis',
      routeName: 'admin.avis.index',
      pattern: 'admin.avis.*',
      icon: IconMessageSquareText,
      scope: 'paroisse',
      adminOnly: true,
    },
    {
      key: 'annonces',
      label: 'Annonces',
      routeName: 'admin.annonces.index',
      pattern: 'admin.annonces.*',
      icon: IconBullhorn,
      scope: 'paroisse',
    },
    {
      key: 'horaires',
      label: 'Horaires',
      routeName: 'admin.horaires.index',
      pattern: 'admin.horaires.*',
      icon: IconClock,
      scope: 'paroisse',
    },
    {
      key: 'messages-cure',
      label: 'Messages au curé',
      routeName: 'admin.messages-cure.index',
      pattern: 'admin.messages-cure.*',
      icon: IconMessageSquareText,
      scope: 'paroisse',
      permission: 'messages.lire',
      badge: messagesCureNouveaux,
    },
    {
      key: 'creneaux',
      label: 'Créneaux',
      routeName: 'admin.creneaux.index',
      pattern: 'admin.creneaux.*',
      icon: IconClock,
      scope: 'paroisse',
      permission: 'rendezvous.gerer',
    },
    {
      key: 'rendezvous',
      label: 'Rendez-vous',
      routeName: 'admin.rendezvous.index',
      pattern: 'admin.rendezvous.*',
      icon: IconUser,
      scope: 'paroisse',
      permission: 'rendezvous.gerer',
      badge: rendezVousNouveaux,
    },
    {
      key: 'types-messe',
      label: 'Types de messe',
      routeName: 'admin.types-messe.index',
      pattern: 'admin.types-messe.*',
      icon: IconChurch,
      scope: 'paroisse',
      permission: 'types.messe.gerer',
    },
    {
      key: 'paroisses',
      label: 'Paroisses',
      routeName: 'super.paroisses.index',
      pattern: 'super.paroisses.*',
      icon: IconChurch,
      scope: 'plateforme',
      superOnly: true,
    },
    {
      key: 'contenus',
      label: 'Contenus',
      routeName: 'super.contenus.index',
      pattern: 'super.contenus.*',
      icon: IconBookOpen,
      scope: 'plateforme',
      superOnly: true,
    },
    {
      key: 'intentions',
      label: 'Intentions',
      routeName: 'admin.intentions.index',
      pattern: 'admin.intentions.*',
      icon: IconHeart,
      scope: 'paroisse',
      permission: 'intentions.gerer',
      badge: intentionsNouvelles,
    },
    {
      key: 'calendrier',
      label: 'Calendrier',
      routeName: 'admin.calendrier.index',
      pattern: 'admin.calendrier.*',
      icon: IconBookOpen,
      scope: 'paroisse',
    },
    {
      key: 'liturgie',
      label: 'Liturgie',
      routeName: 'admin.liturgie.index',
      pattern: 'admin.liturgie.*',
      icon: IconBookOpen,
      scope: 'paroisse',
      permission: 'liturgie.gerer',
    },
    {
      key: 'equipe',
      label: 'Équipe',
      routeName: 'admin.equipe.index',
      pattern: 'admin.equipe.*',
      icon: IconUsers,
      scope: 'paroisse',
      roles: ['admin'],
    },
    {
      key: 'reglages',
      label: 'Réglages',
      routeName: 'admin.paroisse.edit',
      pattern: 'admin.paroisse.*',
      icon: IconSettings,
      scope: 'paroisse',
      roles: ['admin'],
    },
    {
      key: 'profil',
      label: 'Mon profil',
      routeName: superAdmin ? 'super.profile.edit' : 'admin.profile.edit',
      pattern: '*.profile.edit',
      icon: IconUser,
      scope: 'plateforme',
    },
  ];

  return definitions
    .filter((item) => {
      if (item.superOnly && !superAdmin) {
        return false;
      }

      if (item.scope === 'paroisse' && !hasParoisse) {
        return false;
      }

      if (item.adminOnly && !superAdmin && !admin) {
        return false;
      }

      if (item.permission && !peut(item.permission)) {
        return false;
      }

      return !item.roles || item.roles.includes(role);
    })
    .map((item) => ({
      ...item,
      href: route(item.routeName),
      active: route().current(item.pattern),
    }));
}

/** Quatre entrées maximum + « Plus » : les autres vont dans le panneau. */
export function mobilePrimaryItems(items) {
  const principales = ENTREES_MOBILE_PRINCIPALES
    .map((key) => items.find((item) => item.key === key))
    .filter(Boolean);

  for (const item of items) {
    if (principales.length >= 4) {
      break;
    }

    if (!principales.includes(item)) {
      principales.push(item);
    }
  }

  return principales.slice(0, 4);
}

export function mobileMoreItems(items) {
  const principales = mobilePrimaryItems(items);

  return items.filter((item) => !principales.includes(item));
}
