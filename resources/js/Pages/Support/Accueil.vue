<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';

defineProps({
  deux_facteurs_actif: { type: Boolean, default: false },
});
</script>

<template>
  <Head title="Support" />

  <AdminLayout>
    <PageHeader
      eyebrow="Support"
      title="Espace support"
      description="Outils techniques réservés au support. Chaque action est enregistrée dans le journal d'audit."
    />

    <div class="grid gap-4 sm:grid-cols-2">
      <Card>
        <h2 class="font-display text-xl text-gray-900 dark:text-white">Sécurité du compte</h2>
        <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">Authentification à deux facteurs (code à 6 chiffres).</p>
        <p class="mt-3">
          <Badge :variant="deux_facteurs_actif ? 'success' : 'warning'">{{ deux_facteurs_actif ? 'Activée' : 'À activer' }}</Badge>
        </p>
      </Card>
    </div>
  </AdminLayout>
</template>
