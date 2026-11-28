<script setup>
import Card from '@/Components/UI/Card.vue';

defineProps({
  titre: { type: String, required: true },
  soustitre: { type: String, default: '' },
  vide: { type: Boolean, default: false },
  /** Colonnes du tableau « Voir les données » : liste de libellés. */
  colonnes: { type: Array, default: () => [] },
  /** Lignes du tableau : liste de listes de valeurs. */
  lignes: { type: Array, default: () => [] },
});
</script>

<template>
  <Card class="h-full">
    <div class="flex flex-wrap items-start justify-between gap-2">
      <div class="min-w-0">
        <h3 class="font-display text-xl text-gray-900 dark:text-white">{{ titre }}</h3>
        <p v-if="soustitre" class="text-sm text-gray-700 dark:text-gray-300">{{ soustitre }}</p>
      </div>
      <slot name="actions" />
    </div>

    <p v-if="vide" class="mt-6 rounded-xl border border-dashed border-cream-300 px-4 py-8 text-center text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
      Pas encore de données.
    </p>
    <div v-else class="mt-4">
      <slot />
    </div>

    <details v-if="!vide && colonnes.length" class="mt-4 text-sm">
      <summary class="min-h-11 cursor-pointer py-2 font-semibold text-accent">Voir les données</summary>
      <div class="max-h-64 overflow-auto rounded-xl border border-cream-200 dark:border-gray-700">
        <table class="w-full text-left text-xs text-gray-900 dark:text-gray-100">
          <thead class="bg-cream-100 dark:bg-gray-800">
            <tr><th v-for="colonne in colonnes" :key="colonne" scope="col" class="px-3 py-2 font-semibold">{{ colonne }}</th></tr>
          </thead>
          <tbody class="divide-y divide-cream-200 dark:divide-gray-700">
            <tr v-for="(ligne, index) in lignes" :key="index">
              <td v-for="(cellule, position) in ligne" :key="position" class="px-3 py-1.5 tabular-nums">{{ cellule }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </details>
  </Card>
</template>
