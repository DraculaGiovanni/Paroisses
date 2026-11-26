<script setup>
import { useRealtime } from '@/Composables/useRealtime';

const { nonLues } = useRealtime();
</script>

<template>
  <span
    v-if="nonLues > 0"
    class="inline-flex min-h-7 min-w-7 items-center justify-center rounded-full bg-gold-500 px-2 text-xs font-bold text-white"
    :aria-label="`${nonLues} notification(s) non lue(s)`"
  >
    {{ nonLues }}
  </span>
</template>
