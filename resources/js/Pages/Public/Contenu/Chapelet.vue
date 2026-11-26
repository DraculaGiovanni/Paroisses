<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ContenuShell from '@/Components/Public/ContenuShell.vue';

const props = defineProps({
  paroisse: { type: Object, required: true },
  mysteres: { type: Array, default: () => [] },
  slug_du_jour: { type: String, required: true },
  prieres: { type: Object, default: () => ({}) },
});

// Références bibliques des mystères, dans l'ordre des cinq dizaines.
const REFERENCES = {
  'mysteres-joyeux': ['Lc 1, 26-38', 'Lc 1, 39-56', 'Lc 2, 1-20', 'Lc 2, 22-38', 'Lc 2, 41-52'],
  'mysteres-lumineux': ['Mt 3, 13-17', 'Jn 2, 1-12', 'Mc 1, 14-15', 'Lc 9, 28-36', 'Mt 26, 26-29'],
  'mysteres-douloureux': ['Mt 26, 36-46', 'Jn 19, 1', 'Mt 27, 27-31', 'Jn 19, 17', 'Lc 23, 33-46'],
  'mysteres-glorieux': ['Mc 16, 1-8', 'Ac 1, 6-11', 'Ac 2, 1-13', 'Ap 12, 1', 'Ap 12, 1'],
};

const COURTS = {
  'mysteres-joyeux': 'Joyeux',
  'mysteres-lumineux': 'Lumineux',
  'mysteres-douloureux': 'Douloureux',
  'mysteres-glorieux': 'Glorieux',
};

const SIGNE_DE_CROIX = 'Au nom du Père, et du Fils, et du Saint-Esprit.\nAmen.';
const O_MON_JESUS = 'Ô mon Jésus, pardonnez-nous nos péchés, préservez-nous du feu de l’enfer, conduisez au ciel toutes les âmes, surtout celles qui ont le plus besoin de votre miséricorde.';
const INTENTIONS_AVE = ['pour la foi', 'pour l’espérance', 'pour la charité'];
const ORDINAUX = ['première', 'deuxième', 'troisième', 'quatrième', 'cinquième'];

const serieChoisie = ref(props.slug_du_jour);
const serie = computed(() => props.mysteres.find((item) => item.slug === serieChoisie.value) ?? props.mysteres[0]);
const lignes = computed(() => (serie.value ? serie.value.corps.split('\n').filter(Boolean) : []));
const titreCourt = computed(() => COURTS[serie.value?.slug] ?? '');

const corps = (slug) => props.prieres[slug]?.corps ?? '';

/** Toutes les étapes de la prière, de la croix initiale à la conclusion. */
const etapes = computed(() => {
  if (!serie.value) return [];

  const liste = [
    { cle: 'croix', section: 'Pour commencer', titre: 'Signe de la Croix', texte: SIGNE_DE_CROIX },
    { cle: 'credo', section: 'Pour commencer', titre: 'Je crois en Dieu', texte: corps('credo') },
    { cle: 'pater0', section: 'Pour commencer', titre: 'Notre Père', texte: corps('notre-pere') },
  ];

  INTENTIONS_AVE.forEach((intention, index) => {
    liste.push({ cle: `ave-intro-${index}`, section: 'Pour commencer', titre: 'Je vous salue Marie', aide: intention, texte: corps('je-vous-salue-marie') });
  });
  liste.push({ cle: 'gloire0', section: 'Pour commencer', titre: 'Gloire au Père', texte: corps('gloire-au-pere') });

  lignes.value.forEach((mystere, index) => {
    const dizaine = index + 1;
    const section = `${dizaine}${dizaine === 1 ? 're' : 'e'} dizaine`;

    liste.push({
      cle: `mystere-${dizaine}`,
      dizaine,
      section,
      titre: `${ordinal(index)} mystère`,
      annonce: mystere,
      reference: REFERENCES[serie.value.slug]?.[index],
      texte: null,
    });
    liste.push({ cle: `pater-${dizaine}`, dizaine, section, titre: 'Notre Père', texte: corps('notre-pere') });
    for (let ave = 1; ave <= 10; ave += 1) {
      liste.push({ cle: `ave-${dizaine}-${ave}`, dizaine, ave, section, titre: 'Je vous salue Marie', texte: corps('je-vous-salue-marie') });
    }
    liste.push({ cle: `gloire-${dizaine}`, dizaine, section, titre: 'Gloire au Père', texte: corps('gloire-au-pere') });
    liste.push({ cle: `jesus-${dizaine}`, dizaine, section, titre: 'Prière de Fatima', texte: O_MON_JESUS });
  });

  liste.push({ cle: 'fin', section: 'Pour terminer', titre: 'Signe de la Croix', texte: `${SIGNE_DE_CROIX}\n\nQue le Seigneur vous bénisse et vous garde.` });

  return liste;
});

function ordinal(index) {
  const mot = ORDINAUX[index];

  return mot.charAt(0).toUpperCase() + mot.slice(1);
}

const enCours = ref(false);
const position = ref(0);
const etape = computed(() => etapes.value[position.value]);
const progression = computed(() => (etapes.value.length > 1 ? Math.round((position.value / (etapes.value.length - 1)) * 100) : 0));
const termine = computed(() => position.value >= etapes.value.length - 1);

function demarrer() {
  position.value = 0;
  enCours.value = true;
  demanderVeille();
  document.getElementById('chapelet-guide')?.scrollIntoView({ block: 'start', behavior: 'smooth' });
}

function arreter() {
  enCours.value = false;
  relacherVeille();
}

function suivant() {
  if (position.value < etapes.value.length - 1) position.value += 1;
}

function precedent() {
  if (position.value > 0) position.value -= 1;
}

watch(serieChoisie, () => {
  position.value = 0;
});

function surTouche(evenement) {
  if (!enCours.value) return;
  if (['ArrowRight', ' ', 'Enter'].includes(evenement.key) && evenement.target.tagName !== 'BUTTON') {
    evenement.preventDefault();
    suivant();
  } else if (evenement.key === 'ArrowLeft') {
    precedent();
  } else if (evenement.key === 'Escape') {
    arreter();
  }
}

// Garde l'écran allumé pendant la prière quand l'appareil le permet.
let veille = null;
async function demanderVeille() {
  try {
    veille = await navigator.wakeLock?.request('screen');
  } catch {
    veille = null;
  }
}
function relacherVeille() {
  veille?.release?.();
  veille = null;
}

onMounted(() => window.addEventListener('keydown', surTouche));
onBeforeUnmount(() => {
  window.removeEventListener('keydown', surTouche);
  relacherVeille();
});

const dizaines = [1, 2, 3, 4, 5];
const avesFaits = computed(() => (etape.value?.ave ?? (etape.value?.dizaine && ['gloire', 'jesus'].some((p) => etape.value.cle.startsWith(p)) ? 10 : 0)));
</script>

<template>
  <ContenuShell :paroisse="paroisse" eyebrow="Prier" title="Le chapelet">
    <!-- Séries de mystères -->
    <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Séries de mystères">
      <button
        v-for="item in mysteres"
        :key="item.slug"
        type="button"
        role="tab"
        :aria-selected="item.slug === serieChoisie"
        :class="[
          'relative min-h-11 shrink-0 rounded-full border px-5 text-sm font-semibold transition-colors duration-300',
          item.slug === serieChoisie ? 'border-accent bg-accent text-white' : 'border-cream-300 bg-white text-gray-700 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200',
        ]"
        @click="serieChoisie = item.slug"
      >
        {{ COURTS[item.slug] ?? item.titre }}
        <span v-if="item.slug === slug_du_jour" class="ml-1 text-xs opacity-90">· aujourd’hui</span>
      </button>
    </div>

    <!-- Mystères de la série choisie -->
    <section v-if="serie" class="mt-5 overflow-hidden rounded-3xl border border-cream-300 bg-white shadow-soft dark:border-gray-700 dark:bg-gray-900" aria-labelledby="serie-titre">
      <div class="bg-accent px-6 py-5 text-white">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/80">{{ serie.slug === slug_du_jour ? 'À méditer aujourd’hui' : 'Série de mystères' }}</p>
        <h2 id="serie-titre" class="mt-1 font-display text-2xl sm:text-3xl">{{ serie.titre }}</h2>
      </div>
      <ol class="divide-y divide-cream-200 dark:divide-gray-800">
        <li v-for="(ligne, index) in lignes" :key="ligne" class="flex items-center gap-4 px-6 py-4">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-accent font-display text-lg text-accent" aria-hidden="true">{{ index + 1 }}</span>
          <span class="min-w-0 flex-1">
            <span class="block font-display text-xl text-gray-900 dark:text-white">{{ ligne }}</span>
            <span v-if="REFERENCES[serie.slug]?.[index]" class="block text-sm text-gold-700 dark:text-gold-300">{{ REFERENCES[serie.slug][index] }}</span>
          </span>
        </li>
      </ol>
      <div class="border-t border-cream-200 px-6 py-5 dark:border-gray-800">
        <button type="button" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-2xl bg-accent px-6 text-base font-semibold text-white transition-colors hover:bg-accent-hover sm:w-auto" @click="demarrer">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
          Prier pas à pas — mystères {{ titreCourt.toLowerCase() }}s
        </button>
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Un parcours guidé : de la croix initiale aux cinq dizaines, un geste à la fois.</p>
      </div>
    </section>

    <!-- Parcours guidé -->
    <Teleport to="body">
      <Transition name="chapelet">
        <div v-if="enCours && etape" id="chapelet-guide" class="fixed inset-0 z-50 flex flex-col bg-cream-50 dark:bg-gray-950" role="dialog" aria-modal="true" aria-label="Chapelet pas à pas">
          <div class="h-1.5 w-full bg-cream-200 dark:bg-gray-800" role="progressbar" :aria-valuenow="progression" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full bg-accent transition-all duration-500" :style="{ width: `${progression}%` }" />
          </div>

          <header class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="min-w-0">
              <p class="truncate text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">{{ serie.titre.replace(/ \(.*\)/, '') }}</p>
              <p class="text-sm text-gray-600 dark:text-gray-300">{{ etape.section }} · {{ position + 1 }}/{{ etapes.length }}</p>
            </div>
            <button type="button" class="inline-flex min-h-11 items-center rounded-full border border-cream-300 bg-white px-4 text-sm font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200" @click="arreter">Quitter</button>
          </header>

          <!-- Dizaines et perles -->
          <div class="px-4 sm:px-6" aria-hidden="true">
            <ul class="mx-auto flex max-w-md items-center justify-between">
              <li
                v-for="numero in dizaines"
                :key="numero"
                :class="[
                  'flex h-9 w-9 items-center justify-center rounded-full border-2 text-sm font-semibold transition-colors duration-500',
                  etape.dizaine === numero ? 'border-accent bg-accent text-white' : (etape.dizaine > numero || termine ? 'border-accent text-accent' : 'border-cream-400 text-gray-400 dark:border-gray-700'),
                ]"
              >
                {{ numero }}
              </li>
            </ul>
            <ul v-if="etape.dizaine" class="mx-auto mt-4 flex max-w-xs items-center justify-between">
              <li
                v-for="perle in 10"
                :key="perle"
                :class="['h-4 w-4 rounded-full transition-all duration-300', perle <= avesFaits ? 'scale-110 bg-gold-500' : 'bg-cream-300 dark:bg-gray-700']"
              />
            </ul>
          </div>

          <!-- Texte de l'étape -->
          <div class="flex flex-1 items-center overflow-y-auto px-5 py-6 sm:px-10">
            <Transition name="etape" mode="out-in">
              <div :key="etape.cle" class="mx-auto w-full max-w-xl text-center">
                <h2 class="font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">{{ etape.titre }}</h2>
                <p v-if="etape.aide" class="mt-1 text-sm font-semibold uppercase tracking-wider text-accent">{{ etape.aide }}</p>
                <p v-if="etape.ave" class="mt-1 text-sm font-semibold uppercase tracking-wider text-accent">Ave {{ etape.ave }} sur 10</p>

                <template v-if="etape.annonce">
                  <p class="mt-4 font-display text-2xl text-accent sm:text-3xl">{{ etape.annonce }}</p>
                  <p v-if="etape.reference" class="mt-2 text-base text-gold-700 dark:text-gold-300">{{ etape.reference }}</p>
                  <p class="mt-6 text-sm text-gray-600 dark:text-gray-300">Prenez un instant pour méditer ce mystère, puis continuez.</p>
                </template>
                <p v-else class="mt-5 whitespace-pre-line font-display text-xl leading-relaxed text-gray-800 dark:text-gray-200 sm:text-2xl">{{ etape.texte }}</p>
              </div>
            </Transition>
          </div>

          <footer class="flex items-center gap-3 border-t border-cream-300 bg-white px-4 py-4 pb-[max(1rem,env(safe-area-inset-bottom))] dark:border-gray-800 dark:bg-gray-900 sm:px-6">
            <button type="button" class="inline-flex min-h-14 min-w-14 items-center justify-center rounded-2xl border border-cream-300 text-gray-700 disabled:opacity-40 dark:border-gray-700 dark:text-gray-200" :disabled="position === 0" aria-label="Étape précédente" @click="precedent">
              <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
            </button>
            <button v-if="!termine" type="button" class="min-h-14 flex-1 rounded-2xl bg-accent px-6 text-lg font-semibold text-white transition-colors hover:bg-accent-hover" @click="suivant">Suivant</button>
            <button v-else type="button" class="min-h-14 flex-1 rounded-2xl bg-gold-500 px-6 text-lg font-semibold text-white" @click="arreter">Amen — terminer</button>
          </footer>
        </div>
      </Transition>
    </Teleport>

    <p class="mt-8 text-sm leading-6 text-gray-600 dark:text-gray-400">
      Le chapelet se récite sur un chapelet de cinq dizaines : une croix, puis trois « Je vous salue Marie », puis cinq dizaines
      précédées d’un « Notre Père » et suivies d’un « Gloire au Père ».
    </p>
  </ContenuShell>
</template>

<style scoped>
.chapelet-enter-active,
.chapelet-leave-active {
  transition: opacity 350ms ease;
}
.chapelet-enter-from,
.chapelet-leave-to {
  opacity: 0;
}
.etape-enter-active,
.etape-leave-active {
  transition: opacity 250ms ease, transform 250ms ease;
}
.etape-enter-from {
  opacity: 0;
  transform: translateX(16px);
}
.etape-leave-to {
  opacity: 0;
  transform: translateX(-16px);
}
</style>
