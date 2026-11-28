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
import IconShield from '@/Components/Icons/IconShield.vue';
import IconChartBar from '@/Components/Icons/IconChartBar.vue';
import { estVisible } from '@/Composables/navigationRegles';
import IconLifebuoy from '@/Components/Icons/IconLifebuoy.vue';
import IconInbox from '@/Components/Icons/IconInbox.vue';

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
/**
 * Le support ne voit QUE sa section : jamais le menu d'une paroisse ni celui du super admin.
 */
function definitionsSupport(ticketsAVoir = 0) {
  return [
    { key: 'support-accueil', label: 'Accueil', routeName: 'support.accueil', pattern: 'support.accueil', icon: IconHome, group: null },
    { key: 'support-tickets', label: 'Tickets', routeName: 'support.tickets.index', pattern: 'support.tickets.*', icon: IconInbox, badge: ticketsAVoir, group: 'Assistance' },
    { key: 'support-diagnostic', label: 'Diagnostic', routeName: 'support.diagnostic', pattern: 'support.diagnostic', icon: IconSettings, group: 'Sécurité' },
    { key: 'support-editeur', label: 'Éditeur de code', routeName: 'support.editeur', pattern: 'support.editeur', icon: IconDocumentText, group: 'Assistance' },
    { key: 'support-bdd', label: 'Base de données', routeName: 'support.bdd.index', pattern: 'support.bdd.*', icon: IconCollection, group: 'Assistance' },
    { key: 'support-compte-test', label: 'Compte de test', routeName: 'support.compte-test.index', pattern: 'support.compte-test.*', icon: IconUser, group: 'Assistance' },
    { key: 'support-audit', label: 'Journal d\'audit', routeName: 'support.audit.index', pattern: 'support.audit.*', icon: IconShield, group: 'Sécurité' },
    { key: 'profil', label: 'Mon profil', routeName: 'admin.profile.edit', pattern: '*.profile.edit', icon: IconUser, group: 'Mon espace' },
  ];
}

export function buildAdminNavigation({
  role = 'secretariat',
  permissions = [],
  hasParoisse = false,
  intentionsNouvelles = 0,
  messagesCureNouveaux = 0,
  rendezVousNouveaux = 0,
  donsAVerifier = 0,
  sacrementsNouveaux = 0,
  ticketsAVoir = 0,
} = {}) {
  const superAdmin = role === 'super_admin';

  if (role === 'support') {
    return definitionsSupport(ticketsAVoir).map((item) => ({
      ...item,
      href: route(item.routeName),
      active: route().current(item.pattern),
    }));
  }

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
      permission: 'avis.moderer',
      group: 'Fidèles',
    },

    // Argent
    {
      key: 'finances',
      label: 'Vue globale',
      routeName: 'admin.finances.index',
      pattern: 'admin.finances.*',
      icon: IconChartBar,
      scope: 'paroisse',
      permission: 'finances.voir',
      group: 'Finances',
    },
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
      permission: 'paroisse.parametrer',
      group: 'Administration',
    },
    {
      key: 'statistiques',
      label: 'Statistiques',
      routeName: 'super.statistiques.index',
      pattern: 'super.statistiques.*',
      icon: IconChartBar,
      scope: 'plateforme',
      superOnly: true,
      group: 'Administration',
    },
    {
      key: 'activites',
      label: superAdmin ? 'Journal global' : 'Activité',
      routeName: 'admin.activites.index',
      pattern: 'admin.activites.*',
      icon: IconActivity,
      scope: 'plateforme',
      permission: 'journal.voir',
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
      key: 'audit-support',
      label: 'Audit du support',
      routeName: 'super.audit-support.index',
      pattern: 'super.audit-support.*',
      icon: IconShield,
      scope: 'plateforme',
      superOnly: true,
      group: 'Administration',
    },
    {
      key: 'supports',
      label: 'Comptes support',
      routeName: 'super.supports.index',
      pattern: 'super.supports.*',
      icon: IconShield,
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
    {
      key: 'aide',
      label: 'Aide et support',
      routeName: 'aide.tickets.index',
      pattern: 'aide.tickets.*',
      icon: IconLifebuoy,
      scope: 'plateforme',
      badge: ticketsAVoir,
      group: 'Mon espace',
    },
  ];

  return definitions
    .filter((item) => estVisible(item, { role, permissions, hasParoisse }))
    .map((item) => ({
      ...item,
      href: route(item.routeName),
      active: route().current(item.pattern),
    }));
}
