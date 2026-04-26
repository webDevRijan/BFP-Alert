<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Reports & Analytics"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn primary" @click="exportData">
            <Download size="18" />
            <span>Export</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <!-- Analytics Cards -->
        <div class="analytics-grid">
          <div class="card">
            <h3>Total Incidents</h3>
            <p class="value">{{ stats.totalIncidents }}</p>
            <p class="label">All time</p>
          </div>
          <div class="card">
            <h3>This Month</h3>
            <p class="value">{{ stats.thisMonth }}</p>
            <p class="label">Incidents</p>
          </div>
          <div class="card">
            <h3>Average Response</h3>
            <p class="value">{{ stats.avgResponse }}</p>
            <p class="label">Minutes</p>
          </div>
          <div class="card">
            <h3>Resolution Rate</h3>
            <p class="value">{{ stats.resolutionRate }}</p>
            <p class="label">%</p>
          </div>
        </div>

        <!-- Report Sections -->
        <div class="report-section">
          <h2>Incident Report by Type</h2>
          <div class="chart-card">
            <canvas
              id="incidentsByTypeChart"
              ref="incidentsByTypeCanvas"
            ></canvas>
          </div>
        </div>

        <div class="report-section">
          <h2>Response Times</h2>
          <div class="chart-card">
            <canvas id="responseTimesChart" ref="responseTimesCanvas"></canvas>
          </div>
        </div>

        <div class="report-section">
          <h2>Recent Report Data</h2>
          <div class="table-wrapper">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Incidents</th>
                  <th>Avg Response</th>
                  <th>Resolved</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, idx) in reportData" :key="idx">
                  <td>{{ row.date }}</td>
                  <td>{{ row.incidents }}</td>
                  <td>{{ row.avgResponse }}</td>
                  <td>{{ row.resolved }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Download, BarChart3, TrendingUp } from "lucide-vue-next";
import Chart from "chart.js/auto";

const theme = ref("light");
const stats = ref({
  totalIncidents: 1243,
  thisMonth: 87,
  avgResponse: 8.5,
  resolutionRate: 94,
});

const reportData = ref([
  { date: "2026-02-15", incidents: 12, avgResponse: "8.2 min", resolved: 11 },
  { date: "2026-02-14", incidents: 15, avgResponse: "7.8 min", resolved: 14 },
  { date: "2026-02-13", incidents: 9, avgResponse: "9.1 min", resolved: 8 },
  { date: "2026-02-12", incidents: 18, avgResponse: "8.5 min", resolved: 17 },
  { date: "2026-02-11", incidents: 11, avgResponse: "7.9 min", resolved: 10 },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const exportData = () => {
  // TODO: Implement export functionality
  alert("Export functionality coming soon!");
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
  initCharts();
});

let incidentsByTypeChart = null;
let responseTimesChart = null;

const initCharts = () => {
  // Sample data for incident types
  const typeLabels = ["House", "Kitchen", "Vehicle", "Brush", "Apartment"];
  const typeData = [30, 20, 12, 8, 17];

  const ctx1 = document.getElementById("incidentsByTypeChart");
  if (ctx1) {
    incidentsByTypeChart = new Chart(ctx1.getContext("2d"), {
      type: "bar",
      data: {
        labels: typeLabels,
        datasets: [
          {
            label: "Incidents",
            data: typeData,
            backgroundColor: "rgba(255,68,68,0.8)",
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
        },
      },
    });
  }

  // Response times line chart using reportData
  const labels = reportData.value.map((r) => r.date).reverse();
  const respData = reportData.value
    .map((r) => parseFloat(String(r.avgResponse).replace(/[^0-9.]/g, "")))
    .reverse();

  const ctx2 = document.getElementById("responseTimesChart");
  if (ctx2) {
    responseTimesChart = new Chart(ctx2.getContext("2d"), {
      type: "line",
      data: {
        labels,
        datasets: [
          {
            label: "Avg Response (min)",
            data: respData,
            borderColor: "#ff4444",
            backgroundColor: "rgba(255,68,68,0.12)",
            tension: 0.3,
            fill: true,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
      },
    });
  }
};

onBeforeUnmount(() => {
  if (incidentsByTypeChart) incidentsByTypeChart.destroy();
  if (responseTimesChart) responseTimesChart.destroy();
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

.menu-btn {
  display: none;
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  padding: 0.5rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  justify-content: center;
  align-items: center;
}

.menu-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.action-btn {
  display: flex;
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

.theme-toggle-btn {
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  padding: 0.5rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.theme-toggle-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.page-content {
  flex: 1;
  padding: 2rem;
}

.analytics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.card {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1.5rem;
  text-align: center;
}

.card h3 {
  margin: 0 0 0.5rem 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
  font-weight: 600;
  text-transform: uppercase;
}

.card .value {
  margin: 0.5rem 0;
  font-size: 2.5rem;
  color: #ff4444;
  font-weight: 700;
}

.card .label {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.85rem;
}

.report-section {
  margin-bottom: 2rem;
}

.report-section h2 {
  margin: 0 0 1rem 0;
  color: var(--text-primary);
  font-size: 1.3rem;
}

.chart-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem;
  background-color: var(--bg-secondary);
  border: 2px dashed var(--border-light);
  border-radius: 8px;
  color: var(--text-secondary);
}

.chart-card {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 1rem;
  height: 320px;
}

.chart-card canvas {
  width: 100% !important;
  height: 100% !important;
}

.chart-placeholder svg {
  margin-bottom: 1rem;
  opacity: 0.5;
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
}

.data-table td {
  padding: 1rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
}

.data-table tbody tr:hover {
  background-color: var(--bg-primary);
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

  .header-right {
    width: 100%;
    justify-content: flex-end;
  }

  .action-btn span {
    display: none;
  }

  .action-btn {
    padding: 0.5rem 0.75rem;
    font-size: 0.8rem;
  }

  .page-content {
    padding: 1rem;
  }

  .analytics-grid {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
  }

  .card h3 {
    font-size: 0.85rem;
  }

  .card .value {
    font-size: 2rem;
  }

  .report-section {
    margin-bottom: 1.5rem;
  }

  .report-section h2 {
    font-size: 1.2rem;
  }

  .chart-placeholder {
    padding: 1.5rem;
  }

  .data-table {
    font-size: 0.8rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.6rem 0.4rem;
  }
}

@media (max-width: 480px) {
  .page-header-bar {
    padding: 0.75rem 1rem;
  }

  .header-left h1 {
    font-size: 1.1rem;
  }

  .page-content {
    padding: 0.75rem;
  }

  .analytics-grid {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  .card {
    padding: 1rem;
  }

  .card .value {
    font-size: 1.75rem;
  }

  .report-section {
    margin-bottom: 1rem;
  }

  .report-section h2 {
    font-size: 1rem;
  }

  .chart-placeholder {
    padding: 1rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.5rem 0.3rem;
    font-size: 0.7rem;
  }
}
</style>
