<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
  /** @type {{ url: string, position: number }[]} */
  slides: { type: Array, default: () => [] },
  /** Défilement automatique : réglé par l'administration de la paroisse. */
  actif: { type: Boolean, default: true },
  /** Durée d'affichage de chaque image, en secondes. */
  intervalle: { type: Number, default: 6 },
});

const index = ref(0);
const mouvementReduit = ref(false);
const nombre = computed(() => props.slides.length);
const defile = computed(() => props.actif && nombre.value > 1 && !mouvementReduit.value);
let minuteur = null;

function arreter() {
  clearInterval(minuteur);
  minuteur = null;
}

function demarrer() {
  arreter();

  if (!defile.value) {
    index.value = 0;

    return;
  }

  minuteur = setInterval(() => {
    // Rien ne bouge quand l'onglet est caché : on reprend là où on s'est arrêté.
    if (!document.hidden) {
      index.value = (index.value + 1) % nombre.value;
    }
  }, Math.max(3, props.intervalle) * 1000);
}

onMounted(() => {
  // Les personnes qui ont réduit les animations sur leur appareil gardent une image fixe.
  mouvementReduit.value = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
  demarrer();
});

watch([defile, () => props.intervalle, nombre], demarrer);
onBeforeUnmount(arreter);

// Fondu enchaîné + très léger zoom continu : le défilement reste doux, sans à-coup.
const styleSlide = (slide, position) => ({
  objectPosition: `50% ${slide.position ?? 50}%`,
  opacity: position === index.value ? 1 : 0,
  transform: defile.value && position === index.value ? 'scale(1.06)' : 'scale(1)',
  transition: defile.value
    ? `opacity 1.6s ease-in-out, transform ${Math.max(3, props.intervalle) + 2}s linear`
    : 'none',
});
</script>

<template>
  <div v-if="nombre > 0" class="absolute inset-0 overflow-hidden" aria-hidden="true">
    <img
      v-for="(slide, position) in slides"
      :key="slide.url"
      :src="slide.url"
      alt=""
      :loading="position === 0 ? 'eager' : 'lazy'"
      :fetchpriority="position === 0 ? 'high' : 'auto'"
      decoding="async"
      :style="styleSlide(slide, position)"
      class="absolute inset-0 h-full w-full object-cover will-change-[opacity,transform]"
    />
  </div>
</template>
