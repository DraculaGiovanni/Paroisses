<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Modal from '@/Components/UI/Modal.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import { formatFcfa } from '@/Composables/formatFcfa';

const props = defineProps({
  quetes: { type: Array, default: () => [] },
  types: { type: Object, default: () => ({}) },
  mois: { type: String, required: true },
  mois_precedent: { type: String, required: true },
  mois_suivant: { type: String, required: true },
  total_mois: { type: Number, default: 0 },
  total_annee: { type: Number, default: 0 },
  par_type: { type: Array, default: () => [] },
  aujourdhui: { type: String, required: true },
});

const libelleMois = computed(() => new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' })
  .format(new Date(`${props.mois}-15T12:00:00`)));
const libelleDate = (date) => new Intl.DateTimeFormat('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })
  .format(new Date(`${date}T12:00:00`));
const optionsTypes = computed(() => Object.entries(props.types).map(([value, label]) => ({ value, label })));

const ouverte = ref(false);
const modifiee = ref(null);
const form = useForm({ date: props.aujourdhui, type: 'ordinaire', libelle: '', montant: '', note: '' });

function ouvrir(quete = null) {
  modifiee.value = quete;
  form.clearErrors();
  form.defaults(quete
    ? { date: quete.date, type: quete.type, libelle: quete.libelle, montant: quete.montant, note: quete.note ?? '' }
    : { date: props.aujourdhui, type: 'ordinaire', libelle: '', montant: '', note: '' });
  form.reset();
  ouverte.value = true;
}

function enregistrer() {
  const options = { preserveScroll: true, onSuccess: () => { ouverte.value = false; } };

  if (modifiee.value) {
    form.put(route('admin.quetes.update', modifiee.value.id), options);
  } else {
    form.post(route('admin.quetes.store'), options);
  }
}

const aSupprimer = ref(null);
const confirmation = ref(false);

function supprimer() {
  if (!aSupprimer.value) return;
  router.delete(route('admin.quetes.destroy', aSupprimer.value.id), {
    preserveScroll: true,
    onFinish: () => { confirmation.value = false; aSupprimer.value = null; },
  });
}
</script>

<template>
  <Head title="Quêtes" />

  <AdminLayout>
    <PageHeader
      eyebrow="Finances"
      title="Quêtes"
      description="Le registre des quêtes recueillies pendant les célébrations. Il n'est jamais visible du public."
    >
      <template #actions>
        <Button variant="primary" @click="ouvrir()">Enregistrer une quête</Button>
      </template>
    </PageHeader>

    <!-- Choix du mois -->
    <nav class="mb-5 flex items-center gap-2" aria-label="Mois affiché">
      <Link :href="route('admin.quetes.index', { mois: mois_precedent })" class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-900 hover:bg-cream-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white" aria-label="Mois précédent">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
      </Link>
      <p class="min-w-40 text-center font-display text-2xl capitalize text-gray-900 dark:text-white">{{ libelleMois }}</p>
      <Link :href="route('admin.quetes.index', { mois: mois_suivant })" class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-cream-300 bg-white text-gray-900 hover:bg-cream-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white" aria-label="Mois suivant">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
      </Link>
    </nav>

    <div class="grid gap-4 sm:grid-cols-3">
      <Card>
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gray-700 dark:text-gray-300">Total du mois</p>
        <p class="mt-2 font-display text-3xl text-gray-900 dark:text-white">{{ formatFcfa(total_mois) }}</p>
      </Card>
      <Card>
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gray-700 dark:text-gray-300">Total de l'année</p>
        <p class="mt-2 font-display text-3xl text-gray-900 dark:text-white">{{ formatFcfa(total_annee) }}</p>
      </Card>
      <Card>
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gray-700 dark:text-gray-300">Répartition du mois</p>
        <ul v-if="par_type.length" class="mt-2 space-y-1 text-sm text-gray-900 dark:text-white">
          <li v-for="ligne in par_type" :key="ligne.type" class="flex justify-between gap-3">
            <span>{{ ligne.type }}</span><strong class="tabular-nums">{{ formatFcfa(ligne.montant) }}</strong>
          </li>
        </ul>
        <p v-else class="mt-2 text-sm text-gray-700 dark:text-gray-300">Aucune quête ce mois-ci.</p>
      </Card>
    </div>

    <Card padding="none" class="mt-6">
      <ul v-if="quetes.length" class="divide-y divide-cream-200 dark:divide-gray-700">
        <li v-for="quete in quetes" :key="quete.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
          <div class="min-w-0 flex-1">
            <p class="font-semibold text-gray-900 dark:text-white">{{ quete.libelle }}</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ quete.type_label }} · {{ libelleDate(quete.date) }}</p>
            <p v-if="quete.note" class="text-sm text-gray-600 dark:text-gray-400">{{ quete.note }}</p>
          </div>
          <p class="text-lg font-bold tabular-nums text-gray-900 dark:text-white">{{ formatFcfa(quete.montant) }}</p>
          <div class="flex gap-2">
            <Button variant="secondary" size="sm" @click="ouvrir(quete)">Modifier</Button>
            <Button variant="danger" size="sm" @click="aSupprimer = quete; confirmation = true">Supprimer</Button>
          </div>
        </li>
      </ul>
      <p v-else class="p-6 text-sm text-gray-700 dark:text-gray-300">Aucune quête enregistrée pour ce mois.</p>
    </Card>

    <Modal v-model:show="ouverte" :title="modifiee ? 'Modifier la quête' : 'Enregistrer une quête'" size="md">
      <form id="formulaire-quete" class="space-y-4" @submit.prevent="enregistrer">
        <Input v-model="form.date" type="date" label="Date" :max="aujourdhui" :error="form.errors.date" required />
        <Select v-model="form.type" label="Type de quête" :options="optionsTypes" :error="form.errors.type" required />
        <Input v-model="form.libelle" label="Libellé" :error="form.errors.libelle" required placeholder="Ex : Messe de 10h" />
        <Input v-model="form.montant" type="number" label="Montant recueilli (FCFA)" :error="form.errors.montant" required placeholder="Ex : 25000" />
        <Input v-model="form.note" label="Note (facultatif)" :error="form.errors.note" />
      </form>
      <template #footer>
        <Button variant="secondary" @click="ouverte = false">Annuler</Button>
        <Button type="submit" form="formulaire-quete" variant="primary" :loading="form.processing">Enregistrer</Button>
      </template>
    </Modal>

    <ConfirmDialog
      v-model:show="confirmation"
      title="Supprimer cette quête ?"
      :message="aSupprimer ? `« ${aSupprimer.libelle} » (${formatFcfa(aSupprimer.montant)}) sera retirée du registre.` : ''"
      variant="danger"
      @confirm="supprimer"
      @cancel="confirmation = false"
    />
  </AdminLayout>
</template>
