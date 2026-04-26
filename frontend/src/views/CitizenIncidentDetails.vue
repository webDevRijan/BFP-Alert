<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Incident Details"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div v-if="incident" class="details-container">
          <!-- Back Button -->
          <button class="back-btn" @click="goBack">
            <ChevronLeft size="20" />
            <span>Back to Nearby Incidents</span>
          </button>

          <!-- Incident Header -->
          <div class="incident-header-section">
            <div class="header-top">
              <h1>{{ incident.title }}</h1>
              <span :class="['status-badge', incident.status]">
                {{ formatStatus(incident.status) }}
              </span>
            </div>
            <p class="incident-date">
              Reported on {{ formatDate(incident.created_at) }}
            </p>
          </div>

          <!-- Details Grid -->
          <div class="details-grid">
            <!-- Location Card -->
            <div class="detail-card">
              <div class="card-header">
                <MapPin size="24" class="card-icon" />
                <h3>Location</h3>
              </div>
              <p class="card-content">{{ incident.location }}</p>
              <p class="card-meta">{{ incident.distance }} km away</p>
            </div>

            <!-- Description Card -->
            <div class="detail-card">
              <div class="card-header">
                <AlertCircle size="24" class="card-icon" />
                <h3>Description</h3>
              </div>
              <p class="card-content">{{ incident.description }}</p>
            </div>

            <!-- Status Card -->
            <div class="detail-card">
              <div class="card-header">
                <Clock size="24" class="card-icon" />
                <h3>Current Status</h3>
              </div>
              <p class="card-content">{{ formatStatus(incident.status) }}</p>
              <p class="card-meta">Last updated a few minutes ago</p>
            </div>

            <!-- Response Team Card -->
            <div class="detail-card">
              <div class="card-header">
                <Users size="24" class="card-icon" />
                <h3>Response Team</h3>
              </div>
              <p class="card-content">BFP Station 3</p>
              <p class="card-meta">2 units deployed • ~5 min ETA</p>
            </div>
          </div>

          <!-- Additional Info Section -->
          <div class="additional-info">
            <h3>Additional Information</h3>
            <div class="info-list">
              <div class="info-item">
                <span class="info-label">Incident Type:</span>
                <span class="info-value">{{
                  getIncidentType(incident.title)
                }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">Severity:</span>
                <span class="info-value severity-high">High</span>
              </div>
              <div class="info-item">
                <span class="info-label">Estimated Duration:</span>
                <span class="info-value">30-45 minutes</span>
              </div>
              <div class="info-item">
                <span class="info-label">Barangay:</span>
                <span class="info-value">{{
                  extractBarangay(incident.location)
                }}</span>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="action-buttons">
            <button class="btn btn-primary">
              <Phone size="18" />
              <span>Report Update</span>
            </button>
            <button class="btn btn-secondary">
              <MapPin size="18" />
              <span>View on Map</span>
            </button>
          </div>

          <!-- Contact Emergency Card -->
          <div class="emergency-card">
            <h3>Need Help?</h3>
            <p>
              If you have any information about this incident or need emergency
              assistance:
            </p>
            <button class="btn btn-emergency">
              <Phone size="18" />
              <span>Call Emergency (911)</span>
            </button>
          </div>
        </div>

        <div v-else class="empty-state">
          <AlertCircle size="48" class="empty-icon" />
          <h3>Incident Not Found</h3>
          <p>The incident details could not be loaded.</p>
          <button class="btn btn-primary" @click="goBack">Go Back</button>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter, useRoute } from "vue-router";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import {
  MapPin,
  AlertCircle,
  Clock,
  Users,
  ChevronLeft,
  Phone,
} from "lucide-vue-next";

const router = useRouter();
const route = useRoute();
const theme = ref("light");
const incident = ref(null);

// Sample incidents data (in production, this would come from API)
const allIncidents = [
  {
    id: 1,
    title: "Structure Fire",
    location: "Barangay San Isidro",
    status: "responding",
    description: "Fire in residential building.",
    distance: 0.8,
    created_at: "2026-02-15T10:30:00",
  },
  {
    id: 2,
    title: "Vehicle Fire",
    location: "Barangay Maligaya",
    status: "open",
    description: "Car fire in parking area.",
    distance: 1.2,
    created_at: "2026-02-15T09:15:00",
  },
  {
    id: 3,
    title: "Grass Fire",
    location: "Barangay Poblacion",
    status: "responding",
    description: "Brush fire near residential area.",
    distance: 2.3,
    created_at: "2026-02-14T15:45:00",
  },
];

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
    hour: "2-digit",
    minute: "2-digit",
  });
};

const getIncidentType = (title) => {
  const types = {
    "Structure Fire": "Building Fire",
    "Vehicle Fire": "Automobile Fire",
    "Grass Fire": "Wildfire/Grass Fire",
  };
  return types[title] || title;
};

const extractBarangay = (location) => {
  // Extract barangay name from location string
  const parts = location.split(" ");
  return parts[parts.length - 1];
};

const goBack = () => {
  router.push("/citizen/nearby");
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);

  // Get incident ID from route params
  const incidentId = parseInt(route.params.id);

  // Find the incident from the sample data
  incident.value = allIncidents.find((inc) => inc.id === incidentId) || null;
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

.page-content {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

.details-container {
  max-width: 900px;
  margin: 0 auto;
}

.back-btn {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: none;
  border: none;
  color: var(--primary-color);
  cursor: pointer;
  font-size: 0.95rem;
  font-weight: 600;
  margin-bottom: 1.5rem;
  transition: all 0.2s ease;
}

.back-btn:hover {
  transform: translateX(-4px);
}

.incident-header-section {
  margin-bottom: 2.5rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid var(--border-light);
}

.header-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.75rem;
}

.incident-header-section h1 {
  margin: 0;
  font-size: 2rem;
  color: var(--text-primary);
  font-weight: 700;
}

.status-badge {
  display: inline-block;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  font-size: 0.85rem;
  font-weight: 600;
  white-space: nowrap;
  text-transform: capitalize;
}

.status-badge.responding {
  background-color: rgba(255, 193, 7, 0.15);
  color: #ffc107;
}

.status-badge.open {
  background-color: rgba(244, 67, 54, 0.15);
  color: #f44336;
}

.status-badge.resolved {
  background-color: rgba(76, 175, 80, 0.15);
  color: #4caf50;
}

.incident-date {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
}

.details-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2.5rem;
}

.detail-card {
  padding: 1.5rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  transition: all 0.2s ease;
}

.detail-card:hover {
  border-color: var(--primary-color);
  box-shadow: 0 2px 8px rgba(255, 68, 68, 0.1);
}

.card-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.card-icon {
  color: var(--primary-color);
  flex-shrink: 0;
}

.card-header h3 {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-primary);
  font-weight: 600;
}

.card-content {
  margin: 0 0 0.5rem 0;
  font-size: 0.95rem;
  color: var(--text-primary);
  line-height: 1.5;
}

.card-meta {
  margin: 0;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.additional-info {
  margin-bottom: 2.5rem;
  padding: 1.5rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
}

.additional-info h3 {
  margin: 0 0 1rem 0;
  font-size: 1.2rem;
  color: var(--text-primary);
  font-weight: 600;
}

.info-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.info-label {
  font-size: 0.85rem;
  color: var(--text-secondary);
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.info-value {
  font-size: 0.95rem;
  color: var(--text-primary);
  font-weight: 500;
}

.severity-high {
  color: #f44336;
}

.action-buttons {
  display: flex;
  gap: 1rem;
  margin-bottom: 2rem;
  flex-wrap: wrap;
}

.btn {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.95rem;
  transition: all 0.2s ease;
}

.btn-primary {
  background-color: var(--primary-color);
  color: white;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.btn-secondary {
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border-light);
}

.btn-secondary:hover {
  border-color: var(--primary-color);
  color: var(--primary-color);
}

.emergency-card {
  padding: 1.5rem;
  background: linear-gradient(
    135deg,
    rgba(244, 67, 54, 0.1),
    rgba(255, 193, 7, 0.1)
  );
  border: 1px solid rgba(244, 67, 54, 0.3);
  border-radius: 8px;
  margin-bottom: 1rem;
}

.emergency-card h3 {
  margin: 0 0 0.5rem 0;
  color: #f44336;
  font-weight: 600;
}

.emergency-card p {
  margin: 0 0 1rem 0;
  color: var(--text-primary);
  font-size: 0.95rem;
}

.btn-emergency {
  background-color: #f44336;
  color: white;
  width: 100%;
  justify-content: center;
}

.btn-emergency:hover {
  background-color: #d32f2f;
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.empty-state {
  text-align: center;
  padding: 3rem 2rem;
}

.empty-icon {
  color: var(--text-secondary);
  margin-bottom: 1rem;
}

.empty-state h3 {
  margin: 0 0 0.5rem 0;
  font-size: 1.5rem;
  color: var(--text-primary);
}

.empty-state p {
  margin: 0 0 1.5rem 0;
  color: var(--text-secondary);
}

@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .incident-header-section h1 {
    font-size: 1.5rem;
  }

  .header-top {
    flex-direction: column;
    align-items: flex-start;
  }

  .details-grid {
    grid-template-columns: 1fr;
  }

  .action-buttons {
    flex-direction: column;
  }

  .btn {
    width: 100%;
    justify-content: center;
  }

  .info-list {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .incident-header-section h1 {
    font-size: 1.25rem;
  }

  .details-grid {
    gap: 1rem;
  }

  .detail-card {
    padding: 1rem;
  }
}
</style>
