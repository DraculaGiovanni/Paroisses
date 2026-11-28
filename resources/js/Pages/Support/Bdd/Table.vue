<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Select from '@/Components/UI/Select.vue';
import Input from '@/Components/UI/Input.vue';

const props = defineProps({
  table: { type: Object, required: true },
  lignes: { type: Object, required: true },
  filtres: { type: Object, default: () => ({}) },
  operateurs: { type: Object, required: true },
});

const recherche = reactive({
  colonne: props.filtres.colonne ?? '',
  operateur: props.filtres.operateur ?? '=',
  valeur: props.filtres.valeur ?? '',
});

const colonnesFiltrables = computed(() => props.table.colonnes.filter((c) => !props.table.partielles.includes(c)));
const optionsColonnes = computed(() => [{ value: '', label: 'Choisir une colonne' }, ...colonnesFiltrables.value.map((c) => ({ value: c, label: c }))]);
const optionsOperateurs = computed(() => Object.entries(props.operateurs).map(([value, label]) => ({ value, label })));

const afficher = (valeur) => (valeur === null ? '—' : (typeof valeur === 'object' ? JSON.stringify(valeur) : String(valeur)));
const toutesColonnes = computed(() => [...props.table.colonnes, ...props.table.masquees]);

function aller(extra = {}) {
  const valeurs = { ...recherche, tri: props.filtres.tri, sens: props.filtres.sens, ...extra };
  Object.keys(valeurs).forEach((cle) => { if (!valeurs[cle]) delete valeurs[cle]; });
  router.get(route('support.bdd.table', props.table.nom), valeurs, { preserveScroll: true, preserveState: true });
}

function trier(colonne) {
  if (props.table.masquees.includes(colonne) || props.table.partielles.includes(colonne)) {
    return;
  }
  aller({ tri: colonne, sens: props.filtres.tri === colonne && props.filtres.sens !== 'desc' ? 'desc' : 'asc' });
}
</script>

<template>
  <Head :title="table.nom" />

  <AdminLayout>
    <PageHeader eyebrow="Base de données" :title="table.nom" :description="table.etat === 'cachee' ? 'Table financière débloquée : chaque consultation est journalisée.' : 'Lecture encadrée. Les valeurs masquées s’affichent ••••.'">
      <template #actions>
        <Button variant="secondary" size="sm" :href="route('support.bdd.index')">Toutes les tables</Button>
        <Button variant="secondary" size="sm" :href="route('support.bdd.export', table.nom)">Exporter en CSV</Button>
      </template>
    </PageHeader>

    <Card class="mb-4">
      <form class="grid gap-3 md:grid-cols-4" @submit.prevent="aller({ page: undefined })">
        <Select v-model="recherche.colonne" label="Colonne" :options="optionsColonnes" />
        <Select v-model="recherche.operateur" label="Opérateur" :options="optionsOperateurs" />
        <Input v-model="recherche.valeur" label="Valeur" maxlength="200" />
        <div class="flex items-end"><Button type="submit" variant="primary">Rechercher</Button></div>
      </form>
    </Card>

    <Card padding="none">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-gray-900 dark:text-gray-100">
          <thead class="bg-cream-100 dark:bg-gray-800">
            <tr>
              <th v-if="table.avec_cle" scope="col" class="px-3 py-2"></th>
              <th v-for="colonne in toutesColonnes" :key="colonne" scope="col" class="whitespace-nowrap px-3 py-2 font-semibold">
                <button v-if="!table.masquees.includes(colonne) && !table.partielles.includes(colonne)" type="button" class="min-h-9 font-semibold underline-offset-2 hover:underline" @click="trier(colonne)">{{ colonne }}<span v-if="filtres.tri === colonne"> {{ filtres.sens === 'desc' ? '↓' : '↑' }}</span></button>
                <span v-else>{{ colonne }}</span>
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-cream-200 dark:divide-gray-700">
            <tr v-for="(ligne, index) in lignes.data" :key="ligne.id ?? index">
              <td v-if="table.avec_cle" class="px-3 py-2"><Link :href="route('support.bdd.ligne', [table.nom, ligne.id])" class="font-semibold text-accent underline">Voir</Link></td>
              <td v-for="colonne in toutesColonnes" :key="colonne" class="max-w-64 truncate px-3 py-2">{{ afficher(ligne[colonne]) }}</td>
            </tr>
            <tr v-if="lignes.data.length === 0"><td :colspan="toutesColonnes.length + 1" class="px-3 py-6 text-center text-gray-700 dark:text-gray-300">Aucune ligne.</td></tr>
          </tbody>
        </table>
      </div>
    </Card>

    <div class="mt-4 flex items-center justify-between gap-3">
      <Button v-if="lignes.prev_page_url" variant="secondary" :href="lignes.prev_page_url">Précédent</Button>
      <span class="text-xs text-gray-700 dark:text-gray-300">Page {{ lignes.current_page }} sur {{ lignes.last_page }} · {{ lignes.total }} lignes</span>
      <Button v-if="lignes.next_page_url" variant="secondary" :href="lignes.next_page_url">Suivant</Button>
    </div>
  </AdminLayout>
</template>
