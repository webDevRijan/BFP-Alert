<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="My Reports"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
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
            <tr v-for="report in myReports" :key="report.id">
              <td>#{{ report.id }}</td>
              <td>{{ report.title }}</td>
              <td>{{ report.location }}</td>
              <td>
                <span :class="['status-badge', report.status]">
                  {{ formatStatus(report.status) }}
                </span>
              </td>
              <td>{{ formatDate(report.created_at) }}</td>

              <td>
                <div class="action-icons">
                  <!-- ✅ View -->
                  <button
                    class="icon-btn"
                    type="button"
                    title="View"
                    aria-label="View report"
                    @click="viewReport(report.id)"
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
                    aria-label="Edit report"
                    @click="editReport(report.id)"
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
                    class="icon-btn danger"
                    type="button"
                    title="Delete"
                    aria-label="Delete report"
                    @click="deleteReport(report.id)"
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
          </tbody>
        </table>

        <!-- Optional empty state -->
        <div class="empty-state" v-if="myReports.length === 0">
          <h3>No reports yet</h3>
          <p>Your submitted incident reports will appear here.</p>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";

/**
 * ✅ lucide-vue-next icons
 * Ensure installed: npm i lucide-vue-next
 */
import { Eye, Pencil, Trash2 } from "lucide-vue-next";

const theme = ref("light");

const myReports = ref([
  {
    id: 1,
    title: "Structure Fire",
    location: "Barangay San Isidro",
    status: "open",
    created_at: "2026-02-15T10:30:00",
  },
  {
    id: 2,
    title: "Car Fire",
    location: "Barangay Maligaya",
    status: "responding",
    created_at: "2026-02-14T15:45:00",
  },
  {
    id: 3,
    title: "Grass Fire",
    location: "Barangay Poblacion",
    status: "resolved",
    created_at: "2026-02-13T12:20:00",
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

const formatDate = (dateString) => {
  const date = new Date(dateString);
  return date.toLocaleDateString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
};

const viewReport = (id) => {
  console.log("View report:", id);
};

const editReport = (id) => {
  console.log("Edit report:", id);
};

const deleteReport = (id) => {
  console.log("Delete report:", id);
  // Optional:
  // if (confirm("Are you sure you want to delete this report?")) { ... }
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
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 6px;
  overflow: hidden;
}

.data-table thead {
  background-color: var(--bg-primary);
  border-bottom: 2px solid var(--border-light);
}

.data-table th {
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.data-table td {
  padding: 1rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-primary);
}

.data-table tbody tr:hover {
  background-color: rgba(255, 68, 68, 0.05);
}

.actions-col {
  width: 150px;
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

/* optional class kept */
.btn-icon {
  display: block;
  color: currentColor;
}

button.icon-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

/* ✅ Delete button hover */
button.icon-btn.danger:hover {
  background-color: rgba(255, 68, 68, 0.08);
  border-color: #ff4444;
  color: #ff4444;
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
    overflow-x: auto;
  }

  .data-table {
    font-size: 0.85rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.75rem 0.5rem;
  }

  .actions-col {
    width: 130px;
  }

  button.icon-btn {
    padding: 0.3rem;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .data-table {
    font-size: 0.75rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.5rem 0.3rem;
  }

  .status-badge {
    font-size: 0.7rem;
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
