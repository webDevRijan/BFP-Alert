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
        :title="t('nearby.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="locate action-btn"
            type="button"
            :disabled="locating"
            @click="locate"
          >
            <LoaderCircle
              v-if="locating"
              :size="17"
              class="spinning"
            />
            <Navigation v-else :size="17" />
            <span>
              {{
                locating
                  ? t("nearby.locating")
                  : t("nearby.useMyLocation")
              }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <div class="intro-title">
            <div class="intro-icon tone-red">
              <MapPinned :size="22" />
            </div>

            <div class="intro-copy">
              <span class="eyebrow">
                {{ t("nearby.verifiedEyebrow") }}
              </span>
              <h2>{{ t("nearby.heroTitle") }}</h2>
              <p>{{ t("nearby.heroHelp") }}</p>
            </div>
          </div>

          <div class="verified-chip">
            <ShieldCheck :size="16" />
            {{ t("nearby.verifiedOnly") }}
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
            <strong>{{ t("nearby.loadErrorTitle") }}</strong>
            <p>{{ t("nearby.loadErrorHelp") }}</p>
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

        <section class="summary-grid">
          <article class="summary-card">
            <div class="summary-icon tone-red">
              <Siren :size="20" />
            </div>

            <div class="summary-copy">
              <span class="summary-label">
                <span class="summary-label-full">{{ t("nearby.verifiedShown") }}</span>
                <span class="summary-label-short">{{ t("nearby.verifiedShownShort") }}</span>
              </span>
              <strong v-if="!initialLoading">
                {{ loadError && !incidents.length ? "—" : incidents.length }}
              </strong>
              <span
                v-else
                class="skeleton count-skeleton"
              ></span>
              <small>{{ t("nearby.verifiedShownHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-blue">
              <Navigation :size="20" />
            </div>

            <div class="summary-copy">
              <span class="summary-label">
                <span class="summary-label-full">{{ t("nearby.locationMode") }}</span>
                <span class="summary-label-short">{{ t("nearby.locationModeShort") }}</span>
              </span>
              <strong class="text-value">
                {{
                  position
                    ? t("nearby.locationShared")
                    : t("nearby.defaultArea")
                }}
              </strong>
              <small>
                {{
                  position
                    ? t("nearby.locationSharedHelp")
                    : t("nearby.defaultAreaHelp")
                }}
              </small>
            </div>
          </article>

          <article class="summary-card radius-card">
            <div class="summary-icon tone-purple">
              <Radar :size="20" />
            </div>

            <label class="radius-field">
              <span class="summary-label">
                <span class="summary-label-full">{{ t("nearby.searchRadius") }}</span>
                <span class="summary-label-short">{{ t("nearby.searchRadiusShort") }}</span>
              </span>
              <select
                v-model.number="radius"
                :aria-label="t('nearby.searchRadius')"
                :disabled="refreshing"
                @change="changeRadius"
              >
                <option :value="0">
                  {{ t("nearby.allVisible") }}
                </option>
                <option :value="1">1 km</option>
                <option :value="3">3 km</option>
                <option :value="5">5 km</option>
                <option :value="10">10 km</option>
              </select>
              <small>{{ t("nearby.radiusHelp") }}</small>
            </label>
          </article>
        </section>

        <section class="map-panel">
          <div class="panel-head">
            <div class="panel-title">
              <div class="section-icon tone-blue">
                <Map :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("nearby.mapEyebrow") }}
                </span>
                <h3>{{ t("nearby.mapTitle") }}</h3>
                <p>
                  {{
                    position
                      ? t("nearby.mapWithLocation")
                      : t("nearby.mapWithoutLocation")
                  }}
                </p>
              </div>
            </div>

            <span
              v-if="refreshing"
              class="refresh-chip"
            >
              <RefreshCw
                :size="14"
                class="spinning"
              />
              {{ t("nearby.updating") }}
            </span>
          </div>

          <div
            v-if="initialLoading"
            class="map-loading-shell"
            :aria-label="t('nearby.loadingMap')"
          >
            <MapPinned :size="30" />
            <span class="skeleton map-loading"></span>
          </div>

          <div
            v-else-if="incidents.length"
            class="incident-map-wrap"
          >
            <IncidentMap
              :incidents="incidents"
              :show-popup-action="true"
              :popup-action-label="t('nearby.viewIncidentResponse')"
              @select="openIncident"
            />
          </div>

          <div v-else class="map-empty">
            <MapPin :size="29" />
            <strong>{{ t("nearby.noMapIncidents") }}</strong>
            <p>{{ t("nearby.noMapIncidentsHelp") }}</p>
          </div>
        </section>

        <FireHeatmap :position="position" :radius="radius" />

        <section class="list-panel">
          <div class="panel-head">
            <div class="panel-title">
              <div class="section-icon tone-orange">
                <ListFilter :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("nearby.listEyebrow") }}
                </span>
                <h3>{{ t("nearby.listTitle") }}</h3>
                <p>{{ t("nearby.listHelp") }}</p>
              </div>
            </div>

            <span class="page-size-chip">
              <Rows3 :size="14" />
              {{
                t("nearby.perPage", {
                  count: INCIDENTS_PER_PAGE,
                })
              }}
            </span>
          </div>

          <div class="incident-shell">
            <!--
              Exact data skeletons only. Static row structure and icons remain
              visible while the initial incident data is loading.
            -->
            <div
              v-if="initialLoading"
              class="incident-list"
              :aria-label="t('nearby.loadingList')"
            >
              <article
                v-for="n in INCIDENTS_PER_PAGE"
                :key="`incident-skeleton-${n}`"
                class="incident-row skeleton-row"
              >
                <div class="incident-icon tone-red">
                  <Flame :size="18" />
                </div>

                <div class="incident-copy">
                  <span class="skeleton ref-skeleton"></span>
                  <span class="skeleton title-skeleton"></span>

                  <div class="location-line">
                    <MapPin :size="14" />
                    <span
                      class="skeleton location-skeleton"
                    ></span>
                  </div>
                </div>

                <span class="skeleton status-skeleton"></span>
                <ChevronRight
                  :size="17"
                  class="row-chevron muted-chevron"
                />
              </article>
            </div>

            <div
              v-else-if="loadError && !incidents.length"
              class="empty error-empty"
            >
              <div class="empty-icon tone-red">
                <CircleAlert :size="29" />
              </div>
              <h3>{{ t("nearby.unavailableTitle") }}</h3>
              <p>{{ t("nearby.unavailableHelp") }}</p>

              <button
                class="empty-action"
                type="button"
                @click="retryLoad"
              >
                <RefreshCw :size="16" />
                {{ t("common.retry") }}
              </button>
            </div>

            <div
              v-else-if="pagedIncidents.length"
              class="incident-list"
            >
              <article
                v-for="incident in pagedIncidents"
                :key="incident.id"
                class="incident-row"
                tabindex="0"
                role="button"
                @click="openIncident(incident)"
                @keydown.enter.prevent="openIncident(incident)"
                @keydown.space.prevent="openIncident(incident)"
              >
                <div
                  class="incident-icon"
                  :class="statusTone(incident.status)"
                >
                  <component
                    :is="statusIcon(incident.status)"
                    :size="18"
                  />
                </div>

                <div class="incident-copy">
                  <span class="ref">
                    {{
                      incident.incident_number ||
                      t("nearby.incident")
                    }}
                  </span>

                  <h3>
                    {{
                      incident.title ||
                      t("nearby.defaultIncidentTitle")
                    }}
                  </h3>

                  <p>
                    <MapPin :size="14" />
                    <span>
                      {{
                        incident.location?.barangay ||
                        incident.location?.address ||
                        t("nearby.approximateLocation")
                      }}
                    </span>

                    <span
                      v-if="incident.distance_km != null"
                      class="distance"
                    >
                      ·
                      {{
                        t("nearby.distanceAway", {
                          distance: incident.distance_km,
                        })
                      }}
                    </span>
                  </p>
                </div>

                <span
                  class="status-pill"
                  :class="statusTone(incident.status)"
                >
                  {{ statusLabel(incident.status) }}
                </span>

                <ChevronRight
                  :size="17"
                  class="row-chevron"
                />
              </article>
            </div>

            <div v-else class="empty">
              <div class="empty-icon tone-green">
                <ShieldCheck :size="29" />
              </div>
              <h3>{{ t("nearby.emptyTitle") }}</h3>
              <p>{{ t("nearby.emptyHelp") }}</p>
            </div>
          </div>

          <div
            v-if="
              !initialLoading &&
              !loadError &&
              incidents.length > 0
            "
            class="pagination"
            :aria-label="t('nearby.paginationAria')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("nearby.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: incidents.length,
                  })
                }}
              </span>
              <strong>
                {{
                  t("nearby.pageOf", {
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
import { useRouter } from "vue-router";
import {
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Flame,
  ListFilter,
  LoaderCircle,
  Map,
  MapPin,
  MapPinned,
  Navigation,
  Radar,
  RefreshCw,
  Rows3,
  ShieldCheck,
  Siren,
  Truck,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentMap from "../components/IncidentMap.vue";
import FireHeatmap from "../components/FireHeatmap.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { fetchPublicIncidents } from "../services/incidents";
import { subscribePublicIncidents } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const INCIDENTS_PER_PAGE = 5;

const messages = {
  en: {
    "nearby.title": "Nearby Incidents",
    "nearby.locating": "Locating...",
    "nearby.useMyLocation": "Use My Location",
    "nearby.verifiedEyebrow": "Verified public incidents",
    "nearby.heroTitle":
      "See official incidents around your selected area",
    "nearby.heroHelp":
      "Only BFP-verified or approved incidents are shown. Unverified citizen reports never appear here.",
    "nearby.verifiedOnly": "Verified incidents only",
    "nearby.loadErrorTitle": "Incidents could not be refreshed",
    "nearby.loadErrorHelp":
      "Existing results remain visible when possible. Retry to request the latest verified incidents.",
    "nearby.verifiedShown": "Verified incidents shown",
    "nearby.verifiedShownShort": "Verified",
    "nearby.locationModeShort": "Location",
    "nearby.searchRadiusShort": "Radius",
    "nearby.verifiedShownHelp":
      "Official incidents returned for this view",
    "nearby.locationMode": "Location mode",
    "nearby.locationShared": "My location",
    "nearby.defaultArea": "Default area",
    "nearby.locationSharedHelp":
      "Distance-aware results use your browser location",
    "nearby.defaultAreaHelp":
      "Use My Location for distance-aware results",
    "nearby.searchRadius": "Search radius",
    "nearby.allVisible": "All areas",
    "nearby.radiusHelp": "Limits results around the selected location",
    "nearby.mapEyebrow": "Map view",
    "nearby.mapTitle": "Incident locations",
    "nearby.mapWithLocation":
      "Results are centered around your shared browser location when supported by the API.",
    "nearby.mapWithoutLocation":
      "Use your location to request distance-aware nearby results.",
    "nearby.updating": "Updating",
    "nearby.loadingMap": "Loading incident map",
    "nearby.viewIncidentResponse": "View incident response",
    "nearby.noMapIncidents": "No verified incidents to map",
    "nearby.noMapIncidentsHelp":
      "Change the search radius or share your location to request another nearby view.",
    "nearby.listEyebrow": "Nearby list",
    "nearby.listTitle": "Nearby verified incidents",
    "nearby.listHelp":
      "Open an incident to see its official BFP response status.",
    "nearby.perPage": "{count} per page",
    "nearby.loadingList": "Loading nearby incidents",
    "nearby.unavailableTitle": "Nearby incidents unavailable",
    "nearby.unavailableHelp":
      "BFP-Alert could not load verified incident records.",
    "nearby.incident": "Incident",
    "nearby.defaultIncidentTitle": "Verified incident",
    "nearby.approximateLocation": "Approximate location",
    "nearby.distanceAway": "{distance} km away",
    "nearby.emptyTitle": "No verified incidents in this view",
    "nearby.emptyHelp":
      "Try another radius or use your location to search a different area.",
    "nearby.paginationAria": "Nearby incidents pagination",
    "nearby.showingRange": "Showing {start}–{end} of {total}",
    "nearby.pageOf": "Page {page} of {total}",
    "nearby.locationUnavailable": "Location unavailable",
    "nearby.geolocationUnsupported":
      "This browser does not support geolocation.",
    "nearby.permissionUnavailable":
      "Location permission was not granted.",
    "nearby.loadErrorFallback":
      "Verified incidents could not be loaded.",
  },

  fil: {
    "nearby.title": "Mga Insidenteng Malapit",
    "nearby.locating": "Hinahanap ang lokasyon...",
    "nearby.useMyLocation": "Gamitin ang Aking Lokasyon",
    "nearby.verifiedEyebrow": "Beripikadong pampublikong insidente",
    "nearby.heroTitle":
      "Tingnan ang mga opisyal na insidente sa napiling lugar",
    "nearby.heroHelp":
      "Tanging mga insidenteng beripikado o aprubado ng BFP ang ipinapakita. Hindi kailanman lilitaw dito ang hindi beripikadong ulat ng mamamayan.",
    "nearby.verifiedOnly": "Beripikadong insidente lamang",
    "nearby.loadErrorTitle": "Hindi na-refresh ang mga insidente",
    "nearby.loadErrorHelp":
      "Mananatiling nakikita ang kasalukuyang resulta kung maaari. Subukan muli upang makuha ang pinakabagong beripikadong insidente.",
    "nearby.verifiedShown": "Beripikadong insidenteng ipinapakita",
    "nearby.verifiedShownShort": "Beripikado",
    "nearby.locationModeShort": "Lokasyon",
    "nearby.searchRadiusShort": "Radius",
    "nearby.verifiedShownHelp":
      "Mga opisyal na insidenteng ibinalik para sa view na ito",
    "nearby.locationMode": "Paraan ng lokasyon",
    "nearby.locationShared": "Aking lokasyon",
    "nearby.defaultArea": "Default na lugar",
    "nearby.locationSharedHelp":
      "Ginagamit ng distance-aware results ang lokasyon ng browser",
    "nearby.defaultAreaHelp":
      "Gamitin ang Aking Lokasyon para sa distance-aware results",
    "nearby.searchRadius": "Radius ng paghahanap",
    "nearby.allVisible": "Lahat",
    "nearby.radiusHelp":
      "Nililimitahan ang resulta sa paligid ng napiling lokasyon",
    "nearby.mapEyebrow": "Mapa",
    "nearby.mapTitle": "Mga lokasyon ng insidente",
    "nearby.mapWithLocation":
      "Nakasentro ang mga resulta sa lokasyong ibinahagi ng iyong browser kapag suportado ng API.",
    "nearby.mapWithoutLocation":
      "Gamitin ang iyong lokasyon upang humiling ng distance-aware na kalapit na resulta.",
    "nearby.updating": "Ina-update",
    "nearby.loadingMap": "Naglo-load ng mapa ng insidente",
    "nearby.viewIncidentResponse": "Tingnan ang pagtugon sa insidente",
    "nearby.noMapIncidents":
      "Walang beripikadong insidenteng mailalagay sa mapa",
    "nearby.noMapIncidentsHelp":
      "Baguhin ang radius o ibahagi ang iyong lokasyon upang humiling ng ibang kalapit na view.",
    "nearby.listEyebrow": "Listahan sa paligid",
    "nearby.listTitle": "Mga beripikadong insidenteng malapit",
    "nearby.listHelp":
      "Buksan ang insidente upang makita ang opisyal na katayuan ng pagtugon ng BFP.",
    "nearby.perPage": "{count} bawat pahina",
    "nearby.loadingList": "Naglo-load ng mga insidenteng malapit",
    "nearby.unavailableTitle":
      "Hindi makuha ang mga insidenteng malapit",
    "nearby.unavailableHelp":
      "Hindi ma-load ng BFP-Alert ang mga beripikadong rekord ng insidente.",
    "nearby.incident": "Insidente",
    "nearby.defaultIncidentTitle": "Beripikadong insidente",
    "nearby.approximateLocation": "Tinatayang lokasyon",
    "nearby.distanceAway": "{distance} km ang layo",
    "nearby.emptyTitle":
      "Walang beripikadong insidente sa view na ito",
    "nearby.emptyHelp":
      "Subukan ang ibang radius o gamitin ang iyong lokasyon upang maghanap sa ibang lugar.",
    "nearby.paginationAria":
      "Paglipat ng pahina ng mga insidenteng malapit",
    "nearby.showingRange":
      "Ipinapakita ang {start}–{end} sa {total}",
    "nearby.pageOf": "Pahina {page} ng {total}",
    "nearby.locationUnavailable": "Hindi available ang lokasyon",
    "nearby.geolocationUnsupported":
      "Hindi sinusuportahan ng browser na ito ang geolocation.",
    "nearby.permissionUnavailable":
      "Hindi pinayagan ang paggamit ng lokasyon.",
    "nearby.loadErrorFallback":
      "Hindi ma-load ang mga beripikadong insidente.",
  },
};

const router = useRouter();

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t } = useI18n(messages);

const incidents = ref([]);
const initialLoading = ref(true);
const refreshing = ref(false);
const locating = ref(false);
const loadError = ref(false);
const radius = ref(5);
const position = ref(null);
const currentPage = ref(1);

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

let off = null;

const totalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      incidents.value.length / INCIDENTS_PER_PAGE,
    ),
  ),
);

const pagedIncidents = computed(() => {
  const start =
    (currentPage.value - 1) *
    INCIDENTS_PER_PAGE;

  return incidents.value.slice(
    start,
    start + INCIDENTS_PER_PAGE,
  );
});

const pageStart = computed(() =>
  incidents.value.length
    ? (currentPage.value - 1) *
        INCIDENTS_PER_PAGE +
      1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    currentPage.value * INCIDENTS_PER_PAGE,
    incidents.value.length,
  ),
);

const visiblePageNumbers = computed(() => {
  if (totalPages.value <= 5) {
    return Array.from(
      { length: totalPages.value },
      (_, index) => index + 1,
    );
  }

  const start = Math.max(
    1,
    Math.min(currentPage.value - 2, totalPages.value - 4),
  );

  return Array.from(
    { length: 5 },
    (_, index) => start + index,
  );
});

function normalizeStatus(status) {
  return String(status || "verified")
    .trim()
    .toLowerCase()
    .replaceAll("-", "_")
    .replaceAll(" ", "_");
}

function statusIcon(status) {
  return {
    verified: ShieldCheck,
    assigned: Siren,
    responding: Truck,
    on_scene: Flame,
    contained: Flame,
    resolved: CheckCircle2,
  }[normalizeStatus(status)] || Siren;
}

function statusTone(status) {
  return {
    verified: "tone-green",
    assigned: "tone-yellow",
    responding: "tone-orange",
    on_scene: "tone-red",
    contained: "tone-blue",
    resolved: "tone-green",
  }[normalizeStatus(status)] || "tone-red";
}

function statusLabel(status) {
  const key = normalizeStatus(status);
  const translated = t(`status.${key}`);

  if (translated !== `status.${key}`) {
    return translated;
  }

  return String(status || "")
    .replace(/[_-]+/g, " ")
    .replace(
      /\b\w/g,
      (character) => character.toUpperCase(),
    );
}

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

async function load({
  silent = false,
  refresh = false,
} = {}) {
  if (!silent && refresh && !initialLoading.value) {
    refreshing.value = true;
  }

  try {
    const params = {
      radius_km: radius.value || undefined,
    };

    if (position.value) {
      params.lat = position.value.lat;
      params.lng = position.value.lng;
    }

    const data = await fetchPublicIncidents(params);

    incidents.value = Array.isArray(data.incidents)
      ? data.incidents
      : [];

    currentPage.value = Math.min(
      currentPage.value,
      Math.max(
        1,
        Math.ceil(
          incidents.value.length / INCIDENTS_PER_PAGE,
        ),
      ),
    );

    loadError.value = false;
  } catch (error) {
    loadError.value = true;

    if (!silent || !incidents.value.length) {
      notify(
        "error",
        t("nearby.loadErrorTitle"),
        firstApiError(
          error,
          t("nearby.loadErrorFallback"),
        ),
      );
    }
  } finally {
    if (!silent) {
      initialLoading.value = false;
      refreshing.value = false;
    }
  }
}

async function changeRadius() {
  currentPage.value = 1;

  await load({
    silent: false,
    refresh: true,
  });
}

async function retryLoad() {
  await load({
    silent: false,
    refresh: Boolean(incidents.value.length),
  });
}

function locate() {
  if (!navigator.geolocation) {
    notify(
      "warning",
      t("nearby.locationUnavailable"),
      t("nearby.geolocationUnsupported"),
    );
    return;
  }

  locating.value = true;

  navigator.geolocation.getCurrentPosition(
    async (result) => {
      position.value = {
        lat: result.coords.latitude,
        lng: result.coords.longitude,
      };

      locating.value = false;
      currentPage.value = 1;

      await load({
        silent: false,
        refresh: true,
      });
    },
    (error) => {
      locating.value = false;

      notify(
        "warning",
        t("nearby.locationUnavailable"),
        error.message ||
          t("nearby.permissionUnavailable"),
      );
    },
    {
      enableHighAccuracy: true,
      timeout: 10000,
    },
  );
}

function openIncident(incident) {
  if (!incident?.id) return;

  router.push(
    `/citizen/incident/${incident.id}`,
  );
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

  off = subscribePublicIncidents(() =>
    load({ silent: true }),
  );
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
  padding: 1.4rem clamp(1rem, 2.4vw, 1.65rem) 2.2rem;
}

.locate,
.secondary-btn,
.empty-action,
.page-btn {
  font: inherit;
}

.locate {
  display: inline-flex;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.55rem 0.72rem;
  border: 1px solid #ff4444;
  border-radius: 0.62rem;
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.locate:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.intro-card,
.summary-card,
.map-panel,
.list-panel,
.incident-row,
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

.intro-title,
.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.68rem;
}

.intro-copy,
.panel-title > div:last-child {
  min-width: 0;
}

.intro-icon,
.section-icon,
.summary-icon,
.incident-icon,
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

.section-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 0.75rem;
}

.summary-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
}

.incident-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 0.75rem;
}

.empty-icon {
  width: 3.5rem;
  height: 3.5rem;
  border-radius: 1rem;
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
  margin: 0.15rem 0 0.26rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.intro-card p,
.panel-head p,
.empty p,
.load-error p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.verified-chip,
.refresh-chip,
.page-size-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  flex-shrink: 0;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.verified-chip {
  padding: 0.4rem 0.58rem;
  border: 1px solid rgba(22, 163, 74, 0.22);
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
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
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
}

.secondary-btn,
.empty-action {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  container: nearby-summary / inline-size;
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

.summary-copy,
.radius-field {
  min-width: 0;
}

.summary-copy > span:first-child,
.radius-field > span,
.summary-copy small,
.radius-field small {
  display: block;
  color: var(--text-tertiary);
}

.summary-label-short {
  display: none;
}

.summary-copy > span:first-child,
.radius-field > span {
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.summary-copy strong {
  display: block;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-stat);
  line-height: 1.08;
}

.summary-copy .text-value {
  font-size: var(--bfp-font-section);
  line-height: 1.25;
}

.summary-copy small,
.radius-field small {
  margin-top: 0.14rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.radius-card {
  align-items: flex-start;
}

.radius-field {
  display: flex;
  flex: 1;
  flex-direction: column;
}

.radius-field select {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  margin-top: 0.25rem;
  padding: 0.55rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  outline: 0;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.radius-field select:focus {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.map-panel,
.list-panel {
  min-width: 0;
  overflow: hidden;
  padding: 1rem;
  border-radius: 1rem;
}

.list-panel {
  margin-top: 0.9rem;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.85rem;
  min-width: 0;
  margin-bottom: 0.8rem;
}

.panel-head h3 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.refresh-chip {
  padding: 0.34rem 0.55rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.page-size-chip {
  padding: 0.34rem 0.55rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

/*
  IncidentMap owns its own map height. The page only handles clipping,
  radius and stacking so it cannot accidentally collapse the Leaflet map.
*/
.incident-map-wrap {
  position: relative;
  z-index: 0;
  width: 100%;
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  isolation: isolate;
}

.incident-map-wrap :deep(.map-container),
.incident-map-wrap :deep(.incident-map),
.incident-map-wrap :deep(.map-wrapper) {
  width: 100%;
  min-width: 0;
}

.map-loading-shell {
  position: relative;
  display: grid;
  width: 100%;
  height: 26rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.map-loading-shell > svg {
  position: relative;
  z-index: 1;
}

.map-loading {
  position: absolute !important;
  inset: 0;
  width: 100%;
  height: 100%;
  border-radius: 0 !important;
}

.map-empty {
  display: flex;
  min-height: 18rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.map-empty > svg {
  color: #16a34a;
}

.map-empty strong {
  margin-top: 0.45rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.map-empty p {
  max-width: 480px;
  margin-top: 0.18rem;
}

.incident-shell {
  min-height: 29rem;
}

.incident-list {
  display: grid;
  gap: 0.5rem;
}

.incident-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.62rem;
  align-items: center;
  min-width: 0;
  min-height: 5.2rem;
  box-sizing: border-box;
  padding: 0.75rem;
  border-radius: 0.75rem;
  background: var(--bg-primary);
  cursor: pointer;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    background 0.18s ease;
}

.incident-row:hover:not(.skeleton-row),
.incident-row:focus-visible:not(.skeleton-row) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.28);
  background: rgba(255, 68, 68, 0.025);
  outline: none;
}

.skeleton-row {
  cursor: default;
}

.incident-copy {
  min-width: 0;
}

.ref {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 820;
  overflow-wrap: anywhere;
}

.incident-copy h3 {
  margin: 0.12rem 0 0.24rem;
  font-size: var(--bfp-font-label);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.incident-copy p,
.location-line {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  min-width: 0;
  margin: 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.incident-copy p > svg,
.location-line > svg {
  flex-shrink: 0;
}

.incident-copy p > span {
  min-width: 0;
  overflow-wrap: anywhere;
}

.distance {
  flex-shrink: 0;
}

.status-pill {
  display: inline-flex;
  max-width: 9.5rem;
  min-height: 1.8rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.3rem 0.52rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  line-height: 1.2;
  text-align: center;
}

.row-chevron {
  flex-shrink: 0;
  color: var(--text-tertiary);
}

.muted-chevron {
  opacity: 0.35;
}

.empty {
  display: flex;
  min-height: 28rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.4rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.empty h3 {
  margin: 0.5rem 0 0.18rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.empty p {
  max-width: 500px;
}

.empty-action {
  margin-top: 0.7rem;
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
  width: 2.8rem;
  height: 1.55rem;
  margin-top: 0.15rem;
}

.ref-skeleton {
  width: 6rem;
  height: 0.58rem;
}

.title-skeleton {
  width: min(18rem, 72%);
  height: 0.82rem;
  margin-top: 0.34rem;
}

.location-skeleton {
  width: min(11rem, 72%);
  height: 0.6rem;
}

.status-skeleton {
  width: 5.2rem;
  height: 1.65rem;
  border-radius: 999px;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 1rem;
}

.compact-ui .intro-card,
.compact-ui .summary-card,
.compact-ui .map-panel,
.compact-ui .list-panel {
  padding: 0.75rem;
}

.compact-ui .incident-row {
  min-height: 4.7rem;
  padding: 0.62rem;
}

.compact-ui .incident-shell {
  min-height: 26rem;
}

.compact-ui .map-loading-shell {
  height: 23rem;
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

  .verified-chip,
  .refresh-chip,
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
    padding: 1rem 1rem 2rem;
  }

  .incident-row {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .status-pill {
    grid-column: 2;
    justify-self: start;
  }

  .row-chevron {
    grid-column: 2;
    grid-row: 1;
    justify-self: end;
    align-self: center;
  }

  .distance {
    flex-shrink: 1;
  }
}

@media (max-width: 520px) {
  .intro-title,
  .panel-title {
    align-items: flex-start;
  }

  .incident-copy p {
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .map-loading-shell {
    height: 20rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }
}
/* Match the compact heatmap metrics at narrow content widths, including
   phones and desktop layouts with the sidebar open. */
@container nearby-summary (max-width: 40rem) {
  .summary-card,
  .compact-ui .summary-card {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-content: start;
    align-items: start;
    gap: 0.3rem;
    padding: 0.45rem 0.38rem;
    border-radius: 0.6rem;
  }

  .summary-card .summary-icon {
    width: 1.65rem;
    height: 1.65rem;
    border-radius: 0.4rem;
  }

  .summary-card .summary-icon svg {
    width: 0.95rem;
    height: 0.95rem;
  }

  .summary-copy,
  .radius-field {
    display: grid;
    min-width: 0;
    gap: 0.25rem;
  }

  .summary-copy > .summary-label,
  .radius-field > .summary-label {
    font-size: var(--bfp-font-small);
    line-height: 1.25;
    overflow-wrap: anywhere;
  }

  .summary-label-full { display: none; }
  .summary-label-short { display: inline; }

  .summary-copy strong {
    margin: 0;
    font-size: 1.18rem;
    line-height: 1.15;
    overflow-wrap: anywhere;
  }

  .summary-copy .text-value {
    font-size: var(--bfp-font-meta);
    line-height: 1.25;
  }

  .radius-field select {
    min-height: 2rem;
    margin: 0;
    padding: 0.24rem 0.18rem;
    border-radius: 0.4rem;
    font-size: var(--bfp-font-small);
  }

  /* Keep helper descriptions available to screen readers. */
  .summary-copy small,
  .radius-field small {
    position: absolute;
    width: 1px;
    height: 1px;
    margin: -1px;
    padding: 0;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
  }

  .summary-copy .count-skeleton { max-width: 100%; }
}

@media (max-width: 700px) {
  .summary-grid { gap: 0.35rem; margin-bottom: 0.65rem; }
}

@media (max-width: 360px) {
  .content { padding-inline: 0.65rem; }
}
</style>
