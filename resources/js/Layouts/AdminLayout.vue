<template>
  <div class="min-h-screen bg-cream-50 dark:bg-gray-950" :style="stylesAccent">
    <!-- Sidebar (desktop + panneau mobile) -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-cream-300 bg-white transition-transform duration-300 dark:border-gray-800 dark:bg-gray-900 lg:translate-x-0',
        sidebarOpen ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <!-- En-tête de la sidebar : identité de la plateforme ou de la paroisse -->
      <div class="flex h-16 shrink-0 items-center gap-3 border-b border-cream-300 px-4 dark:border-gray-800">
        <Link :href="route('admin.dashboard')" class="flex min-w-0 flex-1 items-center gap-3">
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
        <NavLink
          v-for="item in navItems"
          :key="item.key"
          :href="item.href"
          :active="item.active"
        >
          <component :is="item.icon" class="h-5 w-5 shrink-0" />
          <span class="flex-1 truncate text-left">{{ item.label }}</span>
          <span
            v-if="item.badge > 0"
            class="inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-accent px-1.5 py-0.5 text-xs font-semibold text-white"
          >
            {{ item.badge > 99 ? '99+' : item.badge }}
          </span>
        </NavLink>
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
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>

          <h1 class="min-w-0 truncate text-center font-display text-lg text-gray-900 dark:text-white lg:text-left lg:text-xl">
            {{ pageTitle }}
          </h1>

          <div class="flex items-center gap-1">
            <NotificationBadge />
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

      <main class="p-4 pb-bottom-nav sm:p-6 lg:p-8 lg:pb-8">
        <slot />
      </main>
    </div>

    <!-- Barre du bas : 4 entrées + « Plus » -->
    <nav
      class="fixed inset-x-0 bottom-0 z-40 border-t border-cream-300 bg-white safe-area-inset-bottom dark:border-gray-800 dark:bg-gray-900 lg:hidden"
      aria-label="Navigation mobile"
    >
      <div class="grid" :class="moreItems.length ? 'grid-cols-5' : 'grid-cols-4'">
        <MobileNavLink
          v-for="item in mobileItems"
          :key="item.key"
          :href="item.href"
          :active="item.active"
        >
          <span class="relative">
            <component :is="item.icon" class="h-5 w-5" />
            <span
              v-if="item.badge > 0"
              class="absolute -right-2 -top-1 inline-flex min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-semibold leading-4 text-white"
            >
              {{ item.badge > 9 ? '9+' : item.badge }}
            </span>
          </span>
          <span class="block w-full truncate text-[11px] leading-tight">{{ item.label }}</span>
        </MobileNavLink>

        <button
          v-if="moreItems.length"
          type="button"
          class="flex h-16 min-h-11 flex-col items-center justify-center gap-1 px-1 text-gray-500 transition-colors dark:text-gray-400"
          :class="plusOpen ? 'text-accent' : ''"
          aria-label="Plus d'entrées de navigation"
          :aria-expanded="plusOpen"
          aria-controls="navigation-plus"
          title="Plus"
          @click="plusOpen = !plusOpen"
        >
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          <span class="block w-full truncate text-[11px] leading-tight">Plus</span>
        </button>
      </div>
    </nav>

    <!-- Panneau « Plus » -->
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-200"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="plusOpen" class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-gray-900/50" @click="plusOpen = false"></div>
        <div
          id="navigation-plus"
          role="dialog"
          aria-modal="true"
          aria-label="Autres entrées de navigation"
          class="absolute inset-x-0 bottom-0 rounded-t-3xl bg-white p-5 shadow-soft-lg safe-area-inset-bottom dark:bg-gray-900"
        >
          <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-cream-400 dark:bg-gray-700" aria-hidden="true"></div>
          <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-xl text-gray-900 dark:text-white">Plus</h2>
            <button
              type="button"
              class="flex h-11 w-11 items-center justify-center rounded-lg text-gray-500 hover:bg-cream-100 dark:hover:bg-gray-800"
              aria-label="Fermer le panneau"
              title="Fermer le panneau"
              @click="plusOpen = false"
            >
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
          <div class="mt-4 grid grid-cols-2 gap-2">
            <Link
              v-for="item in moreItems"
              :key="item.key"
              :href="item.href"
              class="flex min-h-11 items-center gap-3 rounded-xl bg-cream-100 px-3 text-sm font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-200"
              @click="plusOpen = false"
            >
              <component :is="item.icon" class="h-5 w-5 shrink-0 text-accent" />
              <span class="truncate">{{ item.label }}</span>
            </Link>
          </div>
        </div>
      </div>
    </Transition>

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
        v-if="sidebarOpen && !plusOpen"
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
import MobileNavLink from '@/Components/Admin/MobileNavLink.vue';
import IconChurch from '@/Components/Icons/IconChurch.vue';
import IconLogout from '@/Components/Icons/IconLogout.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import NotificationBadge from '@/Components/UI/NotificationBadge.vue';
import { accentVars } from '@/Composables/accent';
import { buildAdminNavigation, mobileMoreItems, mobilePrimaryItems } from '@/Composables/adminNavigation';


const page = usePage();
const sidebarOpen = ref(false);
const plusOpen = ref(false);

watch(
  () => page.url,
  () => {
    sidebarOpen.value = false;
    plusOpen.value = false;
  },
);

function logout() {
  router.post(route('logout'));
}

const utilisateur = computed(() => ({
  nom: page.props.auth?.user?.name || '',
  role: page.props.auth?.user?.role || '',
}));

const isSuperAdmin = computed(() => utilisateur.value.role === 'super_admin');

// Le profil du super admin vit dans /super, celui de l'équipe dans /admin.
const profilHref = computed(() =>
  route(isSuperAdmin.value ? 'super.profile.edit' : 'admin.profile.edit'),
);

const roleLabel = computed(() => ({
  super_admin: 'Super administrateur',
  admin: 'Administrateur',
  secretariat: 'Secrétariat',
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
}));

const mobileItems = computed(() => mobilePrimaryItems(navItems.value));
const moreItems = computed(() => mobileMoreItems(navItems.value));
</script>
