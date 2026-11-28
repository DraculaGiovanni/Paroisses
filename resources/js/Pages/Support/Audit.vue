<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';

const props = defineProps({
  entrees: { type: Object, required: true },
  filtres: { type: Object, default: () => ({}) },
  actions: { type: Array, default: () => [] },
  acteurs: { type: Array, default: () => [] },
  urls: { type: Object, required: true },
  lecture_seule: { type: Boolean, default: false },
});

const ouverte = ref(null);

function filtrer(changement) {
  const valeurs = { ...props.filtres, ...changement };
  Object.keys(valeurs).forEach((cle) => { if (!valeurs[cle]) delete valeurs[cle]; });
  router.get(props.urls.index, valeurs, { preserveScroll: true, preserveState: true });
}

function verifier() {
  router.post(props.urls.verifier, {}, { preserveScroll: true });
}

const exporterUrl = () => {
  const requete = new URLSearchParams(Object.fromEntries(Object.entries(props.filtres).filter(([, valeur]) => valeur))).toString();

  return requete ? `${props.urls.export}?${requete}` : props.urls.export;
};
</script>

<template>
  <Head title="Journal d'audit du support" />

  <AdminLayout>
    <PageHeader
      eyebrow="Sécurité"
      title="Journal d'audit du support"
      description="Qui a fait quoi, quand, avec les valeurs avant et après. Les données sensibles sont masquées avant d'être enregistrées."
    >
      <template #actions>
        <Button variant="secondary" @click="verifier">Vérifier l'intégrité</Button>
        <a v-if="urls.export && !lecture_seule" :href="exporterUrl()" class="inline-flex min-h-11 items-center rounded-xl border border-cream-300 px-4 text-sm font-semibold text-accent hover:bg-cream-100">Exporter en CSV</a>
      </template>
    </PageHeader>

    <p v-if="lecture_seule" class="mb-4 rounded-xl bg-cream-100 px-4 py-3 text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">
      Lecture seule : vous surveillez le support sans avoir accès à ses outils.
    </p>

    <div class="mb-4 flex flex-wrap items-end gap-3">
      <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
        Action
        <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.action ?? ''" @change="filtrer({ action: $event.target.value })">
          <option value="">Toutes</option>
          <option v-for="action in actions" :key="action" :value="action">{{ action }}</option>
        </select>
      </label>
      <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
        Acteur
        <select class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.acteur ?? ''" @change="filtrer({ acteur: $event.target.value })">
          <option value="">Tous</option>
          <option v-for="acteur in acteurs" :key="acteur" :value="acteur">{{ acteur }}</option>
        </select>
      </label>
      <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
        Du
        <input type="date" class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.du ?? ''" @change="filtrer({ du: $event.target.value })" />
      </label>
      <label class="text-sm font-medium text-gray-800 dark:text-gray-200">
        Au
        <input type="date" class="mt-1 block min-h-11 rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900" :value="filtres.au ?? ''" @change="filtrer({ au: $event.target.value })" />
      </label>
    </div>

    <Card padding="none">
      <ul v-if="entrees.data.length" class="divide-y divide-cream-200 dark:divide-gray-700">
        <li v-for="ligne in entrees.data" :key="ligne.id" class="px-5 py-3">
          <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
            <span class="font-mono text-xs text-gray-700 dark:text-gray-300">#{{ ligne.id }}</span>
            <span class="min-w-0 flex-1 text-sm">
              <strong class="text-gray-900 dark:text-white">{{ ligne.acteur }}</strong>
              <span class="mx-1 text-gray-700 dark:text-gray-300">·</span>
              <code class="text-xs text-accent">{{ ligne.action }}</code>
              <span v-if="ligne.cible" class="ml-2 text-gray-700 dark:text-gray-300">{{ ligne.cible }}</span>
            </span>
            <Badge v-if="ligne.via_test" variant="warning" size="sm">Mode test</Badge>
            <span class="text-xs tabular-nums text-gray-700 dark:text-gray-300">{{ ligne.date }}</span>
            <button v-if="ligne.avant || ligne.apres || ligne.motif" type="button" class="min-h-11 text-sm font-semibold text-accent hover:underline" :aria-expanded="ouverte === ligne.id" @click="ouverte = ouverte === ligne.id ? null : ligne.id">
              Détails
            </button>
          </div>
          <div v-if="ouverte === ligne.id" class="mt-2 grid gap-3 rounded-xl bg-cream-100 p-3 text-xs text-gray-900 dark:bg-gray-800 dark:text-gray-100 sm:grid-cols-2">
            <p v-if="ligne.motif" class="sm:col-span-2"><strong>Motif :</strong> {{ ligne.motif }}</p>
            <div v-if="ligne.avant"><p class="font-semibold">Avant</p><pre class="mt-1 overflow-x-auto whitespace-pre-wrap font-mono">{{ JSON.stringify(ligne.avant, null, 2) }}</pre></div>
            <div v-if="ligne.apres"><p class="font-semibold">Après</p><pre class="mt-1 overflow-x-auto whitespace-pre-wrap font-mono">{{ JSON.stringify(ligne.apres, null, 2) }}</pre></div>
            <p v-if="ligne.ip" class="sm:col-span-2 text-gray-700 dark:text-gray-300">Adresse IP : {{ ligne.ip }}</p>
          </div>
        </li>
      </ul>
      <p v-else class="p-6 text-sm text-gray-700 dark:text-gray-300">Aucune action enregistrée.</p>

      <nav v-if="entrees.last_page > 1" class="flex items-center justify-between gap-3 border-t border-cream-200 px-5 py-4 text-sm dark:border-gray-700" aria-label="Pagination">
        <Link v-if="entrees.prev_page_url" :href="entrees.prev_page_url" class="inline-flex min-h-11 items-center font-semibold text-accent">Précédent</Link>
        <span v-else />
        <span class="text-gray-700 dark:text-gray-300">Page {{ entrees.current_page }} sur {{ entrees.last_page }}</span>
        <Link v-if="entrees.next_page_url" :href="entrees.next_page_url" class="inline-flex min-h-11 items-center font-semibold text-accent">Suivant</Link>
        <span v-else />
      </nav>
    </Card>
  </AdminLayout>
</template>
