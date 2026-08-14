<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar
        title="AI Assessments"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="loading"
            @click="load(false)"
          >
            <RefreshCw :size="17" :class="{ spinning: loading }" />
            <span>Refresh</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <div class="intro-copy">
            <p class="eyebrow">AI-assisted incident review</p>
            <h2>Visual confidence for submitted fire evidence</h2>
            <p>
              BFP-Alert analyzes compatible report images for possible fire and
              smoke signals. Results are advisory only and never replace BFP
              verification, priority, severity, or dispatch decisions.
            </p>
          </div>

          <div class="service-health">
            <div
              class="health-dot"
              :class="healthClass"
            ></div>
            <div>
              <span>AI service</span>
              <div
                v-if="healthLoading"
                class="skeleton health-line"
              ></div>
              <strong v-else>{{ healthLabel }}</strong>
            </div>
          </div>
        </section>

        <section class="summary-grid">
          <article
            v-for="card in summaryCards"
            :key="card.key"
            class="summary-card"
          >
            <div class="summary-icon" :class="card.key">
              <component :is="card.icon" :size="19" />
            </div>
            <div>
              <span>{{ card.label }}</span>
              <div
                v-if="initialLoading"
                class="skeleton stat-value"
              ></div>
              <strong v-else>{{ card.value }}</strong>
            </div>
          </article>
        </section>

        <section class="workspace">
          <div class="workspace-heading">
            <div>
              <h3>Assessment queue</h3>
              <p>
                Review completed results, processing states, and reports with
                no compatible image evidence.
              </p>
            </div>

            <span class="result-count">
              <template v-if="initialLoading">
                <span class="skeleton count-line"></span>
              </template>
              <template v-else>
                {{ meta.total || 0 }}
                {{ meta.total === 1 ? "assessment" : "assessments" }}
              </template>
            </span>
          </div>

          <div class="filters">
            <label class="search-box">
              <Search :size="17" />
              <input
                v-model.trim="filters.search"
                type="search"
                placeholder="Reference, title, barangay..."
                @keyup.enter="applyFilters"
              />
            </label>

            <select
              v-model="filters.status"
              aria-label="Filter AI status"
              @change="applyFilters"
            >
              <option value="">All AI statuses</option>
              <option value="completed">Completed</option>
              <option value="processing">Processing</option>
              <option value="queued">Queued</option>
              <option value="no_visual_evidence">No image</option>
              <option value="model_unavailable">Model unavailable</option>
              <option value="failed">Failed</option>
            </select>

            <select
              v-model="filters.priority"
              aria-label="Filter suggested priority"
              @change="applyFilters"
            >
              <option value="">All priorities</option>
              <option value="critical">Critical</option>
              <option value="high">High</option>
              <option value="medium">Medium</option>
              <option value="low">Low</option>
            </select>

            <select
              v-model="filters.sort"
              aria-label="Sort assessments"
              @change="applyFilters"
            >
              <option value="newest">Newest activity</option>
              <option value="confidence_high">Highest confidence</option>
              <option value="confidence_low">Lowest confidence</option>
            </select>
          </div>

          <div class="assessment-list">
            <template v-if="initialLoading">
              <article
                v-for="n in 4"
                :key="n"
                class="assessment-row skeleton-row"
              >
                <div class="assessment-main">
                  <div class="skeleton line ref-line"></div>
                  <div class="skeleton line title-line"></div>
                  <div class="skeleton line description-line"></div>
                  <div class="skeleton line meta-line"></div>
                </div>

                <div class="score-column">
                  <span>AI visual confidence</span>
                  <div class="skeleton score-placeholder"></div>
                  <div class="skeleton bar-placeholder"></div>
                </div>

                <div class="row-action">
                  <div class="skeleton action-placeholder"></div>
                </div>
              </article>
            </template>

            <template v-else>
              <article
                v-for="assessment in assessments"
                :key="assessment.id"
                class="assessment-row"
                :class="assessment.status"
              >
                <div class="state-icon" :class="assessment.status">
                  <component
                    :is="statusIcon(assessment.status)"
                    :size="20"
                    :class="{
                      spinning: ['queued', 'processing'].includes(
                        assessment.status,
                      ),
                    }"
                  />
                </div>

                <div class="assessment-main">
                  <div class="reference-line">
                    <span>
                      {{ assessment.report?.reference_number || "Report" }}
                    </span>
                    <span class="status-pill" :class="assessment.status">
                      {{ statusLabel(assessment.status) }}
                    </span>
                    <span
                      v-if="assessment.suggested_priority"
                      class="priority-pill"
                      :class="assessment.suggested_priority"
                    >
                      {{ capitalize(assessment.suggested_priority) }}
                    </span>
                  </div>

                  <h4>
                    {{ assessment.report?.title || "Incident report" }}
                  </h4>

                  <p>{{ rowDescription(assessment) }}</p>

                  <div class="row-meta">
                    <span>
                      <MapPin :size="13" />
                      {{
                        assessment.report?.location?.barangay ||
                        assessment.report?.location?.address ||
                        "Location not labeled"
                      }}
                    </span>

                    <span>
                      <Images :size="13" />
                      {{ assessment.evidence_count || 0 }}
                      {{ assessment.evidence_count === 1 ? "image" : "images" }}
                    </span>

                    <span>
                      <Clock3 :size="13" />
                      {{ formatDateTime(assessment.updated_at) }}
                    </span>
                  </div>
                </div>

                <div class="score-column">
                  <span>AI visual confidence</span>

                  <template v-if="assessment.status === 'completed'">
                    <strong>
                      {{ percent(assessment.overall_confidence) }}
                    </strong>
                    <div class="confidence-track">
                      <i
                        :style="{
                          width: percent(assessment.overall_confidence),
                        }"
                      ></i>
                    </div>

                    <small>
                      Fire {{ percent(assessment.fire_confidence) }}
                      · Smoke {{ percent(assessment.smoke_confidence) }}
                    </small>
                  </template>

                  <template v-else-if="['queued', 'processing'].includes(assessment.status)">
                    <div class="skeleton score-placeholder compact"></div>
                    <div class="skeleton bar-placeholder"></div>
                    <small>Waiting for analysis result…</small>
                  </template>

                  <template v-else>
                    <strong class="not-assessed">N/A</strong>
                    <small>{{ scoreStateLabel(assessment.status) }}</small>
                  </template>
                </div>

                <div class="row-action">
                  <button
                    class="review-button"
                    type="button"
                    @click="openAssessment(assessment.id)"
                  >
                    <BrainCircuit :size="16" />
                    Review
                  </button>

                  <RouterLink
                    :to="`/admin/reports/${assessment.report_id}`"
                    class="source-link"
                  >
                    Source report
                    <ChevronRight :size="14" />
                  </RouterLink>
                </div>
              </article>

              <div v-if="!assessments.length" class="empty-state">
                <div class="empty-icon">
                  <BrainCircuit :size="32" />
                </div>
                <h3>No AI assessments match these filters</h3>
                <p>
                  Submitted reports will appear here after BFP-Alert creates an
                  AI assessment state.
                </p>
              </div>
            </template>
          </div>

          <footer
            v-if="!initialLoading && meta.last_page > 1"
            class="pagination"
          >
            <button
              type="button"
              :disabled="meta.current_page <= 1 || loading"
              @click="changePage(meta.current_page - 1)"
            >
              <ChevronLeft :size="16" />
              Previous
            </button>

            <span>
              Page {{ meta.current_page }} of {{ meta.last_page }}
            </span>

            <button
              type="button"
              :disabled="meta.current_page >= meta.last_page || loading"
              @click="changePage(meta.current_page + 1)"
            >
              Next
              <ChevronRight :size="16" />
            </button>
          </footer>
        </section>
      </main>

      <AiAssessmentDetailModal
        :open="detailOpen"
        :assessment-id="selectedAssessmentId"
        @update:open="setDetailOpen"
      />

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
  watch,
} from "vue";
import {
  BrainCircuit,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  Cpu,
  Images,
  LoaderCircle,
  MapPin,
  RefreshCw,
  Search,
  ShieldCheck,
} from "lucide-vue-next";
import { RouterLink, useRoute, useRouter } from "vue-router";
import AdminLayout from "../layouts/AdminLayout.vue";
import AiAssessmentDetailModal from "../components/AiAssessmentDetailModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useTheme } from "../composables/useTheme";
import {
  fetchAiAssessments,
  fetchAiHealth,
} from "../services/aiAssessments";
import {
  firstApiError,
  formatDateTime,
} from "../utils/incidentUi";

const route = useRoute();
const router = useRouter();
const { theme, toggleTheme } = useTheme();

const assessments = ref([]);
const initialLoading = ref(true);
const loading = ref(false);
const healthLoading = ref(true);
const health = ref(null);
const detailOpen = ref(false);
const selectedAssessmentId = ref(null);

const counts = reactive({
  total: 0,
  queued: 0,
  processing: 0,
  completed: 0,
  no_visual_evidence: 0,
  model_unavailable: 0,
  failed: 0,
});

const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0,
});

const filters = reactive({
  search: "",
  status: "",
  priority: "",
  sort: "newest",
});

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let refreshTimer = null;

const summaryCards = computed(() => [
  {
    key: "total",
    label: "Current assessments",
    value: counts.total || 0,
    icon: BrainCircuit,
  },
  {
    key: "completed",
    label: "Completed",
    value: counts.completed || 0,
    icon: CheckCircle2,
  },
  {
    key: "processing",
    label: "Queued / processing",
    value: (counts.queued || 0) + (counts.processing || 0),
    icon: LoaderCircle,
  },
  {
    key: "no_visual_evidence",
    label: "No image evidence",
    value: counts.no_visual_evidence || 0,
    icon: Images,
  },
  {
    key: "failed",
    label: "Needs attention",
    value:
      (counts.failed || 0) +
      (counts.model_unavailable || 0),
    icon: CircleAlert,
  },
]);

const healthClass = computed(() => {
  if (healthLoading.value) return "loading";
  if (health.value?.available && health.value?.ready) return "ready";
  if (health.value?.available) return "warning";
  return "offline";
});

const healthLabel = computed(() => {
  if (health.value?.available && health.value?.ready) {
    return "Ready";
  }

  if (health.value?.available) {
    return health.value?.message || "Configuration required";
  }

  return "Offline / unreachable";
});

async function load(showInitial = false) {
  if (showInitial) initialLoading.value = true;
  else loading.value = true;

  try {
    const payload = await fetchAiAssessments({
      search: filters.search || undefined,
      status: filters.status || undefined,
      priority: filters.priority || undefined,
      sort: filters.sort || undefined,
      page: meta.current_page,
      per_page: meta.per_page,
    });

    assessments.value = payload.assessments || [];
    Object.assign(counts, payload.counts || {});
    Object.assign(meta, payload.meta || {});
  } catch (error) {
    notify(
      "error",
      "Unable to load AI assessments",
      firstApiError(
        error,
        "The AI assessment queue could not be loaded.",
      ),
    );
  } finally {
    initialLoading.value = false;
    loading.value = false;
  }
}

async function loadHealth() {
  healthLoading.value = true;

  try {
    const payload = await fetchAiHealth();
    health.value = payload.service || null;
  } catch (error) {
    health.value = {
      available: false,
      ready: false,
      message: firstApiError(
        error,
        "AI service health could not be checked.",
      ),
    };
  } finally {
    healthLoading.value = false;
  }
}

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function applyFilters() {
  meta.current_page = 1;
  load(false);
}

function changePage(page) {
  meta.current_page = page;
  load(false);
}

function openAssessment(id) {
  selectedAssessmentId.value = id;
  detailOpen.value = true;

  router.replace({
    query: {
      ...route.query,
      open: String(id),
    },
  });
}

function setDetailOpen(value) {
  detailOpen.value = value;

  if (!value) {
    selectedAssessmentId.value = null;
    const query = { ...route.query };
    delete query.open;
    router.replace({ query });
  }
}

function percent(value) {
  if (value == null) return "—";
  return `${Math.round(Number(value) * 100)}%`;
}

function statusIcon(status) {
  if (status === "completed") return CheckCircle2;
  if (status === "queued" || status === "processing") return LoaderCircle;
  if (status === "no_visual_evidence") return Images;
  if (status === "model_unavailable") return Cpu;
  return CircleAlert;
}

function statusLabel(status) {
  return {
    queued: "Queued",
    processing: "Processing",
    completed: "Completed",
    no_visual_evidence: "No image",
    model_unavailable: "Model unavailable",
    failed: "Failed",
  }[status] || "Unknown";
}

function scoreStateLabel(status) {
  return {
    no_visual_evidence: "No compatible image",
    model_unavailable: "Model not ready",
    failed: "Analysis failed",
  }[status] || "Not assessed";
}

function rowDescription(item) {
  if (item.status === "completed") {
    return (
      item.analysis_summary ||
      "Visual fire/smoke analysis completed."
    );
  }

  if (item.status === "no_visual_evidence") {
    return "No compatible JPEG, PNG, or WebP image was submitted. Normal BFP verification remains available.";
  }

  if (item.status === "queued") {
    return "Waiting for the AI service to analyze submitted image evidence.";
  }

  if (item.status === "processing") {
    return "YOLO is currently analyzing the submitted image evidence.";
  }

  return (
    item.error?.message ||
    "The assessment needs attention. BFP verification is not blocked."
  );
}

function capitalize(value) {
  const text = String(value || "");
  return text.charAt(0).toUpperCase() + text.slice(1);
}

watch(
  () => route.query.open,
  (value) => {
    const id = Number(value);
    if (id > 0) {
      selectedAssessmentId.value = id;
      detailOpen.value = true;
    }
  },
  { immediate: true },
);

onMounted(async () => {
  await Promise.all([
    load(true),
    loadHealth(),
  ]);

  refreshTimer = window.setInterval(() => {
    load(false);
    loadHealth();
  }, 15000);
});

onBeforeUnmount(() => {
  if (refreshTimer) {
    window.clearInterval(refreshTimer);
  }
});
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
  width: min(1260px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.5rem;
}

.header-action {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.intro-card,
.workspace,
.summary-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
  margin-bottom: 1rem;
  padding: 1.25rem 1.3rem;
  border-radius: 18px;
}

.intro-copy {
  min-width: 0;
}

.eyebrow {
  margin: 0 0 0.35rem;
  color: #dc2626;
  font-size: 0.7rem;
  font-weight: 850;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.intro-card h2 {
  margin: 0;
  font-size: clamp(1.3rem, 3vw, 1.75rem);
}

.intro-card p:not(.eyebrow) {
  max-width: 790px;
  margin: 0.45rem 0 0;
  color: var(--text-secondary);
  line-height: 1.6;
}

.service-health {
  display: flex;
  min-width: 170px;
  align-items: center;
  gap: 0.55rem;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-primary);
}

.service-health span,
.service-health strong {
  display: block;
}

.service-health span {
  color: var(--text-tertiary);
  font-size: 0.66rem;
}

.service-health strong {
  max-width: 220px;
  margin-top: 0.12rem;
  font-size: 0.76rem;
}

.health-dot {
  width: 10px;
  height: 10px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #94a3b8;
}

.health-dot.ready {
  background: #22c55e;
  box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.1);
}

.health-dot.warning {
  background: #f59e0b;
  box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1);
}

.health-dot.offline {
  background: #dc2626;
  box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.7rem;
  padding: 0.9rem;
  border-radius: 14px;
}

.summary-icon {
  display: inline-flex;
  width: 40px;
  height: 40px;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 12px;
  background: var(--bg-primary);
}

.summary-icon.total {
  color: #7c3aed;
}

.summary-icon.completed {
  color: #16a34a;
}

.summary-icon.processing {
  color: #2563eb;
}

.summary-icon.no_visual_evidence {
  color: #64748b;
}

.summary-icon.failed {
  color: #dc2626;
}

.summary-card span {
  display: block;
  color: var(--text-tertiary);
  font-size: 0.7rem;
}

.summary-card strong {
  display: block;
  margin-top: 0.12rem;
  font-size: 1.25rem;
}

.workspace {
  overflow: hidden;
  border-radius: 18px;
}

.workspace-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.1rem;
  border-bottom: 1px solid var(--border-light);
}

.workspace-heading h3 {
  margin: 0;
}

.workspace-heading p {
  margin: 0.25rem 0 0;
  color: var(--text-secondary);
  font-size: 0.76rem;
}

.result-count {
  display: inline-flex;
  min-width: 92px;
  min-height: 28px;
  align-items: center;
  justify-content: center;
  padding: 0.3rem 0.55rem;
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.72rem;
  font-weight: 750;
}

.filters {
  display: grid;
  grid-template-columns: minmax(260px, 1fr) repeat(3, auto);
  gap: 0.65rem;
  padding: 0.85rem 1.1rem;
  border-bottom: 1px solid var(--border-light);
}

.search-box {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.search-box input {
  min-width: 0;
  width: 100%;
  padding: 0.62rem 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
}

.filters select {
  min-width: 150px;
  padding: 0.62rem 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.assessment-list {
  display: flex;
  flex-direction: column;
}

.assessment-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) 210px 130px;
  gap: 0.85rem;
  align-items: center;
  padding: 0.95rem 1.1rem;
  border-bottom: 1px solid var(--border-light);
}

.assessment-row:last-child {
  border-bottom: 0;
}

.assessment-row:hover:not(.skeleton-row) {
  background: rgba(148, 163, 184, 0.035);
}

.state-icon {
  display: inline-flex;
  width: 42px;
  height: 42px;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.state-icon.completed {
  color: #16a34a;
}

.state-icon.processing,
.state-icon.queued {
  color: #2563eb;
}

.state-icon.model_unavailable,
.state-icon.failed {
  color: #dc2626;
}

.reference-line {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
  color: #dc2626;
  font-size: 0.67rem;
  font-weight: 800;
}

.status-pill,
.priority-pill {
  display: inline-flex;
  padding: 0.22rem 0.42rem;
  border-radius: 999px;
  font-size: 0.62rem;
  font-weight: 850;
}

.status-pill.completed {
  color: #15803d;
  background: rgba(34, 197, 94, 0.11);
}

.status-pill.processing,
.status-pill.queued {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.1);
}

.status-pill.no_visual_evidence {
  color: #64748b;
  background: rgba(100, 116, 139, 0.12);
}

.status-pill.failed,
.status-pill.model_unavailable {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.1);
}

.priority-pill.critical {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.1);
}

.priority-pill.high {
  color: #ea580c;
  background: rgba(249, 115, 22, 0.11);
}

.priority-pill.medium {
  color: #b45309;
  background: rgba(245, 158, 11, 0.11);
}

.priority-pill.low {
  color: #15803d;
  background: rgba(34, 197, 94, 0.1);
}

.assessment-main h4 {
  margin: 0.25rem 0 0.3rem;
  font-size: 0.94rem;
}

.assessment-main > p {
  display: -webkit-box;
  margin: 0;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: 0.77rem;
  line-height: 1.45;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.row-meta {
  display: flex;
  gap: 0.6rem;
  flex-wrap: wrap;
  margin-top: 0.48rem;
  color: var(--text-tertiary);
  font-size: 0.68rem;
}

.row-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.23rem;
}

.score-column > span {
  color: var(--text-tertiary);
  font-size: 0.66rem;
}

.score-column > strong {
  display: block;
  margin-top: 0.15rem;
  font-size: 1.35rem;
}

.score-column > small {
  display: block;
  margin-top: 0.25rem;
  color: var(--text-tertiary);
  font-size: 0.64rem;
}

.not-assessed {
  color: var(--text-secondary);
}

.confidence-track {
  height: 6px;
  overflow: hidden;
  margin-top: 0.3rem;
  border-radius: 999px;
  background: var(--bg-tertiary);
}

.confidence-track i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: #dc2626;
}

.row-action {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  align-items: stretch;
}

.review-button,
.source-link,
.pagination button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  border-radius: 9px;
  font-size: 0.72rem;
  font-weight: 800;
  cursor: pointer;
}

.review-button {
  min-height: 38px;
  border: 0;
  background: #dc2626;
  color: #fff;
}

.source-link {
  color: var(--text-secondary);
  text-decoration: none;
}

.source-link:hover {
  color: #dc2626;
}

.empty-state {
  display: flex;
  min-height: 330px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  text-align: center;
}

.empty-icon {
  display: inline-flex;
  width: 60px;
  height: 60px;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.8rem;
  border-radius: 18px;
  background: rgba(124, 58, 237, 0.09);
  color: #7c3aed;
}

.empty-state h3 {
  margin: 0;
}

.empty-state p {
  max-width: 480px;
  margin: 0.4rem 0 0;
  color: var(--text-secondary);
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 0.8rem 1rem;
  border-top: 1px solid var(--border-light);
}

.pagination button {
  min-height: 36px;
  padding: 0.45rem 0.65rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.pagination button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.pagination span {
  color: var(--text-secondary);
  font-size: 0.72rem;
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

.health-line {
  width: 88px;
  height: 12px;
  margin-top: 0.18rem;
}

.stat-value {
  width: 42px;
  height: 24px;
  margin-top: 0.2rem;
}

.count-line {
  width: 68px;
  height: 12px;
}

.line {
  height: 11px;
  margin-top: 0.3rem;
}

.ref-line {
  width: 42%;
}

.title-line {
  width: 65%;
  height: 16px;
}

.description-line {
  width: 92%;
}

.meta-line {
  width: 74%;
}

.score-placeholder {
  width: 72px;
  height: 31px;
  margin-top: 0.25rem;
}

.score-placeholder.compact {
  height: 25px;
}

.bar-placeholder {
  width: 100%;
  height: 6px;
  margin-top: 0.35rem;
  border-radius: 999px;
}

.action-placeholder {
  width: 100%;
  height: 38px;
}

.spinning {
  animation: spin 1s linear infinite;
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

@media (max-width: 1040px) {
  .summary-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: 1fr 1fr;
  }

  .search-box {
    grid-column: 1 / -1;
  }

  .assessment-row {
    grid-template-columns: auto minmax(0, 1fr) 180px;
  }

  .row-action {
    grid-column: 2 / -1;
    flex-direction: row;
    justify-content: flex-end;
  }

  .review-button {
    min-width: 120px;
  }
}

@media (max-width: 720px) {
  .content {
    padding: 1rem;
  }

  .intro-card {
    align-items: flex-start;
    flex-direction: column;
  }

  .service-health {
    width: 100%;
    box-sizing: border-box;
  }

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: 1fr;
  }

  .search-box {
    grid-column: auto;
  }

  .filters select {
    width: 100%;
  }

  .assessment-row,
  .skeleton-row {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .score-column,
  .row-action {
    grid-column: 2;
  }

  .row-action {
    justify-content: flex-start;
  }

  .workspace-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 480px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .assessment-row {
    padding: 0.85rem;
  }

  .row-action {
    flex-direction: column;
  }
}
</style>
