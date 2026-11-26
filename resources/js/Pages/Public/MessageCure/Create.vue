<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { accentVars } from '@/Composables/accent';

const props = defineProps({
  paroisse: { type: Object, required: true },
  form_token: { type: String, required: true },
  cure_whatsapp_url: { type: String, default: null },
});

const stylesAccent = computed(() => accentVars(props.paroisse.couleur_principale));

const form = useForm({
  message: '',
  anonyme: false,
  reference_colis: '',
  form_token: props.form_token,
});

function soumettre() {
  form.post(route('paroisse.message-cure.store', props.paroisse.slug), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('message');
      form.form_token = props.form_token;
    },
  });
}
</script>

<template>
  <div class="min-h-screen bg-cream-50 px-4 py-6 dark:bg-gray-950 sm:px-6" :style="stylesAccent">
    <Head title="Écrire au curé" />

    <div class="mx-auto max-w-2xl">
      <header class="flex items-center justify-between gap-3">
        <Link :href="route('paroisse.rendezvous.index', paroisse.slug)" class="text-sm font-semibold text-accent hover:underline">
          ← Retour aux rendez-vous
        </Link>
        <div class="flex items-center gap-3">
          <a
            v-if="cure_whatsapp_url"
            :href="cure_whatsapp_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-11 items-center rounded-xl bg-accent px-3 text-xs font-semibold text-white"
          >
            WhatsApp du curé
          </a>
          <ThemeToggle />
        </div>
      </header>

      <p class="mt-6 text-xs font-semibold uppercase tracking-[0.2em] text-gold-700 dark:text-gold-300">Message au curé</p>
      <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">Écrire au curé</h1>
      <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-400">
        Votre message est transmis directement au curé de {{ paroisse.nom }}. Un compte est nécessaire pour écrire.
      </p>

      <p class="mt-3 text-sm">
        <Link :href="route('compte.messages')" class="font-semibold text-accent hover:underline">
          Voir mes messages et les réponses du curé
        </Link>
      </p>

      <Card class="mt-8">
        <form class="space-y-5" @submit.prevent="soumettre">
          <div class="hidden" aria-hidden="true">
            <label for="reference_message_cure">Ne pas remplir ce champ</label>
            <input id="reference_message_cure" v-model="form.reference_colis" type="text" tabindex="-1" autocomplete="off" />
          </div>
          <input type="hidden" name="form_token" :value="form.form_token" />

          <Textarea
            v-model="form.message"
            label="Votre message"
            :rows="6"
            :error="form.errors.message"
            placeholder="Écrivez votre message en quelques lignes..."
            required
          />

          <label class="flex min-h-11 items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
            <input v-model="form.anonyme" type="checkbox" class="mt-1 h-5 w-5 rounded border-cream-300 text-accent" />
            <span>
              Envoyer anonymement
              <span class="block text-xs text-gray-500 dark:text-gray-400">Le curé ne verra pas votre identité.</span>
            </span>
          </label>

          <p v-if="form.errors.form_token || form.errors.rate_limit" class="text-sm text-red-700">
            {{ form.errors.form_token || form.errors.rate_limit }}
          </p>

          <Button variant="primary" type="submit" full-width :loading="form.processing">Envoyer le message</Button>
        </form>
      </Card>
    </div>
  </div>
</template>
