<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  max: { type: Number, default: 3 },
  error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const MAX_OCTETS = 5 * 1024 * 1024;

const trop = computed(() => props.modelValue.length >= props.max);

function ajouter(evenement) {
  const nouveaux = Array.from(evenement.target.files ?? []).filter((fichier) => fichier.type.startsWith('image/') && fichier.size <= MAX_OCTETS);
  emit('update:modelValue', [...props.modelValue, ...nouveaux].slice(0, props.max));
  evenement.target.value = '';
}

function retirer(index) {
  emit('update:modelValue', props.modelValue.filter((_, i) => i !== index));
}
</script>

<template>
  <div>
    <label class="block text-sm font-semibold text-gray-900 dark:text-white" for="captures-ticket">Captures d’écran (facultatif)</label>
    <p class="text-xs text-gray-700 dark:text-gray-300">{{ max }} images au maximum, 5 Mo chacune. Masquez vos mots de passe avant de capturer.</p>
    <input
      id="captures-ticket"
      type="file"
      accept="image/png,image/jpeg,image/webp"
      multiple
      :disabled="trop"
      class="mt-2 block w-full text-sm text-gray-800 file:mr-3 file:min-h-10 file:rounded-lg file:border-0 file:bg-cream-200 file:px-4 file:font-semibold file:text-spiritual-900 disabled:opacity-50 dark:text-gray-200 dark:file:bg-gray-700 dark:file:text-gray-100"
      @change="ajouter"
    >
    <ul v-if="modelValue.length" class="mt-2 space-y-1">
      <li v-for="(fichier, index) in modelValue" :key="`${fichier.name}-${index}`" class="flex items-center justify-between gap-2 rounded-lg bg-cream-100 px-3 py-1.5 text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">
        <span class="min-w-0 truncate">{{ fichier.name }}</span>
        <button type="button" class="min-h-9 shrink-0 px-2 text-sm font-semibold text-red-700 dark:text-red-300" @click="retirer(index)">Retirer</button>
      </li>
    </ul>
    <p v-if="error" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ error }}</p>
  </div>
</template>
