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
        :title="t('details.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="back action-btn"
            type="button"
            @click="router.back()"
          >
            <ArrowLeft :size="16" />
            <span>{{ t("details.queue") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <template v-if="loading">
          <section class="hero">
            <div class="hero-copy">
              <div class="skeleton line ref-skeleton"></div>
              <div class="skeleton line title-skeleton"></div>
              <div class="skeleton line date-skeleton"></div>
            </div>
            <div class="skeleton status-skeleton"></div>
          </section>

          <div class="layout">
            <div>
              <section class="card">
                <h3>{{ t("details.reporterObservations") }}</h3>
                <dl>
                  <div v-for="label in skeletonInfoLabels" :key="label">
                    <dt>{{ label }}</dt>
                    <dd>
                      <span class="skeleton field-skeleton"></span>
                    </dd>
                  </div>
                </dl>
                <div class="description">
                  <div class="skeleton line description-line"></div>
                  <div class="skeleton line description-line short"></div>
                </div>
              </section>

              <section class="card">
                <h3>{{ t("details.exactLocation") }}</h3>
                <div class="map-skeleton skeleton"></div>
                <p class="address">
                  <MapPin :size="14" />
                  <span class="skeleton address-skeleton"></span>
                </p>
              </section>

              <section class="card">
                <h3>{{ t("details.submittedEvidence") }}</h3>
                <div class="media">
                  <div
                    v-for="n in 3"
                    :key="n"
                    class="evidence-skeleton skeleton"
                  ></div>
                </div>
              </section>

              <section class="card">
                <h3>{{ t("details.timelineTitle") }}</h3>
                <div class="timeline">
                  <div v-for="n in 3" :key="n" class="event skeleton-event">
                    <i></i>
                    <div>
                      <div class="skeleton line event-title-skeleton"></div>
                      <div class="skeleton line event-copy-skeleton"></div>
                    </div>
                  </div>
                </div>
              </section>
            </div>

            <aside>
              <AiAssessmentCard
                :assessment="null"
                :loading="true"
              />

              <section class="card sticky">
                <h3>{{ t("details.verificationActions") }}</h3>
                <div class="verify-options">
                  <label class="field">
                    <span>{{ t("details.officialPriority") }}</span>
                    <div class="skeleton control-skeleton"></div>
                  </label>
                  <label class="field">
                    <span>{{ t("details.officialSeverity") }}</span>
                    <div class="skeleton control-skeleton"></div>
                  </label>
                </div>

                <label class="field">
                  <span>{{ t("details.reviewNote") }}</span>
                  <div class="skeleton textarea-skeleton"></div>
                </label>

                <div class="action-stack">
                  <div
                    v-for="n in 3"
                    :key="n"
                    class="skeleton action-skeleton"
                  ></div>
                </div>
              </section>
            </aside>
          </div>
        </template>

        <template v-else-if="report">
          <section class="hero">
            <div>
              <span class="ref">
                {{ report.reference_number }}
                ·
                {{ sourceLabel(report.source) }}
              </span>
              <h2>{{ report.title }}</h2>
              <p>{{ formatUiDate(report.submitted_at) }}</p>
            </div>
            <StatusBadge :status="report.verification_status" />
          </section>

          <div class="layout">
            <div>
              <section class="card">
                <h3>{{ t("details.reporterObservations") }}</h3>

                <dl class="summary-grid">
                  <div class="summary-item">
                    <dt>
                      <span class="summary-icon tone-blue">
                        <UserRound :size="14" />
                      </span>
                      {{ t("details.reporter") }}
                    </dt>
                    <dd>
                      {{ report.reporter?.name || t("details.anonymousExternal") }}
                    </dd>
                  </div>

                  <div class="summary-item">
                    <dt>
                      <span class="summary-icon tone-green">
                        <Phone :size="14" />
                      </span>
                      {{ t("details.phone") }}
                    </dt>
                    <dd>{{ report.reporter?.phone || t("details.notProvided") }}</dd>
                  </div>

                  <div class="summary-item">
                    <dt>
                      <span class="summary-icon tone-purple">
                        <Mail :size="14" />
                      </span>
                      {{ t("details.email") }}
                    </dt>
                    <dd>{{ report.reporter?.email || t("details.notProvided") }}</dd>
                  </div>

                  <div class="summary-item">
                    <dt>
                      <span class="summary-icon tone-red">
                        <Flame :size="14" />
                      </span>
                      {{ t("details.type") }}
                    </dt>
                    <dd>{{ incidentTypeLabel(report.incident_type) }}</dd>
                  </div>

                  <div class="summary-item">
                    <dt>
                      <span class="summary-icon tone-orange">
                        <Gauge :size="14" />
                      </span>
                      {{ t("details.severity") }}
                    </dt>
                    <dd class="severity-value" :class="`severity-${report.severity_reported || 'unknown'}`">
                      {{ severityLabel(report.severity_reported) }}
                    </dd>
                  </div>

                  <div class="summary-item">
                    <dt>
                      <span class="summary-icon tone-yellow">
                        <UsersRound :size="14" />
                      </span>
                      {{ t("details.peopleAtRisk") }}
                    </dt>
                    <dd :class="{ 'risk-value': report.people_at_risk }">
                      {{
                        report.people_at_risk
                          ? t("details.reportedYes")
                          : t("details.notReported")
                      }}
                    </dd>
                  </div>
                </dl>

                <div class="description">
                  {{ report.description }}
                </div>

                <p
                  v-if="report.people_at_risk_details"
                  class="risk"
                >
                  {{ report.people_at_risk_details }}
                </p>
              </section>

              <section class="card">
                <h3>{{ t("details.exactLocation") }}</h3>
                <IncidentMap
                  :incidents="mapItems"
                  :show-legend="false"
                />
                <p class="address">
                  <MapPin :size="14" />
                  {{
                    report.location?.address ||
                    report.location?.barangay ||
                    t("details.noWrittenAddress")
                  }}
                  ·
                  {{ report.location?.latitude }},
                  {{ report.location?.longitude }}
                </p>
              </section>

              <section
                v-if="report.media?.length"
                class="card"
              >
                <h3>{{ t("details.submittedEvidence") }}</h3>
                <div class="media">
                  <SecureReportMedia
                    v-for="mediaItem in report.media"
                    :key="mediaItem.id"
                    :media="mediaItem"
                  />
                </div>
              </section>

              <section class="card timeline-card">
                <div class="timeline-header">
                  <div>
                    <span class="section-kicker">
                      <History :size="14" />
                      {{ t("details.activityHistory") }}
                    </span>
                    <h3>{{ t("details.timelineTitle") }}</h3>
                    <p class="timeline-help">
                      {{ t("details.timelineHelp") }}
                    </p>
                  </div>

                  <span class="timeline-count">
                    {{ t("details.updateCount", { count: timelineEvents.length }) }}
                  </span>
                </div>

                <div v-if="pagedTimelineEvents.length" class="timeline">
                  <div
                    v-for="(event, index) in pagedTimelineEvents"
                    :key="event.id || `${event.status}-${event.occurred_at}-${index}`"
                    class="timeline-row"
                  >
                    <div class="spine">
                      <div
                        class="timeline-marker"
                        :class="timelineKind(event)"
                      >
                        <component
                          :is="timelineIcon(event)"
                          :size="17"
                          stroke-width="2.2"
                        />
                      </div>

                      <div
                        v-if="index < pagedTimelineEvents.length - 1"
                        class="timeline-line"
                      ></div>
                    </div>

                    <article
                      class="timeline-event-card"
                      :class="{ latest: timelinePage === 1 && index === 0 }"
                    >
                      <div class="event-top">
                        <div class="event-title-wrap">
                          <h4>{{ timelineTitle(event) }}</h4>
                          <span
                            class="timeline-badge"
                            :class="timelineKind(event)"
                          >
                            {{ timelineLabel(event) }}
                          </span>
                          <span
                            v-if="timelinePage === 1 && index === 0"
                            class="latest-pill"
                          >
                            Latest
                          </span>
                        </div>

                        <time>{{ formatUiDate(event.occurred_at) }}</time>
                      </div>

                      <p v-if="event.description">
                        {{ event.description }}
                      </p>

                      <div v-if="event.actor" class="timeline-actor">
                        <UserRoundCheck :size="13" />
                        <span>{{ event.actor.name }}</span>
                        <small>
                          {{ event.actor.role_label || event.actor.position || t("details.bfp") }}
                        </small>
                      </div>
                    </article>
                  </div>
                </div>

                <div v-else class="timeline-empty">
                  <ClipboardList :size="28" stroke-width="1.8" />
                  <strong>{{ t("details.noHistory") }}</strong>
                  <p>{{ t("details.noHistoryHelp") }}</p>
                </div>

                <div
                  v-if="timelineTotalPages > 1"
                  class="timeline-pagination"
                >
                  <span>
                    {{ t("details.timelineRange", { start: timelineStart, end: timelineEnd, total: timelineEvents.length }) }}
                  </span>

                  <div>
                    <button
                      type="button"
                      :disabled="timelinePage <= 1"
                      @click="timelinePage -= 1"
                    >
                      <ChevronLeft :size="15" />
                      Previous
                    </button>
                    <button
                      type="button"
                      :disabled="timelinePage >= timelineTotalPages"
                      @click="timelinePage += 1"
                    >
                      Next
                      <ChevronRight :size="15" />
                    </button>
                  </div>
                </div>
              </section>
            </div>

            <aside>
              <AiAssessmentCard
                :assessment="aiAssessment"
                :loading="aiLoading"
                :reanalyzing="reanalyzing"
                @view="openFullAssessment"
                @reanalyze="askReanalyze"
              />

              <section
                v-if="isReviewable"
                class="card ownership-card sticky-ownership-card"
              >
                <div class="ownership-sticky-block">
                  <div class="ownership-heading">
                    <span class="ownership-heading-icon">
                      <UserRoundCheck :size="17" />
                    </span>
                    <div>
                      <span class="section-kicker">{{ t("details.protectedReview") }}</span>
                      <h3>{{ t("details.verificationOwnership") }}</h3>
                    </div>
                  </div>

                  <div v-if="report.review_claim?.active" class="claim-owner">
                    <UserRoundCheck :size="18" />
                    <div>
                      <strong>{{ report.reviewer?.name || t("details.assignedReviewer") }}</strong>
                      <span>{{ report.reviewer?.role_label || t("details.operationsAdministrator") }}</span>
                      <small>{{ t("details.claimExpires", { time: formatUiDate(report.review_claim.expires_at) }) }}</small>
                    </div>
                  </div>

                  <button v-if="report.capabilities?.can_claim" class="verify wide" type="button" @click="claimReview">
                    <Hand :size="16" /> {{ t("details.claimForReview") }}
                  </button>

                  <button v-if="report.capabilities?.can_take_over" class="secondary wide" type="button" @click="askTakeOver">
                    <RefreshCcw :size="16" /> {{ t("details.takeOverReview") }}
                  </button>

                  <button v-if="report.capabilities?.can_release && report.review_claim?.owned_by_viewer" class="secondary wide" type="button" @click="askRelease">
                    {{ t("details.releaseToQueue") }}
                  </button>

                  <p v-if="!report.capabilities?.can_decide" class="muted ownership-note">
                    {{ t("details.ownerOnlyDecision") }}
                  </p>
                </div>
              </section>

              <section
                v-if="isReviewable && report.capabilities?.can_decide"
                class="card verification-card"
              >
                <h3 class="decision-heading">{{ t("details.bfpDecision") }}</h3>

                <div class="human-decision-note">
                  <ShieldCheck :size="16" />
                  <p>
                    {{ t("details.humanDecisionNote") }}
                  </p>
                </div>

                <div class="verify-options">
                  <label class="field">
                    <span>{{ t("details.officialPriority") }}</span>
                    <select v-model="incidentPriority">
                      <option value="low">{{ t("severity.low") }}</option>
                      <option value="medium">{{ t("severity.medium") }}</option>
                      <option value="high">{{ t("severity.high") }}</option>
                      <option value="critical">{{ t("severity.critical") }}</option>
                    </select>
                  </label>

                  <label class="field">
                    <span>{{ t("details.officialSeverity") }}</span>
                    <select v-model="incidentSeverity">
                      <option value="low">{{ t("severity.low") }}</option>
                      <option value="medium">{{ t("severity.medium") }}</option>
                      <option value="high">{{ t("severity.high") }}</option>
                      <option value="critical">{{ t("severity.critical") }}</option>
                    </select>
                  </label>
                </div>

                <label class="field">
                  <span>{{ t("details.reviewNote") }}</span>
                  <textarea
                    v-model.trim="reviewNote"
                    rows="4"
                    :placeholder="t('details.reviewNotePlaceholder')"
                  ></textarea>
                </label>

                <div class="action-stack">
                  <button
                    class="secondary"
                    type="button"
                    @click="askInfo"
                  >
                    <MessageSquareMore :size="16" />
                    {{ t("details.requestInformation") }}
                  </button>

                  <button
                    class="danger"
                    type="button"
                    @click="askReject"
                  >
                    <Ban :size="16" />
                    {{ t("details.rejectReport") }}
                  </button>

                  <button
                    class="verify"
                    type="button"
                    @click="askVerify"
                  >
                    <ShieldCheck :size="16" />
                    {{ t("details.verifyCreate") }}
                  </button>
                </div>

                <div v-if="duplicates.length" class="duplicates">
                  <strong>{{ t("details.possibleMatches") }}</strong>
                  <button
                    v-for="duplicate in duplicates"
                    :key="duplicate.id"
                    type="button"
                    @click="askMerge(duplicate)"
                  >
                    <span>{{ duplicate.incident_number }}</span>
                    <small>
                      {{ duplicate.distance_km }} km
                      ·
                      {{ statusLabel(duplicate.status) }}
                    </small>
                  </button>
                </div>
              </section>

              <section v-if="!isReviewable" class="card verification-complete-card">
                <h3>{{ t("details.verificationComplete") }}</h3>
                <p class="muted">
                  {{ t("details.reportIsStatus", {
                    status: statusLabel(report.verification_status),
                  }) }}
                </p>
                <div v-if="report.decision?.actor" class="decision-actor">
                  <UserRoundCheck :size="18" />
                  <div>
                    <strong>{{ report.decision.actor.name }}</strong>
                    <span>{{ report.decision.actor.role_label }}</span>
                    <small>{{ formatUiDate(report.decision.at) }}</small>
                  </div>
                </div>
                <RouterLink
                  v-if="report.incident_id"
                  :to="`/admin/incidents/${report.incident_id}`"
                  class="incident-link"
                >
                  {{ t("details.openOfficialIncident") }}
                  <ChevronRight :size="15" />
                </RouterLink>
              </section>
            </aside>
          </div>
        </template>
      </main>

      <AiAssessmentDetailModal
        :open="aiDetailOpen"
        :assessment-id="aiAssessment?.id"
        :initial-assessment="aiDetailAssessment"
        @update:open="aiDetailOpen = $event"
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
        :primary-action="notice.primaryAction"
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
import {
  RouterLink,
  useRoute,
  useRouter,
} from "vue-router";
import {
  ArrowLeft,
  Ban,
  BrainCircuit,
  ChevronLeft,
  ChevronRight,
  ClipboardList,
  FileText,
  Flame,
  Gauge,
  Hand,
  History,
  Link2,
  Mail,
  MapPin,
  MessageSquareMore,
  MessageSquareWarning,
  Phone,
  RefreshCcw,
  Search,
  Send,
  ShieldCheck,
  TriangleAlert,
  UserRound,
  UserRoundCheck,
  UsersRound,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import AiAssessmentCard from "../components/AiAssessmentCard.vue";
import AiAssessmentDetailModal from "../components/AiAssessmentDetailModal.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import IncidentMap from "../components/IncidentMap.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import SecureReportMedia from "../components/SecureReportMedia.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import "../styles/bfpTypography.css";
import {
  fetchReportAiAssessment,
  reanalyzeReport,
} from "../services/aiAssessments";
import {
  attachReportToIncident,
  fetchAdminReport,
  rejectReport,
  requestReportInformation,
  startReportReview,
  releaseReportReview,
  takeOverReportReview,
  verifyReport,
} from "../services/reports";
import {
  firstApiError,
} from "../utils/incidentUi";


const messages = {
  en: {
    "details.pageTitle": "Report Verification", "details.queue": "Queue",
    "details.reporterObservations": "Reporter and observations", "details.exactLocation": "Exact report location",
    "details.submittedEvidence": "Submitted evidence", "details.timelineTitle": "Verification timeline",
    "details.verificationActions": "BFP verification actions", "details.officialPriority": "Official incident priority",
    "details.officialSeverity": "Official incident severity", "details.reviewNote": "Information request / rejection note",
    "details.reporter": "Reporter", "details.phone": "Phone", "details.email": "Email", "details.type": "Type",
    "details.severity": "Severity", "details.peopleAtRisk": "People at risk", "details.anonymousExternal": "Anonymous / external",
    "details.notProvided": "Not provided", "details.reportedYes": "Reported yes", "details.notReported": "Not reported",
    "details.noWrittenAddress": "No written address", "details.activityHistory": "Activity history",
    "details.timelineHelp": "Report and BFP review activity. Newest updates are shown first.", "details.updateCount": "{count} updates",
    "details.bfp": "BFP", "details.noHistory": "No verification history yet",
    "details.noHistoryHelp": "Report workflow updates will appear here as they are recorded.", "details.protectedReview": "Protected review",
    "details.verificationOwnership": "Provincial verification ownership", "details.assignedReviewer": "Assigned reviewer",
    "details.operationsAdministrator": "Provincial Operations Administrator", "details.claimExpires": "Claim expires {time}",
    "details.claimForReview": "Claim for Review", "details.takeOverReview": "Take Over Review", "details.releaseToQueue": "Release to Queue",
    "details.ownerOnlyDecision": "You can inspect the evidence and decision history, but only the current review owner can accept or decline this report.",
    "details.bfpDecision": "BFP verification decision",
    "details.humanDecisionNote": "Official priority and severity below are BFP decisions. They are never changed automatically by the AI suggestion.",
    "details.reviewNotePlaceholder": "Enter a clear reason or request...", "details.requestInformation": "Request Information",
    "details.rejectReport": "Reject Report", "details.verifyCreate": "Verify & Create Incident",
    "details.possibleMatches": "Possible matching incidents", "details.verificationComplete": "Verification complete",
    "details.openOfficialIncident": "Open official incident", "details.reportIsStatus": "This report is {status}.",
    "details.latest": "Latest", "details.dateUnavailable": "Time unavailable", "details.timelineRange":"Showing {start}–{end} of {total}",
    "timeline.draft":"Draft","timeline.submitted":"Submitted","timeline.ai":"AI assessed","timeline.review":"Under review",
    "timeline.information":"Information needed","timeline.verified":"Verified","timeline.duplicate":"Matched","timeline.rejected":"Rejected","timeline.update":"Update",
    "timeline.title.draft":"Draft saved","timeline.title.submitted":"Report submitted","timeline.title.ai":"AI assessment completed","timeline.title.review":"Review activity","timeline.title.information":"Additional information requested","timeline.title.verified":"Verified by BFP","timeline.title.duplicate":"Linked to existing incident","timeline.title.rejected":"Report rejected","timeline.title.update":"Report updated",
    "source.guest":"Guest","source.citizen":"Citizen","source.911":"911 call","source.station_call":"Station call","source.radio":"Radio",
    "source.walk_in":"Walk-in","source.barangay_official":"Barangay official","source.agency":"Agency","source.bfp_manual":"BFP manual","source.unknown":"Unknown source",
    "incident.fire":"Fire","incident.smoke":"Smoke","incident.chemical":"Chemical incident","incident.other":"Other emergency","incident.unknown":"Incident report",
    "severity.low":"Low","severity.medium":"Medium","severity.high":"High","severity.critical":"Critical","severity.unknown":"Unspecified",
    "action.loadErrorTitle":"Unable to load report","action.loadErrorHelp":"Report details could not be loaded.",
    "action.claimedTitle":"Review claimed","action.claimedHelp":"This report is now locked to you for a protected review window.",
    "action.claimErrorTitle":"Unable to claim report","action.claimErrorHelp":"Another operations administrator may have claimed it.",
    "action.releaseTitle":"Release this review?","action.releaseHelp":"The report will return to the provincial queue so another operations administrator can claim it.",
    "action.releaseButton":"Release Review","action.releaseSuccess":"Review released","action.releaseSuccessHelp":"The report was returned to the provincial verification queue.","action.takeoverReasonTitle":"Reason required",
    "action.takeoverReasonHelp":"Enter the takeover reason in the note field first.","action.takeoverTitle":"Take over this review?",
    "action.takeoverHelp":"Use this only for an emergency, inactive claim, shift change, or correction. The previous owner and reason are recorded.",
    "action.takeoverButton":"Take Over","action.takeoverSuccess":"Review transferred","action.takeoverSuccessHelp":"Review ownership was transferred successfully.","action.aiUnavailableTitle":"AI assessment unavailable",
    "action.aiUnavailableHelp":"The report remains available for normal BFP verification.","action.reanalyzeTitle":"Re-analyze submitted images?",
    "action.reanalyzeHelp":"BFP-Alert will create a new AI assessment using the currently submitted compatible images. The result remains advisory and will not change the report verification status or official BFP priority.",
    "action.reanalyzeButton":"Re-analyze","action.noImage":"No image available","action.aiQueued":"AI assessment queued",
    "action.aiQueuedHelp":"The latest submitted images will be analyzed.","action.messageRequired":"Message required",
    "action.messageRequiredHelp":"Enter the information you need from the reporter.","action.infoTitle":"Request more information?",
    "action.infoHelp":"The reporter will see this request in BFP-Alert when their account supports it.","action.sendRequest":"Send Request","action.requestSent":"Request sent","action.requestSentHelp":"The information request was recorded and sent through BFP-Alert.",
    "action.reasonRequired":"Reason required","action.rejectReasonHelp":"Enter a clear reason before rejecting this report.","action.rejectTitle":"Reject this report?",
    "action.rejectHelp":"This records the reason in the audit trail and informs the reporter. Type REJECT to continue.","action.rejectButton":"Reject Report","action.rejected":"Report rejected","action.rejectedHelp":"The rejection decision and reason were recorded in the report history.",
    "action.verifyTitle":"Verify and create an official incident?","action.verifyHelp":"Only BFP verification creates an official incident. The AI suggestion is advisory and does not perform this action. Type VERIFY to continue.",
    "action.verifyButton":"Verify Report","action.incidentCreated":"Incident created","action.incidentCreatedHelp":"{number} was created from this verified report.","action.openIncident":"Open Incident",
    "action.mergeTitle":"Link to {number}?","action.mergeHelp":"This marks the report as a duplicate/matching report and links it to the existing incident {distance} km away. Type MERGE to continue.",
    "action.mergeButton":"Merge Report","action.reportLinked":"Report linked","action.reportLinkedHelp":"The report was linked to the selected existing incident.","action.failedTitle":"Action failed","action.failedHelp":"The requested action could not be completed."
  },
  fil: {
    "details.pageTitle": "Pag-verify ng Report", "details.queue": "Queue",
    "details.reporterObservations": "Reporter at mga obserbasyon", "details.exactLocation": "Eksaktong lokasyon ng report",
    "details.submittedEvidence": "Isinumiteng ebidensya", "details.timelineTitle": "Timeline ng verification",
    "details.verificationActions": "Mga action sa BFP verification", "details.officialPriority": "Opisyal na priority ng insidente",
    "details.officialSeverity": "Opisyal na severity ng insidente", "details.reviewNote": "Request ng impormasyon / rejection note",
    "details.reporter": "Reporter", "details.phone": "Telepono", "details.email": "Email", "details.type": "Uri",
    "details.severity": "Severity", "details.peopleAtRisk": "Mga taong nasa panganib", "details.anonymousExternal": "Anonymous / external",
    "details.notProvided": "Hindi ibinigay", "details.reportedYes": "Iniulat na oo", "details.notReported": "Hindi iniulat",
    "details.noWrittenAddress": "Walang nakasulat na address", "details.activityHistory": "History ng activity",
    "details.timelineHelp": "Mga activity sa report at BFP review. Pinakabagong updates ang unang ipinapakita.", "details.updateCount": "{count} updates",
    "details.bfp": "BFP", "details.noHistory": "Wala pang verification history",
    "details.noHistoryHelp": "Lalabas dito ang mga update sa report workflow kapag naitala.", "details.protectedReview": "Protektadong review",
    "details.verificationOwnership": "Provincial verification ownership", "details.assignedReviewer": "Naka-assign na reviewer",
    "details.operationsAdministrator": "Provincial Operations Administrator", "details.claimExpires": "Mag-e-expire ang claim sa {time}",
    "details.claimForReview": "I-claim para sa Review", "details.takeOverReview": "I-take Over ang Review", "details.releaseToQueue": "Ibalik sa Queue",
    "details.ownerOnlyDecision": "Maaari mong tingnan ang ebidensya at decision history, pero ang kasalukuyang review owner lamang ang maaaring tumanggap o tumanggi sa report na ito.",
    "details.bfpDecision": "Desisyon sa BFP verification",
    "details.humanDecisionNote": "Ang official priority at severity sa ibaba ay desisyon ng BFP. Hindi ito awtomatikong binabago ng AI suggestion.",
    "details.reviewNotePlaceholder": "Maglagay ng malinaw na dahilan o request...", "details.requestInformation": "Humingi ng Impormasyon",
    "details.rejectReport": "Tanggihan ang Report", "details.verifyCreate": "I-verify at Gumawa ng Incident",
    "details.possibleMatches": "Posibleng katugmang incidents", "details.verificationComplete": "Tapos na ang verification",
    "details.openOfficialIncident": "Buksan ang opisyal na incident", "details.reportIsStatus": "Ang report na ito ay {status}.",
    "details.latest": "Pinakabago", "details.dateUnavailable": "Walang oras na available", "details.timelineRange":"Ipinapakita ang {start}–{end} sa {total}",
    "timeline.draft":"Burador","timeline.submitted":"Naisumite","timeline.ai":"Nasuri ng AI","timeline.review":"Sinusuri",
    "timeline.information":"Kailangan ng impormasyon","timeline.verified":"Beripikado","timeline.duplicate":"Naitugma","timeline.rejected":"Tinanggihan","timeline.update":"Update",
    "timeline.title.draft":"Na-save ang burador","timeline.title.submitted":"Naisumite ang report","timeline.title.ai":"Natapos ang AI assessment","timeline.title.review":"Activity sa review","timeline.title.information":"Humiling ng karagdagang impormasyon","timeline.title.verified":"Na-verify ng BFP","timeline.title.duplicate":"Na-link sa existing incident","timeline.title.rejected":"Tinanggihan ang report","timeline.title.update":"Na-update ang report",
    "source.guest":"Guest","source.citizen":"Citizen","source.911":"911 call","source.station_call":"Station call","source.radio":"Radio",
    "source.walk_in":"Walk-in","source.barangay_official":"Barangay official","source.agency":"Agency","source.bfp_manual":"BFP manual","source.unknown":"Hindi kilalang source",
    "incident.fire":"Sunog","incident.smoke":"Usok","incident.chemical":"Chemical incident","incident.other":"Ibang emergency","incident.unknown":"Incident report",
    "severity.low":"Mababa","severity.medium":"Katamtaman","severity.high":"Mataas","severity.critical":"Kritikal","severity.unknown":"Hindi tinukoy",
    "action.loadErrorTitle":"Hindi ma-load ang report","action.loadErrorHelp":"Hindi ma-load ang detalye ng report.",
    "action.claimedTitle":"Na-claim ang review","action.claimedHelp":"Naka-lock na sa iyo ang report na ito para sa protektadong review window.",
    "action.claimErrorTitle":"Hindi ma-claim ang report","action.claimErrorHelp":"Maaaring na-claim na ito ng ibang operations administrator.",
    "action.releaseTitle":"I-release ang review na ito?","action.releaseHelp":"Babalik ang report sa provincial queue para ma-claim ng ibang operations administrator.",
    "action.releaseButton":"I-release ang Review","action.releaseSuccess":"Na-release ang review","action.releaseSuccessHelp":"Naibalik ang report sa provincial verification queue.","action.takeoverReasonTitle":"Kailangan ang dahilan",
    "action.takeoverReasonHelp":"Ilagay muna ang takeover reason sa note field.","action.takeoverTitle":"I-take over ang review na ito?",
    "action.takeoverHelp":"Gamitin lamang ito para sa emergency, inactive claim, shift change, o correction. Itatala ang dating owner at dahilan.",
    "action.takeoverButton":"Take Over","action.takeoverSuccess":"Nailipat ang review","action.takeoverSuccessHelp":"Matagumpay na nailipat ang review ownership.","action.aiUnavailableTitle":"Hindi available ang AI assessment",
    "action.aiUnavailableHelp":"Available pa rin ang report para sa normal na BFP verification.","action.reanalyzeTitle":"I-re-analyze ang isinumiteng images?",
    "action.reanalyzeHelp":"Gagawa ang BFP-Alert ng bagong AI assessment gamit ang kasalukuyang compatible images. Advisory lamang ang resulta at hindi nito babaguhin ang report status o official BFP priority.",
    "action.reanalyzeButton":"I-re-analyze","action.noImage":"Walang image na available","action.aiQueued":"Naka-queue ang AI assessment",
    "action.aiQueuedHelp":"Susuriin ang pinakabagong isinumiteng images.","action.messageRequired":"Kailangan ang mensahe",
    "action.messageRequiredHelp":"Ilagay ang impormasyong kailangan mo mula sa reporter.","action.infoTitle":"Humingi ng karagdagang impormasyon?",
    "action.infoHelp":"Makikita ng reporter ang request na ito sa BFP-Alert kapag suportado ng kanilang account.","action.sendRequest":"Ipadala ang Request","action.requestSent":"Naipadala ang request","action.requestSentHelp":"Naitala at naipadala sa BFP-Alert ang request para sa karagdagang impormasyon.",
    "action.reasonRequired":"Kailangan ang dahilan","action.rejectReasonHelp":"Maglagay ng malinaw na dahilan bago tanggihan ang report.","action.rejectTitle":"Tanggihan ang report na ito?",
    "action.rejectHelp":"Itatala ang dahilan sa audit trail at ipapaalam sa reporter. I-type ang REJECT para magpatuloy.","action.rejectButton":"Tanggihan ang Report","action.rejected":"Tinanggihan ang report","action.rejectedHelp":"Naitala sa report history ang rejection decision at dahilan.",
    "action.verifyTitle":"I-verify at gumawa ng opisyal na incident?","action.verifyHelp":"BFP verification lamang ang gumagawa ng official incident. Advisory lamang ang AI suggestion. I-type ang VERIFY para magpatuloy.",
    "action.verifyButton":"I-verify ang Report","action.incidentCreated":"Nagawa ang incident","action.incidentCreatedHelp":"Nagawa ang {number} mula sa verified report na ito.","action.openIncident":"Buksan ang Incident",
    "action.mergeTitle":"I-link sa {number}?","action.mergeHelp":"Mamarkahan ang report bilang duplicate/matching report at ili-link sa existing incident na {distance} km ang layo. I-type ang MERGE para magpatuloy.",
    "action.mergeButton":"I-merge ang Report","action.reportLinked":"Na-link ang report","action.reportLinkedHelp":"Na-link ang report sa napiling existing incident.","action.failedTitle":"Hindi nagawa ang action","action.failedHelp":"Hindi makumpleto ang hinihinging action."
  }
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

const report = ref(null);
const duplicates = ref([]);
const loading = ref(true);
const busy = ref(false);

const aiAssessment = ref(null);
const aiLoading = ref(false);
const reanalyzing = ref(false);
const aiDetailOpen = ref(false);
let aiPollTimer = null;

const reviewNote = ref("");
const incidentPriority = ref("medium");
const incidentSeverity = ref("medium");

const TIMELINE_PER_PAGE = 5;
const timelinePage = ref(1);

const confirm = reactive({
  open: false,
  variant: "warning",
  title: "",
  description: "",
  confirmText: "",
  requireText: "",
  action: null,
});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  primaryAction: null,
});

const skeletonInfoLabels = computed(() => [
  t("details.reporter"),
  t("details.phone"),
  t("details.email"),
  t("details.type"),
  t("details.severity"),
  t("details.peopleAtRisk"),
]);

const isReviewable = computed(() =>
  ["pending", "under_review", "needs_information"].includes(
    report.value?.verification_status,
  ),
);

const timelineEvents = computed(() =>
  [...(report.value?.status_history || [])].sort(
    (left, right) =>
      timelineTimestamp(right) - timelineTimestamp(left),
  ),
);

const timelineTotalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(timelineEvents.value.length / TIMELINE_PER_PAGE),
  ),
);

const pagedTimelineEvents = computed(() => {
  const start = (timelinePage.value - 1) * TIMELINE_PER_PAGE;
  return timelineEvents.value.slice(start, start + TIMELINE_PER_PAGE);
});

const timelineStart = computed(() =>
  timelineEvents.value.length
    ? (timelinePage.value - 1) * TIMELINE_PER_PAGE + 1
    : 0,
);

const timelineEnd = computed(() =>
  Math.min(
    timelinePage.value * TIMELINE_PER_PAGE,
    timelineEvents.value.length,
  ),
);

const mapItems = computed(() =>
  report.value
    ? [
        {
          id: report.value.id,
          incident_number: report.value.reference_number,
          title: report.value.title,
          status: "active",
          location: report.value.location,
        },
      ]
    : [],
);

const aiDetailAssessment = computed(() => {
  if (!aiAssessment.value) return null;

  return {
    ...aiAssessment.value,
    report_id: aiAssessment.value.report_id || report.value?.id || null,
    report: aiAssessment.value.report || (report.value
      ? {
          id: report.value.id,
          reference_number: report.value.reference_number,
          title: report.value.title,
          location: report.value.location,
        }
      : null),
  };
});

function timelineTimestamp(event) {
  const value =
    event?.occurred_at ||
    event?.created_at ||
    event?.updated_at;

  const time = value ? new Date(value).getTime() : 0;
  return Number.isFinite(time) ? time : 0;
}

function timelineKind(event) {
  const text = `${event?.title || ""} ${event?.description || ""}`.toLowerCase();
  const status = String(event?.status || "").toLowerCase().trim();

  if (
    text.includes("ai visual assessment completed") ||
    text.includes("ai assessment completed") ||
    text.includes("ai analysis")
  ) {
    return "ai";
  }

  if (status === "draft" || text.includes("draft")) return "draft";
  if (
    status === "needs_information" ||
    text.includes("information request") ||
    text.includes("additional information")
  ) {
    return "information";
  }
  if (
    status === "under_review" ||
    text.includes("review") ||
    text.includes("claim")
  ) {
    return "review";
  }
  if (status === "verified" || text.includes("verif")) return "verified";
  if (
    status === "duplicate" ||
    text.includes("duplicate") ||
    text.includes("matched") ||
    text.includes("existing incident")
  ) {
    return "duplicate";
  }
  if (status === "rejected" || text.includes("reject")) return "rejected";

  return "submitted";
}

function timelineLabel(event) {
  const key = `timeline.${timelineKind(event)}`;
  const translated = t(key);
  return translated === key ? t("timeline.update") : translated;
}

function timelineTitle(event) {
  const key = `timeline.title.${timelineKind(event)}`;
  const translated = t(key);
  return translated === key ? (event?.title || timelineLabel(event)) : translated;
}

function timelineIcon(event) {
  return {
    draft: FileText,
    submitted: Send,
    ai: BrainCircuit,
    review: Search,
    information: MessageSquareWarning,
    verified: ShieldCheck,
    duplicate: Link2,
    rejected: TriangleAlert,
  }[timelineKind(event)] || FileText;
}

function notify(variant, title, message, primaryAction = null) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
    primaryAction,
  });
}

function sourceLabel(value) {
  const key = `source.${value || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("source.unknown") : translated;
}

function incidentTypeLabel(value) {
  const key = `incident.${value || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("incident.unknown") : translated;
}

function severityLabel(value) {
  const key = `severity.${value || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("severity.unknown") : translated;
}

function statusLabel(value) {
  const key = `status.${value || "pending"}`;
  const translated = t(key);
  if (translated !== key) return translated;
  return String(value || "").replaceAll("_", " ").replace(/\b\w/g, (c) => c.toUpperCase());
}

function formatUiDate(value) {
  if (!value) return t("details.dateUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("details.dateUnavailable");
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

async function load() {
  loading.value = true;

  try {
    let data = await fetchAdminReport(route.params.id);
    report.value = data.report;
    duplicates.value = data.duplicate_suggestions || [];
    aiAssessment.value = report.value?.ai_assessment || null;

    incidentPriority.value =
      report.value.severity_reported || "medium";
    incidentSeverity.value =
      report.value.severity_reported || "medium";
    timelinePage.value = 1;

    await loadAiAssessment(true);
  } catch (error) {
    notify(
      "error",
      t("action.loadErrorTitle"),
      firstApiError(
        error,
        t("action.loadErrorHelp"),
      ),
    );
  } finally {
    loading.value = false;
  }
}

async function claimReview() {
  busy.value = true;
  try {
    const data = await startReportReview(report.value.id);
    report.value = data.report;
    notify("success", t("action.claimedTitle"), t("action.claimedHelp"));
  } catch (error) {
    notify("error", t("action.claimErrorTitle"), firstApiError(error, t("action.claimErrorHelp")));
    await load();
  } finally { busy.value = false; }
}

function askRelease() {
  ask({variant:"warning",title:t("action.releaseTitle"),description:t("action.releaseHelp"),confirmText:t("action.releaseButton"),action:async()=>{
    const data=await releaseReportReview(report.value.id); report.value=data.report; notify("success", t("action.releaseSuccess"), t("action.releaseSuccessHelp"));
  }});
}

function askTakeOver() {
  if (reviewNote.value.length < 5) return notify("warning",t("action.takeoverReasonTitle"),t("action.takeoverReasonHelp"));
  ask({variant:"warning",title:t("action.takeoverTitle"),description:t("action.takeoverHelp"),confirmText:t("action.takeoverButton"),requireText:"TAKE OVER",action:async()=>{
    const data=await takeOverReportReview(report.value.id,reviewNote.value); report.value=data.report; notify("success", t("action.takeoverSuccess"), t("action.takeoverSuccessHelp"));
  }});
}

async function loadAiAssessment(silent = false) {
  if (!report.value?.id) return;

  if (!silent) {
    aiLoading.value = true;
  }

  try {
    const previousStatus = aiAssessment.value?.status;
    const data = await fetchReportAiAssessment(report.value.id);
    aiAssessment.value = data.assessment || null;
    updateAiPolling();

    if (
      previousStatus &&
      previousStatus !== "completed" &&
      aiAssessment.value?.status === "completed"
    ) {
      // Refresh only the report data that changed after successful AI
      // completion, including the real status-history timeline event.
      const refreshed = await fetchAdminReport(report.value.id);
      report.value = refreshed.report;
      duplicates.value = refreshed.duplicate_suggestions || duplicates.value;
      aiAssessment.value =
        refreshed.report?.ai_assessment || aiAssessment.value;
    }
  } catch (error) {
    if (!silent) {
      notify(
        "error",
        t("action.aiUnavailableTitle"),
        firstApiError(
          error,
          t("action.aiUnavailableHelp"),
        ),
      );
    }
  } finally {
    aiLoading.value = false;
  }
}

function updateAiPolling() {
  const pending = ["queued", "processing"].includes(
    aiAssessment.value?.status,
  );

  if (pending && !aiPollTimer) {
    aiPollTimer = window.setInterval(
      () => loadAiAssessment(true),
      3000,
    );
  } else if (!pending && aiPollTimer) {
    window.clearInterval(aiPollTimer);
    aiPollTimer = null;
  }
}

function openFullAssessment(assessment) {
  if (!assessment?.id) return;

  // The report page already has the current assessment. Open the full modal
  // here instead of navigating away and depending on a second request before
  // the user can see anything.
  aiAssessment.value = {
    ...(aiAssessment.value || {}),
    ...assessment,
  };
  aiDetailOpen.value = true;
}

function ask(config) {
  Object.assign(confirm, {
    open: true,
    variant: config.variant || "warning",
    title: config.title,
    description: config.description,
    confirmText: config.confirmText,
    requireText: config.requireText || "",
    action: config.action,
  });
}

function askReanalyze() {
  if (!report.value?.id) return;

  ask({
    variant: "primary",
    title: t("action.reanalyzeTitle"),
    description:
      t("action.reanalyzeHelp"),
    confirmText: t("action.reanalyzeButton"),
    action: async () => {
      reanalyzing.value = true;

      try {
        const data = await reanalyzeReport(report.value.id);
        aiAssessment.value = data.assessment || null;
        updateAiPolling();

        notify(
          aiAssessment.value?.status === "no_visual_evidence"
            ? "info"
            : "success",
          aiAssessment.value?.status === "no_visual_evidence"
            ? t("action.noImage")
            : t("action.aiQueued"),
          t("action.aiQueuedHelp"),
        );
      } finally {
        reanalyzing.value = false;
      }
    },
  });
}

function askInfo() {
  if (reviewNote.value.length < 5) {
    return notify(
      "warning",
      t("action.messageRequired"),
      t("action.messageRequiredHelp"),
    );
  }

  ask({
    variant: "primary",
    title: t("action.infoTitle"),
    description:
      t("action.infoHelp"),
    confirmText: t("action.sendRequest"),
    action: async () => {
      const data = await requestReportInformation(
        report.value.id,
        reviewNote.value,
      );
      report.value = data.report;
      notify("success", t("action.requestSent"), t("action.requestSentHelp"));
    },
  });
}

function askReject() {
  if (reviewNote.value.length < 5) {
    return notify(
      "warning",
      t("action.reasonRequired"),
      t("action.rejectReasonHelp"),
    );
  }

  ask({
    variant: "danger",
    title: t("action.rejectTitle"),
    description:
      t("action.rejectHelp"),
    confirmText: t("action.rejectButton"),
    requireText: "REJECT",
    action: async () => {
      const data = await rejectReport(
        report.value.id,
        reviewNote.value,
      );
      report.value = data.report;
      notify("success", t("action.rejected"), t("action.rejectedHelp"));
    },
  });
}

function askVerify() {
  ask({
    variant: "primary",
    title: t("action.verifyTitle"),
    description:
      t("action.verifyHelp"),
    confirmText: t("action.verifyButton"),
    requireText: "VERIFY",
    action: async () => {
      const data = await verifyReport(report.value.id, {
        priority: incidentPriority.value,
        severity: incidentSeverity.value,
      });

      notify(
        "success",
        t("action.incidentCreated"),
        t("action.incidentCreatedHelp", { number: data.incident_number }),
        {
          label: t("action.openIncident"),
          onClick: () =>
            router.push(`/admin/incidents/${data.incident_id}`),
        },
      );
    },
  });
}

function askMerge(duplicate) {
  ask({
    variant: "warning",
    title: t("action.mergeTitle", { number: duplicate.incident_number }),
    description:
      t("action.mergeHelp", { distance: duplicate.distance_km }),
    confirmText: t("action.mergeButton"),
    requireText: "MERGE",
    action: async () => {
      const result = await attachReportToIncident(
        report.value.id,
        {
          incident_id: duplicate.id,
        },
      );

      report.value = result.report;

      notify(
        "success",
        t("action.reportLinked"),
        t("action.reportLinkedHelp"),
        {
          label: t("action.openIncident"),
          onClick: () =>
            router.push(`/admin/incidents/${duplicate.id}`),
        },
      );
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
      t("action.failedTitle"),
      firstApiError(
        error,
        t("action.failedHelp"),
      ),
    );
  } finally {
    busy.value = false;
  }
}

onMounted(load);

onBeforeUnmount(() => {
  if (aiPollTimer) {
    window.clearInterval(aiPollTimer);
  }
});
</script>

<style scoped>
.page {
  display: flex;
  width: 100%;
  min-width: 0;
  min-height: 100vh;
  flex-direction: column;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.content {
  box-sizing: border-box;
  width: min(1280px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.1rem clamp(1rem, 2.4vw, 1.6rem) 2rem;
}

.back,
.secondary,
.danger,
.verify {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.46rem 0.62rem;
  border-radius: 0.58rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
  transition:
    border-color 0.16s ease,
    background-color 0.16s ease,
    color 0.16s ease,
    transform 0.16s ease;
}

.back,
.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.back:hover,
.secondary:hover {
  border-color: rgba(255, 68, 68, 0.22);
  background: rgba(255, 68, 68, 0.035);
}

.danger {
  border: 1px solid rgba(220, 38, 38, 0.26);
  background: rgba(220, 38, 38, 0.05);
  color: #dc2626;
}

.verify {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.verify:hover {
  background: #dc2626;
  border-color: #dc2626;
}

.wide {
  width: 100%;
  margin-top: 0.5rem;
}

.hero,
.card {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.75rem;
  padding: 0.9rem;
  border-radius: 0.92rem;
}

.hero > div {
  min-width: 0;
}

.ref {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.045em;
  text-transform: uppercase;
}

.hero h2 {
  margin: 0.22rem 0 0.14rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.18;
  overflow-wrap: anywhere;
}

.hero p,
.muted,
.event p {
  margin: 0.16rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1.5fr) minmax(340px, 0.72fr);
  gap: 0.75rem;
  align-items: start;
}

.layout > div,
.layout > aside {
  min-width: 0;
}

.card {
  margin-bottom: 0.75rem;
  padding: 0.8rem;
  border-radius: 0.82rem;
}

.card h3 {
  margin: 0 0 0.62rem;
  padding-bottom: 0.52rem;
  border-bottom: 1px solid var(--border-light);
  font-size: var(--bfp-font-section);
  line-height: 1.25;
}

dl {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.45rem;
  margin: 0;
}

dl div {
  min-width: 0;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

dt {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 730;
}

dd {
  margin: 0.1rem 0 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  line-height: 1.3;
  overflow-wrap: anywhere;
  text-transform: capitalize;
}

.description {
  margin-top: 0.58rem;
  padding: 0.62rem 0.66rem;
  border: 1px solid var(--border-light);
  border-left: 3px solid #ff4444;
  border-radius: 0.58rem;
  background: var(--bg-primary);
  font-size: var(--bfp-font-body);
  line-height: 1.55;
  white-space: pre-wrap;
}

.risk {
  margin: 0.5rem 0 0;
  padding: 0.5rem 0.58rem;
  border: 1px solid rgba(220, 38, 38, 0.18);
  border-radius: 0.55rem;
  background: rgba(220, 38, 38, 0.04);
  color: #dc2626;
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  line-height: 1.4;
}

.address {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.3rem;
  margin: 0.52rem 0 0;
  padding: 0.5rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.address svg {
  flex-shrink: 0;
  margin-top: 0.04rem;
  color: #16a34a;
}

.card :deep(.leaflet-container) {
  border-radius: 0.68rem;
}

.media {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.48rem;
}

.media > * {
  min-width: 0;
}

.media img,
.media a > div {
  width: 100%;
  height: 150px;
  object-fit: cover;
  border-radius: 0.62rem;
}

.media a > div {
  display: grid;
  place-items: center;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.timeline {
  display: grid;
  gap: 0;
}

.event {
  position: relative;
  display: grid;
  grid-template-columns: 1.9rem minmax(0, 1fr);
  gap: 0.48rem;
  min-width: 0;
  padding-bottom: 0.58rem;
}

.event:not(:last-child)::before {
  content: "";
  position: absolute;
  top: 1.65rem;
  bottom: 0;
  left: 0.87rem;
  width: 1px;
  background: var(--border-light);
}

.event i {
  position: relative;
  z-index: 1;
  display: grid;
  width: 1.75rem;
  height: 1.75rem;
  margin-top: 0;
  border: 5px solid var(--bg-primary);
  border-radius: 999px;
  background: #ff4444;
  box-shadow: 0 0 0 1px var(--border-light);
}

.event > div {
  min-width: 0;
  padding: 0.46rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
}

.event strong {
  font-size: var(--bfp-font-label);
}

.event span {
  float: right;
  margin-left: 0.5rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.event p {
  clear: both;
}

.event small {
  display: block;
  margin-top: 0.24rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.sticky {
  position: sticky;
  top: 87px;
}

.claim-owner,
.decision-actor {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.5rem;
  align-items: start;
  padding: 0.56rem;
  border: 1px solid rgba(202, 138, 4, 0.18);
  border-radius: 0.6rem;
  background: rgba(202, 138, 4, 0.04);
}

.claim-owner > svg,
.decision-actor > svg {
  margin-top: 0.06rem;
  color: #ca8a04;
}

.claim-owner div,
.decision-actor div {
  display: grid;
  min-width: 0;
  gap: 0.08rem;
}

.claim-owner strong,
.decision-actor strong {
  font-size: var(--bfp-font-label);
}

.claim-owner span,
.claim-owner small,
.decision-actor span,
.decision-actor small {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.ownership-note {
  margin: 0.5rem 0 0;
  padding: 0.5rem 0.55rem;
  border: 1px solid rgba(37, 99, 235, 0.16);
  border-radius: 0.55rem;
  background: rgba(37, 99, 235, 0.035);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.decision-heading {
  margin-top: 0.7rem !important;
  padding-top: 0.65rem !important;
  border-top: 1px solid var(--border-light) !important;
}

.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.28rem;
}

.field span {
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.verify-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.45rem;
  margin-bottom: 0.5rem;
}

.field select,
.field textarea {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  outline: none;
  font: inherit;
  font-size: var(--bfp-font-label);
}

.field select {
  min-height: 2.45rem;
  padding: 0.48rem 0.55rem;
  color-scheme: light;
}

.field select option,
.field select optgroup {
  background: #ffffff;
  color: #111827;
}

:global(html[data-theme="dark"]) .field select {
  background: #111111;
  color: #ffffff;
  color-scheme: dark;
}

:global(html[data-theme="dark"]) .field select option,
:global(html[data-theme="dark"]) .field select optgroup {
  background: #0b0b0b;
  color: #ffffff;
}

.field textarea {
  min-height: 6.2rem;
  padding: 0.56rem;
  line-height: 1.45;
  resize: vertical;
}

.field select:focus,
.field textarea:focus {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.07);
}

.human-decision-note {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  margin-bottom: 0.55rem;
  padding: 0.52rem 0.56rem;
  border: 1px solid rgba(22, 163, 74, 0.17);
  border-radius: 0.56rem;
  background: rgba(22, 163, 74, 0.04);
}

.human-decision-note svg {
  flex-shrink: 0;
  margin-top: 0.04rem;
  color: #16a34a;
}

.human-decision-note p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.action-stack {
  display: grid;
  gap: 0.4rem;
  margin-top: 0.52rem;
}

.duplicates {
  display: grid;
  gap: 0.38rem;
  margin-top: 0.65rem;
  padding-top: 0.6rem;
  border-top: 1px solid var(--border-light);
}

.duplicates > strong {
  font-size: var(--bfp-font-label);
}

.duplicates button {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.48rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition:
    border-color 0.16s ease,
    background-color 0.16s ease;
}

.duplicates button:hover {
  border-color: rgba(234, 88, 12, 0.28);
  background: rgba(234, 88, 12, 0.025);
}

.duplicates button > span {
  min-width: 0;
  overflow: hidden;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.duplicates small {
  color: #ea580c;
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.incident-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.3rem;
  margin-top: 0.5rem;
  padding: 0.5rem 0.56rem;
  border: 1px solid rgba(22, 163, 74, 0.18);
  border-radius: 0.55rem;
  background: rgba(22, 163, 74, 0.04);
  color: #15803d;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.45rem;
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

.line { height: 0.65rem; }
.ref-skeleton { width: 9rem; }
.title-skeleton { width: min(28rem, 76vw); height: 1.2rem; margin-top: 0.38rem; }
.date-skeleton { width: 9rem; margin-top: 0.36rem; }
.status-skeleton { width: 5rem; height: 1.6rem; border-radius: 999px; }
.field-skeleton { width: 76%; height: 0.72rem; margin-top: 0.2rem; }
.description-line { width: 96%; }
.description-line.short { width: 66%; margin-top: 0.38rem; }
.map-skeleton { width: 100%; height: 285px; border-radius: 0.65rem; }
.address-skeleton { width: 68%; height: 0.62rem; }
.evidence-skeleton { height: 150px; border-radius: 0.62rem; }
.skeleton-event i { background: var(--bg-tertiary); border-color: var(--bg-secondary); }
.event-title-skeleton { width: 42%; }
.event-copy-skeleton { width: 78%; margin-top: 0.35rem; }
.control-skeleton { width: 100%; height: 2.4rem; border-radius: 0.55rem; }
.textarea-skeleton { width: 100%; height: 6rem; border-radius: 0.55rem; }
.action-skeleton { width: 100%; height: 2.3rem; border-radius: 0.55rem; }

@keyframes shimmer {
  to { transform: translateX(100%); }
}


.summary-grid {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.summary-item dt {
  display: flex;
  align-items: center;
  gap: 0.32rem;
  min-width: 0;
}

.summary-icon {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  flex: 0 0 1.65rem;
  border-radius: 0.48rem;
}

.summary-item dd {
  padding-left: 1.97rem;
}

.tone-blue { color: #2563eb; background: rgba(37,99,235,.08); }
.tone-green { color: #16a34a; background: rgba(22,163,74,.08); }
.tone-purple { color: #7c3aed; background: rgba(124,58,237,.08); }
.tone-red { color: #dc2626; background: rgba(220,38,38,.08); }
.tone-orange { color: #ea580c; background: rgba(234,88,12,.08); }
.tone-yellow { color: #ca8a04; background: rgba(202,138,4,.08); }

.severity-value,
.risk-value {
  font-weight: 850;
}

.severity-critical,
.risk-value {
  color: #dc2626;
}

.severity-high {
  color: #ea580c;
}

.severity-medium {
  color: #ca8a04;
}

.severity-low {
  color: #2563eb;
}

.layout > aside {
  align-self: stretch;
  position: relative;
}

.sticky-ownership-card {
  position: sticky;
  top: 75px;
  z-index: 28;
  overflow: visible;
  border-color: rgba(234, 88, 12, 0.16);
  background: var(--bg-secondary);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.09);
}

.ownership-sticky-block {
  position: static;
  margin: 0;
  padding: 0;
  background: transparent;
}

.ownership-heading {
  display: flex;
  align-items: center;
  gap: 0.48rem;
  margin-bottom: 0.56rem;
}

.ownership-heading-icon {
  display: grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.62rem;
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.ownership-heading h3 {
  margin: 0.04rem 0 0;
  padding: 0;
  border: 0;
}

.section-kicker {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
  color: #7c3aed;
  font-size: var(--bfp-font-small);
  font-weight: 820;
  letter-spacing: 0.045em;
  text-transform: uppercase;
}

.verification-card > .decision-heading {
  margin-top: 0 !important;
}

.timeline-card > h3 {
  display: none;
}

.timeline-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  margin-bottom: 0.7rem;
  padding-bottom: 0.58rem;
  border-bottom: 1px solid var(--border-light);
}

.timeline-header h3 {
  margin: 0.14rem 0 0;
  padding: 0;
  border: 0;
}

.timeline-help {
  margin: 0.08rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.38;
}

.timeline-count {
  display: inline-flex;
  min-height: 1.65rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.22rem 0.4rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 780;
}

.timeline {
  display: grid;
  gap: 0;
}

.timeline-row {
  display: grid;
  grid-template-columns: 2.4rem minmax(0, 1fr);
  gap: 0.48rem;
  align-items: stretch;
  min-width: 0;
}

.spine {
  display: flex;
  flex-direction: column;
  align-items: center;
}

.timeline-marker {
  position: relative;
  z-index: 1;
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  flex: 0 0 2rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: #64748b;
  box-shadow: var(--shadow-sm);
}

.timeline-line {
  width: 2px;
  min-height: 1.15rem;
  flex: 1;
  margin: 0.22rem 0;
  border-radius: 999px;
  background: var(--border-light);
}

.timeline-event-card {
  min-width: 0;
  margin-bottom: 0.5rem;
  padding: 0.52rem 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
}

.timeline-event-card.latest {
  border-color: rgba(255, 68, 68, 0.25);
  background: linear-gradient(
    135deg,
    rgba(255, 68, 68, 0.04),
    var(--bg-primary) 45%
  );
}

.event-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.48rem;
}

.event-title-wrap {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.3rem;
  flex-wrap: wrap;
}

.event-title-wrap h4 {
  min-width: 0;
  margin: 0;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.event-top time {
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  white-space: nowrap;
}

.timeline-event-card > p {
  margin: 0.26rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.timeline-badge,
.latest-pill {
  display: inline-flex;
  align-items: center;
  min-height: 1.28rem;
  padding: 0.14rem 0.3rem;
  border-radius: 999px;
  font-size: 0.57rem;
  font-weight: 820;
  line-height: 1;
}

.latest-pill {
  background: #ff4444;
  color: #fff;
}

.timeline-marker.draft,
.timeline-badge.draft {
  color: #64748b;
  border-color: rgba(100, 116, 139, 0.26);
  background: rgba(100, 116, 139, 0.08);
}

.timeline-marker.submitted,
.timeline-badge.submitted {
  color: #d97706;
  border-color: rgba(217, 119, 6, 0.26);
  background: rgba(217, 119, 6, 0.08);
}

.timeline-marker.review,
.timeline-badge.review {
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.26);
  background: rgba(37, 99, 235, 0.08);
}

.timeline-marker.information,
.timeline-badge.information,
.timeline-marker.ai,
.timeline-badge.ai {
  color: #7c3aed;
  border-color: rgba(124, 58, 237, 0.26);
  background: rgba(124, 58, 237, 0.08);
}

.timeline-marker.verified,
.timeline-badge.verified {
  color: #059669;
  border-color: rgba(5, 150, 105, 0.26);
  background: rgba(5, 150, 105, 0.08);
}

.timeline-marker.duplicate,
.timeline-badge.duplicate {
  color: #0891b2;
  border-color: rgba(8, 145, 178, 0.26);
  background: rgba(8, 145, 178, 0.08);
}

.timeline-marker.rejected,
.timeline-badge.rejected {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.26);
  background: rgba(220, 38, 38, 0.08);
}

.timeline-actor {
  display: flex;
  align-items: center;
  gap: 0.22rem;
  flex-wrap: wrap;
  margin-top: 0.3rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.timeline-actor small {
  color: var(--text-tertiary);
}

.timeline-empty {
  display: flex;
  min-height: 8rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 0.7rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
  text-align: center;
}

.timeline-empty strong {
  margin-top: 0.28rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.timeline-empty p {
  margin: 0.08rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.timeline-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-top: 0.5rem;
  padding-top: 0.5rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.timeline-pagination > div {
  display: flex;
  gap: 0.3rem;
}

.timeline-pagination button {
  display: inline-flex;
  min-height: 1.95rem;
  align-items: center;
  justify-content: center;
  gap: 0.18rem;
  padding: 0.32rem 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.timeline-pagination button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}


@media (max-width: 1080px) {
  .layout {
    grid-template-columns: minmax(0, 1fr) minmax(300px, 0.7fr);
  }

  dl {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .media {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .layout {
    grid-template-columns: 1fr;
  }

  .layout > aside {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
  }

  .layout > aside > :deep(.ai-card),
  .layout > aside > .sticky-ownership-card,
  .layout > aside > .verification-card,
  .layout > aside > .verification-complete-card {
    grid-column: 1 / -1;
  }
}

@media (max-width: 700px) {
  .content {
    padding: 0.82rem;
  }

  .layout > aside {
    grid-template-columns: 1fr;
  }

  .layout > aside > :deep(.ai-card) {
    grid-column: auto;
  }

  .hero {
    flex-direction: column;
  }

  .media {
    grid-template-columns: 1fr;
  }

  .event span {
    float: none;
    display: block;
    margin: 0.1rem 0 0;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.68rem;
  }

  .hero,
  .card {
    padding: 0.68rem;
    border-radius: 0.72rem;
  }

  .verify-options {
    grid-template-columns: 1fr;
  }

  dl,
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .summary-item {
    padding: 0.42rem;
  }

  .summary-icon {
    width: 1.5rem;
    height: 1.5rem;
    flex-basis: 1.5rem;
  }

  .summary-item dd {
    padding-left: 1.82rem;
    font-size: 0.72rem;
  }

  .sticky-ownership-card {
    top: 75px;
  }

  .claim-owner,
  .decision-actor {
    grid-template-columns: 1fr;
  }

  .claim-owner > svg,
  .decision-actor > svg {
    display: none;
  }

  .action-stack {
    grid-template-columns: 1fr;
  }

  .timeline-header {
    align-items: flex-start;
  }

  .timeline-row {
    grid-template-columns: 2rem minmax(0, 1fr);
    gap: 0.34rem;
  }

  .timeline-marker {
    width: 1.75rem;
    height: 1.75rem;
    flex-basis: 1.75rem;
  }

  .event-top {
    flex-direction: column;
    gap: 0.12rem;
  }

  .timeline-event-card {
    padding: 0.46rem 0.5rem;
  }

  .timeline-pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .timeline-pagination > div {
    width: 100%;
  }

  .timeline-pagination button {
    flex: 1;
  }
}

@media (max-width: 360px) {
  .summary-grid {
    gap: 0.32rem;
  }

  .summary-item {
    padding: 0.36rem;
  }

  .summary-item dt {
    gap: 0.22rem;
    font-size: 0.62rem;
  }

  .summary-icon {
    width: 1.38rem;
    height: 1.38rem;
    flex-basis: 1.38rem;
  }

  .summary-item dd {
    padding-left: 1.6rem;
    font-size: 0.68rem;
  }

  .sticky-ownership-card {
    top: 75px;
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

.compact-ui .content { padding-top: 0.82rem; }
.compact-ui .hero, .compact-ui .card { padding: 0.64rem; }
.compact-ui .layout, .compact-ui .layout > div, .compact-ui .layout > aside { gap: 0.58rem; }
.compact-ui .card { margin-bottom: 0.58rem; }
.compact-ui dl { gap: 0.34rem; }
.compact-ui dl div { padding: 0.4rem; }
.reduce-motion-ui *, .reduce-motion-ui *::before, .reduce-motion-ui *::after { scroll-behavior:auto !important; animation-duration:0.001ms !important; animation-iteration-count:1 !important; transition-duration:0.001ms !important; }

</style>
