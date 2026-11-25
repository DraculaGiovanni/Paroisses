<template>
  <Link
    :href="href"
    :class="[
      'flex h-16 min-h-11 flex-col items-center justify-center gap-1 px-1 text-[11px] touch-target',
      active
        ? 'text-accent'
        : 'text-gray-500 dark:text-gray-400'
    ]"
  >
    <slot />
  </Link>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
  href: {
    type: String,
    required: true,
  },
  active: {
    type: Boolean,
    default: false,
  },
});
</script>
