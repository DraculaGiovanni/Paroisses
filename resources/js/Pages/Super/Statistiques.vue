<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import CarteGraphique from '@/Components/Stats/CarteGraphique.vue';
import GraphiqueLigne from '@/Components/Stats/GraphiqueLigne.vue';
import GraphiqueBarres from '@/Components/Stats/GraphiqueBarres.vue';
import GraphiqueDonut from '@/Components/Stats/GraphiqueDonut.vue';
import HeatmapSemaine from '@/Components/Stats/HeatmapSemaine.vue';
import { nombre } from '@/Composables/useStatsTheme';

const props = defineProps({
  stats: { type: Object, required: true },
});

const PERIODES = [
  { valeur: 30, libelle: '30 jours' },
  { valeur: 90, libelle: '90 jours' },
  { valeur: 365, libelle: '12 mois' },
];

const jour = (iso) => new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', timeZone: 'UTC' }).format(new Date(`${iso}T12:00:00Z`));
const semaine = (iso) => `Sem. du ${jour(iso)}`;
const mois = (valeur) => new Intl.DateTimeFormat('fr-FR', { month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${valeur}-15T12:00:00Z`));

const FORMATS = { jour, semaine, mois };

const kpis = computed(() => [
  { cle: 'utilisateurs_total', libelle: 'Utilisateurs', aide: 'Comptes réels' },
  { cle: 'nouveaux_sur_periode', libelle: 'Nouveaux inscrits', aide: `Sur ${props.stats.periode} jours` },
  { cle: 'dau', libelle: 'Actifs aujourd\'hui', aide: 'DAU' },
  { cle: 'wau', libelle: 'Actifs sur 7 jours', aide: 'WAU' },
  { cle: 'mau', libelle: 'Actifs sur 30 jours', aide: 'MAU' },
  { cle: 'connexions_sur_periode', libelle: 'Connexions', aide: `Sur ${props.stats.periode} jours` },
]);

const evolution = computed(() => ({
  libelles: props.stats.evolution_utilisateurs.labels.map(jour),
  series: [{ nom: 'Utilisateurs', valeurs: props.stats.evolution_utilisateurs.valeurs }],
}));

// Nouveaux inscrits : jour, semaine ou mois.
const echelleInscrits = ref('jour');
const inscrits = computed(() => {
  const donnees = props.stats.inscrits[echelleInscrits.value];

  return { libelles: donnees.labels.map(FORMATS[echelleInscrits.value]), valeurs: donnees.valeurs };
});

// Activité : DAU, WAU ou MAU.
const echelleActivite = ref('dau');
const ECHELLES_ACTIVITE = [
  { cle: 'dau', libelle: 'Par jour', format: 'jour', nom: 'Actifs du jour (DAU)' },
  { cle: 'wau', libelle: 'Par semaine', format: 'semaine', nom: 'Actifs de la semaine (WAU)' },
  { cle: 'mau', libelle: 'Par mois', format: 'mois', nom: 'Actifs du mois (MAU)' },
];
const activite = computed(() => {
  const echelle = ECHELLES_ACTIVITE.find((e) => e.cle === echelleActivite.value);
  const donnees = props.stats.activite[echelle.cle];

  return { libelles: donnees.labels.map(FORMATS[echelle.format]), series: [{ nom: echelle.nom, valeurs: donnees.valeurs }] };
});

const connexions = computed(() => ({
  libelles: props.stats.connexions_par_jour.labels.map(jour),
  valeurs: props.stats.connexions_par_jour.valeurs,
}));

const roles = computed(() => ({ libelles: props.stats.roles.map((r) => r.libelle), valeurs: props.stats.roles.map((r) => r.valeur) }));
const paroisses = computed(() => ({ libelles: props.stats.paroisses_utilisateurs.map((p) => p.libelle), valeurs: props.stats.paroisses_utilisateurs.map((p) => p.valeur) }));
const fonctionnalites = computed(() => ({ libelles: props.stats.fonctionnalites.map((f) => f.libelle), valeurs: props.stats.fonctionnalites.map((f) => f.valeur) }));
const maxActifs = computed(() => Math.max(1, ...props.stats.paroisses_actives.map((p) => p.actifs)));
</script>

<template>
  <Head title="Statistiques" />

  <AdminLayout>
    <PageHeader
      eyebrow="Plateforme"
      title="Statistiques de la plateforme"
      description="Utilisation uniquement : aucune donnée financière n’apparaît ici."
    >
      <template #actions>
        <div class="inline-flex rounded-xl border border-cream-300 bg-white p-1 dark:border-gray-700 dark:bg-gray-900" role="group" aria-label="Période">
          <Link
            v-for="periode in PERIODES"
            :key="periode.valeur"
            :href="route('super.statistiques.index', { periode: periode.valeur })"
            preserve-scroll
            :aria-current="stats.periode === periode.valeur ? 'true' : undefined"
            :class="['inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-semibold transition-colors', stats.periode === periode.valeur ? 'accent-solid' : 'text-gray-800 hover:bg-cream-100 dark:text-gray-200 dark:hover:bg-gray-800']"
          >
            {{ periode.libelle }}
          </Link>
        </div>
      </template>
    </PageHeader>
    <p class="-mt-4 mb-5 text-xs text-gray-700 dark:text-gray-300">Mis à jour le {{ stats.genere_le }} (actualisé toutes les 10 minutes).</p>

    <section aria-label="Chiffres clés" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
      <Card v-for="kpi in kpis" :key="kpi.cle" padding="none" class="border-t-2 border-gold-500">
        <div class="p-4">
          <p class="text-xs font-semibold uppercase tracking-[0.12em] text-gray-700 dark:text-gray-300">{{ kpi.libelle }}</p>
          <p class="mt-2 font-display text-3xl leading-none text-gray-900 dark:text-white">{{ nombre(stats.kpis[kpi.cle]) }}</p>
          <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">{{ kpi.aide }}</p>
        </div>
      </Card>
    </section>

    <div class="mt-6 grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
      <div class="lg:col-span-2">
        <GraphiqueLigne
          titre="Nombre d'utilisateurs"
          :soustitre="`Évolution cumulée sur ${stats.periode} jours`"
          :libelles="evolution.libelles"
          :series="evolution.series"
          description="Courbe de l'évolution du nombre total d'utilisateurs sur la période choisie."
        />
      </div>

      <GraphiqueDonut
        titre="Répartition par rôle"
        soustitre="Fidèles, équipes et administrateurs"
        :libelles="roles.libelles"
        :valeurs="roles.valeurs"
        description="Donut de la répartition des utilisateurs par rôle."
      />

      <GraphiqueBarres
        titre="Nouveaux inscrits"
        :soustitre="echelleInscrits === 'jour' ? '30 derniers jours' : echelleInscrits === 'semaine' ? '12 dernières semaines' : '12 derniers mois'"
        :libelles="inscrits.libelles"
        :valeurs="inscrits.valeurs"
        nom-serie="Nouveaux inscrits"
        description="Barres du nombre de nouveaux inscrits par jour, semaine ou mois."
      >
        <template #actions>
          <div class="inline-flex rounded-lg border border-cream-300 p-0.5 dark:border-gray-700" role="group" aria-label="Échelle des inscriptions">
            <button v-for="echelle in ['jour', 'semaine', 'mois']" :key="echelle" type="button" :aria-pressed="echelleInscrits === echelle" :class="['min-h-9 rounded-md px-3 text-xs font-semibold capitalize', echelleInscrits === echelle ? 'accent-solid' : 'text-gray-800 dark:text-gray-200']" @click="echelleInscrits = echelle">{{ echelle }}</button>
          </div>
        </template>
      </GraphiqueBarres>

      <GraphiqueBarres
        titre="Utilisateurs par paroisse"
        soustitre="Dix premières paroisses, le reste regroupé"
        :libelles="paroisses.libelles"
        :valeurs="paroisses.valeurs"
        nom-serie="Utilisateurs"
        :couleur="1"
        horizontal
        description="Barres horizontales du nombre d'utilisateurs par paroisse."
      />

      <div class="lg:col-span-2">
        <GraphiqueLigne
          titre="Fréquence d'utilisation"
          soustitre="Utilisateurs actifs distincts"
          :libelles="activite.libelles"
          :series="activite.series"
          description="Courbe des utilisateurs actifs par jour, semaine ou mois."
        >
          <template #actions>
            <div class="inline-flex rounded-lg border border-cream-300 p-0.5 dark:border-gray-700" role="group" aria-label="Échelle de l'activité">
              <button v-for="echelle in ECHELLES_ACTIVITE" :key="echelle.cle" type="button" :aria-pressed="echelleActivite === echelle.cle" :class="['min-h-9 rounded-md px-3 text-xs font-semibold', echelleActivite === echelle.cle ? 'accent-solid' : 'text-gray-800 dark:text-gray-200']" @click="echelleActivite = echelle.cle">{{ echelle.libelle }}</button>
            </div>
          </template>
        </GraphiqueLigne>
      </div>

      <GraphiqueBarres
        titre="Connexions"
        :soustitre="`Par jour sur ${stats.periode} jours`"
        :libelles="connexions.libelles"
        :valeurs="connexions.valeurs"
        nom-serie="Connexions"
        :couleur="2"
        description="Barres du nombre de connexions par jour."
      />

      <div class="lg:col-span-2 xl:col-span-3">
        <HeatmapSemaine
          titre="Heures de pointe"
          :soustitre="`Utilisateurs distincts en moyenne, par jour de la semaine et par heure, sur ${stats.periode} jours`"
          :matrice="stats.heatmap.matrice"
          :max="stats.heatmap.max"
        />
      </div>

      <div class="xl:col-span-1">
        <CarteGraphique titre="Paroisses les plus actives" soustitre="Utilisateurs actifs sur 30 jours" :vide="stats.paroisses_actives.length === 0">
          <ol class="space-y-3">
            <li v-for="(paroisse, index) in stats.paroisses_actives" :key="paroisse.nom">
              <div class="flex items-baseline justify-between gap-2 text-sm">
                <span class="min-w-0 truncate font-medium text-gray-900 dark:text-white"><span class="mr-1.5 text-gray-700 dark:text-gray-300">{{ index + 1 }}.</span>{{ paroisse.nom }}</span>
                <span class="shrink-0 tabular-nums text-gray-700 dark:text-gray-300">{{ nombre(paroisse.actifs) }} actifs</span>
              </div>
              <div class="mt-1 h-2 overflow-hidden rounded-full bg-cream-200 dark:bg-gray-700" aria-hidden="true">
                <div class="h-full rounded-full" :style="{ width: `${Math.round((paroisse.actifs / maxActifs) * 100)}%`, backgroundColor: 'var(--stat-2)' }"></div>
              </div>
              <p class="mt-0.5 text-xs text-gray-700 dark:text-gray-300">{{ nombre(paroisse.nouveaux) }} nouveaux inscrits sur 30 jours</p>
            </li>
          </ol>
        </CarteGraphique>
      </div>

      <div class="lg:col-span-1 xl:col-span-2">
        <GraphiqueBarres
          titre="Fonctionnalités les plus utilisées"
          soustitre="Utilisateurs distincts sur la période (hors finances)"
          :libelles="fonctionnalites.libelles"
          :valeurs="fonctionnalites.valeurs"
          nom-serie="Utilisateurs"
          :couleur="2"
          horizontal
          description="Barres horizontales du nombre d'utilisateurs par fonctionnalité."
        />
      </div>
    </div>
  </AdminLayout>
</template>
