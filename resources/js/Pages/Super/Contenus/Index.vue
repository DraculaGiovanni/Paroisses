<script setup>
import { reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Modal from '@/Components/UI/Modal.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
  contenus: { type: Array, default: () => [] },
  categories: { type: Object, default: () => ({}) },
  categories_creables: { type: Array, default: () => [] },
});

const brouillons = reactive(
  Object.fromEntries(props.contenus.map((contenu) => [contenu.id, { titre: contenu.titre, corps: contenu.corps }])),
);
watch(
  () => props.contenus,
  (contenus) => {
    for (const contenu of contenus) {
      if (!brouillons[contenu.id]) brouillons[contenu.id] = { titre: contenu.titre, corps: contenu.corps };
    }
  },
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

const LIBELLES_AJOUT = { priere: 'Ajouter une prière', page: 'Ajouter une page' };
const creationOuverte = ref(false);
const formulaire = useForm({ categorie: 'priere', titre: '', corps: '' });

function ouvrirCreation(categorie) {
  formulaire.reset();
  formulaire.clearErrors();
  formulaire.categorie = categorie;
  creationOuverte.value = true;
}

function creer() {
  formulaire.post(route('super.contenus.store'), {
    preserveScroll: true,
    onSuccess: () => {
      creationOuverte.value = false;
      formulaire.reset();
    },
  });
}

const aSupprimer = ref(null);
const confirmationOuverte = ref(false);

function demanderSuppression(contenu) {
  aSupprimer.value = contenu;
  confirmationOuverte.value = true;
}

function supprimer() {
  if (!aSupprimer.value) return;
  router.delete(route('super.contenus.destroy', aSupprimer.value.id), {
    preserveScroll: true,
    onFinish: () => {
      confirmationOuverte.value = false;
      aSupprimer.value = null;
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
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-display text-2xl text-gray-900 dark:text-white">{{ label }}</h2>
        <Button v-if="categories_creables.includes(categorie)" variant="secondary" @click="ouvrirCreation(categorie)">
          {{ LIBELLES_AJOUT[categorie] }}
        </Button>
      </div>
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

              <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" variant="primary" :disabled="enregistrement[contenu.id]">Enregistrer</Button>
                <Button v-if="contenu.supprimable" type="button" variant="danger" @click="demanderSuppression(contenu)">Supprimer</Button>
              </div>
            </form>
          </Card>
        </template>
        <p
          v-if="!contenus.some((item) => item.categorie === categorie)"
          class="rounded-xl border border-dashed border-cream-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300"
        >
          Aucun contenu pour le moment.
        </p>
      </div>
    </div>

    <Modal v-model:show="creationOuverte" :title="LIBELLES_AJOUT[formulaire.categorie] ?? 'Ajouter un contenu'" size="lg">
      <form id="formulaire-contenu" class="space-y-3" @submit.prevent="creer">
        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" for="nouveau-titre">Titre</label>
        <input
          id="nouveau-titre"
          v-model="formulaire.titre"
          type="text"
          maxlength="150"
          required
          class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900"
        />
        <p v-if="formulaire.errors.titre" class="text-sm text-red-600">{{ formulaire.errors.titre }}</p>

        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" for="nouveau-corps">Texte</label>
        <textarea
          id="nouveau-corps"
          v-model="formulaire.corps"
          rows="10"
          required
          class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900"
        />
        <p v-if="formulaire.errors.corps" class="text-sm text-red-600">{{ formulaire.errors.corps }}</p>
        <p v-if="formulaire.errors.categorie" class="text-sm text-red-600">{{ formulaire.errors.categorie }}</p>
      </form>
      <template #footer>
        <Button variant="secondary" @click="creationOuverte = false">Annuler</Button>
        <Button type="submit" form="formulaire-contenu" variant="primary" :loading="formulaire.processing">Ajouter</Button>
      </template>
    </Modal>

    <ConfirmDialog
      v-model:show="confirmationOuverte"
      title="Supprimer ce contenu ?"
      :message="aSupprimer ? `« ${aSupprimer.titre} » disparaîtra de toutes les paroisses.` : ''"
      variant="danger"
      @confirm="supprimer"
      @cancel="confirmationOuverte = false"
    />
  </AdminLayout>
</template>
