<template>
  <div class="min-h-screen bg-cream-50 dark:bg-gray-950" :style="stylesAccent">
    <ModeTestBandeau />
    <!-- Sidebar (desktop + panneau mobile) -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-cream-300 bg-white transition-transform duration-300 dark:border-gray-800 dark:bg-gray-900 lg:translate-x-0',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <!-- En-tête de la sidebar : identité de la plateforme ou de la paroisse -->
      <div class="flex h-16 shrink-0 items-center gap-3 border-b border-cream-300 px-4 dark:border-gray-800">
        <Link :href="route('welcome')" class="flex min-w-0 flex-1 items-center gap-3" title="Retour à l'accueil du site">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full text-sm font-semibold"
            :class="logoUrl ? 'bg-white' : 'bg-accent text-white'"
          >
            <img
              v-if="logoUrl"
              :src="logoUrl"
              :alt="`Logo de ${paroisseName}`"
              class="h-full w-full object-contain"
            />
            <IconChurch v-else-if="isSuperAdmin" class="h-5 w-5" />
            <span v-else>{{ initialesParoisse }}</span>
          </span>
          <span class="min-w-0 flex-1">
            <span class="block truncate font-display text-base leading-tight text-gray-900 dark:text-white">
              {{ titreSidebar }}
            </span>
            <span class="block text-[10px] uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">
              {{ sousTitreSidebar }}
            </span>
          </span>
        </Link>

        <button
          type="button"
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-cream-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white lg:hidden"
          aria-label="Fermer le menu"
          title="Fermer le menu"
          @click="sidebarOpen = false"
        >
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <p class="px-6 pt-6 text-[10px] font-semibold uppercase tracking-[0.2em] text-gray-400 dark:text-gray-500">
        Menu
      </p>

      <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-3" aria-label="Navigation principale">
        <template v-for="(item, index) in navItems" :key="item.key">
          <button
            v-if="item.group && item.group !== navItems[index - 1]?.group"
            type="button"
            class="mt-3 flex min-h-9 w-full items-center gap-2 rounded-lg px-3 text-left text-[10px] font-semibold uppercase tracking-[0.18em] text-gray-500 hover:bg-cream-100 dark:text-gray-400 dark:hover:bg-gray-800"
            :aria-expanded="!sectionsReduites.includes(item.group)"
            @click="basculerSection(item.group)"
          >
            <svg
              class="h-3 w-3 shrink-0 transition-transform"
              :class="sectionsReduites.includes(item.group) ? '-rotate-90' : ''"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="3"
              aria-hidden="true"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
            <span class="flex-1">{{ item.group }}</span>
            <span
              v-if="sectionsReduites.includes(item.group) && badgeSection(item.group) > 0"
              class="inline-flex min-w-5 items-center justify-center rounded-full bg-accent px-1.5 py-0.5 text-xs font-semibold normal-case tracking-normal text-white"
            >
              {{ badgeSection(item.group) }}
            </span>
          </button>
          <NavLink v-if="!estReduite(item)" :href="item.href" :active="item.active">
            <component :is="item.icon" class="h-5 w-5 shrink-0" />
            <span class="flex-1 truncate text-left">{{ item.label }}</span>
            <span
              v-if="item.badge > 0"
              class="inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-accent px-1.5 py-0.5 text-xs font-semibold text-white"
            >
              {{ item.badge > 99 ? '99+' : item.badge }}
            </span>
          </NavLink>
        </template>
      </nav>

      <!-- Bloc utilisateur : informative, la déconnexion est uniquement dans l'en-tête -->
      <div class="shrink-0 border-t border-cream-300 p-4 dark:border-gray-800">
        <Link
          :href="profilHref"
          class="flex w-full items-center gap-3 rounded-lg p-2 transition-colors hover:bg-cream-100 dark:hover:bg-gray-800"
        >
          <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent-soft">
            <span class="text-sm font-medium text-accent">{{ initialeUtilisateur }}</span>
          </span>
          <span class="min-w-0 flex-1 text-left">
            <span class="block truncate text-sm font-medium text-gray-900 dark:text-white">
              {{ utilisateur.nom }}
            </span>
            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ roleLabel }}</span>
          </span>
        </Link>
      </div>
    </aside>

    <!-- Contenu -->
    <div class="lg:pl-64">
      <!-- En-tête unique : [menu] [titre tronqué] [thème + déconnexion] -->
      <header class="sticky top-0 z-30 border-b border-cream-300 bg-white safe-area-inset-top dark:border-gray-800 dark:bg-gray-900">
        <div class="grid h-16 grid-cols-[auto_1fr_auto] items-center gap-2 px-4 sm:px-6 lg:px-8">
          <button
            type="button"
            class="flex h-11 w-11 items-center justify-center rounded-lg text-gray-600 hover:bg-cream-100 dark:text-gray-300 dark:hover:bg-gray-800 lg:hidden"
            aria-label="Ouvrir le menu"
            title="Ouvrir le menu"
            @click="sidebarOpen = true"
          >
            <span class="relative">
              <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
              </svg>
              <span
                v-if="totalNouveautes > 0"
                class="absolute -right-2 -top-2 inline-flex min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-semibold leading-4 text-white"
              >
                {{ totalNouveautes > 9 ? '9+' : totalNouveautes }}
              </span>
            </span>
          </button>

          <h1 class="min-w-0 truncate text-center font-display text-lg text-gray-900 dark:text-white lg:text-left lg:text-xl">
            {{ pageTitle }}
          </h1>

          <div class="flex items-center gap-1">
            <Link
              v-if="utilisateur.role !== 'support'"
              :href="route('aide.tickets.create', { depuis: aideDepuis })"
              class="flex h-11 items-center rounded-lg px-3 text-sm font-semibold text-gray-700 transition-colors hover:bg-cream-100 hover:text-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-white"
            >
              Aide
            </Link>
            <CentreNotificationsEquipe />
            <ThemeToggle />
            <button
              type="button"
              class="flex h-11 w-11 items-center justify-center rounded-lg text-gray-600 transition-colors hover:bg-cream-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
              aria-label="Déconnexion"
              title="Déconnexion"
              @click="logout"
            >
              <IconLogout class="h-5 w-5" />
            </button>
          </div>
        </div>
      </header>

      <main class="p-4 sm:p-6 lg:p-8">
        <slot />
      </main>

      <RappelBanner />
    </div>

    <!-- Backdrop du panneau mobile -->
    <Transition
      enter-active-class="transition-opacity duration-300"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-200"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="sidebarOpen"
        class="fixed inset-0 bg-gray-900/50 lg:hidden"
        @click="sidebarOpen = false"
      ></div>
    </Transition>

  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import NavLink from '@/Components/Admin/NavLink.vue';
import IconChurch from '@/Components/Icons/IconChurch.vue';
import IconLogout from '@/Components/Icons/IconLogout.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import CentreNotificationsEquipe from '@/Components/Admin/CentreNotificationsEquipe.vue';
import RappelBanner from '@/Components/Agenda/RappelBanner.vue';
import { accentVars } from '@/Composables/accent';
import { buildAdminNavigation } from '@/Composables/adminNavigation';
import ModeTestBandeau from '@/Components/Support/ModeTestBandeau.vue';


const page = usePage();
const sidebarOpen = ref(false);

watch(
  () => page.url,
  () => {
    sidebarOpen.value = false;
  },
);

function logout() {
  router.post(route('logout'));
}

const utilisateur = computed(() => ({
  nom: page.props.auth?.user?.name || '',
  role: page.props.auth?.user?.role || '',
}));

// Page d'où l'on demande de l'aide : chemin interne seulement, joint au ticket.
const aideDepuis = computed(() => page.url.split('?')[0].slice(0, 150));

const isSuperAdmin = computed(() => utilisateur.value.role === 'super_admin');

// Le profil du super admin vit dans /super, celui de l'équipe dans /admin.
const profilHref = computed(() =>
  route(isSuperAdmin.value ? 'super.profile.edit' : 'admin.profile.edit'),
);

const roleLabel = computed(() => ({
  super_admin: 'Super administrateur',
  admin: 'Administrateur',
  secretariat: 'Secrétariat',
  support: 'Support',
})[utilisateur.value.role] || utilisateur.value.role);

const paroisse = computed(() => page.props.paroisse || null);
const paroisseName = computed(() => paroisse.value?.nom || 'Administration');
const logoUrl = computed(() => (isSuperAdmin.value ? null : paroisse.value?.logo_url || null));
const initialesParoisse = computed(() =>
  paroisseName.value
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((mot) => mot.charAt(0).toUpperCase())
    .join(''),
);
const initialeUtilisateur = computed(() => utilisateur.value.nom.charAt(0).toUpperCase() || '?');

const titreSidebar = computed(() =>
  isSuperAdmin.value ? 'Paroisses du Bénin' : paroisseName.value,
);
const sousTitreSidebar = computed(() => {
  if (isSuperAdmin.value) {
    return 'Super administration';
  }

  if (utilisateur.value.role === 'support') {
    return 'Support technique';
  }

  return utilisateur.value.role === 'secretariat' ? 'Secrétariat' : 'Administration';
});

const pageTitle = computed(() => navItems.value.find((item) => item.active)?.label || 'Administration');

const stylesAccent = computed(() => accentVars(paroisse.value?.couleur_principale));

const navItems = computed(() => buildAdminNavigation({
  role: utilisateur.value.role,
  permissions: page.props.auth?.user?.permissions || [],
  hasParoisse: Boolean(paroisse.value),
  intentionsNouvelles: page.props.menu?.intentions_nouvelles || 0,
  messagesCureNouveaux: page.props.menu?.messages_cure_nouveaux || 0,
  rendezVousNouveaux: page.props.menu?.rendezvous_nouveaux || 0,
  donsAVerifier: page.props.menu?.dons_a_verifier || 0,
  sacrementsNouveaux: page.props.menu?.sacrements_nouveaux || 0,
  ticketsAVoir: page.props.menu?.tickets_a_voir || 0,
}));

// Sections du menu repliables : le choix est mémorisé sur l'appareil.
const CLE_SECTIONS = 'menu_admin_sections_reduites';

function lireSectionsReduites() {
  try {
    const valeur = JSON.parse(window.localStorage.getItem(CLE_SECTIONS) ?? '[]');

    return Array.isArray(valeur) ? valeur : [];
  } catch {
    return [];
  }
}

const sectionsReduites = ref(typeof window === 'undefined' ? [] : lireSectionsReduites());

function basculerSection(groupe) {
  sectionsReduites.value = sectionsReduites.value.includes(groupe)
    ? sectionsReduites.value.filter((nom) => nom !== groupe)
    : [...sectionsReduites.value, groupe];

  try {
    window.localStorage.setItem(CLE_SECTIONS, JSON.stringify(sectionsReduites.value));
  } catch {
    // Stockage indisponible : le repli reste valable pour cette page.
  }
}

// La page ouverte reste toujours visible, même dans une section repliée.
const estReduite = (item) => Boolean(item.group) && sectionsReduites.value.includes(item.group) && !item.active;

const badgeSection = (groupe) => navItems.value
  .filter((item) => item.group === groupe)
  .reduce((total, item) => total + (item.badge || 0), 0);

// Sans barre du bas sur mobile, le bouton du menu porte le total des nouveautés.
const totalNouveautes = computed(() => navItems.value.reduce((total, item) => total + (item.badge || 0), 0));
</script>
