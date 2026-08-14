<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar
        title="Report Verification"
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
            Queue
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
                <h3>Reporter and observations</h3>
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
                <h3>Exact report location</h3>
                <div class="map-skeleton skeleton"></div>
                <p class="address">
                  <MapPin :size="14" />
                  <span class="skeleton address-skeleton"></span>
                </p>
              </section>

              <section class="card">
                <h3>Submitted evidence</h3>
                <div class="media">
                  <div
                    v-for="n in 3"
                    :key="n"
                    class="evidence-skeleton skeleton"
                  ></div>
                </div>
              </section>

              <section class="card">
                <h3>Verification timeline</h3>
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
                <h3>BFP verification actions</h3>
                <div class="verify-options">
                  <label class="field">
                    <span>Official incident priority</span>
                    <div class="skeleton control-skeleton"></div>
                  </label>
                  <label class="field">
                    <span>Official incident severity</span>
                    <div class="skeleton control-skeleton"></div>
                  </label>
                </div>

                <label class="field">
                  <span>Information request / rejection note</span>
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
              <p>{{ formatDateTime(report.submitted_at) }}</p>
            </div>
            <StatusBadge :status="report.verification_status" />
          </section>

          <div class="layout">
            <div>
              <section class="card">
                <h3>Reporter and observations</h3>

                <dl>
                  <div>
                    <dt>Reporter</dt>
                    <dd>
                      {{ report.reporter?.name || "Anonymous / external" }}
                    </dd>
                  </div>
                  <div>
                    <dt>Phone</dt>
                    <dd>{{ report.reporter?.phone || "Not provided" }}</dd>
                  </div>
                  <div>
                    <dt>Email</dt>
                    <dd>{{ report.reporter?.email || "Not provided" }}</dd>
                  </div>
                  <div>
                    <dt>Type</dt>
                    <dd>{{ formatIncidentType(report.incident_type) }}</dd>
                  </div>
                  <div>
                    <dt>Severity</dt>
                    <dd>{{ report.severity_reported }}</dd>
                  </div>
                  <div>
                    <dt>People at risk</dt>
                    <dd>
                      {{
                        report.people_at_risk
                          ? "Reported yes"
                          : "Not reported"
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
                <h3>Exact report location</h3>
                <IncidentMap
                  :incidents="mapItems"
                  :show-legend="false"
                />
                <p class="address">
                  <MapPin :size="14" />
                  {{
                    report.location?.address ||
                    report.location?.barangay ||
                    "No written address"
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
                <h3>Submitted evidence</h3>
                <div class="media">
                  <SecureReportMedia
                    v-for="mediaItem in report.media"
                    :key="mediaItem.id"
                    :media="mediaItem"
                  />
                </div>
              </section>

              <section class="card">
                <h3>Verification timeline</h3>
                <div class="timeline">
                  <div
                    v-for="event in report.status_history || []"
                    :key="event.id"
                    class="event"
                  >
                    <i></i>
                    <div>
                      <strong>{{ event.title }}</strong>
                      <span>{{ formatDateTime(event.occurred_at) }}</span>
                      <p>{{ event.description }}</p>
                      <small v-if="event.actor">
                        {{ event.actor.name }}
                        · {{ event.actor.role_label || event.actor.position || "BFP" }}
                      </small>
                    </div>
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
                class="card sticky"
              >
                <h3>Provincial verification ownership</h3>

                <div v-if="report.review_claim?.active" class="claim-owner">
                  <UserRoundCheck :size="18" />
                  <div>
                    <strong>{{ report.reviewer?.name || "Assigned reviewer" }}</strong>
                    <span>{{ report.reviewer?.role_label || "Provincial Operations Administrator" }}</span>
                    <small>Claim expires {{ formatDateTime(report.review_claim.expires_at) }}</small>
                  </div>
                </div>

                <button v-if="report.capabilities?.can_claim" class="verify wide" type="button" @click="claimReview">
                  <Hand :size="16" /> Claim for Review
                </button>

                <button v-if="report.capabilities?.can_take_over" class="secondary wide" type="button" @click="askTakeOver">
                  <RefreshCcw :size="16" /> Take Over Review
                </button>

                <button v-if="report.capabilities?.can_release && report.review_claim?.owned_by_viewer" class="secondary wide" type="button" @click="askRelease">
                  Release to Queue
                </button>

                <p v-if="!report.capabilities?.can_decide" class="muted ownership-note">
                  You can inspect the evidence and decision history, but only the current review owner can accept or decline this report.
                </p>

                <template v-if="report.capabilities?.can_decide">
                <h3 class="decision-heading">BFP verification decision</h3>

                <div class="human-decision-note">
                  <ShieldCheck :size="16" />
                  <p>
                    Official priority and severity below are BFP decisions.
                    They are never changed automatically by the AI suggestion.
                  </p>
                </div>

                <div class="verify-options">
                  <label class="field">
                    <span>Official incident priority</span>
                    <select v-model="incidentPriority">
                      <option value="low">Low</option>
                      <option value="medium">Medium</option>
                      <option value="high">High</option>
                      <option value="critical">Critical</option>
                    </select>
                  </label>

                  <label class="field">
                    <span>Official incident severity</span>
                    <select v-model="incidentSeverity">
                      <option value="low">Low</option>
                      <option value="medium">Medium</option>
                      <option value="high">High</option>
                      <option value="critical">Critical</option>
                    </select>
                  </label>
                </div>

                <label class="field">
                  <span>Information request / rejection note</span>
                  <textarea
                    v-model.trim="reviewNote"
                    rows="4"
                    placeholder="Enter a clear reason or request..."
                  ></textarea>
                </label>

                <div class="action-stack">
                  <button
                    class="secondary"
                    type="button"
                    @click="askInfo"
                  >
                    <MessageSquareMore :size="16" />
                    Request Information
                  </button>

                  <button
                    class="danger"
                    type="button"
                    @click="askReject"
                  >
                    <Ban :size="16" />
                    Reject Report
                  </button>

                  <button
                    class="verify"
                    type="button"
                    @click="askVerify"
                  >
                    <ShieldCheck :size="16" />
                    Verify & Create Incident
                  </button>
                </div>

                <div v-if="duplicates.length" class="duplicates">
                  <strong>Possible matching incidents</strong>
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
                      {{ duplicate.status }}
                    </small>
                  </button>
                </div>
                </template>
              </section>

              <section v-else class="card">
                <h3>Verification complete</h3>
                <p class="muted">
                  This report is
                  {{ report.verification_status.replaceAll("_", " ") }}.
                </p>
                <div v-if="report.decision?.actor" class="decision-actor">
                  <UserRoundCheck :size="18" />
                  <div>
                    <strong>{{ report.decision.actor.name }}</strong>
                    <span>{{ report.decision.actor.role_label }}</span>
                    <small>{{ formatDateTime(report.decision.at) }}</small>
                  </div>
                </div>
                <RouterLink
                  v-if="report.incident_id"
                  :to="`/admin/incidents/${report.incident_id}`"
                  class="incident-link"
                >
                  Open official incident
                  <ChevronRight :size="15" />
                </RouterLink>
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
  ChevronRight,
  MapPin,
  MessageSquareMore,
  Hand,
  RefreshCcw,
  ShieldCheck,
  UserRoundCheck,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import AiAssessmentCard from "../components/AiAssessmentCard.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import IncidentMap from "../components/IncidentMap.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import SecureReportMedia from "../components/SecureReportMedia.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useTheme } from "../composables/useTheme";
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
  formatDateTime,
  formatIncidentType,
} from "../utils/incidentUi";

const route = useRoute();
const router = useRouter();
const { theme, toggleTheme } = useTheme();

const report = ref(null);
const duplicates = ref([]);
const loading = ref(true);
const busy = ref(false);

const aiAssessment = ref(null);
const aiLoading = ref(false);
const reanalyzing = ref(false);
let aiPollTimer = null;

const reviewNote = ref("");
const incidentPriority = ref("medium");
const incidentSeverity = ref("medium");

const confirm = reactive({
  open: false,
  variant: "warning",
  title: "",
  description: "",
  confirmText: "Confirm",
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

const skeletonInfoLabels = [
  "Reporter",
  "Phone",
  "Email",
  "Type",
  "Severity",
  "People at risk",
];

const isReviewable = computed(() =>
  ["pending", "under_review", "needs_information"].includes(
    report.value?.verification_status,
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
  return (value || "unknown")
    .replaceAll("_", " ")
    .replace(/\b\w/g, (character) => character.toUpperCase());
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

    await loadAiAssessment(true);
  } catch (error) {
    notify(
      "error",
      "Unable to load report",
      firstApiError(
        error,
        "Report details could not be loaded.",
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
    notify("success", "Review claimed", "This report is now locked to you for a protected review window.");
  } catch (error) {
    notify("error", "Unable to claim report", firstApiError(error, "Another operations administrator may have claimed it."));
    await load();
  } finally { busy.value = false; }
}

function askRelease() {
  ask({variant:"warning",title:"Release this review?",description:"The report will return to the provincial queue so another operations administrator can claim it.",confirmText:"Release Review",action:async()=>{
    const data=await releaseReportReview(report.value.id); report.value=data.report; notify("success","Review released",data.message);
  }});
}

function askTakeOver() {
  if (reviewNote.value.length < 5) return notify("warning","Reason required","Enter the takeover reason in the note field first.");
  ask({variant:"warning",title:"Take over this review?",description:"Use this only for an emergency, inactive claim, shift change, or correction. The previous owner and reason are recorded.",confirmText:"Take Over",requireText:"TAKE OVER",action:async()=>{
    const data=await takeOverReportReview(report.value.id,reviewNote.value); report.value=data.report; notify("success","Review transferred",data.message);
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
        "AI assessment unavailable",
        firstApiError(
          error,
          "The report remains available for normal BFP verification.",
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

  router.push({
    path: "/admin/ai-assessments",
    query: {
      open: String(assessment.id),
    },
  });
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
    title: "Re-analyze submitted images?",
    description:
      "BFP-Alert will create a new AI assessment using the currently submitted compatible images. The result remains advisory and will not change the report verification status or official BFP priority.",
    confirmText: "Re-analyze",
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
            ? "No image available"
            : "AI assessment queued",
          data.message ||
            "The latest submitted images will be analyzed.",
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
      "Message required",
      "Enter the information you need from the reporter.",
    );
  }

  ask({
    variant: "primary",
    title: "Request more information?",
    description:
      "The citizen will see this request in BFP-Alert.",
    confirmText: "Send Request",
    action: async () => {
      const data = await requestReportInformation(
        report.value.id,
        reviewNote.value,
      );
      report.value = data.report;
      notify("success", "Request sent", data.message);
    },
  });
}

function askReject() {
  if (reviewNote.value.length < 5) {
    return notify(
      "warning",
      "Reason required",
      "Enter a clear reason before rejecting this report.",
    );
  }

  ask({
    variant: "danger",
    title: "Reject this report?",
    description:
      "This records the reason in the audit trail and informs the citizen. Type REJECT to continue.",
    confirmText: "Reject Report",
    requireText: "REJECT",
    action: async () => {
      const data = await rejectReport(
        report.value.id,
        reviewNote.value,
      );
      report.value = data.report;
      notify("success", "Report rejected", data.message);
    },
  });
}

function askVerify() {
  ask({
    variant: "primary",
    title: "Verify and create an official incident?",
    description:
      "Only BFP verification creates an official incident. The AI suggestion is advisory and does not perform this action. Type VERIFY to continue.",
    confirmText: "Verify Report",
    requireText: "VERIFY",
    action: async () => {
      const data = await verifyReport(report.value.id, {
        priority: incidentPriority.value,
        severity: incidentSeverity.value,
      });

      notify(
        "success",
        "Incident created",
        `${data.incident_number} was created from this verified report.`,
        {
          label: "Open Incident",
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
    title: `Link to ${duplicate.incident_number}?`,
    description:
      `This marks the report as a duplicate/matching report and links it to the existing incident ${duplicate.distance_km} km away. Type MERGE to continue.`,
    confirmText: "Merge Report",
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
        "Report linked",
        result.message,
        {
          label: "Open Incident",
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
      "Action failed",
      firstApiError(
        error,
        "The requested action could not be completed.",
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
  height: 100vh;
  flex-direction: column;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.content {
  width: min(1250px, 100%);
  min-width: 0;
  margin: auto;
  padding: 2rem;
}

.back,
.secondary,
.danger,
.verify {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.58rem 0.7rem;
  border-radius: 9px;
  font-weight: 750;
  cursor: pointer;
}

.wide { width: 100%; margin-top: .6rem; }
.claim-owner,.decision-actor { display:flex; gap:.7rem; align-items:flex-start; padding:.8rem; border:1px solid var(--border-light); border-radius:11px; background:var(--bg-tertiary); }
.claim-owner div,.decision-actor div { display:grid; gap:.15rem; }
.claim-owner span,.claim-owner small,.decision-actor span,.decision-actor small { color:var(--text-secondary); font-size:.72rem; }
.ownership-note { margin:.8rem 0 0; padding:.75rem; border-left:3px solid var(--border-light); }
.decision-heading { margin-top:1.1rem; padding-top:1rem; border-top:1px solid var(--border-light); }

.back,
.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.danger {
  border: 1px solid #dc2626;
  background: rgba(220, 38, 38, 0.06);
  color: #dc2626;
}

.verify {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.hero,
.card {
  padding: 1.05rem;
  border: 1px solid var(--border-light);
  border-radius: 14px;
  background: var(--bg-secondary);
}

.hero {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}

.ref {
  color: #ff4444;
  font-size: 0.7rem;
  font-weight: 800;
}

.hero h2 {
  margin: 0.2rem 0;
}

.hero p,
.muted,
.event p {
  margin: 0.2rem 0;
  color: var(--text-secondary);
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 360px;
  gap: 1rem;
}

.card {
  margin-bottom: 1rem;
}

.card h3 {
  margin-top: 0;
}

dl {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
}

dl div {
  padding: 0.6rem;
  border-radius: 8px;
  background: var(--bg-primary);
}

dt {
  font-size: 0.68rem;
  color: var(--text-secondary);
}

dd {
  margin: 0.12rem 0 0;
  font-weight: 700;
  text-transform: capitalize;
}

.description {
  margin-top: 0.8rem;
  padding: 0.8rem;
  border-left: 3px solid #ff4444;
  background: var(--bg-primary);
  line-height: 1.55;
}

.risk {
  color: #dc2626;
  font-weight: 700;
}

.address {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-secondary);
  font-size: 0.76rem;
}

.media {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.55rem;
}

.media img,
.media a > div {
  width: 100%;
  height: 130px;
  object-fit: cover;
  border-radius: 9px;
}

.media a > div {
  display: grid;
  place-items: center;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.event {
  position: relative;
  display: grid;
  grid-template-columns: 15px 1fr;
  gap: 0.55rem;
  padding-bottom: 0.8rem;
}

.event i {
  width: 10px;
  height: 10px;
  margin-top: 4px;
  border-radius: 50%;
  background: #ff4444;
}

.event span {
  float: right;
  color: var(--text-secondary);
  font-size: 0.7rem;
}

.event small {
  color: var(--text-secondary);
}

.sticky {
  position: sticky;
  top: 82px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.field span {
  font-size: 0.76rem;
  font-weight: 750;
}

.verify-options {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.6rem;
  margin-bottom: 0.6rem;
}

.field select,
.field textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 8px;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.human-decision-note {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  margin-bottom: 0.7rem;
  padding: 0.6rem;
  border: 1px solid rgba(37, 99, 235, 0.2);
  border-radius: 9px;
  background: rgba(37, 99, 235, 0.06);
}

.human-decision-note svg {
  margin-top: 0.05rem;
  flex-shrink: 0;
  color: #2563eb;
}

.human-decision-note p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.68rem;
  line-height: 1.45;
}

.action-stack {
  display: grid;
  gap: 0.5rem;
  margin-top: 0.65rem;
}

.duplicates {
  display: grid;
  gap: 0.4rem;
  margin-top: 0.8rem;
}

.duplicates > strong {
  font-size: 0.75rem;
}

.duplicates button {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 8px;
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
}

.duplicates button:hover {
  border-color: rgba(255, 68, 68, 0.3);
}

.duplicates small {
  color: var(--text-secondary);
}

.incident-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  margin-top: 0.5rem;
  color: #ff4444;
  font-weight: 800;
  text-decoration: none;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 7px;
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

.line {
  height: 12px;
}

.ref-skeleton {
  width: 180px;
}

.title-skeleton {
  width: min(430px, 78vw);
  height: 28px;
  margin-top: 0.45rem;
}

.date-skeleton {
  width: 145px;
  margin-top: 0.4rem;
}

.status-skeleton {
  width: 88px;
  height: 28px;
  border-radius: 999px;
}

.field-skeleton {
  width: 76%;
  height: 16px;
  margin-top: 0.24rem;
}

.description-line {
  width: 96%;
}

.description-line.short {
  width: 66%;
  margin-top: 0.45rem;
}

.map-skeleton {
  width: 100%;
  height: 315px;
  border-radius: 12px;
}

.address-skeleton {
  width: 68%;
  height: 13px;
}

.evidence-skeleton {
  height: 130px;
  border-radius: 9px;
}

.skeleton-event i {
  background: var(--bg-tertiary);
}

.event-title-skeleton {
  width: 42%;
}

.event-copy-skeleton {
  width: 78%;
  margin-top: 0.4rem;
}

.control-skeleton {
  width: 100%;
  height: 40px;
  border-radius: 8px;
}

.textarea-skeleton {
  width: 100%;
  height: 92px;
  border-radius: 8px;
}

.action-skeleton {
  width: 100%;
  height: 40px;
  border-radius: 9px;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 1000px) {
  .layout {
    grid-template-columns: 1fr;
  }

  .sticky {
    position: static;
  }
}

@media (max-width: 760px) {
  .content {
    padding: 1rem;
  }

  dl,
  .media,
  .verify-options {
    grid-template-columns: 1fr;
  }

  .hero {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
