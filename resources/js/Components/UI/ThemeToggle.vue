<template>
  <button
    type="button"
    :aria-label="label"
    :title="label"
    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-700 transition-colors hover:bg-cream-100 focus:outline-none focus:ring-2 focus:ring-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
    @click="basculer"
  >
    <svg
      v-if="estSombre"
      class="h-5 w-5"
      fill="none"
      viewBox="0 0 24 24"
      stroke="currentColor"
      stroke-width="1.8"
      aria-hidden="true"
    >
      <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36l-1.42 1.42M7.06 16.94l-1.42 1.42m12.72 0l-1.42-1.42M7.06 7.06L5.64 5.64M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
    </svg>
    <svg
      v-else
      class="h-5 w-5"
      fill="none"
      viewBox="0 0 24 24"
      stroke="currentColor"
      stroke-width="1.8"
      aria-hidden="true"
    >
      <path stroke-linecap="round" stroke-linejoin="round" d="M20.35 14.5A8.5 8.5 0 019.5 3.65a8.5 8.5 0 1010.85 10.85z" />
    </svg>
  </button>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { currentTheme, toggleTheme } from '@/theme';

const estSombre = ref(false);
const label = computed(() => estSombre.value ? 'Passer en mode clair' : 'Passer en mode sombre');

onMounted(() => {
  estSombre.value = currentTheme() === 'dark';
});

function basculer() {
  estSombre.value = toggleTheme() === 'dark';
}
</script>
