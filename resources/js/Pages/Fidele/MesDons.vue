<script setup>
import { Head } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';

defineProps({
  dons: { type: Object, required: true },
  total_confirme: { type: Number, required: true },
});

const fcfa = (valeur) => `${new Intl.NumberFormat('fr-FR').format(valeur)} FCFA`;
const variantes = { confirme: 'success', en_attente: 'warning', refuse: 'danger' };
</script>

<template>
  <FideleLayout>
    <Head title="Mes dons" />

    <PageHeader eyebrow="Espace fidèle" title="Mes dons" description="Vos dons enregistrés avec ce compte et leur état de vérification." />

    <Card padding="sm" class="mb-4 border-t-2 border-gold-500">
      <p class="text-xs font-semibold uppercase tracking-[0.12em] text-gray-700 dark:text-gray-300">Total confirmé</p>
      <p class="mt-1 font-display text-3xl text-gray-900 dark:text-white">{{ fcfa(total_confirme) }}</p>
      <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">Merci pour votre générosité. Seuls les dons confirmés par la paroisse sont comptés.</p>
    </Card>

    <div class="space-y-3">
      <Card v-for="don in dons.data" :key="don.id" padding="sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-semibold text-gray-900 dark:text-white">{{ don.cause }}</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ don.paroisse }} · {{ don.date }}</p>
            <p v-if="don.motif_refus" class="mt-1 text-sm text-gray-700 dark:text-gray-300">Motif : {{ don.motif_refus }}</p>
          </div>
          <div class="text-right">
            <p class="font-display text-xl text-gray-900 dark:text-white">{{ fcfa(don.montant) }}</p>
            <Badge :variant="variantes[don.statut] ?? 'default'" size="sm">{{ don.statut_label }}</Badge>
          </div>
        </div>
      </Card>
    </div>

    <EmptyState v-if="dons.data.length === 0" title="Aucun don pour le moment" description="Vos dons faits en étant connecté apparaîtront ici." />

    <div class="mt-6 flex items-center justify-between gap-3">
      <Button v-if="dons.prev_page_url" variant="secondary" :href="dons.prev_page_url">Précédent</Button>
      <span />
      <Button v-if="dons.next_page_url" variant="secondary" :href="dons.next_page_url">Suivant</Button>
    </div>
  </FideleLayout>
</template>
