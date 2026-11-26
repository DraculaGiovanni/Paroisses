<script setup>
import { computed } from 'vue';
import ContenuShell from '@/Components/Public/ContenuShell.vue';

const props = defineProps({
  paroisse: { type: Object, required: true },
  mysteres: { type: Array, default: () => [] },
  slug_du_jour: { type: String, required: true },
});

const duJour = computed(() => props.mysteres.find((serie) => serie.slug === props.slug_du_jour));
const autres = computed(() => props.mysteres.filter((serie) => serie.slug !== props.slug_du_jour));
</script>

<template>
  <ContenuShell :paroisse="paroisse" eyebrow="Prier" title="Chapelet">
    <section v-if="duJour" class="rounded-3xl border-2 border-accent bg-white p-6 shadow-soft dark:bg-gray-900" aria-labelledby="mysteres-du-jour">
      <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">À méditer aujourd'hui</p>
      <h2 id="mysteres-du-jour" class="mt-1 font-display text-2xl text-gray-900 dark:text-white">{{ duJour.titre }}</h2>
      <ol class="mt-4 list-decimal space-y-2 pl-5 text-base text-gray-800 dark:text-gray-200">
        <li v-for="ligne in duJour.corps.split('\n')" :key="ligne">{{ ligne }}</li>
      </ol>
    </section>

    <section v-for="serie in autres" :key="serie.slug" class="mt-6 rounded-3xl border border-cream-300 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
      <h2 class="font-display text-xl text-gray-900 dark:text-white">{{ serie.titre }}</h2>
      <ol class="mt-3 list-decimal space-y-1 pl-5 text-sm text-gray-700 dark:text-gray-300">
        <li v-for="ligne in serie.corps.split('\n')" :key="ligne">{{ ligne }}</li>
      </ol>
    </section>
  </ContenuShell>
</template>
