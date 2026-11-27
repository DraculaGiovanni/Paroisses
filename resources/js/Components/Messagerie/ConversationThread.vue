<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import MessageBubble from '@/Components/Messagerie/MessageBubble.vue';
import { useAudioRecorder } from '@/Composables/useAudioRecorder';
import { notify } from '@/alerts';

/**
 * Conversation façon WhatsApp : bulles, réponse à un message, messages vocaux,
 * photos, vidéos et documents (bouton, glisser-déposer ou collage), accusés de lecture.
 * Le fil est actualisé automatiquement tant que la page est ouverte.
 */
const props = defineProps({
  messages: { type: Array, required: true },
  envoiUrl: { type: String, required: true },
  supprimerUrl: { type: Function, required: true },
  interlocuteur: { type: String, default: 'Le curé' },
  configuration: { type: Object, required: true },
  peutEcrire: { type: Boolean, default: true },
});

const liste = ref(null);
const champ = ref(null);
const selecteur = ref(null);
const texte = ref('');
const fichiers = ref([]);
const reponse = ref(null);
const envoiEnCours = ref(false);
const survol = ref(false);
const image = ref(null);

const enregistreur = useAudioRecorder({
  dureeMax: props.configuration.duree_max_vocal,
  onLimite: (resultat) => envoyerVocal(resultat),
});

const peutEnvoyer = computed(() => texte.value.trim() !== '' || fichiers.value.length > 0);
const tailleMaxOctets = computed(() => props.configuration.taille_max_ko * 1024);

const groupes = computed(() => {
  const resultat = [];

  for (const message of props.messages) {
    const dernier = resultat[resultat.length - 1];
    if (!dernier || dernier.jour !== message.jour) {
      resultat.push({ jour: message.jour, libelle: message.jour_label, messages: [message] });
    } else {
      dernier.messages.push(message);
    }
  }

  return resultat;
});

function minutes(secondes) {
  return `${Math.floor(secondes / 60)}:${String(secondes % 60).padStart(2, '0')}`;
}

function procheDuBas() {
  const element = liste.value;

  return !element || element.scrollHeight - element.scrollTop - element.clientHeight < 160;
}

function descendre(doucement = true) {
  nextTick(() => {
    const element = liste.value;
    if (!element) return;
    const sansAnimation = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    element.scrollTo({ top: element.scrollHeight, behavior: doucement && !sansAnimation ? 'smooth' : 'auto' });
  });
}

watch(
  () => props.messages.length,
  (nouveau, ancien) => {
    const dernier = props.messages[props.messages.length - 1];
    if (nouveau > ancien && (procheDuBas() || dernier?.mine)) descendre();
  },
);

function aller(id) {
  const cible = document.getElementById(`msg-${id}`);
  if (!cible) return;
  cible.scrollIntoView({ block: 'center', behavior: 'smooth' });
  cible.classList.add('bg-gold-100', 'dark:bg-gray-700');
  setTimeout(() => cible.classList.remove('bg-gold-100', 'dark:bg-gray-700'), 1400);
}

function repondre(message) {
  reponse.value = {
    id: message.id,
    auteur: message.mine ? 'Vous' : props.interlocuteur,
    apercu: message.corps || (message.fichier ? `Pièce jointe : ${message.fichier.nom}` : ''),
  };
  nextTick(() => champ.value?.focus());
}

function supprimer(message) {
  router.delete(props.supprimerUrl(message.id), { preserveScroll: true, preserveState: true });
}

function ajouterFichiers(liste_) {
  for (const fichier of Array.from(liste_)) {
    if (fichier.size > tailleMaxOctets.value) {
      notify('error', `« ${fichier.name} » dépasse ${Math.round(props.configuration.taille_max_ko / 1024)} Mo.`);
      continue;
    }
    fichiers.value.push(fichier);
  }
}

function surSelection(evenement) {
  ajouterFichiers(evenement.target.files);
  evenement.target.value = '';
}

function surDepot(evenement) {
  survol.value = false;
  if (evenement.dataTransfer?.files?.length) ajouterFichiers(evenement.dataTransfer.files);
}

function surCollage(evenement) {
  const collés = Array.from(evenement.clipboardData?.files ?? []);
  if (collés.length) {
    evenement.preventDefault();
    ajouterFichiers(collés);
  }
}

function poster(donnees) {
  return new Promise((resolve) => {
    router.post(props.envoiUrl, donnees, {
      forceFormData: true,
      preserveScroll: true,
      preserveState: true,
      only: ['messages'],
      onSuccess: () => resolve(true),
      onError: () => resolve(false),
    });
  });
}

async function envoyer() {
  if (!peutEnvoyer.value || envoiEnCours.value) return;

  envoiEnCours.value = true;
  const legende = texte.value.trim();
  const aEnvoyer = fichiers.value.length
    ? fichiers.value.map((fichier, index) => ({ corps: index === 0 ? legende : '', fichier }))
    : [{ corps: legende }];

  for (const [index, donnees] of aEnvoyer.entries()) {
    const envoye = await poster({
      ...donnees,
      ...(reponse.value && index === 0 ? { reponse_a_id: reponse.value.id } : {}),
    });

    if (!envoye) {
      envoiEnCours.value = false;

      return;
    }
  }

  texte.value = '';
  fichiers.value = [];
  reponse.value = null;
  envoiEnCours.value = false;
  ajusterChamp();
  descendre();
}

async function envoyerVocal(resultat) {
  if (!resultat) return;

  envoiEnCours.value = true;
  await poster({
    fichier: resultat.fichier,
    vocal: true,
    duree: resultat.duree,
    ...(reponse.value ? { reponse_a_id: reponse.value.id } : {}),
  });
  reponse.value = null;
  envoiEnCours.value = false;
  descendre();
}

async function demarrerVocal() {
  const demarre = await enregistreur.demarrer();
  if (!demarre && enregistreur.erreur.value) notify('error', enregistreur.erreur.value);
}

async function terminerVocal() {
  await envoyerVocal(await enregistreur.arreter());
}

function ajusterChamp() {
  nextTick(() => {
    const element = champ.value;
    if (!element) return;
    element.style.height = 'auto';
    element.style.height = `${Math.min(element.scrollHeight, 140)}px`;
  });
}

function surTouche(evenement) {
  // Entrée envoie sur ordinateur ; sur téléphone elle va à la ligne.
  if (evenement.key === 'Enter' && !evenement.shiftKey && window.matchMedia('(pointer: fine)').matches) {
    evenement.preventDefault();
    envoyer();
  }
}

let sondage = null;
onMounted(() => {
  descendre(false);
  sondage = setInterval(() => {
    if (document.visibilityState === 'visible' && !envoiEnCours.value && !enregistreur.enregistrement.value) {
      router.reload({ only: ['messages'], preserveScroll: true, preserveState: true, showProgress: false });
    }
  }, props.configuration.actualisation * 1000);
});
onBeforeUnmount(() => clearInterval(sondage));

function formaterTaille(octets) {
  return octets < 1024 * 1024 ? `${Math.max(1, Math.round(octets / 1024))} Ko` : `${(octets / 1024 / 1024).toFixed(1).replace('.', ',')} Mo`;
}
</script>

<template>
  <div
    class="relative flex min-h-0 flex-col overflow-hidden rounded-3xl border border-cream-300 bg-cream-100 shadow-soft dark:border-gray-700 dark:bg-gray-900"
    @dragover.prevent="survol = true"
    @dragleave.prevent="survol = false"
    @drop.prevent="surDepot"
  >
    <!-- Fil des messages -->
    <div ref="liste" class="min-h-0 flex-1 space-y-2 overflow-y-auto px-3 py-4 sm:px-5" role="log" aria-live="polite" aria-label="Messages">
      <p v-if="messages.length === 0" class="py-10 text-center text-sm text-gray-600 dark:text-gray-400">
        Aucun message pour le moment. Écrivez le premier ci-dessous.
      </p>

      <template v-for="groupe in groupes" :key="groupe.jour">
        <div class="sticky top-0 z-10 flex justify-center py-1">
          <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-medium capitalize text-gray-600 shadow-soft dark:bg-gray-800/90 dark:text-gray-300">{{ groupe.libelle }}</span>
        </div>
        <MessageBubble
          v-for="message in groupe.messages"
          :key="message.id"
          :message="message"
          @repondre="repondre"
          @supprimer="supprimer"
          @aller="aller"
          @voir-image="image = $event"
        />
      </template>
    </div>

    <!-- Zone de dépôt -->
    <Transition name="depot">
      <div v-if="survol" class="absolute inset-0 z-20 flex items-center justify-center bg-accent/80 text-lg font-semibold text-white">
        Déposez vos fichiers pour les envoyer
      </div>
    </Transition>

    <!-- Saisie -->
    <form v-if="peutEcrire" class="border-t border-cream-300 bg-white p-3 dark:border-gray-700 dark:bg-gray-900" @submit.prevent="envoyer">
      <div v-if="reponse" class="mb-2 flex items-start gap-2 rounded-xl border-l-4 border-accent bg-cream-100 px-3 py-2 text-xs dark:bg-gray-800">
        <div class="min-w-0 flex-1">
          <p class="font-semibold text-accent">Réponse à {{ reponse.auteur }}</p>
          <p class="line-clamp-2 text-gray-700 dark:text-gray-300">{{ reponse.apercu }}</p>
        </div>
        <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 hover:bg-cream-200" aria-label="Annuler la réponse" @click="reponse = null">✕</button>
      </div>

      <ul v-if="fichiers.length" class="mb-2 flex flex-wrap gap-2">
        <li v-for="(fichier, index) in fichiers" :key="fichier.name + index" class="flex max-w-full items-center gap-2 rounded-xl bg-cream-100 px-3 py-1.5 text-xs dark:bg-gray-800">
          <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.44 11.05l-9.19 9.19a6 6 0 01-8.49-8.49l9.19-9.19a4 4 0 015.66 5.66l-9.2 9.19a2 2 0 01-2.83-2.83l8.49-8.48" /></svg>
          <span class="truncate">{{ fichier.name }}</span>
          <span class="shrink-0 text-gray-500">{{ formaterTaille(fichier.size) }}</span>
          <button type="button" class="shrink-0 text-gray-500 hover:text-red-600" :aria-label="`Retirer ${fichier.name}`" @click="fichiers.splice(index, 1)">✕</button>
        </li>
      </ul>

      <!-- Enregistrement en cours -->
      <div v-if="enregistreur.enregistrement.value" class="flex items-center gap-3">
        <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-red-600 hover:bg-red-50" aria-label="Annuler l'enregistrement" title="Annuler" @click="enregistreur.annuler">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-1 12a2 2 0 01-2 2H8a2 2 0 01-2-2L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16" /></svg>
        </button>
        <span class="flex flex-1 items-center gap-2 text-sm font-medium text-gray-800 dark:text-gray-200" role="status">
          <span class="h-3 w-3 animate-pulse rounded-full bg-red-600" aria-hidden="true" />
          Enregistrement… {{ minutes(enregistreur.secondes.value) }}
        </span>
        <button type="button" class="inline-flex h-11 min-w-11 items-center justify-center rounded-full bg-accent px-4 text-white hover:bg-accent-hover" aria-label="Envoyer le message vocal" @click="terminerVocal">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.4 20.4l17.45-7.48a1 1 0 000-1.84L3.4 3.6a.99.99 0 00-1.39.91L2 9.12c0 .5.37.93.87.99L17 12 2.87 13.88c-.5.07-.87.5-.87 1l.01 4.61c0 .71.73 1.2 1.39.91z" /></svg>
        </button>
      </div>

      <div v-else class="flex items-end gap-2">
        <input ref="selecteur" type="file" multiple class="hidden" @change="surSelection" />
        <button type="button" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-gray-600 hover:bg-cream-200 dark:text-gray-300 dark:hover:bg-gray-800" aria-label="Joindre un fichier, une photo ou un document" title="Joindre" @click="selecteur.click()">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.17 7l-6.59 6.59a2 2 0 102.83 2.83l6.59-6.59a4 4 0 00-5.66-5.66L5.76 11.76a6 6 0 108.48 8.48L20 14.5" /></svg>
        </button>

        <textarea
          ref="champ"
          v-model="texte"
          rows="1"
          maxlength="4000"
          class="max-h-36 min-h-11 flex-1 resize-none rounded-2xl border-cream-300 bg-cream-50 px-4 py-2.5 text-sm focus:border-accent focus:ring-accent dark:border-gray-700 dark:bg-gray-800"
          placeholder="Écrire un message"
          aria-label="Votre message"
          @input="ajusterChamp"
          @keydown="surTouche"
          @paste="surCollage"
        />

        <button
          v-if="peutEnvoyer"
          type="submit"
          class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-accent text-white transition-colors hover:bg-accent-hover disabled:opacity-60"
          :disabled="envoiEnCours"
          aria-label="Envoyer"
        >
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.4 20.4l17.45-7.48a1 1 0 000-1.84L3.4 3.6a.99.99 0 00-1.39.91L2 9.12c0 .5.37.93.87.99L17 12 2.87 13.88c-.5.07-.87.5-.87 1l.01 4.61c0 .71.73 1.2 1.39.91z" /></svg>
        </button>
        <button
          v-else
          type="button"
          class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-accent text-white transition-colors hover:bg-accent-hover"
          aria-label="Enregistrer un message vocal"
          title="Message vocal"
          @click="demarrerVocal"
        >
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14a3 3 0 003-3V6a3 3 0 10-6 0v5a3 3 0 003 3zm5-3a5 5 0 01-10 0m5 5v4m-3 0h6" /></svg>
        </button>
      </div>
    </form>

    <!-- Visionneuse de photo -->
    <Teleport to="body">
      <Transition name="depot">
        <div v-if="image" class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4" role="dialog" aria-modal="true" :aria-label="image.nom" @click.self="image = null">
          <img :src="image.url" :alt="image.nom" class="max-h-full max-w-full rounded-xl object-contain" />
          <a :href="`${image.url}?telecharger=1`" :download="image.nom" class="absolute left-4 top-4 rounded-full bg-white/90 px-4 py-2 text-sm font-semibold text-gray-900">Télécharger</a>
          <button type="button" class="absolute right-4 top-4 inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/90 text-gray-900" aria-label="Fermer" @click="image = null">✕</button>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.depot-enter-active,
.depot-leave-active {
  transition: opacity 250ms ease;
}
.depot-enter-from,
.depot-leave-to {
  opacity: 0;
}
</style>
