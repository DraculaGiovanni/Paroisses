<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';

/**
 * Calendrier liturgique mensuel, partagé par la vue publique et la vue admin.
 * Les données du mois arrivent déjà calculées (une requête, mise en cache) :
 * la navigation recharge uniquement la prop « calendrier ».
 */
const props = defineProps({
  calendrier: { type: Object, required: true },
  horaires: { type: Array, default: () => [] },
  /** URL de la page courante, sans query (la navigation y ajoute ?mois=). */
  baseUrl: { type: String, required: true },
  /** Fonction qui renvoie l'URL des lectures pour une date, ou null. */
  lecturesUrl: { type: Function, default: null },
  /** Lien « ajouter une exception locale » (admin uniquement). */
  exceptionsUrl: { type: String, default: null },
});

const MOIS = [
  'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
  'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
];
const JOURS_COURTS = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
const JOURS_LONGS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

const LEGENDE = [
  { key: 'vert', label: 'Vert', hex: '#15803D' },
  { key: 'violet', label: 'Violet', hex: '#7C3AED' },
  { key: 'blanc', label: 'Blanc ou doré', hex: '#B8912F' },
  { key: 'rouge', label: 'Rouge', hex: '#DC2626' },
  { key: 'rose', label: 'Rose', hex: '#DB2777' },
  { key: 'noir', label: 'Noir', hex: '#1F2937' },
];

const RANG_POIDS = { solennite: 3, fete: 2, dimanche: 2, locale: 3 };

const direction = ref('suivant');
const selectedDate = ref(null);
const drawerOpen = ref(false);
const loading = ref(false);

const today = computed(() => props.calendrier.today);
const year = computed(() => props.calendrier.year);
const month = computed(() => props.calendrier.month);
const days = computed(() => props.calendrier.days);
const dayList = computed(() => Object.values(days.value));

function parseDate(value) {
  const [y, m, d] = value.split('-').map(Number);
  return new Date(y, m - 1, d);
}

/** Index 0 = lundi ... 6 = dimanche. */
function mondayIndex(value) {
  return (parseDate(value).getDay() + 6) % 7;
}

function longDate(value) {
  const date = parseDate(value);
  const weekday = JOURS_LONGS[mondayIndex(value)];
  return `${weekday} ${date.getDate()} ${MOIS[date.getMonth()]} ${date.getFullYear()}`;
}

function dayNumber(value) {
  return Number(value.slice(8, 10));
}

const leadingBlanks = computed(() => (dayList.value.length ? mondayIndex(dayList.value[0].date) : 0));

const monthKey = (y, m) => `${y}-${String(m).padStart(2, '0')}`;

const previousMonth = computed(() =>
  month.value === 1 ? monthKey(year.value - 1, 12) : monthKey(year.value, month.value - 1),
);
const nextMonth = computed(() =>
  month.value === 12 ? monthKey(year.value + 1, 1) : monthKey(year.value, month.value + 1),
);

const yearOptions = computed(() => {
  const range = props.calendrier.years;
  if (!range) return [year.value];
  const options = [];
  for (let y = range.min; y <= range.max; y += 1) options.push(y);
  return options;
});

const canGoPrevious = computed(() => {
  const range = props.calendrier.years;
  return !range || year.value > range.min || month.value > 1;
});
const canGoNext = computed(() => {
  const range = props.calendrier.years;
  return !range || year.value < range.max || month.value < 12;
});

const isCurrentMonth = computed(() => today.value.startsWith(monthKey(year.value, month.value)));
const selectedDay = computed(() => (selectedDate.value ? days.value[selectedDate.value] ?? null : null));

function goTo(key, slide) {
  if (key === monthKey(year.value, month.value)) return;
  direction.value = slide;
  loading.value = true;
  router.get(
    props.baseUrl,
    { mois: key },
    {
      only: ['calendrier'],
      preserveState: true,
      preserveScroll: true,
      replace: true,
      onFinish: () => {
        loading.value = false;
      },
    },
  );
}

function goPrevious() {
  if (canGoPrevious.value) goTo(previousMonth.value, 'precedent');
}
function goNext() {
  if (canGoNext.value) goTo(nextMonth.value, 'suivant');
}

function onMonthChange(event) {
  const key = monthKey(year.value, Number(event.target.value));
  goTo(key, key > monthKey(year.value, month.value) ? 'suivant' : 'precedent');
}

function onYearChange(event) {
  const key = monthKey(Number(event.target.value), month.value);
  goTo(key, key > monthKey(year.value, month.value) ? 'suivant' : 'precedent');
}

function prefersReducedMotion() {
  return typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function scrollToToday() {
  nextTick(() => {
    document.querySelectorAll(`[data-date="${today.value}"]`).forEach((element) => {
      if (element.offsetParent !== null) {
        element.scrollIntoView({
          block: 'nearest',
          inline: 'center',
          behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
      }
    });
  });
}

function goToToday() {
  if (isCurrentMonth.value) {
    selectDay(today.value, false);
    scrollToToday();
    return;
  }
  const [y, m] = today.value.split('-').map(Number);
  const key = monthKey(y, m);
  direction.value = key > monthKey(year.value, month.value) ? 'suivant' : 'precedent';
  loading.value = true;
  router.get(props.baseUrl, { mois: key }, {
    only: ['calendrier'],
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onSuccess: () => {
      selectDay(today.value, false);
      scrollToToday();
    },
    onFinish: () => {
      loading.value = false;
    },
  });
}

function selectDay(date, openDrawer = true) {
  selectedDate.value = date;
  drawerOpen.value = openDrawer;
}

function closeDrawer() {
  drawerOpen.value = false;
}

function onKeydown(event) {
  if (event.key === 'Escape') closeDrawer();
}

watch(
  () => [year.value, month.value],
  () => {
    drawerOpen.value = false;
    selectedDate.value = isCurrentMonth.value ? today.value : null;
    if (isCurrentMonth.value) scrollToToday();
  },
);

onMounted(() => {
  selectedDate.value = isCurrentMonth.value ? today.value : null;
  window.addEventListener('keydown', onKeydown);
  scrollToToday();
});
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

function weight(day) {
  return RANG_POIDS[day.rank] ?? 1;
}

function cellClasses(day) {
  const heavy = weight(day) >= 2;
  return [
    'group relative flex min-h-[max(5.5rem,calc((100vh-24rem)/6))] w-full flex-col items-stretch gap-1 rounded-xl border p-2 text-left transition-colors duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent',
    day.date === today.value
      ? 'border-accent bg-accent-soft ring-2 ring-accent dark:bg-gray-800'
      : heavy
        ? 'border-cream-400 bg-white shadow-soft dark:border-gray-600 dark:bg-gray-800'
        : 'border-cream-200 bg-cream-50/60 dark:border-gray-800 dark:bg-gray-900',
    day.date === selectedDate.value ? 'outline outline-2 outline-offset-1 outline-gray-900 dark:outline-white' : '',
  ];
}

function nameClasses(day) {
  const poids = weight(day);
  if (poids >= 3) return 'font-semibold text-gray-900 dark:text-white';
  if (poids === 2) return 'font-medium text-gray-900 dark:text-gray-100';
  return 'text-gray-500 dark:text-gray-400';
}

function shortName(day) {
  return day.main_name.replace(/\s*\(.*?\)/g, '');
}

function cycleLabel(cycles) {
  if (!cycles) return null;
  const parts = [];
  if (cycles.sunday) parts.push(`Dimanches : année ${cycles.sunday}`);
  if (cycles.weekday) parts.push(`Semaine : année ${cycles.weekday === '1' ? 'impaire' : 'paire'}`);
  return parts.length ? parts.join(' · ') : null;
}

const TYPES_HORAIRE = { messe: 'Messes', confession: 'Confessions', adoration: 'Adorations', autre: 'Autres temps' };

const selectedSchedules = computed(() => {
  if (!selectedDay.value) return [];
  const date = selectedDate.value;
  const iso = parseDate(date).getDay() || 7;

  const matching = props.horaires.filter(
    (horaire) =>
      horaire.jour_semaine === iso
      && (!horaire.valide_du || horaire.valide_du <= date)
      && (!horaire.valide_au || horaire.valide_au >= date),
  );

  return Object.entries(TYPES_HORAIRE)
    .map(([type, label]) => ({ type, label, items: matching.filter((horaire) => horaire.type === type) }))
    .filter((group) => group.items.length);
});

const selectedReadingsUrl = computed(() =>
  props.lecturesUrl && selectedDate.value ? props.lecturesUrl(selectedDate.value) : null,
);
</script>

<template>
  <div class="liturgical-calendar">
    <!-- Barre de navigation du mois -->
    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
      <button
        type="button"
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-700 transition-colors hover:border-accent disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        :disabled="!canGoPrevious"
        aria-label="Mois précédent"
        @click="goPrevious"
      >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
      </button>

      <h2 class="min-w-0 flex-1 text-center font-display text-2xl capitalize text-gray-900 dark:text-white sm:flex-none sm:text-left sm:text-3xl" aria-live="polite">
        {{ MOIS[month - 1] }} {{ year }}
      </h2>

      <button
        type="button"
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-700 transition-colors hover:border-accent disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
        :disabled="!canGoNext"
        aria-label="Mois suivant"
        @click="goNext"
      >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
      </button>

      <div class="flex w-full flex-wrap items-center gap-2 sm:ml-auto sm:w-auto">
        <label class="sr-only" for="calendrier-mois">Mois</label>
        <select
          id="calendrier-mois"
          class="min-h-11 flex-1 rounded-xl border-cream-300 bg-white text-sm capitalize dark:border-gray-700 dark:bg-gray-900 sm:flex-none"
          :value="month"
          @change="onMonthChange"
        >
          <option v-for="(label, index) in MOIS" :key="label" :value="index + 1">{{ label }}</option>
        </select>
        <label class="sr-only" for="calendrier-annee">Année</label>
        <select
          id="calendrier-annee"
          class="min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900"
          :value="year"
          @change="onYearChange"
        >
          <option v-for="option in yearOptions" :key="option" :value="option">{{ option }}</option>
        </select>
        <button
          type="button"
          class="inline-flex min-h-11 items-center rounded-xl bg-accent px-4 text-sm font-semibold text-white transition-colors hover:bg-accent-hover"
          @click="goToToday"
        >
          Aujourd'hui
        </button>
      </div>
    </div>

    <!-- Repères des temps liturgiques -->
    <ul class="mt-4 flex flex-wrap gap-2" aria-label="Temps liturgiques du mois">
      <li
        v-for="marker in calendrier.seasons"
        :key="marker.date + marker.season"
        class="rounded-full border border-cream-300 bg-white px-3 py-1 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
      >
        <span class="font-semibold">{{ marker.label }}</span>
        <span class="text-gray-500 dark:text-gray-400">
          · {{ marker.date.slice(8, 10) === '01' ? 'tout le mois' : `dès le ${dayNumber(marker.date)}` }}
        </span>
      </li>
    </ul>

    <p v-if="!calendrier.years" class="mt-6 rounded-xl border border-cream-300 bg-white p-4 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
      Le calendrier détaillé n'a pas encore été importé : les couleurs affichées sont calculées automatiquement.
    </p>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
      <div :class="['min-w-0 transition-opacity duration-300', loading ? 'opacity-60' : 'opacity-100']">
        <Transition :name="`mois-${direction}`" mode="out-in">
          <div :key="`${year}-${month}`">
            <!-- Mobile : bandeau horizontal des jours + liste -->
            <div class="md:hidden">
              <div class="-mx-4 flex snap-x gap-2 overflow-x-auto px-4 pb-3" role="list" aria-label="Jours du mois">
                <button
                  v-for="day in dayList"
                  :key="day.date"
                  type="button"
                  role="listitem"
                  :data-date="day.date"
                  :class="[
                    'flex min-h-[4.5rem] w-14 shrink-0 snap-center flex-col items-center justify-center gap-1 rounded-2xl border text-sm transition-colors duration-300',
                    day.date === today ? 'border-accent bg-accent-soft ring-2 ring-accent dark:bg-gray-800' : 'border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900',
                    day.date === selectedDate ? 'outline outline-2 outline-gray-900 dark:outline-white' : '',
                  ]"
                  :aria-label="`${longDate(day.date)}, ${day.color.label}${day.date === today ? ', aujourd’hui' : ''}`"
                  @click="selectDay(day.date)"
                >
                  <span class="text-[0.65rem] uppercase text-gray-500 dark:text-gray-400">{{ JOURS_COURTS[mondayIndex(day.date)] }}</span>
                  <span class="text-lg font-semibold text-gray-900 dark:text-white">{{ dayNumber(day.date) }}</span>
                  <span class="h-2.5 w-2.5 rounded-full border border-black/20" :style="{ backgroundColor: day.color.hex }" aria-hidden="true" />
                </button>
              </div>

              <ul class="mt-2 space-y-2">
                <li v-for="day in dayList" :key="day.date">
                  <button
                    type="button"
                    :data-date="day.date"
                    :class="[
                      'flex min-h-14 w-full items-center gap-3 rounded-xl border px-3 py-2 text-left transition-colors duration-300',
                      day.date === today ? 'border-accent bg-accent-soft ring-2 ring-accent dark:bg-gray-800' : 'border-cream-200 bg-white dark:border-gray-800 dark:bg-gray-900',
                    ]"
                    @click="selectDay(day.date)"
                  >
                    <span class="w-12 shrink-0 text-center">
                      <span class="block text-[0.65rem] uppercase text-gray-500 dark:text-gray-400">{{ JOURS_COURTS[mondayIndex(day.date)] }}</span>
                      <span class="block text-lg font-semibold text-gray-900 dark:text-white">{{ dayNumber(day.date) }}</span>
                    </span>
                    <span class="h-3 w-3 shrink-0 rounded-full border border-black/20" :style="{ backgroundColor: day.color.hex }" aria-hidden="true" />
                    <span class="min-w-0 flex-1">
                      <span :class="['block text-sm leading-5', nameClasses(day)]">{{ shortName(day) }}</span>
                      <span class="block text-xs text-gray-500 dark:text-gray-400">
                        {{ day.color.label }}<template v-if="day.date === today"> · Aujourd'hui</template>
                      </span>
                    </span>
                  </button>
                </li>
              </ul>
            </div>

            <!-- Bureau : vraie grille mensuelle, semaine du lundi -->
            <div class="hidden md:block">
              <div class="grid grid-cols-7 gap-1.5 pb-1.5" aria-hidden="true">
                <div v-for="jour in JOURS_COURTS" :key="jour" class="px-2 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                  {{ jour }}
                </div>
              </div>
              <div class="grid grid-cols-7 gap-1.5" role="grid" :aria-label="`Calendrier de ${MOIS[month - 1]} ${year}`">
                <div v-for="blank in leadingBlanks" :key="`blank-${blank}`" role="gridcell" aria-hidden="true" />
                <button
                  v-for="day in dayList"
                  :key="day.date"
                  type="button"
                  role="gridcell"
                  :data-date="day.date"
                  :class="cellClasses(day)"
                  :aria-label="`${longDate(day.date)}. ${shortName(day)}. Couleur ${day.color.label}.${day.date === today ? ' Aujourd’hui.' : ''}`"
                  :aria-pressed="day.date === selectedDate"
                  @click="selectDay(day.date, false)"
                >
                  <span class="flex items-center justify-between gap-1">
                    <span
                      :class="[
                        'text-sm font-semibold',
                        day.date === today ? 'rounded-full bg-accent px-2 py-0.5 text-white' : 'text-gray-900 dark:text-gray-100',
                      ]"
                    >
                      {{ dayNumber(day.date) }}
                    </span>
                    <span v-if="day.date === today" class="text-[0.6rem] font-semibold uppercase tracking-wide text-accent">Aujourd'hui</span>
                    <span v-else-if="weight(day) >= 3" class="text-[0.6rem] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300" aria-hidden="true">★</span>
                  </span>
                  <span :class="['line-clamp-2 text-[0.7rem] leading-4', nameClasses(day)]">{{ shortName(day) }}</span>
                  <span class="mt-auto flex items-center gap-1 text-[0.6rem] text-gray-500 dark:text-gray-400">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full border border-black/20" :style="{ backgroundColor: day.color.hex }" aria-hidden="true" />
                    {{ day.color.label }}
                  </span>
                </button>
              </div>
            </div>
          </div>
        </Transition>

        <!-- Légende : la couleur est toujours accompagnée de son nom -->
        <ul class="mt-5 flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-600 dark:text-gray-300" aria-label="Légende des couleurs liturgiques">
          <li v-for="couleur in LEGENDE" :key="couleur.key" class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-full border border-black/20" :style="{ backgroundColor: couleur.hex }" aria-hidden="true" />
            {{ couleur.label }}
          </li>
          <li class="inline-flex items-center gap-1.5"><span aria-hidden="true">★</span> Solennité ou fête locale</li>
        </ul>
      </div>

      <!-- Détail : colonne sur bureau -->
      <aside class="hidden lg:block" aria-label="Détail du jour">
        <div class="sticky top-6">
          <slot name="detail-desktop">
            <div v-if="selectedDay" class="rounded-3xl border border-cream-300 bg-white p-5 shadow-soft dark:border-gray-700 dark:bg-gray-900">
              <Transition name="detail" mode="out-in">
                <div :key="selectedDate">
                  <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">Jour sélectionné</p>
                  <h3 class="mt-1 font-display text-2xl capitalize text-gray-900 dark:text-white">{{ longDate(selectedDate) }}</h3>
                  <div class="mt-4 space-y-4 text-sm">
                    <p class="flex flex-wrap items-center gap-2">
                      <span class="h-3 w-3 rounded-full border border-black/20" :style="{ backgroundColor: selectedDay.color.hex }" aria-hidden="true" />
                      <span class="font-semibold text-gray-900 dark:text-white">{{ selectedDay.season_label }}<template v-if="selectedDay.season_week"> · semaine {{ selectedDay.season_week }}</template></span>
                      <span class="text-gray-600 dark:text-gray-300">— Couleur : {{ selectedDay.color.label }}</span>
                    </p>
                    <p v-if="cycleLabel(selectedDay.cycles)" class="text-xs text-gray-500 dark:text-gray-400">{{ cycleLabel(selectedDay.cycles) }}</p>

                    <div>
                      <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Célébrations</h4>
                      <ul v-if="selectedDay.celebrations.length" class="mt-2 space-y-2">
                        <li v-for="celebration in selectedDay.celebrations" :key="celebration.name">
                          <span class="text-gray-900 dark:text-gray-100">{{ celebration.name }}</span>
                          <span class="ml-1 rounded-full bg-cream-200 px-2 py-0.5 text-[0.65rem] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ celebration.rank_label }}<template v-if="celebration.optional"> · au choix</template></span>
                        </li>
                      </ul>
                      <p v-else class="mt-2 text-gray-600 dark:text-gray-300">{{ selectedDay.season_label }}</p>
                    </div>

                    <div>
                      <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Dans la paroisse ce jour-là</h4>
                      <div v-if="selectedSchedules.length" class="mt-2 space-y-3">
                        <div v-for="group in selectedSchedules" :key="group.type">
                          <p class="font-semibold text-gray-900 dark:text-white">{{ group.label }}</p>
                          <ul class="mt-1 space-y-1 text-gray-700 dark:text-gray-300">
                            <li v-for="horaire in group.items" :key="horaire.id">
                              {{ horaire.heure }}<template v-if="horaire.heure_fin"> – {{ horaire.heure_fin }}</template>
                              <template v-if="horaire.lieu"> · {{ horaire.lieu }}</template>
                              <template v-if="horaire.note"> ({{ horaire.note }})</template>
                            </li>
                          </ul>
                        </div>
                      </div>
                      <p v-else class="mt-2 text-gray-600 dark:text-gray-300">Aucun horaire enregistré ce jour-là.</p>
                    </div>

                    <Link v-if="selectedReadingsUrl" :href="selectedReadingsUrl" class="inline-flex min-h-11 items-center gap-2 font-semibold text-accent">
                      Lectures du jour
                      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7-7 7M21 12H3" /></svg>
                    </Link>
                    <Link v-if="exceptionsUrl" :href="exceptionsUrl" class="block text-sm font-semibold text-accent">
                      Ajouter une exception locale (fête patronale, dédicace…)
                    </Link>
                  </div>
                </div>
              </Transition>
            </div>
            <p v-else class="rounded-3xl border border-dashed border-cream-400 p-5 text-sm text-gray-600 dark:border-gray-700 dark:text-gray-300">
              Choisissez un jour pour voir ses célébrations et les horaires de la paroisse.
            </p>
          </slot>
        </div>
      </aside>
    </div>

    <!-- Détail : tiroir sur mobile -->
    <Teleport to="body">
      <Transition name="drawer">
        <div v-if="drawerOpen && selectedDay" class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" :aria-label="`Détail du ${longDate(selectedDate)}`">
          <div class="drawer-backdrop absolute inset-0 bg-black/40" @click="closeDrawer" />
          <div class="drawer-panel absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white p-5 pb-8 shadow-soft-lg dark:bg-gray-900">
            <div class="flex items-start justify-between gap-3">
              <h3 class="font-display text-2xl capitalize text-gray-900 dark:text-white">{{ longDate(selectedDate) }}</h3>
              <button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl text-gray-600 dark:text-gray-300" aria-label="Fermer" @click="closeDrawer">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>
            <div class="mt-3 space-y-4 text-sm">
              <p class="flex flex-wrap items-center gap-2">
                <span class="h-3 w-3 rounded-full border border-black/20" :style="{ backgroundColor: selectedDay.color.hex }" aria-hidden="true" />
                <span class="font-semibold text-gray-900 dark:text-white">{{ selectedDay.season_label }}<template v-if="selectedDay.season_week"> · semaine {{ selectedDay.season_week }}</template></span>
                <span class="text-gray-600 dark:text-gray-300">— Couleur : {{ selectedDay.color.label }}</span>
              </p>
              <p v-if="cycleLabel(selectedDay.cycles)" class="text-xs text-gray-500 dark:text-gray-400">{{ cycleLabel(selectedDay.cycles) }}</p>
              <ul v-if="selectedDay.celebrations.length" class="space-y-2">
                <li v-for="celebration in selectedDay.celebrations" :key="celebration.name">
                  <span class="text-gray-900 dark:text-gray-100">{{ celebration.name }}</span>
                  <span class="ml-1 rounded-full bg-cream-200 px-2 py-0.5 text-[0.65rem] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ celebration.rank_label }}<template v-if="celebration.optional"> · au choix</template></span>
                </li>
              </ul>
              <div v-if="selectedSchedules.length" class="space-y-3">
                <div v-for="group in selectedSchedules" :key="group.type">
                  <p class="font-semibold text-gray-900 dark:text-white">{{ group.label }}</p>
                  <ul class="mt-1 space-y-1 text-gray-700 dark:text-gray-300">
                    <li v-for="horaire in group.items" :key="horaire.id">
                      {{ horaire.heure }}<template v-if="horaire.heure_fin"> – {{ horaire.heure_fin }}</template><template v-if="horaire.lieu"> · {{ horaire.lieu }}</template>
                    </li>
                  </ul>
                </div>
              </div>
              <p v-else class="text-gray-600 dark:text-gray-300">Aucun horaire enregistré ce jour-là.</p>
              <Link v-if="selectedReadingsUrl" :href="selectedReadingsUrl" class="inline-flex min-h-11 items-center font-semibold text-accent">Lectures du jour</Link>
              <Link v-if="exceptionsUrl" :href="exceptionsUrl" class="block text-sm font-semibold text-accent">Ajouter une exception locale</Link>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
/* Mouvements lents, sans rebond. prefers-reduced-motion est neutralisé globalement dans app.css. */
.mois-suivant-enter-active,
.mois-suivant-leave-active,
.mois-precedent-enter-active,
.mois-precedent-leave-active {
  transition: opacity 400ms ease, transform 400ms cubic-bezier(0.22, 0.61, 0.36, 1);
}
.mois-suivant-enter-from,
.mois-precedent-leave-to {
  opacity: 0;
  transform: translateX(14px);
}
.mois-suivant-leave-to,
.mois-precedent-enter-from {
  opacity: 0;
  transform: translateX(-14px);
}

.detail-enter-active,
.detail-leave-active {
  transition: opacity 300ms ease, transform 300ms ease;
}
.detail-enter-from,
.detail-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

.drawer-enter-active,
.drawer-leave-active {
  transition: opacity 300ms ease;
}
.drawer-enter-active .drawer-panel,
.drawer-leave-active .drawer-panel {
  transition: transform 400ms cubic-bezier(0.22, 0.61, 0.36, 1);
}
.drawer-enter-from,
.drawer-leave-to {
  opacity: 0;
}
.drawer-enter-from .drawer-panel,
.drawer-leave-to .drawer-panel {
  transform: translateY(24px);
}
</style>
