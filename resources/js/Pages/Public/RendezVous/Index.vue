<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import Badge from '@/Components/UI/Badge.vue';
import Card from '@/Components/UI/Card.vue';
import Input from '@/Components/UI/Input.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { accentVars } from '@/Composables/accent';

const props = defineProps({
  paroisse: { type: Object, required: true },
  occurrences: { type: Array, default: () => [] },
  mes_demandes: { type: Array, default: () => [] },
  form_token: { type: String, required: true },
  cure_whatsapp_url: { type: String, default: null },
});

const stylesAccent = computed(() => accentVars(props.paroisse.couleur_principale));

const form = useForm({
  occurrence: '',
  motif: '',
  reference_colis: '',
  form_token: props.form_token,
});

const groupes = computed(() => {
  const resultats = new Map();

  for (const occurrence of props.occurrences) {
    if (!resultats.has(occurrence.date)) {
      resultats.set(occurrence.date, []);
    }

    resultats.get(occurrence.date).push(occurrence);
  }

  return [...resultats.entries()].map(([date, creneaux]) => ({ date, creneaux }));
});

const dateFr = (date) => new Date(`${date}T12:00:00`).toLocaleDateString('fr-FR', {
  weekday: 'long', day: 'numeric', month: 'long',
});

function soumettre() {
  if (!form.occurrence) {
    form.setError('occurrence', 'Choisissez un créneau.');

    return;
  }

  const [creneauId, date] = form.occurrence.split('|');
  form.transform((data) => ({
    creneau_id: Number(creneauId),
    date_rdv: date,
    motif: data.motif || null,
    reference_colis: data.reference_colis,
    form_token: data.form_token,
  })).post(route('paroisse.rendezvous.store', props.paroisse.slug), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('occurrence', 'motif');
      form.form_token = props.form_token;
    },
  });
}

const statusVariant = {
  en_attente: 'warning',
  valide: 'success',
  refuse: 'danger',
  annule: 'default',
  deplace: 'info',
  creneau_indisponible: 'secondary',
};

</script>

<template>
  <div class="min-h-screen bg-cream-50 px-4 py-6 dark:bg-gray-950 sm:px-6" :style="stylesAccent">
    <Head title="Rendez-vous avec le curé" />

    <div class="mx-auto max-w-4xl">
      <header class="flex items-center justify-between gap-3">
        <Link :href="route('paroisse.show', paroisse.slug)" class="text-sm font-semibold text-accent hover:underline">
          ← Retour à la paroisse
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

      <div class="mt-6">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-700 dark:text-gold-300">Rencontrer le curé</p>
        <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">Prendre rendez-vous</h1>
        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
          Choisissez un créneau et envoyez votre demande. Plusieurs fidèles peuvent demander le même moment :
          le curé valide une seule demande. Vous pouvez préciser un motif, sans obligation.
        </p>
      </div>

      <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <Card>
          <h2 class="font-display text-xl text-gray-900 dark:text-white">Créneaux disponibles</h2>

          <div v-if="groupes.length > 0" class="mt-4 space-y-4">
            <div v-for="groupe in groupes" :key="groupe.date">
              <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">{{ dateFr(groupe.date) }}</p>
              <div class="mt-2 flex flex-wrap gap-2">
                <div
                  v-for="occurrence in groupe.creneaux"
                  :key="`${occurrence.creneau_id}-${occurrence.date}`"
                  class="flex flex-col gap-1"
                >
                  <button
                    type="button"
                    :disabled="!occurrence.disponible"
                    :class="[
                      'min-h-11 rounded-xl border px-4 text-sm font-semibold transition',
                      !occurrence.disponible
                        ? 'cursor-not-allowed border-gray-300 bg-gray-100 text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500'
                        : form.occurrence === `${occurrence.creneau_id}|${occurrence.date}`
                          ? 'border-accent bg-accent text-white'
                          : 'border-cream-300 bg-white text-gray-800 hover:border-accent dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100'
                    ]"
                    @click="form.occurrence = `${occurrence.creneau_id}|${occurrence.date}`"
                  >
                    {{ occurrence.heure_debut }}–{{ occurrence.heure_fin }}
                  </button>
                  <span v-if="!occurrence.disponible" class="text-xs text-gray-500 dark:text-gray-400">
                    {{ occurrence.raison === 'reserve' ? 'Déjà réservé' : 'Indisponible' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
          <p v-if="groupes.length && groupes.every((groupe) => groupe.creneaux.every((creneau) => !creneau.disponible))" class="mt-4 text-sm text-gray-600 dark:text-gray-400">
            Tous les créneaux affichés sont déjà réservés. Vous pouvez écrire au curé pour proposer un autre moment.
          </p>
          <p v-else-if="groupes.length === 0" class="mt-4 text-sm text-gray-600 dark:text-gray-400">Aucun créneau n'est ouvert pour le moment.</p>

          <form class="mt-6 space-y-4 border-t border-cream-200 pt-5 dark:border-gray-800" @submit.prevent="soumettre">
            <div class="hidden" aria-hidden="true">
              <label for="reference_rendezvous">Ne pas remplir ce champ</label>
              <input id="reference_rendezvous" v-model="form.reference_colis" type="text" tabindex="-1" autocomplete="off" />
            </div>
            <input type="hidden" name="form_token" :value="form.form_token" />
            <Textarea v-model="form.motif" label="Motif (facultatif)" :rows="3" :error="form.errors.motif || form.errors.occurrence" placeholder="En quelques mots..." />
            <p v-if="form.errors.form_token || form.errors.rate_limit" class="text-sm text-red-700">{{ form.errors.form_token || form.errors.rate_limit }}</p>
            <Button variant="primary" type="submit" full-width :loading="form.processing">Envoyer ma demande</Button>
          </form>
        </Card>

        <Card>
          <h2 class="font-display text-xl text-gray-900 dark:text-white">Mes demandes</h2>
          <div v-for="demande in mes_demandes" :key="demande.id" class="mt-3 rounded-xl border border-cream-200 p-3 dark:border-gray-800">
            <div class="flex items-start justify-between gap-2">
              <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ demande.date }} · {{ demande.heure }}</p>
              <Badge :variant="statusVariant[demande.statut] || 'default'" size="sm">{{ demande.statut_label }}</Badge>
            </div>
          </div>
          <p v-if="mes_demandes.length === 0" class="mt-3 text-sm text-gray-600 dark:text-gray-400">Vous n'avez pas encore envoyé de demande.</p>
          <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
            Une demande validée ne peut plus être modifiée. Si le curé la déplace, vous serez averti.
          </p>
        </Card>
      </div>
    </div>
  </div>
</template>
