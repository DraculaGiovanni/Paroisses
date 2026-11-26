<script setup>
import { watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/UI/Badge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Textarea from '@/Components/UI/Textarea.vue';

const props = defineProps({
  messages: { type: Object, required: true },
  paroisse_suivie: { type: Object, default: null },
  form_token: { type: String, default: '' },
});

const form = useForm({
  message: '',
  anonyme: false,
  form_token: props.form_token,
});

watch(() => props.form_token, (token) => {
  form.form_token = token;
});

function envoyer() {
  if (!props.paroisse_suivie) return;

  form.post(route('paroisse.message-cure.store', props.paroisse_suivie.slug), {
    preserveScroll: true,
    onSuccess: () => form.reset('message', 'anonyme'),
  });
}
</script>

<template>
  <FideleLayout>
    <Head title="Mes messages au curé" />

    <PageHeader
      eyebrow="Espace fidèle"
      title="Messages au curé"
      description="Écrivez au curé et retrouvez ses réponses ici. Vous serez prévenu sur votre téléphone dès qu’il répond."
    />

    <Card class="mb-8">
      <form v-if="paroisse_suivie" class="space-y-4" @submit.prevent="envoyer">
        <p class="text-sm text-gray-600 dark:text-gray-300">
          Votre message sera lu par le curé de <strong class="text-gray-900 dark:text-white">{{ paroisse_suivie.nom }}</strong>.
        </p>
        <Textarea
          id="nouveau-message"
          v-model="form.message"
          label="Votre message"
          placeholder="Écrivez votre message…"
          :rows="4"
          :maxlength="1000"
          :error="form.errors.message || form.errors.form_token"
        />
        <label class="flex min-h-11 items-center gap-3 text-sm text-gray-700 dark:text-gray-300">
          <input v-model="form.anonyme" type="checkbox" class="h-5 w-5 rounded border-cream-400 text-accent focus:ring-accent" />
          Envoyer anonymement <span class="text-gray-500 dark:text-gray-400">(le curé ne pourra pas vous répondre)</span>
        </label>
        <Button type="submit" variant="primary" :loading="form.processing" :disabled="form.message.trim() === ''">Envoyer au curé</Button>
      </form>
      <p v-else class="text-sm text-gray-700 dark:text-gray-300">
        Choisissez d’abord votre paroisse pour écrire à son curé.
        <Link :href="route('compte.edit')" class="font-semibold text-accent">Choisir ma paroisse</Link>
      </p>
    </Card>

    <h2 class="mb-4 font-display text-2xl text-gray-900 dark:text-white">Ma conversation</h2>
    <p class="-mt-2 mb-4 text-xs text-gray-500 dark:text-gray-400">Les messages anonymes n’apparaissent pas ici.</p>

    <div v-auto-animate="{ duration: 300 }" class="space-y-6">
      <article v-for="message in messages.data" :key="message.id" class="space-y-2">
        <div class="ml-8 rounded-2xl rounded-br-sm bg-accent px-4 py-3 text-white shadow-soft">
          <p class="whitespace-pre-line text-sm leading-relaxed">{{ message.message }}</p>
          <p class="mt-2 text-xs opacity-80">
            {{ message.date }}<template v-if="message.paroisse"> · {{ message.paroisse.nom }}</template>
          </p>
        </div>

        <div
          v-if="message.reponse"
          class="mr-8 rounded-2xl rounded-bl-sm border border-cream-300 bg-white px-4 py-3 shadow-soft dark:border-gray-700 dark:bg-gray-900"
        >
          <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Réponse du curé</p>
          <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-gray-800 dark:text-gray-200">{{ message.reponse }}</p>
          <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ message.repondu_le }}</p>
        </div>
        <div v-else class="mr-8">
          <Badge variant="warning" size="sm">En attente de réponse</Badge>
        </div>
      </article>
    </div>

    <EmptyState
      v-if="messages.data.length === 0"
      title="Aucun message"
      description="Écrivez votre premier message ci-dessus : la réponse du curé apparaîtra ici."
    />

    <div class="mt-6 flex items-center justify-between gap-3">
      <Button v-if="messages.prev_page_url" variant="secondary" :href="messages.prev_page_url">Précédent</Button>
      <span />
      <Button v-if="messages.next_page_url" variant="secondary" :href="messages.next_page_url">Suivant</Button>
    </div>
  </FideleLayout>
</template>
