<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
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
  types: { type: Array, default: () => [] },
});

const showForm = ref(false);
const editing = ref(null);

const form = useForm({
  nom: '',
  description: '',
  offrande: '',
  actif: true,
});

const modalVisible = computed({
  get: () => showForm.value,
  set: (visible) => { showForm.value = visible; },
});

function ouvrirForm(type = null) {
  editing.value = type;
  form.reset();
  Object.assign(form, type
    ? {
        nom: type.nom,
        description: type.description || '',
        offrande: type.offrande ?? '',
        actif: type.actif,
      }
    : { nom: '', description: '', offrande: '', actif: true });
  showForm.value = true;
}

function soumettre() {
  form.offrande = form.offrande === '' ? null : form.offrande;

  if (editing.value) {
    form.put(route('admin.types-messe.update', editing.value.id), {
      onSuccess: () => { showForm.value = false; },
    });
  } else {
    form.post(route('admin.types-messe.store'), {
      onSuccess: () => { showForm.value = false; },
    });
  }
}

function basculerActif(type) {
  form.reset();
  Object.assign(form, {
    nom: type.nom,
    description: type.description || '',
    offrande: type.offrande ?? '',
    actif: !type.actif,
  });
  form.put(route('admin.types-messe.update', type.id), { preserveScroll: true });
}

function supprimer(type) {
  router.delete(route('admin.types-messe.destroy', type.id), { preserveScroll: true });
}
</script>

<template>
  <div>
    <Head title="Types de messe" />

    <AdminLayout>
      <PageHeader
        eyebrow="Paroisse"
        title="Types de messe"
        description="Créez vos propres types de messe avec une offrande indicative. Ils alimentent les intentions, les horaires et les exports."
      >
        <template #actions>
          <Button variant="primary" @click="ouvrirForm()">Ajouter un type</Button>
        </template>
      </PageHeader>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Card v-for="type in types" :key="type.id">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="font-display text-xl text-gray-900 dark:text-white">{{ type.nom }}</h2>
              <p v-if="type.description" class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ type.description }}</p>
              <p v-if="type.offrande !== null" class="mt-2 text-sm font-semibold text-accent">
                Offrande indicative : {{ Number(type.offrande).toFixed(2) }} €
              </p>
            </div>
            <Badge :variant="type.actif ? 'success' : 'default'" size="sm">
              {{ type.actif ? 'Actif' : 'Désactivé' }}
            </Badge>
          </div>
          <div class="mt-4 flex flex-wrap gap-2">
            <Button variant="secondary" size="sm" @click="ouvrirForm(type)">Modifier</Button>
            <Button variant="ghost" size="sm" @click="basculerActif(type)">
              {{ type.actif ? 'Désactiver' : 'Réactiver' }}
            </Button>
            <Button variant="danger" size="sm" @click="supprimer(type)">Supprimer</Button>
          </div>
        </Card>

        <EmptyState
          v-if="types.length === 0"
          title="Aucun type personnalisé"
          description="Les types par défaut restent disponibles. Ajoutez vos propres types si votre paroisse en a besoin."
        />
      </div>

      <Modal v-model:show="modalVisible" :title="editing ? 'Modifier le type de messe' : 'Nouveau type de messe'" size="md">
        <form class="space-y-4" @submit.prevent="soumettre">
          <Input v-model="form.nom" label="Nom" :error="form.errors.nom" required placeholder="Ex : Messe de guérison" />
          <Textarea v-model="form.description" label="Description (facultative)" :rows="3" :error="form.errors.description" />
          <Input
            v-model="form.offrande"
            type="number"
            step="0.01"
            min="0"
            label="Offrande indicative (facultative)"
            :error="form.errors.offrande"
          />
          <label class="flex min-h-11 items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
            <input v-model="form.actif" type="checkbox" class="h-5 w-5 rounded border-cream-300 text-accent" />
            Type actif
          </label>
        </form>
        <template #footer>
          <Button variant="secondary" @click="showForm = false">Annuler</Button>
          <Button variant="primary" :loading="form.processing" @click="soumettre">Enregistrer</Button>
        </template>
      </Modal>
    </AdminLayout>
  </div>
</template>
