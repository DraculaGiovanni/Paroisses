<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConversationThread from '@/Components/Messagerie/ConversationThread.vue';

const props = defineProps({
  fidele: { type: Object, required: true },
  messages: { type: Array, required: true },
  interlocuteur: { type: String, required: true },
  envoi_url: { type: String, required: true },
  configuration: { type: Object, required: true },
});

const supprimerUrl = (id) => route('admin.messagerie.supprimer', id);
</script>

<template>
  <Head :title="`Conversation avec ${fidele.name}`" />

  <AdminLayout>
    <div class="mb-4">
      <Link :href="route('admin.messagerie.index')" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent">← Toutes les conversations</Link>
      <h1 class="font-display text-3xl text-gray-900 dark:text-white">{{ fidele.name }}</h1>
    </div>

    <ConversationThread
      class="h-[calc(100dvh-14rem)] min-h-[26rem]"
      :messages="messages"
      :envoi-url="envoi_url"
      :supprimer-url="supprimerUrl"
      :interlocuteur="interlocuteur"
      :configuration="configuration"
    />
  </AdminLayout>
</template>
