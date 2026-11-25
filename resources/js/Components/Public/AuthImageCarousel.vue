<template>
  <div class="absolute inset-0 overflow-hidden bg-spiritual-900" aria-hidden="true">
    <img
      v-for="(image, index) in images"
      :key="image"
      :src="image"
      alt=""
      class="absolute inset-0 h-full w-full object-cover transition-opacity duration-700"
      :class="index === actif ? 'opacity-100' : 'opacity-0'"
    />
    <div class="absolute inset-0 bg-spiritual-950/70"></div>
  </div>

  <div v-if="images.length > 1" class="absolute bottom-8 left-12 z-10 flex items-center gap-2">
    <button
      v-for="(image, index) in images"
      :key="image"
      type="button"
      class="h-2 rounded-full transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-gold-400"
      :class="index === actif ? 'w-8 bg-gold-400' : 'w-2 bg-white/50 hover:bg-white/80'"
      :aria-label="`Afficher l'image ${index + 1}`"
      :aria-current="index === actif ? 'true' : undefined"
      @click="actif = index"
    ></button>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
  images: {
    type: Array,
    default: () => ['/image/t%C3%A9l%C3%A9chargement.jpg'],
  },
});

const actif = ref(0);
let intervalle = null;

onMounted(() => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (reduceMotion || props.images.length < 2) {
    return;
  }

  intervalle = window.setInterval(() => {
    actif.value = (actif.value + 1) % props.images.length;
  }, 5000);
});

onUnmounted(() => {
  if (intervalle !== null) {
    window.clearInterval(intervalle);
  }
});
</script>
