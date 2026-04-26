<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Nearby Incidents"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="incidents-grid">
          <div
            class="incident-card"
            v-for="incident in nearbyIncidents"
            :key="incident.id"
          >
            <div class="incident-header">
              <h3>{{ incident.title }}</h3>
              <span :class="['status-badge', incident.status]">
                {{ formatStatus(incident.status) }}
              </span>
            </div>
            <div class="incident-location">
              <MapPin size="16" />
              <span>{{ incident.location }}</span>
              <span class="distance">({{ incident.distance }} km away)</span>
            </div>
            <p class="incident-description">{{ incident.description }}</p>
            <div class="incident-footer">
              <span class="incident-date">{{
                formatDate(incident.created_at)
              }}</span>
              <button class="view-btn" @click="viewIncident(incident.id)">
                View Details
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { MapPin } from "lucide-vue-next";

const theme = ref("light");
const router = useRouter();
const nearbyIncidents = ref([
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
  });
};

const viewIncident = (id) => {
  router.push(`/citizen/incident/${id}`);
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

.page-content {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

.incidents-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 1.5rem;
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
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.incident-header h3 {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-primary);
  font-weight: 600;
}

.status-badge {
  display: inline-block;
  padding: 0.3rem 0.8rem;
  border-radius: 20px;
  font-size: 0.7rem;
  font-weight: 600;
  text-transform: uppercase;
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

.incident-location {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.distance {
  color: #ff4444;
  font-weight: 600;
}

.incident-description {
  margin: 0 0 1rem 0;
  color: var(--text-primary);
  font-size: 0.95rem;
  line-height: 1.5;
}

.incident-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.incident-date {
  color: var(--text-secondary);
  font-size: 0.85rem;
}

.view-btn {
  padding: 0.5rem 1rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 4px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.85rem;
  transition: all 0.2s ease;
}

.view-btn:hover {
  background-color: #ff2222;
}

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

  .incidents-grid {
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 1rem;
  }

  .incident-card {
    padding: 1rem;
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

  .incidents-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .incident-card {
    padding: 0.75rem;
  }

  .incident-header h3 {
    font-size: 1rem;
  }

  .view-btn {
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
  }
}
</style>
