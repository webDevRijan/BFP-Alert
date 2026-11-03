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
        :title="t('report.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      />

      <main class="content">
        <section class="emergency-card">
          <div class="emergency-icon">
            <ShieldAlert :size="23" />
          </div>

          <div class="emergency-copy">
            <span class="emergency-label">
              {{ t("report.safetyLabel") }}
            </span>
            <strong>{{ t("report.safetyTitle") }}</strong>
            <p>{{ t("report.safetyDescription") }}</p>
          </div>

          <button
            type="button"
            class="call-btn"
            @click="callConfirmation = true"
          >
            <PhoneCall :size="17" />
            {{ t("report.call911") }}
          </button>
        </section>

        <section class="intro-card">
          <div class="intro-main">
            <div class="intro-icon tone-red">
              <Flame :size="23" />
            </div>

            <div>
              <span class="eyebrow">{{ t("report.portalLabel") }}</span>
              <h2>{{ t("report.formTitle") }}</h2>
              <p>{{ t("report.formDescription") }}</p>
            </div>
          </div>

          <div class="process-note">
            <ShieldCheck :size="16" />
            <span>
              <strong>{{ t("report.reviewTitle") }}</strong>
              <small>{{ t("report.reviewHelp") }}</small>
            </span>
          </div>
        </section>

        <section class="device-save-state" :class="{ offline: !online }" role="status">
          <WifiOff v-if="!online" :size="18" />
          <HardDriveDownload v-else :size="18" />
          <div>
            <strong>
              {{ !online ? t("report.offlineTitle") : t("report.deviceSaveTitle") }}
            </strong>
            <span>
              {{
                !online
                  ? t("report.offlineHelp")
                  : savedOnDeviceAt
                    ? t("report.savedOnDevice")
                    : t("report.deviceSaveHelp")
              }}
            </span>
          </div>
        </section>

        <form class="report-form" @submit.prevent="confirmSubmit">
          <section class="form-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <div class="section-icon tone-red">
                  <Flame :size="20" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("report.stepIncident") }}
                  </span>
                  <h3>{{ t("report.incidentDetails") }}</h3>
                  <p>{{ t("report.incidentDetailsHelp") }}</p>
                </div>
              </div>

              <span class="required-note">
                <Asterisk :size="12" />
                {{ t("report.requiredFields") }}
              </span>
            </div>

            <div class="field-grid">
              <label class="field">
                <span class="field-label">
                  <FileWarning :size="15" />
                  {{ t("report.type") }}
                  <em>*</em>
                </span>

                <select v-model="form.incident_type">
                  <option value="fire">{{ t("type.fire") }}</option>
                  <option value="smoke">{{ t("type.smoke") }}</option>
                  <option value="chemical">{{ t("type.chemical") }}</option>
                  <option value="other">{{ t("type.other") }}</option>
                </select>
              </label>

              <label class="field">
                <span class="field-label">
                  <Gauge :size="15" />
                  {{ t("report.observedSeverity") }}
                  <em>*</em>
                </span>

                <select v-model="form.severity_reported">
                  <option value="low">{{ t("severity.low") }}</option>
                  <option value="medium">{{ t("severity.medium") }}</option>
                  <option value="high">{{ t("severity.high") }}</option>
                  <option value="critical">{{ t("severity.critical") }}</option>
                </select>

                <small class="field-help">
                  {{ t("report.severityHelp") }}
                </small>
              </label>

              <label class="field full-width">
                <span class="field-label">
                  <Type :size="15" />
                  {{ t("report.shortTitle") }}
                </span>

                <input
                  v-model.trim="form.title"
                  maxlength="120"
                  :placeholder="t('report.shortTitlePlaceholder')"
                />

                <small class="character-count">
                  {{ form.title.length }}/120
                </small>
              </label>

              <label class="field full-width">
                <span class="field-label">
                  <AlignLeft :size="15" />
                  {{ t("report.description") }}
                  <em>*</em>
                </span>

                <textarea
                  v-model.trim="form.description"
                  rows="5"
                  maxlength="2000"
                  :placeholder="t('report.descriptionPlaceholder')"
                ></textarea>

                <div class="field-footer">
                  <small class="field-help">
                    {{ t("report.descriptionHelp") }}
                  </small>
                  <small class="character-count">
                    {{ form.description.length }}/2000
                  </small>
                </div>
              </label>
            </div>

            <div
              class="risk-section"
              :class="{ active: form.people_at_risk }"
            >
              <label class="risk-card">
                <input v-model="form.people_at_risk" type="checkbox" />

                <span class="risk-check" aria-hidden="true">
                  <Check :size="15" />
                </span>

                <span class="risk-icon">
                  <UsersRound :size="19" />
                </span>

                <span class="risk-copy">
                  <strong>{{ t("report.peopleAtRisk") }}</strong>
                  <small>{{ t("report.peopleAtRiskHelp") }}</small>
                </span>
              </label>

              <div v-show="form.people_at_risk" class="risk-details">
                <label class="field">
                  <span class="field-label">
                    <MessageSquareText :size="15" />
                    {{ t("report.riskDetails") }}
                  </span>

                  <input
                    v-model.trim="form.people_at_risk_details"
                    maxlength="500"
                    :placeholder="t('report.riskDetailsPlaceholder')"
                  />
                </label>
              </div>
            </div>
          </section>

          <section class="form-card location-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <div class="section-icon tone-blue">
                  <MapPinned :size="20" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("report.stepLocation") }}
                  </span>
                  <h3>{{ t("report.location") }}</h3>
                  <p>{{ t("report.locationHelp") }}</p>
                </div>
              </div>

              <span
                class="location-state"
                :class="{ captured: hasReportLocation }"
              >
                <Navigation :size="13" />
                {{
                  hasCoordinates
                    ? t("report.locationCaptured")
                    : hasAdministrativeLocation
                      ? t("report.locationAreaSelected")
                      : t("report.locationRequired")
                }}
              </span>
            </div>

            <OfflineLocationSelector
              :locale="locale"
              v-model:municipality="form.municipality_city"
              v-model:municipality-code="form.municipality_psgc_code"
              v-model:barangay="form.barangay"
              v-model:barangay-code="form.barangay_psgc_code"
              v-model:landmark="form.landmark"
              v-model:address="form.address"
              @update:province="form.province = $event"
            />

            <div v-if="online" class="picker-shell optional-map">
              <IncidentLocationPicker
                v-model="location"
                @location-error="
                  notify(
                    'warning',
                    t('report.locationUnavailable'),
                    $event,
                  )
                "
              />
            </div>
            <div v-else class="offline-map-note" role="status">
              <WifiOff :size="18" />
              <div><strong>{{ t("report.offlineMapTitle") }}</strong><span>{{ t("report.offlineMapHelp") }}</span></div>
            </div>
          </section>

          <section class="form-card evidence-card">
            <div class="section-heading">
              <div class="section-heading-main">
                <div class="section-icon tone-purple">
                  <Camera :size="20" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("report.stepEvidence") }}
                  </span>
                  <h3>{{ t("report.optionalEvidence") }}</h3>
                  <p>{{ t("report.optionalEvidenceHelp") }}</p>
                </div>
              </div>

              <span class="file-count">
                <Paperclip :size="13" />
                {{ t("report.fileCount", { count: form.media.length }) }}
              </span>
            </div>

            <label class="upload-zone">
              <div class="upload-icon">
                <UploadCloud :size="25" />
              </div>

              <strong>{{ t("report.selectEvidence") }}</strong>
              <span>{{ t("report.selectEvidenceHelp") }}</span>

              <small>
                JPEG, PNG, WebP, MP4, WebM, MOV ·
                {{ t("report.maximumFiles") }}
              </small>

              <input
                :key="fileInputKey"
                type="file"
                multiple
                accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                @change="chooseFiles"
              />
            </label>

            <div v-if="form.media.length" class="evidence-list-shell">
              <div class="evidence-list">
                <article
                  v-for="item in pagedFiles"
                  :key="item.id"
                  class="evidence-row"
                >
                  <div
                    class="evidence-type-icon"
                    :class="item.isVideo ? 'tone-blue' : 'tone-purple'"
                  >
                    <Video v-if="item.isVideo" :size="18" />
                    <ImageIcon v-else :size="18" />
                  </div>

                  <div class="evidence-copy">
                    <strong :title="item.file.name">
                      {{ item.file.name }}
                    </strong>
                    <small>
                      {{
                        item.isVideo
                          ? t("report.videoEvidence")
                          : t("report.photoEvidence")
                      }}
                      · {{ formatFileSize(item.file.size) }}
                    </small>
                  </div>

                  <button
                    type="button"
                    class="remove-file"
                    :aria-label="
                      t('report.removeFileAria', {
                        name: item.file.name,
                      })
                    "
                    @click="removeFile(item.index)"
                  >
                    <Trash2 :size="16" />
                    <span>{{ t("report.remove") }}</span>
                  </button>
                </article>
              </div>

              <div
                v-if="fileTotalPages > 1"
                class="mini-pagination"
                :aria-label="t('report.evidencePagination')"
              >
                <span>
                  {{
                    t("report.pageOf", {
                      page: filePage,
                      total: fileTotalPages,
                    })
                  }}
                </span>

                <div>
                  <button
                    type="button"
                    :disabled="filePage <= 1"
                    @click="filePage--"
                  >
                    <ChevronLeft :size="16" />
                    <span>{{ t("common.previous") }}</span>
                  </button>

                  <button
                    type="button"
                    :disabled="filePage >= fileTotalPages"
                    @click="filePage++"
                  >
                    <span>{{ t("common.next") }}</span>
                    <ChevronRight :size="16" />
                  </button>
                </div>
              </div>
            </div>
          </section>

          <section class="submission-card">
            <div class="submission-copy">
              <div class="submission-icon">
                <ShieldCheck :size="20" />
              </div>

              <div>
                <strong>{{ t("report.beforeSubmitTitle") }}</strong>
                <p>{{ t("report.beforeSubmitHelp") }}</p>
              </div>
            </div>

            <div class="actions">
              <button
                class="btn secondary"
                type="button"
                :disabled="isBusy"
                @click="saveDraft"
              >
                <LoaderCircle
                  v-if="busyAction === 'draft'"
                  :size="17"
                  class="spin"
                />
                <Save v-else :size="17" />
                {{
                  busyAction === "draft"
                    ? t("report.savingDraft")
                    : t("report.saveDraft")
                }}
              </button>

              <button
                class="btn primary"
                type="submit"
                :disabled="isBusy"
              >
                <LoaderCircle
                  v-if="busyAction === 'submit'"
                  :size="17"
                  class="spin"
                />
                <Send v-else :size="17" />
                {{
                  busyAction === "submit"
                    ? t("report.submitting")
                    : t("report.submitToBfp")
                }}
              </button>
            </div>
          </section>
        </form>
      </main>

      <ConfirmationModal
        v-model="callConfirmation"
        variant="warning"
        :title="t('report.call911ConfirmTitle')"
        :description="t('report.call911ConfirmDescription')"
        :confirm-text="t('report.call911ConfirmButton')"
        @confirm="call911"
      />

      <ConfirmationModal
        v-model="confirmation"
        variant="primary"
        :title="t('report.confirmTitle')"
        :description="t('report.confirmDescription')"
        :confirm-text="t('report.confirmSubmit')"
        :loading="busyAction === 'submit'"
        :close-on-confirm="false"
        @confirm="submit"
      />

      <NotificationModal
        v-model="notification.open"
        :variant="notification.variant"
        :title="notification.title"
        :message="notification.message"
        :primary-action="notification.primaryAction"
      />
    </div>
  </CitizenLayout>
</template>

<script setup>
import {
  computed,
  reactive,
  ref,
} from "vue";
import { useRouter } from "vue-router";
import {
  AlignLeft,
  Asterisk,
  Camera,
  Check,
  ChevronLeft,
  ChevronRight,
  FileWarning,
  Flame,
  Gauge,
  HardDriveDownload,
  Image as ImageIcon,
  Landmark,
  LoaderCircle,
  Map,
  MapPin,
  MapPinned,
  MessageSquareText,
  Navigation,
  Paperclip,
  PhoneCall,
  Save,
  Send,
  ShieldAlert,
  ShieldCheck,
  Trash2,
  Type,
  UploadCloud,
  UsersRound,
  Video,
  WifiOff,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentLocationPicker from "../components/IncidentLocationPicker.vue";
import OfflineLocationSelector from "../components/OfflineLocationSelector.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useConnectivity } from "../composables/useConnectivity";
import { useOfflineReportForm } from "../composables/useOfflineReportForm";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const MAX_FILES = 5;
const FILES_PER_PAGE = 3;

const messages = {
  en: {
    "report.title": "Report Incident",
    "report.safetyLabel": "Emergency reminder",
    "report.safetyTitle": "Report only when you are safe.",
    "report.safetyDescription":
      "Your account contact details are attached automatically. Call 911 for immediate danger.",
    "report.call911": "Call 911",
    "report.call911ConfirmTitle": "Call 911 now?",
    "report.call911ConfirmDescription":
      "Use 911 for immediate danger or urgent emergency response. Confirm to open your device's phone calling service.",
    "report.call911ConfirmButton": "Continue to 911",
    "report.portalLabel": "Citizen fire reporting",
    "report.formTitle": "Send a report to BFP",
    "report.formDescription":
      "Provide only what you can safely observe. BFP personnel will review the report before it becomes an official incident.",
    "report.offlineTitle": "Offline mode",
    "report.offlineHelp":
      "This report is being saved on this device. It has not reached BFP and will be sent only after your connection returns.",
    "report.deviceSaveTitle": "Device protection active",
    "report.deviceSaveHelp": "Your progress will be saved privately on this device as you type.",
    "report.savedOnDevice": "Your latest changes are saved on this device.",
    "report.localDraftSaved": "Draft saved on this device",
    "report.localDraftSavedHelp": "This private draft has not been sent to BFP.",
    "report.queuedTitle": "Report saved for upload",
    "report.queuedHelp":
      "This report has not reached BFP yet. It will send automatically when internet access is available.",
    "report.reviewTitle": "Human verification required",
    "report.reviewHelp": "AI may assist review, but BFP makes the decision.",
    "report.stepIncident": "Step 1 · What happened",
    "report.incidentDetails": "Incident details",
    "report.incidentDetailsHelp": "Describe what you can safely observe.",
    "report.requiredFields": "Required fields",
    "report.type": "Incident type",
    "report.observedSeverity": "Observed severity",
    "report.severityHelp": "Choose what best matches what you can currently see.",
    "report.shortTitle": "Short title",
    "report.shortTitlePlaceholder": "Example: Smoke coming from a second-floor window",
    "report.description": "Description",
    "report.descriptionPlaceholder":
      "Describe the fire, smoke, visible hazards, nearby structures, or other important details...",
    "report.descriptionHelp": "Use at least 10 characters for submitted reports.",
    "report.peopleAtRisk": "People may be trapped, injured, or at risk",
    "report.peopleAtRiskHelp":
      "This informs review priority but does not automatically dispatch units.",
    "report.riskDetails": "People-at-risk details",
    "report.riskDetailsPlaceholder":
      "Example: Two people may still be inside the house",
    "report.stepLocation": "Step 2 · Where it is",
    "report.location": "Incident location",
    "report.locationHelp": "Select a municipality and barangay. GPS and the map are optional when internet is available.",
    "report.locationCaptured": "Location captured",
    "report.locationAreaSelected": "Area selected",
    "report.locationRequired": "Location required",
    "report.locationUnavailable": "Location unavailable",
    "report.offlineMapTitle": "Offline location mode",
    "report.offlineMapHelp": "The map is unavailable, but the dropdown location and details are saved on this device.",
    "report.barangay": "Barangay",
    "report.barangayPlaceholder": "Barangay name",
    "report.landmark": "Landmark",
    "report.landmarkPlaceholder": "Nearby school, store, road, or building",
    "report.address": "Address / location description",
    "report.addressPlaceholder": "Add details that can help BFP locate the incident",
    "report.stepEvidence": "Step 3 · Optional evidence",
    "report.optionalEvidence": "Photos and videos",
    "report.optionalEvidenceHelp":
      "Attach only evidence you can capture without putting yourself in danger.",
    "report.fileCount": "{count}/5 files",
    "report.selectEvidence": "Select photos or videos",
    "report.selectEvidenceHelp":
      "You can add more than one file. New selections are added to the current list.",
    "report.maximumFiles": "Maximum 5 files",
    "report.photoEvidence": "Photo",
    "report.videoEvidence": "Video",
    "report.remove": "Remove",
    "report.removeFileAria": "Remove {name}",
    "report.evidencePagination": "Evidence file pages",
    "report.pageOf": "Page {page} of {total}",
    "report.tooManyFilesTitle": "Maximum evidence reached",
    "report.tooManyFilesMessage":
      "Only 5 photos or videos can be attached. The first available files were added.",
    "report.beforeSubmitTitle": "Review your report before sending",
    "report.beforeSubmitHelp":
      "Save a draft if you are not ready. Submitted reports enter the BFP verification queue.",
    "report.saveDraft": "Save Draft",
    "report.savingDraft": "Saving...",
    "report.submitToBfp": "Submit to BFP",
    "report.submitting": "Submitting...",
    "report.confirmTitle": "Submit this report to BFP?",
    "report.confirmDescription":
      "After submission, the report enters the BFP verification queue. BFP personnel will verify the information before creating an official incident.",
    "report.confirmSubmit": "Submit Report",
    "report.descriptionRequiredTitle": "Description required",
    "report.descriptionRequiredMessage":
      "Add at least 10 characters describing the incident.",
    "report.locationRequiredTitle": "Location required",
    "report.locationRequiredMessage":
      "Select a municipality and barangay, or use GPS.",
    "report.draftSaved": "Draft saved",
    "report.viewMyReports": "View My Reports",
    "report.draftFailed": "Unable to save draft",
    "report.draftFailedFallback": "The draft could not be saved.",
    "report.reportSubmitted": "Report submitted",
    "report.trackReport": "Track Report",
    "report.reportWaiting": "{reference} is waiting for BFP verification.",
    "report.submitFailed": "Unable to submit report",
    "report.submitFailedFallback": "The report could not be submitted.",
    "type.fire": "Fire",
    "type.smoke": "Smoke",
    "type.chemical": "Chemical",
    "type.other": "Other",
    "severity.low": "Low",
    "severity.medium": "Medium",
    "severity.high": "High",
    "severity.critical": "Critical",
  },

  fil: {
    "report.title": "Mag-ulat ng Insidente",
    "report.safetyLabel": "Paalala sa emerhensiya",
    "report.safetyTitle": "Mag-ulat lamang kapag ligtas ka.",
    "report.safetyDescription":
      "Awtomatikong isasama ang contact details ng iyong account. Tumawag sa 911 kapag may agarang panganib.",
    "report.call911": "Tumawag sa 911",
    "report.call911ConfirmTitle": "Tumawag sa 911 ngayon?",
    "report.call911ConfirmDescription":
      "Gamitin ang 911 kapag may agarang panganib o kailangang agarang tugon. Kumpirmahin upang buksan ang serbisyo sa pagtawag ng iyong device.",
    "report.call911ConfirmButton": "Magpatuloy sa 911",
    "report.portalLabel": "Pag-uulat ng sunog ng mamamayan",
    "report.formTitle": "Magpadala ng ulat sa BFP",
    "report.formDescription":
      "Ibigay lamang ang ligtas mong namamasdan. Susuriin muna ng tauhan ng BFP ang ulat bago ito maging opisyal na insidente.",
    "report.offlineTitle": "Offline mode",
    "report.offlineHelp":
      "Sine-save ang report sa device. Hindi pa ito natatanggap ng BFP at maipapadala lamang kapag bumalik ang internet.",
    "report.deviceSaveTitle": "Aktibo ang device protection",
    "report.deviceSaveHelp": "Pribadong mase-save sa device ang progress habang nagta-type.",
    "report.savedOnDevice": "Naka-save sa device ang pinakabagong pagbabago.",
    "report.localDraftSaved": "Naka-save ang draft sa device",
    "report.localDraftSavedHelp": "Pribadong draft ito at hindi pa naipapadala sa BFP.",
    "report.queuedTitle": "Naka-save ang report para sa upload",
    "report.queuedHelp":
      "Hindi pa natatanggap ng BFP ang report. Awtomatiko itong ipapadala kapag may internet.",
    "report.reviewTitle": "Kailangan ang beripikasyon ng tao",
    "report.reviewHelp": "Maaaring tumulong ang AI, ngunit BFP ang magpapasya.",
    "report.stepIncident": "Hakbang 1 · Ano ang nangyari",
    "report.incidentDetails": "Detalye ng insidente",
    "report.incidentDetailsHelp": "Ilarawan ang ligtas mong namamasdan.",
    "report.requiredFields": "Mga kailangang field",
    "report.type": "Uri ng insidente",
    "report.observedSeverity": "Tinatayang tindi",
    "report.severityHelp": "Piliin ang pinakamalapit sa kasalukuyan mong nakikita.",
    "report.shortTitle": "Maikling pamagat",
    "report.shortTitlePlaceholder":
      "Halimbawa: May usok sa bintana sa ikalawang palapag",
    "report.description": "Paglalarawan",
    "report.descriptionPlaceholder":
      "Ilarawan ang apoy, usok, nakikitang panganib, kalapit na gusali, o iba pang mahalagang detalye...",
    "report.descriptionHelp":
      "Gumamit ng hindi bababa sa 10 karakter para sa isusumiteng ulat.",
    "report.peopleAtRisk": "Maaaring may taong na-trap, nasugatan, o nasa panganib",
    "report.peopleAtRiskHelp":
      "Makakatulong ito sa prayoridad ng pagsusuri ngunit hindi awtomatikong magdi-dispatch ng yunit.",
    "report.riskDetails": "Detalye tungkol sa mga taong nasa panganib",
    "report.riskDetailsPlaceholder":
      "Halimbawa: Maaaring may dalawang tao pa sa loob ng bahay",
    "report.stepLocation": "Hakbang 2 · Nasaan ito",
    "report.location": "Lokasyon ng insidente",
    "report.locationHelp": "Piliin ang munisipalidad at barangay. Opsyonal ang GPS at mapa kapag may internet.",
    "report.locationCaptured": "Nakuha ang lokasyon",
    "report.locationAreaSelected": "Napili ang lugar",
    "report.locationRequired": "Kailangan ang lokasyon",
    "report.locationUnavailable": "Hindi makuha ang lokasyon",
    "report.offlineMapTitle": "Offline location mode",
    "report.offlineMapHelp": "Hindi available ang mapa, ngunit naka-save sa device ang napiling lokasyon at mga detalye.",
    "report.barangay": "Barangay",
    "report.barangayPlaceholder": "Pangalan ng barangay",
    "report.landmark": "Palatandaan",
    "report.landmarkPlaceholder": "Kalapit na paaralan, tindahan, kalsada, o gusali",
    "report.address": "Address / paglalarawan ng lokasyon",
    "report.addressPlaceholder":
      "Magdagdag ng detalye na makatutulong sa BFP na mahanap ang insidente",
    "report.stepEvidence": "Hakbang 3 · Opsyonal na ebidensya",
    "report.optionalEvidence": "Mga larawan at video",
    "report.optionalEvidenceHelp":
      "Mag-attach lamang ng ebidensyang makukuha nang hindi inilalagay sa panganib ang sarili.",
    "report.fileCount": "{count}/5 file",
    "report.selectEvidence": "Pumili ng larawan o video",
    "report.selectEvidenceHelp":
      "Maaaring magdagdag ng higit sa isang file. Idaragdag ang bagong pinili sa kasalukuyang listahan.",
    "report.maximumFiles": "Hanggang 5 file",
    "report.photoEvidence": "Larawan",
    "report.videoEvidence": "Video",
    "report.remove": "Alisin",
    "report.removeFileAria": "Alisin ang {name}",
    "report.evidencePagination": "Mga pahina ng file ng ebidensya",
    "report.pageOf": "Pahina {page} ng {total}",
    "report.tooManyFilesTitle": "Naabot na ang limitasyon ng ebidensya",
    "report.tooManyFilesMessage":
      "Hanggang 5 larawan o video lamang ang maaaring i-attach. Idinagdag ang mga unang file na kasya.",
    "report.beforeSubmitTitle": "Suriin ang iyong ulat bago ipadala",
    "report.beforeSubmitHelp":
      "I-save bilang burador kung hindi ka pa handa. Ang naisumiteng ulat ay papasok sa verification queue ng BFP.",
    "report.saveDraft": "I-save ang Burador",
    "report.savingDraft": "Sine-save...",
    "report.submitToBfp": "Isumite sa BFP",
    "report.submitting": "Isinusumite...",
    "report.confirmTitle": "Isumite ang ulat na ito sa BFP?",
    "report.confirmDescription":
      "Pagkatapos isumite, papasok ang ulat sa verification queue ng BFP. Susuriin muna ng tauhan ng BFP ang impormasyon bago gumawa ng opisyal na insidente.",
    "report.confirmSubmit": "Isumite ang Ulat",
    "report.descriptionRequiredTitle": "Kailangan ang paglalarawan",
    "report.descriptionRequiredMessage":
      "Magdagdag ng hindi bababa sa 10 karakter na naglalarawan sa insidente.",
    "report.locationRequiredTitle": "Kailangan ang lokasyon",
    "report.locationRequiredMessage":
      "Piliin ang munisipalidad at barangay, o gamitin ang GPS.",
    "report.draftSaved": "Nai-save ang burador",
    "report.viewMyReports": "Tingnan ang Aking mga Ulat",
    "report.draftFailed": "Hindi ma-save ang burador",
    "report.draftFailedFallback": "Hindi na-save ang burador.",
    "report.reportSubmitted": "Naisumite ang ulat",
    "report.trackReport": "Subaybayan ang Ulat",
    "report.reportWaiting":
      "Ang {reference} ay naghihintay ng beripikasyon ng BFP.",
    "report.submitFailed": "Hindi maisumite ang ulat",
    "report.submitFailedFallback": "Hindi naisumite ang ulat.",
    "type.fire": "Sunog",
    "type.smoke": "Usok",
    "type.chemical": "Kemikal",
    "type.other": "Iba pa",
    "severity.low": "Mababa",
    "severity.medium": "Katamtaman",
    "severity.high": "Mataas",
    "severity.critical": "Kritikal",
  },
};

const router = useRouter();

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(messages);
const { online } = useConnectivity();

const confirmation = ref(false);
const callConfirmation = ref(false);
const busyAction = ref(null);
const location = ref({
  lat: null,
  lng: null,
});
const filePage = ref(1);
const fileInputKey = ref(0);

const form = reactive({
  title: "",
  incident_type: "fire",
  description: "",
  severity_reported: "medium",
  people_at_risk: false,
  people_at_risk_details: "",
  province: "Oriental Mindoro",
  municipality_city: "",
  municipality_psgc_code: "",
  address: "",
  barangay: "",
  barangay_psgc_code: "",
  landmark: "",
  media: [],
});

const notification = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  primaryAction: null,
});

const {
  savedOnDeviceAt,
  saveDeviceDraft,
  queueAndSubmit,
} = useOfflineReportForm({
  kind: "citizen",
  form,
  location,
  onRestored: () =>
    notify(
      "info",
      t("report.localDraftSaved"),
      t("report.savedOnDevice"),
    ),
  onStorageError: (message) =>
    notify("error", t("report.draftFailed"), message),
});

const isBusy = computed(() => busyAction.value !== null);

const hasCoordinates = computed(
  () =>
    location.value?.lat != null &&
    location.value?.lng != null,
);

const hasAdministrativeLocation = computed(() =>
  Boolean(form.municipality_city.trim() && form.barangay.trim()),
);

const hasReportLocation = computed(
  () => hasCoordinates.value || hasAdministrativeLocation.value,
);

const fileTotalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(form.media.length / FILES_PER_PAGE),
  ),
);

const pagedFiles = computed(() => {
  const start = (filePage.value - 1) * FILES_PER_PAGE;

  return form.media
    .slice(start, start + FILES_PER_PAGE)
    .map((file, localIndex) => {
      const index = start + localIndex;

      return {
        id: `${file.name}-${file.size}-${file.lastModified}-${index}`,
        file,
        index,
        isVideo: String(file.type || "").startsWith("video/"),
      };
    });
});

function notify(
  variant,
  title,
  message,
  primaryAction = null,
) {
  Object.assign(notification, {
    open: true,
    variant,
    title,
    message,
    primaryAction,
  });
}

function fileSignature(file) {
  return [
    file.name,
    file.size,
    file.lastModified,
    file.type,
  ].join("|");
}

function chooseFiles(event) {
  const selected = Array.from(event.target.files || []);
  const existing = new Set(form.media.map(fileSignature));
  const unique = selected.filter(
    (file) => !existing.has(fileSignature(file)),
  );

  const available = Math.max(0, MAX_FILES - form.media.length);
  const accepted = unique.slice(0, available);

  if (accepted.length) {
    form.media.push(...accepted);
    filePage.value = fileTotalPages.value;
  }

  if (
    selected.length > accepted.length ||
    unique.length > available
  ) {
    notify(
      "warning",
      t("report.tooManyFilesTitle"),
      t("report.tooManyFilesMessage"),
    );
  }

  /*
    Recreate the native input so the same file can be selected again after it
    has been removed from the evidence list.
  */
  fileInputKey.value += 1;
}

function removeFile(index) {
  form.media.splice(index, 1);

  filePage.value = Math.min(
    filePage.value,
    fileTotalPages.value,
  );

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

function validForSubmit() {
  if (form.description.trim().length < 10) {
    notify(
      "error",
      t("report.descriptionRequiredTitle"),
      t("report.descriptionRequiredMessage"),
    );
    return false;
  }

  if (!hasReportLocation.value) {
    notify(
      "error",
      t("report.locationRequiredTitle"),
      t("report.locationRequiredMessage"),
    );
    return false;
  }

  return true;
}

function call911({ close } = {}) {
  close?.();
  callConfirmation.value = false;
  window.location.href = "tel:911";
}

function confirmSubmit() {
  if (validForSubmit()) {
    confirmation.value = true;
  }
}

async function saveDraft() {
  if (isBusy.value) return;

  busyAction.value = "draft";

  try {
    await saveDeviceDraft();

    notify(
      "success",
      t("report.localDraftSaved"),
      t("report.localDraftSavedHelp"),
      {
        label: t("report.viewMyReports"),
        onClick: () => router.push("/citizen/my-reports"),
      },
    );
  } catch (error) {
    notify(
      "error",
      t("report.draftFailed"),
      firstApiError(
        error,
        t("report.draftFailedFallback"),
      ),
    );
  } finally {
    busyAction.value = null;
  }
}

async function submit({ close }) {
  if (!validForSubmit() || isBusy.value) return;

  busyAction.value = "submit";

  try {
    const result = await queueAndSubmit();

    close();

    if (!result.synced) {
      notify(
        result.failed ? "error" : "warning",
        result.failed ? t("report.submitFailed") : t("report.queuedTitle"),
        result.failed
          ? firstApiError(result.error, t("report.submitFailedFallback"))
          : t("report.queuedHelp"),
        {
          label: t("report.viewMyReports"),
          onClick: () => router.push("/citizen/my-reports"),
        },
      );
      return;
    }

    const data = result.data;

    notify(
      "success",
      t("report.reportSubmitted"),
      t("report.reportWaiting", {
        reference: data.report.reference_number,
      }),
      {
        label: t("report.trackReport"),
        onClick: () =>
          router.push(
            `/citizen/my-reports/${data.report.id}`,
          ),
      },
    );
  } catch (error) {
    notify(
      "error",
      t("report.submitFailed"),
      firstApiError(
        error,
        t("report.submitFailedFallback"),
      ),
    );
  } finally {
    busyAction.value = null;
  }
}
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
  width: min(1080px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.35rem clamp(1rem, 2.4vw, 1.6rem) 2.5rem;
}

.device-save-state{display:flex;align-items:flex-start;gap:.55rem;margin-bottom:.9rem;padding:.7rem .8rem;border:1px solid rgba(22,163,74,.22);border-radius:.8rem;background:rgba(22,163,74,.05)}
.device-save-state>svg{flex:0 0 auto;color:#16a34a}.device-save-state div{min-width:0}.device-save-state strong,.device-save-state span{display:block}.device-save-state strong{font-size:var(--bfp-font-label);color:var(--text-primary)}.device-save-state span{margin-top:.08rem;color:var(--text-secondary);font-size:var(--bfp-font-meta);line-height:1.42}.device-save-state.offline{border-color:rgba(220,38,38,.28);background:rgba(220,38,38,.055)}.device-save-state.offline>svg{color:#dc2626}

.emergency-card,
.intro-card,
.form-card,
.submission-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.emergency-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.75rem;
  align-items: center;
  margin-bottom: 0.9rem;
  padding: 0.82rem 0.9rem;
  border-color: rgba(217, 119, 6, 0.26);
  border-radius: 0.9rem;
  background: rgba(245, 158, 11, 0.055);
}

.emergency-icon {
  display: inline-flex;
  width: 2.55rem;
  height: 2.55rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.75rem;
  background: rgba(217, 119, 6, 0.1);
  color: #d97706;
}

.emergency-copy {
  min-width: 0;
}

.emergency-label,
.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.emergency-label {
  color: #b45309;
}

.emergency-copy strong {
  display: block;
  margin-top: 0.08rem;
  font-size: var(--bfp-font-label);
}

.emergency-copy p,
.intro-main p,
.section-heading p,
.submission-copy p {
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.call-btn {
  display: inline-flex;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.5rem 0.72rem;
  border: 1px solid #d97706;
  border-radius: 0.62rem;
  background: transparent;
  color: #b45309;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 820;
  text-decoration: none;
  cursor: pointer;
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.9rem;
  padding: 1rem;
  border-radius: 1rem;
}

.intro-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.75rem;
}

.intro-icon,
.section-icon,
.submission-icon,
.evidence-type-icon,
.risk-icon,
.upload-icon {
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

.intro-main h2 {
  margin: 0.14rem 0 0;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
}

.process-note {
  display: flex;
  max-width: 18rem;
  align-items: flex-start;
  gap: 0.45rem;
  flex-shrink: 0;
  padding: 0.58rem 0.64rem;
  border: 1px solid rgba(22, 163, 74, 0.18);
  border-radius: 0.72rem;
  background: rgba(22, 163, 74, 0.055);
  color: #15803d;
}

.process-note > span {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.process-note strong {
  font-size: var(--bfp-font-meta);
}

.process-note small {
  margin-top: 0.12rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.report-form {
  display: grid;
  gap: 0.9rem;
  min-width: 0;
  flex: 0 0 auto;
}

.form-card {
  min-width: 0;
  flex: 0 0 auto;
  overflow: visible;
  padding: 1rem;
  border-radius: 1rem;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.9rem;
  padding-bottom: 0.8rem;
  border-bottom: 1px solid var(--border-light);
}

.section-heading-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.62rem;
}

.section-icon {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: 0.76rem;
}

.section-heading h3 {
  margin: 0.08rem 0 0;
  font-size: var(--bfp-font-section);
}

.required-note,
.location-state,
.file-count {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  flex-shrink: 0;
  padding: 0.32rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  white-space: nowrap;
}

.required-note {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.18);
  background: rgba(220, 38, 38, 0.055);
}

.location-state.captured {
  color: #15803d;
  border-color: rgba(22, 163, 74, 0.2);
  background: rgba(22, 163, 74, 0.06);
}

.file-count {
  color: #7c3aed;
  border-color: rgba(124, 58, 237, 0.2);
  background: rgba(124, 58, 237, 0.06);
}

.field-grid,
.location-grid {
  display: grid;
  grid-template-columns: repeat(
    auto-fit,
    minmax(min(100%, 270px), 1fr)
  );
  gap: 0.75rem;
  min-width: 0;
}

.location-grid {
  margin-top: 0.85rem;
}

.field {
  position: relative;
  display: flex;
  min-width: 0;
  max-width: 100%;
  flex-direction: column;
  gap: 0.38rem;
}

.field.full-width {
  grid-column: 1 / -1;
}

.field-label {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-style: normal;
  font-weight: 760;
}

.field-label svg {
  flex-shrink: 0;
  color: var(--text-tertiary);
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
  border-radius: 0.65rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-body);
  outline: none;
  transition:
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.field input,
.field select {
  min-height: 2.75rem;
  padding: 0.62rem 0.7rem;
}

.field textarea {
  min-height: 7.5rem;
  padding: 0.7rem;
  line-height: 1.5;
  resize: vertical;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  border-color: rgba(255, 68, 68, 0.58);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.field-help,
.character-count {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.character-count {
  align-self: flex-end;
}

.field-footer {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.7rem;
}

.field-footer .character-count {
  flex-shrink: 0;
}

.risk-section {
  position: relative;
  min-width: 0;
  margin-top: 0.9rem;
  border: 1px solid rgba(220, 38, 38, 0.2);
  border-radius: 0.78rem;
  background: rgba(220, 38, 38, 0.045);
  overflow: visible;
  transition:
    border-color 0.18s ease,
    background 0.18s ease;
}

.risk-section:hover,
.risk-section.active {
  border-color: rgba(220, 38, 38, 0.36);
  background: rgba(220, 38, 38, 0.07);
}

.risk-card {
  position: relative;
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr);
  gap: 0.58rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  cursor: pointer;
}

.risk-card > input {
  position: absolute;
  inset: auto;
  width: 1px;
  height: 1px;
  overflow: hidden;
  opacity: 0;
  pointer-events: none;
}

.risk-check {
  display: inline-grid;
  width: 1.35rem;
  height: 1.35rem;
  place-items: center;
  border: 1px solid rgba(220, 38, 38, 0.32);
  border-radius: 0.36rem;
  background: var(--bg-primary);
  color: transparent;
}

.risk-section.active .risk-check {
  border-color: #dc2626;
  background: #dc2626;
  color: #fff;
}

.risk-icon {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.09);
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
  margin-top: 0.12rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.risk-details {
  min-width: 0;
  padding: 0.72rem;
  border-top: 1px solid rgba(220, 38, 38, 0.14);
  background: transparent;
}

.risk-details .field {
  min-width: 0;
}

.picker-shell {
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
}

.optional-map { margin-top: 0.8rem; }
.offline-map-note { display: flex; align-items: flex-start; gap: 0.62rem; margin-top: 0.8rem; padding: 0.78rem; border: 1px solid rgba(217, 119, 6, 0.25); border-radius: 0.78rem; background: rgba(217, 119, 6, 0.06); color: var(--text-secondary); font-size: var(--bfp-font-meta); line-height: 1.45; }
.offline-map-note svg { flex: 0 0 auto; color: #d97706; }
.offline-map-note strong, .offline-map-note span { display: block; }
.offline-map-note strong { color: var(--text-primary); }

.upload-zone {
  display: flex;
  min-height: 9.5rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  border: 1px dashed rgba(124, 58, 237, 0.34);
  border-radius: 0.82rem;
  background: rgba(124, 58, 237, 0.035);
  text-align: center;
  cursor: pointer;
  transition:
    border-color 0.18s ease,
    background 0.18s ease;
}

.upload-zone:hover {
  border-color: rgba(124, 58, 237, 0.58);
  background: rgba(124, 58, 237, 0.06);
}

.upload-icon {
  width: 2.7rem;
  height: 2.7rem;
  margin-bottom: 0.45rem;
  border-radius: 0.82rem;
  background: rgba(124, 58, 237, 0.09);
  color: #7c3aed;
}

.upload-zone strong {
  font-size: var(--bfp-font-label);
}

.upload-zone > span {
  margin-top: 0.18rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
}

.upload-zone small {
  margin-top: 0.35rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.upload-zone input {
  display: none;
}

.evidence-list-shell {
  margin-top: 0.75rem;
  padding: 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
}

.evidence-list {
  display: grid;
  gap: 0.42rem;
  min-height: 12rem;
  align-content: start;
}

.evidence-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  min-width: 0;
  min-height: 3.6rem;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-secondary);
}

.evidence-type-icon {
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 0.68rem;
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
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.remove-file {
  display: inline-flex;
  min-height: 2.15rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.42rem 0.55rem;
  border: 1px solid rgba(220, 38, 38, 0.16);
  border-radius: 0.55rem;
  background: rgba(220, 38, 38, 0.045);
  color: #dc2626;
  font: inherit;
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  cursor: pointer;
}

.mini-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  margin-top: 0.6rem;
  padding-top: 0.6rem;
  border-top: 1px solid var(--border-light);
}

.mini-pagination > span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.mini-pagination > div {
  display: flex;
  gap: 0.35rem;
}

.mini-pagination button {
  display: inline-flex;
  min-height: 2.1rem;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  padding: 0.4rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  cursor: pointer;
}

.mini-pagination button:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.submission-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.9rem 1rem;
  border-radius: 0.92rem;
}

.submission-copy {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.6rem;
}

.submission-icon {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: 0.75rem;
  background: rgba(22, 163, 74, 0.09);
  color: #16a34a;
}

.submission-copy strong {
  font-size: var(--bfp-font-label);
}

.actions {
  display: flex;
  flex-shrink: 0;
  gap: 0.55rem;
}

.btn {
  display: inline-flex;
  min-height: 2.55rem;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.55rem 0.78rem;
  border-radius: 0.62rem;
  font: inherit;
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

.spin {
  animation: spin 0.8s linear infinite;
}

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.compact-ui .content {
  padding-top: 1rem;
}

.compact-ui .form-card,
.compact-ui .intro-card {
  padding: 0.82rem;
}

.compact-ui .report-form {
  gap: 0.7rem;
}

.compact-ui .section-heading {
  margin-bottom: 0.7rem;
  padding-bottom: 0.65rem;
}

.compact-ui .field input,
.compact-ui .field select {
  min-height: 2.5rem;
}

.compact-ui .evidence-list {
  min-height: 10.8rem;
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

@media (max-width: 850px) {
  .intro-card,
  .submission-card {
    align-items: flex-start;
    flex-direction: column;
  }

  .process-note {
    max-width: none;
    width: 100%;
    box-sizing: border-box;
  }

  .actions {
    align-self: stretch;
    justify-content: flex-end;
  }
}

@media (max-width: 680px) {
  .content {
    padding: 1rem;
  }

  .emergency-card {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .call-btn {
    grid-column: 2;
    justify-self: start;
  }

  .section-heading {
    flex-direction: column;
  }

  .required-note,
  .location-state,
  .file-count {
    margin-left: 3.05rem;
  }

  .field-grid,
  .location-grid {
    grid-template-columns: 1fr;
  }

  .field.full-width {
    grid-column: auto;
  }

  .actions {
    width: 100%;
  }

  .actions .btn {
    flex: 1;
  }
}

@media (max-width: 500px) {
  .intro-main {
    align-items: flex-start;
  }

  .evidence-row {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .remove-file {
    grid-column: 2;
    justify-self: start;
  }

  .mini-pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .mini-pagination > div {
    width: 100%;
  }

  .mini-pagination button {
    flex: 1;
  }

  .submission-copy {
    align-items: flex-start;
  }

  .actions {
    flex-direction: column-reverse;
  }

  .actions .btn {
    width: 100%;
  }
}
</style>
