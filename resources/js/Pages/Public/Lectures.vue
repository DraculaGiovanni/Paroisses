<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { accentVars } from '@/Composables/accent';

const props = defineProps({
  paroisse: { type: Object, required: true },
  date: { type: String, required: true },
  jour: { type: Object, required: true },
  lectures: { type: Object, default: null },
  source: { type: Object, required: true },
});

const MOIS = [
  'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
  'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
];
const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

const cssVars = computed(() => accentVars(props.paroisse.couleur_principale));
const dateLongue = computed(() => {
  const [y, m, d] = props.date.split('-').map(Number);
  const date = new Date(y, m - 1, d);
  return `${JOURS[date.getDay()]} ${d} ${MOIS[m - 1]} ${y}`;
});
</script>

<template>
  <Head :title="`Lectures du jour — ${paroisse.nom}`" />

  <main class="min-h-screen bg-cream-50 px-4 py-8 dark:bg-gray-950 sm:px-6 sm:py-12" :style="cssVars">
    <div class="mx-auto max-w-3xl">
      <Link
        :href="route('paroisse.calendrier', { paroisse: paroisse.slug, mois: date.slice(0, 7) })"
        class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        Calendrier liturgique
      </Link>

      <header class="mb-8 mt-2">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">Lectures du jour</p>
        <h1 class="mt-2 font-display text-4xl capitalize text-gray-900 dark:text-white">{{ dateLongue }}</h1>
        <p class="mt-3 flex flex-wrap items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
          <span class="h-3 w-3 rounded-full border border-black/20" :style="{ backgroundColor: jour.color.hex }" aria-hidden="true" />
          <span class="font-semibold">{{ lectures?.name || jour.main_name }}</span>
          <span>— {{ jour.season_label }} · Couleur : {{ jour.color.label }}</span>
        </p>
      </header>

      <template v-if="lectures">
        <p v-if="lectures.stale" class="mb-6 rounded-xl border border-cream-300 bg-white p-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
          Texte enregistré précédemment : le service de lectures est momentanément injoignable.
        </p>

        <article
          v-for="(lecture, index) in lectures.readings"
          :key="lecture.type + index"
          class="mb-6 rounded-3xl border border-cream-300 bg-white p-6 shadow-soft dark:border-gray-700 dark:bg-gray-900"
        >
          <h2 class="font-display text-2xl text-gray-900 dark:text-white">{{ lecture.title }}</h2>
          <p v-if="lecture.reference" class="mt-1 text-sm font-semibold text-accent">{{ lecture.reference }}</p>
          <div class="reading-text mt-4 space-y-3 text-base leading-7 text-gray-800 dark:text-gray-200" v-html="lecture.content" />
        </article>
      </template>

      <p
        v-else
        class="rounded-3xl border border-dashed border-cream-400 bg-white p-6 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
      >
        Les lectures de ce jour ne sont pas disponibles pour le moment. Vous pouvez les consulter directement sur
        <a :href="source.url" class="font-semibold text-accent underline" target="_blank" rel="noopener noreferrer">{{ source.nom }}</a>.
      </p>

      <p class="mt-8 text-xs text-gray-500 dark:text-gray-400">
        Source :
        <a :href="source.url" class="underline" target="_blank" rel="noopener noreferrer">{{ source.nom }} — Association Épiscopale Liturgique pour les pays Francophones</a>.
        Textes affichés ici uniquement pour la journée consultée.
      </p>
    </div>
  </main>
</template>
