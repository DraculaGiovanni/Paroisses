<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';

const props = defineProps({
  sections: { type: Array, required: true },
  rapport: { type: String, required: true },
});

const copie = ref('');
const VARIANTES = { ok: 'success', ko: 'danger', inconnu: 'default' };
const LIBELLES = { ok: 'OK', ko: 'KO', inconnu: 'À lire' };

async function copier() {
  try {
    await navigator.clipboard.writeText(props.rapport);
    copie.value = 'Rapport copié';
  } catch {
    copie.value = 'Copie impossible : sélectionnez le texte ci-dessous';
  }
  setTimeout(() => { copie.value = ''; }, 2500);
}
</script>

<template>
  <Head title="Diagnostic d'hébergement" />

  <AdminLayout>
    <PageHeader
      eyebrow="Support"
      title="Diagnostic d'hébergement"
      description="Mesure ce que l'hébergement autorise réellement. Aucun test destructif, aucune valeur du fichier .env n'est affichée."
    >
      <template #actions>
        <Button variant="primary" @click="copier">Copier le rapport</Button>
      </template>
    </PageHeader>

    <p v-if="copie" class="mb-4 text-sm font-semibold text-green-800 dark:text-green-300" role="status">{{ copie }}</p>

    <div class="grid gap-4 lg:grid-cols-2">
      <Card v-for="section in sections" :key="section.titre">
        <h2 class="font-display text-xl text-gray-900 dark:text-white">{{ section.titre }}</h2>
        <ul class="mt-3 divide-y divide-cream-200 dark:divide-gray-700">
          <li v-for="test in section.tests" :key="test.libelle" class="flex flex-wrap items-start justify-between gap-2 py-2.5">
            <div class="min-w-0 flex-1">
              <p class="text-sm font-medium text-gray-900 dark:text-white">{{ test.libelle }}</p>
              <p class="break-words text-sm text-gray-700 dark:text-gray-300">{{ test.valeur }}</p>
            </div>
            <Badge :variant="VARIANTES[test.statut] ?? 'default'" size="sm">{{ LIBELLES[test.statut] ?? test.statut }}</Badge>
          </li>
        </ul>
      </Card>
    </div>

    <details class="mt-6 rounded-2xl border border-cream-300 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
      <summary class="min-h-11 cursor-pointer text-sm font-semibold text-accent">Rapport en texte brut</summary>
      <pre class="mt-3 overflow-x-auto whitespace-pre-wrap font-mono text-xs text-gray-900 dark:text-gray-100">{{ rapport }}</pre>
    </details>
  </AdminLayout>
</template>
