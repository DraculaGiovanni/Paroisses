<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Modal from '@/Components/UI/Modal.vue';

defineProps({
  supports: { type: Array, default: () => [] },
});

const creationOuverte = ref(false);
const formulaire = useForm({ name: '', email: '', password: '' });

function creer() {
  formulaire.post(route('super.supports.store'), {
    preserveScroll: true,
    onSuccess: () => {
      creationOuverte.value = false;
      formulaire.reset();
    },
    onFinish: () => formulaire.reset('password'),
  });
}

const cible = ref(null);
const basculeOuverte = ref(false);
const confirmation = useForm({});

function demanderBascule(support) {
  cible.value = support;
  basculeOuverte.value = true;
}

function basculer() {
  confirmation.patch(route('super.supports.basculer', cible.value.id), {
    preserveScroll: true,
    onSuccess: () => {
      basculeOuverte.value = false;
    },
  });
}
</script>

<template>
  <Head title="Comptes support" />

  <AdminLayout>
    <PageHeader
      eyebrow="Plateforme"
      title="Comptes support"
      description="Le support a accès technique à toute la plateforme. Chaque création ou désactivation est inscrite au journal d'audit. La 2FA d'un support ne se réinitialise que par la base de données."
    >
      <template #actions>
        <Button variant="primary" @click="creationOuverte = true">Créer un support</Button>
      </template>
    </PageHeader>

    <div class="space-y-4">
      <Card v-for="support in supports" :key="support.id">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="font-semibold text-gray-900 dark:text-white">{{ support.name }}</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ support.email }}</p>
            <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">
              {{ support.actif ? 'Actif' : 'Désactivé' }}
              · {{ support.totp_confirme_le ? '2FA activée' : '2FA non activée' }}
              <template v-if="support.must_change_password"> · mot de passe provisoire</template>
            </p>
          </div>
          <Button :variant="support.actif ? 'danger' : 'secondary'" @click="demanderBascule(support)">
            {{ support.actif ? 'Désactiver' : 'Réactiver' }}
          </Button>
        </div>
      </Card>
      <p
        v-if="!supports.length"
        class="rounded-xl border border-dashed border-cream-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300"
      >
        Aucun compte support pour le moment.
      </p>
    </div>

    <Modal v-model:show="creationOuverte" title="Créer un compte support" size="lg">
      <form id="formulaire-support" class="space-y-3" autocomplete="off" @submit.prevent="creer">
        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" for="support-nom">Nom</label>
        <input id="support-nom" v-model="formulaire.name" type="text" maxlength="100" required class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900" />
        <p v-if="formulaire.errors.name" class="text-sm text-red-600">{{ formulaire.errors.name }}</p>

        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" for="support-email">Email</label>
        <input id="support-email" v-model="formulaire.email" type="email" required class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900" />
        <p v-if="formulaire.errors.email" class="text-sm text-red-600">{{ formulaire.errors.email }}</p>

        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-200" for="support-mdp">Mot de passe provisoire (12 caractères minimum)</label>
        <input id="support-mdp" v-model="formulaire.password" type="password" minlength="12" required autocomplete="new-password" class="w-full rounded-xl border-cream-300 dark:border-gray-700 dark:bg-gray-900" />
        <p v-if="formulaire.errors.password" class="text-sm text-red-600">{{ formulaire.errors.password }}</p>

      </form>
      <template #footer>
        <Button variant="secondary" @click="creationOuverte = false">Annuler</Button>
        <Button type="submit" form="formulaire-support" variant="primary" :loading="formulaire.processing">Créer</Button>
      </template>
    </Modal>

    <Modal v-model:show="basculeOuverte" :title="cible?.actif ? 'Désactiver ce support ?' : 'Réactiver ce support ?'">
      <form id="formulaire-bascule" class="space-y-3" @submit.prevent="basculer">
        <p class="text-sm text-gray-700 dark:text-gray-300">{{ cible?.name }} ({{ cible?.email }})</p>
      </form>
      <template #footer>
        <Button variant="secondary" @click="basculeOuverte = false">Annuler</Button>
        <Button type="submit" form="formulaire-bascule" variant="primary" :loading="confirmation.processing">Confirmer</Button>
      </template>
    </Modal>
  </AdminLayout>
</template>
