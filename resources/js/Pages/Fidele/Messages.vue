<script setup>
import { Head, Link } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import ConversationThread from '@/Components/Messagerie/ConversationThread.vue';

defineProps({
  messages: { type: Array, required: true },
  paroisse_active: { type: Object, default: null },
  autres_conversations: { type: Array, default: () => [] },
  interlocuteur: { type: String, default: 'Le curé' },
  envoi_url: { type: String, default: null },
  configuration: { type: Object, required: true },
});

const supprimerUrl = (id) => route('compte.messages.supprimer', id);
</script>

<template>
  <FideleLayout>
    <Head title="Messages au curé" />

    <div class="mb-4">
      <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Espace fidèle</p>
      <h1 class="font-display text-3xl text-gray-900 dark:text-white">Messages au curé</h1>
      <p v-if="paroisse_active" class="mt-1 text-sm text-gray-600 dark:text-gray-300">
        Conversation avec le curé de <strong class="text-gray-900 dark:text-white">{{ paroisse_active.nom }}</strong>.
        Texte, vocaux, photos et documents. Vos messages sont chiffrés.
      </p>

      <ul v-if="autres_conversations.length" class="mt-3 flex flex-wrap gap-2" aria-label="Autres conversations">
        <li v-for="conversation in autres_conversations" :key="conversation.slug">
          <Link
            :href="route('compte.messages', { paroisse: conversation.slug })"
            class="inline-flex min-h-11 items-center gap-2 rounded-full border border-cream-300 bg-white px-4 text-sm font-semibold text-gray-700 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
          >
            {{ conversation.nom }}
            <span v-if="conversation.non_lus" class="rounded-full bg-gold-500 px-2 text-xs font-bold text-white">{{ conversation.non_lus }}</span>
          </Link>
        </li>
      </ul>
    </div>

    <ConversationThread
      v-if="paroisse_active && envoi_url"
      :key="paroisse_active.slug"
      class="h-[calc(100dvh-15rem)] min-h-[26rem] lg:h-[calc(100dvh-13rem)]"
      :messages="messages"
      :envoi-url="envoi_url"
      :supprimer-url="supprimerUrl"
      :interlocuteur="interlocuteur"
      :configuration="configuration"
    />

    <p v-else class="rounded-2xl border border-cream-300 bg-white p-5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
      Choisissez d’abord votre paroisse pour écrire à son curé.
      <Link :href="route('compte.edit')" class="font-semibold text-accent">Choisir ma paroisse</Link>
    </p>
  </FideleLayout>
</template>
