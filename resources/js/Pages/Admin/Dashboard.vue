<template>
  <Head title="Tableau de bord" />

  <AdminLayout>
    <PageHeader
      eyebrow="Vue d'ensemble"
      title="Tableau de bord"
      :description="$page.props.paroisse ? `Activité de ${$page.props.paroisse.nom}` : 'Bienvenue dans l’administration'"
    />

    <!-- Chiffres clés : une seule information par carte -->
    <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
      <StatCard
        title="Annonces publiées"
        :value="stats.annonces_publiees"
        icon="megaphone"
        color="spiritual"
      />
      <StatCard
        title="Programmées"
        :value="stats.annonces_programmees"
        icon="clock"
        color="gold"
      />
      <StatCard
        title="Brouillons"
        :value="stats.annonces_brouillons"
        icon="document"
        color="gold"
      />
      <StatCard
        title="Horaires actifs"
        :value="stats.horaires_actifs"
        icon="clock"
        color="green"
      />
    </div>

    <div class="mt-6 grid gap-5 sm:gap-6 lg:grid-cols-2">
      <!-- Prochaine messe : bloc le plus visible -->
      <Card padding="none" class="border-t-2 border-gold-500">
        <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
          <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">
            Prochaine messe
          </p>
          <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-gold-100 text-gold-700 dark:bg-gold-900/30 dark:text-gold-300">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </span>
        </div>

        <div v-if="prochaine_messe" class="flex flex-col gap-5 border-t border-cream-200 px-5 py-6 dark:border-gray-700 sm:flex-row sm:items-center sm:px-6">
          <div
            v-if="prochaine_messe.heure"
            class="flex shrink-0 flex-row items-center gap-3 rounded-2xl bg-accent px-4 py-3 text-white sm:w-24 sm:flex-col sm:gap-0"
          >
            <span class="text-xs font-semibold uppercase tracking-wide text-white/80">
              {{ jourLabel(prochaine_messe.jour_semaine) }}
            </span>
            <span class="font-display text-2xl leading-none">{{ prochaine_messe.heure }}</span>
          </div>
          <div class="min-w-0">
            <p class="break-words font-display text-2xl text-gray-900 dark:text-white sm:text-3xl">
              {{ prochaine_messe.type || 'Messe' }}
            </p>
            <p class="mt-2 break-words text-sm text-gray-600 dark:text-gray-300">
              <span v-if="prochaine_messe.heure" class="font-semibold text-gray-900 dark:text-white">{{ heureLabel }}</span>
              <span v-if="prochaine_messe.lieu">{{ prochaine_messe.heure ? ' · ' : '' }}{{ prochaine_messe.lieu }}</span>
              <span v-if="!prochaine_messe.heure && !prochaine_messe.lieu">Heure et lieu à confirmer.</span>
            </p>
          </div>
        </div>

        <div v-else class="border-t border-cream-200 px-5 py-6 dark:border-gray-700 sm:px-6">
          <EmptyState
            title="Aucune messe programmée"
            description="Ajoutez des horaires pour voir la prochaine messe apparaître ici."
          />
        </div>
      </Card>

      <!-- Actions rapides -->
      <Card padding="none" class="border-t-2 border-spiritual-600">
        <div class="border-b border-cream-200 px-5 py-4 dark:border-gray-700 sm:px-6">
          <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">
            Actions rapides
          </p>
        </div>

        <div class="space-y-3 p-5 sm:p-6">
          <Button
            :href="route('admin.annonces.create')"
            variant="primary"
            size="lg"
            full-width
            class="justify-start"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Nouvelle annonce
          </Button>

          <Button
            :href="route('admin.horaires.index')"
            variant="secondary"
            size="lg"
            full-width
            class="justify-start"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Gérer les horaires
          </Button>

          <Button
            v-if="$page.props.paroisse"
            :href="route('paroisse.show', $page.props.paroisse.slug)"
            variant="ghost"
            size="lg"
            full-width
            class="justify-start"
            target="_blank"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
            Voir le site public
          </Button>
        </div>
      </Card>
    </div>

    <!-- Carte des paroisses -->
    <Card padding="none" class="mt-8">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-cream-200 px-5 py-4 dark:border-gray-700">
        <h2 class="font-display text-xl text-gray-900 dark:text-white">Carte des paroisses</h2>
        <div class="inline-flex rounded-xl border border-cream-300 p-1 dark:border-gray-700" role="group" aria-label="Paroisses à afficher">
          <button
            type="button"
            :class="['min-h-11 rounded-lg px-4 text-sm font-semibold transition-colors', modeCarte === 'toutes' ? 'accent-solid' : 'text-gray-800 dark:text-gray-200']"
            :aria-pressed="modeCarte === 'toutes'"
            @click="modeCarte = 'toutes'"
          >
            Toutes les paroisses
          </button>
          <button
            type="button"
            :class="['min-h-11 rounded-lg px-4 text-sm font-semibold transition-colors', modeCarte === 'proches' ? 'accent-solid' : 'text-gray-800 dark:text-gray-200']"
            :aria-pressed="modeCarte === 'proches'"
            :disabled="localisationEnCours"
            @click="afficherProches"
          >
            {{ localisationEnCours ? 'Localisation…' : 'Proches de moi' }}
          </button>
        </div>
      </div>

      <div class="p-4 sm:p-5">
        <p v-if="erreurLocalisation" class="mb-3 text-sm text-amber-800 dark:text-amber-300" role="alert">{{ erreurLocalisation }}</p>

        <ParoisseMap :paroisses="paroissesAffichees" :centre="position" />

        <ul v-if="paroissesAffichees.length" class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
          <li
            v-for="paroisse in paroissesAffichees.slice(0, 9)"
            :key="paroisse.slug"
            class="flex items-center justify-between gap-3 rounded-xl border border-cream-300 px-4 py-3 dark:border-gray-700"
          >
            <div class="min-w-0">
              <p class="truncate font-medium text-gray-900 dark:text-white">{{ paroisse.nom }}</p>
              <p class="truncate text-sm text-gray-700 dark:text-gray-300">
                {{ [paroisse.ville, paroisse.distance_km !== undefined ? `${paroisse.distance_km} km` : null].filter(Boolean).join(' · ') }}
              </p>
            </div>
            <Link :href="route('paroisse.show', paroisse.slug)" class="inline-flex min-h-11 shrink-0 items-center text-sm font-semibold text-accent hover:underline">
              Voir
            </Link>
          </li>
        </ul>
        <p v-else class="mt-4 text-sm text-gray-700 dark:text-gray-300">
          Aucune paroisse n’a encore de position. Ajoutez le Plus Code dans les paramètres de la paroisse.
        </p>
      </div>
    </Card>

    <p class="mt-8 text-center text-xs text-gray-500 dark:text-gray-400">
      Les chiffres sont calculés à partir des données enregistrées pour votre paroisse.
    </p>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import StatCard from '@/Components/Admin/StatCard.vue';
import ParoisseMap from '@/Components/Public/ParoisseMap.vue';

const JOURS = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

const jourLabel = (jour) => JOURS[jour] || '';

const props = defineProps({
  stats: {
    type: Object,
    default: () => ({
      annonces_publiees: 0,
      annonces_programmees: 0,
      annonces_brouillons: 0,
      horaires_actifs: 0,
    }),
  },
  prochaine_messe: {
    type: Object,
    default: null,
  },
  carte_paroisses: {
    type: Array,
    default: () => [],
  },
});

const modeCarte = ref('toutes');
const position = ref(null);
const localisationEnCours = ref(false);
const erreurLocalisation = ref('');

function distanceKm(lat1, lng1, lat2, lng2) {
  const rad = (degres) => (degres * Math.PI) / 180;
  const a = Math.sin(rad(lat2 - lat1) / 2) ** 2
    + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(rad(lng2 - lng1) / 2) ** 2;

  return 6371 * 2 * Math.asin(Math.min(1, Math.sqrt(a)));
}

const paroissesAffichees = computed(() => {
  if (modeCarte.value !== 'proches' || !position.value) {
    return props.carte_paroisses;
  }

  return props.carte_paroisses
    .map((paroisse) => ({
      ...paroisse,
      distance_km: Math.round(distanceKm(position.value.lat, position.value.lng, Number(paroisse.latitude), Number(paroisse.longitude)) * 10) / 10,
    }))
    .sort((a, b) => a.distance_km - b.distance_km);
});

function afficherProches() {
  erreurLocalisation.value = '';

  if (position.value) {
    modeCarte.value = 'proches';

    return;
  }

  if (!navigator.geolocation) {
    erreurLocalisation.value = 'La géolocalisation n’est pas disponible sur cet appareil.';

    return;
  }

  localisationEnCours.value = true;
  navigator.geolocation.getCurrentPosition(
    (resultat) => {
      localisationEnCours.value = false;
      position.value = { lat: resultat.coords.latitude, lng: resultat.coords.longitude };
      modeCarte.value = 'proches';
    },
    () => {
      localisationEnCours.value = false;
      erreurLocalisation.value = 'Localisation refusée : la carte affiche toutes les paroisses.';
    },
    { timeout: 10000, maximumAge: 600000 },
  );
}

const heureLabel = computed(() => {
  const messe = props.prochaine_messe;

  return messe?.heure_fin ? `${messe.heure} – ${messe.heure_fin}` : messe?.heure || '';
});
</script>
