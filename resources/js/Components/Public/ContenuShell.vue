<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { accentVars } from '@/Composables/accent';

const props = defineProps({
  paroisse: { type: Object, required: true },
  eyebrow: { type: String, default: '' },
  title: { type: String, required: true },
  pages: { type: Array, default: () => [] },
});

const cssVars = computed(() => accentVars(props.paroisse.couleur_principale));
</script>

<template>
  <Head :title="`${title} — ${paroisse.nom}`" />

  <main class="min-h-screen bg-cream-50 px-4 py-8 dark:bg-gray-950 sm:px-6 sm:py-12" :style="cssVars">
    <div class="mx-auto max-w-3xl">
      <Link
        :href="route('paroisse.show', paroisse.slug)"
        class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        {{ paroisse.nom }}
      </Link>

      <nav class="mt-2 flex flex-wrap gap-2" aria-label="Prier et découvrir">
        <Link
          :href="route('paroisse.prieres', paroisse.slug)"
          class="inline-flex min-h-11 items-center rounded-full border border-cream-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          Prières
        </Link>
        <Link
          :href="route('paroisse.chapelet', paroisse.slug)"
          class="inline-flex min-h-11 items-center rounded-full border border-cream-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          Chapelet
        </Link>
        <Link
          v-for="page in pages"
          :key="page.slug"
          :href="route('paroisse.decouvrir', [paroisse.slug, page.slug])"
          class="inline-flex min-h-11 items-center rounded-full border border-cream-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        >
          {{ page.titre }}
        </Link>
      </nav>

      <header class="mb-8 mt-6">
        <p v-if="eyebrow" class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">{{ eyebrow }}</p>
        <h1 class="mt-2 font-display text-4xl text-gray-900 dark:text-white sm:text-5xl">{{ title }}</h1>
      </header>

      <slot />
    </div>
  </main>
</template>
