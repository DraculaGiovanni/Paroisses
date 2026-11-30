<template>
  <Head :title="`Demande de messe — ${paroisse.nom}`" />

  <main class="min-h-screen bg-cream-50 px-4 py-8 dark:bg-gray-950 sm:px-6 sm:py-12" :style="{ '--accent': paroisse.couleur_principale || '#1E40AF' }">
    <div class="mx-auto grid max-w-6xl gap-8 lg:grid-cols-[16rem_1fr] lg:gap-12">
      <IntentionsNav :paroisse="paroisse" active="nouvelle" />

      <div class="min-w-0">
        <header>
          <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">
            Votre demande
          </p>
          <h1 class="mt-3 font-display text-4xl text-gray-900 dark:text-white sm:text-5xl">
            Confier une intention
          </h1>
          <p class="mt-4 max-w-2xl leading-relaxed text-gray-600 dark:text-gray-400">
            Remplissez ce formulaire pour demander qu'une messe soit célébrée pour votre intention.
            Un code de suivi personnel vous sera remis à l'envoi.
          </p>
        </header>

        <div
          v-if="form.errors.rate_limit"
          role="alert"
          class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-200"
        >
          {{ form.errors.rate_limit }}
        </div>

        <form
          class="mt-8 space-y-6 rounded-3xl border border-cream-300 bg-white p-5 shadow-soft dark:border-gray-700 dark:bg-gray-900 sm:p-8"
          @submit.prevent="submit"
        >
          <div class="grid gap-5 sm:grid-cols-2">
            <Input
              id="nom_demandeur"
              v-model="form.nom_demandeur"
              label="Votre nom"
              placeholder="Nom et prénom"
              :error="form.errors.nom_demandeur"
              required
            />

            <Input
              id="telephone"
              v-model="form.telephone"
              type="tel"
              label="Téléphone"
              placeholder="+229 …"
              hint="Facultatif, pour que la paroisse puisse vous joindre."
              :error="form.errors.telephone"
            />
          </div>

          <Select
            id="type"
            v-model="form.type"
            label="Type de demande"
            placeholder="Choisissez un type"
            :options="typeOptions"
            :error="form.errors.type"
            required
          />

          <fieldset
            v-if="montant"
            class="space-y-4 rounded-2xl border border-gold-300 bg-gold-50 p-4 dark:border-gold-700 dark:bg-gold-500/10"
            aria-live="polite"
          >
            <legend class="px-2 text-sm font-semibold text-gray-900 dark:text-gray-100">Offrande de messe</legend>
            <p class="text-sm leading-relaxed text-gray-900 dark:text-gray-100">
              Offrande demandée pour ce type de messe : <strong>{{ formatFcfa(montant) }}</strong>.
              <strong>Payez d'abord</strong>, puis joignez la preuve ci-dessous : sans preuve de paiement, la demande n'est pas enregistrée.
            </p>

            <ul v-if="moyens_paiement.length" class="space-y-2">
              <li v-for="moyen in moyens_paiement" :key="moyen.id" class="rounded-xl bg-white p-3 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">{{ moyen.type_label }}</p>
                <p class="font-mono text-lg font-bold text-gray-900 dark:text-white">{{ moyen.numero }}</p>
                <p class="text-sm text-gray-700 dark:text-gray-300">Au nom de {{ moyen.titulaire }}</p>
                <p v-if="moyen.note" class="text-sm text-gray-600 dark:text-gray-400">{{ moyen.note }}</p>
              </li>
            </ul>
            <p v-else class="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200">
              La paroisse n'a pas encore indiqué de numéro de paiement. Contactez-la avant d'envoyer votre demande.
            </p>

            <ChampSmsPaiement v-model="form.sms_paiement" v-model:reference="form.reference_paiement" :error="form.errors.sms_paiement" />
            <Input
              id="reference_paiement"
              v-model="form.reference_paiement"
              label="Numéro de transaction"
              placeholder="Ex. : MP240527.1234.A56789"
              hint="Il figure dans le SMS de confirmation de votre paiement Mobile Money (ou la référence du virement)."
              :error="form.errors.reference_paiement"
              required
            />
            <Input
              id="numero_payeur"
              v-model="form.numero_payeur"
              type="tel"
              label="Numéro qui a payé (facultatif)"
              placeholder="+229 …"
              :error="form.errors.numero_payeur"
            />
            <div>
              <label for="preuve" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                Capture d'écran du paiement <span class="text-red-500">*</span>
              </label>
              <input
                id="preuve"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="block w-full text-sm text-gray-700 file:mr-4 file:min-h-11 file:rounded-xl file:border-0 file:bg-accent file:px-4 file:font-semibold file:text-white dark:text-gray-300"
                @change="form.preuve = $event.target.files?.[0] ?? null"
              />
              <p v-if="form.errors.preuve" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ form.errors.preuve }}</p>
              <p v-else class="mt-1.5 text-xs text-gray-700 dark:text-gray-300">Image JPG, PNG ou WebP, 5 Mo maximum.</p>
            </div>
          </fieldset>

          <div>
            <Textarea
              id="intention"
              v-model="form.intention"
              label="Votre intention"
              placeholder="Ex. : Pour le repos de l'âme de…"
              hint="Écrivez ou dictez votre intention, même longue. 1 000 caractères maximum."
              :maxlength="1000"
              :rows="6"
              :error="form.errors.intention"
              required
            />

            <div class="mt-3 flex flex-wrap items-center gap-3">
              <Button
                v-if="dictee.supportee.value"
                type="button"
                :variant="dictee.enCours.value ? 'danger' : 'secondary'"
                @click="dictee.enCours.value ? dictee.arreter() : dictee.demarrer()"
              >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 14a3 3 0 003-3V6a3 3 0 00-6 0v5a3 3 0 003 3zM19 11a7 7 0 01-14 0M12 18v3" />
                </svg>
                {{ dictee.enCours.value ? 'Arrêter la dictée' : 'Dicter mon intention' }}
              </Button>
              <p v-else class="text-sm text-gray-700 dark:text-gray-300">
                La dictée vocale n'est pas disponible sur ce navigateur (essayez Chrome ou Safari). Vous pouvez écrire votre intention.
              </p>

              <p v-if="dictee.enCours.value" class="text-sm font-semibold text-red-700 dark:text-red-300" role="status">
                Écoute en cours… parlez, votre texte apparaît au-dessus.
              </p>
            </div>

            <p v-if="dictee.provisoire.value" class="mt-2 rounded-lg bg-cream-100 px-3 py-2 text-sm italic text-gray-700 dark:bg-gray-800 dark:text-gray-300" aria-live="polite">
              {{ dictee.provisoire.value }}
            </p>
            <p v-if="dictee.erreur.value" class="mt-2 text-sm text-red-700 dark:text-red-300" role="alert">{{ dictee.erreur.value }}</p>
            <p v-if="dictee.supportee.value" class="mt-2 text-xs text-gray-600 dark:text-gray-400">
              Le texte dicté est transcrit par votre navigateur et aucun enregistrement audio n'est conservé.
              Relisez et corrigez-le avant d'envoyer.
            </p>
          </div>

          <div class="grid gap-5 sm:grid-cols-2">
            <Input
              id="date_souhaitee"
              v-model="form.date_souhaitee"
              type="date"
              label="Date souhaitée"
              hint="Facultatif. Laissez vide si vous n'avez pas de préférence."
              :min="date_min"
              :error="form.errors.date_souhaitee"
            />

            <Select
              id="horaire_id"
              v-model="form.horaire_id"
              label="Messe souhaitée"
              :options="horaireOptions"
              hint="Facultatif. Choisissez l'une des messes de la paroisse."
              :error="form.errors.horaire_id"
            />
          </div>

          <div class="absolute left-[-9999px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
            <label for="reference_colis">Ne pas remplir ce champ</label>
            <input
              id="reference_colis"
              v-model="form.reference_colis"
              type="text"
              name="reference_colis"
              tabindex="-1"
              autocomplete="off"
            />
          </div>

          <input v-model="form.form_token" type="hidden" name="form_token" />

          <p class="rounded-xl bg-cream-100 px-4 py-3 text-sm leading-relaxed text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            Vos informations sont lues uniquement par l'équipe de la paroisse et supprimées
            90 jours après la célébration.
          </p>

          <Button
            type="submit"
            variant="gold"
            size="lg"
            full-width
            :loading="form.processing"
            :disabled="form.processing"
          >
            Envoyer ma demande
          </Button>

          <p class="text-center text-sm text-gray-500 dark:text-gray-400">
            À l'envoi, un code de suivi s'affichera une seule fois. Notez-le ou faites une capture d'écran.
          </p>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">
          Vous avez déjà un code de suivi ?
          <Link
            :href="route('paroisse.intentions.suivi', paroisse.slug)"
            class="font-semibold text-accent underline-offset-4 hover:underline dark:text-spiritual-300"
          >
            Suivre ma demande
          </Link>
        </p>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from '@/Components/UI/Button.vue';
import ChampSmsPaiement from '@/Components/Public/ChampSmsPaiement.vue';
import Input from '@/Components/UI/Input.vue';
import Select from '@/Components/UI/Select.vue';
import Textarea from '@/Components/UI/Textarea.vue';
import IntentionsNav from '@/Components/Public/IntentionsNav.vue';
import { useDictee } from '@/Composables/useDictee';
import { formatFcfa } from '@/Composables/formatFcfa';

const props = defineProps({
  paroisse: { type: Object, required: true },
  types: { type: Object, required: true },
  tarifs: { type: Object, default: () => ({}) },
  moyens_paiement: { type: Array, default: () => [] },
  horaires: { type: Array, default: () => [] },
  date_min: { type: String, required: true },
  form_token: { type: String, required: true },
});

const form = useForm({
  nom_demandeur: '',
  telephone: '',
  type: '',
  intention: '',
  date_souhaitee: '',
  horaire_id: '',
  reference_paiement: '',
  numero_payeur: '',
  sms_paiement: '',
  preuve: null,
  reference_colis: '',
  form_token: props.form_token,
});

const montant = computed(() => props.tarifs[form.type] ?? null);

// Chaque phrase dictée s'ajoute au texte, que la personne relit et corrige avant l'envoi.
const dictee = useDictee((fragment) => {
  form.intention = `${form.intention} ${fragment}`.trim().slice(0, 1000);
});

watch(
  () => props.form_token,
  (token) => {
    form.form_token = token;
  },
);

const typeOptions = computed(() =>
  Object.entries(props.types).map(([value, label]) => ({ value, label })),
);

const horaireOptions = computed(() => [
  { value: '', label: 'Aucune préférence' },
  ...props.horaires.map((horaire) => ({ value: horaire.id, label: horaire.label })),
]);

function submit() {
  form.post(route('paroisse.intentions.store', props.paroisse.slug), {
    forceFormData: true,
    preserveScroll: true,
  });
}
</script>
