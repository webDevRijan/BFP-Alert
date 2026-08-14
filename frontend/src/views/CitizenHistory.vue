<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="citizen-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('history.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="initialLoading || refreshing"
            @click="refreshHistory"
          >
            <RefreshCw
              :size="17"
              :class="{ spinning: refreshing }"
            />
            <span>
              {{
                refreshing
                  ? t("history.refreshing")
                  : t("history.refresh")
              }}
            </span>
          </button>

          <button
            class="action-btn header-action primary-action"
            type="button"
            :disabled="
              initialLoading ||
              exporting ||
              !filteredEvents.length
            "
            @click="exportHistory"
          >
            <LoaderCircle
              v-if="exporting"
              :size="17"
              class="spinning"
            />
            <Download v-else :size="17" />
            <span>
              {{
                exporting
                  ? t("history.exporting")
                  : t("history.export")
              }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="history-intro">
          <div class="intro-main">
            <div class="intro-icon tone-purple">
              <History :size="22" />
            </div>

            <div>
              <span class="eyebrow">
                {{ t("history.introEyebrow") }}
              </span>
              <h2>{{ t("history.introTitle") }}</h2>
              <p>{{ t("history.introHelp") }}</p>
            </div>
          </div>

          <div class="newest-pill">
            <Clock3 :size="15" />
            {{ t("history.newestFirst") }}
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
            <strong>{{ t("history.loadErrorTitle") }}</strong>
            <p>{{ t("history.loadErrorHelp") }}</p>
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
          :aria-label="t('history.summaryAria')"
        >
          <article class="summary-card">
            <span class="summary-icon tone-red">
              <FileText :size="19" />
            </span>

            <div>
              <span class="summary-label">
                {{ t("history.myReports") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{ loadError && !reports.length ? "—" : reports.length }}
              </strong>

              <small>{{ t("history.myReportsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-blue">
              <ClipboardList :size="19" />
            </span>

            <div>
              <span class="summary-label">
                {{ t("history.timelineUpdates") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{
                  loadError && !historyEvents.length
                    ? "—"
                    : historyEvents.length
                }}
              </strong>

              <small>{{ t("history.timelineUpdatesHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-orange">
              <Truck :size="19" />
            </span>

            <div>
              <span class="summary-label">
                {{ t("history.activeResponses") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{
                  loadError && !incidents.size
                    ? "—"
                    : activeIncidentCount
                }}
              </strong>

              <small>{{ t("history.activeResponsesHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-green">
              <CheckCircle2 :size="19" />
            </span>

            <div>
              <span class="summary-label">
                {{ t("history.resolvedIncidents") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{
                  loadError && !incidents.size
                    ? "—"
                    : resolvedIncidentCount
                }}
              </strong>

              <small>{{ t("history.resolvedIncidentsHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="history-panel">
          <div class="panel-head">
            <div class="panel-title">
              <div class="section-icon tone-purple">
                <ListFilter :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("history.recordsEyebrow") }}
                </span>
                <h3>{{ t("history.recordsTitle") }}</h3>
                <p>{{ t("history.recordsHelp") }}</p>
              </div>
            </div>

            <span class="page-size-chip">
              <Rows3 :size="14" />
              {{
                t("history.perPage", {
                  count: EVENTS_PER_PAGE,
                })
              }}
            </span>
          </div>

          <!--
            Flex wrapping is deliberate. The previous six-column grid
            collapsed when the citizen sidebar, Larger Text, browser zoom,
            or Filipino labels reduced the actual available content width.
          -->
          <div class="filters-card">
            <label class="search-field">
              <Search :size="17" />
              <input
                v-model.trim="filters.search"
                type="search"
                :placeholder="t('history.searchPlaceholder')"
                :aria-label="t('history.searchAria')"
              />
            </label>

            <label class="select-field">
              <Flame :size="16" />
              <select
                v-model="filters.type"
                :aria-label="t('history.typeFilterAria')"
              >
                <option value="">
                  {{ t("history.allTypes") }}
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

            <label class="select-field">
              <Filter :size="16" />
              <select
                v-model="filters.status"
                :aria-label="t('history.statusFilterAria')"
              >
                <option value="">
                  {{ t("history.allStatuses") }}
                </option>
                <option
                  v-for="status in statusOptions"
                  :key="status"
                  :value="status"
                >
                  {{ statusLabel(status) }}
                </option>
              </select>
            </label>

            <label class="date-field">
              <span>
                <CalendarRange :size="14" />
                {{ t("history.from") }}
              </span>
              <input
                v-model="filters.from"
                type="date"
                :aria-label="t('history.fromDateAria')"
              />
            </label>

            <label class="date-field">
              <span>
                <CalendarRange :size="14" />
                {{ t("history.to") }}
              </span>
              <input
                v-model="filters.to"
                type="date"
                :aria-label="t('history.toDateAria')"
              />
            </label>

            <button
              v-if="hasFilters"
              class="clear-filter"
              type="button"
              @click="clearFilters"
            >
              <RotateCcw :size="15" />
              {{ t("history.clear") }}
            </button>
          </div>

          <div class="results-bar">
            <div>
              <span
                v-if="initialLoading"
                class="skeleton result-count-skeleton"
              ></span>
              <strong v-else>
                {{ filteredEvents.length }}
              </strong>

              <span>{{ activityCountLabel }}</span>
            </div>

            <div class="results-meta">
              <span
                v-if="refreshing"
                class="refreshing-label"
              >
                <RefreshCw
                  :size="14"
                  class="spinning"
                />
                {{ t("history.updating") }}
              </span>

              <span
                v-if="hasFilters"
                class="filtered-label"
              >
                <Filter :size="14" />
                {{ t("history.filteredResults") }}
              </span>
            </div>
          </div>

          <div class="timeline-shell">
            <!--
              Initial loading keeps the actual timeline structure visible.
              Only API-owned event fields are skeletonized.
            -->
            <section
              v-if="initialLoading"
              class="timeline"
              :aria-label="t('history.loadingTimeline')"
            >
              <article
                v-for="n in EVENTS_PER_PAGE"
                :key="`history-loading-${n}`"
                class="timeline-row"
              >
                <div class="spine" aria-hidden="true">
                  <div class="marker tone-slate">
                    <span class="skeleton marker-skeleton"></span>
                  </div>

                  <div
                    v-if="n < EVENTS_PER_PAGE"
                    class="line"
                  ></div>
                </div>

                <div class="event-card">
                  <div class="event-top">
                    <div class="event-title-area">
                      <div class="event-badges">
                        <span class="skeleton badge-skeleton"></span>
                        <span class="skeleton badge-skeleton status"></span>
                      </div>

                      <span class="skeleton event-title-skeleton"></span>
                    </div>

                    <span class="skeleton event-time-skeleton"></span>
                  </div>

                  <span
                    class="skeleton event-description-skeleton"
                  ></span>
                  <span
                    class="skeleton event-description-skeleton short"
                  ></span>

                  <div class="event-context">
                    <div class="context-main">
                      <span
                        class="skeleton context-ref-skeleton"
                      ></span>
                      <span
                        class="skeleton context-title-skeleton"
                      ></span>
                    </div>

                    <div class="context-meta">
                      <span>
                        <Flame :size="14" />
                        <span
                          class="skeleton context-meta-skeleton"
                        ></span>
                      </span>
                      <span>
                        <MapPin :size="14" />
                        <span
                          class="skeleton context-meta-skeleton wide"
                        ></span>
                      </span>
                    </div>
                  </div>

                  <div class="event-actions">
                    <span class="skeleton action-skeleton"></span>
                    <span class="skeleton action-skeleton wide"></span>
                  </div>
                </div>
              </article>
            </section>

            <section
              v-else-if="pagedEvents.length"
              class="timeline"
              :aria-label="t('history.timelineAria')"
            >
              <article
                v-for="(event, index) in pagedEvents"
                :key="event.key"
                class="timeline-row"
              >
                <div class="spine" aria-hidden="true">
                  <div
                    class="marker"
                    :class="eventTone(event.status)"
                  >
                    <component
                      :is="eventIcon(event.status)"
                      :size="18"
                      stroke-width="2.2"
                    />
                  </div>

                  <div
                    v-if="index !== pagedEvents.length - 1"
                    class="line"
                  ></div>
                </div>

                <div
                  class="event-card"
                  :class="{
                    latest:
                      currentPage === 1 &&
                      index === 0,
                  }"
                >
                  <div class="event-top">
                    <div class="event-title-area">
                      <div class="event-badges">
                        <span
                          v-if="
                            currentPage === 1 &&
                            index === 0
                          "
                          class="latest-badge"
                        >
                          <Sparkles :size="12" />
                          {{ t("history.latest") }}
                        </span>

                        <span
                          class="source-badge"
                          :class="event.source"
                        >
                          {{
                            event.source === "incident"
                              ? t("history.officialIncident")
                              : t("history.myReport")
                          }}
                        </span>

                        <span
                          class="status-badge"
                          :class="eventTone(event.status)"
                        >
                          {{ statusLabel(event.status) }}
                        </span>
                      </div>

                      <h3>{{ eventTitle(event) }}</h3>
                    </div>

                    <time :datetime="event.occurredAt">
                      {{ formatDateTime(event.occurredAt) }}
                    </time>
                  </div>

                  <p class="event-description">
                    {{ eventDescription(event) }}
                  </p>

                  <div class="event-context">
                    <div class="context-main">
                      <span class="reference">
                        {{ eventReference(event) }}
                      </span>
                      <strong>
                        {{ eventReportTitle(event) }}
                      </strong>
                    </div>

                    <div class="context-meta">
                      <span>
                        <Flame :size="14" />
                        {{ incidentTypeLabel(event.incidentType) }}
                      </span>

                      <span>
                        <MapPin :size="14" />
                        {{ eventLocation(event) }}
                      </span>
                    </div>
                  </div>

                  <div class="event-actions">
                    <RouterLink
                      :to="`/citizen/my-reports/${event.reportId}`"
                      class="event-link"
                    >
                      <Eye :size="15" />
                      {{ t("history.viewReport") }}
                      <ChevronRight :size="15" />
                    </RouterLink>

                    <RouterLink
                      v-if="event.incidentId"
                      :to="`/citizen/incident/${event.incidentId}`"
                      class="event-link secondary-link"
                    >
                      <ShieldCheck :size="15" />
                      {{ t("history.viewOfficialIncident") }}
                      <ChevronRight :size="15" />
                    </RouterLink>
                  </div>
                </div>
              </article>
            </section>

            <section
              v-else-if="loadError && !historyEvents.length"
              class="empty-state error-empty"
            >
              <div class="empty-icon tone-red">
                <CircleAlert
                  :size="34"
                  stroke-width="1.8"
                />
              </div>
              <h3>{{ t("history.unavailableTitle") }}</h3>
              <p>{{ t("history.unavailableHelp") }}</p>

              <button
                class="empty-action secondary-empty-action"
                type="button"
                @click="retryLoad"
              >
                <RefreshCw :size="16" />
                {{ t("common.retry") }}
              </button>
            </section>

            <section v-else class="empty-state">
              <div class="empty-icon tone-purple">
                <ClipboardList
                  :size="34"
                  stroke-width="1.8"
                />
              </div>

              <h3>
                {{
                  hasFilters
                    ? t("history.noMatching")
                    : t("history.noHistory")
                }}
              </h3>

              <p v-if="hasFilters">
                {{ t("history.noMatchingHelp") }}
              </p>
              <p v-else>
                {{ t("history.noHistoryHelp") }}
              </p>

              <button
                v-if="hasFilters"
                class="empty-action"
                type="button"
                @click="clearFilters"
              >
                <RotateCcw :size="16" />
                {{ t("history.clearFilters") }}
              </button>

              <RouterLink
                v-else
                to="/citizen/report"
                class="empty-action"
              >
                <Flame :size="16" />
                {{ t("history.reportIncident") }}
              </RouterLink>
            </section>
          </div>

          <div
            v-if="
              !initialLoading &&
              filteredEvents.length > 0
            "
            class="pagination"
            :aria-label="t('history.paginationAria')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("history.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: filteredEvents.length,
                  })
                }}
              </span>

              <strong>
                {{
                  t("history.pageOf", {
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
  watch,
} from "vue";
import { RouterLink } from "vue-router";
import {
  CalendarRange,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  ClipboardList,
  Clock3,
  Download,
  Eye,
  FileText,
  Filter,
  Flame,
  History,
  ListFilter,
  LoaderCircle,
  MapPin,
  RefreshCw,
  RotateCcw,
  Rows3,
  Search,
  ShieldCheck,
  Sparkles,
  Truck,
  XCircle,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useAuth } from "../composables/useAuth";
import {
  fetchMyReport,
  fetchMyReports,
} from "../services/reports";
import { fetchCitizenIncident } from "../services/incidents";
import { subscribeUser } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const EVENTS_PER_PAGE = 5;

const messages = {
  en: {
    "history.pageTitle": "History",
    "history.refresh": "Refresh",
    "history.refreshing": "Refreshing...",
    "history.export": "Export",
    "history.exporting": "Exporting...",
    "history.introEyebrow": "My reporting activity",
    "history.introTitle": "Complete Citizen History",
    "history.introHelp":
      "Review updates from all of your reports and their linked official BFP incidents in one place. The newest activity appears first.",
    "history.newestFirst": "Newest first",
    "history.loadErrorTitle": "History could not be refreshed",
    "history.loadErrorHelp":
      "Your last loaded history remains visible when possible. Retry to request the latest report and incident activity.",
    "history.summaryAria": "Citizen history summary",
    "history.myReports": "My reports",
    "history.myReportsHelp": "Draft and submitted reports",
    "history.timelineUpdates": "Timeline updates",
    "history.timelineUpdatesHelp": "Report and incident events",
    "history.activeResponses": "Active responses",
    "history.activeResponsesHelp":
      "Verified, assigned, responding, on scene, or contained",
    "history.resolvedIncidents": "Resolved incidents",
    "history.resolvedIncidentsHelp": "Completed BFP responses",
    "history.recordsEyebrow": "Activity records",
    "history.recordsTitle": "Report and incident history",
    "history.recordsHelp":
      "Five timeline activities are shown per page so the history stays compact and easy to review.",
    "history.perPage": "{count} per page",
    "history.searchPlaceholder":
      "Search reference, report, barangay, or update",
    "history.searchAria": "Search citizen history",
    "history.typeFilterAria": "Filter by incident type",
    "history.statusFilterAria": "Filter by timeline status",
    "history.allTypes": "All incident types",
    "history.allStatuses": "All statuses",
    "history.from": "From",
    "history.to": "To",
    "history.fromDateAria": "History start date",
    "history.toDateAria": "History end date",
    "history.clear": "Clear",
    "history.activity": "activity",
    "history.activities": "activities",
    "history.updating": "Updating",
    "history.filteredResults": "Filtered results",
    "history.loadingTimeline": "Loading citizen history",
    "history.timelineAria": "Citizen report and incident history",
    "history.latest": "Latest",
    "history.officialIncident": "Official incident",
    "history.myReport": "My report",
    "history.viewReport": "View report",
    "history.viewOfficialIncident": "View official incident",
    "history.unavailableTitle": "Citizen history unavailable",
    "history.unavailableHelp":
      "BFP-Alert could not load your report and incident history.",
    "history.noMatching": "No matching history",
    "history.noHistory": "No history yet",
    "history.noMatchingHelp":
      "Try changing or clearing the filters to see more activity.",
    "history.noHistoryHelp":
      "Your report submissions, BFP verification updates, and linked incident response events will appear here.",
    "history.clearFilters": "Clear filters",
    "history.reportIncident": "Report an incident",
    "history.paginationAria": "Citizen history pagination",
    "history.showingRange": "Showing {start}–{end} of {total}",
    "history.pageOf": "Page {page} of {total}",
    "history.loadErrorFallback":
      "Your citizen history could not be loaded.",
    "history.nothingToExportTitle": "Nothing to export",
    "history.nothingToExportMessage":
      "There are no history records matching the current filters.",
    "history.exportedTitle": "History exported",
    "history.exportedMessage":
      "Your filtered citizen history was exported as a CSV file.",
    "history.exportErrorTitle": "Unable to export history",
    "history.exportErrorMessage":
      "The history CSV could not be created.",
    "history.reportFallback": "Report #{id}",
    "history.incidentFallback": "Incident #{id}",
    "history.officialIncidentFallback": "Official BFP incident",
    "history.locationNotSpecified": "Location not specified",
    "history.updated": "Updated",
    "history.timeUnavailable": "Time unavailable",
    "history.sourceCitizenReport": "Citizen report",
    "history.sourceOfficialIncident": "Official incident",
    "history.csvDate": "Date and time",
    "history.csvSource": "Source",
    "history.csvReference": "Reference",
    "history.csvRecord": "Report or incident",
    "history.csvType": "Incident type",
    "history.csvStatus": "Status",
    "history.csvLocation": "Location",
    "history.csvUpdate": "Update",
    "history.csvDescription": "Description",
    "type.fire": "Fire",
    "type.smoke": "Smoke",
    "type.chemical": "Chemical incident",
    "type.other": "Other emergency",
    "type.emergency": "Emergency",
    "status.draft": "Draft",
    "status.pending": "Pending verification",
    "status.submitted": "Submitted",
    "status.under_review": "Under review",
    "status.needs_information": "Information needed",
    "status.verified": "Verified",
    "status.duplicate": "Matched report",
    "status.rejected": "Rejected",
    "status.assigned": "Personnel assigned",
    "status.responding": "Responding",
    "status.on_scene": "On scene",
    "status.contained": "Contained",
    "status.resolved": "Resolved",
    "status.cancelled": "Cancelled",
    "description.draft":
      "This report is saved privately and has not yet been sent to BFP.",
    "description.pending":
      "The report is waiting for BFP verification.",
    "description.submitted":
      "The report was submitted to BFP-Alert.",
    "description.under_review":
      "BFP personnel are reviewing the submitted report.",
    "description.needs_information":
      "BFP requested additional information about the report.",
    "description.verified":
      "BFP verified the report or incident.",
    "description.duplicate":
      "BFP matched the report to an existing official incident.",
    "description.rejected":
      "BFP did not verify the submitted report.",
    "description.assigned":
      "BFP personnel were assigned to the incident.",
    "description.responding":
      "Assigned BFP personnel are responding to the incident.",
    "description.on_scene":
      "BFP personnel arrived at the incident location.",
    "description.contained":
      "BFP marked the incident as contained.",
    "description.resolved":
      "BFP completed the incident response.",
    "description.cancelled":
      "The official incident response record was cancelled.",
    "description.default":
      "The report or incident record was updated.",
  },

  fil: {
    "history.pageTitle": "Kasaysayan",
    "history.refresh": "I-refresh",
    "history.refreshing": "Nire-refresh...",
    "history.export": "I-export",
    "history.exporting": "Ine-export...",
    "history.introEyebrow": "Aking aktibidad sa pag-uulat",
    "history.introTitle": "Kumpletong Kasaysayan ng Mamamayan",
    "history.introHelp":
      "Suriin sa iisang lugar ang mga update mula sa lahat ng iyong ulat at mga kaugnay na opisyal na insidente ng BFP. Nauuna ang pinakabagong aktibidad.",
    "history.newestFirst": "Pinakabago muna",
    "history.loadErrorTitle": "Hindi na-refresh ang kasaysayan",
    "history.loadErrorHelp":
      "Mananatiling nakikita ang huling na-load na kasaysayan kung maaari. Subukan muli upang makuha ang pinakabagong aktibidad sa ulat at insidente.",
    "history.summaryAria": "Buod ng kasaysayan ng mamamayan",
    "history.myReports": "Aking mga ulat",
    "history.myReportsHelp": "Mga burador at naisumiteng ulat",
    "history.timelineUpdates": "Mga update sa timeline",
    "history.timelineUpdatesHelp": "Mga event ng ulat at insidente",
    "history.activeResponses": "Aktibong pagtugon",
    "history.activeResponsesHelp":
      "Beripikado, nakatalaga, tumutugon, nasa lugar, o kontrolado",
    "history.resolvedIncidents": "Mga nalutas na insidente",
    "history.resolvedIncidentsHelp": "Nakumpletong pagtugon ng BFP",
    "history.recordsEyebrow": "Mga rekord ng aktibidad",
    "history.recordsTitle": "Kasaysayan ng ulat at insidente",
    "history.recordsHelp":
      "Limang aktibidad sa timeline ang ipinapakita bawat pahina upang manatiling maayos at madaling suriin ang kasaysayan.",
    "history.perPage": "{count} bawat pahina",
    "history.searchPlaceholder":
      "Maghanap ng reference, ulat, barangay, o update",
    "history.searchAria": "Maghanap sa kasaysayan",
    "history.typeFilterAria": "I-filter ayon sa uri ng insidente",
    "history.statusFilterAria": "I-filter ayon sa katayuan ng timeline",
    "history.allTypes": "Lahat ng uri ng insidente",
    "history.allStatuses": "Lahat ng katayuan",
    "history.from": "Mula",
    "history.to": "Hanggang",
    "history.fromDateAria": "Panimulang petsa ng kasaysayan",
    "history.toDateAria": "Huling petsa ng kasaysayan",
    "history.clear": "I-clear",
    "history.activity": "aktibidad",
    "history.activities": "mga aktibidad",
    "history.updating": "Ina-update",
    "history.filteredResults": "Na-filter na resulta",
    "history.loadingTimeline": "Naglo-load ng kasaysayan",
    "history.timelineAria": "Kasaysayan ng ulat at insidente",
    "history.latest": "Pinakabago",
    "history.officialIncident": "Opisyal na insidente",
    "history.myReport": "Aking ulat",
    "history.viewReport": "Tingnan ang ulat",
    "history.viewOfficialIncident": "Tingnan ang opisyal na insidente",
    "history.unavailableTitle": "Hindi makuha ang kasaysayan",
    "history.unavailableHelp":
      "Hindi ma-load ng BFP-Alert ang kasaysayan ng iyong mga ulat at insidente.",
    "history.noMatching": "Walang tumutugmang kasaysayan",
    "history.noHistory": "Wala pang kasaysayan",
    "history.noMatchingHelp":
      "Subukang baguhin o i-clear ang mga filter upang makakita ng mas maraming aktibidad.",
    "history.noHistoryHelp":
      "Dito lalabas ang iyong mga naisumiteng ulat, update sa beripikasyon ng BFP, at mga kaugnay na event ng pagtugon sa insidente.",
    "history.clearFilters": "I-clear ang mga filter",
    "history.reportIncident": "Mag-ulat ng insidente",
    "history.paginationAria": "Paglipat ng pahina ng kasaysayan",
    "history.showingRange":
      "Ipinapakita ang {start}–{end} sa {total}",
    "history.pageOf": "Pahina {page} ng {total}",
    "history.loadErrorFallback":
      "Hindi ma-load ang iyong kasaysayan.",
    "history.nothingToExportTitle": "Walang mae-export",
    "history.nothingToExportMessage":
      "Walang rekord ng kasaysayan na tumutugma sa kasalukuyang filter.",
    "history.exportedTitle": "Na-export ang kasaysayan",
    "history.exportedMessage":
      "Na-export bilang CSV file ang na-filter mong kasaysayan.",
    "history.exportErrorTitle": "Hindi ma-export ang kasaysayan",
    "history.exportErrorMessage":
      "Hindi magawa ang history CSV file.",
    "history.reportFallback": "Ulat #{id}",
    "history.incidentFallback": "Insidente #{id}",
    "history.officialIncidentFallback": "Opisyal na insidente ng BFP",
    "history.locationNotSpecified": "Hindi tinukoy ang lokasyon",
    "history.updated": "Na-update",
    "history.timeUnavailable": "Hindi available ang oras",
    "history.sourceCitizenReport": "Ulat ng mamamayan",
    "history.sourceOfficialIncident": "Opisyal na insidente",
    "history.csvDate": "Petsa at oras",
    "history.csvSource": "Pinagmulan",
    "history.csvReference": "Reference",
    "history.csvRecord": "Ulat o insidente",
    "history.csvType": "Uri ng insidente",
    "history.csvStatus": "Katayuan",
    "history.csvLocation": "Lokasyon",
    "history.csvUpdate": "Update",
    "history.csvDescription": "Paglalarawan",
    "type.fire": "Sunog",
    "type.smoke": "Usok",
    "type.chemical": "Insidenteng kemikal",
    "type.other": "Ibang emergency",
    "type.emergency": "Emergency",
    "status.draft": "Burador",
    "status.pending": "Naghihintay ng beripikasyon",
    "status.submitted": "Naisumite",
    "status.under_review": "Sinusuri",
    "status.needs_information": "Kailangan ng impormasyon",
    "status.verified": "Beripikado",
    "status.duplicate": "Naitugmang ulat",
    "status.rejected": "Tinanggihan",
    "status.assigned": "Naitalaga ang mga tauhan",
    "status.responding": "Tumutugon",
    "status.on_scene": "Nasa lugar",
    "status.contained": "Nakontrol",
    "status.resolved": "Nalutas",
    "status.cancelled": "Kinansela",
    "description.draft":
      "Pribadong naka-save ang ulat na ito at hindi pa naipapadala sa BFP.",
    "description.pending":
      "Naghihintay ang ulat ng beripikasyon ng BFP.",
    "description.submitted":
      "Naisumite ang ulat sa BFP-Alert.",
    "description.under_review":
      "Sinusuri ng mga tauhan ng BFP ang naisumiteng ulat.",
    "description.needs_information":
      "Humiling ang BFP ng karagdagang impormasyon tungkol sa ulat.",
    "description.verified":
      "Beripikado ng BFP ang ulat o insidente.",
    "description.duplicate":
      "Itinugma ng BFP ang ulat sa isang umiiral na opisyal na insidente.",
    "description.rejected":
      "Hindi beripikado ng BFP ang naisumiteng ulat.",
    "description.assigned":
      "Naitalaga ang mga tauhan ng BFP sa insidente.",
    "description.responding":
      "Tumutugon ang mga nakatalagang tauhan ng BFP sa insidente.",
    "description.on_scene":
      "Dumating ang mga tauhan ng BFP sa lokasyon ng insidente.",
    "description.contained":
      "Minarkahan ng BFP na kontrolado ang insidente.",
    "description.resolved":
      "Nakumpleto ng BFP ang pagtugon sa insidente.",
    "description.cancelled":
      "Kinansela ang opisyal na rekord ng pagtugon sa insidente.",
    "description.default":
      "Na-update ang rekord ng ulat o insidente.",
  },
};

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(messages);
const { user } = useAuth();

const reports = ref([]);
const historyEvents = ref([]);
const incidents = ref(new Map());
const initialLoading = ref(true);
const refreshing = ref(false);
const exporting = ref(false);
const loadError = ref(false);
const currentPage = ref(1);

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const filters = reactive({
  search: "",
  type: "",
  status: "",
  from: "",
  to: "",
});

let unsubscribe = null;

const statusOptions = [
  "draft",
  "pending",
  "under_review",
  "needs_information",
  "verified",
  "duplicate",
  "rejected",
  "assigned",
  "responding",
  "on_scene",
  "contained",
  "resolved",
  "cancelled",
];

const hasFilters = computed(() =>
  Boolean(
    filters.search ||
    filters.type ||
    filters.status ||
    filters.from ||
    filters.to,
  ),
);

const activeIncidentCount = computed(() => {
  const active = new Set([
    "verified",
    "assigned",
    "responding",
    "on_scene",
    "contained",
  ]);

  return [...incidents.value.values()].filter(
    (incident) =>
      active.has(
        normalizeStatus(incident?.status),
      ),
  ).length;
});

const resolvedIncidentCount = computed(() =>
  [...incidents.value.values()].filter(
    (incident) =>
      normalizeStatus(incident?.status) ===
      "resolved",
  ).length,
);

const filteredEvents = computed(() => {
  const search = filters.search.toLowerCase();
  const from = filters.from
    ? startOfDay(filters.from)
    : null;
  const to = filters.to
    ? endOfDay(filters.to)
    : null;

  return historyEvents.value.filter((event) => {
    if (
      filters.type &&
      normalizeIncidentType(event.incidentType) !==
        filters.type
    ) {
      return false;
    }

    if (
      filters.status &&
      normalizeStatus(event.status) !==
        filters.status
    ) {
      return false;
    }

    const occurred = timestamp(event.occurredAt);

    if (from && occurred < from) return false;
    if (to && occurred > to) return false;

    if (search) {
      const haystack = [
        eventReference(event),
        eventReportTitle(event),
        eventTitle(event),
        eventDescription(event),
        eventLocation(event),
        incidentTypeLabel(event.incidentType),
        statusLabel(event.status),
        event.incidentType,
        event.status,
      ]
        .filter(Boolean)
        .join(" ")
        .toLowerCase();

      if (!haystack.includes(search)) {
        return false;
      }
    }

    return true;
  });
});

const activityCountLabel = computed(() =>
  filteredEvents.value.length === 1
    ? t("history.activity")
    : t("history.activities"),
);

const totalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      filteredEvents.value.length /
        EVENTS_PER_PAGE,
    ),
  ),
);

const pagedEvents = computed(() => {
  const start =
    (currentPage.value - 1) *
    EVENTS_PER_PAGE;

  return filteredEvents.value.slice(
    start,
    start + EVENTS_PER_PAGE,
  );
});

const pageStart = computed(() =>
  filteredEvents.value.length
    ? (currentPage.value - 1) *
        EVENTS_PER_PAGE +
      1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    currentPage.value * EVENTS_PER_PAGE,
    filteredEvents.value.length,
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
    Math.min(
      currentPage.value - 2,
      totalPages.value - 4,
    ),
  );

  return Array.from(
    { length: 5 },
    (_, index) => start + index,
  );
});

watch(
  () => [
    filters.search,
    filters.type,
    filters.status,
    filters.from,
    filters.to,
  ],
  () => {
    currentPage.value = 1;
  },
);

watch(totalPages, (total) => {
  if (currentPage.value > total) {
    currentPage.value = total;
  }
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

async function fetchAllReportSummaries() {
  const all = [];
  let page = 1;
  let lastPage = 1;

  do {
    const payload = await fetchMyReports({
      page,
      per_page: 100,
    });

    all.push(...(payload?.reports || []));
    lastPage = Number(
      payload?.meta?.last_page || 1,
    );
    page += 1;
  } while (page <= lastPage);

  return all;
}

async function mapLimit(
  items,
  limit,
  worker,
) {
  const results = new Array(items.length);
  let cursor = 0;

  async function runner() {
    while (cursor < items.length) {
      const index = cursor++;
      results[index] = await worker(
        items[index],
        index,
      );
    }
  }

  await Promise.all(
    Array.from(
      {
        length: Math.min(
          limit,
          items.length,
        ),
      },
      runner,
    ),
  );

  return results;
}

async function loadHistory({
  initial = false,
  silent = false,
} = {}) {
  if (initial) {
    initialLoading.value = true;
  } else if (!silent) {
    refreshing.value = true;
  }

  try {
    const summaries =
      await fetchAllReportSummaries();

    const detailResults = await mapLimit(
      summaries,
      6,
      async (summary) => {
        try {
          const payload = await fetchMyReport(
            summary.id,
          );

          return payload?.report || summary;
        } catch (error) {
          console.warn(
            `Unable to load full history for report ${summary.id}:`,
            error,
          );

          return summary;
        }
      },
    );

    const incidentIds = [
      ...new Set(
        detailResults
          .map((report) => report?.incident_id)
          .filter(Boolean),
      ),
    ];

    const incidentMap = new Map();

    await mapLimit(
      incidentIds,
      4,
      async (incidentId) => {
        try {
          const payload =
            await fetchCitizenIncident(
              incidentId,
            );

          if (payload?.incident) {
            incidentMap.set(
              incidentId,
              payload.incident,
            );
          }
        } catch (error) {
          console.warn(
            `Unable to load linked incident ${incidentId}:`,
            error,
          );
        }
      },
    );

    reports.value = summaries;
    incidents.value = incidentMap;
    historyEvents.value = buildHistory(
      detailResults,
      incidentMap,
    );

    loadError.value = false;
  } catch (error) {
    loadError.value = true;

    if (!silent || !historyEvents.value.length) {
      notify(
        "error",
        t("history.loadErrorTitle"),
        firstApiError(
          error,
          t("history.loadErrorFallback"),
        ),
      );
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

async function refreshHistory() {
  await loadHistory({
    initial: false,
    silent: false,
  });
}

async function retryLoad() {
  if (
    !reports.value.length &&
    !historyEvents.value.length
  ) {
    await loadHistory({
      initial: true,
      silent: false,
    });
    return;
  }

  await refreshHistory();
}

function buildHistory(
  reportDetails,
  incidentMap,
) {
  const events = [];

  for (const report of reportDetails) {
    const reportLocation = locationData(report);
    const reportHistory = Array.isArray(
      report?.status_history,
    )
      ? report.status_history
      : [];

    for (const event of reportHistory) {
      events.push({
        key:
          `report-${report.id}-` +
          `${event.id ?? event.occurred_at ?? event.created_at}`,
        source: "report",
        reportId: report.id,
        incidentId: report.incident_id || null,
        referenceNumber:
          report.reference_number || "",
        referenceFallbackId: report.id,
        reportTitle: report.title || "",
        incidentType:
          report.incident_type || "other",
        location: reportLocation,
        status: normalizeStatus(
          event.status ||
            report.verification_status,
        ),
        title: event.title || "",
        description:
          event.description || "",
        occurredAt:
          event.occurred_at ||
          event.created_at ||
          report.updated_at ||
          report.submitted_at ||
          report.original_reported_at,
      });
    }

    if (!reportHistory.length) {
      events.push({
        key: `report-${report.id}-summary`,
        source: "report",
        reportId: report.id,
        incidentId: report.incident_id || null,
        referenceNumber:
          report.reference_number || "",
        referenceFallbackId: report.id,
        reportTitle: report.title || "",
        incidentType:
          report.incident_type || "other",
        location: reportLocation,
        status: normalizeStatus(
          report.verification_status ||
            "pending",
        ),
        title: "",
        description: "",
        occurredAt:
          report.updated_at ||
          report.submitted_at ||
          report.original_reported_at,
      });
    }

    const incident = report.incident_id
      ? incidentMap.get(report.incident_id)
      : null;

    if (!incident) continue;

    for (
      const event of incident.status_history || []
    ) {
      events.push({
        key:
          `incident-${incident.id}-` +
          `${event.id ?? event.occurred_at ?? event.created_at}-` +
          `report-${report.id}`,
        source: "incident",
        reportId: report.id,
        incidentId: incident.id,
        referenceNumber:
          incident.incident_number ||
          report.reference_number ||
          "",
        referenceFallbackId: incident.id,
        reportTitle:
          incident.title ||
          report.title ||
          "",
        incidentType:
          incident.incident_type ||
          report.incident_type ||
          "other",
        location:
          locationData(incident) ||
          reportLocation,
        status: normalizeStatus(
          event.status ||
            incident.status,
        ),
        title: event.title || "",
        description:
          event.description || "",
        occurredAt:
          event.occurred_at ||
          event.created_at ||
          incident.updated_at ||
          incident.created_at,
      });
    }
  }

  return events.sort(
    (a, b) =>
      timestamp(b.occurredAt) -
      timestamp(a.occurredAt),
  );
}

function normalizeStatus(status) {
  return String(status || "")
    .trim()
    .toLowerCase()
    .replaceAll("-", "_")
    .replaceAll(" ", "_");
}

function statusLabel(status) {
  const normalized = normalizeStatus(status);
  const translated = t(
    `status.${normalized}`,
  );

  if (
    translated !== `status.${normalized}`
  ) {
    return translated;
  }

  return normalized
    ? normalized
        .replaceAll("_", " ")
        .replace(
          /\b\w/g,
          (char) => char.toUpperCase(),
        )
    : t("history.updated");
}

function normalizeIncidentType(type) {
  const value = String(type || "other")
    .trim()
    .toLowerCase();

  if (
    ["fire", "smoke", "chemical", "other"].includes(
      value,
    )
  ) {
    return value;
  }

  return "other";
}

function incidentTypeLabel(type) {
  const normalized =
    normalizeIncidentType(type);

  const translated = t(
    `type.${normalized}`,
  );

  return translated ===
    `type.${normalized}`
    ? t("type.emergency")
    : translated;
}

function locationData(item) {
  const location = item?.location || {};

  return (
    location.barangay ||
    location.address ||
    location.landmark ||
    item?.barangay ||
    item?.address ||
    ""
  );
}

function eventLocation(event) {
  return (
    event?.location ||
    t("history.locationNotSpecified")
  );
}

function eventReference(event) {
  if (event?.referenceNumber) {
    return event.referenceNumber;
  }

  if (event?.source === "incident") {
    return t("history.incidentFallback", {
      id:
        event?.referenceFallbackId ||
        event?.incidentId ||
        "—",
    });
  }

  return t("history.reportFallback", {
    id:
      event?.referenceFallbackId ||
      event?.reportId ||
      "—",
  });
}

function eventReportTitle(event) {
  if (event?.reportTitle) {
    return event.reportTitle;
  }

  if (event?.source === "incident") {
    return t(
      "history.officialIncidentFallback",
    );
  }

  return incidentTypeLabel(
    event?.incidentType,
  );
}

function eventTitle(event) {
  return (
    event?.title ||
    statusLabel(event?.status)
  );
}

function eventDescription(event) {
  return (
    event?.description ||
    defaultDescription(event?.status)
  );
}

function eventTone(status) {
  const normalized = normalizeStatus(status);

  if (normalized === "resolved") {
    return "tone-green";
  }

  if (
    ["contained", "under_review"].includes(
      normalized,
    )
  ) {
    return "tone-blue";
  }

  if (
    ["assigned", "pending", "submitted"].includes(
      normalized,
    )
  ) {
    return "tone-yellow";
  }

  if (normalized === "responding") {
    return "tone-orange";
  }

  if (
    ["verified", "on_scene"].includes(
      normalized,
    )
  ) {
    return "tone-red";
  }

  if (normalized === "needs_information") {
    return "tone-purple";
  }

  if (
    ["rejected", "cancelled"].includes(
      normalized,
    )
  ) {
    return "tone-rose";
  }

  return "tone-slate";
}

function eventIcon(status) {
  const normalized = normalizeStatus(status);

  if (normalized === "resolved") {
    return CheckCircle2;
  }

  if (
    ["responding", "assigned", "on_scene"].includes(
      normalized,
    )
  ) {
    return Truck;
  }

  if (
    ["verified", "contained"].includes(
      normalized,
    )
  ) {
    return ShieldCheck;
  }

  if (
    ["rejected", "cancelled"].includes(
      normalized,
    )
  ) {
    return XCircle;
  }

  if (
    normalized === "needs_information"
  ) {
    return CircleAlert;
  }

  return FileText;
}

function defaultDescription(status) {
  const normalized = normalizeStatus(status);
  const translated = t(
    `description.${normalized}`,
  );

  if (
    translated !==
    `description.${normalized}`
  ) {
    return translated;
  }

  return t("description.default");
}

function timestamp(value) {
  if (!value) return 0;

  const parsed = new Date(value).getTime();

  return Number.isFinite(parsed)
    ? parsed
    : 0;
}

function startOfDay(date) {
  return new Date(
    `${date}T00:00:00`,
  ).getTime();
}

function endOfDay(date) {
  return new Date(
    `${date}T23:59:59.999`,
  ).getTime();
}

function formatDateTime(value) {
  if (!value) {
    return t("history.timeUnavailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("history.timeUnavailable");
  }

  return new Intl.DateTimeFormat(
    locale.value,
    {
      year: "numeric",
      month: "short",
      day: "numeric",
      hour: "numeric",
      minute: "2-digit",
    },
  ).format(date);
}

function clearFilters() {
  Object.assign(filters, {
    search: "",
    type: "",
    status: "",
    from: "",
    to: "",
  });

  currentPage.value = 1;
}

function changePage(pageNumber) {
  currentPage.value = Math.min(
    totalPages.value,
    Math.max(1, pageNumber),
  );
}

function csvCell(value) {
  return `"${String(value ?? "").replaceAll(
    '"',
    '""',
  )}"`;
}

async function exportHistory() {
  if (!filteredEvents.value.length) {
    notify(
      "warning",
      t("history.nothingToExportTitle"),
      t("history.nothingToExportMessage"),
    );
    return;
  }

  exporting.value = true;

  try {
    const rows = [
      [
        t("history.csvDate"),
        t("history.csvSource"),
        t("history.csvReference"),
        t("history.csvRecord"),
        t("history.csvType"),
        t("history.csvStatus"),
        t("history.csvLocation"),
        t("history.csvUpdate"),
        t("history.csvDescription"),
      ],
      ...filteredEvents.value.map((event) => [
        formatDateTime(event.occurredAt),
        event.source === "incident"
          ? t("history.sourceOfficialIncident")
          : t("history.sourceCitizenReport"),
        eventReference(event),
        eventReportTitle(event),
        incidentTypeLabel(event.incidentType),
        statusLabel(event.status),
        eventLocation(event),
        eventTitle(event),
        eventDescription(event),
      ]),
    ];

    const csv =
      `\uFEFF${rows
        .map((row) =>
          row.map(csvCell).join(","),
        )
        .join("\r\n")}`;

    const blob = new Blob([csv], {
      type: "text/csv;charset=utf-8",
    });

    const url =
      URL.createObjectURL(blob);
    const anchor =
      document.createElement("a");

    anchor.href = url;
    anchor.download =
      `bfp-alert-citizen-history-` +
      `${new Date()
        .toISOString()
        .slice(0, 10)}.csv`;

    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    URL.revokeObjectURL(url);

    notify(
      "success",
      t("history.exportedTitle"),
      t("history.exportedMessage"),
    );
  } catch (error) {
    notify(
      "error",
      t("history.exportErrorTitle"),
      t("history.exportErrorMessage"),
    );
  } finally {
    exporting.value = false;
  }
}

onMounted(async () => {
  await loadHistory({
    initial: true,
    silent: false,
  });

  unsubscribe = subscribeUser(
    user.value?.id,
    {
      onNotification: ({ notification }) => {
        const type =
          notification?.type || "";

        if (
          type.startsWith("report.") ||
          type.startsWith("incident.")
        ) {
          loadHistory({
            initial: false,
            silent: true,
          });
        }
      },
    },
  );
});

onBeforeUnmount(() => unsubscribe?.());
</script>

<style scoped>
.citizen-page {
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
.secondary-btn,
.clear-filter,
.empty-action,
.event-link,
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
  border-color: rgba(255, 68, 68, 0.42);
  color: #ff4444;
}

.primary-action {
  border-color: #ff4444;
  background: #ff4444;
  color: #fff;
}

.primary-action:hover:not(:disabled) {
  background: #e83232;
  color: #fff;
}

.header-action:disabled,
.clear-filter:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.history-intro,
.summary-card,
.history-panel,
.load-error {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.history-intro {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.9rem;
  padding: 1rem;
  border-radius: 1rem;
}

.intro-main,
.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.7rem;
}

.intro-main > div:last-child,
.panel-title > div:last-child {
  min-width: 0;
}

.intro-icon,
.section-icon,
.summary-icon,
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

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.history-intro h2 {
  margin: 0.15rem 0 0.25rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.history-intro p,
.panel-head p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.newest-pill,
.filtered-label,
.refreshing-label,
.page-size-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  flex-shrink: 0;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.newest-pill {
  padding: 0.4rem 0.58rem;
  border: 1px solid rgba(124, 58, 237, 0.22);
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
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
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.secondary-btn {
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

.summary-card > div {
  min-width: 0;
}

.summary-label,
.summary-card small {
  display: block;
  color: var(--text-tertiary);
}

.summary-label {
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.summary-card strong {
  display: block;
  margin-top: 0.1rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-stat);
  line-height: 1.08;
}

.summary-card small {
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.35;
}

.history-panel {
  min-width: 0;
  overflow: hidden;
  border-radius: 1rem;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.85rem;
  min-width: 0;
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title h3 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.page-size-chip {
  padding: 0.34rem 0.55rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

/*
  The previous page forced six filter columns. This version wraps based
  on the actual sidebar-reduced container width rather than viewport width.
*/
.filters-card {
  display: flex;
  align-items: flex-end;
  gap: 0.55rem;
  flex-wrap: wrap;
  min-width: 0;
  padding: 0.8rem 1rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.search-field,
.select-field,
.date-field {
  min-width: 0;
}

.search-field,
.select-field {
  display: flex;
  min-height: 2.6rem;
  align-items: center;
  gap: 0.45rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-field {
  flex: 2 1 310px;
  padding: 0 0.72rem;
}

.select-field {
  flex: 1 1 180px;
  padding-left: 0.68rem;
}

.search-field input,
.select-field select,
.date-field input {
  box-sizing: border-box;
  min-width: 0;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.search-field input,
.select-field select {
  width: 100%;
  border: 0;
  outline: 0;
  background: transparent;
}

.search-field input {
  padding: 0.58rem 0;
}

.select-field select {
  padding: 0.58rem 0.6rem 0.58rem 0;
}

.date-field {
  display: flex;
  flex: 1 1 155px;
  flex-direction: column;
  gap: 0.25rem;
}

.date-field > span {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.date-field input {
  width: 100%;
  min-height: 2.6rem;
  padding: 0.55rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  outline: 0;
  background: var(--bg-primary);
}

.search-field:focus-within,
.select-field:focus-within,
.date-field input:focus {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.clear-filter {
  display: inline-flex;
  min-height: 2.6rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  flex: 0 1 auto;
  padding: 0.52rem 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.clear-filter:hover {
  border-color: #ff4444;
  color: #ff4444;
}

.results-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
  padding: 0.7rem 1rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
}

.results-bar > div:first-child {
  display: flex;
  align-items: baseline;
  gap: 0.35rem;
}

.results-bar strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.results-meta {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.filtered-label,
.refreshing-label {
  padding: 0.3rem 0.5rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.refreshing-label {
  border-color: rgba(37, 99, 235, 0.2);
  background: rgba(37, 99, 235, 0.07);
  color: #2563eb;
}

.timeline-shell {
  min-height: 40rem;
  padding: 0.85rem 1rem 0.2rem;
}

.timeline {
  display: flex;
  flex-direction: column;
  min-height: 38rem;
}

.timeline-row {
  display: grid;
  grid-template-columns: 3.2rem minmax(0, 1fr);
  gap: 0.75rem;
  min-width: 0;
}

.spine {
  position: relative;
  display: flex;
  min-height: 100%;
  flex-direction: column;
  align-items: center;
  padding-top: 0.12rem;
}

.marker {
  position: relative;
  z-index: 1;
  display: grid;
  width: 2.55rem;
  height: 2.55rem;
  place-items: center;
  flex: 0 0 2.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
  box-shadow: var(--shadow-sm);
}

.line {
  width: 2px;
  min-height: 1.75rem;
  flex: 1;
  margin: 0.3rem 0;
  border-radius: 999px;
  background: var(--border-light);
}

.event-card {
  position: relative;
  min-width: 0;
  margin-bottom: 0.68rem;
  padding: 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
  box-shadow: var(--shadow-sm);
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.event-card:hover {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.2);
  box-shadow: var(--shadow-md);
}

.event-card.latest {
  border-color: rgba(255, 68, 68, 0.3);
  background:
    linear-gradient(
      135deg,
      rgba(255, 68, 68, 0.045),
      var(--bg-primary) 40%
    );
}

.event-card.latest::before {
  content: "";
  position: absolute;
  inset: 0 auto 0 0;
  width: 3px;
  border-radius: 0.82rem 0 0 0.82rem;
  background: #ff4444;
}

.event-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
  min-width: 0;
}

.event-title-area {
  min-width: 0;
}

.event-badges {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-wrap: wrap;
  margin-bottom: 0.4rem;
}

.latest-badge,
.source-badge,
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.25rem 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 820;
  line-height: 1.2;
}

.latest-badge {
  border-color: rgba(255, 68, 68, 0.28);
  background: rgba(255, 68, 68, 0.09);
  color: #ff4444;
}

.source-badge {
  background: var(--bg-secondary);
  color: var(--text-secondary);
}

.source-badge.incident {
  border-color: rgba(37, 99, 235, 0.25);
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.event-card h3 {
  margin: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.event-top time {
  flex-shrink: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  white-space: nowrap;
}

.event-description {
  margin: 0.55rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.event-context {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.8rem;
  min-width: 0;
  margin-top: 0.65rem;
  padding: 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-secondary);
}

.context-main {
  min-width: 0;
}

.reference {
  display: block;
  margin-bottom: 0.15rem;
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 850;
  overflow-wrap: anywhere;
}

.context-main strong {
  display: block;
  min-width: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.context-meta {
  display: flex;
  min-width: 0;
  align-items: center;
  justify-content: flex-end;
  gap: 0.5rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.context-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.28rem;
  overflow-wrap: anywhere;
}

.event-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
  margin-top: 0.62rem;
}

.event-link {
  display: inline-flex;
  min-height: 2.05rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.42rem 0.56rem;
  border: 1px solid rgba(255, 68, 68, 0.26);
  border-radius: 0.56rem;
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  text-decoration: none;
}

.event-link.secondary-link {
  border-color: var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.tone-red {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.3);
  background: rgba(220, 38, 38, 0.1);
}

.tone-yellow {
  color: #d97706;
  border-color: rgba(217, 119, 6, 0.3);
  background: rgba(217, 119, 6, 0.1);
}

.tone-orange {
  color: #ea580c;
  border-color: rgba(234, 88, 12, 0.3);
  background: rgba(234, 88, 12, 0.1);
}

.tone-blue {
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.3);
  background: rgba(37, 99, 235, 0.1);
}

.tone-green {
  color: #16a34a;
  border-color: rgba(22, 163, 74, 0.3);
  background: rgba(22, 163, 74, 0.1);
}

.tone-purple {
  color: #7c3aed;
  border-color: rgba(124, 58, 237, 0.3);
  background: rgba(124, 58, 237, 0.1);
}

.tone-rose {
  color: #e11d48;
  border-color: rgba(225, 29, 72, 0.3);
  background: rgba(225, 29, 72, 0.1);
}

.tone-slate {
  color: var(--text-secondary);
  border-color: var(--border-light);
  background: var(--bg-secondary);
}

.empty-state {
  display: flex;
  min-height: 36rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.empty-icon {
  width: 3.75rem;
  height: 3.75rem;
  border-radius: 1.05rem;
}

.empty-state h3 {
  margin: 0.55rem 0 0.18rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 520px;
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
  margin-top: 0.72rem;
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

.secondary-empty-action {
  border-color: var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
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

.summary-value-skeleton {
  width: 2.8rem;
  height: 1.55rem;
  margin-top: 0.15rem;
}

.result-count-skeleton {
  width: 2rem;
  height: 1rem;
}

.marker-skeleton {
  width: 1rem;
  height: 1rem;
  border-radius: 0.3rem;
}

.badge-skeleton {
  width: 4.8rem;
  height: 1.38rem;
  border-radius: 999px;
}

.badge-skeleton.status {
  width: 5.6rem;
}

.event-title-skeleton {
  width: min(20rem, 70%);
  height: 0.85rem;
}

.event-time-skeleton {
  width: 7rem;
  height: 0.62rem;
}

.event-description-skeleton {
  width: min(42rem, 90%);
  height: 0.66rem;
  margin-top: 0.55rem;
}

.event-description-skeleton.short {
  width: min(29rem, 62%);
  margin-top: 0.3rem;
}

.context-ref-skeleton {
  width: 6rem;
  height: 0.58rem;
}

.context-title-skeleton {
  width: min(18rem, 78%);
  height: 0.72rem;
  margin-top: 0.32rem;
}

.context-meta-skeleton {
  width: 4.6rem;
  height: 0.58rem;
}

.context-meta-skeleton.wide {
  width: 7rem;
}

.action-skeleton {
  width: 6.8rem;
  height: 2.05rem;
  border-radius: 0.56rem;
}

.action-skeleton.wide {
  width: 9.6rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .history-intro,
.compact-ui .summary-card {
  padding: 0.7rem;
}

.compact-ui .panel-head,
.compact-ui .filters-card,
.compact-ui .results-bar {
  padding-top: 0.68rem;
  padding-bottom: 0.68rem;
}

.compact-ui .timeline-shell {
  min-height: 35rem;
}

.compact-ui .timeline {
  min-height: 33rem;
}

.compact-ui .event-card {
  padding: 0.7rem;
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
  .history-intro,
  .panel-head,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .newest-pill,
  .page-size-chip {
    align-self: flex-start;
  }

  .event-context {
    align-items: flex-start;
    flex-direction: column;
  }

  .context-meta {
    justify-content: flex-start;
  }

  .page-controls {
    width: 100%;
    justify-content: space-between;
  }

  .page-indicator {
    display: none;
  }
}

@media (max-width: 680px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .search-field,
  .select-field,
  .date-field {
    flex-basis: 100%;
  }

  .clear-filter {
    width: 100%;
  }

  .results-bar,
  .event-top {
    align-items: flex-start;
    flex-direction: column;
  }

  .event-top time {
    white-space: normal;
  }

  .results-meta {
    justify-content: flex-start;
  }

  .timeline-row {
    grid-template-columns: 2.65rem minmax(0, 1fr);
    gap: 0.55rem;
  }

  .marker {
    width: 2.25rem;
    height: 2.25rem;
    flex-basis: 2.25rem;
    border-radius: 0.68rem;
  }

  .event-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .event-link {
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

@media (max-width: 480px) {
  .intro-main,
  .panel-title {
    align-items: flex-start;
  }

  .timeline-shell {
    padding-inline: 0.7rem;
  }
}
</style>
