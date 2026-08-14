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
        :title="t('dashboard.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <RouterLink to="/citizen/report" class="report-btn action-btn">
            <Flame :size="17" />
            <span>{{ t("dashboard.reportIncident") }}</span>
          </RouterLink>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="welcome-card">
          <div class="welcome-main">
            <div class="welcome-icon tone-red">
              <ShieldCheck :size="23" />
            </div>

            <div class="welcome-copy">
              <span class="eyebrow">{{ t("dashboard.portal") }}</span>
              <h2>{{ welcomeTitle }}</h2>
              <p>{{ t("dashboard.welcomeDescription") }}</p>
            </div>
          </div>

          <div
            class="quick-actions"
            :aria-label="t('dashboard.quickActionsLabel')"
          >
            <RouterLink
              to="/citizen/nearby"
              class="quick-action tone-blue-action"
            >
              <MapPinned :size="18" />
              <span>
                <strong>{{ t("dashboard.nearbyIncidents") }}</strong>
                <small>{{ t("dashboard.nearbyIncidentsHelp") }}</small>
              </span>
              <ChevronRight :size="17" />
            </RouterLink>

            <RouterLink
              to="/citizen/my-reports"
              class="quick-action tone-purple-action"
            >
              <FileClock :size="18" />
              <span>
                <strong>{{ t("dashboard.myReports") }}</strong>
                <small>{{ t("dashboard.myReportsHelp") }}</small>
              </span>
              <ChevronRight :size="17" />
            </RouterLink>
          </div>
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
            <strong>{{ t("dashboard.refreshErrorTitle") }}</strong>
            <p>{{ t("dashboard.refreshErrorDescription") }}</p>
          </div>

          <button type="button" class="secondary-btn" @click="retryLoad">
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section
          class="overview-section"
          aria-labelledby="report-overview-title"
        >
          <div class="section-heading">
            <div class="section-heading-main">
              <div class="section-icon tone-red">
                <Activity :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("dashboard.accountOverview") }}
                </span>
                <h3 id="report-overview-title">
                  {{ t("dashboard.reportSummary") }}
                </h3>
                <p>{{ t("dashboard.reportSummaryHelp") }}</p>
              </div>
            </div>

            <span class="overview-note">
              <ShieldCheck :size="14" />
              {{ t("dashboard.officialStatus") }}
            </span>
          </div>

          <div
            class="stats"
            :aria-label="t('dashboard.reportSummaryValues')"
          >
            <article
              v-for="card in statCards"
              :key="card.key"
              class="stat-card"
            >
              <div class="stat-icon" :class="card.tone">
                <component :is="card.icon" :size="20" />
              </div>

              <div class="stat-copy">
                <span class="stat-label">{{ card.label }}</span>

                <!-- Only the unresolved API value is skeletonized. -->
                <strong v-if="!initialLoading">
                  {{ loadError ? "—" : card.value }}
                </strong>
                <span
                  v-else
                  class="skeleton value-skeleton"
                  :aria-label="`${t('common.loading')} ${card.label}`"
                ></span>

                <small>{{ card.help }}</small>
              </div>
            </article>
          </div>
        </section>

        <section class="card recent-card">
          <div class="section-head">
            <div class="section-title">
              <div class="section-icon tone-purple">
                <FileClock :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("dashboard.yourActivity") }}
                </span>
                <h3>{{ t("dashboard.recentReports") }}</h3>
                <p>{{ t("dashboard.recentReportsHelp") }}</p>
              </div>
            </div>

            <RouterLink
              to="/citizen/my-reports"
              class="section-link"
            >
              {{ t("common.viewAll") }}
              <ChevronRight :size="16" />
            </RouterLink>
          </div>

          <div class="reports-shell">
            <!--
              Real row/icon structure stays visible.
              Only report fields coming from the API use skeletons.
            -->
            <div
              v-if="initialLoading"
              class="reports"
              :aria-label="t('dashboard.loadingRecentReports')"
            >
              <article
                v-for="n in REPORTS_PER_PAGE"
                :key="`recent-loading-${n}`"
                class="report-row loading-report-row"
              >
                <div class="report-icon tone-gray">
                  <FileText :size="18" />
                </div>

                <div class="report-copy">
                  <span class="skeleton skeleton-ref"></span>
                  <span class="skeleton skeleton-title"></span>
                  <span class="skeleton skeleton-time"></span>
                </div>

                <span class="skeleton skeleton-status"></span>
                <ChevronRight
                  :size="16"
                  class="row-chevron muted-chevron"
                />
              </article>
            </div>

            <div v-else-if="loadError" class="section-error">
              <CircleAlert :size="30" />
              <strong>{{ t("dashboard.recentUnavailable") }}</strong>
              <p>{{ t("dashboard.recentUnavailableHelp") }}</p>
              <button type="button" class="secondary-btn" @click="retryLoad">
                <RefreshCw :size="16" />
                {{ t("common.retry") }}
              </button>
            </div>

            <div v-else-if="pagedRecent.length" class="reports">
              <RouterLink
                v-for="report in pagedRecent"
                :key="report.id"
                :to="`/citizen/my-reports/${report.id}`"
                class="report-row"
              >
                <div class="report-icon" :class="reportTone(report)">
                  <component :is="reportIcon(report)" :size="18" />
                </div>

                <div class="report-copy">
                  <span class="report-reference">
                    {{
                      report.reference_number ||
                      t("common.report")
                    }}
                  </span>

                  <strong>
                    {{
                      report.title ||
                      t("common.incidentReport")
                    }}
                  </strong>

                  <small>
                    {{
                      formatLocalizedDateTime(
                        report.submitted_at ||
                        report.original_reported_at,
                      )
                    }}
                  </small>
                </div>

                <span
                  class="status-pill"
                  :class="statusTone(report.verification_status)"
                >
                  {{ statusLabel(report.verification_status) }}
                </span>

                <ChevronRight :size="16" class="row-chevron" />
              </RouterLink>
            </div>

            <div v-else class="empty">
              <FileText :size="32" />
              <strong>{{ t("dashboard.noReports") }}</strong>
              <p>{{ t("dashboard.noReportsHelp") }}</p>
              <RouterLink to="/citizen/report">
                <Flame :size="15" />
                {{ t("dashboard.createReport") }}
              </RouterLink>
            </div>
          </div>

          <div
            v-if="!initialLoading && !loadError && recent.length"
            class="pagination"
            :aria-label="t('dashboard.paginationLabel')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("dashboard.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: recent.length,
                  })
                }}
              </span>
              <strong>
                {{
                  t("dashboard.pageOf", {
                    page: recentPage,
                    total: totalRecentPages,
                  })
                }}
              </strong>
            </div>

            <div class="page-controls">
              <button
                type="button"
                class="page-btn"
                :disabled="recentPage <= 1"
                :aria-label="t('dashboard.previousPageAria')"
                @click="changeRecentPage(recentPage - 1)"
              >
                <ChevronLeft :size="17" />
                <span>{{ t("common.previous") }}</span>
              </button>

              <div class="page-indicator" aria-hidden="true">
                <button
                  v-for="pageNumber in visiblePageNumbers"
                  :key="pageNumber"
                  type="button"
                  :class="{ active: pageNumber === recentPage }"
                  @click="changeRecentPage(pageNumber)"
                >
                  {{ pageNumber }}
                </button>
              </div>

              <button
                type="button"
                class="page-btn"
                :disabled="recentPage >= totalRecentPages"
                :aria-label="t('dashboard.nextPageAria')"
                @click="changeRecentPage(recentPage + 1)"
              >
                <span>{{ t("common.next") }}</span>
                <ChevronRight :size="17" />
              </button>
            </div>
          </div>
        </section>

        <section class="safety">
          <div class="safety-icon">
            <ShieldAlert :size="22" />
          </div>

          <div class="safety-copy">
            <strong>{{ t("dashboard.safetyTitle") }}</strong>
            <p>{{ t("dashboard.safetyDescription") }}</p>
          </div>

          <a href="tel:911" class="emergency-call">
            <PhoneCall :size="17" />
            {{ t("dashboard.call911") }}
          </a>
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
  Activity,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  FileClock,
  FileText,
  Flame,
  MapPinned,
  PhoneCall,
  RefreshCw,
  ShieldAlert,
  ShieldCheck,
  Siren,
  Wind,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useAuth } from "../composables/useAuth";
import { fetchCitizenDashboard } from "../services/dashboard";
import { subscribeUser } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const REPORTS_PER_PAGE = 4;

const dashboardMessages = {
  en: {
    "dashboard.title": "Citizen Dashboard",
    "dashboard.reportIncident": "Report Incident",
    "dashboard.portal": "BFP-Alert Citizen Portal",
    "dashboard.welcomeNamed": "Welcome back, {name}.",
    "dashboard.welcomeGeneric": "Stay informed. Report safely.",
    "dashboard.welcomeDescription":
      "Track your reports, review official BFP updates, and access emergency tools from one place.",
    "dashboard.quickActionsLabel": "Citizen quick actions",
    "dashboard.nearbyIncidents": "Nearby incidents",
    "dashboard.nearbyIncidentsHelp": "Verified BFP incidents near you",
    "dashboard.myReports": "My reports",
    "dashboard.myReportsHelp": "Review your reporting history",
    "dashboard.refreshErrorTitle": "Dashboard data could not be refreshed",
    "dashboard.refreshErrorDescription":
      "Your page remains available. Retry to load the latest report summary and activity.",
    "dashboard.accountOverview": "Account overview",
    "dashboard.reportSummary": "Report summary",
    "dashboard.reportSummaryHelp":
      "Your current reporting and verified-incident activity.",
    "dashboard.officialStatus": "Official BFP status",
    "dashboard.reportSummaryValues": "Report summary values",
    "dashboard.totalSubmitted": "Total submitted",
    "dashboard.totalSubmittedHelp": "All reports from your account",
    "dashboard.pendingVerification": "Pending verification",
    "dashboard.pendingVerificationHelp": "Waiting for BFP review",
    "dashboard.verifiedReports": "Verified reports",
    "dashboard.verifiedReportsHelp": "Reports confirmed by BFP",
    "dashboard.activeIncidents": "Active incidents",
    "dashboard.activeIncidentsHelp": "Official incidents still active",
    "dashboard.yourActivity": "Your activity",
    "dashboard.recentReports": "Recent reports",
    "dashboard.recentReportsHelp":
      "Your latest report activity. Four reports are shown per page.",
    "dashboard.loadingRecentReports": "Loading recent reports",
    "dashboard.recentUnavailable": "Recent reports unavailable",
    "dashboard.recentUnavailableHelp":
      "We could not load your latest report activity.",
    "dashboard.noReports": "No reports yet",
    "dashboard.noReportsHelp":
      "Your submitted and draft reports will appear here.",
    "dashboard.createReport": "Create a report",
    "dashboard.paginationLabel": "Recent reports pagination",
    "dashboard.showingRange": "Showing {start}–{end} of {total}",
    "dashboard.pageOf": "Page {page} of {total}",
    "dashboard.previousPageAria": "Previous recent reports page",
    "dashboard.nextPageAria": "Next recent reports page",
    "dashboard.safetyTitle": "Emergency safety comes first",
    "dashboard.safetyDescription":
      "Call 911 for immediate danger. Never delay evacuation or return to an unsafe area just to submit a BFP-Alert report.",
    "dashboard.call911": "Call 911",
    "dashboard.loadErrorFallback": "Dashboard data could not be loaded.",
  },

  fil: {
    "dashboard.title": "Dashboard ng Mamamayan",
    "dashboard.reportIncident": "Mag-ulat ng Insidente",
    "dashboard.portal": "BFP-Alert Portal ng Mamamayan",
    "dashboard.welcomeNamed": "Maligayang pagbabalik, {name}.",
    "dashboard.welcomeGeneric": "Maging handa. Mag-ulat nang ligtas.",
    "dashboard.welcomeDescription":
      "Subaybayan ang iyong mga ulat, tingnan ang opisyal na update ng BFP, at gamitin ang mga emergency tool sa iisang lugar.",
    "dashboard.quickActionsLabel": "Mabilisang aksyon ng mamamayan",
    "dashboard.nearbyIncidents": "Mga insidenteng malapit",
    "dashboard.nearbyIncidentsHelp": "Mga beripikadong insidente ng BFP na malapit sa iyo",
    "dashboard.myReports": "Aking mga ulat",
    "dashboard.myReportsHelp": "Tingnan ang kasaysayan ng iyong mga ulat",
    "dashboard.refreshErrorTitle": "Hindi na-refresh ang datos ng dashboard",
    "dashboard.refreshErrorDescription":
      "Magagamit pa rin ang pahina. Subukan muli upang makuha ang pinakabagong buod at aktibidad ng iyong mga ulat.",
    "dashboard.accountOverview": "Buod ng account",
    "dashboard.reportSummary": "Buod ng mga ulat",
    "dashboard.reportSummaryHelp":
      "Kasalukuyang kalagayan ng iyong mga ulat at beripikadong insidente.",
    "dashboard.officialStatus": "Opisyal na katayuan ng BFP",
    "dashboard.reportSummaryValues": "Mga bilang sa buod ng ulat",
    "dashboard.totalSubmitted": "Kabuuang naisumite",
    "dashboard.totalSubmittedHelp": "Lahat ng ulat mula sa iyong account",
    "dashboard.pendingVerification": "Naghihintay ng beripikasyon",
    "dashboard.pendingVerificationHelp": "Naghihintay ng pagsusuri ng BFP",
    "dashboard.verifiedReports": "Mga beripikadong ulat",
    "dashboard.verifiedReportsHelp": "Mga ulat na kinumpirma ng BFP",
    "dashboard.activeIncidents": "Aktibong insidente",
    "dashboard.activeIncidentsHelp": "Mga opisyal na insidenteng aktibo pa",
    "dashboard.yourActivity": "Iyong aktibidad",
    "dashboard.recentReports": "Mga kamakailang ulat",
    "dashboard.recentReportsHelp":
      "Pinakabagong aktibidad ng iyong mga ulat. Apat na ulat ang ipinapakita bawat pahina.",
    "dashboard.loadingRecentReports": "Naglo-load ng mga kamakailang ulat",
    "dashboard.recentUnavailable": "Hindi makuha ang mga kamakailang ulat",
    "dashboard.recentUnavailableHelp":
      "Hindi namin makuha ang pinakabagong aktibidad ng iyong mga ulat.",
    "dashboard.noReports": "Wala pang ulat",
    "dashboard.noReportsHelp":
      "Dito lalabas ang iyong mga naisumite at burador na ulat.",
    "dashboard.createReport": "Gumawa ng ulat",
    "dashboard.paginationLabel": "Paglipat ng pahina ng mga kamakailang ulat",
    "dashboard.showingRange": "Ipinapakita ang {start}–{end} sa {total}",
    "dashboard.pageOf": "Pahina {page} ng {total}",
    "dashboard.previousPageAria": "Nakaraang pahina ng mga kamakailang ulat",
    "dashboard.nextPageAria": "Susunod na pahina ng mga kamakailang ulat",
    "dashboard.safetyTitle": "Unahin ang kaligtasan sa emerhensiya",
    "dashboard.safetyDescription":
      "Tumawag sa 911 kapag may agarang panganib. Huwag ipagpaliban ang paglikas o bumalik sa mapanganib na lugar para lamang magsumite ng ulat sa BFP-Alert.",
    "dashboard.call911": "Tumawag sa 911",
    "dashboard.loadErrorFallback": "Hindi makuha ang datos ng dashboard.",
  },
};

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(dashboardMessages);
const { user } = useAuth();

const stats = reactive({});
const recent = ref([]);
const recentPage = ref(1);
const initialLoading = ref(true);
const loadError = ref(false);

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let off = null;

const firstName = computed(() => {
  const name = String(user.value?.name || "").trim();
  return name ? name.split(/\s+/)[0] : "";
});

const welcomeTitle = computed(() =>
  firstName.value
    ? t("dashboard.welcomeNamed", { name: firstName.value })
    : t("dashboard.welcomeGeneric"),
);

const statCards = computed(() => [
  {
    key: "total_reports",
    label: t("dashboard.totalSubmitted"),
    value: stats.total_reports ?? 0,
    icon: FileText,
    tone: "tone-purple",
    help: t("dashboard.totalSubmittedHelp"),
  },
  {
    key: "pending_verification",
    label: t("dashboard.pendingVerification"),
    value: stats.pending_verification ?? 0,
    icon: Clock3,
    tone: "tone-yellow",
    help: t("dashboard.pendingVerificationHelp"),
  },
  {
    key: "verified_reports",
    label: t("dashboard.verifiedReports"),
    value: stats.verified_reports ?? 0,
    icon: ShieldCheck,
    tone: "tone-green",
    help: t("dashboard.verifiedReportsHelp"),
  },
  {
    key: "active_incidents",
    label: t("dashboard.activeIncidents"),
    value: stats.active_incidents ?? 0,
    icon: Siren,
    tone: "tone-red",
    help: t("dashboard.activeIncidentsHelp"),
  },
]);

const totalRecentPages = computed(() =>
  Math.max(1, Math.ceil(recent.value.length / REPORTS_PER_PAGE)),
);

const pagedRecent = computed(() => {
  const start = (recentPage.value - 1) * REPORTS_PER_PAGE;
  return recent.value.slice(start, start + REPORTS_PER_PAGE);
});

const pageStart = computed(() =>
  recent.value.length
    ? (recentPage.value - 1) * REPORTS_PER_PAGE + 1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    recentPage.value * REPORTS_PER_PAGE,
    recent.value.length,
  ),
);

const visiblePageNumbers = computed(() => {
  const total = totalRecentPages.value;

  if (total <= 5) {
    return Array.from({ length: total }, (_, index) => index + 1);
  }

  const start = Math.max(
    1,
    Math.min(recentPage.value - 2, total - 4),
  );

  return Array.from({ length: 5 }, (_, index) => start + index);
});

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
  if (type.includes("chemical")) return CircleAlert;

  return Flame;
}

function reportTone(report) {
  const type = normalizedType(report);

  if (type.includes("smoke")) return "tone-blue";
  if (type.includes("chemical")) return "tone-orange";

  return "tone-red";
}

function normalizeStatus(status) {
  return String(status || "pending")
    .trim()
    .toLowerCase()
    .replaceAll("-", "_")
    .replaceAll(" ", "_");
}

function statusLabel(status) {
  return t(`status.${normalizeStatus(status)}`);
}

function statusTone(status) {
  return {
    draft: "status-gray",
    pending: "status-yellow",
    under_review: "status-blue",
    needs_information: "status-orange",
    verified: "status-green",
    rejected: "status-red",
    duplicate: "status-gray",
  }[normalizeStatus(status)] || "status-gray";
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

function changeRecentPage(pageNumber) {
  recentPage.value = Math.min(
    totalRecentPages.value,
    Math.max(1, pageNumber),
  );
}

function showLoadError(error) {
  Object.assign(notice, {
    open: true,
    variant: "error",
    title: t("dashboard.refreshErrorTitle"),
    message: firstApiError(
      error,
      t("dashboard.loadErrorFallback"),
    ),
  });
}

async function load({ silent = false } = {}) {
  if (!silent) {
    initialLoading.value = true;
  }

  try {
    const data = await fetchCitizenDashboard();

    Object.assign(stats, data.stats || {});
    recent.value = Array.isArray(data.recent_reports)
      ? data.recent_reports
      : [];

    recentPage.value = Math.min(
      recentPage.value,
      Math.max(
        1,
        Math.ceil(recent.value.length / REPORTS_PER_PAGE),
      ),
    );

    loadError.value = false;
  } catch (error) {
    loadError.value = true;

    /*
      Background/realtime refreshes keep already rendered content visible.
      They do not re-enter the initial skeleton state.
    */
    if (!silent || !recent.value.length) {
      showLoadError(error);
    }
  } finally {
    if (!silent) {
      initialLoading.value = false;
    }
  }
}

async function retryLoad() {
  await load({ silent: false });
}

onMounted(async () => {
  await load({ silent: false });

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
  width: min(1180px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.4rem clamp(1rem, 2.4vw, 1.65rem) 2rem;
}

.report-btn,
.quick-action,
.section-link,
.empty a,
.emergency-call,
.secondary-btn,
.page-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  font: inherit;
  text-decoration: none;
}

.report-btn {
  min-height: 2.5rem;
  padding: 0.58rem 0.8rem;
  border-radius: 0.65rem;
  background: #ff4444;
  color: #fff;
  font-size: var(--bfp-font-label);
  font-weight: 800;
}

.welcome-card,
.overview-section,
.card,
.safety,
.load-error {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.welcome-card {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(310px, 0.85fr);
  gap: 1rem;
  align-items: center;
  margin-bottom: 0.95rem;
  padding: 1.1rem;
  border-radius: 1rem;
}

.welcome-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.8rem;
}

.welcome-icon,
.stat-icon,
.section-icon,
.report-icon,
.safety-icon,
.load-error-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.welcome-icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.9rem;
}

.welcome-copy {
  min-width: 0;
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

.welcome-copy h2 {
  margin: 0.18rem 0 0.3rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
}

.welcome-copy p,
.section-heading p,
.section-head p,
.safety p,
.load-error p,
.empty p,
.section-error p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.quick-actions {
  display: grid;
  gap: 0.5rem;
  min-width: 0;
}

.quick-action {
  justify-content: flex-start;
  min-width: 0;
  padding: 0.72rem 0.78rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    background 0.18s ease;
}

.quick-action:hover {
  transform: translateY(-1px);
}

.quick-action > span {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
}

.quick-action strong {
  font-size: var(--bfp-font-label);
}

.quick-action small {
  overflow: hidden;
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.quick-action > svg:last-child {
  flex-shrink: 0;
  color: var(--text-tertiary);
}

.tone-blue-action:hover {
  border-color: rgba(37, 99, 235, 0.28);
  background: rgba(37, 99, 235, 0.045);
}

.tone-purple-action:hover {
  border-color: rgba(124, 58, 237, 0.28);
  background: rgba(124, 58, 237, 0.045);
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.7rem;
  align-items: center;
  margin-bottom: 0.95rem;
  padding: 0.78rem 0.85rem;
  border-color: rgba(220, 38, 38, 0.22);
  border-radius: 0.82rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin-top: 0.14rem;
}

.secondary-btn {
  min-height: 2.35rem;
  padding: 0.5rem 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.overview-section {
  margin-bottom: 0.95rem;
  padding: 1rem;
  border-radius: 1rem;
}

.section-heading,
.section-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.9rem;
  min-width: 0;
}

.section-heading {
  margin-bottom: 0.82rem;
}

.section-heading-main,
.section-title {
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

.section-heading h3,
.section-head h3 {
  margin: 0.1rem 0 0.18rem;
  font-size: var(--bfp-font-section);
}

.overview-note {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  flex-shrink: 0;
  padding: 0.34rem 0.55rem;
  border: 1px solid rgba(22, 163, 74, 0.18);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.07);
  color: #15803d;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.65rem;
}

.stat-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.68rem;
  padding: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
}

.stat-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
}

.stat-copy {
  min-width: 0;
}

.stat-label,
.stat-copy small {
  display: block;
  color: var(--text-tertiary);
}

.stat-label {
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.stat-copy strong {
  display: block;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-stat);
  line-height: 1.08;
}

.stat-copy small {
  overflow: hidden;
  margin-top: 0.16rem;
  font-size: var(--bfp-font-meta);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card {
  padding: 1rem;
  border-radius: 1rem;
}

.section-link {
  flex-shrink: 0;
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
}

.reports-shell {
  display: flex;
  min-height: 21.5rem;
  flex-direction: column;
  margin-top: 0.85rem;
}

.reports {
  display: grid;
  gap: 0.48rem;
}

.report-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.58rem;
  align-items: center;
  min-width: 0;
  min-height: 4.75rem;
  box-sizing: border-box;
  padding: 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.75rem;
  background: var(--bg-primary);
  color: inherit;
  text-decoration: none;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    background 0.18s ease;
}

.report-row:hover:not(.loading-report-row) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.28);
  background: rgba(255, 68, 68, 0.025);
}

.loading-report-row {
  cursor: default;
}

.report-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 0.7rem;
}

.report-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.report-reference {
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 820;
}

.report-copy strong {
  overflow: hidden;
  margin-top: 0.1rem;
  font-size: var(--bfp-font-label);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.report-copy small {
  margin-top: 0.16rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.status-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  max-width: 10rem;
  padding: 0.32rem 0.55rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  line-height: 1.2;
  text-align: center;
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

.row-chevron {
  color: var(--text-tertiary);
}

.muted-chevron {
  opacity: 0.35;
}

.empty,
.section-error {
  display: flex;
  min-height: 18.5rem;
  flex: 1;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.empty strong,
.section-error strong {
  margin-top: 0.45rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.empty a {
  margin-top: 0.6rem;
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
}

.section-error > svg {
  color: #dc2626;
}

.section-error .secondary-btn {
  margin-top: 0.6rem;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  margin-top: 0.75rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-light);
}

.page-summary {
  display: flex;
  min-width: 0;
  flex-direction: column;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.page-summary strong {
  margin-top: 0.1rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
}

.page-controls {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.page-btn {
  min-height: 2.25rem;
  padding: 0.45rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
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
  gap: 0.28rem;
}

.page-indicator button {
  display: inline-grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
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

.safety {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-top: 0.95rem;
  padding: 0.92rem 1rem;
  border-color: rgba(245, 158, 11, 0.25);
  border-radius: 0.92rem;
  background: rgba(245, 158, 11, 0.055);
}

.safety-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 0.75rem;
  background: rgba(217, 119, 6, 0.1);
  color: #d97706;
}

.safety-copy {
  min-width: 0;
  flex: 1;
}

.safety-copy strong {
  font-size: var(--bfp-font-label);
}

.emergency-call {
  flex-shrink: 0;
  min-height: 2.4rem;
  padding: 0.5rem 0.7rem;
  border: 1px solid #d97706;
  border-radius: 0.6rem;
  color: #b45309;
  font-size: var(--bfp-font-label);
  font-weight: 820;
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

.tone-gray {
  color: #64748b;
  background: rgba(100, 116, 139, 0.09);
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

.value-skeleton {
  width: 2.8rem;
  height: 1.6rem;
  margin-top: 0.2rem;
}

.skeleton-ref {
  width: 6.2rem;
  height: 0.6rem;
}

.skeleton-title {
  width: min(18rem, 74%);
  height: 0.82rem;
  margin-top: 0.32rem;
}

.skeleton-time {
  width: 7rem;
  height: 0.58rem;
  margin-top: 0.32rem;
}

.skeleton-status {
  width: 5.4rem;
  height: 1.6rem;
  border-radius: 999px;
}

.compact-ui .content {
  padding-top: 1rem;
}

.compact-ui .welcome-card,
.compact-ui .overview-section,
.compact-ui .card {
  padding: 0.82rem;
}

.compact-ui .report-row {
  min-height: 4.25rem;
  padding: 0.58rem;
}

.compact-ui .reports-shell {
  min-height: 19.5rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 980px) {
  .welcome-card {
    grid-template-columns: 1fr;
  }

  .quick-actions {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 760px) {
  .content {
    padding: 1rem;
  }

  .section-heading,
  .section-head,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .page-controls {
    width: 100%;
    justify-content: space-between;
  }

  .page-indicator {
    display: none;
  }
}

@media (max-width: 620px) {
  .welcome-main,
  .safety {
    align-items: flex-start;
  }

  .quick-actions,
  .stats {
    grid-template-columns: 1fr;
  }

  .safety {
    flex-direction: column;
  }

  .emergency-call {
    width: 100%;
  }

  .overview-note {
    align-self: flex-start;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }
}

@media (max-width: 480px) {
  .report-row {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  .status-pill,
  .report-row > .skeleton-status {
    grid-column: 2;
    justify-self: start;
  }

  .row-chevron {
    grid-column: 3;
    grid-row: 1 / 3;
  }

  .page-btn span {
    display: none;
  }
}
</style>
