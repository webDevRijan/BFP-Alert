<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('reports.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <RouterLink
            to="/citizen/report"
            class="new-btn action-btn"
          >
            <Plus :size="17" />
            <span>{{ t("reports.newReport") }}</span>
          </RouterLink>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <div class="intro-title">
            <div class="intro-icon tone-red">
              <FileText :size="22" />
            </div>

            <div class="intro-copy">
              <span class="eyebrow">
                {{ t("reports.historyEyebrow") }}
              </span>
              <h2>{{ t("reports.historyTitle") }}</h2>
              <p>{{ t("reports.historyHelp") }}</p>
            </div>
          </div>

          <span class="count-chip">
            <template v-if="!initialLoading">
              {{
                t("reports.reportCount", {
                  count: reports.length,
                })
              }}
            </template>
            <span
              v-else
              class="skeleton count-skeleton"
            ></span>
          </span>
        </section>

        <section
          v-if="loadError && !initialLoading"
          class="load-error"
          role="status"
        >
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>

          <div>
            <strong>{{ t("reports.loadErrorTitle") }}</strong>
            <p>{{ t("reports.loadErrorHelp") }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            @click="retryLoad"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section
          class="summary-grid"
          :aria-label="t('reports.summaryAria')"
        >
          <article class="summary-card">
            <div class="summary-icon tone-purple">
              <Files :size="20" />
            </div>

            <div class="summary-copy">
              <span>{{ t("reports.results") }}</span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : reports.length }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("reports.resultsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-yellow">
              <Clock3 :size="20" />
            </div>

            <div class="summary-copy">
              <span>{{ t("reports.pendingReview") }}</span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : pendingCount }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("reports.pendingReviewHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-green">
              <ShieldCheck :size="20" />
            </div>

            <div class="summary-copy">
              <span>{{ t("reports.verified") }}</span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : verifiedCount }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("reports.verifiedHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-blue">
              <MessageSquareWarning :size="20" />
            </div>

            <div class="summary-copy">
              <span>{{ t("reports.needsAttention") }}</span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : attentionCount }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("reports.needsAttentionHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="reports-panel">
          <div class="panel-head">
            <div class="panel-title">
              <div class="section-icon tone-purple">
                <ListFilter :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("reports.recordsEyebrow") }}
                </span>
                <h3>{{ t("reports.recordsTitle") }}</h3>
                <p>{{ t("reports.recordsHelp") }}</p>
              </div>
            </div>

            <span class="page-size-chip">
              <Rows3 :size="14" />
              {{ t("reports.perPage", { count: REPORTS_PER_PAGE }) }}
            </span>
          </div>

          <!--
            Flex-wrap is intentional here. The old fixed 4-column grid could
            collapse/overflow after the citizen sidebar reduced the real
            content width or when Larger Text was enabled.
          -->
          <div class="filters-card">
            <label class="search-control">
              <Search :size="17" />
              <input
                v-model.trim="filters.search"
                type="search"
                :placeholder="t('reports.searchPlaceholder')"
                :aria-label="t('reports.searchAria')"
                @keyup.enter="applyFilters"
              />
            </label>

            <label class="select-control">
              <Filter :size="16" />
              <select
                v-model="filters.status"
                :aria-label="t('reports.statusFilterAria')"
                @change="applyFilters"
              >
                <option value="">
                  {{ t("reports.allStatuses") }}
                </option>
                <option
                  v-for="status in statuses"
                  :key="status"
                  :value="status"
                >
                  {{ statusLabel(status) }}
                </option>
              </select>
            </label>

            <label class="select-control">
              <Flame :size="16" />
              <select
                v-model="filters.type"
                :aria-label="t('reports.typeFilterAria')"
                @change="applyFilters"
              >
                <option value="">
                  {{ t("reports.allTypes") }}
                </option>
                <option value="fire">
                  {{ t("type.fire") }}
                </option>
                <option value="smoke">
                  {{ t("type.smoke") }}
                </option>
                <option value="chemical">
                  {{ t("type.chemical") }}
                </option>
                <option value="other">
                  {{ t("type.other") }}
                </option>
              </select>
            </label>

            <div class="filter-actions">
              <button
                class="filter-btn primary-filter"
                type="button"
                :disabled="initialLoading || refreshing"
                @click="applyFilters"
              >
                <RefreshCw
                  :size="16"
                  :class="{ spinning: refreshing }"
                />
                {{
                  refreshing
                    ? t("reports.applying")
                    : t("reports.apply")
                }}
              </button>

              <button
                v-if="hasFilters"
                class="filter-btn clear-filter"
                type="button"
                :disabled="initialLoading || refreshing"
                @click="clearFilters"
              >
                <RotateCcw :size="16" />
                {{ t("reports.clear") }}
              </button>
            </div>
          </div>

          <div class="reports-shell">
            <!--
              Exact-data skeletons only:
              the card, icon, labels, controls, and page structure remain real.
            -->
            <section
              v-if="initialLoading"
              class="list"
              :aria-label="t('reports.loadingAria')"
            >
              <article
                v-for="n in REPORTS_PER_PAGE"
                :key="`report-skeleton-${n}`"
                class="item skeleton-item"
              >
                <div class="icon tone-red">
                  <Flame :size="20" />
                </div>

                <div class="main">
                  <div class="top">
                    <div class="title-block">
                      <span class="skeleton ref-skeleton"></span>
                      <span class="skeleton title-skeleton"></span>
                    </div>

                    <span class="skeleton status-skeleton"></span>
                  </div>

                  <span class="skeleton description-skeleton"></span>
                  <span
                    class="skeleton description-skeleton short"
                  ></span>

                  <div class="meta">
                    <span>
                      <MapPin :size="14" />
                      <span class="skeleton meta-skeleton"></span>
                    </span>

                    <span>
                      <Clock3 :size="14" />
                      <span
                        class="skeleton meta-skeleton short-meta"
                      ></span>
                    </span>
                  </div>
                </div>

                <div class="view view-loading">
                  <span class="skeleton view-skeleton"></span>
                  <ChevronRight
                    :size="16"
                    class="muted-chevron"
                  />
                </div>
              </article>
            </section>

            <section
              v-else-if="loadError && reports.length === 0"
              class="empty error-empty"
            >
              <div class="empty-icon tone-red">
                <CircleAlert :size="30" />
              </div>
              <h3>{{ t("reports.unavailableTitle") }}</h3>
              <p>{{ t("reports.unavailableHelp") }}</p>
              <button
                class="empty-action"
                type="button"
                @click="retryLoad"
              >
                <RefreshCw :size="16" />
                {{ t("common.retry") }}
              </button>
            </section>

            <section
              v-else-if="pagedReports.length"
              class="list"
            >
              <article
                v-for="report in pagedReports"
                :key="report.id"
                class="item"
              >
                <div
                  class="icon"
                  :class="reportTone(report)"
                >
                  <component
                    :is="reportIcon(report)"
                    :size="20"
                  />
                </div>

                <div class="main">
                  <div class="top">
                    <div class="title-block">
                      <span class="ref">
                        {{
                          report.reference_number ||
                          t("common.report")
                        }}
                      </span>
                      <h3>
                        {{
                          report.title ||
                          t("reports.defaultTitle")
                        }}
                      </h3>
                    </div>

                    <span
                      class="status-pill"
                      :class="statusTone(report.verification_status)"
                    >
                      {{
                        statusLabel(
                          report.verification_status,
                        )
                      }}
                    </span>
                  </div>

                  <p>
                    {{
                      report.description ||
                      t("reports.draftDescription")
                    }}
                  </p>

                  <div class="meta">
                    <span>
                      <MapPin :size="14" />
                      {{
                        report.location?.barangay ||
                        report.location?.address ||
                        t("reports.locationNotSet")
                      }}
                    </span>

                    <span>
                      <Clock3 :size="14" />
                      {{
                        formatLocalizedDateTime(
                          report.submitted_at ||
                          report.original_reported_at,
                        )
                      }}
                    </span>
                  </div>

                  <div
                    v-if="report.information_request"
                    class="attention"
                  >
                    <MessageSquareWarning :size="15" />
                    {{ t("reports.informationRequested") }}
                  </div>
                </div>

                <RouterLink
                  :to="`/citizen/my-reports/${report.id}`"
                  class="view"
                >
                  <span>{{ t("reports.view") }}</span>
                  <ChevronRight :size="16" />
                </RouterLink>
              </article>
            </section>

            <section v-else class="empty">
              <div class="empty-icon tone-purple">
                <FileText :size="30" />
              </div>
              <h3>{{ t("reports.noReports") }}</h3>
              <p>
                {{
                  hasFilters
                    ? t("reports.noReportsFiltered")
                    : t("reports.noReportsHelp")
                }}
              </p>

              <button
                v-if="hasFilters"
                class="empty-action"
                type="button"
                @click="clearFilters"
              >
                <RotateCcw :size="16" />
                {{ t("reports.clearFilters") }}
              </button>

              <RouterLink
                v-else
                to="/citizen/report"
                class="empty-action"
              >
                <Plus :size="16" />
                {{ t("reports.createReport") }}
              </RouterLink>
            </section>
          </div>

          <div
            v-if="
              !initialLoading &&
              !loadError &&
              reports.length > 0
            "
            class="pagination"
            :aria-label="t('reports.paginationAria')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("reports.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: reports.length,
                  })
                }}
              </span>
              <strong>
                {{
                  t("reports.pageOf", {
                    page: currentPage,
                    total: totalPages,
                  })
                }}
              </strong>
            </div>

            <div class="page-controls">
              <button
                type="button"
                class="page-btn"
                :disabled="currentPage <= 1"
                @click="changePage(currentPage - 1)"
              >
                <ChevronLeft :size="17" />
                <span>{{ t("common.previous") }}</span>
              </button>

              <div
                class="page-indicator"
                aria-hidden="true"
              >
                <button
                  v-for="pageNumber in visiblePageNumbers"
                  :key="pageNumber"
                  type="button"
                  :class="{
                    active: pageNumber === currentPage,
                  }"
                  @click="changePage(pageNumber)"
                >
                  {{ pageNumber }}
                </button>
              </div>

              <button
                type="button"
                class="page-btn"
                :disabled="currentPage >= totalPages"
                @click="changePage(currentPage + 1)"
              >
                <span>{{ t("common.next") }}</span>
                <ChevronRight :size="17" />
              </button>
            </div>
          </div>
        </section>
      </main>

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />
    </div>
  </CitizenLayout>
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
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  FileText,
  Files,
  Filter,
  Flame,
  ListFilter,
  MapPin,
  MessageSquareWarning,
  Plus,
  RefreshCw,
  RotateCcw,
  Rows3,
  Search,
  ShieldCheck,
  Wind,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useAuth } from "../composables/useAuth";
import { fetchMyReports } from "../services/reports";
import { subscribeUser } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const REPORTS_PER_PAGE = 6;

const messages = {
  en: {
    "reports.title": "My Reports",
    "reports.newReport": "New Report",
    "reports.historyEyebrow": "Reporting history",
    "reports.historyTitle":
      "Track every report you have submitted",
    "reports.historyHelp":
      "Search drafts and submitted reports, then open a record for its full status timeline.",
    "reports.reportCount": "{count} report(s)",
    "reports.loadErrorTitle": "Reports could not be refreshed",
    "reports.loadErrorHelp":
      "Your current page remains available. Retry to load the latest report records.",
    "reports.summaryAria": "Report summary",
    "reports.results": "Current results",
    "reports.resultsHelp": "Reports matching the current filters",
    "reports.pendingReview": "Pending review",
    "reports.pendingReviewHelp": "Waiting for or under BFP review",
    "reports.verified": "Verified",
    "reports.verifiedHelp": "Reports confirmed by BFP",
    "reports.needsAttention": "Needs attention",
    "reports.needsAttentionHelp": "BFP requested more information",
    "reports.recordsEyebrow": "Report records",
    "reports.recordsTitle": "Your report history",
    "reports.recordsHelp":
      "Six report records are shown per page so this section stays compact.",
    "reports.perPage": "{count} per page",
    "reports.searchPlaceholder": "Search report or location",
    "reports.searchAria": "Search report or location",
    "reports.statusFilterAria": "Filter reports by status",
    "reports.typeFilterAria": "Filter reports by type",
    "reports.allStatuses": "All statuses",
    "reports.allTypes": "All types",
    "reports.apply": "Apply",
    "reports.applying": "Applying...",
    "reports.clear": "Clear",
    "reports.loadingAria": "Loading reports",
    "reports.unavailableTitle": "Reports unavailable",
    "reports.unavailableHelp":
      "BFP-Alert could not load your report records.",
    "reports.defaultTitle": "Incident report",
    "reports.draftDescription": "Draft report",
    "reports.locationNotSet": "Location not set",
    "reports.informationRequested":
      "BFP requested more information",
    "reports.view": "View",
    "reports.noReports": "No reports found",
    "reports.noReportsFiltered":
      "Try changing your search or filters.",
    "reports.noReportsHelp":
      "Draft and submitted reports will appear here.",
    "reports.clearFilters": "Clear filters",
    "reports.createReport": "Create a report",
    "reports.paginationAria": "Reports pagination",
    "reports.showingRange": "Showing {start}–{end} of {total}",
    "reports.pageOf": "Page {page} of {total}",
    "reports.loadErrorFallback":
      "Your reports could not be loaded.",
    "type.fire": "Fire",
    "type.smoke": "Smoke",
    "type.chemical": "Chemical",
    "type.other": "Other",
  },
  fil: {
    "reports.title": "Aking mga Ulat",
    "reports.newReport": "Bagong Ulat",
    "reports.historyEyebrow": "Kasaysayan ng pag-uulat",
    "reports.historyTitle":
      "Subaybayan ang bawat ulat na iyong naisumite",
    "reports.historyHelp":
      "Maghanap sa mga burador at naisumiteng ulat, pagkatapos ay buksan ang rekord upang makita ang buong timeline ng katayuan.",
    "reports.reportCount": "{count} ulat",
    "reports.loadErrorTitle": "Hindi na-refresh ang mga ulat",
    "reports.loadErrorHelp":
      "Makikita pa rin ang kasalukuyang pahina. Subukan muli upang makuha ang pinakabagong mga rekord ng ulat.",
    "reports.summaryAria": "Buod ng mga ulat",
    "reports.results": "Kasalukuyang resulta",
    "reports.resultsHelp": "Mga ulat na tumutugma sa kasalukuyang filter",
    "reports.pendingReview": "Naghihintay ng pagsusuri",
    "reports.pendingReviewHelp":
      "Naghihintay o kasalukuyang sinusuri ng BFP",
    "reports.verified": "Beripikado",
    "reports.verifiedHelp": "Mga ulat na kinumpirma ng BFP",
    "reports.needsAttention": "Kailangan ng aksyon",
    "reports.needsAttentionHelp":
      "Humiling ang BFP ng karagdagang impormasyon",
    "reports.recordsEyebrow": "Mga rekord ng ulat",
    "reports.recordsTitle": "Kasaysayan ng iyong mga ulat",
    "reports.recordsHelp":
      "Anim na rekord ang ipinapakita bawat pahina upang manatiling maayos ang haba ng seksyon.",
    "reports.perPage": "{count} bawat pahina",
    "reports.searchPlaceholder": "Maghanap ng ulat o lokasyon",
    "reports.searchAria": "Maghanap ng ulat o lokasyon",
    "reports.statusFilterAria": "I-filter ang ulat ayon sa katayuan",
    "reports.typeFilterAria": "I-filter ang ulat ayon sa uri",
    "reports.allStatuses": "Lahat ng katayuan",
    "reports.allTypes": "Lahat ng uri",
    "reports.apply": "Ilapat",
    "reports.applying": "Ina-apply...",
    "reports.clear": "I-clear",
    "reports.loadingAria": "Naglo-load ng mga ulat",
    "reports.unavailableTitle": "Hindi makuha ang mga ulat",
    "reports.unavailableHelp":
      "Hindi ma-load ng BFP-Alert ang iyong mga rekord ng ulat.",
    "reports.defaultTitle": "Ulat ng insidente",
    "reports.draftDescription": "Burador na ulat",
    "reports.locationNotSet": "Hindi pa nakatakda ang lokasyon",
    "reports.informationRequested":
      "Humiling ang BFP ng karagdagang impormasyon",
    "reports.view": "Tingnan",
    "reports.noReports": "Walang nahanap na ulat",
    "reports.noReportsFiltered":
      "Subukang baguhin ang iyong paghahanap o mga filter.",
    "reports.noReportsHelp":
      "Dito lalabas ang mga burador at naisumiteng ulat.",
    "reports.clearFilters": "I-clear ang mga filter",
    "reports.createReport": "Gumawa ng ulat",
    "reports.paginationAria": "Paglipat ng pahina ng mga ulat",
    "reports.showingRange":
      "Ipinapakita ang {start}–{end} sa {total}",
    "reports.pageOf": "Pahina {page} ng {total}",
    "reports.loadErrorFallback":
      "Hindi ma-load ang iyong mga ulat.",
    "type.fire": "Sunog",
    "type.smoke": "Usok",
    "type.chemical": "Kemikal",
    "type.other": "Iba pa",
  },
};

const statuses = [
  "draft",
  "pending",
  "under_review",
  "needs_information",
  "verified",
  "duplicate",
  "rejected",
];

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(messages);
const { user } = useAuth();

const reports = ref([]);
const initialLoading = ref(true);
const refreshing = ref(false);
const loadError = ref(false);
const currentPage = ref(1);

const filters = reactive({
  search: "",
  status: "",
  type: "",
});

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let off = null;

const hasFilters = computed(() =>
  Boolean(
    filters.search ||
    filters.status ||
    filters.type,
  ),
);

const pendingCount = computed(() =>
  reports.value.filter((report) =>
    [
      "pending",
      "under_review",
    ].includes(
      normalizeStatus(report.verification_status),
    ),
  ).length,
);

const verifiedCount = computed(() =>
  reports.value.filter(
    (report) =>
      normalizeStatus(report.verification_status) ===
      "verified",
  ).length,
);

const attentionCount = computed(() =>
  reports.value.filter(
    (report) =>
      Boolean(report.information_request) ||
      normalizeStatus(report.verification_status) ===
        "needs_information",
  ).length,
);

const totalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      reports.value.length / REPORTS_PER_PAGE,
    ),
  ),
);

const pagedReports = computed(() => {
  const start =
    (currentPage.value - 1) *
    REPORTS_PER_PAGE;

  return reports.value.slice(
    start,
    start + REPORTS_PER_PAGE,
  );
});

const pageStart = computed(() =>
  reports.value.length
    ? (currentPage.value - 1) *
        REPORTS_PER_PAGE +
      1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    currentPage.value * REPORTS_PER_PAGE,
    reports.value.length,
  ),
);

const visiblePageNumbers = computed(() => {
  const total = totalPages.value;

  if (total <= 5) {
    return Array.from(
      { length: total },
      (_, index) => index + 1,
    );
  }

  const start = Math.max(
    1,
    Math.min(currentPage.value - 2, total - 4),
  );

  return Array.from(
    { length: 5 },
    (_, index) => start + index,
  );
});

function normalizeStatus(value) {
  return String(value || "pending")
    .trim()
    .toLowerCase()
    .replaceAll("-", "_")
    .replaceAll(" ", "_");
}

function statusLabel(value) {
  const key = normalizeStatus(value);
  const translated = t(`status.${key}`);

  return translated === `status.${key}`
    ? humanize(value)
    : translated;
}

function statusTone(value) {
  return {
    draft: "status-gray",
    pending: "status-yellow",
    under_review: "status-blue",
    needs_information: "status-orange",
    verified: "status-green",
    duplicate: "status-gray",
    rejected: "status-red",
  }[normalizeStatus(value)] || "status-gray";
}

function normalizedType(report) {
  return String(
    report?.type ||
    report?.incident_type ||
    "fire",
  ).toLowerCase();
}

function reportIcon(report) {
  const type = normalizedType(report);

  if (type.includes("smoke")) return Wind;
  if (type.includes("chemical")) {
    return CircleAlert;
  }

  return Flame;
}

function reportTone(report) {
  const type = normalizedType(report);

  if (type.includes("smoke")) return "tone-blue";
  if (type.includes("chemical")) {
    return "tone-orange";
  }
  if (type.includes("other")) return "tone-purple";

  return "tone-red";
}

function formatLocalizedDateTime(value) {
  if (!value) return "—";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "—";
  }

  return new Intl.DateTimeFormat(locale.value, {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(date);
}

function humanize(value) {
  return String(value || "")
    .replace(/[_-]+/g, " ")
    .replace(
      /\b\w/g,
      (character) => character.toUpperCase(),
    );
}

function notifyLoadError(error) {
  Object.assign(notice, {
    open: true,
    variant: "error",
    title: t("reports.loadErrorTitle"),
    message: firstApiError(
      error,
      t("reports.loadErrorFallback"),
    ),
  });
}

async function load({
  silent = false,
  refresh = false,
} = {}) {
  if (!silent && refresh && reports.value.length) {
    refreshing.value = true;
  }

  try {
    const data = await fetchMyReports({
      search: filters.search || undefined,
      status: filters.status || undefined,
      type: filters.type || undefined,
      per_page: 60,
    });

    reports.value = Array.isArray(data.reports)
      ? data.reports
      : [];

    currentPage.value = Math.min(
      currentPage.value,
      Math.max(
        1,
        Math.ceil(
          reports.value.length /
            REPORTS_PER_PAGE,
        ),
      ),
    );

    loadError.value = false;
  } catch (error) {
    loadError.value = true;

    /*
      Keep existing content visible for background/realtime and filter refresh
      failures. Initial load still uses exact-data skeletons.
    */
    if (!silent || !reports.value.length) {
      notifyLoadError(error);
    }
  } finally {
    if (!silent) {
      initialLoading.value = false;
      refreshing.value = false;
    }
  }
}

async function applyFilters() {
  currentPage.value = 1;

  await load({
    silent: false,
    refresh: true,
  });
}

async function clearFilters() {
  filters.search = "";
  filters.status = "";
  filters.type = "";
  currentPage.value = 1;

  await load({
    silent: false,
    refresh: true,
  });
}

async function retryLoad() {
  await load({
    silent: false,
    refresh: Boolean(reports.value.length),
  });
}

function changePage(pageNumber) {
  currentPage.value = Math.min(
    totalPages.value,
    Math.max(1, pageNumber),
  );
}

onMounted(async () => {
  await load({
    silent: false,
    refresh: false,
  });

  off = subscribeUser(user.value?.id, {
    onNotification: ({ notification }) => {
      if (
        notification?.type?.startsWith("report.") ||
        notification?.type?.startsWith("incident.")
      ) {
        load({ silent: true });
      }
    },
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
  font-size: var(--bfp-font-body);
}

.content {
  box-sizing: border-box;
  width: min(1160px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.4rem clamp(1rem, 2.4vw, 1.65rem) 2rem;
}

.new-btn,
.secondary-btn,
.filter-btn,
.view,
.empty-action,
.page-btn {
  font: inherit;
}

.new-btn {
  display: inline-flex;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.55rem 0.75rem;
  border-radius: 0.62rem;
  background: #ff4444;
  color: #fff;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}

.intro-card,
.summary-card,
.reports-panel,
.load-error {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  min-width: 0;
  margin-bottom: 0.9rem;
  padding: 1rem;
  border-radius: 1rem;
}

.intro-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.7rem;
}

.intro-copy {
  min-width: 0;
}

.intro-icon,
.summary-icon,
.section-icon,
.icon,
.empty-icon,
.load-error-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.intro-icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.9rem;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.intro-card h2 {
  margin: 0.15rem 0 0.25rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.intro-card p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.count-chip,
.page-size-chip {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.count-chip {
  min-width: 5.7rem;
  min-height: 2rem;
  padding: 0.35rem 0.58rem;
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-bottom: 0.9rem;
  padding: 0.72rem 0.8rem;
  border-color: rgba(220, 38, 38, 0.22);
  border-radius: 0.82rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.72rem;
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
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

.secondary-btn {
  display: inline-flex;
  min-height: 2.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.46rem 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.summary-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 220px), 1fr)
    );
  gap: 0.65rem;
  margin-bottom: 0.9rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.65rem;
  padding: 0.8rem;
  border-radius: 0.82rem;
}

.summary-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
}

.summary-copy {
  min-width: 0;
}

.summary-copy > span:first-child,
.summary-copy small {
  display: block;
  color: var(--text-tertiary);
}

.summary-copy > span:first-child {
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.summary-copy strong {
  display: block;
  margin-top: 0.1rem;
  font-size: var(--bfp-font-stat);
  line-height: 1.08;
}

.summary-copy small {
  overflow: hidden;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.reports-panel {
  min-width: 0;
  overflow: hidden;
  border-radius: 1rem;
}

.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  min-width: 0;
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.6rem;
}

.section-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 0.75rem;
}

.panel-title > div:last-child {
  min-width: 0;
}

.panel-title h3 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.panel-title p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.page-size-chip {
  gap: 0.3rem;
  padding: 0.34rem 0.56rem;
}

/*
  The filter bar responds to its actual available width.
  No fixed multi-column grid means the citizen sidebar, browser zoom,
  Filipino labels, and Larger Text cannot squeeze/collapse the controls.
*/
.filters-card {
  display: flex;
  align-items: stretch;
  gap: 0.55rem;
  flex-wrap: wrap;
  min-width: 0;
  padding: 0.8rem 1rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.search-control,
.select-control {
  display: flex;
  min-height: 2.6rem;
  align-items: center;
  gap: 0.45rem;
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-control {
  flex: 2 1 300px;
  padding: 0 0.72rem;
}

.select-control {
  flex: 1 1 180px;
  padding-left: 0.68rem;
}

.search-control input,
.select-control select {
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.search-control input {
  width: 100%;
  padding: 0.58rem 0;
}

.select-control select {
  width: 100%;
  padding: 0.58rem 0.6rem 0.58rem 0;
}

.filter-actions {
  display: flex;
  flex: 0 1 auto;
  gap: 0.45rem;
  min-width: 0;
}

.filter-btn {
  display: inline-flex;
  min-height: 2.6rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.52rem 0.7rem;
  border-radius: 0.68rem;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.primary-filter {
  border: 1px solid #ff4444;
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
}

.clear-filter {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.filter-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.reports-shell {
  min-height: 38rem;
  padding: 0.75rem;
  background: var(--bg-secondary);
}

.list {
  display: grid;
  gap: 0.5rem;
}

.item {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.72rem;
  align-items: start;
  min-width: 0;
  min-height: 5.6rem;
  box-sizing: border-box;
  padding: 0.82rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    background 0.18s ease;
}

.item:hover:not(.skeleton-item) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.25);
  background: rgba(255, 68, 68, 0.02);
}

.icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
}

.main,
.title-block {
  min-width: 0;
}

.top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  min-width: 0;
}

.title-block {
  flex: 1;
}

.ref {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 820;
  overflow-wrap: anywhere;
}

.top h3 {
  margin: 0.12rem 0 0.28rem;
  font-size: var(--bfp-font-label);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.main > p {
  display: -webkit-box;
  overflow: hidden;
  margin: 0 0 0.5rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.meta {
  display: flex;
  gap: 0.65rem;
  flex-wrap: wrap;
  min-width: 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.meta > span {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  min-width: 0;
  max-width: 100%;
  overflow-wrap: anywhere;
}

.status-pill {
  display: inline-flex;
  max-width: 10rem;
  min-height: 1.75rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.28rem 0.5rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  line-height: 1.2;
  text-align: center;
  white-space: normal;
}

.status-yellow {
  color: #a16207;
  border-color: rgba(202, 138, 4, 0.22);
  background: rgba(202, 138, 4, 0.09);
}

.status-blue {
  color: #1d4ed8;
  border-color: rgba(37, 99, 235, 0.22);
  background: rgba(37, 99, 235, 0.09);
}

.status-orange {
  color: #c2410c;
  border-color: rgba(234, 88, 12, 0.22);
  background: rgba(234, 88, 12, 0.09);
}

.status-green {
  color: #15803d;
  border-color: rgba(22, 163, 74, 0.22);
  background: rgba(22, 163, 74, 0.09);
}

.status-red {
  color: #b91c1c;
  border-color: rgba(220, 38, 38, 0.22);
  background: rgba(220, 38, 38, 0.09);
}

.status-gray {
  color: #475569;
  border-color: rgba(100, 116, 139, 0.22);
  background: rgba(100, 116, 139, 0.09);
}

.attention {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  max-width: 100%;
  margin-top: 0.55rem;
  padding: 0.36rem 0.5rem;
  border: 1px solid rgba(37, 99, 235, 0.15);
  border-radius: 0.52rem;
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  line-height: 1.35;
}

.view {
  display: inline-flex;
  min-height: 2.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  align-self: center;
  flex-shrink: 0;
  padding: 0.45rem 0.58rem;
  border: 1px solid rgba(255, 68, 68, 0.22);
  border-radius: 0.58rem;
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}

.view-loading {
  border-color: transparent;
  background: transparent;
}

.muted-chevron {
  color: var(--text-tertiary);
  opacity: 0.35;
}

.empty {
  display: flex;
  min-height: 36rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.empty-icon {
  width: 3.5rem;
  height: 3.5rem;
  border-radius: 1rem;
}

.empty h3 {
  margin: 0.55rem 0 0.22rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.empty p {
  max-width: 480px;
  margin: 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.empty-action {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  margin-top: 0.7rem;
  padding: 0.48rem 0.7rem;
  border: 1px solid #ff4444;
  border-radius: 0.6rem;
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
  cursor: pointer;
}

.error-empty .empty-icon {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.75rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.page-summary {
  display: flex;
  min-width: 0;
  flex-direction: column;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.page-summary strong {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
}

.page-controls {
  display: flex;
  align-items: center;
  gap: 0.38rem;
}

.page-btn {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.44rem 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.page-btn:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.page-indicator {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.page-indicator button {
  display: inline-grid;
  width: 2.1rem;
  height: 2.1rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  cursor: pointer;
}

.page-indicator button.active {
  border-color: #ff4444;
  background: #ff4444;
  color: #fff;
}

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-orange {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.tone-yellow {
  color: #ca8a04;
  background: rgba(202, 138, 4, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.42rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background:
    linear-gradient(
      90deg,
      transparent,
      rgba(148, 163, 184, 0.16),
      transparent
    );
  animation: shimmer 1.2s infinite;
}

.count-skeleton {
  width: 3.4rem;
  height: 0.7rem;
}

.summary-value-skeleton {
  width: 2.8rem;
  height: 1.55rem;
  margin-top: 0.15rem;
}

.ref-skeleton {
  width: 6rem;
  height: 0.58rem;
}

.title-skeleton {
  width: min(20rem, 72%);
  height: 0.85rem;
  margin-top: 0.34rem;
}

.status-skeleton {
  width: 5.2rem;
  height: 1.65rem;
  border-radius: 999px;
}

.description-skeleton {
  width: min(42rem, 90%);
  height: 0.65rem;
  margin-top: 0.42rem;
}

.description-skeleton.short {
  width: min(28rem, 60%);
  margin-top: 0.3rem;
}

.meta-skeleton {
  width: 8rem;
  height: 0.58rem;
}

.short-meta {
  width: 6.6rem;
}

.view-skeleton {
  width: 3rem;
  height: 0.7rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 1rem;
}

.compact-ui .intro-card,
.compact-ui .summary-card {
  padding: 0.7rem;
}

.compact-ui .panel-head,
.compact-ui .filters-card {
  padding-top: 0.68rem;
  padding-bottom: 0.68rem;
}

.compact-ui .reports-shell {
  min-height: 34rem;
}

.compact-ui .item {
  min-height: 5.1rem;
  padding: 0.68rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 820px) {
  .intro-card,
  .panel-head,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .count-chip,
  .page-size-chip {
    align-self: flex-start;
  }

  .page-controls {
    width: 100%;
    justify-content: space-between;
  }

  .page-indicator {
    display: none;
  }
}

@media (max-width: 700px) {
  .content {
    padding: 1rem;
  }

  .filter-actions {
    width: 100%;
  }

  .filter-btn {
    flex: 1;
  }

  .item {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .view {
    grid-column: 2;
    justify-self: start;
  }
}

@media (max-width: 520px) {
  .intro-title {
    align-items: flex-start;
  }

  .top {
    flex-direction: column;
  }

  .status-pill {
    align-self: flex-start;
  }

  .search-control,
  .select-control {
    flex-basis: 100%;
  }

  .filter-actions {
    flex-direction: column;
  }

  .view {
    width: 100%;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }
}
</style>
