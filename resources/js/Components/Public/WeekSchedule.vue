<template>
  <section id="horaires" class="scroll-mt-8">
    <div class="mb-6">
      <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">
        Se retrouver
      </p>
      <h2 class="mt-2 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">
        Horaires des messes
      </h2>
    </div>

    <template v-if="onglets.length > 0">
      <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Jours de la semaine">
        <button
          v-for="onglet in onglets"
          :id="`onglet-${onglet.cle}`"
          :key="onglet.cle"
          type="button"
          role="tab"
          :aria-selected="onglet.cle === ongletActif"
          :aria-controls="`panneau-${onglet.cle}`"
          :tabindex="onglet.cle === ongletActif ? 0 : -1"
          :class="[
            'min-h-11 rounded-full border px-4 text-sm font-semibold transition-colors',
            onglet.cle === ongletActif
              ? 'accent-solid border-transparent'
              : 'border-cream-300 bg-white text-gray-800 hover:bg-cream-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800',
          ]"
          @click="ongletActif = onglet.cle"
          @keydown.right.prevent="deplacer(1)"
          @keydown.left.prevent="deplacer(-1)"
        >
          {{ onglet.libelle }}
        </button>
      </div>

      <ul
        :id="`panneau-${ongletActif}`"
        role="tabpanel"
        :aria-labelledby="`onglet-${ongletActif}`"
        class="space-y-2.5"
      >
        <li
          v-for="ligne in lignes"
          :key="ligne.cle"
          class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-xl border border-cream-300 border-l-4 border-l-accent bg-white px-4 py-3 dark:border-gray-700 dark:border-l-accent dark:bg-gray-900"
        >
          <span class="min-w-[5.5rem] text-base font-bold tabular-nums text-gray-900 dark:text-white">
            {{ formaterHeure(ligne) }}
          </span>
          <span v-if="ligne.langue" class="text-sm font-semibold text-gray-900 dark:text-white">{{ ligne.langue }}</span>
          <span v-if="ligne.lieu" class="text-sm text-gray-600 dark:text-gray-400">· {{ ligne.lieu }}</span>
          <span
            v-if="ligne.type !== 'messe'"
            class="rounded-full bg-cream-100 px-2.5 py-0.5 text-xs font-medium text-gray-800 dark:bg-gray-800 dark:text-gray-200"
          >
            {{ ligne.type_label || ligne.type }}
          </span>
          <span v-if="ligne.jours" class="rounded-full bg-accent-soft px-2.5 py-0.5 text-xs font-medium text-accent">
            {{ ligne.jours }}
          </span>
          <span v-if="ligne.note" class="w-full text-sm text-gray-600 dark:text-gray-400">{{ ligne.note }}</span>
        </li>
      </ul>
    </template>

    <EmptyState
      v-else
      title="Aucun horaire"
      description="Les horaires de messe seront bientôt disponibles."
    >
      <template #icon>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
      </template>
    </EmptyState>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue';
import EmptyState from '@/Components/UI/EmptyState.vue';

const props = defineProps({
  horaires: {
    type: Array,
    default: () => [],
  },
});

const ONGLETS = [
  { cle: 'semaine', libelle: 'Lundi au vendredi', jours: [1, 2, 3, 4, 5] },
  { cle: 'samedi', libelle: 'Samedi', jours: [6] },
  { cle: 'dimanche', libelle: 'Dimanche', jours: [7] },
];
const JOURS_COURTS = ['', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

const onglets = computed(() => ONGLETS.filter((onglet) => props.horaires.some((h) => onglet.jours.includes(h.jour_semaine))));

// Onglet du jour par défaut (fuseau de Porto-Novo), sinon le premier disponible.
function ongletDuJour() {
  const jour = new Date(new Date().toLocaleString('en-US', { timeZone: 'Africa/Porto-Novo' })).getDay() || 7;
  return ONGLETS.find((onglet) => onglet.jours.includes(jour))?.cle;
}

const choix = ref(null);
const ongletActif = computed({
  get: () => {
    const disponibles = onglets.value.map((onglet) => onglet.cle);
    if (choix.value && disponibles.includes(choix.value)) return choix.value;
    const aujourdhui = ongletDuJour();
    return disponibles.includes(aujourdhui) ? aujourdhui : disponibles[0];
  },
  set: (cle) => { choix.value = cle; },
});

function deplacer(sens) {
  const cles = onglets.value.map((onglet) => onglet.cle);
  const suivant = cles[(cles.indexOf(ongletActif.value) + sens + cles.length) % cles.length];
  ongletActif.value = suivant;
  document.getElementById(`onglet-${suivant}`)?.focus();
}

const extraireHeure = (horaire) => (horaire.heure ?? '').slice(0, 5);

function formaterHeure(ligne) {
  const formater = (valeur) => (valeur ? valeur.replace(':', 'h ') : '');
  return ligne.heure_fin ? `${formater(ligne.heure)} – ${formater(ligne.heure_fin)}` : formater(ligne.heure);
}

// Fusionne les jours identiques de « Lundi au vendredi » : une ligne par célébration,
// avec les jours concernés précisés seulement quand elle ne couvre pas toute la semaine.
const lignes = computed(() => {
  const onglet = ONGLETS.find((item) => item.cle === ongletActif.value);
  if (!onglet) return [];

  const groupes = new Map();
  for (const horaire of props.horaires.filter((h) => onglet.jours.includes(h.jour_semaine))) {
    const cle = [extraireHeure(horaire), horaire.heure_fin, horaire.type, horaire.lieu, horaire.langue, horaire.note].join('|');
    if (!groupes.has(cle)) {
      groupes.set(cle, { ...horaire, cle, heure: extraireHeure(horaire), jours_num: [] });
    }
    groupes.get(cle).jours_num.push(horaire.jour_semaine);
  }

  return [...groupes.values()]
    .map((ligne) => ({
      ...ligne,
      jours: onglet.jours.length > 1 && ligne.jours_num.length < onglet.jours.length
        ? ligne.jours_num.map((numero) => JOURS_COURTS[numero]).join(', ')
        : '',
    }))
    .sort((a, b) => a.heure.localeCompare(b.heure));
});
</script>
