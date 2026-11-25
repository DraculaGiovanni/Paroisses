<template>
  <Head :title="`Application — ${paroisse.nom}`" />

  <main
    class="min-h-screen bg-cream-50 px-4 py-8 dark:bg-gray-950 sm:px-6 sm:py-12"
    :style="{ '--accent': paroisse.couleur_principale || '#1E40AF' }"
  >
    <div class="mx-auto max-w-3xl">
      <header>
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">
          {{ paroisse.nom }}
        </p>
        <h1 class="mt-3 font-display text-4xl text-gray-900 dark:text-white sm:text-5xl">
          L'application de votre paroisse
        </h1>
        <p class="mt-4 max-w-2xl leading-relaxed text-gray-600 dark:text-gray-400">
          Installez l'application sur votre téléphone pour recevoir les actualités de la paroisse.
          Aucun compte n'est nécessaire : elle est déjà rattachée à {{ paroisse.nom }}.
        </p>
      </header>

      <div
        v-if="message"
        role="status"
        class="mt-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/50 dark:bg-green-950/30 dark:text-green-200"
      >
        {{ message }}
      </div>

      <div
        v-if="erreur"
        role="alert"
        class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-200"
      >
        {{ erreur }}
      </div>

      <div class="mt-8 space-y-6">
        <Card>
          <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-700 dark:text-gold-300">
            1 — Installation
          </p>
          <h2 class="mt-2 font-display text-2xl text-gray-900 dark:text-white">
            Garder la paroisse à portée de main
          </h2>
          <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
            L'application s'ajoute à l'écran d'accueil comme n'importe quelle application.
            Elle fonctionne avec les données de votre paroisse, sans inscription.
          </p>

          <div class="mt-5 flex flex-wrap gap-3">
            <Button variant="gold" size="lg" :disabled="occupe" @click="installer">
              Installer l'application
            </Button>
            <Button
              :href="route('paroisse.show', paroisse.slug)"
              variant="secondary"
              size="lg"
            >
              Voir la page de la paroisse
            </Button>
          </div>

          <div
            v-if="afficherInstructions"
            class="mt-5 rounded-2xl bg-cream-100 p-4 text-sm leading-relaxed text-gray-700 dark:bg-gray-800 dark:text-gray-300"
          >
            <p class="font-semibold text-gray-900 dark:text-white">Sur Android :</p>
            <p class="mt-1">ouvrez le menu du navigateur, puis « Ajouter à l'écran d'accueil » ou « Installer l'application ».</p>
            <p class="mt-3 font-semibold text-gray-900 dark:text-white">Sur iPhone :</p>
            <p class="mt-1">appuyez sur le bouton Partager, puis « Sur l'écran d'accueil ».</p>
          </div>
        </Card>

        <Card>
          <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gold-700 dark:text-gold-300">
            2 — Notifications
          </p>
          <h2 class="mt-2 font-display text-2xl text-gray-900 dark:text-white">
            Être prévenu des événements
          </h2>
          <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
            Quand le curé ou l'équipe publie une annonce ou un événement, une notification
            s'affiche sur votre téléphone. Aucune donnée personnelle n'est demandée.
          </p>

          <div v-if="!push_disponible" class="mt-5 rounded-xl bg-cream-100 px-4 py-3 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            Les notifications ne sont pas disponibles sur cet appareil ou nécessitent une connexion sécurisée (HTTPS).
          </div>

          <div v-else class="mt-5 flex flex-wrap gap-3">
            <Button
              v-if="!abonne"
              variant="gold"
              size="lg"
              :loading="occupe"
              :disabled="occupe"
              @click="activerNotifications"
            >
              Activer les notifications
            </Button>
            <Button
              v-else
              variant="secondary"
              size="lg"
              :loading="occupe"
              :disabled="occupe"
              @click="desactiverNotifications"
            >
              Désactiver les notifications
            </Button>
          </div>
        </Card>

        <Card>
          <h2 class="font-display text-xl text-gray-900 dark:text-white">
            Une question ?
          </h2>
          <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
            Cette application est gratuite et sans publicité. Vos données restent chez {{ paroisse.nom }}.
          </p>
          <Link
            :href="route('paroisse.show', paroisse.slug)"
            class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-accent underline-offset-4 hover:underline dark:text-spiritual-300"
          >
            Retour à la page de la paroisse
          </Link>
        </Card>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';

const props = defineProps({
  paroisse: { type: Object, required: true },
  vapid_public_key: { type: String, default: null },
  push_enabled: { type: Boolean, default: false },
});

const installEvent = ref(null);
const canInstall = ref(false);
const push_disponible = ref(false);
const abonne = ref(false);
const occupe = ref(false);
const afficherInstructions = ref(false);
const message = ref('');
const erreur = ref('');
let subscription = null;

const paroisseUrl = computed(() => window.location.origin + '/p/' + props.paroisse.slug);

function onBeforeInstallPrompt(event) {
  event.preventDefault();
  installEvent.value = event;
  canInstall.value = true;
}

onMounted(async () => {
  localStorage.setItem('paroisses_paroisse_slug', props.paroisse.slug);

  window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt);

  push_disponible.value = props.push_enabled
    && typeof window !== 'undefined'
    && 'Notification' in window
    && 'PushManager' in window
    && window.isSecureContext;

  if (!push_disponible.value) {
    return;
  }

  try {
    const pwa = await import('@/pwa');
    const registration = await pwa.registerServiceWorker();

    if (registration && Notification.permission === 'granted') {
      subscription = await registration.pushManager.getSubscription();
      abonne.value = subscription !== null;
    }
  } catch (error) {
    // Silencieux : l'utilisateur pourra réessayer depuis le bouton.
  }
});

onUnmounted(() => {
  window.removeEventListener('beforeinstallprompt', onBeforeInstallPrompt);
});

async function installer() {
  if (!installEvent.value) {
    afficherInstructions.value = true;

    return;
  }

  await installEvent.value.prompt();
  const choix = await installEvent.value.userChoice;

  if (choix.outcome === 'accepted') {
    canInstall.value = false;
    message.value = 'L’application a été installée sur cet appareil.';
  }

  installEvent.value = null;
}

async function activerNotifications() {
  occupe.value = true;
  erreur.value = '';

  try {
    const permission = await Notification.requestPermission();

    if (permission !== 'granted') {
      erreur.value = 'L’autorisation a été refusée. Vous pouvez la modifier dans les réglages du navigateur.';

      return;
    }

    const pwa = await import('@/pwa');
    const registration = await pwa.registerServiceWorker();

    if (!registration) {
      throw new Error('Service worker indisponible.');
    }

    subscription = await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: pwa.urlBase64ToUint8Array(props.vapid_public_key),
    });

    const keys = subscription.toJSON().keys;
    const response = await fetch(route('paroisse.app.subscribe', props.paroisse.slug), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': pwa.csrfToken(),
      },
      body: JSON.stringify({
        device_id: pwa.getDeviceId(),
        endpoint: subscription.endpoint,
        p256dh: keys.p256dh,
        auth: keys.auth,
      }),
    });

    if (!response.ok) {
      await lireErreur(response);

      return;
    }

    abonne.value = true;
    message.value = 'Les notifications sont activées pour cette paroisse.';
  } catch (error) {
    erreur.value = 'L’activation a échoué. Vérifiez les autorisations de votre navigateur puis réessayez.';
  } finally {
    occupe.value = false;
  }
}

async function desactiverNotifications() {
  occupe.value = true;
  erreur.value = '';

  try {
    const pwa = await import('@/pwa');
    const response = await fetch(route('paroisse.app.unsubscribe', props.paroisse.slug), {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': pwa.csrfToken(),
      },
      body: JSON.stringify({ device_id: pwa.getDeviceId() }),
    });

    if (!response.ok) {
      await lireErreur(response);

      return;
    }

    if (subscription) {
      await subscription.unsubscribe();
      subscription = null;
    }

    abonne.value = false;
    message.value = 'Les notifications ont été désactivées.';
  } catch (error) {
    erreur.value = 'La désactivation a échoué. Veuillez réessayer.';
  } finally {
    occupe.value = false;
  }
}

async function lireErreur(response) {
  try {
    const data = await response.json();
    erreur.value = data.message
      || (data.errors && Object.values(data.errors)[0]?.[0])
      || 'Une erreur est survenue. Veuillez réessayer.';
  } catch (error) {
    erreur.value = 'Une erreur est survenue. Veuillez réessayer.';
  }
}
</script>
