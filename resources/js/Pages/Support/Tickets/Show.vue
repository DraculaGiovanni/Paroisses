<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import Select from '@/Components/UI/Select.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ChampCaptures from '@/Components/Aide/ChampCaptures.vue';

const props = defineProps({
  ticket: { type: Object, required: true },
  messages: { type: Array, required: true },
  statuts: { type: Object, required: true },
  priorites: { type: Object, required: true },
});

const reponse = useForm({ message: '', interne: false, captures: [] });
const suivi = useForm({ statut: props.ticket.statut, priorite: props.ticket.priorite, prendre: false });

const optionsStatut = computed(() => Object.entries(props.statuts).map(([value, label]) => ({ value, label })));
const optionsPriorite = computed(() => Object.entries(props.priorites).map(([value, label]) => ({ value, label })));

function repondre() {
  reponse.post(route('support.tickets.repondre', props.ticket.id), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => reponse.reset(),
  });
}

function enregistrerSuivi(prendre = false) {
  suivi.prendre = prendre;
  suivi.patch(route('support.tickets.update', props.ticket.id), { preserveScroll: true });
}

const contexte = computed(() => {
  const c = props.ticket.contexte ?? {};

  return [
    ['Page', c.page],
    ['Rôle', c.role],
    ['Navigateur', c.navigateur],
    ['Appareil', c.appareil],
    ['Heure', c.heure],
    ['Version', c.version],
  ].filter(([, valeur]) => valeur);
});
</script>

<template>
  <Head :title="`Ticket ${ticket.reference}`" />

  <AdminLayout>
    <PageHeader eyebrow="Support" :title="ticket.sujet" :description="`${ticket.reference} · ${ticket.categorie} · ${ticket.demandeur} (${ticket.role})${ticket.paroisse ? ' · ' + ticket.paroisse : ''}`">
      <template #actions>
        <Button variant="secondary" size="sm" :href="route('support.tickets.index')">Tous les tickets</Button>
      </template>
    </PageHeader>

    <div class="grid gap-4 lg:grid-cols-3">
      <div class="space-y-3 lg:col-span-2">
        <Card padding="sm">
          <p class="text-xs font-semibold uppercase tracking-[0.12em] text-gray-700 dark:text-gray-300">Demande · {{ ticket.date }}</p>
          <p class="mt-1 whitespace-pre-line text-sm text-gray-900 dark:text-gray-100">{{ ticket.description }}</p>
          <ul v-if="ticket.pieces_jointes.length" class="mt-2 flex flex-wrap gap-2">
            <li v-for="piece in ticket.pieces_jointes" :key="piece.id"><a :href="piece.url" target="_blank" rel="noopener" class="text-sm font-semibold text-accent underline">{{ piece.nom }}</a></li>
          </ul>
        </Card>

        <Card v-for="message in messages" :key="message.id" padding="sm" :class="message.interne ? 'border-l-4 border-amber-500 bg-amber-50 dark:bg-amber-900/10' : (message.auteur === 'support' ? 'border-l-4 border-gold-500' : '')">
          <div class="flex items-baseline justify-between gap-2">
            <p class="font-semibold text-gray-900 dark:text-white">
              {{ message.auteur === 'support' ? 'Support' : 'Demandeur' }}
              <Badge v-if="message.interne" variant="warning" size="sm">Note interne</Badge>
            </p>
            <p class="text-xs text-gray-700 dark:text-gray-300">{{ message.date }}</p>
          </div>
          <p class="mt-1 whitespace-pre-line text-sm text-gray-900 dark:text-gray-100">{{ message.message }}</p>
          <ul v-if="message.pieces_jointes.length" class="mt-2 flex flex-wrap gap-2">
            <li v-for="piece in message.pieces_jointes" :key="piece.id"><a :href="piece.url" target="_blank" rel="noopener" class="text-sm font-semibold text-accent underline">{{ piece.nom }}</a></li>
          </ul>
        </Card>

        <Card>
          <form class="space-y-4" @submit.prevent="repondre">
            <Textarea v-model="reponse.message" label="Votre réponse" :rows="4" :error="reponse.errors.message" required />
            <label class="flex min-h-10 items-center gap-2 text-sm text-gray-900 dark:text-gray-100">
              <input v-model="reponse.interne" type="checkbox" class="h-4 w-4 rounded border-gray-400">
              Note interne (le demandeur ne la voit pas)
            </label>
            <ChampCaptures v-model="reponse.captures" :error="reponse.errors.captures" />
            <Button type="submit" variant="primary" :loading="reponse.processing">{{ reponse.interne ? 'Ajouter la note' : 'Répondre' }}</Button>
          </form>
        </Card>
      </div>

      <div class="space-y-3">
        <Card padding="sm">
          <h3 class="font-display text-lg text-gray-900 dark:text-white">Suivi</h3>
          <form class="mt-3 space-y-3" @submit.prevent="enregistrerSuivi(false)">
            <Select v-model="suivi.statut" label="Statut" :options="optionsStatut" :error="suivi.errors.statut" />
            <Select v-model="suivi.priorite" label="Priorité" :options="optionsPriorite" :error="suivi.errors.priorite" />
            <p class="text-sm text-gray-700 dark:text-gray-300">Assigné à : {{ ticket.assigne ?? 'personne' }}</p>
            <div class="flex flex-wrap gap-2">
              <Button type="submit" variant="primary" size="sm" :loading="suivi.processing">Enregistrer</Button>
              <Button v-if="!ticket.assigne_a_moi" type="button" variant="secondary" size="sm" @click="enregistrerSuivi(true)">Me l’assigner</Button>
            </div>
          </form>
        </Card>

        <Card v-if="contexte.length" padding="sm">
          <h3 class="font-display text-lg text-gray-900 dark:text-white">Contexte joint</h3>
          <dl class="mt-2 space-y-1 text-sm">
            <div v-for="[nom, valeur] in contexte" :key="nom" class="flex justify-between gap-3">
              <dt class="text-gray-700 dark:text-gray-300">{{ nom }}</dt>
              <dd class="min-w-0 truncate text-right font-medium text-gray-900 dark:text-white">{{ valeur }}</dd>
            </div>
          </dl>
        </Card>
      </div>
    </div>
  </AdminLayout>
</template>
