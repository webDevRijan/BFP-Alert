<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Dashboard"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <!-- Content -->
      <div class="page-content">
        <div class="dashboard-header">
          <p>Welcome back, citizen!</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-icon">
              <AlertCircle size="32" />
            </div>
            <div class="stat-info">
              <p class="stat-label">Total Reports</p>
              <p class="stat-value">12</p>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <Clock size="32" />
            </div>
            <div class="stat-info">
              <p class="stat-label">Open Reports</p>
              <p class="stat-value">3</p>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-icon">
              <CheckCircle size="32" />
            </div>
            <div class="stat-info">
              <p class="stat-label">Resolved</p>
              <p class="stat-value">9</p>
            </div>
          </div>
        </div>

        <!-- Recent Reports Section -->
        <div class="section-header">
          <h2>Recent Reports</h2>
          <router-link to="/citizen/report" class="action-btn primary">
            <Plus size="18" />
            <span>Report New Incident</span>
          </router-link>
        </div>

        <div class="incidents-list">
          <div
            class="incident-card"
            v-for="incident in recentIncidents"
            :key="incident.id"
          >
            <div class="incident-header">
              <div class="incident-title">
                <h3>{{ incident.title }}</h3>
                <span :class="['status-badge', incident.status]">
                  {{ formatStatus(incident.status) }}
                </span>
              </div>
              <span class="incident-date">{{
                formatDate(incident.created_at)
              }}</span>
            </div>
            <p class="incident-location">
              <MapPin size="16" />
              {{ incident.location }}
            </p>
            <p class="incident-description">{{ incident.description }}</p>
            <div class="incident-actions">
              <button class="action-link" @click="viewIncident(incident.id)">
                View Details
              </button>
              <button
                class="action-link danger"
                @click="editIncident(incident.id)"
              >
                Edit
              </button>
            </div>
          </div>

          <div v-if="recentIncidents.length === 0" class="empty-state">
            <AlertCircle size="48" />
            <p>No reports yet. Report an incident to get started!</p>
            <router-link to="/citizen/report" class="action-btn primary">
              Report Incident
            </router-link>
          </div>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import {
  Menu,
  Moon,
  Sun,
  AlertCircle,
  Clock,
  CheckCircle,
  Plus,
  MapPin,
} from "lucide-vue-next";

const theme = ref("light");
const recentIncidents = ref([
  {
    id: 1,
    title: "Structure Fire",
    location: "Barangay San Isidro",
    status: "open",
    description: "Fire in residential building on Maple Street.",
    created_at: "2026-02-15T10:30:00",
  },
  {
    id: 2,
    title: "Car Fire",
    location: "Barangay Maligaya",
    status: "responding",
    description: "Vehicle fire in parking lot.",
    created_at: "2026-02-14T15:45:00",
  },
  {
    id: 3,
    title: "Grass Fire",
    location: "Barangay Poblacion",
    status: "resolved",
    description: "Small brush fire, contained.",
    created_at: "2026-02-13T12:20:00",
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatStatus = (status) => {
  return status.charAt(0).toUpperCase() + status.slice(1);
};

const formatDate = (dateString) => {
  const date = new Date(dateString);
  return date.toLocaleDateString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
};

const viewIncident = (id) => {
  console.log("View incident:", id);
};

const editIncident = (id) => {
  console.log("Edit incident:", id);
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.citizen-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

/* Header Bar */
.page-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem 2rem;
  background-color: var(--bg-secondary);
  border-bottom: 1px solid var(--border-light);
  position: sticky;
  top: 0;
  z-index: 50;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-left h1 {
  margin: 0;
  font-size: 1.75rem;
  color: var(--text-primary);
  font-weight: 700;
}

.theme-toggle-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

/* Content Area */
.page-content {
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
  padding: 1.5rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  border-color: #ff4444;
  box-shadow: 0 4px 12px rgba(255, 68, 68, 0.1);
  transform: translateY(-2px);
}

.stat-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 60px;
  height: 60px;
  border-radius: 8px;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.stat-info {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.stat-label {
  margin: 0;
  font-size: 0.9rem;
  color: var(--text-secondary);
  font-weight: 500;
}

.stat-value {
  margin: 0;
  font-size: 1.75rem;
  color: #ff4444;
  font-weight: 700;
}

/* Section Header */
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.section-header h2 {
  margin: 0;
  font-size: 1.3rem;
  color: var(--text-primary);
  font-weight: 700;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  text-decoration: none;
  font-size: 0.9rem;
}

.action-btn:hover {
  background-color: #ff2222;
  box-shadow: 0 4px 12px rgba(255, 68, 68, 0.3);
  transform: translateY(-2px);
}

.action-btn.primary {
  background-color: #ff4444;
}

/* Incidents List */
.incidents-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.incident-card {
  padding: 1.5rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  transition: all 0.2s ease;
}

.incident-card:hover {
  border-color: #ff4444;
  box-shadow: 0 2px 8px rgba(255, 68, 68, 0.1);
}

.incident-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 1rem;
  gap: 1rem;
}

.incident-title {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.incident-title h3 {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-primary);
  font-weight: 600;
}

.status-badge {
  display: inline-block;
  padding: 0.3rem 0.8rem;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  white-space: nowrap;
}

.status-badge.open {
  background-color: rgba(255, 152, 0, 0.1);
  color: #ff9800;
}

.status-badge.responding {
  background-color: rgba(33, 150, 243, 0.1);
  color: #2196f3;
}

.status-badge.resolved {
  background-color: rgba(76, 175, 80, 0.1);
  color: #4caf50;
}

.incident-date {
  color: var(--text-secondary);
  font-size: 0.85rem;
  white-space: nowrap;
}

.incident-location {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin: 0 0 0.75rem 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.incident-description {
  margin: 0 0 1rem 0;
  color: var(--text-primary);
  font-size: 0.95rem;
  line-height: 1.5;
}

.incident-actions {
  display: flex;
  gap: 1rem;
  align-items: center;
}

.action-link {
  background: none;
  border: none;
  color: #ff4444;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  text-decoration: none;
  padding: 0.25rem 0;
}

.action-link:hover {
  color: #ff2222;
  text-decoration: underline;
}

.action-link.danger {
  color: #ff4444;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem 2rem;
  color: var(--text-secondary);
  text-align: center;
}

.empty-state svg {
  margin-bottom: 1rem;
  opacity: 0.5;
}

.empty-state p {
  margin-bottom: 1.5rem;
  font-size: 1rem;
}

/* Responsive Design */
@media (max-width: 768px) {
  .page-header-bar {
    flex-direction: row;
    gap: 0.5rem;
    padding: 1rem 1.5rem;
    flex-wrap: wrap;
  }

  .header-left {
    flex: 1;
    min-width: 100%;
  }

  .header-left h1 {
    font-size: 1.3rem;
  }

  .menu-btn {
    display: flex;
  }

  .page-content {
    padding: 1rem;
  }

  .stats-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .stat-card {
    padding: 1rem;
  }

  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
  }

  .action-btn {
    width: 100%;
    justify-content: center;
  }

  .incident-card {
    padding: 1rem;
  }

  .incident-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .incident-date {
    width: 100%;
  }
}

@media (max-width: 480px) {
  .page-header-bar {
    padding: 0.75rem;
  }

  .header-left h1 {
    font-size: 1rem;
  }

  .menu-btn {
    padding: 0.4rem;
  }

  .page-content {
    padding: 0.75rem;
  }

  .dashboard-header p {
    font-size: 0.9rem;
  }

  .stats-grid {
    gap: 0.5rem;
  }

  .stat-card {
    padding: 0.75rem;
    gap: 0.75rem;
  }

  .stat-icon {
    width: 50px;
    height: 50px;
  }

  .stat-icon svg {
    width: 24px;
    height: 24px;
  }

  .stat-label {
    font-size: 0.8rem;
  }

  .stat-value {
    font-size: 1.5rem;
  }

  .section-header h2 {
    font-size: 1.1rem;
  }

  .action-btn span {
    display: none;
  }

  .action-btn {
    padding: 0.5rem;
  }

  .incident-card {
    padding: 0.75rem;
  }

  .incident-title h3 {
    font-size: 1rem;
  }

  .status-badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.6rem;
  }

  .incident-actions {
    gap: 0.5rem;
  }

  .action-link {
    font-size: 0.8rem;
  }
}
</style>
