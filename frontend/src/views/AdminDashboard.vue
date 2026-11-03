<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="dashboard-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('dashboard.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="refresh-btn"
            type="button"
            :disabled="refreshing"
            @click="loadDashboard({ manual: true })"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>{{
              refreshing ? t("dashboard.refreshing") : t("dashboard.refresh")
            }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section v-if="loadError" class="load-error" role="status">
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>

          <div>
            <strong>{{ t("dashboard.loadErrorTitle") }}</strong>
            <p>{{ loadError }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            :disabled="refreshing"
            @click="loadDashboard({ manual: true })"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="dashboard-hero">
          <div class="hero-copy">
            <span class="eyebrow">{{ roleLabel }}</span>
            <h1>{{ heroTitle }}</h1>
            <p>{{ heroDescription }}</p>

            <div class="hero-meta">
              <span
                class="status-chip"
                :class="realtimeAvailable ? 'status-live' : 'status-manual'"
              >
                <span class="status-dot"></span>
                {{
                  realtimeAvailable
                    ? t("dashboard.realtimeEnabled")
                    : t("dashboard.manualRefresh")
                }}
              </span>

              <span v-if="lastUpdated" class="meta-chip">
                <Clock3 :size="14" />
                {{ t("dashboard.updated", { time: formattedLastUpdated }) }}
              </span>

              <span class="meta-chip">
                <Map :size="14" />
                {{ mapViewLabel }}
              </span>
            </div>
          </div>

          <div class="hero-focus">
            <span class="focus-icon" :class="priorityFocus.tone">
              <component :is="priorityFocus.icon" :size="22" />
            </span>

            <div>
              <small>{{ t("dashboard.priorityFocus") }}</small>
              <strong>{{ priorityFocus.title }}</strong>
              <p>{{ priorityFocus.description }}</p>
            </div>

            <RouterLink :to="priorityFocus.to" class="focus-link">
              {{ priorityFocus.action }}
              <ChevronRight :size="16" />
            </RouterLink>
          </div>
        </section>

        <section
          class="stats-grid"
          :class="{ 'personnel-stats': isBfpPersonnel }"
          :aria-label="t('dashboard.statsAria')"
        >
          <RouterLink
            v-for="card in cards"
            :key="card.key"
            :to="card.to"
            class="stat-card"
          >
            <span class="stat-icon" :class="card.tone">
              <component :is="card.icon" :size="19" />
            </span>

            <span class="stat-copy">
              <span class="stat-label">{{ card.label }}</span>

              <strong v-if="!initialLoading">{{ card.value }}</strong>
              <span v-else class="skeleton stat-value-skeleton"></span>

              <small>{{ card.help }}</small>
            </span>

            <ChevronRight :size="15" class="stat-chevron" />
          </RouterLink>
        </section>

        <section class="workflow-panel">
          <div class="section-heading">
            <div>
              <span class="eyebrow">{{ t("dashboard.workflowEyebrow") }}</span>
              <h2>{{ t("dashboard.workflowTitle") }}</h2>
              <p>{{ t("dashboard.workflowHelp") }}</p>
            </div>
          </div>

          <div
            class="quick-actions"
            :class="{ 'personnel-actions': isBfpPersonnel }"
          >
            <RouterLink
              v-for="action in workflowActions"
              :key="action.to"
              :to="action.to"
              class="quick-action"
            >
              <span class="quick-icon" :class="action.tone">
                <component :is="action.icon" :size="18" />
              </span>

              <span>
                <strong>{{ action.label }}</strong>
                <small>{{ action.help }}</small>
              </span>

              <ChevronRight :size="16" />
            </RouterLink>
          </div>
        </section>

        <div class="operations-grid">
          <section class="panel map-panel">
            <div class="panel-head">
              <div class="panel-title">
                <span class="panel-icon tone-red">
                  <MapPinned :size="19" />
                </span>

                <div>
                  <span class="section-eyebrow">{{
                    t("dashboard.gisEyebrow")
                  }}</span>
                  <h2>{{ t("dashboard.mapTitle") }}</h2>
                  <p>{{ t("dashboard.mapHelp") }}</p>
                </div>
              </div>

              <div class="panel-actions">
                <span class="count-chip">
                  <Flame :size="14" />
                  {{
                    t("dashboard.activeCount", {
                      count: activeIncidents.length,
                    })
                  }}
                </span>

                <RouterLink to="/admin/incidents" class="panel-link">
                  {{ t("dashboard.openIncidents") }}
                  <ChevronRight :size="15" />
                </RouterLink>
              </div>
            </div>

            <div v-if="initialLoading" class="skeleton map-skeleton"></div>

            <div v-else class="map-wrap">
              <IncidentMap
                :incidents="activeIncidents"
                :map-view="defaultMapView"
              />

              <div v-if="!activeIncidents.length" class="map-empty-note">
                <ShieldCheck :size="17" />
                <span>
                  <strong>{{ t("dashboard.noActiveMapTitle") }}</strong>
                  <small>{{ t("dashboard.noActiveMapHelp") }}</small>
                </span>
              </div>
            </div>
          </section>

          <section class="panel queue-panel">
            <div v-if="isBfpPersonnel" class="queue-head">
              <span class="panel-icon tone-red queue-icon">
                <Flame :size="19" />
              </span>

              <div class="queue-heading-copy">
                <h2>{{ t("dashboard.activeIncidentsTitle") }}</h2>
                <p>{{ t("dashboard.activeIncidentsHelp") }}</p>
              </div>

              <div class="queue-actions">
                <span class="count-chip">
                  <Flame :size="14" />
                  {{
                    t("dashboard.activeCount", {
                      count: activeIncidents.length,
                    })
                  }}
                </span>

                <RouterLink to="/admin/incidents" class="panel-link queue-link">
                  {{ t("dashboard.openIncidents") }}
                  <ChevronRight :size="15" />
                </RouterLink>
              </div>
            </div>

            <div v-if="isBfpPersonnel" class="active-incident-content">
              <div v-if="initialLoading" class="queue-list">
                <article
                  v-for="n in 5"
                  :key="`active-incident-skeleton-${n}`"
                  class="report-row skeleton-row"
                >
                  <span class="report-row-icon tone-red">
                    <Flame :size="17" />
                  </span>
                  <span class="report-copy">
                    <span class="skeleton skeleton-ref"></span>
                    <span class="skeleton skeleton-title"></span>
                    <span class="skeleton skeleton-time"></span>
                  </span>
                  <span class="skeleton skeleton-status"></span>
                </article>
              </div>

              <div v-else-if="activeIncidents.length" class="queue-list">
                <RouterLink
                  v-for="incident in activeIncidents"
                  :key="incident.id"
                  :to="`/admin/incidents/${incident.id}`"
                  class="report-row"
                >
                  <span class="report-row-icon tone-red">
                    <Flame :size="17" />
                  </span>
                  <span class="report-copy">
                    <span>{{
                      incident.incident_number || t("dashboard.report")
                    }}</span>
                    <strong>{{
                      incident.title || t("dashboard.untitledIncident")
                    }}</strong>
                    <small>
                      {{
                        incident.station?.name ||
                        t("dashboard.stationNotAssigned")
                      }}
                      <span aria-hidden="true"> · </span>
                      {{
                        formatDateTime(
                          incident.updated_at || incident.verified_at,
                          locale,
                          t("dashboard.dateUnavailable"),
                        )
                      }}
                    </small>
                  </span>
                  <StatusBadge :status="incident.status" />
                  <ChevronRight :size="15" class="row-chevron" />
                </RouterLink>
              </div>

              <div v-else class="empty-state">
                <span class="empty-icon tone-green">
                  <ShieldCheck :size="28" />
                </span>
                <strong>{{ t("dashboard.noActiveIncidentsTitle") }}</strong>
                <p>{{ t("dashboard.noActiveIncidentsHelp") }}</p>
              </div>
            </div>

            <div v-else class="queue-head">
              <span class="panel-icon tone-orange queue-icon">
                <ClipboardCheck :size="19" />
              </span>

              <div class="queue-heading-copy">
                <h2>{{ queueTitle }}</h2>
                <p>{{ queueHelp }}</p>
              </div>

              <div class="queue-actions">
                <span class="count-chip">
                  <Clock3 :size="14" />
                  {{
                    t("dashboard.pendingCount", {
                      count: stats.pending_verification ?? 0,
                    })
                  }}
                </span>

                <RouterLink to="/admin/reports" class="panel-link queue-link">
                  {{ queueAction }}
                  <ChevronRight :size="15" />
                </RouterLink>
              </div>
            </div>

            <div
              v-if="!isBfpPersonnel && initialLoading"
              class="queue-list"
              :aria-label="t('dashboard.loadingQueue')"
            >
              <article
                v-for="n in 5"
                :key="`queue-skeleton-${n}`"
                class="report-row skeleton-row"
              >
                <span class="report-row-icon tone-orange">
                  <FileSearch :size="17" />
                </span>
                <span class="report-copy">
                  <span class="skeleton skeleton-ref"></span>
                  <span class="skeleton skeleton-title"></span>
                  <span class="skeleton skeleton-time"></span>
                </span>
                <span class="skeleton skeleton-status"></span>
              </article>
            </div>

            <div
              v-else-if="!isBfpPersonnel && recentReports.length"
              class="queue-list"
            >
              <RouterLink
                v-for="report in recentReports"
                :key="report.id"
                :to="`/admin/reports/${report.id}`"
                class="report-row"
              >
                <span class="report-row-icon tone-orange">
                  <FileSearch :size="17" />
                </span>

                <span class="report-copy">
                  <span>{{
                    report.reference_number || t("dashboard.report")
                  }}</span>
                  <strong>{{
                    report.title || t("dashboard.untitledReport")
                  }}</strong>
                  <small>
                    {{
                      formatDateTime(
                        report.submitted_at,
                        locale,
                        t("dashboard.dateUnavailable"),
                      )
                    }}
                  </small>
                </span>

                <StatusBadge :status="report.verification_status" />
                <ChevronRight :size="15" class="row-chevron" />
              </RouterLink>
            </div>

            <div v-else-if="!isBfpPersonnel" class="empty-state">
              <span class="empty-icon tone-green">
                <ClipboardCheck :size="28" />
              </span>
              <strong>{{ t("dashboard.emptyQueueTitle") }}</strong>
              <p>{{ t("dashboard.emptyQueueHelp") }}</p>
            </div>
          </section>
        </div>
      </main>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { RouterLink } from "vue-router";
import {
  Bell,
  BrainCircuit,
  Building2,
  CheckCircle2,
  ChevronRight,
  CircleAlert,
  ClipboardCheck,
  Clock3,
  FileSearch,
  Flame,
  Map,
  MapPinned,
  MessagesSquare,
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
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { DISPATCH_ROLES, ROLES, VERIFICATION_ROLES } from "../constants/roles";
import { fetchAdminDashboard } from "../services/dashboard";
import { fetchMySettings } from "../services/settings";
import { realtimeConfigured, subscribeOperations } from "../realtime/echo";
import { firstApiError, formatDateTime } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "dashboard.pageTitle": "BFP Operations Dashboard",
    "dashboard.refresh": "Refresh",
    "dashboard.refreshing": "Refreshing...",
    "dashboard.loadErrorTitle": "Dashboard data unavailable",
    "dashboard.loadErrorFallback":
      "Operational dashboard data could not be loaded.",
    "dashboard.realtimeEnabled": "Realtime updates enabled",
    "dashboard.manualRefresh": "Manual refresh mode",
    "dashboard.updated": "Updated {time}",
    "dashboard.priorityFocus": "Operational focus",
    "dashboard.statsAria": "Operational statistics",
    "dashboard.workflowEyebrow": "Response workflow",
    "dashboard.workflowTitle": "Continue to the next operational task",
    "dashboard.workflowHelp":
      "Shortcuts are prioritized for the responsibilities of your current BFP role.",
    "dashboard.gisEyebrow": "GIS operations",
    "dashboard.mapTitle": "Live incident map",
    "dashboard.mapHelp":
      "Verified active incidents are plotted from the operational incident data.",
    "dashboard.openIncidents": "Open incidents",
    "dashboard.activeCount": "{count} active",
    "dashboard.activeIncidentsTitle": "Your station's active incidents",
    "dashboard.activeIncidentsHelp":
      "Active incidents assigned to your municipal fire station.",
    "dashboard.untitledIncident": "Untitled incident",
    "dashboard.stationNotAssigned": "Station not assigned",
    "dashboard.pendingCount": "{count} pending",
    "dashboard.pendingCount": "{count} pending",
    "dashboard.noActiveMapTitle": "No active incident markers",
    "dashboard.noActiveMapHelp":
      "The map remains ready for the next verified incident.",
    "dashboard.loadingQueue": "Loading incoming report activity",
    "dashboard.report": "Report",
    "dashboard.untitledReport": "Untitled incident report",
    "dashboard.dateUnavailable": "Time unavailable",
    "dashboard.emptyQueueTitle": "No incoming reports",
    "dashboard.emptyQueueHelp":
      "There are no recent reports waiting in this dashboard queue.",
    "dashboard.streetMap": "Street map",
    "dashboard.terrainMap": "Terrain map",

    "dashboard.role.provincialAdmin": "Provincial BFP Administrator",
    "dashboard.role.operationsAdmin": "Provincial Operations Administrator",
    "dashboard.role.municipalAdmin": "Municipal/City BFP Administrator",
    "dashboard.role.personnel": "BFP Personnel",
    "dashboard.hero.provincial":
      "Keep the province-wide response picture under control",
    "dashboard.hero.provincialHelp":
      "Review verification workload, active incidents, dispatch activity, and operational readiness from one command view.",
    "dashboard.hero.operations":
      "Verify reports and move incidents into coordinated response",
    "dashboard.hero.operationsHelp":
      "Prioritize incoming reports, AI assessment, dispatch decisions, and live incident coordination.",
    "dashboard.hero.municipal":
      "Coordinate station readiness and active response",
    "dashboard.hero.municipalHelp":
      "Track station assignments, active incidents, available personnel, and communication needed for local response.",
    "dashboard.hero.personnel": "Stay focused on active incident response",
    "dashboard.hero.personnelHelp":
      "Monitor verified incidents, operational updates, communication, and the resources needed during response.",

    "dashboard.stat.active": "Active Incidents",
    "dashboard.stat.activeHelp": "Verified incidents still open",
    "dashboard.stat.pending": "Pending Verification",
    "dashboard.stat.pendingHelp": "Reports awaiting BFP review",
    "dashboard.stat.responding": "Responding",
    "dashboard.stat.respondingHelp": "Incidents with active response",
    "dashboard.stat.contained": "Contained",
    "dashboard.stat.containedHelp": "Incidents marked contained",
    "dashboard.stat.resolved": "Resolved",
    "dashboard.stat.resolvedHelp": "Completed incident records",
    "dashboard.stat.personnel": "Personnel",
    "dashboard.stat.personnelHelp": "Available operational personnel",

    "dashboard.queue.verifyEyebrow": "Report verification",
    "dashboard.queue.verifyTitle": "Verification queue",
    "dashboard.queue.verifyHelp":
      "Newest citizen and guest reports available for review and decision.",
    "dashboard.queue.verifyAction": "Review queue",
    "dashboard.queue.observeEyebrow": "Incoming reports",
    "dashboard.queue.observeTitle": "Report activity",
    "dashboard.queue.observeHelp":
      "Newest citizen and guest reports visible to your operational role.",
    "dashboard.queue.observeAction": "View reports",

    "dashboard.action.verify": "Report Verification",
    "dashboard.action.verifyHelp": "Review incoming citizen and guest reports",
    "dashboard.action.ai": "AI Assessments",
    "dashboard.action.aiHelp": "Review automated incident confidence results",
    "dashboard.action.dispatch": "Provincial Dispatch",
    "dashboard.action.dispatchHelp": "Coordinate station dispatch decisions",
    "dashboard.action.incidents": "Active Incidents",
    "dashboard.action.incidentsHelp": "Open the current incident response list",
    "dashboard.action.assignments": "Station Assignments",
    "dashboard.action.assignmentsHelp":
      "Accept dispatches and compose response teams",
    "dashboard.action.personnel": "Personnel",
    "dashboard.action.personnelHelp": "Review available station personnel",
    "dashboard.action.communication": "BFP Communication",
    "dashboard.action.communicationHelp":
      "Coordinate incident-related messages",
    "dashboard.action.notifications": "Notifications",
    "dashboard.action.notificationsHelp": "Review new operational notices",
    "dashboard.action.stations": "Station Readiness",
    "dashboard.action.stationsHelp": "Review station resources and readiness",

    "dashboard.focus.verification": "Clear the verification queue",
    "dashboard.focus.verificationHelp":
      "{count} report(s) currently require verification attention.",
    "dashboard.focus.dispatch": "Move verified incidents to dispatch",
    "dashboard.focus.dispatchHelp":
      "Use provincial dispatch to coordinate the next station response.",
    "dashboard.focus.assignment": "Review station assignments",
    "dashboard.focus.assignmentHelp":
      "Accept incoming dispatches and compose the local response team.",
    "dashboard.focus.response": "Monitor active incidents",
    "dashboard.focus.responseHelp":
      "{count} verified incident(s) are currently active.",
    "dashboard.focus.reviewReports": "Review incoming report activity",
    "dashboard.focus.reviewReportsHelp":
      "Stay aware of newly submitted reports while response work continues.",
    "dashboard.focus.open": "Open",
  },

  fil: {
    "dashboard.pageTitle": "BFP Operations Dashboard",
    "dashboard.refresh": "I-refresh",
    "dashboard.refreshing": "Nagre-refresh...",
    "dashboard.loadErrorTitle": "Hindi available ang dashboard data",
    "dashboard.loadErrorFallback":
      "Hindi ma-load ang operational dashboard data.",
    "dashboard.realtimeEnabled": "Naka-enable ang realtime updates",
    "dashboard.manualRefresh": "Manual refresh mode",
    "dashboard.updated": "Na-update {time}",
    "dashboard.priorityFocus": "Operational focus",
    "dashboard.statsAria": "Operational statistics",
    "dashboard.workflowEyebrow": "Response workflow",
    "dashboard.workflowTitle": "Magpatuloy sa susunod na operational task",
    "dashboard.workflowHelp":
      "Ang shortcuts ay naka-prioritize ayon sa responsibilidad ng kasalukuyang BFP role.",
    "dashboard.gisEyebrow": "GIS operations",
    "dashboard.mapTitle": "Live incident map",
    "dashboard.mapHelp":
      "Ang verified active incidents ay naka-plot mula sa operational incident data.",
    "dashboard.openIncidents": "Buksan ang incidents",
    "dashboard.activeCount": "{count} active",
    "dashboard.activeIncidentsTitle": "Mga active incident ng iyong station",
    "dashboard.activeIncidentsHelp":
      "Mga active incident na naka-assign sa iyong municipal fire station.",
    "dashboard.untitledIncident": "Insidente na walang pamagat",
    "dashboard.stationNotAssigned": "Wala pang naka-assign na station",
    "dashboard.noActiveMapTitle": "Walang active incident marker",
    "dashboard.noActiveMapHelp":
      "Handa ang mapa para sa susunod na verified incident.",
    "dashboard.loadingQueue": "Nilo-load ang incoming report activity",
    "dashboard.report": "Ulat",
    "dashboard.untitledReport": "Ulat ng insidente na walang pamagat",
    "dashboard.dateUnavailable": "Walang oras na available",
    "dashboard.emptyQueueTitle": "Walang incoming reports",
    "dashboard.emptyQueueHelp":
      "Walang recent reports na naghihintay sa dashboard queue.",
    "dashboard.streetMap": "Street map",
    "dashboard.terrainMap": "Terrain map",

    "dashboard.role.provincialAdmin": "Provincial BFP Administrator",
    "dashboard.role.operationsAdmin": "Provincial Operations Administrator",
    "dashboard.role.municipalAdmin": "Municipal/City BFP Administrator",
    "dashboard.role.personnel": "BFP Personnel",
    "dashboard.hero.provincial":
      "Panatilihing kontrolado ang province-wide response picture",
    "dashboard.hero.provincialHelp":
      "Suriin ang verification workload, active incidents, dispatch activity, at operational readiness sa iisang command view.",
    "dashboard.hero.operations":
      "I-verify ang reports at ilipat ang incidents sa coordinated response",
    "dashboard.hero.operationsHelp":
      "Unahin ang incoming reports, AI assessment, dispatch decisions, at live incident coordination.",
    "dashboard.hero.municipal":
      "I-coordinate ang station readiness at active response",
    "dashboard.hero.municipalHelp":
      "Subaybayan ang station assignments, active incidents, available personnel, at communication para sa local response.",
    "dashboard.hero.personnel":
      "Manatiling nakatuon sa active incident response",
    "dashboard.hero.personnelHelp":
      "Subaybayan ang verified incidents, operational updates, communication, at resources na kailangan sa response.",

    "dashboard.stat.active": "Active Incidents",
    "dashboard.stat.activeHelp": "Verified incidents na bukas pa",
    "dashboard.stat.pending": "Pending Verification",
    "dashboard.stat.pendingHelp": "Reports na naghihintay ng BFP review",
    "dashboard.stat.responding": "Responding",
    "dashboard.stat.respondingHelp": "Incidents na may active response",
    "dashboard.stat.contained": "Contained",
    "dashboard.stat.containedHelp": "Incidents na marked contained",
    "dashboard.stat.resolved": "Resolved",
    "dashboard.stat.resolvedHelp": "Kumpletong incident records",
    "dashboard.stat.personnel": "Personnel",
    "dashboard.stat.personnelHelp": "Available operational personnel",

    "dashboard.queue.verifyEyebrow": "Report verification",
    "dashboard.queue.verifyTitle": "Verification queue",
    "dashboard.queue.verifyHelp":
      "Pinakabagong citizen at guest reports na maaaring i-review at desisyunan.",
    "dashboard.queue.verifyAction": "Suriin ang queue",
    "dashboard.queue.observeEyebrow": "Incoming reports",
    "dashboard.queue.observeTitle": "Report activity",
    "dashboard.queue.observeHelp":
      "Pinakabagong citizen at guest reports na visible sa iyong operational role.",
    "dashboard.queue.observeAction": "Tingnan ang reports",

    "dashboard.action.verify": "Report Verification",
    "dashboard.action.verifyHelp":
      "Suriin ang incoming citizen at guest reports",
    "dashboard.action.ai": "AI Assessments",
    "dashboard.action.aiHelp":
      "Suriin ang automated incident confidence results",
    "dashboard.action.dispatch": "Provincial Dispatch",
    "dashboard.action.dispatchHelp":
      "I-coordinate ang station dispatch decisions",
    "dashboard.action.incidents": "Active Incidents",
    "dashboard.action.incidentsHelp":
      "Buksan ang kasalukuyang incident response list",
    "dashboard.action.assignments": "Station Assignments",
    "dashboard.action.assignmentsHelp":
      "Tanggapin ang dispatch at bumuo ng response team",
    "dashboard.action.personnel": "Personnel",
    "dashboard.action.personnelHelp": "Suriin ang available station personnel",
    "dashboard.action.communication": "BFP Communication",
    "dashboard.action.communicationHelp":
      "I-coordinate ang incident-related messages",
    "dashboard.action.notifications": "Notifications",
    "dashboard.action.notificationsHelp":
      "Suriin ang bagong operational notices",
    "dashboard.action.stations": "Station Readiness",
    "dashboard.action.stationsHelp":
      "Suriin ang station resources at readiness",

    "dashboard.focus.verification": "Linisin ang verification queue",
    "dashboard.focus.verificationHelp":
      "{count} report(s) ang kasalukuyang nangangailangan ng verification.",
    "dashboard.focus.dispatch": "Ilipat ang verified incidents sa dispatch",
    "dashboard.focus.dispatchHelp":
      "Gamitin ang provincial dispatch para i-coordinate ang susunod na station response.",
    "dashboard.focus.assignment": "Suriin ang station assignments",
    "dashboard.focus.assignmentHelp":
      "Tanggapin ang incoming dispatches at bumuo ng local response team.",
    "dashboard.focus.response": "Subaybayan ang active incidents",
    "dashboard.focus.responseHelp":
      "{count} verified incident(s) ang kasalukuyang active.",
    "dashboard.focus.reviewReports": "Suriin ang incoming report activity",
    "dashboard.focus.reviewReportsHelp":
      "Manatiling aware sa bagong reports habang nagpapatuloy ang response work.",
    "dashboard.focus.open": "Buksan",
  },
};

const { userRole } = useAuth();
const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);
const isBfpPersonnel = computed(() => userRole.value === ROLES.BFP_PERSONNEL);

const stats = reactive({});
const recentReports = ref([]);
const activeIncidents = ref([]);
const initialLoading = ref(true);
const refreshing = ref(false);
const loadError = ref("");
const lastUpdated = ref(null);
const defaultMapView = ref("street");

let unsubscribeOperations = null;
let realtimeTimer = null;
let refreshQueued = false;

const realtimeAvailable = computed(() => realtimeConfigured());

const canVerifyReports = computed(() =>
  VERIFICATION_ROLES.includes(userRole.value),
);

const canDispatch = computed(() => DISPATCH_ROLES.includes(userRole.value));

const isMunicipalAdministrator = computed(
  () => userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
);

const roleLabel = computed(() => {
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    return t("dashboard.role.provincialAdmin");
  }

  if (userRole.value === ROLES.PROVINCIAL_OPERATIONS_ADMIN) {
    return t("dashboard.role.operationsAdmin");
  }

  if (
    userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR ||
    userRole.value === ROLES.LEGACY_BFP_ADMINISTRATOR
  ) {
    return t("dashboard.role.municipalAdmin");
  }

  return t("dashboard.role.personnel");
});

const heroTitle = computed(() => {
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    return t("dashboard.hero.provincial");
  }
  if (userRole.value === ROLES.PROVINCIAL_OPERATIONS_ADMIN) {
    return t("dashboard.hero.operations");
  }
  if (isMunicipalAdministrator.value) {
    return t("dashboard.hero.municipal");
  }
  return t("dashboard.hero.personnel");
});

const heroDescription = computed(() => {
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    return t("dashboard.hero.provincialHelp");
  }
  if (userRole.value === ROLES.PROVINCIAL_OPERATIONS_ADMIN) {
    return t("dashboard.hero.operationsHelp");
  }
  if (isMunicipalAdministrator.value) {
    return t("dashboard.hero.municipalHelp");
  }
  return t("dashboard.hero.personnelHelp");
});

const formattedLastUpdated = computed(() =>
  lastUpdated.value
    ? new Intl.DateTimeFormat(locale.value, {
        hour: "numeric",
        minute: "2-digit",
      }).format(lastUpdated.value)
    : "",
);

const mapViewLabel = computed(() =>
  defaultMapView.value === "terrain"
    ? t("dashboard.terrainMap")
    : t("dashboard.streetMap"),
);

const cards = computed(() => [
  {
    key: "active",
    label: t("dashboard.stat.active"),
    value: stats.active_incidents ?? 0,
    icon: Flame,
    tone: "tone-red",
    help: t("dashboard.stat.activeHelp"),
    to: "/admin/incidents",
  },
  ...(isBfpPersonnel.value
    ? []
    : [
        {
          key: "pending",
          label: t("dashboard.stat.pending"),
          value: stats.pending_verification ?? 0,
          icon: Clock3,
          tone: "tone-yellow",
          help: t("dashboard.stat.pendingHelp"),
          to: "/admin/reports",
        },
      ]),
  {
    key: "responding",
    label: t("dashboard.stat.responding"),
    value: stats.responding_incidents ?? 0,
    icon: Siren,
    tone: "tone-orange",
    help: t("dashboard.stat.respondingHelp"),
    to: "/admin/incidents",
  },
  {
    key: "contained",
    label: t("dashboard.stat.contained"),
    value: stats.contained_incidents ?? 0,
    icon: ShieldCheck,
    tone: "tone-blue",
    help: t("dashboard.stat.containedHelp"),
    to: "/admin/incidents",
  },
  {
    key: "resolved",
    label: t("dashboard.stat.resolved"),
    value: stats.resolved_incidents ?? 0,
    icon: CheckCircle2,
    tone: "tone-green",
    help: t("dashboard.stat.resolvedHelp"),
    to: "/admin/records",
  },
  {
    key: "personnel",
    label: t("dashboard.stat.personnel"),
    value: stats.available_personnel ?? 0,
    icon: UsersRound,
    tone: "tone-purple",
    help: t("dashboard.stat.personnelHelp"),
    to: "/admin/personnel",
  },
]);

const workflowActions = computed(() => {
  if (canVerifyReports.value) {
    return [
      {
        to: "/admin/reports",
        label: t("dashboard.action.verify"),
        help: t("dashboard.action.verifyHelp"),
        icon: ClipboardCheck,
        tone: "tone-red",
      },
      {
        to: "/admin/ai-assessments",
        label: t("dashboard.action.ai"),
        help: t("dashboard.action.aiHelp"),
        icon: BrainCircuit,
        tone: "tone-purple",
      },
      {
        to: "/admin/dispatch",
        label: t("dashboard.action.dispatch"),
        help: t("dashboard.action.dispatchHelp"),
        icon: RadioTower,
        tone: "tone-orange",
      },
      {
        to: "/admin/incidents",
        label: t("dashboard.action.incidents"),
        help: t("dashboard.action.incidentsHelp"),
        icon: Flame,
        tone: "tone-blue",
      },
    ];
  }

  if (isMunicipalAdministrator.value) {
    return [
      {
        to: "/admin/station-assignments",
        label: t("dashboard.action.assignments"),
        help: t("dashboard.action.assignmentsHelp"),
        icon: Siren,
        tone: "tone-red",
      },
      {
        to: "/admin/incidents",
        label: t("dashboard.action.incidents"),
        help: t("dashboard.action.incidentsHelp"),
        icon: Flame,
        tone: "tone-orange",
      },
      {
        to: "/admin/personnel",
        label: t("dashboard.action.personnel"),
        help: t("dashboard.action.personnelHelp"),
        icon: UsersRound,
        tone: "tone-purple",
      },
      {
        to: "/admin/communication",
        label: t("dashboard.action.communication"),
        help: t("dashboard.action.communicationHelp"),
        icon: MessagesSquare,
        tone: "tone-blue",
      },
    ];
  }

  return [
    {
      to: "/admin/incidents",
      label: t("dashboard.action.incidents"),
      help: t("dashboard.action.incidentsHelp"),
      icon: Flame,
      tone: "tone-red",
    },
    {
      to: "/admin/communication",
      label: t("dashboard.action.communication"),
      help: t("dashboard.action.communicationHelp"),
      icon: MessagesSquare,
      tone: "tone-blue",
    },
    {
      to: "/admin/notifications",
      label: t("dashboard.action.notifications"),
      help: t("dashboard.action.notificationsHelp"),
      icon: Bell,
      tone: "tone-orange",
    },
    ...(isBfpPersonnel.value
      ? []
      : [
          {
            to: "/admin/stations",
            label: t("dashboard.action.stations"),
            help: t("dashboard.action.stationsHelp"),
            icon: Building2,
            tone: "tone-green",
          },
        ]),
  ];
});

const priorityFocus = computed(() => {
  const pending = Number(stats.pending_verification || 0);
  const active = Number(stats.active_incidents || 0);

  if (canVerifyReports.value && pending > 0) {
    return {
      title: t("dashboard.focus.verification"),
      description: t("dashboard.focus.verificationHelp", { count: pending }),
      action: t("dashboard.focus.open"),
      to: "/admin/reports",
      icon: ClipboardCheck,
      tone: "tone-red",
    };
  }

  if (canDispatch.value && active > 0) {
    return {
      title: t("dashboard.focus.dispatch"),
      description: t("dashboard.focus.dispatchHelp"),
      action: t("dashboard.focus.open"),
      to: "/admin/dispatch",
      icon: RadioTower,
      tone: "tone-orange",
    };
  }

  if (isMunicipalAdministrator.value) {
    return {
      title: t("dashboard.focus.assignment"),
      description: t("dashboard.focus.assignmentHelp"),
      action: t("dashboard.focus.open"),
      to: "/admin/station-assignments",
      icon: Siren,
      tone: "tone-orange",
    };
  }

  if (active > 0) {
    return {
      title: t("dashboard.focus.response"),
      description: t("dashboard.focus.responseHelp", { count: active }),
      action: t("dashboard.focus.open"),
      to: "/admin/incidents",
      icon: Flame,
      tone: "tone-red",
    };
  }

  if (isBfpPersonnel.value) {
    return {
      title: t("dashboard.focus.response"),
      description: t("dashboard.focus.responseHelp", { count: active }),
      action: t("dashboard.focus.open"),
      to: "/admin/incidents",
      icon: Flame,
      tone: "tone-red",
    };
  }

  return {
    title: t("dashboard.focus.reviewReports"),
    description: t("dashboard.focus.reviewReportsHelp"),
    action: t("dashboard.focus.open"),
    to: "/admin/reports",
    icon: FileSearch,
    tone: "tone-blue",
  };
});

const queueTitle = computed(() =>
  canVerifyReports.value
    ? t("dashboard.queue.verifyTitle")
    : t("dashboard.queue.observeTitle"),
);

const queueHelp = computed(() =>
  canVerifyReports.value
    ? t("dashboard.queue.verifyHelp")
    : t("dashboard.queue.observeHelp"),
);

const queueAction = computed(() =>
  canVerifyReports.value
    ? t("dashboard.queue.verifyAction")
    : t("dashboard.queue.observeAction"),
);

async function loadPersonalDashboardPreferences() {
  try {
    const data = await fetchMySettings();
    const selected = data?.settings?.default_map_view;
    defaultMapView.value = selected === "terrain" ? "terrain" : "street";
  } catch {
    defaultMapView.value = "street";
  }
}

async function loadDashboard({ manual = false, realtime = false } = {}) {
  if (refreshing.value) {
    if (realtime) refreshQueued = true;
    return;
  }

  refreshing.value = true;
  if (manual) loadError.value = "";

  try {
    const data = await fetchAdminDashboard();

    for (const key of Object.keys(stats)) {
      delete stats[key];
    }

    Object.assign(stats, data?.stats || {});
    recentReports.value = Array.isArray(data?.recent_reports)
      ? data.recent_reports.slice(0, 5)
      : [];
    activeIncidents.value = Array.isArray(data?.active_incidents)
      ? data.active_incidents
      : [];

    lastUpdated.value = new Date();
    loadError.value = "";
  } catch (error) {
    loadError.value = firstApiError(error, t("dashboard.loadErrorFallback"));
  } finally {
    initialLoading.value = false;
    refreshing.value = false;

    if (refreshQueued) {
      refreshQueued = false;
      scheduleRealtimeRefresh();
    }
  }
}

function scheduleRealtimeRefresh() {
  if (realtimeTimer) {
    clearTimeout(realtimeTimer);
  }

  realtimeTimer = window.setTimeout(() => {
    realtimeTimer = null;
    loadDashboard({ realtime: true });
  }, 500);
}

onMounted(async () => {
  await Promise.all([loadDashboard(), loadPersonalDashboardPreferences()]);

  unsubscribeOperations = subscribeOperations({
    onReport: scheduleRealtimeRefresh,
    onIncident: scheduleRealtimeRefresh,
  });
});

onBeforeUnmount(() => {
  if (realtimeTimer) {
    clearTimeout(realtimeTimer);
  }

  unsubscribeOperations?.();
});
</script>

<style scoped>
.dashboard-page {
  display: flex;
  width: 100%;
  min-width: 0;
  min-height: 100vh;
  flex-direction: column;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1320px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.25rem clamp(1rem, 2.4vw, 1.6rem) 2rem;
}

.refresh-btn,
.secondary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  min-height: 2.35rem;
  padding: 0.5rem 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.refresh-btn:hover:not(:disabled),
.secondary-btn:hover:not(:disabled) {
  border-color: rgba(255, 68, 68, 0.28);
  background: var(--bg-primary);
}

.refresh-btn:disabled,
.secondary-btn:disabled {
  opacity: 0.52;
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

.dashboard-hero,
.workflow-panel,
.panel,
.stat-card {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.dashboard-hero {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(min(100%, 390px), 0.65fr);
  gap: 0.85rem;
  align-items: stretch;
  padding: 1rem;
  border-radius: 1rem;
}

.hero-copy {
  min-width: 0;
  padding: 0.16rem 0.12rem;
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

.hero-copy h1 {
  max-width: 760px;
  margin: 0.46rem 0 0.3rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.17;
  overflow-wrap: anywhere;
}

.hero-copy > p {
  max-width: 800px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.hero-meta {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
  margin-top: 0.72rem;
}

.status-chip,
.meta-chip,
.count-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  min-height: 1.9rem;
  padding: 0.3rem 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.status-live {
  border-color: rgba(22, 163, 74, 0.2);
  background: rgba(22, 163, 74, 0.06);
  color: #15803d;
}

.status-manual {
  border-color: rgba(202, 138, 4, 0.2);
  background: rgba(202, 138, 4, 0.06);
  color: #a16207;
}

.status-dot {
  width: 0.46rem;
  height: 0.46rem;
  border-radius: 50%;
  background: currentColor;
}

.status-live .status-dot {
  box-shadow: 0 0 0 0.18rem color-mix(in srgb, currentColor 15%, transparent);
}

.hero-focus {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.58rem;
  align-items: start;
  min-width: 0;
  padding: 0.78rem;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
}

.focus-icon {
  display: grid;
  width: 2.6rem;
  height: 2.6rem;
  place-items: center;
  border-radius: 0.72rem;
}

.hero-focus > div {
  min-width: 0;
}

.hero-focus small {
  display: block;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.hero-focus strong {
  display: block;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.hero-focus p {
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.focus-link {
  grid-column: 2;
  display: inline-flex;
  width: fit-content;
  align-items: center;
  gap: 0.22rem;
  margin-top: 0.2rem;
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  text-decoration: none;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.62rem;
  margin-top: 0.75rem;
}

.stats-grid.personnel-stats {
  grid-template-columns: repeat(5, minmax(0, 1fr));
}

.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  border-radius: 0.78rem;
  color: inherit;
  text-decoration: none;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.stat-card:hover {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.2);
  box-shadow: var(--shadow-md);
}

.stat-icon,
.panel-icon,
.report-row-icon,
.quick-icon,
.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.stat-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 0.68rem;
}

.stat-copy {
  min-width: 0;
}

.stat-label,
.stat-copy small {
  display: block;
}

.stat-label {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 780;
  line-height: 1.25;
}

.stat-copy strong {
  display: block;
  margin-top: 0.1rem;
  font-size: var(--bfp-font-stat);
  line-height: 1.04;
}

.stat-copy small {
  overflow: hidden;
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stat-chevron {
  color: var(--text-tertiary);
}

.workflow-panel {
  margin-top: 0.75rem;
  padding: 0.82rem;
  border-radius: 0.88rem;
}

.section-heading h2 {
  margin: 0.12rem 0 0.15rem;
  font-size: var(--bfp-font-section);
}

.section-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.quick-actions {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.52rem;
  margin-top: 0.65rem;
}

.quick-actions.personnel-actions {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.quick-action {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.48rem;
  align-items: center;
  min-width: 0;
  padding: 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: inherit;
  text-decoration: none;
}

.quick-action:hover {
  border-color: rgba(255, 68, 68, 0.22);
}

.quick-icon {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 0.62rem;
}

.quick-action > span:nth-child(2) {
  min-width: 0;
}

.quick-action strong,
.quick-action small {
  display: block;
}

.quick-action strong {
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.quick-action small {
  margin-top: 0.08rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.3;
}

.quick-action > svg {
  color: var(--text-tertiary);
}

.operations-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.32fr) minmax(390px, 0.82fr);
  gap: 0.75rem;
  align-items: start;
  margin-top: 0.75rem;
}

.panel {
  min-width: 0;
  padding: 0.82rem;
  border-radius: 0.88rem;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  margin-bottom: 0.68rem;
}

.panel-title {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.5rem;
}

.panel-title > div:last-child {
  min-width: 0;
}

.panel-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 0.68rem;
}

.panel-head h2 {
  margin: 0.08rem 0 0.13rem;
  font-size: var(--bfp-font-section);
}

.panel-head p {
  max-width: 650px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.queue-panel {
  container-type: inline-size;
}

.queue-head {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  grid-template-areas:
    "icon title actions"
    "icon description actions";
  column-gap: 0.5rem;
  row-gap: 0.1rem;
  align-items: center;
  min-width: 0;
  margin-bottom: 0.58rem;
  padding-bottom: 0.58rem;
  border-bottom: 1px solid var(--border-light);
}

.queue-icon {
  grid-area: icon;
  align-self: center;
}

.queue-heading-copy {
  display: contents;
}

.queue-heading-copy h2 {
  grid-area: title;
  min-width: 0;
  margin: 0;
  font-size: var(--bfp-font-section);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.queue-heading-copy p {
  grid-area: description;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.32;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.queue-actions {
  grid-area: actions;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.32rem;
  flex-shrink: 0;
}

.queue-actions .count-chip,
.queue-link {
  min-height: 1.85rem;
  padding-block: 0.25rem;
  white-space: nowrap;
}

.queue-link {
  border: 1px solid rgba(255, 68, 68, 0.14);
  background: rgba(255, 68, 68, 0.045);
}

/* The queue adapts to its own panel width, not just the viewport width. */
@container (max-width: 500px) {
  .queue-head {
    grid-template-columns: auto minmax(0, 1fr);
    grid-template-areas:
      "icon title"
      "icon description"
      "actions actions";
    row-gap: 0.1rem;
  }

  .queue-actions {
    width: 100%;
    margin-top: 0.3rem;
    padding-top: 0.42rem;
    border-top: 1px solid var(--border-light);
    justify-content: space-between;
  }
}

@container (max-width: 390px) {
  .queue-heading-copy p {
    display: none;
  }

  .queue-head {
    grid-template-areas:
      "icon title"
      "actions actions";
  }

  .queue-actions .count-chip,
  .queue-link {
    min-height: 1.75rem;
    padding-inline: 0.38rem;
    font-size: 0.64rem;
  }
}

.panel-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.35rem;
  flex-wrap: wrap;
  flex-shrink: 0;
}

.panel-link {
  display: inline-flex;
  min-height: 1.9rem;
  align-items: center;
  gap: 0.2rem;
  padding: 0.28rem 0.42rem;
  border-radius: 0.5rem;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 820;
  text-decoration: none;
}

.panel-link:hover {
  background: rgba(255, 68, 68, 0.06);
}

.map-wrap {
  position: relative;
  min-width: 0;
}

.map-wrap :deep(.incident-map-shell) {
  border-radius: 0.72rem;
}

.map-wrap :deep(.incident-map-canvas),
.map-wrap :deep(.incident-map-skeleton) {
  height: 430px;
}

.map-empty-note {
  position: absolute;
  top: 0.7rem;
  left: 50%;
  z-index: 25;
  display: flex;
  width: min(330px, calc(100% - 1.4rem));
  align-items: flex-start;
  gap: 0.42rem;
  padding: 0.55rem 0.6rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: color-mix(in srgb, var(--bg-secondary) 94%, transparent);
  color: #16a34a;
  box-shadow: var(--shadow-sm);
  transform: translateX(-50%);
  backdrop-filter: blur(10px);
}

.map-empty-note > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
}

.map-empty-note span {
  min-width: 0;
}

.map-empty-note strong,
.map-empty-note small {
  display: block;
}

.map-empty-note strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-meta);
}

.map-empty-note small {
  margin-top: 0.05rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.3;
}

.queue-list {
  display: grid;
  gap: 0.38rem;
}

.report-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.48rem;
  align-items: center;
  min-width: 0;
  padding: 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.66rem;
  background: var(--bg-primary);
  color: inherit;
  text-decoration: none;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease;
}

.report-row:hover:not(.skeleton-row) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.26);
}

.report-row-icon {
  width: 2.15rem;
  height: 2.15rem;
  border-radius: 0.62rem;
}

.report-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.report-copy > span:not(.skeleton) {
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 820;
}

.report-copy strong {
  display: -webkit-box;
  overflow: hidden;
  margin-top: 0.06rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.28;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.report-copy small {
  margin-top: 0.1rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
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
  padding: 1.1rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.7rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.empty-icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.82rem;
}

.empty-state strong {
  margin-top: 0.48rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.empty-state p {
  max-width: 320px;
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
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
  border-radius: 0.46rem;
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
  animation: dashboard-shimmer 1.2s infinite;
}

.stat-value-skeleton {
  width: 2.6rem;
  height: 1.4rem;
  margin-top: 0.14rem;
}

.map-skeleton {
  width: 100%;
  height: 430px;
  border-radius: 0.72rem;
}

.skeleton-ref {
  width: 5.4rem;
  height: 0.48rem;
}
.skeleton-title {
  width: 82%;
  height: 0.72rem;
  margin-top: 0.28rem;
}
.skeleton-time {
  width: 6.4rem;
  height: 0.48rem;
  margin-top: 0.26rem;
}
.skeleton-status {
  width: 4.5rem;
  height: 1.45rem;
  border-radius: 999px;
}

.spinning {
  animation: dashboard-spin 0.8s linear infinite;
}

@keyframes dashboard-spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes dashboard-shimmer {
  to {
    transform: translateX(100%);
  }
}

.dashboard-page.compact-ui .page-content {
  padding-top: 0.9rem;
}

.dashboard-page.compact-ui .dashboard-hero,
.dashboard-page.compact-ui .workflow-panel,
.dashboard-page.compact-ui .panel {
  padding: 0.7rem;
}

.dashboard-page.compact-ui .stat-card,
.dashboard-page.compact-ui .quick-action,
.dashboard-page.compact-ui .report-row {
  padding: 0.5rem;
}

@media (max-width: 1180px) {
  .stats-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .stats-grid.personnel-stats {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .quick-actions {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .quick-actions.personnel-actions {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .operations-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .dashboard-hero {
    grid-template-columns: 1fr;
  }

  .hero-focus {
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
  }

  .focus-link {
    grid-column: 3;
    grid-row: 1;
    align-self: center;
    margin-top: 0;
  }
}

@media (max-width: 700px) {
  .page-content {
    padding: 1rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .stats-grid.personnel-stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .panel-head {
    align-items: flex-start;
    flex-direction: column;
  }

  .panel-actions {
    width: 100%;
    justify-content: space-between;
  }
}

@media (max-width: 520px) {
  .page-content {
    padding: 0.8rem;
  }

  .dashboard-hero,
  .workflow-panel,
  .panel {
    padding: 0.72rem;
  }

  .hero-focus {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .focus-link {
    grid-column: 2;
    grid-row: auto;
    margin-top: 0.15rem;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.46rem;
  }

  .quick-actions {
    grid-template-columns: 1fr;
  }

  .quick-actions.personnel-actions {
    grid-template-columns: 1fr;
  }

  .stat-card {
    grid-template-columns: auto minmax(0, 1fr);
    gap: 0.42rem;
    padding: 0.58rem;
  }

  .stat-icon {
    width: 2rem;
    height: 2rem;
    border-radius: 0.58rem;
  }

  .stat-label {
    font-size: 0.66rem;
    line-height: 1.16;
  }

  .stat-copy strong {
    margin-top: 0.06rem;
    font-size: 1.28rem;
  }

  .stat-copy small,
  .stat-chevron {
    display: none;
  }

  .report-row {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  .report-row > :deep(.status-badge) {
    grid-column: 2;
    justify-self: start;
    margin-top: 0.12rem;
  }

  .row-chevron {
    grid-column: 3;
    grid-row: 1 / 3;
  }

  .map-wrap :deep(.incident-map-canvas),
  .map-wrap :deep(.incident-map-skeleton),
  .map-skeleton {
    height: 360px;
  }
}

@media (max-width: 360px) {
  .page-content {
    padding: 0.65rem;
  }

  .stats-grid {
    gap: 0.38rem;
  }

  .stat-card {
    gap: 0.34rem;
    padding: 0.48rem;
  }

  .stat-icon {
    width: 1.85rem;
    height: 1.85rem;
  }

  .stat-label {
    font-size: 0.6rem;
  }

  .stat-copy strong {
    font-size: 1.15rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .dashboard-page *,
  .dashboard-page *::before,
  .dashboard-page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
