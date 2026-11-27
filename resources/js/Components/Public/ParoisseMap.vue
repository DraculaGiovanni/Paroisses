<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
  paroisses: { type: Array, default: () => [] },
  centre: { type: Object, default: null },
});

const emitted = defineEmits(['selectionner']);

const conteneur = ref(null);
let carte = null;
let leaflet = null;
let marqueurs = [];

async function initialiser() {
  const module = await import('leaflet');
  await import('leaflet/dist/leaflet.css');

  leaflet = module.default ?? module;
  const centre = props.centre ?? { lat: 9.5, lng: 2.4 };
  carte = leaflet.map(conteneur.value, { scrollWheelZoom: false }).setView([centre.lat, centre.lng], 7);

  leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
    maxZoom: 19,
  }).addTo(carte);

  dessinerMarqueurs();
}

function dessinerMarqueurs() {
  if (!carte || !leaflet) {
    return;
  }

  for (const marqueur of marqueurs) {
    carte.removeLayer(marqueur);
  }

  marqueurs = [];

  for (const paroisse of props.paroisses) {
    if (!paroisse.latitude || !paroisse.longitude) {
      continue;
    }

    const marqueur = leaflet.marker([paroisse.latitude, paroisse.longitude]).addTo(carte);
    const contenu = document.createElement('div');
    const titre = document.createElement('strong');
    titre.textContent = paroisse.nom;
    contenu.append(titre);

    if (paroisse.ville) {
      const ville = document.createElement('p');
      ville.textContent = paroisse.ville;
      contenu.append(ville);
    }

    marqueur.bindPopup(contenu);
    marqueur.on('click', () => emitted('selectionner', paroisse.slug));
    marqueurs.push(marqueur);
  }
}

watch(() => props.paroisses, dessinerMarqueurs);
watch(() => props.centre, (centre) => {
  if (carte && centre) {
    carte.setView([centre.lat, centre.lng], 12);
  }
});

onMounted(initialiser);
onBeforeUnmount(() => {
  carte?.remove();
  carte = null;
});
</script>

<template>
  <div ref="conteneur" class="h-80 w-full rounded-2xl border border-cream-300 bg-cream-100 dark:border-gray-700 dark:bg-gray-800 sm:h-96"></div>
</template>
