<template>
  <Head title="Horaires" />
  
  <AdminLayout>
    <PageHeader title="Horaires de messe">
      <template #actions>
        <Button
          variant="primary"
          @click="ouvrirCreation"
        >
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Ajouter un horaire
        </Button>
      </template>
    </PageHeader>
    
    <div v-if="horaires?.length > 0" v-auto-animate="{ duration: 300 }" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <Card
        v-for="horaire in horaires"
        :key="horaire.id"
      >
        <div class="p-5">
          <div class="flex items-start justify-between mb-3">
            <div class="flex-1">
              <div class="flex items-center gap-2 mb-1">
                <h3 class="font-semibold text-gray-900 dark:text-white">
                  {{ typeOptions.find((option) => option.value === horaire.type)?.label || horaire.type }}
                </h3>
                <Badge :variant="horaire.actif ? 'success' : 'default'" size="sm">
                  {{ horaire.actif ? 'Actif' : 'Masqué' }}
                </Badge>
              </div>
              <p class="text-sm text-gray-600 dark:text-gray-400">
                {{ JOURS[horaire.jour_semaine] }} · {{ horaire.heure_fin ? `${horaire.heure} – ${horaire.heure_fin}` : horaire.heure }}
              </p>
              <p v-if="horaire.valide_du || horaire.valide_au" class="text-xs text-gray-500 mt-1">
                Période : {{ horaire.valide_du || 'sans début' }} – {{ horaire.valide_au || 'sans fin' }}
              </p>
              <p v-if="horaire.langue || horaire.lieu" class="text-sm text-gray-500 mt-1">
                {{ [horaire.langue, horaire.lieu].filter(Boolean).join(' · ') }}
              </p>
            </div>
            
            <!-- Toggle actif avec mise à jour optimiste -->
            <div class="flex items-center gap-2">
              <button
                @click="toggleActif(horaire)"
                :class="[
                  'relative inline-flex h-6 w-11 items-center rounded-full transition-colors touch-target',
                  horaire.actif ? 'bg-accent' : 'bg-gray-300 dark:bg-gray-700'
                ]"
                :disabled="horaire.toggling"
              >
                <span
                  :class="[
                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                    horaire.actif ? 'translate-x-6' : 'translate-x-1'
                  ]"
                />
              </button>
            </div>
          </div>
          
          <div class="flex items-center gap-2">
            <Button
              variant="secondary"
              size="sm"
              @click="editHoraire(horaire)"
            >
              Modifier
            </Button>
            
            <Button
              variant="ghost"
              size="sm"
              @click="dupliquerHoraire(horaire)"
            >
              Dupliquer
            </Button>

            <Button
              variant="danger"
              size="sm"
              @click="deleteHoraire(horaire)"
            >
              Supprimer
            </Button>
          </div>
        </div>
      </Card>
    </div>
    
    <EmptyState
      v-else
      title="Aucun horaire"
      description="Ajoutez les horaires de messe de votre paroisse."
    >
      <template #action>
        <Button
          variant="primary"
          @click="ouvrirCreation"
        >
          Ajouter un horaire
        </Button>
      </template>
    </EmptyState>
    
    <!-- Modal formulaire -->
    <Modal v-model:show="showForm" :title="editingHoraire ? 'Modifier l\'horaire' : 'Nouvel horaire'" size="md">
      <form @submit.prevent="submitForm" class="space-y-4">
        <Select
          v-model="form.type"
          label="Type de célébration"
          :options="typeOptions"
          :error="form.errors.type"
          required
        />
        
        <Select
          v-if="editingHoraire"
          v-model.number="form.jour_semaine"
          label="Jour"
          :options="joursOptions"
          :error="form.errors.jour_semaine"
          required
        />

        <fieldset v-else>
          <legend class="mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Jours (un ou plusieurs)</legend>
          <div class="mb-2 flex flex-wrap gap-2">
            <Button type="button" variant="secondary" size="sm" @click="form.jours = [1, 2, 3, 4, 5]">Lundi – Vendredi</Button>
            <Button type="button" variant="secondary" size="sm" @click="form.jours = [1, 2, 3, 4, 5, 6]">Lundi – Samedi</Button>
            <Button type="button" variant="secondary" size="sm" @click="form.jours = [1, 2, 3, 4, 5, 6, 7]">Tous les jours</Button>
            <Button type="button" variant="ghost" size="sm" @click="form.jours = []">Effacer</Button>
          </div>
          <div class="grid grid-cols-2 gap-1 sm:grid-cols-4">
            <label
              v-for="jour in joursOptions"
              :key="jour.value"
              class="flex min-h-11 items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
            >
              <input v-model="form.jours" type="checkbox" :value="jour.value" class="rounded border-cream-300 text-accent focus:ring-accent" />
              {{ jour.label }}
            </label>
          </div>
          <p v-if="form.errors.jours || form.errors.jour_semaine" class="mt-1.5 text-sm text-red-600">
            {{ form.errors.jours || form.errors.jour_semaine }}
          </p>
        </fieldset>

        <Input
          v-model="form.heure"
          type="time"
          label="Heure"
          :error="form.errors.heure"
          required
        />

        <Input
          v-model="form.heure_fin"
          type="time"
          label="Heure de fin (optionnel)"
          :error="form.errors.heure_fin"
        />

        <div class="grid gap-4 sm:grid-cols-2">
          <Input
            v-model="form.valide_du"
            type="date"
            label="Valide à partir du"
            :error="form.errors.valide_du"
          />
          <Input
            v-model="form.valide_au"
            type="date"
            label="Valide jusqu’au"
            :error="form.errors.valide_au"
          />
        </div>
        
        <div>
          <Input
            v-model="form.langue"
            label="Langue (optionnel)"
            list="langues-suggerees"
            :error="form.errors.langue"
            placeholder="Ex: Français, Fongbé"
          />
          <datalist id="langues-suggerees">
            <option v-for="langue in LANGUES" :key="langue" :value="langue" />
          </datalist>
        </div>

        <Input
          v-model="form.lieu"
          label="Lieu (optionnel)"
          :error="form.errors.lieu"
          placeholder="Ex: Église principale"
        />
        
        <Textarea
          v-model="form.note"
          label="Note (optionnel)"
          :rows="2"
          :error="form.errors.note"
          placeholder="Informations complémentaires..."
        />
      </form>
      
      <template #footer>
        <Button variant="secondary" @click="showForm = false">Annuler</Button>
        <Button variant="primary" :loading="form.processing" @click="submitForm">
          {{ editingHoraire ? 'Mettre à jour' : 'Créer' }}
        </Button>
      </template>
    </Modal>
    
    <ConfirmDialog
      v-model:show="confirmDialog.show"
      :title="confirmDialog.title"
      :message="confirmDialog.message"
      variant="danger"
      @confirm="confirmDialog.onConfirm"
      @cancel="confirmDialog.show = false"
    />
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useForm, Head, router } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import Select from '@/Components/UI/Select.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
  horaires: {
    type: Array,
    default: () => [],
  },
  types: {
    type: Object,
    default: () => ({}),
  },
});

const typeOptions = computed(() => Object.entries(props.types).map(([value, label]) => ({ value, label })));

const { success, error } = useToast();
const showForm = ref(false);
const editingHoraire = ref(null);
const confirmDialog = ref({ show: false, title: '', message: '', onConfirm: () => {} });

const LANGUES = ['Français', 'Fongbé', 'Anglais', 'Latin', 'Yoruba', 'Goun'];
const JOURS = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

const joursOptions = JOURS.slice(1).map((label, index) => ({ value: index + 1, label }));

const form = useForm({
  type: 'messe',
  jour_semaine: 7,
  jours: [7],
  heure: '10:00',
  heure_fin: '',
  valide_du: '',
  valide_au: '',
  lieu: '',
  langue: '',
  note: '',
  actif: true,
});

const editHoraire = (horaire) => {
  editingHoraire.value = horaire;
  form.type = horaire.type;
  form.jour_semaine = horaire.jour_semaine;
  form.heure = horaire.heure;
  form.heure_fin = horaire.heure_fin || '';
  form.valide_du = horaire.valide_du || '';
  form.valide_au = horaire.valide_au || '';
  form.lieu = horaire.lieu || '';
  form.langue = horaire.langue || '';
  form.note = horaire.note || '';
  form.actif = horaire.actif;
  showForm.value = true;
};

const ouvrirCreation = () => {
  editingHoraire.value = null;
  form.reset();
  form.clearErrors();
  showForm.value = true;
};

// Prépare une création à partir d'un horaire existant : on choisit les autres jours.
const dupliquerHoraire = (horaire) => {
  editingHoraire.value = null;
  form.clearErrors();
  form.type = horaire.type;
  form.jour_semaine = horaire.jour_semaine;
  form.jours = [];
  form.heure = horaire.heure;
  form.heure_fin = horaire.heure_fin || '';
  form.valide_du = horaire.valide_du || '';
  form.valide_au = horaire.valide_au || '';
  form.lieu = horaire.lieu || '';
  form.langue = horaire.langue || '';
  form.note = horaire.note || '';
  form.actif = horaire.actif;
  showForm.value = true;
};

const submitForm = () => {
  const url = editingHoraire.value
    ? route('admin.horaires.update', editingHoraire.value.id)
    : route('admin.horaires.store');
    
  const method = editingHoraire.value ? 'put' : 'post';
  
  form.transform((data) => {
    const { jours, ...reste } = data;
    return editingHoraire.value ? reste : { ...reste, jours };
  })[method](url, {
    onSuccess: () => {
      showForm.value = false;
      form.reset();
      editingHoraire.value = null;
    },
  });
};

// Toggle actif avec mise à jour optimiste
const toggleActif = (horaire) => {
  const oldValue = horaire.actif;
  horaire.actif = !oldValue; // Mise à jour optimiste
  horaire.toggling = true;
  
  router.put(route('admin.horaires.update', horaire.id), {
    ...horaire,
    actif: horaire.actif,
  }, {
    preserveScroll: true,
    onError: () => {
      // Rollback en cas d'erreur
      horaire.actif = oldValue;
      error('Erreur lors de la mise à jour de l\'horaire');
    },
    onFinish: () => {
      horaire.toggling = false;
    },
  });
};

const deleteHoraire = (horaire) => {
  confirmDialog.value = {
    show: true,
    title: 'Supprimer l\'horaire',
    message: `Supprimer l'horaire du ${JOURS[horaire.jour_semaine]} à ${horaire.heure} ?`,
    onConfirm: () => {
      router.delete(route('admin.horaires.destroy', horaire.id), {
        preserveScroll: true,
        onFinish: () => confirmDialog.value.show = false,
      });
    },
  };
};
</script>
