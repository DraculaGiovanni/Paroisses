<script setup>
import { Head, Link } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Button from '@/Components/UI/Button.vue';
import LiturgicalCalendar from '@/Components/Liturgy/LiturgicalCalendar.vue';

const props = defineProps({
  paroisse_suivie: { type: Object, default: null },
  calendrier: { type: Object, required: true },
  horaires: { type: Array, default: () => [] },
});

const lecturesUrl = props.paroisse_suivie
  ? (date) => route('paroisse.lectures', { paroisse: props.paroisse_suivie.slug, date })
  : null;
</script>

<template>
  <FideleLayout pleine-largeur>
    <Head title="Calendrier liturgique" />

    <PageHeader
      eyebrow="Espace fidèle"
      title="Calendrier liturgique"
      :description="paroisse_suivie
        ? `Les célébrations, les couleurs liturgiques et les horaires de ${paroisse_suivie.nom}.`
        : 'Les célébrations et les couleurs liturgiques de l’année.'"
    />

    <p v-if="!paroisse_suivie" class="mb-6 rounded-2xl border border-cream-300 bg-white p-4 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
      Choisissez votre paroisse pour voir aussi ses horaires de messe dans le calendrier.
      <Link :href="route('compte.edit')" class="font-semibold text-accent">Choisir ma paroisse</Link>
    </p>

    <LiturgicalCalendar
      :calendrier="calendrier"
      :horaires="horaires"
      :base-url="route('compte.calendrier')"
      :lectures-url="lecturesUrl"
    />

    <div v-if="paroisse_suivie" class="mt-8">
      <Button variant="secondary" :href="route('compte.edit')">← Retour au tableau de bord</Button>
    </div>
  </FideleLayout>
</template>
