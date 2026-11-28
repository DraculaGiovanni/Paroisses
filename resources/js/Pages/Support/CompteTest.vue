<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Select from '@/Components/UI/Select.vue';
import Badge from '@/Components/UI/Badge.vue';
import ConfirmDialog from '@/Components/UI/ConfirmDialog.vue';

const props = defineProps({
  compte: { type: Object, default: null },
  roles: { type: Object, required: true },
  inactivite_jours: { type: Number, required: true },
  mot_de_passe: { type: String, default: null },
});

const confirmationSuppression = ref(false);
const formulaireRole = useForm({ role: props.compte?.role ?? 'fidele' });
const optionsRoles = computed(() => Object.entries(props.roles).map(([value, label]) => ({ value, label })));

const poster = (nom) => router.post(route(nom), {}, { preserveScroll: true });
const agir = () => router.post(route('support.compte-test.agir'), { role: formulaireRole.role });
const supprimer = () => router.delete(route('support.compte-test.supprimer'), { preserveScroll: true });
const changerRole = () => formulaireRole.patch(route('support.compte-test.role'), { preserveScroll: true });
</script>

<template>
  <Head title="Compte de test" />

  <AdminLayout>
    <PageHeader eyebrow="Assistance" title="Compte de test" description="Un seul compte, rattaché à une paroisse de démonstration, jamais compté dans les statistiques." />

    <Card v-if="!compte">
      <p class="text-sm text-gray-800 dark:text-gray-200">Vous n’avez pas encore de compte de test.</p>
      <Button class="mt-4" variant="primary" @click="poster('support.compte-test.creer')">Créer mon compte de test</Button>
    </Card>

    <div v-else class="space-y-4">
      <Card v-if="mot_de_passe" class="border-l-4 border-amber-500">
        <p class="text-sm font-semibold text-gray-900 dark:text-white">Mot de passe du compte de test (affiché une seule fois)</p>
        <p class="mt-1 select-all break-all font-mono text-sm text-gray-900 dark:text-gray-100">{{ mot_de_passe }}</p>
      </Card>

      <Card>
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p class="font-semibold text-gray-900 dark:text-white">{{ compte.email }}</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">Rôle actuel : {{ compte.role_label }} · dernière activité : {{ compte.derniere_activite ?? 'jamais' }}</p>
          </div>
          <Badge :variant="compte.expire ? 'warning' : 'success'" size="sm">{{ compte.expire ? `Inactif depuis plus de ${inactivite_jours} jours` : 'Actif' }}</Badge>
        </div>

        <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="changerRole">
          <div class="min-w-56">
            <Select v-model="formulaireRole.role" label="Rôle à tester" :options="optionsRoles" :error="formulaireRole.errors.role" />
          </div>
          <Button type="submit" variant="secondary" :loading="formulaireRole.processing">Changer de rôle</Button>
        </form>

        <div class="mt-4 flex flex-wrap gap-3">
          <Button v-if="compte.expire" variant="gold" @click="poster('support.compte-test.reactiver')">Réactiver</Button>
          <Button v-else variant="primary" @click="agir">Agir en tant que : {{ roles[formulaireRole.role] }}</Button>
          <Button variant="secondary" @click="poster('support.compte-test.mot-de-passe')">Nouveau mot de passe</Button>
          <Button variant="danger" @click="confirmationSuppression = true">Supprimer</Button>
        </div>
      </Card>
    </div>
    <ConfirmDialog
      :show="confirmationSuppression"
      title="Supprimer le compte de test ?"
      message="Il pourra être recréé à tout moment."
      variant="danger"
      confirm-text="Supprimer"
      @confirm="confirmationSuppression = false; supprimer()"
      @cancel="confirmationSuppression = false"
    />
  </AdminLayout>
</template>
