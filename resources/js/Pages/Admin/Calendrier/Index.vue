<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import LiturgicalCalendar from '@/Components/Liturgy/LiturgicalCalendar.vue';

const props = defineProps({
  calendrier: { type: Object, required: true },
  horaires: { type: Array, default: () => [] },
  peutGererExceptions: { type: Boolean, default: false },
  paroisseSlug: { type: String, default: null },
});

function lecturesUrl(date) {
  return props.paroisseSlug
    ? route('paroisse.lectures', { paroisse: props.paroisseSlug, date })
    : null;
}
</script>

<template>
  <Head title="Calendrier liturgique" />

  <AdminLayout>
    <PageHeader
      eyebrow="Liturgie"
      title="Calendrier liturgique"
      description="Le calendrier tel que le voient les fidèles, avec les exceptions locales de votre paroisse."
    />

    <LiturgicalCalendar
      :calendrier="calendrier"
      :horaires="horaires"
      :base-url="route('admin.calendrier.index')"
      :lectures-url="lecturesUrl"
      :exceptions-url="peutGererExceptions ? route('admin.liturgie.index') : null"
    />
  </AdminLayout>
</template>
