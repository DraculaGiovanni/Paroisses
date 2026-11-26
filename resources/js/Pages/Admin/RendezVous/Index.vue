<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import Modal from '@/Components/UI/Modal.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';

const props = defineProps({
  groupes: { type: Array, default: () => [] },
  statuts: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({ statut: '', date: '' }) },
  occurrences: { type: Array, default: () => [] },
});

const statutFiltre = ref(props.filters.statut || '');
const dateFiltre = ref(props.filters.date || '');
const refusEnCours = ref(null);
const deplacementEnCours = ref(null);

const refusForm = useForm({ motif_refus: '' });
const deplacementForm = useForm({
  mode: 'existant',
  creneau_id: '',
  date_rdv: '',
  heure_debut: '09:00',
  heure_fin: '10:00',
  nouveau_creneau: false,
});

const refusModalVisible = computed({
  get: () => refusEnCours.value !== null,
  set: (visible) => { if (!visible) { refusEnCours.value = null; } },
});

const deplacementModalVisible = computed({
  get: () => deplacementEnCours.value !== null,
  set: (visible) => { if (!visible) { deplacementEnCours.value = null; } },
});

function appliquerFiltres() {
  router.get(route('admin.rendezvous.index'), {
    statut: statutFiltre.value,
    date: dateFiltre.value,
  }, { preserveState: true, preserveScroll: true });
}

function badgeVariant(statut) {
  return {
    valide: 'success',
    en_attente: 'warning',
    refuse: 'danger',
    annule: 'default',
    deplace: 'info',
    creneau_indisponible: 'secondary',
  }[statut] || 'default';
}

function valider(demande) {
  router.patch(route('admin.rendezvous.valider', demande.id), {}, { preserveScroll: true });
}

function refuser(demande) {
  refusEnCours.value = demande;
  refusForm.reset();
}

function confirmerRefus() {
  refusForm.patch(route('admin.rendezvous.refuser', refusEnCours.value.id), {
    preserveScroll: true,
    onSuccess: () => { refusEnCours.value = null; },
  });
}

function annuler(demande) {
  router.patch(route('admin.rendezvous.annuler', demande.id), {}, { preserveScroll: true });
}

function deplacer(demande) {
  deplacementEnCours.value = demande;
  deplacementForm.reset();
  deplacementForm.mode = 'existant';
  deplacementForm.heure_debut = '09:00';
  deplacementForm.heure_fin = '10:00';
  deplacementForm.date_rdv = demande.date;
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

function supprimer(demande) {
  router.delete(route('admin.rendezvous.destroy', demande.id), { preserveScroll: true });
}
</script>

<template>
  <div>
    <Head title="Demandes de rendez-vous" />

    <AdminLayout>
      <PageHeader
        eyebrow="Rendez-vous"
        title="Demandes des fidèles"
        description="Plusieurs fidèles peuvent demander le même créneau : validez une seule demande."
      >
        <template #actions>
          <Button variant="secondary" :href="route('admin.creneaux.index')">Créneaux</Button>
          <Button variant="primary" :href="route('admin.rendezvous.calendrier')">Calendrier</Button>
        </template>
      </PageHeader>

      <Card>
        <div class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
            Statut
            <select v-model="statutFiltre" class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900">
              <option value="">Tous</option>
              <option v-for="(label, value) in statuts" :key="value" :value="value">{{ label }}</option>
            </select>
          </label>
          <Input v-model="dateFiltre" type="date" label="Date" />
          <Button variant="primary" @click="appliquerFiltres">Filtrer</Button>
        </div>
      </Card>

      <div class="mt-5 space-y-5">
        <Card v-for="groupe in groupes" :key="groupe.cle">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-cream-200 pb-3 dark:border-gray-800">
            <h2 class="font-display text-xl text-gray-900 dark:text-white">{{ groupe.libelle }}</h2>
            <Badge variant="secondary" size="sm">{{ groupe.demandes.length }} demande(s)</Badge>
          </div>

          <div class="divide-y divide-cream-200 dark:divide-gray-800">
            <div v-for="(demande, index) in groupe.demandes" :key="demande.id" class="py-4">
              <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p class="font-semibold text-gray-900 dark:text-white">
                    <span class="text-accent">#{{ index + 1 }}</span> {{ demande.demandeur }}
                  </p>
                  <p class="text-sm text-gray-600 dark:text-gray-400">Déposée le {{ demande.depose_le }}</p>
                  <p v-if="demande.motif" class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ demande.motif }}</p>
                </div>
                <Badge :variant="badgeVariant(demande.statut)" size="sm">{{ demande.statut_label }}</Badge>
              </div>

              <div class="mt-3 flex flex-wrap gap-2">
                <Button v-if="demande.peut_valider" variant="primary" size="sm" @click="valider(demande)">Valider</Button>
                <Button v-if="demande.peut_valider" variant="secondary" size="sm" @click="refuser(demande)">Refuser</Button>
                <Button v-if="['en_attente', 'valide', 'creneau_indisponible', 'deplace'].includes(demande.statut)" variant="ghost" size="sm" @click="deplacer(demande)">Déplacer</Button>
                <Button v-if="['en_attente', 'valide', 'creneau_indisponible', 'deplace'].includes(demande.statut)" variant="ghost" size="sm" @click="annuler(demande)">Annuler</Button>
                <Button variant="danger" size="sm" @click="supprimer(demande)">Supprimer</Button>
              </div>
            </div>
          </div>
        </Card>

        <EmptyState
          v-if="groupes.length === 0"
          title="Aucune demande"
          description="Les demandes de rendez-vous des fidèles apparaîtront ici."
        />
      </div>

      <Modal v-model:show="refusModalVisible" title="Refuser la demande" size="sm">
        <form @submit.prevent="confirmerRefus">
          <Textarea v-model="refusForm.motif_refus" label="Motif du refus" :rows="3" :error="refusForm.errors.motif_refus" required />
        </form>
        <template #footer>
          <Button variant="secondary" @click="refusEnCours = null">Annuler</Button>
          <Button variant="danger" :loading="refusForm.processing" @click="confirmerRefus">Refuser</Button>
        </template>
      </Modal>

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
              <select
                :value="deplacementForm.creneau_id"
                class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900"
                @change="choisirOccurrence($event.target.value)"
              >
                <option value="">Choisir</option>
                <option
                  v-for="occurrence in occurrences"
                  :key="`${occurrence.creneau_id}-${occurrence.date}`"
                  :value="`${occurrence.creneau_id}|${occurrence.date}`"
                >
                  {{ occurrence.date }} · {{ occurrence.heure_debut }}
                </option>
              </select>
            </label>
            <p class="text-xs text-gray-500 dark:text-gray-400">Seuls les créneaux libres sont proposés.</p>
          </template>

          <template v-else>
            <div class="grid gap-4 sm:grid-cols-2">
              <Input v-model="deplacementForm.heure_debut" type="time" label="Heure de début" :error="deplacementForm.errors.heure_debut" required />
              <Input v-model="deplacementForm.heure_fin" type="time" label="Heure de fin" :error="deplacementForm.errors.heure_fin" />
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Un créneau ponctuel sera créé pour cette date et ce rendez-vous y sera déplacé.</p>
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
