<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import Button from '@/Components/UI/Button.vue';

defineProps({
  secret: { type: String, required: true },
  qr_url: { type: String, required: true },
});

const form = useForm({ code: '' });

const envoyer = () => form.post(route('support.2fa.confirmer'));
</script>

<template>
  <GuestLayout>
    <Head title="Activer la double authentification" />

    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-700 dark:text-gold-300">Sécurité du support</p>
    <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white">Activer la double authentification</h1>
    <p class="mt-3 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
      Elle est obligatoire pour le support. Scannez ce code avec une application d'authentification (Google Authenticator, Microsoft Authenticator, Aegis…), puis saisissez le code à 6 chiffres qu'elle affiche.
    </p>

    <div class="mt-5 flex justify-center rounded-2xl bg-white p-3">
      <img :src="qr_url" alt="Code QR à scanner avec votre application d'authentification" width="240" height="240" />
    </div>

    <p class="mt-4 text-sm text-gray-700 dark:text-gray-300">Si le scan est impossible, saisissez cette clé dans l'application :</p>
    <p class="mt-1 break-all rounded-xl bg-cream-100 px-3 py-2 font-mono text-sm font-semibold tracking-wider text-gray-900 dark:bg-gray-800 dark:text-white">{{ secret }}</p>

    <form class="mt-6 space-y-4" @submit.prevent="envoyer">
      <div>
        <label for="code" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Code à 6 chiffres</label>
        <input
          id="code"
          v-model="form.code"
          type="text"
          inputmode="numeric"
          autocomplete="one-time-code"
          maxlength="7"
          required
          class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-center font-mono text-xl tracking-[0.4em] dark:border-gray-700 dark:bg-gray-900"
        />
        <p v-if="form.errors.code" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.code }}</p>
      </div>
      <Button type="submit" variant="primary" size="lg" full-width :loading="form.processing">Activer</Button>
    </form>
  </GuestLayout>
</template>
