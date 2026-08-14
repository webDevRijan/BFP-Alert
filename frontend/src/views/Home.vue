<template>
  <MainLayout>
    <main class="bfp-home">
      <!-- HERO: mirrors the supplied reference design -->
      <section class="home-hero">
        <img
          :src="heroImage"
          class="home-hero__photo"
          alt="Bureau of Fire Protection fire truck mockup"
        />
        <div class="home-hero__veil"></div>

        <div class="home-hero__content">
          <span class="home-pill">
            <span class="home-pill__dot"></span>
            Real-time fire reporting and response
          </span>

          <h1>
            Sa bawat ulat,<br />
            may buhay na<br />
            <span>naililigtas.</span>
          </h1>

          <p class="home-hero__description">
            BFP-Alert is a web and mobile platform that helps citizens report
            fire incidents faster and helps the Bureau of Fire Protection
            respond with better information.
          </p>

          <div class="home-hero__actions">
            <router-link to="/report" class="home-btn home-btn--primary">
              <FileWarning :size="17" />
              Report Incident
            </router-link>

            <button
              type="button"
              class="home-btn home-btn--outline"
              @click="openEmergencyCallModal"
            >
              <Phone :size="17" />
              Call 911
            </button>
          </div>

          <div class="home-capabilities">
            <span><MapPin :size="15" /> GPS Location</span>
            <span><Camera :size="15" /> Photo or Video</span>
            <span><MessageCircle :size="15" /> Chatbot Guidance</span>
            <span><Radio :size="15" /> Live Updates</span>
          </div>
        </div>
      </section>

      <!-- STATS -->
      <section class="home-stats" aria-label="Public incident statistics">
        <template v-if="loading">
          <article v-for="n in 4" :key="`stat-${n}`" class="home-stat-card home-skeleton-card">
            <div class="home-skeleton home-skeleton--icon"></div>
            <div class="home-skeleton-copy">
              <div class="home-skeleton home-skeleton--number"></div>
              <div class="home-skeleton home-skeleton--line"></div>
            </div>
          </article>
        </template>

        <template v-else>
          <article class="home-stat-card">
            <span class="home-stat-icon"><Flame :size="20" /></span>
            <div>
              <strong>{{ publicStats.active }}</strong>
              <h2>Active Incidents</h2>
              <p>Currently being monitored</p>
            </div>
          </article>

          <article class="home-stat-card">
            <span class="home-stat-icon"><ShieldCheck :size="20" /></span>
            <div>
              <strong>{{ publicStats.verified }}</strong>
              <h2>Verified Incidents</h2>
              <p>Visible on the public feed</p>
            </div>
          </article>

          <article class="home-stat-card">
            <span class="home-stat-icon"><CircleCheck :size="20" /></span>
            <div>
              <strong>{{ publicStats.resolved }}</strong>
              <h2>Resolved Incidents</h2>
              <p>Successfully closed by BFP</p>
            </div>
          </article>

          <article class="home-stat-card">
            <span class="home-stat-icon"><Clock3 :size="20" /></span>
            <div>
              <strong>{{ publicStats.responding }}</strong>
              <h2>Responding Now</h2>
              <p>Responder activity in progress</p>
            </div>
          </article>
        </template>
      </section>

      <!-- RECENT + QUICK ACTIONS -->
      <section class="home-dashboard-grid">
        <article class="home-panel home-recent-panel">
          <header class="home-panel__header">
            <h2>Recent Incidents</h2>
            <button type="button" class="home-mini-button" @click="scrollToMap">
              View Map
              <ArrowRight :size="14" />
            </button>
          </header>

          <div v-if="loading" class="home-incident-list">
            <div v-for="n in 5" :key="`row-${n}`" class="home-incident-row home-incident-row--skeleton">
              <span class="home-skeleton home-skeleton--round"></span>
              <div class="home-skeleton-copy">
                <div class="home-skeleton home-skeleton--wide"></div>
                <div class="home-skeleton home-skeleton--medium"></div>
              </div>
            </div>
          </div>

          <div v-else-if="recentIncidents.length" class="home-incident-list">
            <button
              v-for="incident in recentIncidents"
              :key="incident.id"
              type="button"
              class="home-incident-row"
              @click="focusIncidentOnMap(incident)"
            >
              <span class="home-incident-flame">
                <Flame :size="15" />
              </span>

              <span class="home-incident-main">
                <strong>{{ incident.title }}</strong>
                <small>{{ incident.locationText }}</small>
              </span>

              <span class="home-incident-time">{{ formatTimeAgo(incident.updatedAt) }}</span>
              <span class="home-status-chip" :class="statusChipClass(incident.status)">
                {{ statusLabel(incident.status) }}
              </span>
            </button>
          </div>

          <div v-else class="home-empty-state">
            <ShieldCheck :size="30" />
            <strong>No verified incidents to display</strong>
            <p>Public incidents will appear here after BFP verification.</p>
          </div>
        </article>

        <article class="home-panel home-actions-panel">
          <header class="home-panel__header">
            <h2>Quick Actions</h2>
          </header>

          <div class="home-quick-grid">
            <router-link to="/report" class="home-quick-card">
              <span class="home-quick-icon"><FileWarning :size="23" /></span>
              <strong>Report Incident</strong>
              <p>Submit a new fire incident report</p>
            </router-link>

            <button type="button" class="home-quick-card" @click="scrollToMap">
              <span class="home-quick-icon"><MapPinned :size="23" /></span>
              <strong>View Map</strong>
              <p>See verified fire incidents on the map</p>
            </button>

            <button type="button" class="home-quick-card" @click="showSafetyTips">
              <span class="home-quick-icon"><MessageCircle :size="23" /></span>
              <strong>Safety Tips</strong>
              <p>Learn essential fire safety guidance</p>
            </button>

            <button
              type="button"
              class="home-quick-card"
              @click="openEmergencyCallModal"
            >
              <span class="home-quick-icon"><Phone :size="23" /></span>
              <strong>Emergency</strong>
              <p>Quick access to emergency 911 calling</p>
            </button>
          </div>
        </article>
      </section>

      <!-- PUBLIC FIRE MAP -->
      <section id="public-fire-map" class="home-map-section">
        <header class="home-map-heading">
          <div>
            <span class="home-section-kicker">
              <span class="home-live-dot"></span>
              Guest fire incident map
            </span>
            <h2>Live Fire Incident Map</h2>
            <p>
              Guests can view BFP-verified incidents using approximate public
              locations. Pin colors show the current response status.
            </p>
          </div>

          <span class="home-data-badge" :class="{ 'home-data-badge--demo': usingDemoData }">
            {{ usingDemoData ? "Demo map data" : "Public verified data" }}
          </span>
        </header>

        <div class="home-map-card">
          <PublicIncidentMap
            :incidents="mapIncidents"
            :loading="loading"
            @select="selectedMapIncident = $event"
          />

          <aside class="home-map-sidebar">
            <div class="home-map-sidebar__top">
              <h3>Incident Status</h3>
              <p>Only BFP-verified incidents are intended for the public map.</p>
            </div>

            <div class="home-map-status-list">
              <div v-for="item in mapLegend" :key="item.label" class="home-map-status-item">
                <span class="home-map-status-pin" :style="{ '--legend-color': item.color }">
                  <Flame :size="12" />
                </span>
                <div>
                  <strong>{{ item.label }}</strong>
                  <small>{{ item.description }}</small>
                </div>
              </div>
            </div>

            <div v-if="selectedMapIncident" class="home-selected-incident">
              <span>Selected Incident</span>
              <strong>{{ selectedMapIncident.title }}</strong>
              <p>{{ selectedMapIncident.locationText }}</p>
              <span class="home-status-chip" :class="statusChipClass(selectedMapIncident.status)">
                {{ statusLabel(selectedMapIncident.status) }}
              </span>
            </div>

            <div v-else class="home-map-tip">
              <MousePointerClick :size="18" />
              <span>Click a fire pin to view the incident summary.</span>
            </div>
          </aside>
        </div>
      </section>

      <!-- WHY CHOOSE BFP-ALERT -->
      <section class="home-benefits">
        <h2>Why Choose BFP-Alert?</h2>

        <div class="home-benefits-grid">
          <article>
            <span class="home-benefit-icon"><Zap :size="21" /></span>
            <div>
              <strong>Fast Reporting</strong>
              <p>Report incidents in seconds with location and supporting evidence.</p>
            </div>
          </article>

          <article>
            <span class="home-benefit-icon"><ShieldCheck :size="21" /></span>
            <div>
              <strong>Real-time Updates</strong>
              <p>Follow verified incident status as BFP response progresses.</p>
            </div>
          </article>

          <article>
            <span class="home-benefit-icon"><Users :size="21" /></span>
            <div>
              <strong>Citizen &amp; BFP Collaboration</strong>
              <p>Connect community reporting with responder coordination.</p>
            </div>
          </article>

          <article>
            <span class="home-benefit-icon"><LockKeyhole :size="21" /></span>
            <div>
              <strong>Secure &amp; Reliable</strong>
              <p>Role-based access and verified public incident information.</p>
            </div>
          </article>
        </div>
      </section>
    </main>

    <ConfirmationModal
      v-model="emergencyCallModalOpen"
      variant="danger"
      title="Call emergency 911?"
      description="Use 911 for an immediate emergency. BFP-Alert reporting does not replace an emergency phone call."
      confirm-text="Call 911"
      cancel-text="Cancel"
      :close-on-overlay="false"
      @confirm="startEmergencyCall"
    />

    <NotificationModal
      v-model="notification.open"
      :variant="notification.variant"
      :title="notification.title"
      :message="notification.message"
      :auto-close-ms="notification.autoCloseMs"
      @close="notification.open = false"
    />
  </MainLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  ArrowRight,
  Camera,
  CircleCheck,
  Clock3,
  FileWarning,
  Flame,
  LockKeyhole,
  MapPin,
  MapPinned,
  MessageCircle,
  MousePointerClick,
  Phone,
  Radio,
  ShieldCheck,
  Users,
  Zap,
} from "lucide-vue-next";
import MainLayout from "../layouts/MainLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PublicIncidentMap from "../components/PublicIncidentMap.vue";
import heroImage from "../assets/bfp-home-mockup.jpg";
import { fetchPublicIncidents } from "../services/incidents";

const loading = ref(true);
const liveIncidents = ref([]);
const usingDemoData = ref(false);
const selectedMapIncident = ref(null);
const emergencyCallModalOpen = ref(false);
const serverStats = ref({});

const notification = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  autoCloseMs: 3600,
});

const mapLegend = [
  { label: "Active", color: "#dc2626", description: "Verified active incident" },
  { label: "Assigned", color: "#eab308", description: "Responders have been assigned" },
  { label: "Responding", color: "#f97316", description: "BFP responders are on the way" },
  { label: "Contained", color: "#2563eb", description: "Incident has been contained" },
  { label: "Resolved", color: "#16a34a", description: "Response has been completed" },
];

const demoIncidents = [
  {
    id: "demo-1",
    incident_number: "INC-DEMO-001",
    title: "Residential Fire",
    status: "responding",
    severity: "high",
    location: { latitude: 13.3233, longitude: 121.3028, barangay: "Poblacion, Naujan" },
    verified_at: new Date(Date.now() - 2 * 60 * 1000).toISOString(),
    updated_at: new Date(Date.now() - 2 * 60 * 1000).toISOString(),
  },
  {
    id: "demo-2",
    incident_number: "INC-DEMO-002",
    title: "Grass Fire",
    status: "assigned",
    severity: "medium",
    location: { latitude: 13.3508, longitude: 121.3195, barangay: "Barcenaga, Naujan" },
    verified_at: new Date(Date.now() - 15 * 60 * 1000).toISOString(),
    updated_at: new Date(Date.now() - 15 * 60 * 1000).toISOString(),
  },
  {
    id: "demo-3",
    incident_number: "INC-DEMO-003",
    title: "Electrical Fire",
    status: "verified",
    severity: "high",
    location: { latitude: 13.3007, longitude: 121.2859, barangay: "San Isidro, Naujan" },
    verified_at: new Date(Date.now() - 28 * 60 * 1000).toISOString(),
    updated_at: new Date(Date.now() - 28 * 60 * 1000).toISOString(),
  },
  {
    id: "demo-4",
    incident_number: "INC-DEMO-004",
    title: "Vehicle Fire",
    status: "contained",
    severity: "medium",
    location: { latitude: 13.3375, longitude: 121.2728, barangay: "Santiago, Naujan" },
    verified_at: new Date(Date.now() - 60 * 60 * 1000).toISOString(),
    updated_at: new Date(Date.now() - 60 * 60 * 1000).toISOString(),
  },
  {
    id: "demo-5",
    incident_number: "INC-DEMO-005",
    title: "Structure Fire",
    status: "resolved",
    severity: "low",
    location: { latitude: 13.3653, longitude: 121.2917, barangay: "Bancuro, Naujan" },
    verified_at: new Date(Date.now() - 2 * 60 * 60 * 1000).toISOString(),
    updated_at: new Date(Date.now() - 2 * 60 * 60 * 1000).toISOString(),
  },
];

function normalizeIncident(incident) {
  const rawLocation = incident?.location;
  const latitude = Number(
    rawLocation?.latitude ?? incident?.latitude ?? incident?.lat,
  );
  const longitude = Number(
    rawLocation?.longitude ?? incident?.longitude ?? incident?.lng,
  );

  const locationText =
    (typeof rawLocation === "string" ? rawLocation : null) ||
    rawLocation?.barangay ||
    incident?.barangay ||
    rawLocation?.address ||
    incident?.address ||
    "Approximate public location";

  return {
    ...incident,
    id: incident.id,
    title:
      incident.title ||
      incident.incident_type ||
      incident.type ||
      "Fire Incident",
    status: String(incident.status || "verified").toLowerCase(),
    latitude: Number.isFinite(latitude) ? latitude : null,
    longitude: Number.isFinite(longitude) ? longitude : null,
    locationText,
    location: {
      ...(typeof rawLocation === "object" && rawLocation ? rawLocation : {}),
      latitude: Number.isFinite(latitude) ? latitude : null,
      longitude: Number.isFinite(longitude) ? longitude : null,
      barangay: locationText,
    },
    updatedAt:
      incident.updated_at ||
      incident.verified_at ||
      incident.created_at ||
      new Date().toISOString(),
  };
}

const mapIncidents = computed(() => liveIncidents.value);
const recentIncidents = computed(() => liveIncidents.value.slice(0, 5));

const publicStats = computed(() => {
  const incidents = liveIncidents.value;
  const active = incidents.filter((item) =>
    ["verified", "assigned", "responding", "on_scene"].includes(item.status),
  ).length;
  const responding = incidents.filter((item) =>
    ["responding", "on_scene"].includes(item.status),
  ).length;
  const resolved = incidents.filter((item) => item.status === "resolved").length;

  return {
    active: serverStats.value.active ?? active,
    verified: serverStats.value.verified ?? incidents.length,
    responding: serverStats.value.responding ?? responding,
    resolved: serverStats.value.resolved ?? resolved,
  };
});

function statusLabel(status) {
  const labels = {
    verified: "Active",
    assigned: "Assigned",
    responding: "Responding",
    on_scene: "On Scene",
    contained: "Contained",
    resolved: "Resolved",
  };

  return labels[String(status || "verified").toLowerCase()] || "Active";
}

function statusChipClass(status) {
  return `home-status-chip--${String(status || "verified").toLowerCase()}`;
}

function formatTimeAgo(value) {
  if (!value) return "Recently";

  const date = new Date(value);
  const difference = Date.now() - date.getTime();
  const minutes = Math.max(0, Math.floor(difference / 60000));

  if (minutes < 1) return "Just now";
  if (minutes < 60) return `${minutes} min ago`;

  const hours = Math.floor(minutes / 60);
  if (hours < 24) return `${hours} hr${hours > 1 ? "s" : ""} ago`;

  const days = Math.floor(hours / 24);
  return `${days} day${days > 1 ? "s" : ""} ago`;
}

function scrollToMap() {
  document.getElementById("public-fire-map")?.scrollIntoView({
    behavior: "smooth",
    block: "start",
  });
}

function focusIncidentOnMap(incident) {
  selectedMapIncident.value = incident;
  scrollToMap();
}

function openEmergencyCallModal() {
  emergencyCallModalOpen.value = true;
}

function startEmergencyCall() {
  emergencyCallModalOpen.value = false;
  window.location.href = "tel:911";
}

function showSafetyTips() {
  notification.open = true;
  notification.variant = "info";
  notification.title = "Fire safety reminder";
  notification.message =
    "Keep exits clear, know your evacuation route, avoid overloaded electrical outlets, and call 911 when there is an immediate emergency.";
}

async function loadPublicIncidents() {
  loading.value = true;

  try {
    const payload = await fetchPublicIncidents({ status: "active" });
    const incidents = Array.isArray(payload?.incidents) ? payload.incidents : [];

    if (incidents.length) {
      liveIncidents.value = incidents.map(normalizeIncident);
      serverStats.value = payload.stats || {};
      usingDemoData.value = false;
    } else {
      liveIncidents.value = demoIncidents.map(normalizeIncident);
      serverStats.value = {};
      usingDemoData.value = true;
    }
  } catch (error) {
    console.error("Unable to load public incidents:", error);
    liveIncidents.value = demoIncidents.map(normalizeIncident);
    serverStats.value = {};
    usingDemoData.value = true;
  } finally {
    loading.value = false;
  }
}

onMounted(loadPublicIncidents);
</script>

<style>
/*
 * Intentionally unscoped and prefixed with .bfp-home.
 * This makes [data-theme="dark"] behavior deterministic with your global theme.
 */
.bfp-home {
  --home-page: var(--bg-primary);
  --home-card: #ffffff;
  --home-card-soft: #fbfcfe;
  --home-text: #111827;
  --home-muted: #64748b;
  --home-faint: #94a3b8;
  --home-border: #e5e7eb;
  --home-border-strong: #dbe1e9;
  --home-red: #dc2626;
  --home-red-dark: #b91c1c;
  --home-red-soft: #fee2e2;
  --home-shadow: 0 8px 26px rgba(15, 23, 42, 0.06);
  --hero-solid: rgba(255, 255, 255, 1);
  --hero-mid: rgba(255, 255, 255, 0.92);
  --hero-soft: rgba(255, 255, 255, 0.55);

  width: 100%;
  min-height: 100vh;
  padding: 28px 0 56px;
  background: var(--bg-primary);
  color: var(--home-text);
  transition: background-color 0.25s ease, color 0.25s ease;
}

[data-theme="dark"] .bfp-home {
  --home-page: var(--bg-primary);
  --home-card: #1f2937;
  --home-card-soft: #182333;
  --home-text: #f8fafc;
  --home-muted: #cbd5e1;
  --home-faint: #94a3b8;
  --home-border: #334155;
  --home-border-strong: #3d4c60;
  --home-red: #ef4444;
  --home-red-dark: #dc2626;
  --home-red-soft: rgba(239, 68, 68, 0.15);
  --home-shadow: 0 8px 26px rgba(0, 0, 0, 0.24);
  --hero-solid: rgba(17, 24, 39, 1);
  --hero-mid: rgba(17, 24, 39, 0.94);
  --hero-soft: rgba(17, 24, 39, 0.52);
}

.bfp-home *,
.bfp-home *::before,
.bfp-home *::after {
  box-sizing: border-box;
}

/* No visible page container: sections sit directly on the app background. */
.home-hero,
.home-stats,
.home-dashboard-grid,
.home-map-section,
.home-benefits {
  width: min(1300px, calc(100% - 48px));
}


.home-hero,
.home-panel,
.home-stat-card,
.home-map-section,
.home-benefits {
  border: 1px solid var(--home-border);
  box-shadow: var(--home-shadow);
}

.home-hero {
  position: relative;
  isolation: isolate;
  min-height: 420px;
  max-width: 1300px;
  margin: 0 auto;
  overflow: hidden;
  border-radius: 21px;
  background: var(--home-card);
}

.home-hero__photo {
  position: absolute;
  z-index: -3;
  inset: 0 0 0 auto;
  width: 68%;
  height: 100%;
  object-fit: cover;
  object-position: 55% center;
}

.home-hero__veil {
  position: absolute;
  z-index: -2;
  inset: 0;
  background:
    linear-gradient(
      90deg,
      var(--hero-solid) 0%,
      var(--hero-solid) 32%,
      var(--hero-mid) 44%,
      var(--hero-soft) 58%,
      rgba(255, 255, 255, 0) 78%
    );
}

[data-theme="dark"] .home-hero__veil {
  background:
    linear-gradient(
      90deg,
      var(--hero-solid) 0%,
      var(--hero-solid) 32%,
      var(--hero-mid) 44%,
      var(--hero-soft) 58%,
      rgba(17, 24, 39, 0.04) 78%
    ),
    linear-gradient(0deg, rgba(17, 24, 39, 0.08), rgba(17, 24, 39, 0.08));
}

.home-hero__content {
  width: min(48%, 610px);
  min-width: 500px;
  padding: 42px 38px 30px;
}

.home-pill,
.home-section-kicker,
.home-data-badge {
  display: inline-flex;
  align-items: center;
  width: fit-content;
  gap: 7px;
  font-weight: 800;
}

.home-pill {
  padding: 7px 12px;
  border: 1px solid rgba(220, 38, 38, 0.26);
  border-radius: 999px;
  background: var(--home-red-soft);
  color: var(--home-red-dark);
  font-size: 0.76rem;
}

[data-theme="dark"] .home-pill {
  color: #fca5a5;
}

.home-pill__dot,
.home-live-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--home-red);
}

.home-hero h1 {
  margin: 24px 0 15px;
  color: var(--home-text);
  font-size: clamp(2.25rem, 4.1vw, 3.6rem);
  font-weight: 850;
  line-height: 1.06;
  letter-spacing: -0.045em;
}

.home-hero h1 span {
  color: var(--home-red);
}

.home-hero__description {
  max-width: 510px;
  margin: 0;
  color: var(--home-muted);
  font-size: 0.94rem;
  line-height: 1.72;
}

.home-hero__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 23px;
}

.home-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 46px;
  padding: 0 18px;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 800;
  text-decoration: none !important;
  transition: transform 0.18s ease, background-color 0.18s ease;
}

.home-btn:hover {
  transform: translateY(-1px);
}

.home-btn--primary {
  border: 1px solid var(--home-red-dark);
  background: var(--home-red-dark);
  color: #ffffff !important;
}

.home-btn--outline {
  border: 1px solid var(--home-red);
  background: color-mix(in srgb, var(--home-card) 94%, transparent);
  color: var(--home-red) !important;
}

.home-capabilities {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 24px;
}

.home-capabilities span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 34px;
  padding: 0 10px;
  border: 1px solid var(--home-border-strong);
  border-radius: 8px;
  background: color-mix(in srgb, var(--home-card) 90%, transparent);
  color: var(--home-muted);
  font-size: 0.74rem;
  font-weight: 700;
}

.home-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 13px;
  max-width: 1300px;
  margin: 18px auto 0;
}

.home-stat-card {
  display: flex;
  align-items: center;
  gap: 15px;
  min-height: 112px;
  padding: 18px 20px;
  border-radius: 13px;
  background: var(--home-card);
}

.home-stat-icon,
.home-quick-icon,
.home-benefit-icon {
  display: inline-grid;
  place-items: center;
  flex: 0 0 auto;
  border-radius: 50%;
  background: var(--home-red-soft);
  color: var(--home-red);
}

.home-stat-icon {
  width: 50px;
  height: 50px;
}

.home-stat-card strong {
  display: block;
  margin-bottom: 1px;
  color: var(--home-text);
  font-size: 1.45rem;
  line-height: 1;
}

.home-stat-card h2 {
  margin: 5px 0 2px;
  color: var(--home-text);
  font-size: 0.78rem;
  font-weight: 800;
}

.home-stat-card p {
  margin: 0;
  color: var(--home-muted);
  font-size: 0.68rem;
}

.home-dashboard-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(360px, 0.92fr);
  gap: 13px;
  max-width: 1300px;
  margin: 15px auto 0;
}

.home-panel {
  min-width: 0;
  padding: 18px;
  border-radius: 14px;
  background: var(--home-card);
}

.home-panel__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 13px;
}

.home-panel__header h2 {
  margin: 0;
  color: var(--home-text);
  font-size: 0.94rem;
  font-weight: 850;
}

.home-mini-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 30px;
  padding: 0 10px;
  border: 1px solid var(--home-border);
  border-radius: 7px;
  background: var(--home-card-soft);
  color: var(--home-text);
  font-size: 0.68rem;
  font-weight: 750;
  cursor: pointer;
}

.home-incident-list {
  overflow: hidden;
  border: 1px solid var(--home-border);
  border-radius: 10px;
}

.home-incident-row {
  display: grid;
  grid-template-columns: 34px minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 10px;
  width: 100%;
  min-height: 58px;
  padding: 8px 13px;
  border: 0;
  border-bottom: 1px solid var(--home-border);
  border-radius: 0;
  background: var(--home-card-soft);
  color: var(--home-text);
  text-align: left;
  cursor: pointer;
}

.home-incident-row:last-child {
  border-bottom: 0;
}

.home-incident-row:hover {
  background: color-mix(in srgb, var(--home-card-soft) 86%, var(--home-red-soft));
}

.home-incident-flame {
  display: grid;
  place-items: center;
  width: 31px;
  height: 31px;
  border-radius: 50%;
  background: var(--home-red-soft);
  color: var(--home-red);
}

.home-incident-main {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 1px;
}

.home-incident-main strong {
  overflow: hidden;
  color: var(--home-text);
  font-size: 0.76rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.home-incident-main small,
.home-incident-time {
  color: var(--home-muted);
  font-size: 0.65rem;
}

.home-status-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 70px;
  padding: 5px 8px;
  border-radius: 999px;
  font-size: 0.62rem;
  font-weight: 800;
}

.home-status-chip--verified {
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}
.home-status-chip--assigned {
  background: rgba(234, 179, 8, 0.16);
  color: #a16207;
}
.home-status-chip--responding,
.home-status-chip--on_scene {
  background: rgba(249, 115, 22, 0.14);
  color: #c2410c;
}
.home-status-chip--contained {
  background: rgba(37, 99, 235, 0.13);
  color: #2563eb;
}
.home-status-chip--resolved {
  background: rgba(22, 163, 74, 0.13);
  color: #15803d;
}

[data-theme="dark"] .home-status-chip--assigned { color: #fde047; }
[data-theme="dark"] .home-status-chip--responding,
[data-theme="dark"] .home-status-chip--on_scene { color: #fdba74; }
[data-theme="dark"] .home-status-chip--contained { color: #93c5fd; }
[data-theme="dark"] .home-status-chip--resolved { color: #86efac; }
[data-theme="dark"] .home-status-chip--verified { color: #fca5a5; }

.home-quick-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.home-quick-card {
  display: flex;
  min-height: 130px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px;
  border: 1px solid var(--home-border);
  border-radius: 10px;
  background: var(--home-card-soft);
  color: var(--home-text) !important;
  text-align: center;
  text-decoration: none !important;
  cursor: pointer;
  transition: border-color 0.18s ease, transform 0.18s ease;
}

button.home-quick-card {
  width: 100%;
  font: inherit;
  color: inherit;
  text-align: center;
  cursor: pointer;
}


.home-quick-card:hover {
  border-color: rgba(220, 38, 38, 0.34);
  transform: translateY(-1px);
}

.home-quick-icon {
  width: 52px;
  height: 52px;
}

.home-quick-card strong {
  color: var(--home-text);
  font-size: 0.76rem;
}

.home-quick-card p {
  max-width: 135px;
  margin: 0;
  color: var(--home-muted);
  font-size: 0.64rem;
  line-height: 1.45;
}

.home-map-section {
  max-width: 1300px;
  margin: 15px auto 0;
  padding: 19px;
  scroll-margin-top: 82px;
  border-radius: 15px;
  background: var(--home-card);
}

.home-map-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 15px;
}

.home-section-kicker {
  margin-bottom: 5px;
  color: var(--home-red);
  font-size: 0.68rem;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.home-map-heading h2 {
  margin: 0 0 4px;
  color: var(--home-text);
  font-size: 1.12rem;
  font-weight: 850;
}

.home-map-heading p {
  max-width: 700px;
  margin: 0;
  color: var(--home-muted);
  font-size: 0.76rem;
  line-height: 1.55;
}

.home-data-badge {
  flex: 0 0 auto;
  padding: 7px 10px;
  border: 1px solid rgba(22, 163, 74, 0.24);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.09);
  color: #15803d;
  font-size: 0.66rem;
}

.home-data-badge--demo {
  border-color: rgba(234, 179, 8, 0.3);
  background: rgba(234, 179, 8, 0.1);
  color: #a16207;
}

[data-theme="dark"] .home-data-badge { color: #86efac; }
[data-theme="dark"] .home-data-badge--demo { color: #fde047; }

.home-map-card {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 270px;
  overflow: hidden;
  border: 1px solid var(--home-border);
  border-radius: 18px;
  background: var(--home-card-soft);
}

.home-map-card .public-fire-map {
  border-radius: 0;
}

.home-map-sidebar {
  display: flex;
  min-width: 0;
  flex-direction: column;
  padding: 18px;
  border-left: 1px solid var(--home-border);
  background: var(--home-card-soft);
}

.home-map-sidebar__top h3 {
  margin: 0 0 4px;
  color: var(--home-text);
  font-size: 0.88rem;
}

.home-map-sidebar__top p {
  margin: 0;
  color: var(--home-muted);
  font-size: 0.68rem;
  line-height: 1.5;
}

.home-map-status-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-top: 18px;
}

.home-map-status-item {
  display: flex;
  align-items: center;
  gap: 10px;
}

.home-map-status-pin {
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  flex: 0 0 auto;
  border: 2px solid color-mix(in srgb, var(--legend-color) 70%, white);
  border-radius: 50% 50% 50% 0;
  background: var(--legend-color);
  color: #ffffff;
  transform: rotate(-45deg);
}

.home-map-status-pin svg {
  transform: rotate(45deg);
}

.home-map-status-item div {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.home-map-status-item strong {
  color: var(--home-text);
  font-size: 0.72rem;
}

.home-map-status-item small {
  color: var(--home-muted);
  font-size: 0.62rem;
  line-height: 1.4;
}

.home-selected-incident,
.home-map-tip {
  margin-top: auto;
  padding: 12px;
  border: 1px solid var(--home-border);
  border-radius: 10px;
  background: var(--home-card);
}

.home-selected-incident > span:first-child {
  color: var(--home-red);
  font-size: 0.6rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.home-selected-incident strong {
  display: block;
  margin-top: 4px;
  color: var(--home-text);
  font-size: 0.78rem;
}

.home-selected-incident p {
  margin: 3px 0 8px;
  color: var(--home-muted);
  font-size: 0.66rem;
}

.home-map-tip {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  color: var(--home-muted);
  font-size: 0.66rem;
  line-height: 1.45;
}

.home-benefits {
  max-width: 1300px;
  margin: 15px auto 0;
  padding: 18px 26px 21px;
  border-radius: 14px;
  background: var(--home-card);
}

.home-benefits > h2 {
  margin: 0 0 17px;
  color: var(--home-text);
  font-size: 1rem;
  font-weight: 850;
  text-align: center;
}

.home-benefits-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 24px;
}

.home-benefits-grid article {
  display: flex;
  align-items: flex-start;
  gap: 13px;
}

.home-benefit-icon {
  width: 48px;
  height: 48px;
}

.home-benefits-grid strong {
  color: var(--home-text);
  font-size: 0.75rem;
}

.home-benefits-grid p {
  margin: 4px 0 0;
  color: var(--home-muted);
  font-size: 0.65rem;
  line-height: 1.5;
}

.home-empty-state {
  display: flex;
  min-height: 210px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 7px;
  color: var(--home-muted);
  text-align: center;
}

.home-empty-state strong {
  color: var(--home-text);
  font-size: 0.8rem;
}

.home-empty-state p {
  margin: 0;
  font-size: 0.68rem;
}

.home-skeleton-card,
.home-incident-row--skeleton {
  cursor: default;
}

.home-skeleton {
  display: block;
  border-radius: 7px;
  background: linear-gradient(
    90deg,
    var(--home-border) 20%,
    var(--home-card-soft) 48%,
    var(--home-border) 72%
  );
  background-size: 220% 100%;
  animation: home-shimmer 1.2s ease-in-out infinite;
}

.home-skeleton-copy {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
  gap: 7px;
}

.home-skeleton--icon { width: 50px; height: 50px; border-radius: 50%; }
.home-skeleton--number { width: 60px; height: 20px; }
.home-skeleton--line { width: 105px; height: 9px; }
.home-skeleton--round { width: 30px; height: 30px; border-radius: 50%; }
.home-skeleton--wide { width: 72%; height: 10px; }
.home-skeleton--medium { width: 48%; height: 8px; }

@keyframes home-shimmer {
  from { background-position: 100% 0; }
  to { background-position: -100% 0; }
}

@media (max-width: 1080px) {
  .home-hero__content {
    width: 58%;
    min-width: 0;
  }

  .home-hero__photo { width: 64%; }
  .home-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .home-dashboard-grid { grid-template-columns: 1fr; }
  .home-map-card { grid-template-columns: 1fr; }
  .home-map-sidebar {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    border-top: 1px solid var(--home-border);
    border-left: 0;
  }
  .home-map-status-list { margin-top: 0; }
  .home-selected-incident,
  .home-map-tip { margin-top: 0; }
  .home-benefits-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 760px) {
  .bfp-home { padding: 18px 0 40px; }

  .home-hero,
  .home-stats,
  .home-dashboard-grid,
  .home-map-section,
  .home-benefits {
    width: calc(100% - 26px);
  }

  .home-hero {
    min-height: 620px;
  }

  .home-hero__photo {
    top: auto;
    bottom: 0;
    width: 100%;
    height: 44%;
    object-position: center;
  }

  .home-hero__veil {
    background: linear-gradient(
      180deg,
      var(--hero-solid) 0%,
      var(--hero-solid) 50%,
      var(--hero-mid) 64%,
      var(--hero-soft) 76%,
      rgba(255, 255, 255, 0.02) 100%
    );
  }

  [data-theme="dark"] .home-hero__veil {
    background: linear-gradient(
      180deg,
      var(--hero-solid) 0%,
      var(--hero-solid) 50%,
      var(--hero-mid) 64%,
      var(--hero-soft) 76%,
      rgba(17, 24, 39, 0.02) 100%
    );
  }

  .home-hero__content {
    width: 100%;
    padding: 28px 22px;
  }

  .home-hero h1 { font-size: 2.45rem; }
  .home-capabilities { max-width: 500px; }
  .home-incident-row {
    grid-template-columns: 34px minmax(0, 1fr) auto;
  }
  .home-incident-time { display: none; }
  .home-map-heading { align-items: flex-start; flex-direction: column; }
  .home-map-sidebar { grid-template-columns: 1fr; }
  .home-benefits-grid { grid-template-columns: 1fr; }
}

@media (max-width: 520px) {
  .home-stats { grid-template-columns: 1fr; }
  .home-quick-grid { grid-template-columns: 1fr; }
  .home-quick-card { min-height: 112px; }
  .home-hero__actions { flex-direction: column; }
  .home-btn { width: 100%; }
  .home-incident-row {
    grid-template-columns: 32px minmax(0, 1fr);
  }
  .home-status-chip {
    grid-column: 2;
    justify-self: start;
  }
}

@media (prefers-reduced-motion: reduce) {
  .home-skeleton { animation: none; }
  .home-btn,
  .home-quick-card { transition: none; }
}
</style>
