<script setup>
import ContenuShell from '@/Components/Public/ContenuShell.vue';

defineProps({
  paroisse: { type: Object, required: true },
  prieres: { type: Array, default: () => [] },
});
</script>

<template>
  <ContenuShell :paroisse="paroisse" eyebrow="Prier" title="Prières">
    <div class="space-y-4">
      <details
        v-for="priere in prieres"
        :id="priere.slug"
        :key="priere.slug"
        class="group rounded-3xl border border-cream-300 bg-white shadow-soft dark:border-gray-700 dark:bg-gray-900"
      >
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 font-display text-xl text-gray-900 dark:text-white">
          {{ priere.titre }}
          <svg class="h-4 w-4 shrink-0 transition-transform duration-300 group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </summary>
        <p class="whitespace-pre-line px-5 pb-5 text-base leading-7 text-gray-800 dark:text-gray-200">{{ priere.corps }}</p>
      </details>
    </div>
  </ContenuShell>
</template>
