<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar
        title="BFP Operations Dashboard"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn" type="button" :disabled="refreshing" @click="load(false)">
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            Refresh
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="dashboard-intro">
          <div>
            <span class="eyebrow">Operational overview</span>
            <h2>Monitor reports, incidents, and response activity</h2>
            <p>
              Verified incident information and incoming reports are presented in one
              operational workspace for authorized BFP users.
            </p>
          </div>
          <div class="live-chip">
            <RadioTower :size="17" />
            Realtime operations
          </div>
        </section>

        <section class="stats" aria-label="Operational statistics">
          <article v-for="card in cards" :key="card.label" class="stat-card">
            <div class="stat-icon" :class="card.tone">
              <component :is="card.icon" :size="19" />
            </div>
            <div class="stat-copy">
              <span>{{ card.label }}</span>
              <strong v-if="!initialLoading">{{ card.value }}</strong>
              <span v-else class="skeleton stat-value-skeleton"></span>
              <small>{{ card.help }}</small>
            </div>
          </article>
        </section>

        <div class="dashboard-grid">
          <section class="panel map-panel">
            <div class="panel-head">
              <div class="panel-title">
                <div class="panel-icon tone-red"><MapPinned :size="19" /></div>
                <div>
                  <span class="section-eyebrow">GIS operations</span>
                  <h3>Live incident map</h3>
                  <p>Official verified incidents appear on the operational map.</p>
                </div>
              </div>
              <RouterLink to="/admin/incidents" class="panel-link">
                Open incidents <ChevronRight :size="15" />
              </RouterLink>
            </div>

            <div v-if="initialLoading" class="skeleton map-skeleton"></div>
            <IncidentMap v-else :incidents="activeIncidents" />
          </section>

          <section class="panel queue-panel">
            <div class="panel-head">
              <div class="panel-title">
                <div class="panel-icon tone-orange"><ClipboardCheck :size="19" /></div>
                <div>
                  <span class="section-eyebrow">Report review</span>
                  <h3>Verification queue</h3>
                  <p>Newest citizen and guest reports awaiting BFP review.</p>
                </div>
              </div>
              <RouterLink to="/admin/reports" class="panel-link">
                View queue <ChevronRight :size="15" />
              </RouterLink>
            </div>

            <div v-if="initialLoading" class="queue-list" aria-label="Loading verification queue">
              <article v-for="n in 5" :key="`queue-skeleton-${n}`" class="report-row skeleton-row">
                <div class="report-row-icon tone-orange"><FileSearch :size="17" /></div>
                <div class="report-copy">
                  <span class="skeleton skeleton-ref"></span>
                  <span class="skeleton skeleton-title"></span>
                  <span class="skeleton skeleton-time"></span>
                </div>
                <span class="skeleton skeleton-status"></span>
              </article>
            </div>

            <div v-else-if="recentReports.length" class="queue-list">
              <RouterLink
                v-for="report in recentReports"
                :key="report.id"
                :to="`/admin/reports/${report.id}`"
                class="report-row"
              >
                <div class="report-row-icon tone-orange"><FileSearch :size="17" /></div>
                <div class="report-copy">
                  <span>{{ report.reference_number }}</span>
                  <strong>{{ report.title }}</strong>
                  <small>{{ formatDateTime(report.submitted_at) }}</small>
                </div>
                <StatusBadge :status="report.verification_status" />
                <ChevronRight :size="15" class="row-chevron" />
              </RouterLink>
            </div>

            <div v-else class="empty-state">
              <ClipboardCheck :size="30" />
              <strong>No incoming reports</strong>
              <p>The verification queue is currently clear.</p>
            </div>
          </section>
        </div>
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
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { RouterLink } from "vue-router";
import {
  CheckCircle2,
  ChevronRight,
  ClipboardCheck,
  Clock3,
  FileSearch,
  Flame,
  MapPinned,
  RadioTower,
  RefreshCw,
  ShieldCheck,
  Siren,
  UsersRound,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentMap from "../components/IncidentMap.vue";
import StatusBadge from "../components/StatusBadge.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { fetchAdminDashboard } from "../services/dashboard";
import { subscribeOperations } from "../realtime/echo";
import { firstApiError, formatDateTime } from "../utils/incidentUi";

const { theme, toggleTheme } = useTheme();
const stats = reactive({});
const recentReports = ref([]);
const activeIncidents = ref([]);
const initialLoading = ref(true);
const refreshing = ref(false);
const notice = reactive({ open: false, variant: "error", title: "", message: "" });
let off = null;

const cards = computed(() => [
  {
    label: "Active Incidents",
    value: stats.active_incidents || 0,
    icon: Flame,
    tone: "tone-red",
    help: "Verified incidents still open",
  },
  {
    label: "Pending Verification",
    value: stats.pending_verification || 0,
    icon: Clock3,
    tone: "tone-yellow",
    help: "Reports awaiting BFP review",
  },
  {
    label: "Responding",
    value: stats.responding_incidents || 0,
    icon: Siren,
    tone: "tone-orange",
    help: "Units currently responding",
  },
  {
    label: "Contained",
    value: stats.contained_incidents || 0,
    icon: ShieldCheck,
    tone: "tone-blue",
    help: "Incidents marked contained",
  },
  {
    label: "Resolved",
    value: stats.resolved_incidents || 0,
    icon: CheckCircle2,
    tone: "tone-green",
    help: "Completed incident records",
  },
  {
    label: "Personnel",
    value: stats.available_personnel || 0,
    icon: UsersRound,
    tone: "tone-purple",
    help: "Available operational personnel",
  },
]);

async function load(silent = false) {
  if (silent) refreshing.value = true;
  else if (!initialLoading.value) refreshing.value = true;

  try {
    const data = await fetchAdminDashboard();
    Object.assign(stats, data.stats || {});
    recentReports.value = data.recent_reports || [];
    activeIncidents.value = data.active_incidents || [];
  } catch (error) {
    Object.assign(notice, {
      open: true,
      variant: "error",
      title: "Unable to load dashboard",
      message: firstApiError(error, "Operational dashboard data could not be loaded."),
    });
  } finally {
    initialLoading.value = false;
    refreshing.value = false;
  }
}

onMounted(async () => {
  await load(false);
  off = subscribeOperations({
    onReport: () => load(true),
    onIncident: () => load(true),
  });
});

onBeforeUnmount(() => off?.());
</script>

<style scoped>
.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.content {
  width: min(1320px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.4rem clamp(1rem, 2.4vw, 1.6rem) 2rem;
}

.dashboard-intro,
.panel,
.stat-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.dashboard-intro {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.9rem;
  padding: 1rem 1.05rem;
  border-radius: 15px;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: 0.66rem;
  font-weight: 850;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.dashboard-intro h2 {
  margin: 0.16rem 0 0.25rem;
  font-size: clamp(1.15rem, 2.7vw, 1.55rem);
}

.dashboard-intro p,
.panel-head p,
.empty-state p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.76rem;
  line-height: 1.45;
}

.live-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  flex-shrink: 0;
  padding: 0.42rem 0.58rem;
  border: 1px solid rgba(22, 163, 74, 0.2);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.07);
  color: #16a34a;
  font-size: 0.68rem;
  font-weight: 800;
}

.stats {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.68rem;
  margin-bottom: 0.9rem;
}

.stat-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.62rem;
  padding: 0.8rem;
  border-radius: 13px;
}

.stat-icon,
.panel-icon,
.report-row-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.stat-icon {
  width: 39px;
  height: 39px;
  border-radius: 12px;
}

.stat-copy {
  min-width: 0;
}

.stat-copy span:first-child,
.stat-copy small {
  display: block;
  color: var(--text-tertiary);
}

.stat-copy span:first-child {
  font-size: 0.64rem;
  font-weight: 760;
}

.stat-copy strong {
  display: block;
  margin-top: 0.08rem;
  font-size: 1.3rem;
  line-height: 1.1;
}

.stat-copy small {
  overflow: hidden;
  margin-top: 0.12rem;
  font-size: 0.58rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dashboard-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.5fr) minmax(315px, 0.7fr);
  gap: 0.9rem;
  align-items: start;
}

.panel {
  min-width: 0;
  padding: 0.95rem;
  border-radius: 15px;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.7rem;
  margin-bottom: 0.78rem;
}

.panel-title {
  display: flex;
  min-width: 0;
  gap: 0.55rem;
  align-items: center;
}

.panel-icon {
  width: 36px;
  height: 36px;
  border-radius: 11px;
}

.panel-head h3 {
  margin: 0.08rem 0 0.15rem;
  font-size: 0.94rem;
}

.panel-link {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  flex-shrink: 0;
  color: #ff4444;
  text-decoration: none;
  font-size: 0.7rem;
  font-weight: 800;
}

.queue-list {
  display: grid;
  gap: 0.42rem;
}

.report-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.5rem;
  align-items: center;
  min-width: 0;
  padding: 0.6rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: inherit;
  text-decoration: none;
  transition: transform 0.18s ease, border-color 0.18s ease;
}

.report-row:hover:not(.skeleton-row) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.28);
}

.report-row-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
}

.report-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.report-copy > span:not(.skeleton) {
  color: #ff4444;
  font-size: 0.62rem;
  font-weight: 820;
}

.report-copy strong {
  overflow: hidden;
  margin-top: 0.08rem;
  font-size: 0.73rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.report-copy small {
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: 0.6rem;
}

.row-chevron {
  color: var(--text-tertiary);
}

.empty-state {
  display: flex;
  min-height: 260px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.25rem;
  border: 1px dashed var(--border-light);
  border-radius: 11px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.empty-state strong {
  margin-top: 0.45rem;
  color: var(--text-primary);
}

.tone-red { color: #dc2626; background: rgba(220, 38, 38, 0.09); }
.tone-orange { color: #ea580c; background: rgba(234, 88, 12, 0.09); }
.tone-yellow { color: #ca8a04; background: rgba(202, 138, 4, 0.09); }
.tone-blue { color: #2563eb; background: rgba(37, 99, 235, 0.09); }
.tone-green { color: #16a34a; background: rgba(22, 163, 74, 0.09); }
.tone-purple { color: #7c3aed; background: rgba(124, 58, 237, 0.09); }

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

.stat-value-skeleton { width: 42px; height: 22px; margin-top: 0.16rem; }
.map-skeleton { width: 100%; height: 470px; border-radius: 12px; }
.skeleton-ref { width: 88px; height: 8px; }
.skeleton-title { width: 82%; height: 12px; margin-top: 0.3rem; }
.skeleton-time { width: 105px; height: 8px; margin-top: 0.3rem; }
.skeleton-status { width: 70px; height: 23px; border-radius: 999px; }

.spinning { animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes shimmer { to { transform: translateX(100%); } }

@media (max-width: 1120px) {
  .stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .dashboard-grid { grid-template-columns: 1fr; }
}

@media (max-width: 700px) {
  .content { padding: 1rem; }
  .dashboard-intro { align-items: flex-start; flex-direction: column; }
  .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .panel-head { align-items: flex-start; }
}

@media (max-width: 470px) {
  .stats { grid-template-columns: 1fr; }
  .report-row { grid-template-columns: auto minmax(0, 1fr) auto; }
  .report-row > :deep(.status-badge) { grid-column: 2; justify-self: start; }
  .row-chevron { grid-column: 3; grid-row: 1 / 3; }
}
</style>
