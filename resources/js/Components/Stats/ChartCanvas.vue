<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
  ArcElement,
  BarController,
  BarElement,
  CategoryScale,
  Chart,
  DoughnutController,
  Filler,
  Legend,
  LineController,
  LineElement,
  LinearScale,
  PointElement,
  Tooltip,
} from 'chart.js';
import { mouvementReduit, nombre, useStatsTheme } from '@/Composables/useStatsTheme';

// Uniquement ce qui sert : le reste de Chart.js n'est pas embarqué.
Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, Legend, LineController, LineElement, LinearScale, PointElement, Tooltip);

const props = defineProps({
  type: { type: String, required: true },
  donnees: { type: Object, required: true },
  options: { type: Object, default: () => ({}) },
  hauteur: { type: Number, default: 240 },
  description: { type: String, required: true },
});

const canvas = ref(null);
const { theme } = useStatsTheme();
let graphique = null;

function optionsFinales() {
  const axes = props.type !== 'doughnut';
  const base = {
    responsive: true,
    maintainAspectRatio: false,
    animation: mouvementReduit() ? false : { duration: 500 },
    interaction: { mode: 'nearest', intersect: props.type === 'doughnut' },
    font: { family: 'Inter, system-ui, sans-serif', size: 12 },
    color: theme.value.texte,
    plugins: {
      legend: { position: 'bottom', labels: { color: theme.value.texte, boxWidth: 12, boxHeight: 12, usePointStyle: true } },
      tooltip: {
        padding: 10,
        callbacks: {
          label: (contexte) => {
            const valeur = contexte.parsed?.y ?? contexte.parsed?.x ?? contexte.parsed;
            const nom = contexte.dataset.label ? `${contexte.dataset.label} : ` : (contexte.label ? `${contexte.label} : ` : '');

            return `${nom}${nombre(valeur)}`;
          },
        },
      },
    },
  };

  if (axes) {
    base.scales = {
      x: { ticks: { color: theme.value.texte, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 }, grid: { display: false } },
      y: { beginAtZero: true, ticks: { color: theme.value.texte, precision: 0 }, grid: { color: theme.value.grille } },
    };
  }

  return fusion(base, props.options);
}

function fusion(base, ajout) {
  const resultat = { ...base };

  for (const [cle, valeur] of Object.entries(ajout)) {
    resultat[cle] = valeur && typeof valeur === 'object' && !Array.isArray(valeur) && typeof base[cle] === 'object'
      ? fusion(base[cle], valeur)
      : valeur;
  }

  return resultat;
}

function dessiner() {
  graphique?.destroy();
  graphique = new Chart(canvas.value, { type: props.type, data: props.donnees, options: optionsFinales() });
}

onMounted(dessiner);
watch(() => props.donnees, dessiner, { deep: true });
watch(theme, dessiner);
onBeforeUnmount(() => graphique?.destroy());
</script>

<template>
  <div class="relative w-full" :style="{ height: `${hauteur}px` }">
    <canvas ref="canvas" role="img" :aria-label="description"></canvas>
  </div>
</template>
