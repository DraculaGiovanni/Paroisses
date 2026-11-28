<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
  statut: { type: Number, default: 404 },
  /** Nom de la permission à demander au curé (équipe seulement), si elle est connue. */
  permission: { type: String, default: null },
});

const CONTENUS = {
  404: {
    titre: 'Cette page est introuvable',
    texte: 'Le chemin que vous cherchez n’existe plus ou a été déplacé. Revenez à l’accueil pour retrouver votre paroisse.',
    verset: 'Cherchez, et vous trouverez.',
    reference: 'Matthieu 7, 7',
  },
  403: {
    titre: 'Cette porte n’est pas ouverte',
    texte: 'Votre compte n’a pas accès à cette page. Si vous pensez que c’est une erreur, rapprochez-vous de l’équipe de votre paroisse.',
    verset: 'Frappez, et l’on vous ouvrira.',
    reference: 'Matthieu 7, 7',
  },
  419: {
    titre: 'Votre session a expiré',
    texte: 'Pour votre sécurité, la page est restée trop longtemps ouverte. Rechargez-la et recommencez.',
    verset: 'Veillez donc, car vous ne savez ni le jour ni l’heure.',
    reference: 'Matthieu 25, 13',
  },
  429: {
    titre: 'Un instant de patience',
    texte: 'Vous avez fait beaucoup de demandes en peu de temps. Patientez un moment avant de réessayer.',
    verset: 'C’est dans le calme et la confiance que sera votre force.',
    reference: 'Isaïe 30, 15',
  },
  500: {
    titre: 'Un imprévu est survenu',
    texte: 'Le service rencontre une difficulté momentanée. Réessayez dans un instant ; si le problème dure, prévenez la paroisse.',
    verset: 'Sois sans crainte, car je suis avec toi.',
    reference: 'Isaïe 41, 10',
  },
};

const contenu = computed(() => CONTENUS[props.statut] ?? CONTENUS[500]);
const chiffres = computed(() => String(props.statut).split(''));

function retour() {
  if (window.history.length > 1) {
    window.history.back();
  } else {
    window.location.assign('/');
  }
}
</script>

<template>
  <Head :title="contenu.titre" />

  <main class="erreur relative isolate flex min-h-screen items-center justify-center overflow-hidden bg-cream-50 px-4 py-12 dark:bg-gray-950">
    <!-- Halo doré et rosace : décor discret, jamais porteur d'information -->
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
      <div class="absolute left-1/2 top-[-12rem] h-[34rem] w-[34rem] -translate-x-1/2 rounded-full bg-gold-300/30 blur-3xl dark:bg-gold-500/10"></div>
      <svg class="erreur-rosace absolute -bottom-40 -right-40 h-[28rem] w-[28rem] text-gold-500/15 dark:text-gold-400/10" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1.2">
        <circle cx="100" cy="100" r="96" />
        <circle cx="100" cy="100" r="64" />
        <circle cx="100" cy="100" r="30" />
        <g v-for="angle in 12" :key="angle" :transform="`rotate(${angle * 30} 100 100)`">
          <path d="M100 4 C108 36 108 64 100 70 C92 64 92 36 100 4Z" />
        </g>
      </svg>
    </div>

    <section class="mx-auto w-full max-w-xl text-center" aria-labelledby="titre-erreur">
      <!-- Code d'erreur : la croix remplace le zéro -->
      <p class="erreur-entree font-display text-8xl font-normal leading-none tracking-tight text-gray-900 dark:text-white sm:text-9xl" style="--i: 0" aria-hidden="true">
        <template v-for="(chiffre, position) in chiffres" :key="position">
          <span
            v-if="chiffre === '0'"
            class="erreur-croix mx-1 inline-block align-middle text-gold-600 dark:text-gold-400"
          >
            <svg class="inline-block h-[0.8em] w-[0.8em]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round">
              <path d="M12 2v20M6 8h12" />
            </svg>
          </span>
          <span v-else>{{ chiffre }}</span>
        </template>
      </p>

      <p class="erreur-entree mt-6 text-xs font-semibold uppercase tracking-[0.22em] text-gold-700 dark:text-gold-300" style="--i: 1">
        Erreur {{ statut }}
      </p>
      <h1 id="titre-erreur" class="erreur-entree mt-3 font-display text-4xl text-gray-900 dark:text-white sm:text-5xl" style="--i: 2">
        {{ contenu.titre }}
      </h1>
      <p class="erreur-entree mx-auto mt-4 max-w-md leading-relaxed text-gray-700 dark:text-gray-300" style="--i: 3">
        {{ contenu.texte }}
      </p>
      <p v-if="statut === 403 && permission" class="erreur-entree mx-auto mt-3 max-w-md rounded-xl bg-cream-100 px-4 py-3 text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100" style="--i: 3">
        Cette page demande la permission <strong>« {{ permission }} »</strong>. Le curé de votre paroisse peut vous l’accorder depuis la page Équipe.
      </p>

      <figure class="erreur-entree mx-auto mt-8 max-w-sm border-t border-gold-400/50 pt-6" style="--i: 4">
        <blockquote class="font-display text-2xl italic text-gray-900 dark:text-gray-100">« {{ contenu.verset }} »</blockquote>
        <figcaption class="mt-2 text-sm text-gray-700 dark:text-gray-300">{{ contenu.reference }}</figcaption>
      </figure>

      <div class="erreur-entree mt-10 flex flex-col items-stretch gap-3 sm:flex-row sm:justify-center" style="--i: 5">
        <a
          href="/"
          class="inline-flex min-h-12 items-center justify-center rounded-xl bg-accent px-6 text-base font-semibold text-white transition hover:bg-accent-hover focus:outline-none focus:ring-4 focus:ring-accent/40 active:scale-[0.98]"
        >
          Retour à l’accueil
        </a>
        <button
          type="button"
          class="inline-flex min-h-12 items-center justify-center rounded-xl border border-cream-300 bg-white px-6 text-base font-semibold text-gray-900 transition hover:bg-cream-100 focus:outline-none focus:ring-4 focus:ring-accent/30 active:scale-[0.98] dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:hover:bg-gray-800"
          @click="retour"
        >
          Page précédente
        </button>
      </div>

      <p class="erreur-entree mt-8 text-sm text-gray-700 dark:text-gray-300" style="--i: 6">
        Vous cherchez une paroisse ?
        <a href="/paroisses" class="font-semibold text-accent underline-offset-4 hover:underline">Parcourir l’annuaire</a>
      </p>
    </section>
  </main>
</template>

<style scoped>
.erreur-entree {
  animation: erreur-apparition 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
  animation-delay: calc(var(--i, 0) * 110ms);
}

.erreur-croix {
  animation: erreur-flottement 5s ease-in-out infinite;
}

.erreur-rosace {
  animation: erreur-rotation 120s linear infinite;
}

@keyframes erreur-apparition {
  from {
    opacity: 0;
    transform: translateY(16px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes erreur-flottement {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-6px);
  }
}

@keyframes erreur-rotation {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .erreur-entree,
  .erreur-croix,
  .erreur-rosace {
    animation: none;
  }
}
</style>
