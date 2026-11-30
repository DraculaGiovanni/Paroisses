<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import VerificationSms from '@/Components/Admin/VerificationSms.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import Modal from '@/Components/UI/Modal.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';
import { formatFcfa } from '@/Composables/formatFcfa';

const props = defineProps({
  causes: { type: Array, default: () => [] },
  dons: { type: Object, required: true },
  filtres: { type: Object, default: () => ({}) },
  statuts: { type: Object, default: () => ({}) },
  total_confirme: { type: Number, default: 0 },
});

const VARIANTES = { en_attente: 'warning', confirme: 'success', refuse: 'danger' };

function filtrer(changement) {
  const valeurs = { ...props.filtres, ...changement };
  Object.keys(valeurs).forEach((cle) => { if (valeurs[cle] === '' || valeurs[cle] === null) delete valeurs[cle]; });
  router.get(route('admin.dons.index'), valeurs, { preserveScroll: true, preserveState: true });
}

const causeOuverte = ref(false);
const causeModifiee = ref(null);
const formCause = useForm({ titre: '', description: '', objectif: '', actif: true });

function ouvrirCause(cause = null) {
  causeModifiee.value = cause;
  formCause.clearErrors();
  formCause.defaults(cause
    ? { titre: cause.titre, description: cause.description ?? '', objectif: cause.objectif ?? '', actif: cause.actif }
    : { titre: '', description: '', objectif: '', actif: true });
  formCause.reset();
  causeOuverte.value = true;
}

function enregistrerCause() {
  const options = { preserveScroll: true, onSuccess: () => { causeOuverte.value = false; } };

  if (causeModifiee.value) {
    formCause.put(route('admin.dons.causes.update', causeModifiee.value.id), options);
  } else {
    formCause.post(route('admin.dons.causes.store'), options);
  }
}

const causeASupprimer = ref(null);
const confirmationCause = ref(false);

function supprimerCause() {
  if (!causeASupprimer.value) return;
  router.delete(route('admin.dons.causes.destroy', causeASupprimer.value.id), {
    preserveScroll: true,
    onFinish: () => { confirmationCause.value = false; causeASupprimer.value = null; },
  });
}

const donRefuse = ref(null);
const formRefus = useForm({ decision: 'refuser', motif_refus: '' });

const donAConfirmer = ref(null);
const formConfirmation = useForm({ decision: 'confirmer', releve_verifie: false });

function ouvrirConfirmation(don) {
  formConfirmation.reset();
  formConfirmation.clearErrors();
  donAConfirmer.value = don;
}

function confirmerDon() {
  formConfirmation.patch(route('admin.dons.decision', donAConfirmer.value.id), {
    preserveScroll: true,
    onSuccess: () => { donAConfirmer.value = null; },
  });
}

function ouvrirRefus(don) {
  formRefus.reset();
  formRefus.clearErrors();
  donRefuse.value = don;
}

function refuserDon() {
  formRefus.patch(route('admin.dons.decision', donRefuse.value.id), {
    preserveScroll: true,
    onSuccess: () => { donRefuse.value = null; },
  });
}

const progression = (cause) => (cause.objectif ? Math.min(100, Math.round((cause.total_confirme / cause.objectif) * 100)) : null);
const formatDate = (valeur) => new Date(valeur).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
  <Head title="Dons" />

  <AdminLayout>
    <PageHeader
      eyebrow="Vie de la paroisse"
      title="Dons"
      description="Créez les causes pour lesquelles vous appelez aux dons, puis vérifiez les dons reçus et leurs preuves de paiement."
    >
      <template #actions>
        <Button variant="primary" @click="ouvrirCause()">Nouvelle cause</Button>
      </template>
    </PageHeader>

    <p class="mb-6 text-sm text-gray-800 dark:text-gray-200">
      Total des dons confirmés : <strong class="text-lg text-accent">{{ formatFcfa(total_confirme) }}</strong>
      <span class="ml-3">
        Les numéros de paiement se gèrent dans
        <Link :href="route('admin.paiements.index')" class="font-semibold text-accent underline">Tarifs et paiements</Link>.
      </span>
    </p>

    <!-- Causes -->
    <section aria-labelledby="titre-causes">
      <h2 id="titre-causes" class="mb-3 font-display text-xl text-gray-900 dark:text-white">Causes</h2>
      <div v-if="causes.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Card v-for="cause in causes" :key="cause.id">
          <div class="flex items-start justify-between gap-2">
            <h3 class="font-display text-lg text-gray-900 dark:text-white">{{ cause.titre }}</h3>
            <Badge :variant="cause.actif ? 'success' : 'default'" size="sm">{{ cause.actif ? 'Ouverte' : 'Fermée' }}</Badge>
          </div>
          <p v-if="cause.description" class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ cause.description }}</p>
          <p class="mt-3 text-sm font-semibold text-gray-900 dark:text-white">
            {{ formatFcfa(cause.total_confirme) }}
            <span v-if="cause.objectif" class="font-normal text-gray-700 dark:text-gray-300">sur {{ formatFcfa(cause.objectif) }}</span>
          </p>
          <div v-if="progression(cause) !== null" class="mt-2 h-2 overflow-hidden rounded-full bg-cream-200 dark:bg-gray-700" aria-hidden="true">
            <div class="h-full rounded-full bg-accent" :style="{ width: `${progression(cause)}%` }"></div>
          </div>
          <p v-if="cause.en_attente" class="mt-2 text-sm text-amber-800 dark:text-amber-300">{{ cause.en_attente }} don(s) à vérifier</p>
          <div class="mt-4 flex gap-2">
            <Button variant="secondary" size="sm" @click="ouvrirCause(cause)">Modifier</Button>
            <Button variant="danger" size="sm" @click="causeASupprimer = cause; confirmationCause = true">Supprimer</Button>
          </div>
        </Card>
      </div>
      <p v-else class="rounded-xl border border-dashed border-cream-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
        Aucune cause. Créez-en une (par exemple « Réfection de la toiture ») pour ouvrir les dons aux fidèles.
      </p>
    </section>

    <!-- Dons reçus -->
    <section class="mt-10" aria-labelledby="titre-dons">
      <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
        <h2 id="titre-dons" class="font-display text-xl text-gray-900 dark:text-white">Dons reçus</h2>
        <div class="flex flex-wrap gap-3">
          <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
            Statut
            <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.statut ?? ''" @change="filtrer({ statut: $event.target.value })">
              <option value="">Tous</option>
              <option v-for="(libelle, cle) in statuts" :key="cle" :value="cle">{{ libelle }}</option>
            </select>
          </label>
          <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
            Cause
            <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.cause ?? ''" @change="filtrer({ cause: $event.target.value })">
              <option value="">Toutes</option>
              <option v-for="cause in causes" :key="cause.id" :value="cause.id">{{ cause.titre }}</option>
            </select>
          </label>
        </div>
      </div>

      <Card padding="none">
        <ul v-if="dons.data.length" class="divide-y divide-cream-200 dark:divide-gray-700">
          <li v-for="don in dons.data" :key="don.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
            <div class="min-w-0 flex-1">
              <p class="font-semibold text-gray-900 dark:text-white">
                {{ formatFcfa(don.montant) }}
                <span class="font-normal text-gray-700 dark:text-gray-300">· {{ don.cause }}</span>
              </p>
              <p class="text-sm text-gray-700 dark:text-gray-300">
                {{ don.donateur }}<span v-if="don.moyen"> · {{ don.moyen }}</span> · {{ formatDate(don.created_at) }}
              </p>
              <p v-if="don.reference" class="text-sm text-gray-900 dark:text-white">
                Transaction : <strong class="font-mono">{{ don.reference }}</strong><span v-if="don.numero_payeur"> · payeur {{ don.numero_payeur }}</span>
              </p>
              <VerificationSms v-if="don.sms && don.verification_sms" :sms="don.sms" :verification="don.verification_sms" />
              <p v-if="don.statut === 'refuse' && don.motif_refus" class="text-sm text-red-700 dark:text-red-300">Motif : {{ don.motif_refus }}</p>
            </div>
            <Badge :variant="VARIANTES[don.statut] ?? 'default'" size="sm">{{ don.statut_label }}</Badge>
            <a v-if="don.a_preuve" :href="route('admin.dons.preuve', don.id)" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-sm font-semibold text-accent hover:underline">
              Voir la preuve
            </a>
            <span v-else class="text-sm text-gray-600 dark:text-gray-400">Sans preuve</span>
            <div v-if="don.statut === 'en_attente'" class="flex gap-2">
              <Button variant="primary" size="sm" @click="ouvrirConfirmation(don)">Confirmer</Button>
              <Button variant="danger" size="sm" @click="ouvrirRefus(don)">Refuser</Button>
            </div>
          </li>
        </ul>
        <p v-else class="p-6 text-sm text-gray-700 dark:text-gray-300">Aucun don pour le moment.</p>

        <nav v-if="dons.last_page > 1" class="flex items-center justify-between gap-3 border-t border-cream-200 px-5 py-4 text-sm dark:border-gray-700" aria-label="Pagination">
          <Link v-if="dons.prev_page_url" :href="dons.prev_page_url" class="inline-flex min-h-11 items-center font-semibold text-accent">Précédent</Link>
          <span v-else />
          <span class="text-gray-700 dark:text-gray-300">Page {{ dons.current_page }} sur {{ dons.last_page }}</span>
          <Link v-if="dons.next_page_url" :href="dons.next_page_url" class="inline-flex min-h-11 items-center font-semibold text-accent">Suivant</Link>
          <span v-else />
        </nav>
      </Card>
    </section>

    <Modal v-model:show="causeOuverte" :title="causeModifiee ? 'Modifier la cause' : 'Nouvelle cause'" size="md">
      <form id="formulaire-cause" class="space-y-4" @submit.prevent="enregistrerCause">
        <Input v-model="formCause.titre" label="Titre" :error="formCause.errors.titre" required placeholder="Ex : Réfection de la toiture" />
        <Textarea v-model="formCause.description" label="Pourquoi ce don ? (facultatif)" :rows="3" :error="formCause.errors.description" />
        <Input v-model="formCause.objectif" type="number" label="Objectif en FCFA (facultatif)" :error="formCause.errors.objectif" placeholder="Ex : 500000" />
        <label class="flex min-h-11 items-center gap-2 text-sm text-gray-900 dark:text-white">
          <input v-model="formCause.actif" type="checkbox" class="rounded border-cream-300 text-accent focus:ring-accent" />
          Ouverte aux dons
        </label>
      </form>
      <template #footer>
        <Button variant="secondary" @click="causeOuverte = false">Annuler</Button>
        <Button type="submit" form="formulaire-cause" variant="primary" :loading="formCause.processing">Enregistrer</Button>
      </template>
    </Modal>

    <Modal :show="donAConfirmer !== null" title="Confirmer ce don" size="sm" @close="donAConfirmer = null">
      <form v-if="donAConfirmer" id="formulaire-confirmation-don" class="space-y-3" @submit.prevent="confirmerDon">
        <p class="text-sm text-gray-900 dark:text-white">
          Don de <strong>{{ formatFcfa(donAConfirmer.montant) }}</strong>, transaction
          <strong class="font-mono">{{ donAConfirmer.reference }}</strong>.
        </p>
        <p class="text-sm text-gray-700 dark:text-gray-300">
          Une capture d'écran peut être falsifiée : retrouvez cette transaction dans le SMS ou le relevé du compte de la paroisse.
        </p>
        <label class="flex min-h-11 items-start gap-2 text-sm font-medium text-gray-900 dark:text-white">
          <input v-model="formConfirmation.releve_verifie" type="checkbox" class="mt-1 h-5 w-5 rounded border-cream-300 text-accent focus:ring-accent" />
          J'ai retrouvé cette transaction sur le relevé de la paroisse.
        </label>
        <p v-if="formConfirmation.errors.releve_verifie" class="text-sm text-red-600">{{ formConfirmation.errors.releve_verifie }}</p>
      </form>
      <template #footer>
        <Button variant="secondary" @click="donAConfirmer = null">Annuler</Button>
        <Button type="submit" form="formulaire-confirmation-don" variant="primary" :loading="formConfirmation.processing">Confirmer le don</Button>
      </template>
    </Modal>

    <Modal :show="donRefuse !== null" title="Refuser ce don" size="sm" @close="donRefuse = null">
      <form id="formulaire-refus-don" class="space-y-3" @submit.prevent="refuserDon">
        <Textarea v-model="formRefus.motif_refus" label="Motif du refus" :rows="3" :error="formRefus.errors.motif_refus" required />
      </form>
      <template #footer>
        <Button variant="secondary" @click="donRefuse = null">Annuler</Button>
        <Button type="submit" form="formulaire-refus-don" variant="danger" :loading="formRefus.processing">Refuser</Button>
      </template>
    </Modal>

    <ConfirmDialog
      v-model:show="confirmationCause"
      title="Supprimer cette cause ?"
      :message="causeASupprimer ? `« ${causeASupprimer.titre} » ne sera plus proposée aux fidèles.` : ''"
      variant="danger"
      @confirm="supprimerCause"
      @cancel="confirmationCause = false"
    />
  </AdminLayout>
</template>
