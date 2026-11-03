<template>
  <div class="public-fire-map">
    <div v-if="loading" class="public-fire-map__skeleton" aria-label="Loading incident map">
      <div class="map-skeleton-shimmer"></div>
      <div class="map-skeleton-pin pin-one"></div>
      <div class="map-skeleton-pin pin-two"></div>
      <div class="map-skeleton-pin pin-three"></div>
    </div>

    <div v-show="!loading" ref="mapElement" class="public-fire-map__canvas"></div>

    <div v-if="!loading && !incidents.length" class="public-fire-map__empty" role="status">
      <strong>No verified incidents on the map</strong>
      <span>New incidents will appear after BFP verification.</span>
    </div>

    <div v-if="!loading" class="public-fire-map__floating-legend" aria-label="Incident status legend">
      <span class="legend-title">Status</span>
      <span v-for="item in legend" :key="item.status" class="legend-item">
        <i class="legend-dot" :style="{ backgroundColor: item.color }"></i>
        {{ item.label }}
      </span>
    </div>
  </div>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const props = defineProps({
  incidents: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
  center: {
    type: Object,
    default: () => ({ lat: 13.3233, lng: 121.3028 }),
  },
  zoom: {
    type: Number,
    default: 12,
  },
});

const emit = defineEmits(["select"]);

const mapElement = ref(null);
let map = null;
let markerLayer = null;
let resizeObserver = null;

const legend = [
  { status: "verified", label: "Active", color: "#dc2626" },
  { status: "dispatching", label: "Dispatching", color: "#7c3aed" },
  { status: "assigned", label: "Assigned", color: "#eab308" },
  { status: "responding", label: "Responding", color: "#f97316" },
  { status: "contained", label: "Contained", color: "#2563eb" },
  { status: "resolved", label: "Resolved", color: "#16a34a" },
];

function markerColor(status) {
  const normalized = String(status || "").toLowerCase();

  if (normalized === "dispatching") return "#7c3aed";
  if (normalized === "assigned") return "#eab308";
  if (["responding", "on_scene"].includes(normalized)) return "#f97316";
  if (normalized === "contained") return "#2563eb";
  if (normalized === "resolved") return "#16a34a";
  return "#dc2626";
}

function statusLabel(status) {
  const normalized = String(status || "verified").toLowerCase();
  const labels = {
    verified: "Active",
    dispatching: "Dispatching",
    assigned: "Assigned",
    responding: "Responding",
    on_scene: "On Scene",
    contained: "Contained",
    resolved: "Resolved",
  };

  return labels[normalized] || "Active";
}

function firePinIcon(status) {
  const color = markerColor(status);

  return L.divIcon({
    className: "bfp-fire-marker-shell",
    html: `
      <div class="bfp-fire-pin" style="--pin-color:${color}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M12.7 2.2c.5 2.4-.3 4.1-1.5 5.5-.8.9-1.5 1.8-1.5 3.1 0 .7.3 1.4.8 1.9-.1-1.3.5-2.6 1.6-3.4.2 1.8 1.6 2.8 2.5 3.9.8.9 1.3 2 1.3 3.3 0 2.8-2.2 5-5 5s-5-2.2-5-5c0-2.1 1.2-3.6 2.5-5 1.8-2 3.8-4.1 4.3-9.3Z" fill="currentColor"/>
        </svg>
      </div>
    `,
    iconSize: [38, 46],
    iconAnchor: [19, 43],
    popupAnchor: [0, -38],
  });
}

function getCoordinates(incident) {
  const lat = Number(
    incident?.location?.latitude ??
      incident?.latitude ??
      incident?.lat,
  );
  const lng = Number(
    incident?.location?.longitude ??
      incident?.longitude ??
      incident?.lng,
  );

  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
  return { lat, lng };
}

function locationLabel(incident) {
  if (typeof incident?.location === "string") return incident.location;

  return (
    incident?.location?.barangay ||
    incident?.barangay ||
    incident?.location?.address ||
    incident?.address ||
    "Approximate incident location"
  );
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function renderMarkers() {
  if (!map || !markerLayer) return;

  markerLayer.clearLayers();
  const bounds = [];

  for (const incident of props.incidents) {
    const coordinates = getCoordinates(incident);
    if (!coordinates) continue;

    const marker = L.marker([coordinates.lat, coordinates.lng], {
      icon: firePinIcon(incident.status),
      keyboard: true,
      title: incident.title || incident.incident_number || "Fire incident",
    });

    const title = escapeHtml(
      incident.title || incident.incident_type || "Fire Incident",
    );
    const location = escapeHtml(locationLabel(incident));
    const status = escapeHtml(statusLabel(incident.status));
    const reference = escapeHtml(incident.incident_number || "Verified incident");
    const color = markerColor(incident.status);

    marker.bindPopup(`
      <div class="bfp-map-popup">
        <div class="bfp-map-popup__eyebrow">${reference}</div>
        <strong class="bfp-map-popup__title">${title}</strong>
        <span class="bfp-map-popup__location">${location}</span>
        <span class="bfp-map-popup__status" style="--status-color:${color}">
          <i></i>${status}
        </span>
      </div>
    `);

    marker.on("click", () => emit("select", incident));
    marker.addTo(markerLayer);
    bounds.push([coordinates.lat, coordinates.lng]);
  }

  if (bounds.length === 1) {
    map.setView(bounds[0], 14);
  } else if (bounds.length > 1) {
    map.fitBounds(bounds, {
      padding: [45, 45],
      maxZoom: 14,
    });
  } else {
    map.setView([props.center.lat, props.center.lng], props.zoom);
  }
}

async function initializeMap() {
  if (map || !mapElement.value) return;

  await nextTick();

  map = L.map(mapElement.value, {
    zoomControl: true,
    attributionControl: true,
    scrollWheelZoom: false,
  }).setView([props.center.lat, props.center.lng], props.zoom);

  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: "&copy; OpenStreetMap contributors",
  }).addTo(map);

  markerLayer = L.featureGroup().addTo(map);
  renderMarkers();

  resizeObserver = new ResizeObserver(() => {
    window.setTimeout(() => map?.invalidateSize(), 40);
  });
  resizeObserver.observe(mapElement.value);

  window.setTimeout(() => map?.invalidateSize(), 80);
}

onMounted(initializeMap);

watch(
  () => props.incidents,
  () => renderMarkers(),
  { deep: true },
);

watch(
  () => props.loading,
  async (loading) => {
    if (!loading) {
      await nextTick();
      await initializeMap();
      map?.invalidateSize();
      renderMarkers();
    }
  },
);

onBeforeUnmount(() => {
  resizeObserver?.disconnect();
  map?.remove();
  map = null;
  markerLayer = null;
});
</script>

<style>
.public-fire-map {
  position: relative;
  z-index: 0;
  isolation: isolate;
  min-height: 430px;
  overflow: hidden;
  border-radius: 18px;
  background: var(--bg-tertiary);
}

.public-fire-map__canvas,
.public-fire-map__skeleton {
  width: 100%;
  height: 430px;
}

.public-fire-map__canvas {
  position: relative;
  z-index: 0;
}

.public-fire-map__empty {
  position: absolute;
  z-index: 10;
  top: 50%;
  left: 50%;
  display: flex;
  width: min(290px, calc(100% - 32px));
  flex-direction: column;
  gap: 4px;
  padding: 13px 15px;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: color-mix(in srgb, var(--bg-primary) 94%, transparent);
  color: var(--text-primary);
  box-shadow: var(--shadow-md);
  text-align: center;
  transform: translate(-50%, -50%);
  pointer-events: none;
}

.public-fire-map__empty strong { font-size: 0.82rem; }
.public-fire-map__empty span { color: var(--text-secondary); font-size: 0.7rem; }

/* Keep all Leaflet panes/controls trapped below the app header. */
.public-fire-map .leaflet-map-pane,
.public-fire-map .leaflet-control-container {
  z-index: 0;
}

.public-fire-map__skeleton {
  position: relative;
  overflow: hidden;
  background:
    linear-gradient(25deg, transparent 48%, var(--border-light) 49%, var(--border-light) 51%, transparent 52%),
    linear-gradient(-24deg, transparent 47%, var(--border-light) 48%, var(--border-light) 50%, transparent 51%),
    var(--bg-tertiary);
}

.map-skeleton-shimmer {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    90deg,
    transparent,
    color-mix(in srgb, var(--bg-primary) 55%, transparent),
    transparent
  );
  transform: translateX(-100%);
  animation: map-shimmer 1.35s linear infinite;
}

.map-skeleton-pin {
  position: absolute;
  width: 24px;
  height: 24px;
  border-radius: 50% 50% 50% 0;
  transform: rotate(-45deg);
  background: var(--border-color);
}

.pin-one { top: 34%; left: 28%; }
.pin-two { top: 48%; left: 57%; }
.pin-three { top: 27%; left: 74%; }

.public-fire-map__floating-legend {
  position: absolute;
  z-index: 20;
  left: 14px;
  bottom: 14px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px 12px;
  padding: 10px 12px;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: color-mix(in srgb, var(--bg-primary) 92%, transparent);
  color: var(--text-secondary);
  box-shadow: var(--shadow-md);
  backdrop-filter: blur(12px);
  font-size: 0.73rem;
}

.legend-title {
  color: var(--text-primary);
  font-weight: 800;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.bfp-fire-marker-shell {
  background: transparent !important;
  border: 0 !important;
}

.bfp-fire-pin {
  position: relative;
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border: 3px solid #ffffff;
  border-radius: 50% 50% 50% 0;
  background: var(--pin-color);
  color: #ffffff;
  transform: rotate(-45deg);
  box-shadow: 0 5px 14px rgba(15, 23, 42, 0.34);
}

.bfp-fire-pin svg {
  width: 17px;
  height: 17px;
  transform: rotate(45deg);
}

.bfp-map-popup {
  display: flex;
  flex-direction: column;
  min-width: 190px;
  gap: 5px;
  padding: 2px;
  color: #0f172a;
}

.bfp-map-popup__eyebrow {
  color: #991b1b;
  font-size: 0.66rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.bfp-map-popup__title {
  font-size: 0.88rem;
}

.bfp-map-popup__location {
  color: #64748b;
  font-size: 0.76rem;
}

.bfp-map-popup__status {
  display: inline-flex;
  align-items: center;
  width: fit-content;
  gap: 5px;
  margin-top: 2px;
  font-size: 0.72rem;
  font-weight: 750;
}

.bfp-map-popup__status i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--status-color);
}

[data-theme="dark"] .public-fire-map .leaflet-tile {
  filter: brightness(0.72) invert(1) contrast(1.1) hue-rotate(180deg) saturate(0.65);
}

[data-theme="dark"] .public-fire-map .leaflet-control-zoom a,
[data-theme="dark"] .public-fire-map .leaflet-control-attribution {
  background: #1f2937;
  color: #d1d5db;
}

[data-theme="dark"] .public-fire-map .leaflet-control-zoom a {
  border-color: #374151;
}

[data-theme="dark"] .public-fire-map .leaflet-popup-content-wrapper,
[data-theme="dark"] .public-fire-map .leaflet-popup-tip {
  background: #f8fafc;
}

@keyframes map-shimmer {
  to { transform: translateX(100%); }
}

@media (max-width: 720px) {
  .public-fire-map,
  .public-fire-map__canvas,
  .public-fire-map__skeleton {
    min-height: 360px;
    height: 360px;
  }

  .public-fire-map__floating-legend {
    right: 12px;
    left: 12px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .map-skeleton-shimmer { animation: none; }
}
</style>
