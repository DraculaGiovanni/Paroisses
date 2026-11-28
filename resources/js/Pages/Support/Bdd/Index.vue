<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Input from '@/Components/UI/Input.vue';

defineProps({
  tables: { type: Array, required: true },
  deblocage_minutes: { type: Number, required: true },
});

const ouverte = ref(null);
const form = useForm({ motif: '' });

function debloquer(nom) {
  form.post(route('support.bdd.debloquer', nom), { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
  <Head title="Base de données" />

  <AdminLayout>
    <PageHeader eyebrow="Assistance" title="Base de données" description="Consultation encadrée : pas de SQL libre, valeurs sensibles masquées, tout est journalisé." />

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <Card v-for="table in tables" :key="table.nom" padding="sm">
        <div class="flex items-start justify-between gap-2">
          <p class="min-w-0 truncate font-semibold text-gray-900 dark:text-white">{{ table.nom }}</p>
          <Badge v-if="table.etat === 'cachee'" :variant="table.debloquee ? 'warning' : 'danger'" size="sm">{{ table.debloquee ? 'Débloquée' : 'Financière : cachée' }}</Badge>
          <Badge v-else-if="table.modifiable" variant="info" size="sm">Modifiable</Badge>
          <Badge v-else variant="secondary" size="sm">Lecture seule</Badge>
        </div>

        <div class="mt-3">
          <Link v-if="table.etat !== 'cachee' || table.debloquee" :href="route('support.bdd.table', table.nom)" class="text-sm font-semibold text-accent underline">Ouvrir</Link>
          <template v-else>
            <Button v-if="ouverte !== table.nom" variant="secondary" size="sm" @click="ouverte = table.nom">Débloquer {{ deblocage_minutes }} minutes</Button>
            <form v-else class="space-y-2" @submit.prevent="debloquer(table.nom)">
              <Input v-model="form.motif" label="Motif (10 caractères au moins)" :error="form.errors.motif" required />
              <div class="flex gap-2">
                <Button type="submit" variant="primary" size="sm" :loading="form.processing">Débloquer</Button>
                <Button type="button" variant="ghost" size="sm" @click="ouverte = null">Annuler</Button>
              </div>
            </form>
          </template>
        </div>
      </Card>
    </div>
  </AdminLayout>
</template>
