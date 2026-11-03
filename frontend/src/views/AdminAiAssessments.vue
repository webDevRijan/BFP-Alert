<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="ai-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('page.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="refresh-btn"
            type="button"
            :disabled="pageBusy"
            @click="manualRefresh"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>{{ refreshing ? t("common.refreshing") : t("common.refresh") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section v-if="listError && !initialLoading" class="load-error" role="status">
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>
          <div>
            <strong>{{ t("error.loadTitle") }}</strong>
            <p>{{ listError }}</p>
          </div>
          <button
            class="secondary-btn"
            type="button"
            :disabled="pageBusy"
            @click="manualRefresh"
          >
            <RefreshCw :size="15" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="hero-card">
          <div class="hero-copy">
            <span class="eyebrow">{{ t("hero.eyebrow") }}</span>
            <h1>{{ t("hero.title") }}</h1>
            <p>{{ t("hero.description") }}</p>

            <div class="hero-chips">
              <span class="hero-chip advisory">
                <ShieldCheck :size="14" />
                {{ t("hero.advisory") }}
              </span>
              <span class="hero-chip">
                <Clock3 :size="14" />
                {{ lastUpdatedLabel }}
              </span>
            </div>
          </div>

          <aside class="health-card" :class="healthClass">
            <div class="health-head">
              <span class="health-icon">
                <ServerCog :size="20" />
              </span>
              <div>
                <span class="eyebrow">{{ t("health.eyebrow") }}</span>
                <strong v-if="!healthLoading">{{ healthLabel }}</strong>
                <span v-else class="skeleton health-title-skeleton"></span>
              </div>
              <span class="health-dot" aria-hidden="true"></span>
            </div>

            <p v-if="healthLoading" class="health-copy">
              <span class="skeleton health-line"></span>
              <span class="skeleton health-line short"></span>
            </p>
            <p v-else class="health-copy">{{ healthMessage }}</p>

            <div class="health-meta">
              <span>
                <Cpu :size="13" />
                {{ configuredModelLabel }}
              </span>
              <span>
                <Clock3 :size="13" />
                {{ healthCheckedLabel }}
              </span>
            </div>
          </aside>
        </section>

        <section class="summary-grid" :aria-label="t('summary.aria')">
          <article
            v-for="card in summaryCards"
            :key="card.key"
            class="summary-card"
          >
            <span class="summary-icon" :class="card.key">
              <component :is="card.icon" :size="19" />
            </span>
            <div class="summary-copy">
              <span>{{ card.label }}</span>
              <span v-if="initialLoading" class="skeleton stat-value"></span>
              <strong v-else>{{ card.value }}</strong>
              <small>{{ card.help }}</small>
            </div>
          </article>
        </section>

        <section class="workspace">
          <header class="workspace-header">
            <div>
              <span class="section-eyebrow">{{ t("queue.eyebrow") }}</span>
              <h2>{{ t("queue.title") }}</h2>
              <p>{{ t("queue.description") }}</p>
            </div>

            <div class="workspace-meta">
              <span class="result-chip">
                <template v-if="initialLoading">
                  <span class="skeleton count-skeleton"></span>
                </template>
                <template v-else>{{ rangeLabel }}</template>
              </span>
              <span v-if="backgroundRefreshing" class="refresh-chip">
                <RefreshCw :size="13" class="spinning" />
                {{ t("queue.syncing") }}
              </span>
            </div>
          </header>

          <div class="filters-card">
            <label class="search-field">
              <Search :size="17" />
              <input
                v-model="draftFilters.search"
                type="search"
                :placeholder="t('filter.searchPlaceholder')"
                @keyup.enter="applyFilters"
              />
            </label>

            <div class="filter-selects">
              <label>
                <span>{{ t("filter.status") }}</span>
                <select v-model="draftFilters.status">
                  <option value="">{{ t("filter.allStatuses") }}</option>
                  <option value="completed">{{ t("status.completed") }}</option>
                  <option value="processing">{{ t("status.processing") }}</option>
                  <option value="queued">{{ t("status.queued") }}</option>
                  <option value="no_visual_evidence">{{ t("status.no_visual_evidence") }}</option>
                  <option value="model_unavailable">{{ t("status.model_unavailable") }}</option>
                  <option value="failed">{{ t("status.failed") }}</option>
                </select>
              </label>

              <label>
                <span>{{ t("filter.priority") }}</span>
                <select v-model="draftFilters.priority">
                  <option value="">{{ t("filter.allPriorities") }}</option>
                  <option value="critical">{{ t("priority.critical") }}</option>
                  <option value="high">{{ t("priority.high") }}</option>
                  <option value="medium">{{ t("priority.medium") }}</option>
                  <option value="low">{{ t("priority.low") }}</option>
                </select>
              </label>

              <label>
                <span>{{ t("filter.sort") }}</span>
                <select v-model="draftFilters.sort">
                  <option value="newest">{{ t("sort.newest") }}</option>
                  <option value="confidence_high">{{ t("sort.confidenceHigh") }}</option>
                  <option value="confidence_low">{{ t("sort.confidenceLow") }}</option>
                </select>
              </label>

              <label>
                <span>{{ t("filter.perPage") }}</span>
                <select v-model.number="draftFilters.per_page">
                  <option :value="10">10</option>
                  <option :value="20">20</option>
                  <option :value="50">50</option>
                  <option :value="100">100</option>
                </select>
              </label>
            </div>

            <div class="filter-actions">
              <span v-if="filtersChanged" class="pending-filter">
                <SlidersHorizontal :size="13" />
                {{ t("filter.changed") }}
              </span>
              <span v-else class="filter-state">
                <CheckCircle2 :size="13" />
                {{ t("filter.applied") }}
              </span>

              <button
                class="secondary-btn compact-btn"
                type="button"
                :disabled="pageBusy || !hasActiveFilters"
                @click="resetFilters"
              >
                <RotateCcw :size="14" />
                {{ t("common.reset") }}
              </button>

              <button
                class="apply-btn"
                type="button"
                :disabled="pageBusy || !filtersChanged"
                @click="applyFilters"
              >
                <Filter :size="14" />
                {{ t("common.apply") }}
              </button>
            </div>
          </div>

          <div class="confidence-note">
            <BrainCircuit :size="16" />
            <p>
              <strong>{{ t("queue.confidenceTitle") }}</strong>
              {{ t("queue.confidenceNote") }}
            </p>
          </div>

          <div class="assessment-list">
            <template v-if="initialLoading">
              <article v-for="n in 5" :key="n" class="assessment-card skeleton-card">
                <span class="skeleton state-skeleton"></span>
                <div class="skeleton-main">
                  <span class="skeleton line ref-line"></span>
                  <span class="skeleton line title-line"></span>
                  <span class="skeleton line description-line"></span>
                  <span class="skeleton line meta-line"></span>
                </div>
                <div class="skeleton-score">
                  <span class="skeleton line short"></span>
                  <span class="skeleton score-number"></span>
                  <span class="skeleton confidence-bar-skeleton"></span>
                </div>
                <span class="skeleton action-skeleton"></span>
              </article>
            </template>

            <template v-else-if="assessments.length">
              <article
                v-for="assessment in assessments"
                :key="assessment.id"
                class="assessment-card"
                :class="assessment.status"
              >
                <span class="state-icon" :class="assessment.status">
                  <component
                    :is="statusIcon(assessment.status)"
                    :size="20"
                    :class="{ spinning: assessment.status === 'processing' }"
                  />
                </span>

                <div class="assessment-main">
                  <div class="assessment-topline">
                    <span class="reference">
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

                  <h3>{{ assessment.report?.title || t("queue.defaultReportTitle") }}</h3>
                  <p class="assessment-description">{{ rowDescription(assessment) }}</p>

                  <div class="assessment-meta">
                    <span>
                      <MapPin :size="13" />
                      {{ locationLabel(assessment) }}
                    </span>
                    <span>
                      <Images :size="13" />
                      {{ mediaLabel(assessment) }}
                    </span>
                    <span>
                      <Clock3 :size="13" />
                      {{ formatUiDate(assessment.updated_at) }}
                    </span>
                  </div>
                </div>

                <div class="confidence-panel" :class="{ inactive: assessment.status !== 'completed' }">
                  <span class="confidence-label">
                    <Gauge :size="13" />
                    {{ t("queue.visualConfidence") }}
                  </span>

                  <template v-if="assessment.status === 'completed'">
                    <div class="confidence-value-row">
                      <strong>{{ percent(assessment.overall_confidence) }}</strong>
                      <span>{{ confidenceBand(assessment.overall_confidence) }}</span>
                    </div>
                    <div class="confidence-track" aria-hidden="true">
                      <i :style="{ width: percent(assessment.overall_confidence) }"></i>
                    </div>
                    <div class="confidence-breakdown">
                      <span>
                        <Flame :size="12" />
                        {{ t("queue.fire") }} {{ percent(assessment.fire_confidence) }}
                      </span>
                      <span>
                        <Cloud :size="12" />
                        {{ t("queue.smoke") }} {{ percent(assessment.smoke_confidence) }}
                      </span>
                    </div>
                  </template>

                  <template v-else-if="assessment.status === 'processing' || assessment.status === 'queued'">
                    <div class="pending-score">
                      <LoaderCircle :size="18" :class="{ spinning: assessment.status === 'processing' }" />
                      <strong>{{ t(`status.${assessment.status}`) }}</strong>
                    </div>
                    <small>{{ t("queue.waitingResult") }}</small>
                  </template>

                  <template v-else>
                    <div class="pending-score">
                      <CircleAlert :size="18" />
                      <strong>{{ t("common.notAvailable") }}</strong>
                    </div>
                    <small>{{ scoreStateLabel(assessment.status) }}</small>
                  </template>
                </div>

                <div class="assessment-actions">
                  <button
                    class="review-btn"
                    type="button"
                    @click="openAssessment(assessment.id)"
                  >
                    <BrainCircuit :size="15" />
                    {{ t("queue.review") }}
                  </button>

                  <RouterLink
                    :to="`/admin/reports/${assessment.report_id}`"
                    class="source-btn"
                  >
                    <ExternalLink :size="14" />
                    {{ t("queue.sourceReport") }}
                  </RouterLink>
                </div>
              </article>
            </template>

            <section v-else class="empty-state">
              <span class="empty-icon">
                <FilterX v-if="hasActiveFilters" :size="30" />
                <BrainCircuit v-else :size="30" />
              </span>
              <h3>
                {{ hasActiveFilters ? t("empty.filteredTitle") : t("empty.title") }}
              </h3>
              <p>
                {{ hasActiveFilters ? t("empty.filteredHelp") : t("empty.help") }}
              </p>
              <button
                v-if="hasActiveFilters"
                type="button"
                class="secondary-btn"
                @click="resetFilters"
              >
                <RotateCcw :size="15" />
                {{ t("empty.clearFilters") }}
              </button>
            </section>
          </div>

          <footer v-if="!initialLoading && meta.total > 0" class="pagination">
            <span class="pagination-copy">{{ rangeLabel }}</span>

            <div class="pagination-controls">
              <button
                type="button"
                :disabled="meta.current_page <= 1 || pageBusy"
                :aria-label="t('pagination.previous')"
                @click="changePage(meta.current_page - 1)"
              >
                <ChevronLeft :size="16" />
                <span>{{ t("pagination.previous") }}</span>
              </button>

              <span class="page-indicator">
                {{ t("pagination.page", { current: meta.current_page, last: meta.last_page }) }}
              </span>

              <button
                type="button"
                :disabled="meta.current_page >= meta.last_page || pageBusy"
                :aria-label="t('pagination.next')"
                @click="changePage(meta.current_page + 1)"
              >
                <span>{{ t("pagination.next") }}</span>
                <ChevronRight :size="16" />
              </button>
            </div>
          </footer>
        </section>
      </main>

      <AiAssessmentDetailModal
        :open="detailOpen"
        :assessment-id="selectedAssessmentId"
        @update:open="setDetailOpen"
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
  Activity,
  BrainCircuit,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  Cloud,
  Cpu,
  ExternalLink,
  Filter,
  FilterX,
  Flame,
  Gauge,
  ImageOff,
  Images,
  LoaderCircle,
  MapPin,
  RefreshCw,
  RotateCcw,
  Search,
  ServerCog,
  ShieldCheck,
  Siren,
  SlidersHorizontal,
  TriangleAlert,
} from "lucide-vue-next";
import { RouterLink, useRoute, useRouter } from "vue-router";
import AdminLayout from "../layouts/AdminLayout.vue";
import AiAssessmentDetailModal from "../components/AiAssessmentDetailModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { fetchAiAssessments, fetchAiHealth } from "../services/aiAssessments";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "page.title": "AI Assessments",
    "common.refresh": "Refresh",
    "common.refreshing": "Refreshing…",
    "common.retry": "Retry",
    "common.reset": "Reset",
    "common.apply": "Apply",
    "common.report": "Report",
    "common.notAvailable": "N/A",
    "error.loadTitle": "Unable to load AI assessments",
    "error.loadFallback": "The AI assessment queue could not be loaded.",
    "hero.eyebrow": "AI-assisted incident review",
    "hero.title": "Visual evidence decision support",
    "hero.description": "BFP-Alert analyzes compatible report images for possible fire and smoke indicators. Results support BFP review and never replace verification, severity, priority, or dispatch decisions.",
    "hero.advisory": "AI supports. BFP decides.",
    "hero.updatedNever": "Not updated yet",
    "hero.updated": "Updated {time}",
    "health.eyebrow": "AI analysis service",
    "health.ready": "Ready",
    "health.configuration": "Configuration required",
    "health.offline": "Offline / unreachable",
    "health.readyHelp": "The configured model is available for compatible image evidence.",
    "health.configurationHelp": "The AI service is reachable but the configured model is not ready.",
    "health.offlineHelp": "The queue remains reviewable even while the local AI service is unavailable.",
    "health.model": "Model: {model}",
    "health.modelUnknown": "Model not reported",
    "health.checkedNever": "Not checked yet",
    "health.checked": "Checked {time}",
    "summary.aria": "AI assessment summary",
    "summary.total": "Current assessments",
    "summary.totalHelp": "Latest AI state per submitted report",
    "summary.completed": "Completed",
    "summary.completedHelp": "Visual analysis finished",
    "summary.processing": "Queued / processing",
    "summary.processingHelp": "Waiting or currently analyzing",
    "summary.noImage": "No image evidence",
    "summary.noImageHelp": "No compatible image available",
    "summary.attention": "Needs attention",
    "summary.attentionHelp": "Failed or model unavailable",
    "queue.eyebrow": "Operational AI queue",
    "queue.title": "Assessment queue",
    "queue.description": "Review completed results, processing states, and reports that could not be visually analyzed.",
    "queue.syncing": "Syncing",
    "queue.confidenceTitle": "AI visual confidence is decision-support evidence.",
    "queue.confidenceNote": "It reflects model detection strength in compatible images; it is not BFP verification and not a calibrated probability that a real fire incident exists.",
    "queue.defaultReportTitle": "Fire incident report",
    "queue.visualConfidence": "AI visual confidence",
    "queue.fire": "Fire",
    "queue.smoke": "Smoke",
    "queue.waitingResult": "Waiting for analysis result",
    "queue.review": "Review",
    "queue.sourceReport": "Source report",
    "queue.descriptionCompleted": "Visual fire/smoke analysis completed.",
    "queue.descriptionNoImage": "No compatible JPEG, PNG, or WebP image was submitted. Normal BFP verification remains available.",
    "queue.descriptionQueued": "Waiting for the AI service to analyze submitted image evidence.",
    "queue.descriptionProcessing": "The AI service is analyzing submitted image evidence.",
    "queue.descriptionAttention": "The assessment needs attention. BFP verification is not blocked.",
    "queue.locationUnknown": "Location not labeled",
    "queue.image": "{count} image",
    "queue.images": "{count} images",
    "queue.scoreNoImage": "No compatible image",
    "queue.scoreModelUnavailable": "Model not ready",
    "queue.scoreFailed": "Analysis failed",
    "filter.searchPlaceholder": "Reference, title, barangay, address…",
    "filter.status": "AI status",
    "filter.allStatuses": "All statuses",
    "filter.priority": "Priority",
    "filter.allPriorities": "All priorities",
    "filter.sort": "Sort",
    "filter.perPage": "Rows",
    "filter.changed": "Filters changed — apply to update the queue",
    "filter.applied": "Filters are applied",
    "sort.newest": "Newest activity",
    "sort.confidenceHigh": "Highest confidence",
    "sort.confidenceLow": "Lowest confidence",
    "status.queued": "Queued",
    "status.processing": "Processing",
    "status.completed": "Completed",
    "status.no_visual_evidence": "No image",
    "status.model_unavailable": "Model unavailable",
    "status.failed": "Failed",
    "priority.low": "Low",
    "priority.medium": "Medium",
    "priority.high": "High",
    "priority.critical": "Critical",
    "confidence.low": "Low",
    "confidence.moderate": "Moderate",
    "confidence.high": "High",
    "confidence.unavailable": "N/A",
    "empty.title": "No AI assessments yet",
    "empty.help": "Submitted reports will appear here after BFP-Alert creates an AI assessment state.",
    "empty.filteredTitle": "No assessments match these filters",
    "empty.filteredHelp": "Try changing the applied status, priority, search, or sorting options.",
    "empty.clearFilters": "Clear filters",
    "pagination.previous": "Previous",
    "pagination.next": "Next",
    "pagination.page": "Page {current} of {last}",
    "pagination.range": "{from}–{to} of {total}",
    "date.unavailable": "—",
  },
  fil: {
    "page.title": "AI Assessments",
    "common.refresh": "I-refresh",
    "common.refreshing": "Nagre-refresh…",
    "common.retry": "Subukan muli",
    "common.reset": "I-reset",
    "common.apply": "Ilapat",
    "common.report": "Ulat",
    "common.notAvailable": "N/A",
    "error.loadTitle": "Hindi ma-load ang AI assessments",
    "error.loadFallback": "Hindi ma-load ang AI assessment queue.",
    "hero.eyebrow": "AI-assisted incident review",
    "hero.title": "Visual evidence decision support",
    "hero.description": "Sinusuri ng BFP-Alert ang compatible report images para sa posibleng fire at smoke indicators. Suporta lamang ito sa BFP review at hindi nito pinapalitan ang verification, severity, priority, o dispatch decisions.",
    "hero.advisory": "AI ang sumusuporta. BFP ang nagdedesisyon.",
    "hero.updatedNever": "Hindi pa naa-update",
    "hero.updated": "Na-update {time}",
    "health.eyebrow": "AI analysis service",
    "health.ready": "Handa",
    "health.configuration": "Kailangang i-configure",
    "health.offline": "Offline / hindi maabot",
    "health.readyHelp": "Available ang configured model para sa compatible image evidence.",
    "health.configurationHelp": "Naaabot ang AI service ngunit hindi pa handa ang configured model.",
    "health.offlineHelp": "Maaari pa ring suriin ang queue kahit hindi available ang local AI service.",
    "health.model": "Model: {model}",
    "health.modelUnknown": "Walang naiulat na model",
    "health.checkedNever": "Hindi pa nasusuri",
    "health.checked": "Sinuri {time}",
    "summary.aria": "Buod ng AI assessments",
    "summary.total": "Kasalukuyang assessments",
    "summary.totalHelp": "Pinakabagong AI state bawat submitted report",
    "summary.completed": "Tapos",
    "summary.completedHelp": "Tapos na ang visual analysis",
    "summary.processing": "Nakapila / processing",
    "summary.processingHelp": "Naghihintay o kasalukuyang sinusuri",
    "summary.noImage": "Walang image evidence",
    "summary.noImageHelp": "Walang compatible image na magagamit",
    "summary.attention": "Kailangang tingnan",
    "summary.attentionHelp": "Failed o model unavailable",
    "queue.eyebrow": "Operational AI queue",
    "queue.title": "Assessment queue",
    "queue.description": "Suriin ang completed results, processing states, at mga report na hindi nagawang i-visual analysis.",
    "queue.syncing": "Nagsi-sync",
    "queue.confidenceTitle": "Decision-support evidence ang AI visual confidence.",
    "queue.confidenceNote": "Ipinapakita nito ang lakas ng model detection sa compatible images; hindi ito BFP verification at hindi calibrated probability na may totoong fire incident.",
    "queue.defaultReportTitle": "Fire incident report",
    "queue.visualConfidence": "AI visual confidence",
    "queue.fire": "Fire",
    "queue.smoke": "Smoke",
    "queue.waitingResult": "Naghihintay ng analysis result",
    "queue.review": "Suriin",
    "queue.sourceReport": "Source report",
    "queue.descriptionCompleted": "Tapos na ang visual fire/smoke analysis.",
    "queue.descriptionNoImage": "Walang compatible JPEG, PNG, o WebP image na naisumite. Available pa rin ang normal BFP verification.",
    "queue.descriptionQueued": "Naghihintay sa AI service para suriin ang submitted image evidence.",
    "queue.descriptionProcessing": "Kasalukuyang sinusuri ng AI service ang submitted image evidence.",
    "queue.descriptionAttention": "Kailangang suriin ang assessment. Hindi naka-block ang BFP verification.",
    "queue.locationUnknown": "Walang location label",
    "queue.image": "{count} image",
    "queue.images": "{count} images",
    "queue.scoreNoImage": "Walang compatible image",
    "queue.scoreModelUnavailable": "Hindi handa ang model",
    "queue.scoreFailed": "Nabigo ang analysis",
    "filter.searchPlaceholder": "Reference, title, barangay, address…",
    "filter.status": "AI status",
    "filter.allStatuses": "Lahat ng status",
    "filter.priority": "Priority",
    "filter.allPriorities": "Lahat ng priority",
    "filter.sort": "Ayos",
    "filter.perPage": "Rows",
    "filter.changed": "May binagong filters — ilapat para i-update ang queue",
    "filter.applied": "Nakalapat ang filters",
    "sort.newest": "Pinakabagong activity",
    "sort.confidenceHigh": "Pinakamataas na confidence",
    "sort.confidenceLow": "Pinakamababang confidence",
    "status.queued": "Nakapila",
    "status.processing": "Processing",
    "status.completed": "Tapos",
    "status.no_visual_evidence": "Walang image",
    "status.model_unavailable": "Model unavailable",
    "status.failed": "Failed",
    "priority.low": "Mababa",
    "priority.medium": "Katamtaman",
    "priority.high": "Mataas",
    "priority.critical": "Critical",
    "confidence.low": "Mababa",
    "confidence.moderate": "Katamtaman",
    "confidence.high": "Mataas",
    "confidence.unavailable": "N/A",
    "empty.title": "Wala pang AI assessments",
    "empty.help": "Lalabas dito ang submitted reports kapag nakagawa na ang BFP-Alert ng AI assessment state.",
    "empty.filteredTitle": "Walang assessment na tumutugma sa filters",
    "empty.filteredHelp": "Subukang baguhin ang applied status, priority, search, o sorting options.",
    "empty.clearFilters": "Alisin ang filters",
    "pagination.previous": "Nakaraan",
    "pagination.next": "Susunod",
    "pagination.page": "Pahina {current} ng {last}",
    "pagination.range": "{from}–{to} sa {total}",
    "date.unavailable": "—",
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
const refreshing = ref(false);
const backgroundRefreshing = ref(false);
const healthLoading = ref(true);
const health = ref(null);
const configuredModel = ref(null);
const healthCheckedAt = ref(null);
const lastUpdatedAt = ref(null);
const listError = ref("");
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
  from: null,
  to: null,
});

const defaultFilters = () => ({
  search: "",
  status: "",
  priority: "",
  sort: "newest",
  per_page: 20,
});

const draftFilters = reactive(defaultFilters());
const appliedFilters = reactive(defaultFilters());

const ACTIVE_QUEUE_REFRESH_MS = 15000;
const IDLE_QUEUE_REFRESH_MS = 60000;
const HEALTH_REFRESH_MS = 60000;

let queueRefreshTimer = null;
let healthRefreshTimer = null;
let listRequestId = 0;
let healthRequestId = 0;
let healthRequestInFlight = false;

const pageBusy = computed(
  () => initialLoading.value || refreshing.value || backgroundRefreshing.value,
);

const filtersChanged = computed(
  () => JSON.stringify(draftFilters) !== JSON.stringify(appliedFilters),
);

const hasActiveFilters = computed(
  () =>
    Boolean(appliedFilters.search) ||
    Boolean(appliedFilters.status) ||
    Boolean(appliedFilters.priority) ||
    appliedFilters.sort !== "newest" ||
    Number(appliedFilters.per_page) !== 20,
);

const summaryCards = computed(() => [
  {
    key: "total",
    label: t("summary.total"),
    value: counts.total || 0,
    help: t("summary.totalHelp"),
    icon: BrainCircuit,
  },
  {
    key: "completed",
    label: t("summary.completed"),
    value: counts.completed || 0,
    help: t("summary.completedHelp"),
    icon: CheckCircle2,
  },
  {
    key: "processing",
    label: t("summary.processing"),
    value: (counts.queued || 0) + (counts.processing || 0),
    help: t("summary.processingHelp"),
    icon: Activity,
  },
  {
    key: "no-image",
    label: t("summary.noImage"),
    value: counts.no_visual_evidence || 0,
    help: t("summary.noImageHelp"),
    icon: ImageOff,
  },
  {
    key: "attention",
    label: t("summary.attention"),
    value: (counts.failed || 0) + (counts.model_unavailable || 0),
    help: t("summary.attentionHelp"),
    icon: TriangleAlert,
  },
]);

const healthClass = computed(() => {
  if (healthLoading.value) return "loading";
  if (health.value?.available && health.value?.ready) return "ready";
  if (health.value?.available) return "warning";
  return "offline";
});

const healthLabel = computed(() => {
  if (health.value?.available && health.value?.ready) return t("health.ready");
  if (health.value?.available) return t("health.configuration");
  return t("health.offline");
});

const healthMessage = computed(() => {
  if (health.value?.available && health.value?.ready) return t("health.readyHelp");
  if (health.value?.available) return health.value?.message || t("health.configurationHelp");
  return health.value?.message || t("health.offlineHelp");
});

const configuredModelLabel = computed(() => {
  const raw = configuredModel.value;
  const model =
    typeof raw === "string"
      ? raw
      : raw?.name || raw?.model || raw?.path || null;

  return model
    ? t("health.model", { model })
    : t("health.modelUnknown");
});

const healthCheckedLabel = computed(() =>
  healthCheckedAt.value
    ? t("health.checked", { time: formatTime(healthCheckedAt.value) })
    : t("health.checkedNever"),
);

const lastUpdatedLabel = computed(() =>
  lastUpdatedAt.value
    ? t("hero.updated", { time: formatTime(lastUpdatedAt.value) })
    : t("hero.updatedNever"),
);

const rangeLabel = computed(() => {
  if (!meta.total) return t("pagination.range", { from: 0, to: 0, total: 0 });
  const from = meta.from ?? (meta.current_page - 1) * meta.per_page + 1;
  const to = meta.to ?? Math.min(meta.current_page * meta.per_page, meta.total);
  return t("pagination.range", { from, to, total: meta.total });
});

async function loadAssessments({ initial = false, background = false } = {}) {
  if (background && pageBusy.value) return;

  const requestId = ++listRequestId;
  if (initial) initialLoading.value = true;
  else if (background) backgroundRefreshing.value = true;
  else refreshing.value = true;

  try {
    const payload = await fetchAiAssessments({
      search: appliedFilters.search || undefined,
      status: appliedFilters.status || undefined,
      priority: appliedFilters.priority || undefined,
      sort: appliedFilters.sort || undefined,
      page: meta.current_page,
      per_page: appliedFilters.per_page,
    });

    if (requestId !== listRequestId) return;

    assessments.value = Array.isArray(payload.assessments) ? payload.assessments : [];
    Object.assign(counts, {
      total: 0,
      queued: 0,
      processing: 0,
      completed: 0,
      no_visual_evidence: 0,
      model_unavailable: 0,
      failed: 0,
      ...(payload.counts || {}),
    });
    Object.assign(meta, {
      current_page: 1,
      last_page: 1,
      per_page: Number(appliedFilters.per_page) || 20,
      total: 0,
      from: null,
      to: null,
      ...(payload.meta || {}),
    });
    lastUpdatedAt.value = payload.generated_at || new Date().toISOString();
    listError.value = "";
  } catch (error) {
    if (requestId !== listRequestId) return;
    listError.value = firstApiError(error, t("error.loadFallback"));
  } finally {
    if (requestId === listRequestId) {
      initialLoading.value = false;
      refreshing.value = false;
      backgroundRefreshing.value = false;
    }
  }
}

async function loadHealth({ background = false } = {}) {
  if (healthRequestInFlight) return;

  healthRequestInFlight = true;
  const requestId = ++healthRequestId;
  if (!background) healthLoading.value = true;

  try {
    const payload = await fetchAiHealth();
    if (requestId !== healthRequestId) return;
    health.value = payload.service || null;
    configuredModel.value = payload.configured_model || null;
    healthCheckedAt.value =
      payload.service?.checked_at || new Date().toISOString();
  } catch (error) {
    if (requestId !== healthRequestId) return;
    health.value = {
      available: false,
      ready: false,
      message: firstApiError(error, t("health.offlineHelp")),
    };
    healthCheckedAt.value = new Date().toISOString();
  } finally {
    healthRequestInFlight = false;
    if (requestId === healthRequestId) healthLoading.value = false;
  }
}

async function manualRefresh() {
  if (pageBusy.value) return;

  clearRefreshTimers();

  await Promise.allSettled([
    loadAssessments(),
    loadHealth(),
  ]);

  scheduleQueueRefresh();
  scheduleHealthRefresh();
}

function applyFilters() {
  if (pageBusy.value) return;
  Object.assign(appliedFilters, {
    ...draftFilters,
    search: String(draftFilters.search || "").trim(),
    per_page: Number(draftFilters.per_page) || 20,
  });
  Object.assign(draftFilters, appliedFilters);
  meta.current_page = 1;
  loadAssessments();
}

function resetFilters() {
  const clean = defaultFilters();
  Object.assign(draftFilters, clean);
  Object.assign(appliedFilters, clean);
  meta.current_page = 1;
  loadAssessments();
}

function changePage(page) {
  const next = Math.max(1, Math.min(Number(page) || 1, meta.last_page || 1));
  if (next === meta.current_page || pageBusy.value) return;
  meta.current_page = next;
  loadAssessments();
  window.scrollTo({ top: 0, behavior: reducedMotion.value ? "auto" : "smooth" });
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
  const normalized = Math.max(0, Math.min(1, Number(value)));
  return `${Math.round(normalized * 100)}%`;
}

function confidenceBand(value) {
  if (value == null || Number.isNaN(Number(value))) return t("confidence.unavailable");
  const normalized = Number(value);
  if (normalized >= 0.7) return t("confidence.high");
  if (normalized >= 0.4) return t("confidence.moderate");
  return t("confidence.low");
}

function statusIcon(status) {
  if (status === "completed") return CheckCircle2;
  if (status === "queued" || status === "processing") return LoaderCircle;
  if (status === "no_visual_evidence") return ImageOff;
  if (status === "model_unavailable") return Cpu;
  return CircleAlert;
}

function statusLabel(status) {
  const key = `status.${status}`;
  return t(key) || status;
}

function priorityLabel(priority) {
  return t(`priority.${priority}`) || priority;
}

function scoreStateLabel(status) {
  if (status === "no_visual_evidence") return t("queue.scoreNoImage");
  if (status === "model_unavailable") return t("queue.scoreModelUnavailable");
  if (status === "failed") return t("queue.scoreFailed");
  return t("common.notAvailable");
}

function rowDescription(item) {
  if (item.status === "completed") {
    return item.analysis_summary || t("queue.descriptionCompleted");
  }
  if (item.status === "no_visual_evidence") return t("queue.descriptionNoImage");
  if (item.status === "queued") return t("queue.descriptionQueued");
  if (item.status === "processing") return t("queue.descriptionProcessing");
  return item.error?.message || t("queue.descriptionAttention");
}

function locationLabel(item) {
  return (
    item.report?.location?.barangay ||
    item.report?.location?.address ||
    t("queue.locationUnknown")
  );
}

function mediaLabel(item) {
  const count = Number(item.report?.media_count ?? item.evidence_count ?? 0);
  return t(count === 1 ? "queue.image" : "queue.images", { count });
}

function formatUiDate(value) {
  if (!value) return t("date.unavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("date.unavailable");
  const datePart = new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);
  return `${datePart}, ${timePart}`;
}

function formatTime(value) {
  if (!value) return t("date.unavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("date.unavailable");
  return new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);
}

function queueRefreshDelay() {
  const pending = Number(counts.queued || 0) + Number(counts.processing || 0);
  return pending > 0 ? ACTIVE_QUEUE_REFRESH_MS : IDLE_QUEUE_REFRESH_MS;
}

function clearRefreshTimers() {
  if (queueRefreshTimer) {
    window.clearTimeout(queueRefreshTimer);
    queueRefreshTimer = null;
  }

  if (healthRefreshTimer) {
    window.clearTimeout(healthRefreshTimer);
    healthRefreshTimer = null;
  }
}

function scheduleQueueRefresh() {
  if (queueRefreshTimer) window.clearTimeout(queueRefreshTimer);

  queueRefreshTimer = window.setTimeout(async () => {
    queueRefreshTimer = null;

    if (
      document.visibilityState === "visible" &&
      !detailOpen.value &&
      !pageBusy.value
    ) {
      await loadAssessments({ background: true });
    }

    scheduleQueueRefresh();
  }, queueRefreshDelay());
}

function scheduleHealthRefresh() {
  if (healthRefreshTimer) window.clearTimeout(healthRefreshTimer);

  healthRefreshTimer = window.setTimeout(async () => {
    healthRefreshTimer = null;

    if (
      document.visibilityState === "visible" &&
      !detailOpen.value &&
      !healthLoading.value
    ) {
      await loadHealth({ background: true });
    }

    scheduleHealthRefresh();
  }, HEALTH_REFRESH_MS);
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
  await Promise.allSettled([
    loadAssessments({ initial: true }),
    loadHealth(),
  ]);

  scheduleQueueRefresh();
  scheduleHealthRefresh();
});

onBeforeUnmount(() => {
  clearRefreshTimers();
});
</script>

<style scoped>
.ai-page {
  min-width: 0;
  min-height: 100%;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.page-content {
  width: min(100%, 1500px);
  margin: 0 auto;
  padding: 0.95rem 1rem 2rem;
}

.refresh-btn,
.secondary-btn,
.apply-btn,
.review-btn,
.source-btn,
.pagination-controls button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  min-height: 2.35rem;
  padding: 0.5rem 0.68rem;
  border-radius: 0.62rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  text-decoration: none;
  cursor: pointer;
  transition:
    border-color 0.16s ease,
    background 0.16s ease,
    color 0.16s ease,
    transform 0.16s ease;
}

.refresh-btn,
.secondary-btn,
.source-btn,
.pagination-controls button {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.refresh-btn:hover:not(:disabled),
.secondary-btn:hover:not(:disabled),
.source-btn:hover,
.pagination-controls button:hover:not(:disabled) {
  border-color: rgba(220, 38, 38, 0.3);
  background: var(--bg-primary);
}

.apply-btn,
.review-btn {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.apply-btn:hover:not(:disabled),
.review-btn:hover {
  background: #b91c1c;
  border-color: #b91c1c;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-bottom: 0.8rem;
  padding: 0.72rem 0.8rem;
  border: 1px solid rgba(220, 38, 38, 0.22);
  border-radius: 0.8rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  display: grid;
  width: 2.3rem;
  height: 2.3rem;
  place-items: center;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.hero-card {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(min(100%, 390px), 0.65fr);
  gap: 0.85rem;
  align-items: stretch;
  margin-bottom: 0.78rem;
}

.hero-copy,
.health-card,
.summary-card,
.workspace {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero-copy {
  padding: 1rem 1.05rem;
  border-radius: 1rem;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-meta);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.hero-copy h1 {
  margin: 0.22rem 0 0;
  font-size: clamp(1.22rem, 2vw, 1.72rem);
  letter-spacing: -0.03em;
}

.hero-copy > p {
  max-width: 850px;
  margin: 0.38rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-body);
  line-height: 1.6;
}

.hero-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.42rem;
  margin-top: 0.78rem;
}

.hero-chip,
.result-chip,
.refresh-chip,
.status-pill,
.priority-pill,
.page-indicator {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.hero-chip {
  padding: 0.3rem 0.48rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.hero-chip.advisory {
  border-color: rgba(220, 38, 38, 0.18);
  background: rgba(220, 38, 38, 0.06);
  color: #dc2626;
}

.health-card {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 0.68rem;
  padding: 0.88rem;
  overflow: hidden;
  border-radius: 1rem;
}

.health-card::before {
  content: "";
  position: absolute;
  inset: 0 auto 0 0;
  width: 3px;
  background: #94a3b8;
}

.health-card.ready::before { background: #16a34a; }
.health-card.warning::before { background: #d97706; }
.health-card.offline::before { background: #dc2626; }

.health-head {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
}

.health-icon {
  display: grid;
  width: 2.55rem;
  height: 2.55rem;
  place-items: center;
  border-radius: 0.75rem;
  background: rgba(59, 130, 246, 0.1);
  color: #2563eb;
}

.health-head strong {
  display: block;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-body);
}

.health-dot {
  width: 0.62rem;
  height: 0.62rem;
  border-radius: 999px;
  background: #94a3b8;
  box-shadow: 0 0 0 4px rgba(148, 163, 184, 0.12);
}

.health-card.ready .health-dot {
  background: #16a34a;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12);
}

.health-card.warning .health-dot {
  background: #d97706;
  box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.12);
}

.health-card.offline .health-dot {
  background: #dc2626;
  box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12);
}

.health-copy {
  min-height: 2.7em;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.health-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.42rem;
}

.health-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 0.62rem;
  margin-bottom: 0.78rem;
}

.summary-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.62rem;
  align-items: center;
  padding: 0.72rem;
  border-radius: 0.82rem;
}

.summary-icon {
  display: grid;
  width: 2.55rem;
  height: 2.55rem;
  place-items: center;
  border-radius: 0.72rem;
  background: rgba(99, 102, 241, 0.1);
  color: #4f46e5;
}

.summary-icon.completed {
  background: rgba(22, 163, 74, 0.1);
  color: #15803d;
}

.summary-icon.processing {
  background: rgba(37, 99, 235, 0.1);
  color: #2563eb;
}

.summary-icon.no-image {
  background: rgba(100, 116, 139, 0.12);
  color: #64748b;
}

.summary-icon.attention {
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.summary-copy {
  min-width: 0;
}

.summary-copy > span:first-child {
  display: block;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.summary-copy strong {
  display: block;
  margin-top: 0.06rem;
  font-size: clamp(1.2rem, 1.8vw, 1.55rem);
  line-height: 1.1;
}

.summary-copy small {
  display: block;
  margin-top: 0.16rem;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: calc(var(--bfp-font-meta) * 0.94);
  line-height: 1.3;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.workspace {
  overflow: hidden;
  border-radius: 1rem;
}

.workspace-header {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
  justify-content: space-between;
  padding: 0.88rem 0.95rem 0.72rem;
  border-bottom: 1px solid var(--border-light);
}

.workspace-header h2 {
  margin: 0.13rem 0 0;
  font-size: 1rem;
}

.workspace-header p {
  max-width: 820px;
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.workspace-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.34rem;
  justify-content: flex-end;
}

.result-chip,
.refresh-chip,
.page-indicator {
  min-height: 1.8rem;
  padding: 0.27rem 0.48rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.refresh-chip {
  border-color: rgba(37, 99, 235, 0.18);
  background: rgba(37, 99, 235, 0.06);
  color: #2563eb;
}

.filters-card {
  display: grid;
  grid-template-columns: minmax(250px, 1fr) minmax(0, 1.8fr) auto;
  gap: 0.62rem;
  align-items: end;
  padding: 0.72rem 0.95rem;
  border-bottom: 1px solid var(--border-light);
  background: color-mix(in srgb, var(--bg-primary) 58%, transparent);
}

.search-field {
  display: flex;
  min-height: 2.45rem;
  align-items: center;
  gap: 0.45rem;
  padding: 0 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-secondary);
  color: var(--text-secondary);
}

.search-field:focus-within {
  border-color: rgba(220, 38, 38, 0.44);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.07);
}

.search-field input {
  min-width: 0;
  width: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-body);
}

.filter-selects {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.42rem;
}

.filter-selects label {
  min-width: 0;
}

.filter-selects label > span {
  display: block;
  margin-bottom: 0.22rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 740;
}

.filter-selects select {
  width: 100%;
  min-height: 2.45rem;
  padding: 0 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  outline: none;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.filter-selects select:focus {
  border-color: rgba(220, 38, 38, 0.44);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.07);
}

.filter-actions {
  display: grid;
  grid-template-columns: auto auto;
  gap: 0.38rem;
  align-items: center;
}

.pending-filter,
.filter-state {
  grid-column: 1 / -1;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  justify-content: flex-end;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  white-space: nowrap;
}

.pending-filter {
  color: #d97706;
}

.compact-btn,
.apply-btn {
  min-height: 2.35rem;
  padding-inline: 0.62rem;
}

.confidence-note {
  display: flex;
  gap: 0.5rem;
  align-items: flex-start;
  margin: 0.62rem 0.95rem 0;
  padding: 0.58rem 0.68rem;
  border: 1px solid rgba(37, 99, 235, 0.15);
  border-radius: 0.72rem;
  background: rgba(37, 99, 235, 0.045);
  color: #2563eb;
}

.confidence-note p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.confidence-note strong {
  color: var(--text-primary);
}

.assessment-list {
  display: grid;
  gap: 0.5rem;
  padding: 0.62rem 0.95rem 0.82rem;
}

.assessment-card {
  position: relative;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) minmax(205px, 0.34fr) auto;
  gap: 0.72rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
}

.assessment-card::before {
  content: "";
  position: absolute;
  inset: 0 auto 0 0;
  width: 3px;
  background: #94a3b8;
}

.assessment-card.completed::before { background: #16a34a; }
.assessment-card.processing::before,
.assessment-card.queued::before { background: #2563eb; }
.assessment-card.model_unavailable::before { background: #d97706; }
.assessment-card.failed::before { background: #dc2626; }

.state-icon,
.state-skeleton {
  display: grid;
  width: 2.65rem;
  height: 2.65rem;
  place-items: center;
  border-radius: 0.78rem;
}

.state-icon {
  background: rgba(100, 116, 139, 0.11);
  color: #64748b;
}

.state-icon.completed {
  background: rgba(22, 163, 74, 0.1);
  color: #15803d;
}

.state-icon.processing,
.state-icon.queued {
  background: rgba(37, 99, 235, 0.1);
  color: #2563eb;
}

.state-icon.model_unavailable {
  background: rgba(217, 119, 6, 0.1);
  color: #d97706;
}

.state-icon.failed {
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.assessment-main {
  min-width: 0;
}

.assessment-topline {
  display: flex;
  flex-wrap: wrap;
  gap: 0.32rem;
  align-items: center;
}

.reference {
  color: #dc2626;
  font-size: var(--bfp-font-meta);
  font-weight: 850;
  letter-spacing: 0.035em;
}

.status-pill,
.priority-pill {
  padding: 0.2rem 0.4rem;
  border: 1px solid transparent;
}

.status-pill.completed {
  border-color: rgba(22, 163, 74, 0.16);
  background: rgba(22, 163, 74, 0.07);
  color: #15803d;
}

.status-pill.processing,
.status-pill.queued {
  border-color: rgba(37, 99, 235, 0.16);
  background: rgba(37, 99, 235, 0.07);
  color: #2563eb;
}

.status-pill.no_visual_evidence {
  border-color: rgba(100, 116, 139, 0.16);
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.status-pill.model_unavailable {
  border-color: rgba(217, 119, 6, 0.16);
  background: rgba(217, 119, 6, 0.07);
  color: #b45309;
}

.status-pill.failed {
  border-color: rgba(220, 38, 38, 0.17);
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.priority-pill {
  gap: 0.22rem;
  background: var(--bg-secondary);
  color: var(--text-secondary);
}

.priority-pill.critical {
  border-color: rgba(220, 38, 38, 0.2);
  color: #dc2626;
}

.priority-pill.high {
  border-color: rgba(234, 88, 12, 0.2);
  color: #c2410c;
}

.priority-pill.medium {
  border-color: rgba(217, 119, 6, 0.2);
  color: #b45309;
}

.priority-pill.low {
  border-color: rgba(37, 99, 235, 0.2);
  color: #2563eb;
}

.assessment-main h3 {
  margin: 0.22rem 0 0;
  overflow: hidden;
  font-size: var(--bfp-font-body);
  line-height: 1.3;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.assessment-description {
  display: -webkit-box;
  margin: 0.18rem 0 0;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.assessment-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.46rem 0.75rem;
  margin-top: 0.42rem;
}

.assessment-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.22rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.confidence-panel {
  min-width: 0;
  padding: 0.56rem 0.6rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-secondary);
}

.confidence-panel.inactive {
  color: var(--text-secondary);
}

.confidence-label,
.confidence-breakdown span {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
}

.confidence-label {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 740;
}

.confidence-value-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.5rem;
  margin-top: 0.14rem;
}

.confidence-value-row strong {
  font-size: 1.25rem;
}

.confidence-value-row span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 740;
}

.confidence-track {
  height: 0.35rem;
  margin-top: 0.25rem;
  overflow: hidden;
  border-radius: 999px;
  background: var(--bg-tertiary);
}

.confidence-track i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: #dc2626;
}

.confidence-breakdown {
  display: flex;
  flex-wrap: wrap;
  gap: 0.42rem;
  margin-top: 0.32rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.confidence-breakdown span:first-child svg {
  color: #dc2626;
}

.confidence-breakdown span:last-child svg {
  color: #2563eb;
}

.pending-score {
  display: flex;
  gap: 0.38rem;
  align-items: center;
  margin-top: 0.32rem;
}

.pending-score strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.confidence-panel small {
  display: block;
  margin-top: 0.2rem;
  font-size: var(--bfp-font-meta);
}

.assessment-actions {
  display: grid;
  gap: 0.34rem;
  min-width: 8rem;
}

.review-btn,
.source-btn {
  width: 100%;
  min-height: 2.25rem;
  padding: 0.44rem 0.58rem;
  white-space: nowrap;
}

.source-btn {
  font-size: var(--bfp-font-meta);
}

.empty-state {
  display: grid;
  justify-items: center;
  padding: 2.3rem 1rem;
  text-align: center;
}

.empty-icon {
  display: grid;
  width: 3.5rem;
  height: 3.5rem;
  place-items: center;
  border-radius: 1rem;
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.empty-state h3 {
  margin: 0.65rem 0 0;
  font-size: 1rem;
}

.empty-state p {
  max-width: 520px;
  margin: 0.28rem 0 0.72rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-body);
  line-height: 1.5;
}

.pagination {
  display: flex;
  gap: 0.7rem;
  align-items: center;
  justify-content: space-between;
  padding: 0.68rem 0.95rem;
  border-top: 1px solid var(--border-light);
}

.pagination-copy {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.pagination-controls {
  display: flex;
  gap: 0.4rem;
  align-items: center;
}

.pagination-controls button {
  min-height: 2.2rem;
  padding: 0.42rem 0.58rem;
}

.page-indicator {
  min-width: 6.8rem;
  justify-content: center;
}

/* Skeletons */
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

.stat-value {
  width: 3.1rem;
  height: 1.45rem;
  margin-top: 0.12rem;
}

.health-title-skeleton {
  width: 6.5rem;
  height: 0.9rem;
  margin-top: 0.18rem;
}

.health-line {
  width: 100%;
  height: 0.58rem;
}

.health-line.short {
  width: 62%;
  margin-top: 0.28rem;
}

.count-skeleton {
  width: 5.5rem;
  height: 0.62rem;
}

.skeleton-card {
  pointer-events: none;
}

.state-skeleton {
  border-radius: 0.78rem;
}

.skeleton-main,
.skeleton-score {
  display: grid;
  gap: 0.3rem;
}

.line {
  height: 0.55rem;
}

.ref-line { width: 28%; }
.title-line { width: 62%; height: 0.7rem; }
.description-line { width: 88%; }
.meta-line { width: 54%; }
.line.short { width: 45%; }

.score-number {
  width: 3.2rem;
  height: 1.18rem;
}

.confidence-bar-skeleton {
  width: 100%;
  height: 0.35rem;
}

.action-skeleton {
  width: 7.8rem;
  height: 2.25rem;
}

.spinning {
  animation: spin 0.82s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@keyframes shimmer {
  to { transform: translateX(100%); }
}

.compact-ui .page-content {
  padding-top: 0.7rem;
}

.compact-ui .hero-copy,
.compact-ui .health-card,
.compact-ui .summary-card,
.compact-ui .workspace-header,
.compact-ui .filters-card,
.compact-ui .assessment-card {
  padding-top: 0.56rem;
  padding-bottom: 0.56rem;
}

.compact-ui .assessment-list {
  gap: 0.38rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  scroll-behavior: auto !important;
  transition-duration: 0.001ms !important;
}

@media (max-width: 1180px) {
  .summary-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .filters-card {
    grid-template-columns: 1fr;
  }

  .filter-selects {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }

  .filter-actions {
    grid-template-columns: minmax(0, 1fr) auto auto;
  }

  .pending-filter,
  .filter-state {
    grid-column: auto;
    justify-content: flex-start;
  }

  .assessment-card {
    grid-template-columns: auto minmax(0, 1fr) minmax(205px, 0.42fr);
  }

  .assessment-actions {
    grid-column: 2 / -1;
    display: flex;
    justify-content: flex-end;
  }

  .review-btn,
  .source-btn {
    width: auto;
  }
}

@media (max-width: 820px) {
  .page-content {
    padding-inline: 0.72rem;
  }

  .hero-card {
    grid-template-columns: 1fr;
  }

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .summary-grid .summary-card:first-child {
    grid-column: span 2;
  }

  .filter-selects {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .workspace-header {
    flex-direction: column;
  }

  .workspace-meta {
    justify-content: flex-start;
  }

  .assessment-card {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .confidence-panel,
  .assessment-actions {
    grid-column: 2;
  }

  .assessment-actions {
    justify-content: stretch;
  }

  .review-btn,
  .source-btn {
    flex: 1;
  }
}

@media (max-width: 560px) {
  .page-content {
    padding: 0.65rem 0.55rem 1.5rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 1 / -1;
    width: 100%;
  }

  .summary-grid {
    gap: 0.45rem;
  }

  .summary-card {
    align-items: start;
    padding: 0.58rem;
  }

  .summary-icon {
    width: 2.25rem;
    height: 2.25rem;
  }

  .summary-copy small {
    white-space: normal;
  }

  .filters-card {
    padding-inline: 0.65rem;
  }

  .filter-selects {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filter-actions {
    grid-template-columns: 1fr 1fr;
  }

  .pending-filter,
  .filter-state {
    grid-column: 1 / -1;
    white-space: normal;
  }

  .secondary-btn.compact-btn,
  .apply-btn {
    width: 100%;
  }

  .confidence-note {
    margin-inline: 0.65rem;
  }

  .assessment-list {
    padding-inline: 0.65rem;
  }

  .assessment-card {
    grid-template-columns: 1fr;
    gap: 0.55rem;
  }

  .state-icon {
    position: absolute;
    top: 0.65rem;
    right: 0.65rem;
    width: 2.25rem;
    height: 2.25rem;
  }

  .assessment-main,
  .confidence-panel,
  .assessment-actions {
    grid-column: 1;
  }

  .assessment-topline {
    padding-right: 2.5rem;
  }

  .assessment-main h3 {
    white-space: normal;
  }

  .assessment-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .review-btn,
  .source-btn {
    width: 100%;
  }

  .pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .pagination-controls {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
  }

  .pagination-controls button span {
    display: none;
  }

  .pagination-controls button {
    min-width: 2.5rem;
  }

  .page-indicator {
    min-width: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ai-page *,
  .ai-page *::before,
  .ai-page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
