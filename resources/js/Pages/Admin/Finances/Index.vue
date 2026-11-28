<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import CarteGraphique from '@/Components/Stats/CarteGraphique.vue';
import ChartCanvas from '@/Components/Stats/ChartCanvas.vue';
import { nombre, useStatsTheme } from '@/Composables/useStatsTheme';

const props = defineProps({
  finances: { type: Object, required: true },
  periode: { type: Number, required: true },
  sources: { type: Object, required: true },
});

const { theme } = useStatsTheme();

const PERIODES = [
  { valeur: 6, libelle: '6 mois' },
  { valeur: 12, libelle: '12 mois' },
  { valeur: 24, libelle: '24 mois' },
];

const fcfa = (valeur) => `${nombre(valeur)} FCFA`;
const mois = (valeur) => new Intl.DateTimeFormat('fr-FR', { month: 'short', year: '2-digit', timeZone: 'UTC' }).format(new Date(`${valeur}-15T12:00:00Z`));

const cles = computed(() => Object.keys(props.sources));
const libelles = computed(() => props.finances.mois.map(mois));
const vide = computed(() => props.finances.total === 0);

const variation = computed(() => {
  const { total_mois_courant: courant, total_mois_precedent: precedent } = props.finances;

  if (precedent === 0) {
    return courant === 0 ? 'Stable' : 'Nouveau ce mois-ci';
  }

  const pourcent = Math.round(((courant - precedent) / precedent) * 100);

  return `${pourcent >= 0 ? '+' : ''}${pourcent} % par rapport au mois précédent`;
});

const kpis = computed(() => [
  { libelle: `Total sur ${props.periode} mois`, valeur: fcfa(props.finances.total), aide: 'Montants confirmés' },
  { libelle: 'Ce mois-ci', valeur: fcfa(props.finances.total_mois_courant), aide: variation.value },
  { libelle: 'Dons à vérifier', valeur: nombre(props.finances.a_verifier.dons), aide: 'Pas encore comptés' },
  { libelle: 'Offrandes de messe à vérifier', valeur: nombre(props.finances.a_verifier.intentions), aide: 'Preuves à examiner' },
]);

const donneesBarres = computed(() => ({
  labels: libelles.value,
  datasets: cles.value.map((cle, index) => ({
    label: props.sources[cle],
    data: props.finances.series[cle],
    backgroundColor: theme.value.palette[index] ?? 'currentColor',
    borderRadius: 4,
    maxBarThickness: 36,
  })),
}));
const optionsBarres = { scales: { x: { stacked: true }, y: { stacked: true } } };

const donneesDonut = computed(() => ({
  labels: cles.value.map((cle) => props.sources[cle]),
  datasets: [{
    data: cles.value.map((cle) => props.finances.totaux[cle]),
    backgroundColor: cles.value.map((_, index) => theme.value.palette[index] ?? 'currentColor'),
    borderWidth: 2,
    borderColor: 'transparent',
  }],
}));

const colonnesTableau = computed(() => ['Mois', ...cles.value.map((cle) => props.sources[cle]), 'Total']);
const lignesTableau = computed(() => props.finances.mois.map((valeur, i) => {
  const ligne = cles.value.map((cle) => props.finances.series[cle][i]);

  return [mois(valeur), ...ligne.map(nombre), nombre(ligne.reduce((a, b) => a + b, 0))];
}));
const colonnesDonut = ['Source', 'Montant'];
const lignesDonut = computed(() => cles.value.map((cle) => [props.sources[cle], fcfa(props.finances.totaux[cle])]));
</script>

<template>
  <Head title="Finances" />

  <AdminLayout>
    <PageHeader
      eyebrow="Finances"
      title="Vue d’ensemble"
      description="Seuls les montants confirmés sont comptés. Ces chiffres ne concernent que votre paroisse."
    >
      <template #actions>
        <div class="inline-flex rounded-xl border border-cream-300 bg-white p-1 dark:border-gray-700 dark:bg-gray-900" role="group" aria-label="Période">
          <Link
            v-for="option in PERIODES"
            :key="option.valeur"
            :href="route('admin.finances.index', { mois: option.valeur })"
            preserve-scroll
            :aria-current="periode === option.valeur ? 'true' : undefined"
            :class="['inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-semibold transition-colors', periode === option.valeur ? 'accent-solid' : 'text-gray-800 hover:bg-cream-100 dark:text-gray-200 dark:hover:bg-gray-800']"
          >
            {{ option.libelle }}
          </Link>
        </div>
      </template>
    </PageHeader>
    <p class="-mt-4 mb-5 text-xs text-gray-700 dark:text-gray-300">Calculé le {{ finances.genere_le }}.</p>

    <section aria-label="Chiffres clés" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
      <Card v-for="kpi in kpis" :key="kpi.libelle" padding="none" class="border-t-2 border-gold-500">
        <div class="p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.12em] text-gray-700 dark:text-gray-300">{{ kpi.libelle }}</p>
          <p class="mt-2 font-display text-2xl leading-tight text-gray-900 dark:text-white">{{ kpi.valeur }}</p>
          <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">{{ kpi.aide }}</p>
        </div>
      </Card>
    </section>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
      <div class="lg:col-span-2">
        <CarteGraphique titre="Recettes par mois" soustitre="Par source, en FCFA" :vide="vide" :colonnes="colonnesTableau" :lignes="lignesTableau">
          <ChartCanvas type="bar" :donnees="donneesBarres" :options="optionsBarres" :hauteur="280" description="Barres empilées des recettes mensuelles par source : quêtes, denier du culte, dons et offrandes de messe." />
        </CarteGraphique>
      </div>

      <CarteGraphique titre="Répartition" :soustitre="`Sur ${periode} mois`" :vide="vide" :colonnes="colonnesDonut" :lignes="lignesDonut">
        <ChartCanvas type="doughnut" :donnees="donneesDonut" :options="{ cutout: '62%' }" :hauteur="280" description="Donut de la répartition des recettes par source." />
      </CarteGraphique>

      <div class="lg:col-span-3">
        <CarteGraphique titre="Objectifs des dons" soustitre="Causes actives avec un objectif" :vide="finances.objectifs.length === 0">
          <ul class="grid gap-4 md:grid-cols-2">
            <li v-for="cause in finances.objectifs" :key="cause.id">
              <div class="flex items-baseline justify-between gap-2 text-sm">
                <span class="min-w-0 truncate font-medium text-gray-900 dark:text-white">{{ cause.titre }}</span>
                <span class="shrink-0 tabular-nums text-gray-700 dark:text-gray-300">{{ cause.pourcentage }} %</span>
              </div>
              <div class="mt-1 h-2.5 overflow-hidden rounded-full bg-cream-200 dark:bg-gray-700" role="progressbar" :aria-valuenow="cause.pourcentage" aria-valuemin="0" aria-valuemax="100" :aria-label="`Objectif ${cause.titre}`">
                <div class="h-full rounded-full" :style="{ width: `${cause.pourcentage}%`, backgroundColor: 'var(--stat-2)' }"></div>
              </div>
              <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">{{ fcfa(cause.collecte) }} sur {{ fcfa(cause.objectif) }}</p>
            </li>
          </ul>
        </CarteGraphique>
      </div>
    </div>
  </AdminLayout>
</template>
