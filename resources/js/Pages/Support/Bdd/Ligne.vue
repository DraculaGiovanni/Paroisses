<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';

const props = defineProps({
  table: { type: Object, required: true },
  ligne: { type: Object, required: true },
  modifiables: { type: Object, required: true },
  confirmation: { type: String, required: true },
});

const revelees = reactive({});
const motifs = reactive({});
const ouverts = ref(null);
const erreur = ref('');

const valeurs = useForm({ valeurs: Object.fromEntries(Object.keys(props.modifiables).map((c) => [c, props.ligne[c] ?? ''])), confirmation: '' });
const colonnes = computed(() => Object.keys(props.ligne));
const estModifiable = (colonne) => colonne in props.modifiables;
const peutReveler = (colonne) => props.table.masquees.includes(colonne) && !props.table.secretes.includes(colonne);
const afficher = (valeur) => (valeur === null ? '—' : (typeof valeur === 'object' ? JSON.stringify(valeur) : String(valeur)));

async function reveler(colonne) {
  erreur.value = '';
  try {
    const { data } = await window.axios.post(route('support.bdd.reveler', [props.table.nom, props.ligne.id]), { colonne, motif: motifs[colonne] ?? '' });
    revelees[colonne] = data.valeur;
    ouverts.value = null;
  } catch (e) {
    if (e.response?.data?.reauth_requise) {
      window.location.href = route('support.2fa.verifier', { retour: window.location.pathname });
      return;
    }
    erreur.value = e.response?.data?.errors?.motif?.[0] ?? e.response?.data?.message ?? 'Révélation impossible.';
  }
}

function enregistrer() {
  valeurs.patch(route('support.bdd.modifier', [props.table.nom, props.ligne.id]), { preserveScroll: true, onSuccess: () => { valeurs.confirmation = ''; } });
}
</script>

<template>
  <Head :title="`${table.nom} #${ligne.id}`" />

  <AdminLayout>
    <PageHeader eyebrow="Base de données" :title="`${table.nom} · ligne ${ligne.id}`" description="Révéler une valeur demande un motif et un code 2FA récent ; elle n’est jamais enregistrée.">
      <template #actions>
        <Button variant="secondary" size="sm" :href="route('support.bdd.table', table.nom)">Retour à la table</Button>
      </template>
    </PageHeader>

    <p v-if="erreur" class="mb-3 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-200" role="alert">{{ erreur }}</p>

    <Card padding="none">
      <dl class="divide-y divide-cream-200 dark:divide-gray-700">
        <div v-for="colonne in colonnes" :key="colonne" class="grid gap-1 px-4 py-3 sm:grid-cols-[14rem_1fr]">
          <dt class="text-sm font-semibold text-gray-900 dark:text-white">{{ colonne }}<span v-if="estModifiable(colonne)" class="ml-1 text-xs font-normal text-gray-700 dark:text-gray-300">(modifiable)</span></dt>
          <dd class="min-w-0 break-words text-sm text-gray-900 dark:text-gray-100">
            <template v-if="colonne in revelees">{{ afficher(revelees[colonne]) }}</template>
            <template v-else>{{ afficher(ligne[colonne]) }}</template>
            <div v-if="peutReveler(colonne) && !(colonne in revelees)" class="mt-1">
              <Button v-if="ouverts !== colonne" variant="ghost" size="sm" @click="ouverts = colonne">Révéler</Button>
              <form v-else class="flex flex-wrap items-end gap-2" @submit.prevent="reveler(colonne)">
                <Input v-model="motifs[colonne]" label="Motif (10 caractères au moins)" maxlength="255" required />
                <Button type="submit" variant="primary" size="sm">Révéler</Button>
              </form>
            </div>
          </dd>
        </div>
      </dl>
    </Card>

    <Card v-if="Object.keys(modifiables).length" class="mt-4">
      <h3 class="font-display text-lg text-gray-900 dark:text-white">Modifier</h3>
      <form class="mt-3 space-y-3" @submit.prevent="enregistrer">
        <div v-for="(permises, colonne) in modifiables" :key="colonne">
          <label :for="`champ-${colonne}`" class="block text-sm font-semibold text-gray-900 dark:text-white">{{ colonne }}</label>
          <select v-if="permises" :id="`champ-${colonne}`" v-model="valeurs.valeurs[colonne]" class="mt-1 min-h-11 w-full rounded-xl border border-cream-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option v-for="option in permises" :key="option" :value="option">{{ option }}</option>
          </select>
          <input v-else :id="`champ-${colonne}`" v-model="valeurs.valeurs[colonne]" type="text" maxlength="255" class="mt-1 min-h-11 w-full rounded-xl border border-cream-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-900">
          <p v-if="valeurs.errors[colonne]" class="text-sm text-red-700 dark:text-red-300">{{ valeurs.errors[colonne] }}</p>
        </div>
        <Input v-model="valeurs.confirmation" :label="`Pour confirmer, recopiez : ${confirmation}`" :error="valeurs.errors.confirmation || valeurs.errors.colonne" required />
        <Button type="submit" variant="primary" :loading="valeurs.processing">Enregistrer la modification</Button>
      </form>
    </Card>
  </AdminLayout>
</template>
