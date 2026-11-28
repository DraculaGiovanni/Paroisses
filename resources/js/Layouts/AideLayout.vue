<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FideleLayout from '@/Layouts/FideleLayout.vue';

/**
 * Les pages d'aide servent tous les rôles : le fidèle garde son espace,
 * l'équipe et le super admin gardent le leur.
 */
const page = usePage();
const layout = computed(() => (page.props.auth?.user?.role === 'fidele' ? FideleLayout : AdminLayout));
</script>

<template>
  <component :is="layout">
    <slot />
  </component>
</template>
