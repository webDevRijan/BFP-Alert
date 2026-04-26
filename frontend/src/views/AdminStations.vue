<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Fire Stations"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn primary"
            type="button"
            @click="openAddStation"
          >
            <Plus
              class="btn-icon"
              :size="18"
              :stroke-width="2.2"
              :color="'currentColor'"
            />
            <span>Add Station</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <div class="section-left">
            <h2>Oriental Mindoro Stations</h2>
            <p class="section-subtitle">
              View station coverage, availability, and basic operational
              capacity.
            </p>
          </div>

          <div class="section-right">
            <div class="search-wrap">
              <Search
                class="search-icon"
                :size="16"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
              <input
                v-model="searchQuery"
                class="search-input"
                type="text"
                placeholder="Search station, municipality, or address…"
                aria-label="Search stations"
              />
            </div>

            <select
              v-model="statusFilter"
              class="filter-select"
              aria-label="Filter by status"
            >
              <option value="all">All Status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>

            <button
              class="view-toggle"
              type="button"
              @click="toggleViewMode"
              :title="viewModeTitle"
            >
              <component
                :is="viewMode === 'grid' ? LayoutGrid : List"
                class="btn-icon"
                :size="18"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
            </button>
          </div>
        </div>

        <!-- Summary strip -->
        <div class="summary-strip">
          <div class="summary-item">
            <span class="summary-label">Total</span>
            <span class="summary-value">{{ stations.length }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Active</span>
            <span class="summary-value">{{ activeCount }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Inactive</span>
            <span class="summary-value">{{ inactiveCount }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Total Units</span>
            <span class="summary-value">{{ totalUnits }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Personnel</span>
            <span class="summary-value">{{ totalPersonnel }}</span>
          </div>
        </div>

        <!-- GRID VIEW -->
        <div v-if="viewMode === 'grid'" class="grid-layout">
          <div
            v-for="station in filteredStations"
            :key="station.id"
            class="station-card"
          >
            <div class="card-top">
              <div class="station-name-wrap">
                <h3 class="station-name">{{ station.name }}</h3>
                <span class="status-badge" :class="station.status">
                  {{ formatStatus(station.status) }}
                </span>
              </div>

              <p class="station-sub">
                <MapPin
                  class="meta-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <span>{{ station.municipality }}, Oriental Mindoro</span>
              </p>
            </div>

            <div class="card-body">
              <div class="meta-row">
                <Building2
                  class="meta-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <div class="meta-text">
                  <span class="meta-label">Address</span>
                  <span class="meta-value">{{ station.address }}</span>
                </div>
              </div>

              <div class="meta-row">
                <Phone
                  class="meta-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <div class="meta-text">
                  <span class="meta-label">Contact</span>
                  <span class="meta-value">{{ station.contact }}</span>
                </div>
              </div>

              <div class="meta-grid">
                <div class="stat-pill">
                  <Truck
                    class="pill-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  <div class="pill-text">
                    <span class="pill-label">Units</span>
                    <span class="pill-value">{{ station.units }}</span>
                  </div>
                </div>

                <div class="stat-pill">
                  <Users
                    class="pill-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  <div class="pill-text">
                    <span class="pill-label">Personnel</span>
                    <span class="pill-value">{{ station.personnel }}</span>
                  </div>
                </div>
              </div>

              <div class="coverage">
                <span class="coverage-label">Coverage</span>
                <div class="coverage-tags">
                  <span
                    v-for="(tag, idx) in station.coverage"
                    :key="idx"
                    class="coverage-tag"
                  >
                    {{ tag }}
                  </span>
                </div>
              </div>
            </div>

            <div class="card-actions">
              <button
                class="icon-btn"
                type="button"
                title="View"
                aria-label="View station"
                @click="viewStation(station)"
              >
                <Eye
                  class="btn-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
              </button>

              <button
                class="icon-btn"
                type="button"
                title="Edit"
                aria-label="Edit station"
                @click="editStation(station)"
              >
                <Pencil
                  class="btn-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
              </button>

              <button
                class="icon-btn delete"
                type="button"
                title="Delete"
                aria-label="Delete station"
                @click="deleteStation(station.id)"
              >
                <Trash2
                  class="btn-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
              </button>
            </div>
          </div>

          <div v-if="filteredStations.length === 0" class="empty-state">
            <h3>No stations found</h3>
            <p>Try adjusting your search or status filter.</p>
          </div>
        </div>

        <!-- LIST VIEW -->
        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Station</th>
                <th>Municipality</th>
                <th>Status</th>
                <th>Units</th>
                <th>Personnel</th>
                <th>Contact</th>
                <th class="actions-col">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="station in filteredStations" :key="station.id">
                <td>
                  <div class="cell-title">
                    <span class="cell-main">{{ station.name }}</span>
                    <span class="cell-sub">{{ station.address }}</span>
                  </div>
                </td>

                <td>{{ station.municipality }}</td>

                <td>
                  <span class="status-badge" :class="station.status">
                    {{ formatStatus(station.status) }}
                  </span>
                </td>

                <td>{{ station.units }}</td>
                <td>{{ station.personnel }}</td>
                <td>{{ station.contact }}</td>

                <td>
                  <div class="action-icons">
                    <button
                      class="icon-btn"
                      type="button"
                      title="View"
                      aria-label="View station"
                      @click="viewStation(station)"
                    >
                      <Eye
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>
                    <button
                      class="icon-btn"
                      type="button"
                      title="Edit"
                      aria-label="Edit station"
                      @click="editStation(station)"
                    >
                      <Pencil
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>
                    <button
                      class="icon-btn delete"
                      type="button"
                      title="Delete"
                      aria-label="Delete station"
                      @click="deleteStation(station.id)"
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

              <tr v-if="filteredStations.length === 0">
                <td colspan="7" class="empty-row">
                  No stations found for your filters.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Optional empty state -->
        <div class="empty-state" v-if="stations.length === 0">
          <h3>No stations yet</h3>
          <p>Added stations will appear here.</p>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";

/**
 * ✅ lucide-vue-next icons
 * Ensure installed: npm i lucide-vue-next
 */
import {
  Plus,
  Search,
  LayoutGrid,
  List,
  MapPin,
  Phone,
  Building2,
  Truck,
  Users,
  Eye,
  Pencil,
  Trash2,
} from "lucide-vue-next";

const theme = ref("light");

/* UI state */
const searchQuery = ref("");
const statusFilter = ref("all");
const viewMode = ref("grid"); // 'grid' | 'list'

/* ✅ Hard-coded demo data (Oriental Mindoro) */
const stations = ref([
  {
    id: 1,
    name: "BFP Calapan City Fire Station",
    municipality: "Calapan City",
    address: "Brgy. Guinobatan, Calapan City",
    contact: "(043) 288-1234",
    units: 4,
    personnel: 42,
    status: "active",
    coverage: ["Urban core", "Port area", "Industrial"],
  },
  {
    id: 2,
    name: "BFP Roxas Fire Station",
    municipality: "Roxas",
    address: "Brgy. San Aquilino, Roxas",
    contact: "(043) 289-5678",
    units: 2,
    personnel: 24,
    status: "active",
    coverage: ["Highway corridor", "Residential"],
  },
  {
    id: 3,
    name: "BFP Naujan Fire Station",
    municipality: "Naujan",
    address: "Brgy. Poblacion, Naujan",
    contact: "(043) 287-9012",
    units: 3,
    personnel: 31,
    status: "active",
    coverage: ["Town proper", "Coastal barangays"],
  },
  {
    id: 4,
    name: "BFP Pinamalayan Fire Station",
    municipality: "Pinamalayan",
    address: "Brgy. Marfrancisco, Pinamalayan",
    contact: "(043) 286-3344",
    units: 3,
    personnel: 29,
    status: "active",
    coverage: ["Market district", "Residential clusters"],
  },
  {
    id: 5,
    name: "BFP Puerto Galera Fire Sub-Station",
    municipality: "Puerto Galera",
    address: "Brgy. Sabang, Puerto Galera",
    contact: "(043) 285-7788",
    units: 1,
    personnel: 14,
    status: "inactive",
    coverage: ["Tourism zone", "Beachfront"],
  },
  {
    id: 6,
    name: "BFP Bongabong Fire Station",
    municipality: "Bongabong",
    address: "Brgy. Poblacion, Bongabong",
    contact: "(043) 284-1122",
    units: 2,
    personnel: 20,
    status: "active",
    coverage: ["Town proper", "Agricultural areas"],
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

const viewModeTitle = computed(() =>
  viewMode.value === "grid" ? "Switch to list view" : "Switch to grid view",
);

const toggleViewMode = () => {
  viewMode.value = viewMode.value === "grid" ? "list" : "grid";
};

const filteredStations = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  return stations.value
    .filter((s) =>
      statusFilter.value === "all" ? true : s.status === statusFilter.value,
    )
    .filter((s) => {
      if (!q) return true;
      return (
        s.name.toLowerCase().includes(q) ||
        s.municipality.toLowerCase().includes(q) ||
        s.address.toLowerCase().includes(q)
      );
    });
});

/* Summary computed values */
const activeCount = computed(
  () => stations.value.filter((s) => s.status === "active").length,
);
const inactiveCount = computed(
  () => stations.value.filter((s) => s.status === "inactive").length,
);
const totalUnits = computed(() =>
  stations.value.reduce((sum, s) => sum + (Number(s.units) || 0), 0),
);
const totalPersonnel = computed(() =>
  stations.value.reduce((sum, s) => sum + (Number(s.personnel) || 0), 0),
);

const openAddStation = () => {
  console.log("Open add station modal");
};

const viewStation = (station) => {
  console.log("View station:", station);
  // TODO: modal/page
};

const editStation = (station) => {
  console.log("Edit station:", station);
  // TODO: modal/page
};

const deleteStation = (id) => {
  console.log("Delete station:", id);
  // TODO: API call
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
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1rem;
}

.section-left h2 {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.55rem;
  letter-spacing: -0.02em;
}

.section-subtitle {
  margin: 0.4rem 0 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
  line-height: 1.4;
}

.section-right {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.search-wrap {
  position: relative;
  min-width: 280px;
  flex: 1;
  max-width: 420px;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-tertiary);
  pointer-events: none;
}

.search-input {
  width: 100%;
  padding: 0.6rem 0.9rem 0.6rem 2.2rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.filter-select {
  padding: 0.6rem 0.9rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}

.view-toggle {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  border-radius: 10px;
  padding: 0.55rem 0.65rem;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.view-toggle:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
}

/* Summary strip */
.summary-strip {
  display: grid;
  grid-template-columns: repeat(5, minmax(160px, 1fr));
  gap: 0.75rem;
  margin: 0.75rem 0 1.25rem;
}

.summary-item {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 14px;
  padding: 0.85rem 0.95rem;
}

.summary-label {
  display: block;
  font-size: 0.78rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.summary-value {
  display: block;
  margin-top: 0.25rem;
  font-size: 1.25rem;
  color: var(--text-primary);
}

/* Grid cards */
.grid-layout {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 1rem;
}

.station-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
  transition:
    transform 0.18s ease,
    box-shadow 0.18s ease,
    border-color 0.18s ease;
  display: flex;
  flex-direction: column;
}

.station-card:hover {
  transform: translateY(-2px);
  border-color: rgba(255, 68, 68, 0.35);
  box-shadow: 0 14px 30px rgba(0, 0, 0, 0.09);
}

.card-top {
  padding: 1rem 1rem 0.8rem;
  border-bottom: 1px solid var(--border-light);
}

.station-name-wrap {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.station-name {
  margin: 0;
  font-size: 1.08rem;
  color: var(--text-primary);
  letter-spacing: -0.01em;
  line-height: 1.25;
}

.station-sub {
  margin: 0.65rem 0 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--text-secondary);
  font-size: 0.92rem;
}

.card-body {
  padding: 0.95rem 1rem 1rem;
  flex: 1;
}

.meta-row {
  display: flex;
  gap: 0.65rem;
  align-items: flex-start;
  margin-bottom: 0.7rem;
}

.meta-icon {
  color: var(--text-tertiary);
  flex-shrink: 0;
  margin-top: 0.05rem;
}

.meta-text {
  display: grid;
  gap: 0.15rem;
}

.meta-label {
  font-size: 0.75rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.meta-value {
  color: var(--text-primary);
  font-size: 0.93rem;
  line-height: 1.35;
}

.meta-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.6rem;
  margin: 0.85rem 0 0.9rem;
}

.stat-pill {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.65rem 0.75rem;
  border-radius: 14px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.pill-icon {
  color: var(--text-tertiary);
  flex-shrink: 0;
}

.pill-text {
  display: grid;
  gap: 0.05rem;
}

.pill-label {
  font-size: 0.75rem;
  color: var(--text-secondary);
}

.pill-value {
  color: var(--text-primary);
}

.coverage {
  margin-top: 0.85rem;
}

.coverage-label {
  display: block;
  font-size: 0.75rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  margin-bottom: 0.45rem;
}

.coverage-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.coverage-tag {
  font-size: 0.78rem;
  color: var(--text-primary);
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  padding: 0.28rem 0.55rem;
  border-radius: 999px;
}

.card-actions {
  display: flex;
  gap: 0.5rem;
  padding: 0.85rem 1rem;
  border-top: 1px solid var(--border-light);
}

/* Status badge */
.status-badge {
  padding: 0.3rem 0.75rem;
  border-radius: 999px;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  white-space: nowrap;
}

.status-badge.active {
  border-color: rgba(76, 175, 80, 0.35);
  background: rgba(76, 175, 80, 0.1);
  color: #4caf50;
}

.status-badge.inactive {
  border-color: rgba(158, 158, 158, 0.35);
  background: rgba(158, 158, 158, 0.1);
  color: #9e9e9e;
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
  border-radius: 12px;
  padding: 0.45rem;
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
  background-color: rgba(255, 68, 68, 0.08);
  border-color: #ff4444;
  color: #ff4444;
}

/* ✅ Force lucide SVG visible */
button.icon-btn :deep(svg) {
  display: block !important;
  width: 16px !important;
  height: 16px !important;
  stroke: currentColor !important;
  fill: none !important;
  opacity: 1 !important;
  visibility: visible !important;
}

.action-icons {
  display: flex;
  gap: 0.5rem;
}

.table-wrapper {
  overflow-x: auto;
  border-radius: 12px;
  border: 1px solid var(--border-light);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  background-color: var(--bg-secondary);
  font-size: 0.9rem;
}

.data-table thead {
  background-color: var(--bg-primary);
  border-bottom: 2px solid var(--border-light);
}

.data-table th {
  padding: 1rem;
  text-align: left;
  color: var(--text-primary);
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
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
  width: 170px;
}

.cell-title {
  display: grid;
  gap: 0.15rem;
}

.cell-main {
  color: var(--text-primary);
}

.cell-sub {
  color: var(--text-secondary);
  font-size: 0.85rem;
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

/* Buttons (header) */
.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border: none;
  border-radius: 10px;
  cursor: pointer;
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

.btn-icon {
  display: block;
  color: currentColor;
}

/* Responsive */
@media (max-width: 1024px) {
  .summary-strip {
    grid-template-columns: repeat(3, minmax(160px, 1fr));
  }

  .search-wrap {
    min-width: 220px;
  }
}

@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .section-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .section-right {
    width: 100%;
    justify-content: flex-start;
  }

  .search-wrap {
    max-width: none;
    width: 100%;
    min-width: 0;
  }

  .filter-select {
    width: 100%;
  }

  .summary-strip {
    grid-template-columns: 1fr 1fr;
  }

  .grid-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .summary-strip {
    grid-template-columns: 1fr;
  }

  .meta-grid {
    grid-template-columns: 1fr;
  }

  .card-actions {
    gap: 0.4rem;
  }

  button.icon-btn {
    padding: 0.4rem;
  }
}
</style>
