<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Incidents Management"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <h2>All Incidents</h2>
          <div class="filter-controls">
            <select v-model="statusFilter" class="filter-select">
              <option value="all">All Status</option>
              <option value="pending">Pending</option>
              <option value="responding">Responding</option>
              <option value="contained">Contained</option>
              <option value="resolved">Resolved</option>
            </select>
          </div>
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Location</th>
                <th>Status</th>
                <th>Date</th>
                <th class="actions-col">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="incident in filteredIncidents" :key="incident.id">
                <td>#{{ incident.id }}</td>
                <td>{{ incident.title }}</td>
                <td>{{ incident.location }}</td>
                <td>
                  <span :class="['status-badge', incident.status]">
                    {{ formatStatus(incident.status) }}
                  </span>
                </td>
                <td>{{ formatDate(incident.created_at) }}</td>
                <td>
                  <div class="action-icons">
                    <!-- ✅ View -->
                    <button
                      class="icon-btn"
                      type="button"
                      title="View"
                      aria-label="View incident"
                      @click="viewIncident(incident)"
                    >
                      <Eye
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>

                    <!-- ✅ Edit -->
                    <button
                      class="icon-btn"
                      type="button"
                      title="Edit"
                      aria-label="Edit incident"
                      @click="editIncident(incident)"
                    >
                      <Pencil
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>

                    <!-- ✅ Delete -->
                    <button
                      class="icon-btn delete"
                      type="button"
                      title="Delete"
                      aria-label="Delete incident"
                      @click="deleteIncident(incident.id)"
                    >
                      <Trash2
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="filteredIncidents.length === 0">
                <td colspan="6" class="empty-row">
                  No incidents found for the selected status.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Optional empty state -->
        <div class="empty-state" v-if="incidents.length === 0">
          <h3>No incidents yet</h3>
          <p>Encoded reports and incoming incidents will appear here.</p>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Plus, Eye, Pencil, Trash2 } from "lucide-vue-next";

const theme = ref("light");
const statusFilter = ref("all");

/* ✅ Hard-coded demo data */
const incidents = ref([
  {
    id: 101,
    title: "Structure Fire - Residential",
    location: "Brgy. San Isidro, Purok 2",
    status: "pending",
    created_at: "2026-02-16T08:35:00",
  },
  {
    id: 102,
    title: "Grass Fire Near Highway",
    location: "Brgy. Poblacion, National Road",
    status: "responding",
    created_at: "2026-02-16T09:10:00",
  },
  {
    id: 103,
    title: "Electrical Fire - Storefront",
    location: "Brgy. Maligaya, Public Market",
    status: "contained",
    created_at: "2026-02-15T16:22:00",
  },
  {
    id: 104,
    title: "Vehicle Fire",
    location: "Brgy. Riverside, Bridge Area",
    status: "resolved",
    created_at: "2026-02-15T11:05:00",
  },
  {
    id: 105,
    title: "Kitchen Fire - Apartment",
    location: "Brgy. Central, Block 5",
    status: "pending",
    created_at: "2026-02-14T20:40:00",
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatStatus = (status) =>
  status.charAt(0).toUpperCase() + status.slice(1);

const formatDate = (date) => {
  const d = new Date(date);
  return d.toLocaleDateString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
};

/* ✅ FIXED: must close computed with `});` */
const filteredIncidents = computed(() => {
  if (statusFilter.value === "all") return incidents.value;
  return incidents.value.filter((i) => i.status === statusFilter.value);
});

const openCreateModal = () => {
  console.log("Open create modal");
};

const viewIncident = (incident) => {
  console.log("View incident:", incident);
};

const editIncident = (incident) => {
  console.log("Edit incident:", incident);
};

const deleteIncident = (id) => {
  console.log("Delete incident:", id);
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.page-content {
  flex: 1;
  padding: 2rem;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.section-header h2 {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.5rem;
}

.filter-controls {
  display: flex;
  gap: 1rem;
}

.filter-select {
  padding: 0.5rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}

.table-wrapper {
  overflow-x: auto;
  border-radius: 8px;
  border: 1px solid var(--border-light);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  background-color: var(--bg-secondary);
}

.data-table thead {
  background-color: var(--bg-primary);
  border-bottom: 2px solid var(--border-light);
}

.data-table th {
  padding: 1rem;
  text-align: left;
  color: var(--text-primary);
  font-weight: 600;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.data-table td {
  padding: 1rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
}

.data-table tbody tr:hover {
  background-color: var(--bg-primary);
}

.actions-col {
  width: 210px;
}

.status-badge {
  display: inline-block;
  padding: 0.4rem 0.8rem;
  border-radius: 4px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.status-badge.pending {
  background-color: rgba(255, 193, 7, 0.1);
  color: #ffc107;
}

.status-badge.responding {
  background-color: rgba(244, 67, 54, 0.1);
  color: #f44336;
}

.status-badge.contained {
  background-color: rgba(33, 150, 243, 0.1);
  color: #2196f3;
}

.status-badge.resolved {
  background-color: rgba(76, 175, 80, 0.1);
  color: #4caf50;
}

/* Top action button */
.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
  font-size: 0.9rem;
}

.action-btn.primary {
  background-color: #ff4444;
  color: white;
}

.action-btn.primary:hover {
  background-color: #ff2222;
  transform: translateY(-1px);
}

/* Actions cell */
.action-icons {
  display: flex;
  gap: 0.5rem;
}

/* ============================================
   ✅ OPTION B FIX (do NOT change global css)
   Global style.css defines `.icon-btn` as 16x16
   so we override ONLY when it is a button.
   ============================================ */
button.icon-btn {
  width: auto !important;
  height: auto !important;
  margin-right: 0 !important;
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 4px;
  padding: 0.4rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  line-height: 0;
}

button.icon-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

button.icon-btn.delete:hover {
  background-color: rgba(255, 68, 68, 0.1);
}

/* ✅ Force lucide SVG to be visible even if global CSS affects SVG */
button.icon-btn :deep(svg) {
  display: block !important;
  width: 16px !important;
  height: 16px !important;
  stroke: currentColor !important;
  fill: none !important;
  opacity: 1 !important;
  visibility: visible !important;
}

.btn-icon {
  display: block;
  color: currentColor;
}

.empty-row {
  text-align: center;
  padding: 1.25rem !important;
  color: var(--text-secondary);
}

.empty-state {
  margin-top: 1rem;
  text-align: center;
  padding: 1.25rem 1rem;
  border-radius: 12px;
  border: 1px dashed var(--border-light);
  background: var(--bg-secondary);
}

@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .filter-controls {
    width: 100%;
  }

  .filter-select {
    width: 100%;
  }

  .data-table {
    font-size: 0.8rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.6rem 0.4rem;
  }

  .data-table th {
    font-size: 0.7rem;
  }

  .status-badge {
    font-size: 0.7rem;
    padding: 0.3rem 0.5rem;
  }

  .action-icons {
    flex-direction: column;
    gap: 0.3rem;
  }

  button.icon-btn {
    padding: 0.3rem;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .section-header h2 {
    font-size: 1rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.5rem 0.3rem;
    font-size: 0.7rem;
  }

  .data-table th {
    font-size: 0.65rem;
  }

  button.icon-btn {
    padding: 0.3rem;
  }

  button.icon-btn :deep(svg) {
    width: 16px !important;
    height: 16px !important;
  }
}
</style>
