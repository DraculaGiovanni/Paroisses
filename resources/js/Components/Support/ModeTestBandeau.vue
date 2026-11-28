<script setup>
import { usePage, router } from '@inertiajs/vue3';

const page = usePage();

function quitter() {
  router.post(route('mode-test.quitter'));
}
</script>

<template>
  <div
    v-if="page.props.mode_test"
    role="status"
    class="sticky top-0 z-[60] flex flex-wrap items-center justify-center gap-3 bg-amber-500 px-4 py-2 text-sm font-semibold text-gray-900"
  >
    <span>Mode test : vous agissez avec le compte de test. Tout est journalisé.</span>
    <button type="button" class="min-h-9 rounded-lg bg-gray-900 px-4 text-white hover:bg-gray-700" @click="quitter">Quitter le mode test</button>
  </div>
</template>
