<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Button from '@/Components/UI/Button.vue';

defineProps({
  conversations: { type: Object, required: true },
});
</script>

<template>
  <Head title="Messages au curé" />

  <AdminLayout>
    <PageHeader
      eyebrow="Fidèles"
      title="Messages au curé"
      description="Une conversation par fidèle : texte, messages vocaux, photos et documents."
    />

    <ul v-auto-animate="{ duration: 300 }" class="divide-y divide-cream-200 overflow-hidden rounded-2xl border border-cream-300 bg-white dark:divide-gray-800 dark:border-gray-700 dark:bg-gray-900">
      <li v-for="conversation in conversations.data" :key="conversation.fidele_id">
        <Link :href="conversation.url" class="flex min-h-16 items-center gap-4 px-4 py-3 transition-colors hover:bg-cream-100 dark:hover:bg-gray-800">
          <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-accent text-lg font-semibold text-white" aria-hidden="true">
            {{ conversation.nom.charAt(0).toUpperCase() }}
          </span>
          <span class="min-w-0 flex-1">
            <span class="flex items-baseline justify-between gap-2">
              <span class="flex min-w-0 items-center gap-2">
                <span :class="['truncate', conversation.non_lus ? 'font-bold text-gray-900 dark:text-white' : 'font-semibold text-gray-900 dark:text-white']">{{ conversation.nom }}</span>
                <span v-if="conversation.statut === 'en_attente'" class="shrink-0 rounded-full bg-gold-500 px-2 py-0.5 text-xs font-semibold text-white">À accepter</span>
                <span v-else-if="conversation.statut === 'refusee'" class="shrink-0 rounded-full bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-800 dark:bg-gray-700 dark:text-gray-200">Refusée</span>
              </span>
              <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ conversation.date }}</span>
            </span>
            <span class="flex items-center justify-between gap-2">
              <span :class="['truncate text-sm', conversation.non_lus ? 'font-medium text-gray-900 dark:text-gray-100' : 'text-gray-600 dark:text-gray-400']">
                <template v-if="conversation.moi">Vous : </template>{{ conversation.apercu }}
              </span>
              <span v-if="conversation.non_lus" class="flex h-6 min-w-6 shrink-0 items-center justify-center rounded-full bg-gold-500 px-2 text-xs font-bold text-white">{{ conversation.non_lus }}</span>
            </span>
          </span>
        </Link>
      </li>
    </ul>

    <EmptyState
      v-if="conversations.data.length === 0"
      title="Aucune conversation"
      description="Les messages des fidèles de votre paroisse apparaîtront ici."
    />

    <div class="mt-6 flex items-center justify-between gap-3">
      <Button v-if="conversations.prev_page_url" variant="secondary" :href="conversations.prev_page_url">Précédent</Button>
      <span />
      <Button v-if="conversations.next_page_url" variant="secondary" :href="conversations.next_page_url">Suivant</Button>
    </div>
  </AdminLayout>
</template>
