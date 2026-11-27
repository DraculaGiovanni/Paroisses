<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  message: { type: Object, required: true },
});

const emit = defineEmits(['repondre', 'supprimer', 'aller', 'voir-image']);

const TYPES_DOCUMENT = {
  pdf: { libelle: 'PDF', classes: 'bg-red-600' },
  doc: { libelle: 'DOC', classes: 'bg-blue-600' },
  docx: { libelle: 'DOC', classes: 'bg-blue-600' },
  odt: { libelle: 'DOC', classes: 'bg-blue-600' },
  xls: { libelle: 'XLS', classes: 'bg-green-600' },
  xlsx: { libelle: 'XLS', classes: 'bg-green-600' },
  csv: { libelle: 'CSV', classes: 'bg-green-600' },
  ppt: { libelle: 'PPT', classes: 'bg-orange-600' },
  pptx: { libelle: 'PPT', classes: 'bg-orange-600' },
  zip: { libelle: 'ZIP', classes: 'bg-gray-600' },
  rar: { libelle: 'RAR', classes: 'bg-gray-600' },
  txt: { libelle: 'TXT', classes: 'bg-gray-500' },
};

const extension = computed(() => (props.message.fichier?.nom ?? '').split('.').pop().toLowerCase());
const typeDoc = computed(() => TYPES_DOCUMENT[extension.value] ?? { libelle: (extension.value || 'FIC').slice(0, 4).toUpperCase(), classes: 'bg-gray-500' });

function taille(octets) {
  if (!octets) return '';
  if (octets < 1024) return `${octets} o`;
  if (octets < 1024 * 1024) return `${Math.round(octets / 1024)} Ko`;

  return `${(octets / 1024 / 1024).toFixed(1).replace('.', ',')} Mo`;
}

function duree(secondes) {
  if (!secondes) return '';

  return `${Math.floor(secondes / 60)}:${String(secondes % 60).padStart(2, '0')}`;
}

const telechargement = computed(() => `${props.message.fichier?.url}?telecharger=1`);

// Glisser vers la droite = répondre (comme sur un téléphone).
const departX = ref(0);
const departY = ref(0);
function debutToucher(evenement) {
  departX.value = evenement.touches[0].clientX;
  departY.value = evenement.touches[0].clientY;
}
function finToucher(evenement) {
  const dx = evenement.changedTouches[0].clientX - departX.value;
  const dy = Math.abs(evenement.changedTouches[0].clientY - departY.value);

  if (dx > 70 && dy < 30 && !props.message.supprime) emit('repondre', props.message);
}
</script>

<template>
  <div
    :id="`msg-${message.id}`"
    :class="['group flex items-end gap-1 rounded-xl transition-colors duration-700', message.mine ? 'flex-row-reverse' : 'flex-row']"
    @touchstart.passive="debutToucher"
    @touchend.passive="finToucher"
  >
    <div
      :class="[
        'relative min-w-0 max-w-[85%] rounded-2xl px-3 py-2 shadow-soft sm:max-w-[70%]',
        message.mine
          ? 'rounded-br-sm bg-accent text-white'
          : 'rounded-bl-sm border border-cream-300 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100',
      ]"
    >
      <!-- Message cité -->
      <button
        v-if="message.reponse_a"
        type="button"
        :class="[
          'mb-2 block w-full rounded-lg border-l-4 px-2 py-1 text-left text-xs',
          message.mine ? 'border-white/70 bg-white/15' : 'border-accent bg-cream-100 dark:bg-gray-900',
        ]"
        @click="emit('aller', message.reponse_a.id)"
      >
        <span :class="['block font-semibold', message.mine ? 'text-white' : 'text-accent']">{{ message.reponse_a.auteur }}</span>
        <span class="line-clamp-2 opacity-90">{{ message.reponse_a.apercu }}</span>
      </button>

      <p v-if="message.supprime" class="flex items-center gap-1.5 text-sm italic opacity-70"><svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.36 5.64A9 9 0 105.64 18.36 9 9 0 0018.36 5.64zM5.64 5.64l12.72 12.72" /></svg> Ce message a été supprimé</p>

      <template v-else>
        <!-- Image -->
        <button
          v-if="message.type === 'image' && message.fichier"
          type="button"
          class="mb-1 block overflow-hidden rounded-xl"
          :aria-label="`Voir la photo ${message.fichier.nom}`"
          @click="emit('voir-image', message.fichier)"
        >
          <img :src="message.fichier.url" :alt="message.fichier.nom" loading="lazy" class="max-h-72 w-full object-cover" />
        </button>

        <!-- Vocal -->
        <div v-else-if="message.type === 'audio' && message.fichier" class="mb-1 flex items-center gap-2">
          <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14a3 3 0 003-3V6a3 3 0 00-6 0v5a3 3 0 003 3zM19 11a7 7 0 01-14 0M12 18v3" /></svg>
          <audio controls preload="metadata" :src="message.fichier.url" class="h-10 w-56 max-w-full" />
          <span v-if="message.fichier.duree" class="text-xs opacity-80">{{ duree(message.fichier.duree) }}</span>
        </div>

        <!-- Vidéo -->
        <video
          v-else-if="message.type === 'video' && message.fichier"
          controls
          preload="metadata"
          :src="message.fichier.url"
          class="mb-1 max-h-72 w-full rounded-xl bg-black"
        />

        <!-- Document, toutes formes -->
        <a
          v-else-if="message.fichier"
          :href="telechargement"
          :class="[
            'mb-1 flex min-w-[12rem] items-center gap-3 rounded-xl p-2',
            message.mine ? 'bg-white/15' : 'bg-cream-100 dark:bg-gray-900',
          ]"
          :download="message.fichier.nom"
        >
          <span :class="['flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-white', typeDoc.classes]" aria-hidden="true">
            {{ typeDoc.libelle }}
          </span>
          <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium">{{ message.fichier.nom }}</span>
            <span class="block text-xs opacity-80">{{ taille(message.fichier.taille) }} · Télécharger</span>
          </span>
        </a>

        <p v-if="message.corps" class="whitespace-pre-line break-words text-sm leading-relaxed">{{ message.corps }}</p>
      </template>

      <p class="mt-1 flex items-center justify-end gap-1 text-[0.65rem] opacity-75">
        {{ message.heure }}
        <span
          v-if="message.mine && !message.supprime"
          :class="message.lu ? 'font-bold text-sky-200' : ''"
          :aria-label="message.lu ? 'Lu' : 'Envoyé'"
        >{{ message.lu ? '✓✓' : '✓' }}</span>
      </p>
    </div>

    <!-- Actions -->
    <div
      v-if="!message.supprime"
      class="flex shrink-0 flex-col gap-1 opacity-0 transition-opacity duration-300 focus-within:opacity-100 group-hover:opacity-100 [@media(hover:none)]:opacity-60"
    >
      <button
        type="button"
        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 hover:bg-cream-200 dark:text-gray-400 dark:hover:bg-gray-700"
        aria-label="Répondre à ce message"
        title="Répondre"
        @click="emit('repondre', message)"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
        </svg>
      </button>
      <button
        v-if="message.mine"
        type="button"
        class="inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 hover:bg-red-50 hover:text-red-600 dark:text-gray-400 dark:hover:bg-gray-700"
        aria-label="Supprimer ce message"
        title="Supprimer pour tous"
        @click="emit('supprimer', message)"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-1 12a2 2 0 01-2 2H8a2 2 0 01-2-2L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16" />
        </svg>
      </button>
    </div>
  </div>
</template>
