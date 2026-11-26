<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { accentVars } from '@/Composables/accent';
import { notify } from '@/alerts';

const props = defineProps({
  paroisse: { type: Object, required: true },
  date: { type: String, required: true },
  jour: { type: Object, required: true },
  lectures: { type: Object, default: null },
  source: { type: Object, required: true },
});

const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

const cssVars = computed(() => accentVars(props.paroisse.couleur_principale));

function parse(iso) {
  const [y, m, d] = iso.split('-').map(Number);

  return new Date(y, m - 1, d);
}

function formater(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const dateObj = computed(() => parse(props.date));
const jourSemaine = computed(() => JOURS[dateObj.value.getDay()]);
const jourMois = computed(() => dateObj.value.getDate());
const moisAnnee = computed(() => `${MOIS[dateObj.value.getMonth()]} ${dateObj.value.getFullYear()}`);
const aujourdhui = computed(() => formater(new Date()) === props.date);

function aller(date) {
  router.get(route('paroisse.lectures', { paroisse: props.paroisse.slug, date }), {}, { preserveScroll: false });
}

function decaler(jours) {
  const date = parse(props.date);
  date.setDate(date.getDate() + jours);
  aller(formater(date));
}

function surChoixDate(evenement) {
  if (evenement.target.value) aller(evenement.target.value);
}

// Libellés lisibles pour les types de lecture renvoyés par la source.
function libelleCourt(lecture) {
  const type = (lecture.type || '').toLowerCase();
  if (type.includes('evangile')) return 'Évangile';
  if (type.includes('psaume')) return 'Psaume';
  if (type.includes('cantique')) return 'Cantique';
  if (type.includes('sequence')) return 'Séquence';
  if (type.includes('lecture_1') || type === 'lecture') return '1re lecture';
  if (type.includes('lecture_2')) return '2e lecture';
  if (type.includes('lecture_3')) return '3e lecture';

  return lecture.title || 'Lecture';
}

const estEvangile = (lecture) => (lecture.type || '').toLowerCase().includes('evangile');
const estPsaume = (lecture) => /psaume|cantique/i.test(lecture.type || '');

const sections = computed(() => (props.lectures?.readings ?? []).map((lecture, index) => ({
  ...lecture,
  ancre: `lecture-${index}`,
  court: libelleCourt(lecture),
})));

// Taille du texte, mémorisée sur l'appareil.
const TAILLES = ['text-base leading-7', 'text-lg leading-8', 'text-xl leading-9', 'text-2xl leading-10'];
const taille = ref(1);
function changerTaille(delta) {
  taille.value = Math.min(TAILLES.length - 1, Math.max(0, taille.value + delta));
  localStorage.setItem('paroisses.lectures.taille', String(taille.value));
}

// Lecture à voix haute (synthèse vocale du navigateur).
const voixDisponible = typeof window !== 'undefined' && 'speechSynthesis' in window;
const enLecture = ref(null);

function texteBrut(html) {
  const element = document.createElement('div');
  element.innerHTML = html;

  return element.textContent.replace(/\s+/g, ' ').trim();
}

function arreterLecture() {
  if (voixDisponible) window.speechSynthesis.cancel();
  enLecture.value = null;
}

function ecouter(section) {
  if (enLecture.value === section.ancre) {
    arreterLecture();

    return;
  }
  arreterLecture();
  const parole = new SpeechSynthesisUtterance(`${section.title}. ${section.reference ?? ''}. ${texteBrut(section.content)}`);
  parole.lang = 'fr-FR';
  parole.rate = 0.95;
  parole.onend = () => {
    enLecture.value = null;
  };
  enLecture.value = section.ancre;
  window.speechSynthesis.speak(parole);
}

async function partager() {
  const adresse = window.location.href;
  const titre = `Lectures du ${jourSemaine.value} ${jourMois.value} ${moisAnnee.value}`;

  try {
    if (navigator.share) {
      await navigator.share({ title: titre, url: adresse });
    } else {
      await navigator.clipboard.writeText(adresse);
      notify('success', 'Lien copié.');
    }
  } catch {
    // Partage annulé : rien à faire.
  }
}

function aller_ancre(ancre) {
  document.getElementById(ancre)?.scrollIntoView({
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    block: 'start',
  });
}

onMounted(() => {
  const memorisee = Number(localStorage.getItem('paroisses.lectures.taille'));
  if (Number.isInteger(memorisee) && memorisee >= 0 && memorisee < TAILLES.length) taille.value = memorisee;
});
onBeforeUnmount(arreterLecture);
</script>

<template>
  <Head :title="`Lectures du jour — ${paroisse.nom}`" />

  <main class="min-h-screen bg-cream-50 pb-16 dark:bg-gray-950" :style="cssVars">
    <!-- Bandeau : couleur liturgique du jour -->
    <header class="relative overflow-hidden text-white" :style="{ backgroundColor: jour.color.hex }">
      <div class="absolute inset-0 bg-gradient-to-b from-black/10 via-black/20 to-black/55" aria-hidden="true" />
      <div class="relative mx-auto max-w-3xl px-4 pb-10 pt-6 sm:px-6">
        <div class="flex items-center justify-between gap-3">
          <Link
            :href="route('paroisse.calendrier', { paroisse: paroisse.slug, mois: date.slice(0, 7) })"
            class="inline-flex min-h-11 items-center gap-2 rounded-full bg-black/25 px-4 text-sm font-semibold backdrop-blur hover:bg-black/40"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
            Calendrier
          </Link>
          <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-black/25 px-4 text-sm font-semibold backdrop-blur hover:bg-black/40" @click="partager">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 12v7a1 1 0 001 1h14a1 1 0 001-1v-7M16 6l-4-4-4 4M12 2v13" /></svg>
            Partager
          </button>
        </div>

        <div class="mt-8 flex items-end gap-5">
          <div class="shrink-0 text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/80">{{ jourSemaine }}</p>
            <p class="font-display text-7xl leading-none sm:text-8xl">{{ jourMois }}</p>
            <p class="mt-1 text-sm capitalize text-white/90">{{ moisAnnee }}</p>
          </div>
          <div class="min-w-0 pb-1">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-white/80">Lectures du jour</p>
            <h1 class="mt-1 font-display text-2xl leading-tight sm:text-4xl">{{ lectures?.name || jour.main_name }}</h1>
            <p class="mt-2 text-sm text-white/90">{{ jour.season_label }} · Couleur liturgique : {{ jour.color.label }}</p>
          </div>
        </div>
      </div>
    </header>

    <div class="mx-auto -mt-5 max-w-3xl px-4 sm:px-6">
      <!-- Navigation par jour -->
      <nav class="relative z-10 flex items-center gap-2 rounded-2xl border border-cream-300 bg-white p-2 shadow-soft dark:border-gray-700 dark:bg-gray-900" aria-label="Changer de jour">
        <button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-gray-700 hover:bg-cream-100 dark:text-gray-200 dark:hover:bg-gray-800" aria-label="Jour précédent" @click="decaler(-1)">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
        </button>
        <label class="sr-only" for="choix-date">Choisir une date</label>
        <input id="choix-date" type="date" :value="date" class="min-h-11 flex-1 rounded-xl border-cream-300 bg-cream-50 text-center text-sm dark:border-gray-700 dark:bg-gray-800" @change="surChoixDate" />
        <button v-if="!aujourdhui" type="button" class="inline-flex min-h-11 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-white hover:bg-accent-hover" @click="aller(formater(new Date()))">Aujourd'hui</button>
        <button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-gray-700 hover:bg-cream-100 dark:text-gray-200 dark:hover:bg-gray-800" aria-label="Jour suivant" @click="decaler(1)">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
        </button>
      </nav>

      <template v-if="lectures">
        <!-- Accès rapide + réglages de lecture -->
        <div class="sticky top-0 z-20 -mx-4 mt-4 border-b border-cream-300 bg-cream-50/95 px-4 py-2 backdrop-blur dark:border-gray-800 dark:bg-gray-950/95 sm:-mx-6 sm:px-6">
          <div class="flex items-center gap-2">
            <ul class="flex min-w-0 flex-1 gap-2 overflow-x-auto" aria-label="Aller à une lecture">
              <li v-for="section in sections" :key="section.ancre" class="shrink-0">
                <button
                  type="button"
                  :class="['min-h-10 rounded-full border px-4 text-sm font-semibold transition-colors', estEvangile(section) ? 'border-accent bg-accent text-white' : 'border-cream-300 bg-white text-gray-700 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200']"
                  @click="aller_ancre(section.ancre)"
                >
                  {{ section.court }}
                </button>
              </li>
            </ul>
            <div class="flex shrink-0 items-center gap-1" role="group" aria-label="Taille du texte">
              <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-cream-300 bg-white text-sm font-semibold disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900" :disabled="taille === 0" aria-label="Réduire le texte" @click="changerTaille(-1)">A−</button>
              <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-cream-300 bg-white text-lg font-semibold disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900" :disabled="taille === TAILLES.length - 1" aria-label="Agrandir le texte" @click="changerTaille(1)">A+</button>
            </div>
          </div>
        </div>

        <p v-if="lectures.stale" class="mt-4 rounded-xl border border-cream-300 bg-white p-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
          Texte enregistré précédemment : le service de lectures est momentanément injoignable.
        </p>

        <article
          v-for="section in sections"
          :id="section.ancre"
          :key="section.ancre"
          :class="[
            'mt-6 scroll-mt-20 overflow-hidden rounded-3xl border bg-white shadow-soft dark:bg-gray-900',
            estEvangile(section) ? 'border-2 border-accent' : 'border-cream-300 dark:border-gray-700',
          ]"
        >
          <div :class="['flex items-start justify-between gap-3 px-6 pt-6', estEvangile(section) ? 'pb-1' : '']">
            <div class="min-w-0">
              <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">{{ section.court }}</p>
              <h2 class="mt-1 font-display text-2xl leading-snug text-gray-900 dark:text-white sm:text-3xl">{{ section.title }}</h2>
              <p v-if="section.reference" class="mt-1 text-sm font-semibold text-gold-700 dark:text-gold-300">{{ section.reference }}</p>
            </div>
            <button
              v-if="voixDisponible"
              type="button"
              :class="['inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-sm font-semibold', enLecture === section.ancre ? 'border-accent bg-accent text-white' : 'border-cream-300 text-gray-700 hover:border-accent dark:border-gray-700 dark:text-gray-200']"
              :aria-pressed="enLecture === section.ancre"
              @click="ecouter(section)"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path v-if="enLecture !== section.ancre" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.54 8.46a5 5 0 010 7.07M19.07 4.93a10 10 0 010 14.14M11 5L6 9H2v6h4l5 4V5z" />
                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6" />
              </svg>
              {{ enLecture === section.ancre ? 'Arrêter' : 'Écouter' }}
            </button>
          </div>
          <div
            :class="['reading-text px-6 pb-7 pt-4 font-display text-gray-800 dark:text-gray-200', TAILLES[taille], estPsaume(section) ? 'reading-psaume' : '']"
            v-html="section.content"
          />
        </article>
      </template>

      <div v-else class="mt-6 rounded-3xl border border-dashed border-cream-400 bg-white p-8 text-center dark:border-gray-700 dark:bg-gray-900">
        <p class="font-display text-2xl text-gray-900 dark:text-white">Lectures indisponibles</p>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
          Les lectures de ce jour ne peuvent pas être affichées pour le moment. Vous pouvez les consulter directement sur
          <a :href="source.url" class="font-semibold text-accent underline" target="_blank" rel="noopener noreferrer">{{ source.nom }}</a>.
        </p>
        <div class="mt-4 flex justify-center gap-3">
          <button type="button" class="inline-flex min-h-11 items-center rounded-xl bg-accent px-5 text-sm font-semibold text-white hover:bg-accent-hover" @click="router.reload()">Réessayer</button>
        </div>
      </div>

      <p class="mt-8 text-xs leading-5 text-gray-500 dark:text-gray-400">
        Source :
        <a :href="source.url" class="underline" target="_blank" rel="noopener noreferrer">{{ source.nom }} — Association Épiscopale Liturgique pour les pays Francophones</a>.
        Textes affichés ici uniquement pour la journée consultée.
      </p>
    </div>
  </main>
</template>

<style scoped>
/* Le contenu vient de la source, déjà nettoyé côté serveur (balisage de mise en forme uniquement). */
.reading-text :deep(p) {
  margin-top: 0.9em;
}
.reading-text :deep(p:first-child) {
  margin-top: 0;
}
.reading-text :deep(em),
.reading-text :deep(i) {
  color: rgb(var(--accent));
}
.reading-psaume :deep(p) {
  padding-left: 1rem;
  border-left: 3px solid rgb(var(--accent-soft));
}
.reading-text :deep(p:first-child::first-letter) {
  float: left;
  margin: 0.05em 0.12em 0 0;
  font-size: 3.2em;
  line-height: 0.85;
  color: rgb(var(--accent));
}
.reading-psaume :deep(p:first-child::first-letter) {
  float: none;
  margin: 0;
  font-size: inherit;
  line-height: inherit;
  color: inherit;
}
</style>
