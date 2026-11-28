<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Select from '@/Components/UI/Select.vue';
import Input from '@/Components/UI/Input.vue';

const props = defineProps({
  tickets: { type: Object, required: true },
  filtres: { type: Object, required: true },
  statuts: { type: Object, required: true },
  categories: { type: Object, required: true },
});

const recherche = ref(props.filtres.q ?? '');

const optionsStatut = computed(() => [
  { value: 'actifs', label: 'À traiter (ouverts et en cours)' },
  ...Object.entries(props.statuts).map(([value, label]) => ({ value, label })),
]);
const optionsCategorie = computed(() => [
  { value: '', label: 'Toutes les catégories' },
  ...Object.entries(props.categories).map(([value, label]) => ({ value, label })),
]);

function filtrer(changement) {
  const valeurs = { ...props.filtres, q: recherche.value, ...changement };
  Object.keys(valeurs).forEach((cle) => { if (!valeurs[cle]) delete valeurs[cle]; });
  router.get(route('support.tickets.index'), valeurs, { preserveScroll: true, preserveState: true });
}

const variantesPriorite = { haute: 'danger', normale: 'secondary', basse: 'default' };
</script>

<template>
  <Head title="Tickets" />

  <AdminLayout>
    <PageHeader eyebrow="Support" title="Tickets" description="Demandes d’aide des fidèles, du secrétariat et des curés." />

    <Card class="mb-4">
      <form class="grid gap-3 md:grid-cols-3" @submit.prevent="filtrer({})">
        <Select :model-value="filtres.statut" label="Statut" :options="optionsStatut" @update:model-value="filtrer({ statut: $event })" />
        <Select :model-value="filtres.categorie" label="Catégorie" :options="optionsCategorie" @update:model-value="filtrer({ categorie: $event })" />
        <Input v-model="recherche" label="Rechercher" placeholder="Référence ou titre" />
      </form>
    </Card>

    <div class="space-y-3">
      <Link v-for="ticket in tickets.data" :key="ticket.id" :href="route('support.tickets.show', ticket.id)" class="block">
        <Card padding="sm" class="transition-shadow hover:shadow-md">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="font-semibold text-gray-900 dark:text-white">{{ ticket.sujet }}</p>
              <p class="text-sm text-gray-700 dark:text-gray-300">{{ ticket.reference }} · {{ ticket.demandeur }} ({{ ticket.role }})<template v-if="ticket.paroisse"> · {{ ticket.paroisse }}</template></p>
              <p class="text-xs text-gray-700 dark:text-gray-300">{{ ticket.categorie }} · dernière activité {{ ticket.date }}</p>
            </div>
            <div class="flex items-center gap-2">
              <Badge :variant="variantesPriorite[ticket.priorite] ?? 'default'" size="sm">{{ ticket.priorite_label }}</Badge>
              <Badge size="sm">{{ ticket.statut_label }}</Badge>
            </div>
          </div>
        </Card>
      </Link>
    </div>

    <EmptyState v-if="tickets.data.length === 0" title="Aucun ticket" description="Rien à traiter avec ces filtres." />

    <div class="mt-6 flex items-center justify-between gap-3">
      <Button v-if="tickets.prev_page_url" variant="secondary" :href="tickets.prev_page_url">Précédent</Button>
      <span />
      <Button v-if="tickets.next_page_url" variant="secondary" :href="tickets.next_page_url">Suivant</Button>
    </div>
  </AdminLayout>
</template>
