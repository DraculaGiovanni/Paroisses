<script setup>
import { computed } from 'vue';

const sms = defineModel({ type: String, default: '' });
const reference = defineModel('reference', { type: String, default: '' });

defineProps({
  error: { type: String, default: '' },
});

const MOTIFS_IDENTIFIANT = [/ID de la transaction\s*:\s*([0-9]{6,20})/i, /\bID\s*:\s*([0-9]{6,20})/, /Transaction\s*ID\s*:?\s*([A-Z0-9.]{6,40})/i];

const identifiant = computed(() => {
  const texte = (sms.value ?? '').replace(/\s+/g, ' ');

  for (const motif of MOTIFS_IDENTIFIANT) {
    const trouve = texte.match(motif);

    if (trouve) {
      return trouve[1].toUpperCase();
    }
  }

  return null;
});

function surSaisie() {
  if (identifiant.value && !reference.value) {
    reference.value = identifiant.value;
  }
}
</script>

<template>
  <div>
    <label for="sms_paiement" class="mb-1.5 block text-sm font-medium text-gray-800 dark:text-gray-200">
      SMS de confirmation (recommandé)
    </label>
    <textarea
      id="sms_paiement"
      v-model="sms"
      rows="4"
      maxlength="1000"
      autocomplete="off"
      placeholder="Collez ici le SMS reçu après votre paiement Mobile Money"
      class="block w-full rounded-xl border-cream-300 bg-white text-base dark:border-gray-700 dark:bg-gray-900"
      @input="surSaisie"
    />
    <p v-if="error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ error }}</p>
    <p v-else-if="identifiant" class="mt-1.5 text-xs font-medium text-green-800 dark:text-green-300">
      Numéro de transaction trouvé : {{ identifiant }}
    </p>
    <p v-else class="mt-1.5 text-xs text-gray-700 dark:text-gray-300">
      La paroisse compare le montant, le numéro qui a reçu l'argent et la date pour valider plus vite votre paiement.
    </p>
  </div>
</template>
