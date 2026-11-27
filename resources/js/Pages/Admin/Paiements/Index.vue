<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Modal from '@/Components/UI/Modal.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
  types: { type: Array, default: () => [] },
  moyens: { type: Array, default: () => [] },
  types_moyens: { type: Object, default: () => ({}) },
});

const formTarifs = useForm({
  tarifs: Object.fromEntries(props.types.map((type) => [type.cle, type.montant ?? ''])),
});

function enregistrerTarifs() {
  formTarifs.put(route('admin.paiements.tarifs'), { preserveScroll: true });
}

const tarifsSansMoyen = computed(() => props.types.some((type) => Number(type.montant) > 0) && !props.moyens.some((moyen) => moyen.actif));

const optionsMoyens = computed(() => Object.entries(props.types_moyens).map(([value, label]) => ({ value, label })));

const moyenOuvert = ref(false);
const moyenModifie = ref(null);
const formMoyen = useForm({ type: 'mtn_momo', titulaire: '', numero: '', note: '', actif: true });

function ouvrirMoyen(moyen = null) {
  moyenModifie.value = moyen;
  formMoyen.clearErrors();
  formMoyen.defaults(moyen
    ? { type: moyen.type, titulaire: moyen.titulaire, numero: moyen.numero, note: moyen.note ?? '', actif: moyen.actif }
    : { type: 'mtn_momo', titulaire: '', numero: '', note: '', actif: true });
  formMoyen.reset();
  moyenOuvert.value = true;
}

function enregistrerMoyen() {
  const options = { preserveScroll: true, onSuccess: () => { moyenOuvert.value = false; } };

  if (moyenModifie.value) {
    formMoyen.put(route('admin.paiements.moyens.update', moyenModifie.value.id), options);
  } else {
    formMoyen.post(route('admin.paiements.moyens.store'), options);
  }
}

const aSupprimer = ref(null);
const confirmation = ref(false);

function supprimerMoyen() {
  if (!aSupprimer.value) return;
  router.delete(route('admin.paiements.moyens.destroy', aSupprimer.value.id), {
    preserveScroll: true,
    onFinish: () => { confirmation.value = false; aSupprimer.value = null; },
  });
}
</script>

<template>
  <Head title="Tarifs et paiements" />

  <AdminLayout>
    <PageHeader
      eyebrow="Intentions de messe"
      title="Tarifs et paiements"
      description="Fixez l'offrande de chaque type de demande de messe et indiquez où les fidèles doivent payer (Mobile Money ou compte bancaire)."
    />

    <p
      v-if="tarifsSansMoyen"
      class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-200"
      role="alert"
    >
      Des tarifs sont fixés mais aucun moyen de paiement n'est affiché : les fidèles ne peuvent pas payer, et sans preuve de paiement
      leur demande n'est pas enregistrée. Ajoutez un numéro Mobile Money ou un compte bancaire.
    </p>

    <div class="grid gap-6 xl:grid-cols-2">
      <Card>
        <h2 class="font-display text-xl text-gray-900 dark:text-white">Tarifs par type de demande</h2>
        <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
          Montant en FCFA. Laissez vide ou à 0 si aucune offrande n'est demandée : le fidèle n'aura alors aucun paiement à faire.
        </p>

        <form class="mt-5 space-y-4" @submit.prevent="enregistrerTarifs">
          <div v-for="type in types" :key="type.cle" class="flex flex-wrap items-center justify-between gap-3">
            <label :for="`tarif-${type.cle}`" class="min-w-40 flex-1 text-sm font-medium text-gray-900 dark:text-white">{{ type.label }}</label>
            <div class="flex items-center gap-2">
              <input
                :id="`tarif-${type.cle}`"
                v-model="formTarifs.tarifs[type.cle]"
                type="number"
                inputmode="numeric"
                min="0"
                step="100"
                placeholder="0"
                class="min-h-11 w-36 rounded-xl border-cream-300 bg-white text-right dark:border-gray-700 dark:bg-gray-900"
              />
              <span class="text-sm text-gray-700 dark:text-gray-300">FCFA</span>
            </div>
            <p v-if="formTarifs.errors[`tarifs.${type.cle}`]" class="w-full text-sm text-red-600 dark:text-red-400">{{ formTarifs.errors[`tarifs.${type.cle}`] }}</p>
          </div>

          <Button type="submit" variant="primary" :loading="formTarifs.processing">Enregistrer les tarifs</Button>
        </form>
      </Card>

      <Card>
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="font-display text-xl text-gray-900 dark:text-white">Où payer</h2>
            <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">Ces numéros sont montrés aux fidèles après leur demande et sur la page des dons.</p>
          </div>
          <Button variant="secondary" @click="ouvrirMoyen()">Ajouter</Button>
        </div>

        <ul v-if="moyens.length" class="mt-5 space-y-3">
          <li v-for="moyen in moyens" :key="moyen.id" class="rounded-2xl border border-cream-300 p-4 dark:border-gray-700">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">{{ types_moyens[moyen.type] ?? moyen.type }}</p>
                <p class="break-all font-mono text-lg font-bold text-gray-900 dark:text-white">{{ moyen.numero }}</p>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ moyen.titulaire }}</p>
                <p v-if="moyen.note" class="text-sm text-gray-600 dark:text-gray-400">{{ moyen.note }}</p>
              </div>
              <Badge :variant="moyen.actif ? 'success' : 'default'" size="sm">{{ moyen.actif ? 'Affiché' : 'Masqué' }}</Badge>
            </div>
            <div class="mt-3 flex gap-2">
              <Button variant="secondary" size="sm" @click="ouvrirMoyen(moyen)">Modifier</Button>
              <Button variant="danger" size="sm" @click="aSupprimer = moyen; confirmation = true">Supprimer</Button>
            </div>
          </li>
        </ul>
        <p v-else class="mt-5 rounded-xl border border-dashed border-cream-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
          Aucun moyen de paiement. Ajoutez au moins un numéro Mobile Money ou un compte bancaire.
        </p>
      </Card>
    </div>

    <Modal v-model:show="moyenOuvert" :title="moyenModifie ? 'Modifier le moyen de paiement' : 'Ajouter un moyen de paiement'" size="md">
      <form id="formulaire-moyen" class="space-y-4" @submit.prevent="enregistrerMoyen">
        <Select v-model="formMoyen.type" label="Type" :options="optionsMoyens" :error="formMoyen.errors.type" required />
        <Input v-model="formMoyen.titulaire" label="Nom du titulaire" :error="formMoyen.errors.titulaire" required placeholder="Ex : Paroisse Saint-Pierre" />
        <Input v-model="formMoyen.numero" label="Numéro de téléphone ou de compte" :error="formMoyen.errors.numero" required placeholder="Ex : +229 97 00 00 00" />
        <Input v-model="formMoyen.note" label="Précision (facultatif)" :error="formMoyen.errors.note" placeholder="Ex : IBAN, banque, instruction" />
        <label class="flex min-h-11 items-center gap-2 text-sm text-gray-900 dark:text-white">
          <input v-model="formMoyen.actif" type="checkbox" class="rounded border-cream-300 text-accent focus:ring-accent" />
          Afficher aux fidèles
        </label>
      </form>
      <template #footer>
        <Button variant="secondary" @click="moyenOuvert = false">Annuler</Button>
        <Button type="submit" form="formulaire-moyen" variant="primary" :loading="formMoyen.processing">Enregistrer</Button>
      </template>
    </Modal>

    <ConfirmDialog
      v-model:show="confirmation"
      title="Supprimer ce moyen de paiement ?"
      :message="aSupprimer ? `${aSupprimer.numero} ne sera plus montré aux fidèles.` : ''"
      variant="danger"
      @confirm="supprimerMoyen"
      @cancel="confirmation = false"
    />
  </AdminLayout>
</template>
