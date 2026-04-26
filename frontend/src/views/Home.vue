<template>
  <MainLayout>
    <div class="home-view">
      <!-- Hero Section -->
      <section class="hero">
        <div class="hero-inner">
          <div class="hero-content">
            <span class="hero-pill">
              <Flame size="16" /> Citizen Fire Reporting
            </span>

            <h1 id="title">BFP-Alert</h1>
            <p class="hero-subtitle">
              Fire Incident Reporting &amp; Response System
            </p>
            <p class="hero-description">
              Report fire incidents quickly and help responders save lives. No
              login required to get started.
            </p>

            <div class="hero-actions">
              <router-link to="/report" class="btn btn-primary hero-btn">
                <AlertCircle size="18" class="icon-btn" />
                Report Incident Now
              </router-link>
              <button
                class="btn btn-outline hero-btn hero-call-btn"
                @click="callEmergency"
              >
                <Zap size="18" class="icon-btn" />
                Call 911
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- Real-Time Map & Incidents Section -->
      <section class="realtime-section">
        <div class="section-header section-header-center realtime-header">
          <span class="realtime-status-pill">
            <span class="realtime-dot"></span>
            Live feed
          </span>

          <h2>
            <Zap size="22" class="section-icon" />
            Live Incident Map
          </h2>
          <p class="section-subtitle">
            See active and recently reported fire incidents in real-time.
          </p>
        </div>

        <div class="realtime-container">
          <!-- Top stats row -->
          <div class="realtime-stats-row">
            <div class="realtime-stat-card">
              <div class="stat-icon-circle stat-icon-alert">
                <AlertCircle size="18" />
              </div>
              <div class="stat-copy">
                <span class="stat-label">Active Incidents</span>
                <span class="stat-value">{{ activeIncidentsCount }}</span>
              </div>
            </div>

            <div class="realtime-stat-card">
              <div class="stat-icon-circle stat-icon-pending">
                <Clock size="18" />
              </div>
              <div class="stat-copy">
                <span class="stat-label">Pending Response</span>
                <span class="stat-value">{{ pendingIncidentsCount }}</span>
              </div>
            </div>

            <div class="realtime-stat-card">
              <div class="stat-icon-circle stat-icon-resolved">
                <CheckCircle size="18" />
              </div>
              <div class="stat-copy">
                <span class="stat-label">Resolved Today</span>
                <span class="stat-value">{{ resolvedIncidentsCount }}</span>
              </div>
            </div>
          </div>

          <!-- Main grid: map + sidebar -->
          <div class="realtime-main">
            <div class="map-panel">
              <div class="map-wrapper">
                <MapComponent
                  :latitude="14.5995"
                  :longitude="120.9842"
                  :incidents="realtimeIncidents"
                />
              </div>

              <div class="map-legend">
                <span class="legend-label">Legend</span>
                <div class="legend-items">
                  <span class="legend-item">
                    <span class="legend-dot legend-pending"></span>
                    Pending
                  </span>
                  <span class="legend-item">
                    <span class="legend-dot legend-responding"></span>
                    Responding
                  </span>
                  <span class="legend-item">
                    <span class="legend-dot legend-resolved"></span>
                    Resolved
                  </span>
                </div>
              </div>
            </div>

            <aside class="realtime-sidebar">
              <div class="recent-incidents">
                <div class="recent-header">
                  <h3>Recent Incidents</h3>
                  <span class="recent-count">
                    {{ realtimeIncidents.length }} total
                  </span>
                </div>

                <div
                  v-if="realtimeIncidents.length === 0"
                  class="no-incidents-message"
                >
                  <p>No active incidents at this time.</p>
                </div>
                <div v-else class="incidents-feed">
                  <div
                    v-for="incident in recentIncidents"
                    :key="incident.id"
                    class="incident-item"
                  >
                    <div
                      class="incident-badge"
                      :class="`status-${incident.status}`"
                    ></div>
                    <div class="incident-info">
                      <p class="incident-title">{{ incident.title }}</p>
                      <p class="incident-location">
                        {{ incident.location }}
                      </p>
                      <p class="incident-time">
                        {{ formatTimeAgo(incident.created_at) }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </aside>
          </div>
        </div>
      </section>

      <!-- CTA Section -->
      <section class="cta">
        <h2>Ready to Help Save Lives?</h2>
        <p>
          Join citizens using BFP-Alert to keep their communities safe and
          informed.
        </p>
        <div class="cta-buttons">
          <router-link to="/report" class="btn btn-primary btn-lg">
            Report an Incident
          </router-link>
          <router-link to="/register" class="btn btn-outline btn-lg">
            Create an Account
          </router-link>
        </div>
      </section>

      <!-- Features Section -->
      <section class="features">
        <div class="section-header section-header-center">
          <h2>Key Features</h2>
          <p class="section-subtitle">
            Built to support citizens and responders before, during, and after
            fire incidents.
          </p>
        </div>
        <div class="features-grid">
          <div class="feature-card animate-slide-in-up">
            <AlertCircle class="feature-icon" size="40" />
            <h3>Quick Reporting</h3>
            <p>Report fire incidents in seconds with a simple form.</p>
          </div>
          <div class="feature-card animate-slide-in-up">
            <MapPin class="feature-icon" size="40" />
            <h3>Location-Based</h3>
            <p>Use GPS or manual entry for precise locations.</p>
          </div>
          <div class="feature-card animate-slide-in-up">
            <Zap class="feature-icon" size="40" />
            <h3>Real-Time Updates</h3>
            <p>Track the status of your reports as they progress.</p>
          </div>
          <div class="feature-card animate-slide-in-up">
            <Wifi class="feature-icon" size="40" />
            <h3>Offline Support</h3>
            <p>
              Save reports offline and send them when you regain connection.
            </p>
          </div>
          <div class="feature-card animate-slide-in-up">
            <Map class="feature-icon" size="40" />
            <h3>Incident Map</h3>
            <p>Visualize nearby incidents and affected areas.</p>
          </div>
          <div class="feature-card animate-slide-in-up">
            <MessageCircle class="feature-icon" size="40" />
            <h3>AI Assistant</h3>
            <p>Get instant answers about fire safety and procedures.</p>
          </div>
        </div>
      </section>

      <!-- How It Works -->
      <section class="how-it-works">
        <div class="section-header section-header-center">
          <h2>How It Works</h2>
          <p class="section-subtitle">
            Four simple steps from reporting an incident to staying updated.
          </p>
        </div>

        <div class="steps-grid">
          <div class="step-card">
            <div class="step-badge">
              <span class="step-index">1</span>
            </div>
            <h3 class="step-title">Report</h3>
            <p class="step-text">
              Open BFP-Alert and submit basic incident details, location, and
              optional photos.
            </p>
          </div>

          <div class="step-card">
            <div class="step-badge">
              <span class="step-index">2</span>
            </div>
            <h3 class="step-title">Notify</h3>
            <p class="step-text">
              Your report is sent instantly to the BFP system and nearby
              stations.
            </p>
          </div>

          <div class="step-card">
            <div class="step-badge">
              <span class="step-index">3</span>
            </div>
            <h3 class="step-title">Respond</h3>
            <p class="step-text">
              Responders are dispatched to the incident location based on the
              information you provided.
            </p>
          </div>

          <div class="step-card">
            <div class="step-badge">
              <span class="step-index">4</span>
            </div>
            <h3 class="step-title">Track</h3>
            <p class="step-text">
              Follow the status of the incident in real-time from your device.
            </p>
          </div>
        </div>
      </section>

      <!-- Safety Tips -->
      <section class="safety-tips">
        <h2 class="safety-title">
          <Flame size="22" class="section-icon" />
          Fire Safety Tips
        </h2>
        <p class="section-subtitle safety-subtitle">
          Simple, practical steps to reduce fire risks at home and in your
          community.
        </p>

        <div class="tips-grid">
          <div class="tip">
            <div class="tip-header">
              <div class="tip-icon-circle">
                <CheckCircle class="tip-icon" size="18" />
              </div>
              <h4>Install Smoke Detectors</h4>
            </div>
            <p>Test them monthly and replace batteries yearly.</p>
          </div>

          <div class="tip">
            <div class="tip-header">
              <div class="tip-icon-circle">
                <CheckCircle class="tip-icon" size="18" />
              </div>
              <h4>Plan Escape Routes</h4>
            </div>
            <p>Know at least two ways out of every room and practice them.</p>
          </div>

          <div class="tip">
            <div class="tip-header">
              <div class="tip-icon-circle">
                <CheckCircle class="tip-icon" size="18" />
              </div>
              <h4>Keep Extinguishers Handy</h4>
            </div>
            <p>
              Place them in visible, accessible spots and learn how to use them.
            </p>
          </div>

          <div class="tip">
            <div class="tip-header">
              <div class="tip-icon-circle">
                <CheckCircle class="tip-icon" size="18" />
              </div>
              <h4>Don&apos;t Block Exits</h4>
            </div>
            <p>Keep doors, hallways, and stairways clear of obstructions.</p>
          </div>

          <div class="tip">
            <div class="tip-header">
              <div class="tip-icon-circle">
                <CheckCircle class="tip-icon" size="18" />
              </div>
              <h4>Practice Drills</h4>
            </div>
            <p>
              Run fire drills with family members at least a few times a year.
            </p>
          </div>

          <div class="tip">
            <div class="tip-header">
              <div class="tip-icon-circle">
                <CheckCircle class="tip-icon" size="18" />
              </div>
              <h4>Unplug Appliances</h4>
            </div>
            <p>
              Turn off and unplug devices when not in use to avoid overloads.
            </p>
          </div>
        </div>
      </section>

      <!-- BFP Personnel Section -->
      <section class="bfp-personnel">
        <div class="section-header section-header-center">
          <h2>Meet Our BFP Team</h2>
          <p class="section-subtitle">
            Dedicated officers and firefighters working to keep you safe.
          </p>
        </div>

        <!-- Head of BFP - Centered -->
        <div v-if="chiefPersonnel" class="personnel-head-container">
          <div class="personnel-card chief">
            <div class="personnel-avatar chief-avatar">
              <Flame size="28" class="avatar-icon" />
            </div>

            <span v-if="chiefPersonnel.position" class="personnel-chip">
              {{ chiefPersonnel.position }}
            </span>

            <h3>{{ chiefPersonnel.name }}</h3>
            <p class="personnel-title">{{ chiefPersonnel.title }}</p>
            <p v-if="chiefPersonnel.description" class="personnel-description">
              {{ chiefPersonnel.description }}
            </p>
          </div>
        </div>

        <!-- Officers Grid -->
        <div v-if="otherPersonnel.length > 0" class="personnel-grid">
          <div
            v-for="person in otherPersonnel"
            :key="person.id"
            class="personnel-card officer"
          >
            <div class="personnel-avatar">
              <AlertCircle size="24" class="avatar-icon" />
            </div>
            <h4>{{ person.name }}</h4>
            <p class="personnel-role">{{ person.position }}</p>
          </div>
        </div>
      </section>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import MainLayout from "../layouts/MainLayout.vue";
import MapComponent from "../components/Map.vue";
import {
  AlertCircle,
  MapPin,
  Zap,
  Wifi,
  Map,
  MessageCircle,
  CheckCircle,
  Clock,
  Flame,
  Megaphone,
} from "lucide-vue-next";
import { IncidentService } from "../services/incidents";
import { sampleIncidents } from "../data/sampleIncidents";

const realtimeIncidents = ref([]);
const personnel = ref([]);

const activeIncidentsCount = computed(() => {
  return realtimeIncidents.value.filter((i) => i.status === "responding")
    .length;
});

const pendingIncidentsCount = computed(() => {
  return realtimeIncidents.value.filter((i) => i.status === "pending").length;
});

const resolvedIncidentsCount = computed(() => {
  return realtimeIncidents.value.filter(
    (i) => i.status === "resolved" && isToday(i.created_at),
  ).length;
});

const recentIncidents = computed(() => {
  return realtimeIncidents.value.slice(0, 5);
});

const chiefPersonnel = computed(() => {
  return personnel.value.find((p) => p.isChief && p.status === "active");
});

const otherPersonnel = computed(() => {
  return personnel.value.filter((p) => !p.isChief && p.status === "active");
});

onMounted(async () => {
  await loadRealtimeIncidents();
  loadPersonnel();
});

const loadRealtimeIncidents = async () => {
  try {
    const data = await IncidentService.getIncidents({ limit: 20 });
    // Use API data when available otherwise fall back to sample data
    realtimeIncidents.value =
      (data && data.length ? data : sampleIncidents) || [];
  } catch (error) {
    console.error("Error loading real-time incidents:", error);
    // Fallback to sample incidents for demo / offline
    realtimeIncidents.value = sampleIncidents;
  }
};

const loadPersonnel = () => {
  const saved = localStorage.getItem("bfp-personnel");
  if (saved) {
    try {
      personnel.value = JSON.parse(saved);
    } catch (e) {
      console.error("Error loading personnel from localStorage:", e);
      // Use default personnel if load fails
      loadDefaultPersonnel();
    }
  } else {
    loadDefaultPersonnel();
  }
};

const loadDefaultPersonnel = () => {
  personnel.value = [
    {
      id: 1,
      name: "Chief Fire Marshal",
      title: "Director of Bureau of Fire Protection",
      position: "Chief Fire Marshal",
      description:
        "Leading the BFP with dedication and expertise in fire prevention and response.",
      isChief: true,
      status: "active",
    },
    {
      id: 2,
      name: "Deputy Chief",
      title: "Deputy Chief",
      position: "Operations Commander",
      description: "",
      isChief: false,
      status: "active",
    },
    {
      id: 3,
      name: "Deputy Chief",
      title: "Deputy Chief",
      position: "Training Director",
      description: "",
      isChief: false,
      status: "active",
    },
    {
      id: 4,
      name: "Fire Chief",
      title: "Fire Chief",
      position: "District Commander",
      description: "",
      isChief: false,
      status: "active",
    },
    {
      id: 5,
      name: "Fire Chief",
      title: "Fire Chief",
      position: "Districts Operations",
      description: "",
      isChief: false,
      status: "active",
    },
  ];
};

const isToday = (dateString) => {
  const date = new Date(dateString);
  const today = new Date();
  return date.toDateString() === today.toDateString();
};

const formatTimeAgo = (dateString) => {
  const date = new Date(dateString);
  const now = new Date();
  const diffMs = now - date;
  const diffMins = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMins < 1) return "Just now";
  if (diffMins < 60) return `${diffMins}m ago`;
  if (diffHours < 24) return `${diffHours}h ago`;
  if (diffDays < 7) return `${diffDays}d ago`;

  return date.toLocaleDateString();
};

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString("en-US", {
    year: "numeric",
    month: "short",
    day: "numeric",
  });
};

const callEmergency = () => {
  alert(
    "In a real app, this would dial 911. For demo purposes, this would open the phone dialer.",
  );
};
</script>

<style scoped>
.home-view {
  display: flex;
  flex-direction: column;
  gap: 3.5rem;
  max-width: 1200px;
  margin: 0 auto;
  padding: 2.5rem 1.5rem 4rem;
}

/* Shared section header */
.section-header {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  margin-bottom: 1.5rem;
}

.section-header-center {
  align-items: center;
  text-align: center;
}

.section-header h2 {
  margin: 0;
  font-size: 1.6rem;
  color: var(--text-primary);
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.section-subtitle {
  margin: 0;
  font-size: 0.95rem;
  color: var(--text-secondary);
  max-width: 520px;
}

/* Hero Section */
.hero {
  background: linear-gradient(
    135deg,
    var(--primary-color),
    var(--accent-color)
  );
  color: white;
  padding: 3.25rem 2rem;
  border-radius: var(--radius-lg);
  margin-bottom: 0.5rem;
}

.hero-inner {
  max-width: 1000px;
  margin: 0 auto;
}

.hero-content {
  max-width: 540px;
}

.hero-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.7rem;
  border-radius: 999px;
  background-color: rgba(0, 0, 0, 0.18);
  border: 1px solid rgba(255, 255, 255, 0.4);
  font-size: 0.75rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-bottom: 0.8rem;
}

.hero-content h1 {
  margin: 0 0 0.3rem 0;
  font-size: 2.7rem;
  letter-spacing: -0.03em;
}

.hero-subtitle {
  font-size: 1.2rem;
  margin: 0 0 0.8rem 0;
  color: rgba(255, 255, 255, 0.9);
}

.hero-description {
  font-size: 1rem;
  margin: 0 0 1.5rem 0;
  color: rgba(255, 255, 255, 0.85);
}

.hero-actions {
  display: flex;
  gap: 0.8rem;
  flex-wrap: wrap;
}

.hero-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-weight: 600;
}

.hero .btn-primary {
  background-color: rgba(0, 0, 0, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.7);
  color: white;
}

.hero .btn-primary:hover {
  background-color: rgba(0, 0, 0, 0.2);
}

.hero-call-btn {
  border-color: rgba(255, 255, 255, 0.7);
  color: white;
}

/* Real-Time Section */
.realtime-section {
  position: relative;
  text-align: center;
}

/* Centered header for this section */
.realtime-header {
  align-items: center;
  text-align: center;
  margin-bottom: 1.8rem;
}

.realtime-header .section-subtitle {
  margin-left: auto;
  margin-right: auto;
}

/* small live pill above the title */
.realtime-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.18rem 0.6rem;
  margin-bottom: 0.4rem;
  border-radius: 999px;
  font-size: 0.75rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  background-color: rgba(15, 23, 42, 0.75);
  border: 1px solid rgba(148, 163, 184, 0.6);
  color: rgba(248, 250, 252, 0.9);
}

.realtime-dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background-color: var(--accent-color);
  box-shadow: 0 0 0 4px rgba(248, 113, 113, 0.25);
  animation: realtime-pulse 1.6s ease-in-out infinite;
}

@keyframes realtime-pulse {
  0% {
    transform: scale(1);
    opacity: 0.8;
  }
  70% {
    transform: scale(1.35);
    opacity: 0.2;
  }
  100% {
    transform: scale(1);
    opacity: 0.8;
  }
}

/* card container around map + sidebar + stats */
.realtime-container {
  text-align: left;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  background:
    radial-gradient(
      circle at top left,
      rgba(248, 113, 113, 0.13),
      transparent 60%
    ),
    radial-gradient(
      circle at bottom right,
      rgba(56, 189, 248, 0.12),
      transparent 60%
    ),
    var(--bg-secondary);
  padding: 1.9rem 1.8rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  box-shadow: var(--shadow-md);
}

/* Top stats row */
.realtime-stats-row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
}

.realtime-stat-card {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  padding: 0.8rem 0.9rem;
  border-radius: var(--radius-md);
  background-color: var(--bg-primary);
  border: 1px solid rgba(148, 163, 184, 0.4);
  box-shadow: var(--shadow-sm);
}

.stat-icon-circle {
  width: 34px;
  height: 34px;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
}

.stat-icon-alert {
  background: linear-gradient(
    135deg,
    var(--accent-color),
    var(--primary-color)
  );
}

.stat-icon-pending {
  background: linear-gradient(135deg, #f59e0b, var(--primary-color));
}

.stat-icon-resolved {
  background: linear-gradient(
    135deg,
    var(--success-color),
    var(--primary-color)
  );
}

.stat-copy {
  display: flex;
  flex-direction: column;
}

.stat-label {
  font-size: 0.78rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.stat-value {
  font-size: 1.4rem;
  font-weight: 700;
  color: var(--text-primary);
}

/* Main map + sidebar grid */
.realtime-main {
  display: grid;
  grid-template-columns: minmax(0, 2.1fr) minmax(0, 1.2fr);
  gap: 1.5rem;
  align-items: stretch;
  /* allow children to grow properly */
  min-height: 0;
}

.map-panel {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

/* Map block */
.map-wrapper {
  height: 380px;
  border-radius: var(--radius-md);
  overflow: hidden;
  box-shadow: none; /* removed heavy shadow */
  border: 1px solid rgba(15, 23, 42, 0.7);
}

.map-legend {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.6rem 0.7rem;
  border-radius: var(--radius-md);
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  font-size: 0.8rem;
  color: var(--text-secondary);
  box-shadow: var(--shadow-sm);
}

.legend-label {
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.legend-items {
  display: flex;
  gap: 0.8rem;
  flex-wrap: wrap;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

.legend-dot {
  width: 9px;
  height: 9px;
  border-radius: 999px;
}

.legend-pending {
  background-color: #f59e0b;
}

.legend-responding {
  background-color: var(--accent-color);
}

.legend-resolved {
  background-color: var(--success-color);
}

/* Sidebar */
.realtime-sidebar {
  display: flex;
  flex-direction: column;
  height: 100%;
  /* important so flex children can stretch */
  min-height: 0;
}

.recent-incidents {
  flex: 1;
  /* let it fill the sidebar height */
  min-height: 0;
  display: flex;
  flex-direction: column;
}

.recent-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.6rem;
}

.recent-incidents h3 {
  margin: 0;
  font-size: 0.98rem;
}

.recent-count {
  font-size: 0.76rem;
  color: var(--text-secondary);
  padding: 0.15rem 0.45rem;
  border-radius: 999px;
  background-color: var(--bg-primary);
}

.incidents-feed {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  max-height: 400px;
  overflow-y: auto;
  flex: 1;
}

.incident-item {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  padding: 0.7rem;
  background-color: var(--bg-primary);
  border-radius: var(--radius-sm);
  border-left: 3px solid var(--primary-color);
  transition: background-color 0.2s ease;
}

/* removed hover transform */
.incident-item:hover {
  transform: none;
}

.incident-badge {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
  margin-top: 0.25rem;
}

.incident-badge.status-pending {
  background-color: #f59e0b;
}

.incident-badge.status-responding {
  background-color: var(--accent-color);
}

.incident-badge.status-resolved {
  background-color: var(--success-color);
}

.incident-info {
  text-align: left;
  flex: 1;
  min-width: 0;
}

.incident-title {
  margin: 0 0 0.15rem 0;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.incident-location {
  margin: 0 0 0.15rem 0;
  font-size: 0.8rem;
  color: var(--text-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.incident-time {
  margin: 0;
  font-size: 0.75rem;
  color: var(--text-tertiary);
}

.no-incidents-message {
  text-align: center;
  padding: 1.5rem 1rem;
  color: var(--text-tertiary);
}

.no-incidents-message p {
  margin: 0;
  font-style: italic;
}

/* CTA Section */
.cta {
  background: linear-gradient(
    135deg,
    rgba(248, 250, 252, 0.02),
    rgba(148, 163, 184, 0.12)
  );
  padding: 2.4rem 2rem;
  border-radius: var(--radius-lg);
  text-align: center;
  border: 1px solid var(--border-light);
}

.cta h2 {
  margin-bottom: 0.6rem;
}

.cta p {
  font-size: 1rem;
  margin-bottom: 1.6rem;
  max-width: 480px;
  margin-left: auto;
  margin-right: auto;
  color: var(--text-secondary);
}

.cta-buttons {
  display: flex;
  gap: 0.8rem;
  justify-content: center;
  flex-wrap: wrap;
}

/* Features Section */
.features {
  text-align: center;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.75rem;
}

.feature-card {
  position: relative;
  background-color: var(--bg-secondary);
  padding: 1.6rem 1.5rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  transition: all 0.25s ease;
  text-align: left;
  overflow: hidden;
}

.feature-card::before {
  content: "";
  position: absolute;
  inset: 0;
  background: radial-gradient(
    circle at top left,
    rgba(59, 130, 246, 0.16),
    transparent 60%
  );
  opacity: 0.85;
  pointer-events: none;
}

.feature-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
  border-color: var(--primary-color);
}

.feature-icon {
  position: relative;
  z-index: 1;
  width: 40px;
  height: 40px;
  color: var(--primary-color);
  margin-bottom: 0.75rem;
}

.feature-card h3 {
  position: relative;
  z-index: 1;
  margin: 0.5rem 0 0.3rem 0;
  color: var(--text-primary);
  font-size: 1.02rem;
}

.feature-card p {
  position: relative;
  z-index: 1;
  color: var(--text-secondary);
  margin: 0;
  font-size: 0.92rem;
}

/* How It Works */
.how-it-works {
  text-align: center;
}

.steps-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.4rem;
  margin-top: 0.75rem;
}

.step-card {
  position: relative;
  background-color: var(--bg-secondary);
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  padding: 1.6rem 1.4rem 1.4rem;
  text-align: left;
  overflow: hidden;
}

.step-card::before {
  content: "";
  position: absolute;
  inset: 0;
  background: radial-gradient(
    circle at top left,
    rgba(248, 113, 113, 0.14),
    transparent 55%
  );
  opacity: 0.7;
  pointer-events: none;
}

.step-badge {
  position: relative;
  z-index: 1;
  width: 32px;
  height: 32px;
  border-radius: 999px;
  background: linear-gradient(
    135deg,
    var(--primary-color),
    var(--accent-color)
  );
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 0.9rem;
  font-weight: 700;
  margin-bottom: 0.7rem;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.24);
}

.step-index {
  line-height: 1;
}

.step-title {
  position: relative;
  z-index: 1;
  margin: 0 0 0.4rem 0;
  font-size: 1.02rem;
  color: var(--text-primary);
}

.step-text {
  position: relative;
  z-index: 1;
  margin: 0;
  font-size: 0.9rem;
  color: var(--text-secondary);
  line-height: 1.5;
}

/* Safety Tips */
.safety-tips {
  text-align: center;
}

.safety-title {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 0.4rem;
}

.section-icon {
  width: 22px;
  height: 22px;
  color: var(--accent-color);
}

.safety-subtitle {
  margin: 0 auto 1.8rem;
  text-align: center;
}

.tips-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.5rem;
}

.tip {
  background-color: var(--bg-secondary);
  padding: 1.6rem 1.4rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  text-align: left;
  position: relative;
  overflow: hidden;
}

.tip::before {
  content: "";
  position: absolute;
  inset: 0;
  background: radial-gradient(
    circle at top right,
    rgba(34, 197, 94, 0.14),
    transparent 55%
  );
  opacity: 0.8;
  pointer-events: none;
}

.tip-header {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.4rem;
}

.tip-icon-circle {
  width: 30px;
  height: 30px;
  border-radius: 999px;
  background: linear-gradient(
    135deg,
    var(--success-color),
    var(--primary-color)
  );
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18);
}

.tip-icon {
  width: 18px;
  height: 18px;
  color: white;
}

.tip h4 {
  margin: 0;
  color: var(--text-primary);
  font-size: 0.98rem;
}

.tip p {
  position: relative;
  z-index: 1;
  margin: 0.5rem 0 0;
  color: var(--text-secondary);
  font-size: 0.92rem;
}

/* BFP Personnel Section */
.bfp-personnel {
  text-align: center;
}

.personnel-head-container {
  display: flex;
  justify-content: center;
  margin-bottom: 2.25rem;
}

.personnel-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1.5rem;
  max-width: 900px;
  margin: 0 auto;
}

.personnel-card {
  background-color: var(--bg-secondary);
  padding: 1.8rem 1.6rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  transition: all 0.25s ease;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  position: relative;
  overflow: hidden;
}

.personnel-card::before {
  content: "";
  position: absolute;
  inset: 0;
  background: radial-gradient(
    circle at top right,
    rgba(148, 163, 184, 0.14),
    transparent 60%
  );
  opacity: 0.7;
  pointer-events: none;
}

.personnel-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
  border-color: var(--primary-color);
}

/* Chief card – darker, theme-friendly gradient */
.personnel-card.chief {
  max-width: 360px;
  padding: 2rem 1.9rem;
  background:
    radial-gradient(
      circle at top left,
      rgba(248, 113, 113, 0.18),
      transparent 60%
    ),
    radial-gradient(
      circle at bottom right,
      rgba(59, 130, 246, 0.16),
      transparent 65%
    ),
    var(--bg-secondary);
  border: 1px solid rgba(248, 113, 113, 0.7);
}

.personnel-card.chief::before {
  /* slightly stronger glow for the chief */
  background: radial-gradient(
    circle at top right,
    rgba(248, 250, 252, 0.18),
    transparent 60%
  );
}

/* Role chip above the chief name */
.personnel-chip {
  position: relative;
  z-index: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.2rem 0.7rem;
  margin-bottom: 0.4rem;
  border-radius: 999px;
  font-size: 0.75rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  background-color: rgba(15, 23, 42, 0.7);
  border: 1px solid rgba(248, 250, 252, 0.2);
  color: rgba(248, 250, 252, 0.9);
}

/* Avatar circles */
.personnel-avatar {
  position: relative;
  z-index: 1;
  width: 90px;
  height: 90px;
  border-radius: 50%;
  background-color: var(--primary-color);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.1rem;
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
}

.personnel-card.chief .personnel-avatar {
  width: 100px;
  height: 100px;
  background: linear-gradient(
    135deg,
    var(--primary-color),
    var(--accent-color)
  );
}

.avatar-icon {
  color: white;
}

.personnel-card h3 {
  position: relative;
  z-index: 1;
  margin: 0.35rem 0 0.3rem 0;
  font-size: 1.2rem;
  color: var(--text-primary);
}

.personnel-card h4 {
  position: relative;
  z-index: 1;
  margin: 0.35rem 0 0.2rem 0;
  font-size: 1.04rem;
  color: var(--text-primary);
}

.personnel-title {
  position: relative;
  z-index: 1;
  margin: 0.2rem 0 0.6rem 0;
  font-size: 0.92rem;
  color: var(--accent-color);
  font-weight: 600;
}

.personnel-role {
  position: relative;
  z-index: 1;
  margin: 0.2rem 0;
  font-size: 0.9rem;
  color: var(--text-secondary);
  font-weight: 500;
}

.personnel-description {
  position: relative;
  z-index: 1;
  margin: 0.4rem 0 0;
  font-size: 0.9rem;
  color: var(--text-secondary);
  line-height: 1.5;
}

/* Responsive */
@media (max-width: 768px) {
  .home-view {
    padding: 2.25rem 1.1rem 3rem;
    gap: 3rem;
  }

  .hero {
    padding: 2.6rem 1.4rem;
  }

  .hero-content h1 {
    font-size: 2.1rem;
  }

  .hero-subtitle {
    font-size: 1.1rem;
  }

  .hero-actions {
    flex-direction: column;
  }

  .hero-actions .btn {
    width: 100%;
    justify-content: center;
  }

  .realtime-stats-row {
    grid-template-columns: 1fr;
  }

  .realtime-main {
    grid-template-columns: 1fr;
  }

  .map-wrapper {
    height: 300px;
  }

  .incidents-feed {
    max-height: 220px;
  }

  .features-grid,
  .tips-grid,
  .steps-grid {
    grid-template-columns: 1fr;
  }

  .cta-buttons {
    flex-direction: column;
  }

  .cta-buttons .btn {
    width: 100%;
  }

  .personnel-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

#title {
  color: white;
}

@media (max-width: 480px) {
  .home-view {
    padding: 1.9rem 1rem 2.5rem;
  }

  .hero {
    padding: 2.3rem 1.2rem;
  }

  .hero-pill {
    font-size: 0.7rem;
  }

  .hero-content h1 {
    font-size: 1.8rem;
  }

  .hero-subtitle {
    font-size: 1rem;
  }

  .hero-description {
    font-size: 0.9rem;
  }

  .section-header,
  .section-header-center {
    align-items: flex-start;
    text-align: left;
  }

  .section-subtitle {
    max-width: none;
  }

  .safety-subtitle {
    text-align: left;
  }

  .map-wrapper {
    height: 260px;
  }

  .personnel-grid {
    grid-template-columns: 1fr;
  }
}
</style>
