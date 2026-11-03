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
        :title="t('dispatch.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="header-action action-btn"
            type="button"
            :disabled="refreshing"
            @click="refresh"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>{{ refreshing ? t('dispatch.refreshing') : t('dispatch.refresh') }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="overview-card">
          <div class="overview-mark">
            <RadioTower :size="24" />
          </div>

          <div class="overview-copy">
            <span class="eyebrow">{{ t('dispatch.overviewEyebrow') }}</span>
            <h1>{{ t('dispatch.overviewTitle') }}</h1>
            <p>{{ t('dispatch.overviewHelp') }}</p>
          </div>

          <span class="live-state">
            <span class="live-dot"></span>
            {{ t('dispatch.liveOperations') }}
          </span>
        </section>

        <section class="command-strip" :aria-label="t('dispatch.summaryAria')">
          <article v-for="card in summaryCards" :key="card.key" class="stat-card">
            <span class="stat-icon" :class="card.key">
              <component :is="card.icon" :size="18" />
            </span>
            <div>
              <span>{{ card.label }}</span>
              <span v-if="loading" class="skeleton stat-skeleton"></span>
              <strong v-else>{{ card.value }}</strong>
            </div>
          </article>
        </section>

        <section class="toolbar-card">
          <label class="search-control">
            <Search :size="16" />
            <input
              v-model.trim="search"
              type="search"
              :placeholder="t('dispatch.search')"
              :aria-label="t('dispatch.searchAria')"
              @input="scheduleSearch"
              @keyup.enter="applySearch"
            />
            <button
              v-if="search"
              class="clear-search"
              type="button"
              :aria-label="t('dispatch.clearSearch')"
              @click="clearSearch"
            >
              <X :size="14" />
            </button>
          </label>

          <div class="toolbar-meta">
            <span>
              <ListFilter :size="14" />
              {{ t(queue.length === 1 ? 'dispatch.queueCountOne' : 'dispatch.queueCount', { count: queue.length }) }}
            </span>
            <span>
              <Building2 :size="14" />
              {{ t(stations.length === 1 ? 'dispatch.stationCountOne' : 'dispatch.stationCount', { count: stations.length }) }}
            </span>
          </div>
        </section>

        <div class="workspace">
          <section class="queue panel sticky-incident-queue">
            <header class="panel-head">
              <div class="panel-title">
                <span class="panel-icon tone-red">
                  <RadioTower :size="18" />
                </span>
                <div>
                  <span class="eyebrow">{{ t('dispatch.provincialQueue') }}</span>
                  <h2>{{ t('dispatch.verifiedIncidents') }}</h2>
                  <p>{{ t('dispatch.queueHelp') }}</p>
                </div>
              </div>
            </header>

            <div class="queue-list">
              <template v-if="loading">
                <article
                  v-for="n in 5"
                  :key="`queue-skeleton-${n}`"
                  class="incident-row skeleton-row"
                >
                  <span class="skeleton priority-skeleton"></span>
                  <div>
                    <span class="skeleton line reference-skeleton"></span>
                    <span class="skeleton line title-skeleton"></span>
                    <span class="skeleton line location-skeleton"></span>
                  </div>
                  <span class="skeleton badge-skeleton"></span>
                </article>
              </template>

              <template v-else>
                <button
                  v-for="incident in queue"
                  :key="incident.id"
                  class="incident-row"
                  :class="{ selected: selected?.id === incident.id }"
                  type="button"
                  @click="selectIncident(incident)"
                >
                  <span class="priority-icon" :class="incident.priority || 'medium'">
                    <Flame :size="18" />
                  </span>

                  <div class="incident-copy">
                    <div class="incident-reference-line">
                      <strong>{{ incident.incident_number }}</strong>
                      <span
                        v-if="incident.priority"
                        class="priority-label"
                        :class="incident.priority"
                      >
                        {{ priorityLabel(incident.priority) }}
                      </span>
                    </div>
                    <span class="incident-title">{{ incident.title }}</span>
                    <small>
                      <MapPin :size="12" />
                      {{ incidentLocation(incident) }}
                    </small>
                  </div>

                  <div class="row-state">
                    <StatusBadge :status="incident.status" />
                    <small v-if="incident.dispatch_claim?.active" class="claimed-by">
                      <LockKeyhole :size="11" />
                      {{ incident.dispatch_claim.owner?.name || t('dispatch.claimed') }}
                    </small>
                    <small v-else class="available-state">
                      <CircleDot :size="11" />
                      {{ t('dispatch.available') }}
                    </small>
                  </div>
                </button>

                <div v-if="!queue.length" class="empty queue-empty">
                  <span class="empty-icon tone-green">
                    <CheckCircle2 :size="27" />
                  </span>
                  <h3>{{ t('dispatch.noIncidents') }}</h3>
                  <p>{{ t('dispatch.noIncidentsCopy') }}</p>
                </div>
              </template>
            </div>
          </section>

          <section class="detail panel">
            <template v-if="detailLoading">
              <div class="detail-skeleton">
                <div class="skeleton detail-hero-skeleton"></div>
                <div class="skeleton detail-card-skeleton"></div>
                <div class="skeleton detail-section-skeleton"></div>
                <div class="skeleton detail-section-skeleton tall"></div>
              </div>
            </template>

            <template v-else-if="selected">
              <header class="detail-hero">
                <div class="detail-title-wrap">
                  <span class="detail-mark" :class="selected.priority || 'medium'">
                    <Flame :size="20" />
                  </span>
                  <div>
                    <span class="eyebrow">{{ selected.incident_number }}</span>
                    <h2>{{ selected.title }}</h2>
                    <p>
                      <MapPin :size="13" />
                      {{ incidentLocation(selected) }}
                    </p>
                  </div>
                </div>

                <div class="detail-statuses">
                  <StatusBadge :status="selected.status" />
                  <span
                    v-if="selected.priority"
                    class="priority-label"
                    :class="selected.priority"
                  >
                    <Siren :size="11" />
                    {{ priorityLabel(selected.priority) }}
                  </span>
                </div>
              </header>

              <div class="detail-body">
                <section
                  class="ownership-card"
                  :class="{
                    mine: selected.dispatch_claim?.owned_by_viewer,
                    claimed: selected.dispatch_claim?.active,
                  }"
                >
                  <div class="ownership-heading">
                    <span class="ownership-icon">
                      <LockKeyhole :size="18" />
                    </span>
                    <div>
                      <span class="eyebrow">{{ t('dispatch.protectedCoordination') }}</span>
                      <h3>{{ t('dispatch.dispatchOwnership') }}</h3>
                    </div>
                  </div>

                  <div class="ownership-main">
                    <template v-if="selected.dispatch_claim?.active">
                      <div class="owner-copy">
                        <strong>
                          {{ selected.dispatch_claim.owner?.name || t('dispatch.claimed') }}
                        </strong>
                        <span>
                          {{ selected.dispatch_claim.owner?.role_label || t('dispatch.provincialOperations') }}
                        </span>
                        <small v-if="selected.dispatch_claim.expires_at">
                          <Clock3 :size="12" />
                          {{ t('dispatch.expires', { time: formatUiDate(selected.dispatch_claim.expires_at) }) }}
                        </small>
                      </div>
                    </template>

                    <template v-else>
                      <div class="owner-copy">
                        <strong>{{ t('dispatch.unclaimedDispatch') }}</strong>
                        <span>{{ t('dispatch.claimBefore') }}</span>
                      </div>
                    </template>

                    <div class="ownership-actions">
                      <button
                        v-if="selected.dispatch_capabilities?.can_claim"
                        class="primary compact-action"
                        type="button"
                        :disabled="busy"
                        @click="claimSelected"
                      >
                        <Hand :size="15" />
                        {{ t('dispatch.claim') }}
                      </button>

                      <button
                        v-if="selected.dispatch_capabilities?.can_take_over"
                        class="ghost compact-action"
                        type="button"
                        :disabled="busy"
                        @click="askTakeOver"
                      >
                        <RefreshCcw :size="15" />
                        {{ t('dispatch.takeOver') }}
                      </button>

                      <button
                        v-if="selected.dispatch_capabilities?.can_coordinate"
                        class="ghost compact-action"
                        type="button"
                        :disabled="busy"
                        @click="askRelease"
                      >
                        <UnlockKeyhole :size="15" />
                        {{ t('dispatch.release') }}
                      </button>
                    </div>
                  </div>
                </section>

                <section class="advisor-section section-card">
                  <header class="section-head">
                    <div class="section-title">
                      <span class="section-icon tone-purple">
                        <BrainCircuit :size="18" />
                      </span>
                      <div>
                        <span class="eyebrow">{{ t('dispatch.advisoryOnly') }}</span>
                        <h3>{{ t('dispatch.advisor') }}</h3>
                        <p>{{ t('dispatch.advisorHelp') }}</p>
                      </div>
                    </div>

                    <button
                      class="ghost compare-button"
                      type="button"
                      :disabled="!selected.dispatch_capabilities?.can_coordinate || advisorBusy"
                      @click="generateAdvice"
                    >
                      <RefreshCw :size="15" :class="{ spinning: advisorBusy }" />
                      {{ advisorBusy ? t('dispatch.analyzing') : t('dispatch.compare') }}
                    </button>
                  </header>

                  <div
                    v-if="!selected.dispatch_capabilities?.can_coordinate"
                    class="advisor-unavailable"
                  >
                    <span class="advisor-lock-icon">
                      <LockKeyhole :size="24" />
                    </span>
                    <div>
                      <span class="unavailable-pill">
                        <LockKeyhole :size="12" />
                        {{ t('dispatch.advisorUnavailable') }}
                      </span>
                      <h4>{{ t('dispatch.advisorClaimRequired') }}</h4>
                      <p>{{ t('dispatch.advisorClaimRequiredHelp') }}</p>
                    </div>
                  </div>

                  <template v-else>
                    <p class="guardrail">
                      <ShieldCheck :size="16" />
                      <span>{{ t('dispatch.guardrail') }}</span>
                    </p>

                    <div v-if="advisorBusy && !recommendations.length" class="recommendation-loading">
                      <article v-for="n in 3" :key="n">
                        <span class="skeleton checkbox-skeleton"></span>
                        <div>
                          <span class="skeleton line station-name-skeleton"></span>
                          <span class="skeleton line station-meta-skeleton"></span>
                        </div>
                        <span class="skeleton score-skeleton"></span>
                      </article>
                    </div>

                    <div v-else-if="recommendations.length" class="recommendations">
                      <label
                        v-for="(item, index) in recommendations"
                        :key="item.station.id"
                        class="recommendation"
                        :class="{ chosen: selectedStations.includes(item.station.id) }"
                      >
                        <input
                          v-model="selectedStations"
                          type="checkbox"
                          :value="item.station.id"
                        />

                        <span class="rank-badge">{{ index + 1 }}</span>

                        <div class="station-copy">
                          <div class="station-name-line">
                            <strong>{{ item.station.name }}</strong>
                            <span
                              v-if="recommendationReadiness(item)"
                              class="readiness-pill"
                              :class="recommendationReadiness(item)"
                            >
                              {{ readinessLabel(recommendationReadiness(item)) }}
                            </span>
                          </div>
                          <span>{{ item.station.municipality_city || t('dispatch.municipalityUnavailable') }}</span>

                          <div class="factor-grid">
                            <span>
                              <Route :size="12" />
                              <b>{{ numberOrDash(item.distance_km) }}</b> km
                            </span>
                            <span>
                              <Clock3 :size="12" />
                              <b>{{ numberOrDash(item.estimated_eta_minutes) }}</b> {{ t('dispatch.minEta') }}
                            </span>
                            <span>
                              <Truck :size="12" />
                              <b>{{ numberOrDash(item.factors?.available_trucks) }}</b> {{ t('dispatch.trucks') }}
                            </span>
                            <span>
                              <UsersRound :size="12" />
                              <b>{{ numberOrDash(item.factors?.available_personnel) }}</b> {{ t('dispatch.personnel') }}
                            </span>
                          </div>
                        </div>

                        <div class="score-box">
                          <span>{{ t('dispatch.score') }}</span>
                          <strong>{{ recommendationScore(item.score) }}</strong>
                        </div>
                      </label>
                    </div>

                    <div v-else class="advisor-empty">
                      <span class="empty-icon tone-purple">
                        <BrainCircuit :size="24" />
                      </span>
                      <div>
                        <strong>{{ t('dispatch.noRecommendations') }}</strong>
                        <p>{{ t('dispatch.noRecommendationsCopyOwned') }}</p>
                      </div>
                    </div>

                    <label class="notes-field">
                      <span>
                        <MessageSquareText :size="14" />
                        {{ t('dispatch.coordinationNote') }}
                      </span>
                      <textarea
                        v-model.trim="dispatchNote"
                        rows="3"
                        :placeholder="t('dispatch.notePlaceholder')"
                      ></textarea>
                      <small>{{ t('dispatch.noteHelp') }}</small>
                    </label>

                    <div class="dispatch-submit">
                      <span class="selection-count">
                        <Building2 :size="14" />
                        {{ t(selectedStations.length === 1 ? 'dispatch.selectedStationOne' : 'dispatch.selectedStations', { count: selectedStations.length }) }}
                      </span>

                      <button
                        class="primary dispatch-button"
                        type="button"
                        :disabled="!selectedStations.length || busy"
                        @click="askAssign"
                      >
                        <Send :size="16" />
                        {{ t('dispatch.assignStations') }}
                      </button>
                    </div>
                  </template>
                </section>

                <section
                  v-if="selected.station_assignments?.length"
                  class="section-card station-assignments"
                >
                  <header class="section-head assignments-heading">
                    <div class="section-title">
                      <span class="section-icon tone-blue">
                        <Building2 :size="18" />
                      </span>
                      <div>
                        <span class="eyebrow">{{ t('dispatch.responseNetwork') }}</span>
                        <h3>{{ t('dispatch.assignedStations') }}</h3>
                        <p>{{ t('dispatch.assignedStationsHelp') }}</p>
                      </div>
                    </div>
                    <span class="assignment-count">
                      {{ selected.station_assignments.length }}
                    </span>
                  </header>

                  <div class="assignment-list">
                    <article
                      v-for="assignment in selected.station_assignments"
                      :key="assignment.id"
                    >
                      <span class="assignment-icon">
                        <Building2 :size="17" />
                      </span>
                      <div class="assignment-copy">
                        <strong>{{ assignment.station?.name || t('dispatch.stationUnavailable') }}</strong>
                        <span>
                          <Network :size="12" />
                          {{ assignmentTypeLabel(assignment.assignment_type) }}
                        </span>
                      </div>
                      <StatusBadge :status="assignment.status" />
                    </article>
                  </div>
                </section>
              </div>
            </template>

            <div v-else class="empty large">
              <span class="empty-icon tone-blue">
                <MousePointerClick :size="28" />
              </span>
              <h3>{{ t('dispatch.selectIncident') }}</h3>
              <p>{{ t('dispatch.selectIncidentCopy') }}</p>
            </div>
          </section>
        </div>
      </main>

      <ConfirmationModal
        :model-value="claiming"
        variant="primary"
        :title="t(claimPhase === 'comparing' ? 'claimLoading.compareTitle' : 'claimLoading.title')"
        :description="t(claimPhase === 'comparing' ? 'claimLoading.compareDescription' : 'claimLoading.description')"
        :confirm-text="t(claimPhase === 'comparing' ? 'claimLoading.compareButton' : 'claimLoading.button')"
        :loading="true"
        :close-on-confirm="false"
      />

      <ConfirmationModal
        v-model="confirm.open"
        :variant="confirm.variant"
        :title="confirm.title"
        :description="confirm.description"
        :confirm-text="confirm.confirmText"
        :require-text="confirm.requireText"
        :loading="busy"
        :close-on-confirm="false"
        @confirm="runConfirm"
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
} from "vue";
import { useRoute } from "vue-router";
import {
  BrainCircuit,
  Building2,
  CheckCircle2,
  CircleDot,
  Clock3,
  Flame,
  Hand,
  ListFilter,
  LockKeyhole,
  MapPin,
  MessageSquareText,
  MousePointerClick,
  Network,
  RadioTower,
  RefreshCcw,
  RefreshCw,
  Route,
  Search,
  Send,
  ShieldCheck,
  Siren,
  Truck,
  UnlockKeyhole,
  UsersRound,
  X,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { subscribeOperations } from "../realtime/echo";
import {
  assignDispatchStations,
  claimDispatch,
  fetchDispatchIncident,
  fetchDispatchQueue,
  fetchStationReadiness,
  generateDispatchRecommendations,
  releaseDispatch,
  takeOverDispatch,
} from "../services/operations";
import { firstApiError, formatDateTime } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "dispatch.title": "Provincial Dispatch",
    "dispatch.refresh": "Refresh",
    "dispatch.refreshing": "Refreshing...",
    "dispatch.overviewEyebrow": "Provincial response coordination",
    "dispatch.overviewTitle": "Coordinate verified incidents and station response",
    "dispatch.overviewHelp": "Claim dispatch ownership, compare station readiness, and issue primary or mutual-aid assignments from one operational workspace.",
    "dispatch.liveOperations": "Live operations",
    "dispatch.summaryAria": "Dispatch command summary",
    "dispatch.waiting": "Dispatch queue",
    "dispatch.unclaimed": "Unclaimed",
    "dispatch.readyStations": "Ready stations",
    "dispatch.activeResponse": "Active response",
    "dispatch.search": "Search incident, barangay, or reference",
    "dispatch.searchAria": "Search dispatch queue",
    "dispatch.clearSearch": "Clear search",
    "dispatch.queueCountOne": "{count} incident",
    "dispatch.queueCount": "{count} incidents",
    "dispatch.stationCountOne": "{count} station",
    "dispatch.stationCount": "{count} stations",
    "dispatch.provincialQueue": "Provincial operations",
    "dispatch.verifiedIncidents": "Verified incidents",
    "dispatch.queueHelp": "Select a verified incident to coordinate its station response.",
    "dispatch.unknownLocation": "Location unavailable",
    "dispatch.claimed": "Claimed",
    "dispatch.available": "Available to claim",
    "dispatch.noIncidents": "Queue is clear",
    "dispatch.noIncidentsCopy": "Newly verified incidents will appear here.",
    "dispatch.protectedCoordination": "Protected coordination",
    "dispatch.dispatchOwnership": "Provincial dispatch ownership",
    "dispatch.provincialOperations": "Provincial Operations Administrator",
    "dispatch.expires": "Claim expires {time}",
    "dispatch.unclaimedDispatch": "Dispatch is not claimed",
    "dispatch.claimBefore": "Claim this dispatch before running recommendations or assigning stations.",
    "dispatch.claim": "Claim dispatch",
    "dispatch.takeOver": "Take over",
    "dispatch.release": "Release",
    "dispatch.advisoryOnly": "Advisory only",
    "dispatch.advisor": "AI Dispatch Advisor",
    "dispatch.advisorHelp": "Compare station readiness and response factors before BFP makes the assignment.",
    "dispatch.analyzing": "Analyzing...",
    "dispatch.compare": "Compare stations",
    "dispatch.guardrail": "Recommendations compare readiness, resources, distance, workload, and coverage. BFP makes the final station assignment.",
    "dispatch.municipalityUnavailable": "Municipality unavailable",
    "dispatch.minEta": "min ETA",
    "dispatch.trucks": "trucks",
    "dispatch.personnel": "personnel",
    "dispatch.score": "Score",
    "dispatch.noRecommendations": "No station comparison generated yet",
    "dispatch.noRecommendationsCopy": "Claim the dispatch, then compare stations to generate advisory recommendations.",
    "dispatch.noRecommendationsCopyOwned": "Compare stations to generate advisory recommendations for this claimed dispatch.",
    "dispatch.advisorUnavailable": "Unavailable until claimed",
    "dispatch.advisorClaimRequired": "Claim dispatch to unlock station recommendations",
    "dispatch.advisorClaimRequiredHelp": "Only the current dispatch owner can run the AI Dispatch Advisor, select recommended stations, and prepare the final assignment.",
    "claimLoading.title": "Claiming dispatch",
    "claimLoading.description": "Securing provincial dispatch ownership for this incident. Keep this window open while BFP-Alert confirms the claim.",
    "claimLoading.button": "Claiming...",
    "claimLoading.compareTitle": "Comparing stations",
    "claimLoading.compareDescription": "Dispatch ownership is secured. BFP-Alert is now comparing station readiness, resources, distance, workload, and coverage before returning control to the page.",
    "claimLoading.compareButton": "Comparing...",
    "notice.claimCompareTitle": "Dispatch ready for coordination",
    "notice.claimCompareHelp": "Dispatch ownership was claimed and the station comparison is ready.",
    "notice.claimComparePartialTitle": "Dispatch claimed; comparison unavailable",
    "notice.claimComparePartialHelp": "You own this dispatch, but the automatic station comparison could not be completed. You can retry the comparison from the AI Dispatch Advisor.",
    "dispatch.coordinationNote": "Coordination note",
    "dispatch.notePlaceholder": "Mutual-aid need, hazards, water support, or coverage instruction",
    "dispatch.noteHelp": "This note is included with the station assignment and is also used as the reason when taking over a dispatch.",
    "dispatch.selectedStationOne": "{count} station selected",
    "dispatch.selectedStations": "{count} stations selected",
    "dispatch.assignStations": "Assign selected stations",
    "dispatch.responseNetwork": "Response network",
    "dispatch.assignedStations": "Assigned stations",
    "dispatch.assignedStationsHelp": "Stations already issued an operational assignment for this incident.",
    "dispatch.stationUnavailable": "Station unavailable",
    "dispatch.assignment.primary": "Primary response",
    "dispatch.assignment.mutual_aid": "Mutual aid",
    "dispatch.assignment.support": "Support",
    "dispatch.selectIncident": "Select an incident",
    "dispatch.selectIncidentCopy": "Review a verified incident, claim dispatch, compare stations, and issue assignments.",
    "dispatch.dateUnavailable": "Time unavailable",

    "priority.low": "Low",
    "priority.medium": "Medium",
    "priority.high": "High",
    "priority.critical": "Critical",
    "readiness.ready": "Ready",
    "readiness.limited": "Limited",
    "readiness.unavailable": "Unavailable",
    "readiness.offline": "Offline",

    "notice.queueErrorTitle": "Unable to load dispatch",
    "notice.queueErrorHelp": "The provincial dispatch queue could not be loaded.",
    "notice.incidentErrorTitle": "Unable to load incident",
    "notice.incidentErrorHelp": "Incident details could not be loaded.",
    "notice.claimedTitle": "Dispatch claimed",
    "notice.claimedHelp": "You now own provincial coordination for this incident.",
    "notice.claimFailedTitle": "Claim failed",
    "notice.claimFailedHelp": "Another operations administrator may have claimed this incident.",
    "notice.advisorReadyTitle": "Station comparison ready",
    "notice.advisorReadyHelp": "The advisor ranked available stations. Review the factors before assigning.",
    "notice.advisorErrorTitle": "Advisor unavailable",
    "notice.advisorErrorHelp": "You may still coordinate dispatch manually.",
    "notice.takeoverReasonTitle": "Takeover reason required",
    "notice.takeoverReasonHelp": "Enter at least 5 characters in the coordination note before taking over this dispatch.",
    "notice.actionFailedTitle": "Action failed",
    "notice.actionFailedHelp": "The requested dispatch action could not be completed.",

    "confirm.assignTitle": "Assign selected stations?",
    "confirm.assignDescription": "The first selected station becomes primary and the remaining stations are recorded as mutual aid. Municipal administrators will receive the assignment. Type ASSIGN to continue.",
    "confirm.assignButton": "Assign Stations",
    "confirm.assignSuccessTitle": "Stations assigned",
    "confirm.assignSuccessHelp": "The selected stations received their dispatch assignments.",
    "confirm.releaseTitle": "Release dispatch coordination?",
    "confirm.releaseDescription": "This incident will return to the provincial dispatch queue for another operations administrator to claim.",
    "confirm.releaseButton": "Release Dispatch",
    "confirm.releaseSuccessTitle": "Dispatch released",
    "confirm.releaseSuccessHelp": "The incident returned to the provincial dispatch queue.",
    "confirm.takeoverTitle": "Take over this dispatch?",
    "confirm.takeoverDescription": "The current owner and your reason will be preserved in the incident timeline. Type TAKE OVER to continue.",
    "confirm.takeoverButton": "Take Over",
    "confirm.takeoverSuccessTitle": "Dispatch transferred",
    "confirm.takeoverSuccessHelp": "Provincial dispatch ownership was transferred to you.",
  },

  fil: {
    "dispatch.title": "Panlalawigang Dispatch",
    "dispatch.refresh": "I-refresh",
    "dispatch.refreshing": "Nagre-refresh...",
    "dispatch.overviewEyebrow": "Panlalawigang koordinasyon ng response",
    "dispatch.overviewTitle": "I-coordinate ang verified incidents at station response",
    "dispatch.overviewHelp": "Kunin ang dispatch ownership, ihambing ang kahandaan ng stations, at magbigay ng primary o mutual-aid assignments sa isang operational workspace.",
    "dispatch.liveOperations": "Live operations",
    "dispatch.summaryAria": "Buod ng dispatch command",
    "dispatch.waiting": "Dispatch queue",
    "dispatch.unclaimed": "Walang may hawak",
    "dispatch.readyStations": "Handang stations",
    "dispatch.activeResponse": "Aktibong response",
    "dispatch.search": "Hanapin ang incident, barangay, o reference",
    "dispatch.searchAria": "Maghanap sa dispatch queue",
    "dispatch.clearSearch": "Burahin ang search",
    "dispatch.queueCountOne": "{count} incident",
    "dispatch.queueCount": "{count} incidents",
    "dispatch.stationCountOne": "{count} station",
    "dispatch.stationCount": "{count} stations",
    "dispatch.provincialQueue": "Panlalawigang operasyon",
    "dispatch.verifiedIncidents": "Verified incidents",
    "dispatch.queueHelp": "Pumili ng verified incident para i-coordinate ang station response nito.",
    "dispatch.unknownLocation": "Walang available na lokasyon",
    "dispatch.claimed": "May humawak",
    "dispatch.available": "Maaaring i-claim",
    "dispatch.noIncidents": "Walang laman ang queue",
    "dispatch.noIncidentsCopy": "Lalabas dito ang mga bagong verified incidents.",
    "dispatch.protectedCoordination": "Protektadong koordinasyon",
    "dispatch.dispatchOwnership": "Provincial dispatch ownership",
    "dispatch.provincialOperations": "Provincial Operations Administrator",
    "dispatch.expires": "Mag-e-expire ang claim sa {time}",
    "dispatch.unclaimedDispatch": "Wala pang may hawak ng dispatch",
    "dispatch.claimBefore": "I-claim muna ang dispatch bago magkumpara o magtalaga ng stations.",
    "dispatch.claim": "I-claim ang dispatch",
    "dispatch.takeOver": "I-take over",
    "dispatch.release": "I-release",
    "dispatch.advisoryOnly": "Payo lamang",
    "dispatch.advisor": "AI Dispatch Advisor",
    "dispatch.advisorHelp": "Ihambing ang station readiness at response factors bago gumawa ng final assignment ang BFP.",
    "dispatch.analyzing": "Sinusuri...",
    "dispatch.compare": "Ihambing ang stations",
    "dispatch.guardrail": "Inihahambing ng recommendations ang readiness, resources, layo, workload, at coverage. BFP ang gumagawa ng final station assignment.",
    "dispatch.municipalityUnavailable": "Walang municipality information",
    "dispatch.minEta": "min ETA",
    "dispatch.trucks": "trucks",
    "dispatch.personnel": "personnel",
    "dispatch.score": "Score",
    "dispatch.noRecommendations": "Wala pang station comparison",
    "dispatch.noRecommendationsCopy": "I-claim ang dispatch, pagkatapos ay ihambing ang stations para gumawa ng advisory recommendations.",
    "dispatch.noRecommendationsCopyOwned": "Ihambing ang stations para gumawa ng advisory recommendations para sa na-claim na dispatch na ito.",
    "dispatch.advisorUnavailable": "Hindi available hangga't hindi naka-claim",
    "dispatch.advisorClaimRequired": "I-claim ang dispatch para ma-unlock ang station recommendations",
    "dispatch.advisorClaimRequiredHelp": "Ang kasalukuyang dispatch owner lamang ang maaaring gumamit ng AI Dispatch Advisor, pumili ng recommended stations, at ihanda ang final assignment.",
    "claimLoading.title": "Kino-claim ang dispatch",
    "claimLoading.description": "Sine-secure ang provincial dispatch ownership para sa incident na ito. Panatilihing bukas ang window habang kino-confirm ng BFP-Alert ang claim.",
    "claimLoading.button": "Kino-claim...",
    "claimLoading.compareTitle": "Inihahambing ang stations",
    "claimLoading.compareDescription": "Na-secure na ang dispatch ownership. Inihahambing na ngayon ng BFP-Alert ang station readiness, resources, layo, workload, at coverage bago ibalik ang control sa page.",
    "claimLoading.compareButton": "Naghahambing...",
    "notice.claimCompareTitle": "Handa na ang dispatch para sa coordination",
    "notice.claimCompareHelp": "Na-claim na ang dispatch at handa na ang station comparison.",
    "notice.claimComparePartialTitle": "Na-claim ang dispatch; hindi natapos ang comparison",
    "notice.claimComparePartialHelp": "Ikaw na ang may hawak ng dispatch, pero hindi natapos ang automatic station comparison. Maaari mong subukan muli mula sa AI Dispatch Advisor.",
    "dispatch.coordinationNote": "Coordination note",
    "dispatch.notePlaceholder": "Mutual aid, panganib, water support, o coverage instruction",
    "dispatch.noteHelp": "Kasama ang note na ito sa station assignment at ginagamit din bilang dahilan kapag nag-take over ng dispatch.",
    "dispatch.selectedStationOne": "{count} station ang napili",
    "dispatch.selectedStations": "{count} stations ang napili",
    "dispatch.assignStations": "Italaga ang napiling stations",
    "dispatch.responseNetwork": "Response network",
    "dispatch.assignedStations": "Naka-assign na stations",
    "dispatch.assignedStationsHelp": "Mga station na nabigyan na ng operational assignment para sa incident na ito.",
    "dispatch.stationUnavailable": "Hindi available ang station",
    "dispatch.assignment.primary": "Primary response",
    "dispatch.assignment.mutual_aid": "Mutual aid",
    "dispatch.assignment.support": "Support",
    "dispatch.selectIncident": "Pumili ng incident",
    "dispatch.selectIncidentCopy": "Suriin ang verified incident, i-claim ang dispatch, ihambing ang stations, at magbigay ng assignments.",
    "dispatch.dateUnavailable": "Walang oras na available",

    "priority.low": "Mababa",
    "priority.medium": "Katamtaman",
    "priority.high": "Mataas",
    "priority.critical": "Kritikal",
    "readiness.ready": "Handa",
    "readiness.limited": "Limitado",
    "readiness.unavailable": "Hindi available",
    "readiness.offline": "Offline",

    "notice.queueErrorTitle": "Hindi ma-load ang dispatch",
    "notice.queueErrorHelp": "Hindi ma-load ang provincial dispatch queue.",
    "notice.incidentErrorTitle": "Hindi ma-load ang incident",
    "notice.incidentErrorHelp": "Hindi ma-load ang detalye ng incident.",
    "notice.claimedTitle": "Na-claim ang dispatch",
    "notice.claimedHelp": "Ikaw na ang may hawak ng provincial coordination para sa incident na ito.",
    "notice.claimFailedTitle": "Hindi ma-claim ang dispatch",
    "notice.claimFailedHelp": "Maaaring na-claim na ito ng ibang operations administrator.",
    "notice.advisorReadyTitle": "Handa na ang station comparison",
    "notice.advisorReadyHelp": "Ni-rank ng advisor ang available stations. Suriin ang factors bago mag-assign.",
    "notice.advisorErrorTitle": "Hindi available ang advisor",
    "notice.advisorErrorHelp": "Maaari pa ring magpatuloy sa manual dispatch coordination.",
    "notice.takeoverReasonTitle": "Kailangan ang takeover reason",
    "notice.takeoverReasonHelp": "Maglagay ng hindi bababa sa 5 character sa coordination note bago mag-take over.",
    "notice.actionFailedTitle": "Hindi nagawa ang action",
    "notice.actionFailedHelp": "Hindi makumpleto ang hinihinging dispatch action.",

    "confirm.assignTitle": "Italaga ang napiling stations?",
    "confirm.assignDescription": "Ang unang napiling station ang magiging primary at ang iba ay itatala bilang mutual aid. Makakatanggap ng assignment ang municipal administrators. I-type ang ASSIGN para magpatuloy.",
    "confirm.assignButton": "Italaga ang Stations",
    "confirm.assignSuccessTitle": "Naitalaga ang stations",
    "confirm.assignSuccessHelp": "Natanggap ng napiling stations ang kanilang dispatch assignments.",
    "confirm.releaseTitle": "I-release ang dispatch coordination?",
    "confirm.releaseDescription": "Babalik ang incident sa provincial dispatch queue para ma-claim ng ibang operations administrator.",
    "confirm.releaseButton": "I-release ang Dispatch",
    "confirm.releaseSuccessTitle": "Na-release ang dispatch",
    "confirm.releaseSuccessHelp": "Bumalik ang incident sa provincial dispatch queue.",
    "confirm.takeoverTitle": "I-take over ang dispatch na ito?",
    "confirm.takeoverDescription": "Itatala sa incident timeline ang kasalukuyang owner at ang iyong dahilan. I-type ang TAKE OVER para magpatuloy.",
    "confirm.takeoverButton": "I-take Over",
    "confirm.takeoverSuccessTitle": "Nailipat ang dispatch",
    "confirm.takeoverSuccessHelp": "Nailipat sa iyo ang provincial dispatch ownership.",
  },
};

const route = useRoute();
const {
  theme,
  compactLayout,
  reducedMotion,
  toggleTheme,
} = useTheme();
const { t, locale } = useI18n(messages);

const queue = ref([]);
const stations = ref([]);
const selected = ref(null);
const recommendations = ref([]);
const selectedStations = ref([]);
const search = ref("");
const dispatchNote = ref("");
const loading = ref(true);
const detailLoading = ref(false);
const advisorBusy = ref(false);
const busy = ref(false);
const claiming = ref(false);
const claimPhase = ref("claiming");
const refreshing = ref(false);

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const confirm = reactive({
  open: false,
  variant: "warning",
  title: "",
  description: "",
  confirmText: "",
  requireText: "",
  action: null,
});

let unsubscribeOperations = null;
let searchTimer = null;

const summaryCards = computed(() => [
  {
    key: "queue",
    label: t("dispatch.waiting"),
    value: queue.value.length,
    icon: RadioTower,
  },
  {
    key: "unclaimed",
    label: t("dispatch.unclaimed"),
    value: queue.value.filter((item) => !item.dispatch_claim?.active).length,
    icon: UnlockKeyhole,
  },
  {
    key: "ready",
    label: t("dispatch.readyStations"),
    value: stations.value.filter((station) => station.readiness?.status === "ready").length,
    icon: Building2,
  },
  {
    key: "active",
    label: t("dispatch.activeResponse"),
    value: queue.value.filter((item) => ["responding", "on_scene"].includes(item.status)).length,
    icon: Truck,
  },
]);

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function ask(config) {
  Object.assign(confirm, {
    open: true,
    variant: config.variant || "warning",
    title: config.title,
    description: config.description,
    confirmText: config.confirmText || "",
    requireText: config.requireText || "",
    action: config.action,
  });
}

function incidentLocation(incident) {
  return (
    incident?.location?.barangay ||
    incident?.location?.address ||
    t("dispatch.unknownLocation")
  );
}

function priorityLabel(value) {
  const key = `priority.${value || "medium"}`;
  const translated = t(key);
  return translated === key ? String(value || "") : translated;
}

function readinessLabel(value) {
  if (!value) return "";
  const key = `readiness.${value}`;
  const translated = t(key);
  return translated === key
    ? String(value).replaceAll("_", " ")
    : translated;
}

function assignmentTypeLabel(value) {
  const key = `dispatch.assignment.${value || "support"}`;
  const translated = t(key);
  if (translated !== key) return translated;
  return String(value || "").replaceAll("_", " ");
}

function recommendationReadiness(item) {
  return (
    item?.factors?.readiness_status ||
    item?.station?.readiness?.status ||
    ""
  );
}

function numberOrDash(value) {
  return value === null || value === undefined || value === "" ? "—" : value;
}

function recommendationScore(value) {
  const numeric = Number(value);
  return Number.isFinite(numeric) ? Math.round(numeric) : "—";
}

function formatUiDate(value) {
  return formatDateTime(
    value,
    locale.value,
    t("dispatch.dateUnavailable"),
  );
}

async function loadQueue(silent = false) {
  if (!silent) loading.value = true;

  try {
    const data = await fetchDispatchQueue({
      search: search.value || undefined,
      per_page: 80,
    });
    queue.value = data.incidents || [];
  } catch (error) {
    notify(
      "error",
      t("notice.queueErrorTitle"),
      firstApiError(error, t("notice.queueErrorHelp")),
    );
  } finally {
    if (!silent) loading.value = false;
  }
}

async function loadStations() {
  try {
    const data = await fetchStationReadiness();
    stations.value = data.stations || [];
  } catch {
    stations.value = [];
  }
}

async function selectIncident(item) {
  if (!item?.id) return;

  detailLoading.value = true;

  try {
    const data = await fetchDispatchIncident(item.id);
    selected.value = data.incident;
    recommendations.value = selected.value?.dispatch_recommendations || [];
    selectedStations.value = [];
    dispatchNote.value = "";
  } catch (error) {
    notify(
      "error",
      t("notice.incidentErrorTitle"),
      firstApiError(error, t("notice.incidentErrorHelp")),
    );
  } finally {
    detailLoading.value = false;
  }
}

async function refresh() {
  refreshing.value = true;

  try {
    await Promise.all([loadQueue(true), loadStations()]);

    if (selected.value?.id) {
      const currentId = selected.value.id;
      const data = await fetchDispatchIncident(currentId);
      selected.value = data.incident;
      recommendations.value =
        selected.value?.dispatch_recommendations || recommendations.value;
    }
  } catch (error) {
    notify(
      "error",
      t("notice.incidentErrorTitle"),
      firstApiError(error, t("notice.incidentErrorHelp")),
    );
  } finally {
    refreshing.value = false;
  }
}

function scheduleSearch() {
  if (searchTimer) window.clearTimeout(searchTimer);

  searchTimer = window.setTimeout(() => {
    loadQueue(false);
  }, 400);
}

function applySearch() {
  if (searchTimer) {
    window.clearTimeout(searchTimer);
    searchTimer = null;
  }
  loadQueue(false);
}

function clearSearch() {
  search.value = "";
  applySearch();
}

async function claimSelected() {
  if (!selected.value?.id || claiming.value) return;

  const incidentId = selected.value.id;

  busy.value = true;
  claiming.value = true;
  claimPhase.value = "claiming";

  try {
    const claimData = await claimDispatch(incidentId);
    selected.value = claimData.incident;
    recommendations.value = selected.value?.dispatch_recommendations || [];

    claimPhase.value = "comparing";
    advisorBusy.value = true;

    try {
      const recommendationData =
        await generateDispatchRecommendations(incidentId);

      recommendations.value = recommendationData.recommendations || [];

      // Re-fetch the incident after recommendation generation so the page has
      // the latest ownership/capability state and any persisted recommendations.
      const detailData = await fetchDispatchIncident(incidentId);
      selected.value = detailData.incident;

      if (selected.value?.dispatch_recommendations?.length) {
        recommendations.value = selected.value.dispatch_recommendations;
      }

      await Promise.all([
        loadQueue(true),
        loadStations(),
      ]);

      notify(
        "success",
        t("notice.claimCompareTitle"),
        t("notice.claimCompareHelp"),
      );
    } catch (comparisonError) {
      // The ownership claim has already succeeded. Do not misreport this as a
      // claim failure if only the automatic station comparison failed.
      try {
        const detailData = await fetchDispatchIncident(incidentId);
        selected.value = detailData.incident;
        recommendations.value =
          selected.value?.dispatch_recommendations || recommendations.value;
        await loadQueue(true);
      } catch {
        // Keep the already returned claimed incident visible.
      }

      notify(
        "warning",
        t("notice.claimComparePartialTitle"),
        firstApiError(
          comparisonError,
          t("notice.claimComparePartialHelp"),
        ),
      );
    }
  } catch (claimError) {
    notify(
      "error",
      t("notice.claimFailedTitle"),
      firstApiError(claimError, t("notice.claimFailedHelp")),
    );
    await refresh();
  } finally {
    advisorBusy.value = false;
    claimPhase.value = "claiming";
    claiming.value = false;
    busy.value = false;
  }
}

async function generateAdvice() {
  if (
    !selected.value?.id ||
    !selected.value?.dispatch_capabilities?.can_coordinate
  ) {
    return;
  }

  advisorBusy.value = true;

  try {
    const data = await generateDispatchRecommendations(selected.value.id);
    recommendations.value = data.recommendations || [];
    notify(
      "success",
      t("notice.advisorReadyTitle"),
      t("notice.advisorReadyHelp"),
    );
  } catch (error) {
    notify(
      "error",
      t("notice.advisorErrorTitle"),
      firstApiError(error, t("notice.advisorErrorHelp")),
    );
  } finally {
    advisorBusy.value = false;
  }
}

function askAssign() {
  if (!selected.value?.id || !selectedStations.value.length) return;

  ask({
    variant: "primary",
    title: t("confirm.assignTitle"),
    description: t("confirm.assignDescription"),
    confirmText: t("confirm.assignButton"),
    requireText: "ASSIGN",
    action: async () => {
      const data = await assignDispatchStations(
        selected.value.id,
        selectedStations.value,
        dispatchNote.value,
      );

      selected.value = data.incident;
      selectedStations.value = [];
      notify(
        "success",
        t("confirm.assignSuccessTitle"),
        data.message || t("confirm.assignSuccessHelp"),
      );
      await loadQueue(true);
    },
  });
}

function askRelease() {
  if (!selected.value?.id) return;

  ask({
    variant: "warning",
    title: t("confirm.releaseTitle"),
    description: t("confirm.releaseDescription"),
    confirmText: t("confirm.releaseButton"),
    action: async () => {
      const data = await releaseDispatch(selected.value.id);
      selected.value = data.incident;
      selectedStations.value = [];
      notify(
        "success",
        t("confirm.releaseSuccessTitle"),
        data.message || t("confirm.releaseSuccessHelp"),
      );
      await loadQueue(true);
    },
  });
}

function askTakeOver() {
  if (!selected.value?.id) return;

  if (dispatchNote.value.trim().length < 5) {
    notify(
      "warning",
      t("notice.takeoverReasonTitle"),
      t("notice.takeoverReasonHelp"),
    );
    return;
  }

  ask({
    variant: "warning",
    title: t("confirm.takeoverTitle"),
    description: t("confirm.takeoverDescription"),
    confirmText: t("confirm.takeoverButton"),
    requireText: "TAKE OVER",
    action: async () => {
      const data = await takeOverDispatch(
        selected.value.id,
        dispatchNote.value,
      );
      selected.value = data.incident;
      notify(
        "success",
        t("confirm.takeoverSuccessTitle"),
        data.message || t("confirm.takeoverSuccessHelp"),
      );
      await loadQueue(true);
    },
  });
}

async function runConfirm({ close }) {
  if (!confirm.action) return;

  busy.value = true;

  try {
    await confirm.action();
    close();
  } catch (error) {
    notify(
      "error",
      t("notice.actionFailedTitle"),
      firstApiError(
        error,
        error?.message || t("notice.actionFailedHelp"),
      ),
    );
  } finally {
    busy.value = false;
  }
}

onMounted(async () => {
  await Promise.all([loadQueue(), loadStations()]);

  const requested = queue.value.find(
    (item) => String(item.id) === String(route.query.incident || ""),
  );

  if (requested) {
    await selectIncident(requested);
  }

  unsubscribeOperations = subscribeOperations({
    onIncident: () => loadQueue(true),
  });
});

onBeforeUnmount(() => {
  unsubscribeOperations?.();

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
  width: min(1480px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 0.95rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.action-btn,
.ghost,
.primary {
  display: inline-flex;
  min-height: 2.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.4rem 0.58rem;
  border-radius: 0.56rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
  transition:
    border-color 0.15s ease,
    background-color 0.15s ease,
    color 0.15s ease;
}

.action-btn,
.ghost {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.primary {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.action-btn:hover:not(:disabled),
.ghost:hover:not(:disabled) {
  border-color: rgba(220, 38, 38, 0.24);
  background: rgba(220, 38, 38, 0.035);
}

.primary:hover:not(:disabled) {
  border-color: #b91c1c;
  background: #b91c1c;
}

.action-btn:disabled,
.ghost:disabled,
.primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.overview-card,
.toolbar-card,
.stat-card,
.panel,
.section-card,
.ownership-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.overview-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.72rem;
  border-radius: 0.8rem;
}

.overview-mark,
.panel-icon,
.section-icon,
.empty-icon,
.ownership-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.62rem;
}

.overview-mark {
  width: 2.7rem;
  height: 2.7rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.overview-copy {
  min-width: 0;
}

.eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.overview-copy h1 {
  margin: 0.04rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.overview-copy p {
  max-width: 900px;
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}

.live-state {
  display: inline-flex;
  min-height: 1.8rem;
  align-items: center;
  gap: 0.3rem;
  padding: 0.25rem 0.42rem;
  border: 1px solid rgba(22, 163, 74, 0.16);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.05);
  color: #15803d;
  font-size: var(--bfp-font-small);
  font-weight: 780;
  white-space: nowrap;
}

.live-dot {
  width: 0.48rem;
  height: 0.48rem;
  border-radius: 999px;
  background: #16a34a;
  box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.11);
}

.command-strip {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.48rem;
  margin-top: 0.6rem;
}

.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.5rem;
  border-radius: 0.62rem;
}

.stat-icon {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  border-radius: 0.55rem;
}

.stat-icon.queue { color: #7c3aed; background: rgba(124,58,237,.08); }
.stat-icon.unclaimed { color: #ea580c; background: rgba(234,88,12,.08); }
.stat-icon.ready { color: #16a34a; background: rgba(22,163,74,.08); }
.stat-icon.active { color: #2563eb; background: rgba(37,99,235,.08); }

.stat-card > div {
  min-width: 0;
}

.stat-card > div > span:first-child {
  display: block;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 730;
  line-height: 1.2;
}

.stat-card strong {
  display: block;
  margin-top: 0.04rem;
  font-size: 1.24rem;
  line-height: 1;
}

.toolbar-card {
  display: flex;
  gap: 0.55rem;
  align-items: center;
  justify-content: space-between;
  margin-top: 0.6rem;
  padding: 0.48rem;
  border-radius: 0.68rem;
}

.search-control {
  display: flex;
  min-width: 0;
  min-height: 2.3rem;
  flex: 1;
  align-items: center;
  gap: 0.34rem;
  padding: 0 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-control:focus-within {
  border-color: rgba(220, 38, 38, 0.38);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.06);
}

.search-control input {
  min-width: 0;
  width: 100%;
  min-height: 2.15rem;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
}

.clear-search {
  display: grid;
  width: 1.6rem;
  height: 1.6rem;
  place-items: center;
  flex-shrink: 0;
  padding: 0;
  border: 0;
  border-radius: 0.38rem;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}

.clear-search:hover {
  background: var(--bg-tertiary);
  color: var(--text-primary);
}

.toolbar-meta {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.toolbar-meta span {
  display: inline-flex;
  min-height: 1.75rem;
  align-items: center;
  gap: 0.22rem;
  padding: 0.22rem 0.38rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 720;
}

.workspace {
  display: grid;
  grid-template-columns: minmax(320px, 390px) minmax(0, 1fr);
  gap: 0.62rem;
  align-items: start;
  margin-top: 0.6rem;
}

.sticky-incident-queue {
  position: sticky;
  top: 83px;
  z-index: 22;
  max-height: calc(100vh - 96px);
}

.sticky-incident-queue .queue-list {
  max-height: calc(100vh - 196px);
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-gutter: stable;
}

.panel {
  min-width: 0;
  overflow: hidden;
  border-radius: 0.78rem;
}

.panel-head,
.detail-hero,
.section-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
}

.panel-head {
  padding: 0.62rem 0.68rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title,
.section-title,
.detail-title-wrap,
.ownership-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
}

.panel-icon,
.section-icon,
.ownership-icon {
  width: 2.1rem;
  height: 2.1rem;
}

.tone-red { color: #dc2626; background: rgba(220,38,38,.08); }
.tone-green { color: #16a34a; background: rgba(22,163,74,.08); }
.tone-blue { color: #2563eb; background: rgba(37,99,235,.08); }
.tone-purple { color: #7c3aed; background: rgba(124,58,237,.08); }

.panel-head h2,
.section-head h3,
.ownership-heading h3 {
  margin: 0.04rem 0 0;
  font-size: var(--bfp-font-section);
  line-height: 1.25;
}

.panel-head p,
.section-head p {
  margin: 0.06rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.queue-list {
  display: flex;
  flex-direction: column;
}

.incident-row {
  width: 100%;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.48rem;
  align-items: center;
  min-width: 0;
  padding: 0.58rem 0.62rem;
  border: 0;
  border-bottom: 1px solid var(--border-light);
  background: transparent;
  color: inherit;
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition: background-color 0.14s ease;
}

.incident-row:last-child {
  border-bottom: 0;
}

.incident-row:hover:not(.skeleton-row) {
  background: rgba(148, 163, 184, 0.035);
}

.incident-row.selected {
  background: rgba(220, 38, 38, 0.045);
  box-shadow: inset 3px 0 #dc2626;
}

.priority-icon,
.detail-mark {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.58rem;
}

.priority-icon {
  width: 2.18rem;
  height: 2.18rem;
}

.priority-icon.low,
.detail-mark.low { color: #2563eb; background: rgba(37,99,235,.08); }
.priority-icon.medium,
.detail-mark.medium { color: #ca8a04; background: rgba(202,138,4,.08); }
.priority-icon.high,
.detail-mark.high { color: #ea580c; background: rgba(234,88,12,.08); }
.priority-icon.critical,
.detail-mark.critical { color: #fff; background: #dc2626; }

.incident-copy {
  min-width: 0;
}

.incident-reference-line,
.station-name-line {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.28rem;
  flex-wrap: wrap;
}

.incident-reference-line > strong {
  min-width: 0;
  overflow: hidden;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.025em;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.priority-label,
.readiness-pill {
  display: inline-flex;
  min-height: 1.25rem;
  align-items: center;
  gap: 0.12rem;
  padding: 0.1rem 0.28rem;
  border-radius: 999px;
  font-size: 0.58rem;
  font-weight: 820;
  line-height: 1;
}

.priority-label.low { color: #2563eb; background: rgba(37,99,235,.08); }
.priority-label.medium { color: #a16207; background: rgba(202,138,4,.09); }
.priority-label.high { color: #ea580c; background: rgba(234,88,12,.08); }
.priority-label.critical { color: #dc2626; background: rgba(220,38,38,.08); }

.incident-title {
  display: block;
  overflow: hidden;
  margin-top: 0.1rem;
  font-size: var(--bfp-font-label);
  font-weight: 760;
  line-height: 1.25;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.incident-copy > small {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.18rem;
  overflow: hidden;
  margin-top: 0.15rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.row-state {
  display: grid;
  justify-items: end;
  gap: 0.18rem;
}

.row-state small {
  display: inline-flex;
  align-items: center;
  gap: 0.16rem;
  max-width: 130px;
  overflow: hidden;
  font-size: 0.58rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.claimed-by { color: #ca8a04; }
.available-state { color: #16a34a; }

.detail {
  min-height: 36rem;
}

.detail-hero {
  padding: 0.65rem 0.7rem;
  border-bottom: 1px solid var(--border-light);
}

.detail-title-wrap {
  align-items: flex-start;
}

.detail-mark {
  width: 2.45rem;
  height: 2.45rem;
}

.detail-title-wrap h2 {
  margin: 0.06rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.detail-title-wrap p {
  display: flex;
  align-items: flex-start;
  gap: 0.2rem;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.detail-title-wrap p svg {
  flex-shrink: 0;
  margin-top: 0.04rem;
  color: #16a34a;
}

.detail-statuses {
  display: flex;
  gap: 0.28rem;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
}

.detail-body {
  padding: 0.62rem;
}

.ownership-card {
  position: sticky;
  top: 83px;
  z-index: 20;
  padding: 0.58rem;
  border-radius: 0.68rem;
  background: color-mix(in srgb, var(--bg-secondary) 96%, transparent);
  backdrop-filter: blur(10px);
}

.ownership-card.mine {
  border-color: rgba(22, 163, 74, 0.22);
}

.ownership-card.claimed:not(.mine) {
  border-color: rgba(202, 138, 4, 0.2);
}

.ownership-heading {
  margin-bottom: 0.45rem;
}

.ownership-icon {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.08);
}

.ownership-main {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.5rem;
  align-items: center;
}

.owner-copy {
  display: grid;
  min-width: 0;
  gap: 0.08rem;
  padding: 0.42rem 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
}

.owner-copy strong {
  font-size: var(--bfp-font-label);
}

.owner-copy span,
.owner-copy small {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.32;
}

.owner-copy small {
  display: flex;
  align-items: center;
  gap: 0.18rem;
}

.ownership-actions {
  display: flex;
  gap: 0.3rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.compact-action {
  min-height: 2rem;
  padding: 0.3rem 0.42rem;
  font-size: var(--bfp-font-small);
}

.section-card {
  margin-top: 0.6rem;
  padding: 0.6rem;
  border-radius: 0.68rem;
  box-shadow: none;
}

.section-head {
  align-items: center;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid var(--border-light);
}

.section-title {
  align-items: flex-start;
}

.compare-button {
  flex-shrink: 0;
  min-height: 2rem;
  padding: 0.3rem 0.45rem;
  font-size: var(--bfp-font-small);
}

.advisor-unavailable {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.62rem;
  align-items: center;
  margin-top: 0.55rem;
  padding: 0.72rem;
  border: 1px dashed rgba(100, 116, 139, 0.34);
  border-radius: 0.66rem;
  background:
    linear-gradient(135deg, rgba(100, 116, 139, 0.045), transparent),
    var(--bg-primary);
}

.advisor-lock-icon {
  display: grid;
  width: 2.65rem;
  height: 2.65rem;
  place-items: center;
  border-radius: 0.68rem;
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.advisor-unavailable h4 {
  margin: 0.22rem 0 0;
  font-size: var(--bfp-font-label);
  line-height: 1.3;
}

.advisor-unavailable p {
  max-width: 720px;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.42;
}

.unavailable-pill {
  display: inline-flex;
  min-height: 1.45rem;
  align-items: center;
  gap: 0.2rem;
  padding: 0.15rem 0.34rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.09);
  color: var(--text-tertiary);
  font-size: 0.6rem;
  font-weight: 800;
}

.guardrail {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.38rem;
  align-items: start;
  margin: 0.5rem 0;
  padding: 0.45rem 0.5rem;
  border: 1px solid rgba(22, 163, 74, 0.16);
  border-radius: 0.54rem;
  background: rgba(22, 163, 74, 0.035);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.38;
}

.guardrail svg {
  margin-top: 0.02rem;
  color: #16a34a;
}

.recommendations,
.recommendation-loading {
  display: grid;
  gap: 0.4rem;
}

.recommendation,
.recommendation-loading article {
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr) auto;
  gap: 0.45rem;
  align-items: center;
  min-width: 0;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.recommendation {
  cursor: pointer;
  transition:
    border-color 0.14s ease,
    background-color 0.14s ease;
}

.recommendation:hover:not(.disabled) {
  border-color: rgba(124, 58, 237, 0.22);
}

.recommendation.chosen {
  border-color: rgba(220, 38, 38, 0.48);
  background: rgba(220, 38, 38, 0.035);
}

.recommendation.disabled {
  cursor: default;
}

.recommendation > input {
  width: 1rem;
  height: 1rem;
  accent-color: #dc2626;
}

.rank-badge {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  border-radius: 0.48rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
  font-size: var(--bfp-font-small);
  font-weight: 850;
}

.station-copy {
  min-width: 0;
}

.station-name-line strong {
  min-width: 0;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.station-copy > span {
  display: block;
  margin-top: 0.04rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.readiness-pill.ready { color: #15803d; background: rgba(22,163,74,.08); }
.readiness-pill.limited { color: #a16207; background: rgba(202,138,4,.09); }
.readiness-pill.unavailable,
.readiness-pill.offline { color: #dc2626; background: rgba(220,38,38,.08); }

.factor-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, auto));
  gap: 0.22rem 0.48rem;
  margin-top: 0.28rem;
}

.factor-grid span {
  display: inline-flex;
  align-items: center;
  gap: 0.14rem;
  color: var(--text-tertiary);
  font-size: 0.6rem;
  white-space: nowrap;
}

.factor-grid b {
  color: var(--text-secondary);
  font-weight: 820;
}

.score-box {
  display: grid;
  min-width: 3.4rem;
  justify-items: center;
  gap: 0.03rem;
  padding: 0.34rem 0.38rem;
  border: 1px solid rgba(124, 58, 237, 0.16);
  border-radius: 0.52rem;
  background: rgba(124, 58, 237, 0.05);
}

.score-box span {
  color: var(--text-tertiary);
  font-size: 0.54rem;
  font-weight: 730;
  text-transform: uppercase;
}

.score-box strong {
  color: #7c3aed;
  font-size: 1rem;
  line-height: 1;
}

.advisor-empty {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.45rem;
  align-items: center;
  min-height: 4.8rem;
  padding: 0.55rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.advisor-empty .empty-icon {
  width: 2.3rem;
  height: 2.3rem;
}

.advisor-empty strong {
  font-size: var(--bfp-font-label);
}

.advisor-empty p {
  margin: 0.06rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.notes-field {
  display: grid;
  gap: 0.25rem;
  margin-top: 0.5rem;
}

.notes-field > span {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.notes-field textarea {
  box-sizing: border-box;
  width: 100%;
  min-height: 4.7rem;
  resize: vertical;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  outline: 0;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.notes-field textarea:focus {
  border-color: rgba(220, 38, 38, 0.42);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.06);
}

.notes-field small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.32;
}

.dispatch-submit {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-top: 0.48rem;
  padding-top: 0.48rem;
  border-top: 1px solid var(--border-light);
}

.selection-count,
.assignment-count {
  display: inline-flex;
  min-height: 1.65rem;
  align-items: center;
  gap: 0.2rem;
  padding: 0.18rem 0.35rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 740;
}

.dispatch-button {
  min-width: 180px;
}

.assignments-heading {
  margin-bottom: 0.15rem;
}

.assignment-list {
  display: grid;
}

.assignment-list article {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.48rem 0;
  border-bottom: 1px solid var(--border-light);
}

.assignment-list article:last-child {
  border-bottom: 0;
}

.assignment-icon {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  border-radius: 0.52rem;
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.assignment-copy {
  display: grid;
  min-width: 0;
  gap: 0.08rem;
}

.assignment-copy strong {
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.assignment-copy span {
  display: inline-flex;
  align-items: center;
  gap: 0.16rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  text-transform: capitalize;
}

.empty {
  display: flex;
  min-height: 12rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  color: var(--text-tertiary);
  text-align: center;
}

.empty.large {
  min-height: 32rem;
}

.empty-icon {
  width: 2.7rem;
  height: 2.7rem;
}

.empty h3 {
  margin: 0.34rem 0 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.empty p {
  max-width: 430px;
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}

.detail-skeleton {
  display: grid;
  gap: 0.5rem;
  padding: 0.62rem;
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
    rgba(148, 163, 184, 0.15),
    transparent
  );
  animation: shimmer 1.2s infinite;
}

.stat-skeleton { width: 1.8rem; height: 1rem; margin-top: 0.1rem; }
.priority-skeleton { width: 2.18rem; height: 2.18rem; }
.line { height: 0.48rem; margin-top: 0.18rem; }
.reference-skeleton { width: 42%; }
.title-skeleton { width: 72%; height: 0.62rem; }
.location-skeleton { width: 60%; }
.badge-skeleton { width: 4.4rem; height: 1.4rem; border-radius: 999px; }
.detail-hero-skeleton { height: 4.2rem; }
.detail-card-skeleton { height: 6rem; }
.detail-section-skeleton { height: 12rem; }
.detail-section-skeleton.tall { height: 18rem; }
.checkbox-skeleton { width: 1rem; height: 1rem; }
.station-name-skeleton { width: 42%; }
.station-meta-skeleton { width: 74%; }
.score-skeleton { width: 3rem; height: 2.5rem; }

.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes shimmer {
  to { transform: translateX(100%); }
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.compact-ui .content {
  padding-top: 0.7rem;
}

.compact-ui .overview-card,
.compact-ui .panel-head,
.compact-ui .detail-hero,
.compact-ui .detail-body,
.compact-ui .section-card {
  padding-top: 0.48rem;
  padding-bottom: 0.48rem;
}

.compact-ui .command-strip,
.compact-ui .workspace,
.compact-ui .recommendations {
  gap: 0.32rem;
}

.compact-ui .incident-row,
.compact-ui .recommendation {
  padding-top: 0.42rem;
  padding-bottom: 0.42rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: 0.001ms !important;
}

@media (max-width: 1100px) {
  .workspace {
    grid-template-columns: minmax(290px, 340px) minmax(0, 1fr);
  }

  .factor-grid {
    grid-template-columns: repeat(2, minmax(0, auto));
  }

  .ownership-main {
    grid-template-columns: 1fr;
  }

  .ownership-actions {
    justify-content: flex-start;
  }
}

@media (max-width: 980px) {
  .sticky-incident-queue {
    position: static;
    max-height: none;
  }

  .sticky-incident-queue .queue-list {
    max-height: none;
    overflow-y: visible;
  }
}

@media (max-width: 900px) {
  .workspace {
    grid-template-columns: 1fr;
  }

  .ownership-card {
    position: static;
  }

  .queue-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .incident-row {
    border-right: 1px solid var(--border-light);
  }

  .incident-row:nth-child(even) {
    border-right: 0;
  }

  .queue-empty {
    grid-column: 1 / -1;
  }
}

@media (max-width: 700px) {
  .content {
    padding: 0.68rem;
  }

  .overview-card {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .live-state {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .command-strip {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .toolbar-card {
    align-items: stretch;
    flex-direction: column;
  }

  .toolbar-meta {
    justify-content: flex-start;
  }

  .queue-list {
    grid-template-columns: 1fr;
  }

  .incident-row,
  .incident-row:nth-child(even) {
    border-right: 0;
  }

  .detail-hero {
    flex-direction: column;
  }

  .detail-statuses {
    justify-content: flex-start;
  }

  .recommendation {
    grid-template-columns: auto auto minmax(0, 1fr);
    align-items: start;
  }

  .score-box {
    grid-column: 3;
    justify-self: start;
    grid-template-columns: auto auto;
    gap: 0.18rem;
    align-items: center;
  }

  .factor-grid {
    grid-template-columns: repeat(2, minmax(0, auto));
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.55rem;
  }

  .overview-card,
  .panel,
  .toolbar-card {
    border-radius: 0.68rem;
  }

  .overview-card {
    padding: 0.52rem;
  }

  .overview-mark {
    width: 2.3rem;
    height: 2.3rem;
  }

  .overview-copy h1 {
    font-size: var(--bfp-font-section);
  }

  .overview-copy p {
    font-size: var(--bfp-font-small);
    line-height: 1.34;
  }

  .command-strip {
    gap: 0.32rem;
  }

  .stat-card {
    min-height: 3.25rem;
    padding: 0.38rem;
  }

  .stat-icon {
    width: 1.82rem;
    height: 1.82rem;
  }

  .stat-card strong {
    font-size: 1.05rem;
  }

  .stat-card > div > span:first-child {
    font-size: 0.6rem;
  }

  .panel-head,
  .detail-hero,
  .detail-body,
  .section-card {
    padding: 0.5rem;
  }

  .panel-head p,
  .section-head p {
    display: none;
  }

  .incident-row {
    gap: 0.36rem;
    padding: 0.48rem;
  }

  .priority-icon {
    width: 1.95rem;
    height: 1.95rem;
  }

  .row-state small {
    display: none;
  }

  .detail-mark {
    width: 2.15rem;
    height: 2.15rem;
  }

  .ownership-card {
    padding: 0.48rem;
  }

  .ownership-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .ownership-actions > :only-child {
    grid-column: 1 / -1;
  }

  .section-head {
    align-items: flex-start;
  }

  .compare-button {
    max-width: 44%;
  }

  .recommendation {
    gap: 0.34rem;
    padding: 0.42rem;
  }

  .rank-badge {
    width: 1.5rem;
    height: 1.5rem;
  }

  .factor-grid {
    gap: 0.18rem 0.35rem;
  }

  .factor-grid span {
    font-size: 0.56rem;
  }

  .dispatch-submit {
    align-items: stretch;
    flex-direction: column;
  }

  .dispatch-button {
    width: 100%;
    min-width: 0;
  }

  .assignment-list article {
    gap: 0.32rem;
  }

  .empty.large {
    min-height: 20rem;
  }
}

@media (max-width: 360px) {
  .content {
    padding: 0.45rem;
  }

  .stat-card {
    grid-template-columns: auto minmax(0, 1fr);
    gap: 0.27rem;
    padding: 0.32rem;
  }

  .stat-icon {
    width: 1.65rem;
    height: 1.65rem;
  }

  .stat-card strong {
    font-size: 0.95rem;
  }

  .incident-row {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .row-state {
    grid-column: 2;
    justify-items: start;
  }

  .recommendation {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .rank-badge {
    display: none;
  }

  .score-box {
    grid-column: 2;
  }

  .factor-grid {
    grid-template-columns: 1fr 1fr;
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
