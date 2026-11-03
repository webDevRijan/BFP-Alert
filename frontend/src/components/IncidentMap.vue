<template>
  <div class="incident-map-shell" :class="{ 'has-routing': enableRouting }">
    <div
      v-if="loading"
      class="incident-map-skeleton"
      aria-label="Loading incident map"
    >
      <div class="map-shimmer"></div>
      <div class="skeleton-pin pin-a"></div>
      <div class="skeleton-pin pin-b"></div>
      <div class="skeleton-pin pin-c"></div>
    </div>

    <div v-show="!loading" ref="mapEl" class="incident-map-canvas"></div>

    <div
      v-if="!loading && showLegend"
      class="incident-map-legend"
      aria-label="Incident status legend"
    >
      <strong>{{ t("map.status") }}</strong>
      <span v-for="item in legend" :key="item.status">
        <i :style="{ backgroundColor: item.color }"></i>{{ item.label }}
      </span>
    </div>

    <div v-if="!loading && enableRouting" class="routing-controls">
      <button
        v-if="!routeRoutes.length"
        type="button"
        class="routing-primary"
        :disabled="routing || !routingTarget"
        @click="buildRoute"
      >
        <Navigation :size="16" />
        {{ routing ? t("map.findingRoute") : t("map.routeFromLocation") }}
      </button>

      <template v-else>
        <button
          type="button"
          class="routing-secondary"
          :disabled="routing"
          @click="buildRoute"
        >
          <RefreshCw :size="15" /> {{ t("map.refreshRoute") }}
        </button>
        <button type="button" class="routing-secondary" @click="clearRoute">
          <X :size="15" /> {{ t("map.clear") }}
        </button>
      </template>
    </div>

    <aside
      v-if="
        !loading &&
        enableRouting &&
        (routing || routeError || routeRoutes.length)
      "
      class="route-panel"
    >
      <div class="route-panel-head">
        <div>
          <span class="route-eyebrow">{{ t("map.responseNavigation") }}</span>
          <strong>{{ t("map.suggestedRoute") }}</strong>
        </div>
        <LoaderCircle v-if="routing" :size="18" class="route-spinner" />
      </div>

      <p v-if="routeError" class="route-error">{{ routeError }}</p>

      <template v-else-if="routeRoutes.length">
        <div class="route-options">
          <button
            v-for="(route, index) in routeRoutes"
            :key="`${route.distance}-${route.duration}-${index}`"
            type="button"
            :class="['route-option', { active: selectedRouteIndex === index }]"
            @click="selectRoute(index)"
          >
            <span>{{
              index === 0 ? t("map.fastest") : t("map.alternative", { index })
            }}</span>
            <strong
              >{{ formatDistance(route.distance) }} ·
              {{ formatDuration(route.duration) }}</strong
            >
          </button>
        </div>

        <div class="route-meta">
          <span><LocateFixed :size="14" /> {{ t("map.gpsUsedOnce") }}</span>
          <span><Flame :size="14" /> {{ routingTargetLabel }}</span>
        </div>

        <details v-if="selectedRouteSteps.length" class="route-directions">
          <summary>{{ t("map.turnDirections") }}</summary>
          <ol>
            <li
              v-for="(step, index) in selectedRouteSteps"
              :key="`${index}-${step.name}`"
            >
              <span>{{ instructionForStep(step, index) }}</span>
              <small>{{ formatDistance(step.distance) }}</small>
            </li>
          </ol>
        </details>

        <p class="route-advisory">
          {{ t("map.routeAdvisory") }}
        </p>
      </template>
    </aside>
  </div>
</template>

<script setup>
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  ref,
  watch,
} from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import { useI18n } from "../composables/useI18n";
import {
  Flame,
  LoaderCircle,
  LocateFixed,
  Navigation,
  RefreshCw,
  X,
} from "lucide-vue-next";

const props = defineProps({
  incidents: { type: Array, default: () => [] },
  center: { type: Object, default: () => ({ lat: 13.3233, lng: 121.3028 }) },
  zoom: { type: Number, default: 13 },
  mapView: { type: String, default: "street" },
  showLegend: { type: Boolean, default: true },
  loading: { type: Boolean, default: false },
  showPopupAction: { type: Boolean, default: false },
  popupActionLabel: { type: String, default: "View incident details" },
  enableRouting: { type: Boolean, default: false },
  routingIncidentId: { type: [Number, String], default: null },
});

const emit = defineEmits(["select", "route-error", "route-ready"]);

const messages = {
  en: {
    "map.status": "Status",
    "map.active": "Active",
    "map.assigned": "Assigned",
    "map.responding": "Responding",
    "map.contained": "Contained",
    "map.resolved": "Resolved",
    "map.draftUnverified": "Draft / Unverified",
    "map.unverified": "Unverified",
    "map.pendingVerification": "Pending verification",
    "map.underReview": "Under review",
    "map.needsInformation": "Needs information",
    "map.activeVerified": "Active / Verified",
    "map.onScene": "On scene",
    "map.cancelled": "Cancelled",
    "map.incident": "Incident",
    "map.fireIncident": "Fire incident",
    "map.incidentLocation": "Incident location",
    "map.priorityNotSet": "Priority not set",
    "map.priority": "Priority",
    "map.priorityValue": "{value} priority",
    "map.station": "Station",
    "map.notAssigned": "Not assigned",
    "map.lastUpdate": "Last update",
    "map.updateUnavailable": "Update time unavailable",
    "map.findingRoute": "Finding route...",
    "map.routeFromLocation": "Route from my location",
    "map.refreshRoute": "Refresh route",
    "map.clear": "Clear",
    "map.responseNavigation": "Response navigation",
    "map.suggestedRoute": "Suggested driving route",
    "map.fastest": "Fastest",
    "map.alternative": "Alternative {index}",
    "map.gpsUsedOnce": "Live browser GPS used once",
    "map.turnDirections": "Turn-by-turn directions",
    "map.routeAdvisory":
      "Suggested route only. Road closures, smoke, flooding, traffic, and BFP operational judgment may require another path.",
  },
  fil: {
    "map.status": "Status",
    "map.active": "Active",
    "map.assigned": "Assigned",
    "map.responding": "Responding",
    "map.contained": "Contained",
    "map.resolved": "Resolved",
    "map.draftUnverified": "Draft / Hindi beripikado",
    "map.unverified": "Hindi beripikado",
    "map.pendingVerification": "Naghihintay ng verification",
    "map.underReview": "Sinusuri",
    "map.needsInformation": "Kailangan ng impormasyon",
    "map.activeVerified": "Active / Beripikado",
    "map.onScene": "Nasa lugar",
    "map.cancelled": "Kinansela",
    "map.incident": "Insidente",
    "map.fireIncident": "Fire incident",
    "map.incidentLocation": "Lokasyon ng insidente",
    "map.priorityNotSet": "Walang nakatakdang priority",
    "map.priority": "Priority",
    "map.priorityValue": "{value} priority",
    "map.station": "Istasyon",
    "map.notAssigned": "Hindi pa naka-assign",
    "map.lastUpdate": "Huling update",
    "map.updateUnavailable": "Walang update time",
    "map.findingRoute": "Hinahanap ang ruta...",
    "map.routeFromLocation": "Ruta mula sa lokasyon ko",
    "map.refreshRoute": "I-refresh ang ruta",
    "map.clear": "I-clear",
    "map.responseNavigation": "Response navigation",
    "map.suggestedRoute": "Iminungkahing driving route",
    "map.fastest": "Pinakamabilis",
    "map.alternative": "Alternatibo {index}",
    "map.gpsUsedOnce": "Isang beses ginamit ang live browser GPS",
    "map.turnDirections": "Sunod-sunod na direksyon",
    "map.routeAdvisory":
      "Mungkahi lamang ang ruta. Maaaring kailanganing baguhin ang daan dahil sa road closure, usok, baha, traffic, o operational judgment ng BFP.",
  },
};

const { t, locale } = useI18n(messages);

const mapEl = ref(null);
const routing = ref(false);
const routeError = ref("");
const routeRoutes = ref([]);
const selectedRouteIndex = ref(0);
const currentPosition = ref(null);

let map = null;
let markerLayer = null;
let routeLayer = null;
let currentLocationLayer = null;
let baseTileLayer = null;
let resizeObserver = null;

const legend = computed(() => [
  { status: "verified", label: t("map.active"), color: "#dc2626" },
  { status: "assigned", label: t("map.assigned"), color: "#eab308" },
  { status: "responding", label: t("map.responding"), color: "#f97316" },
  { status: "contained", label: t("map.contained"), color: "#2563eb" },
  { status: "resolved", label: t("map.resolved"), color: "#16a34a" },
]);

const routingTarget = computed(() => {
  if (!props.incidents.length) return null;
  if (props.routingIncidentId != null) {
    return (
      props.incidents.find(
        (item) => String(item.id) === String(props.routingIncidentId),
      ) || props.incidents[0]
    );
  }
  return props.incidents[0];
});

const routingTargetLabel = computed(() => {
  const incident = routingTarget.value;
  return incident?.incident_number || incident?.title || t("map.fireIncident");
});

const selectedRoute = computed(
  () => routeRoutes.value[selectedRouteIndex.value] || null,
);
const selectedRouteSteps = computed(
  () => selectedRoute.value?.legs?.flatMap((leg) => leg.steps || []) || [],
);

function normalizeStatus(status) {
  return String(status || "")
    .trim()
    .toLowerCase();
}

function markerColor(status) {
  const normalized = normalizeStatus(status);
  if (["draft", "unverified", "cancelled"].includes(normalized))
    return "#64748b";
  if (
    ["pending", "under_review", "needs_information", "assigned"].includes(
      normalized,
    )
  )
    return "#eab308";
  if (["responding", "on_scene"].includes(normalized)) return "#f97316";
  if (normalized === "contained") return "#2563eb";
  if (normalized === "resolved") return "#16a34a";
  return "#dc2626";
}

function statusLabel(status) {
  const normalized = normalizeStatus(status);
  const labels = {
    draft: t("map.draftUnverified"),
    unverified: t("map.unverified"),
    pending: t("map.pendingVerification"),
    under_review: t("map.underReview"),
    needs_information: t("map.needsInformation"),
    verified: t("map.activeVerified"),
    assigned: t("map.assigned"),
    responding: t("map.responding"),
    on_scene: t("map.onScene"),
    contained: t("map.contained"),
    resolved: t("map.resolved"),
    cancelled: t("map.cancelled"),
  };
  return labels[normalized] || t("map.incident");
}

function firePinIcon(status) {
  const color = markerColor(status);
  return L.divIcon({
    className: "bfp-incident-marker-shell",
    html: `
      <div class="bfp-incident-fire-pin" style="--pin-color:${color}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M12.7 2.2c.5 2.4-.3 4.1-1.5 5.5-.8.9-1.5 1.8-1.5 3.1 0 .7.3 1.4.8 1.9-.1-1.3.5-2.6 1.6-3.4.2 1.8 1.6 2.8 2.5 3.9.8.9 1.3 2 1.3 3.3 0 2.8-2.2 5-5 5s-5-2.2-5-5c0-2.1 1.2-3.6 2.5-5 1.8-2 3.8-4.1 4.3-9.3Z" fill="currentColor"/>
        </svg>
      </div>
    `,
    iconSize: [40, 48],
    iconAnchor: [20, 45],
    popupAnchor: [0, -39],
  });
}

function responderIcon() {
  return L.divIcon({
    className: "bfp-responder-marker-shell",
    html: `<div class="bfp-responder-marker"><span></span></div>`,
    iconSize: [28, 28],
    iconAnchor: [14, 14],
  });
}

function getCoordinates(item) {
  const lat = Number(item?.location?.latitude ?? item?.latitude ?? item?.lat);
  const lng = Number(item?.location?.longitude ?? item?.longitude ?? item?.lng);
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
  return { lat, lng };
}

function locationLabel(item) {
  if (typeof item?.location === "string") return item.location;
  return (
    item?.location?.address ||
    item?.address ||
    item?.location?.barangay ||
    item?.barangay ||
    item?.location?.landmark ||
    item?.landmark ||
    t("map.incidentLocation")
  );
}

function priorityLabel(item) {
  const value = item?.priority || item?.severity || item?.severity_reported;
  return value
    ? t("map.priorityValue", {
        value: `${String(value).charAt(0).toUpperCase()}${String(value).slice(1)}`,
      })
    : t("map.priorityNotSet");
}

function formatUpdated(item) {
  const value = item?.updated_at || item?.created_at || item?.verified_at;
  if (!value) return t("map.updateUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("map.updateUnavailable");
  const datePart = new Intl.DateTimeFormat(locale.value, {
    month: "long",
    day: "numeric",
  }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);
  return `${datePart}, ${timePart}`;
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function popupNode(item) {
  const color = markerColor(item.status);
  const wrapper = document.createElement("div");
  wrapper.className = "bfp-incident-popup";
  wrapper.innerHTML = `
    <div class="bfp-incident-popup__topline">
      <span>${escapeHtml(item.incident_number || item.reference_number || t("map.incident"))}</span>
      <span class="bfp-incident-popup__status"><i style="background:${color}"></i>${escapeHtml(statusLabel(item.status || item.verification_status))}</span>
    </div>
    <strong class="bfp-incident-popup__title">${escapeHtml(item.title || item.incident_type || t("map.fireIncident"))}</strong>
    <div class="bfp-incident-popup__location">${escapeHtml(locationLabel(item))}</div>
    <div class="bfp-incident-popup__grid">
      <div><span>${escapeHtml(t("map.priority"))}</span><strong>${escapeHtml(priorityLabel(item))}</strong></div>
      <div><span>${escapeHtml(t("map.station"))}</span><strong>${escapeHtml(item?.station?.name || t("map.notAssigned"))}</strong></div>
      <div class="wide"><span>${escapeHtml(t("map.lastUpdate"))}</span><strong>${escapeHtml(formatUpdated(item))}</strong></div>
    </div>
  `;

  if (props.showPopupAction) {
    const button = document.createElement("button");
    button.type = "button";
    button.className = "bfp-incident-popup__action";
    button.textContent = props.popupActionLabel;
    button.addEventListener("click", () => emit("select", item));
    wrapper.appendChild(button);
  }

  return wrapper;
}

function renderMarkers({ preserveView = false } = {}) {
  if (!map || !markerLayer) return;
  markerLayer.clearLayers();
  const bounds = [];

  for (const incident of props.incidents) {
    const coordinates = getCoordinates(incident);
    if (!coordinates) continue;

    const marker = L.marker([coordinates.lat, coordinates.lng], {
      icon: firePinIcon(incident.status || incident.verification_status),
      keyboard: true,
      riseOnHover: true,
      title:
        incident.title || incident.incident_number || t("map.fireIncident"),
    });

    marker.bindPopup(popupNode(incident), {
      maxWidth: 310,
      minWidth: 235,
      closeButton: true,
      className: "bfp-incident-leaflet-popup",
    });
    marker.addTo(markerLayer);
    bounds.push([coordinates.lat, coordinates.lng]);
  }

  if (preserveView || routeRoutes.value.length) return;
  if (bounds.length === 1) map.setView(bounds[0], 15);
  else if (bounds.length > 1)
    map.fitBounds(bounds, { padding: [46, 46], maxZoom: 15 });
  else map.setView([props.center.lat, props.center.lng], props.zoom);
}

function applyBaseLayer() {
  if (!map) return;

  if (baseTileLayer) {
    map.removeLayer(baseTileLayer);
    baseTileLayer = null;
  }

  if (props.mapView === "terrain") {
    baseTileLayer = L.tileLayer(
      "https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png",
      {
        maxZoom: 17,
        attribution:
          'Map data: &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, SRTM | Map style: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)',
      },
    );
  } else {
    baseTileLayer = L.tileLayer(
      "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
      {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors",
      },
    );
  }

  baseTileLayer.addTo(map);
}

async function initializeMap() {
  if (map || !mapEl.value) return;
  await nextTick();

  map = L.map(mapEl.value, {
    zoomControl: true,
    attributionControl: true,
    scrollWheelZoom: false,
  }).setView([props.center.lat, props.center.lng], props.zoom);

  applyBaseLayer();

  markerLayer = L.featureGroup().addTo(map);
  routeLayer = L.layerGroup().addTo(map);
  currentLocationLayer = L.layerGroup().addTo(map);
  renderMarkers();

  resizeObserver = new ResizeObserver(() =>
    window.setTimeout(() => map?.invalidateSize(), 40),
  );
  resizeObserver.observe(mapEl.value);
  window.setTimeout(() => map?.invalidateSize(), 80);
}

function geolocateOnce() {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error("This browser does not support geolocation."));
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (position) =>
        resolve({
          lat: position.coords.latitude,
          lng: position.coords.longitude,
        }),
      (error) =>
        reject(
          new Error(error.message || "Location permission was not granted."),
        ),
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 15000 },
    );
  });
}

async function buildRoute() {
  const target = getCoordinates(routingTarget.value);
  if (!target) {
    setRouteError("The incident does not have valid routing coordinates.");
    return;
  }

  routing.value = true;
  routeError.value = "";

  try {
    const origin = await geolocateOnce();
    currentPosition.value = origin;

    const base = String(
      import.meta.env.VITE_OSRM_URL || "https://router.project-osrm.org",
    ).replace(/\/$/, "");
    const url = `${base}/route/v1/driving/${origin.lng},${origin.lat};${target.lng},${target.lat}?overview=full&geometries=geojson&steps=true&alternatives=true`;
    const response = await fetch(url, {
      headers: { Accept: "application/json" },
    });
    if (!response.ok)
      throw new Error(`Routing service returned ${response.status}.`);

    const payload = await response.json();
    if (
      payload.code !== "Ok" ||
      !Array.isArray(payload.routes) ||
      !payload.routes.length
    ) {
      throw new Error(
        payload.message || "No drivable route was found to this incident.",
      );
    }

    routeRoutes.value = payload.routes.slice(0, 3);
    selectedRouteIndex.value = 0;
    drawCurrentLocation();
    drawRoutes();
    emit("route-ready", {
      origin,
      destination: target,
      route: routeRoutes.value[0],
      alternatives: routeRoutes.value.length,
    });
  } catch (error) {
    setRouteError(error?.message || "Unable to calculate a response route.");
  } finally {
    routing.value = false;
  }
}

function setRouteError(message) {
  routeError.value = message;
  routeRoutes.value = [];
  routeLayer?.clearLayers();
  emit("route-error", message);
}

function drawCurrentLocation() {
  currentLocationLayer?.clearLayers();
  if (!currentPosition.value || !currentLocationLayer) return;
  L.marker([currentPosition.value.lat, currentPosition.value.lng], {
    icon: responderIcon(),
    title: "Your current location",
    zIndexOffset: 1000,
  })
    .bindTooltip("Responder current location", {
      direction: "top",
      offset: [0, -10],
    })
    .addTo(currentLocationLayer);
}

function routeLatLngs(route) {
  return route?.geometry?.coordinates?.map(([lng, lat]) => [lat, lng]) || [];
}

function drawRoutes() {
  if (!map || !routeLayer || !routeRoutes.value.length) return;
  routeLayer.clearLayers();

  routeRoutes.value.forEach((route, index) => {
    const selected = index === selectedRouteIndex.value;
    const line = L.polyline(routeLatLngs(route), {
      color: selected ? "#dc2626" : "#64748b",
      weight: selected ? 6 : 4,
      opacity: selected ? 0.92 : 0.48,
      dashArray: selected ? null : "9 10",
      lineCap: "round",
      lineJoin: "round",
      interactive: true,
    });
    line.on("click", () => selectRoute(index));
    line.addTo(routeLayer);
  });

  const active = routeLatLngs(selectedRoute.value);
  if (active.length)
    map.fitBounds(L.latLngBounds(active), { padding: [60, 60], maxZoom: 16 });
}

function selectRoute(index) {
  selectedRouteIndex.value = index;
  drawRoutes();
}

function clearRoute() {
  routeRoutes.value = [];
  selectedRouteIndex.value = 0;
  routeError.value = "";
  currentPosition.value = null;
  routeLayer?.clearLayers();
  currentLocationLayer?.clearLayers();
  renderMarkers();
}

function formatDistance(meters) {
  const value = Number(meters || 0);
  if (value < 1000) return `${Math.round(value)} m`;
  return `${(value / 1000).toFixed(value < 10000 ? 1 : 0)} km`;
}

function formatDuration(seconds) {
  const minutes = Math.max(1, Math.round(Number(seconds || 0) / 60));
  if (minutes < 60) return `${minutes} min`;
  const hours = Math.floor(minutes / 60);
  const rest = minutes % 60;
  return rest ? `${hours} hr ${rest} min` : `${hours} hr`;
}

function instructionForStep(step, index) {
  const maneuver = step?.maneuver || {};
  const type = String(maneuver.type || "continue").replaceAll("_", " ");
  const modifier = String(maneuver.modifier || "").replaceAll("_", " ");
  const road = step?.name ? ` onto ${step.name}` : "";

  if (type === "depart") return `Start${road}`;
  if (type === "arrive") return "Arrive at the fire incident location";
  if (type.includes("roundabout")) return `Enter the roundabout${road}`;
  if (type === "turn") return `Turn ${modifier || "ahead"}${road}`;
  if (type === "merge")
    return `Merge ${modifier}${road}`.replace(/\s+/g, " ").trim();
  if (type === "fork") return `Keep ${modifier || "ahead"}${road}`;
  if (type === "new name") return `Continue${road}`;
  if (index === 0) return `Continue${road}`;
  return `${type.charAt(0).toUpperCase()}${type.slice(1)}${modifier ? ` ${modifier}` : ""}${road}`;
}

onMounted(initializeMap);

watch(
  () => props.incidents,
  () => {
    if (props.enableRouting && routeRoutes.value.length) clearRoute();
    renderMarkers();
  },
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

watch(
  () => props.enableRouting,
  (enabled) => {
    if (!enabled) clearRoute();
  },
);

watch(
  () => props.mapView,
  () => {
    applyBaseLayer();
  },
);

onBeforeUnmount(() => {
  resizeObserver?.disconnect();
  map?.remove();
  map = null;
  markerLayer = null;
  routeLayer = null;
  currentLocationLayer = null;
  baseTileLayer = null;
});
</script>

<style>
.incident-map-shell {
  position: relative;
  z-index: 0;
  isolation: isolate;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 18px;
  background: var(--bg-tertiary);
}

.incident-map-canvas,
.incident-map-skeleton {
  width: 100%;
  height: 430px;
}

.incident-map-canvas {
  position: relative;
  z-index: 0;
}

/* Leaflet normally uses pane z-index values in the hundreds. Isolation + this rule
   keeps the entire map below BFP-Alert's sticky headers and custom modals. */
.incident-map-shell .leaflet-map-pane,
.incident-map-shell .leaflet-control-container {
  z-index: 0;
}

.incident-map-legend,
.routing-controls,
.route-panel {
  z-index: 20;
}

.incident-map-legend {
  position: absolute;
  left: 14px;
  bottom: 14px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px 11px;
  max-width: calc(100% - 28px);
  padding: 9px 11px;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: color-mix(in srgb, var(--bg-primary) 92%, transparent);
  color: var(--text-secondary);
  box-shadow: var(--shadow-md);
  backdrop-filter: blur(12px);
  font-size: 0.72rem;
}

.incident-map-legend strong {
  color: var(--text-primary);
}
.incident-map-legend span {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}
.incident-map-legend i {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.bfp-incident-marker-shell,
.bfp-responder-marker-shell {
  background: transparent !important;
  border: 0 !important;
}

.bfp-incident-fire-pin {
  position: relative;
  display: grid;
  place-items: center;
  width: 35px;
  height: 35px;
  border: 3px solid #fff;
  border-radius: 50% 50% 50% 0;
  background: var(--pin-color);
  color: #fff;
  transform: rotate(-45deg);
  box-shadow: 0 5px 15px rgba(15, 23, 42, 0.35);
  transition:
    transform 0.15s ease,
    filter 0.15s ease;
}

.bfp-incident-fire-pin:hover {
  filter: brightness(1.08);
}
.bfp-incident-fire-pin svg {
  width: 18px;
  height: 18px;
  transform: rotate(45deg);
}

.bfp-responder-marker {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  border: 4px solid #fff;
  border-radius: 50%;
  background: #2563eb;
  box-shadow:
    0 0 0 5px rgba(37, 99, 235, 0.2),
    0 4px 12px rgba(15, 23, 42, 0.3);
}
.bfp-responder-marker span {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #fff;
}

.bfp-incident-popup {
  display: flex;
  flex-direction: column;
  gap: 7px;
  color: #0f172a;
}

.bfp-incident-popup__topline {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  color: #991b1b;
  font-size: 0.66rem;
  font-weight: 800;
  letter-spacing: 0.045em;
  text-transform: uppercase;
}

.bfp-incident-popup__status {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #475569;
  text-transform: none;
  letter-spacing: 0;
}
.bfp-incident-popup__status i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}
.bfp-incident-popup__title {
  font-size: 0.94rem;
  line-height: 1.3;
}
.bfp-incident-popup__location {
  color: #64748b;
  font-size: 0.76rem;
  line-height: 1.4;
}
.bfp-incident-popup__grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  padding-top: 3px;
}
.bfp-incident-popup__grid > div {
  padding: 7px;
  border-radius: 8px;
  background: #f8fafc;
}
.bfp-incident-popup__grid .wide {
  grid-column: 1 / -1;
}
.bfp-incident-popup__grid span {
  display: block;
  color: #94a3b8;
  font-size: 0.62rem;
}
.bfp-incident-popup__grid strong {
  display: block;
  margin-top: 1px;
  color: #334155;
  font-size: 0.7rem;
}
.bfp-incident-popup__action {
  width: 100%;
  margin-top: 2px;
  padding: 8px 10px;
  border: 0;
  border-radius: 8px;
  background: #dc2626;
  color: #fff;
  font: inherit;
  font-size: 0.74rem;
  font-weight: 800;
  cursor: pointer;
}

.routing-controls {
  position: absolute;
  top: 12px;
  right: 12px;
  display: flex;
  gap: 7px;
  max-width: calc(100% - 24px);
}

.routing-controls button,
.route-option {
  font: inherit;
  cursor: pointer;
}

.routing-primary,
.routing-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 38px;
  padding: 8px 11px;
  border-radius: 10px;
  font-size: 0.75rem;
  font-weight: 800;
  box-shadow: var(--shadow-sm);
}

.routing-primary {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}
.routing-secondary {
  border: 1px solid var(--border-light);
  background: color-mix(in srgb, var(--bg-primary) 94%, transparent);
  color: var(--text-primary);
  backdrop-filter: blur(10px);
}
.routing-controls button:disabled {
  opacity: 0.6;
  cursor: wait;
}

.route-panel {
  position: absolute;
  top: 60px;
  right: 12px;
  width: min(330px, calc(100% - 24px));
  max-height: 350px;
  overflow: auto;
  padding: 12px;
  border: 1px solid var(--border-light);
  border-radius: 14px;
  background: color-mix(in srgb, var(--bg-primary) 95%, transparent);
  color: var(--text-primary);
  box-shadow: var(--shadow-lg);
  backdrop-filter: blur(14px);
}

.route-panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
}
.route-panel-head > div {
  display: flex;
  flex-direction: column;
  gap: 1px;
}
.route-eyebrow {
  color: #dc2626;
  font-size: 0.62rem;
  font-weight: 850;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}
.route-panel-head strong {
  font-size: 0.86rem;
}
.route-spinner {
  color: #dc2626;
  animation: bfp-route-spin 0.9s linear infinite;
}
.route-error {
  margin: 9px 0 0;
  color: #dc2626;
  font-size: 0.76rem;
  line-height: 1.45;
}

.route-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 6px;
  margin-top: 10px;
}
.route-option {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
  padding: 8px;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  text-align: left;
}
.route-option span {
  color: var(--text-secondary);
  font-size: 0.64rem;
}
.route-option strong {
  font-size: 0.72rem;
}
.route-option.active {
  border-color: rgba(220, 38, 38, 0.55);
  background: rgba(220, 38, 38, 0.08);
}

.route-meta {
  display: grid;
  gap: 4px;
  margin-top: 9px;
  color: var(--text-secondary);
  font-size: 0.68rem;
}
.route-meta span {
  display: flex;
  align-items: center;
  gap: 5px;
}

.route-directions {
  margin-top: 9px;
  border-top: 1px solid var(--border-light);
  padding-top: 8px;
}
.route-directions summary {
  cursor: pointer;
  color: var(--text-primary);
  font-size: 0.73rem;
  font-weight: 800;
}
.route-directions ol {
  display: grid;
  gap: 5px;
  max-height: 140px;
  overflow: auto;
  margin: 8px 0 0;
  padding-left: 1.15rem;
}
.route-directions li {
  padding-right: 4px;
  color: var(--text-secondary);
  font-size: 0.68rem;
  line-height: 1.4;
}
.route-directions li small {
  display: block;
  color: var(--text-tertiary);
}
.route-advisory {
  margin: 9px 0 0;
  padding-top: 8px;
  border-top: 1px solid var(--border-light);
  color: var(--text-secondary);
  font-size: 0.64rem;
  line-height: 1.45;
}

.incident-map-skeleton {
  position: relative;
  overflow: hidden;
  background:
    linear-gradient(
      25deg,
      transparent 48%,
      var(--border-light) 49%,
      var(--border-light) 51%,
      transparent 52%
    ),
    linear-gradient(
      -24deg,
      transparent 47%,
      var(--border-light) 48%,
      var(--border-light) 50%,
      transparent 51%
    ),
    var(--bg-tertiary);
}
.map-shimmer {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    90deg,
    transparent,
    color-mix(in srgb, var(--bg-primary) 55%, transparent),
    transparent
  );
  transform: translateX(-100%);
  animation: bfp-map-shimmer 1.35s linear infinite;
}
.skeleton-pin {
  position: absolute;
  width: 24px;
  height: 24px;
  border-radius: 50% 50% 50% 0;
  transform: rotate(-45deg);
  background: var(--border-color);
}
.pin-a {
  top: 34%;
  left: 28%;
}
.pin-b {
  top: 48%;
  left: 57%;
}
.pin-c {
  top: 27%;
  left: 74%;
}

[data-theme="dark"] .incident-map-shell .leaflet-tile {
  filter: brightness(0.72) invert(1) contrast(1.1) hue-rotate(180deg)
    saturate(0.65);
}
[data-theme="dark"] .incident-map-shell .leaflet-control-zoom a,
[data-theme="dark"] .incident-map-shell .leaflet-control-attribution {
  background: #1f2937;
  color: #d1d5db;
}
[data-theme="dark"] .incident-map-shell .leaflet-control-zoom a {
  border-color: #374151;
}
[data-theme="dark"] .incident-map-shell .leaflet-popup-content-wrapper,
[data-theme="dark"] .incident-map-shell .leaflet-popup-tip {
  background: #f8fafc;
}

@keyframes bfp-map-shimmer {
  to {
    transform: translateX(100%);
  }
}
@keyframes bfp-route-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 720px) {
  .incident-map-canvas,
  .incident-map-skeleton {
    height: 370px;
  }
  .incident-map-legend {
    right: 12px;
    left: 12px;
    bottom: 12px;
  }
  .route-panel {
    top: 58px;
    max-height: 260px;
  }
}

@media (max-width: 520px) {
  .incident-map-canvas,
  .incident-map-skeleton {
    height: 350px;
  }
  .routing-controls {
    left: 10px;
    right: 10px;
  }
  .routing-controls button {
    flex: 1;
  }
  .route-panel {
    left: 10px;
    right: 10px;
    width: auto;
  }
}

@media (prefers-reduced-motion: reduce) {
  .map-shimmer,
  .route-spinner {
    animation: none;
  }
}
</style>
