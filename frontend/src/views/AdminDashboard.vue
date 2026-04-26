<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-dashboard">
      <!-- Dashboard Header Bar -->
      <PageHeaderBar
        title="Dashboard"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <!-- Dashboard Content Wrapper -->
      <div class="dashboard-content-wrapper">
        <!-- Page Header -->
        <div class="dashboard-header">
          <p>Real-time monitoring and management of fire incidents</p>
        </div>

        <!-- Summary Stats -->
        <div class="stats-grid">
          <div class="stat-card open-incidents">
            <div class="stat-icon">
              <AlertCircle size="28" />
            </div>
            <div class="stat-content">
              <p class="stat-label">Open Incidents</p>
              <p class="stat-value">{{ getOpenIncidentsCount() }}</p>
            </div>
          </div>
          <div class="stat-card responding">
            <div class="stat-icon">
              <Zap size="28" />
            </div>
            <div class="stat-content">
              <p class="stat-label">Responding</p>
              <p class="stat-value">{{ getStatusCount("responding") }}</p>
            </div>
          </div>
          <div class="stat-card resolved">
            <div class="stat-icon">
              <CheckCircle size="28" />
            </div>
            <div class="stat-content">
              <p class="stat-label">Resolved</p>
              <p class="stat-value">{{ getResolvedToday() }}</p>
            </div>
          </div>
          <div class="stat-card users">
            <div class="stat-icon">
              <Users size="28" />
            </div>
            <div class="stat-content">
              <p class="stat-label">Total Users</p>
              <p class="stat-value">{{ totalUsers }}</p>
            </div>
          </div>
        </div>

        <!-- Main Content Area -->
        <div class="dashboard-content">
          <!-- Map Section (Left) -->
          <div class="map-container">
            <div class="section-header">
              <h2>Live Incident Map</h2>
            </div>
            <div class="map-wrapper">
              <Map
                :latitude="mapCenter.lat"
                :longitude="mapCenter.lon"
                :incidents="allIncidents"
              />
            </div>
          </div>

          <!-- Incidents List (Right) -->
          <div class="incidents-container">
            <div class="section-header">
              <h2>Recent Incidents</h2>
              <select v-model="selectedStatus" class="status-filter">
                <option value="all">All Status</option>
                <option value="pending">Pending</option>
                <option value="responding">Responding</option>
                <option value="contained">Contained</option>
                <option value="resolved">Resolved</option>
              </select>
            </div>

            <div v-if="loading" class="incidents-list">
              <div class="loading">
                <div class="loading-spinner"></div>
                <p>Loading incidents...</p>
              </div>
            </div>

            <div
              v-else-if="filteredIncidents.length === 0"
              class="incidents-list"
            >
              <div class="no-data">
                <p>No incidents found</p>
              </div>
            </div>

            <div v-else class="incidents-list">
              <div
                v-for="incident in filteredIncidents.slice(0, 10)"
                :key="incident.id"
                class="incident-item"
                @click="viewIncident(incident)"
              >
                <div class="incident-header">
                  <span class="incident-id">#{{ incident.id }}</span>
                  <span :class="['status-badge', incident.status]">
                    {{ formatStatus(incident.status) }}
                  </span>
                </div>
                <p class="incident-title">{{ incident.title }}</p>
                <p class="incident-location">
                  <MapPin size="14" />
                  {{ incident.location }}
                </p>
                <p class="incident-time">
                  {{ formatDate(incident.created_at) }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Incident Details Modal -->
        <Modal
          :is-open="detailsModal"
          :title="`Incident #${selectedIncident?.id}`"
          @close="closeDetailsModal"
        >
          <div v-if="selectedIncident" class="incident-details">
            <div class="detail-field">
              <label>Title:</label>
              <p>{{ selectedIncident.title }}</p>
            </div>
            <div class="detail-field">
              <label>Location:</label>
              <p>{{ selectedIncident.location }}</p>
            </div>
            <div class="detail-field">
              <label>Description:</label>
              <p>{{ selectedIncident.description }}</p>
            </div>
            <div class="detail-field">
              <label>Severity:</label>
              <p class="severity-badge" :class="selectedIncident.severity">
                {{ selectedIncident.severity }}
              </p>
            </div>
            <div class="detail-field">
              <label>Status:</label>
              <select v-model="selectedIncident.status" class="form-control">
                <option value="pending">Pending</option>
                <option value="responding">Responding</option>
                <option value="contained">Contained</option>
                <option value="resolved">Resolved</option>
              </select>
            </div>
            <div v-if="selectedIncident.photo" class="detail-field">
              <label>Photo:</label>
              <img
                :src="selectedIncident.photo"
                :alt="selectedIncident.title"
                class="incident-photo"
              />
            </div>
          </div>
          <template #footer>
            <button class="btn btn-primary" @click="saveIncidentChanges">
              Save Changes
            </button>
            <button class="btn btn-outline" @click="closeDetailsModal">
              Close
            </button>
          </template>
        </Modal>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from "vue";
import { AlertCircle, Zap, CheckCircle, Users, MapPin } from "lucide-vue-next";
import { IncidentService } from "../services/incidents";
import { formatDate } from "../utils/helpers";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import Modal from "../components/Modal.vue";
import Map from "../components/Map.vue";

const allIncidents = ref([]);
const loading = ref(true);
const selectedStatus = ref("all");
const detailsModal = ref(false);
const selectedIncident = ref(null);
const totalUsers = ref(150); // TODO: Fetch from API
const mapCenter = reactive({ lat: 14.5995, lon: 120.9842 });
const theme = ref(localStorage.getItem("theme") || "light");

const filteredIncidents = computed(() => {
  if (selectedStatus.value === "all") {
    return allIncidents.value;
  }
  return allIncidents.value.filter((i) => i.status === selectedStatus.value);
});

const toggleTheme = () => {
  theme.value = theme.value === "light" ? "dark" : "light";
  localStorage.setItem("theme", theme.value);
  document.documentElement.setAttribute("data-theme", theme.value);
};

onMounted(async () => {
  const savedTheme = localStorage.getItem("theme") || "light";
  document.documentElement.setAttribute("data-theme", savedTheme);
  theme.value = savedTheme;
  await loadIncidents();
});

const loadIncidents = async () => {
  try {
    const data = await IncidentService.getIncidents();
    allIncidents.value = data;
  } catch (error) {
    console.error("Error loading incidents:", error);
  } finally {
    loading.value = false;
  }
};

const formatStatus = (status) => {
  const map = {
    all: "All Incidents",
    pending: "Pending",
    responding: "Responding",
    contained: "Contained",
    resolved: "Resolved",
  };
  return map[status];
};

const getStatusCount = (status) => {
  return allIncidents.value.filter((i) => i.status === status).length;
};

const getOpenIncidentsCount = () => {
  return allIncidents.value.filter(
    (i) => i.status === "pending" || i.status === "responding",
  ).length;
};

const getResolvedToday = () => {
  const today = new Date().toDateString();
  return allIncidents.value.filter((i) => {
    return (
      i.status === "resolved" && new Date(i.updated_at).toDateString() === today
    );
  }).length;
};

const viewIncident = (incident) => {
  selectedIncident.value = { ...incident };
  detailsModal.value = true;
};

const closeDetailsModal = () => {
  detailsModal.value = false;
  selectedIncident.value = null;
};

const saveIncidentChanges = async () => {
  try {
    await IncidentService.updateIncident(
      selectedIncident.value.id,
      selectedIncident.value,
    );
    await loadIncidents();
    closeDetailsModal();
  } catch (error) {
    console.error("Error saving incident:", error);
  }
};
</script>

<style scoped>
.admin-dashboard {
  display: flex;
  flex-direction: column;
  min-height: 100vh; /* allow page to scroll naturally */
  background-color: var(--bg-primary);
}

/* Content Wrapper: NO internal scroll */
.dashboard-content-wrapper {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

.dashboard-header {
  margin-bottom: 2rem;
}

.dashboard-header p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 1rem;
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.stat-card {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  background-color: var(--bg-secondary);
  padding: 1.5rem;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.stat-card.open-incidents .stat-icon {
  color: #ff6b6b;
  background-color: rgba(255, 107, 107, 0.1);
}

.stat-card.responding .stat-icon {
  color: #ffa500;
  background-color: rgba(255, 165, 0, 0.1);
}

.stat-card.resolved .stat-icon {
  color: #51cf66;
  background-color: rgba(81, 207, 102, 0.1);
}

.stat-card.users .stat-icon {
  color: #4dabf7;
  background-color: rgba(77, 171, 247, 0.1);
}

.stat-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 60px;
  height: 60px;
  border-radius: 12px;
  flex-shrink: 0;
}

.stat-content {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.stat-label {
  font-size: 0.9rem;
  color: var(--text-secondary);
  font-weight: 500;
  margin: 0;
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}

/* Dashboard Content */
.dashboard-content {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 2rem;
  min-height: 600px;
}

/* Map Container */
.map-container {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  background-color: var(--bg-secondary);
  border-radius: 12px;
  border: 1px solid var(--border-light);
  padding: 1.5rem;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.map-wrapper {
  width: 100%;
  height: 450px;
  border-radius: 8px;
  overflow: hidden;
}

/* Incidents Container */
.incidents-container {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  background-color: var(--bg-secondary);
  border-radius: 12px;
  border: 1px solid var(--border-light);
  padding: 1.5rem;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.section-header h2 {
  margin: 0;
  font-size: 1.25rem;
  color: var(--text-primary);
  font-weight: 600;
}

.status-filter {
  padding: 0.5rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s ease;
}

.status-filter:hover,
.status-filter:focus {
  border-color: #ff4444;
  outline: none;
}

/* Incidents List */
.incidents-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  max-height: 500px;
  flex: 1;
  overflow-y: auto;
}

.incident-item {
  padding: 1rem;
  border: 1px solid var(--border-light);
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.incident-item:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
}

.incident-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
}

.incident-id {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-secondary);
}

.status-badge {
  display: inline-block;
  padding: 0.25rem 0.75rem;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
}

.status-badge.pending {
  background-color: #fff4e6;
  color: #ff8c00;
}

.status-badge.responding {
  background-color: #ffe6e6;
  color: #ff4444;
}

.status-badge.contained {
  background-color: #e6f4ff;
  color: #0066cc;
}

.status-badge.resolved {
  background-color: #e6ffe6;
  color: #00aa00;
}

.incident-title {
  font-weight: 600;
  color: var(--text-primary);
  margin: 0.25rem 0;
  font-size: 0.95rem;
}

.incident-location {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.85rem;
  color: var(--text-secondary);
  margin: 0.5rem 0 0.25rem 0;
}

.incident-time {
  font-size: 0.8rem;
  color: var(--text-secondary);
  margin: 0;
}

.loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem 1rem;
  gap: 1rem;
  text-align: center;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid var(--border-light);
  border-top-color: #ff4444;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.no-data {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  text-align: center;
  color: var(--text-secondary);
}

/* Incident Details Modal */
.incident-details {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.detail-field {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.detail-field label {
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.95rem;
}

.detail-field p {
  margin: 0;
  color: var(--text-secondary);
}

.severity-badge {
  display: inline-block;
  width: fit-content;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.9rem;
}

.severity-badge.low {
  background-color: #e6ffe6;
  color: #00aa00;
}

.severity-badge.medium {
  background-color: #fff4e6;
  color: #ff8c00;
}

.severity-badge.high {
  background-color: #ffe6e6;
  color: #ff4444;
}

.incident-photo {
  width: 100%;
  border-radius: 8px;
  max-height: 300px;
  object-fit: cover;
}

.form-control {
  padding: 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  font-size: 0.95rem;
  font-family: inherit;
  color: var(--text-primary);
  background-color: var(--bg-primary);
}

.form-control:focus {
  outline: none;
  border-color: #ff4444;
  box-shadow: 0 0 0 2px rgba(255, 68, 68, 0.1);
}

/* Responsive */
@media (max-width: 1200px) {
  .dashboard-content {
    grid-template-columns: 1fr;
  }

  .map-wrapper {
    height: 350px;
  }
}

@media (max-width: 768px) {
  .dashboard-content-wrapper {
    padding: 1rem;
  }

  .dashboard-header {
    margin-bottom: 1rem;
  }

  .dashboard-header p {
    font-size: 0.9rem;
  }

  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .stat-card {
    flex-direction: column;
    text-align: center;
    padding: 1rem;
  }

  .stat-icon {
    margin-bottom: 0.5rem;
  }

  .stat-label {
    font-size: 0.8rem;
  }

  .stat-value {
    font-size: 1.5rem;
  }

  .dashboard-content {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }

  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }

  .section-header h2 {
    font-size: 1.1rem;
  }

  .status-filter {
    width: 100%;
  }

  .map-wrapper {
    height: 300px;
  }

  .incidents-list {
    max-height: 300px;
  }
}

@media (max-width: 480px) {
  .dashboard-content-wrapper {
    padding: 0.75rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
  }

  .stat-card {
    padding: 0.75rem;
  }

  .stat-label {
    font-size: 0.75rem;
  }

  .stat-value {
    font-size: 1.3rem;
  }

  .section-header h2 {
    font-size: 1rem;
  }

  .map-wrapper {
    height: 250px;
  }

  .incidents-list {
    max-height: 250px;
  }

  .incident-item {
    padding: 0.5rem;
  }

  .incident-id {
    font-size: 0.75rem;
  }

  .incident-title,
  .incident-location,
  .incident-time {
    font-size: 0.8rem;
  }
}
</style>
