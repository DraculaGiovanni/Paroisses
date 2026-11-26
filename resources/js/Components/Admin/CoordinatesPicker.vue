<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
  latitude: { type: [Number, String], default: null },
  longitude: { type: [Number, String], default: null },
});

const emit = defineEmits(['update:latitude', 'update:longitude']);

const conteneur = ref(null);
let carte = null;
let leaflet = null;
let marqueur = null;

async function initialiser() {
  const module = await import('leaflet');
  await import('leaflet/dist/leaflet.css');

  leaflet = module.default ?? module;
  const aCoordonnees = props.latitude !== null && props.latitude !== '' && props.longitude !== null && props.longitude !== '';
  const centre = aCoordonnees
    ? [Number(props.latitude), Number(props.longitude)]
    : [9.5, 2.4];

  carte = leaflet.map(conteneur.value, { scrollWheelZoom: false }).setView(centre, aCoordonnees ? 13 : 7);

  leaflet.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
    maxZoom: 19,
  }).addTo(carte);

  if (aCoordonnees) {
    placerMarqueur(centre[0], centre[1]);
  }

  carte.on('click', (evenement) => {
    placerMarqueur(evenement.latlng.lat, evenement.latlng.lng);
    emit('update:latitude', Number(evenement.latlng.lat.toFixed(8)));
    emit('update:longitude', Number(evenement.latlng.lng.toFixed(8)));
  });
}

function placerMarqueur(lat, lng) {
  if (!carte || !leaflet) {
    return;
  }

  if (marqueur) {
    carte.removeLayer(marqueur);
  }

  marqueur = leaflet.marker([lat, lng], { draggable: true }).addTo(carte);

  marqueur.on('dragend', () => {
    const position = marqueur.getLatLng();
    emit('update:latitude', Number(position.lat.toFixed(8)));
    emit('update:longitude', Number(position.lng.toFixed(8)));
  });
}

watch(
  () => [props.latitude, props.longitude],
  ([lat, lng]) => {
    if (lat !== null && lat !== '' && lng !== null && lng !== '') {
      placerMarqueur(Number(lat), Number(lng));
    }
  },
);

onMounted(initialiser);
onBeforeUnmount(() => {
  carte?.remove();
  carte = null;
});
</script>

<template>
  <div ref="conteneur" class="h-72 w-full rounded-2xl border border-cream-300 bg-cream-100 dark:border-gray-700 dark:bg-gray-800"></div>
</template>
