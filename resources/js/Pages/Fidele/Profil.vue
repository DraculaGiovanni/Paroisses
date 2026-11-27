<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import FideleLayout from '@/Layouts/FideleLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Button from '@/Components/UI/Button.vue';
import PreferencesRappels from '@/Components/Agenda/PreferencesRappels.vue';
import UpdateProfileInformationForm from '@/Pages/Profile/Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';
import DeleteUserForm from '@/Pages/Profile/Partials/DeleteUserForm.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const paroisse = computed(() => page.props.paroisse_suivie);
const initiale = computed(() => (user.value.name || '?').charAt(0).toUpperCase());

function seDeconnecter() {
  router.post(route('logout'));
}
</script>

<template>
  <FideleLayout>
    <Head title="Mon profil" />

    <PageHeader eyebrow="Espace fidèle" title="Mon profil" description="Vos informations, votre mot de passe et votre paroisse." />

    <div class="space-y-6">
      <section class="flex flex-wrap items-center gap-5 rounded-3xl bg-accent px-5 py-7 text-white sm:px-8">
        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white/15 font-display text-2xl">{{ initiale }}</span>
        <div class="min-w-0">
          <h2 class="truncate font-display text-3xl">{{ user.name }}</h2>
          <p class="break-all text-sm text-white/90">{{ user.email }}</p>
          <p v-if="paroisse" class="mt-1 text-xs text-white/80">Paroisse suivie : {{ paroisse.nom }}</p>
        </div>
      </section>

      <Card padding="none" class="accent-border border-t-2">
        <div class="p-5 sm:p-7"><PreferencesRappels /></div>
      </Card>

      <div class="grid gap-6 lg:grid-cols-2">
        <Card padding="none" class="accent-border border-t-2">
          <div class="p-5 sm:p-7"><UpdateProfileInformationForm :must-verify-email="false" /></div>
        </Card>
        <div class="space-y-6">
          <Card padding="none" class="accent-border border-t-2">
            <div class="p-5 sm:p-7"><UpdatePasswordForm /></div>
          </Card>
          <Card padding="none" class="border-t-2 border-red-600">
            <div class="p-5 sm:p-7"><DeleteUserForm /></div>
          </Card>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <Link :href="route('paroisses.choisir')" class="text-sm font-semibold text-accent hover:underline">Découvrir d’autres paroisses</Link>
        <Button variant="ghost" @click="seDeconnecter">Se déconnecter</Button>
      </div>
    </div>
  </FideleLayout>
</template>
