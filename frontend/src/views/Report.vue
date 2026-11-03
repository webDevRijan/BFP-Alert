<template>
  <MainLayout>
    <main
      class="guest-report-page"
      :class="{ compact: compactLayout, 'reduce-motion': reducedMotion }"
    >
      <div class="page-content">
        <section class="emergency-banner">
          <span class="icon-box warning"><TriangleAlert :size="21" /></span>
          <div>
            <strong>{{ t("emergencyTitle") }}</strong>
            <p>{{ t("emergencyHelp") }}</p>
          </div>
          <button
            type="button"
            class="danger-outline"
            @click="emergencyConfirmation = true"
          >
            <PhoneCall :size="16" />{{ t("call911") }}
          </button>
        </section>

        <section
          class="device-save-state"
          :class="{ offline: !online }"
          role="status"
        >
          <WifiOff v-if="!online" :size="18" />
          <HardDriveDownload v-else :size="18" />
          <div>
            <strong>{{
              !online ? t("offlineTitle") : t("deviceSaveTitle")
            }}</strong>
            <span>{{
              !online
                ? t("offlineHelp")
                : savedOnDeviceAt
                  ? t("savedOnDevice")
                  : t("deviceSaveHelp")
            }}</span>
          </div>
        </section>

        <PendingReportUploads kind="guest" />

        <section class="report-shell">
          <aside class="steps-panel">
            <div class="side-title">
              <span class="icon-box red"><Flame :size="21" /></span>
              <div>
                <span class="eyebrow">{{ t("guestReporting") }}</span>
                <h1>{{ t("pageTitle") }}</h1>
                <p>{{ t("pageHelp") }}</p>
              </div>
            </div>

            <div class="verification-note">
              <ShieldCheck :size="17" />
              <span>{{ t("verificationNote") }}</span>
            </div>

            <nav class="step-list" :aria-label="t('stepsAria')">
              <button
                v-for="(step, index) in steps"
                :key="step.key"
                type="button"
                class="step-item"
                :class="{
                  active: currentStep === index,
                  done: currentStep > index,
                }"
                @click="goToVisited(index)"
              >
                <span class="step-number">
                  <Check v-if="currentStep > index" :size="14" />
                  <template v-else>{{ index + 1 }}</template>
                </span>
                <span>
                  <strong>{{ step.title }}</strong>
                  <small>{{ step.help }}</small>
                </span>
                <ChevronRight :size="16" />
              </button>
            </nav>

            <div class="safety-note">
              <ShieldAlert :size="17" />
              <span>{{ t("safetyNote") }}</span>
            </div>
          </aside>

          <form class="form-panel" @submit.prevent="confirmSubmit">
            <div class="mobile-progress">
              <div>
                <span>{{
                  t("stepOf", { step: currentStep + 1, total: 4 })
                }}</span
                ><strong>{{ steps[currentStep].title }}</strong>
              </div>
              <span class="track"
                ><span :style="{ width: `${(currentStep + 1) * 25}%` }"></span
              ></span>
            </div>

            <section v-show="currentStep === 0">
              <SectionHeading
                :icon="Flame"
                tone="red"
                :eyebrow="t('step1')"
                :title="t('incidentTitle')"
                :help="t('incidentHelp')"
              />
              <div class="grid">
                <label class="field">
                  <span
                    >{{ t("incidentType") }}
                    <small>{{ t("required") }}</small></span
                  >
                  <select v-model="form.incident_type">
                    <option value="fire">{{ t("fire") }}</option>
                    <option value="smoke">{{ t("smoke") }}</option>
                    <option value="chemical">{{ t("chemical") }}</option>
                    <option value="other">{{ t("other") }}</option>
                  </select>
                </label>
                <label class="field">
                  <span
                    >{{ t("severity") }}
                    <small>{{ t("required") }}</small></span
                  >
                  <select v-model="form.severity_reported">
                    <option value="low">{{ t("low") }}</option>
                    <option value="medium">{{ t("medium") }}</option>
                    <option value="high">{{ t("high") }}</option>
                    <option value="critical">{{ t("critical") }}</option>
                  </select>
                </label>
                <label class="field full">
                  <span
                    >{{ t("shortTitle") }}
                    <small>{{ t("optional") }}</small></span
                  >
                  <input
                    v-model.trim="form.title"
                    maxlength="255"
                    :placeholder="t('titlePlaceholder')"
                  />
                </label>
                <label class="field full">
                  <span
                    >{{ t("description") }}
                    <small>{{ t("required") }}</small></span
                  >
                  <textarea
                    v-model.trim="form.description"
                    rows="5"
                    maxlength="4000"
                    :placeholder="t('descriptionPlaceholder')"
                  ></textarea>
                  <small class="counter"
                    >{{ form.description.length }}/4000</small
                  >
                </label>
              </div>

              <label
                class="risk-row"
                :class="{ selected: form.people_at_risk }"
              >
                <input v-model="form.people_at_risk" type="checkbox" />
                <span class="check-box"><Check :size="14" /></span>
                <span
                  ><strong>{{ t("peopleRisk") }}</strong
                  ><small>{{ t("peopleRiskHelp") }}</small></span
                >
              </label>

              <label v-if="form.people_at_risk" class="field">
                <span
                  >{{ t("riskDetails") }}
                  <small>{{ t("optional") }}</small></span
                >
                <input
                  v-model.trim="form.people_at_risk_details"
                  maxlength="500"
                  :placeholder="t('riskPlaceholder')"
                />
              </label>
            </section>

            <section v-show="currentStep === 1">
              <SectionHeading
                :icon="MapPinned"
                tone="blue"
                :eyebrow="t('step2')"
                :title="t('locationTitle')"
                :help="t('locationHelp')"
              />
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
              <div v-if="online" class="map-shell optional-map">
                <IncidentLocationPicker
                  v-model="location"
                  @location-error="
                    notify('warning', t('locationUnavailable'), $event)
                  "
                />
              </div>
              <div v-else class="offline-map-note">
                <WifiOff :size="16" /><span
                  ><strong>{{ t("offlineMapTitle") }}</strong
                  >{{ t("offlineMapHelp") }}</span
                >
              </div>
              <div class="location-state" :class="{ ready: hasReportLocation }">
                <MapPin :size="16" />
                <span>
                  <strong>{{
                    hasCoordinates
                      ? t("locationSelected")
                      : hasAdministrativeLocation
                        ? t("locationAreaSelected")
                        : t("locationRequired")
                  }}</strong>
                  {{
                    hasCoordinates
                      ? `${Number(location.lat).toFixed(5)}, ${Number(location.lng).toFixed(5)}`
                      : hasAdministrativeLocation
                        ? locationSummary
                        : t("locationRequiredHelp")
                  }}
                </span>
              </div>
            </section>

            <section v-show="currentStep === 2">
              <SectionHeading
                :icon="Camera"
                tone="purple"
                :eyebrow="t('step3')"
                :title="t('evidenceTitle')"
                :help="t('evidenceHelp')"
              />
              <label class="upload-zone">
                <span class="icon-box purple"><UploadCloud :size="23" /></span>
                <strong>{{ t("selectFiles") }}</strong>
                <p>{{ t("fileRules") }}</p>
                <small>{{
                  t("fileCount", { count: form.media.length })
                }}</small>
                <input
                  ref="fileInput"
                  type="file"
                  multiple
                  accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                  @change="chooseFiles"
                />
              </label>

              <div v-if="form.media.length" class="file-list">
                <article
                  v-for="(file, index) in form.media"
                  :key="`${file.name}-${file.size}-${index}`"
                >
                  <span class="icon-box purple small"
                    ><Video
                      v-if="file.type.startsWith('video/')"
                      :size="16" /><ImageIcon v-else :size="16"
                  /></span>
                  <span
                    ><strong>{{ file.name }}</strong
                    ><small>{{ formatFileSize(file.size) }}</small></span
                  >
                  <button
                    type="button"
                    :aria-label="t('removeFile')"
                    @click="form.media.splice(index, 1)"
                  >
                    <X :size="16" />
                  </button>
                </article>
              </div>
              <div v-else class="empty-evidence">
                <CameraOff :size="20" /><span
                  ><strong>{{ t("noEvidence") }}</strong
                  ><small>{{ t("noEvidenceHelp") }}</small></span
                >
              </div>
              <div class="safety-callout">
                <ShieldAlert :size="17" /><span>{{ t("evidenceSafety") }}</span>
              </div>
            </section>

            <section v-show="currentStep === 3">
              <SectionHeading
                :icon="ClipboardCheck"
                tone="green"
                :eyebrow="t('step4')"
                :title="t('reviewTitle')"
                :help="t('reviewHelp')"
              />
              <div class="contact-box">
                <div class="contact-head">
                  <UserRound :size="18" /><span
                    ><strong>{{ t("contactTitle") }}</strong
                    ><small>{{ t("contactHelp") }}</small></span
                  ><em>{{ t("optional") }}</em>
                </div>
                <div class="grid">
                  <label class="field"
                    ><span>{{ t("name") }}</span
                    ><input
                      v-model.trim="form.reporter_name"
                      maxlength="150"
                      autocomplete="name"
                  /></label>
                  <label class="field"
                    ><span>{{ t("phone") }}</span
                    ><input
                      v-model.trim="form.reporter_phone"
                      maxlength="50"
                      type="tel"
                      autocomplete="tel"
                  /></label>
                  <label class="field full"
                    ><span>{{ t("email") }}</span
                    ><input
                      v-model.trim="form.reporter_email"
                      maxlength="255"
                      type="email"
                      autocomplete="email"
                  /></label>
                </div>
              </div>

              <div class="review-grid">
                <article>
                  <span class="icon-box red small"><Flame :size="16" /></span>
                  <div>
                    <small>{{ t("reviewIncident") }}</small
                    ><strong>{{ incidentLabel }} · {{ severityLabel }}</strong
                    ><span>{{ form.title || t("noTitle") }}</span>
                  </div>
                </article>
                <article>
                  <span class="icon-box blue small"><MapPin :size="16" /></span>
                  <div>
                    <small>{{ t("reviewLocation") }}</small
                    ><strong>{{
                      hasCoordinates
                        ? t("locationSelected")
                        : hasAdministrativeLocation
                          ? t("locationAreaSelected")
                          : t("locationMissing")
                    }}</strong
                    ><span>{{
                      locationSummary ||
                      (hasCoordinates
                        ? `${Number(location.lat).toFixed(5)}, ${Number(location.lng).toFixed(5)}`
                        : t("noLocationText"))
                    }}</span>
                  </div>
                </article>
                <article>
                  <span class="icon-box purple small"
                    ><Files :size="16"
                  /></span>
                  <div>
                    <small>{{ t("reviewEvidence") }}</small
                    ><strong>{{
                      t("fileCount", { count: form.media.length })
                    }}</strong
                    ><span>{{ t("evidenceOptional") }}</span>
                  </div>
                </article>
                <article>
                  <span class="icon-box green small"
                    ><UserRoundCheck :size="16"
                  /></span>
                  <div>
                    <small>{{ t("reviewContact") }}</small
                    ><strong>{{
                      hasContact ? t("contactProvided") : t("contactMissing")
                    }}</strong
                    ><span>{{ t("contactOptional") }}</span>
                  </div>
                </article>
              </div>

              <div class="submit-note">
                <ShieldCheck :size="17" /><span>{{ t("submitNote") }}</span>
              </div>
            </section>

            <footer class="form-actions">
              <button
                v-if="currentStep > 0"
                type="button"
                class="secondary-btn"
                :disabled="busy"
                @click="currentStep--"
              >
                <ChevronLeft :size="16" />{{ t("previous") }}
              </button>
              <button
                v-else
                type="button"
                class="secondary-btn"
                :disabled="busy || draftBusy"
                @click="saveDraft"
              >
                <LoaderCircle v-if="draftBusy" :size="16" class="spin" />
                <Save v-else :size="16" />{{
                  draftBusy ? t("savingDraft") : t("saveDraft")
                }}
              </button>
              <button
                v-if="currentStep < 3"
                type="button"
                class="primary-btn"
                @click="nextStep"
              >
                {{ t("continue") }}<ChevronRight :size="16" />
              </button>
              <button v-else type="submit" class="primary-btn" :disabled="busy">
                <LoaderCircle v-if="busy" :size="16" class="spin" /><Send
                  v-else
                  :size="16"
                />{{ busy ? t("submitting") : t("submit") }}
              </button>
            </footer>
          </form>
        </section>
      </div>

      <ConfirmationModal
        v-model="confirmation"
        variant="primary"
        :title="t('confirmTitle')"
        :description="t('confirmHelp')"
        :confirm-text="t('submit')"
        :loading="busy"
        @confirm="submitReport"
      />
      <ConfirmationModal
        v-model="emergencyConfirmation"
        variant="danger"
        :title="t('callConfirmTitle')"
        :description="t('callConfirmHelp')"
        :confirm-text="t('call911')"
        @confirm="call911"
      />
      <NotificationModal
        v-model="notification.open"
        :variant="notification.variant"
        :title="notification.title"
        :message="notification.message"
        :primary-action="notification.primaryAction"
      />
    </main>
  </MainLayout>
</template>

<script setup>
import {
  computed,
  defineComponent,
  h,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
} from "vue";
import { useRouter } from "vue-router";
import {
  Camera,
  CameraOff,
  Check,
  ChevronLeft,
  ChevronRight,
  ClipboardCheck,
  Files,
  Flame,
  HardDriveDownload,
  Image as ImageIcon,
  LoaderCircle,
  MapPin,
  MapPinned,
  PhoneCall,
  Save,
  Send,
  ShieldAlert,
  ShieldCheck,
  TriangleAlert,
  UploadCloud,
  UserRound,
  UserRoundCheck,
  Video,
  WifiOff,
  X,
} from "lucide-vue-next";
import MainLayout from "../layouts/MainLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import IncidentLocationPicker from "../components/IncidentLocationPicker.vue";
import OfflineLocationSelector from "../components/OfflineLocationSelector.vue";
import PendingReportUploads from "../components/PendingReportUploads.vue";
import { firstApiError } from "../utils/incidentUi";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useConnectivity } from "../composables/useConnectivity";
import { useOfflineReportForm } from "../composables/useOfflineReportForm";
import "../styles/bfpTypography.css";

const MAX_FILES = 5;
const MAX_SIZE = 25 * 1024 * 1024;
const ACCEPTED = new Set([
  "image/jpeg",
  "image/png",
  "image/webp",
  "video/mp4",
  "video/webm",
  "video/quicktime",
]);

const messages = {
  en: {
    emergencyTitle: "Move to safety first.",
    emergencyHelp:
      "If anyone is in immediate danger, call 911. Do not approach a fire or hazardous area just to complete this form.",
    call911: "Call 911",
    guestReporting: "Public emergency reporting",
    pageTitle: "Guest Emergency Report",
    pageHelp: "Report an incident without creating an account.",
    verificationNote:
      "Guest submissions remain unverified until authorized BFP personnel review them.",
    stepsAria: "Guest report steps",
    offlineTitle: "Offline mode",
    offlineHelp:
      "Your progress is saved on this device. This report has not reached BFP and can only be sent when internet access returns.",
    deviceSaveTitle: "Device protection active",
    deviceSaveHelp:
      "Your progress will be saved privately on this device as you type.",
    savedOnDevice: "Your latest changes are saved on this device.",
    saveDraft: "Save on device",
    savingDraft: "Saving...",
    draftSavedTitle: "Draft saved on this device",
    draftSavedHelp: "This private draft has not been sent to BFP.",
    queuedTitle: "Report saved for upload",
    queuedHelp:
      "This report has not reached BFP yet. It will send automatically when internet access is available.",
    incidentStep: "Incident",
    incidentStepHelp: "What you observed",
    locationStep: "Location",
    locationStepHelp: "Where it is happening",
    evidenceStep: "Evidence",
    evidenceStepHelp: "Optional photos or videos",
    reviewStep: "Contact & Review",
    reviewStepHelp: "Final check before sending",
    safetyNote:
      "Report only what you can observe from a safe location. Evacuation and emergency calling take priority.",
    stepOf: "Step {step} of {total}",
    step1: "Step 1 · Incident",
    incidentTitle: "Tell BFP what you observed",
    incidentHelp: "Use clear, factual information and avoid guessing.",
    incidentType: "Incident type",
    required: "Required",
    fire: "Fire",
    smoke: "Smoke",
    chemical: "Chemical incident",
    other: "Other emergency",
    severity: "Observed severity",
    low: "Low",
    medium: "Medium",
    high: "High",
    critical: "Critical",
    shortTitle: "Short title",
    optional: "Optional",
    titlePlaceholder: "Example: House fire near public market",
    description: "Description",
    descriptionPlaceholder: "Describe what you can safely observe...",
    peopleRisk: "People may be trapped, injured, or in immediate danger",
    peopleRiskHelp:
      "Select only when you have a reasonable basis for this information.",
    riskDetails: "People-at-risk details",
    riskPlaceholder: "Optional details that may help responders.",
    step2: "Step 2 · Location",
    locationTitle: "Select the incident location",
    locationHelp:
      "The municipality and barangay lists work offline. GPS and the map are optional when internet is available.",
    offlineMapTitle: "Offline location mode",
    offlineMapHelp:
      "The map is unavailable, but your selected municipality, barangay, and location details are saved on this device.",
    locationUnavailable: "Location unavailable",
    locationSelected: "GPS location selected",
    locationAreaSelected: "Area selected",
    locationRequired: "Location required",
    locationRequiredHelp:
      "Select a municipality and barangay, or use GPS before continuing.",
    barangay: "Barangay",
    landmark: "Landmark",
    address: "Address / location description",
    addressPlaceholder: "House, street, sitio, or useful location description",
    step3: "Step 3 · Evidence",
    evidenceTitle: "Add evidence only when it is safe",
    evidenceHelp: "Photos and videos are optional.",
    selectFiles: "Select photos or videos",
    fileRules: "JPEG, PNG, WebP, MP4, WebM, MOV · max 5 files · 25 MB each",
    fileCount: "{count} file(s) selected",
    removeFile: "Remove file",
    noEvidence: "No evidence selected",
    noEvidenceHelp:
      "A clear description and accurate location are more important than taking a risky photo.",
    evidenceSafety:
      "Never move closer to flames, smoke, chemicals, traffic, or another hazard just to capture evidence.",
    fileLimitTitle: "Evidence limit reached",
    fileLimitHelp: "You can attach up to 5 files.",
    fileTypeTitle: "Unsupported file",
    fileTypeHelp: "Only JPEG, PNG, WebP, MP4, WebM, and MOV are accepted.",
    fileSizeTitle: "File too large",
    fileSizeHelp: "Each file must be 25 MB or smaller.",
    step4: "Step 4 · Contact & Review",
    reviewTitle: "Review before sending",
    reviewHelp:
      "Contact information is optional. BFP may use it for follow-up questions.",
    contactTitle: "Optional reporter contact",
    contactHelp: "You may leave these fields blank.",
    name: "Name",
    phone: "Phone",
    email: "Email",
    reviewIncident: "Incident",
    noTitle: "No short title",
    reviewLocation: "Location",
    locationMissing: "Not selected",
    noLocationText: "No barangay, landmark, or address added",
    reviewEvidence: "Evidence",
    evidenceOptional: "Evidence is optional",
    reviewContact: "Contact",
    contactProvided: "Contact provided",
    contactMissing: "No contact provided",
    contactOptional: "Contact is optional",
    submitNote:
      "Submitting creates an unverified guest report for BFP review. Verification and operational decisions remain with authorized BFP personnel.",
    previous: "Previous",
    continue: "Continue",
    submitting: "Submitting...",
    submit: "Submit report",
    incompleteTitle: "Report incomplete",
    incompleteHelp: "Provide at least 10 characters describing the incident.",
    confirmTitle: "Submit this report to BFP?",
    confirmHelp:
      "Review the incident and location details before continuing. This creates an unverified guest report for BFP review.",
    callConfirmTitle: "Call emergency hotline 911?",
    callConfirmHelp:
      "Continue only if you need immediate emergency assistance. A BFP-Alert report is separate from a 911 call.",
    submittedTitle: "Report submitted",
    submittedHelp: "{reference} was received and is awaiting BFP verification.",
    returnHome: "Return home",
    submitError: "Unable to submit report",
    connectionHelp: "Check your connection and try again.",
  },
  fil: {
    emergencyTitle: "Pumunta muna sa ligtas na lugar.",
    emergencyHelp:
      "Kung may agarang panganib sa sinuman, tumawag sa 911. Huwag lumapit sa sunog o hazard para lamang matapos ang form.",
    call911: "Tumawag sa 911",
    guestReporting: "Public emergency reporting",
    pageTitle: "Guest Emergency Report",
    pageHelp: "Mag-report ng incident nang hindi gumagawa ng account.",
    verificationNote:
      "Mananatiling unverified ang guest submission hanggang ma-review ng awtorisadong BFP personnel.",
    stepsAria: "Mga hakbang sa guest report",
    offlineTitle: "Offline mode",
    offlineHelp:
      "Naka-save sa device ang progress. Hindi pa natatanggap ng BFP ang report at maipapadala lamang kapag bumalik ang internet.",
    deviceSaveTitle: "Aktibo ang device protection",
    deviceSaveHelp:
      "Pribadong mase-save sa device ang progress habang nagta-type.",
    savedOnDevice: "Naka-save sa device ang pinakabagong pagbabago.",
    saveDraft: "I-save sa device",
    savingDraft: "Sine-save...",
    draftSavedTitle: "Naka-save ang draft sa device",
    draftSavedHelp: "Pribadong draft ito at hindi pa naipapadala sa BFP.",
    queuedTitle: "Naka-save ang report para sa upload",
    queuedHelp:
      "Hindi pa natatanggap ng BFP ang report. Awtomatiko itong ipapadala kapag may internet.",
    incidentStep: "Incident",
    incidentStepHelp: "Ano ang naobserbahan",
    locationStep: "Location",
    locationStepHelp: "Saan ito nangyayari",
    evidenceStep: "Evidence",
    evidenceStepHelp: "Optional photos o videos",
    reviewStep: "Contact at Review",
    reviewStepHelp: "Final check bago ipadala",
    safetyNote:
      "I-report lamang ang makikita mula sa ligtas na lugar. Mas mahalaga ang evacuation at emergency calling.",
    stepOf: "Hakbang {step} sa {total}",
    step1: "Hakbang 1 · Incident",
    incidentTitle: "Sabihin sa BFP ang iyong naobserbahan",
    incidentHelp:
      "Gumamit ng malinaw at factual na impormasyon at huwag manghula.",
    incidentType: "Uri ng incident",
    required: "Required",
    fire: "Sunog",
    smoke: "Usok",
    chemical: "Chemical incident",
    other: "Ibang emergency",
    severity: "Observed severity",
    low: "Mababa",
    medium: "Katamtaman",
    high: "Mataas",
    critical: "Critical",
    shortTitle: "Maikling title",
    optional: "Optional",
    titlePlaceholder: "Halimbawa: House fire malapit sa public market",
    description: "Description",
    descriptionPlaceholder: "Ilarawan ang ligtas mong nakikita...",
    peopleRisk:
      "Maaaring may taong na-trap, nasugatan, o nasa agarang panganib",
    peopleRiskHelp: "Piliin lamang kung may makatwirang basehan.",
    riskDetails: "Detalye ng taong nasa panganib",
    riskPlaceholder: "Optional details para sa responders.",
    step2: "Hakbang 2 · Location",
    locationTitle: "Piliin ang lokasyon ng insidente",
    locationHelp:
      "Gumagana offline ang listahan ng munisipalidad at barangay. Opsyonal ang GPS at mapa kapag may internet.",
    offlineMapTitle: "Offline location mode",
    offlineMapHelp:
      "Hindi available ang mapa, ngunit naka-save sa device ang napiling munisipalidad, barangay, at detalye ng lokasyon.",
    locationUnavailable: "Hindi available ang location",
    locationSelected: "Napili ang GPS location",
    locationAreaSelected: "Napili ang lugar",
    locationRequired: "Kailangan ang location",
    locationRequiredHelp:
      "Piliin ang munisipalidad at barangay, o gamitin ang GPS bago magpatuloy.",
    barangay: "Barangay",
    landmark: "Landmark",
    address: "Address / location description",
    addressPlaceholder: "House, street, sitio, o useful location description",
    step3: "Hakbang 3 · Evidence",
    evidenceTitle: "Magdagdag lamang ng evidence kung ligtas",
    evidenceHelp: "Optional ang photos at videos.",
    selectFiles: "Pumili ng photos o videos",
    fileRules:
      "JPEG, PNG, WebP, MP4, WebM, MOV · max 5 files · 25 MB bawat file",
    fileCount: "{count} file(s) selected",
    removeFile: "Alisin ang file",
    noEvidence: "Walang napiling evidence",
    noEvidenceHelp:
      "Mas mahalaga ang malinaw na description at tamang location kaysa sa delikadong pagkuha ng photo.",
    evidenceSafety:
      "Huwag lumapit sa apoy, usok, chemicals, traffic, o ibang hazard para lamang kumuha ng evidence.",
    fileLimitTitle: "Naabot ang evidence limit",
    fileLimitHelp: "Hanggang 5 files lamang.",
    fileTypeTitle: "Hindi supported ang file",
    fileTypeHelp: "JPEG, PNG, WebP, MP4, WebM, at MOV lamang.",
    fileSizeTitle: "Masyadong malaki ang file",
    fileSizeHelp: "Dapat 25 MB o mas maliit ang bawat file.",
    step4: "Hakbang 4 · Contact at Review",
    reviewTitle: "I-review bago ipadala",
    reviewHelp:
      "Optional ang contact information. Maaaring gamitin ito ng BFP para sa follow-up.",
    contactTitle: "Optional reporter contact",
    contactHelp: "Maaaring iwanang blanko ang fields.",
    name: "Pangalan",
    phone: "Telepono",
    email: "Email",
    reviewIncident: "Incident",
    noTitle: "Walang short title",
    reviewLocation: "Location",
    locationMissing: "Hindi napili",
    noLocationText: "Walang barangay, landmark, o address",
    reviewEvidence: "Evidence",
    evidenceOptional: "Optional ang evidence",
    reviewContact: "Contact",
    contactProvided: "May contact",
    contactMissing: "Walang contact",
    contactOptional: "Optional ang contact",
    submitNote:
      "Ang submission ay gagawa ng unverified guest report para sa BFP review. Ang verification at operational decisions ay mananatili sa awtorisadong BFP personnel.",
    previous: "Bumalik",
    continue: "Magpatuloy",
    submitting: "Isinusumite...",
    submit: "Isumite ang report",
    incompleteTitle: "Hindi kumpleto ang report",
    incompleteHelp: "Magbigay ng hindi bababa sa 10 characters na description.",
    confirmTitle: "Isumite ang report na ito sa BFP?",
    confirmHelp:
      "I-review ang incident at location bago magpatuloy. Gagawa ito ng unverified guest report para sa BFP review.",
    callConfirmTitle: "Tumawag sa emergency hotline 911?",
    callConfirmHelp:
      "Magpatuloy lamang kung kailangan ng agarang emergency assistance. Hiwalay ang BFP-Alert report sa 911 call.",
    submittedTitle: "Naisumite ang report",
    submittedHelp:
      "Natanggap ang {reference} at naghihintay ng BFP verification.",
    returnHome: "Bumalik sa home",
    submitError: "Hindi maisumite ang report",
    connectionHelp: "Suriin ang connection at subukan muli.",
  },
};

const SectionHeading = defineComponent({
  props: {
    icon: Object,
    tone: String,
    eyebrow: String,
    title: String,
    help: String,
  },
  setup(props) {
    return () =>
      h("div", { class: "section-heading" }, [
        h("span", { class: ["icon-box", props.tone] }, [
          h(props.icon, { size: 20 }),
        ]),
        h("div", {}, [
          h("span", { class: "eyebrow" }, props.eyebrow),
          h("h2", {}, props.title),
          h("p", {}, props.help),
        ]),
      ]);
  },
});

const router = useRouter();
const { compactLayout, reducedMotion } = useTheme();
const { t, locale } = useI18n(messages);
const { online } = useConnectivity();

const currentStep = ref(0);
const highestVisited = ref(0);
const confirmation = ref(false);
const emergencyConfirmation = ref(false);
const busy = ref(false);
const draftBusy = ref(false);
const fileInput = ref(null);
const location = ref({ lat: null, lng: null });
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
  barangay: "",
  barangay_psgc_code: "",
  address: "",
  landmark: "",
  reporter_name: "",
  reporter_phone: "",
  reporter_email: "",
  media: [],
});
const notification = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  primaryAction: null,
});

const { clientSubmissionId, savedOnDeviceAt, saveDeviceDraft, queueAndSubmit } =
  useOfflineReportForm({
    kind: "guest",
    form,
    location,
    onRestored: () => notify("info", t("draftSavedTitle"), t("savedOnDevice")),
    onStorageError: (message) => notify("error", t("submitError"), message),
  });

function resetReportForm() {
  form.title = "";
  form.incident_type = "fire";
  form.description = "";
  form.severity_reported = "medium";
  form.people_at_risk = false;
  form.people_at_risk_details = "";
  form.province = "Oriental Mindoro";
  form.municipality_city = "";
  form.municipality_psgc_code = "";
  form.barangay = "";
  form.barangay_psgc_code = "";
  form.address = "";
  form.landmark = "";
  form.reporter_name = "";
  form.reporter_phone = "";
  form.reporter_email = "";
  form.media.splice(0, form.media.length);
  location.value.lat = null;
  location.value.lng = null;
  currentStep.value = 0;
  highestVisited.value = 0;
  confirmation.value = false;
  savedOnDeviceAt.value = null;
  if (fileInput.value) fileInput.value.value = "";
}

function handleOfflineReportsChanged(event) {
  if (event.detail?.action !== "deleted") return;
  if (event.detail?.clientSubmissionId !== clientSubmissionId.value) return;
  resetReportForm();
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

const steps = computed(() => [
  { key: "incident", title: t("incidentStep"), help: t("incidentStepHelp") },
  { key: "location", title: t("locationStep"), help: t("locationStepHelp") },
  { key: "evidence", title: t("evidenceStep"), help: t("evidenceStepHelp") },
  { key: "review", title: t("reviewStep"), help: t("reviewStepHelp") },
]);
const hasCoordinates = computed(
  () => location.value?.lat != null && location.value?.lng != null,
);
const hasAdministrativeLocation = computed(() =>
  Boolean(form.municipality_city.trim() && form.barangay.trim()),
);
const hasReportLocation = computed(
  () => hasCoordinates.value || hasAdministrativeLocation.value,
);
const hasContact = computed(() =>
  Boolean(
    form.reporter_name.trim() ||
    form.reporter_phone.trim() ||
    form.reporter_email.trim(),
  ),
);
const incidentLabel = computed(
  () =>
    ({
      fire: t("fire"),
      smoke: t("smoke"),
      chemical: t("chemical"),
      other: t("other"),
    })[form.incident_type] || form.incident_type,
);
const severityLabel = computed(
  () =>
    ({
      low: t("low"),
      medium: t("medium"),
      high: t("high"),
      critical: t("critical"),
    })[form.severity_reported] || form.severity_reported,
);
const locationSummary = computed(() =>
  [
    form.barangay,
    form.municipality_city,
    form.province,
    form.landmark,
    form.address,
  ]
    .filter(Boolean)
    .join(" · "),
);

function notify(variant, title, message, primaryAction = null) {
  Object.assign(notification, {
    open: true,
    variant,
    title,
    message,
    primaryAction,
  });
}
function validateIncident() {
  if (form.description.trim().length < 10) {
    notify("warning", t("incompleteTitle"), t("incompleteHelp"));
    return false;
  }
  return true;
}
function validateLocation() {
  if (!hasReportLocation.value) {
    notify("warning", t("locationRequired"), t("locationRequiredHelp"));
    return false;
  }
  return true;
}
function nextStep() {
  if (currentStep.value === 0 && !validateIncident()) return;
  if (currentStep.value === 1 && !validateLocation()) return;
  currentStep.value = Math.min(3, currentStep.value + 1);
  highestVisited.value = Math.max(highestVisited.value, currentStep.value);
}
function goToVisited(index) {
  if (index <= highestVisited.value) currentStep.value = index;
}

function chooseFiles(event) {
  const selected = Array.from(event.target.files || []);
  const next = [...form.media];
  for (const file of selected) {
    if (next.length >= MAX_FILES) {
      notify("warning", t("fileLimitTitle"), t("fileLimitHelp"));
      break;
    }
    if (!ACCEPTED.has(file.type)) {
      notify(
        "warning",
        t("fileTypeTitle"),
        `${file.name}: ${t("fileTypeHelp")}`,
      );
      continue;
    }
    if (file.size > MAX_SIZE) {
      notify(
        "warning",
        t("fileSizeTitle"),
        `${file.name}: ${t("fileSizeHelp")}`,
      );
      continue;
    }
    if (
      !next.some(
        (x) =>
          x.name === file.name &&
          x.size === file.size &&
          x.lastModified === file.lastModified,
      )
    )
      next.push(file);
  }
  form.media = next.slice(0, MAX_FILES);
  if (fileInput.value) fileInput.value.value = "";
}
function formatFileSize(bytes) {
  return bytes < 1024 * 1024
    ? `${(bytes / 1024).toFixed(1)} KB`
    : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
function call911({ close } = {}) {
  close?.();
  emergencyConfirmation.value = false;
  window.location.href = "tel:911";
}
async function saveDraft() {
  if (draftBusy.value) return;
  draftBusy.value = true;
  try {
    await saveDeviceDraft();
    notify("success", t("draftSavedTitle"), t("draftSavedHelp"));
  } catch (error) {
    notify("error", t("submitError"), error?.message || t("connectionHelp"));
  } finally {
    draftBusy.value = false;
  }
}
function confirmSubmit() {
  if (!validateIncident()) {
    currentStep.value = 0;
    return;
  }
  if (!validateLocation()) {
    currentStep.value = 1;
    highestVisited.value = Math.max(highestVisited.value, 1);
    return;
  }
  confirmation.value = true;
}
async function submitReport({ close } = {}) {
  if (busy.value) return;
  busy.value = true;
  try {
    const result = await queueAndSubmit();
    close?.();
    confirmation.value = false;
    if (!result.synced) {
      notify(
        result.failed ? "error" : "warning",
        result.failed ? t("submitError") : t("queuedTitle"),
        result.failed
          ? firstApiError(result.error, t("connectionHelp"))
          : t("queuedHelp"),
        { label: t("returnHome"), onClick: () => router.push("/") },
      );
      return;
    }
    const data = result.data;
    notify(
      "success",
      t("submittedTitle"),
      t("submittedHelp", { reference: data.report.reference_number }),
      { label: t("returnHome"), onClick: () => router.push("/") },
    );
  } catch (error) {
    notify(
      "error",
      t("submitError"),
      firstApiError(error, t("connectionHelp")),
    );
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.guest-report-page {
  min-height: 100vh;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}
.page-content {
  box-sizing: border-box;
  width: min(1180px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.25rem clamp(1rem, 2.4vw, 1.6rem) 2.2rem;
}
.device-save-state {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  margin-bottom: 0.8rem;
  padding: 0.65rem 0.75rem;
  border: 1px solid rgba(22, 163, 74, 0.22);
  border-radius: 0.75rem;
  background: rgba(22, 163, 74, 0.05);
}
.device-save-state > svg {
  flex: 0 0 auto;
  color: #16a34a;
}
.device-save-state strong,
.device-save-state span {
  display: block;
}
.device-save-state strong {
  font-size: var(--bfp-font-label);
}
.device-save-state span {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}
.device-save-state.offline {
  border-color: rgba(220, 38, 38, 0.28);
  background: rgba(220, 38, 38, 0.055);
}
.device-save-state.offline > svg {
  color: #dc2626;
}
.emergency-banner,
.report-shell {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}
.emergency-banner {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-bottom: 0.8rem;
  padding: 0.75rem;
  border-color: rgba(217, 119, 6, 0.25);
  border-radius: 0.85rem;
  background: rgba(217, 119, 6, 0.05);
}
.emergency-banner strong {
  font-size: var(--bfp-font-label);
}
.emergency-banner p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}
.icon-box {
  display: inline-grid;
  width: 2.45rem;
  height: 2.45rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.72rem;
}
.icon-box.small {
  width: 2.15rem;
  height: 2.15rem;
}
.warning {
  color: #d97706;
  background: rgba(217, 119, 6, 0.1);
}
.red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}
.blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}
.purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}
.green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}
.danger-outline,
.primary-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 2.4rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.68rem;
  border-radius: 0.58rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}
.danger-outline {
  border: 1px solid #dc2626;
  background: rgba(220, 38, 38, 0.06);
  color: #dc2626;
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
button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.report-shell {
  display: grid;
  grid-template-columns: minmax(min(100%, 270px), 0.32fr) minmax(0, 0.68fr);
  overflow: hidden;
  border-radius: 1rem;
}
.steps-panel {
  padding: 1rem;
  border-right: 1px solid var(--border-light);
  background:
    linear-gradient(160deg, rgba(220, 38, 38, 0.04), transparent 45%),
    var(--bg-secondary);
}
.side-title {
  display: flex;
  gap: 0.55rem;
  align-items: flex-start;
}
.side-title > div {
  min-width: 0;
}
.eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.side-title h1 {
  margin: 0.08rem 0 0.18rem;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.2;
}
.side-title p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}
.verification-note,
.safety-note,
.safety-callout,
.submit-note {
  display: flex;
  align-items: flex-start;
  gap: 0.4rem;
  margin-top: 0.65rem;
  padding: 0.58rem;
  border-radius: 0.62rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}
.verification-note {
  border: 1px solid rgba(37, 99, 235, 0.18);
  background: rgba(37, 99, 235, 0.05);
}
.verification-note svg {
  color: #2563eb;
  flex-shrink: 0;
}
.safety-note,
.safety-callout {
  border: 1px solid rgba(217, 119, 6, 0.18);
  background: rgba(217, 119, 6, 0.05);
}
.safety-note svg,
.safety-callout svg {
  color: #d97706;
  flex-shrink: 0;
}
.submit-note {
  border: 1px solid rgba(22, 163, 74, 0.18);
  background: rgba(22, 163, 74, 0.05);
}
.submit-note svg {
  color: #16a34a;
  flex-shrink: 0;
}
.step-list {
  display: grid;
  gap: 0.25rem;
  margin-top: 0.75rem;
}
.step-item {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.42rem;
  align-items: center;
  width: 100%;
  padding: 0.55rem;
  border: 1px solid transparent;
  border-radius: 0.65rem;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  text-align: left;
}
.step-item.active {
  border-color: rgba(255, 68, 68, 0.2);
  background: rgba(255, 68, 68, 0.06);
}
.step-item.done {
  cursor: pointer;
}
.step-item.done:hover {
  background: var(--bg-primary);
}
.step-number {
  display: grid;
  width: 1.9rem;
  height: 1.9rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  font-size: var(--bfp-font-small);
  font-weight: 900;
}
.step-item.active .step-number {
  border-color: #ff4444;
  background: #ff4444;
  color: #fff;
}
.step-item.done .step-number {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.08);
}
.step-item strong,
.step-item small {
  display: block;
}
.step-item strong {
  font-size: var(--bfp-font-label);
}
.step-item small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.28;
}
.form-panel {
  box-sizing: border-box;
  min-width: 0;
  padding: 1rem;
}
.form-panel > section {
  min-height: 29rem;
}
.mobile-progress {
  display: none;
}
.section-heading {
  display: flex;
  gap: 0.55rem;
  align-items: flex-start;
  padding-bottom: 0.72rem;
  margin-bottom: 0.72rem;
  border-bottom: 1px solid var(--border-light);
}
.section-heading > div {
  min-width: 0;
}
.section-heading h2 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}
.section-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
  gap: 0.62rem;
}
.field {
  position: relative;
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.3rem;
}
.field.full {
  grid-column: 1/-1;
}
.field > span {
  display: flex;
  justify-content: space-between;
  gap: 0.4rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
}
.field > span small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 650;
}
.field input,
.field select,
.field textarea {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}
.field input,
.field select {
  min-height: 2.6rem;
  padding: 0.56rem 0.64rem;
}
.field textarea {
  min-height: 7rem;
  padding: 0.6rem 0.66rem 1.4rem;
  resize: vertical;
  line-height: 1.48;
}
.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: none;
  border-color: rgba(255, 68, 68, 0.55);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.07);
}
.counter {
  position: absolute;
  right: 0.55rem;
  bottom: 0.42rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.risk-row {
  position: relative;
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr);
  gap: 0.45rem;
  align-items: flex-start;
  margin: 0.65rem 0;
  padding: 0.62rem;
  border: 1px solid rgba(220, 38, 38, 0.18);
  border-radius: 0.65rem;
  background: rgba(220, 38, 38, 0.04);
  cursor: pointer;
}
.risk-row input {
  position: absolute;
  width: 1px;
  height: 1px;
  min-width: 0;
  margin: 0;
  padding: 0;
  overflow: hidden;
  border: 0;
  clip: rect(0 0 0 0);
  clip-path: inset(50%);
  white-space: nowrap;
  opacity: 0;
}
.check-box {
  display: grid;
  width: 1.3rem;
  height: 1.3rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.34rem;
  color: transparent;
}
.risk-row input:focus-visible + .check-box {
  outline: 2px solid rgba(220, 38, 38, 0.45);
  outline-offset: 2px;
}
.risk-row.selected .check-box {
  border-color: #dc2626;
  background: #dc2626;
  color: #fff;
}
.risk-row strong,
.risk-row small {
  display: block;
}
.risk-row strong {
  font-size: var(--bfp-font-label);
}
.risk-row small {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}
.map-shell {
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
}
.optional-map {
  margin-top: 0.75rem;
}
.offline-map-note {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  margin-top: 0.75rem;
  padding: 0.65rem;
  border: 1px solid rgba(217, 119, 6, 0.25);
  border-radius: 0.68rem;
  background: rgba(217, 119, 6, 0.06);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}
.offline-map-note svg {
  flex: 0 0 auto;
  color: #d97706;
}
.offline-map-note strong {
  display: block;
  color: var(--text-primary);
}
.location-state {
  display: flex;
  gap: 0.4rem;
  align-items: flex-start;
  margin-top: 0.55rem;
  padding: 0.54rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}
.location-state svg {
  color: #d97706;
  flex-shrink: 0;
}
.location-state.ready svg {
  color: #16a34a;
}
.location-state strong {
  color: var(--text-primary);
}
.location-fields {
  margin-top: 0.62rem;
}
.upload-zone {
  display: grid;
  min-height: 10rem;
  place-items: center;
  padding: 1rem;
  border: 1px dashed rgba(124, 58, 237, 0.3);
  border-radius: 0.72rem;
  background: rgba(124, 58, 237, 0.03);
  text-align: center;
  cursor: pointer;
}
.upload-zone input {
  display: none;
}
.upload-zone strong {
  font-size: var(--bfp-font-label);
}
.upload-zone p {
  margin: 0.12rem 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}
.upload-zone > small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.file-list {
  display: grid;
  gap: 0.4rem;
  margin-top: 0.55rem;
}
.file-list article {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.42rem;
  align-items: center;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
}
.file-list article > span:nth-child(2) {
  min-width: 0;
}
.file-list strong,
.file-list small {
  display: block;
}
.file-list strong {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: var(--bfp-font-meta);
}
.file-list small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.file-list button {
  display: grid;
  width: 1.9rem;
  height: 1.9rem;
  place-items: center;
  border: 0;
  border-radius: 0.5rem;
  background: transparent;
  color: #dc2626;
  cursor: pointer;
}
.empty-evidence {
  display: flex;
  gap: 0.45rem;
  margin-top: 0.55rem;
  padding: 0.6rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
}
.empty-evidence svg {
  flex-shrink: 0;
}
.empty-evidence strong,
.empty-evidence small {
  display: block;
}
.empty-evidence strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}
.empty-evidence small {
  margin-top: 0.08rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}
.contact-box {
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
}
.contact-head {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.42rem;
  align-items: start;
  margin-bottom: 0.55rem;
}
.contact-head svg {
  color: #2563eb;
}
.contact-head strong,
.contact-head small {
  display: block;
}
.contact-head strong {
  font-size: var(--bfp-font-label);
}
.contact-head small {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}
.contact-head em {
  padding: 0.22rem 0.4rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.08);
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-style: normal;
  font-weight: 800;
}
.review-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 205px), 1fr));
  gap: 0.45rem;
  margin-top: 0.6rem;
}
.review-grid article {
  display: flex;
  gap: 0.4rem;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
}
.review-grid article > div {
  min-width: 0;
}
.review-grid small,
.review-grid strong,
.review-grid div > span {
  display: block;
}
.review-grid small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.review-grid strong {
  margin-top: 0.05rem;
  font-size: var(--bfp-font-meta);
  overflow-wrap: anywhere;
}
.review-grid div > span {
  margin-top: 0.04rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  overflow-wrap: anywhere;
}
.form-actions {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  margin-top: 0.7rem;
  padding-top: 0.7rem;
  border-top: 1px solid var(--border-light);
}
.spin {
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
.compact .steps-panel,
.compact .form-panel {
  padding: 0.75rem;
}
.compact .form-panel > section {
  min-height: 26rem;
}
.reduce-motion *,
.reduce-motion *::before,
.reduce-motion *::after {
  transition-duration: 0s !important;
  animation-duration: 0s !important;
}
@media (max-width: 900px) {
  .report-shell {
    grid-template-columns: 1fr;
  }
  .steps-panel {
    border-right: 0;
    border-bottom: 1px solid var(--border-light);
  }
  .step-list,
  .safety-note {
    display: none;
  }
  .mobile-progress {
    display: block;
    margin-bottom: 0.7rem;
  }
  .mobile-progress > div {
    display: flex;
    justify-content: space-between;
    gap: 0.4rem;
    color: var(--text-tertiary);
    font-size: var(--bfp-font-meta);
  }
  .mobile-progress strong {
    color: var(--text-primary);
  }
  .track {
    display: block;
    height: 0.38rem;
    margin-top: 0.3rem;
    overflow: hidden;
    border-radius: 999px;
    background: var(--bg-tertiary);
  }
  .track > span {
    display: block;
    height: 100%;
    background: #ff4444;
  }
}
@media (max-width: 680px) {
  .page-content {
    padding: 1rem;
  }
  .emergency-banner {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }
  .emergency-btn {
    grid-column: 2;
    justify-self: start;
  }
  .grid {
    grid-template-columns: 1fr;
  }
  .field.full {
    grid-column: auto;
  }
  .contact-head {
    grid-template-columns: auto minmax(0, 1fr);
  }
  .contact-head em {
    grid-column: 2;
    justify-self: start;
  }
}
@media (max-width: 480px) {
  .form-actions {
    flex-direction: column-reverse;
  }
  .primary-btn,
  .secondary-btn {
    width: 100%;
  }
}
</style>
