<template>
  <Head title="Accueil" />

  <main class="relative min-h-screen overflow-hidden bg-gray-950 text-white">
    <!-- Image plein écran, cliquable sur toute sa surface -->
    <button
      type="button"
      class="absolute inset-0 h-full w-full focus:outline-none focus:ring-4 focus:ring-inset focus:ring-accent"
      aria-label="Accéder à la page de ma paroisse"
      @click="ouvrirParoisse"
    >
      <video
        v-if="videoVisible && accueil_video"
        ref="videoElement"
        :src="accueil_video"
        :poster="imageAccueil"
        autoplay
        muted
        loop
        playsinline
        preload="auto"
        class="h-full w-full object-cover"
        @loadeddata="tenterLecture"
        @canplay="tenterLecture"
        @error="videoVisible = false"
      ></video>
      <img
        v-else-if="imageVisible"
        :src="imageAccueil"
        alt=""
        class="h-full w-full object-cover"
        @error="imageVisible = false"
      />
      <span v-else class="flex h-full w-full items-center justify-center bg-spiritual-900">
        <IconChurch class="h-1/3 w-1/3 max-h-64 max-w-64 opacity-25" />
      </span>
    </button>

    <!-- Voile discret pour garantir la lisibilité du texte -->
    <div class="pointer-events-none absolute inset-0 bg-gray-950/45"></div>

    <!-- Contenu : les clics sur le vide traversent vers l'image -->
    <div class="pointer-events-none relative z-10 flex min-h-screen flex-col px-4 py-5 sm:px-6 sm:py-8">
      <header class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15">
            <IconChurch class="h-6 w-6 text-white" />
          </span>
          <div>
            <p class="font-display text-xl text-white">Paroisses</p>
            <p class="text-xs text-white/70">du Bénin</p>
          </div>
        </div>

        <div class="pointer-events-auto flex items-center gap-3">
          <ThemeToggle />
          <Link
            v-if="acces_equipe === 'connexion'"
            :href="route('login')"
            aria-label="Connexion à l'espace de l'équipe paroissiale"
            title="Espace de l'équipe paroissiale"
            class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-white/70 text-white transition-colors hover:bg-white hover:text-gray-900"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 7h3a2 2 0 012 2v8a2 2 0 01-2 2H6a2 2 0 01-2-2V9a2 2 0 012-2h3m0 0V5a2 2 0 012-2h2a2 2 0 012 2v2m-6 4h4" />
            </svg>
          </Link>
          <Link
            v-else-if="acces_equipe === 'fidele'"
            :href="route('compte.edit')"
            class="inline-flex min-h-11 items-center rounded-xl border border-white/70 px-4 text-sm font-semibold text-white transition-colors hover:bg-white hover:text-gray-900"
          >
            Mon compte
          </Link>
          <Link
            v-else
            :href="route('admin.dashboard')"
            class="inline-flex min-h-11 items-center rounded-xl border border-white/70 px-4 text-sm font-semibold text-white transition-colors hover:bg-white hover:text-gray-900"
          >
            {{ acces_equipe === 'administration' ? 'Administration' : 'Mon espace' }}
          </Link>
        </div>
      </header>

      <section class="my-auto max-w-2xl py-16">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-300">
          Bienvenue
        </p>
        <h1 class="mt-4 font-display text-5xl leading-[1.05] text-white sm:text-6xl lg:text-7xl">
          La paroisse,<br />tout simplement.
        </h1>
        <p class="mt-6 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg">
          Retrouvez les horaires de messe, les annonces de votre paroisse et les intentions de messe.
          Un seul clic pour y accéder, sans inscription.
        </p>
        <button
          type="button"
          class="pointer-events-auto mt-8 inline-flex min-h-12 items-center gap-2 rounded-xl bg-accent px-6 text-base font-semibold text-white transition hover:bg-accent-hover focus:outline-none focus:ring-4 focus:ring-accent/60"
          @click="ouvrirParoisse"
        >
          Accéder à ma paroisse
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7-7 7M21 12H3" />
          </svg>
        </button>
        <Link
          :href="route('paroisses.proches')"
          class="pointer-events-auto mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-white underline-offset-4 hover:underline"
        >
          Trouver une paroisse proche
        </Link>
      </section>

      <footer class="border-t border-white/20 py-5 text-center text-xs text-white/70">
        Plateforme gratuite des paroisses catholiques du Bénin — consultation libre, sans inscription.
      </footer>
    </div>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import IconChurch from '@/Components/Icons/IconChurch.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';

const props = defineProps({
  // Noms identiques à ceux envoyés par Inertia (aucune conversion camelCase).
  acces_equipe: { type: String, default: 'connexion' },
  accueil_video: { type: String, default: null },
});

const imageAccueil = '/image/t%C3%A9l%C3%A9chargement.jpg';
const imageVisible = ref(true);
const videoVisible = ref(true);
const videoElement = ref(null);

function tenterLecture() {
  const video = videoElement.value;

  if (! video) {
    return;
  }

  // La propriété DOM doit être forcée : l'attribut Vue `muted` seul ne suffit
  // pas toujours et le navigateur refuse alors la lecture automatique.
  video.muted = true;
  video.defaultMuted = true;
  video.setAttribute('muted', '');

  const lecture = video.play();

  if (lecture && typeof lecture.catch === 'function') {
    // Un appel trop tôt peut être annulé (AbortError) : on réessaiera quand
    // la source sera prête via les événements loadeddata / canplay.
    lecture.catch(() => {});
  }
}

onMounted(() => {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    videoVisible.value = false;

    return;
  }

  tenterLecture();
});

function ouvrirParoisse() {
  const slug = localStorage.getItem('paroisses_paroisse_slug');

  if (slug) {
    window.location.assign('/p/'.concat(encodeURIComponent(slug)));

    return;
  }

  router.visit(route('paroisses.choisir'));
}
</script>
