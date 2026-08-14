<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <PageHeaderBar
        title="Access & Audit Logs"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn" type="button" :disabled="loading" @click="loadLogs(false)">
            <RefreshCw :size="17" :class="{ spinning: loading }" />
            Refresh
          </button>
          <button class="action-btn" type="button" :disabled="logs.length === 0" @click="exportCsv">
            <Download :size="17" />
            Export CSV
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="intro-card">
          <div class="intro-title">
            <div class="intro-icon tone-purple"><ShieldCheck :size="20" /></div>
            <div>
              <span class="eyebrow">Security and accountability</span>
              <h2>Review authentication and audit evidence</h2>
              <p>Search role-visible log records without exposing passwords, tokens, API keys, or other secrets.</p>
            </div>
          </div>
          <div class="record-chip">
            <Database :size="14" />
            <template v-if="!initialLoading">{{ meta.total }} records</template>
            <span v-else class="skeleton count-skeleton"></span>
          </div>
        </section>

        <section class="visibility-note">
          <div class="note-icon tone-blue"><Eye :size="17" /></div>
          <div>
            <strong>Log visibility</strong>
            <span v-if="!initialLoading">{{ meta.visibility || "Visibility is limited by your role." }}</span>
            <span v-else class="skeleton visibility-skeleton"></span>
          </div>
        </section>

        <section class="filters-card">
          <label class="search-control">
            <Search :size="16" />
            <input
              v-model.trim="filters.search"
              type="search"
              placeholder="Search user, email, IP, or message"
              @keyup.enter="applyFilters"
            />
          </label>

          <select v-model="filters.category" class="filter-select" @change="applyFilters">
            <option value="all">Login + Audit Logs</option>
            <option value="login">Login Logs</option>
            <option value="audit">Audit Logs</option>
          </select>

          <select v-model="filters.role" class="filter-select" @change="applyFilters">
            <option value="">All Visible Roles</option>
            <option value="citizen">Citizen</option>
            <option value="bfp_personnel">BFP Personnel</option>
            <option value="bfp_administrator">BFP Administrator</option>
            <option v-if="isSystemAdministrator" value="system_administrator">System Administrator</option>
          </select>

          <label class="date-control">
            <span>From</span>
            <input v-model="filters.date_from" type="date" @change="applyFilters" />
          </label>

          <label class="date-control">
            <span>To</span>
            <input v-model="filters.date_to" type="date" @change="applyFilters" />
          </label>

          <button class="filter-button" type="button" :disabled="loading" @click="applyFilters">
            <Filter :size="15" />
            Apply
          </button>
        </section>

        <section class="logs-panel">
          <div class="panel-head">
            <div class="panel-title">
              <div class="panel-icon tone-orange"><ListChecks :size="18" /></div>
              <div>
                <span class="section-eyebrow">Evidence table</span>
                <h3>Visible log records</h3>
                <p>Newest records for the current filter and page.</p>
              </div>
            </div>
            <span class="page-chip">
              Page {{ meta.current_page }} of {{ meta.last_page }}
            </span>
          </div>

          <div class="table-wrapper">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Timestamp</th>
                  <th>Category</th>
                  <th>Action</th>
                  <th>User</th>
                  <th>Role</th>
                  <th>Message</th>
                  <th>IP Address</th>
                </tr>
              </thead>
              <tbody>
                <template v-if="loading">
                  <tr v-for="n in 7" :key="`log-skeleton-${n}`" class="skeleton-table-row">
                    <td><span class="skeleton sk-time"></span></td>
                    <td><span class="skeleton sk-category"></span></td>
                    <td><span class="skeleton sk-action"></span></td>
                    <td>
                      <span class="skeleton sk-user"></span>
                      <span class="skeleton sk-email"></span>
                    </td>
                    <td><span class="skeleton sk-role"></span></td>
                    <td><span class="skeleton sk-message"></span><span class="skeleton sk-message short"></span></td>
                    <td><span class="skeleton sk-ip"></span></td>
                  </tr>
                </template>

                <template v-else>
                  <tr v-for="log in logs" :key="log.id">
                    <td class="nowrap">{{ formatDate(log.timestamp) }}</td>
                    <td>
                      <span :class="['log-type', typeTone(log)]">
                        <component :is="typeIcon(log)" :size="12" />
                        {{ log.category }}
                      </span>
                    </td>
                    <td><code>{{ formatAction(log.action) }}</code></td>
                    <td>
                      <strong>{{ log.user || "System" }}</strong>
                      <small v-if="log.email">{{ log.email }}</small>
                    </td>
                    <td>{{ log.role_label || "System" }}</td>
                    <td class="message-col">{{ log.message }}</td>
                    <td class="nowrap">{{ log.ip || "—" }}</td>
                  </tr>

                  <tr v-if="logs.length === 0">
                    <td colspan="7" class="empty-row">
                      <div class="empty-state">
                        <SearchX :size="27" />
                        <strong>No matching logs</strong>
                        <p>Try changing the search term, category, role, or date range.</p>
                      </div>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>

          <div class="pagination-row">
            <span>
              {{ meta.total }} total records · {{ meta.per_page }} per page
            </span>
            <div>
              <button class="page-btn" :disabled="meta.current_page <= 1 || loading" @click="changePage(meta.current_page - 1)">
                <ChevronLeft :size="15" /> Previous
              </button>
              <button class="page-btn" :disabled="meta.current_page >= meta.last_page || loading" @click="changePage(meta.current_page + 1)">
                Next <ChevronRight :size="15" />
              </button>
            </div>
          </div>
        </section>

        <section class="retention-note">
          <LockKeyhole :size="18" />
          <p>
            Logs are append-only evidence. They are not deleted from this page. Passwords, tokens, and API keys are never stored in these records.
          </p>
        </section>
      </main>

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Database,
  Download,
  Eye,
  FileClock,
  Filter,
  ListChecks,
  LockKeyhole,
  RefreshCw,
  Search,
  SearchX,
  ShieldCheck,
  UserRoundCheck,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { fetchAdminLogs } from "../services/logs";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";

const { userRole } = useAuth();
const { theme, toggleTheme } = useTheme();
const isSystemAdministrator = computed(() => userRole.value === ROLES.SYSTEM_ADMINISTRATOR);

const initialLoading = ref(true);
const loading = ref(false);
const logs = ref([]);
const notice = reactive({ open: false, variant: "error", title: "", message: "" });

const filters = reactive({
  search: "",
  category: "all",
  role: "",
  date_from: "",
  date_to: "",
  page: 1,
});

const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 50,
  total: 0,
  visibility: "",
});

async function loadLogs(silent = false) {
  loading.value = true;

  try {
    const result = await fetchAdminLogs({
      search: filters.search || undefined,
      category: filters.category,
      role: filters.role || undefined,
      date_from: filters.date_from || undefined,
      date_to: filters.date_to || undefined,
      page: filters.page,
      per_page: 50,
    });

    logs.value = result.logs || [];
    Object.assign(meta, result.meta || {});
  } catch (error) {
    Object.assign(notice, {
      open: true,
      variant: "error",
      title: "Unable to load logs",
      message: error.response?.data?.message ?? "Unable to load the audit logs.",
    });
  } finally {
    loading.value = false;
    if (!silent) initialLoading.value = false;
  }
}

function applyFilters() {
  filters.page = 1;
  loadLogs(false);
}

function changePage(page) {
  filters.page = page;
  loadLogs(false);
}

function formatDate(value) {
  if (!value) return "—";
  return new Date(value).toLocaleString("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
  });
}

function formatAction(value) {
  return String(value ?? "unknown").replaceAll("_", " ");
}

function typeTone(log) {
  const value = String(log.type || log.category || "").toLowerCase();
  if (value.includes("error") || value.includes("fail")) return "error";
  if (value.includes("warning") || value.includes("audit")) return "warning";
  return "info";
}

function typeIcon(log) {
  const tone = typeTone(log);
  if (tone === "error") return CircleAlert;
  if (String(log.category || "").toLowerCase().includes("login")) return UserRoundCheck;
  return FileClock;
}

function csvCell(value) {
  const text = value == null ? "" : String(value);
  return `"${text.replaceAll('"', '""')}"`;
}

function exportCsv() {
  const header = ["Timestamp", "Category", "Action", "User", "Email", "Role", "Message", "IP Address"];
  const rows = logs.value.map((log) => [
    log.timestamp,
    log.category,
    log.action,
    log.user,
    log.email,
    log.role_label,
    log.message,
    log.ip,
  ]);

  const csv = [header, ...rows].map((row) => row.map(csvCell).join(",")).join("\n");
  const blob = new Blob([csv], { type: "text/csv;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = `bfp-alert-logs-${new Date().toISOString().slice(0, 10)}.csv`;
  link.click();
  URL.revokeObjectURL(url);
}

onMounted(() => loadLogs(false));
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.page-content {
  width: min(1420px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.35rem clamp(1rem, 2.3vw, 1.6rem) 2rem;
}

.intro-card,
.visibility-note,
.filters-card,
.logs-panel,
.retention-note {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.72rem;
  padding: 0.95rem 1rem;
  border-radius: 15px;
}

.intro-title,
.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.58rem;
}

.intro-icon,
.note-icon,
.panel-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 11px;
}

.intro-icon { width: 40px; height: 40px; }
.note-icon { width: 34px; height: 34px; }
.panel-icon { width: 36px; height: 36px; }

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: 0.65rem;
  font-weight: 850;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.intro-card h2 {
  margin: 0.12rem 0 0.18rem;
  font-size: clamp(1rem, 2.5vw, 1.34rem);
}

.intro-card p,
.panel-head p,
.retention-note p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.73rem;
  line-height: 1.45;
}

.record-chip,
.page-chip {
  display: inline-flex;
  min-height: 29px;
  align-items: center;
  gap: 0.28rem;
  flex-shrink: 0;
  padding: 0.34rem 0.54rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.65rem;
  font-weight: 800;
}

.visibility-note {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  margin-bottom: 0.72rem;
  padding: 0.68rem 0.78rem;
  border-radius: 12px;
}

.visibility-note strong,
.visibility-note span { display: block; }
.visibility-note strong { font-size: 0.7rem; }
.visibility-note span { margin-top: 0.08rem; color: var(--text-secondary); font-size: 0.66rem; }

.filters-card {
  display: grid;
  grid-template-columns: minmax(230px, 1fr) 165px 185px 150px 150px auto;
  gap: 0.5rem;
  margin-bottom: 0.72rem;
  padding: 0.68rem;
  border-radius: 12px;
}

.search-control {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-control input,
.filter-select,
.date-control input {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: 0.71rem;
}

.search-control input { padding: 0.62rem 0; border: 0; outline: 0; background: transparent; }
.filter-select { padding: 0.6rem; }

.date-control {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  padding-left: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-primary);
}

.date-control span { color: var(--text-tertiary); font-size: 0.6rem; font-weight: 760; }
.date-control input { padding: 0.6rem 0.5rem; border: 0; outline: 0; background: transparent; }

.filter-button {
  display: inline-flex;
  min-height: 39px;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.55rem 0.7rem;
  border: 1px solid #ff4444;
  border-radius: 9px;
  background: #ff4444;
  color: #fff;
  font: inherit;
  font-size: 0.7rem;
  font-weight: 780;
  cursor: pointer;
}

.filter-button:disabled { opacity: 0.5; cursor: not-allowed; }

.logs-panel {
  overflow: hidden;
  padding: 0.9rem;
  border-radius: 14px;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.7rem;
  margin-bottom: 0.72rem;
}

.panel-head h3 { margin: 0.08rem 0 0.14rem; font-size: 0.92rem; }

.table-wrapper {
  overflow-x: auto;
  border: 1px solid var(--border-light);
  border-radius: 10px;
}

.data-table {
  width: 100%;
  min-width: 1120px;
  border-collapse: collapse;
  background: var(--bg-primary);
  font-size: 0.72rem;
}

.data-table th,
.data-table td {
  padding: 0.72rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
  text-align: left;
  vertical-align: top;
}

.data-table th {
  position: sticky;
  top: 0;
  z-index: 1;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font-size: 0.62rem;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table strong, .data-table small { display: block; }
.data-table strong { color: var(--text-primary); }
.data-table small { margin-top: 0.14rem; color: var(--text-tertiary); }
.data-table code { color: var(--text-primary); font-size: 0.67rem; white-space: nowrap; }

.log-type {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.26rem 0.48rem;
  border-radius: 999px;
  font-size: 0.6rem;
  font-weight: 800;
  text-transform: uppercase;
}

.log-type.info { color: #15803d; background: rgba(34, 197, 94, 0.11); }
.log-type.warning { color: #b45309; background: rgba(245, 158, 11, 0.12); }
.log-type.error { color: #b91c1c; background: rgba(220, 38, 38, 0.11); }

.message-col { min-width: 280px; max-width: 430px; line-height: 1.45; }
.nowrap { white-space: nowrap; }

.empty-row { padding: 0 !important; }
.empty-state {
  display: flex;
  min-height: 210px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.2rem;
  color: var(--text-secondary);
  text-align: center;
}
.empty-state strong { margin-top: 0.4rem; color: var(--text-primary); }
.empty-state p { margin: 0.16rem 0 0; font-size: 0.68rem; }

.pagination-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  margin-top: 0.72rem;
  color: var(--text-tertiary);
  font-size: 0.66rem;
}

.page-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  margin-left: 0.35rem;
  padding: 0.48rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 8px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: 0.68rem;
  font-weight: 740;
  cursor: pointer;
}
.page-btn:disabled { opacity: 0.45; cursor: not-allowed; }

.retention-note {
  display: flex;
  align-items: flex-start;
  gap: 0.48rem;
  margin-top: 0.72rem;
  padding: 0.7rem 0.78rem;
  border-radius: 11px;
}
.retention-note > svg { flex-shrink: 0; color: #7c3aed; }

.tone-purple { color: #7c3aed; background: rgba(124, 58, 237, 0.09); }
.tone-blue { color: #2563eb; background: rgba(37, 99, 235, 0.09); }
.tone-orange { color: #ea580c; background: rgba(234, 88, 12, 0.09); }

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 7px;
  background: var(--bg-tertiary);
}
.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.16), transparent);
  animation: shimmer 1.2s infinite;
}
.count-skeleton { width: 50px; height: 9px; }
.visibility-skeleton { width: min(460px, 65vw); height: 9px; margin-top: 0.18rem; }
.sk-time { width: 120px; height: 10px; }
.sk-category { width: 70px; height: 22px; border-radius: 999px; }
.sk-action { width: 90px; height: 10px; }
.sk-user { width: 90px; height: 11px; }
.sk-email { width: 125px; height: 8px; margin-top: 0.3rem; }
.sk-role { width: 110px; height: 10px; }
.sk-message { width: 95%; height: 9px; }
.sk-message.short { width: 65%; margin-top: 0.3rem; }
.sk-ip { width: 90px; height: 10px; }

.spinning { animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes shimmer { to { transform: translateX(100%); } }

@media (max-width: 1180px) {
  .filters-card { grid-template-columns: 1fr 1fr 1fr; }
  .search-control { grid-column: 1 / -1; }
}

@media (max-width: 720px) {
  .page-content { padding: 1rem; }
  .intro-card { align-items: flex-start; flex-direction: column; }
  .filters-card { grid-template-columns: 1fr; }
  .search-control { grid-column: auto; }
  .pagination-row { align-items: flex-start; flex-direction: column; }
}
</style>
