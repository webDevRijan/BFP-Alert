<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="System Logs"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn" type="button" @click="clearLogs">
            <Trash2
              class="btn-icon"
              :size="18"
              :stroke-width="2.2"
              :color="'currentColor'"
            />
            <span>Clear Logs</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <h2>Activity Logs</h2>
          <div class="filter-controls">
            <select v-model="typeFilter" class="filter-select">
              <option value="all">All Types</option>
              <option value="error">Errors</option>
              <option value="warning">Warnings</option>
              <option value="info">Info</option>
            </select>
          </div>
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Timestamp</th>
                <th>Type</th>
                <th>Message</th>
                <th>User</th>
                <th>IP Address</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="log in filteredLogs" :key="log.id">
                <td>{{ formatDate(log.timestamp) }}</td>
                <td>
                  <span :class="['log-type', log.type]">
                    {{ formatType(log.type) }}
                  </span>
                </td>
                <td class="message-col">{{ log.message }}</td>
                <td>{{ log.user || "System" }}</td>
                <td>{{ log.ip }}</td>
              </tr>

              <tr v-if="filteredLogs.length === 0">
                <td colspan="5" class="empty-row">
                  No logs found for the selected type.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="empty-state" v-if="logs.length === 0">
          <h3>No logs yet</h3>
          <p>System activity logs will appear here.</p>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Trash2 } from "lucide-vue-next";

const theme = ref("light");
const typeFilter = ref("all");

/* ✅ Hard-coded demo logs */
const logs = ref([
  {
    id: 1,
    timestamp: "2026-02-16T09:12:05",
    type: "info",
    message: "Admin logged in successfully.",
    user: "Admin (dispatcher@bfp.gov.ph)",
    ip: "192.168.1.10",
  },
  {
    id: 2,
    timestamp: "2026-02-16T09:18:42",
    type: "warning",
    message: "Multiple failed login attempts detected for citizen account.",
    user: "System",
    ip: "203.177.45.12",
  },
  {
    id: 3,
    timestamp: "2026-02-16T09:25:11",
    type: "info",
    message: "New incident created: Structure Fire - Residential (#101).",
    user: "Admin (dispatcher@bfp.gov.ph)",
    ip: "192.168.1.10",
  },
  {
    id: 4,
    timestamp: "2026-02-16T09:29:03",
    type: "error",
    message: "Failed to send SMS notification to responder group (timeout).",
    user: "System",
    ip: "10.0.0.5",
  },
  {
    id: 5,
    timestamp: "2026-02-16T09:33:37",
    type: "info",
    message: "Citizen report status updated: Responding → Contained (#102).",
    user: "Responder (unit-3@bfp.gov.ph)",
    ip: "192.168.1.31",
  },
  {
    id: 6,
    timestamp: "2026-02-15T18:41:10",
    type: "warning",
    message: "Rate limit triggered on /api/reports endpoint.",
    user: "System",
    ip: "10.0.0.5",
  },
  {
    id: 7,
    timestamp: "2026-02-15T17:05:58",
    type: "error",
    message: "Database connection lost briefly (auto-recovered).",
    user: "System",
    ip: "10.0.0.2",
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatDate = (date) => {
  return new Date(date).toLocaleString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
};

const formatType = (type) => type.charAt(0).toUpperCase() + type.slice(1);

const filteredLogs = computed(() => {
  if (typeFilter.value === "all") return logs.value;
  return logs.value.filter((l) => l.type === typeFilter.value);
});

const clearLogs = () => {
  if (confirm("Are you sure you want to clear all logs?")) {
    // Demo behavior for now
    logs.value = [];
    alert("Logs cleared! (This would clear in production)");
  }
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);

  // In production, you'd fetch logs from API here.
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

.message-col {
  max-width: 420px;
  word-break: break-word;
}

.log-type {
  display: inline-block;
  padding: 0.3rem 0.7rem;
  border-radius: 4px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
}

.log-type.error {
  background-color: rgba(244, 67, 54, 0.1);
  color: #f44336;
}

.log-type.warning {
  background-color: rgba(255, 193, 7, 0.1);
  color: #ffc107;
}

.log-type.info {
  background-color: rgba(33, 150, 243, 0.1);
  color: #2196f3;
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

/* (Optional) action button styling if your PageHeaderBar doesn't handle it */
.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
  font-size: 0.9rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.action-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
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

  .log-type {
    font-size: 0.65rem;
    padding: 0.3rem 0.5rem;
  }

  .message-col {
    max-width: 240px;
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

  .message-col {
    max-width: 170px;
  }
}
</style>
