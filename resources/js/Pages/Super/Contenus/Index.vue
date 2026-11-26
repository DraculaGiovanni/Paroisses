<script setup>
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';

const props = defineProps({
  contenus: { type: Array, default: () => [] },
  categories: { type: Object, default: () => ({}) },
});

const brouillons = reactive(
  Object.fromEntries(props.contenus.map((contenu) => [contenu.id, { titre: contenu.titre, corps: contenu.corps }])),
);
const enregistrement = reactive({});
const erreurs = reactive({});

function enregistrer(contenu) {
  enregistrement[contenu.id] = true;
  router.put(route('super.contenus.update', contenu.id), brouillons[contenu.id], {
    preserveScroll: true,
    onError: (errors) => {
      erreurs[contenu.id] = errors;
    },
    onSuccess: () => {
      erreurs[contenu.id] = {};
    },
    onFinish: () => {
      enregistrement[contenu.id] = false;
    },
  });
}
</script>

<template>
  <Head title="Contenus catholiques" />

  <AdminLayout>
    <PageHeader
      eyebrow="Plateforme"
      title="Contenus catholiques"
      description="Prières, mystères du chapelet et pages pédagogiques affichés dans toutes les paroisses. Séparez les paragraphes par une ligne vide."
    />

    <div v-for="(label, categorie) in categories" :key="categorie" class="mb-10">
      <h2 class="mb-4 font-display text-2xl text-gray-900 dark:text-white">{{ label }}</h2>
      <div class="space-y-4">
        <template v-for="contenu in contenus.filter((item) => item.categorie === categorie)" :key="contenu.id">
          <Card>
            <form class="space-y-3" @submit.prevent="enregistrer(contenu)">
              <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" :for="`titre-${contenu.id}`">Titre</label>
              <input
                :id="`titre-${contenu.id}`"
                v-model="brouillons[contenu.id].titre"
                type="text"
                maxlength="150"
                class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900"
              />
              <p v-if="erreurs[contenu.id]?.titre" class="text-sm text-red-600">{{ erreurs[contenu.id].titre }}</p>

              <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" :for="`corps-${contenu.id}`">Texte</label>
              <textarea
                :id="`corps-${contenu.id}`"
                v-model="brouillons[contenu.id].corps"
                rows="8"
                class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900"
              />
              <p v-if="erreurs[contenu.id]?.corps" class="text-sm text-red-600">{{ erreurs[contenu.id].corps }}</p>

              <Button type="submit" variant="primary" :disabled="enregistrement[contenu.id]">Enregistrer</Button>
            </form>
          </Card>
        </template>
      </div>
    </div>
  </AdminLayout>
</template>
