<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import ParoisseMap from '@/Components/Public/ParoisseMap.vue';

const props = defineProps({
  paroisses: { type: Array, default: () => [] },
  villes: { type: Array, default: () => [] },
  centre: { type: Object, default: null },
  ville: { type: String, default: null },
  annuaire: { type: Array, default: () => [] },
});

const villeChoisie = ref(props.ville || '');
const erreurLocalisation = ref('');
const localisationEnCours = ref(false);

const aUnCentre = computed(() => props.centre !== null);

function charger(ville = villeChoisie.value, centre = props.centre) {
  const parametres = { ville };

  if (centre) {
    parametres.lat = centre.lat;
    parametres.lng = centre.lng;
  }

  router.get(route('paroisses.proches'), parametres, { preserveState: true, preserveScroll: true });
}

function geolocaliser() {
  if (!navigator.geolocation) {
    erreurLocalisation.value = 'La géolocalisation n’est pas disponible sur cet appareil.';

    return;
  }

  erreurLocalisation.value = '';
  localisationEnCours.value = true;

  navigator.geolocation.getCurrentPosition(
    (position) => {
      localisationEnCours.value = false;
      charger(villeChoisie.value, {
        lat: Number(position.coords.latitude.toFixed(8)),
        lng: Number(position.coords.longitude.toFixed(8)),
      });
    },
    () => {
      localisationEnCours.value = false;
      erreurLocalisation.value = 'Localisation refusée : choisissez une ville ou parcourez l’annuaire.';
    },
    { timeout: 10000, maximumAge: 600000 },
  );
}

function dateFr(date) {
  return new Date(`${date}T12:00:00`).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });
}

function choisirParoisse(slug) {
  localStorage.setItem('paroisses_paroisse_slug', slug);
  window.location.assign(`/p/${encodeURIComponent(slug)}`);
}
</script>

<template>
  <div class="min-h-screen bg-cream-50 px-4 py-6 dark:bg-gray-950 sm:px-6">
    <Head title="Paroisses proches" />

    <div class="mx-auto max-w-5xl">
      <header class="flex items-center justify-between gap-3">
        <Link :href="route('welcome')" class="text-sm font-semibold text-accent hover:underline">← Accueil</Link>
        <ThemeToggle />
      </header>

      <div class="mt-6">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-700 dark:text-gold-300">Autour de vous</p>
        <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">Trouver une paroisse proche</h1>
        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
          Autorisez la localisation pour voir les paroisses les plus proches et leurs prochaines messes.
          Sans localisation, choisissez une ville ou parcourez l’annuaire.
        </p>
      </div>

      <Card class="mt-6">
        <div class="flex flex-wrap items-end gap-3">
          <Button variant="primary" :loading="localisationEnCours" @click="geolocaliser">
            {{ aUnCentre ? 'Actualiser ma position' : 'Me localiser' }}
          </Button>

          <label class="min-w-48 flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
            Ville
            <select
              v-model="villeChoisie"
              class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900"
              @change="charger()"
            >
              <option value="">Toutes les villes</option>
              <option v-for="option in villes" :key="option" :value="option">{{ option }}</option>
            </select>
          </label>

          <Button variant="secondary" :href="route('paroisses.choisir')">Annuaire complet</Button>
        </div>
        <p v-if="erreurLocalisation" class="mt-3 text-sm text-amber-800 dark:text-amber-300">{{ erreurLocalisation }}</p>
      </Card>

      <div class="mt-6 grid gap-6 lg:grid-cols-[1.2fr_1fr]">
        <ParoisseMap :paroisses="paroisses" :centre="centre" />

        <div class="space-y-3">
          <Card v-for="paroisse in paroisses" :key="paroisse.slug">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div>
                <p class="font-display text-lg text-gray-900 dark:text-white">{{ paroisse.nom }}</p>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                  {{ paroisse.ville || paroisse.diocese || 'Adresse non renseignée' }}
                </p>
              </div>
              <Badge v-if="paroisse.distance_km !== null" variant="info" size="sm">
                {{ paroisse.distance_km }} km
              </Badge>
            </div>

            <div v-if="paroisse.prochaines_messes.length" class="mt-3 space-y-1">
              <p
                v-for="messe in paroisse.prochaines_messes"
                :key="messe.date + messe.heure"
                class="text-sm text-gray-700 dark:text-gray-300"
              >
                {{ dateFr(messe.date) }} · {{ messe.heure }}{{ messe.lieu ? ' — ' + messe.lieu : '' }}
              </p>
            </div>
            <p v-else class="mt-3 text-sm text-gray-500 dark:text-gray-400">Aucune messe à venir affichée.</p>

            <div class="mt-3 flex flex-wrap gap-2">
              <Button variant="primary" size="sm" @click="choisirParoisse(paroisse.slug)">Voir la paroisse</Button>
              <Button variant="ghost" size="sm" :href="route('paroisse.rendezvous.index', paroisse.slug)">Rendez-vous</Button>
            </div>
          </Card>

          <p v-if="paroisses.length === 0" class="text-sm text-gray-600 dark:text-gray-400">
            Aucune paroisse avec une position connue. Utilisez l’annuaire ci-dessous.
          </p>
        </div>
      </div>

      <Card class="mt-6">
        <h2 class="font-display text-xl text-gray-900 dark:text-white">Annuaire des paroisses</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          <button
            v-for="paroisse in annuaire"
            :key="paroisse.slug"
            type="button"
            class="min-h-11 rounded-xl border border-cream-300 px-4 text-left text-sm text-gray-800 hover:border-accent dark:border-gray-700 dark:text-gray-200"
            @click="choisirParoisse(paroisse.slug)"
          >
            {{ paroisse.nom }}<span v-if="paroisse.ville"> — {{ paroisse.ville }}</span>
          </button>
        </div>
      </Card>
    </div>
  </div>
</template>
