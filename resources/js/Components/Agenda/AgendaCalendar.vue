<script setup>
import { computed } from 'vue';

/**
 * Grand calendrier partagé : mois, semaine et jour, lundi en premier.
 * Sur mobile, le mois devient une grille compacte suivie de la liste du jour
 * sélectionné, la semaine et le jour sont des listes.
 * Les dates sont des chaînes AAAA-MM-JJ (fuseau Africa/Porto-Novo calculé côté serveur).
 */
const props = defineProps({
  vue: { type: String, default: 'mois' },
  date: { type: String, required: true },
  aujourdhui: { type: String, required: true },
  debut: { type: String, required: true },
  fin: { type: String, required: true },
  evenements: { type: Array, default: () => [] },
});

const emit = defineEmits(['aller', 'ouvrir', 'creer']);

const VUES = [
  { value: 'mois', label: 'Mois' },
  { value: 'semaine', label: 'Semaine' },
  { value: 'jour', label: 'Jour' },
];
const JOURS_COURTS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
const JOURS_LONGS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

const midi = (date) => new Date(`${date}T12:00:00Z`);
const iso = (d) => d.toISOString().slice(0, 10);
const ajouterJours = (date, n) => iso(new Date(midi(date).getTime() + n * 86_400_000));
const formater = (date, options) => new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', ...options }).format(midi(date));
const numeroJour = (date) => Number(date.slice(8, 10));
const jourSemaine = (date) => (midi(date).getUTCDay() + 6) % 7;
const moisDe = (date) => date.slice(0, 7);

const jours = computed(() => {
  const liste = [];
  for (let d = props.debut; d <= props.fin; d = ajouterJours(d, 1)) {
    liste.push(d);
  }
  return liste;
});

const semaines = computed(() => {
  const resultat = [];
  for (let i = 0; i < jours.value.length; i += 7) {
    resultat.push(jours.value.slice(i, i + 7));
  }
  return resultat;
});

const parJour = computed(() => {
  const index = {};
  for (const evenement of props.evenements) {
    (index[evenement.date] ??= []).push(evenement);
  }
  return index;
});

const evenementsDu = (date) => parJour.value[date] ?? [];

const titre = computed(() => {
  if (props.vue === 'jour') {
    return formater(props.date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }
  if (props.vue === 'semaine') {
    return `${formater(props.debut, { day: 'numeric', month: 'short' })} – ${formater(props.fin, { day: 'numeric', month: 'short', year: 'numeric' })}`;
  }
  return formater(props.date, { month: 'long', year: 'numeric' });
});

function decaler(sens) {
  let cible;
  if (props.vue === 'jour') {
    cible = ajouterJours(props.date, sens);
  } else if (props.vue === 'semaine') {
    cible = ajouterJours(props.date, 7 * sens);
  } else {
    const d = midi(props.date);
    cible = iso(new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + sens, 1, 12)));
  }
  emit('aller', { date: cible, vue: props.vue });
}

const allerA = (date, vue = props.vue) => emit('aller', { date, vue });
const libelleJour = (date) => formater(date, { weekday: 'long', day: 'numeric', month: 'long' });
const heureEtLibelle = (e) => `${e.debut}${e.fin ? ` – ${e.fin}` : ''}`;

function resume(evenement) {
  return `${heureEtLibelle(evenement)} : ${evenement.titre}${evenement.fait ? ' (terminée)' : ''}`;
}

const joursAvecEvenements = computed(() => jours.value.filter((d) => evenementsDu(d).length > 0));
const vueSemaine = computed(() => (props.vue === 'semaine' ? jours.value : []));
</script>

<template>
  <section aria-label="Calendrier de mon agenda">
    <!-- Barre d'outils -->
    <div class="mb-4 flex flex-wrap items-center gap-2">
      <div class="flex items-center gap-1">
        <button type="button" class="agenda-bouton" aria-label="Période précédente" @click="decaler(-1)">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        </button>
        <button type="button" class="agenda-bouton px-4 text-sm font-medium" @click="allerA(aujourdhui)">Aujourd’hui</button>
        <button type="button" class="agenda-bouton" aria-label="Période suivante" @click="decaler(1)">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
        </button>
      </div>

      <h2 class="min-w-0 flex-1 font-display text-xl capitalize text-gray-900 dark:text-white" aria-live="polite">{{ titre }}</h2>

      <div class="flex rounded-xl border border-cream-300 bg-white p-1 dark:border-gray-700 dark:bg-gray-900" role="group" aria-label="Affichage">
        <button
          v-for="option in VUES"
          :key="option.value"
          type="button"
          :aria-pressed="vue === option.value"
          :class="[
            'min-h-9 rounded-lg px-3 text-sm font-medium transition-colors duration-200 motion-reduce:transition-none focus:outline-none focus-visible:ring-2 focus-visible:ring-accent',
            vue === option.value ? 'bg-accent text-white' : 'text-gray-800 hover:bg-cream-100 dark:text-gray-200 dark:hover:bg-gray-800',
          ]"
          @click="allerA(date, option.value)"
        >
          {{ option.label }}
        </button>
      </div>
    </div>

    <!-- MOIS : ordinateur -->
    <div v-if="vue === 'mois'" class="hidden overflow-hidden rounded-2xl border border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900 md:block">
      <table class="w-full table-fixed border-collapse">
        <thead>
          <tr class="bg-cream-100 dark:bg-gray-800">
            <th v-for="(jour, i) in JOURS_COURTS" :key="jour" scope="col" class="py-2 text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">
              <abbr :title="JOURS_LONGS[i]" class="no-underline">{{ jour }}</abbr>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(semaine, s) in semaines" :key="s">
            <td
              v-for="jour in semaine"
              :key="jour"
              :class="[
                'h-[max(7rem,calc((100vh-22rem)/6))] border-t border-cream-200 p-1.5 align-top dark:border-gray-800',
                moisDe(jour) !== moisDe(date) ? 'bg-cream-50 dark:bg-gray-950/50' : '',
              ]"
            >
              <div class="mb-1 flex items-center justify-between">
                <button
                  type="button"
                  :aria-label="`${libelleJour(jour)}${jour === aujourdhui ? ' (aujourd’hui)' : ''}`"
                  :aria-current="jour === aujourdhui ? 'date' : undefined"
                  :class="[
                    'flex h-7 min-w-7 items-center justify-center rounded-full px-1 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-accent',
                    jour === aujourdhui
                      ? 'bg-accent font-bold text-white'
                      : moisDe(jour) !== moisDe(date)
                        ? 'text-gray-600 dark:text-gray-400'
                        : 'font-medium text-gray-900 hover:bg-cream-200 dark:text-gray-100 dark:hover:bg-gray-800',
                  ]"
                  @click="allerA(jour, 'jour')"
                >
                  {{ numeroJour(jour) }}
                </button>
                <button
                  type="button"
                  class="flex h-6 w-6 items-center justify-center rounded-full text-gray-600 hover:bg-cream-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:text-gray-300 dark:hover:bg-gray-800"
                  :aria-label="`Ajouter une tâche le ${libelleJour(jour)}`"
                  @click="emit('creer', jour)"
                >
                  <span aria-hidden="true">+</span>
                </button>
              </div>
              <ul class="space-y-0.5">
                <li v-for="evenement in evenementsDu(jour).slice(0, 3)" :key="evenement.cle">
                  <button
                    type="button"
                    class="block w-full truncate rounded px-1.5 py-0.5 text-left text-xs font-medium text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900"
                    :class="{ 'line-through': evenement.fait }"
                    :style="{ backgroundColor: evenement.couleur }"
                    :title="resume(evenement)"
                    @click="emit('ouvrir', evenement)"
                  >
                    {{ evenement.debut }} {{ evenement.titre }}
                  </button>
                </li>
                <li v-if="evenementsDu(jour).length > 3">
                  <button type="button" class="px-1 text-xs font-medium text-gray-800 underline dark:text-gray-200" @click="allerA(jour, 'jour')">
                    + {{ evenementsDu(jour).length - 3 }} autre(s)
                  </button>
                </li>
              </ul>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- MOIS : mobile (grille compacte + liste du jour) -->
    <div v-if="vue === 'mois'" class="md:hidden">
      <div class="rounded-2xl border border-cream-300 bg-white p-2 dark:border-gray-700 dark:bg-gray-900">
        <div class="grid grid-cols-7 text-center text-[0.7rem] font-semibold uppercase text-gray-700 dark:text-gray-300" aria-hidden="true">
          <span v-for="jour in JOURS_COURTS" :key="jour" class="py-1">{{ jour.charAt(0) }}</span>
        </div>
        <div class="grid grid-cols-7 gap-y-1">
          <button
            v-for="jour in jours"
            :key="jour"
            type="button"
            :aria-label="`${libelleJour(jour)}, ${evenementsDu(jour).length} élément(s)${jour === aujourdhui ? ', aujourd’hui' : ''}`"
            :aria-current="jour === aujourdhui ? 'date' : undefined"
            :aria-pressed="jour === date"
            :class="[
              'flex h-11 flex-col items-center justify-center rounded-xl text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-accent',
              jour === aujourdhui ? 'bg-accent font-bold text-white' : jour === date ? 'bg-accent-soft font-semibold text-gray-900 dark:text-white' : moisDe(jour) !== moisDe(date) ? 'text-gray-600 dark:text-gray-400' : 'text-gray-900 dark:text-gray-100',
            ]"
            @click="allerA(jour)"
          >
            {{ numeroJour(jour) }}
            <span class="mt-0.5 flex h-1.5 gap-0.5" aria-hidden="true">
              <span v-for="evenement in evenementsDu(jour).slice(0, 3)" :key="evenement.cle" class="h-1.5 w-1.5 rounded-full" :style="{ backgroundColor: jour === aujourdhui ? '#ffffff' : evenement.couleur }" />
            </span>
          </button>
        </div>
      </div>

      <h3 class="mt-4 text-sm font-semibold capitalize text-gray-900 dark:text-white">{{ libelleJour(date) }}</h3>
      <ul class="mt-2 space-y-2">
        <li v-for="evenement in evenementsDu(date)" :key="evenement.cle">
          <button type="button" class="agenda-ligne" @click="emit('ouvrir', evenement)">
            <span class="h-10 w-1.5 shrink-0 rounded-full" :style="{ backgroundColor: evenement.couleur }" aria-hidden="true" />
            <span class="min-w-0 flex-1 text-left">
              <span class="block text-xs font-semibold text-gray-700 dark:text-gray-300">{{ heureEtLibelle(evenement) }}</span>
              <span class="block truncate text-sm font-medium text-gray-900 dark:text-white" :class="{ 'line-through': evenement.fait }">{{ evenement.titre }}</span>
            </span>
          </button>
        </li>
        <li v-if="!evenementsDu(date).length" class="rounded-xl border border-dashed border-cream-300 p-4 text-center text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
          Rien de prévu ce jour.
          <button type="button" class="font-semibold text-accent underline" @click="emit('creer', date)">Ajouter une tâche</button>
        </li>
      </ul>
    </div>

    <!-- SEMAINE : ordinateur (7 colonnes) -->
    <div v-if="vue === 'semaine'" class="hidden grid-cols-7 gap-2 md:grid">
      <div v-for="jour in vueSemaine" :key="jour" class="min-h-48 rounded-2xl border border-cream-300 bg-white p-2 dark:border-gray-700 dark:bg-gray-900" :class="{ 'ring-2 ring-accent': jour === aujourdhui }">
        <button type="button" class="mb-2 block w-full text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-accent" :aria-current="jour === aujourdhui ? 'date' : undefined" @click="allerA(jour, 'jour')">
          <span class="block text-xs font-semibold uppercase text-gray-700 dark:text-gray-300">{{ JOURS_COURTS[jourSemaine(jour)] }}</span>
          <span :class="['inline-flex h-7 min-w-7 items-center justify-center rounded-full px-1 text-sm', jour === aujourdhui ? 'bg-accent font-bold text-white' : 'font-medium text-gray-900 dark:text-gray-100']">{{ numeroJour(jour) }}</span>
        </button>
        <ul class="space-y-1">
          <li v-for="evenement in evenementsDu(jour)" :key="evenement.cle">
            <button type="button" class="block w-full rounded px-1.5 py-1 text-left text-xs font-medium text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-900" :class="{ 'line-through': evenement.fait }" :style="{ backgroundColor: evenement.couleur }" @click="emit('ouvrir', evenement)">
              <span class="block font-semibold">{{ evenement.debut }}</span>{{ evenement.titre }}
            </button>
          </li>
        </ul>
      </div>
    </div>

    <!-- SEMAINE (mobile) et JOUR : liste -->
    <div v-if="vue === 'jour' || vue === 'semaine'" :class="vue === 'semaine' ? 'md:hidden' : ''">
      <template v-for="jour in jours" :key="jour">
        <div v-if="vue === 'jour' || evenementsDu(jour).length" class="mb-4">
          <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold capitalize text-gray-900 dark:text-white">
            {{ libelleJour(jour) }}
            <span v-if="jour === aujourdhui" class="rounded-full bg-accent px-2 py-0.5 text-xs font-bold text-white">Aujourd’hui</span>
          </h3>
          <ul class="space-y-2">
            <li v-for="evenement in evenementsDu(jour)" :key="evenement.cle">
              <button type="button" class="agenda-ligne" @click="emit('ouvrir', evenement)">
                <span class="h-10 w-1.5 shrink-0 rounded-full" :style="{ backgroundColor: evenement.couleur }" aria-hidden="true" />
                <span class="min-w-0 flex-1 text-left">
                  <span class="block text-xs font-semibold text-gray-700 dark:text-gray-300">{{ heureEtLibelle(evenement) }}</span>
                  <span class="block truncate text-sm font-medium text-gray-900 dark:text-white" :class="{ 'line-through': evenement.fait }">{{ evenement.titre }}</span>
                </span>
              </button>
            </li>
            <li v-if="!evenementsDu(jour).length" class="rounded-xl border border-dashed border-cream-300 p-4 text-center text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
              Rien de prévu ce jour.
              <button type="button" class="font-semibold text-accent underline" @click="emit('creer', jour)">Ajouter une tâche</button>
            </li>
          </ul>
        </div>
      </template>
      <p v-if="vue === 'semaine' && !joursAvecEvenements.length" class="rounded-xl border border-dashed border-cream-300 p-4 text-center text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
        Rien de prévu cette semaine.
      </p>
    </div>
  </section>
</template>

<style scoped>
.agenda-bouton {
  display: inline-flex;
  min-height: 2.75rem;
  min-width: 2.75rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.75rem;
  border: 1px solid rgb(228 220 205);
  background: white;
  color: rgb(17 24 39);
  transition: background-color 200ms;
}
.agenda-bouton:hover {
  background: rgb(250 246 238);
}
.agenda-bouton:focus-visible {
  outline: 2px solid var(--color-accent, #7c3aed);
  outline-offset: 2px;
}
:global(.dark) .agenda-bouton {
  background: rgb(17 24 39);
  border-color: rgb(55 65 81);
  color: white;
}
.agenda-ligne {
  display: flex;
  width: 100%;
  min-height: 3.5rem;
  align-items: center;
  gap: 0.75rem;
  border-radius: 0.75rem;
  border: 1px solid rgb(228 220 205);
  background: white;
  padding: 0.5rem 0.75rem;
}
.agenda-ligne:focus-visible {
  outline: 2px solid var(--color-accent, #7c3aed);
}
:global(.dark) .agenda-ligne {
  background: rgb(17 24 39);
  border-color: rgb(55 65 81);
}
@media (prefers-reduced-motion: reduce) {
  .agenda-bouton {
    transition: none;
  }
}
</style>
