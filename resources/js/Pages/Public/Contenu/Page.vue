<script setup>
import ContenuShell from '@/Components/Public/ContenuShell.vue';

defineProps({
  paroisse: { type: Object, required: true },
  page: { type: Object, required: true },
  pages: { type: Array, default: () => [] },
});
</script>

<template>
  <ContenuShell :paroisse="paroisse" eyebrow="Découvrir" :title="page.titre" :pages="pages">
    <article class="rounded-3xl border border-cream-300 bg-white p-6 shadow-soft dark:border-gray-700 dark:bg-gray-900">
      <p class="whitespace-pre-line text-base leading-7 text-gray-800 dark:text-gray-200">{{ page.corps }}</p>
    </article>
  </ContenuShell>
</template>
