<template>
  <div class="location-picker-shell">
    <div ref="mapEl" class="location-picker-map"></div>

    <div class="location-picker-help">
      <div>
        <MapPin :size="15" />
        <span>Click the map or drag the red pin to the exact incident location.</span>
      </div>
      <button type="button" :disabled="locating" @click="useCurrentLocation">
        <Navigation :size="16" />
        {{ locating ? "Locating..." : "Use Current Location" }}
      </button>
    </div>

    <div v-if="hasCoordinates" class="coordinate-strip">
      <span>Selected coordinates</span>
      <strong>{{ Number(modelValue.lat).toFixed(5) }}, {{ Number(modelValue.lng).toFixed(5) }}</strong>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import { MapPin, Navigation } from "lucide-vue-next";

const props = defineProps({
  modelValue: { type: Object, default: () => ({ lat: null, lng: null }) },
  center: { type: Object, default: () => ({ lat: 13.3233, lng: 121.3028 }) },
});

const emit = defineEmits(["update:modelValue", "location-error"]);
const mapEl = ref(null);
const locating = ref(false);
const hasCoordinates = computed(() => props.modelValue?.lat != null && props.modelValue?.lng != null);

let map = null;
let marker = null;
let resizeObserver = null;

function selectedPinIcon() {
  return L.divIcon({
    className: "bfp-location-marker-shell",
    html: `
      <div class="bfp-location-pin">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M12.7 2.2c.5 2.4-.3 4.1-1.5 5.5-.8.9-1.5 1.8-1.5 3.1 0 .7.3 1.4.8 1.9-.1-1.3.5-2.6 1.6-3.4.2 1.8 1.6 2.8 2.5 3.9.8.9 1.3 2 1.3 3.3 0 2.8-2.2 5-5 5s-5-2.2-5-5c0-2.1 1.2-3.6 2.5-5 1.8-2 3.8-4.1 4.3-9.3Z" fill="currentColor"/>
        </svg>
      </div>
    `,
    iconSize: [42, 50],
    iconAnchor: [21, 47],
    popupAnchor: [0, -42],
  });
}

function validCoordinates(lat, lng) {
  return Number.isFinite(Number(lat)) && Number.isFinite(Number(lng));
}

function popupHtml(lat, lng) {
  return `
    <div class="bfp-location-popup">
      <strong>Selected incident location</strong>
      <span>${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}</span>
      <small>Drag the pin to fine-tune the position.</small>
    </div>
  `;
}

function setMarker(lat, lng, move = false, openPopup = false) {
  if (!map || !validCoordinates(lat, lng)) return;

  if (!marker) {
    marker = L.marker([lat, lng], {
      icon: selectedPinIcon(),
      draggable: true,
      riseOnHover: true,
      title: "Selected incident location",
    }).addTo(map);

    marker.on("dragend", () => {
      const point = marker.getLatLng();
      emit("update:modelValue", { lat: point.lat, lng: point.lng });
      marker.bindPopup(popupHtml(point.lat, point.lng)).openPopup();
    });
  } else {
    marker.setLatLng([lat, lng]);
  }

  marker.bindPopup(popupHtml(lat, lng));
  if (move) map.setView([lat, lng], 16);
  if (openPopup) marker.openPopup();
}

function useCurrentLocation() {
  if (!navigator.geolocation) {
    emit("location-error", "Geolocation is not supported by this browser.");
    return;
  }

  locating.value = true;
  navigator.geolocation.getCurrentPosition(
    (position) => {
      const next = { lat: position.coords.latitude, lng: position.coords.longitude };
      emit("update:modelValue", next);
      setMarker(next.lat, next.lng, true, true);
      locating.value = false;
    },
    (error) => {
      emit("location-error", error.message || "Unable to get your current location.");
      locating.value = false;
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 },
  );
}

onMounted(async () => {
  await nextTick();

  const initialLat = validCoordinates(props.modelValue?.lat, props.modelValue?.lng)
    ? Number(props.modelValue.lat)
    : props.center.lat;
  const initialLng = validCoordinates(props.modelValue?.lat, props.modelValue?.lng)
    ? Number(props.modelValue.lng)
    : props.center.lng;

  map = L.map(mapEl.value, {
    zoomControl: true,
    attributionControl: true,
    scrollWheelZoom: false,
  }).setView([initialLat, initialLng], 14);

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: "&copy; OpenStreetMap contributors",
  }).addTo(map);

  map.on("click", (event) => {
    const next = { lat: event.latlng.lat, lng: event.latlng.lng };
    emit("update:modelValue", next);
    setMarker(next.lat, next.lng, false, true);
  });

  if (validCoordinates(props.modelValue?.lat, props.modelValue?.lng)) {
    setMarker(props.modelValue.lat, props.modelValue.lng);
  }

  resizeObserver = new ResizeObserver(() => window.setTimeout(() => map?.invalidateSize(), 40));
  resizeObserver.observe(mapEl.value);
  window.setTimeout(() => map?.invalidateSize(), 80);
});

watch(
  () => [props.modelValue?.lat, props.modelValue?.lng],
  ([lat, lng]) => setMarker(lat, lng),
);

onBeforeUnmount(() => {
  resizeObserver?.disconnect();
  map?.remove();
  map = null;
  marker = null;
});
</script>

<style>
.location-picker-shell {
  position: relative;
  z-index: 0;
  isolation: isolate;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  background: var(--bg-secondary);
}

.location-picker-map {
  position: relative;
  z-index: 0;
  width: 100%;
  height: 340px;
}

.location-picker-shell .leaflet-map-pane,
.location-picker-shell .leaflet-control-container {
  z-index: 0;
}

.bfp-location-marker-shell {
  background: transparent !important;
  border: 0 !important;
}

.bfp-location-pin {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 3px solid #fff;
  border-radius: 50% 50% 50% 0;
  background: #dc2626;
  color: #fff;
  transform: rotate(-45deg);
  box-shadow: 0 6px 16px rgba(15, 23, 42, 0.36);
}

.bfp-location-pin svg {
  width: 18px;
  height: 18px;
  transform: rotate(45deg);
}

.bfp-location-popup {
  display: flex;
  min-width: 190px;
  flex-direction: column;
  gap: 3px;
  color: #0f172a;
}
.bfp-location-popup strong { font-size: 0.84rem; }
.bfp-location-popup span { color: #991b1b; font: 0.72rem ui-monospace, monospace; font-weight: 800; }
.bfp-location-popup small { color: #64748b; font-size: 0.68rem; }

.location-picker-help {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.75rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.location-picker-help > div {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  color: var(--text-secondary);
  font-size: 0.76rem;
}
.location-picker-help > div svg { flex: 0 0 auto; color: #dc2626; }

.location-picker-help button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  flex: 0 0 auto;
  padding: 0.58rem 0.72rem;
  border: 1px solid #dc2626;
  border-radius: 9px;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 800;
  cursor: pointer;
}
.location-picker-help button:disabled { opacity: 0.55; cursor: wait; }

.coordinate-strip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.58rem 0.75rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.7rem;
}
.coordinate-strip strong { color: var(--text-primary); font: 0.72rem ui-monospace, monospace; }

[data-theme="dark"] .location-picker-shell .leaflet-tile {
  filter: brightness(0.72) invert(1) contrast(1.1) hue-rotate(180deg) saturate(0.65);
}
[data-theme="dark"] .location-picker-shell .leaflet-control-zoom a,
[data-theme="dark"] .location-picker-shell .leaflet-control-attribution {
  background: #1f2937;
  color: #d1d5db;
}
[data-theme="dark"] .location-picker-shell .leaflet-control-zoom a { border-color: #374151; }
[data-theme="dark"] .location-picker-shell .leaflet-popup-content-wrapper,
[data-theme="dark"] .location-picker-shell .leaflet-popup-tip { background: #f8fafc; }

@media (max-width: 620px) {
  .location-picker-map { height: 290px; }
  .location-picker-help { align-items: stretch; flex-direction: column; }
  .location-picker-help button { width: 100%; }
  .coordinate-strip { align-items: flex-start; flex-direction: column; gap: 0.2rem; }
}
</style>
