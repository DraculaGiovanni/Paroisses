<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import Card from '@/Components/UI/Card.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { accentVars } from '@/Composables/accent';

const props = defineProps({
  paroisse: { type: Object, required: true },
  types: { type: Object, default: () => ({}) },
  type_choisi: { type: String, default: null },
  date_min: { type: String, required: true },
  form_token: { type: String, required: true },
  merci: { type: Boolean, default: false },
});

const stylesAccent = computed(() => accentVars(props.paroisse.couleur_principale));

const form = useForm({
  type: props.type_choisi ?? '',
  nom_demandeur: '',
  telephone: '',
  nom_concerne: '',
  date_souhaitee: '',
  message: '',
  reference_colis: '',
  form_token: props.form_token,
});

function envoyer() {
  form.post(route('paroisse.sacrements.store', props.paroisse.slug), {
    preserveScroll: true,
    onSuccess: () => form.reset('type', 'nom_demandeur', 'telephone', 'nom_concerne', 'date_souhaitee', 'message'),
  });
}
</script>

<template>
  <div class="min-h-screen bg-cream-50 px-4 py-6 dark:bg-gray-950 sm:px-6" :style="stylesAccent">
    <Head :title="`Demander un sacrement — ${paroisse.nom}`" />

    <div class="mx-auto max-w-2xl">
      <header class="flex items-center justify-between gap-3">
        <Link :href="route('paroisse.show', paroisse.slug)" class="text-sm font-semibold text-accent hover:underline">← Retour à la paroisse</Link>
        <ThemeToggle />
      </header>

      <div class="mt-6">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-700 dark:text-gold-300">Vie sacramentelle</p>
        <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">Demander un sacrement</h1>
        <p class="mt-3 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
          Baptême, première communion, confirmation, mariage… Laissez vos coordonnées : l'équipe de {{ paroisse.nom }}
          vous appellera pour préparer la célébration avec vous.
        </p>
      </div>

      <div v-if="merci" class="mt-6 rounded-2xl border border-green-300 bg-green-50 px-5 py-4 text-green-900 dark:border-green-800 dark:bg-green-900/20 dark:text-green-100" role="status">
        <p class="font-semibold">Votre demande a bien été envoyée.</p>
        <p class="mt-1 text-sm">La paroisse vous contactera au numéro indiqué.</p>
      </div>

      <Card class="mt-6">
        <form class="space-y-4" @submit.prevent="envoyer">
          <div>
            <label for="type" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Sacrement demandé <span class="text-red-500">*</span></label>
            <select id="type" v-model="form.type" required class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900">
              <option value="" disabled>Choisissez</option>
              <option v-for="(libelle, cle) in types" :key="cle" :value="cle">{{ libelle }}</option>
            </select>
            <p v-if="form.errors.type" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.type }}</p>
          </div>

          <div>
            <label for="nom_concerne" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Nom de la personne concernée (facultatif)</label>
            <input id="nom_concerne" v-model="form.nom_concerne" type="text" maxlength="100" placeholder="Ex : l'enfant à baptiser, les futurs époux…" class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900" />
            <p v-if="form.errors.nom_concerne" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.nom_concerne }}</p>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="nom_demandeur" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Votre nom <span class="text-red-500">*</span></label>
              <input id="nom_demandeur" v-model="form.nom_demandeur" type="text" maxlength="100" required autocomplete="name" class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900" />
              <p v-if="form.errors.nom_demandeur" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.nom_demandeur }}</p>
            </div>
            <div>
              <label for="telephone" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Téléphone <span class="text-red-500">*</span></label>
              <input id="telephone" v-model="form.telephone" type="tel" required autocomplete="tel" placeholder="+229 …" class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900" />
              <p v-if="form.errors.telephone" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.telephone }}</p>
            </div>
          </div>

          <div>
            <label for="date_souhaitee" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Date souhaitée (facultatif)</label>
            <input id="date_souhaitee" v-model="form.date_souhaitee" type="date" :min="date_min" class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900" />
            <p v-if="form.errors.date_souhaitee" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.date_souhaitee }}</p>
          </div>

          <div>
            <label for="message" class="block text-sm font-medium text-gray-800 dark:text-gray-200">Précisions (facultatif)</label>
            <textarea id="message" v-model="form.message" rows="4" maxlength="1000" class="mt-1 block w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900"></textarea>
            <p v-if="form.errors.message" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.message }}</p>
          </div>

          <div class="absolute left-[-9999px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
            <label for="reference_colis_sacrement">Ne pas remplir ce champ</label>
            <input id="reference_colis_sacrement" v-model="form.reference_colis" type="text" tabindex="-1" autocomplete="off" />
          </div>
          <p v-if="form.errors.form_token" class="text-sm text-red-600 dark:text-red-400">{{ form.errors.form_token }}</p>

          <Button type="submit" variant="gold" size="lg" full-width :loading="form.processing" :disabled="form.processing">Envoyer ma demande</Button>
        </form>
      </Card>
    </div>
  </div>
</template>
