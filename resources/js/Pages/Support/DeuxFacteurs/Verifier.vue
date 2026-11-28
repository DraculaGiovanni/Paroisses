<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import Button from '@/Components/UI/Button.vue';

const props = defineProps({
  retour: { type: String, default: null },
  verrouille_jusqua: { type: String, default: null },
});

const secours = ref(false);
const form = useForm({ code: '', secours: false, retour: props.retour });

function envoyer() {
  form.secours = secours.value;
  form.post(route('support.2fa.valider'), { onFinish: () => form.reset('code') });
}
</script>

<template>
  <GuestLayout>
    <Head title="Vérification en deux étapes" />

    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Sécurité du support</p>
    <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white">Vérification en deux étapes</h1>
    <p class="mt-3 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
      {{ secours ? 'Saisissez l’un de vos codes de secours. Chaque code ne sert qu’une fois.' : 'Saisissez le code à 6 chiffres de votre application d’authentification.' }}
    </p>

    <p v-if="verrouille_jusqua" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 dark:bg-red-950/30 dark:text-red-200" role="alert">
      Trop d'essais : compte verrouillé jusqu'à {{ verrouille_jusqua }}.
    </p>

    <form class="mt-6 space-y-4" @submit.prevent="envoyer">
      <div>
        <label for="code" class="block text-sm font-medium text-gray-800 dark:text-gray-200">{{ secours ? 'Code de secours' : 'Code à 6 chiffres' }}</label>
        <input
          id="code"
          v-model="form.code"
          type="text"
          :inputmode="secours ? 'text' : 'numeric'"
          autocomplete="one-time-code"
          :maxlength="secours ? 20 : 7"
          required
          autofocus
          class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-center font-mono text-xl tracking-[0.3em] dark:border-gray-700 dark:bg-gray-900"
        />
        <p v-if="form.errors.code" class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert">{{ form.errors.code }}</p>
      </div>
      <Button type="submit" variant="primary" size="lg" full-width :loading="form.processing" :disabled="form.processing || !!verrouille_jusqua">Vérifier</Button>
    </form>

    <button type="button" class="mt-4 min-h-11 text-sm font-semibold text-accent hover:underline" @click="secours = !secours; form.reset('code'); form.clearErrors()">
      {{ secours ? 'Utiliser mon application d’authentification' : 'Utiliser un code de secours' }}
    </button>
  </GuestLayout>
</template>
