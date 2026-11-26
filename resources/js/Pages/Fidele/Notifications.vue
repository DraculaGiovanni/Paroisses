<script setup>
import { Head, router } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';

defineProps({
  notifications: { type: Object, required: true },
});

function marquerLue(notification) {
  router.patch(route('compte.notifications.lue', notification.id), {}, { preserveScroll: true });
}

function toutMarquerLu() {
  router.patch(route('compte.notifications.tout-lire'), {}, { preserveScroll: true });
}
</script>

<template>
  <FideleLayout>
    <Head title="Mes notifications" />

    <PageHeader eyebrow="Espace fidèle" title="Mes notifications" description="Réponses du curé, rendez-vous et informations de votre paroisse.">
      <template #actions>
        <Button variant="secondary" size="sm" @click="toutMarquerLu">Tout marquer comme lu</Button>
      </template>
    </PageHeader>

    <div v-auto-animate="{ duration: 300 }" class="space-y-3">
      <Card v-for="notification in notifications.data" :key="notification.id" padding="sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-semibold text-gray-900 dark:text-white">{{ notification.titre }}</p>
            <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ notification.message }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ notification.created_at }}</p>
          </div>
          <Badge :variant="notification.read_at ? 'default' : 'warning'" size="sm">{{ notification.read_at ? 'Lue' : 'Non lue' }}</Badge>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
          <Button v-if="notification.donnees?.urls?.rendezvous" variant="secondary" size="sm" :href="notification.donnees.urls.rendezvous">Choisir un autre créneau</Button>
          <Button v-if="notification.donnees?.urls?.message" variant="secondary" size="sm" :href="notification.donnees.urls.message">Voir la conversation</Button>
          <Button v-if="notification.donnees?.whatsapp_url" variant="gold" size="sm" :href="notification.donnees.whatsapp_url">Prévenir sur WhatsApp</Button>
          <Button v-if="!notification.read_at" variant="ghost" size="sm" @click="marquerLue(notification)">Marquer comme lue</Button>
        </div>
      </Card>
    </div>

    <EmptyState v-if="notifications.data.length === 0" title="Aucune notification" description="Vous serez prévenu ici dès que votre paroisse vous écrit." />

    <div class="mt-6 flex items-center justify-between gap-3">
      <Button v-if="notifications.prev_page_url" variant="secondary" :href="notifications.prev_page_url">Précédent</Button>
      <span />
      <Button v-if="notifications.next_page_url" variant="secondary" :href="notifications.next_page_url">Suivant</Button>
    </div>
  </FideleLayout>
</template>
