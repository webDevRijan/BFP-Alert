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
            <ArrowLeft :size="17" />
            <span>{{ t("details.back") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section
          v-if="loadError && !loading && !report"
          class="load-failure"
        >
          <div class="load-failure-icon">
            <CircleAlert :size="32" />
          </div>
          <h2>{{ t("details.loadFailureTitle") }}</h2>
          <p>{{ t("details.loadFailureHelp") }}</p>
          <button
            class="secondary-btn"
            type="button"
            @click="load"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <template v-else>
          <section class="hero">
            <div class="hero-main">
              <div class="hero-icon tone-red">
                <FileText :size="22" />
              </div>

              <div class="hero-copy">
                <span
                  v-if="loading"
                  class="skeleton ref-loading"
                ></span>
                <span v-else class="ref">
                  {{
                    report?.reference_number ||
                    t("common.report")
                  }}
                </span>

                <span
                  v-if="loading"
                  class="skeleton title-loading"
                ></span>
                <h2 v-else>
                  {{
                    report?.title ||
                    t("details.defaultTitle")
                  }}
                </h2>

                <span
                  v-if="loading"
                  class="skeleton description-loading"
                ></span>
                <p v-else>
                  {{
                    report?.description ||
                    t("details.draftDescription")
                  }}
                </p>
              </div>
            </div>

            <span
              v-if="loading"
              class="skeleton status-loading"
            ></span>
            <span
              v-else
              class="status-pill"
              :class="statusTone(report?.verification_status)"
            >
              {{ statusLabel(report?.verification_status) }}
            </span>
          </section>

          <section
            v-if="report?.information_request"
            class="request"
          >
            <div class="request-icon">
              <MessageSquareWarning :size="20" />
            </div>

            <div class="request-content">
              <span class="section-eyebrow">
                {{ t("details.bfpRequestEyebrow") }}
              </span>
              <h3>{{ t("details.bfpRequestTitle") }}</h3>
              <p>{{ report.information_request }}</p>

              <label class="field request-field">
                <span class="field-label">
                  <MessageSquareText :size="15" />
                  {{ t("details.responseLabel") }}
                </span>
                <textarea
                  v-model.trim="additional"
                  rows="3"
                  maxlength="3000"
                  :placeholder="t('details.responsePlaceholder')"
                ></textarea>
              </label>

              <div class="request-actions">
                <span class="helper">
                  <Info :size="14" />
                  {{ t("details.responseHelp") }}
                </span>

                <button
                  class="primary"
                  type="button"
                  :disabled="busyAction === 'respond'"
                  @click="respond"
                >
                  <LoaderCircle
                    v-if="busyAction === 'respond'"
                    :size="16"
                    class="spinning"
                  />
                  <Send v-else :size="16" />
                  {{
                    busyAction === "respond"
                      ? t("details.sending")
                      : t("details.sendToBfp")
                  }}
                </button>
              </div>
            </div>
          </section>

          <section
            v-if="report?.verification_status === 'draft'"
            class="card draft-editor"
          >
            <div class="section-heading">
              <div class="section-icon tone-orange">
                <PencilLine :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("details.draftEyebrow") }}
                </span>
                <h3>{{ t("details.completeDraft") }}</h3>
                <p>{{ t("details.completeDraftHelp") }}</p>
              </div>
            </div>

            <div class="edit-grid">
              <label class="field">
                <span class="field-label">
                  <Flame :size="15" />
                  {{ t("details.type") }}
                </span>
                <select v-model="draft.incident_type">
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

              <label class="field">
                <span class="field-label">
                  <Gauge :size="15" />
                  {{ t("details.severity") }}
                </span>
                <select v-model="draft.severity_reported">
                  <option value="low">
                    {{ t("severity.low") }}
                  </option>
                  <option value="medium">
                    {{ t("severity.medium") }}
                  </option>
                  <option value="high">
                    {{ t("severity.high") }}
                  </option>
                  <option value="critical">
                    {{ t("severity.critical") }}
                  </option>
                </select>
              </label>
            </div>

            <label class="field top-gap">
              <span class="field-label">
                <AlignLeft :size="15" />
                {{ t("details.description") }}
              </span>
              <textarea
                v-model.trim="draft.description"
                rows="3"
                :placeholder="t('details.descriptionPlaceholder')"
              ></textarea>
            </label>

            <div class="draft-location-block">
              <div class="subsection-title">
                <MapPinned :size="17" />
                <div>
                  <strong>{{ t("details.draftLocation") }}</strong>
                  <small>{{ t("details.draftLocationHelp") }}</small>
                </div>
              </div>

              <IncidentLocationPicker
                v-model="draftLocation"
                @location-error="
                  notify(
                    'warning',
                    t('details.locationUnavailable'),
                    $event,
                  )
                "
              />
            </div>

            <div class="edit-grid top-gap">
              <label class="field">
                <span class="field-label">
                  <MapPin :size="15" />
                  {{ t("details.barangay") }}
                </span>
                <input v-model.trim="draft.barangay" />
              </label>

              <label class="field">
                <span class="field-label">
                  <Navigation :size="15" />
                  {{ t("details.addressNotes") }}
                </span>
                <input v-model.trim="draft.address" />
              </label>
            </div>

            <div class="draft-save-row">
              <span class="helper">
                <ShieldCheck :size="14" />
                {{ t("details.draftSaveHelp") }}
              </span>

              <button
                class="primary"
                type="button"
                :disabled="busyAction === 'save-draft'"
                @click="saveDraftChanges"
              >
                <LoaderCircle
                  v-if="busyAction === 'save-draft'"
                  :size="16"
                  class="spinning"
                />
                <Save v-else :size="16" />
                {{
                  busyAction === "save-draft"
                    ? t("details.saving")
                    : t("details.saveDraftChanges")
                }}
              </button>
            </div>
          </section>

          <div class="details-grid">
            <section class="card information-card">
              <div class="section-heading">
                <div class="section-icon tone-blue">
                  <ClipboardList :size="19" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("details.summaryEyebrow") }}
                  </span>
                  <h3>{{ t("details.reportInformation") }}</h3>
                  <p>{{ t("details.reportInformationHelp") }}</p>
                </div>
              </div>

              <dl class="info-grid">
                <div>
                  <dt>
                    <Flame :size="14" />
                    {{ t("details.type") }}
                  </dt>
                  <dd>
                    <span
                      v-if="loading"
                      class="skeleton info-loading"
                    ></span>
                    <template v-else>
                      {{ incidentTypeLabel(report?.incident_type) }}
                    </template>
                  </dd>
                </div>

                <div>
                  <dt>
                    <Gauge :size="14" />
                    {{ t("details.severity") }}
                  </dt>
                  <dd>
                    <span
                      v-if="loading"
                      class="skeleton info-loading"
                    ></span>
                    <template v-else>
                      {{ severityLabel(report?.severity_reported) }}
                    </template>
                  </dd>
                </div>

                <div>
                  <dt>
                    <Clock3 :size="14" />
                    {{ t("details.submitted") }}
                  </dt>
                  <dd>
                    <span
                      v-if="loading"
                      class="skeleton info-loading wide"
                    ></span>
                    <template v-else>
                      {{
                        formatLocalizedDateTime(
                          report?.submitted_at ||
                          report?.original_reported_at,
                        )
                      }}
                    </template>
                  </dd>
                </div>

                <div>
                  <dt>
                    <MapPin :size="14" />
                    {{ t("details.barangay") }}
                  </dt>
                  <dd>
                    <span
                      v-if="loading"
                      class="skeleton info-loading"
                    ></span>
                    <template v-else>
                      {{
                        report?.location?.barangay ||
                        t("details.notProvided")
                      }}
                    </template>
                  </dd>
                </div>
              </dl>

              <div class="evidence-section">
                <div class="subsection-head">
                  <div class="subsection-title">
                    <Images :size="17" />
                    <div>
                      <strong>{{ t("details.evidence") }}</strong>
                      <small>{{ t("details.evidenceHelp") }}</small>
                    </div>
                  </div>

                  <span class="subsection-count">
                    <span
                      v-if="loading"
                      class="skeleton count-loading"
                    ></span>
                    <template v-else>
                      {{
                        t("details.evidenceCount", {
                          count: mediaItems.length,
                        })
                      }}
                    </template>
                  </span>
                </div>

                <div
                  v-if="loading"
                  class="media-grid"
                  :aria-label="t('details.loadingEvidence')"
                >
                  <div
                    v-for="n in MEDIA_PER_PAGE"
                    :key="`media-loading-${n}`"
                    class="media-slot"
                  >
                    <ImageIcon :size="18" />
                    <span class="skeleton media-loading"></span>
                  </div>
                </div>

                <div
                  v-else-if="pagedMedia.length"
                  class="media-grid"
                >
                  <SecureReportMedia
                    v-for="media in pagedMedia"
                    :key="media.id"
                    :media="media"
                  />
                </div>

                <div v-else class="media-empty">
                  <ImageOff :size="25" />
                  <strong>{{ t("details.noEvidence") }}</strong>
                  <p>{{ t("details.noEvidenceHelp") }}</p>
                </div>

                <div
                  v-if="!loading && mediaTotalPages > 1"
                  class="mini-pagination"
                  :aria-label="t('details.evidencePagination')"
                >
                  <button
                    type="button"
                    :disabled="mediaPage <= 1"
                    @click="mediaPage -= 1"
                  >
                    <ChevronLeft :size="16" />
                  </button>

                  <span>
                    {{
                      t("details.pageOf", {
                        page: mediaPage,
                        total: mediaTotalPages,
                      })
                    }}
                  </span>

                  <button
                    type="button"
                    :disabled="mediaPage >= mediaTotalPages"
                    @click="mediaPage += 1"
                  >
                    <ChevronRight :size="16" />
                  </button>
                </div>
              </div>
            </section>

            <section class="card location-card">
              <div class="section-heading">
                <div class="section-icon tone-green">
                  <MapPinned :size="19" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("details.locationEyebrow") }}
                  </span>
                  <h3>{{ t("details.reportedLocation") }}</h3>
                  <p>{{ t("details.reportedLocationHelp") }}</p>
                </div>
              </div>

              <div
                v-if="loading"
                class="map-loading-shell"
                :aria-label="t('details.loadingLocation')"
              >
                <MapPinned :size="30" />
                <span class="skeleton map-loading"></span>
              </div>

              <div
                v-else-if="hasReportedCoordinates"
                class="report-map-wrap"
              >
                <IncidentMap
                  :incidents="mapItems"
                  :show-legend="false"
                />
              </div>

              <div v-else class="map-empty">
                <MapPin :size="28" />
                <strong>{{ t("details.noLocation") }}</strong>
                <p>{{ t("details.noLocationHelp") }}</p>
              </div>
            </section>
          </div>

          <section class="card timeline-card">
            <div class="timeline-header">
              <div class="section-heading timeline-heading">
                <div class="section-icon tone-purple">
                  <History :size="19" />
                </div>

                <div>
                  <span class="timeline-eyebrow">
                    {{ t("details.activityHistory") }}
                  </span>
                  <h3>{{ t("details.reportTimeline") }}</h3>
                  <p>{{ t("details.timelineHelp") }}</p>
                </div>
              </div>

              <div class="timeline-meta">
                <span class="timeline-count">
                  <span
                    v-if="loading"
                    class="skeleton timeline-count-loading"
                  ></span>
                  <template v-else>
                    {{
                      t("details.updateCount", {
                        count: timelineEvents.length,
                      })
                    }}
                  </template>
                </span>

                <span class="sort-pill">
                  <ArrowDown :size="14" />
                  {{ t("details.newestFirst") }}
                </span>
              </div>
            </div>

            <div
              v-if="loading"
              class="timeline"
              :aria-label="t('details.loadingTimeline')"
            >
              <div
                v-for="n in TIMELINE_PER_PAGE"
                :key="`timeline-loading-${n}`"
                class="timeline-row"
              >
                <div class="spine">
                  <div class="timeline-marker loading-marker">
                    <span class="skeleton marker-loading"></span>
                  </div>
                  <div
                    v-if="n < TIMELINE_PER_PAGE"
                    class="timeline-line"
                  ></div>
                </div>

                <article class="timeline-event-card">
                  <div class="event-top">
                    <div class="event-title-wrap loading-event-title">
                      <span
                        class="skeleton timeline-title-loading"
                      ></span>
                      <span
                        class="skeleton timeline-badge-loading"
                      ></span>
                    </div>

                    <span
                      class="skeleton timeline-time-loading"
                    ></span>
                  </div>

                  <span
                    class="skeleton timeline-copy-loading"
                  ></span>
                  <span
                    class="skeleton timeline-copy-loading short"
                  ></span>
                </article>
              </div>
            </div>

            <div
              v-else-if="pagedTimelineEvents.length"
              class="timeline"
            >
              <div
                v-for="(event, index) in pagedTimelineEvents"
                :key="
                  event.id ||
                  `${event.status}-${event.occurred_at}-${index}`
                "
                class="timeline-row"
              >
                <div class="spine">
                  <div
                    class="timeline-marker"
                    :class="timelineKind(event)"
                  >
                    <component
                      :is="timelineIcon(event)"
                      :size="18"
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
                  :class="{
                    latest:
                      timelinePage === 1 && index === 0,
                  }"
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
                        v-if="
                          timelinePage === 1 &&
                          index === 0
                        "
                        class="latest-pill"
                      >
                        {{ t("details.latest") }}
                      </span>
                    </div>

                    <time>
                      {{
                        formatLocalizedDateTime(
                          event.occurred_at ||
                          event.created_at,
                        )
                      }}
                    </time>
                  </div>

                  <p v-if="event.description">
                    {{ event.description }}
                  </p>
                </article>
              </div>
            </div>

            <div v-else class="timeline-empty">
              <ClipboardList
                :size="34"
                stroke-width="1.8"
              />
              <h4>{{ t("details.noTimeline") }}</h4>
              <p>{{ t("details.noTimelineHelp") }}</p>
            </div>

            <div
              v-if="!loading && timelineTotalPages > 1"
              class="timeline-pagination"
              :aria-label="t('details.timelinePagination')"
            >
              <div class="page-summary">
                <span>
                  {{
                    t("details.showingTimeline", {
                      start: timelinePageStart,
                      end: timelinePageEnd,
                      total: timelineEvents.length,
                    })
                  }}
                </span>
                <strong>
                  {{
                    t("details.pageOf", {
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

            <RouterLink
              v-if="report?.incident_id"
              :to="`/citizen/incident/${report.incident_id}`"
              class="incident-link-card"
            >
              <span>
                <Flame :size="18" />
                {{ t("details.officialIncident") }}
              </span>
              <strong>
                {{ t("details.viewIncidentResponse") }}
                <ChevronRight :size="16" />
              </strong>
            </RouterLink>
          </section>

          <section
            v-if="report?.verification_status === 'draft'"
            class="draft-actions"
          >
            <div>
              <strong>{{ t("details.readyToSubmit") }}</strong>
              <p>{{ t("details.readyToSubmitHelp") }}</p>
            </div>

            <div class="draft-action-buttons">
              <button
                class="primary"
                type="button"
                :disabled="confirmBusy"
                @click="askSubmit"
              >
                <Send :size="16" />
                {{ t("details.submitDraft") }}
              </button>

              <button
                class="danger"
                type="button"
                :disabled="confirmBusy"
                @click="askDelete"
              >
                <Trash2 :size="16" />
                {{ t("details.deleteDraft") }}
              </button>
            </div>
          </section>

          <section
            v-if="report?.rejection_reason"
            class="rejected"
          >
            <div class="rejected-icon">
              <TriangleAlert :size="20" />
            </div>

            <div>
              <strong>{{ t("details.notVerified") }}</strong>
              <p>{{ report.rejection_reason }}</p>
            </div>
          </section>
        </template>
      </main>

      <ConfirmationModal
        v-model="confirm.open"
        :variant="confirm.variant"
        :title="confirm.title"
        :description="confirm.description"
        :confirm-text="confirm.confirmText"
        :require-text="confirm.requireText"
        :loading="confirmBusy"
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
  </CitizenLayout>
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
  RouterLink,
  useRoute,
  useRouter,
} from "vue-router";
import {
  AlignLeft,
  ArrowDown,
  ArrowLeft,
  BrainCircuit,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  ClipboardList,
  Clock3,
  FileText,
  Flame,
  Gauge,
  History,
  Image as ImageIcon,
  ImageOff,
  Images,
  Info,
  Link2,
  LoaderCircle,
  MapPin,
  MapPinned,
  MessageSquareText,
  MessageSquareWarning,
  Navigation,
  PencilLine,
  RefreshCw,
  Save,
  Search,
  Send,
  ShieldCheck,
  Trash2,
  TriangleAlert,
  Truck,
  UserCheck,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentMap from "../components/IncidentMap.vue";
import IncidentLocationPicker from "../components/IncidentLocationPicker.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import SecureReportMedia from "../components/SecureReportMedia.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import {
  deleteDraft,
  fetchMyReport,
  submitDraft,
  updateCitizenReport,
} from "../services/reports";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const MEDIA_PER_PAGE = 3;
const TIMELINE_PER_PAGE = 4;

const messages = {
  en: {
    "details.pageTitle": "Report Details",
    "details.back": "Back",
    "details.loadFailureTitle": "Report unavailable",
    "details.loadFailureHelp":
      "BFP-Alert could not load this report. Retry to request the latest record.",
    "details.defaultTitle": "Incident report",
    "details.draftDescription": "Draft report",
    "details.bfpRequestEyebrow": "Information request",
    "details.bfpRequestTitle": "BFP requested more information",
    "details.responseLabel": "Your response",
    "details.responsePlaceholder":
      "Provide the information requested by BFP...",
    "details.responseHelp":
      "Your response returns this report to the BFP verification queue.",
    "details.sending": "Sending...",
    "details.sendToBfp": "Send to BFP",
    "details.draftEyebrow": "Draft editor",
    "details.completeDraft": "Complete your draft",
    "details.completeDraftHelp":
      "Review the details below before submitting the report to BFP.",
    "details.type": "Type",
    "details.severity": "Severity",
    "details.description": "Description",
    "details.descriptionPlaceholder": "Describe the incident...",
    "details.draftLocation": "Draft location",
    "details.draftLocationHelp":
      "Confirm or update where the incident was observed.",
    "details.locationUnavailable": "Location unavailable",
    "details.barangay": "Barangay",
    "details.addressNotes": "Address / location notes",
    "details.draftSaveHelp":
      "Saving keeps this report as a draft until you submit it.",
    "details.saving": "Saving...",
    "details.saveDraftChanges": "Save Draft Changes",
    "details.summaryEyebrow": "Report summary",
    "details.reportInformation": "Report information",
    "details.reportInformationHelp":
      "Key information submitted with this report.",
    "details.submitted": "Submitted",
    "details.notProvided": "Not provided",
    "details.evidence": "Evidence",
    "details.evidenceHelp":
      "Photos or videos attached to this report.",
    "details.evidenceCount": "{count} file(s)",
    "details.loadingEvidence": "Loading report evidence",
    "details.noEvidence": "No evidence attached",
    "details.noEvidenceHelp":
      "This report does not currently contain photo or video evidence.",
    "details.evidencePagination": "Evidence pagination",
    "details.locationEyebrow": "Map reference",
    "details.reportedLocation": "Reported location",
    "details.reportedLocationHelp":
      "Location coordinates saved with the report.",
    "details.loadingLocation": "Loading reported location",
    "details.noLocation": "No mapped location available",
    "details.noLocationHelp":
      "This report does not currently have valid latitude and longitude coordinates.",
    "details.activityHistory": "Activity history",
    "details.reportTimeline": "Report timeline",
    "details.timelineHelp":
      "Follow every report update. The newest activity appears first.",
    "details.updateCount": "{count} update(s)",
    "details.newestFirst": "Newest first",
    "details.loadingTimeline": "Loading report timeline",
    "details.latest": "Latest",
    "details.noTimeline": "No timeline updates yet",
    "details.noTimelineHelp":
      "Updates from BFP review and report processing will appear here.",
    "details.timelinePagination": "Timeline pagination",
    "details.showingTimeline":
      "Showing updates {start}–{end} of {total}",
    "details.pageOf": "Page {page} of {total}",
    "details.officialIncident":
      "This report has an official BFP incident record.",
    "details.viewIncidentResponse": "View incident response",
    "details.readyToSubmit": "Draft actions",
    "details.readyToSubmitHelp":
      "Submit the report for BFP review, or permanently remove this draft.",
    "details.submitDraft": "Submit Draft",
    "details.deleteDraft": "Delete Draft",
    "details.notVerified": "Report not verified",
    "details.responseRequiredTitle": "Response required",
    "details.responseRequiredMessage":
      "Enter the information requested by BFP.",
    "details.draftUpdatedTitle": "Draft updated",
    "details.draftUpdatedMessage": "Draft changes saved.",
    "details.draftUpdateErrorTitle": "Unable to update draft",
    "details.draftUpdateErrorMessage":
      "Draft changes could not be saved.",
    "details.informationSentTitle": "Information sent",
    "details.informationSentMessage":
      "Your response returned the report to the BFP review queue.",
    "details.informationErrorTitle":
      "Unable to send information",
    "details.informationErrorMessage": "Please try again.",
    "details.submitConfirmTitle": "Submit draft to BFP?",
    "details.submitConfirmDescription":
      "The report will enter the BFP verification queue and can no longer be treated as an unsent draft.",
    "details.submitConfirmButton": "Submit Draft",
    "details.submittedTitle": "Draft submitted",
    "details.submittedMessage":
      "Your report was submitted for BFP verification.",
    "details.deleteConfirmTitle": "Delete this draft?",
    "details.deleteConfirmDescription":
      "This permanently removes the draft and its uploaded evidence. Type DELETE to continue.",
    "details.deleteConfirmButton": "Delete Draft",
    "details.actionFailedTitle": "Action failed",
    "details.actionFailedMessage":
      "The action could not be completed.",
    "details.loadErrorTitle": "Unable to load report",
    "details.loadErrorMessage": "Report could not be loaded.",
    "type.fire": "Fire",
    "type.smoke": "Smoke",
    "type.chemical": "Chemical",
    "type.other": "Other",
    "severity.low": "Low",
    "severity.medium": "Medium",
    "severity.high": "High",
    "severity.critical": "Critical",
    "timeline.draft": "Draft",
    "timeline.submitted": "Submitted",
    "timeline.ai": "AI assessed",
    "timeline.review": "Under review",
    "timeline.information": "Information needed",
    "timeline.verified": "Verified",
    "timeline.duplicate": "Matched",
    "timeline.rejected": "Rejected",
    "timeline.assigned": "Assigned",
    "timeline.responding": "Responding",
    "timeline.on_scene": "On scene",
    "timeline.contained": "Contained",
    "timeline.resolved": "Resolved",
    "timeline.cancelled": "Cancelled",
    "timeline.update": "Update",
  },

  fil: {
    "details.pageTitle": "Detalye ng Ulat",
    "details.back": "Bumalik",
    "details.loadFailureTitle": "Hindi makuha ang ulat",
    "details.loadFailureHelp":
      "Hindi ma-load ng BFP-Alert ang ulat na ito. Subukan muli upang makuha ang pinakabagong rekord.",
    "details.defaultTitle": "Ulat ng insidente",
    "details.draftDescription": "Burador na ulat",
    "details.bfpRequestEyebrow": "Kahilingan ng impormasyon",
    "details.bfpRequestTitle":
      "Humiling ang BFP ng karagdagang impormasyon",
    "details.responseLabel": "Iyong tugon",
    "details.responsePlaceholder":
      "Ibigay ang impormasyong hinihingi ng BFP...",
    "details.responseHelp":
      "Ibabalik ng iyong tugon ang ulat sa pila ng beripikasyon ng BFP.",
    "details.sending": "Ipinapadala...",
    "details.sendToBfp": "Ipadala sa BFP",
    "details.draftEyebrow": "Editor ng burador",
    "details.completeDraft": "Kumpletuhin ang iyong burador",
    "details.completeDraftHelp":
      "Suriin ang mga detalye bago isumite ang ulat sa BFP.",
    "details.type": "Uri",
    "details.severity": "Tindi",
    "details.description": "Paglalarawan",
    "details.descriptionPlaceholder": "Ilarawan ang insidente...",
    "details.draftLocation": "Lokasyon ng burador",
    "details.draftLocationHelp":
      "Kumpirmahin o baguhin kung saan nakita ang insidente.",
    "details.locationUnavailable": "Hindi available ang lokasyon",
    "details.barangay": "Barangay",
    "details.addressNotes": "Address / tala sa lokasyon",
    "details.draftSaveHelp":
      "Mananatiling burador ang ulat hanggang sa ito ay isumite.",
    "details.saving": "Sine-save...",
    "details.saveDraftChanges": "I-save ang Pagbabago",
    "details.summaryEyebrow": "Buod ng ulat",
    "details.reportInformation": "Impormasyon ng ulat",
    "details.reportInformationHelp":
      "Mahahalagang impormasyong kasama sa ulat.",
    "details.submitted": "Naisumite",
    "details.notProvided": "Hindi ibinigay",
    "details.evidence": "Ebidensya",
    "details.evidenceHelp":
      "Mga larawan o video na kalakip ng ulat.",
    "details.evidenceCount": "{count} file",
    "details.loadingEvidence": "Naglo-load ng ebidensya",
    "details.noEvidence": "Walang kalakip na ebidensya",
    "details.noEvidenceHelp":
      "Walang kasalukuyang larawan o video na kalakip ang ulat na ito.",
    "details.evidencePagination": "Paglipat ng pahina ng ebidensya",
    "details.locationEyebrow": "Sanggunian sa mapa",
    "details.reportedLocation": "Iniulat na lokasyon",
    "details.reportedLocationHelp":
      "Mga coordinate ng lokasyong naka-save sa ulat.",
    "details.loadingLocation": "Naglo-load ng lokasyon",
    "details.noLocation": "Walang available na lokasyon sa mapa",
    "details.noLocationHelp":
      "Walang valid na latitude at longitude coordinates ang ulat na ito sa kasalukuyan.",
    "details.activityHistory": "Kasaysayan ng aktibidad",
    "details.reportTimeline": "Timeline ng ulat",
    "details.timelineHelp":
      "Subaybayan ang bawat update ng ulat. Nauuna ang pinakabagong aktibidad.",
    "details.updateCount": "{count} update",
    "details.newestFirst": "Pinakabago muna",
    "details.loadingTimeline": "Naglo-load ng timeline",
    "details.latest": "Pinakabago",
    "details.noTimeline": "Wala pang update sa timeline",
    "details.noTimelineHelp":
      "Dito lalabas ang mga update mula sa pagsusuri at pagproseso ng BFP.",
    "details.timelinePagination": "Paglipat ng pahina ng timeline",
    "details.showingTimeline":
      "Ipinapakita ang update {start}–{end} sa {total}",
    "details.pageOf": "Pahina {page} ng {total}",
    "details.officialIncident":
      "May opisyal na rekord ng insidente ang ulat na ito.",
    "details.viewIncidentResponse": "Tingnan ang pagtugon",
    "details.readyToSubmit": "Mga aksyon sa burador",
    "details.readyToSubmitHelp":
      "Isumite ang ulat para sa pagsusuri ng BFP o permanenteng burahin ang burador.",
    "details.submitDraft": "Isumite ang Burador",
    "details.deleteDraft": "Burahin ang Burador",
    "details.notVerified": "Hindi beripikado ang ulat",
    "details.responseRequiredTitle": "Kailangan ng tugon",
    "details.responseRequiredMessage":
      "Ilagay ang impormasyong hinihingi ng BFP.",
    "details.draftUpdatedTitle": "Na-update ang burador",
    "details.draftUpdatedMessage":
      "Na-save ang mga pagbabago sa burador.",
    "details.draftUpdateErrorTitle":
      "Hindi ma-update ang burador",
    "details.draftUpdateErrorMessage":
      "Hindi ma-save ang mga pagbabago sa burador.",
    "details.informationSentTitle": "Naipadala ang impormasyon",
    "details.informationSentMessage":
      "Naibalik ang ulat sa pila ng pagsusuri ng BFP.",
    "details.informationErrorTitle":
      "Hindi maipadala ang impormasyon",
    "details.informationErrorMessage": "Subukan muli.",
    "details.submitConfirmTitle": "Isumite ang burador sa BFP?",
    "details.submitConfirmDescription":
      "Mapupunta ang ulat sa pila ng beripikasyon ng BFP at hindi na ito maituturing na hindi pa naisumiteng burador.",
    "details.submitConfirmButton": "Isumite ang Burador",
    "details.submittedTitle": "Naisumite ang burador",
    "details.submittedMessage":
      "Naisumite ang iyong ulat para sa beripikasyon ng BFP.",
    "details.deleteConfirmTitle": "Burahin ang burador na ito?",
    "details.deleteConfirmDescription":
      "Permanenteng buburahin ang burador at mga kalakip na ebidensya. I-type ang DELETE upang magpatuloy.",
    "details.deleteConfirmButton": "Burahin ang Burador",
    "details.actionFailedTitle": "Hindi nagawa ang aksyon",
    "details.actionFailedMessage":
      "Hindi makumpleto ang aksyon.",
    "details.loadErrorTitle": "Hindi ma-load ang ulat",
    "details.loadErrorMessage": "Hindi makuha ang ulat.",
    "type.fire": "Sunog",
    "type.smoke": "Usok",
    "type.chemical": "Kemikal",
    "type.other": "Iba pa",
    "severity.low": "Mababa",
    "severity.medium": "Katamtaman",
    "severity.high": "Mataas",
    "severity.critical": "Kritikal",
    "timeline.draft": "Burador",
    "timeline.submitted": "Naisumite",
    "timeline.ai": "Nasuri ng AI",
    "timeline.review": "Sinusuri",
    "timeline.information": "Kailangan ng impormasyon",
    "timeline.verified": "Beripikado",
    "timeline.duplicate": "Naitugma",
    "timeline.rejected": "Tinanggihan",
    "timeline.assigned": "Naitalaga",
    "timeline.responding": "Tumutugon",
    "timeline.on_scene": "Nasa lugar",
    "timeline.contained": "Nakontrol",
    "timeline.resolved": "Nalutas",
    "timeline.cancelled": "Kinansela",
    "timeline.update": "Update",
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

const report = ref(null);
const loading = ref(true);
const loadError = ref(false);
const busyAction = ref(null);
const confirmBusy = ref(false);
const additional = ref("");

const draftLocation = ref({
  lat: null,
  lng: null,
});

const draft = reactive({
  incident_type: "fire",
  severity_reported: "medium",
  description: "",
  barangay: "",
  address: "",
});

const mediaPage = ref(1);
const timelinePage = ref(1);

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const confirm = reactive({
  open: false,
  variant: "primary",
  title: "",
  description: "",
  confirmText: "Confirm",
  requireText: "",
  action: null,
});

const hasReportedCoordinates = computed(() => {
  const latitude =
    report.value?.location?.latitude ??
    report.value?.latitude;

  const longitude =
    report.value?.location?.longitude ??
    report.value?.longitude;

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
  if (!report.value || !hasReportedCoordinates.value) {
    return [];
  }

  const latitude =
    report.value.location?.latitude ??
    report.value.latitude;

  const longitude =
    report.value.location?.longitude ??
    report.value.longitude;

  return [
    {
      id: report.value.id,
      incident_number: report.value.reference_number,
      title: report.value.title,
      incident_type: report.value.incident_type,
      status: report.value.verification_status,
      location: {
        ...(report.value.location || {}),
        latitude: Number(latitude),
        longitude: Number(longitude),
      },
    },
  ];
});

const mediaItems = computed(() =>
  Array.isArray(report.value?.media)
    ? report.value.media
    : [],
);

const mediaTotalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(mediaItems.value.length / MEDIA_PER_PAGE),
  ),
);

const pagedMedia = computed(() => {
  const start = (mediaPage.value - 1) * MEDIA_PER_PAGE;

  return mediaItems.value.slice(
    start,
    start + MEDIA_PER_PAGE,
  );
});

const timelineEvents = computed(() =>
  [...(report.value?.status_history || [])].sort(
    (a, b) =>
      timelineTimestamp(b) - timelineTimestamp(a),
  ),
);

const timelineTotalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      timelineEvents.value.length / TIMELINE_PER_PAGE,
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

watch(mediaTotalPages, (total) => {
  if (mediaPage.value > total) {
    mediaPage.value = total;
  }
});

watch(timelineTotalPages, (total) => {
  if (timelinePage.value > total) {
    timelinePage.value = total;
  }
});

const timelineStatusAliases = {
  draft: "draft",
  pending: "submitted",
  submitted: "submitted",
  under_review: "review",
  reviewing: "review",
  needs_information: "information",
  information_requested: "information",
  verified: "verified",
  duplicate: "duplicate",
  rejected: "rejected",
  assigned: "assigned",
  responding: "responding",
  on_scene: "on_scene",
  contained: "contained",
  resolved: "resolved",
  cancelled: "cancelled",
};

function timelineTimestamp(event) {
  const value =
    event?.occurred_at ||
    event?.created_at ||
    event?.updated_at;

  const time = value
    ? new Date(value).getTime()
    : 0;

  return Number.isFinite(time) ? time : 0;
}

function timelineKind(event) {
  const text = `${
    event?.title || ""
  } ${event?.description || ""}`.toLowerCase();

  if (
    text.includes("ai visual assessment completed") ||
    text.includes("ai assessment completed")
  ) {
    return "ai";
  }

  const raw = String(event?.status || "")
    .toLowerCase()
    .trim();

  if (timelineStatusAliases[raw]) {
    return timelineStatusAliases[raw];
  }

  if (text.includes("resolve")) return "resolved";
  if (text.includes("contain")) return "contained";
  if (
    text.includes("on scene") ||
    text.includes("arriv")
  ) {
    return "on_scene";
  }
  if (text.includes("respond")) return "responding";
  if (text.includes("assign")) return "assigned";
  if (text.includes("reject")) return "rejected";
  if (
    text.includes("duplicate") ||
    text.includes("existing incident") ||
    text.includes("matched")
  ) {
    return "duplicate";
  }
  if (text.includes("verif")) return "verified";
  if (text.includes("information")) return "information";
  if (text.includes("review")) return "review";
  if (text.includes("draft")) return "draft";

  return "submitted";
}

function timelineLabel(event) {
  return t(`timeline.${timelineKind(event)}`);
}

function timelineTitle(event) {
  return event?.title || timelineLabel(event);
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
    assigned: UserCheck,
    responding: Truck,
    on_scene: MapPin,
    contained: Flame,
    resolved: CheckCircle2,
    cancelled: TriangleAlert,
  }[timelineKind(event)] || FileText;
}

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

  if (translated !== `status.${key}`) {
    return translated;
  }

  return humanize(value);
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

function incidentTypeLabel(value) {
  const key = String(value || "other").toLowerCase();
  const translated = t(`type.${key}`);

  return translated === `type.${key}`
    ? humanize(value)
    : translated;
}

function severityLabel(value) {
  const key = String(value || "medium").toLowerCase();
  const translated = t(`severity.${key}`);

  return translated === `severity.${key}`
    ? humanize(value)
    : translated;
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
  loadError.value = false;

  try {
    const data = await fetchMyReport(route.params.id);

    report.value = data.report;
    additional.value =
      report.value.additional_information || "";

    Object.assign(draft, {
      incident_type:
        report.value.incident_type || "fire",
      severity_reported:
        report.value.severity_reported || "medium",
      description: report.value.description || "",
      barangay:
        report.value.location?.barangay || "",
      address:
        report.value.location?.address || "",
    });

    draftLocation.value = {
      lat:
        report.value.location?.latitude ??
        null,
      lng:
        report.value.location?.longitude ??
        null,
    };

    mediaPage.value = 1;
    timelinePage.value = 1;
  } catch (error) {
    report.value = null;
    loadError.value = true;

    notify(
      "error",
      t("details.loadErrorTitle"),
      firstApiError(
        error,
        t("details.loadErrorMessage"),
      ),
    );
  } finally {
    loading.value = false;
  }
}

async function saveDraftChanges() {
  if (!report.value || busyAction.value) {
    return;
  }

  busyAction.value = "save-draft";

  try {
    const data = await updateCitizenReport(
      report.value.id,
      {
        ...draft,
        latitude: draftLocation.value.lat,
        longitude: draftLocation.value.lng,
      },
    );

    report.value = data.report;

    notify(
      "success",
      t("details.draftUpdatedTitle"),
      data.message ||
        t("details.draftUpdatedMessage"),
    );
  } catch (error) {
    notify(
      "error",
      t("details.draftUpdateErrorTitle"),
      firstApiError(
        error,
        t("details.draftUpdateErrorMessage"),
      ),
    );
  } finally {
    busyAction.value = null;
  }
}

async function respond() {
  if (!additional.value.trim()) {
    notify(
      "warning",
      t("details.responseRequiredTitle"),
      t("details.responseRequiredMessage"),
    );
    return;
  }

  if (!report.value || busyAction.value) {
    return;
  }

  busyAction.value = "respond";

  try {
    const data = await updateCitizenReport(
      report.value.id,
      {
        additional_information:
          additional.value,
      },
    );

    report.value = data.report;

    notify(
      "success",
      t("details.informationSentTitle"),
      data.message ||
        t("details.informationSentMessage"),
    );
  } catch (error) {
    notify(
      "error",
      t("details.informationErrorTitle"),
      firstApiError(
        error,
        t("details.informationErrorMessage"),
      ),
    );
  } finally {
    busyAction.value = null;
  }
}

function askSubmit() {
  Object.assign(confirm, {
    open: true,
    variant: "primary",
    title: t("details.submitConfirmTitle"),
    description: t(
      "details.submitConfirmDescription",
    ),
    confirmText: t(
      "details.submitConfirmButton",
    ),
    requireText: "",
    action: async () => {
      const data = await submitDraft(
        report.value.id,
      );

      report.value = data.report;

      notify(
        "success",
        t("details.submittedTitle"),
        data.message ||
          t("details.submittedMessage"),
      );
    },
  });
}

function askDelete() {
  Object.assign(confirm, {
    open: true,
    variant: "danger",
    title: t("details.deleteConfirmTitle"),
    description: t(
      "details.deleteConfirmDescription",
    ),
    confirmText: t(
      "details.deleteConfirmButton",
    ),
    requireText: "DELETE",
    action: async () => {
      await deleteDraft(report.value.id);
      await router.push("/citizen/my-reports");
    },
  });
}

async function runConfirm({ close } = {}) {
  if (!confirm.action || confirmBusy.value) {
    return;
  }

  confirmBusy.value = true;

  try {
    await confirm.action();

    close?.();
    confirm.open = false;
  } catch (error) {
    notify(
      "error",
      t("details.actionFailedTitle"),
      firstApiError(
        error,
        t("details.actionFailedMessage"),
      ),
    );
  } finally {
    confirmBusy.value = false;
  }
}

onMounted(load);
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
  padding: 1.4rem clamp(1rem, 2.4vw, 1.65rem) 2.5rem;
}

.back,
.primary,
.danger,
.secondary-btn,
.page-btn,
.mini-pagination button {
  font: inherit;
}

.back {
  display: inline-flex;
  min-height: 2.4rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.5rem 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.hero,
.card,
.request,
.rejected,
.draft-actions,
.load-failure {
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 1rem;
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.95rem;
  padding: 1.05rem;
}

.hero-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.75rem;
}

.hero-icon,
.section-icon,
.request-icon,
.rejected-icon,
.load-failure-icon,
.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.hero-icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.9rem;
}

.hero-copy {
  min-width: 0;
}

.ref,
.section-eyebrow,
.timeline-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.ref {
  letter-spacing: 0.035em;
  overflow-wrap: anywhere;
}

.hero h2 {
  margin: 0.18rem 0 0.28rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.hero p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.status-pill {
  display: inline-flex;
  max-width: 11rem;
  min-height: 1.85rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.32rem 0.58rem;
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

.request {
  display: flex;
  gap: 0.72rem;
  margin-bottom: 0.95rem;
  padding: 1rem;
  border-color: rgba(37, 99, 235, 0.25);
  background: rgba(37, 99, 235, 0.055);
}

.request-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 0.76rem;
  background: rgba(37, 99, 235, 0.1);
  color: #2563eb;
}

.request-content {
  min-width: 0;
  flex: 1;
}

.request h3 {
  margin: 0.1rem 0 0.2rem;
  font-size: var(--bfp-font-section);
}

.request p,
.rejected p,
.draft-actions p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.request-field {
  margin-top: 0.7rem;
}

.request-actions,
.draft-save-row,
.draft-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.request-actions {
  margin-top: 0.6rem;
}

.helper {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  min-width: 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.card {
  padding: 1rem;
}

.draft-editor {
  margin-bottom: 0.95rem;
}

.section-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.8rem;
}

.section-heading > div:last-child {
  min-width: 0;
}

.section-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 0.75rem;
}

.section-heading h3 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.section-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.edit-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 240px), 1fr)
    );
  gap: 0.65rem;
}

.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.32rem;
}

.field-label {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.field input,
.field select,
.field textarea {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  outline: 0;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.field textarea {
  resize: vertical;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  border-color: rgba(255, 68, 68, 0.55);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.top-gap {
  margin-top: 0.7rem;
}

.draft-location-block {
  min-width: 0;
  margin-top: 0.8rem;
  padding: 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
}

.subsection-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  min-width: 0;
}

.subsection-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
}

.subsection-title > div {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.subsection-title strong {
  font-size: var(--bfp-font-label);
}

.subsection-title small {
  margin-top: 0.08rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.subsection-count {
  display: inline-flex;
  min-width: 4.2rem;
  min-height: 1.8rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.28rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 780;
}

.draft-save-row {
  margin-top: 0.8rem;
  padding-top: 0.7rem;
  border-top: 1px solid var(--border-light);
}

.primary,
.danger,
.secondary-btn {
  display: inline-flex;
  min-height: 2.4rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.5rem 0.72rem;
  border-radius: 0.62rem;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.primary {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.danger {
  border: 1px solid #dc2626;
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.secondary-btn {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.primary:disabled,
.danger:disabled,
.secondary-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.details-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 390px), 1fr)
    );
  gap: 0.95rem;
  min-width: 0;
  margin-bottom: 0.95rem;
}

.info-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 190px), 1fr)
    );
  gap: 0.6rem;
  margin: 0;
}

.info-grid > div {
  min-width: 0;
  padding: 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
}

dt {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

dd {
  min-width: 0;
  margin: 0.2rem 0 0;
  font-size: var(--bfp-font-label);
  font-weight: 760;
  overflow-wrap: anywhere;
}

.evidence-section {
  margin-top: 0.85rem;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border-light);
}

.media-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 150px), 1fr)
    );
  gap: 0.5rem;
  min-height: 7rem;
  margin-top: 0.65rem;
}

.media-grid :deep(.secure-media) {
  width: 100%;
  min-width: 0;
  height: 100%;
}

.media-slot {
  position: relative;
  display: grid;
  min-height: 7rem;
  place-items: center;
  overflow: hidden;
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.media-slot > svg {
  position: relative;
  z-index: 1;
}

.media-loading {
  position: absolute !important;
  inset: 0;
  width: 100%;
  height: 100%;
  border-radius: 0.68rem !important;
}

.media-empty {
  display: flex;
  min-height: 7rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 0.65rem;
  padding: 0.8rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.media-empty strong {
  margin-top: 0.3rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.media-empty p {
  margin: 0.16rem 0 0;
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.mini-pagination {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.45rem;
  margin-top: 0.55rem;
}

.mini-pagination span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.mini-pagination button {
  display: inline-grid;
  width: 2.1rem;
  height: 2.1rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
}

.mini-pagination button:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.location-card {
  min-width: 0;
}

.report-map-wrap {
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

/*
  Important: do not force the Leaflet height from this page.
  IncidentMap.vue owns its own rendered map height.
*/
.report-map-wrap :deep(.map-container),
.report-map-wrap :deep(.incident-map),
.report-map-wrap :deep(.map-wrapper) {
  min-width: 0;
  width: 100%;
}

.map-loading-shell {
  position: relative;
  display: grid;
  width: 100%;
  height: 22rem;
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
  min-height: 14rem;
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
  max-width: 420px;
  margin: 0.2rem 0 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.timeline-card {
  min-width: 0;
  margin-bottom: 0.95rem;
  overflow: hidden;
}

.timeline-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.timeline-heading {
  margin-bottom: 0;
}

.timeline-meta {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.timeline-count,
.sort-pill,
.latest-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.timeline-count {
  min-height: 1.9rem;
  padding: 0.34rem 0.58rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.sort-pill {
  min-height: 1.9rem;
  padding: 0.34rem 0.58rem;
  border: 1px solid rgba(255, 68, 68, 0.22);
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
}

.timeline {
  display: flex;
  min-height: 22rem;
  flex-direction: column;
  gap: 0.72rem;
}

.timeline-row {
  display: grid;
  grid-template-columns: 3rem minmax(0, 1fr);
  gap: 0.72rem;
  align-items: stretch;
  min-width: 0;
}

.spine {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.timeline-marker {
  position: relative;
  z-index: 1;
  display: grid;
  width: 2.5rem;
  height: 2.5rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  box-shadow: var(--shadow-sm);
}

.timeline-line {
  width: 2px;
  min-height: 1.8rem;
  flex: 1;
  margin-top: 0.3rem;
  border-radius: 99px;
  background: var(--border-light);
}

.timeline-event-card {
  min-width: 0;
  padding: 0.82rem 0.9rem;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
  box-shadow: var(--shadow-sm);
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.timeline-event-card:hover {
  transform: translateY(-1px);
  box-shadow: var(--shadow-md);
}

.timeline-event-card.latest {
  border-color: rgba(255, 68, 68, 0.28);
  background:
    linear-gradient(
      135deg,
      rgba(255, 68, 68, 0.055),
      var(--bg-primary) 42%
    );
}

.event-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.event-title-wrap {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
  flex-wrap: wrap;
}

.event-title-wrap h4 {
  min-width: 0;
  margin: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.event-top time {
  flex-shrink: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  white-space: nowrap;
}

.timeline-event-card p {
  margin: 0.48rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
  overflow-wrap: anywhere;
}

.timeline-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.24rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  line-height: 1.2;
}

.latest-pill {
  padding: 0.24rem 0.5rem;
  background: #ff4444;
  color: #fff;
}

.timeline-marker.draft,
.timeline-badge.draft {
  color: #64748b;
  border-color: rgba(100, 116, 139, 0.3);
  background: rgba(100, 116, 139, 0.1);
}

.timeline-marker.submitted,
.timeline-badge.submitted {
  color: #d97706;
  border-color: rgba(217, 119, 6, 0.3);
  background: rgba(217, 119, 6, 0.1);
}

.timeline-marker.review,
.timeline-badge.review,
.timeline-marker.contained,
.timeline-badge.contained {
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.3);
  background: rgba(37, 99, 235, 0.1);
}

.timeline-marker.information,
.timeline-badge.information,
.timeline-marker.ai,
.timeline-badge.ai {
  color: #7c3aed;
  border-color: rgba(124, 58, 237, 0.3);
  background: rgba(124, 58, 237, 0.1);
}

.timeline-marker.verified,
.timeline-badge.verified {
  color: #059669;
  border-color: rgba(5, 150, 105, 0.3);
  background: rgba(5, 150, 105, 0.1);
}

.timeline-marker.duplicate,
.timeline-badge.duplicate {
  color: #0891b2;
  border-color: rgba(8, 145, 178, 0.3);
  background: rgba(8, 145, 178, 0.1);
}

.timeline-marker.rejected,
.timeline-badge.rejected,
.timeline-marker.cancelled,
.timeline-badge.cancelled {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.3);
  background: rgba(220, 38, 38, 0.1);
}

.timeline-marker.assigned,
.timeline-badge.assigned {
  color: #ca8a04;
  border-color: rgba(202, 138, 4, 0.3);
  background: rgba(202, 138, 4, 0.1);
}

.timeline-marker.responding,
.timeline-badge.responding,
.timeline-marker.on_scene,
.timeline-badge.on_scene {
  color: #ea580c;
  border-color: rgba(234, 88, 12, 0.3);
  background: rgba(234, 88, 12, 0.1);
}

.timeline-marker.resolved,
.timeline-badge.resolved {
  color: #16a34a;
  border-color: rgba(22, 163, 74, 0.3);
  background: rgba(22, 163, 74, 0.1);
}

.timeline-empty {
  display: flex;
  min-height: 18rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.3rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.timeline-empty h4 {
  margin: 0.5rem 0 0.18rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.timeline-empty p {
  max-width: 500px;
  margin: 0;
  font-size: var(--bfp-font-secondary);
}

.timeline-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: 0.8rem;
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

.incident-link-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  min-width: 0;
  margin-top: 0.85rem;
  padding: 0.78rem 0.85rem;
  border: 1px solid rgba(255, 68, 68, 0.22);
  border-radius: 0.72rem;
  background: rgba(255, 68, 68, 0.055);
  text-decoration: none;
}

.incident-link-card span,
.incident-link-card strong {
  display: inline-flex;
  align-items: center;
  gap: 0.38rem;
  min-width: 0;
}

.incident-link-card span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
}

.incident-link-card strong {
  flex-shrink: 0;
  color: #ff4444;
  font-size: var(--bfp-font-label);
}

.draft-actions {
  margin-bottom: 0.95rem;
  padding: 0.9rem 1rem;
}

.draft-actions > div:first-child {
  min-width: 0;
}

.draft-actions strong {
  font-size: var(--bfp-font-label);
}

.draft-action-buttons {
  display: flex;
  gap: 0.5rem;
  flex-shrink: 0;
}

.rejected {
  display: flex;
  gap: 0.65rem;
  padding: 0.9rem;
  border-color: rgba(220, 38, 38, 0.25);
  background: rgba(220, 38, 38, 0.05);
}

.rejected-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.rejected strong {
  font-size: var(--bfp-font-label);
}

.load-failure {
  display: flex;
  min-height: 28rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  text-align: center;
}

.load-failure-icon {
  width: 4rem;
  height: 4rem;
  border-radius: 1.1rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.load-failure h2 {
  margin: 0.7rem 0 0.25rem;
  font-size: var(--bfp-font-subtitle);
}

.load-failure p {
  max-width: 520px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.load-failure .secondary-btn {
  margin-top: 0.75rem;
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
  animation: reportShimmer 1.2s infinite;
}

.ref-loading {
  width: 8.5rem;
  height: 0.6rem;
}

.title-loading {
  width: min(28rem, 74%);
  height: 1.6rem;
  margin-top: 0.4rem;
}

.description-loading {
  width: min(38rem, 88%);
  height: 0.72rem;
  margin-top: 0.4rem;
}

.status-loading {
  width: 5.7rem;
  height: 1.85rem;
  border-radius: 999px;
}

.info-loading {
  width: 65%;
  height: 0.82rem;
}

.info-loading.wide {
  width: 84%;
}

.count-loading {
  width: 2.8rem;
  height: 0.62rem;
}

.timeline-count-loading {
  width: 3.2rem;
  height: 0.62rem;
}

.loading-marker {
  background: var(--bg-primary);
}

.marker-loading {
  width: 1.1rem;
  height: 1.1rem;
  border-radius: 0.35rem;
}

.loading-event-title {
  min-width: 55%;
}

.timeline-title-loading {
  width: 10rem;
  height: 0.78rem;
}

.timeline-badge-loading {
  width: 4.8rem;
  height: 1.45rem;
  border-radius: 999px;
}

.timeline-time-loading {
  width: 6.5rem;
  height: 0.62rem;
}

.timeline-copy-loading {
  width: 84%;
  height: 0.65rem;
  margin-top: 0.5rem;
}

.timeline-copy-loading.short {
  width: 55%;
  margin-top: 0.32rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 1rem;
}

.compact-ui .hero,
.compact-ui .card,
.compact-ui .request {
  padding: 0.78rem;
}

.compact-ui .timeline-event-card {
  padding: 0.68rem 0.75rem;
}

.compact-ui .timeline {
  min-height: 20rem;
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

@keyframes reportShimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 820px) {
  .hero,
  .timeline-header,
  .draft-actions {
    align-items: flex-start;
    flex-direction: column;
  }

  .status-pill {
    align-self: flex-start;
  }

  .timeline-meta {
    justify-content: flex-start;
  }

  .draft-action-buttons {
    width: 100%;
  }
}

@media (max-width: 680px) {
  .content {
    padding: 1rem 1rem 2rem;
  }

  .request-actions,
  .draft-save-row,
  .subsection-head,
  .timeline-pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .primary,
  .danger {
    width: 100%;
  }

  .draft-action-buttons {
    flex-direction: column;
  }

  .page-controls {
    width: 100%;
  }

  .page-btn {
    flex: 1;
  }

  .incident-link-card {
    align-items: flex-start;
    flex-direction: column;
  }

  .incident-link-card strong {
    flex-shrink: 1;
  }
}

@media (max-width: 520px) {
  .hero-main,
  .section-heading {
    align-items: flex-start;
  }

  .event-top {
    flex-direction: column;
  }

  .event-top time {
    white-space: normal;
  }

  .timeline-row {
    grid-template-columns: 2.6rem minmax(0, 1fr);
    gap: 0.55rem;
  }

  .timeline-marker {
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 0.68rem;
  }

  .map-loading-shell {
    height: 18rem;
  }

  .media-grid {
    grid-template-columns: 1fr;
  }

  .media-slot {
    height: 11rem;
  }
}
</style>
