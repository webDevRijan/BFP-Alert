<template>
  <div class="map-container" ref="mapRoot"></div>
</template>

<script setup>
import { ref, onMounted, watch, onBeforeUnmount } from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const props = defineProps({
  latitude: { type: Number, required: true },
  longitude: { type: Number, required: true },
  incidents: { type: Array, default: () => [] },
});

const mapRoot = ref(null);
let map = null;
let markersLayer = null;

onMounted(() => {
  map = L.map(mapRoot.value, { zoomControl: true }).setView(
    [props.latitude, props.longitude],
    12,
  );

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: '&copy; <a href="https://www.openstreetmap.org/">OSM</a>',
  }).addTo(map);

  markersLayer = L.layerGroup().addTo(map);
  renderMarkers();

  // ensure map invalidation on container size changes
  setTimeout(() => map.invalidateSize(), 200);
});

const renderMarkers = () => {
  if (!markersLayer) return;
  markersLayer.clearLayers();
  if (!props.incidents || !props.incidents.length) return;
  props.incidents.forEach((inc) => {
    if (inc.latitude == null || inc.longitude == null) return;
    const marker = L.marker([inc.latitude, inc.longitude]);
    marker.bindPopup(
      `<strong>${inc.title}</strong><br/>${inc.location}<br/>Status: ${inc.status}`,
    );
    markersLayer.addLayer(marker);
  });
  // fit bounds to markers if available
  const group = markersLayer.getLayers();
  if (group.length) {
    const bounds = L.latLngBounds(group.map((m) => m.getLatLng()));
    map.fitBounds(bounds.pad(0.2));
  }
};

watch(
  () => props.incidents,
  () => {
    renderMarkers();
  },
  { deep: true },
);

onBeforeUnmount(() => {
  if (map) {
    map.remove();
    map = null;
  }
});
</script>

<style scoped>
.map-container {
  width: 100%;
  height: 100%;
  z-index: 1;
  min-height: 280px;
}

.leaflet-container {
  width: 100%;
  height: 100%;
}
</style>
