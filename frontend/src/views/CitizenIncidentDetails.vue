<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="incident-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('incident.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            @click="router.back()"
          >
            <ArrowLeft :size="17" />
            <span>{{ t("incident.back") }}</span>
          </button>

          <button
            class="action-btn header-action"
            type="button"
            :disabled="initialLoading || refreshing"
            @click="refreshIncident"
          >
            <RefreshCw
              :size="17"
              :class="{ spinning: refreshing }"
            />
            <span>
              {{
                refreshing
                  ? t("incident.refreshing")
                  : t("incident.refresh")
              }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section
          v-if="loadError && !initialLoading && !incident"
          class="empty-state error-state"
        >
          <div class="empty-icon tone-red">
            <FileWarning :size="32" />
          </div>
          <h2>{{ t("incident.unavailableTitle") }}</h2>
          <p>{{ t("incident.unavailableHelp") }}</p>

          <div class="empty-actions">
            <button
              type="button"
              class="secondary-btn"
              @click="loadIncident"
            >
              <RefreshCw :size="16" />
              {{ t("common.retry") }}
            </button>

            <button
              type="button"
              class="primary-btn"
              @click="router.back()"
            >
              <ArrowLeft :size="16" />
              {{ t("incident.goBack") }}
            </button>
          </div>
        </section>

        <template v-else>
          <section
            v-if="loadError && incident"
            class="load-error"
            role="status"
          >
            <div class="load-error-icon">
              <CircleAlert :size="20" />
            </div>

            <div>
              <strong>{{ t("incident.refreshErrorTitle") }}</strong>
              <p>{{ t("incident.refreshErrorHelp") }}</p>
            </div>

            <button
              type="button"
              class="secondary-btn"
              @click="refreshIncident"
            >
              <RefreshCw :size="16" />
              {{ t("common.retry") }}
            </button>
          </section>

          <section class="incident-hero">
            <div class="hero-main">
              <div class="reference-row">
                <span class="reference-chip">
                  <Flame :size="14" />
                  <span
                    v-if="initialLoading"
                    class="skeleton ref-skeleton"
                  ></span>
                  <template v-else>
                    {{
                      incident?.incident_number ||
                      t("incident.numberFallback", {
                        id: incident?.id || "—",
                      })
                    }}
                  </template>
                </span>

                <span class="privacy-chip">
                  <ShieldCheck :size="14" />
                  {{ t("incident.verifiedIncident") }}
                </span>
              </div>

              <span
                v-if="initialLoading"
                class="skeleton hero-title-skeleton"
              ></span>
              <h1 v-else>
                {{
                  incident?.title ||
                  incidentTypeLabel(incident?.incident_type)
                }}
              </h1>

              <div class="hero-location">
                <MapPin :size="17" />

                <span>
                  <span
                    v-if="initialLoading"
                    class="skeleton location-skeleton"
                  ></span>
                  <template v-else>
                    {{
                      incident?.location?.barangay ||
                      incident?.barangay ||
                      t("incident.verifiedLocation")
                    }}
                  </template>

                  <small>
                    {{ t("incident.approximateLocation") }}
                  </small>
                </span>
              </div>
            </div>

            <div class="hero-status">
              <span class="status-label">
                {{ t("incident.currentStatus") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton status-skeleton"
              ></span>

              <span
                v-else
                class="status-pill"
                :class="statusTone(incident?.status)"
              >
                {{ statusLabel(incident?.status) }}
              </span>
            </div>
          </section>

          <section
            class="summary-grid"
            :aria-label="t('incident.summaryAria')"
          >
            <article class="summary-card">
              <div class="summary-icon tone-red">
                <Siren :size="20" />
              </div>

              <div class="summary-copy">
                <span>{{ t("incident.priority") }}</span>

                <span
                  v-if="initialLoading"
                  class="skeleton summary-value-skeleton"
                ></span>
                <strong v-else>
                  {{ priorityLabel(incident?.priority) }}
                </strong>

                <small>{{ t("incident.priorityHelp") }}</small>
              </div>
            </article>

            <article class="summary-card">
              <div class="summary-icon tone-orange">
                <TriangleAlert :size="20" />
              </div>

              <div class="summary-copy">
                <span>{{ t("incident.severity") }}</span>

                <span
                  v-if="initialLoading"
                  class="skeleton summary-value-skeleton"
                ></span>
                <strong v-else>
                  {{ severityLabel(incident?.severity) }}
                </strong>

                <small>{{ t("incident.severityHelp") }}</small>
              </div>
            </article>

            <article class="summary-card">
              <div class="summary-icon tone-purple">
                <Flame :size="20" />
              </div>

              <div class="summary-copy">
                <span>{{ t("incident.incidentType") }}</span>

                <span
                  v-if="initialLoading"
                  class="skeleton summary-value-skeleton wide"
                ></span>
                <strong v-else>
                  {{ incidentTypeLabel(incident?.incident_type) }}
                </strong>

                <small>{{ t("incident.typeHelp") }}</small>
              </div>
            </article>

            <article class="summary-card">
              <div class="summary-icon tone-blue">
                <Building2 :size="20" />
              </div>

              <div class="summary-copy">
                <span>{{ t("incident.respondingStation") }}</span>

                <span
                  v-if="initialLoading"
                  class="skeleton summary-value-skeleton wide"
                ></span>
                <strong v-else>
                  {{
                    incident?.station?.name ||
                    t("incident.notAssigned")
                  }}
                </strong>

                <small>{{ t("incident.stationHelp") }}</small>
              </div>
            </article>
          </section>

          <div class="detail-grid">
            <section class="info-card response-card">
              <div class="card-heading">
                <div class="heading-main">
                  <div class="section-icon tone-orange">
                    <Activity :size="19" />
                  </div>

                  <div>
                    <span class="eyebrow">
                      {{ t("incident.operationalEyebrow") }}
                    </span>
                    <h2>{{ t("incident.currentResponse") }}</h2>
                    <p>{{ t("incident.currentResponseHelp") }}</p>
                  </div>
                </div>
              </div>

              <dl class="response-details">
                <div>
                  <dt>
                    <Activity :size="14" />
                    {{ t("incident.currentStatus") }}
                  </dt>
                  <dd>
                    <span
                      v-if="initialLoading"
                      class="skeleton detail-value-skeleton"
                    ></span>
                    <template v-else>
                      {{ statusLabel(incident?.status) }}
                    </template>
                  </dd>
                </div>

                <div>
                  <dt>
                    <ShieldCheck :size="14" />
                    {{ t("incident.verified") }}
                  </dt>
                  <dd>
                    <span
                      v-if="initialLoading"
                      class="skeleton detail-value-skeleton wide"
                    ></span>
                    <template v-else>
                      {{
                        formatLocalizedDateTime(
                          incident?.verified_at,
                        )
                      }}
                    </template>
                  </dd>
                </div>

                <div>
                  <dt>
                    <Clock3 :size="14" />
                    {{ t("incident.lastUpdated") }}
                  </dt>
                  <dd>
                    <span
                      v-if="initialLoading"
                      class="skeleton detail-value-skeleton wide"
                    ></span>
                    <template v-else>
                      {{
                        formatLocalizedDateTime(
                          incident?.updated_at,
                        )
                      }}
                    </template>
                  </dd>
                </div>

                <div>
                  <dt>
                    <Building2 :size="14" />
                    {{ t("incident.station") }}
                  </dt>
                  <dd>
                    <span
                      v-if="initialLoading"
                      class="skeleton detail-value-skeleton"
                    ></span>
                    <template v-else>
                      {{
                        incident?.station?.name ||
                        t("incident.notAssigned")
                      }}
                    </template>
                  </dd>
                </div>
              </dl>

              <button
                v-if="
                  !initialLoading &&
                  incident?.station?.contact_number
                "
                class="station-contact"
                type="button"
                @click="askCallStation"
              >
                <Phone :size="16" />

                <span>
                  <small>
                    {{ t("incident.stationContact") }}
                  </small>
                  {{ incident.station.contact_number }}
                </span>
              </button>
            </section>

            <section class="info-card map-card">
              <div class="card-heading">
                <div class="heading-main">
                  <div class="section-icon tone-green">
                    <MapPinned :size="19" />
                  </div>

                  <div>
                    <span class="eyebrow">
                      {{ t("incident.locationEyebrow") }}
                    </span>
                    <h2>{{ t("incident.mapTitle") }}</h2>
                    <p>{{ t("incident.mapHelp") }}</p>
                  </div>
                </div>
              </div>

              <div
                v-if="initialLoading"
                class="map-loading-shell"
                :aria-label="t('incident.loadingMap')"
              >
                <MapPinned :size="30" />
                <span class="skeleton map-loading"></span>
              </div>

              <div
                v-else-if="hasIncidentCoordinates"
                class="map-shell"
              >
                <IncidentMap
                  :incidents="mapItems"
                  :show-legend="false"
                />
              </div>

              <div v-else class="map-empty">
                <MapPin :size="28" />
                <strong>{{ t("incident.noMapLocation") }}</strong>
                <p>{{ t("incident.noMapLocationHelp") }}</p>
              </div>
            </section>
          </div>

          <section class="timeline-card">
            <div class="timeline-header">
              <div class="heading-main">
                <div class="section-icon tone-purple">
                  <History :size="19" />
                </div>

                <div>
                  <span class="eyebrow">
                    {{ t("incident.timelineEyebrow") }}
                  </span>
                  <h2>{{ t("incident.responseHistory") }}</h2>
                  <p class="timeline-intro">
                    {{ t("incident.timelineHelp") }}
                  </p>
                </div>
              </div>

              <div class="timeline-tools">
                <span class="timeline-count">
                  <span
                    v-if="initialLoading"
                    class="skeleton timeline-count-skeleton"
                  ></span>
                  <template v-else>
                    {{
                      t("incident.updateCount", {
                        count: timelineEvents.length,
                      })
                    }}
                  </template>
                </span>

                <span class="timeline-order-chip">
                  <ArrowDown :size="15" />
                  {{ t("incident.newestFirst") }}
                </span>
              </div>
            </div>

            <div
              v-if="initialLoading"
              class="timeline-list"
              :aria-label="t('incident.loadingTimeline')"
            >
              <article
                v-for="n in TIMELINE_PER_PAGE"
                :key="`timeline-loading-${n}`"
                class="timeline-event"
              >
                <div class="timeline-rail">
                  <div class="timeline-marker neutral">
                    <span class="skeleton marker-skeleton"></span>
                  </div>
                  <span
                    v-if="n < TIMELINE_PER_PAGE"
                    class="timeline-line"
                  ></span>
                </div>

                <div class="timeline-content">
                  <div class="event-top-row">
                    <div class="event-title-wrap loading-title-wrap">
                      <span
                        class="skeleton event-title-skeleton"
                      ></span>
                      <span
                        class="skeleton event-status-skeleton"
                      ></span>
                    </div>

                    <span
                      class="skeleton event-time-skeleton"
                    ></span>
                  </div>

                  <span
                    class="skeleton event-description-skeleton"
                  ></span>
                  <span
                    class="skeleton event-description-skeleton short"
                  ></span>

                  <div class="event-meta">
                    <span>
                      <Clock3 :size="14" />
                      <span
                        class="skeleton event-meta-skeleton"
                      ></span>
                    </span>
                  </div>
                </div>
              </article>
            </div>

            <div
              v-else-if="pagedTimelineEvents.length"
              class="timeline-list"
            >
              <article
                v-for="(event, index) in pagedTimelineEvents"
                :key="
                  event.id ||
                  `${event.occurred_at}-${index}`
                "
                class="timeline-event"
                :class="{
                  latest:
                    timelinePage === 1 &&
                    index === 0,
                }"
              >
                <div
                  class="timeline-rail"
                  aria-hidden="true"
                >
                  <div
                    class="timeline-marker"
                    :class="eventTone(event)"
                  >
                    <component
                      :is="eventIcon(event)"
                      :size="19"
                    />
                  </div>

                  <span
                    v-if="
                      index <
                      pagedTimelineEvents.length - 1
                    "
                    class="timeline-line"
                  ></span>
                </div>

                <div class="timeline-content">
                  <div class="event-top-row">
                    <div class="event-title-wrap">
                      <h3>{{ eventTitle(event) }}</h3>

                      <span
                        v-if="
                          timelinePage === 1 &&
                          index === 0
                        "
                        class="latest-badge"
                      >
                        <Sparkles :size="13" />
                        {{ t("incident.latest") }}
                      </span>

                      <span
                        class="event-status"
                        :class="eventTone(event)"
                      >
                        {{ eventStatus(event) }}
                      </span>
                    </div>

                    <time
                      :datetime="
                        event.occurred_at ||
                        event.created_at
                      "
                    >
                      {{
                        formatLocalizedDateTime(
                          event.occurred_at ||
                          event.created_at,
                        )
                      }}
                    </time>
                  </div>

                  <p class="event-description">
                    {{ eventDescription(event) }}
                  </p>

                  <div class="event-meta">
                    <span
                      v-if="
                        event.actor?.name ||
                        event.user?.name
                      "
                    >
                      <UserRound :size="14" />
                      {{
                        event.actor?.name ||
                        event.user?.name
                      }}
                    </span>

                    <span v-if="event.source">
                      <Radio :size="14" />
                      {{ humanize(event.source) }}
                    </span>

                    <span>
                      <Clock3 :size="14" />
                      {{
                        relativeTime(
                          event.occurred_at ||
                          event.created_at,
                        )
                      }}
                    </span>
                  </div>
                </div>
              </article>
            </div>

            <div v-else class="timeline-empty">
              <History :size="30" />
              <h3>{{ t("incident.noUpdates") }}</h3>
              <p>{{ t("incident.noUpdatesHelp") }}</p>
            </div>

            <div
              v-if="
                !initialLoading &&
                timelineTotalPages > 1
              "
              class="timeline-pagination"
              :aria-label="t('incident.timelinePaginationAria')"
            >
              <div class="page-summary">
                <span>
                  {{
                    t("incident.showingUpdates", {
                      start: timelinePageStart,
                      end: timelinePageEnd,
                      total: timelineEvents.length,
                    })
                  }}
                </span>

                <strong>
                  {{
                    t("incident.pageOf", {
                      page: timelinePage,
                      total: timelineTotalPages,
                    })
                  }}
                </strong>
              </div>

              <div class="page-controls">
                <button
                  type="button"
                  class="page-btn"
                  :disabled="timelinePage <= 1"
                  @click="timelinePage -= 1"
                >
                  <ChevronLeft :size="17" />
                  <span>{{ t("common.previous") }}</span>
                </button>

                <button
                  type="button"
                  class="page-btn"
                  :disabled="
                    timelinePage >= timelineTotalPages
                  "
                  @click="timelinePage += 1"
                >
                  <span>{{ t("common.next") }}</span>
                  <ChevronRight :size="17" />
                </button>
              </div>
            </div>
          </section>

          <section class="safety-card">
            <div class="safety-icon">
              <ShieldAlert :size="22" />
            </div>

            <div>
              <span class="eyebrow">
                {{ t("incident.safetyEyebrow") }}
              </span>
              <h2>{{ t("incident.safetyTitle") }}</h2>
              <p>{{ t("incident.safetyHelp") }}</p>
            </div>
          </section>
        </template>
      </main>

      <ConfirmationModal
        v-model="callConfirmation"
        variant="warning"
        :title="t('incident.callConfirmTitle')"
        :description="callConfirmDescription"
        :confirm-text="t('incident.callConfirmButton')"
        @confirm="callStation"
      />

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
  watch,
} from "vue";
import {
  useRoute,
  useRouter,
} from "vue-router";
import {
  Activity,
  ArrowDown,
  ArrowLeft,
  Building2,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  CircleDot,
  Clock3,
  FileCheck2,
  FileWarning,
  Flame,
  History,
  LoaderCircle,
  MapPin,
  MapPinned,
  Phone,
  Radio,
  RefreshCw,
  ShieldAlert,
  ShieldCheck,
  Siren,
  Sparkles,
  TimerReset,
  TriangleAlert,
  Truck,
  UserRound,
  UsersRound,
  Waves,
} from "lucide-vue-next";

import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentMap from "../components/IncidentMap.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useAuth } from "../composables/useAuth";
import { fetchCitizenIncident } from "../services/incidents";
import { subscribeUser } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const TIMELINE_PER_PAGE = 4;

const messages = {
  en: {
    "incident.pageTitle": "Incident Response",
    "incident.back": "Back",
    "incident.refresh": "Refresh",
    "incident.refreshing": "Refreshing...",
    "incident.unavailableTitle": "Incident unavailable",
    "incident.unavailableHelp":
      "The incident could not be displayed or may no longer be available to your account.",
    "incident.goBack": "Go back",
    "incident.refreshErrorTitle":
      "Incident details could not be refreshed",
    "incident.refreshErrorHelp":
      "The last loaded response information remains visible. Retry to request the latest BFP update.",
    "incident.numberFallback": "Incident #{id}",
    "incident.verifiedIncident": "Verified incident",
    "incident.verifiedLocation": "Verified incident location",
    "incident.approximateLocation":
      "Approximate citizen-visible location",
    "incident.currentStatus": "Current status",
    "incident.summaryAria": "Incident summary",
    "incident.priority": "Priority",
    "incident.priorityHelp": "Operational response priority",
    "incident.severity": "Severity",
    "incident.severityHelp": "Verified incident severity",
    "incident.incidentType": "Incident type",
    "incident.typeHelp": "Official incident classification",
    "incident.respondingStation": "Responding station",
    "incident.stationHelp": "BFP station assigned to the incident",
    "incident.notAssigned": "Not yet assigned",
    "incident.operationalEyebrow": "Operational update",
    "incident.currentResponse": "Current response",
    "incident.currentResponseHelp":
      "Latest citizen-visible response information from BFP.",
    "incident.verified": "Verified",
    "incident.lastUpdated": "Last updated",
    "incident.station": "Station",
    "incident.stationContact": "Station contact",
    "incident.locationEyebrow": "Location awareness",
    "incident.mapTitle": "Verified incident map",
    "incident.mapHelp":
      "The citizen view uses the privacy-safe incident location provided by BFP-Alert.",
    "incident.loadingMap": "Loading verified incident map",
    "incident.noMapLocation": "No mapped location available",
    "incident.noMapLocationHelp":
      "A privacy-safe map coordinate is not available for this incident.",
    "incident.timelineEyebrow": "Incident response timeline",
    "incident.responseHistory": "Response history",
    "incident.timelineHelp":
      "Follow the verified incident from its latest response update back to earlier stages.",
    "incident.updateCount": "{count} update(s)",
    "incident.newestFirst": "Newest first",
    "incident.loadingTimeline": "Loading response timeline",
    "incident.latest": "Latest",
    "incident.noUpdates": "No response updates yet",
    "incident.noUpdatesHelp":
      "BFP-verified response updates will appear here as the incident progresses.",
    "incident.timelinePaginationAria": "Response timeline pagination",
    "incident.showingUpdates":
      "Showing updates {start}–{end} of {total}",
    "incident.pageOf": "Page {page} of {total}",
    "incident.safetyEyebrow": "Safety reminder",
    "incident.safetyTitle":
      "Keep a safe distance from the incident",
    "incident.safetyHelp":
      "Stay away from the affected area and follow instructions from BFP personnel and local authorities. Do not approach the scene just to observe the response.",
    "incident.loadErrorTitle": "Unable to load incident",
    "incident.loadErrorFallback":
      "Incident details could not be loaded. Please try again.",
    "incident.callConfirmTitle": "Call the responding station?",
    "incident.callConfirmDescription":
      "Confirm to open your device's phone service and call {station} at {number}.",
    "incident.callConfirmButton": "Continue to call",
    "incident.notSet": "Not set",
    "incident.notAvailable": "Not available",
    "type.fire": "Fire",
    "type.smoke": "Smoke",
    "type.chemical": "Chemical",
    "type.other": "Other",
    "priority.low": "Low",
    "priority.medium": "Medium",
    "priority.high": "High",
    "priority.critical": "Critical",
    "severity.low": "Low",
    "severity.medium": "Medium",
    "severity.high": "High",
    "severity.critical": "Critical",
    "timeline.verified.title": "Incident verified by BFP",
    "timeline.verified.description":
      "BFP confirmed the reported incident and created an official response record.",
    "timeline.assigned.title": "Response personnel assigned",
    "timeline.assigned.description":
      "BFP assigned personnel or response resources to the incident.",
    "timeline.responding.title": "Responders are on the way",
    "timeline.responding.description":
      "Assigned responders are traveling toward the verified incident location.",
    "timeline.on_scene.title": "Responders arrived on scene",
    "timeline.on_scene.description":
      "Responders reached the incident area and began on-scene operations.",
    "timeline.contained.title": "Fire contained",
    "timeline.contained.description":
      "BFP marked the fire as contained and continued monitoring the scene.",
    "timeline.resolved.title": "Incident resolved",
    "timeline.resolved.description":
      "BFP completed the response and marked the incident as resolved.",
    "timeline.cancelled.title": "Incident cancelled",
    "timeline.cancelled.description":
      "The incident response was cancelled by an authorized BFP user.",
    "timeline.defaultDescription":
      "BFP recorded a new update for this incident.",
    "time.unavailable": "Time unavailable",
    "time.justNow": "Just now",
    "time.minutesAgo": "{count} min ago",
    "time.hoursAgo": "{count} hr ago",
    "time.daysAgo": "{count} day(s) ago",
  },

  fil: {
    "incident.pageTitle": "Pagtugon sa Insidente",
    "incident.back": "Bumalik",
    "incident.refresh": "I-refresh",
    "incident.refreshing": "Nire-refresh...",
    "incident.unavailableTitle": "Hindi available ang insidente",
    "incident.unavailableHelp":
      "Hindi maipakita ang insidente o maaaring hindi na ito available sa iyong account.",
    "incident.goBack": "Bumalik",
    "incident.refreshErrorTitle":
      "Hindi na-refresh ang detalye ng insidente",
    "incident.refreshErrorHelp":
      "Mananatiling nakikita ang huling na-load na impormasyon. Subukan muli upang makuha ang pinakabagong update ng BFP.",
    "incident.numberFallback": "Insidente #{id}",
    "incident.verifiedIncident": "Beripikadong insidente",
    "incident.verifiedLocation": "Beripikadong lokasyon ng insidente",
    "incident.approximateLocation":
      "Tinatayang lokasyong nakikita ng mamamayan",
    "incident.currentStatus": "Kasalukuyang katayuan",
    "incident.summaryAria": "Buod ng insidente",
    "incident.priority": "Prayoridad",
    "incident.priorityHelp": "Prayoridad sa operasyonal na pagtugon",
    "incident.severity": "Tindi",
    "incident.severityHelp": "Beripikadong tindi ng insidente",
    "incident.incidentType": "Uri ng insidente",
    "incident.typeHelp": "Opisyal na klasipikasyon ng insidente",
    "incident.respondingStation": "Tumutugong istasyon",
    "incident.stationHelp": "Istasyon ng BFP na nakatalaga sa insidente",
    "incident.notAssigned": "Hindi pa naitatalaga",
    "incident.operationalEyebrow": "Operasyonal na update",
    "incident.currentResponse": "Kasalukuyang pagtugon",
    "incident.currentResponseHelp":
      "Pinakabagong impormasyong maaaring makita ng mamamayan mula sa BFP.",
    "incident.verified": "Beripikado",
    "incident.lastUpdated": "Huling na-update",
    "incident.station": "Istasyon",
    "incident.stationContact": "Kontak ng istasyon",
    "incident.locationEyebrow": "Kaalaman sa lokasyon",
    "incident.mapTitle": "Mapa ng beripikadong insidente",
    "incident.mapHelp":
      "Ginagamit ng citizen view ang privacy-safe na lokasyong ibinigay ng BFP-Alert.",
    "incident.loadingMap": "Naglo-load ng mapa ng insidente",
    "incident.noMapLocation": "Walang available na lokasyon sa mapa",
    "incident.noMapLocationHelp":
      "Walang privacy-safe na coordinate na available para sa insidenteng ito.",
    "incident.timelineEyebrow": "Timeline ng pagtugon sa insidente",
    "incident.responseHistory": "Kasaysayan ng pagtugon",
    "incident.timelineHelp":
      "Subaybayan ang beripikadong insidente mula sa pinakabagong update pabalik sa mga naunang yugto.",
    "incident.updateCount": "{count} update",
    "incident.newestFirst": "Pinakabago muna",
    "incident.loadingTimeline": "Naglo-load ng timeline ng pagtugon",
    "incident.latest": "Pinakabago",
    "incident.noUpdates": "Wala pang update sa pagtugon",
    "incident.noUpdatesHelp":
      "Dito lalabas ang mga beripikadong update ng BFP habang umuusad ang insidente.",
    "incident.timelinePaginationAria":
      "Paglipat ng pahina ng timeline ng pagtugon",
    "incident.showingUpdates":
      "Ipinapakita ang update {start}–{end} sa {total}",
    "incident.pageOf": "Pahina {page} ng {total}",
    "incident.safetyEyebrow": "Paalala sa kaligtasan",
    "incident.safetyTitle":
      "Panatilihin ang ligtas na distansya mula sa insidente",
    "incident.safetyHelp":
      "Lumayo sa apektadong lugar at sundin ang tagubilin ng mga tauhan ng BFP at lokal na awtoridad. Huwag lumapit sa lugar para lamang manood ng pagtugon.",
    "incident.loadErrorTitle": "Hindi ma-load ang insidente",
    "incident.loadErrorFallback":
      "Hindi ma-load ang detalye ng insidente. Subukan muli.",
    "incident.callConfirmTitle":
      "Tawagan ang tumutugong istasyon?",
    "incident.callConfirmDescription":
      "Kumpirmahin upang buksan ang phone service ng iyong device at tawagan ang {station} sa {number}.",
    "incident.callConfirmButton": "Magpatuloy sa pagtawag",
    "incident.notSet": "Hindi nakatakda",
    "incident.notAvailable": "Hindi available",
    "type.fire": "Sunog",
    "type.smoke": "Usok",
    "type.chemical": "Kemikal",
    "type.other": "Iba pa",
    "priority.low": "Mababa",
    "priority.medium": "Katamtaman",
    "priority.high": "Mataas",
    "priority.critical": "Kritikal",
    "severity.low": "Mababa",
    "severity.medium": "Katamtaman",
    "severity.high": "Mataas",
    "severity.critical": "Kritikal",
    "timeline.verified.title": "Beripikado ng BFP ang insidente",
    "timeline.verified.description":
      "Kinumpirma ng BFP ang iniulat na insidente at gumawa ng opisyal na rekord ng pagtugon.",
    "timeline.assigned.title": "Naitalaga ang mga tauhan sa pagtugon",
    "timeline.assigned.description":
      "Nagtalaga ang BFP ng mga tauhan o response resources sa insidente.",
    "timeline.responding.title": "Papunta na ang mga responder",
    "timeline.responding.description":
      "Papunta ang mga nakatalagang responder sa beripikadong lokasyon ng insidente.",
    "timeline.on_scene.title": "Dumating na ang mga responder sa lugar",
    "timeline.on_scene.description":
      "Dumating ang mga responder sa lugar at sinimulan ang on-scene operations.",
    "timeline.contained.title": "Nakontrol ang sunog",
    "timeline.contained.description":
      "Minarkahan ng BFP na kontrolado na ang sunog at ipinagpatuloy ang pagmamanman sa lugar.",
    "timeline.resolved.title": "Nalutas ang insidente",
    "timeline.resolved.description":
      "Nakumpleto ng BFP ang pagtugon at minarkahang resolved ang insidente.",
    "timeline.cancelled.title": "Kinansela ang insidente",
    "timeline.cancelled.description":
      "Kinansela ng awtorisadong BFP user ang pagtugon sa insidente.",
    "timeline.defaultDescription":
      "Nagtala ang BFP ng bagong update para sa insidenteng ito.",
    "time.unavailable": "Hindi available ang oras",
    "time.justNow": "Ngayon lang",
    "time.minutesAgo": "{count} min ang nakalipas",
    "time.hoursAgo": "{count} oras ang nakalipas",
    "time.daysAgo": "{count} araw ang nakalipas",
  },
};

const route = useRoute();
const router = useRouter();

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(messages);
const { user } = useAuth();

const incident = ref(null);
const initialLoading = ref(true);
const refreshing = ref(false);
const loadError = ref(false);
const timelinePage = ref(1);
const callConfirmation = ref(false);

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let unsubscribeRealtime = null;

const timelineEvents = computed(() => {
  const events = Array.isArray(
    incident.value?.status_history,
  )
    ? [...incident.value.status_history]
    : [];

  return events.sort(
    (a, b) =>
      eventTimestamp(b) -
      eventTimestamp(a),
  );
});

const timelineTotalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      timelineEvents.value.length /
        TIMELINE_PER_PAGE,
    ),
  ),
);

const pagedTimelineEvents = computed(() => {
  const start =
    (timelinePage.value - 1) *
    TIMELINE_PER_PAGE;

  return timelineEvents.value.slice(
    start,
    start + TIMELINE_PER_PAGE,
  );
});

const timelinePageStart = computed(() =>
  timelineEvents.value.length
    ? (timelinePage.value - 1) *
        TIMELINE_PER_PAGE +
      1
    : 0,
);

const timelinePageEnd = computed(() =>
  Math.min(
    timelinePage.value * TIMELINE_PER_PAGE,
    timelineEvents.value.length,
  ),
);

watch(timelineTotalPages, (total) => {
  if (timelinePage.value > total) {
    timelinePage.value = total;
  }
});

const hasIncidentCoordinates = computed(() => {
  const latitude =
    incident.value?.location?.latitude ??
    incident.value?.location?.lat ??
    incident.value?.latitude;

  const longitude =
    incident.value?.location?.longitude ??
    incident.value?.location?.lng ??
    incident.value?.longitude;

  const lat = Number(latitude);
  const lng = Number(longitude);

  return (
    Number.isFinite(lat) &&
    Number.isFinite(lng) &&
    lat >= -90 &&
    lat <= 90 &&
    lng >= -180 &&
    lng <= 180
  );
});

const mapItems = computed(() => {
  if (!incident.value || !hasIncidentCoordinates.value) {
    return [];
  }

  const latitude =
    incident.value.location?.latitude ??
    incident.value.location?.lat ??
    incident.value.latitude;

  const longitude =
    incident.value.location?.longitude ??
    incident.value.location?.lng ??
    incident.value.longitude;

  return [
    {
      ...incident.value,
      location: {
        ...(incident.value.location || {}),
        latitude: Number(latitude),
        longitude: Number(longitude),
      },
    },
  ];
});

const callConfirmDescription = computed(() =>
  t("incident.callConfirmDescription", {
    station:
      incident.value?.station?.name ||
      t("incident.respondingStation"),
    number:
      incident.value?.station?.contact_number ||
      "—",
  }),
);

function showError(error) {
  Object.assign(notice, {
    open: true,
    variant: "error",
    title: t("incident.loadErrorTitle"),
    message: firstApiError(
      error,
      t("incident.loadErrorFallback"),
    ),
  });
}

async function requestIncident({
  initial = false,
  silent = false,
} = {}) {
  if (initial) {
    initialLoading.value = true;
  } else if (!silent) {
    refreshing.value = true;
  }

  try {
    const data = await fetchCitizenIncident(
      route.params.id,
    );

    incident.value = data?.incident || null;
    loadError.value = !incident.value;

    if (incident.value) {
      timelinePage.value = Math.min(
        timelinePage.value,
        Math.max(
          1,
          Math.ceil(
            timelineEvents.value.length /
              TIMELINE_PER_PAGE,
          ),
        ),
      );
    }
  } catch (error) {
    loadError.value = true;

    if (!silent || !incident.value) {
      showError(error);
    }
  } finally {
    if (initial) {
      initialLoading.value = false;
    }

    if (!silent) {
      refreshing.value = false;
    }
  }
}

async function loadIncident() {
  await requestIncident({
    initial: true,
    silent: false,
  });
}

async function refreshIncident() {
  await requestIncident({
    initial: false,
    silent: false,
  });
}

function askCallStation() {
  if (!incident.value?.station?.contact_number) {
    return;
  }

  callConfirmation.value = true;
}

function callStation({ close } = {}) {
  const number =
    incident.value?.station?.contact_number;

  if (!number) {
    close?.();
    callConfirmation.value = false;
    return;
  }

  close?.();
  callConfirmation.value = false;
  window.location.href = `tel:${number}`;
}

function normalizeKey(value, fallback = "") {
  return String(value || fallback)
    .trim()
    .toLowerCase()
    .replaceAll("-", "_")
    .replaceAll(" ", "_");
}

function statusLabel(value) {
  const key = normalizeKey(value, "verified");
  const translated = t(`status.${key}`);

  return translated === `status.${key}`
    ? humanize(value)
    : translated;
}

function statusTone(value) {
  return {
    verified: "status-green",
    assigned: "status-yellow",
    responding: "status-orange",
    on_scene: "status-red",
    contained: "status-blue",
    resolved: "status-green",
    cancelled: "status-red",
  }[normalizeKey(value)] || "status-gray";
}

function incidentTypeLabel(value) {
  const key = normalizeKey(value, "other");
  const translated = t(`type.${key}`);

  return translated === `type.${key}`
    ? humanize(value)
    : translated;
}

function priorityLabel(value) {
  if (!value) return t("incident.notSet");

  const key = normalizeKey(value);
  const translated = t(`priority.${key}`);

  return translated === `priority.${key}`
    ? humanize(value)
    : translated;
}

function severityLabel(value) {
  if (!value) return t("incident.notSet");

  const key = normalizeKey(value);
  const translated = t(`severity.${key}`);

  return translated === `severity.${key}`
    ? humanize(value)
    : translated;
}

function normalizedEventStatus(event) {
  return normalizeKey(
    event?.status ||
      event?.new_status ||
      event?.to_status ||
      event?.event ||
      event?.title,
    "update",
  );
}

function normalizedTimelineKind(event) {
  const status = normalizedEventStatus(event);

  if (
    ["resolved", "completed", "closed"].some(
      (item) => status.includes(item),
    )
  ) {
    return "resolved";
  }

  if (
    ["contained", "under_control"].some(
      (item) => status.includes(item),
    )
  ) {
    return "contained";
  }

  if (status.includes("on_scene")) {
    return "on_scene";
  }

  if (
    ["responding", "en_route", "dispatch"].some(
      (item) => status.includes(item),
    )
  ) {
    return "responding";
  }

  if (
    ["assigned", "personnel_assigned"].some(
      (item) => status.includes(item),
    )
  ) {
    return "assigned";
  }

  if (
    ["verified", "confirmed", "approved"].some(
      (item) => status.includes(item),
    )
  ) {
    return "verified";
  }

  if (
    ["rejected", "cancelled", "canceled"].some(
      (item) => status.includes(item),
    )
  ) {
    return "cancelled";
  }

  return status;
}

function eventTimestamp(event) {
  const value =
    event?.occurred_at ||
    event?.created_at ||
    event?.updated_at;

  const timestamp = new Date(
    value || 0,
  ).getTime();

  return Number.isNaN(timestamp)
    ? 0
    : timestamp;
}

function eventTone(event) {
  const kind = normalizedTimelineKind(event);

  if (kind === "resolved") return "success";
  if (kind === "contained") return "contained";

  if (
    ["responding", "on_scene"].includes(kind)
  ) {
    return "response";
  }

  if (kind === "assigned") return "assigned";
  if (kind === "verified") return "verified";
  if (kind === "cancelled") return "danger";

  return "neutral";
}

function eventIcon(event) {
  const kind = normalizedTimelineKind(event);

  if (kind === "resolved") return CheckCircle2;
  if (kind === "contained") return Waves;
  if (kind === "on_scene") return Siren;
  if (kind === "responding") return Truck;
  if (kind === "assigned") return UsersRound;
  if (kind === "verified") return FileCheck2;
  if (kind === "cancelled") return FileWarning;

  if (
    normalizedEventStatus(event).includes("review")
  ) {
    return TimerReset;
  }

  return CircleDot;
}

function eventTitle(event) {
  if (event?.title) {
    return event.title;
  }

  const kind = normalizedTimelineKind(event);
  const translated = t(`timeline.${kind}.title`);

  if (translated !== `timeline.${kind}.title`) {
    return translated;
  }

  return humanize(kind || "update");
}

function eventStatus(event) {
  return statusLabel(
    normalizedTimelineKind(event),
  );
}

function eventDescription(event) {
  if (event?.description) {
    return event.description;
  }

  if (event?.notes) {
    return event.notes;
  }

  if (event?.message) {
    return event.message;
  }

  const kind = normalizedTimelineKind(event);
  const translated = t(
    `timeline.${kind}.description`,
  );

  if (
    translated !==
    `timeline.${kind}.description`
  ) {
    return translated;
  }

  return t("timeline.defaultDescription");
}

function humanize(value) {
  if (
    value === null ||
    value === undefined ||
    value === ""
  ) {
    return t("incident.notAvailable");
  }

  return String(value)
    .replace(/[_-]+/g, " ")
    .replace(
      /\b\w/g,
      (letter) => letter.toUpperCase(),
    );
}

function formatLocalizedDateTime(value) {
  if (!value) {
    return t("incident.notAvailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("incident.notAvailable");
  }

  return new Intl.DateTimeFormat(locale.value, {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(date);
}

function relativeTime(value) {
  if (!value) {
    return t("time.unavailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("time.unavailable");
  }

  const diffMs = Date.now() - date.getTime();
  const diffMinutes = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMinutes < 1) {
    return t("time.justNow");
  }

  if (diffMinutes < 60) {
    return t("time.minutesAgo", {
      count: diffMinutes,
    });
  }

  if (diffHours < 24) {
    return t("time.hoursAgo", {
      count: diffHours,
    });
  }

  if (diffDays < 7) {
    return t("time.daysAgo", {
      count: diffDays,
    });
  }

  return formatLocalizedDateTime(value);
}

onMounted(async () => {
  await loadIncident();

  unsubscribeRealtime = subscribeUser(
    user.value?.id,
    {
      onNotification: ({ notification }) => {
        if (
          Number(
            notification?.data?.incident_id,
          ) === Number(route.params.id)
        ) {
          requestIncident({
            initial: false,
            silent: true,
          });
        }
      },
    },
  );
});

onBeforeUnmount(() => {
  unsubscribeRealtime?.();
});
</script>

<style scoped>
.incident-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1160px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.4rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.header-action,
.primary-btn,
.secondary-btn,
.station-contact,
.page-btn {
  font: inherit;
}

.header-action {
  display: inline-flex;
  min-height: 2.42rem;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.52rem 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.header-action:hover:not(:disabled) {
  border-color: rgba(255, 68, 68, 0.45);
  color: #ff4444;
}

.header-action:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.load-error,
.incident-hero,
.summary-card,
.info-card,
.timeline-card,
.safety-card,
.empty-state {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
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
  display: inline-flex;
  width: 2.3rem;
  height: 2.3rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.72rem;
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

.incident-hero {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.9rem;
  padding: 1rem;
  border-radius: 1rem;
}

.hero-main {
  min-width: 0;
  flex: 1;
}

.reference-row {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
  margin-bottom: 0.58rem;
}

.reference-chip,
.privacy-chip,
.timeline-order-chip,
.timeline-count,
.latest-badge,
.event-status {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  border-radius: 999px;
  font-weight: 800;
}

.reference-chip {
  min-height: 1.85rem;
  padding: 0.34rem 0.56rem;
  border: 1px solid rgba(220, 38, 38, 0.2);
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
  font-size: var(--bfp-font-meta);
}

.privacy-chip {
  min-height: 1.85rem;
  padding: 0.34rem 0.56rem;
  border: 1px solid rgba(34, 197, 94, 0.2);
  background: rgba(34, 197, 94, 0.09);
  color: #15803d;
  font-size: var(--bfp-font-meta);
}

.incident-hero h1 {
  margin: 0;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.hero-location {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  min-width: 0;
  margin-top: 0.65rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
}

.hero-location > svg {
  flex-shrink: 0;
  margin-top: 0.1rem;
  color: #ff4444;
}

.hero-location > span {
  display: flex;
  min-width: 0;
  flex-direction: column;
  overflow-wrap: anywhere;
}

.hero-location small {
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.hero-status {
  display: flex;
  align-items: flex-end;
  flex-direction: column;
  gap: 0.4rem;
  flex-shrink: 0;
}

.status-label {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 800;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.status-pill {
  display: inline-flex;
  max-width: 10rem;
  min-height: 1.85rem;
  align-items: center;
  justify-content: center;
  padding: 0.3rem 0.55rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 820;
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
  align-items: center;
  gap: 0.65rem;
  min-width: 0;
  padding: 0.8rem;
  border-radius: 0.82rem;
}

.summary-icon,
.section-icon,
.safety-icon,
.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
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
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
  line-height: 1.28;
  overflow-wrap: anywhere;
}

.summary-copy small {
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.35;
}

.detail-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 390px), 1fr)
    );
  gap: 0.9rem;
  min-width: 0;
  margin-bottom: 0.9rem;
}

.info-card,
.timeline-card,
.safety-card {
  padding: 1rem;
  border-radius: 1rem;
}

.card-heading,
.timeline-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
  min-width: 0;
}

.heading-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.6rem;
}

.heading-main > div:last-child {
  min-width: 0;
}

.section-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 0.75rem;
}

.eyebrow {
  display: block;
  margin: 0;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.card-heading h2,
.timeline-header h2,
.safety-card h2,
.empty-state h2 {
  margin: 0.08rem 0 0;
  font-size: var(--bfp-font-section);
}

.card-heading p {
  margin: 0.14rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.response-details {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 170px), 1fr)
    );
  gap: 0.55rem;
  margin: 0.75rem 0 0;
}

.response-details > div {
  min-width: 0;
  padding: 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
}

.response-details dt {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 700;
}

.response-details dd {
  min-width: 0;
  margin: 0.22rem 0 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 800;
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.station-contact {
  display: inline-flex;
  min-height: 2.65rem;
  align-items: center;
  justify-content: flex-start;
  gap: 0.58rem;
  max-width: 100%;
  margin-top: 0.75rem;
  padding: 0.55rem 0.68rem;
  border: 1px solid rgba(220, 38, 38, 0.2);
  border-radius: 0.65rem;
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.station-contact span {
  display: flex;
  min-width: 0;
  flex-direction: column;
  overflow-wrap: anywhere;
}

.station-contact small {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 600;
}

.map-shell {
  position: relative;
  z-index: 0;
  width: 100%;
  min-width: 0;
  margin-top: 0.75rem;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  isolation: isolate;
}

/*
  IncidentMap owns its own Leaflet height. Do not force
  Leaflet height from this parent page.
*/
.map-shell :deep(.map-container),
.map-shell :deep(.incident-map),
.map-shell :deep(.map-wrapper) {
  width: 100%;
  min-width: 0;
}

.map-loading-shell {
  position: relative;
  display: grid;
  width: 100%;
  height: 22rem;
  place-items: center;
  margin-top: 0.75rem;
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
  min-height: 14rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 0.75rem;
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
  margin-top: 0.42rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.map-empty p {
  max-width: 430px;
  margin: 0.18rem 0 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.timeline-card {
  min-width: 0;
  margin-bottom: 0.9rem;
}

.timeline-intro {
  max-width: 680px;
  margin: 0.16rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.timeline-tools {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.42rem;
  flex-wrap: wrap;
}

.timeline-order-chip,
.timeline-count {
  min-height: 1.85rem;
  padding: 0.32rem 0.55rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.timeline-list {
  min-height: 23rem;
  margin-top: 0.9rem;
}

.timeline-event {
  display: grid;
  grid-template-columns: 2.8rem minmax(0, 1fr);
  gap: 0.65rem;
  min-width: 0;
}

.timeline-rail {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.timeline-marker {
  position: relative;
  z-index: 2;
  display: inline-flex;
  width: 2.45rem;
  height: 2.45rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid transparent;
  border-radius: 0.76rem;
}

.timeline-line {
  width: 2px;
  min-height: 1.7rem;
  flex: 1;
  margin: 0.25rem 0;
  background: var(--border-light);
}

.timeline-content {
  min-width: 0;
  margin-bottom: 0.65rem;
  padding: 0.78rem 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.timeline-event.latest .timeline-content {
  border-color: rgba(255, 68, 68, 0.28);
  box-shadow: 0 8px 24px rgba(220, 38, 38, 0.07);
}

.event-top-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
}

.event-title-wrap {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.event-title-wrap h3 {
  min-width: 0;
  margin: 0;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.event-top-row time {
  flex-shrink: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 600;
  white-space: nowrap;
}

.latest-badge {
  padding: 0.24rem 0.48rem;
  background: rgba(255, 68, 68, 0.1);
  color: #dc2626;
  font-size: var(--bfp-font-small);
}

.event-status {
  padding: 0.24rem 0.48rem;
  border: 1px solid transparent;
  font-size: var(--bfp-font-small);
}

.event-description {
  margin: 0.48rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.event-meta {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
  margin-top: 0.58rem;
  padding-top: 0.58rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.event-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.3rem;
  overflow-wrap: anywhere;
}

.timeline-marker.success,
.event-status.success {
  color: #15803d;
  border-color: rgba(34, 197, 94, 0.22);
  background: rgba(34, 197, 94, 0.1);
}

.timeline-marker.contained,
.event-status.contained {
  color: #0369a1;
  border-color: rgba(14, 165, 233, 0.22);
  background: rgba(14, 165, 233, 0.1);
}

.timeline-marker.response,
.event-status.response {
  color: #c2410c;
  border-color: rgba(249, 115, 22, 0.22);
  background: rgba(249, 115, 22, 0.1);
}

.timeline-marker.assigned,
.event-status.assigned {
  color: #a16207;
  border-color: rgba(234, 179, 8, 0.24);
  background: rgba(234, 179, 8, 0.12);
}

.timeline-marker.verified,
.event-status.verified {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.22);
  background: rgba(220, 38, 38, 0.1);
}

.timeline-marker.danger,
.event-status.danger {
  color: #be123c;
  border-color: rgba(225, 29, 72, 0.22);
  background: rgba(225, 29, 72, 0.1);
}

.timeline-marker.neutral,
.event-status.neutral {
  color: var(--text-secondary);
  border-color: var(--border-light);
  background: var(--bg-tertiary);
}

.timeline-empty {
  display: flex;
  min-height: 18rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 0.9rem;
  padding: 1rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.timeline-empty h3 {
  margin: 0.5rem 0 0.15rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.timeline-empty p {
  max-width: 500px;
  margin: 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.timeline-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: 0.75rem;
  padding-top: 0.72rem;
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
  gap: 0.4rem;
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

.safety-card {
  display: flex;
  gap: 0.72rem;
  border-color: rgba(245, 158, 11, 0.28);
  background: rgba(245, 158, 11, 0.07);
}

.safety-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
  background: rgba(245, 158, 11, 0.12);
  color: #d97706;
}

.safety-card > div:last-child {
  min-width: 0;
}

.safety-card p {
  margin: 0.3rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.empty-state {
  display: flex;
  min-height: 28rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  border-radius: 1rem;
  color: var(--text-secondary);
  text-align: center;
}

.empty-icon {
  width: 3.75rem;
  height: 3.75rem;
  border-radius: 1.05rem;
}

.empty-state h2 {
  margin: 0.65rem 0 0.2rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-subtitle);
}

.empty-state p {
  max-width: 540px;
  margin: 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.empty-actions {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.75rem;
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.7rem;
  border-radius: 0.6rem;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.primary-btn {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.secondary-btn {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-orange {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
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

.ref-skeleton {
  width: 7rem;
  height: 0.62rem;
}

.hero-title-skeleton {
  width: min(30rem, 74%);
  height: 1.55rem;
}

.location-skeleton {
  width: min(18rem, 70%);
  height: 0.7rem;
}

.status-skeleton {
  width: 5.5rem;
  height: 1.85rem;
  border-radius: 999px;
}

.summary-value-skeleton {
  width: 4.8rem;
  height: 0.9rem;
  margin-top: 0.25rem;
}

.summary-value-skeleton.wide {
  width: min(9rem, 84%);
}

.detail-value-skeleton {
  width: 62%;
  height: 0.78rem;
}

.detail-value-skeleton.wide {
  width: 84%;
}

.timeline-count-skeleton {
  width: 3rem;
  height: 0.62rem;
}

.marker-skeleton {
  width: 1rem;
  height: 1rem;
  border-radius: 0.32rem;
}

.loading-title-wrap {
  min-width: 50%;
}

.event-title-skeleton {
  width: 10rem;
  height: 0.78rem;
}

.event-status-skeleton {
  width: 4.8rem;
  height: 1.35rem;
  border-radius: 999px;
}

.event-time-skeleton {
  width: 6.5rem;
  height: 0.62rem;
}

.event-description-skeleton {
  width: min(38rem, 86%);
  height: 0.65rem;
  margin-top: 0.5rem;
}

.event-description-skeleton.short {
  width: min(25rem, 56%);
  margin-top: 0.3rem;
}

.event-meta-skeleton {
  width: 5rem;
  height: 0.58rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .incident-hero,
.compact-ui .summary-card,
.compact-ui .info-card,
.compact-ui .timeline-card,
.compact-ui .safety-card {
  padding: 0.75rem;
}

.compact-ui .timeline-list {
  min-height: 21rem;
}

.compact-ui .timeline-content {
  padding: 0.65rem 0.72rem;
}

.compact-ui .map-loading-shell {
  height: 19rem;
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
  .incident-hero,
  .timeline-header,
  .timeline-pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .hero-status {
    align-items: flex-start;
  }

  .timeline-tools {
    justify-content: flex-start;
  }

  .page-controls {
    width: 100%;
  }

  .page-btn {
    flex: 1;
  }
}

@media (max-width: 680px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .event-top-row {
    flex-direction: column;
  }

  .event-top-row time {
    white-space: normal;
  }

  .station-contact {
    width: 100%;
  }

  .empty-actions {
    width: 100%;
    flex-direction: column;
  }

  .empty-actions button {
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

@media (max-width: 520px) {
  .heading-main,
  .hero-location {
    align-items: flex-start;
  }

  .timeline-event {
    grid-template-columns: 2.4rem minmax(0, 1fr);
    gap: 0.5rem;
  }

  .timeline-marker {
    width: 2.15rem;
    height: 2.15rem;
    border-radius: 0.66rem;
  }

  .map-loading-shell {
    height: 18rem;
  }
}
</style>
