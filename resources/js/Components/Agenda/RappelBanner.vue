<script setup>
import { onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useRappels } from '@/Composables/useRappels';

/**
 * Bannière des rappels déclenchés, visible sur toutes les pages connectées.
 * Le message est toujours écrit en toutes lettres : le son est un confort,
 * jamais le seul signal.
 */
const { actifs, sonsPrets, sonsSouhaites, erreur, demarrer, arreter, activerSons, reporter, terminer } = useRappels();

onMounted(demarrer);
onUnmounted(arreter);
</script>

<template>
  <div class="pointer-events-none fixed inset-x-0 top-20 z-[60] flex flex-col items-center gap-3 px-3">
    <TransitionGroup
      enter-active-class="transition duration-300 motion-reduce:transition-none"
      enter-from-class="-translate-y-3 opacity-0 motion-reduce:translate-y-0"
      leave-active-class="transition duration-200 motion-reduce:transition-none"
      leave-to-class="opacity-0"
    >
      <section
        v-for="rappel in actifs.slice(0, 3)"
        :key="rappel.id"
        class="pointer-events-auto w-full max-w-lg rounded-2xl border-2 border-gold-500 bg-white p-4 shadow-soft-lg dark:bg-gray-900"
        role="alertdialog"
        aria-live="assertive"
        :aria-label="rappel.titre"
      >
        <div class="flex items-start gap-3">
          <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold-500 text-white motion-safe:animate-pulse" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
            </svg>
          </span>
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-gray-900 dark:text-white">{{ rappel.titre }}</p>
            <p class="mt-0.5 text-sm text-gray-800 dark:text-gray-200">{{ rappel.message }}</p>
            <Link :href="rappel.url" class="mt-1 inline-block text-sm font-medium text-accent underline">Voir dans mon agenda</Link>
          </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
          <button
            type="button"
            class="min-h-11 rounded-xl border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-cream-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:border-gray-600 dark:bg-gray-800 dark:text-white"
            @click="reporter(rappel)"
          >
            Répéter dans 5 minutes
          </button>
          <button
            type="button"
            class="min-h-11 rounded-xl bg-accent px-4 text-sm font-semibold text-white hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2"
            @click="terminer(rappel)"
          >
            Terminer
          </button>
          <button
            v-if="!sonsPrets"
            type="button"
            class="min-h-11 rounded-xl px-3 text-sm font-medium text-gray-800 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:text-gray-200"
            @click="activerSons"
          >
            {{ sonsSouhaites ? 'Réactiver les sons' : 'Activer les sons' }}
          </button>
        </div>
      </section>
    </TransitionGroup>

    <p v-if="erreur && actifs.length" class="pointer-events-auto rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800" role="status">{{ erreur }}</p>
  </div>
</template>
