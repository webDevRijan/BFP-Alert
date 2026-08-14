<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="help-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('help.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn emergency-action"
            type="button"
            @click="callConfirmation = true"
          >
            <PhoneCall :size="17" />
            <span>{{ t("help.call911") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="hero-card">
          <div class="hero-copy">
            <div class="hero-label">
              <CircleHelp :size="15" />
              {{ t("help.systemGuide") }}
            </div>

            <h1>{{ t("help.heroTitle") }}</h1>
            <p>{{ t("help.heroHelp") }}</p>

            <div class="hero-actions">
              <RouterLink
                to="/citizen/report"
                class="primary-cta"
              >
                <Flame :size="17" />
                {{ t("help.reportIncident") }}
              </RouterLink>

              <RouterLink
                to="/citizen/my-reports"
                class="secondary-cta"
              >
                <ClipboardList :size="17" />
                {{ t("help.viewReports") }}
              </RouterLink>
            </div>

            <div class="hero-note">
              <Bot :size="16" />
              <span>{{ t("help.chatbotNote") }}</span>
            </div>
          </div>

          <div class="hero-visual" aria-hidden="true">
            <div class="visual-core">
              <ShieldCheck
                :size="58"
                stroke-width="1.7"
              />
            </div>

            <span class="visual-node node-report">
              <FilePlus2 :size="20" />
            </span>

            <span class="visual-node node-map">
              <MapPinned :size="20" />
            </span>

            <span class="visual-node node-response">
              <Truck :size="20" />
            </span>

            <span class="visual-node node-update">
              <BellRing :size="20" />
            </span>
          </div>
        </section>

        <section
          class="principles-grid"
          :aria-label="t('help.principlesAria')"
        >
          <article class="principle-card">
            <span class="principle-icon tone-red">
              <Siren :size="20" />
            </span>

            <div>
              <strong>{{ t("help.emergencyFirst") }}</strong>
              <p>{{ t("help.emergencyFirstHelp") }}</p>
            </div>
          </article>

          <article class="principle-card">
            <span class="principle-icon tone-blue">
              <ShieldCheck :size="20" />
            </span>

            <div>
              <strong>{{ t("help.verifiedResponse") }}</strong>
              <p>{{ t("help.verifiedResponseHelp") }}</p>
            </div>
          </article>

          <article class="principle-card">
            <span class="principle-icon tone-green">
              <LockKeyhole :size="20" />
            </span>

            <div>
              <strong>{{ t("help.privacyAware") }}</strong>
              <p>{{ t("help.privacyAwareHelp") }}</p>
            </div>
          </article>
        </section>

        <section class="section-card workflow-section">
          <div class="section-head">
            <div class="section-title">
              <span class="section-icon tone-purple">
                <Route :size="20" />
              </span>

              <div>
                <span class="eyebrow">
                  {{ t("help.workflowEyebrow") }}
                </span>
                <h2>{{ t("help.workflowTitle") }}</h2>
                <p>{{ t("help.workflowHelp") }}</p>
              </div>
            </div>
          </div>

          <div class="workflow-grid">
            <article
              v-for="(step, index) in workflowSteps"
              :key="step.key"
              class="workflow-step"
            >
              <div class="workflow-top">
                <span
                  class="workflow-icon"
                  :class="step.tone"
                >
                  <component :is="step.icon" :size="20" />
                </span>

                <span class="step-number">
                  {{ String(index + 1).padStart(2, "0") }}
                </span>
              </div>

              <h3>{{ step.title }}</h3>
              <p>{{ step.description }}</p>

              <span
                v-if="index < workflowSteps.length - 1"
                class="workflow-arrow"
                aria-hidden="true"
              >
                <ArrowRight :size="18" />
              </span>
            </article>
          </div>

          <div class="workflow-callout">
            <Info :size="18" />

            <p>{{ t("help.workflowCallout") }}</p>
          </div>
        </section>

        <section class="section-card quick-actions-section">
          <div class="section-head">
            <div class="section-title">
              <span class="section-icon tone-blue">
                <LayoutGrid :size="20" />
              </span>

              <div>
                <span class="eyebrow">
                  {{ t("help.quickEyebrow") }}
                </span>
                <h2>{{ t("help.quickTitle") }}</h2>
                <p>{{ t("help.quickHelp") }}</p>
              </div>
            </div>
          </div>

          <div class="action-grid">
            <RouterLink
              v-for="action in quickActions"
              :key="action.to"
              :to="action.to"
              class="action-card"
            >
              <span
                class="action-icon"
                :class="action.tone"
              >
                <component :is="action.icon" :size="22" />
              </span>

              <div>
                <strong>{{ action.title }}</strong>
                <p>{{ action.description }}</p>
              </div>

              <ChevronRight
                :size="18"
                class="action-chevron"
              />
            </RouterLink>
          </div>
        </section>

        <section class="section-card statuses-section">
          <div class="section-head">
            <div class="section-title">
              <span class="section-icon tone-orange">
                <Activity :size="20" />
              </span>

              <div>
                <span class="eyebrow">
                  {{ t("help.statusEyebrow") }}
                </span>
                <h2>{{ t("help.statusTitle") }}</h2>
                <p>{{ t("help.statusHelp") }}</p>
              </div>
            </div>
          </div>

          <div class="status-grid">
            <article
              v-for="status in statusGuide"
              :key="status.key"
              class="status-card"
            >
              <div class="status-card-top">
                <span
                  class="status-icon"
                  :class="status.tone"
                >
                  <component :is="status.icon" :size="18" />
                </span>

                <span
                  class="status-pill"
                  :class="status.tone"
                >
                  {{ status.label }}
                </span>
              </div>

              <p>{{ status.description }}</p>
            </article>
          </div>

          <div class="status-note">
            <CircleHelp :size="18" />
            <p>{{ t("help.statusNote") }}</p>
          </div>
        </section>

        <section class="section-card faq-section">
          <div class="section-head faq-heading">
            <div class="section-title">
              <span class="section-icon tone-green">
                <MessagesSquare :size="20" />
              </span>

              <div>
                <span class="eyebrow">
                  {{ t("help.faqEyebrow") }}
                </span>
                <h2>{{ t("help.faqTitle") }}</h2>
                <p>{{ t("help.faqHelp") }}</p>
              </div>
            </div>

            <label class="faq-search">
              <Search :size="17" />
              <input
                v-model.trim="faqSearch"
                type="search"
                :placeholder="t('help.searchFaq')"
                :aria-label="t('help.searchFaqAria')"
              />
            </label>
          </div>

          <div
            v-if="filteredFaqs.length"
            class="faq-list"
          >
            <article
              v-for="faq in filteredFaqs"
              :key="faq.id"
              class="faq-item"
              :class="{ open: openFaq === faq.id }"
            >
              <button
                type="button"
                class="faq-question"
                :aria-expanded="openFaq === faq.id"
                @click="
                  openFaq =
                    openFaq === faq.id
                      ? null
                      : faq.id
                "
              >
                <span class="faq-question-main">
                  <span class="faq-number">
                    {{ String(faq.id).padStart(2, "0") }}
                  </span>

                  <strong>{{ faq.question }}</strong>
                </span>

                <ChevronDown
                  :size="18"
                  :class="{
                    rotated: openFaq === faq.id,
                  }"
                />
              </button>

              <Transition
                :name="
                  reducedMotion
                    ? undefined
                    : 'faq-expand'
                "
              >
                <div
                  v-if="openFaq === faq.id"
                  class="faq-answer"
                >
                  <p>{{ faq.answer }}</p>

                  <RouterLink
                    v-if="faq.to"
                    :to="faq.to"
                    class="faq-link"
                  >
                    {{ faq.linkLabel }}
                    <ArrowRight :size="15" />
                  </RouterLink>
                </div>
              </Transition>
            </article>
          </div>

          <div v-else class="faq-empty">
            <SearchX :size="29" />
            <h3>{{ t("help.noFaqResults") }}</h3>
            <p>{{ t("help.noFaqResultsHelp") }}</p>

            <button
              type="button"
              @click="faqSearch = ''"
            >
              <RotateCcw :size="15" />
              {{ t("help.clearSearch") }}
            </button>
          </div>
        </section>

        <section class="section-card privacy-section">
          <div class="section-head">
            <div class="section-title">
              <span class="section-icon tone-purple">
                <ShieldCheck :size="20" />
              </span>

              <div>
                <span class="eyebrow">
                  {{ t("help.privacyEyebrow") }}
                </span>
                <h2>{{ t("help.privacyTitle") }}</h2>
                <p>{{ t("help.privacyHelp") }}</p>
              </div>
            </div>
          </div>

          <div class="privacy-grid">
            <article>
              <LockKeyhole :size="19" />
              <div>
                <strong>{{ t("help.protectedAccount") }}</strong>
                <p>{{ t("help.protectedAccountHelp") }}</p>
              </div>
            </article>

            <article>
              <Image :size="19" />
              <div>
                <strong>{{ t("help.protectedEvidence") }}</strong>
                <p>{{ t("help.protectedEvidenceHelp") }}</p>
              </div>
            </article>

            <article>
              <MapPinned :size="19" />
              <div>
                <strong>{{ t("help.locationPrivacy") }}</strong>
                <p>{{ t("help.locationPrivacyHelp") }}</p>
              </div>
            </article>

            <article>
              <UserCheck :size="19" />
              <div>
                <strong>{{ t("help.authorizedAccess") }}</strong>
                <p>{{ t("help.authorizedAccessHelp") }}</p>
              </div>
            </article>
          </div>
        </section>

        <section class="emergency-banner">
          <span class="emergency-banner-icon">
            <TriangleAlert :size="23" />
          </span>

          <div>
            <strong>{{ t("help.emergencyBannerTitle") }}</strong>
            <p>{{ t("help.emergencyBannerHelp") }}</p>
          </div>

          <button
            type="button"
            @click="callConfirmation = true"
          >
            <PhoneCall :size="17" />
            {{ t("help.call911") }}
          </button>
        </section>
      </main>

      <ConfirmationModal
        v-model="callConfirmation"
        variant="warning"
        :title="t('help.callConfirmTitle')"
        :description="t('help.callConfirmDescription')"
        :confirm-text="t('help.callConfirmButton')"
        @confirm="call911"
      />
    </div>
  </CitizenLayout>
</template>

<script setup>
import {
  computed,
  ref,
} from "vue";
import { RouterLink } from "vue-router";
import {
  Activity,
  ArrowRight,
  BadgeCheck,
  BellRing,
  Bot,
  CheckCircle2,
  ChevronDown,
  ChevronRight,
  CircleHelp,
  ClipboardList,
  FileCheck2,
  FilePlus2,
  Flame,
  History,
  Image,
  Info,
  LayoutGrid,
  LockKeyhole,
  MapPinned,
  Megaphone,
  MessagesSquare,
  PhoneCall,
  Radar,
  RefreshCw,
  RotateCcw,
  Route,
  Search,
  SearchX,
  Settings,
  ShieldCheck,
  Siren,
  Sparkles,
  TriangleAlert,
  Truck,
  UserCheck,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "help.pageTitle": "Help & System Guide",
    "help.call911": "Call 911",
    "help.systemGuide": "BFP-Alert system guide",
    "help.heroTitle":
      "Understand BFP-Alert and know what to do next",
    "help.heroHelp":
      "Use this page as a quick reference for reporting an incident, following BFP verification and response updates, understanding statuses, finding Citizen features, and reviewing privacy and safety guidance.",
    "help.reportIncident": "Report an incident",
    "help.viewReports": "View my reports",
    "help.chatbotNote":
      "Need conversational help? The BFP-Alert assistant is already available from the Citizen interface, so this page focuses on system guidance instead of duplicating the chatbot.",
    "help.principlesAria": "BFP-Alert help principles",
    "help.emergencyFirst": "Emergency first",
    "help.emergencyFirstHelp":
      "If there is immediate danger, move to safety and contact emergency services before using the app.",
    "help.verifiedResponse": "BFP verification matters",
    "help.verifiedResponseHelp":
      "Citizen reports are reviewed before they become official incidents and response records.",
    "help.privacyAware": "Privacy-aware access",
    "help.privacyAwareHelp":
      "Citizen evidence, account data, and operational information are handled through controlled system access.",
    "help.workflowEyebrow": "How the system works",
    "help.workflowTitle": "From citizen report to BFP response",
    "help.workflowHelp":
      "BFP-Alert separates a citizen report from an official incident so BFP personnel can verify information before operational response records are created.",
    "help.workflowCallout":
      "AI or automated analysis may support review, but BFP personnel remain responsible for verification and operational decisions.",
    "help.quickEyebrow": "Citizen navigation",
    "help.quickTitle": "Common things you can do",
    "help.quickHelp":
      "Use these shortcuts when you already know what you need.",
    "help.statusEyebrow": "Status guide",
    "help.statusTitle": "Understand report and incident statuses",
    "help.statusHelp":
      "A report status describes the verification stage. An incident status describes the official BFP response stage after verification.",
    "help.statusNote":
      "The exact sequence can vary depending on the incident. Some reports may need more information, be rejected, or be matched to an existing incident instead of creating a new one.",
    "help.faqEyebrow": "Frequently asked questions",
    "help.faqTitle": "Answers to common Citizen questions",
    "help.faqHelp":
      "Search the help topics or open a question to read the answer.",
    "help.searchFaq": "Search help questions",
    "help.searchFaqAria": "Search frequently asked questions",
    "help.noFaqResults": "No matching help topic",
    "help.noFaqResultsHelp":
      "Try a different keyword or clear the search.",
    "help.clearSearch": "Clear search",
    "help.privacyEyebrow": "Privacy & security",
    "help.privacyTitle": "How Citizen information is handled",
    "help.privacyHelp":
      "BFP-Alert is designed to provide responders with information they need while limiting unnecessary exposure of Citizen and operational data.",
    "help.protectedAccount": "Account information",
    "help.protectedAccountHelp":
      "Citizen profile and account functions require authenticated access.",
    "help.protectedEvidence": "Report evidence",
    "help.protectedEvidenceHelp":
      "Photos and videos attached to reports are treated as protected report evidence rather than public media.",
    "help.locationPrivacy": "Location awareness",
    "help.locationPrivacyHelp":
      "Citizen-facing incident views use appropriate location information instead of exposing unnecessary operational detail.",
    "help.authorizedAccess": "Authorized operational access",
    "help.authorizedAccessHelp":
      "Operational actions such as verification and response coordination are reserved for authorized BFP roles.",
    "help.emergencyBannerTitle": "This help page is not an emergency dispatch service",
    "help.emergencyBannerHelp":
      "For an active fire, explosion, trapped person, or immediate threat to life, move to a safe location and contact emergency services first.",
    "help.callConfirmTitle": "Call emergency services?",
    "help.callConfirmDescription":
      "Confirm to open your device's phone service and call 911 from a safe location.",
    "help.callConfirmButton": "Continue to call",

    "workflow.report.title": "Submit a report",
    "workflow.report.description":
      "A Citizen provides incident details, location, and optional evidence through the reporting form.",
    "workflow.review.title": "BFP reviews the report",
    "workflow.review.description":
      "Authorized BFP personnel review the submitted information and may verify it, request more information, reject it, or match it to an existing incident.",
    "workflow.incident.title": "Official incident is created or linked",
    "workflow.incident.description":
      "A verified report can become or link to an official incident record used for BFP response coordination.",
    "workflow.response.title": "BFP coordinates response",
    "workflow.response.description":
      "Personnel and resources can be assigned and the incident status progresses as responders act.",
    "workflow.updates.title": "Citizen receives updates",
    "workflow.updates.description":
      "Citizen pages show report history, official incident progress, announcements, and notifications relevant to the account.",

    "quick.report.title": "Report Incident",
    "quick.report.description":
      "Create a new Citizen fire or emergency report.",
    "quick.myReports.title": "My Reports",
    "quick.myReports.description":
      "Review your reports, respond to information requests, and open report details.",
    "quick.history.title": "History",
    "quick.history.description":
      "Review your report and linked incident activity in one timeline.",
    "quick.nearby.title": "Nearby Incidents",
    "quick.nearby.description":
      "View verified public incidents and their citizen-visible response status.",
    "quick.announcements.title": "Announcements",
    "quick.announcements.description":
      "Read official BFP updates, advisories, and safety information.",
    "quick.safety.title": "Safety Tips",
    "quick.safety.description":
      "Review practical preparedness and fire-safety guides.",
    "quick.settings.title": "Settings",
    "quick.settings.description":
      "Manage language, accessibility, appearance, and Citizen preferences.",

    "status.pending.label": "Pending verification",
    "status.pending.description":
      "Your submitted report is waiting for BFP review.",
    "status.review.label": "Under review",
    "status.review.description":
      "BFP personnel are reviewing the information you submitted.",
    "status.info.label": "Information needed",
    "status.info.description":
      "BFP requested additional information before the report can move forward.",
    "status.verified.label": "Verified",
    "status.verified.description":
      "BFP confirmed the report and it may be linked to an official incident.",
    "status.assigned.label": "Assigned",
    "status.assigned.description":
      "Authorized BFP personnel or response resources have been assigned.",
    "status.responding.label": "Responding",
    "status.responding.description":
      "Assigned responders are traveling toward or actively responding to the incident.",
    "status.onScene.label": "On scene",
    "status.onScene.description":
      "BFP responders have reached the incident location.",
    "status.contained.label": "Contained",
    "status.contained.description":
      "The fire or incident has been brought under control while BFP continues necessary operations.",
    "status.resolved.label": "Resolved",
    "status.resolved.description":
      "BFP completed the response and marked the official incident as resolved.",

    "faq.1.q": "How do I report an incident?",
    "faq.1.a":
      "Open Report Incident, provide a clear description and location, add evidence if it is safe to do so, review the information, and submit the report. Do not delay evacuation or emergency calling just to complete the form.",
    "faq.1.link": "Open Report Incident",
    "faq.2.q": "Does my report immediately become an official incident?",
    "faq.2.a":
      "No. A Citizen report is reviewed by authorized BFP personnel. After review, BFP may verify it, request more information, reject it, or match it to an existing official incident.",
    "faq.3.q": "Where can I see the status of my report?",
    "faq.3.a":
      "Open My Reports and select a report. The details page shows the current verification status, report information, available map/location information, evidence, and timeline updates.",
    "faq.3.link": "Open My Reports",
    "faq.4.q": "What does Information Needed mean?",
    "faq.4.a":
      "BFP needs additional details before completing verification. Open the report details page and respond to the information request when the page provides that option.",
    "faq.5.q": "What is the difference between a report and an incident?",
    "faq.5.a":
      "A report is information submitted to BFP-Alert for review. An incident is an official BFP response record created or linked after verification.",
    "faq.6.q": "Why can I only see verified incidents on public or nearby views?",
    "faq.6.a":
      "Public-facing incident views are intended to show official, verified incident information rather than unconfirmed Citizen reports.",
    "faq.6.link": "Open Nearby Incidents",
    "faq.7.q": "Where can I review older updates?",
    "faq.7.a":
      "Open History to see your report activity and linked official incident updates in a combined timeline.",
    "faq.7.link": "Open History",
    "faq.8.q": "Where can I learn what to do before or during a fire?",
    "faq.8.a":
      "Open Safety Tips for preparedness guides covering evacuation planning, smoke detectors, fire extinguishers, emergency kits, meeting places, and escape routes.",
    "faq.8.link": "Open Safety Tips",
    "faq.9.q": "Can I use the chatbot from this page?",
    "faq.9.a":
      "The Citizen interface already provides access to the BFP-Alert assistant, so this Help page does not include a second chatbot. Use the existing assistant when you want conversational guidance.",
    "faq.10.q": "What should I do during an immediate emergency?",
    "faq.10.a":
      "Prioritize personal safety. Evacuate when necessary, move to a safe location, contact emergency services, and follow instructions from BFP personnel and local authorities.",
  },

  fil: {
    "help.pageTitle": "Tulong at Gabay sa Sistema",
    "help.call911": "Tumawag sa 911",
    "help.systemGuide": "Gabay sa BFP-Alert",
    "help.heroTitle":
      "Unawain ang BFP-Alert at alamin ang susunod na gagawin",
    "help.heroHelp":
      "Gamitin ang page na ito bilang mabilis na reference sa pag-uulat ng insidente, pagsubaybay sa BFP verification at response updates, pag-unawa sa statuses, paghahanap ng Citizen features, at pag-review ng privacy at safety guidance.",
    "help.reportIncident": "Mag-ulat ng insidente",
    "help.viewReports": "Tingnan ang aking mga ulat",
    "help.chatbotNote":
      "Kailangan ng conversational help? Available na ang BFP-Alert assistant sa Citizen interface kaya nakatuon ang page na ito sa system guidance sa halip na maglagay ng duplicate chatbot.",
    "help.principlesAria": "Mga prinsipyo ng BFP-Alert help",
    "help.emergencyFirst": "Emergency muna",
    "help.emergencyFirstHelp":
      "Kung may agarang panganib, pumunta sa ligtas na lugar at makipag-ugnayan muna sa emergency services bago gamitin ang app.",
    "help.verifiedResponse": "Mahalaga ang BFP verification",
    "help.verifiedResponseHelp":
      "Sinusuri muna ang Citizen reports bago maging official incidents at response records.",
    "help.privacyAware": "Privacy-aware na access",
    "help.privacyAwareHelp":
      "Ang Citizen evidence, account data, at operational information ay pinangangasiwaan sa pamamagitan ng controlled system access.",
    "help.workflowEyebrow": "Paano gumagana ang sistema",
    "help.workflowTitle": "Mula Citizen report hanggang BFP response",
    "help.workflowHelp":
      "Pinaghihiwalay ng BFP-Alert ang Citizen report at official incident upang ma-verify muna ng BFP personnel ang impormasyon bago gumawa ng operational response record.",
    "help.workflowCallout":
      "Maaaring makatulong ang AI o automated analysis sa review, ngunit ang BFP personnel pa rin ang responsable sa verification at operational decisions.",
    "help.quickEyebrow": "Citizen navigation",
    "help.quickTitle": "Karaniwang puwedeng gawin",
    "help.quickHelp":
      "Gamitin ang shortcuts na ito kapag alam mo na kung anong page ang kailangan mo.",
    "help.statusEyebrow": "Gabay sa status",
    "help.statusTitle": "Unawain ang report at incident statuses",
    "help.statusHelp":
      "Ang report status ay tumutukoy sa verification stage. Ang incident status naman ay tumutukoy sa official BFP response stage pagkatapos ng verification.",
    "help.statusNote":
      "Maaaring mag-iba ang eksaktong sequence depende sa insidente. Ang ilang report ay maaaring mangailangan ng karagdagang impormasyon, ma-reject, o maitugma sa existing incident sa halip na gumawa ng bago.",
    "help.faqEyebrow": "Madalas itanong",
    "help.faqTitle": "Sagot sa karaniwang Citizen questions",
    "help.faqHelp":
      "Maghanap ng help topic o buksan ang tanong upang basahin ang sagot.",
    "help.searchFaq": "Maghanap ng help question",
    "help.searchFaqAria": "Maghanap sa frequently asked questions",
    "help.noFaqResults": "Walang tumugmang help topic",
    "help.noFaqResultsHelp":
      "Subukan ang ibang keyword o i-clear ang search.",
    "help.clearSearch": "I-clear ang search",
    "help.privacyEyebrow": "Privacy at security",
    "help.privacyTitle": "Paano pinangangasiwaan ang Citizen information",
    "help.privacyHelp":
      "Dinisenyo ang BFP-Alert upang maibigay sa responders ang impormasyong kailangan nila habang nililimitahan ang hindi kinakailangang exposure ng Citizen at operational data.",
    "help.protectedAccount": "Account information",
    "help.protectedAccountHelp":
      "Nangangailangan ng authenticated access ang Citizen profile at account functions.",
    "help.protectedEvidence": "Report evidence",
    "help.protectedEvidenceHelp":
      "Ang photos at videos na kalakip ng report ay tinatrato bilang protected report evidence at hindi public media.",
    "help.locationPrivacy": "Location awareness",
    "help.locationPrivacyHelp":
      "Gumagamit ang Citizen-facing incident views ng angkop na location information sa halip na ilantad ang hindi kailangang operational detail.",
    "help.authorizedAccess": "Awtorisadong operational access",
    "help.authorizedAccessHelp":
      "Ang operational actions gaya ng verification at response coordination ay para lamang sa awtorisadong BFP roles.",
    "help.emergencyBannerTitle": "Hindi emergency dispatch service ang Help page na ito",
    "help.emergencyBannerHelp":
      "Para sa aktibong sunog, pagsabog, taong na-trap, o agarang banta sa buhay, pumunta muna sa ligtas na lugar at makipag-ugnayan sa emergency services.",
    "help.callConfirmTitle": "Tumawag sa emergency services?",
    "help.callConfirmDescription":
      "Kumpirmahin upang buksan ang phone service ng iyong device at tumawag sa 911 mula sa ligtas na lugar.",
    "help.callConfirmButton": "Magpatuloy sa pagtawag",

    "workflow.report.title": "Magsumite ng report",
    "workflow.report.description":
      "Nagbibigay ang Citizen ng incident details, location, at optional evidence gamit ang reporting form.",
    "workflow.review.title": "Sinusuri ng BFP ang report",
    "workflow.review.description":
      "Sinusuri ng awtorisadong BFP personnel ang isinumiteng impormasyon at maaaring i-verify, humingi ng dagdag na impormasyon, i-reject, o itugma ito sa existing incident.",
    "workflow.incident.title": "Ginagawa o nililink ang official incident",
    "workflow.incident.description":
      "Ang verified report ay maaaring maging o ma-link sa official incident record na ginagamit para sa BFP response coordination.",
    "workflow.response.title": "Kino-coordinate ng BFP ang response",
    "workflow.response.description":
      "Maaaring magtalaga ng personnel at resources at magbago ang incident status habang tumutugon ang responders.",
    "workflow.updates.title": "Nakakatanggap ng updates ang Citizen",
    "workflow.updates.description":
      "Ipinapakita ng Citizen pages ang report history, official incident progress, announcements, at notifications na may kaugnayan sa account.",

    "quick.report.title": "Report Incident",
    "quick.report.description":
      "Gumawa ng bagong Citizen fire o emergency report.",
    "quick.myReports.title": "My Reports",
    "quick.myReports.description":
      "Suriin ang iyong reports, tumugon sa information requests, at buksan ang report details.",
    "quick.history.title": "History",
    "quick.history.description":
      "Suriin sa isang timeline ang iyong report at linked incident activity.",
    "quick.nearby.title": "Nearby Incidents",
    "quick.nearby.description":
      "Tingnan ang verified public incidents at citizen-visible response status.",
    "quick.announcements.title": "Announcements",
    "quick.announcements.description":
      "Basahin ang official BFP updates, advisories, at safety information.",
    "quick.safety.title": "Safety Tips",
    "quick.safety.description":
      "Suriin ang practical preparedness at fire-safety guides.",
    "quick.settings.title": "Settings",
    "quick.settings.description":
      "Pamahalaan ang language, accessibility, appearance, at Citizen preferences.",

    "status.pending.label": "Pending verification",
    "status.pending.description":
      "Naghihintay ng BFP review ang iyong isinumiteng report.",
    "status.review.label": "Under review",
    "status.review.description":
      "Sinusuri ng BFP personnel ang impormasyong iyong isinumite.",
    "status.info.label": "Information needed",
    "status.info.description":
      "Humihingi ang BFP ng karagdagang impormasyon bago maipagpatuloy ang report.",
    "status.verified.label": "Verified",
    "status.verified.description":
      "Kinumpirma ng BFP ang report at maaari itong ma-link sa official incident.",
    "status.assigned.label": "Assigned",
    "status.assigned.description":
      "Naitalaga na ang awtorisadong BFP personnel o response resources.",
    "status.responding.label": "Responding",
    "status.responding.description":
      "Papunta o aktibong tumutugon ang assigned responders sa incident.",
    "status.onScene.label": "On scene",
    "status.onScene.description":
      "Nakarating na ang BFP responders sa incident location.",
    "status.contained.label": "Contained",
    "status.contained.description":
      "Nakontrol na ang sunog o incident habang ipinagpapatuloy ng BFP ang kinakailangang operations.",
    "status.resolved.label": "Resolved",
    "status.resolved.description":
      "Nakumpleto ng BFP ang response at minarkahang resolved ang official incident.",

    "faq.1.q": "Paano ako mag-uulat ng insidente?",
    "faq.1.a":
      "Buksan ang Report Incident, magbigay ng malinaw na description at location, magdagdag ng evidence kung ligtas itong gawin, i-review ang impormasyon, at isumite ang report. Huwag ipagpaliban ang evacuation o emergency calling para lamang matapos ang form.",
    "faq.1.link": "Buksan ang Report Incident",
    "faq.2.q": "Nagiging official incident ba agad ang aking report?",
    "faq.2.a":
      "Hindi. Sinusuri muna ng awtorisadong BFP personnel ang Citizen report. Pagkatapos ng review, maaari itong i-verify, hingan ng dagdag na impormasyon, i-reject, o itugma sa existing official incident.",
    "faq.3.q": "Saan ko makikita ang status ng aking report?",
    "faq.3.a":
      "Buksan ang My Reports at pumili ng report. Ipinapakita ng details page ang current verification status, report information, available map/location information, evidence, at timeline updates.",
    "faq.3.link": "Buksan ang My Reports",
    "faq.4.q": "Ano ang ibig sabihin ng Information Needed?",
    "faq.4.a":
      "Kailangan ng BFP ng karagdagang detalye bago matapos ang verification. Buksan ang report details page at tumugon sa information request kapag available ang option.",
    "faq.5.q": "Ano ang kaibahan ng report at incident?",
    "faq.5.a":
      "Ang report ay impormasyong isinumite sa BFP-Alert para sa review. Ang incident ay official BFP response record na ginagawa o nililink pagkatapos ng verification.",
    "faq.6.q": "Bakit verified incidents lamang ang nakikita ko sa public o nearby views?",
    "faq.6.a":
      "Layunin ng public-facing incident views na magpakita ng official at verified incident information sa halip na unconfirmed Citizen reports.",
    "faq.6.link": "Buksan ang Nearby Incidents",
    "faq.7.q": "Saan ko makikita ang mas lumang updates?",
    "faq.7.a":
      "Buksan ang History upang makita ang report activity at linked official incident updates sa isang pinagsamang timeline.",
    "faq.7.link": "Buksan ang History",
    "faq.8.q": "Saan ako matututo kung ano ang gagawin bago o habang may sunog?",
    "faq.8.a":
      "Buksan ang Safety Tips para sa preparedness guides tungkol sa evacuation planning, smoke detectors, fire extinguishers, emergency kits, meeting places, at escape routes.",
    "faq.8.link": "Buksan ang Safety Tips",
    "faq.9.q": "Maaari ko bang gamitin ang chatbot mula sa page na ito?",
    "faq.9.a":
      "May access na ang Citizen interface sa BFP-Alert assistant kaya hindi na naglalagay ang Help page ng pangalawang chatbot. Gamitin ang existing assistant kapag kailangan mo ng conversational guidance.",
    "faq.10.q": "Ano ang gagawin ko kapag may immediate emergency?",
    "faq.10.a":
      "Unahin ang personal safety. Lumikas kung kailangan, pumunta sa ligtas na lugar, makipag-ugnayan sa emergency services, at sundin ang instructions ng BFP personnel at local authorities.",
  },
};

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, isFilipino } = useI18n(messages);

const faqSearch = ref("");
const openFaq = ref(1);
const callConfirmation = ref(false);

const workflowSteps = computed(() => [
  {
    key: "report",
    icon: FilePlus2,
    tone: "tone-red",
    title: t("workflow.report.title"),
    description: t("workflow.report.description"),
  },
  {
    key: "review",
    icon: BadgeCheck,
    tone: "tone-blue",
    title: t("workflow.review.title"),
    description: t("workflow.review.description"),
  },
  {
    key: "incident",
    icon: FileCheck2,
    tone: "tone-purple",
    title: t("workflow.incident.title"),
    description: t("workflow.incident.description"),
  },
  {
    key: "response",
    icon: Truck,
    tone: "tone-orange",
    title: t("workflow.response.title"),
    description: t("workflow.response.description"),
  },
  {
    key: "updates",
    icon: BellRing,
    tone: "tone-green",
    title: t("workflow.updates.title"),
    description: t("workflow.updates.description"),
  },
]);

const quickActions = computed(() => [
  {
    to: "/citizen/report",
    icon: Flame,
    tone: "tone-red",
    title: t("quick.report.title"),
    description: t("quick.report.description"),
  },
  {
    to: "/citizen/my-reports",
    icon: ClipboardList,
    tone: "tone-blue",
    title: t("quick.myReports.title"),
    description: t("quick.myReports.description"),
  },
  {
    to: "/citizen/history",
    icon: History,
    tone: "tone-purple",
    title: t("quick.history.title"),
    description: t("quick.history.description"),
  },
  {
    to: "/citizen/nearby-incidents",
    icon: Radar,
    tone: "tone-orange",
    title: t("quick.nearby.title"),
    description: t("quick.nearby.description"),
  },
  {
    to: "/citizen/announcements",
    icon: Megaphone,
    tone: "tone-green",
    title: t("quick.announcements.title"),
    description: t("quick.announcements.description"),
  },
  {
    to: "/citizen/safety-tips",
    icon: ShieldCheck,
    tone: "tone-yellow",
    title: t("quick.safety.title"),
    description: t("quick.safety.description"),
  },
  {
    to: "/citizen/settings",
    icon: Settings,
    tone: "tone-slate",
    title: t("quick.settings.title"),
    description: t("quick.settings.description"),
  },
]);

const statusGuide = computed(() => [
  {
    key: "pending",
    icon: RefreshCw,
    tone: "status-yellow",
    label: t("status.pending.label"),
    description: t("status.pending.description"),
  },
  {
    key: "under_review",
    icon: BadgeCheck,
    tone: "status-blue",
    label: t("status.review.label"),
    description: t("status.review.description"),
  },
  {
    key: "needs_information",
    icon: CircleHelp,
    tone: "status-purple",
    label: t("status.info.label"),
    description: t("status.info.description"),
  },
  {
    key: "verified",
    icon: ShieldCheck,
    tone: "status-green",
    label: t("status.verified.label"),
    description: t("status.verified.description"),
  },
  {
    key: "assigned",
    icon: UserCheck,
    tone: "status-yellow",
    label: t("status.assigned.label"),
    description: t("status.assigned.description"),
  },
  {
    key: "responding",
    icon: Truck,
    tone: "status-orange",
    label: t("status.responding.label"),
    description: t("status.responding.description"),
  },
  {
    key: "on_scene",
    icon: Siren,
    tone: "status-red",
    label: t("status.onScene.label"),
    description: t("status.onScene.description"),
  },
  {
    key: "contained",
    icon: Activity,
    tone: "status-blue",
    label: t("status.contained.label"),
    description: t("status.contained.description"),
  },
  {
    key: "resolved",
    icon: CheckCircle2,
    tone: "status-green",
    label: t("status.resolved.label"),
    description: t("status.resolved.description"),
  },
]);

const faqs = computed(() => [
  {
    id: 1,
    question: t("faq.1.q"),
    answer: t("faq.1.a"),
    linkLabel: t("faq.1.link"),
    to: "/citizen/report",
  },
  {
    id: 2,
    question: t("faq.2.q"),
    answer: t("faq.2.a"),
  },
  {
    id: 3,
    question: t("faq.3.q"),
    answer: t("faq.3.a"),
    linkLabel: t("faq.3.link"),
    to: "/citizen/my-reports",
  },
  {
    id: 4,
    question: t("faq.4.q"),
    answer: t("faq.4.a"),
  },
  {
    id: 5,
    question: t("faq.5.q"),
    answer: t("faq.5.a"),
  },
  {
    id: 6,
    question: t("faq.6.q"),
    answer: t("faq.6.a"),
    linkLabel: t("faq.6.link"),
    to: "/citizen/nearby-incidents",
  },
  {
    id: 7,
    question: t("faq.7.q"),
    answer: t("faq.7.a"),
    linkLabel: t("faq.7.link"),
    to: "/citizen/history",
  },
  {
    id: 8,
    question: t("faq.8.q"),
    answer: t("faq.8.a"),
    linkLabel: t("faq.8.link"),
    to: "/citizen/safety-tips",
  },
  {
    id: 9,
    question: t("faq.9.q"),
    answer: t("faq.9.a"),
  },
  {
    id: 10,
    question: t("faq.10.q"),
    answer: t("faq.10.a"),
  },
]);

const filteredFaqs = computed(() => {
  const query = faqSearch.value
    .trim()
    .toLowerCase();

  if (!query) {
    return faqs.value;
  }

  return faqs.value.filter((faq) =>
    [faq.question, faq.answer]
      .join(" ")
      .toLowerCase()
      .includes(query),
  );
});

function call911({ close } = {}) {
  close?.();
  callConfirmation.value = false;
  window.location.href = "tel:911";
}
</script>

<style scoped>
.help-page {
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
  padding: 1.35rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.emergency-action,
.primary-cta,
.secondary-cta,
.faq-question,
.faq-empty button,
.emergency-banner button {
  font: inherit;
}

.emergency-action {
  display: inline-flex;
  min-height: 2.42rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.52rem 0.7rem;
  border: 1px solid rgba(220, 38, 38, 0.26);
  border-radius: 0.62rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.hero-card,
.principle-card,
.section-card,
.emergency-banner {
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 1rem;
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero-card {
  display: grid;
  grid-template-columns:
    minmax(0, 1.45fr)
    minmax(min(100%, 300px), 0.55fr);
  gap: 1rem;
  align-items: stretch;
  padding: 1rem;
}

.hero-copy {
  min-width: 0;
  padding: 0.35rem 0.2rem;
}

.hero-label {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.34rem 0.55rem;
  border: 1px solid rgba(255, 68, 68, 0.2);
  border-radius: 999px;
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
}

.hero-copy h1 {
  max-width: 760px;
  margin: 0.72rem 0 0.4rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.18;
  overflow-wrap: anywhere;
}

.hero-copy > p {
  max-width: 780px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.55;
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-top: 0.8rem;
}

.primary-cta,
.secondary-cta {
  display: inline-flex;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.52rem 0.72rem;
  border-radius: 0.62rem;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}

.primary-cta {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.secondary-cta {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.hero-note {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  max-width: 780px;
  margin-top: 0.75rem;
  padding: 0.58rem 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 0.65rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.hero-note > svg {
  flex-shrink: 0;
  margin-top: 0.08rem;
  color: #7c3aed;
}

.hero-visual {
  position: relative;
  display: grid;
  min-height: 14rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.9rem;
  background:
    radial-gradient(
      circle at 50% 50%,
      rgba(255, 68, 68, 0.11),
      transparent 56%
    ),
    var(--bg-primary);
  isolation: isolate;
}

.hero-visual::before,
.hero-visual::after {
  content: "";
  position: absolute;
  border: 1px solid rgba(255, 68, 68, 0.16);
  border-radius: 50%;
}

.hero-visual::before {
  width: 11.5rem;
  height: 11.5rem;
}

.hero-visual::after {
  width: 16.5rem;
  height: 16.5rem;
}

.visual-core {
  position: relative;
  z-index: 3;
  display: grid;
  width: 7rem;
  height: 7rem;
  place-items: center;
  border: 1px solid rgba(255, 68, 68, 0.28);
  border-radius: 2rem;
  background: var(--bg-secondary);
  color: #ff4444;
  box-shadow: 0 14px 34px rgba(255, 68, 68, 0.1);
  transform: rotate(-4deg);
}

.visual-node {
  position: absolute;
  z-index: 3;
  display: grid;
  width: 2.65rem;
  height: 2.65rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-secondary);
}

.node-report {
  top: 1rem;
  left: 1.1rem;
  color: #dc2626;
  transform: rotate(-8deg);
}

.node-map {
  top: 1rem;
  right: 1.1rem;
  color: #2563eb;
  transform: rotate(8deg);
}

.node-response {
  bottom: 1rem;
  left: 1.1rem;
  color: #ea580c;
  transform: rotate(7deg);
}

.node-update {
  right: 1.1rem;
  bottom: 1rem;
  color: #16a34a;
  transform: rotate(-7deg);
}

.principles-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 250px), 1fr)
    );
  gap: 0.65rem;
  margin-top: 0.85rem;
}

.principle-card {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.6rem;
  padding: 0.78rem;
  border-radius: 0.82rem;
}

.principle-icon,
.section-icon,
.action-icon,
.status-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.principle-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.76rem;
}

.principle-card > div {
  min-width: 0;
}

.principle-card strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.principle-card p {
  margin: 0.14rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.section-card {
  margin-top: 0.85rem;
  padding: 1rem;
}

.section-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.85rem;
  min-width: 0;
  padding-bottom: 0.78rem;
  border-bottom: 1px solid var(--border-light);
}

.section-title {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.62rem;
}

.section-title > div {
  min-width: 0;
}

.section-icon {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: 0.74rem;
}

.eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.section-head h2 {
  margin: 0.08rem 0 0.18rem;
  font-size: var(--bfp-font-section);
}

.section-head p {
  max-width: 760px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.workflow-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 190px), 1fr)
    );
  gap: 0.58rem;
  margin-top: 0.78rem;
}

.workflow-step {
  position: relative;
  min-width: 0;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.74rem;
  background: var(--bg-primary);
}

.workflow-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.workflow-icon {
  display: inline-flex;
  width: 2.45rem;
  height: 2.45rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.72rem;
}

.step-number {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 900;
  letter-spacing: 0.08em;
}

.workflow-step h3 {
  margin: 0.58rem 0 0.2rem;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.workflow-step p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.48;
}

.workflow-arrow {
  position: absolute;
  top: 50%;
  right: -0.58rem;
  z-index: 2;
  display: grid;
  width: 1.15rem;
  height: 1.15rem;
  place-items: center;
  color: var(--text-tertiary);
  transform: translateY(-50%);
}

.workflow-callout,
.status-note {
  display: flex;
  align-items: flex-start;
  gap: 0.48rem;
  margin-top: 0.68rem;
  padding: 0.62rem 0.7rem;
  border: 1px solid rgba(37, 99, 235, 0.2);
  border-radius: 0.66rem;
  background: rgba(37, 99, 235, 0.06);
  color: var(--text-secondary);
}

.workflow-callout > svg,
.status-note > svg {
  flex-shrink: 0;
  margin-top: 0.06rem;
  color: #2563eb;
}

.workflow-callout p,
.status-note p {
  margin: 0;
  font-size: var(--bfp-font-meta);
  line-height: 1.48;
}

.action-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 280px), 1fr)
    );
  gap: 0.58rem;
  margin-top: 0.78rem;
}

.action-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.58rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.74rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  text-decoration: none;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.action-card:hover {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.26);
  box-shadow: var(--shadow-sm);
}

.action-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.76rem;
}

.action-card > div {
  min-width: 0;
}

.action-card strong {
  display: block;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.action-card p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.action-chevron {
  flex-shrink: 0;
  color: var(--text-tertiary);
}

.status-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 230px), 1fr)
    );
  gap: 0.55rem;
  margin-top: 0.78rem;
}

.status-card {
  min-width: 0;
  padding: 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.status-card-top {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.status-icon {
  width: 2.1rem;
  height: 2.1rem;
  border-radius: 0.6rem;
}

.status-pill {
  display: inline-flex;
  min-height: 1.7rem;
  align-items: center;
  padding: 0.26rem 0.48rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 820;
}

.status-card p {
  margin: 0.5rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.48;
}

.status-red {
  color: #b91c1c;
  border-color: rgba(220, 38, 38, 0.22);
  background: rgba(220, 38, 38, 0.09);
}

.status-orange {
  color: #c2410c;
  border-color: rgba(234, 88, 12, 0.22);
  background: rgba(234, 88, 12, 0.09);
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

.status-green {
  color: #15803d;
  border-color: rgba(22, 163, 74, 0.22);
  background: rgba(22, 163, 74, 0.09);
}

.status-purple {
  color: #7c3aed;
  border-color: rgba(124, 58, 237, 0.22);
  background: rgba(124, 58, 237, 0.09);
}

.faq-heading {
  align-items: flex-end;
}

.faq-search {
  display: flex;
  min-width: min(100%, 250px);
  min-height: 2.5rem;
  align-items: center;
  gap: 0.4rem;
  flex: 0 1 310px;
  padding: 0 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 0.64rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.faq-search input {
  width: 100%;
  min-width: 0;
  padding: 0.55rem 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.faq-search:focus-within {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.faq-list {
  display: grid;
  gap: 0.48rem;
  margin-top: 0.78rem;
}

.faq-item {
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.faq-question {
  display: flex;
  width: 100%;
  min-height: 3.25rem;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  padding: 0.68rem 0.75rem;
  border: 0;
  background: transparent;
  color: var(--text-primary);
  text-align: left;
  cursor: pointer;
}

.faq-question:hover {
  background: rgba(255, 68, 68, 0.035);
}

.faq-question-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.52rem;
}

.faq-number {
  display: inline-flex;
  width: 2rem;
  height: 2rem;
  align-items: center;
  justify-content: center;
  flex: 0 0 2rem;
  border-radius: 0.58rem;
  background: var(--bg-secondary);
  color: #7c3aed;
  font-size: var(--bfp-font-small);
  font-weight: 900;
}

.faq-question strong {
  min-width: 0;
  font-size: var(--bfp-font-label);
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.faq-question > svg {
  flex-shrink: 0;
  color: var(--text-tertiary);
  transition: transform 0.18s ease;
}

.faq-question > svg.rotated {
  transform: rotate(180deg);
}

.faq-answer {
  padding: 0 0.75rem 0.75rem 3.28rem;
  border-top: 1px solid var(--border-light);
}

.faq-answer p {
  margin: 0.68rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.55;
}

.faq-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  margin-top: 0.55rem;
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}

.faq-empty {
  display: flex;
  min-height: 13rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 0.78rem;
  padding: 1rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.faq-empty > svg {
  color: #7c3aed;
}

.faq-empty h3 {
  margin: 0.5rem 0 0.18rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.faq-empty p {
  margin: 0;
  font-size: var(--bfp-font-secondary);
}

.faq-empty button {
  display: inline-flex;
  min-height: 2.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.34rem;
  margin-top: 0.6rem;
  padding: 0.45rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.privacy-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 250px), 1fr)
    );
  gap: 0.58rem;
  margin-top: 0.78rem;
}

.privacy-grid article {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.52rem;
  padding: 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.7rem;
  background: var(--bg-primary);
}

.privacy-grid article > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
  color: #7c3aed;
}

.privacy-grid article > div {
  min-width: 0;
}

.privacy-grid strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.privacy-grid p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.emergency-banner {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-top: 0.85rem;
  padding: 0.8rem;
  border-color: rgba(220, 38, 38, 0.24);
  background: rgba(220, 38, 38, 0.045);
}

.emergency-banner-icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border-radius: 0.78rem;
  background: rgba(220, 38, 38, 0.1);
  color: #dc2626;
}

.emergency-banner strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.emergency-banner p {
  margin: 0.14rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.emergency-banner button {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.68rem;
  border: 1px solid #dc2626;
  border-radius: 0.6rem;
  background: #dc2626;
  color: #fff;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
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

.tone-slate {
  color: #64748b;
  background: rgba(100, 116, 139, 0.09);
}

.faq-expand-enter-active,
.faq-expand-leave-active {
  transition:
    opacity 0.16s ease,
    transform 0.16s ease;
}

.faq-expand-enter-from,
.faq-expand-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .hero-card,
.compact-ui .section-card {
  padding: 0.75rem;
}

.compact-ui .workflow-step,
.compact-ui .action-card,
.compact-ui .status-card,
.compact-ui .privacy-grid article {
  padding: 0.62rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
}

@media (max-width: 920px) {
  .hero-card {
    grid-template-columns: 1fr;
  }

  .hero-visual {
    min-height: 11rem;
  }

  .workflow-arrow {
    display: none;
  }
}

@media (max-width: 760px) {
  .faq-heading {
    align-items: stretch;
    flex-direction: column;
  }

  .faq-search {
    width: 100%;
    flex-basis: auto;
  }
}

@media (max-width: 620px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .hero-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .primary-cta,
  .secondary-cta {
    width: 100%;
  }

  .faq-answer {
    padding-left: 0.75rem;
  }

  .emergency-banner {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .emergency-banner button {
    grid-column: 2;
    justify-self: start;
  }
}

@media (max-width: 420px) {
  .section-title {
    align-items: flex-start;
  }

  .faq-question-main {
    align-items: flex-start;
  }
}
</style>
