<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import ChampSmsPaiement from '@/Components/Public/ChampSmsPaiement.vue';
import Card from '@/Components/UI/Card.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { accentVars } from '@/Composables/accent';
import { formatFcfa } from '@/Composables/formatFcfa';

const props = defineProps({
  paroisse: { type: Object, required: true },
  causes: { type: Array, default: () => [] },
  moyens: { type: Array, default: () => [] },
  types_moyens: { type: Object, default: () => ({}) },
  cause_choisie: { type: Number, default: null },
  form_token: { type: String, required: true },
  merci: { type: Boolean, default: false },
});

const stylesAccent = computed(() => accentVars(props.paroisse.couleur_principale));
const MONTANTS_RAPIDES = [1000, 2000, 5000, 10000, 25000];

const form = useForm({
  cause_don_id: props.causes.find((cause) => cause.id === props.cause_choisie)?.id ?? props.causes[0]?.id ?? '',
  montant: '',
  anonyme: false,
  nom_donateur: '',
  moyen_paiement: '',
  reference_paiement: '',
  numero_payeur: '',
  sms_paiement: '',
  preuve: null,
  reference_colis: '',
  form_token: props.form_token,
});

const apercu = ref(null);
const copie = ref('');
const optionsMoyens = computed(() => Object.entries(props.types_moyens).map(([valeur, libelle]) => ({ valeur, libelle })));

const progression = (cause) => (cause.objectif ? Math.min(100, Math.round((cause.total_confirme / cause.objectif) * 100)) : null);

function choisirFichier(evenement) {
  const fichier = evenement.target.files?.[0] ?? null;
  form.preuve = fichier;
  apercu.value = fichier ? URL.createObjectURL(fichier) : null;
}

function envoyer() {
  form.post(route('paroisse.dons.store', props.paroisse.slug), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset('montant', 'nom_donateur', 'moyen_paiement', 'reference_paiement', 'numero_payeur', 'sms_paiement', 'preuve');
      apercu.value = null;
    },
  });
}

async function copier(numero) {
  try {
    await navigator.clipboard.writeText(numero.replace(/\s+/g, ''));
    copie.value = numero;
    setTimeout(() => { copie.value = ''; }, 2000);
  } catch {
    copie.value = '';
  }
}
</script>

<template>
  <div class="min-h-screen bg-cream-50 px-4 py-6 dark:bg-gray-950 sm:px-6" :style="stylesAccent">
    <Head :title="`Faire un don — ${paroisse.nom}`" />

    <div class="mx-auto max-w-3xl">
      <header class="flex items-center justify-between gap-3">
        <Link :href="route('paroisse.show', paroisse.slug)" class="text-sm font-semibold text-accent hover:underline">
          ← Retour à la paroisse
        </Link>
        <ThemeToggle />
      </header>

      <div class="mt-6">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-700 dark:text-gold-300">Soutenir la paroisse</p>
        <h1 class="mt-3 font-display text-3xl text-gray-900 dark:text-white sm:text-4xl">Faire un don</h1>
        <p class="mt-3 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
          Choisissez la cause que vous souhaitez soutenir. Vous pouvez rester anonyme, mais la preuve de votre paiement
          (capture d'écran et numéro de transaction) est obligatoire : elle permet à la paroisse de confirmer votre don.
        </p>
      </div>

      <div v-if="merci" class="mt-6 rounded-2xl border border-green-300 bg-green-50 px-5 py-4 text-green-900 dark:border-green-800 dark:bg-green-900/20 dark:text-green-100" role="status">
        <p class="font-semibold">Merci pour votre générosité.</p>
        <p class="mt-1 text-sm">Votre don a été transmis à la paroisse. Il sera confirmé dès que le paiement aura été vérifié.</p>
      </div>

      <Card v-if="causes.length === 0" class="mt-6">
        <p class="text-sm text-gray-700 dark:text-gray-300">
          Aucun appel aux dons n'est ouvert pour le moment. Revenez bientôt.
        </p>
      </Card>

      <form v-else class="mt-6 space-y-6" @submit.prevent="envoyer">
        <fieldset>
          <legend class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">1. Choisissez une cause</legend>
          <div class="space-y-3">
            <label
              v-for="cause in causes"
              :key="cause.id"
              :class="[
                'block cursor-pointer rounded-2xl border bg-white p-4 transition dark:bg-gray-900',
                form.cause_don_id === cause.id ? 'border-accent ring-2 ring-accent' : 'border-cream-300 dark:border-gray-700',
              ]"
            >
              <span class="flex items-start gap-3">
                <input v-model="form.cause_don_id" type="radio" name="cause" :value="cause.id" class="mt-1 h-5 w-5 text-accent focus:ring-accent" />
                <span class="min-w-0 flex-1">
                  <span class="block font-display text-xl text-gray-900 dark:text-white">{{ cause.titre }}</span>
                  <span v-if="cause.description" class="mt-1 block text-sm text-gray-700 dark:text-gray-300">{{ cause.description }}</span>
                  <span v-if="progression(cause) !== null" class="mt-3 block">
                    <span class="block h-2 overflow-hidden rounded-full bg-cream-200 dark:bg-gray-700" aria-hidden="true">
                      <span class="block h-full rounded-full bg-accent" :style="{ width: `${progression(cause)}%` }"></span>
                    </span>
                    <span class="mt-1 block text-xs text-gray-700 dark:text-gray-300">
                      {{ formatFcfa(cause.total_confirme) }} collectés sur {{ formatFcfa(cause.objectif) }} ({{ progression(cause) }} %)
                    </span>
                  </span>
                </span>
              </span>
            </label>
          </div>
          <p v-if="form.errors.cause_don_id" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ form.errors.cause_don_id }}</p>
        </fieldset>

        <Card>
          <h2 class="text-sm font-semibold text-gray-900 dark:text-white">2. Choisissez le montant et réglez</h2>

          <div class="mt-3 flex flex-wrap gap-2">
            <button
              v-for="montant in MONTANTS_RAPIDES"
              :key="montant"
              type="button"
              :class="[
                'min-h-11 rounded-full border px-4 text-sm font-semibold transition-colors',
                Number(form.montant) === montant ? 'accent-solid border-transparent' : 'border-cream-300 text-gray-800 hover:bg-cream-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800',
              ]"
              @click="form.montant = montant"
            >
              {{ formatFcfa(montant) }}
            </button>
          </div>

          <label class="mt-4 block text-sm font-medium text-gray-800 dark:text-gray-200" for="montant">
            Montant (FCFA) <span class="text-red-500">*</span>
          </label>
          <input
            id="montant"
            v-model="form.montant"
            type="number"
            inputmode="numeric"
            min="100"
            step="100"
            required
            class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-base dark:border-gray-700 dark:bg-gray-900"
          />
          <p v-if="form.errors.montant" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.montant }}</p>

          <p class="mt-5 text-sm font-medium text-gray-800 dark:text-gray-200">Envoyez votre don à l'un de ces numéros :</p>
          <ul v-if="moyens.length" class="mt-3 space-y-3">
            <li v-for="moyen in moyens" :key="moyen.id" class="rounded-2xl bg-cream-100 p-4 dark:bg-gray-800">
              <p class="text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">{{ moyen.type_label }}</p>
              <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                <p class="font-mono text-lg font-bold text-gray-900 dark:text-white">{{ moyen.numero }}</p>
                <Button type="button" variant="secondary" size="sm" @click="copier(moyen.numero)">{{ copie === moyen.numero ? 'Copié' : 'Copier' }}</Button>
              </div>
              <p class="text-sm text-gray-700 dark:text-gray-300">Au nom de {{ moyen.titulaire }}</p>
              <p v-if="moyen.note" class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ moyen.note }}</p>
            </li>
          </ul>
          <p v-else class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200">
            La paroisse n'a pas encore indiqué de numéro de paiement. Contactez-la pour savoir comment donner.
          </p>
        </Card>

        <Card>
          <h2 class="text-sm font-semibold text-gray-900 dark:text-white">3. Annoncez votre don</h2>

          <label class="mt-4 flex min-h-11 items-center gap-3 text-sm font-medium text-gray-900 dark:text-white">
            <input v-model="form.anonyme" type="checkbox" class="h-5 w-5 rounded border-cream-300 text-accent focus:ring-accent" />
            Je souhaite rester anonyme
          </label>

          <div v-if="!form.anonyme" class="mt-3">
            <label class="block text-sm font-medium text-gray-800 dark:text-gray-200" for="nom_donateur">Votre nom (facultatif)</label>
            <input
              id="nom_donateur"
              v-model="form.nom_donateur"
              type="text"
              maxlength="100"
              autocomplete="name"
              class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-base dark:border-gray-700 dark:bg-gray-900"
            />
            <p v-if="form.errors.nom_donateur" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.nom_donateur }}</p>
          </div>
          <p v-else class="mt-2 text-sm text-gray-700 dark:text-gray-300">Aucun nom ne sera enregistré avec ce don.</p>

          <p class="mt-5 rounded-xl bg-cream-100 px-4 py-3 text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">
            <strong>Payez d'abord</strong>, puis remplissez les champs ci-dessous : sans preuve de paiement, le don n'est pas enregistré.
          </p>

          <label class="mt-4 block text-sm font-medium text-gray-800 dark:text-gray-200" for="moyen_paiement">
            Moyen utilisé <span class="text-red-500">*</span>
          </label>
          <select
            id="moyen_paiement"
            v-model="form.moyen_paiement"
            required
            class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-base dark:border-gray-700 dark:bg-gray-900"
          >
            <option value="" disabled>Choisissez</option>
            <option v-for="option in optionsMoyens" :key="option.valeur" :value="option.valeur">{{ option.libelle }}</option>
          </select>
          <p v-if="form.errors.moyen_paiement" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.moyen_paiement }}</p>

          <ChampSmsPaiement v-model="form.sms_paiement" v-model:reference="form.reference_paiement" :error="form.errors.sms_paiement" class="mt-4" />

          <label class="mt-4 block text-sm font-medium text-gray-800 dark:text-gray-200" for="reference_paiement">
            Numéro de transaction <span class="text-red-500">*</span>
          </label>
          <input
            id="reference_paiement"
            v-model="form.reference_paiement"
            type="text"
            required
            autocomplete="off"
            placeholder="Ex. : MP240527.1234.A56789"
            class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-base dark:border-gray-700 dark:bg-gray-900"
          />
          <p v-if="form.errors.reference_paiement" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.reference_paiement }}</p>
          <p v-else class="mt-1.5 text-xs text-gray-700 dark:text-gray-300">Il figure dans le SMS de confirmation de votre paiement (ou la référence du virement).</p>

          <label class="mt-4 block text-sm font-medium text-gray-800 dark:text-gray-200" for="numero_payeur">Numéro qui a payé (facultatif)</label>
          <input
            id="numero_payeur"
            v-model="form.numero_payeur"
            type="tel"
            placeholder="+229 …"
            class="mt-1 block min-h-11 w-full rounded-xl border-cream-300 bg-white text-base dark:border-gray-700 dark:bg-gray-900"
          />
          <p v-if="form.errors.numero_payeur" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.numero_payeur }}</p>

          <label class="mt-4 block text-sm font-medium text-gray-800 dark:text-gray-200" for="preuve">
            Capture d'écran du paiement <span class="text-red-500">*</span>
          </label>
          <input
            id="preuve"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            required
            class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:min-h-11 file:rounded-xl file:border-0 file:bg-accent file:px-4 file:font-semibold file:text-white dark:text-gray-300"
            @change="choisirFichier"
          />
          <p v-if="form.errors.preuve" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.preuve }}</p>
          <p v-else class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">
            Image JPG, PNG ou WebP, 5 Mo maximum. Elle n'est visible que par l'équipe de la paroisse, même si vous restez anonyme.
          </p>
          <img v-if="apercu" :src="apercu" alt="Aperçu de la capture d'écran choisie" class="mt-3 max-h-64 rounded-xl border border-cream-300 dark:border-gray-700" />

          <div class="absolute left-[-9999px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
            <label for="reference_colis_don">Ne pas remplir ce champ</label>
            <input id="reference_colis_don" v-model="form.reference_colis" type="text" tabindex="-1" autocomplete="off" />
          </div>
          <p v-if="form.errors.form_token || form.errors.rate_limit" class="mt-3 text-sm text-red-600 dark:text-red-400">
            {{ form.errors.form_token || form.errors.rate_limit }}
          </p>

          <Button type="submit" variant="gold" size="lg" full-width class="mt-6" :loading="form.processing" :disabled="form.processing || !form.preuve">
            J'ai fait mon don
          </Button>
        </Card>
      </form>
    </div>
  </div>
</template>
