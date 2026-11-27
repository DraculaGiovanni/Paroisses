<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Modal from '@/Components/UI/Modal.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import Select from '@/Components/UI/Select.vue';
import AgendaCalendar from '@/Components/Agenda/AgendaCalendar.vue';
import { useRappels } from '@/Composables/useRappels';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
  vue: { type: String, default: 'mois' },
  date: { type: String, required: true },
  aujourdhui: { type: String, required: true },
  debut: { type: String, required: true },
  fin: { type: String, required: true },
  evenements: { type: Array, default: () => [] },
  options: { type: Object, required: true },
});

const page = usePage();
const Layout = computed(() => (page.props.auth.user.role === 'fidele' ? FideleLayout : AdminLayout));
const { sonsPrets, sonsSouhaites, activerSons } = useRappels();

const lienReglagesSons = computed(() => {
  const role = page.props.auth.user.role;

  if (role === 'fidele') {
    return route('compte.profil');
  }

  return role === 'super_admin' ? route('super.profile.edit') : route('admin.profile.edit');
});

const NOMS_COULEURS = {
  '#7c3aed': 'Violet', '#2563eb': 'Bleu', '#0f766e': 'Vert', '#b45309': 'Ocre', '#be123c': 'Rouge', '#475569': 'Gris',
};
const optionsRecurrence = computed(() => Object.entries(props.options.recurrences).map(([value, label]) => ({ value, label })));
const optionsRappel = computed(() => props.options.rappels.map((value) => ({
  value,
  label: value === 0 ? 'Aucun rappel' : `${value} minutes avant`,
})));

function aller({ date, vue }) {
  router.get(route('agenda.index'), { date, vue }, {
    preserveState: true,
    preserveScroll: true,
    only: ['vue', 'date', 'debut', 'fin', 'evenements', 'aujourdhui'],
    replace: true,
  });
}

// --- Formulaire de tâche ---
const formulaireOuvert = ref(false);
const tacheEnEdition = ref(null);
const form = useForm({
  titre: '', description: '', date: props.date, heure: '09:00', duree_minutes: '', couleur: props.options.couleurs[0],
  recurrence: 'aucune', rappel_minutes: 15,
});

function ouvrirCreation(date = props.date) {
  tacheEnEdition.value = null;
  form.reset();
  form.clearErrors();
  form.date = date;
  formulaireOuvert.value = true;
}

function ouvrirEdition(evenement) {
  tacheEnEdition.value = evenement;
  form.clearErrors();
  Object.assign(form, {
    titre: evenement.titre,
    description: evenement.description ?? '',
    date: evenement.date_origine,
    heure: evenement.debut,
    duree_minutes: evenement.duree_minutes ?? '',
    couleur: evenement.couleur,
    recurrence: evenement.recurrence,
    rappel_minutes: evenement.rappel_minutes,
  });
  detail.value = null;
  formulaireOuvert.value = true;
}

function enregistrer() {
  form.transform((donnees) => ({
    ...donnees,
    duree_minutes: donnees.duree_minutes === '' ? null : Number(donnees.duree_minutes),
    rappel_minutes: Number(donnees.rappel_minutes),
  }));

  const options = { preserveScroll: true, onSuccess: () => { formulaireOuvert.value = false; } };

  if (tacheEnEdition.value) {
    form.put(route('agenda.taches.update', tacheEnEdition.value.id), options);
  } else {
    form.post(route('agenda.taches.store'), options);
  }
}

// --- Détail d'un événement ---
const detail = ref(null);

function basculer(evenement) {
  router.patch(route('agenda.taches.basculer', evenement.id), { date: evenement.date }, {
    preserveScroll: true,
    onSuccess: () => { detail.value = null; },
  });
}

const confirmation = ref({ show: false, evenement: null });

function supprimer(evenement) {
  confirmation.value = { show: true, evenement };
}

function confirmerSuppression() {
  const evenement = confirmation.value.evenement;
  confirmation.value.show = false;

  router.delete(route('agenda.taches.destroy', evenement.id), {
    preserveScroll: true,
    onSuccess: () => { detail.value = null; },
  });
}

const libelleDate = (date) => new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long' })
  .format(new Date(`${date}T12:00:00Z`));
const modalDetailVisible = computed({ get: () => detail.value !== null, set: (v) => { if (!v) detail.value = null; } });
</script>

<template>
  <component :is="Layout" v-bind="page.props.auth.user.role === 'fidele' ? { pleineLargeur: true } : {}">
    <Head title="Mon agenda" />

    <PageHeader eyebrow="Personnel" title="Mon agenda" description="Vos rendez-vous et vos tâches privées, avec rappels. Vos tâches ne sont visibles que par vous.">
      <template #actions>
        <Button @click="ouvrirCreation()">Nouvelle tâche</Button>
      </template>
    </PageHeader>

    <p class="mb-4 text-sm text-gray-700 dark:text-gray-300">
      Les alarmes se règlent dans
      <Link :href="lienReglagesSons" class="font-semibold text-accent underline">Sons et rappels</Link>.
    </p>

    <AgendaCalendar
      :vue="vue"
      :date="date"
      :aujourdhui="aujourdhui"
      :debut="debut"
      :fin="fin"
      :evenements="evenements"
      @aller="aller"
      @ouvrir="detail = $event"
      @creer="ouvrirCreation"
    />

    <!-- Détail -->
    <Modal v-model:show="modalDetailVisible" :title="detail?.titre" size="sm">
      <div v-if="detail" class="space-y-3 text-sm text-gray-900 dark:text-gray-100">
        <p class="capitalize">{{ libelleDate(detail.date) }} · {{ detail.debut }}<template v-if="detail.fin"> – {{ detail.fin }}</template></p>
        <p v-if="detail.type === 'rendez_vous'">Statut : <strong>{{ detail.statut_label }}</strong></p>
        <p v-else-if="detail.recurrence !== 'aucune'">Récurrence : {{ options.recurrences[detail.recurrence].toLowerCase() }}</p>
        <p v-if="detail.type === 'tache'">Rappel : {{ detail.rappel_minutes === 0 ? 'aucun avant l’heure' : `${detail.rappel_minutes} minutes avant` }}, alarme à l’heure.</p>
        <p v-if="detail.description" class="whitespace-pre-line">{{ detail.description }}</p>
        <p v-if="detail.type === 'tache'" class="font-medium">{{ detail.fait ? 'Terminée' : 'À faire' }}</p>
      </div>
      <template #footer>
        <template v-if="detail?.type === 'tache'">
          <Button variant="danger" size="sm" @click="supprimer(detail)">Supprimer</Button>
          <Button variant="secondary" size="sm" @click="ouvrirEdition(detail)">Modifier</Button>
          <Button size="sm" @click="basculer(detail)">{{ detail.fait ? 'Remettre à faire' : 'Terminer' }}</Button>
        </template>
        <Link v-else-if="detail?.lien" :href="detail.lien" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white">Voir le rendez-vous</Link>
      </template>
    </Modal>

    <!-- Formulaire -->
    <Modal v-model:show="formulaireOuvert" :title="tacheEnEdition ? 'Modifier la tâche' : 'Nouvelle tâche'">
      <form id="formulaire-tache" class="space-y-4" @submit.prevent="enregistrer">
        <Input id="tache-titre" v-model="form.titre" label="Titre" required :error="form.errors.titre" />
        <Textarea id="tache-description" v-model="form.description" label="Description (facultatif)" :rows="3" :error="form.errors.description" />
        <div class="grid grid-cols-2 gap-3">
          <Input id="tache-date" v-model="form.date" type="date" label="Date" required :error="form.errors.date" />
          <Input id="tache-heure" v-model="form.heure" type="time" label="Heure" required :error="form.errors.heure" />
        </div>
        <Input id="tache-duree" v-model="form.duree_minutes" type="number" min="1" label="Durée en minutes (facultatif)" :error="form.errors.duree_minutes" />
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <Select id="tache-recurrence" v-model="form.recurrence" label="Récurrence" :options="optionsRecurrence" :error="form.errors.recurrence" />
          <Select id="tache-rappel" v-model="form.rappel_minutes" label="Rappel" :options="optionsRappel" :error="form.errors.rappel_minutes" />
          <div v-if="!sonsPrets" class="rounded-xl bg-cream-100 p-3 text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">
            <p>Pour entendre l’alarme à l’heure de la tâche, activez les sons sur cet appareil. Page fermée, seule une notification vous prévient.</p>
            <Button type="button" variant="secondary" size="sm" class="mt-2" @click="activerSons">
              {{ sonsSouhaites ? 'Réactiver les sons' : 'Activer les sons' }}
            </Button>
          </div>
          <p v-else class="text-sm text-green-800 dark:text-green-300" role="status">Sons activés : l’alarme sonnera à l’heure de la tâche.</p>
        </div>
        <fieldset>
          <legend class="mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">Couleur</legend>
          <div class="flex flex-wrap gap-2">
            <label v-for="couleur in options.couleurs" :key="couleur" class="cursor-pointer">
              <input v-model="form.couleur" type="radio" name="couleur" :value="couleur" class="peer sr-only" />
              <span
                class="flex h-11 items-center gap-2 rounded-xl border-2 border-transparent px-3 text-sm text-white peer-checked:border-gray-900 peer-focus-visible:ring-2 peer-focus-visible:ring-accent peer-focus-visible:ring-offset-2 dark:peer-checked:border-white"
                :style="{ backgroundColor: couleur }"
              >
                <span v-if="form.couleur === couleur" aria-hidden="true">✓</span>{{ NOMS_COULEURS[couleur] }}
              </span>
            </label>
          </div>
          <p v-if="form.errors.couleur" class="mt-1.5 text-sm text-red-600">{{ form.errors.couleur }}</p>
        </fieldset>
      </form>
      <template #footer>
        <Button variant="secondary" @click="formulaireOuvert = false">Annuler</Button>
        <Button type="submit" form="formulaire-tache" :loading="form.processing">Enregistrer</Button>
      </template>
    </Modal>

    <ConfirmDialog
      v-model:show="confirmation.show"
      title="Supprimer cette tâche ?"
      :message="confirmation.evenement?.recurrence && confirmation.evenement.recurrence !== 'aucune'
        ? 'Toutes les occurrences de cette tâche récurrente et leurs rappels seront supprimées.'
        : 'Cette tâche et ses rappels seront supprimés.'"
      variant="danger"
      @confirm="confirmerSuppression"
      @cancel="confirmation.show = false"
    />
  </component>
</template>
