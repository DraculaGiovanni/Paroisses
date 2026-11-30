<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import ChampSmsPaiement from '@/Components/Public/ChampSmsPaiement.vue';
import { formatFcfa } from '@/Composables/formatFcfa';

const props = defineProps({
  paroisse: { type: Object, required: true },
  code: { type: String, required: true },
  paiement: { type: Object, required: true },
});

const STATUTS = {
  en_attente: { classes: 'bg-amber-100 text-amber-900 dark:bg-amber-900/30 dark:text-amber-200', texte: 'Paiement attendu' },
  preuve_envoyee: { classes: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200', texte: 'Preuve envoyée, en cours de vérification' },
  valide: { classes: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200', texte: 'Paiement validé' },
  refuse: { classes: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200', texte: 'Preuve refusée' },
};

const statut = computed(() => STATUTS[props.paiement.statut] ?? STATUTS.en_attente);

const form = useForm({
  code_suivi: props.code,
  preuve: null,
  reference_paiement: '',
  numero_payeur: '',
  sms_paiement: '',
  reference_colis: '',
  form_token: props.paiement.form_token,
});

const apercu = ref(null);
const copie = ref('');

function choisirFichier(evenement) {
  const fichier = evenement.target.files?.[0] ?? null;
  form.preuve = fichier;
  apercu.value = fichier ? URL.createObjectURL(fichier) : null;
}

function envoyer() {
  form.post(route('paroisse.intentions.preuve', props.paroisse.slug), {
    forceFormData: true,
    preserveScroll: true,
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
  <section class="mt-6 rounded-3xl border border-cream-300 bg-white p-6 shadow-soft dark:border-gray-700 dark:bg-gray-900 sm:p-8" aria-labelledby="titre-offrande">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="titre-offrande" class="font-display text-2xl text-gray-900 dark:text-white">Offrande de messe</h2>
      <span :class="['inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold', statut.classes]">{{ statut.texte }}</span>
    </div>

    <p class="mt-4 text-3xl font-bold text-accent">{{ formatFcfa(paiement.montant) }}</p>

    <p v-if="paiement.statut === 'refuse' && paiement.motif_refus" class="mt-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 dark:bg-red-950/30 dark:text-red-200" role="alert">
      Motif : {{ paiement.motif_refus }}
    </p>

    <template v-if="paiement.peut_envoyer">
      <p class="mt-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
        Réglez cette offrande avec l'un des moyens ci-dessous, puis envoyez la capture d'écran de la transaction.
        La paroisse la vérifie pour officialiser votre demande.
      </p>

      <ul v-if="paiement.moyens.length" class="mt-4 space-y-3">
        <li v-for="moyen in paiement.moyens" :key="moyen.id" class="rounded-2xl bg-cream-100 p-4 dark:bg-gray-800">
          <p class="text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">{{ moyen.type_label }}</p>
          <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
            <p class="font-mono text-lg font-bold text-gray-900 dark:text-white">{{ moyen.numero }}</p>
            <Button variant="secondary" size="sm" @click="copier(moyen.numero)">
              {{ copie === moyen.numero ? 'Copié' : 'Copier' }}
            </Button>
          </div>
          <p class="text-sm text-gray-700 dark:text-gray-300">Au nom de {{ moyen.titulaire }}</p>
          <p v-if="moyen.note" class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ moyen.note }}</p>
        </li>
      </ul>
      <p v-else class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200">
        La paroisse n'a pas encore indiqué de numéro de paiement. Contactez-la pour connaître le moyen de régler l'offrande.
      </p>

      <form class="mt-6 space-y-4" @submit.prevent="envoyer">
        <ChampSmsPaiement v-model="form.sms_paiement" v-model:reference="form.reference_paiement" :error="form.errors.sms_paiement" />

        <div>
          <label for="reference_paiement" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Numéro de transaction <span class="text-red-500">*</span>
          </label>
          <input
            id="reference_paiement"
            v-model="form.reference_paiement"
            type="text"
            required
            autocomplete="off"
            placeholder="Ex. : MP240527.1234.A56789"
            class="block min-h-11 w-full rounded-xl border-cream-300 bg-white dark:border-gray-700 dark:bg-gray-900"
          />
          <p v-if="form.errors.reference_paiement" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.reference_paiement }}</p>
          <p v-else class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">Indiqué dans le SMS de confirmation de votre paiement.</p>
        </div>

        <div>
          <label for="preuve" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Capture d'écran du paiement <span class="text-red-500">*</span>
          </label>
          <input
            id="preuve"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            required
            class="block w-full text-sm text-gray-700 file:mr-4 file:min-h-11 file:rounded-xl file:border-0 file:bg-accent file:px-4 file:font-semibold file:text-white dark:text-gray-300"
            @change="choisirFichier"
          />
          <p v-if="form.errors.preuve" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.preuve }}</p>
          <p v-else class="mt-1.5 text-xs text-gray-600 dark:text-gray-400">Image JPG, PNG ou WebP, 5 Mo maximum.</p>
        </div>

        <img v-if="apercu" :src="apercu" alt="Aperçu de la capture d'écran choisie" class="max-h-64 rounded-xl border border-cream-300 dark:border-gray-700" />

        <div class="absolute left-[-9999px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
          <label for="reference_colis_preuve">Ne pas remplir ce champ</label>
          <input id="reference_colis_preuve" v-model="form.reference_colis" type="text" tabindex="-1" autocomplete="off" />
        </div>
        <p v-if="form.errors.form_token || form.errors.rate_limit" class="text-sm text-red-600 dark:text-red-400">
          {{ form.errors.form_token || form.errors.rate_limit }}
        </p>

        <Button type="submit" variant="gold" size="lg" full-width :loading="form.processing" :disabled="form.processing || !form.preuve || !form.reference_paiement">
          Envoyer la preuve de paiement
        </Button>
      </form>
    </template>

    <p v-else-if="paiement.statut === 'preuve_envoyee'" class="mt-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
      Merci. La paroisse vérifie votre capture d'écran. Revenez avec votre code de suivi pour connaître la décision.
    </p>
    <p v-else-if="paiement.statut === 'valide'" class="mt-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
      Votre offrande est enregistrée. Merci pour votre générosité.
    </p>
  </section>
</template>
