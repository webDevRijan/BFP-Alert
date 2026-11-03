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
        :title="t('incidentDetails.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn" type="button" @click="router.back()">
            <ArrowLeft :size="16" />
            <span>{{ t("incidentDetails.back") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <template v-if="loading">
          <section class="hero-card skeleton-hero">
            <span class="skeleton hero-icon-skeleton"></span>
            <div>
              <span class="skeleton line eyebrow-skeleton"></span>
              <span class="skeleton line reference-skeleton"></span>
              <span class="skeleton line hero-title-skeleton"></span>
              <span class="skeleton line hero-location-skeleton"></span>
            </div>
            <span class="skeleton status-skeleton"></span>
          </section>

          <section class="facts-grid">
            <article v-for="n in 4" :key="`fact-${n}`" class="fact-card">
              <span class="skeleton fact-icon-skeleton"></span>
              <div>
                <span class="skeleton fact-value-skeleton"></span>
                <span class="skeleton fact-label-skeleton"></span>
              </div>
            </article>
          </section>

          <div class="command-layout">
            <div class="main-column">
              <section class="card loading-card">
                <span class="skeleton section-head-skeleton"></span>
                <span class="skeleton map-skeleton"></span>
              </section>
              <section class="card loading-card">
                <span class="skeleton section-head-skeleton"></span>
                <span class="skeleton timeline-skeleton"></span>
              </section>
            </div>
            <aside>
              <section class="card loading-card">
                <span class="skeleton section-head-skeleton"></span>
                <span class="skeleton aside-skeleton"></span>
              </section>
            </aside>
          </div>
        </template>

        <section v-else-if="error" class="state-panel error-panel">
          <span class="state-icon error-tone">
            <TriangleAlert :size="28" />
          </span>
          <div>
            <h2>{{ t("incidentDetails.unable") }}</h2>
            <p>{{ error }}</p>
            <button class="primary small-action" type="button" @click="load">
              <RefreshCw :size="15" />
              {{ t("common.retry") }}
            </button>
          </div>
        </section>

        <template v-else-if="incident">
          <section class="hero-card">
            <span class="hero-icon">
              <Flame :size="23" />
            </span>

            <div class="hero-copy">
              <span class="eyebrow">{{ t("incidentDetails.official") }}</span>

              <div class="reference-line">
                <strong class="incident-reference">
                  {{ incident.incident_number || t("incidentDetails.incidentFallback") }}
                </strong>

                <span
                  v-if="incident.priority"
                  class="priority-pill"
                  :class="incident.priority"
                >
                  <Gauge :size="11" />
                  {{ priorityLabel(incident.priority) }}
                </span>
              </div>

              <h1>{{ incident.title || t("incidentDetails.untitled") }}</h1>

              <p class="hero-location">
                <MapPin :size="14" />
                {{ incidentLocation }}
              </p>
            </div>

            <span
              class="status-pill hero-status"
              :class="normalizeStatus(incident.status)"
            >
              <component :is="statusIcon(incident.status)" :size="13" />
              {{ statusLabel(incident.status) }}
            </span>
          </section>

          <section
            class="facts-grid"
            :aria-label="t('incidentDetails.factsAria')"
          >
            <article class="fact-card priority">
              <span class="fact-icon priority">
                <Gauge :size="17" />
              </span>
              <div>
                <strong>{{ priorityLabel(incident.priority) }}</strong>
                <span>{{ t("incidentDetails.priority") }}</span>
              </div>
            </article>

            <article class="fact-card station">
              <span class="fact-icon station">
                <Building2 :size="17" />
              </span>
              <div>
                <strong>
                  {{ incident.station?.name || t("incidentDetails.pendingStation") }}
                </strong>
                <span>{{ t("incidentDetails.primaryStation") }}</span>
              </div>
            </article>

            <article class="fact-card responders">
              <span class="fact-icon responders">
                <UsersRound :size="17" />
              </span>
              <div>
                <strong>{{ incident.assignments?.length || 0 }}</strong>
                <span>{{ t("incidentDetails.responders") }}</span>
              </div>
            </article>

            <article class="fact-card verifier">
              <span class="fact-icon verifier">
                <ShieldCheck :size="17" />
              </span>
              <div>
                <strong>{{ verifierName }}</strong>
                <span>{{ t("incidentDetails.verifiedBy") }}</span>
              </div>
            </article>
          </section>

          <div class="command-layout">
            <div class="main-column">
              <section class="card map-card">
                <header class="card-head">
                  <div class="card-title">
                    <span class="card-title-icon map-tone">
                      <Navigation :size="17" />
                    </span>
                    <div>
                      <span class="eyebrow">{{ t("incidentDetails.location") }}</span>
                      <h2>{{ t("incidentDetails.map") }}</h2>
                      <p>{{ t("incidentDetails.mapHelp") }}</p>
                    </div>
                  </div>

                  <span class="coordinate-chip">
                    <MapPinned :size="13" />
                    {{ coordinateLabel }}
                  </span>
                </header>

                <IncidentMap
                  :incidents="[incident]"
                  :show-legend="false"
                  enable-routing
                  :routing-incident-id="incident.id"
                />
              </section>

              <section class="card">
                <header class="card-head">
                  <div class="card-title">
                    <span class="card-title-icon timeline-tone">
                      <History :size="17" />
                    </span>
                    <div>
                      <span class="eyebrow">{{ t("incidentDetails.history") }}</span>
                      <h2>{{ t("incidentDetails.timeline") }}</h2>
                      <p>{{ t("incidentDetails.timelineHelp") }}</p>
                    </div>
                  </div>

                  <span class="count-chip">
                    {{
                      t(
                        reversedHistory.length === 1
                          ? "incidentDetails.eventOne"
                          : "incidentDetails.events",
                        { count: reversedHistory.length },
                      )
                    }}
                  </span>
                </header>

                <div v-if="paginatedHistory.length" class="timeline">
                  <article
                    v-for="(event, index) in paginatedHistory"
                    :key="event.id || `${event.status}-${event.occurred_at}-${index}`"
                    class="timeline-event"
                  >
                    <div class="timeline-rail">
                      <span
                        class="timeline-marker"
                        :class="normalizeStatus(event.status)"
                      >
                        <component :is="timelineIcon(event)" :size="15" />
                      </span>
                      <span
                        v-if="index < paginatedHistory.length - 1"
                        class="timeline-line"
                      ></span>
                    </div>

                    <div class="timeline-card">
                      <div class="timeline-top">
                        <div>
                          <strong>{{ event.title || statusLabel(event.status) }}</strong>
                          <span
                            v-if="event.status"
                            class="status-pill timeline-status"
                            :class="normalizeStatus(event.status)"
                          >
                            {{ statusLabel(event.status) }}
                          </span>
                        </div>

                        <time>{{ formatDate(event.occurred_at) }}</time>
                      </div>

                      <p v-if="event.description">{{ event.description }}</p>

                      <div v-if="event.actor?.name" class="timeline-actor">
                        <UserRound :size="12" />
                        <span>
                          {{ actorName(event.actor) }}
                          ·
                          {{ roleUiLabel(event.actor.role) }}
                        </span>
                      </div>
                    </div>
                  </article>
                </div>

                <div v-else class="state-panel compact-state">
                  <span class="state-icon neutral-tone">
                    <History :size="23" />
                  </span>
                  <div>
                    <h3>{{ t("incidentDetails.noHistoryTitle") }}</h3>
                    <p>{{ t("incidentDetails.noHistory") }}</p>
                  </div>
                </div>

                <footer
                  v-if="timelinePages > 1"
                  class="timeline-pagination"
                >
                  <button
                    type="button"
                    :disabled="timelinePage <= 1"
                    @click="timelinePage -= 1"
                  >
                    <ChevronLeft :size="14" />
                    {{ t("common.previous") }}
                  </button>

                  <span>
                    {{
                      t("incidentDetails.pageOf", {
                        page: timelinePage,
                        pages: timelinePages,
                      })
                    }}
                  </span>

                  <button
                    type="button"
                    :disabled="timelinePage >= timelinePages"
                    @click="timelinePage += 1"
                  >
                    {{ t("common.next") }}
                    <ChevronRight :size="14" />
                  </button>
                </footer>
              </section>

              <section class="card">
                <header class="card-head">
                  <div class="card-title">
                    <span class="card-title-icon report-tone">
                      <FileText :size="17" />
                    </span>
                    <div>
                      <span class="eyebrow">{{ t("incidentDetails.evidence") }}</span>
                      <h2>{{ t("incidentDetails.reports") }}</h2>
                      <p>{{ t("incidentDetails.reportsHelp") }}</p>
                    </div>
                  </div>

                  <span class="count-chip">
                    {{
                      t(
                        (incident.reports?.length || 0) === 1
                          ? "incidentDetails.reportOne"
                          : "incidentDetails.reportCount",
                        { count: incident.reports?.length || 0 },
                      )
                    }}
                  </span>
                </header>

                <div v-if="incident.reports?.length" class="report-list">
                  <RouterLink
                    v-for="report in incident.reports"
                    :key="report.id"
                    class="report-row"
                    :to="`/admin/reports/${report.id}`"
                  >
                    <span class="report-icon">
                      <FileText :size="15" />
                    </span>

                    <div>
                      <strong>
                        {{ report.reference_number || t("common.report") }}
                      </strong>
                      <span>{{ report.title || t("incidentDetails.untitledReport") }}</span>
                    </div>

                    <span
                      class="status-pill"
                      :class="normalizeStatus(report.verification_status)"
                    >
                      {{ statusLabel(report.verification_status) }}
                    </span>

                    <ChevronRight :size="15" />
                  </RouterLink>
                </div>

                <div v-else class="state-panel compact-state">
                  <span class="state-icon neutral-tone">
                    <FileText :size="23" />
                  </span>
                  <div>
                    <h3>{{ t("incidentDetails.noReportsTitle") }}</h3>
                    <p>{{ t("incidentDetails.noReports") }}</p>
                  </div>
                </div>
              </section>
            </div>

            <aside class="command-aside">
              <section class="card sticky-control">
                <header class="card-head">
                  <div class="card-title">
                    <span class="card-title-icon control-tone">
                      <RadioTower :size="17" />
                    </span>
                    <div>
                      <span class="eyebrow">{{ t("incidentDetails.control") }}</span>
                      <h2>{{ t("incidentDetails.handoff") }}</h2>
                      <p>{{ currentRoleLabel }}</p>
                    </div>
                  </div>
                </header>

                <div class="handoff">
                  <div class="handoff-note">
                    <ShieldCheck :size="16" />
                    <p>{{ handoffCopy }}</p>
                  </div>

                  <div class="handoff-actions">
                    <RouterLink
                      v-if="canDispatch"
                      class="primary link"
                      :to="`/admin/dispatch?incident=${incident.id}`"
                    >
                      <Siren :size="15" />
                      {{ t("incidentDetails.openDispatch") }}
                    </RouterLink>

                    <RouterLink
                      v-if="isMunicipal"
                      class="primary link"
                      to="/admin/station-assignments"
                    >
                      <Truck :size="15" />
                      {{ t("incidentDetails.openAssignments") }}
                    </RouterLink>

                    <RouterLink
                      class="ghost link"
                      :to="`/admin/communication?incident=${incident.id}`"
                    >
                      <MessagesSquare :size="15" />
                      {{ t("incidentDetails.openCommunication") }}
                    </RouterLink>
                  </div>
                </div>

                <div class="stations">
                  <div class="subsection-head">
                    <div>
                      <span class="eyebrow">{{ t("incidentDetails.resources") }}</span>
                      <h3>{{ t("incidentDetails.stations") }}</h3>
                    </div>
                    <span class="count-chip">
                      {{ incident.station_assignments?.length || 0 }}
                    </span>
                  </div>

                  <div
                    v-if="incident.station_assignments?.length"
                    class="station-list"
                  >
                    <article
                      v-for="assignment in incident.station_assignments"
                      :key="assignment.id"
                      class="station-row"
                    >
                      <span class="station-icon">
                        <Building2 :size="15" />
                      </span>

                      <div>
                        <strong>
                          {{ assignment.station?.name || t("incidentDetails.stationUnknown") }}
                        </strong>
                        <small>
                          {{ assignmentTypeLabel(assignment.assignment_type) }}
                        </small>
                      </div>

                      <span
                        class="status-pill"
                        :class="normalizeStatus(assignment.status)"
                      >
                        {{ statusLabel(assignment.status) }}
                      </span>
                    </article>
                  </div>

                  <div v-else class="mini-empty">
                    <Building2 :size="17" />
                    <span>{{ t("incidentDetails.noStations") }}</span>
                  </div>
                </div>

                <div class="actions">
                  <div class="subsection-head">
                    <div>
                      <span class="eyebrow">{{ t("incidentDetails.command") }}</span>
                      <h3>{{ t("incidentDetails.status") }}</h3>
                    </div>
                  </div>

                  <div
                    v-if="incident.allowed_transitions?.length"
                    class="transition-grid"
                  >
                    <button
                      v-for="next in incident.allowed_transitions"
                      :key="next"
                      type="button"
                      class="transition-button"
                      :class="{
                        danger: next === 'cancelled',
                        success: next === 'resolved',
                      }"
                      :disabled="busy"
                      @click="askStatus(next)"
                    >
                      <component :is="statusIcon(next)" :size="15" />
                      <span>{{ statusAction(next) }}</span>
                      <ChevronRight :size="14" />
                    </button>
                  </div>

                  <div v-else class="mini-empty">
                    <LockKeyhole :size="17" />
                    <span>{{ t("incidentDetails.noAction") }}</span>
                  </div>
                </div>
              </section>
            </aside>
          </div>
        </template>
      </main>

      <ConfirmationModal
        v-model="confirm.open"
        :variant="confirm.variant"
        :title="confirm.title"
        :description="confirm.description"
        :confirm-text="confirm.confirmText"
        :require-text="confirm.requireText"
        :loading="busy"
        :close-on-confirm="false"
        @confirm="runStatus"
      >
        <label
          v-if="confirm.status === 'cancelled'"
          class="cancel-note"
        >
          <span>{{ t("incidentDetails.cancelReason") }}</span>
          <textarea
            v-model.trim="cancelNote"
            rows="3"
            :placeholder="t('incidentDetails.cancelPlaceholder')"
          ></textarea>
          <small>{{ t("incidentDetails.cancelHelp") }}</small>
        </label>
      </ConfirmationModal>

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
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import {
  ArrowLeft,
  Ban,
  Building2,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  FileText,
  Flame,
  Gauge,
  History,
  LockKeyhole,
  MapPin,
  MapPinned,
  MessagesSquare,
  Navigation,
  RadioTower,
  RefreshCw,
  ShieldCheck,
  Siren,
  TriangleAlert,
  Truck,
  UserRound,
  UsersRound,
} from "lucide-vue-next";
import { RouterLink, useRoute, useRouter } from "vue-router";

import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import IncidentMap from "../components/IncidentMap.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import {
  DISPATCH_ROLES,
  ROLES,
  roleLabel,
} from "../constants/roles";
import {
  fetchAdminIncident,
  updateIncidentStatus,
} from "../services/incidents";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "incidentDetails.pageTitle": "Incident Command",
    "incidentDetails.back": "Incidents",
    "incidentDetails.official": "Official incident",
    "incidentDetails.incidentFallback": "Incident",
    "incidentDetails.untitled": "Untitled incident",
    "incidentDetails.factsAria": "Incident operational summary",
    "incidentDetails.priority": "Priority",
    "incidentDetails.primaryStation": "Primary station",
    "incidentDetails.pendingStation": "Pending station assignment",
    "incidentDetails.responders": "Assigned responders",
    "incidentDetails.verifiedBy": "Verified by",
    "incidentDetails.location": "GIS operations",
    "incidentDetails.map": "Exact operational map",
    "incidentDetails.mapHelp": "Review the verified incident location and use routing tools for operational navigation.",
    "incidentDetails.coordinatesUnavailable": "Coordinates unavailable",
    "incidentDetails.history": "Decision and response history",
    "incidentDetails.timeline": "Incident timeline",
    "incidentDetails.timelineHelp": "Newest operational events appear first.",
    "incidentDetails.eventOne": "{count} event",
    "incidentDetails.events": "{count} events",
    "incidentDetails.noHistoryTitle": "No timeline events",
    "incidentDetails.noHistory": "No incident history has been recorded yet.",
    "incidentDetails.evidence": "Source records",
    "incidentDetails.reports": "Linked reports",
    "incidentDetails.reportsHelp": "Open a source report to review its verification evidence and decision history.",
    "incidentDetails.reportOne": "{count} report",
    "incidentDetails.reportCount": "{count} reports",
    "incidentDetails.noReportsTitle": "No linked reports",
    "incidentDetails.noReports": "No source reports are linked to this incident.",
    "incidentDetails.untitledReport": "Untitled report",
    "incidentDetails.control": "Operational control",
    "incidentDetails.handoff": "Role-based response handoff",
    "incidentDetails.openDispatch": "Open Provincial Dispatch",
    "incidentDetails.openAssignments": "Open Station Assignments",
    "incidentDetails.openCommunication": "Open Communication",
    "incidentDetails.resources": "Response resources",
    "incidentDetails.stations": "Station assignments",
    "incidentDetails.stationUnknown": "Unknown station",
    "incidentDetails.noStations": "Provincial Operations has not assigned a station.",
    "incidentDetails.command": "Incident command",
    "incidentDetails.status": "Response status",
    "incidentDetails.noAction": "No status action is available for your role at this stage.",
    "incidentDetails.unable": "Incident unavailable",
    "incidentDetails.loadFallback": "The incident could not be loaded.",
    "incidentDetails.locationUnavailable": "Location not labeled",
    "incidentDetails.verifierFallback": "BFP",
    "incidentDetails.pageOf": "Page {page} of {pages}",
    "incidentDetails.cancelReason": "Operational reason",
    "incidentDetails.cancelPlaceholder": "Explain why this official incident is being cancelled.",
    "incidentDetails.cancelHelp": "Use a clear operational reason. This becomes part of the official incident record.",
    "incidentDetails.confirmDescription": "This update is recorded in the official incident timeline with your identity and operational role.",
    "incidentDetails.cancelConfirmDescription": "Cancelling an official incident is recorded permanently in the incident timeline. Confirm only when the operational reason is clear.",
    "incidentDetails.reasonRequiredTitle": "Reason required",
    "incidentDetails.reasonRequiredHelp": "Enter a clear operational reason before cancelling.",
    "incidentDetails.updatedTitle": "Incident updated",
    "incidentDetails.updatedHelp": "The incident status was updated successfully.",
    "incidentDetails.updateFailedTitle": "Update failed",
    "incidentDetails.updateFailedHelp": "The incident status could not be updated.",
    "incidentDetails.typePrimary": "Primary",
    "incidentDetails.typeSupporting": "Supporting",
    "incidentDetails.typeBackup": "Backup",
    "incidentDetails.handoffProvincial": "Provincial Operations compares station readiness and assigns one or more stations. AI dispatch results are advisory only; BFP makes the final assignment.",
    "incidentDetails.handoffMunicipal": "Accept the provincial assignment, then select actual trucks, personnel, and the response commander for your station.",
    "incidentDetails.handoffPersonnel": "Follow the official station assignment and perform only the incident actions currently permitted for your operational role.",
    "incidentDetails.roleBfpPersonnel": "BFP Personnel",
    "incidentDetails.roleMunicipal": "Municipal/City BFP Administrator",
    "incidentDetails.roleProvincialOps": "Provincial Operations Administrator",
    "incidentDetails.roleProvincialAdmin": "Provincial BFP Administrator",
    "incidentDetails.roleLegacyMunicipal": "Municipal/City BFP Administrator",
    "incidentDetails.roleSystem": "System Administrator",
    "incidentDetails.roleUnknown": "Unknown role",

    "action.responding": "Mark Responding",
    "action.on_scene": "Mark On Scene",
    "action.contained": "Mark Contained",
    "action.resolved": "Mark Resolved",
    "action.cancelled": "Cancel Incident",
    "action.generic": "Mark {status}",

    "status.verified": "Verified",
    "status.assigned": "Assigned",
    "status.responding": "Responding",
    "status.on_scene": "On scene",
    "status.contained": "Contained",
    "status.resolved": "Resolved",
    "status.cancelled": "Cancelled",
    "status.pending": "Pending",
    "status.accepted": "Accepted",
    "status.declined": "Declined",
    "status.composed": "Response composed",
    "status.under_review": "Under review",
    "status.needs_information": "Needs information",
    "status.rejected": "Rejected",
    "status.duplicate": "Duplicate",
    "status.unknown": "Unknown",

    "priority.critical": "Critical",
    "priority.high": "High",
    "priority.medium": "Medium",
    "priority.low": "Low",
    "priority.unset": "Not set",
  },

  fil: {
    "incidentDetails.pageTitle": "Pamamahala ng Insidente",
    "incidentDetails.back": "Mga Insidente",
    "incidentDetails.official": "Opisyal na insidente",
    "incidentDetails.incidentFallback": "Insidente",
    "incidentDetails.untitled": "Insidenteng walang title",
    "incidentDetails.factsAria": "Buod ng incident operations",
    "incidentDetails.priority": "Prayoridad",
    "incidentDetails.primaryStation": "Pangunahing estasyon",
    "incidentDetails.pendingStation": "Wala pang nakatalagang estasyon",
    "incidentDetails.responders": "Mga nakatalagang responder",
    "incidentDetails.verifiedBy": "Nag-beripika",
    "incidentDetails.location": "Operasyong GIS",
    "incidentDetails.map": "Eksaktong mapa ng operasyon",
    "incidentDetails.mapHelp": "Suriin ang beripikadong lokasyon ng incident at gamitin ang routing tools para sa operational navigation.",
    "incidentDetails.coordinatesUnavailable": "Walang coordinates",
    "incidentDetails.history": "Kasaysayan ng desisyon at pagtugon",
    "incidentDetails.timeline": "Timeline ng insidente",
    "incidentDetails.timelineHelp": "Pinakabagong operational events ang unang ipinapakita.",
    "incidentDetails.eventOne": "{count} event",
    "incidentDetails.events": "{count} events",
    "incidentDetails.noHistoryTitle": "Walang timeline events",
    "incidentDetails.noHistory": "Wala pang naitalang incident history.",
    "incidentDetails.evidence": "Mga pinagmulan",
    "incidentDetails.reports": "Mga kaugnay na ulat",
    "incidentDetails.reportsHelp": "Buksan ang source report para makita ang verification evidence at decision history.",
    "incidentDetails.reportOne": "{count} ulat",
    "incidentDetails.reportCount": "{count} ulat",
    "incidentDetails.noReportsTitle": "Walang kaugnay na ulat",
    "incidentDetails.noReports": "Walang source report na naka-link sa incident na ito.",
    "incidentDetails.untitledReport": "Ulat na walang title",
    "incidentDetails.control": "Kontrol ng operasyon",
    "incidentDetails.handoff": "Pagtugon ayon sa tungkulin",
    "incidentDetails.openDispatch": "Buksan ang Panlalawigang Dispatch",
    "incidentDetails.openAssignments": "Buksan ang Takdang-Estasyon",
    "incidentDetails.openCommunication": "Buksan ang Komunikasyon",
    "incidentDetails.resources": "Mga response resource",
    "incidentDetails.stations": "Mga nakatalagang estasyon",
    "incidentDetails.stationUnknown": "Hindi kilalang estasyon",
    "incidentDetails.noStations": "Wala pang estasyong itinalaga ang Operasyong Panlalawigan.",
    "incidentDetails.command": "Incident command",
    "incidentDetails.status": "Kalagayan ng pagtugon",
    "incidentDetails.noAction": "Walang status action para sa iyong tungkulin sa yugtong ito.",
    "incidentDetails.unable": "Hindi mabuksan ang insidente",
    "incidentDetails.loadFallback": "Hindi ma-load ang incident.",
    "incidentDetails.locationUnavailable": "Walang label ang lokasyon",
    "incidentDetails.verifierFallback": "BFP",
    "incidentDetails.pageOf": "Pahina {page} ng {pages}",
    "incidentDetails.cancelReason": "Operational na dahilan",
    "incidentDetails.cancelPlaceholder": "Ipaliwanag kung bakit kinakailangang kanselahin ang official incident.",
    "incidentDetails.cancelHelp": "Gumamit ng malinaw na operational na dahilan. Magiging bahagi ito ng official incident record.",
    "incidentDetails.confirmDescription": "Ang update na ito ay itatala sa official incident timeline kasama ang iyong identity at operational role.",
    "incidentDetails.cancelConfirmDescription": "Permanenteng itatala sa incident timeline ang pagkansela ng official incident. Mag-confirm lamang kapag malinaw ang operational na dahilan.",
    "incidentDetails.reasonRequiredTitle": "Kailangan ng dahilan",
    "incidentDetails.reasonRequiredHelp": "Maglagay ng malinaw na operational na dahilan bago kanselahin.",
    "incidentDetails.updatedTitle": "Na-update ang insidente",
    "incidentDetails.updatedHelp": "Matagumpay na na-update ang incident status.",
    "incidentDetails.updateFailedTitle": "Hindi na-update",
    "incidentDetails.updateFailedHelp": "Hindi ma-update ang incident status.",
    "incidentDetails.typePrimary": "Pangunahin",
    "incidentDetails.typeSupporting": "Suporta",
    "incidentDetails.typeBackup": "Backup",
    "incidentDetails.handoffProvincial": "Inihahambing ng Provincial Operations ang station readiness at nagtatalaga ng isa o higit pang stations. Advisory lamang ang AI dispatch results; BFP ang gumagawa ng final assignment.",
    "incidentDetails.handoffMunicipal": "Tanggapin ang provincial assignment, pagkatapos ay piliin ang actual trucks, personnel, at response commander ng inyong station.",
    "incidentDetails.handoffPersonnel": "Sundin ang official station assignment at gawin lamang ang incident actions na kasalukuyang pinapayagan para sa iyong operational role.",
    "incidentDetails.roleBfpPersonnel": "BFP Personnel",
    "incidentDetails.roleMunicipal": "Municipal/City BFP Administrator",
    "incidentDetails.roleProvincialOps": "Provincial Operations Administrator",
    "incidentDetails.roleProvincialAdmin": "Provincial BFP Administrator",
    "incidentDetails.roleLegacyMunicipal": "Municipal/City BFP Administrator",
    "incidentDetails.roleSystem": "System Administrator",
    "incidentDetails.roleUnknown": "Hindi kilalang role",

    "action.responding": "Markahan bilang Tumutugon",
    "action.on_scene": "Markahan bilang Nasa Lugar",
    "action.contained": "Markahan bilang Nakontrol",
    "action.resolved": "Markahan bilang Nalutas",
    "action.cancelled": "Kanselahin ang Insidente",
    "action.generic": "Markahan bilang {status}",

    "status.verified": "Beripikado",
    "status.assigned": "Naitalaga",
    "status.responding": "Tumutugon",
    "status.on_scene": "Nasa lugar",
    "status.contained": "Nakontrol",
    "status.resolved": "Nalutas",
    "status.cancelled": "Kinansela",
    "status.pending": "Naghihintay",
    "status.accepted": "Tinanggap",
    "status.declined": "Tinanggihan",
    "status.composed": "Nabuo ang response",
    "status.under_review": "Sinusuri",
    "status.needs_information": "Kailangan ng impormasyon",
    "status.rejected": "Tinanggihan",
    "status.duplicate": "Kaparehong ulat",
    "status.unknown": "Hindi alam",

    "priority.critical": "Kritikal",
    "priority.high": "Mataas",
    "priority.medium": "Katamtaman",
    "priority.low": "Mababa",
    "priority.unset": "Hindi nakatakda",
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

const { userRole } = useAuth();
const { locale, t } = useI18n(messages);

const incident = ref(null);
const loading = ref(true);
const error = ref("");
const busy = ref(false);
const cancelNote = ref("");
const timelinePage = ref(1);
const timelinePerPage = 6;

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
  status: "",
});

const reversedHistory = computed(() =>
  [...(incident.value?.status_history || [])].reverse(),
);

const timelinePages = computed(() =>
  Math.max(1, Math.ceil(reversedHistory.value.length / timelinePerPage)),
);

const paginatedHistory = computed(() => {
  const start = (timelinePage.value - 1) * timelinePerPage;
  return reversedHistory.value.slice(start, start + timelinePerPage);
});

const canDispatch = computed(() =>
  DISPATCH_ROLES.includes(userRole.value),
);

const isMunicipal = computed(
  () =>
    userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
);

const incidentLocation = computed(
  () =>
    incident.value?.location?.address ||
    incident.value?.location?.barangay ||
    incident.value?.address ||
    incident.value?.barangay ||
    t("incidentDetails.locationUnavailable"),
);

const verifierName = computed(() => {
  const verifier = incident.value?.verified_by;

  if (verifier?.name) {
    return [verifier.rank, verifier.name].filter(Boolean).join(" ");
  }

  if (incident.value?.verifier_name_snapshot) {
    return [
      incident.value?.verifier_rank_snapshot,
      incident.value.verifier_name_snapshot,
    ]
      .filter(Boolean)
      .join(" ");
  }

  return t("incidentDetails.verifierFallback");
});

const coordinateLabel = computed(() => {
  const lat =
    incident.value?.location?.latitude ??
    incident.value?.latitude;
  const lng =
    incident.value?.location?.longitude ??
    incident.value?.longitude;

  if (
    lat == null ||
    lng == null ||
    Number.isNaN(Number(lat)) ||
    Number.isNaN(Number(lng))
  ) {
    return t("incidentDetails.coordinatesUnavailable");
  }

  return `${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`;
});

const currentRoleLabel = computed(() =>
  roleUiLabel(userRole.value),
);

const handoffCopy = computed(() => {
  if (canDispatch.value) {
    return t("incidentDetails.handoffProvincial");
  }

  if (isMunicipal.value) {
    return t("incidentDetails.handoffMunicipal");
  }

  return t("incidentDetails.handoffPersonnel");
});

watch(
  () => reversedHistory.value.length,
  () => {
    timelinePage.value = 1;
  },
);

function normalizeStatus(value) {
  return String(value || "")
    .trim()
    .toLowerCase();
}

function humanize(value) {
  return value
    ? String(value)
        .replaceAll("_", " ")
        .replace(/\b\w/g, (character) => character.toUpperCase())
    : "—";
}

function statusLabel(value) {
  const normalized = normalizeStatus(value);
  const known = new Set([
    "verified",
    "assigned",
    "responding",
    "on_scene",
    "contained",
    "resolved",
    "cancelled",
    "pending",
    "accepted",
    "declined",
    "composed",
    "under_review",
    "needs_information",
    "rejected",
    "duplicate",
  ]);

  if (known.has(normalized)) {
    return t(`status.${normalized}`);
  }

  return normalized ? humanize(normalized) : t("status.unknown");
}

function priorityLabel(value) {
  const normalized = normalizeStatus(value);

  if (["critical", "high", "medium", "low"].includes(normalized)) {
    return t(`priority.${normalized}`);
  }

  return t("priority.unset");
}

function roleUiLabel(value) {
  const key = {
    [ROLES.BFP_PERSONNEL]: "incidentDetails.roleBfpPersonnel",
    [ROLES.MUNICIPAL_BFP_ADMINISTRATOR]: "incidentDetails.roleMunicipal",
    [ROLES.PROVINCIAL_OPERATIONS_ADMIN]: "incidentDetails.roleProvincialOps",
    [ROLES.PROVINCIAL_BFP_ADMINISTRATOR]: "incidentDetails.roleProvincialAdmin",
    [ROLES.LEGACY_BFP_ADMINISTRATOR]: "incidentDetails.roleLegacyMunicipal",
    [ROLES.SYSTEM_ADMINISTRATOR]: "incidentDetails.roleSystem",
  }[value];

  if (key) return t(key);

  const fallback = roleLabel(value);
  return fallback === "Unknown Role"
    ? t("incidentDetails.roleUnknown")
    : fallback;
}

function assignmentTypeLabel(value) {
  const normalized = normalizeStatus(value);

  const key = {
    primary: "incidentDetails.typePrimary",
    supporting: "incidentDetails.typeSupporting",
    support: "incidentDetails.typeSupporting",
    backup: "incidentDetails.typeBackup",
  }[normalized];

  return key ? t(key) : humanize(value);
}

function actorName(actor) {
  return [actor?.rank, actor?.name].filter(Boolean).join(" ");
}

function statusIcon(value) {
  const normalized = normalizeStatus(value);

  if (normalized === "verified") return ShieldCheck;
  if (normalized === "assigned") return Building2;
  if (normalized === "responding") return Truck;
  if (normalized === "on_scene") return MapPin;
  if (normalized === "contained") return Flame;
  if (normalized === "resolved") return CheckCircle2;
  if (normalized === "cancelled") return Ban;
  return Clock3;
}

function timelineIcon(event) {
  const status = normalizeStatus(event?.status);

  if (status) {
    return statusIcon(status);
  }

  const searchable = `${event?.title || ""} ${event?.description || ""}`
    .toLowerCase();

  if (searchable.includes("verified")) return ShieldCheck;
  if (searchable.includes("assigned")) return Building2;
  if (searchable.includes("respond")) return Truck;
  if (searchable.includes("scene")) return MapPin;
  if (searchable.includes("contain")) return Flame;
  if (searchable.includes("resolv")) return CheckCircle2;
  if (searchable.includes("cancel")) return Ban;

  return Clock3;
}

function formatDate(value) {
  if (!value) return "—";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "—";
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

function statusAction(value) {
  const normalized = normalizeStatus(value);
  const key = {
    responding: "action.responding",
    on_scene: "action.on_scene",
    contained: "action.contained",
    resolved: "action.resolved",
    cancelled: "action.cancelled",
  }[normalized];

  if (key) return t(key);

  return t("action.generic", {
    status: statusLabel(normalized),
  });
}

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

async function load() {
  loading.value = true;
  error.value = "";

  try {
    const data = await fetchAdminIncident(route.params.id);
    incident.value = data.incident;
    timelinePage.value = 1;
  } catch (loadError) {
    error.value = firstApiError(
      loadError,
      t("incidentDetails.loadFallback"),
    );
  } finally {
    loading.value = false;
  }
}

function askStatus(status) {
  cancelNote.value = "";

  const action = statusAction(status);

  Object.assign(confirm, {
    open: true,
    status,
    variant: status === "cancelled" ? "danger" : "warning",
    title: `${action}?`,
    description:
      status === "cancelled"
        ? t("incidentDetails.cancelConfirmDescription")
        : t("incidentDetails.confirmDescription"),
    confirmText: action,
    requireText: status === "cancelled" ? "CANCEL" : "",
  });
}

async function runStatus({ close }) {
  if (
    confirm.status === "cancelled" &&
    cancelNote.value.length < 5
  ) {
    notify(
      "warning",
      t("incidentDetails.reasonRequiredTitle"),
      t("incidentDetails.reasonRequiredHelp"),
    );
    return;
  }

  busy.value = true;

  try {
    const data = await updateIncidentStatus(
      incident.value.id,
      {
        status: confirm.status,
        note:
          confirm.status === "cancelled"
            ? cancelNote.value
            : undefined,
      },
    );

    incident.value = data.incident;
    timelinePage.value = 1;

    notify(
      "success",
      t("incidentDetails.updatedTitle"),
      data.message || t("incidentDetails.updatedHelp"),
    );

    close();
  } catch (updateError) {
    notify(
      "error",
      t("incidentDetails.updateFailedTitle"),
      firstApiError(
        updateError,
        t("incidentDetails.updateFailedHelp"),
      ),
    );
  } finally {
    busy.value = false;
  }
}

onMounted(load);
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
  width: min(1380px, 100%);
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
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
  border-radius: 0.55rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.action-btn,
.ghost {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.primary {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.primary:hover {
  border-color: #b91c1c;
  background: #b91c1c;
}

.action-btn:disabled,
.ghost:disabled,
.primary:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.hero-card,
.fact-card,
.card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.78rem;
  border-radius: 0.82rem;
}

.hero-icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.hero-copy {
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

.reference-line {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  flex-wrap: wrap;
  margin-top: 0.05rem;
}

.incident-reference {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  letter-spacing: 0.025em;
}

.hero-card h1 {
  margin: 0.12rem 0 0.14rem;
  overflow-wrap: anywhere;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.hero-location {
  display: flex;
  align-items: center;
  gap: 0.22rem;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.status-pill,
.priority-pill,
.count-chip,
.coordinate-chip {
  display: inline-flex;
  min-height: 1.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.18rem;
  padding: 0.16rem 0.35rem;
  border-radius: 999px;
  font-size: 0.61rem;
  font-weight: 820;
  line-height: 1.2;
}

.hero-status {
  align-self: center;
  min-height: 1.75rem;
  padding-inline: 0.48rem;
  font-size: var(--bfp-font-small);
}

.status-pill.verified {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.status-pill.assigned,
.status-pill.pending {
  background: rgba(202, 138, 4, 0.09);
  color: #a16207;
}

.status-pill.responding {
  background: rgba(234, 88, 12, 0.08);
  color: #c2410c;
}

.status-pill.on_scene {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.status-pill.contained {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.status-pill.resolved,
.status-pill.accepted,
.status-pill.composed {
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
}

.status-pill.cancelled,
.status-pill.declined,
.status-pill.rejected {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.status-pill.under_review,
.status-pill.needs_information,
.status-pill.duplicate {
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

.facts-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.48rem;
  margin-top: 0.6rem;
}

.fact-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.52rem;
  border-radius: 0.62rem;
}

.fact-icon {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  border-radius: 0.54rem;
}

.fact-icon.priority {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.fact-icon.station {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.fact-icon.responders {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.fact-icon.verifier {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.fact-card div {
  min-width: 0;
}

.fact-card strong,
.fact-card span {
  display: block;
}

.fact-card strong {
  overflow: hidden;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  line-height: 1.2;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.fact-card div > span {
  margin-top: 0.04rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.command-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.52fr) minmax(310px, 0.58fr);
  gap: 0.6rem;
  align-items: start;
  margin-top: 0.6rem;
}

.main-column {
  display: grid;
  gap: 0.6rem;
  min-width: 0;
}

.command-aside {
  align-self: stretch;
  min-width: 0;
}

.card {
  overflow: hidden;
  border-radius: 0.82rem;
}

.card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  padding: 0.64rem 0.7rem;
  border-bottom: 1px solid var(--border-light);
}

.card-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
}

.card-title-icon {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.54rem;
}

.map-tone {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.timeline-tone {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.report-tone {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.control-tone {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.card-title h2 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-section);
}

.card-title p {
  margin: 0.04rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.34;
}

.coordinate-chip,
.count-chip {
  flex-shrink: 0;
  background: var(--bg-primary);
  color: var(--text-secondary);
  border: 1px solid var(--border-light);
}

.map-card :deep(.incident-map-shell) {
  min-height: 430px;
  border: 0;
  border-radius: 0;
  box-shadow: none;
}

.sticky-control {
  position: sticky;
  top: 83px;
  z-index: 15;
}

.handoff,
.stations,
.actions {
  padding: 0.68rem;
}

.handoff,
.stations {
  border-bottom: 1px solid var(--border-light);
}

.handoff-note {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: start;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: #16a34a;
}

.handoff-note p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.45;
}

.handoff-actions {
  display: grid;
  gap: 0.34rem;
  margin-top: 0.5rem;
}

.link {
  text-decoration: none;
}

.subsection-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.45rem;
  margin-bottom: 0.45rem;
}

.subsection-head h3 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-label);
}

.station-list {
  display: grid;
  gap: 0.34rem;
}

.station-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.4rem;
  align-items: center;
  min-width: 0;
  padding: 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
}

.station-icon {
  display: grid;
  width: 1.85rem;
  height: 1.85rem;
  place-items: center;
  border-radius: 0.48rem;
  background: rgba(37, 99, 235, 0.07);
  color: #2563eb;
}

.station-row div {
  min-width: 0;
}

.station-row strong,
.station-row small {
  display: block;
}

.station-row strong {
  overflow: hidden;
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.station-row small {
  margin-top: 0.04rem;
  color: var(--text-tertiary);
  font-size: 0.59rem;
}

.mini-empty {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.5rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.54rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.transition-grid {
  display: grid;
  gap: 0.34rem;
}

.transition-button {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.35rem;
  align-items: center;
  min-height: 2.2rem;
  padding: 0.38rem 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  text-align: left;
  cursor: pointer;
}

.transition-button:hover {
  border-color: rgba(220, 38, 38, 0.26);
}

.transition-button.success {
  color: #15803d;
}

.transition-button.danger {
  color: #dc2626;
}

.transition-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.timeline {
  padding: 0.65rem 0.7rem;
}

.timeline-event {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.48rem;
}

.timeline-rail {
  position: relative;
  display: flex;
  width: 2rem;
  flex-direction: column;
  align-items: center;
}

.timeline-marker {
  z-index: 1;
  display: grid;
  width: 1.85rem;
  height: 1.85rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.timeline-marker.verified {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.timeline-marker.assigned {
  background: rgba(202, 138, 4, 0.09);
  color: #a16207;
}

.timeline-marker.responding {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.timeline-marker.on_scene {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.timeline-marker.contained {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.timeline-marker.resolved {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.timeline-marker.cancelled {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.timeline-line {
  width: 2px;
  min-height: 1.4rem;
  flex: 1;
  background: var(--border-light);
}

.timeline-card {
  min-width: 0;
  margin-bottom: 0.48rem;
  padding: 0.5rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
}

.timeline-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.5rem;
}

.timeline-top > div {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.28rem;
  flex-wrap: wrap;
}

.timeline-top strong {
  font-size: var(--bfp-font-label);
  line-height: 1.25;
}

.timeline-status {
  min-height: 1.25rem;
  padding: 0.1rem 0.28rem;
  font-size: 0.56rem;
}

.timeline-top time {
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-size: 0.59rem;
}

.timeline-card p {
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.timeline-actor {
  display: flex;
  align-items: center;
  gap: 0.18rem;
  margin-top: 0.24rem;
  color: var(--text-tertiary);
  font-size: 0.59rem;
}

.timeline-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.52rem 0.65rem;
  border-top: 1px solid var(--border-light);
}

.timeline-pagination button {
  display: inline-flex;
  min-height: 1.95rem;
  align-items: center;
  gap: 0.18rem;
  padding: 0.28rem 0.38rem;
  border: 1px solid var(--border-light);
  border-radius: 0.46rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 750;
  cursor: pointer;
}

.timeline-pagination button:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.timeline-pagination > span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.report-list {
  display: flex;
  flex-direction: column;
}

.report-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.58rem 0.7rem;
  border-bottom: 1px solid var(--border-light);
  color: inherit;
  text-decoration: none;
}

.report-row:last-child {
  border-bottom: 0;
}

.report-row:hover {
  background: rgba(148, 163, 184, 0.035);
}

.report-icon {
  display: grid;
  width: 1.9rem;
  height: 1.9rem;
  place-items: center;
  border-radius: 0.5rem;
  background: rgba(234, 88, 12, 0.07);
  color: #ea580c;
}

.report-row > div {
  min-width: 0;
}

.report-row strong,
.report-row span {
  display: block;
}

.report-row > div > strong {
  color: #dc2626;
  font-size: var(--bfp-font-small);
}

.report-row > div > span {
  overflow: hidden;
  margin-top: 0.04rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.state-panel {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.65rem;
  align-items: center;
  min-height: 13rem;
  padding: 1rem;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-secondary);
}

.state-panel.compact-state {
  min-height: 7rem;
  border: 0;
  border-radius: 0;
  box-shadow: none;
}

.state-icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border-radius: 0.7rem;
}

.error-tone {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.neutral-tone {
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.state-panel h2,
.state-panel h3 {
  margin: 0;
}

.state-panel h2 {
  font-size: var(--bfp-font-subtitle);
}

.state-panel h3 {
  font-size: var(--bfp-font-section);
}

.state-panel p {
  max-width: 650px;
  margin: 0.15rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.small-action {
  margin-top: 0.5rem;
}

.cancel-note {
  display: grid;
  gap: 0.32rem;
  font-size: var(--bfp-font-label);
  font-weight: 750;
}

.cancel-note textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  outline: 0;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  resize: vertical;
}

.cancel-note textarea:focus {
  border-color: rgba(220, 38, 38, 0.42);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.055);
}

.cancel-note small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 500;
  line-height: 1.35;
}

.loading-card {
  display: grid;
  gap: 0.6rem;
  padding: 0.65rem;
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

.hero-icon-skeleton {
  width: 2.7rem;
  height: 2.7rem;
  border-radius: 0.7rem;
}

.line {
  height: 0.52rem;
  margin-top: 0.14rem;
}

.eyebrow-skeleton {
  width: 7rem;
}

.reference-skeleton {
  width: 10rem;
  height: 0.66rem;
}

.hero-title-skeleton {
  width: min(24rem, 72%);
  height: 0.9rem;
}

.hero-location-skeleton {
  width: min(19rem, 62%);
}

.status-skeleton {
  width: 5.5rem;
  height: 1.65rem;
}

.fact-icon-skeleton {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.fact-value-skeleton {
  width: 70%;
  height: 0.62rem;
}

.fact-label-skeleton {
  width: 50%;
  height: 0.45rem;
  margin-top: 0.14rem;
}

.section-head-skeleton {
  width: 42%;
  height: 1.2rem;
}

.map-skeleton {
  width: 100%;
  height: 430px;
}

.timeline-skeleton {
  width: 100%;
  height: 250px;
}

.aside-skeleton {
  width: 100%;
  height: 330px;
}

.compact-ui .content {
  padding-top: 0.72rem;
}

.compact-ui .hero-card,
.compact-ui .card-head,
.compact-ui .fact-card,
.compact-ui .handoff,
.compact-ui .stations,
.compact-ui .actions {
  padding-top: 0.48rem;
  padding-bottom: 0.48rem;
}

.compact-ui .facts-grid,
.compact-ui .command-layout,
.compact-ui .main-column {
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

@media (max-width: 1040px) {
  .command-layout {
    grid-template-columns: 1fr;
  }

  .sticky-control {
    position: static;
  }

  .facts-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 700px) {
  .content {
    padding: 0.72rem;
  }

  .hero-card {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .hero-status {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .card-head {
    align-items: flex-start;
  }

  .coordinate-chip,
  .count-chip {
    max-width: 45%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .timeline-top {
    display: grid;
    gap: 0.18rem;
  }

  .timeline-top time {
    justify-self: start;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.56rem;
  }

  .hero-card,
  .card,
  .state-panel {
    border-radius: 0.68rem;
  }

  .hero-card {
    padding: 0.56rem;
  }

  .hero-icon {
    width: 2.3rem;
    height: 2.3rem;
  }

  .hero-card h1 {
    font-size: var(--bfp-font-section);
  }

  .hero-location {
    font-size: var(--bfp-font-small);
  }

  .facts-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.34rem;
    margin-top: 0.42rem;
  }

  .fact-card {
    min-height: 3.3rem;
    gap: 0.3rem;
    padding: 0.4rem;
  }

  .fact-icon {
    width: 1.82rem;
    height: 1.82rem;
  }

  .fact-card strong {
    font-size: var(--bfp-font-small);
    white-space: normal;
  }

  .fact-card div > span {
    font-size: 0.59rem;
  }

  .command-layout,
  .main-column {
    gap: 0.42rem;
    margin-top: 0.42rem;
  }

  .card-head {
    padding: 0.52rem;
  }

  .card-title p {
    display: none;
  }

  .card-title-icon {
    width: 1.9rem;
    height: 1.9rem;
  }

  .map-card :deep(.incident-map-shell) {
    min-height: 350px;
  }

  .timeline {
    padding: 0.5rem;
  }

  .timeline-event {
    gap: 0.34rem;
  }

  .timeline-rail {
    width: 1.8rem;
  }

  .timeline-marker {
    width: 1.65rem;
    height: 1.65rem;
  }

  .timeline-card {
    padding: 0.44rem;
  }

  .timeline-status {
    display: none;
  }

  .report-row {
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 0.34rem;
    padding: 0.5rem;
  }

  .report-row > .status-pill {
    grid-column: 2;
    justify-self: start;
  }

  .report-row > svg {
    grid-column: 3;
    grid-row: 1 / span 2;
  }

  .handoff,
  .stations,
  .actions {
    padding: 0.52rem;
  }

  .station-row {
    padding: 0.42rem;
  }
}

@media (max-width: 360px) {
  .content {
    padding: 0.46rem;
  }

  .hero-card {
    gap: 0.42rem;
  }

  .facts-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .fact-card {
    padding: 0.34rem;
  }

  .fact-icon {
    width: 1.7rem;
    height: 1.7rem;
  }

  .coordinate-chip {
    max-width: 40%;
  }

  .timeline-pagination button {
    padding-inline: 0.3rem;
  }

  .timeline-pagination button {
    font-size: 0;
  }

  .timeline-pagination button svg {
    width: 14px;
    height: 14px;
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
