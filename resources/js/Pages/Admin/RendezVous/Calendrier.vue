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
import EmptyState from '@/Components/UI/EmptyState.vue';

const props = defineProps({
  vue: { type: String, default: 'mois' },
  date: { type: String, required: true },
  rendez_vous: { type: Array, default: () => [] },
  statuts: { type: Object, default: () => ({}) },
  occurrences: { type: Array, default: () => [] },
});

const vues = [
  { value: 'jour', label: 'Jour' },
  { value: 'semaine', label: 'Semaine' },
  { value: 'mois', label: 'Mois' },
];

const deplacementEnCours = ref(null);
const deplacementForm = useForm({
  mode: 'existant',
  creneau_id: '',
  date_rdv: '',
  heure_debut: '09:00',
  heure_fin: '10:00',
  nouveau_creneau: false,
});

const deplacementModalVisible = computed({
  get: () => deplacementEnCours.value !== null,
  set: (visible) => { if (!visible) { deplacementEnCours.value = null; } },
});

const titrePeriode = computed(() => new Date(`${props.date}T12:00:00`).toLocaleDateString('fr-FR', {
  year: 'numeric', month: 'long', ...(props.vue === 'jour' ? { day: 'numeric' } : {}),
}));

function changer(vue = props.vue, decalage = 0) {
  const date = new Date(`${props.date}T12:00:00`);

  if (vue === 'jour' || props.vue === 'jour') {
    date.setDate(date.getDate() + decalage);
  } else if (vue === 'semaine' || props.vue === 'semaine') {
    date.setDate(date.getDate() + decalage * 7);
  } else {
    date.setMonth(date.getMonth() + decalage);
  }

  router.get(route('admin.rendezvous.calendrier'), {
    vue,
    date: `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`,
  }, { preserveState: true, preserveScroll: true });
}

function changerStatut(rdv, action) {
  router.patch(route(`admin.rendezvous.${action}`, rdv.id), {}, { preserveScroll: true });
}

function supprimer(rdv) {
  router.delete(route('admin.rendezvous.destroy', rdv.id), { preserveScroll: true });
}

function deplacer(rdv) {
  deplacementEnCours.value = rdv;
  deplacementForm.reset();
  deplacementForm.mode = 'existant';
  deplacementForm.date_rdv = rdv.date;
  deplacementForm.heure_debut = '09:00';
  deplacementForm.heure_fin = '10:00';
}

function choisirOccurrence(valeur) {
  if (!valeur) {
    return;
  }

  const [creneauId, date] = valeur.split('|');
  deplacementForm.creneau_id = Number(creneauId);
  deplacementForm.date_rdv = date;
}

function confirmerDeplacement() {
  deplacementForm.nouveau_creneau = deplacementForm.mode === 'nouveau';
  if (deplacementForm.nouveau_creneau) {
    deplacementForm.creneau_id = null;
  }

  deplacementForm.patch(route('admin.rendezvous.deplacer', deplacementEnCours.value.id), {
    preserveScroll: true,
    onSuccess: () => { deplacementEnCours.value = null; },
  });
}

function variant(statut) {
  return { valide: 'success', en_attente: 'warning', deplace: 'info', annule: 'default', refuse: 'danger', creneau_indisponible: 'secondary' }[statut] || 'default';
}
</script>

<template>
  <div>
    <Head title="Calendrier des rendez-vous" />

    <AdminLayout>
      <PageHeader
        eyebrow="Rendez-vous"
        title="Calendrier du curé"
        description="Tous les rendez-vous à venir, avec annulation, suppression et déplacement."
      >
        <template #actions>
          <Button variant="secondary" :href="route('admin.rendezvous.index')">Demandes</Button>
        </template>
      </PageHeader>

      <Card>
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <Button variant="ghost" size="sm" aria-label="Période précédente" @click="changer(vue, -1)">←</Button>
            <span class="min-w-40 text-center font-display text-lg text-gray-900 dark:text-white">{{ titrePeriode }}</span>
            <Button variant="ghost" size="sm" aria-label="Période suivante" @click="changer(vue, 1)">→</Button>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button
              v-for="option in vues"
              :key="option.value"
              :variant="vue === option.value ? 'primary' : 'secondary'"
              size="sm"
              @click="changer(option.value, 0)"
            >
              {{ option.label }}
            </Button>
          </div>
        </div>
      </Card>

      <div class="mt-5 space-y-3">
        <Card v-for="rdv in rendez_vous" :key="rdv.id">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p class="font-display text-lg text-gray-900 dark:text-white">{{ rdv.date }} · {{ rdv.heure }}</p>
              <p class="text-sm text-gray-600 dark:text-gray-400">{{ rdv.demandeur }} — {{ rdv.statut_label }}</p>
              <p v-if="rdv.motif" class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ rdv.motif }}</p>
            </div>
            <Badge :variant="variant(rdv.statut)" size="sm">{{ rdv.statut_label }}</Badge>
          </div>
          <div class="mt-3 flex flex-wrap gap-2">
            <Button v-if="rdv.peut_annuler" variant="secondary" size="sm" @click="changerStatut(rdv, 'annuler')">Annuler</Button>
            <Button variant="ghost" size="sm" @click="deplacer(rdv)">Déplacer</Button>
            <Button variant="danger" size="sm" @click="supprimer(rdv)">Supprimer</Button>
          </div>
        </Card>

        <EmptyState v-if="rendez_vous.length === 0" title="Aucun rendez-vous" description="Aucun rendez-vous n'est prévu sur cette période." />
      </div>

      <Modal v-model:show="deplacementModalVisible" title="Déplacer le rendez-vous" size="sm">
        <form class="space-y-4" @submit.prevent="confirmerDeplacement">
          <Input v-model="deplacementForm.date_rdv" type="date" label="Nouvelle date" :error="deplacementForm.errors.date_rdv" required />
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
            Option de déplacement
            <select v-model="deplacementForm.mode" class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900">
              <option value="existant">Choisir un créneau libre</option>
              <option value="nouveau">Créer un nouveau créneau à cette date</option>
            </select>
          </label>

          <template v-if="deplacementForm.mode === 'existant'">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
              Nouveau créneau disponible
              <select class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900" @change="choisirOccurrence($event.target.value)">
                <option value="">Choisir</option>
                <option v-for="occurrence in occurrences" :key="`${occurrence.creneau_id}-${occurrence.date}`" :value="`${occurrence.creneau_id}|${occurrence.date}`">
                  {{ occurrence.date }} · {{ occurrence.heure_debut }}
                </option>
              </select>
            </label>
          </template>

          <template v-else>
            <div class="grid gap-4 sm:grid-cols-2">
              <Input v-model="deplacementForm.heure_debut" type="time" label="Heure de début" :error="deplacementForm.errors.heure_debut" required />
              <Input v-model="deplacementForm.heure_fin" type="time" label="Heure de fin" :error="deplacementForm.errors.heure_fin" />
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Un créneau ponctuel sera créé pour cette date.</p>
          </template>

          <p v-if="deplacementForm.errors.creneau_id" class="text-sm text-red-700">{{ deplacementForm.errors.creneau_id }}</p>
        </form>
        <template #footer>
          <Button variant="secondary" @click="deplacementEnCours = null">Annuler</Button>
          <Button variant="primary" :loading="deplacementForm.processing" @click="confirmerDeplacement">Déplacer</Button>
        </template>
      </Modal>
    </AdminLayout>
  </div>
</template>
