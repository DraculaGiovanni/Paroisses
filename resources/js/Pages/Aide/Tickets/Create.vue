<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AideLayout from '@/Layouts/AideLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ChampCaptures from '@/Components/Aide/ChampCaptures.vue';

const props = defineProps({
  categories: { type: Object, required: true },
  priorites: { type: Object, required: true },
  depuis: { type: String, default: null },
  captures_max: { type: Number, default: 3 },
  whatsapp_url: { type: String, default: null },
});

const form = useForm({
  categorie: 'question',
  priorite: 'normale',
  sujet: '',
  description: '',
  depuis: props.depuis ?? '',
  captures: [],
});

const optionsCategories = computed(() => Object.entries(props.categories).map(([value, label]) => ({ value, label })));
const optionsPriorites = computed(() => Object.entries(props.priorites).map(([value, label]) => ({ value, label })));

function envoyer() {
  form.post(route('aide.tickets.store'), { forceFormData: true, preserveScroll: true });
}
</script>

<template>
  <AideLayout>
    <Head title="Contacter le support" />

    <PageHeader eyebrow="Aide" title="Contacter le support" description="Nous répondons ici. Vous êtes prévenu à chaque réponse.">
      <template #actions>
        <Button variant="secondary" size="sm" :href="route('aide.tickets.index')">Mes demandes</Button>
      </template>
    </PageHeader>

    <Card>
      <form class="space-y-4" @submit.prevent="envoyer">
        <div class="grid gap-4 sm:grid-cols-2">
          <Select v-model="form.categorie" label="Sujet de votre demande" :options="optionsCategories" :error="form.errors.categorie" required />
          <Select v-model="form.priorite" label="Urgence" :options="optionsPriorites" :error="form.errors.priorite" required />
        </div>
        <Input v-model="form.sujet" label="Titre" :error="form.errors.sujet" required maxlength="150" placeholder="Ex : Je ne vois plus mes rendez-vous" />
        <Textarea v-model="form.description" label="Description" :rows="6" :error="form.errors.description" required placeholder="Décrivez ce que vous faisiez et ce qui s’est passé." />
        <ChampCaptures v-model="form.captures" :max="captures_max" :error="form.errors.captures || form.errors['captures.0']" />

        <p class="rounded-xl bg-cream-100 px-4 py-3 text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-200">
          Sont joints automatiquement pour nous aider : la page d’où vous venez<template v-if="depuis"> ({{ depuis }})</template>, votre rôle, votre navigateur, votre type d’appareil et l’heure.
          <strong class="font-semibold">N’envoyez jamais de mot de passe.</strong>
        </p>

        <div class="flex flex-wrap items-center gap-3">
          <Button type="submit" variant="primary" :loading="form.processing">Envoyer ma demande</Button>
          <Button v-if="whatsapp_url" variant="gold" :href="whatsapp_url" target="_blank" rel="noopener">Écrire sur WhatsApp</Button>
        </div>
      </form>
    </Card>
  </AideLayout>
</template>
