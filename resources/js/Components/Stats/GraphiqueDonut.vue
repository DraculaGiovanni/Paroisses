<script setup>
import { computed } from 'vue';
import CarteGraphique from '@/Components/Stats/CarteGraphique.vue';
import ChartCanvas from '@/Components/Stats/ChartCanvas.vue';
import { nombre, useStatsTheme } from '@/Composables/useStatsTheme';

const props = defineProps({
  titre: { type: String, required: true },
  soustitre: { type: String, default: '' },
  libelles: { type: Array, required: true },
  valeurs: { type: Array, required: true },
  description: { type: String, required: true },
});

const { theme } = useStatsTheme();
const total = computed(() => props.valeurs.reduce((somme, valeur) => somme + valeur, 0));
const vide = computed(() => total.value === 0);

const donnees = computed(() => ({
  labels: props.libelles,
  datasets: [{
    data: props.valeurs,
    backgroundColor: props.valeurs.map((_, index) => theme.value.palette[index] ?? 'currentColor'),
    borderWidth: 2,
    borderColor: 'transparent',
    hoverOffset: 6,
  }],
}));

const options = { cutout: '62%' };
const colonnes = ['Rôle', 'Utilisateurs', 'Part'];
const lignes = computed(() => props.libelles.map((libelle, i) => [libelle, nombre(props.valeurs[i]), `${total.value ? Math.round((props.valeurs[i] / total.value) * 100) : 0} %`]));
</script>

<template>
  <CarteGraphique :titre="titre" :soustitre="soustitre" :vide="vide" :colonnes="colonnes" :lignes="lignes">
    <div class="relative">
      <ChartCanvas type="doughnut" :donnees="donnees" :options="options" :hauteur="250" :description="description" />
      <!-- Total au centre : le trou du donut mesure 62 % du diamètre, la légende occupe le bas -->
      <div class="pointer-events-none absolute inset-x-0 top-[38%] -translate-y-1/2 text-center" aria-hidden="true">
        <p class="font-display text-3xl leading-none text-gray-900 dark:text-white">{{ nombre(total) }}</p>
        <p class="text-xs text-gray-700 dark:text-gray-300">au total</p>
      </div>
    </div>
  </CarteGraphique>
</template>
