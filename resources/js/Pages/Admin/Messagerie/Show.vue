<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConversationThread from '@/Components/Messagerie/ConversationThread.vue';
import Button from '@/Components/UI/Button.vue';

const props = defineProps({
  fidele: { type: Object, required: true },
  messages: { type: Array, required: true },
  interlocuteur: { type: String, required: true },
  envoi_url: { type: String, required: true },
  statut: { type: String, default: null },
  peut_ecrire: { type: Boolean, default: true },
  decision_url: { type: String, default: null },
  configuration: { type: Object, required: true },
});

const supprimerUrl = (id) => route('admin.messagerie.supprimer', id);

const decision = useForm({ decision: '' });

function decider(choix) {
  decision.decision = choix;
  decision.patch(props.decision_url, { preserveScroll: true });
}
</script>

<template>
  <Head :title="`Conversation avec ${fidele.name}`" />

  <AdminLayout>
    <div class="mb-4">
      <Link :href="route('admin.messagerie.index')" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">← Toutes les conversations</Link>
      <h1 class="font-display text-3xl text-gray-900 dark:text-white">{{ fidele.name }}</h1>
    </div>

    <div
      v-if="statut === 'en_attente'"
      class="mx-auto mb-3 max-w-3xl rounded-2xl border border-gold-300 bg-gold-50 p-4 text-gray-900 dark:border-gold-700 dark:bg-gold-500/10 dark:text-gray-100"
      role="status"
    >
      <p class="font-semibold">Demande de contact</p>
      <p class="mt-1 text-sm">
        {{ fidele.name }} vous a écrit un premier message. Acceptez pour pouvoir lui répondre : il sera prévenu et pourra alors vous écrire librement.
      </p>
      <div class="mt-3 flex flex-wrap gap-3">
        <Button variant="primary" :loading="decision.processing" @click="decider('accepter')">Accepter</Button>
        <Button variant="secondary" :disabled="decision.processing" @click="decider('refuser')">Refuser</Button>
      </div>
      <p v-if="decision.errors.decision" class="mt-2 text-sm text-red-600">{{ decision.errors.decision }}</p>
    </div>
    <p
      v-else-if="statut === 'refusee'"
      class="mx-auto mb-3 max-w-3xl rounded-2xl border border-cream-300 bg-white p-4 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
    >
      Vous avez refusé cette demande de contact.
    </p>

    <ConversationThread
      class="mx-auto h-[calc(100dvh-14rem)] min-h-[26rem] max-w-3xl"
      :messages="messages"
      :envoi-url="envoi_url"
      :supprimer-url="supprimerUrl"
      :interlocuteur="interlocuteur"
      :configuration="configuration"
      :peut-ecrire="peut_ecrire"
    />
  </AdminLayout>
</template>
