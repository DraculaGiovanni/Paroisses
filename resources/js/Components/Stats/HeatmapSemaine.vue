<script setup>
import { computed } from 'vue';
import CarteGraphique from '@/Components/Stats/CarteGraphique.vue';

const props = defineProps({
  titre: { type: String, required: true },
  soustitre: { type: String, default: '' },
  /** 7 lignes (lundi à dimanche) de 24 valeurs (0 h à 23 h). */
  matrice: { type: Array, required: true },
  max: { type: Number, default: 0 },
});

const JOURS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
const vide = computed(() => props.max === 0);
const heures = Array.from({ length: 24 }, (_, heure) => heure);

// Intensité de 0 à 1 : la couleur de la palette est mélangée au fond de la carte.
const intensite = (valeur) => (props.max > 0 ? valeur / props.max : 0);
const style = (valeur) => ({ backgroundColor: `color-mix(in srgb, var(--stat-1) ${Math.round(intensite(valeur) * 100)}%, transparent)` });
const libelle = (jour, heure, valeur) => `${JOURS[jour]} ${heure} h : ${valeur} utilisateur(s) en moyenne`;

const colonnes = computed(() => ['Jour', ...heures.map((h) => `${h} h`)]);
const lignes = computed(() => props.matrice.map((ligne, jour) => [JOURS[jour], ...ligne]));
</script>

<template>
  <CarteGraphique :titre="titre" :soustitre="soustitre" :vide="vide" :colonnes="colonnes" :lignes="lignes">
    <div class="overflow-x-auto pb-1" role="img" :aria-label="`Carte de chaleur des heures de pointe. Créneau le plus fréquenté : ${max} utilisateur(s) en moyenne.`">
      <div class="min-w-[34rem]">
        <div class="grid grid-cols-[2.5rem_repeat(24,minmax(0,1fr))] gap-0.5 text-[10px] text-gray-700 dark:text-gray-300">
          <span></span>
          <span v-for="heure in heures" :key="`h-${heure}`" class="text-center">{{ heure % 3 === 0 ? heure : '' }}</span>
          <template v-for="(ligne, jour) in matrice" :key="`j-${jour}`">
            <span class="flex items-center text-xs font-medium">{{ JOURS[jour] }}</span>
            <span
              v-for="(valeur, heure) in ligne"
              :key="`c-${jour}-${heure}`"
              class="h-5 rounded-[3px] border border-cream-200 dark:border-gray-700"
              :style="style(valeur)"
              :title="libelle(jour, heure, valeur)"
            ></span>
          </template>
        </div>
      </div>
    </div>
    <div class="mt-3 flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300" aria-hidden="true">
      <span>Peu</span>
      <span class="h-2.5 w-28 rounded-full" style="background: linear-gradient(to right, transparent, var(--stat-1)); border: 1px solid var(--stat-grille)"></span>
      <span>Beaucoup (jusqu'à {{ max }})</span>
    </div>
  </CarteGraphique>
</template>
