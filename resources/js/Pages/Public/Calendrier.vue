<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import LiturgicalCalendar from '@/Components/Liturgy/LiturgicalCalendar.vue';
import { accentVars } from '@/Composables/accent';

const props = defineProps({
  paroisse: { type: Object, required: true },
  calendrier: { type: Object, required: true },
  horaires: { type: Array, default: () => [] },
});

const cssVars = computed(() => accentVars(props.paroisse.couleur_principale));
const baseUrl = computed(() => route('paroisse.calendrier', props.paroisse.slug));

function lecturesUrl(date) {
  return route('paroisse.lectures', { paroisse: props.paroisse.slug, date });
}
</script>

<template>
  <Head :title="`Calendrier liturgique — ${paroisse.nom}`" />

  <main class="min-h-screen bg-cream-50 px-4 py-8 dark:bg-gray-950 sm:px-6 sm:py-12" :style="cssVars">
    <div class="mx-auto max-w-7xl">
      <Link
        :href="route('paroisse.show', paroisse.slug)"
        class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        {{ paroisse.nom }}
      </Link>

      <header class="mb-6 mt-2">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">Année liturgique</p>
        <h1 class="mt-2 font-display text-4xl text-gray-900 dark:text-white sm:text-5xl">Calendrier liturgique</h1>
      </header>

      <LiturgicalCalendar
        :calendrier="calendrier"
        :horaires="horaires"
        :base-url="baseUrl"
        :lectures-url="lecturesUrl"
      />
    </div>
  </main>
</template>
