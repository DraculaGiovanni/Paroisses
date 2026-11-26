<template>
  <Head title="Choisir ma paroisse" />

  <main class="min-h-screen bg-cream-50 px-4 py-8 dark:bg-gray-950 sm:px-6 sm:py-12">
    <div class="mx-auto max-w-5xl">
      <div class="flex items-center justify-between gap-4">
        <Link
          :href="route('welcome')"
          class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent underline-offset-4 hover:underline dark:text-spiritual-300"
        >
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
          Retour à l'accueil
        </Link>
        <ThemeToggle />
      </div>

      <header class="mt-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-700 dark:text-gold-300">
          Bienvenue
        </p>
        <h1 class="mt-3 font-display text-4xl text-gray-900 dark:text-white sm:text-5xl">
          Choisissez votre paroisse
        </h1>
        <p class="mt-4 max-w-2xl leading-relaxed text-gray-600 dark:text-gray-400">
          Sélectionnez la paroisse que vous fréquentez. Vous serez ramené ici automatiquement
          à chaque visite, sans avoir besoin de créer un compte.
        </p>
        <Link
          :href="route('paroisses.proches')"
          class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-accent underline-offset-4 hover:underline"
        >
          Chercher une paroisse proche sur la carte
        </Link>
      </header>

      <div v-if="paroisses.length" class="mt-9 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <button
          v-for="paroisse in paroisses"
          :key="paroisse.slug"
          type="button"
          class="flex min-h-28 items-center gap-4 rounded-3xl border border-l-4 border-cream-300 bg-white p-5 text-left shadow-soft transition-transform hover:-translate-y-0.5 focus:outline-none focus:ring-4 focus:ring-accent/50 dark:border-gray-700 dark:bg-gray-900"
          :style="{ borderLeftColor: paroisse.couleur_principale }"
          @click="choisir(paroisse.slug)"
        >
          <img
            v-if="paroisse.logo_url"
            :src="paroisse.logo_url"
            :alt="`Logo de ${paroisse.nom}`"
            class="h-12 w-12 shrink-0 rounded-xl object-contain"
          />
          <span v-else class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-accent dark:bg-spiritual-900/40 dark:text-spiritual-300">
            <IconChurch class="h-6 w-6" />
          </span>

          <span class="min-w-0">
            <span class="block font-display text-lg text-gray-900 dark:text-white">{{ paroisse.nom }}</span>
            <span class="mt-1 block text-sm text-gray-600 dark:text-gray-400">
              {{ paroisse.diocese ? `Diocèse de ${paroisse.diocese}` : 'Paroisse catholique' }}
            </span>
          </span>
        </button>
      </div>

      <p v-else class="mt-9 rounded-2xl border border-cream-300 bg-white p-6 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
        Aucune paroisse n'est encore disponible. Revenez bientôt.
      </p>
    </div>
  </main>
</template>

<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import IconChurch from '@/Components/Icons/IconChurch.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';

const props = defineProps({
  paroisses: { type: Array, default: () => [] },
});

function choisir(slug) {
  localStorage.setItem('paroisses_paroisse_slug', slug);
  router.visit(route('paroisse.show', slug));
}
</script>
