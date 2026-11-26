<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
  creneaux: { type: Array, default: () => [] },
  indisponibilites: { type: Array, default: () => [] },
  jours: { type: Object, default: () => ({}) },
});

const showForm = ref(false);
const editing = ref(null);
const confirmation = ref({ show: false, title: '', message: '', onConfirm: () => {} });

const form = useForm({
  date: '',
  jour_semaine: '',
  heure_debut: '09:00',
  heure_fin: '10:00',
  lieu: '',
  note: '',
  actif: true,
});

const indisponibiliteForm = useForm({
  date: '',
  heure_debut: '',
  heure_fin: '',
  motif: '',
});

const joursOptions = computed(() => Object.entries(props.jours).map(([value, label]) => ({ value: Number(value), label })));

function ouvrirForm(creneau = null) {
  editing.value = creneau;
  form.reset();
  Object.assign(form, creneau
    ? {
        date: creneau.date || '',
        jour_semaine: creneau.jour_semaine || '',
        heure_debut: creneau.heure_debut,
        heure_fin: creneau.heure_fin || '',
        lieu: creneau.lieu || '',
        note: creneau.note || '',
        actif: creneau.actif,
      }
    : { date: '', jour_semaine: '', heure_debut: '09:00', heure_fin: '10:00', lieu: '', note: '', actif: true });
  showForm.value = true;
}

function soumettre() {
  form.date = form.date || null;
  form.jour_semaine = form.jour_semaine === '' ? null : Number(form.jour_semaine);

  if (editing.value) {
    form.put(route('admin.creneaux.update', editing.value.id), {
      onSuccess: () => { showForm.value = false; },
    });
  } else {
    form.post(route('admin.creneaux.store'), {
      onSuccess: () => { showForm.value = false; },
    });
  }
}

function supprimer(creneau) {
  confirmation.value = {
    show: true,
    title: 'Supprimer le créneau ?',
    message: `Le créneau du ${creneau.heure_debut} sera supprimé. Les rendez-vous déjà pris conservent leur date.`,
    onConfirm: () => router.delete(route('admin.creneaux.destroy', creneau.id)),
  };
}

function ajouterIndisponibilite() {
  indisponibiliteForm.post(route('admin.creneaux.indisponibilites.store'), {
    onSuccess: () => indisponibiliteForm.reset(),
  });
}

function libelle(creneau) {
  return creneau.date
    ? new Date(`${creneau.date}T12:00:00`).toLocaleDateString('fr-FR')
    : (props.jours[creneau.jour_semaine] || 'Jour');
}
</script>

<template>
  <div>
    <Head title="Créneaux du curé" />

    <AdminLayout>
      <PageHeader
        eyebrow="Rendez-vous"
        title="Créneaux du curé"
        description="Définissez les moments où les fidèles peuvent demander un rendez-vous."
      >
        <template #actions>
          <Button variant="primary" @click="ouvrirForm()">Ajouter un créneau</Button>
        </template>
      </PageHeader>

      <div class="grid gap-5 lg:grid-cols-2">
        <Card>
          <div class="space-y-3">
            <div v-for="creneau in creneaux" :key="creneau.id" class="rounded-xl border border-cream-300 p-4 dark:border-gray-700">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <p class="font-semibold text-gray-900 dark:text-white">{{ libelle(creneau) }} · {{ creneau.heure_debut }}–{{ creneau.heure_fin || '…' }}</p>
                  <p class="text-sm text-gray-600 dark:text-gray-400">{{ creneau.lieu || 'Lieu à préciser' }}</p>
                </div>
                <Badge :variant="creneau.actif ? 'success' : 'default'" size="sm">{{ creneau.actif ? 'Actif' : 'Inactif' }}</Badge>
              </div>
              <div class="mt-3 flex flex-wrap gap-2">
                <Button variant="secondary" size="sm" @click="ouvrirForm(creneau)">Modifier</Button>
                <Button variant="danger" size="sm" @click="supprimer(creneau)">Supprimer</Button>
              </div>
            </div>
            <EmptyState v-if="creneaux.length === 0" title="Aucun créneau" description="Ajoutez un créneau hebdomadaire ou une date précise." />
          </div>
        </Card>

        <div class="space-y-5">
          <Card>
            <h2 class="font-display text-xl text-gray-900 dark:text-white">Indisponibilités</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Bloquez une journée ou une plage horaire.</p>
            <form class="mt-4 space-y-4" @submit.prevent="ajouterIndisponibilite">
              <Input v-model="indisponibiliteForm.date" type="date" label="Date" :error="indisponibiliteForm.errors.date" required />
              <div class="grid gap-4 sm:grid-cols-2">
                <Input v-model="indisponibiliteForm.heure_debut" type="time" label="Début (facultatif)" :error="indisponibiliteForm.errors.heure_debut" />
                <Input v-model="indisponibiliteForm.heure_fin" type="time" label="Fin (facultatif)" :error="indisponibiliteForm.errors.heure_fin" />
              </div>
              <Textarea v-model="indisponibiliteForm.motif" label="Motif (facultatif)" :rows="2" :error="indisponibiliteForm.errors.motif" />
              <Button variant="primary" type="submit" :loading="indisponibiliteForm.processing">Ajouter</Button>
            </form>
          </Card>

          <Card>
            <div v-for="indisponibilite in indisponibilites" :key="indisponibilite.id" class="flex items-center justify-between gap-3 border-b border-cream-200 py-3 last:border-0 dark:border-gray-800">
              <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ indisponibilite.date }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ indisponibilite.heure_debut || 'Journée entière' }}{{ indisponibilite.motif ? ' — ' + indisponibilite.motif : '' }}</p>
              </div>
              <Button variant="ghost" size="sm" @click="router.delete(route('admin.creneaux.indisponibilites.destroy', indisponibilite.id))">Retirer</Button>
            </div>
            <p v-if="indisponibilites.length === 0" class="text-sm text-gray-500 dark:text-gray-400">Aucune indisponibilité enregistrée.</p>
          </Card>
        </div>
      </div>

      <Modal v-model:show="showForm" :title="editing ? 'Modifier le créneau' : 'Nouveau créneau'" size="md">
        <form class="space-y-4" @submit.prevent="soumettre">
          <Input v-model="form.date" type="date" label="Date précise (facultative)" hint="Laissez vide pour un créneau récurrent." :error="form.errors.date" />
          <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Jour récurrent (facultatif)</label>
            <select v-model="form.jour_semaine" class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:bg-gray-900 dark:border-gray-700">
              <option value="">Aucun</option>
              <option v-for="jour in joursOptions" :key="jour.value" :value="jour.value">{{ jour.label }}</option>
            </select>
            <p v-if="form.errors.jour_semaine" class="mt-1 text-sm text-red-700">{{ form.errors.jour_semaine }}</p>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <Input v-model="form.heure_debut" type="time" label="Heure de début" :error="form.errors.heure_debut" required />
            <Input v-model="form.heure_fin" type="time" label="Heure de fin" :error="form.errors.heure_fin" />
          </div>
          <Input v-model="form.lieu" label="Lieu (facultatif)" :error="form.errors.lieu" />
          <Textarea v-model="form.note" label="Note (facultative)" :rows="2" :error="form.errors.note" />
          <label class="flex min-h-11 items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
            <input v-model="form.actif" type="checkbox" class="h-5 w-5 rounded border-cream-300 text-accent" />
            Créneau actif
          </label>
        </form>
        <template #footer>
          <Button variant="secondary" @click="showForm = false">Annuler</Button>
          <Button variant="primary" :loading="form.processing" @click="soumettre">Enregistrer</Button>
        </template>
      </Modal>

      <ConfirmDialog
        v-model:show="confirmation.show"
        :title="confirmation.title"
        :message="confirmation.message"
        variant="danger"
        @confirm="confirmation.onConfirm(); confirmation.show = false"
        @cancel="confirmation.show = false"
      />
    </AdminLayout>
  </div>
</template>
