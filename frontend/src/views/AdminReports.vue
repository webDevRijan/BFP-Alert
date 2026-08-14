<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar
        title="Incoming Reports"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <RouterLink
            v-if="can('reports.encode-manual')"
            to="/admin/reports/manual"
            class="encode action-btn"
          >
            <Plus :size="16" />
            Encode External Report
          </RouterLink>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="stats">
          <button
            v-for="card in statCards"
            :key="card.key"
            type="button"
            :class="{ active: filters.status === card.key }"
            @click="setStatus(card.key)"
          >
            <span>{{ card.label }}</span>
            <div
              v-if="initialLoading"
              class="skeleton stat-number"
              aria-hidden="true"
            ></div>
            <strong v-else>{{ card.value }}</strong>
          </button>
        </section>

        <section class="filters">
          <div class="search">
            <Search :size="16" />
            <input
              v-model.trim="filters.search"
              placeholder="Reference, reporter, barangay..."
              @keyup.enter="load(false)"
            />
          </div>

          <select v-model="filters.status" @change="load(false)">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="under_review">Under review</option>
            <option value="needs_information">Needs information</option>
            <option value="verified">Verified</option>
            <option value="duplicate">Duplicate</option>
            <option value="rejected">Rejected</option>
          </select>

          <select v-model="filters.source" @change="load(false)">
            <option value="">All sources</option>
            <option value="guest">Guest</option>
            <option value="citizen">Citizen</option>
            <option value="911">911</option>
            <option value="station_call">Station call</option>
            <option value="radio">Radio</option>
            <option value="walk_in">Walk-in</option>
            <option value="barangay_official">Barangay official</option>
            <option value="agency">Agency</option>
            <option value="bfp_manual">BFP manual</option>
          </select>
        </section>

        <section class="queue">
          <template v-if="initialLoading">
            <article
              v-for="n in 5"
              :key="n"
              class="report skeleton-report"
            >
              <div class="skeleton severity-placeholder"></div>

              <div class="main">
                <div class="head">
                  <div class="skeleton-copy">
                    <div class="skeleton line ref-placeholder"></div>
                    <div class="skeleton line title-placeholder"></div>
                  </div>
                  <div class="skeleton status-placeholder"></div>
                </div>

                <div class="skeleton line description-placeholder"></div>
                <div class="skeleton line meta-placeholder"></div>
              </div>

              <div class="ai-column">
                <span>AI assessment</span>
                <div class="skeleton ai-placeholder"></div>
              </div>
            </article>
          </template>

          <template v-else>
            <RouterLink
              v-for="report in reports"
              :key="report.id"
              :to="`/admin/reports/${report.id}`"
              class="report"
            >
              <div
                class="severity"
                :class="report.severity_reported"
              >
                <Flame :size="19" />
              </div>

              <div class="main">
                <div class="head">
                  <div>
                    <span class="ref">
                      {{ report.reference_number }}
                      ·
                      {{ sourceLabel(report.source) }}
                    </span>
                    <h3>{{ report.title }}</h3>
                  </div>

                  <StatusBadge :status="report.verification_status" />
                </div>

                <p>{{ report.description }}</p>

                <div class="meta">
                  <span>
                    <MapPin :size="13" />
                    {{
                      report.location?.barangay ||
                      report.location?.address ||
                      "No label"
                    }}
                  </span>
                  <span>
                    <Clock3 :size="13" />
                    {{ formatDateTime(report.submitted_at) }}
                  </span>
                  <span v-if="report.media?.length">
                    <Paperclip :size="13" />
                    {{ report.media.length }} evidence
                  </span>
                  <span v-if="report.review_claim?.active" class="claim-chip">
                    <UserRoundCheck :size="13" />
                    Reviewing: {{ report.reviewer?.name || "Operations Admin" }}
                  </span>
                  <span v-else-if="report.decision?.actor" class="decision-chip">
                    <ShieldCheck :size="13" />
                    {{ sourceLabel(report.decision.action) }} by {{ report.decision.actor.name }}
                  </span>
                </div>
              </div>

              <div class="ai-column">
                <span>AI assessment</span>

                <template v-if="report.ai_assessment">
                  <strong
                    v-if="report.ai_assessment.status === 'completed'"
                    class="ai-score"
                  >
                    {{ percent(report.ai_assessment.overall_confidence) }}
                  </strong>

                  <strong
                    v-else-if="['queued', 'processing'].includes(report.ai_assessment.status)"
                    class="ai-state processing"
                  >
                    <LoaderCircle :size="14" class="spinning" />
                    {{ statusLabel(report.ai_assessment.status) }}
                  </strong>

                  <strong
                    v-else
                    class="ai-state"
                    :class="report.ai_assessment.status"
                  >
                    {{ statusLabel(report.ai_assessment.status) }}
                  </strong>

                  <small v-if="report.ai_assessment.suggested_priority">
                    Suggested
                    {{ capitalize(report.ai_assessment.suggested_priority) }}
                  </small>
                  <small
                    v-else-if="report.ai_assessment.status === 'no_visual_evidence'"
                  >
                    Score N/A
                  </small>
                </template>

                <template v-else>
                  <strong class="ai-state">Not loaded</strong>
                </template>
              </div>

              <ChevronRight :size="18" class="chev" />
            </RouterLink>

            <div v-if="!reports.length" class="empty">
              <Inbox :size="34" />
              <h3>No reports match these filters</h3>
              <p>
                New citizen, guest, and manually encoded reports will appear
                here.
              </p>
            </div>
          </template>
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
import {
  computed,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
} from "vue";
import { RouterLink } from "vue-router";
import {
  ChevronRight,
  Clock3,
  Flame,
  Inbox,
  LoaderCircle,
  MapPin,
  Paperclip,
  Plus,
  Search,
  ShieldCheck,
  UserRoundCheck,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import StatusBadge from "../components/StatusBadge.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useAuth } from "../composables/useAuth";
import { fetchAdminReports } from "../services/reports";
import { subscribeOperations } from "../realtime/echo";
import {
  firstApiError,
  formatDateTime,
} from "../utils/incidentUi";

const { theme, toggleTheme } = useTheme();
const { can } = useAuth();

const reports = ref([]);
const counts = reactive({});
const initialLoading = ref(true);
const refreshing = ref(false);

const filters = reactive({
  search: "",
  status: "",
  source: "",
});

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let off = null;

const statCards = computed(() => [
  { key: "pending", label: "Pending", value: counts.pending || 0 },
  {
    key: "under_review",
    label: "Under Review",
    value: counts.under_review || 0,
  },
  {
    key: "needs_information",
    label: "Needs Information",
    value: counts.needs_information || 0,
  },
  { key: "verified", label: "Verified", value: counts.verified || 0 },
  { key: "rejected", label: "Rejected", value: counts.rejected || 0 },
]);

function sourceLabel(value) {
  return (value || "unknown")
    .replaceAll("_", " ")
    .replace(/\b\w/g, (character) => character.toUpperCase());
}

function statusLabel(status) {
  return {
    queued: "Queued",
    processing: "Analyzing",
    completed: "Completed",
    no_visual_evidence: "No image",
    model_unavailable: "Model unavailable",
    failed: "Failed",
  }[status] || "Unknown";
}

function percent(value) {
  if (value == null) return "—";
  return `${Math.round(Number(value) * 100)}%`;
}

function capitalize(value) {
  const text = String(value || "");
  return text.charAt(0).toUpperCase() + text.slice(1);
}

async function load(silent = false) {
  if (silent) {
    refreshing.value = true;
  } else if (!reports.value.length) {
    initialLoading.value = true;
  }

  try {
    const data = await fetchAdminReports({
      search: filters.search || undefined,
      status: filters.status || undefined,
      source: filters.source || undefined,
      per_page: 80,
    });

    reports.value = data.reports || [];
    Object.assign(counts, data.counts || {});
  } catch (error) {
    Object.assign(notice, {
      open: true,
      variant: "error",
      title: "Unable to load reports",
      message: firstApiError(
        error,
        "The BFP report queue could not be loaded.",
      ),
    });
  } finally {
    initialLoading.value = false;
    refreshing.value = false;
  }
}

function setStatus(status) {
  filters.status = filters.status === status ? "" : status;
  load(false);
}

onMounted(async () => {
  await load(false);

  off = subscribeOperations({
    onReport: () => load(true),
  });
});

onBeforeUnmount(() => off?.());
</script>

<style scoped>
.page {
  display: flex;
  height: 100vh;
  flex-direction: column;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.content {
  width: min(1250px, 100%);
  min-width: 0;
  margin: auto;
  padding: 2rem;
}

.encode {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.58rem 0.7rem;
  border-radius: 9px;
  background: #ff4444;
  color: #fff;
  text-decoration: none;
  font-weight: 750;
}

.stats {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 0.7rem;
  margin-bottom: 1rem;
}

.stats button {
  display: flex;
  min-height: 64px;
  align-items: center;
  justify-content: space-between;
  padding: 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}

.stats button.active {
  border-color: rgba(255, 68, 68, 0.35);
  background: rgba(255, 68, 68, 0.07);
}

.stats span {
  color: var(--text-secondary);
  font-size: 0.73rem;
}

.stats strong {
  font-size: 1.35rem;
}

.filters {
  display: grid;
  grid-template-columns: 1fr 190px 180px;
  gap: 0.6rem;
  margin-bottom: 1rem;
}

.search {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-secondary);
}

.search input,
.filters select {
  box-sizing: border-box;
  width: 100%;
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.search input {
  border: 0;
  outline: 0;
  padding-left: 0;
}

.queue {
  display: grid;
  gap: 0.65rem;
}

.report {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) 150px auto;
  gap: 0.75rem;
  align-items: center;
  padding: 0.9rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-secondary);
  color: inherit;
  text-decoration: none;
}

.report:hover:not(.skeleton-report) {
  border-color: rgba(255, 68, 68, 0.28);
}

.severity {
  display: grid;
  width: 42px;
  height: 42px;
  place-items: center;
  border-radius: 11px;
  background: rgba(255, 68, 68, 0.09);
  color: #ff4444;
}

.severity.critical {
  background: rgba(220, 38, 38, 0.15);
  color: #dc2626;
}

.severity.high {
  background: rgba(249, 115, 22, 0.14);
  color: #ea580c;
}

.head {
  display: flex;
  justify-content: space-between;
  gap: 0.7rem;
}

.ref {
  color: #ff4444;
  font-size: 0.67rem;
  font-weight: 800;
}

.head h3 {
  margin: 0.15rem 0 0.3rem;
}

.main > p {
  display: -webkit-box;
  margin: 0 0 0.45rem;
  overflow: hidden;
  color: var(--text-secondary);
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.meta {
  display: flex;
  gap: 0.6rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: 0.73rem;
}

.meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
.claim-chip { color:#b45309; }
.decision-chip { color:#15803d; }

.ai-column {
  min-width: 0;
  padding-left: 0.8rem;
  border-left: 1px solid var(--border-light);
}

.ai-column > span {
  display: block;
  color: var(--text-tertiary);
  font-size: 0.62rem;
  font-weight: 750;
}

.ai-column > strong {
  display: flex;
  align-items: center;
  gap: 0.28rem;
  margin-top: 0.18rem;
  font-size: 0.83rem;
}

.ai-column > small {
  display: block;
  margin-top: 0.18rem;
  color: var(--text-tertiary);
  font-size: 0.62rem;
}

.ai-score {
  color: #dc2626;
  font-size: 1.15rem !important;
}

.ai-state.processing {
  color: #2563eb;
}

.ai-state.failed,
.ai-state.model_unavailable {
  color: #dc2626;
}

.ai-state.no_visual_evidence {
  color: #64748b;
}

.chev {
  align-self: center;
  color: var(--text-secondary);
}

.empty {
  display: grid;
  min-height: 280px;
  place-items: center;
  color: var(--text-secondary);
  text-align: center;
}

.empty h3 {
  margin-bottom: 0;
  color: var(--text-primary);
}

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
  background: linear-gradient(
    90deg,
    transparent,
    rgba(148, 163, 184, 0.16),
    transparent
  );
  animation: shimmer 1.2s infinite;
}

.stat-number {
  width: 32px;
  height: 25px;
}

.severity-placeholder {
  width: 42px;
  height: 42px;
  border-radius: 11px;
}

.skeleton-copy {
  min-width: 0;
  flex: 1;
}

.line {
  height: 11px;
}

.ref-placeholder {
  width: 38%;
}

.title-placeholder {
  width: 62%;
  height: 18px;
  margin-top: 0.3rem;
}

.description-placeholder {
  width: 87%;
  margin: 0.48rem 0;
}

.meta-placeholder {
  width: 58%;
}

.status-placeholder {
  width: 74px;
  height: 25px;
  border-radius: 999px;
}

.ai-placeholder {
  width: 90px;
  height: 23px;
  margin-top: 0.3rem;
}

.spinning {
  animation: spin 0.9s linear infinite;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 900px) {
  .content {
    padding: 1rem;
  }

  .stats {
    grid-template-columns: repeat(2, 1fr);
  }

  .filters {
    grid-template-columns: 1fr;
  }

  .report {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  .ai-column {
    grid-column: 2 / 3;
    padding: 0.5rem 0 0;
    border-top: 1px solid var(--border-light);
    border-left: 0;
  }

  .chev {
    grid-column: 3;
    grid-row: 1 / 3;
  }
}

@media (max-width: 600px) {
  .report {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .chev {
    display: none;
  }

  .head {
    flex-direction: column;
  }

  .stats {
    grid-template-columns: 1fr;
  }
}
</style>
