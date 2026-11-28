<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import Button from '@/Components/UI/Button.vue';

const props = defineProps({
  codes: { type: Array, required: true },
});

const copie = ref(false);

async function copier() {
  try {
    await navigator.clipboard.writeText(props.codes.join('\n'));
    copie.value = true;
    setTimeout(() => { copie.value = false; }, 2000);
  } catch {
    copie.value = false;
  }
}
</script>

<template>
  <GuestLayout>
    <Head title="Codes de secours" />

    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Double authentification activée</p>
    <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white">Vos codes de secours</h1>
    <p class="mt-3 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
      <strong>Notez-les maintenant, ils ne seront plus affichés.</strong> Chacun remplace une fois le code de l'application si vous perdez votre téléphone. Gardez-les hors de cet appareil.
    </p>

    <ul class="mt-5 grid grid-cols-2 gap-2">
      <li v-for="code in codes" :key="code" class="rounded-xl bg-cream-100 px-3 py-2 text-center font-mono text-sm font-semibold text-gray-900 dark:bg-gray-800 dark:text-white">{{ code }}</li>
    </ul>

    <div class="mt-5 flex flex-wrap gap-3">
      <Button variant="secondary" @click="copier">{{ copie ? 'Copiés' : 'Copier les codes' }}</Button>
      <Link :href="route('support.accueil')" class="inline-flex min-h-11 items-center rounded-xl bg-accent px-5 text-sm font-semibold text-white hover:bg-accent-hover">J'ai noté mes codes</Link>
    </div>
  </GuestLayout>
</template>
