<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AideLayout from '@/Layouts/AideLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';

defineProps({
  tickets: { type: Object, required: true },
});

const variantes = { ouvert: 'info', en_cours: 'warning', attente_demandeur: 'warning', resolu: 'success', ferme: 'secondary' };
</script>

<template>
  <AideLayout>
    <Head title="Mes demandes d’aide" />

    <PageHeader eyebrow="Aide" title="Mes demandes" description="Le suivi de vos échanges avec le support.">
      <template #actions>
        <Button variant="primary" size="sm" :href="route('aide.tickets.create')">Nouvelle demande</Button>
      </template>
    </PageHeader>

    <div class="space-y-3">
      <Link v-for="ticket in tickets.data" :key="ticket.id" :href="route('aide.tickets.show', ticket.id)" class="block">
        <Card padding="sm" class="transition-shadow hover:shadow-md">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="font-semibold text-gray-900 dark:text-white">{{ ticket.sujet }}</p>
              <p class="text-sm text-gray-700 dark:text-gray-300">{{ ticket.reference }} · {{ ticket.categorie }} · {{ ticket.date }}</p>
            </div>
            <div class="flex items-center gap-2">
              <Badge v-if="ticket.reponse_non_lue" variant="warning" size="sm">Nouvelle réponse</Badge>
              <Badge :variant="variantes[ticket.statut] ?? 'default'" size="sm">{{ ticket.statut_label }}</Badge>
            </div>
          </div>
        </Card>
      </Link>
    </div>

    <EmptyState v-if="tickets.data.length === 0" title="Aucune demande" description="Une question, un souci ? Écrivez-nous, nous répondons ici." />

    <div class="mt-6 flex items-center justify-between gap-3">
      <Button v-if="tickets.prev_page_url" variant="secondary" :href="tickets.prev_page_url">Précédent</Button>
      <span />
      <Button v-if="tickets.next_page_url" variant="secondary" :href="tickets.next_page_url">Suivant</Button>
    </div>
  </AideLayout>
</template>
