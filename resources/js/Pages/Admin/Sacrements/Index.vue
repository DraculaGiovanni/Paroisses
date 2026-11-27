<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import Modal from '@/Components/UI/Modal.vue';

const props = defineProps({
  demandes: { type: Object, required: true },
  types: { type: Object, default: () => ({}) },
  statuts: { type: Object, default: () => ({}) },
  filtres: { type: Object, default: () => ({}) },
  nouvelles: { type: Number, default: 0 },
  aujourdhui: { type: String, required: true },
});

const VARIANTES = { recue: 'info', en_preparation: 'warning', programmee: 'success', celebree: 'success', refusee: 'danger' };

function filtrer(changement) {
  const valeurs = { ...props.filtres, ...changement };
  Object.keys(valeurs).forEach((cle) => { if (valeurs[cle] === '' || valeurs[cle] === null) delete valeurs[cle]; });
  router.get(route('admin.sacrements.index'), valeurs, { preserveScroll: true, preserveState: true });
}

const formatDate = (date) => new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${date}T12:00:00`));
const formatRecue = (valeur) => new Date(valeur).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

const demande = ref(null);
const form = useForm({ statut: 'recue', date_programmee: '', motif_refus: '' });

function ouvrir(element) {
  demande.value = element;
  form.clearErrors();
  form.defaults({ statut: element.statut, date_programmee: element.date_programmee ?? element.date_souhaitee ?? '', motif_refus: element.motif_refus ?? '' });
  form.reset();
}

function enregistrer() {
  form.patch(route('admin.sacrements.update', demande.value.id), {
    preserveScroll: true,
    onSuccess: () => { demande.value = null; },
  });
}
</script>

<template>
  <Head title="Sacrements" />

  <AdminLayout>
    <PageHeader
      eyebrow="Fidèles"
      title="Demandes de sacrements"
      description="Baptêmes, mariages, communions… Contactez les familles par téléphone, puis suivez l'avancement de chaque demande."
    />

    <p v-if="nouvelles > 0" class="mb-4 rounded-xl bg-gold-50 px-4 py-3 text-sm font-medium text-gray-900 dark:bg-gold-500/10 dark:text-gray-100" role="status">
      {{ nouvelles }} nouvelle(s) demande(s) à traiter.
    </p>

    <div class="mb-4 flex flex-wrap gap-3">
      <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
        Statut
        <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.statut ?? ''" @change="filtrer({ statut: $event.target.value })">
          <option value="">Tous</option>
          <option v-for="(libelle, cle) in statuts" :key="cle" :value="cle">{{ libelle }}</option>
        </select>
      </label>
      <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
        Sacrement
        <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.type ?? ''" @change="filtrer({ type: $event.target.value })">
          <option value="">Tous</option>
          <option v-for="(libelle, cle) in types" :key="cle" :value="cle">{{ libelle }}</option>
        </select>
      </label>
    </div>

    <div v-if="demandes.data.length" class="grid gap-4 xl:grid-cols-2">
      <Card v-for="element in demandes.data" :key="element.id">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div class="min-w-0">
            <h2 class="font-display text-xl text-gray-900 dark:text-white">{{ element.type_label }}</h2>
            <p v-if="element.nom_concerne" class="text-sm text-gray-900 dark:text-white">Pour : <strong>{{ element.nom_concerne }}</strong></p>
          </div>
          <Badge :variant="VARIANTES[element.statut] ?? 'default'" size="sm">{{ element.statut_label }}</Badge>
        </div>

        <dl class="mt-3 space-y-1 text-sm text-gray-900 dark:text-white">
          <div><dt class="inline text-gray-700 dark:text-gray-300">Demandeur : </dt><dd class="inline font-medium">{{ element.nom_demandeur }}</dd></div>
          <div>
            <dt class="inline text-gray-700 dark:text-gray-300">Téléphone : </dt>
            <dd class="inline"><a :href="`tel:${element.telephone.replace(/\s+/g, '')}`" class="font-semibold text-accent hover:underline">{{ element.telephone }}</a></dd>
          </div>
          <div v-if="element.date_souhaitee"><dt class="inline text-gray-700 dark:text-gray-300">Date souhaitée : </dt><dd class="inline">{{ formatDate(element.date_souhaitee) }}</dd></div>
          <div v-if="element.date_programmee"><dt class="inline text-gray-700 dark:text-gray-300">Programmée le : </dt><dd class="inline font-medium">{{ formatDate(element.date_programmee) }}</dd></div>
          <div class="text-xs text-gray-700 dark:text-gray-300">Reçue le {{ formatRecue(element.recue_le) }}</div>
        </dl>
        <p v-if="element.message" class="mt-3 whitespace-pre-line rounded-xl bg-cream-100 p-3 text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">{{ element.message }}</p>
        <p v-if="element.statut === 'refusee' && element.motif_refus" class="mt-2 text-sm text-red-700 dark:text-red-300">Motif : {{ element.motif_refus }}</p>

        <Button class="mt-4" variant="secondary" size="sm" @click="ouvrir(element)">Mettre à jour</Button>
      </Card>
    </div>
    <p v-else class="rounded-xl border border-dashed border-cream-300 p-6 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
      Aucune demande de sacrement pour le moment. Les fidèles peuvent en faire depuis la page de la paroisse.
    </p>

    <nav v-if="demandes.last_page > 1" class="mt-6 flex items-center justify-between gap-3 text-sm" aria-label="Pagination">
      <Link v-if="demandes.prev_page_url" :href="demandes.prev_page_url" class="inline-flex min-h-11 items-center font-semibold text-accent">Précédent</Link>
      <span v-else />
      <span class="text-gray-700 dark:text-gray-300">Page {{ demandes.current_page }} sur {{ demandes.last_page }}</span>
      <Link v-if="demandes.next_page_url" :href="demandes.next_page_url" class="inline-flex min-h-11 items-center font-semibold text-accent">Suivant</Link>
      <span v-else />
    </nav>

    <Modal :show="demande !== null" :title="demande ? `${demande.type_label} — ${demande.nom_demandeur}` : ''" size="md" @close="demande = null">
      <form id="formulaire-sacrement" class="space-y-4" @submit.prevent="enregistrer">
        <label class="block text-sm font-medium text-gray-900 dark:text-white">
          Statut
          <select v-model="form.statut" class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900">
            <option v-for="(libelle, cle) in statuts" :key="cle" :value="cle">{{ libelle }}</option>
          </select>
        </label>
        <p v-if="form.errors.statut" class="text-sm text-red-600">{{ form.errors.statut }}</p>
        <Input v-if="form.statut === 'programmee' || form.statut === 'celebree'" v-model="form.date_programmee" type="date" label="Date de la célébration" :error="form.errors.date_programmee" :required="form.statut === 'programmee'" />
        <Textarea v-if="form.statut === 'refusee'" v-model="form.motif_refus" label="Motif du refus" :rows="3" :error="form.errors.motif_refus" required />
      </form>
      <template #footer>
        <Button variant="secondary" @click="demande = null">Annuler</Button>
        <Button type="submit" form="formulaire-sacrement" variant="primary" :loading="form.processing">Enregistrer</Button>
      </template>
    </Modal>
  </AdminLayout>
</template>
