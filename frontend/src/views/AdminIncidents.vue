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
        :title="t('incidents.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn"
            type="button"
            :disabled="refreshing || initialLoading"
            @click="loadIncidents({ manual: true })"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>
              {{
                refreshing ? t("incidents.refreshing") : t("incidents.refresh")
              }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <span class="intro-icon">
            <Siren :size="24" />
          </span>

          <div class="intro-copy">
            <span class="eyebrow">{{ t("incidents.eyebrow") }}</span>
            <h1>{{ t("incidents.title") }}</h1>
            <p>{{ t("incidents.help") }}</p>
          </div>

          <div class="sync-state">
            <span class="sync-dot"></span>
            <div>
              <span>{{ t("incidents.realtime") }}</span>
              <strong>{{ t("incidents.connected") }}</strong>
            </div>
          </div>
        </section>

        <section class="stats-grid" :aria-label="t('incidents.summaryAria')">
          <button
            v-for="card in cards"
            :key="card.key"
            type="button"
            class="stat-card"
            :class="[card.key, { active: filters.status === card.key }]"
            :aria-pressed="filters.status === card.key"
            @click="setStatus(card.key)"
          >
            <span class="stat-icon" :class="card.key">
              <component :is="card.icon" :size="17" />
            </span>

            <span class="stat-copy">
              <small>{{ card.label }}</small>
              <strong v-if="!initialLoading">{{ card.value }}</strong>
              <span v-else class="skeleton stat-skeleton"></span>
            </span>

            <CheckCircle2
              v-if="filters.status === card.key"
              :size="14"
              class="active-check"
            />
          </button>
        </section>

        <section class="workspace-card">
          <header class="workspace-head">
            <div class="workspace-title">
              <span class="workspace-icon">
                <SlidersHorizontal :size="18" />
              </span>

              <div>
                <span class="eyebrow">{{
                  t("incidents.workspaceEyebrow")
                }}</span>
                <h2>{{ t("incidents.workspaceTitle") }}</h2>
                <p>{{ t("incidents.workspaceHelp") }}</p>
              </div>
            </div>

            <div class="workspace-count">
              <span
                v-if="initialLoading"
                class="skeleton count-skeleton"
              ></span>
              <template v-else>
                {{
                  t(
                    meta.total === 1
                      ? "incidents.resultOne"
                      : "incidents.results",
                    { count: meta.total },
                  )
                }}
              </template>
            </div>
          </header>

          <div class="filters">
            <label class="filter-control search-control">
              <Search :size="16" />
              <input
                v-model="filters.search"
                type="search"
                :placeholder="t('incidents.searchPlaceholder')"
                :aria-label="t('incidents.searchAria')"
                @input="scheduleSearch"
                @keyup.enter="applyFilterChange"
              />

              <LoaderCircle
                v-if="searching"
                :size="15"
                class="spinning search-spinner"
              />

              <button
                v-else-if="filters.search"
                type="button"
                class="clear-search"
                :aria-label="t('incidents.clearSearch')"
                @click="clearSearch"
              >
                <X :size="14" />
              </button>
            </label>

            <label class="filter-control select-control">
              <Activity :size="15" />
              <select
                v-model="filters.status"
                :aria-label="t('incidents.statusFilterAria')"
                @change="applyFilterChange"
              >
                <option value="">{{ t("incidents.allStatuses") }}</option>
                <option value="verified">{{ t("status.verified") }}</option>
                <option value="assigned">{{ t("status.assigned") }}</option>
                <option value="responding">{{ t("status.responding") }}</option>
                <option value="on_scene">{{ t("status.on_scene") }}</option>
                <option value="contained">{{ t("status.contained") }}</option>
                <option value="resolved">{{ t("status.resolved") }}</option>
                <option value="cancelled">{{ t("status.cancelled") }}</option>
              </select>
            </label>

            <label class="filter-control select-control">
              <Gauge :size="15" />
              <select
                v-model="filters.priority"
                :aria-label="t('incidents.priorityFilterAria')"
                @change="applyFilterChange"
              >
                <option value="">{{ t("incidents.allPriorities") }}</option>
                <option value="critical">{{ t("priority.critical") }}</option>
                <option value="high">{{ t("priority.high") }}</option>
                <option value="medium">{{ t("priority.medium") }}</option>
                <option value="low">{{ t("priority.low") }}</option>
              </select>
            </label>

            <button
              v-if="hasActiveFilters"
              type="button"
              class="reset-button"
              @click="clearFilters"
            >
              <RotateCcw :size="14" />
              <span>{{ t("incidents.reset") }}</span>
            </button>
          </div>
        </section>

        <section class="map-card">
          <header class="section-head">
            <div class="section-title">
              <span class="section-icon map-tone">
                <MapPinned :size="18" />
              </span>

              <div>
                <span class="eyebrow">{{ t("incidents.mapEyebrow") }}</span>
                <h2>{{ t("incidents.mapTitle") }}</h2>
                <p>{{ t("incidents.mapHelp") }}</p>
              </div>
            </div>

            <span class="map-count">
              <MapPin :size="13" />
              {{
                t(
                  incidents.length === 1
                    ? "incidents.mapPinOne"
                    : "incidents.mapPins",
                  { count: incidents.length },
                )
              }}
            </span>
          </header>

          <div v-if="initialLoading" class="map-loading">
            <span class="skeleton map-placeholder"></span>
          </div>

          <IncidentMap
            v-else
            :incidents="incidents"
            :show-popup-action="true"
            :popup-action-label="t('incidents.openCommand')"
            @select="open"
          />
        </section>

        <section class="list-card">
          <header class="section-head list-heading">
            <div class="section-title">
              <span class="section-icon list-tone">
                <ListChecks :size="18" />
              </span>

              <div>
                <span class="eyebrow">{{ t("incidents.listEyebrow") }}</span>
                <h2>{{ t("incidents.listTitle") }}</h2>
                <p>{{ t("incidents.listHelp") }}</p>
              </div>
            </div>

            <span v-if="refreshing && !initialLoading" class="refresh-state">
              <LoaderCircle :size="13" class="spinning" />
              {{ t("incidents.updating") }}
            </span>
          </header>

          <div class="incident-list">
            <template v-if="initialLoading">
              <article
                v-for="n in 6"
                :key="`incident-skeleton-${n}`"
                class="incident-row skeleton-row"
              >
                <span class="skeleton marker-skeleton"></span>
                <div class="incident-main">
                  <span class="skeleton line ref-skeleton"></span>
                  <span class="skeleton line title-skeleton"></span>
                  <span class="skeleton line meta-skeleton"></span>
                </div>
                <span class="skeleton action-skeleton"></span>
              </article>
            </template>

            <template v-else-if="loadError">
              <div class="state-panel error-state">
                <span class="state-icon error-tone">
                  <CircleAlert :size="25" />
                </span>
                <div>
                  <h3>{{ t("incidents.loadErrorTitle") }}</h3>
                  <p>{{ loadError }}</p>
                  <button
                    type="button"
                    class="state-action"
                    @click="loadIncidents({ manual: true })"
                  >
                    <RefreshCw :size="14" />
                    {{ t("common.retry") }}
                  </button>
                </div>
              </div>
            </template>

            <template v-else-if="incidents.length">
              <article
                v-for="incident in incidents"
                :key="incident.id"
                class="incident-row"
                tabindex="0"
                role="button"
                @click="open(incident)"
                @keyup.enter="open(incident)"
                @keyup.space.prevent="open(incident)"
              >
                <span
                  class="incident-marker"
                  :class="incident.status || 'verified'"
                >
                  <component
                    :is="incidentStatusIcon(incident.status)"
                    :size="18"
                  />
                </span>

                <div class="incident-main">
                  <div class="incident-topline">
                    <span class="incident-reference">
                      {{
                        incident.incident_number ||
                        t("incidents.incidentFallback")
                      }}
                    </span>

                    <span
                      class="status-pill"
                      :class="incident.status || 'verified'"
                    >
                      {{ statusLabel(incident.status) }}
                    </span>

                    <span
                      v-if="incident.priority"
                      class="priority-pill"
                      :class="incident.priority"
                    >
                      <Gauge :size="11" />
                      {{ priorityLabel(incident.priority) }}
                    </span>
                  </div>

                  <h3>{{ incident.title || t("incidents.untitled") }}</h3>

                  <div class="incident-meta">
                    <span>
                      <MapPin :size="13" />
                      {{ incidentLocation(incident) }}
                    </span>

                    <span>
                      <Building2 :size="13" />
                      {{
                        incident.station?.name ||
                        t("incidents.stationNotAssigned")
                      }}
                    </span>

                    <span>
                      <Clock3 :size="13" />
                      {{
                        formatUiDate(
                          incident.updated_at || incident.verified_at,
                        )
                      }}
                    </span>
                  </div>
                </div>

                <button
                  type="button"
                  class="open-button"
                  @click.stop="open(incident)"
                >
                  <span>{{ t("incidents.open") }}</span>
                  <ChevronRight :size="15" />
                </button>
              </article>
            </template>

            <div v-else class="state-panel empty-state">
              <span class="state-icon empty-tone">
                <Siren :size="26" />
              </span>
              <div>
                <h3>{{ t("incidents.emptyTitle") }}</h3>
                <p>
                  {{
                    hasActiveFilters
                      ? t("incidents.emptyFiltered")
                      : t("incidents.emptyHelp")
                  }}
                </p>
                <button
                  v-if="hasActiveFilters"
                  type="button"
                  class="state-action"
                  @click="clearFilters"
                >
                  <RotateCcw :size="14" />
                  {{ t("incidents.clearFilters") }}
                </button>
              </div>
            </div>
          </div>

          <footer
            v-if="!initialLoading && !loadError && meta.last_page > 1"
            class="pagination"
          >
            <button
              type="button"
              :disabled="meta.current_page <= 1 || refreshing"
              @click="goToPage(meta.current_page - 1)"
            >
              <ChevronLeft :size="15" />
              <span>{{ t("common.previous") }}</span>
            </button>

            <div class="page-status">
              <strong>
                {{
                  t("incidents.pageOf", {
                    page: meta.current_page,
                    pages: meta.last_page,
                  })
                }}
              </strong>
              <span>
                {{
                  t("incidents.showingRange", {
                    start: rangeStart,
                    end: rangeEnd,
                    total: meta.total,
                  })
                }}
              </span>
            </div>

            <button
              type="button"
              :disabled="meta.current_page >= meta.last_page || refreshing"
              @click="goToPage(meta.current_page + 1)"
            >
              <span>{{ t("common.next") }}</span>
              <ChevronRight :size="15" />
            </button>
          </footer>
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
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import {
  Activity,
  Building2,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  Flame,
  Gauge,
  ListChecks,
  LoaderCircle,
  MapPin,
  MapPinned,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  Siren,
  SlidersHorizontal,
  Truck,
  X,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import IncidentMap from "../components/IncidentMap.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";
import { fetchAdminIncidents } from "../services/incidents";
import { subscribeOperations } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "incidents.pageTitle": "Incidents",
    "incidents.refresh": "Refresh",
    "incidents.refreshing": "Refreshing...",
    "incidents.eyebrow": "Operational incident picture",
    "incidents.title": "Verified fire incidents and response status",
    "incidents.help":
      "Monitor official incidents from verification through response, containment, and resolution.",
    "incidents.realtime": "Realtime updates",
    "incidents.connected": "Operational feed active",
    "incidents.summaryAria": "Incident status summary",
    "incidents.workspaceEyebrow": "Incident filters",
    "incidents.workspaceTitle": "Find an incident",
    "incidents.workspaceHelp":
      "Search the operational picture by incident number, barangay, location, status, or priority.",
    "incidents.resultOne": "{count} incident",
    "incidents.results": "{count} incidents",
    "incidents.searchPlaceholder": "Incident number, barangay, location...",
    "incidents.searchAria": "Search incidents",
    "incidents.clearSearch": "Clear search",
    "incidents.statusFilterAria": "Filter incident status",
    "incidents.priorityFilterAria": "Filter incident priority",
    "incidents.allStatuses": "All statuses",
    "incidents.allPriorities": "All priorities",
    "incidents.reset": "Reset",
    "incidents.mapEyebrow": "Common operational picture",
    "incidents.mapTitle": "Live incident map",
    "incidents.mapHelp":
      "Map markers reflect the incidents shown on this page. Select a marker to open incident command.",
    "incidents.mapPinOne": "{count} mapped incident",
    "incidents.mapPins": "{count} mapped incidents",
    "incidents.openCommand": "Open incident command",
    "incidents.listEyebrow": "Incident queue",
    "incidents.listTitle": "Incident list",
    "incidents.listHelp":
      "Open an incident to review response details, assignments, and status updates.",
    "incidents.updating": "Updating...",
    "incidents.loadErrorTitle": "Unable to load incidents",
    "incidents.loadErrorFallback": "Incident data could not be loaded.",
    "incidents.incidentFallback": "Incident",
    "incidents.untitled": "Untitled incident",
    "incidents.locationUnavailable": "Location not labeled",
    "incidents.stationNotAssigned": "Station not assigned",
    "incidents.dateUnavailable": "Update time unavailable",
    "incidents.open": "Open",
    "incidents.emptyTitle": "No incidents found",
    "incidents.emptyHelp": "Verified reports create official incidents here.",
    "incidents.emptyFiltered":
      "No incidents match the current search or filters.",
    "incidents.clearFilters": "Clear filters",
    "incidents.pageOf": "Page {page} of {pages}",
    "incidents.showingRange": "Showing {start}-{end} of {total}",

    "status.verified": "Verified",
    "status.assigned": "Assigned",
    "status.responding": "Responding",
    "status.on_scene": "On scene",
    "status.contained": "Contained",
    "status.resolved": "Resolved",
    "status.cancelled": "Cancelled",
    "status.unknown": "Unknown",

    "priority.critical": "Critical",
    "priority.high": "High",
    "priority.medium": "Medium",
    "priority.low": "Low",
    "priority.unset": "Priority not set",
  },

  fil: {
    "incidents.pageTitle": "Mga Insidente",
    "incidents.refresh": "I-refresh",
    "incidents.refreshing": "Nagre-refresh...",
    "incidents.eyebrow": "Operational incident picture",
    "incidents.title": "Mga beripikadong fire incident at response status",
    "incidents.help":
      "Subaybayan ang official incidents mula verification hanggang response, containment, at resolution.",
    "incidents.realtime": "Realtime updates",
    "incidents.connected": "Active ang operational feed",
    "incidents.summaryAria": "Buod ng incident status",
    "incidents.workspaceEyebrow": "Incident filters",
    "incidents.workspaceTitle": "Maghanap ng insidente",
    "incidents.workspaceHelp":
      "Hanapin ang operational picture gamit ang incident number, barangay, lokasyon, status, o priority.",
    "incidents.resultOne": "{count} insidente",
    "incidents.results": "{count} insidente",
    "incidents.searchPlaceholder": "Incident number, barangay, lokasyon...",
    "incidents.searchAria": "Maghanap ng insidente",
    "incidents.clearSearch": "Burahin ang search",
    "incidents.statusFilterAria": "I-filter ang incident status",
    "incidents.priorityFilterAria": "I-filter ang incident priority",
    "incidents.allStatuses": "Lahat ng status",
    "incidents.allPriorities": "Lahat ng priority",
    "incidents.reset": "I-reset",
    "incidents.mapEyebrow": "Common operational picture",
    "incidents.mapTitle": "Live incident map",
    "incidents.mapHelp":
      "Ipinapakita ng map markers ang incidents sa kasalukuyang page. Pumili ng marker para buksan ang incident command.",
    "incidents.mapPinOne": "{count} incident sa mapa",
    "incidents.mapPins": "{count} incidents sa mapa",
    "incidents.openCommand": "Buksan ang incident command",
    "incidents.listEyebrow": "Incident queue",
    "incidents.listTitle": "Listahan ng insidente",
    "incidents.listHelp":
      "Buksan ang incident para makita ang response details, assignments, at status updates.",
    "incidents.updating": "Ina-update...",
    "incidents.loadErrorTitle": "Hindi ma-load ang incidents",
    "incidents.loadErrorFallback": "Hindi ma-load ang incident data.",
    "incidents.incidentFallback": "Insidente",
    "incidents.untitled": "Walang title na insidente",
    "incidents.locationUnavailable": "Walang label ang lokasyon",
    "incidents.stationNotAssigned": "Wala pang naka-assign na station",
    "incidents.dateUnavailable": "Walang update time",
    "incidents.open": "Buksan",
    "incidents.emptyTitle": "Walang nakitang insidente",
    "incidents.emptyHelp":
      "Lalabas dito ang official incidents na ginawa mula sa verified reports.",
    "incidents.emptyFiltered":
      "Walang incident na tugma sa kasalukuyang search o filters.",
    "incidents.clearFilters": "Burahin ang filters",
    "incidents.pageOf": "Pahina {page} ng {pages}",
    "incidents.showingRange": "Ipinapakita ang {start}-{end} sa {total}",

    "status.verified": "Beripikado",
    "status.assigned": "Naitalaga",
    "status.responding": "Tumutugon",
    "status.on_scene": "Nasa lugar",
    "status.contained": "Nakontrol",
    "status.resolved": "Nalutas",
    "status.cancelled": "Kinansela",
    "status.unknown": "Hindi alam",

    "priority.critical": "Kritikal",
    "priority.high": "Mataas",
    "priority.medium": "Katamtaman",
    "priority.low": "Mababa",
    "priority.unset": "Walang priority",
  },
};

const router = useRouter();

const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();

const { t, locale } = useI18n(messages);
const { user, userRole } = useAuth();

const isBfpPersonnel = computed(() => userRole.value === ROLES.BFP_PERSONNEL);

const incidents = ref([]);
const initialLoading = ref(true);
const refreshing = ref(false);
const searching = ref(false);
const loadError = ref("");

const counts = reactive({
  verified: 0,
  assigned: 0,
  responding: 0,
  on_scene: 0,
  contained: 0,
  resolved: 0,
  cancelled: 0,
});

const filters = reactive({
  search: "",
  status: "",
  priority: "",
});

const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 12,
  total: 0,
});

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let unsubscribeOperations = null;
let searchTimer = null;
let realtimeTimer = null;
let requestSequence = 0;

const cards = computed(() => [
  {
    key: "verified",
    label: t("status.verified"),
    value: counts.verified,
    icon: ShieldCheck,
  },
  {
    key: "assigned",
    label: t("status.assigned"),
    value: counts.assigned,
    icon: Building2,
  },
  {
    key: "responding",
    label: t("status.responding"),
    value: counts.responding,
    icon: Truck,
  },
  {
    key: "on_scene",
    label: t("status.on_scene"),
    value: counts.on_scene,
    icon: MapPin,
  },
  {
    key: "contained",
    label: t("status.contained"),
    value: counts.contained,
    icon: Flame,
  },
  {
    key: "resolved",
    label: t("status.resolved"),
    value: counts.resolved,
    icon: CheckCircle2,
  },
]);

const hasActiveFilters = computed(
  () =>
    Boolean(filters.search.trim()) ||
    Boolean(filters.status) ||
    Boolean(filters.priority),
);

const rangeStart = computed(() => {
  if (!meta.total || !incidents.value.length) return 0;
  return (meta.current_page - 1) * meta.per_page + 1;
});

const rangeEnd = computed(() => {
  if (!meta.total || !incidents.value.length) return 0;
  return Math.min(rangeStart.value + incidents.value.length - 1, meta.total);
});

function applyMeta(next = {}) {
  const fallbackTotal = incidents.value.length;

  meta.current_page = Number(next.current_page || 1);
  meta.last_page = Number(next.last_page || 1);
  meta.per_page = Number(next.per_page || 12);
  meta.total = Number(next.total ?? fallbackTotal);
}

function filterScopedIncidents(items = []) {
  if (!isBfpPersonnel.value) {
    return items;
  }

  const stationId = Number(user.value?.station_id);
  if (!stationId) {
    return [];
  }

  return items.filter((item) => {
    const directStationId = Number(item?.station_id ?? item?.station?.id ?? 0);

    if (directStationId === stationId) {
      return true;
    }

    const stationAssignments = Array.isArray(item?.station_assignments)
      ? item.station_assignments
      : [];

    return stationAssignments.some((assignment) => {
      const assignmentStationId = Number(
        assignment?.station_id ?? assignment?.station?.id ?? 0,
      );

      return assignmentStationId === stationId;
    });
  });
}

function applyCounts(next = {}) {
  Object.assign(counts, {
    verified: Number(next.verified || 0),
    assigned: Number(next.assigned || 0),
    responding: Number(next.responding || 0),
    on_scene: Number(next.on_scene || 0),
    contained: Number(next.contained || 0),
    resolved: Number(next.resolved || 0),
    cancelled: Number(next.cancelled || 0),
  });
}

async function loadIncidents({
  manual = false,
  page = meta.current_page,
} = {}) {
  const sequence = ++requestSequence;

  if (initialLoading.value) {
    // Exact-element skeletons remain visible.
  } else {
    refreshing.value = true;
  }

  if (manual) {
    loadError.value = "";
  }

  try {
    const data = await fetchAdminIncidents({
      search: filters.search.trim() || undefined,
      status: filters.status || undefined,
      priority: filters.priority || undefined,
      station_id: isBfpPersonnel.value
        ? Number(user.value?.station_id || 0) || undefined
        : undefined,
      page,
      per_page: 12,
    });

    if (sequence !== requestSequence) return;

    incidents.value = filterScopedIncidents(
      Array.isArray(data?.incidents) ? data.incidents : [],
    );

    applyCounts(data?.counts || {});
    applyMeta(data?.meta || {});
    loadError.value = "";
  } catch (error) {
    if (sequence !== requestSequence) return;

    loadError.value = firstApiError(error, t("incidents.loadErrorFallback"));

    if (manual) {
      Object.assign(notice, {
        open: true,
        variant: "error",
        title: t("incidents.loadErrorTitle"),
        message: loadError.value,
      });
    }
  } finally {
    if (sequence === requestSequence) {
      initialLoading.value = false;
      refreshing.value = false;
      searching.value = false;
    }
  }
}

function applyFilterChange() {
  if (searchTimer) {
    window.clearTimeout(searchTimer);
    searchTimer = null;
  }

  searching.value = false;
  meta.current_page = 1;
  loadIncidents({ page: 1 });
}

function scheduleSearch() {
  searching.value = true;

  if (searchTimer) {
    window.clearTimeout(searchTimer);
  }

  searchTimer = window.setTimeout(() => {
    meta.current_page = 1;
    loadIncidents({ page: 1 });
  }, 400);
}

function clearSearch() {
  filters.search = "";
  applyFilterChange();
}

function setStatus(status) {
  filters.status = filters.status === status ? "" : status;
  applyFilterChange();
}

function clearFilters() {
  filters.search = "";
  filters.status = "";
  filters.priority = "";

  if (searchTimer) {
    window.clearTimeout(searchTimer);
    searchTimer = null;
  }

  searching.value = false;
  meta.current_page = 1;
  loadIncidents({ page: 1 });
}

function goToPage(page) {
  const next = Math.min(
    Math.max(1, Number(page || 1)),
    Math.max(1, meta.last_page),
  );

  if (next === meta.current_page || refreshing.value) {
    return;
  }

  meta.current_page = next;
  loadIncidents({ page: next });

  window.scrollTo({
    top: 0,
    behavior: reducedMotion.value ? "auto" : "smooth",
  });
}

function scheduleRealtimeRefresh() {
  if (realtimeTimer) {
    window.clearTimeout(realtimeTimer);
  }

  realtimeTimer = window.setTimeout(() => {
    loadIncidents({
      page: meta.current_page,
    });
  }, 350);
}

function open(incident) {
  const id = typeof incident === "object" ? incident?.id : incident;

  if (!id) return;

  router.push(`/admin/incidents/${id}`);
}

function incidentLocation(incident) {
  return (
    incident?.location?.barangay ||
    incident?.location?.address ||
    incident?.barangay ||
    incident?.address ||
    t("incidents.locationUnavailable")
  );
}

function normalizeStatus(value) {
  return String(value || "")
    .trim()
    .toLowerCase();
}

function statusLabel(value) {
  const normalized = normalizeStatus(value);

  const key = {
    verified: "status.verified",
    assigned: "status.assigned",
    responding: "status.responding",
    on_scene: "status.on_scene",
    contained: "status.contained",
    resolved: "status.resolved",
    cancelled: "status.cancelled",
  }[normalized];

  return key ? t(key) : t("status.unknown");
}

function incidentStatusIcon(value) {
  const normalized = normalizeStatus(value);

  if (normalized === "verified") return ShieldCheck;
  if (normalized === "assigned") return Building2;
  if (normalized === "responding") return Truck;
  if (normalized === "on_scene") return MapPin;
  if (normalized === "contained") return Flame;
  if (normalized === "resolved") return CheckCircle2;
  return CircleAlert;
}

function priorityLabel(value) {
  const normalized = String(value || "")
    .trim()
    .toLowerCase();

  const key = {
    critical: "priority.critical",
    high: "priority.high",
    medium: "priority.medium",
    low: "priority.low",
  }[normalized];

  return key ? t(key) : t("priority.unset");
}

function formatUiDate(value) {
  if (!value) {
    return t("incidents.dateUnavailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("incidents.dateUnavailable");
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

onMounted(async () => {
  await loadIncidents({ page: 1 });

  unsubscribeOperations = subscribeOperations({
    onIncident: scheduleRealtimeRefresh,
  });
});

onBeforeUnmount(() => {
  unsubscribeOperations?.();

  if (searchTimer) {
    window.clearTimeout(searchTimer);
  }

  if (realtimeTimer) {
    window.clearTimeout(realtimeTimer);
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
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.action-btn {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.42rem 0.6rem;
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
.workspace-card,
.map-card,
.list-card,
.stat-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.76rem;
  border-radius: 0.82rem;
}

.intro-icon {
  display: grid;
  width: 2.65rem;
  height: 2.65rem;
  place-items: center;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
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

.intro-card h1,
.section-title h2,
.workspace-title h2 {
  margin: 0;
  color: var(--text-primary);
}

.intro-card h1 {
  margin-top: 0.05rem;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.intro-card p,
.section-title p,
.workspace-title p {
  color: var(--text-secondary);
}

.intro-card p {
  max-width: 820px;
  margin: 0.12rem 0 0;
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.sync-state {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.4rem;
  align-items: center;
  min-width: 155px;
  padding: 0.45rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.sync-dot {
  width: 0.55rem;
  height: 0.55rem;
  border-radius: 999px;
  background: #16a34a;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.08);
}

.sync-state span,
.sync-state strong {
  display: block;
}

.sync-state div > span {
  color: var(--text-tertiary);
  font-size: 0.62rem;
}

.sync-state strong {
  margin-top: 0.04rem;
  font-size: var(--bfp-font-small);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.45rem;
  margin-top: 0.6rem;
}

.stat-card {
  position: relative;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.52rem;
  border-radius: 0.62rem;
  color: var(--text-primary);
  text-align: left;
  cursor: pointer;
  transition:
    border-color 0.14s ease,
    background-color 0.14s ease,
    transform 0.14s ease;
}

.stat-card:hover {
  border-color: rgba(220, 38, 38, 0.24);
}

.stat-card.active {
  border-color: rgba(220, 38, 38, 0.42);
  background:
    linear-gradient(135deg, rgba(220, 38, 38, 0.045), transparent),
    var(--bg-secondary);
}

.stat-icon {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  border-radius: 0.54rem;
  background: var(--bg-primary);
}

.stat-icon.verified {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.07);
}

.stat-icon.assigned {
  color: #ca8a04;
  background: rgba(202, 138, 4, 0.08);
}

.stat-icon.responding {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.08);
}

.stat-icon.on_scene {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.08);
}

.stat-icon.contained {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.08);
}

.stat-icon.resolved {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.08);
}

.stat-copy {
  min-width: 0;
}

.stat-copy small,
.stat-copy strong {
  display: block;
}

.stat-copy small {
  overflow: hidden;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 720;
  line-height: 1.15;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stat-copy strong {
  margin-top: 0.04rem;
  font-size: var(--bfp-font-stat);
  line-height: 1;
}

.active-check {
  position: absolute;
  top: 0.3rem;
  right: 0.3rem;
  color: #dc2626;
}

.workspace-card,
.map-card,
.list-card {
  overflow: hidden;
  margin-top: 0.6rem;
  border-radius: 0.82rem;
}

.workspace-head,
.section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  padding: 0.65rem 0.72rem;
  border-bottom: 1px solid var(--border-light);
}

.workspace-title,
.section-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
}

.workspace-icon,
.section-icon {
  display: grid;
  width: 2.1rem;
  height: 2.1rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.56rem;
}

.workspace-icon {
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.map-tone {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.list-tone {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.workspace-title h2,
.section-title h2 {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-section);
}

.workspace-title p,
.section-title p {
  margin: 0.05rem 0 0;
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.workspace-count,
.map-count,
.refresh-state {
  display: inline-flex;
  min-height: 1.65rem;
  align-items: center;
  justify-content: center;
  gap: 0.2rem;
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
  grid-template-columns:
    minmax(260px, 1fr)
    minmax(150px, 0.42fr)
    minmax(145px, 0.38fr)
    auto;
  gap: 0.4rem;
  padding: 0.55rem 0.68rem;
}

.filter-control {
  display: flex;
  min-width: 0;
  min-height: 2.3rem;
  align-items: center;
  gap: 0.32rem;
  padding: 0 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.filter-control:focus-within {
  border-color: rgba(220, 38, 38, 0.42);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.055);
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

.search-spinner {
  flex-shrink: 0;
}

.reset-button {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.24rem;
  padding: 0.38rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.map-card :deep(.incident-map-shell) {
  border: 0;
  border-radius: 0;
  box-shadow: none;
}

.map-loading {
  padding: 0.68rem;
}

.map-placeholder {
  width: 100%;
  height: 430px;
  border-radius: 0.62rem;
}

.incident-list {
  display: flex;
  flex-direction: column;
}

.incident-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.62rem;
  align-items: center;
  min-width: 0;
  padding: 0.65rem 0.72rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
  cursor: pointer;
  transition: background-color 0.14s ease;
}

.incident-row:last-child {
  border-bottom: 0;
}

.incident-row:hover:not(.skeleton-row),
.incident-row:focus-visible {
  outline: 0;
  background: rgba(148, 163, 184, 0.035);
}

.incident-marker {
  display: grid;
  width: 2.2rem;
  height: 2.2rem;
  place-items: center;
  border-radius: 0.58rem;
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.incident-marker.verified {
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.incident-marker.assigned {
  background: rgba(202, 138, 4, 0.08);
  color: #ca8a04;
}

.incident-marker.responding {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.incident-marker.on_scene {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.incident-marker.contained {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.incident-marker.resolved {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.incident-marker.cancelled {
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.incident-main {
  min-width: 0;
}

.incident-topline {
  display: flex;
  align-items: center;
  gap: 0.28rem;
  flex-wrap: wrap;
}

.incident-reference {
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
  gap: 0.14rem;
  padding: 0.13rem 0.3rem;
  border-radius: 999px;
  font-size: 0.59rem;
  font-weight: 820;
}

.status-pill.verified {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.status-pill.assigned {
  background: rgba(202, 138, 4, 0.09);
  color: #a16207;
}

.status-pill.responding,
.status-pill.on_scene {
  background: rgba(234, 88, 12, 0.08);
  color: #c2410c;
}

.status-pill.contained {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.status-pill.resolved {
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
}

.status-pill.cancelled {
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.priority-pill.critical {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.priority-pill.high {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.priority-pill.medium {
  background: rgba(202, 138, 4, 0.08);
  color: #a16207;
}

.priority-pill.low {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.incident-main h3 {
  margin: 0.15rem 0 0.2rem;
  overflow: hidden;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  line-height: 1.28;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.incident-meta {
  display: flex;
  gap: 0.24rem 0.56rem;
  flex-wrap: wrap;
  color: var(--text-tertiary);
  font-size: 0.63rem;
}

.incident-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.18rem;
}

.open-button {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  justify-content: center;
  gap: 0.18rem;
  padding: 0.32rem 0.4rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 780;
  cursor: pointer;
}

.open-button:hover {
  border-color: rgba(220, 38, 38, 0.28);
  color: #dc2626;
}

.state-panel {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.62rem;
  align-items: center;
  min-height: 9.5rem;
  padding: 1rem;
}

.state-icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border-radius: 0.7rem;
}

.empty-tone {
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.error-tone {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.state-panel h3 {
  margin: 0;
  font-size: var(--bfp-font-section);
}

.state-panel p {
  max-width: 620px;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.state-action {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  gap: 0.22rem;
  margin-top: 0.45rem;
  padding: 0.32rem 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.pagination {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.5rem;
  align-items: center;
  padding: 0.58rem 0.7rem;
  border-top: 1px solid var(--border-light);
}

.pagination button {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  justify-content: center;
  gap: 0.18rem;
  padding: 0.32rem 0.42rem;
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
  opacity: 0.42;
  cursor: not-allowed;
}

.page-status {
  text-align: center;
}

.page-status strong,
.page-status span {
  display: block;
}

.page-status strong {
  font-size: var(--bfp-font-small);
}

.page-status span {
  margin-top: 0.03rem;
  color: var(--text-tertiary);
  font-size: 0.6rem;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.38rem;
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
  animation: shimmer 1.15s infinite;
}

.stat-skeleton {
  width: 1.8rem;
  height: 1rem;
  margin-top: 0.12rem;
}

.count-skeleton {
  width: 4rem;
  height: 0.58rem;
}

.marker-skeleton {
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 0.58rem;
}

.line {
  height: 0.52rem;
  margin-top: 0.17rem;
}

.ref-skeleton {
  width: 28%;
}

.title-skeleton {
  width: 48%;
  height: 0.68rem;
}

.meta-skeleton {
  width: 72%;
}

.action-skeleton {
  width: 4rem;
  height: 2rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 0.72rem;
}

.compact-ui .intro-card,
.compact-ui .workspace-head,
.compact-ui .section-head,
.compact-ui .incident-row {
  padding-top: 0.5rem;
  padding-bottom: 0.5rem;
}

.compact-ui .stat-card,
.compact-ui .filters {
  padding-top: 0.4rem;
  padding-bottom: 0.4rem;
}

.compact-ui .stats-grid,
.compact-ui .filters,
.compact-ui .incident-row {
  gap: 0.34rem;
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
  .stats-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns:
      minmax(220px, 1fr)
      minmax(140px, 0.5fr)
      minmax(140px, 0.5fr);
  }

  .reset-button {
    grid-column: 3;
  }
}

@media (max-width: 760px) {
  .content {
    padding: 0.72rem;
  }

  .intro-card {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .sync-state {
    grid-column: 1 / -1;
    width: 100%;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .search-control {
    grid-column: 1 / -1;
  }

  .reset-button {
    grid-column: auto;
  }

  .section-head,
  .workspace-head {
    align-items: flex-start;
  }

  .incident-row {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .open-button {
    grid-column: 2;
    justify-self: end;
  }

  .map-placeholder {
    height: 370px;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.56rem;
  }

  .intro-card,
  .workspace-card,
  .map-card,
  .list-card {
    border-radius: 0.68rem;
  }

  .intro-card {
    padding: 0.56rem;
  }

  .intro-icon {
    width: 2.3rem;
    height: 2.3rem;
  }

  .intro-card h1 {
    font-size: var(--bfp-font-section);
  }

  .intro-card p {
    font-size: var(--bfp-font-small);
  }

  .stats-grid {
    gap: 0.34rem;
  }

  .stat-card {
    min-height: 3.35rem;
    padding: 0.4rem;
  }

  .stat-icon {
    width: 1.85rem;
    height: 1.85rem;
  }

  .stat-copy small {
    white-space: normal;
  }

  .stat-copy strong {
    font-size: 1.12rem;
  }

  .workspace-head,
  .section-head {
    padding: 0.52rem;
  }

  .workspace-title p,
  .section-title p {
    display: none;
  }

  .filters {
    gap: 0.3rem;
    padding: 0.42rem;
  }

  .filter-control,
  .reset-button {
    min-height: 2.12rem;
  }

  .incident-row {
    gap: 0.4rem;
    padding: 0.52rem;
  }

  .incident-marker {
    width: 1.95rem;
    height: 1.95rem;
  }

  .incident-main h3 {
    margin-top: 0.12rem;
  }

  .incident-meta {
    gap: 0.18rem 0.4rem;
  }

  .incident-meta span:last-child {
    flex-basis: 100%;
  }

  .open-button {
    min-height: 1.9rem;
    padding: 0.27rem 0.34rem;
  }

  .map-placeholder {
    height: 350px;
  }
}

@media (max-width: 360px) {
  .content {
    padding: 0.46rem;
  }

  .stat-card {
    gap: 0.28rem;
    padding: 0.34rem;
  }

  .stat-icon {
    width: 1.72rem;
    height: 1.72rem;
  }

  .stat-copy strong {
    font-size: 1rem;
  }

  .filters {
    grid-template-columns: 1fr 1fr;
  }

  .select-control {
    padding-inline: 0.35rem;
  }

  .select-control svg {
    display: none;
  }

  .pagination {
    gap: 0.28rem;
    padding-inline: 0.45rem;
  }

  .pagination button span {
    display: none;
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
