<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Barangays"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn primary"
            type="button"
            @click="openAddBarangay"
          >
            <Plus
              class="btn-icon"
              :size="18"
              :stroke-width="2.2"
              :color="'currentColor'"
            />
            <span>Add Barangay</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <div class="section-left">
            <h2>Barangay Directory</h2>
            <p class="section-subtitle">
              Keep a clean barangay master list for incident locations,
              reporting forms, and analytics.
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
                placeholder="Search code, barangay, or district…"
                aria-label="Search barangays"
              />
            </div>

            <select
              v-model="districtFilter"
              class="filter-select"
              aria-label="Filter by district"
            >
              <option value="all">All Districts</option>
              <option v-for="d in districts" :key="d" :value="d">
                {{ d }}
              </option>
            </select>

            <button
              class="view-toggle"
              type="button"
              @click="toggleViewMode"
              :title="viewModeTitle"
            >
              <component
                :is="viewMode === 'table' ? LayoutGrid : Table2"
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
            <span class="summary-label">Total Barangays</span>
            <span class="summary-value">{{ barangays.length }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Total Population</span>
            <span class="summary-value">{{
              totalPopulation.toLocaleString()
            }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Total Area (km²)</span>
            <span class="summary-value">{{ totalArea.toFixed(1) }}</span>
          </div>
        </div>

        <!-- CARD VIEW -->
        <div v-if="viewMode === 'cards'" class="grid-layout">
          <div v-for="b in filteredBarangays" :key="b.id" class="barangay-card">
            <div class="card-top">
              <div class="title-wrap">
                <h3 class="barangay-name">{{ b.name }}</h3>
                <span class="code-pill">{{ b.code }}</span>
              </div>
              <p class="district-line">
                <MapPin
                  class="meta-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <span>{{ b.district }}</span>
              </p>
            </div>

            <div class="card-body">
              <div class="stat-row">
                <Users
                  class="stat-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <div class="stat-text">
                  <span class="stat-label">Population</span>
                  <span class="stat-value">{{
                    b.population.toLocaleString()
                  }}</span>
                </div>
              </div>

              <div class="stat-row">
                <Square
                  class="stat-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <div class="stat-text">
                  <span class="stat-label">Area</span>
                  <span class="stat-value">{{ b.area }} km²</span>
                </div>
              </div>

              <div class="helper">
                <span class="helper-label">Why this matters</span>
                <p class="helper-text">
                  Used to standardize incident location entries and improve
                  reporting accuracy.
                </p>
              </div>
            </div>

            <div class="card-actions">
              <button
                class="icon-btn"
                type="button"
                title="Edit"
                aria-label="Edit barangay"
                @click="editBarangay(b)"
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
                aria-label="Delete barangay"
                @click="deleteBarangay(b.id)"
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

          <div v-if="filteredBarangays.length === 0" class="empty-state">
            <h3>No barangays found</h3>
            <p>Try adjusting your search or district filter.</p>
          </div>
        </div>

        <!-- TABLE VIEW -->
        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Barangay</th>
                <th>District</th>
                <th>Population</th>
                <th>Area (km²)</th>
                <th class="actions-col">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="b in filteredBarangays" :key="b.id">
                <td>
                  <span class="code-cell">{{ b.code }}</span>
                </td>

                <td>
                  <div class="cell-title">
                    <span class="cell-main">{{ b.name }}</span>
                    <span class="cell-sub">Used for incident location</span>
                  </div>
                </td>

                <td>{{ b.district }}</td>
                <td>{{ b.population.toLocaleString() }}</td>
                <td>{{ b.area }}</td>

                <td>
                  <div class="action-icons">
                    <button
                      class="icon-btn"
                      type="button"
                      title="Edit"
                      aria-label="Edit barangay"
                      @click="editBarangay(b)"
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
                      aria-label="Delete barangay"
                      @click="deleteBarangay(b.id)"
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

              <tr v-if="filteredBarangays.length === 0">
                <td colspan="6" class="empty-row">
                  No barangays found for your filters.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="empty-state" v-if="barangays.length === 0">
          <h3>No barangays yet</h3>
          <p>Barangay records will appear here once added.</p>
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
 */
import {
  Plus,
  Search,
  LayoutGrid,
  Table2,
  MapPin,
  Users,
  Square,
  Pencil,
  Trash2,
} from "lucide-vue-next";

const theme = ref("light");

/* UI */
const searchQuery = ref("");
const districtFilter = ref("all");
const viewMode = ref("table"); // 'table' | 'cards'

/**
 * ✅ Purpose (practical):
 * Barangays act as a MASTER DATA list to:
 * - Standardize incident locations (dropdowns / autocomplete)
 * - Power filters + analytics (heatmaps, risk scoring)
 * - Help routing/coverage assignment (station → barangay mapping later)
 */

/* ✅ Hard-coded demo data (sample Oriental Mindoro barangays) */
const barangays = ref([
  {
    id: 1,
    code: "OM-CAL-001",
    name: "Guinobatan",
    district: "Calapan City",
    population: 12850,
    area: 4.2,
  },
  {
    id: 2,
    code: "OM-CAL-002",
    name: "San Vicente Central",
    district: "Calapan City",
    population: 9800,
    area: 3.1,
  },
  {
    id: 3,
    code: "OM-NAU-010",
    name: "Poblacion",
    district: "Naujan",
    population: 15600,
    area: 5.6,
  },
  {
    id: 4,
    code: "OM-ROX-004",
    name: "San Aquilino",
    district: "Roxas",
    population: 7400,
    area: 6.4,
  },
  {
    id: 5,
    code: "OM-PIN-006",
    name: "Marfrancisco",
    district: "Pinamalayan",
    population: 11200,
    area: 4.9,
  },
  {
    id: 6,
    code: "OM-PGA-003",
    name: "Sabang",
    district: "Puerto Galera",
    population: 4200,
    area: 2.7,
  },
]);

const districts = computed(() => {
  const set = new Set(barangays.value.map((b) => b.district));
  return Array.from(set).sort((a, b) => a.localeCompare(b));
});

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const viewModeTitle = computed(() =>
  viewMode.value === "table" ? "Switch to cards view" : "Switch to table view",
);

const toggleViewMode = () => {
  viewMode.value = viewMode.value === "table" ? "cards" : "table";
};

const filteredBarangays = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();

  return barangays.value
    .filter((b) =>
      districtFilter.value === "all"
        ? true
        : b.district === districtFilter.value,
    )
    .filter((b) => {
      if (!q) return true;
      return (
        b.code.toLowerCase().includes(q) ||
        b.name.toLowerCase().includes(q) ||
        b.district.toLowerCase().includes(q)
      );
    });
});

const totalPopulation = computed(() =>
  barangays.value.reduce((sum, b) => sum + (Number(b.population) || 0), 0),
);

const totalArea = computed(() =>
  barangays.value.reduce((sum, b) => sum + (Number(b.area) || 0), 0),
);

const openAddBarangay = () => {
  console.log("Open add barangay modal");
};

const editBarangay = (barangay) => {
  console.log("Edit barangay:", barangay);
};

const deleteBarangay = (id) => {
  console.log("Delete barangay:", id);
  // Typically allowed, but you may want to block deletion if referenced by incidents.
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
  max-width: 62ch;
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
  grid-template-columns: repeat(3, minmax(220px, 1fr));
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

/* Table */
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
  width: 140px;
}

.code-cell {
  display: inline-flex;
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.8rem;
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

/* Cards */
.grid-layout {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  gap: 1rem;
}

.barangay-card {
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

.barangay-card:hover {
  transform: translateY(-2px);
  border-color: rgba(255, 68, 68, 0.35);
  box-shadow: 0 14px 30px rgba(0, 0, 0, 0.09);
}

.card-top {
  padding: 1rem 1rem 0.8rem;
  border-bottom: 1px solid var(--border-light);
}

.title-wrap {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.barangay-name {
  margin: 0;
  font-size: 1.08rem;
  color: var(--text-primary);
  letter-spacing: -0.01em;
  line-height: 1.25;
}

.code-pill {
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.78rem;
  white-space: nowrap;
}

.district-line {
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

.stat-row {
  display: flex;
  gap: 0.65rem;
  align-items: flex-start;
  margin-bottom: 0.7rem;
}

.stat-icon,
.meta-icon {
  color: var(--text-tertiary);
  flex-shrink: 0;
  margin-top: 0.05rem;
}

.stat-text {
  display: grid;
  gap: 0.15rem;
}

.stat-label {
  font-size: 0.75rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}

.stat-value {
  color: var(--text-primary);
  font-size: 1rem;
}

.helper {
  margin-top: 0.8rem;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border-light);
}

.helper-label {
  display: block;
  font-size: 0.75rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  margin-bottom: 0.25rem;
}

.helper-text {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
  line-height: 1.45;
}

/* Actions row */
.action-icons {
  display: flex;
  gap: 0.5rem;
}

.card-actions {
  display: flex;
  gap: 0.5rem;
  padding: 0.85rem 1rem;
  border-top: 1px solid var(--border-light);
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

/* Header action button */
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

/* Responsive */
@media (max-width: 1024px) {
  .summary-strip {
    grid-template-columns: 1fr;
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

  .grid-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .card-actions {
    gap: 0.4rem;
  }

  button.icon-btn {
    padding: 0.4rem;
  }
}
</style>
