<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AideLayout from '@/Layouts/AideLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ChampCaptures from '@/Components/Aide/ChampCaptures.vue';

const props = defineProps({
  ticket: { type: Object, required: true },
  messages: { type: Array, required: true },
});

const form = useForm({ message: '', captures: [] });

function envoyer() {
  form.post(route('aide.tickets.repondre', props.ticket.id), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => form.reset(),
  });
}

function fermer() {
  router.patch(route('aide.tickets.fermer', props.ticket.id), {}, { preserveScroll: true });
}
</script>

<template>
  <AideLayout>
    <Head :title="`Demande ${ticket.reference}`" />

    <PageHeader eyebrow="Aide" :title="ticket.sujet" :description="`${ticket.reference} · ${ticket.categorie} · envoyée le ${ticket.date}`">
      <template #actions>
        <Badge size="md">{{ ticket.statut_label }}</Badge>
        <Button variant="secondary" size="sm" :href="route('aide.tickets.index')">Mes demandes</Button>
      </template>
    </PageHeader>

    <div class="space-y-3">
      <Card padding="sm">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-gray-700 dark:text-gray-300">Votre demande</p>
        <p class="mt-1 whitespace-pre-line text-sm text-gray-900 dark:text-gray-100">{{ ticket.description }}</p>
        <ul v-if="ticket.pieces_jointes.length" class="mt-2 flex flex-wrap gap-2">
          <li v-for="piece in ticket.pieces_jointes" :key="piece.id"><a :href="piece.url" target="_blank" rel="noopener" class="text-sm font-semibold text-accent underline">{{ piece.nom }}</a></li>
        </ul>
      </Card>

      <Card v-for="message in messages" :key="message.id" padding="sm" :class="message.auteur === 'support' ? 'border-l-4 border-gold-500' : ''">
        <div class="flex items-baseline justify-between gap-2">
          <p class="font-semibold text-gray-900 dark:text-white">{{ message.nom }}</p>
          <p class="text-xs text-gray-700 dark:text-gray-300">{{ message.date }}</p>
        </div>
        <p class="mt-1 whitespace-pre-line text-sm text-gray-900 dark:text-gray-100">{{ message.message }}</p>
        <ul v-if="message.pieces_jointes.length" class="mt-2 flex flex-wrap gap-2">
          <li v-for="piece in message.pieces_jointes" :key="piece.id"><a :href="piece.url" target="_blank" rel="noopener" class="text-sm font-semibold text-accent underline">{{ piece.nom }}</a></li>
        </ul>
      </Card>
    </div>

    <Card v-if="ticket.peut_repondre" class="mt-4">
      <form class="space-y-4" @submit.prevent="envoyer">
        <Textarea v-model="form.message" label="Votre message" :rows="4" :error="form.errors.message" required />
        <ChampCaptures v-model="form.captures" :error="form.errors.captures" />
        <div class="flex flex-wrap items-center gap-3">
          <Button type="submit" variant="primary" :loading="form.processing">Envoyer</Button>
          <Button type="button" variant="ghost" @click="fermer">Problème réglé, fermer la demande</Button>
        </div>
      </form>
    </Card>
    <p v-else class="mt-4 text-sm text-gray-700 dark:text-gray-300">Cette demande est fermée. Pour un nouveau sujet, ouvrez une nouvelle demande.</p>
  </AideLayout>
</template>
