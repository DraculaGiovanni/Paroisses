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
  nomSerie: { type: String, default: 'Total' },
  description: { type: String, required: true },
  /** Barres horizontales : à préférer dès que les libellés sont longs (paroisses, fonctionnalités). */
  horizontal: { type: Boolean, default: false },
  couleur: { type: Number, default: 0 },
});

const { theme } = useStatsTheme();
const vide = computed(() => props.valeurs.every((valeur) => valeur === 0));

const donnees = computed(() => ({
  labels: props.libelles,
  datasets: [{
    label: props.nomSerie,
    data: props.valeurs,
    backgroundColor: theme.value.palette[props.couleur] ?? 'currentColor',
    borderRadius: 6,
    maxBarThickness: props.horizontal ? 22 : 36,
  }],
}));

const options = computed(() => ({
  indexAxis: props.horizontal ? 'y' : 'x',
  plugins: { legend: { display: false } },
  scales: props.horizontal
    ? { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { ticks: { autoSkip: false, callback(valeur) { const texte = String(this.getLabelForValue(valeur)); return texte.length > 22 ? `${texte.slice(0, 21)}…` : texte; } }, grid: { display: false } } }
    : {},
}));

const hauteur = computed(() => (props.horizontal ? Math.max(200, props.libelles.length * 34 + 30) : 240));
const colonnes = computed(() => ['Libellé', props.nomSerie]);
const lignes = computed(() => props.libelles.map((libelle, i) => [libelle, nombre(props.valeurs[i])]));
</script>

<template>
  <CarteGraphique :titre="titre" :soustitre="soustitre" :vide="vide" :colonnes="colonnes" :lignes="lignes">
    <template #actions><slot name="actions" /></template>
    <ChartCanvas type="bar" :donnees="donnees" :options="options" :hauteur="hauteur" :description="description" />
  </CarteGraphique>
</template>
