<script setup>
import { computed } from 'vue';
import CarteGraphique from '@/Components/Stats/CarteGraphique.vue';
import ChartCanvas from '@/Components/Stats/ChartCanvas.vue';
import { avecAlpha, nombre, useStatsTheme } from '@/Composables/useStatsTheme';

const props = defineProps({
  titre: { type: String, required: true },
  soustitre: { type: String, default: '' },
  /** Libellés déjà mis en forme (ex. « 28/11 »). */
  libelles: { type: Array, required: true },
  /** [{ nom, valeurs }] : une courbe par série. */
  series: { type: Array, required: true },
  description: { type: String, required: true },
  remplir: { type: Boolean, default: true },
});

const { theme } = useStatsTheme();

const vide = computed(() => props.series.every((serie) => serie.valeurs.every((valeur) => valeur === 0)));

const donnees = computed(() => ({
  labels: props.libelles,
  datasets: props.series.map((serie, index) => ({
    label: serie.nom,
    data: serie.valeurs,
    borderColor: theme.value.palette[index] ?? 'currentColor',
    backgroundColor: avecAlpha(theme.value.palette[index] ?? 'currentColor'),
    fill: props.remplir && index === 0,
    tension: 0.3,
    borderWidth: 2.5,
    pointRadius: props.libelles.length > 40 ? 0 : 3,
    pointHoverRadius: 5,
  })),
}));

const options = computed(() => ({ plugins: { legend: { display: props.series.length > 1 } } }));
const colonnes = computed(() => ['Date', ...props.series.map((serie) => serie.nom)]);
const lignes = computed(() => props.libelles.map((libelle, i) => [libelle, ...props.series.map((serie) => nombre(serie.valeurs[i]))]));
</script>

<template>
  <CarteGraphique :titre="titre" :soustitre="soustitre" :vide="vide" :colonnes="colonnes" :lignes="lignes">
    <template #actions><slot name="actions" /></template>
    <ChartCanvas type="line" :donnees="donnees" :options="options" :description="description" />
  </CarteGraphique>
</template>
