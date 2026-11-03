<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('aiPage.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="loading"
            @click="refreshAll"
          >
            <RefreshCw :size="16" :class="{ spinning: loading }" />
            <span>{{ loading ? t("aiPage.refreshing") : t("aiPage.refresh") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <div class="intro-icon">
            <BrainCircuit :size="24" />
          </div>

          <div class="intro-copy">
            <span class="eyebrow">{{ t("aiPage.introEyebrow") }}</span>
            <h1>{{ t("aiPage.introTitle") }}</h1>
            <p>{{ t("aiPage.introHelp") }}</p>
          </div>

          <div class="service-health" :class="healthClass">
            <span class="health-icon">
              <Cpu v-if="healthClass !== 'offline'" :size="17" />
              <WifiOff v-else :size="17" />
            </span>

            <div>
              <span>{{ t("aiPage.aiService") }}</span>
              <span v-if="healthLoading" class="skeleton health-line"></span>
              <strong v-else>{{ healthLabel }}</strong>
            </div>
          </div>
        </section>

        <section class="summary-grid" :aria-label="t('aiPage.summaryAria')">
          <article
            v-for="card in summaryCards"
            :key="card.key"
            class="summary-card"
            :class="card.key"
          >
            <span class="summary-icon" :class="card.key">
              <component :is="card.icon" :size="18" />
            </span>

            <div>
              <span>{{ card.label }}</span>
              <span v-if="initialLoading" class="skeleton stat-value"></span>
              <strong v-else>{{ card.value }}</strong>
            </div>
          </article>
        </section>

        <section class="workspace">
          <header class="workspace-heading">
            <div class="workspace-title">
              <span class="workspace-icon">
                <ListFilter :size="18" />
              </span>

              <div>
                <span class="eyebrow">{{ t("aiPage.queueEyebrow") }}</span>
                <h2>{{ t("aiPage.queueTitle") }}</h2>
                <p>{{ t("aiPage.queueHelp") }}</p>
              </div>
            </div>

            <span class="result-count">
              <span v-if="initialLoading" class="skeleton count-line"></span>
              <template v-else>
                {{
                  t(meta.total === 1 ? "aiPage.assessmentCountOne" : "aiPage.assessmentCount", {
                    count: meta.total || 0,
                  })
                }}
              </template>
            </span>
          </header>

          <div class="filters">
            <label class="filter-control search-control">
              <Search :size="16" />
              <input
                v-model="filters.search"
                type="search"
                :placeholder="t('aiPage.searchPlaceholder')"
                :aria-label="t('aiPage.searchAria')"
                @input="scheduleSearch"
                @keyup.enter="applyFilters"
              />

              <button
                v-if="filters.search"
                type="button"
                class="clear-search"
                :aria-label="t('aiPage.clearSearch')"
                @click="clearSearch"
              >
                <X :size="14" />
              </button>
            </label>

            <label class="filter-control select-control">
              <Filter :size="15" />
              <select
                v-model="filters.status"
                :aria-label="t('aiPage.filterStatusAria')"
                @change="applyFilters"
              >
                <option value="">{{ t("aiPage.allStatuses") }}</option>
                <option value="completed">{{ t("status.completed") }}</option>
                <option value="processing">{{ t("status.processing") }}</option>
                <option value="queued">{{ t("status.queued") }}</option>
                <option value="no_visual_evidence">{{ t("status.noVisualEvidence") }}</option>
                <option value="model_unavailable">{{ t("status.modelUnavailable") }}</option>
                <option value="failed">{{ t("status.failed") }}</option>
              </select>
            </label>

            <label class="filter-control select-control">
              <Siren :size="15" />
              <select
                v-model="filters.priority"
                :aria-label="t('aiPage.filterPriorityAria')"
                @change="applyFilters"
              >
                <option value="">{{ t("aiPage.allPriorities") }}</option>
                <option value="critical">{{ t("priority.critical") }}</option>
                <option value="high">{{ t("priority.high") }}</option>
                <option value="medium">{{ t("priority.medium") }}</option>
                <option value="low">{{ t("priority.low") }}</option>
              </select>
            </label>

            <label class="filter-control select-control sort-control">
              <ArrowUpDown :size="15" />
              <select
                v-model="filters.sort"
                :aria-label="t('aiPage.sortAria')"
                @change="applyFilters"
              >
                <option value="newest">{{ t("aiPage.sortNewest") }}</option>
                <option value="confidence_high">{{ t("aiPage.sortHighConfidence") }}</option>
                <option value="confidence_low">{{ t("aiPage.sortLowConfidence") }}</option>
              </select>
            </label>

            <button
              v-if="hasActiveFilters"
              class="reset-filters"
              type="button"
              @click="resetFilters"
            >
              <RotateCcw :size="14" />
              {{ t("aiPage.reset") }}
            </button>
          </div>

          <div class="assessment-list">
            <template v-if="initialLoading">
              <article
                v-for="n in 5"
                :key="`assessment-skeleton-${n}`"
                class="assessment-row skeleton-row"
              >
                <span class="skeleton state-icon-skeleton"></span>

                <div class="assessment-main">
                  <span class="skeleton line ref-line"></span>
                  <span class="skeleton line title-line"></span>
                  <span class="skeleton line description-line"></span>
                  <span class="skeleton line meta-line"></span>
                </div>

                <div class="score-column">
                  <span class="skeleton score-label-skeleton"></span>
                  <span class="skeleton score-placeholder"></span>
                  <span class="skeleton bar-placeholder"></span>
                </div>

                <div class="row-action">
                  <span class="skeleton action-placeholder"></span>
                  <span class="skeleton action-placeholder secondary-placeholder"></span>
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
                <span class="state-icon" :class="assessment.status">
                  <component
                    :is="statusIcon(assessment.status)"
                    :size="18"
                    :class="{
                      spinning: ['queued', 'processing'].includes(assessment.status),
                    }"
                  />
                </span>

                <div class="assessment-main">
                  <div class="reference-line">
                    <span class="report-reference">
                      {{ assessment.report?.reference_number || t("common.report") }}
                    </span>

                    <span class="status-pill" :class="assessment.status">
                      {{ statusLabel(assessment.status) }}
                    </span>

                    <span
                      v-if="assessment.suggested_priority"
                      class="priority-pill"
                      :class="assessment.suggested_priority"
                    >
                      <Siren :size="11" />
                      {{ priorityLabel(assessment.suggested_priority) }}
                    </span>
                  </div>

                  <h3>
                    {{ assessment.report?.title || t("common.incidentReport") }}
                  </h3>

                  <p>{{ rowDescription(assessment) }}</p>

                  <div class="row-meta">
                    <span>
                      <MapPin :size="13" />
                      {{
                        assessment.report?.location?.barangay ||
                        assessment.report?.location?.address ||
                        t("aiPage.locationNotLabeled")
                      }}
                    </span>

                    <span>
                      <Images :size="13" />
                      {{
                        t(
                          Number(assessment.evidence_count || 0) === 1
                            ? "aiPage.imageCountOne"
                            : "aiPage.imageCount",
                          { count: assessment.evidence_count || 0 },
                        )
                      }}
                    </span>

                    <span>
                      <Clock3 :size="13" />
                      {{ formatUiDate(assessment.updated_at) }}
                    </span>
                  </div>
                </div>

                <div class="score-column">
                  <span class="score-label">
                    <BrainCircuit :size="13" />
                    {{ t("aiPage.visualConfidence") }}
                  </span>

                  <template v-if="assessment.status === 'completed'">
                    <div class="score-head">
                      <strong>{{ percent(assessment.overall_confidence) }}</strong>
                      <span>{{ t("status.completed") }}</span>
                    </div>

                    <div class="confidence-track" aria-hidden="true">
                      <i
                        :style="{
                          width: percent(assessment.overall_confidence),
                        }"
                      ></i>
                    </div>

                    <small>
                      <span>
                        <Flame :size="11" />
                        {{ t("aiPage.fireShort") }}
                        {{ percent(assessment.fire_confidence) }}
                      </span>
                      <span>
                        <Cloud :size="11" />
                        {{ t("aiPage.smokeShort") }}
                        {{ percent(assessment.smoke_confidence) }}
                      </span>
                    </small>
                  </template>

                  <template
                    v-else-if="['queued', 'processing'].includes(assessment.status)"
                  >
                    <span class="skeleton score-placeholder compact"></span>
                    <span class="skeleton bar-placeholder"></span>
                    <small class="pending-copy">
                      {{ t("aiPage.waitingForAnalysis") }}
                    </small>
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
                    <BrainCircuit :size="15" />
                    {{ t("aiPage.review") }}
                  </button>

                  <RouterLink
                    v-if="assessment.report_id"
                    :to="`/admin/reports/${assessment.report_id}`"
                    class="source-link"
                  >
                    <FileText :size="14" />
                    <span>{{ t("aiPage.sourceReport") }}</span>
                    <ChevronRight :size="14" />
                  </RouterLink>
                </div>
              </article>

              <div v-if="!assessments.length" class="empty-state">
                <span class="empty-icon">
                  <BrainCircuit :size="27" />
                </span>
                <h3>{{ t("aiPage.emptyTitle") }}</h3>
                <p>{{ t("aiPage.emptyHelp") }}</p>

                <button
                  v-if="hasActiveFilters"
                  type="button"
                  class="empty-reset"
                  @click="resetFilters"
                >
                  <RotateCcw :size="14" />
                  {{ t("aiPage.clearFilters") }}
                </button>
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
              <ChevronLeft :size="15" />
              <span>{{ t("common.previous") }}</span>
            </button>

            <span>
              {{
                t("aiPage.pageOf", {
                  page: meta.current_page,
                  pages: meta.last_page,
                })
              }}
            </span>

            <button
              type="button"
              :disabled="meta.current_page >= meta.last_page || loading"
              @click="changePage(meta.current_page + 1)"
            >
              <span>{{ t("common.next") }}</span>
              <ChevronRight :size="15" />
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
  ArrowUpDown,
  BrainCircuit,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  Cloud,
  Cpu,
  FileText,
  Filter,
  Flame,
  Images,
  ListFilter,
  LoaderCircle,
  MapPin,
  RefreshCw,
  RotateCcw,
  Search,
  Siren,
  WifiOff,
  X,
} from "lucide-vue-next";
import { RouterLink, useRoute, useRouter } from "vue-router";

import AdminLayout from "../layouts/AdminLayout.vue";
import AiAssessmentDetailModal from "../components/AiAssessmentDetailModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import {
  fetchAiAssessments,
  fetchAiHealth,
} from "../services/aiAssessments";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "aiPage.pageTitle": "AI Assessments",
    "aiPage.refresh": "Refresh",
    "aiPage.refreshing": "Refreshing...",
    "aiPage.introEyebrow": "AI-assisted incident review",
    "aiPage.introTitle": "Visual evidence assessment for submitted fire reports",
    "aiPage.introHelp": "BFP-Alert analyzes compatible report images for possible fire and smoke signals. Results are advisory only and never replace BFP verification, priority, severity, or dispatch decisions.",
    "aiPage.aiService": "AI service",
    "aiPage.healthReady": "Ready",
    "aiPage.healthWarning": "Configuration required",
    "aiPage.healthOffline": "Offline / unreachable",
    "aiPage.summaryAria": "AI assessment summary",
    "aiPage.currentAssessments": "Current assessments",
    "aiPage.completed": "Completed",
    "aiPage.active": "Queued / processing",
    "aiPage.noImageEvidence": "No image evidence",
    "aiPage.needsAttention": "Needs attention",
    "aiPage.queueEyebrow": "Operational queue",
    "aiPage.queueTitle": "Assessment queue",
    "aiPage.queueHelp": "Review completed results, active analysis states, and reports without compatible image evidence.",
    "aiPage.assessmentCountOne": "{count} assessment",
    "aiPage.assessmentCount": "{count} assessments",
    "aiPage.searchPlaceholder": "Reference, title, barangay...",
    "aiPage.searchAria": "Search AI assessments",
    "aiPage.clearSearch": "Clear search",
    "aiPage.filterStatusAria": "Filter AI status",
    "aiPage.filterPriorityAria": "Filter suggested priority",
    "aiPage.sortAria": "Sort AI assessments",
    "aiPage.allStatuses": "All AI statuses",
    "aiPage.allPriorities": "All priorities",
    "aiPage.sortNewest": "Newest activity",
    "aiPage.sortHighConfidence": "Highest confidence",
    "aiPage.sortLowConfidence": "Lowest confidence",
    "aiPage.reset": "Reset",
    "aiPage.locationNotLabeled": "Location not labeled",
    "aiPage.imageCountOne": "{count} image",
    "aiPage.imageCount": "{count} images",
    "aiPage.visualConfidence": "AI visual confidence",
    "aiPage.fireShort": "Fire",
    "aiPage.smokeShort": "Smoke",
    "aiPage.waitingForAnalysis": "Waiting for analysis result...",
    "aiPage.review": "Review",
    "aiPage.sourceReport": "Source report",
    "aiPage.emptyTitle": "No AI assessments match these filters",
    "aiPage.emptyHelp": "Submitted reports appear here after BFP-Alert creates an AI assessment state.",
    "aiPage.clearFilters": "Clear filters",
    "aiPage.pageOf": "Page {page} of {pages}",
    "aiPage.dateUnavailable": "Time unavailable",
    "aiPage.loadErrorTitle": "Unable to load AI assessments",
    "aiPage.loadErrorHelp": "The AI assessment queue could not be loaded.",
    "aiPage.healthError": "AI service health could not be checked.",

    "status.queued": "Queued",
    "status.processing": "Processing",
    "status.completed": "Completed",
    "status.noVisualEvidence": "No image",
    "status.modelUnavailable": "Model unavailable",
    "status.failed": "Failed",
    "status.unknown": "Unknown",

    "score.noVisualEvidence": "No compatible image",
    "score.modelUnavailable": "Model not ready",
    "score.failed": "Analysis failed",
    "score.notAssessed": "Not assessed",

    "row.completed": "Visual fire/smoke analysis completed.",
    "row.noVisualEvidence": "No compatible JPEG, PNG, or WebP image was submitted. Normal BFP verification remains available.",
    "row.queued": "Waiting for the AI service to analyze submitted image evidence.",
    "row.processing": "YOLO is currently analyzing the submitted image evidence.",
    "row.attention": "The assessment needs attention. BFP verification is not blocked.",

    "priority.critical": "Critical",
    "priority.high": "High",
    "priority.medium": "Medium",
    "priority.low": "Low",
  },

  fil: {
    "aiPage.pageTitle": "Mga AI Assessment",
    "aiPage.refresh": "I-refresh",
    "aiPage.refreshing": "Nagre-refresh...",
    "aiPage.introEyebrow": "AI-assisted na pagsusuri ng insidente",
    "aiPage.introTitle": "Visual evidence assessment para sa mga isinumiteng fire report",
    "aiPage.introHelp": "Sinusuri ng BFP-Alert ang mga compatible na report image para sa posibleng fire at smoke signals. Advisory lamang ang resulta at hindi nito pinapalitan ang BFP verification, priority, severity, o dispatch decisions.",
    "aiPage.aiService": "AI service",
    "aiPage.healthReady": "Handa",
    "aiPage.healthWarning": "Kailangan ng configuration",
    "aiPage.healthOffline": "Offline / hindi maabot",
    "aiPage.summaryAria": "Buod ng AI assessment",
    "aiPage.currentAssessments": "Kasalukuyang assessments",
    "aiPage.completed": "Tapos",
    "aiPage.active": "Naka-queue / pinoproseso",
    "aiPage.noImageEvidence": "Walang image evidence",
    "aiPage.needsAttention": "Kailangang tingnan",
    "aiPage.queueEyebrow": "Operational queue",
    "aiPage.queueTitle": "Assessment queue",
    "aiPage.queueHelp": "Suriin ang completed results, active analysis states, at reports na walang compatible image evidence.",
    "aiPage.assessmentCountOne": "{count} assessment",
    "aiPage.assessmentCount": "{count} assessments",
    "aiPage.searchPlaceholder": "Reference, title, barangay...",
    "aiPage.searchAria": "Maghanap ng AI assessments",
    "aiPage.clearSearch": "Burahin ang search",
    "aiPage.filterStatusAria": "I-filter ang AI status",
    "aiPage.filterPriorityAria": "I-filter ang suggested priority",
    "aiPage.sortAria": "Ayusin ang AI assessments",
    "aiPage.allStatuses": "Lahat ng AI status",
    "aiPage.allPriorities": "Lahat ng priority",
    "aiPage.sortNewest": "Pinakabagong activity",
    "aiPage.sortHighConfidence": "Pinakamataas na confidence",
    "aiPage.sortLowConfidence": "Pinakamababang confidence",
    "aiPage.reset": "I-reset",
    "aiPage.locationNotLabeled": "Walang label ang lokasyon",
    "aiPage.imageCountOne": "{count} image",
    "aiPage.imageCount": "{count} images",
    "aiPage.visualConfidence": "AI visual confidence",
    "aiPage.fireShort": "Sunog",
    "aiPage.smokeShort": "Usok",
    "aiPage.waitingForAnalysis": "Naghihintay ng analysis result...",
    "aiPage.review": "Suriin",
    "aiPage.sourceReport": "Source report",
    "aiPage.emptyTitle": "Walang AI assessment na tugma sa filters",
    "aiPage.emptyHelp": "Lalabas dito ang mga submitted report kapag nakagawa na ang BFP-Alert ng AI assessment state.",
    "aiPage.clearFilters": "Burahin ang filters",
    "aiPage.pageOf": "Pahina {page} ng {pages}",
    "aiPage.dateUnavailable": "Walang oras na available",
    "aiPage.loadErrorTitle": "Hindi ma-load ang AI assessments",
    "aiPage.loadErrorHelp": "Hindi ma-load ang AI assessment queue.",
    "aiPage.healthError": "Hindi ma-check ang kalagayan ng AI service.",

    "status.queued": "Naka-queue",
    "status.processing": "Pinoproseso",
    "status.completed": "Tapos",
    "status.noVisualEvidence": "Walang image",
    "status.modelUnavailable": "Hindi available ang model",
    "status.failed": "Nabigo",
    "status.unknown": "Hindi alam",

    "score.noVisualEvidence": "Walang compatible image",
    "score.modelUnavailable": "Hindi handa ang model",
    "score.failed": "Nabigo ang analysis",
    "score.notAssessed": "Hindi nasuri",

    "row.completed": "Tapos na ang visual fire/smoke analysis.",
    "row.noVisualEvidence": "Walang compatible JPEG, PNG, o WebP image na isinumite. Available pa rin ang normal na BFP verification.",
    "row.queued": "Naghihintay sa AI service para masuri ang submitted image evidence.",
    "row.processing": "Kasalukuyang sinusuri ng YOLO ang submitted image evidence.",
    "row.attention": "Kailangang tingnan ang assessment. Hindi naka-block ang BFP verification.",

    "priority.critical": "Kritikal",
    "priority.high": "Mataas",
    "priority.medium": "Katamtaman",
    "priority.low": "Mababa",
  },
};

const route = useRoute();
const router = useRouter();
const {
  theme,
  compactLayout,
  reducedMotion,
  toggleTheme,
} = useTheme();
const { t, locale } = useI18n(messages);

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
  per_page: 10,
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
let searchTimer = null;

const hasActiveFilters = computed(
  () =>
    Boolean(filters.search) ||
    Boolean(filters.status) ||
    Boolean(filters.priority) ||
    filters.sort !== "newest",
);

const summaryCards = computed(() => [
  {
    key: "total",
    label: t("aiPage.currentAssessments"),
    value: counts.total || 0,
    icon: BrainCircuit,
  },
  {
    key: "completed",
    label: t("aiPage.completed"),
    value: counts.completed || 0,
    icon: CheckCircle2,
  },
  {
    key: "processing",
    label: t("aiPage.active"),
    value: (counts.queued || 0) + (counts.processing || 0),
    icon: LoaderCircle,
  },
  {
    key: "no_visual_evidence",
    label: t("aiPage.noImageEvidence"),
    value: counts.no_visual_evidence || 0,
    icon: Images,
  },
  {
    key: "failed",
    label: t("aiPage.needsAttention"),
    value: (counts.failed || 0) + (counts.model_unavailable || 0),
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
    return t("aiPage.healthReady");
  }

  if (health.value?.available) {
    return health.value?.message || t("aiPage.healthWarning");
  }

  return t("aiPage.healthOffline");
});

async function load(showInitial = false) {
  if (showInitial) {
    initialLoading.value = true;
  } else {
    loading.value = true;
  }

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
      t("aiPage.loadErrorTitle"),
      firstApiError(error, t("aiPage.loadErrorHelp")),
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
      message: firstApiError(error, t("aiPage.healthError")),
    };
  } finally {
    healthLoading.value = false;
  }
}

async function refreshAll() {
  await Promise.all([
    load(false),
    loadHealth(),
  ]);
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
  if (searchTimer) {
    window.clearTimeout(searchTimer);
    searchTimer = null;
  }

  meta.current_page = 1;
  load(false);
}

function scheduleSearch() {
  if (searchTimer) {
    window.clearTimeout(searchTimer);
  }

  searchTimer = window.setTimeout(() => {
    meta.current_page = 1;
    load(false);
  }, 400);
}

function clearSearch() {
  filters.search = "";
  applyFilters();
}

function resetFilters() {
  filters.search = "";
  filters.status = "";
  filters.priority = "";
  filters.sort = "newest";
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
  if (value == null || Number.isNaN(Number(value))) return "—";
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
  const key = {
    queued: "status.queued",
    processing: "status.processing",
    completed: "status.completed",
    no_visual_evidence: "status.noVisualEvidence",
    model_unavailable: "status.modelUnavailable",
    failed: "status.failed",
  }[status];

  return key ? t(key) : t("status.unknown");
}

function scoreStateLabel(status) {
  const key = {
    no_visual_evidence: "score.noVisualEvidence",
    model_unavailable: "score.modelUnavailable",
    failed: "score.failed",
  }[status];

  return key ? t(key) : t("score.notAssessed");
}

function rowDescription(item) {
  if (item.status === "completed") {
    return item.analysis_summary || t("row.completed");
  }

  if (item.status === "no_visual_evidence") {
    return t("row.noVisualEvidence");
  }

  if (item.status === "queued") {
    return t("row.queued");
  }

  if (item.status === "processing") {
    return t("row.processing");
  }

  return item.error?.message || t("row.attention");
}

function priorityLabel(value) {
  const key = `priority.${value}`;
  const translated = t(key);
  return translated === key ? String(value || "") : translated;
}

function formatUiDate(value) {
  if (!value) return t("aiPage.dateUnavailable");

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return t("aiPage.dateUnavailable");
  }

  const datePart = new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date);

  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);

  return `${datePart}, ${timePart}`;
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

  if (searchTimer) {
    window.clearTimeout(searchTimer);
  }
});
</script>

<style scoped>
.page {
  width: 100%;
  min-width: 0;
  min-height: 100%;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.content {
  box-sizing: border-box;
  width: min(1320px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.action-btn {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.44rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.intro-card,
.workspace,
.summary-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.78rem;
  border-radius: 0.82rem;
}

.intro-icon {
  display: grid;
  width: 2.75rem;
  height: 2.75rem;
  place-items: center;
  border-radius: 0.72rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.intro-copy {
  min-width: 0;
}

.eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.055em;
  text-transform: uppercase;
}

.intro-card h1 {
  margin: 0.05rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.intro-card p {
  max-width: 830px;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.service-health {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  min-width: 155px;
  max-width: 250px;
  padding: 0.48rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
}

.health-icon {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  border-radius: 0.54rem;
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.service-health.ready .health-icon {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.service-health.warning .health-icon {
  background: rgba(202, 138, 4, 0.09);
  color: #ca8a04;
}

.service-health.offline .health-icon {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.service-health > div {
  min-width: 0;
}

.service-health span,
.service-health strong {
  display: block;
}

.service-health > div > span:first-child {
  color: var(--text-tertiary);
  font-size: 0.62rem;
  font-weight: 720;
}

.service-health strong {
  margin-top: 0.05rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
  line-height: 1.3;
  overflow-wrap: anywhere;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 0.5rem;
  margin-top: 0.65rem;
}

.summary-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.45rem;
  align-items: center;
  min-width: 0;
  padding: 0.55rem;
  border-radius: 0.64rem;
}

.summary-icon {
  display: grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.summary-icon.total { color: #7c3aed; background: rgba(124,58,237,.07); }
.summary-icon.completed { color: #16a34a; background: rgba(22,163,74,.07); }
.summary-icon.processing { color: #2563eb; background: rgba(37,99,235,.07); }
.summary-icon.no_visual_evidence { color: #64748b; background: rgba(100,116,139,.08); }
.summary-icon.failed { color: #dc2626; background: rgba(220,38,38,.07); }

.summary-card > div {
  min-width: 0;
}

.summary-card > div > span:first-child {
  display: block;
  overflow: hidden;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 720;
  line-height: 1.2;
  text-overflow: ellipsis;
}

.summary-card strong {
  display: block;
  margin-top: 0.05rem;
  font-size: var(--bfp-font-stat);
  line-height: 1;
}

.workspace {
  overflow: hidden;
  margin-top: 0.65rem;
  border-radius: 0.82rem;
}

.workspace-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  padding: 0.68rem 0.75rem;
  border-bottom: 1px solid var(--border-light);
}

.workspace-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
}

.workspace-icon {
  display: grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.58rem;
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.workspace-title h2 {
  margin: 0.04rem 0 0;
  font-size: var(--bfp-font-section);
}

.workspace-title p {
  margin: 0.06rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.result-count {
  display: inline-flex;
  min-width: 88px;
  min-height: 1.65rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.2rem 0.4rem;
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.filters {
  display: grid;
  grid-template-columns: minmax(230px, 1fr) repeat(3, minmax(145px, auto)) auto;
  gap: 0.42rem;
  align-items: stretch;
  padding: 0.58rem 0.7rem;
  border-bottom: 1px solid var(--border-light);
  background: rgba(148, 163, 184, 0.015);
}

.filter-control {
  display: flex;
  min-width: 0;
  min-height: 2.3rem;
  align-items: center;
  gap: 0.34rem;
  padding: 0 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.filter-control:focus-within {
  border-color: rgba(220, 38, 38, 0.4);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.06);
}

.filter-control svg {
  flex-shrink: 0;
}

.search-control input,
.select-control select {
  min-width: 0;
  width: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
}

.search-control input {
  height: 100%;
  padding: 0.4rem 0;
}

.select-control select {
  min-height: 2.2rem;
  cursor: pointer;
  color-scheme: light;
}

.select-control select option {
  background: #fff;
  color: #111827;
}

:global(html[data-theme="dark"]) .select-control select {
  color-scheme: dark;
}

:global(html[data-theme="dark"]) .select-control select option {
  background: #0b0b0b;
  color: #fff;
}

.clear-search {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  flex-shrink: 0;
  padding: 0;
  border: 0;
  border-radius: 0.4rem;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}

.clear-search:hover {
  background: var(--bg-tertiary);
  color: var(--text-primary);
}

.reset-filters {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  padding: 0.4rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.assessment-list {
  display: flex;
  flex-direction: column;
}

.assessment-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) 205px 122px;
  gap: 0.65rem;
  align-items: center;
  min-width: 0;
  padding: 0.68rem 0.75rem;
  border-bottom: 1px solid var(--border-light);
  transition: background-color 0.14s ease;
}

.assessment-row:last-child {
  border-bottom: 0;
}

.assessment-row:hover:not(.skeleton-row) {
  background: rgba(148, 163, 184, 0.025);
}

.state-icon {
  display: grid;
  width: 2.2rem;
  height: 2.2rem;
  place-items: center;
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: #64748b;
}

.state-icon.completed { color: #16a34a; background: rgba(22,163,74,.07); }
.state-icon.processing,
.state-icon.queued { color: #2563eb; background: rgba(37,99,235,.07); }
.state-icon.no_visual_evidence { color: #64748b; background: rgba(100,116,139,.08); }
.state-icon.model_unavailable,
.state-icon.failed { color: #dc2626; background: rgba(220,38,38,.07); }

.assessment-main {
  min-width: 0;
}

.reference-line {
  display: flex;
  align-items: center;
  gap: 0.28rem;
  flex-wrap: wrap;
}

.report-reference {
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.035em;
}

.status-pill,
.priority-pill {
  display: inline-flex;
  min-height: 1.35rem;
  align-items: center;
  gap: 0.15rem;
  padding: 0.13rem 0.3rem;
  border-radius: 999px;
  font-size: 0.59rem;
  font-weight: 800;
}

.status-pill.completed { color: #15803d; background: rgba(22,163,74,.08); }
.status-pill.processing,
.status-pill.queued { color: #2563eb; background: rgba(37,99,235,.08); }
.status-pill.no_visual_evidence { color: #64748b; background: rgba(100,116,139,.09); }
.status-pill.failed,
.status-pill.model_unavailable { color: #dc2626; background: rgba(220,38,38,.08); }

.priority-pill.critical { color: #dc2626; background: rgba(220,38,38,.08); }
.priority-pill.high { color: #ea580c; background: rgba(234,88,12,.08); }
.priority-pill.medium { color: #a16207; background: rgba(202,138,4,.08); }
.priority-pill.low { color: #2563eb; background: rgba(37,99,235,.07); }

.assessment-main h3 {
  margin: 0.18rem 0 0.14rem;
  overflow: hidden;
  font-size: var(--bfp-font-label);
  line-height: 1.28;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.assessment-main > p {
  display: -webkit-box;
  overflow: hidden;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.36;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.row-meta {
  display: flex;
  gap: 0.28rem 0.55rem;
  flex-wrap: wrap;
  margin-top: 0.34rem;
  color: var(--text-tertiary);
  font-size: 0.62rem;
}

.row-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.18rem;
}

.score-column {
  min-width: 0;
}

.score-label {
  display: flex;
  align-items: center;
  gap: 0.2rem;
  color: var(--text-tertiary);
  font-size: 0.61rem;
}

.score-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.35rem;
  margin-top: 0.08rem;
}

.score-head strong {
  font-size: 1.12rem;
}

.score-head span {
  color: #16a34a;
  font-size: 0.58rem;
  font-weight: 760;
}

.confidence-track {
  height: 5px;
  overflow: hidden;
  margin-top: 0.2rem;
  border-radius: 999px;
  background: var(--bg-tertiary);
}

.confidence-track i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: #dc2626;
}

.score-column > small {
  display: flex;
  gap: 0.2rem 0.42rem;
  flex-wrap: wrap;
  margin-top: 0.22rem;
  color: var(--text-tertiary);
  font-size: 0.58rem;
}

.score-column > small span {
  display: inline-flex;
  align-items: center;
  gap: 0.12rem;
}

.pending-copy {
  display: block !important;
}

.not-assessed {
  display: block;
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: 1rem;
}

.row-action {
  display: grid;
  gap: 0.3rem;
}

.review-button,
.source-link {
  display: inline-flex;
  min-height: 2.05rem;
  align-items: center;
  justify-content: center;
  gap: 0.24rem;
  padding: 0.35rem 0.42rem;
  border-radius: 0.5rem;
  font-size: var(--bfp-font-small);
  font-weight: 780;
  text-decoration: none;
}

.review-button {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
  font: inherit;
  cursor: pointer;
}

.source-link {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.review-button:hover {
  border-color: #b91c1c;
  background: #b91c1c;
}

.source-link:hover {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.24);
}

.empty-state {
  display: flex;
  min-height: 12rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  text-align: center;
}

.empty-icon {
  display: grid;
  width: 2.75rem;
  height: 2.75rem;
  place-items: center;
  border-radius: 0.72rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.empty-state h3 {
  margin: 0.38rem 0 0;
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 480px;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.empty-reset {
  display: inline-flex;
  min-height: 2.1rem;
  align-items: center;
  gap: 0.24rem;
  margin-top: 0.5rem;
  padding: 0.38rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.5rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.55rem;
  padding: 0.58rem 0.7rem;
  border-top: 1px solid var(--border-light);
}

.pagination button {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  justify-content: center;
  gap: 0.2rem;
  padding: 0.33rem 0.45rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.pagination button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.pagination > span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.4rem;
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
  width: 84px;
  height: 0.62rem;
  margin-top: 0.12rem;
}

.stat-value {
  width: 2rem;
  height: 1rem;
  margin-top: 0.12rem;
}

.count-line {
  width: 4rem;
  height: 0.58rem;
}

.state-icon-skeleton {
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 0.62rem;
}

.line {
  height: 0.52rem;
  margin-top: 0.2rem;
}

.ref-line { width: 38%; }
.title-line { width: 60%; height: 0.72rem; }
.description-line { width: 88%; }
.meta-line { width: 70%; }

.score-label-skeleton {
  width: 72%;
  height: 0.48rem;
}

.score-placeholder {
  width: 3.5rem;
  height: 1rem;
  margin-top: 0.18rem;
}

.score-placeholder.compact {
  height: 0.8rem;
}

.bar-placeholder {
  width: 100%;
  height: 5px;
  margin-top: 0.22rem;
  border-radius: 999px;
}

.action-placeholder {
  width: 100%;
  height: 2.05rem;
  border-radius: 0.5rem;
}

.secondary-placeholder {
  height: 1.9rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 0.75rem;
}

.compact-ui .intro-card,
.compact-ui .workspace-heading,
.compact-ui .assessment-row {
  padding-top: 0.52rem;
  padding-bottom: 0.52rem;
}

.compact-ui .summary-card,
.compact-ui .filters {
  padding-top: 0.42rem;
  padding-bottom: 0.42rem;
}

.compact-ui .summary-grid,
.compact-ui .filters,
.compact-ui .assessment-row {
  gap: 0.36rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: 0.001ms !important;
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

@media (max-width: 1100px) {
  .summary-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: minmax(220px, 1fr) repeat(2, minmax(140px, 0.55fr));
  }

  .sort-control {
    grid-column: 2;
  }

  .reset-filters {
    grid-column: 3;
  }

  .assessment-row {
    grid-template-columns: auto minmax(0, 1fr) 180px;
  }

  .row-action {
    grid-column: 2 / -1;
    display: flex;
    justify-content: flex-end;
  }

  .review-button,
  .source-link {
    min-width: 120px;
  }
}

@media (max-width: 760px) {
  .content {
    padding: 0.75rem;
  }

  .intro-card {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .service-health {
    grid-column: 1 / -1;
    width: 100%;
    max-width: none;
  }

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .search-control {
    grid-column: 1 / -1;
  }

  .sort-control,
  .reset-filters {
    grid-column: auto;
  }

  .assessment-row {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .score-column,
  .row-action {
    grid-column: 1 / -1;
    margin-left: 2.85rem;
  }

  .score-column {
    display: grid;
    grid-template-columns: minmax(115px, auto) minmax(0, 1fr);
    gap: 0.2rem 0.45rem;
    align-items: center;
  }

  .score-label {
    grid-column: 1;
  }

  .score-head,
  .score-column > .not-assessed,
  .score-column > .score-placeholder {
    grid-column: 1;
  }

  .confidence-track,
  .score-column > .bar-placeholder {
    grid-column: 2;
    grid-row: 1 / span 2;
  }

  .score-column > small {
    grid-column: 1 / -1;
    margin-top: 0;
  }

  .row-action {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .workspace-heading {
    align-items: flex-start;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.58rem;
  }

  .intro-card,
  .workspace {
    border-radius: 0.7rem;
  }

  .intro-card {
    padding: 0.58rem;
  }

  .intro-icon {
    width: 2.35rem;
    height: 2.35rem;
  }

  .intro-card h1 {
    font-size: var(--bfp-font-section);
  }

  .intro-card p {
    font-size: var(--bfp-font-small);
    line-height: 1.35;
  }

  .summary-grid {
    gap: 0.35rem;
  }

  .summary-card {
    min-height: 3.45rem;
    padding: 0.42rem;
  }

  .summary-icon {
    width: 1.9rem;
    height: 1.9rem;
  }

  .summary-card strong {
    font-size: 1.15rem;
  }

  .summary-card > div > span:first-child {
    font-size: 0.61rem;
    white-space: normal;
  }

  .workspace-heading {
    padding: 0.55rem;
  }

  .workspace-title p {
    display: none;
  }

  .result-count {
    min-width: auto;
    padding-inline: 0.34rem;
  }

  .filters {
    gap: 0.32rem;
    padding: 0.45rem;
  }

  .filter-control,
  .reset-filters {
    min-height: 2.15rem;
  }

  .assessment-row {
    gap: 0.42rem;
    padding: 0.55rem;
  }

  .state-icon {
    width: 2rem;
    height: 2rem;
  }

  .assessment-main h3 {
    margin-top: 0.14rem;
  }

  .assessment-main > p {
    -webkit-line-clamp: 1;
  }

  .row-meta {
    gap: 0.2rem 0.42rem;
    margin-top: 0.26rem;
  }

  .score-column,
  .row-action {
    margin-left: 2.42rem;
  }

  .row-action {
    gap: 0.28rem;
  }

  .review-button,
  .source-link {
    min-height: 1.95rem;
    padding: 0.28rem 0.34rem;
  }
}

@media (max-width: 360px) {
  .content {
    padding: 0.48rem;
  }

  .summary-card {
    grid-template-columns: auto minmax(0, 1fr);
    gap: 0.3rem;
    padding: 0.35rem;
  }

  .summary-icon {
    width: 1.75rem;
    height: 1.75rem;
  }

  .summary-card strong {
    font-size: 1rem;
  }

  .filters {
    grid-template-columns: 1fr 1fr;
  }

  .filter-control {
    padding-inline: 0.35rem;
  }

  .select-control svg {
    display: none;
  }

  .row-meta span:nth-child(3) {
    flex-basis: 100%;
  }

  .pagination {
    justify-content: space-between;
    gap: 0.25rem;
    padding-inline: 0.45rem;
  }

  .pagination button {
    padding-inline: 0.32rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .page *,
  .page *::before,
  .page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
