/**
 * Définition unique du menu d'administration (sidebar, aussi ouverte en tiroir sur mobile).
 *
 * Chaque entrée porte son libellé, sa route, son icône (une icône par entrée),
 * sa permission, son périmètre (paroisse ou plateforme) et sa section. L'ordre
 * de ce tableau est l'ordre d'affichage pour tous les rôles : les entrées non
 * autorisées disparaissent, et une section vide n'est pas affichée.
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
import IconCalendar from '@/Components/Icons/IconCalendar.vue';
import IconCalendarCheck from '@/Components/Icons/IconCalendarCheck.vue';
import IconStar from '@/Components/Icons/IconStar.vue';
import IconCollection from '@/Components/Icons/IconCollection.vue';
import IconClipboardCheck from '@/Components/Icons/IconClipboardCheck.vue';
import IconTag from '@/Components/Icons/IconTag.vue';
import IconCash from '@/Components/Icons/IconCash.vue';
import IconGift from '@/Components/Icons/IconGift.vue';
import IconDocumentText from '@/Components/Icons/IconDocumentText.vue';
import IconCoins from '@/Components/Icons/IconCoins.vue';
import IconCross from '@/Components/Icons/IconCross.vue';

/**
 * @param {object} options
 * @param {string} options.role
 * @param {string[]} options.permissions
 * @param {boolean} options.hasParoisse
 * @param {number} options.intentionsNouvelles
 * @param {number} options.messagesCureNouveaux
 * @param {number} options.rendezVousNouveaux
 * @param {number} options.donsAVerifier
 * @param {number} options.sacrementsNouveaux
 */
export function buildAdminNavigation({
  role = 'secretariat',
  permissions = [],
  hasParoisse = false,
  intentionsNouvelles = 0,
  messagesCureNouveaux = 0,
  rendezVousNouveaux = 0,
  donsAVerifier = 0,
  sacrementsNouveaux = 0,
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
      group: null,
    },

    // Ce que la paroisse publie
    {
      key: 'annonces',
      label: 'Annonces',
      routeName: 'admin.annonces.index',
      pattern: 'admin.annonces.*',
      icon: IconBullhorn,
      scope: 'paroisse',
      group: 'Vie de la paroisse',
    },
    {
      key: 'horaires',
      label: 'Horaires',
      routeName: 'admin.horaires.index',
      pattern: 'admin.horaires.*',
      icon: IconClock,
      scope: 'paroisse',
      group: 'Vie de la paroisse',
    },
    {
      key: 'calendrier',
      label: 'Calendrier',
      routeName: 'admin.calendrier.index',
      pattern: 'admin.calendrier.*',
      icon: IconCalendar,
      scope: 'paroisse',
      group: 'Vie de la paroisse',
    },
    {
      key: 'liturgie',
      label: 'Liturgie',
      routeName: 'admin.liturgie.index',
      pattern: 'admin.liturgie.*',
      icon: IconBookOpen,
      scope: 'paroisse',
      permission: 'liturgie.gerer',
      group: 'Vie de la paroisse',
    },

    // Ce que les fidèles envoient
    {
      key: 'intentions',
      label: 'Intentions',
      routeName: 'admin.intentions.index',
      pattern: 'admin.intentions.*',
      icon: IconHeart,
      scope: 'paroisse',
      permission: 'intentions.gerer',
      badge: intentionsNouvelles,
      group: 'Fidèles',
    },
    {
      key: 'rendezvous',
      label: 'Rendez-vous',
      routeName: 'admin.rendezvous.index',
      pattern: 'admin.rendezvous.*',
      icon: IconClipboardCheck,
      scope: 'paroisse',
      permission: 'rendezvous.gerer',
      badge: rendezVousNouveaux,
      group: 'Fidèles',
    },
    {
      key: 'sacrements',
      label: 'Sacrements',
      routeName: 'admin.sacrements.index',
      pattern: 'admin.sacrements.*',
      icon: IconCross,
      scope: 'paroisse',
      permission: 'sacrements.gerer',
      badge: sacrementsNouveaux,
      group: 'Fidèles',
    },
    {
      key: 'messagerie',
      label: 'Messages au curé',
      routeName: 'admin.messagerie.index',
      pattern: 'admin.messagerie.*',
      icon: IconMessageSquareText,
      scope: 'paroisse',
      permission: 'messages.lire',
      badge: messagesCureNouveaux,
      group: 'Fidèles',
    },
    {
      key: 'avis',
      label: 'Avis',
      routeName: 'admin.avis.index',
      pattern: 'admin.avis.*',
      icon: IconStar,
      scope: 'paroisse',
      adminOnly: true,
      group: 'Fidèles',
    },

    // Argent
    {
      key: 'dons',
      label: 'Dons',
      routeName: 'admin.dons.index',
      pattern: 'admin.dons.*',
      icon: IconGift,
      scope: 'paroisse',
      permission: 'dons.gerer',
      badge: donsAVerifier,
      group: 'Finances',
    },
    {
      key: 'quetes',
      label: 'Quêtes',
      routeName: 'admin.quetes.index',
      pattern: 'admin.quetes.*',
      icon: IconCoins,
      scope: 'paroisse',
      permission: 'quetes.gerer',
      group: 'Finances',
    },
    {
      key: 'paiements',
      label: 'Tarifs et paiements',
      routeName: 'admin.paiements.index',
      pattern: 'admin.paiements.*',
      icon: IconCash,
      scope: 'paroisse',
      permission: 'intentions.gerer',
      group: 'Finances',
    },

    // Réglages de l'organisation
    {
      key: 'creneaux',
      label: 'Créneaux',
      routeName: 'admin.creneaux.index',
      pattern: 'admin.creneaux.*',
      icon: IconCollection,
      scope: 'paroisse',
      permission: 'rendezvous.gerer',
      group: 'Organisation',
    },
    {
      key: 'types-messe',
      label: 'Types de messe',
      routeName: 'admin.types-messe.index',
      pattern: 'admin.types-messe.*',
      icon: IconTag,
      scope: 'paroisse',
      permission: 'types.messe.gerer',
      group: 'Organisation',
    },

    // Administration
    {
      key: 'equipe',
      label: 'Équipe',
      routeName: 'admin.equipe.index',
      pattern: 'admin.equipe.*',
      icon: IconUsers,
      scope: 'paroisse',
      roles: ['admin'],
      group: 'Administration',
    },
    {
      key: 'reglages',
      label: 'Réglages',
      routeName: 'admin.paroisse.edit',
      pattern: 'admin.paroisse.*',
      icon: IconSettings,
      scope: 'paroisse',
      roles: ['admin'],
      group: 'Administration',
    },
    {
      key: 'activites',
      label: superAdmin ? 'Journal global' : 'Activité',
      routeName: 'admin.activites.index',
      pattern: 'admin.activites.*',
      icon: IconActivity,
      scope: 'plateforme',
      adminOnly: true,
      group: 'Administration',
    },
    {
      key: 'paroisses',
      label: 'Paroisses',
      routeName: 'super.paroisses.index',
      pattern: 'super.paroisses.*',
      icon: IconChurch,
      scope: 'plateforme',
      superOnly: true,
      group: 'Administration',
    },
    {
      key: 'contenus',
      label: 'Contenus',
      routeName: 'super.contenus.index',
      pattern: 'super.contenus.*',
      icon: IconDocumentText,
      scope: 'plateforme',
      superOnly: true,
      group: 'Administration',
    },

    // Espace personnel
    {
      key: 'agenda',
      label: 'Mon agenda',
      routeName: 'agenda.index',
      pattern: 'agenda.*',
      icon: IconCalendarCheck,
      scope: 'plateforme',
      group: 'Mon espace',
    },
    {
      key: 'profil',
      label: 'Mon profil',
      routeName: superAdmin ? 'super.profile.edit' : 'admin.profile.edit',
      pattern: '*.profile.edit',
      icon: IconUser,
      scope: 'plateforme',
      group: 'Mon espace',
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
