<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';

const props = defineProps({
  messages: { type: Object, required: true },
  statuts: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({ statut: '' }) },
});

const statutFiltre = ref(props.filters.statut || '');

function appliquerFiltres() {
  router.get(route('admin.messages-cure.index'), { statut: statutFiltre.value }, {
    preserveState: true,
    preserveScroll: true,
  });
}

const brouillons = reactive({});
const envoi = reactive({});

function repondre(message) {
  const texte = (brouillons[message.id] || '').trim();
  if (!texte) {
    return;
  }
  envoi[message.id] = true;
  router.patch(route('admin.messages-cure.repondre', message.id), { reponse: texte }, {
    preserveScroll: true,
    onSuccess: () => {
      brouillons[message.id] = '';
    },
    onFinish: () => {
      envoi[message.id] = false;
    },
  });
}

function variant(statut) {
  return { nouveau: 'warning', lu: 'info', traite: 'success' }[statut] || 'default';
}
</script>

<template>
  <div>
    <Head title="Messages au curé" />

    <AdminLayout>
      <PageHeader
        eyebrow="Rendez-vous"
        title="Messages au curé"
        description="Les messages écrits par les fidèles connectés. Les envois anonymes restent anonymes."
      />

      <Card>
        <div class="flex flex-wrap items-end gap-3">
          <label class="min-w-48 flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">
            Statut
            <select v-model="statutFiltre" class="mt-2 min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900">
              <option value="">Tous</option>
              <option v-for="(label, value) in statuts" :key="value" :value="value">{{ label }}</option>
            </select>
          </label>
          <Button variant="primary" @click="appliquerFiltres">Filtrer</Button>
        </div>
      </Card>

      <div class="mt-5 space-y-4">
        <Card v-for="message in messages.data" :key="message.id">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">{{ message.auteur }}</p>
              <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-800 dark:text-gray-200">{{ message.message }}</p>
              <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ message.date }}</p>
            </div>
            <Badge :variant="variant(message.statut)" size="sm">{{ statuts[message.statut] || message.statut }}</Badge>
          </div>
          <div v-if="message.reponse" class="mt-4 rounded-xl bg-cream-100 p-3 text-sm dark:bg-gray-800">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Votre réponse · {{ message.repondu_le }}</p>
            <p class="mt-1 whitespace-pre-line text-gray-800 dark:text-gray-200">{{ message.reponse }}</p>
          </div>
          <form v-else-if="message.peut_repondre" class="mt-4 space-y-2" @submit.prevent="repondre(message)">
            <label class="sr-only" :for="`reponse-${message.id}`">Votre réponse</label>
            <textarea
              :id="`reponse-${message.id}`"
              v-model="brouillons[message.id]"
              rows="3"
              maxlength="1000"
              placeholder="Répondre au fidèle…"
              class="w-full rounded-xl border-cream-300 bg-white text-sm dark:border-gray-700 dark:bg-gray-900"
            />
            <Button type="submit" variant="primary" size="sm" :disabled="envoi[message.id]">Envoyer la réponse</Button>
          </form>
          <p v-else class="mt-4 text-xs text-gray-500 dark:text-gray-400">Message anonyme : pas de réponse possible.</p>
          <div class="mt-4 flex flex-wrap gap-2">
            <Button
              v-if="message.statut === 'nouveau'"
              variant="secondary"
              size="sm"
              @click="router.patch(route('admin.messages-cure.marquer-lu', message.id), {}, { preserveScroll: true })"
            >
              Marquer comme lu
            </Button>
            <Button
              variant="danger"
              size="sm"
              @click="router.delete(route('admin.messages-cure.destroy', message.id), { preserveScroll: true })"
            >
              Supprimer
            </Button>
          </div>
        </Card>

        <EmptyState v-if="messages.data.length === 0" title="Aucun message" description="Les messages des fidèles apparaîtront ici." />
      </div>

      <div class="mt-6 flex items-center justify-between gap-3">
        <Button v-if="messages.prev_page_url" variant="secondary" :href="messages.prev_page_url">Précédent</Button>
        <span></span>
        <Button v-if="messages.next_page_url" variant="secondary" :href="messages.next_page_url">Suivant</Button>
      </div>
    </AdminLayout>
  </div>
</template>
