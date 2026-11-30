<script setup>
import { ref } from 'vue';

const props = defineProps({
  dossier: { type: String, default: '' },
  profondeur: { type: Number, default: 0 },
});

const emit = defineEmits(['ouvrir']);

const elements = ref(null);
const ouverts = ref({});
const erreur = ref('');

async function charger() {
  try {
    const { data } = await window.axios.get(route('support.code.arborescence'), { params: { dossier: props.dossier } });
    elements.value = data.elements;
  } catch (e) {
    erreur.value = e.response?.data?.message ?? 'Chargement impossible.';
  }
}

function basculer(element) {
  if (!element.ouvrable) {
    return;
  }
  ouverts.value = { ...ouverts.value, [element.chemin]: !ouverts.value[element.chemin] };
}

const interdit = (element) => element.type === 'dossier' && !element.ouvrable;

charger();
</script>

<template>
  <ul class="text-sm" :class="profondeur ? 'ml-3 border-l border-cream-300 pl-2 dark:border-gray-700' : ''">
    <li v-if="erreur" class="px-2 py-1 text-red-700 dark:text-red-300">{{ erreur }}</li>
    <li v-else-if="elements === null" class="px-2 py-1 text-gray-700 dark:text-gray-300">Chargement…</li>
    <li v-for="element in elements" :key="element.chemin">
      <button
        v-if="element.type === 'dossier'"
        type="button"
        class="flex min-h-9 w-full items-center gap-2 rounded-lg px-2 text-left hover:bg-cream-100 dark:hover:bg-gray-800"
        :class="interdit(element) ? 'cursor-not-allowed text-gray-500 dark:text-gray-500' : 'text-gray-900 dark:text-gray-100'"
        :disabled="interdit(element)"
        :aria-expanded="Boolean(ouverts[element.chemin])"
        @click="basculer(element)"
      >
        <span aria-hidden="true" class="w-3 text-xs">{{ ouverts[element.chemin] ? '▾' : '▸' }}</span>
        <span class="min-w-0 flex-1 truncate">{{ element.nom }}</span>
        <svg v-if="interdit(element)" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-label="Interdit"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4" /></svg>
      </button>
      <button
        v-else
        type="button"
        class="flex min-h-9 w-full items-center gap-2 rounded-lg px-2 text-left hover:bg-cream-100 dark:hover:bg-gray-800"
        :class="element.niveau === 'C' ? 'text-gray-500 dark:text-gray-400' : 'text-gray-900 dark:text-gray-100'"
        @click="emit('ouvrir', element)"
      >
        <span class="min-w-0 flex-1 truncate">{{ element.nom }}</span>
        <span
          class="shrink-0 rounded px-1.5 text-[10px] font-bold"
          :class="{
            A: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
            B: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
            L: 'bg-sky-100 text-sky-800 dark:bg-sky-900/30 dark:text-sky-300',
          }[element.niveau] ?? 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300'"
          :title="{ A: 'Modifiable en ligne', B: 'Correction par GitHub', L: 'Lecture seule' }[element.niveau] ?? 'Interdit'"
        >{{ element.niveau }}</span>
      </button>
      <ArbreCode v-if="element.type === 'dossier' && ouverts[element.chemin]" :dossier="element.chemin" :profondeur="profondeur + 1" @ouvrir="emit('ouvrir', $event)" />
    </li>
  </ul>
</template>
