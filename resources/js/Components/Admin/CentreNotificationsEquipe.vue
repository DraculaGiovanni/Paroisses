<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useRealtime } from '@/Composables/useRealtime';

// Garde l'écoute temps réel active : un nouvel événement recharge les compteurs du menu.
useRealtime();

const page = usePage();
const ouvert = ref(false);
const racine = ref(null);

/** Tout ce qui attend une action de l'équipe, avec une phrase claire et le lien pour agir. */
const DEFINITIONS = [
  { cle: 'intentions_nouvelles', route: 'admin.intentions.index', un: 'Une nouvelle demande de messe', plusieurs: (n) => `${n} nouvelles demandes de messe`, aide: 'À confirmer ou programmer' },
  { cle: 'paiements_a_verifier', route: 'admin.intentions.index', un: 'Une preuve de paiement à vérifier', plusieurs: (n) => `${n} preuves de paiement à vérifier`, aide: 'Offrandes de messe : comparez avec le relevé' },
  { cle: 'contacts_a_accepter', route: 'admin.messagerie.index', un: 'Un fidèle demande à vous écrire', plusieurs: (n) => `${n} fidèles demandent à vous écrire`, aide: 'Acceptez pour pouvoir répondre' },
  { cle: 'messages_cure_nouveaux', route: 'admin.messagerie.index', un: 'Un message non lu', plusieurs: (n) => `${n} messages non lus`, aide: 'Messages des fidèles' },
  { cle: 'rendezvous_nouveaux', route: 'admin.rendezvous.index', un: 'Une demande de rendez-vous', plusieurs: (n) => `${n} demandes de rendez-vous`, aide: 'À valider ou à déplacer' },
  { cle: 'dons_a_verifier', route: 'admin.dons.index', un: 'Un don à vérifier', plusieurs: (n) => `${n} dons à vérifier`, aide: 'Confirmez après contrôle du relevé' },
  { cle: 'sacrements_nouveaux', route: 'admin.sacrements.index', un: 'Une demande de sacrement', plusieurs: (n) => `${n} demandes de sacrement`, aide: 'À rappeler pour préparer la célébration' },
];

const elements = computed(() => DEFINITIONS
  .map((definition) => {
    const nombre = page.props.menu?.[definition.cle] ?? 0;

    return { ...definition, nombre, titre: nombre === 1 ? definition.un : definition.plusieurs(nombre), href: route(definition.route) };
  })
  .filter((element) => element.nombre > 0));

const total = computed(() => elements.value.reduce((somme, element) => somme + element.nombre, 0));

function fermerSiExterieur(evenement) {
  if (ouvert.value && racine.value && !racine.value.contains(evenement.target)) {
    ouvert.value = false;
  }
}

function fermerAuClavier(evenement) {
  if (evenement.key === 'Escape') {
    ouvert.value = false;
  }
}

onMounted(() => {
  document.addEventListener('pointerdown', fermerSiExterieur);
  document.addEventListener('keydown', fermerAuClavier);
});

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', fermerSiExterieur);
  document.removeEventListener('keydown', fermerAuClavier);
});
</script>

<template>
  <div ref="racine" class="relative">
    <button
      type="button"
      class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-700 hover:bg-cream-100 focus:outline-none focus:ring-2 focus:ring-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
      :aria-label="total > 0 ? `Notifications : ${total} à traiter` : 'Notifications : rien à traiter'"
      :aria-expanded="ouvert"
      aria-haspopup="true"
      @click="ouvert = !ouvert"
    >
      <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
      </svg>
      <span
        v-if="total > 0"
        class="absolute -right-1.5 -top-1.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-gold-500 px-1 text-[11px] font-bold leading-5 text-white"
        aria-hidden="true"
      >
        {{ total > 99 ? '99+' : total }}
      </span>
    </button>

    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 translate-y-1"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-1"
    >
      <div
        v-if="ouvert"
        class="absolute right-0 top-full z-40 mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-cream-300 bg-white shadow-soft-lg dark:border-gray-700 dark:bg-gray-900"
        role="region"
        aria-label="À traiter"
      >
        <div class="border-b border-cream-200 px-4 py-3 dark:border-gray-700">
          <p class="font-display text-lg text-gray-900 dark:text-white">À traiter</p>
        </div>

        <ul v-if="elements.length" class="max-h-[60vh] divide-y divide-cream-200 overflow-y-auto dark:divide-gray-700">
          <li v-for="element in elements" :key="element.cle">
            <Link
              :href="element.href"
              class="flex min-h-14 items-center gap-3 px-4 py-3 hover:bg-cream-100 focus:bg-cream-100 focus:outline-none dark:hover:bg-gray-800 dark:focus:bg-gray-800"
              @click="ouvert = false"
            >
              <span class="flex h-8 min-w-8 shrink-0 items-center justify-center rounded-full bg-gold-500 px-2 text-sm font-bold text-white" aria-hidden="true">{{ element.nombre }}</span>
              <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ element.titre }}</span>
                <span class="block text-xs text-gray-700 dark:text-gray-300">{{ element.aide }}</span>
              </span>
              <svg class="h-4 w-4 shrink-0 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
            </Link>
          </li>
        </ul>
        <p v-else class="px-4 py-6 text-sm text-gray-700 dark:text-gray-300">Rien à traiter pour le moment.</p>
      </div>
    </Transition>
  </div>
</template>
