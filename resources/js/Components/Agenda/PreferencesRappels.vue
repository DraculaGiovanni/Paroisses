<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import { SONNERIES, useRappels } from '@/Composables/useRappels';

const page = usePage();
const { sonsPrets, sonsSouhaites, reglagesSon, modifierReglages, tester, activerSons, desactiverSons } = useRappels();

const enCours = ref('');
const erreur = ref('');
const etatNotifications = ref('inconnu');
const vibrationPossible = ref(false);

onMounted(() => {
  etatNotifications.value = 'Notification' in window ? Notification.permission : 'indisponible';
  vibrationPossible.value = 'vibrate' in navigator;
});

const slugParoisse = computed(() => page.props.paroisse?.slug ?? page.props.paroisse_suivie?.slug ?? null);

const TEXTE_NOTIFICATIONS = {
  granted: { titre: 'Activées sur cet appareil', detail: 'Vous êtes prévenu même quand la page est fermée.', classe: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200' },
  denied: { titre: 'Bloquées', detail: 'Autorisez les notifications pour ce site dans les réglages de votre navigateur, puis rechargez la page.', classe: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200' },
  default: { titre: 'Pas encore activées', detail: 'Activez-les pour être prévenu quand la page est fermée.', classe: 'bg-amber-100 text-amber-900 dark:bg-amber-900/30 dark:text-amber-200' },
  indisponible: { titre: 'Non disponibles', detail: 'Ce navigateur ne gère pas les notifications. L’alarme sonne seulement quand la page est ouverte.', classe: 'bg-cream-200 text-gray-800 dark:bg-gray-800 dark:text-gray-200' },
  inconnu: { titre: 'Vérification…', detail: '', classe: 'bg-cream-200 text-gray-800 dark:bg-gray-800 dark:text-gray-200' },
};

const notifications = computed(() => TEXTE_NOTIFICATIONS[etatNotifications.value] ?? TEXTE_NOTIFICATIONS.inconnu);

async function basculerSons() {
  erreur.value = '';

  if (sonsPrets.value) {
    desactiverSons();

    return;
  }

  const ok = await activerSons();
  if (!ok) {
    erreur.value = 'Le son n’a pas pu être activé sur ce navigateur.';
  }
}

async function ecouter(cle) {
  erreur.value = '';
  enCours.value = cle;

  const ok = await tester(cle);
  if (!ok) {
    erreur.value = 'Le son n’a pas pu être activé sur ce navigateur.';
  }

  setTimeout(() => { if (enCours.value === cle) enCours.value = ''; }, 1600);
}

function choisir(cle) {
  modifierReglages({ sonnerie: cle });
  ecouter(cle);
}
</script>

<template>
  <section aria-labelledby="titre-sons">
    <h2 id="titre-sons" class="font-display text-xl text-gray-900 dark:text-white">Sons et rappels</h2>
    <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
      Réglages propres à cet appareil, pour les rappels de votre agenda.
    </p>

    <!-- Interrupteur principal -->
    <div class="mt-5 flex items-start justify-between gap-4">
      <div class="min-w-0">
        <p id="libelle-alarme" class="font-medium text-gray-900 dark:text-white">Alarme sonore</p>
        <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
          Elle sonne quand l’application est ouverte dans votre navigateur. Un message s’affiche toujours à l’écran.
        </p>
      </div>
      <button
        type="button"
        role="switch"
        :aria-checked="sonsPrets"
        aria-labelledby="libelle-alarme"
        :class="['relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors', sonsPrets ? 'bg-accent' : 'bg-gray-400 dark:bg-gray-600']"
        @click="basculerSons"
      >
        <span :class="['inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform', sonsPrets ? 'translate-x-6' : 'translate-x-1']"></span>
      </button>
    </div>
    <p v-if="!sonsPrets && sonsSouhaites" class="mt-2 text-sm text-amber-800 dark:text-amber-300" role="status">
      Le navigateur demande un clic pour relancer le son : touchez l’interrupteur.
    </p>
    <p v-if="erreur" class="mt-2 text-sm text-red-700 dark:text-red-300" role="alert">{{ erreur }}</p>

    <!-- Réglages détaillés, visibles quand le son est actif -->
    <div v-if="sonsPrets" class="mt-6 space-y-6 border-t border-cream-200 pt-6 dark:border-gray-700">
      <fieldset>
        <legend class="font-medium text-gray-900 dark:text-white">Sonnerie</legend>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
          <label
            v-for="(sonnerie, cle) in SONNERIES"
            :key="cle"
            :class="[
              'relative flex cursor-pointer flex-col gap-1 rounded-2xl border p-4 transition',
              reglagesSon.sonnerie === cle ? 'border-accent ring-2 ring-accent' : 'border-cream-300 hover:bg-cream-100 dark:border-gray-700 dark:hover:bg-gray-800',
            ]"
          >
            <input
              type="radio"
              name="sonnerie"
              class="sr-only"
              :value="cle"
              :checked="reglagesSon.sonnerie === cle"
              @change="choisir(cle)"
            />
            <span class="flex items-center justify-between gap-2">
              <span class="font-semibold text-gray-900 dark:text-white">{{ sonnerie.libelle }}</span>
              <span class="flex h-4 items-end gap-0.5" aria-hidden="true">
                <span v-for="barre in 4" :key="barre" :class="['w-1 rounded-sm bg-accent', enCours === cle ? 'motion-safe:animate-pulse h-4' : 'h-1.5']" :style="{ animationDelay: `${barre * 90}ms` }"></span>
              </span>
            </span>
            <span class="text-sm text-gray-700 dark:text-gray-300">{{ sonnerie.description }}</span>
          </label>
        </div>
      </fieldset>

      <div>
        <label for="volume-alarme" class="flex items-center justify-between font-medium text-gray-900 dark:text-white">
          Volume
          <span class="text-sm font-normal tabular-nums text-gray-700 dark:text-gray-300">{{ reglagesSon.volume }} %</span>
        </label>
        <input
          id="volume-alarme"
          type="range"
          min="10"
          max="100"
          step="5"
          :value="reglagesSon.volume"
          class="mt-2 w-full accent-[var(--accent,#1E40AF)]"
          @input="modifierReglages({ volume: Number($event.target.value) })"
          @change="ecouter(reglagesSon.sonnerie)"
        />
        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Réglez aussi le volume de votre appareil : il s’ajoute à celui-ci.</p>
      </div>

      <div v-if="vibrationPossible" class="flex items-start justify-between gap-4">
        <div class="min-w-0">
          <p id="libelle-vibration" class="font-medium text-gray-900 dark:text-white">Vibration</p>
          <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">Fait vibrer l’appareil en même temps que l’alarme.</p>
        </div>
        <button
          type="button"
          role="switch"
          :aria-checked="reglagesSon.vibration"
          aria-labelledby="libelle-vibration"
          :class="['relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors', reglagesSon.vibration ? 'bg-accent' : 'bg-gray-400 dark:bg-gray-600']"
          @click="modifierReglages({ vibration: !reglagesSon.vibration })"
        >
          <span :class="['inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform', reglagesSon.vibration ? 'translate-x-6' : 'translate-x-1']"></span>
        </button>
      </div>

      <Button variant="secondary" @click="ecouter(reglagesSon.sonnerie)">Tester le son</Button>
    </div>

    <!-- Notifications : l'alarme ne sonne pas page fermée -->
    <div class="mt-6 border-t border-cream-200 pt-6 dark:border-gray-700">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="font-medium text-gray-900 dark:text-white">Notifications sur l’appareil</p>
        <span :class="['inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold', notifications.classe]">{{ notifications.titre }}</span>
      </div>
      <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
        Page fermée, aucun son ne peut être joué : c’est la notification de l’appareil qui vous prévient.
        {{ notifications.detail }}
      </p>
      <Link
        v-if="slugParoisse && etatNotifications !== 'indisponible'"
        :href="route('paroisse.app.install', slugParoisse)"
        class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-accent hover:underline"
      >
        {{ etatNotifications === 'granted' ? 'Gérer les notifications' : 'Activer les notifications' }}
      </Link>
    </div>
  </section>
</template>
