<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="manual-report-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('manual.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            type="button"
            class="header-btn secondary"
            @click="router.back()"
          >
            <ArrowLeft :size="16" />
            <span>{{ t("manual.back") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="intro-card">
          <div class="intro-main">
            <span class="intro-icon tone-red">
              <RadioTower :size="23" />
            </span>

            <div>
              <span class="eyebrow">{{ t("manual.portalLabel") }}</span>
              <h1>{{ t("manual.heroTitle") }}</h1>
              <p>{{ t("manual.heroHelp") }}</p>
            </div>
          </div>

          <div class="workflow-note">
            <ShieldCheck :size="18" />
            <div>
              <strong>{{ t("manual.workflowTitle") }}</strong>
              <span>{{ t("manual.workflowHelp") }}</span>
            </div>
          </div>
        </section>

        <section class="connectivity-card" :class="{ offline: !online }">
          <span class="connectivity-icon">
            <Wifi v-if="online" :size="18" />
            <WifiOff v-else :size="18" />
          </span>

          <div class="connectivity-copy">
            <strong>
              {{ online ? t("manual.onlineTitle") : t("manual.offlineTitle") }}
            </strong>
            <span>
              {{
                online
                  ? savedOnDeviceAt
                    ? t("manual.savedOnDevice")
                    : t("manual.onlineHelp")
                  : t("manual.offlineHelp")
              }}
            </span>
          </div>

          <button
            type="button"
            class="save-device-btn"
            :disabled="draftBusy || busy"
            @click="saveDraft"
          >
            <HardDriveDownload :size="15" />
            {{ draftBusy ? t("manual.savingDraft") : t("manual.saveDraft") }}
          </button>
        </section>

        <PendingReportUploads kind="bfp_manual" />

        <form class="manual-form" @submit.prevent="askSubmit">
          <section class="form-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <span class="section-icon tone-blue">
                  <RadioTower :size="19" />
                </span>

                <div>
                  <span class="section-eyebrow">{{
                    t("manual.stepSource")
                  }}</span>
                  <h2>{{ t("manual.sourceTitle") }}</h2>
                  <p>{{ t("manual.sourceHelp") }}</p>
                </div>
              </div>

              <span class="required-note">{{
                t("manual.requiredFields")
              }}</span>
            </div>

            <div class="field-grid">
              <label class="field">
                <span class="field-label">
                  {{ t("manual.source") }} <em>*</em>
                </span>
                <select v-model="form.source" required>
                  <option value="911">{{ t("source.911") }}</option>
                  <option value="station_call">
                    {{ t("source.station_call") }}
                  </option>
                  <option value="radio">{{ t("source.radio") }}</option>
                  <option value="walk_in">{{ t("source.walk_in") }}</option>
                  <option value="barangay_official">
                    {{ t("source.barangay_official") }}
                  </option>
                  <option value="agency">{{ t("source.agency") }}</option>
                  <option value="bfp_manual">
                    {{ t("source.bfp_manual") }}
                  </option>
                </select>
              </label>

              <label class="field">
                <span class="field-label">{{ t("manual.originalTime") }}</span>
                <input
                  v-model="form.original_reported_at"
                  type="datetime-local"
                />
                <small class="field-help">{{
                  t("manual.originalTimeHelp")
                }}</small>
              </label>

              <label class="field">
                <span class="field-label">{{ t("manual.reporterName") }}</span>
                <input
                  v-model.trim="form.reporter_name"
                  type="text"
                  maxlength="255"
                  :placeholder="t('manual.reporterNamePlaceholder')"
                />
              </label>

              <label class="field">
                <span class="field-label">{{ t("manual.reporterPhone") }}</span>
                <input
                  v-model.trim="form.reporter_phone"
                  type="tel"
                  maxlength="40"
                  :placeholder="t('manual.reporterPhonePlaceholder')"
                />
              </label>

              <label class="field full-width">
                <span class="field-label">{{ t("manual.reporterEmail") }}</span>
                <input
                  v-model.trim="form.reporter_email"
                  type="email"
                  maxlength="255"
                  :placeholder="t('manual.reporterEmailPlaceholder')"
                />
              </label>
            </div>
          </section>

          <section class="form-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <span class="section-icon tone-red">
                  <Flame :size="19" />
                </span>

                <div>
                  <span class="section-eyebrow">{{
                    t("manual.stepIncident")
                  }}</span>
                  <h2>{{ t("manual.incidentTitle") }}</h2>
                  <p>{{ t("manual.incidentHelp") }}</p>
                </div>
              </div>
            </div>

            <div class="field-grid">
              <label class="field">
                <span class="field-label">
                  {{ t("manual.incidentType") }} <em>*</em>
                </span>
                <select v-model="form.incident_type" required>
                  <option value="fire">{{ t("incident.fire") }}</option>
                  <option value="smoke">{{ t("incident.smoke") }}</option>
                  <option value="chemical">{{ t("incident.chemical") }}</option>
                  <option value="other">{{ t("incident.other") }}</option>
                </select>
              </label>

              <label class="field">
                <span class="field-label">
                  {{ t("manual.severity") }} <em>*</em>
                </span>
                <select v-model="form.severity_reported" required>
                  <option value="low">{{ t("severity.low") }}</option>
                  <option value="medium">{{ t("severity.medium") }}</option>
                  <option value="high">{{ t("severity.high") }}</option>
                  <option value="critical">{{ t("severity.critical") }}</option>
                </select>
              </label>

              <label class="field full-width">
                <span class="field-label">{{ t("manual.shortTitle") }}</span>
                <input
                  v-model.trim="form.title"
                  type="text"
                  maxlength="255"
                  :placeholder="t('manual.shortTitlePlaceholder')"
                />
              </label>

              <label class="field full-width">
                <span class="field-label">
                  {{ t("manual.description") }} <em>*</em>
                </span>
                <textarea
                  v-model.trim="form.description"
                  rows="5"
                  maxlength="4000"
                  :placeholder="t('manual.descriptionPlaceholder')"
                  required
                ></textarea>

                <div class="field-footer">
                  <small class="field-help">{{
                    t("manual.descriptionHelp")
                  }}</small>
                  <small class="character-count">
                    {{ form.description.length }}/4000
                  </small>
                </div>
              </label>
            </div>

            <div class="risk-section" :class="{ active: form.people_at_risk }">
              <label class="risk-card">
                <input v-model="form.people_at_risk" type="checkbox" />
                <span class="risk-check">
                  <Check v-if="form.people_at_risk" :size="14" />
                </span>

                <span class="risk-icon">
                  <UsersRound :size="18" />
                </span>

                <span class="risk-copy">
                  <strong>{{ t("manual.peopleAtRisk") }}</strong>
                  <small>{{ t("manual.peopleAtRiskHelp") }}</small>
                </span>
              </label>

              <div v-if="form.people_at_risk" class="risk-details">
                <label class="field">
                  <span class="field-label">{{ t("manual.riskDetails") }}</span>
                  <textarea
                    v-model.trim="form.people_at_risk_details"
                    rows="3"
                    maxlength="500"
                    :placeholder="t('manual.riskDetailsPlaceholder')"
                  ></textarea>
                </label>
              </div>
            </div>
          </section>

          <section class="form-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <span class="section-icon tone-green">
                  <MapPinned :size="19" />
                </span>

                <div>
                  <span class="section-eyebrow">{{
                    t("manual.stepLocation")
                  }}</span>
                  <h2>{{ t("manual.locationTitle") }}</h2>
                  <p>{{ t("manual.locationHelp") }}</p>
                </div>
              </div>

              <span
                class="location-state"
                :class="{ captured: hasReportLocation }"
              >
                <MapPin :size="13" />
                {{
                  hasLocation
                    ? t("manual.locationSelected")
                    : hasAdministrativeLocation
                      ? t("manual.areaSelected")
                      : t("manual.locationRequired")
                }}
              </span>
            </div>

            <div class="bfp-location-note" :class="{ offline: !online }">
              <Crosshair v-if="online" :size="18" />
              <WifiOff v-else :size="18" />
              <div>
                <strong>
                  {{
                    online
                      ? t("manual.pinInstructionTitle")
                      : t("manual.offlineLocationTitle")
                  }}
                </strong>
                <span>
                  {{
                    online
                      ? t("manual.pinInstructionHelp")
                      : t("manual.offlineLocationHelp")
                  }}
                </span>
              </div>
            </div>

            <div v-if="online" class="picker-shell">
              <IncidentLocationPicker
                v-model="location"
                :locale="locale"
                :show-current-location="false"
              />
            </div>

            <div v-else class="offline-map-placeholder">
              <MapPinned :size="24" />
              <div>
                <strong>{{ t("manual.mapNeedsInternet") }}</strong>
                <span>{{ t("manual.mapNeedsInternetHelp") }}</span>
              </div>
            </div>

            <div v-if="hasLocation" class="coordinate-grid">
              <div>
                <span>{{ t("manual.latitude") }}</span>
                <strong>{{ Number(location.lat).toFixed(6) }}</strong>
              </div>
              <div>
                <span>{{ t("manual.longitude") }}</span>
                <strong>{{ Number(location.lng).toFixed(6) }}</strong>
              </div>
            </div>

            <div class="offline-location-shell">
              <OfflineLocationSelector
                :locale="locale"
                v-model:province="form.province"
                v-model:municipality="form.municipality_city"
                v-model:municipality-code="form.municipality_psgc_code"
                v-model:barangay="form.barangay"
                v-model:barangay-code="form.barangay_psgc_code"
                v-model:landmark="form.landmark"
                v-model:address="form.address"
              />
            </div>
          </section>

          <section class="form-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <span class="section-icon tone-purple">
                  <Paperclip :size="19" />
                </span>

                <div>
                  <span class="section-eyebrow">{{
                    t("manual.stepEvidence")
                  }}</span>
                  <h2>{{ t("manual.evidenceTitle") }}</h2>
                  <p>{{ t("manual.evidenceHelp") }}</p>
                </div>
              </div>

              <span class="file-count">
                {{ t("manual.fileCount", { count: form.media.length }) }}
              </span>
            </div>

            <label
              class="upload-zone"
              :class="{ disabled: form.media.length >= MAX_FILES }"
            >
              <span class="upload-icon">
                <UploadCloud :size="21" />
              </span>

              <strong>
                {{
                  form.media.length >= MAX_FILES
                    ? t("manual.uploadLimitReached")
                    : t("manual.uploadTitle")
                }}
              </strong>
              <span>{{ t("manual.uploadHelp") }}</span>
              <small>{{ t("manual.uploadLimits") }}</small>

              <input
                :key="fileInputKey"
                type="file"
                multiple
                accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                :disabled="form.media.length >= MAX_FILES"
                @change="chooseFiles"
              />
            </label>

            <div v-if="form.media.length" class="evidence-list">
              <article
                v-for="(file, index) in form.media"
                :key="fileSignature(file)"
                class="evidence-row"
              >
                <span class="evidence-icon">
                  <Video v-if="file.type.startsWith('video/')" :size="18" />
                  <ImageIcon v-else :size="18" />
                </span>

                <div class="evidence-copy">
                  <strong :title="file.name">{{ file.name }}</strong>
                  <small>{{ formatFileSize(file.size) }}</small>
                </div>

                <button
                  type="button"
                  class="remove-file"
                  :aria-label="t('manual.removeEvidence')"
                  @click="removeFile(index)"
                >
                  <Trash2 :size="15" />
                  <span>{{ t("manual.remove") }}</span>
                </button>
              </article>
            </div>
          </section>

          <section class="submission-card">
            <div class="submission-copy">
              <span class="submission-icon">
                <ClipboardCheck :size="19" />
              </span>

              <div>
                <strong>{{ t("manual.submitTitle") }}</strong>
                <p>{{ t("manual.submitHelp") }}</p>
              </div>
            </div>

            <div class="actions">
              <button
                type="button"
                class="btn secondary"
                :disabled="busy"
                @click="router.back()"
              >
                {{ t("manual.cancel") }}
              </button>

              <button
                type="button"
                class="btn secondary save-local"
                :disabled="busy || draftBusy"
                @click="saveDraft"
              >
                <HardDriveDownload :size="16" />
                {{
                  draftBusy ? t("manual.savingDraft") : t("manual.saveDraft")
                }}
              </button>

              <button type="submit" class="btn primary" :disabled="busy">
                <LoaderCircle v-if="busy" :size="16" class="spinning" />
                <Save v-else :size="16" />
                {{ busy ? t("manual.encoding") : t("manual.addToQueue") }}
              </button>
            </div>
          </section>
        </form>
      </main>

      <ConfirmationModal
        v-model="confirm"
        variant="primary"
        :title="t('manual.confirmTitle')"
        :description="t('manual.confirmHelp')"
        :confirm-text="t('manual.confirmButton')"
        :cancel-text="t('manual.cancel')"
        :loading="busy"
        :close-on-confirm="false"
        @confirm="submit"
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
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import {
  ArrowLeft,
  Check,
  ClipboardCheck,
  CloudUpload,
  Crosshair,
  Flame,
  HardDriveDownload,
  Image as ImageIcon,
  LoaderCircle,
  MapPin,
  MapPinned,
  Paperclip,
  RadioTower,
  Save,
  ShieldCheck,
  Trash2,
  UploadCloud,
  UsersRound,
  Video,
  Wifi,
  WifiOff,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentLocationPicker from "../components/IncidentLocationPicker.vue";
import OfflineLocationSelector from "../components/OfflineLocationSelector.vue";
import PendingReportUploads from "../components/PendingReportUploads.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useConnectivity } from "../composables/useConnectivity";
import { useAuth } from "../composables/useAuth";
import { useOfflineReportForm } from "../composables/useOfflineReportForm";
import { createManualReport } from "../services/reports";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const MAX_FILES = 5;
const MAX_FILE_SIZE = 25 * 1024 * 1024;
const ACCEPTED_TYPES = new Set([
  "image/jpeg",
  "image/png",
  "image/webp",
  "video/mp4",
  "video/webm",
  "video/quicktime",
]);

const messages = {
  en: {
    "manual.pageTitle": "Encode External Report",
    "manual.back": "Back",
    "manual.portalLabel": "BFP external reporting",
    "manual.heroTitle": "Record an emergency received outside BFP-Alert",
    "manual.heroHelp":
      "Encode information received through 911, station calls, radio, walk-ins, barangay officials, agencies, or direct BFP observation.",
    "manual.workflowTitle": "Verification still required",
    "manual.workflowHelp":
      "Encoding records the report and places it in the provincial verification queue. It does not automatically dispatch responders.",
    "manual.onlineTitle": "Online · synchronization available",
    "manual.onlineHelp":
      "Progress is protected on this device while you encode the report.",
    "manual.offlineTitle": "Offline mode · report stays on this device",
    "manual.offlineHelp":
      "You can continue encoding. The report has not reached the BFP-Alert server and will synchronize when connectivity returns.",
    "manual.savedOnDevice": "The latest changes are saved on this device.",
    "manual.saveDraft": "Save on Device",
    "manual.savingDraft": "Saving...",
    "manual.draftSavedTitle": "External report saved on device",
    "manual.draftSavedHelp":
      "This is a private device draft and has not been added to the verification queue yet.",
    "manual.queuedTitle": "External report queued for upload",
    "manual.queuedHelp":
      "The report is stored on this device and has not reached the BFP-Alert server yet. It will retry automatically when internet returns.",

    "manual.stepSource": "Step 1 · Source",
    "manual.sourceTitle": "How the report reached BFP",
    "manual.sourceHelp":
      "Record the original source and caller details when they are available.",
    "manual.requiredFields": "Required fields",
    "manual.source": "Report source",
    "manual.originalTime": "Original report time",
    "manual.originalTimeHelp":
      "Use the time the caller or source originally reported the emergency.",
    "manual.reporterName": "Reporter / caller name",
    "manual.reporterNamePlaceholder": "Optional name",
    "manual.reporterPhone": "Contact number",
    "manual.reporterPhonePlaceholder": "Optional phone number",
    "manual.reporterEmail": "Email address",
    "manual.reporterEmailPlaceholder": "Optional email address",

    "manual.stepIncident": "Step 2 · Incident",
    "manual.incidentTitle": "Incident details",
    "manual.incidentHelp":
      "Enter only information received or directly observed by BFP.",
    "manual.incidentType": "Incident type",
    "manual.severity": "Reported severity",
    "manual.shortTitle": "Short title",
    "manual.shortTitlePlaceholder":
      "Example: House fire reported near public market",
    "manual.description": "Description",
    "manual.descriptionPlaceholder":
      "Describe the fire, smoke, hazards, structures involved, caller observations, or other important details...",
    "manual.descriptionHelp": "Use at least 10 characters.",
    "manual.peopleAtRisk":
      "People may be trapped, injured, or at immediate risk",
    "manual.peopleAtRiskHelp":
      "Mark this only when the source gave a reasonable basis for the information.",
    "manual.riskDetails": "People-at-risk details",
    "manual.riskDetailsPlaceholder":
      "Example: Caller reports two people may still be inside",

    "manual.stepLocation": "Step 3 · Location",
    "manual.locationTitle": "Pin the reported incident location",
    "manual.locationHelp":
      "The BFP encoder's current device location is not used. Place the fire pin where the incident was reported to be.",
    "manual.locationSelected": "Map pin selected",
    "manual.areaSelected": "Area selected",
    "manual.locationRequired": "Location required",
    "manual.pinInstructionTitle": "Click or drag the fire pin",
    "manual.pinInstructionHelp":
      "Click the map to place the reported incident location, then drag the red fire pin if you need to fine-tune it.",
    "manual.offlineLocationTitle": "Offline location entry",
    "manual.offlineLocationHelp":
      "The online map is unavailable. Select the municipality/city and barangay so the report can still be queued and synchronized later.",
    "manual.mapNeedsInternet": "Map tiles need an internet connection",
    "manual.mapNeedsInternetHelp":
      "Use the offline-ready municipality and barangay fields below. The location will be marked as approximate until coordinates are available.",
    "manual.latitude": "Latitude",
    "manual.longitude": "Longitude",
    "manual.barangay": "Barangay",
    "manual.barangayPlaceholder": "Barangay of the reported incident",
    "manual.landmark": "Nearby landmark",
    "manual.landmarkPlaceholder":
      "School, market, bridge, store, or other landmark",
    "manual.address": "Address / location description",
    "manual.addressPlaceholder":
      "Sitio, street, building, house, or useful location details",
    "manual.addressHelp":
      "Use location details from the caller/source to help responders identify the pinned area.",

    "manual.stepEvidence": "Step 4 · Evidence",
    "manual.evidenceTitle": "Attach evidence received by BFP",
    "manual.evidenceHelp":
      "Add photos or videos supplied through the external report source when available.",
    "manual.fileCount": "{count}/5 files",
    "manual.uploadTitle": "Add photo or video evidence",
    "manual.uploadHelp": "Click to choose files received by BFP",
    "manual.uploadLimits":
      "Up to 5 files · 25 MB each · JPG, PNG, WEBP, MP4, WEBM, MOV",
    "manual.uploadLimitReached": "Evidence limit reached",
    "manual.remove": "Remove",
    "manual.removeEvidence": "Remove evidence",
    "manual.invalidFileTitle": "Some files were not added",
    "manual.invalidFileType":
      "Only supported image and video evidence can be uploaded.",
    "manual.fileTooLarge": "Each evidence file must be 25 MB or smaller.",
    "manual.tooManyFiles": "A report can contain up to 5 evidence files.",

    "manual.submitTitle": "Ready for verification queue",
    "manual.submitHelp":
      "Check the source, incident details, and pinned location before encoding.",
    "manual.cancel": "Cancel",
    "manual.encoding": "Encoding...",
    "manual.addToQueue": "Add to Verification Queue",
    "manual.confirmTitle": "Add this external report?",
    "manual.confirmHelp":
      "The report will be recorded in BFP-Alert and added to the verification queue. It will not automatically dispatch units.",
    "manual.confirmButton": "Encode Report",

    "manual.descriptionErrorTitle": "Description required",
    "manual.descriptionErrorHelp":
      "Provide at least 10 characters of incident information for BFP review.",
    "manual.locationErrorTitle": "Incident location required",
    "manual.locationErrorHelp":
      "Pin the reported incident on the map, or select both municipality/city and barangay when working offline.",
    "manual.successTitle": "External report encoded",
    "manual.reviewReport": "Review Report",
    "manual.errorTitle": "Unable to encode report",
    "manual.errorFallback": "The report could not be saved.",

    "source.911": "911 call",
    "source.station_call": "Local station call",
    "source.radio": "Radio communication",
    "source.walk_in": "Walk-in report",
    "source.barangay_official": "Barangay official",
    "source.agency": "Other government agency",
    "source.bfp_manual": "BFP observation / manual",

    "incident.fire": "Fire",
    "incident.smoke": "Smoke",
    "incident.chemical": "Chemical incident",
    "incident.other": "Other emergency",

    "severity.low": "Low",
    "severity.medium": "Medium",
    "severity.high": "High",
    "severity.critical": "Critical",
  },

  fil: {
    "manual.pageTitle": "Mag-encode ng External Report",
    "manual.back": "Bumalik",
    "manual.portalLabel": "BFP external reporting",
    "manual.heroTitle":
      "Itala ang emergency na natanggap sa labas ng BFP-Alert",
    "manual.heroHelp":
      "I-encode ang impormasyong natanggap mula sa 911, station call, radio, walk-in, barangay official, agency, o direktang obserbasyon ng BFP.",
    "manual.workflowTitle": "Kailangan pa rin ng verification",
    "manual.workflowHelp":
      "Ang pag-encode ay nagtatala ng report at inilalagay ito sa provincial verification queue. Hindi ito awtomatikong nagdi-dispatch ng responders.",
    "manual.onlineTitle": "Online · available ang synchronization",
    "manual.onlineHelp":
      "Protektadong mase-save sa device ang progress habang nag-e-encode.",
    "manual.offlineTitle": "Offline mode · nasa device muna ang report",
    "manual.offlineHelp":
      "Maaari kang magpatuloy sa pag-encode. Hindi pa natatanggap ng BFP-Alert server ang report at magsi-sync ito kapag bumalik ang internet.",
    "manual.savedOnDevice": "Naka-save sa device ang pinakabagong pagbabago.",
    "manual.saveDraft": "I-save sa Device",
    "manual.savingDraft": "Sine-save...",
    "manual.draftSavedTitle": "Naka-save sa device ang external report",
    "manual.draftSavedHelp":
      "Private device draft ito at hindi pa naidaragdag sa verification queue.",
    "manual.queuedTitle": "Naka-queue ang external report para sa upload",
    "manual.queuedHelp":
      "Naka-save ang report sa device at hindi pa ito natatanggap ng BFP-Alert server. Awtomatiko itong susubukang ipadala kapag bumalik ang internet.",

    "manual.stepSource": "Hakbang 1 · Source",
    "manual.sourceTitle": "Paano natanggap ng BFP ang report",
    "manual.sourceHelp":
      "Itala ang original source at detalye ng caller kapag available.",
    "manual.requiredFields": "Required fields",
    "manual.source": "Report source",
    "manual.originalTime": "Oras ng original report",
    "manual.originalTimeHelp":
      "Ilagay ang oras kung kailan unang ini-report ng caller o source ang emergency.",
    "manual.reporterName": "Pangalan ng reporter / caller",
    "manual.reporterNamePlaceholder": "Opsyonal na pangalan",
    "manual.reporterPhone": "Contact number",
    "manual.reporterPhonePlaceholder": "Opsyonal na phone number",
    "manual.reporterEmail": "Email address",
    "manual.reporterEmailPlaceholder": "Opsyonal na email address",

    "manual.stepIncident": "Hakbang 2 · Insidente",
    "manual.incidentTitle": "Detalye ng insidente",
    "manual.incidentHelp":
      "Ilagay lamang ang impormasyong natanggap o direktang naobserbahan ng BFP.",
    "manual.incidentType": "Uri ng insidente",
    "manual.severity": "Reported severity",
    "manual.shortTitle": "Maikling title",
    "manual.shortTitlePlaceholder":
      "Halimbawa: Sunog sa bahay malapit sa public market",
    "manual.description": "Description",
    "manual.descriptionPlaceholder":
      "Ilarawan ang sunog, usok, hazards, mga istrukturang sangkot, obserbasyon ng caller, o ibang mahalagang detalye...",
    "manual.descriptionHelp": "Gumamit ng hindi bababa sa 10 characters.",
    "manual.peopleAtRisk":
      "May maaaring nakulong, nasugatan, o nasa agarang panganib",
    "manual.peopleAtRiskHelp":
      "Markahan lamang ito kung may makatwirang batayan ang source sa impormasyong ito.",
    "manual.riskDetails": "Detalye ng mga taong nasa panganib",
    "manual.riskDetailsPlaceholder":
      "Halimbawa: Ayon sa caller, maaaring may dalawang tao pa sa loob",

    "manual.stepLocation": "Hakbang 3 · Lokasyon",
    "manual.locationTitle": "I-pin ang ini-report na lokasyon ng insidente",
    "manual.locationHelp":
      "Hindi ginagamit ang kasalukuyang lokasyon ng device ng BFP encoder. Ilagay ang fire pin kung saan ini-report na nangyayari ang insidente.",
    "manual.locationSelected": "Napili ang map pin",
    "manual.areaSelected": "Napili ang lugar",
    "manual.locationRequired": "Kailangan ang lokasyon",
    "manual.pinInstructionTitle": "I-click o i-drag ang fire pin",
    "manual.pinInstructionHelp":
      "I-click ang mapa para ilagay ang ini-report na lokasyon, pagkatapos ay i-drag ang pulang fire pin kung kailangan itong ayusin.",
    "manual.offlineLocationTitle": "Offline location entry",
    "manual.offlineLocationHelp":
      "Hindi available ang online map. Piliin ang munisipalidad/lungsod at barangay para ma-queue pa rin ang report at ma-sync kapag bumalik ang internet.",
    "manual.mapNeedsInternet": "Kailangan ng internet para sa map tiles",
    "manual.mapNeedsInternetHelp":
      "Gamitin ang offline-ready municipality at barangay fields sa ibaba. Approximate muna ang location hanggang magkaroon ng coordinates.",
    "manual.latitude": "Latitude",
    "manual.longitude": "Longitude",
    "manual.barangay": "Barangay",
    "manual.barangayPlaceholder": "Barangay ng ini-report na insidente",
    "manual.landmark": "Malapit na landmark",
    "manual.landmarkPlaceholder":
      "Paaralan, palengke, tulay, tindahan, o ibang landmark",
    "manual.address": "Address / paglalarawan ng lokasyon",
    "manual.addressPlaceholder":
      "Sitio, kalye, gusali, bahay, o kapaki-pakinabang na detalye",
    "manual.addressHelp":
      "Gamitin ang detalye ng lokasyon mula sa caller/source para matulungan ang responders na mahanap ang pinned area.",

    "manual.stepEvidence": "Hakbang 4 · Ebidensya",
    "manual.evidenceTitle": "Mag-attach ng ebidensyang natanggap ng BFP",
    "manual.evidenceHelp":
      "Magdagdag ng larawan o video na ibinigay kasama ng external report kapag available.",
    "manual.fileCount": "{count}/5 files",
    "manual.uploadTitle": "Magdagdag ng photo o video evidence",
    "manual.uploadHelp": "I-click para pumili ng files na natanggap ng BFP",
    "manual.uploadLimits":
      "Hanggang 5 files · 25 MB bawat isa · JPG, PNG, WEBP, MP4, WEBM, MOV",
    "manual.uploadLimitReached": "Naabot na ang evidence limit",
    "manual.remove": "Alisin",
    "manual.removeEvidence": "Alisin ang ebidensya",
    "manual.invalidFileTitle": "May files na hindi naidagdag",
    "manual.invalidFileType":
      "Supported image at video evidence lamang ang maaaring i-upload.",
    "manual.fileTooLarge":
      "Ang bawat evidence file ay dapat 25 MB o mas maliit.",
    "manual.tooManyFiles":
      "Hanggang 5 evidence files lamang ang maaaring ilagay sa isang report.",

    "manual.submitTitle": "Handa na para sa verification queue",
    "manual.submitHelp":
      "Suriin ang source, detalye ng insidente, at pinned location bago i-encode.",
    "manual.cancel": "Kanselahin",
    "manual.encoding": "Ini-encode...",
    "manual.addToQueue": "Idagdag sa Verification Queue",
    "manual.confirmTitle": "Idagdag ang external report na ito?",
    "manual.confirmHelp":
      "Itatala ang report sa BFP-Alert at idaragdag sa verification queue. Hindi ito awtomatikong magdi-dispatch ng units.",
    "manual.confirmButton": "I-encode ang Report",

    "manual.descriptionErrorTitle": "Kailangan ang description",
    "manual.descriptionErrorHelp":
      "Magbigay ng hindi bababa sa 10 characters ng incident information para sa BFP review.",
    "manual.locationErrorTitle": "Kailangan ang lokasyon ng insidente",
    "manual.locationErrorHelp":
      "I-pin sa mapa ang ini-report na insidente, o piliin ang municipality/city at barangay kapag offline.",
    "manual.successTitle": "Na-encode ang external report",
    "manual.reviewReport": "Suriin ang Report",
    "manual.errorTitle": "Hindi ma-encode ang report",
    "manual.errorFallback": "Hindi ma-save ang report.",

    "source.911": "911 call",
    "source.station_call": "Local station call",
    "source.radio": "Radio communication",
    "source.walk_in": "Walk-in report",
    "source.barangay_official": "Barangay official",
    "source.agency": "Ibang government agency",
    "source.bfp_manual": "BFP observation / manual",

    "incident.fire": "Sunog",
    "incident.smoke": "Usok",
    "incident.chemical": "Chemical incident",
    "incident.other": "Ibang emergency",

    "severity.low": "Mababa",
    "severity.medium": "Katamtaman",
    "severity.high": "Mataas",
    "severity.critical": "Kritikal",
  },
};

const router = useRouter();
const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);
const { online } = useConnectivity();
const { user } = useAuth();
const isMunicipalAdmin = computed(
  () =>
    String(user.value?.role || "").toLowerCase() ===
    "municipal_bfp_administrator",
);

const confirm = ref(false);
const busy = ref(false);
const draftBusy = ref(false);
const fileInputKey = ref(0);
const location = ref({ lat: null, lng: null });

const form = reactive({
  source: "911",
  original_reported_at: "",
  reporter_name: "",
  reporter_phone: "",
  reporter_email: "",
  title: "",
  incident_type: "fire",
  severity_reported: "medium",
  description: "",
  people_at_risk: false,
  people_at_risk_details: "",
  province: "Oriental Mindoro",
  municipality_city: "",
  municipality_psgc_code: "",
  barangay: "",
  barangay_psgc_code: "",
  landmark: "",
  address: "",
  media: [],
});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  primaryAction: null,
});

const hasLocation = computed(() => {
  const lat = location.value?.lat;
  const lng = location.value?.lng;

  if (
    lat === null ||
    lat === undefined ||
    lat === "" ||
    lng === null ||
    lng === undefined ||
    lng === ""
  ) {
    return false;
  }

  return Number.isFinite(Number(lat)) && Number.isFinite(Number(lng));
});

const hasAdministrativeLocation = computed(
  () => Boolean(form.municipality_city.trim()) && Boolean(form.barangay.trim()),
);

const hasReportLocation = computed(
  () => hasLocation.value || hasAdministrativeLocation.value,
);

const { clientSubmissionId, savedOnDeviceAt, saveDeviceDraft, queueAndSubmit } =
  useOfflineReportForm({
    kind: "bfp_manual",
    form,
    location,
    onRestored: () =>
      notify("info", t("manual.draftSavedTitle"), t("manual.savedOnDevice")),
    onStorageError: (message) =>
      notify("error", t("manual.errorTitle"), message),
  });

function notify(variant, title, message, primaryAction = null) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
    primaryAction,
  });
}

function fileSignature(file) {
  return [file.name, file.size, file.lastModified, file.type].join("|");
}

function chooseFiles(event) {
  const selected = Array.from(event.target.files || []);
  const existing = new Set(form.media.map(fileSignature));
  let rejectedType = false;
  let rejectedSize = false;

  const validUnique = selected.filter((file) => {
    if (existing.has(fileSignature(file))) return false;

    if (!ACCEPTED_TYPES.has(file.type)) {
      rejectedType = true;
      return false;
    }

    if (file.size > MAX_FILE_SIZE) {
      rejectedSize = true;
      return false;
    }

    return true;
  });

  const available = Math.max(0, MAX_FILES - form.media.length);
  const accepted = validUnique.slice(0, available);

  if (accepted.length) {
    form.media.push(...accepted);
  }

  const messagesToShow = [];
  if (rejectedType) messagesToShow.push(t("manual.invalidFileType"));
  if (rejectedSize) messagesToShow.push(t("manual.fileTooLarge"));
  if (validUnique.length > available)
    messagesToShow.push(t("manual.tooManyFiles"));

  if (messagesToShow.length) {
    notify("warning", t("manual.invalidFileTitle"), messagesToShow.join(" "));
  }

  fileInputKey.value += 1;
}

function removeFile(index) {
  form.media.splice(index, 1);
  fileInputKey.value += 1;
}

function formatFileSize(bytes) {
  const size = Number(bytes) || 0;
  if (size < 1024) return `${size} B`;

  const kb = size / 1024;
  if (kb < 1024) return `${kb.toFixed(kb >= 100 ? 0 : 1)} KB`;

  const mb = kb / 1024;
  return `${mb.toFixed(mb >= 10 ? 1 : 2)} MB`;
}

async function saveDraft() {
  if (draftBusy.value || busy.value) return;

  draftBusy.value = true;

  try {
    await saveDeviceDraft();
    notify("success", t("manual.draftSavedTitle"), t("manual.draftSavedHelp"));
  } catch (error) {
    notify(
      "error",
      t("manual.errorTitle"),
      error?.message || t("manual.errorFallback"),
    );
  } finally {
    draftBusy.value = false;
  }
}

function resetManualForm() {
  form.source = "911";
  form.original_reported_at = "";
  form.reporter_name = "";
  form.reporter_phone = "";
  form.reporter_email = "";
  form.title = "";
  form.incident_type = "fire";
  form.severity_reported = "medium";
  form.description = "";
  form.people_at_risk = false;
  form.people_at_risk_details = "";
  form.province = "Oriental Mindoro";
  form.municipality_city = "";
  form.municipality_psgc_code = "";
  form.barangay = "";
  form.barangay_psgc_code = "";
  form.landmark = "";
  form.address = "";
  form.media.splice(0, form.media.length);
  location.value = { lat: null, lng: null };
  fileInputKey.value += 1;
  savedOnDeviceAt.value = null;
  confirm.value = false;
}

function handleOfflineReportsChanged(event) {
  if (event.detail?.action !== "deleted") return;
  if (event.detail?.clientSubmissionId !== clientSubmissionId.value) return;
  resetManualForm();
}

onMounted(() =>
  window.addEventListener(
    "bfp-alert:offline-reports-changed",
    handleOfflineReportsChanged,
  ),
);

onBeforeUnmount(() =>
  window.removeEventListener(
    "bfp-alert:offline-reports-changed",
    handleOfflineReportsChanged,
  ),
);

function validateForm() {
  if (form.description.trim().length < 10) {
    notify(
      "error",
      t("manual.descriptionErrorTitle"),
      t("manual.descriptionErrorHelp"),
    );
    return false;
  }

  if (!hasReportLocation.value) {
    notify(
      "error",
      t("manual.locationErrorTitle"),
      t("manual.locationErrorHelp"),
    );
    return false;
  }

  return true;
}

function askSubmit() {
  if (busy.value || !validateForm()) return;
  confirm.value = true;
}

async function submit({ close } = {}) {
  if (busy.value || !validateForm()) return;

  busy.value = true;

  try {
    let data;

    if (isMunicipalAdmin.value && online.value) {
      data = await createManualReport({
        ...form,
        latitude: location.value?.lat ?? null,
        longitude: location.value?.lng ?? null,
        media: form.media,
      });
    } else {
      const result = await queueAndSubmit();
      if (!result.synced) {
        notify(
          result.failed ? "error" : "warning",
          result.failed ? t("manual.errorTitle") : t("manual.queuedTitle"),
          result.failed
            ? firstApiError(result.error, t("manual.errorFallback"))
            : t("manual.queuedHelp"),
        );
        return;
      }

      data = result.data;
    }

    close?.();
    confirm.value = false;
    resetManualForm();

    notify(
      "success",
      t("manual.successTitle"),
      data?.message || t("manual.successTitle"),
      data?.report?.id
        ? {
            label: t("manual.reviewReport"),
            onClick: () => router.push(`/admin/reports/${data.report.id}`),
          }
        : null,
    );
  } catch (error) {
    notify(
      "error",
      t("manual.errorTitle"),
      firstApiError(error, t("manual.errorFallback")),
    );
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.manual-report-page {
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
  width: min(1080px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.15rem clamp(1rem, 2.3vw, 1.5rem) 2rem;
}

.header-btn,
.btn,
.remove-file {
  font: inherit;
}

.header-btn {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.46rem 0.62rem;
  border-radius: 0.58rem;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.header-btn.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.intro-card,
.form-card,
.submission-card {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.75rem;
  padding: 0.85rem;
  border-radius: 0.9rem;
}

.intro-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.65rem;
}

.intro-icon,
.section-icon,
.risk-icon,
.upload-icon,
.evidence-icon,
.submission-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.intro-icon {
  width: 2.75rem;
  height: 2.75rem;
  border-radius: 0.78rem;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.intro-main h1 {
  margin: 0.12rem 0 0.16rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
}

.intro-main p,
.section-heading p,
.submission-copy p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.workflow-note {
  display: flex;
  max-width: 20rem;
  align-items: flex-start;
  gap: 0.45rem;
  flex-shrink: 0;
  padding: 0.58rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  border-radius: 0.7rem;
  background: rgba(37, 99, 235, 0.045);
  color: #2563eb;
}

.workflow-note svg {
  flex-shrink: 0;
}

.workflow-note div {
  min-width: 0;
}

.workflow-note strong,
.workflow-note span {
  display: block;
}

.workflow-note strong {
  font-size: var(--bfp-font-meta);
}

.workflow-note span {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.connectivity-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.58rem;
  align-items: center;
  min-width: 0;
  margin-bottom: 0.75rem;
  padding: 0.62rem 0.72rem;
  border: 1px solid rgba(22, 163, 74, 0.2);
  border-radius: 0.76rem;
  background: rgba(22, 163, 74, 0.045);
}

.connectivity-card.offline {
  border-color: rgba(202, 138, 4, 0.24);
  background: rgba(202, 138, 4, 0.055);
}

.connectivity-icon {
  display: grid;
  width: 2.2rem;
  height: 2.2rem;
  place-items: center;
  border-radius: 0.62rem;
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.connectivity-card.offline .connectivity-icon {
  background: rgba(202, 138, 4, 0.1);
  color: #ca8a04;
}

.connectivity-copy {
  min-width: 0;
}

.connectivity-copy strong,
.connectivity-copy span {
  display: block;
}

.connectivity-copy strong {
  font-size: var(--bfp-font-label);
}

.connectivity-copy span {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}

.save-device-btn {
  display: inline-flex;
  min-height: 2.15rem;
  align-items: center;
  justify-content: center;
  gap: 0.28rem;
  padding: 0.42rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  font-weight: 780;
  cursor: pointer;
  white-space: nowrap;
}

.save-device-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.manual-form {
  display: grid;
  gap: 0.75rem;
}

.form-card {
  padding: 0.9rem;
  border-radius: 0.9rem;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  margin-bottom: 0.75rem;
  padding-bottom: 0.68rem;
  border-bottom: 1px solid var(--border-light);
}

.section-heading-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.52rem;
}

.section-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.68rem;
}

.section-heading h2 {
  margin: 0.08rem 0 0.1rem;
  font-size: var(--bfp-font-section);
}

.required-note,
.location-state,
.file-count {
  display: inline-flex;
  min-height: 1.72rem;
  align-items: center;
  gap: 0.25rem;
  flex-shrink: 0;
  padding: 0.22rem 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 780;
  white-space: nowrap;
}

.required-note {
  border-color: rgba(220, 38, 38, 0.18);
  background: rgba(220, 38, 38, 0.05);
  color: #dc2626;
}

.location-state.captured {
  border-color: rgba(22, 163, 74, 0.2);
  background: rgba(22, 163, 74, 0.05);
  color: #15803d;
}

.file-count {
  border-color: rgba(124, 58, 237, 0.2);
  background: rgba(124, 58, 237, 0.05);
  color: #7c3aed;
}

.field-grid,
.location-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.68rem;
}

.location-grid {
  margin-top: 0.7rem;
}

.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.32rem;
}

.field.full-width {
  grid-column: 1 / -1;
}

.field-label {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.field-label em {
  color: #dc2626;
  font-style: normal;
}

.field input,
.field select,
.field textarea {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-body);
  outline: none;
}

.field input,
.field select {
  min-height: 2.65rem;
  padding: 0.56rem 0.64rem;
}

.field textarea {
  min-height: 7rem;
  padding: 0.65rem;
  line-height: 1.48;
  resize: vertical;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  border-color: rgba(255, 68, 68, 0.55);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.07);
}

.field select {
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

.field-help,
.character-count {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.field-footer {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.6rem;
}

.character-count {
  flex-shrink: 0;
}

.risk-section {
  margin-top: 0.72rem;
  overflow: hidden;
  border: 1px solid rgba(220, 38, 38, 0.18);
  border-radius: 0.72rem;
  background: rgba(220, 38, 38, 0.035);
}

.risk-section.active {
  border-color: rgba(220, 38, 38, 0.32);
  background: rgba(220, 38, 38, 0.055);
}

.risk-card {
  position: relative;
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr);
  gap: 0.5rem;
  align-items: center;
  padding: 0.66rem;
  cursor: pointer;
}

.risk-card > input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
}

.risk-check {
  display: grid;
  width: 1.28rem;
  height: 1.28rem;
  place-items: center;
  border: 1px solid rgba(220, 38, 38, 0.3);
  border-radius: 0.34rem;
  background: var(--bg-primary);
  color: transparent;
}

.risk-section.active .risk-check {
  border-color: #dc2626;
  background: #dc2626;
  color: #fff;
}

.risk-icon {
  width: 2.1rem;
  height: 2.1rem;
  border-radius: 0.65rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.risk-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.risk-copy strong {
  font-size: var(--bfp-font-label);
}

.risk-copy small {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.risk-details {
  padding: 0.66rem;
  border-top: 1px solid rgba(220, 38, 38, 0.12);
}

.bfp-location-note {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  margin-bottom: 0.62rem;
  padding: 0.62rem 0.68rem;
  border: 1px solid rgba(22, 163, 74, 0.19);
  border-radius: 0.68rem;
  background: rgba(22, 163, 74, 0.045);
  color: #15803d;
}

.bfp-location-note svg {
  flex-shrink: 0;
}

.bfp-location-note.offline {
  border-color: rgba(202, 138, 4, 0.22);
  background: rgba(202, 138, 4, 0.05);
  color: #ca8a04;
}

.offline-map-placeholder {
  display: flex;
  min-height: 8rem;
  align-items: center;
  justify-content: center;
  gap: 0.58rem;
  padding: 0.8rem;
  border: 1px dashed rgba(202, 138, 4, 0.3);
  border-radius: 0.72rem;
  background: rgba(202, 138, 4, 0.035);
  color: #ca8a04;
  text-align: left;
}

.offline-map-placeholder > div {
  max-width: 34rem;
}

.offline-map-placeholder strong,
.offline-map-placeholder span {
  display: block;
}

.offline-map-placeholder strong {
  font-size: var(--bfp-font-label);
}

.offline-map-placeholder span {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.offline-location-shell {
  margin-top: 0.7rem;
  padding: 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.7rem;
  background: var(--bg-primary);
}

.bfp-location-note div {
  min-width: 0;
}

.bfp-location-note strong,
.bfp-location-note span {
  display: block;
}

.bfp-location-note strong {
  font-size: var(--bfp-font-label);
}

.bfp-location-note span {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.picker-shell {
  overflow: hidden;
  border-radius: 0.76rem;
}

.coordinate-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.5rem;
  margin-top: 0.58rem;
}

.coordinate-grid > div {
  min-width: 0;
  padding: 0.5rem 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.coordinate-grid span,
.coordinate-grid strong {
  display: block;
}

.coordinate-grid span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.coordinate-grid strong {
  margin-top: 0.08rem;
  overflow: hidden;
  color: var(--text-primary);
  font:
    0.74rem ui-monospace,
    SFMono-Regular,
    Menlo,
    monospace;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.upload-zone {
  display: flex;
  min-height: 8rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 0.85rem;
  border: 1px dashed rgba(124, 58, 237, 0.32);
  border-radius: 0.72rem;
  background: rgba(124, 58, 237, 0.03);
  text-align: center;
  cursor: pointer;
}

.upload-zone:hover:not(.disabled) {
  border-color: rgba(124, 58, 237, 0.55);
  background: rgba(124, 58, 237, 0.055);
}

.upload-zone.disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.upload-zone input {
  display: none;
}

.upload-icon {
  width: 2.5rem;
  height: 2.5rem;
  margin-bottom: 0.35rem;
  border-radius: 0.72rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.upload-zone strong {
  font-size: var(--bfp-font-label);
}

.upload-zone > span:not(.upload-icon) {
  margin-top: 0.12rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.upload-zone small {
  margin-top: 0.28rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.evidence-list {
  display: grid;
  gap: 0.42rem;
  margin-top: 0.62rem;
}

.evidence-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.48rem;
  align-items: center;
  min-width: 0;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
}

.evidence-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.6rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.evidence-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.evidence-copy strong {
  overflow: hidden;
  font-size: var(--bfp-font-label);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.evidence-copy small {
  margin-top: 0.06rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.remove-file {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  padding: 0.38rem 0.48rem;
  border: 1px solid rgba(220, 38, 38, 0.16);
  border-radius: 0.5rem;
  background: rgba(220, 38, 38, 0.04);
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.submission-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.78rem 0.9rem;
  border-radius: 0.82rem;
}

.submission-copy {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.52rem;
}

.submission-icon {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 0.68rem;
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.submission-copy strong {
  font-size: var(--bfp-font-label);
}

.actions {
  display: flex;
  flex-shrink: 0;
  gap: 0.45rem;
}

.btn {
  display: inline-flex;
  min-height: 2.4rem;
  align-items: center;
  justify-content: center;
  gap: 0.34rem;
  padding: 0.5rem 0.66rem;
  border-radius: 0.58rem;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.btn.primary {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.btn.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.tone-red {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.tone-blue {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.tone-green {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.tone-purple {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.spinning {
  animation: manual-spin 0.8s linear infinite;
}

.compact-ui .page-content {
  padding-top: 0.9rem;
}

.compact-ui .form-card {
  padding: 0.72rem;
}

.compact-ui .manual-form {
  gap: 0.58rem;
}

@keyframes manual-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 800px) {
  .intro-card,
  .submission-card {
    align-items: flex-start;
    flex-direction: column;
  }

  .workflow-note {
    box-sizing: border-box;
    width: 100%;
    max-width: none;
  }

  .actions {
    width: 100%;
    justify-content: flex-end;
  }
}

@media (max-width: 620px) {
  .page-content {
    padding: 0.78rem;
  }

  .connectivity-card {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .save-device-btn {
    grid-column: 1 / -1;
    width: 100%;
  }

  .intro-main {
    align-items: flex-start;
  }

  .section-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .required-note,
  .location-state,
  .file-count {
    margin-left: 2.82rem;
  }

  .field-grid,
  .location-grid,
  .coordinate-grid {
    grid-template-columns: 1fr;
  }

  .field.full-width {
    grid-column: auto;
  }

  .evidence-row {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .remove-file {
    grid-column: 2;
    justify-self: start;
  }

  .actions {
    flex-direction: column-reverse;
  }

  .btn {
    width: 100%;
  }
}

@media (max-width: 400px) {
  .page-content {
    padding: 0.62rem;
  }

  .intro-card,
  .form-card,
  .submission-card {
    border-radius: 0.74rem;
  }

  .intro-icon {
    width: 2.45rem;
    height: 2.45rem;
  }

  .section-icon {
    width: 2.15rem;
    height: 2.15rem;
  }

  .required-note,
  .location-state,
  .file-count {
    margin-left: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .manual-report-page *,
  .manual-report-page *::before,
  .manual-report-page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
