<script setup>
import { ref } from 'vue';

defineProps({
  sms: { type: String, required: true },
  verification: { type: Object, required: true },
});

const ouvert = ref(false);

const ETATS = {
  ok: { symbole: '✓', classes: 'text-green-700 dark:text-green-300' },
  ko: { symbole: '✗', classes: 'text-red-700 dark:text-red-300' },
  inconnu: { symbole: '?', classes: 'text-amber-700 dark:text-amber-300' },
};
</script>

<template>
  <div class="mt-2 rounded-xl border p-3 text-sm" :class="verification.statut === 'concordant' ? 'border-green-300 bg-green-50 dark:border-green-800 dark:bg-green-950/30' : 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/30'">
    <button type="button" class="flex min-h-11 w-full items-center justify-between gap-2 text-left font-semibold" :aria-expanded="ouvert" @click="ouvert = !ouvert">
      <span :class="verification.statut === 'concordant' ? 'text-green-900 dark:text-green-200' : 'text-amber-900 dark:text-amber-200'">
        {{ verification.statut === 'concordant' ? 'SMS concordant' : 'SMS à vérifier' }}
      </span>
      <span class="text-xs font-normal text-gray-700 dark:text-gray-300">{{ ouvert ? 'Masquer' : 'Détails' }}</span>
    </button>
    <div v-if="ouvert" class="mt-2 space-y-2">
      <ul class="space-y-1">
        <li v-for="point in verification.points" :key="point.libelle" class="flex gap-2">
          <span class="w-4 shrink-0 font-bold" :class="ETATS[point.etat].classes" aria-hidden="true">{{ ETATS[point.etat].symbole }}</span>
          <span class="text-gray-900 dark:text-gray-100"><strong>{{ point.libelle }} :</strong> {{ point.detail }}</span>
        </li>
      </ul>
      <p class="whitespace-pre-line rounded-lg bg-white p-2 font-mono text-xs text-gray-900 dark:bg-gray-900 dark:text-gray-100">{{ sms }}</p>
      <p class="text-xs text-gray-700 dark:text-gray-300">Ce SMS est collé par le fidèle : confirmez toujours avec le SMS reçu sur le téléphone de la paroisse.</p>
    </div>
  </div>
</template>
