<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import RappelBanner from '@/Components/Agenda/RappelBanner.vue';
import { useRealtime } from '@/Composables/useRealtime';
import ModeTestBandeau from '@/Components/Support/ModeTestBandeau.vue';

/**
 * Cadre de l'espace fidèle : barre latérale sur ordinateur, barre d'onglets
 * en bas sur téléphone. La couleur d'accent suit la paroisse suivie.
 */
const props = defineProps({ pleineLargeur: { type: Boolean, default: true } });
const page = usePage();
const { nonLues } = useRealtime();

const user = computed(() => page.props.auth.user);
const paroisse = computed(() => page.props.paroisse_suivie);
const slug = computed(() => paroisse.value?.slug ?? null);
const initiale = computed(() => (user.value?.name || '?').charAt(0).toUpperCase());

const ICONES = {
  accueil: 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3v-6h6v6h3a1 1 0 001-1V10',
  agenda: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  calendrier: 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
  messages: 'M8 10h8M8 14h5M21 12c0 4.418-4.03 8-9 8a9.9 9.9 0 01-3.6-.67L3 21l1.4-4.2A7.6 7.6 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
  cloche: 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0',
  profil: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0',
  rdv: 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z',
  priere: 'M12 3v18M7 8h10',
  lectures: 'M4 5a2 2 0 012-2h12v16H6a2 2 0 00-2 2V5zM8 7h6M8 11h6',
  intention: 'M12 21s-7-4.35-7-10a4 4 0 017-2.65A4 4 0 0119 11c0 5.65-7 10-7 10z',
  aide: 'M8.2 9a4 4 0 117.6 1.6c-.8 1.2-2.3 1.6-2.3 3.2M12 18h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  eglise: 'M12 2v4m-2-2h4M5 21V11l7-5 7 5v10M9 21v-5a3 3 0 016 0v5',
};

const principal = computed(() => [
  { cle: 'accueil', libelle: 'Accueil', icone: 'accueil', href: route('compte.edit'), actif: (u) => u === '/compte' },
  { cle: 'calendrier', libelle: 'Calendrier', icone: 'calendrier', href: route('compte.calendrier'), actif: (u) => u.startsWith('/compte/calendrier') },
  { cle: 'agenda', libelle: 'Agenda', icone: 'agenda', href: route('agenda.index'), actif: (u) => u.startsWith('/agenda') },
  { cle: 'dons', libelle: 'Mes dons', icone: 'intention', href: route('compte.dons'), actif: (u) => u.startsWith('/compte/mes-dons') },
  { cle: 'messages', libelle: 'Messages', icone: 'messages', href: route('compte.messages'), actif: (u) => u.startsWith('/compte/messages') },
  { cle: 'notifications', libelle: 'Notifications', icone: 'cloche', href: route('compte.notifications'), actif: (u) => u.startsWith('/compte/notifications'), badge: nonLues.value },
  { cle: 'aide', libelle: 'Aide', icone: 'aide', href: route('aide.tickets.index'), actif: (u) => u.startsWith('/aide'), badge: page.props.menu?.tickets_a_voir || 0 },
  { cle: 'profil', libelle: 'Profil', icone: 'profil', href: route('compte.profil'), actif: (u) => u.startsWith('/compte/profil') },
]);

const raccourcis = computed(() => {
  const carte = { libelle: 'Paroisses proches', icone: 'eglise', href: route('paroisses.proches') };
  if (!slug.value) return [carte];

  return [
    { libelle: 'Ma paroisse', icone: 'eglise', href: route('paroisse.show', slug.value) },
    { libelle: 'Rendez-vous', icone: 'rdv', href: route('paroisse.rendezvous.index', slug.value) },
    { libelle: 'Demander une messe', icone: 'intention', href: route('paroisse.intentions.nouvelle', slug.value) },
    { libelle: 'Prières et chapelet', icone: 'priere', href: route('paroisse.prieres', slug.value) },
    { libelle: 'Lectures du jour', icone: 'lectures', href: route('paroisse.lectures', slug.value) },
    carte,
  ];
});

const url = computed(() => page.url.split('?')[0]);

function seDeconnecter() {
  router.post(route('logout'));
}
</script>

<template>
  <div class="min-h-screen bg-cream-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100" :style="paroisse?.couleur_vars">
    <ModeTestBandeau />
    <a href="#contenu" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">
      Aller au contenu
    </a>

    <!-- Barre du haut -->
    <header class="sticky top-0 z-30 border-b border-cream-300 bg-white/90 backdrop-blur dark:border-gray-800 dark:bg-gray-900/90">
      <div :class="[pleineLargeur ? 'max-w-none' : 'max-w-7xl', 'mx-auto flex h-16 items-center gap-3 px-4 sm:px-6']">
        <Link :href="route('welcome')" class="flex min-w-0 items-center gap-3" title="Retour à l'accueil du site">
          <img v-if="paroisse?.logo_url" :src="paroisse.logo_url" alt="" class="h-9 w-9 rounded-full object-cover" />
          <span v-else class="flex h-9 w-9 items-center justify-center rounded-full bg-accent font-display text-lg text-white" aria-hidden="true">✝</span>
          <span class="min-w-0">
            <span class="block truncate font-display text-lg leading-5">{{ paroisse?.nom ?? 'Mon espace' }}</span>
            <span class="block text-[0.65rem] font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Espace fidèle</span>
          </span>
        </Link>

        <div class="ml-auto flex items-center gap-2">
          <ThemeToggle />
          <Link
            :href="route('compte.notifications')"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-700 hover:bg-cream-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
            :aria-label="nonLues > 0 ? `${nonLues} notification(s) non lue(s)` : 'Notifications'"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" :d="ICONES.cloche" />
            </svg>
            <span v-if="nonLues > 0" class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-gold-500 px-1 text-[0.65rem] font-bold text-white">{{ nonLues }}</span>
          </Link>
          <Link
            :href="route('compte.profil')"
            class="hidden h-11 w-11 items-center justify-center rounded-full bg-accent text-sm font-semibold text-white sm:inline-flex"
            :aria-label="`Profil de ${user.name}`"
          >
            {{ initiale }}
          </Link>
        </div>
      </div>
    </header>

    <div :class="[pleineLargeur ? 'max-w-none' : 'max-w-7xl', 'mx-auto flex gap-8 px-4 pb-28 pt-6 sm:px-6 lg:pb-12']">
      <!-- Barre latérale : bureau -->
      <aside class="hidden w-60 shrink-0 lg:block" aria-label="Navigation de l'espace fidèle">
        <nav class="sticky top-24 space-y-6">
          <ul class="space-y-1">
            <li v-for="item in principal" :key="item.cle">
              <Link
                :href="item.href"
                :class="[
                  'flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors duration-300',
                  item.actif(url)
                    ? 'bg-accent text-white shadow-soft'
                    : 'text-gray-700 hover:bg-cream-200 dark:text-gray-300 dark:hover:bg-gray-800',
                ]"
                :aria-current="item.actif(url) ? 'page' : undefined"
              >
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" :d="ICONES[item.icone]" />
                </svg>
                <span class="flex-1">{{ item.libelle }}</span>
                <span v-if="item.badge" class="rounded-full bg-gold-500 px-2 text-xs font-bold text-white">{{ item.badge }}</span>
              </Link>
            </li>
          </ul>

          <div v-if="raccourcis.length">
            <p class="px-3 text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Ma paroisse</p>
            <ul class="mt-2 space-y-1">
              <li v-for="lien in raccourcis" :key="lien.libelle">
                <Link :href="lien.href" class="flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm text-gray-600 transition-colors hover:bg-cream-200 dark:text-gray-400 dark:hover:bg-gray-800">
                  <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" :d="ICONES[lien.icone]" />
                  </svg>
                  {{ lien.libelle }}
                </Link>
              </li>
            </ul>
          </div>

          <button type="button" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm text-gray-500 hover:bg-cream-200 dark:text-gray-400 dark:hover:bg-gray-800" @click="seDeconnecter">
            Se déconnecter
          </button>
        </nav>
      </aside>

      <main id="contenu" class="fidele-page min-w-0 flex-1">
        <slot />
      </main>
    </div>

    <RappelBanner />

    <!-- Onglets : téléphone -->
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-cream-300 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-gray-800 dark:bg-gray-900/95 lg:hidden" aria-label="Navigation principale">
      <ul class="mx-auto grid max-w-lg grid-cols-6">
        <li v-for="item in principal" :key="item.cle">
          <Link
            :href="item.href"
            :class="[
              'relative flex min-h-16 flex-col items-center justify-center gap-0.5 text-[0.65rem] font-medium transition-colors duration-300',
              item.actif(url) ? 'text-accent' : 'text-gray-500 dark:text-gray-400',
            ]"
            :aria-current="item.actif(url) ? 'page' : undefined"
          >
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" :stroke-width="item.actif(url) ? 2.2 : 1.7" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" :d="ICONES[item.icone]" />
            </svg>
            {{ item.libelle }}
            <span v-if="item.badge" class="absolute right-[calc(50%-1.4rem)] top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-gold-500 px-1 text-[0.6rem] font-bold text-white">{{ item.badge }}</span>
          </Link>
        </li>
      </ul>
    </nav>
  </div>
</template>

<style scoped>
.fidele-page {
  animation: fidele-entree 450ms cubic-bezier(0.22, 0.61, 0.36, 1) both;
}

@keyframes fidele-entree {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
