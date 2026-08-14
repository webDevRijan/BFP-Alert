<template>
  <Teleport to="body">
    <Transition name="ai-detail">
      <div
        v-if="open"
        class="backdrop"
        @mousedown.self="requestClose"
      >
        <section
          ref="dialogRef"
          class="dialog"
          role="dialog"
          aria-modal="true"
          aria-label="AI incident assessment details"
          tabindex="-1"
          @keydown.esc="requestClose"
        >
          <header class="modal-header">
            <div class="header-title">
              <div class="header-icon">
                <BrainCircuit :size="21" />
              </div>
              <div>
                <h2>AI Incident Assessment</h2>
                <p>
                  Visual decision support for BFP verification
                </p>
              </div>
            </div>

            <button
              class="close-button"
              type="button"
              aria-label="Close AI assessment"
              title="Close"
              @click="requestClose"
            >
              <svg
                viewBox="0 0 24 24"
                width="20"
                height="20"
                aria-hidden="true"
              >
                <path d="M6 6l12 12M18 6L6 18" />
              </svg>
            </button>
          </header>

          <div class="modal-scroll">
            <template v-if="loading">
              <section class="report-strip">
                <div>
                  <span class="label">Source report</span>
                  <div class="skeleton line medium"></div>
                  <div class="skeleton line short"></div>
                </div>
                <div class="skeleton badge"></div>
              </section>

              <section class="score-card">
                <div class="score-copy">
                  <span class="label">AI visual confidence</span>
                  <div class="skeleton score-value"></div>
                  <div class="skeleton line long"></div>
                  <div class="skeleton line medium"></div>
                </div>
                <div class="skeleton score-ring"></div>
              </section>

              <section class="metrics-grid">
                <article v-for="label in ['Fire confidence', 'Smoke confidence', 'Suggested priority']" :key="label">
                  <span>{{ label }}</span>
                  <div class="skeleton metric-value"></div>
                </article>
              </section>

              <section class="section-card">
                <h3>Analyzed evidence</h3>
                <div class="evidence-skeleton-grid">
                  <div v-for="n in 2" :key="n" class="evidence-skeleton">
                    <div class="skeleton image"></div>
                    <div class="skeleton line medium"></div>
                  </div>
                </div>
              </section>
            </template>

            <template v-else-if="assessment">
              <section class="report-strip">
                <div>
                  <span class="label">Source report</span>
                  <strong>{{ assessment.report?.reference_number }}</strong>
                  <p>
                    {{ assessment.report?.title || "Fire incident report" }}
                    <span>·</span>
                    {{ assessment.report?.location?.barangay || "Location not labeled" }}
                  </p>
                </div>

                <span
                  class="status-pill"
                  :class="assessment.status"
                >
                  {{ statusLabel(assessment.status) }}
                </span>
              </section>

              <section v-if="assessment.status === 'completed'" class="score-card">
                <div class="score-copy">
                  <span class="label">AI visual confidence</span>
                  <strong class="score-number">
                    {{ percent(assessment.overall_confidence) }}
                  </strong>
                  <p>{{ assessment.analysis_summary }}</p>
                  <small>
                    This is the strongest relevant fire/smoke model detection
                    confidence across compatible images. It is not a calibrated
                    probability that an incident exists.
                  </small>
                </div>

                <div
                  class="score-ring"
                  :style="{ '--score': scoreDegrees(assessment.overall_confidence) }"
                >
                  <span>{{ percent(assessment.overall_confidence) }}</span>
                </div>
              </section>

              <section
                v-else
                class="state-card"
                :class="assessment.status"
              >
                <component
                  :is="stateIcon(assessment.status)"
                  :size="28"
                />
                <div>
                  <strong>{{ stateTitle(assessment.status) }}</strong>
                  <p>{{ stateMessage(assessment) }}</p>
                </div>
              </section>

              <section class="metrics-grid">
                <article>
                  <span><Flame :size="15" /> Fire confidence</span>
                  <strong>
                    {{
                      assessment.status === "completed"
                        ? percent(assessment.fire_confidence)
                        : "—"
                    }}
                  </strong>
                </article>

                <article>
                  <span><Cloud :size="15" /> Smoke confidence</span>
                  <strong>
                    {{
                      assessment.status === "completed"
                        ? percent(assessment.smoke_confidence)
                        : "—"
                    }}
                  </strong>
                </article>

                <article>
                  <span><Siren :size="15" /> Suggested priority</span>
                  <strong
                    class="priority"
                    :class="assessment.suggested_priority"
                  >
                    {{
                      assessment.suggested_priority
                        ? capitalize(assessment.suggested_priority)
                        : "Not generated"
                    }}
                  </strong>
                </article>

                <article>
                  <span><Images :size="15" /> Evidence analyzed</span>
                  <strong>
                    {{ assessment.evidence_count ?? 0 }}
                  </strong>
                </article>
              </section>

              <section
                v-if="assessment.status === 'completed'"
                class="section-card"
              >
                <div class="section-heading">
                  <div>
                    <span class="label">Why this recommendation</span>
                    <h3>Assessment reasons</h3>
                  </div>
                  <ShieldCheck :size="20" />
                </div>

                <ul class="reasons">
                  <li
                    v-for="reason in assessment.reasons || []"
                    :key="reason"
                  >
                    {{ reason }}
                  </li>
                </ul>
              </section>

              <section
                v-if="assessment.evidence?.length"
                class="section-card"
              >
                <div class="section-heading">
                  <div>
                    <span class="label">Model evidence</span>
                    <h3>Detected areas</h3>
                  </div>
                  <span class="muted">
                    Bounding boxes are AI detections, not BFP verification.
                  </span>
                </div>

                <div class="evidence-grid">
                  <AiEvidencePreview
                    v-for="(item, index) in assessment.evidence"
                    :key="item.id"
                    :evidence="item"
                    :index="index"
                  />
                </div>
              </section>

              <section class="section-card model-card">
                <div>
                  <span class="label">Model</span>
                  <strong>
                    {{ assessment.model?.name || "Not reported" }}
                  </strong>
                  <p>
                    {{ assessment.model?.version || "Version unavailable" }}
                    <span v-if="assessment.model?.license">
                      · {{ assessment.model.license }}
                    </span>
                  </p>
                </div>

                <div>
                  <span class="label">Processing</span>
                  <strong>
                    {{
                      assessment.processing_time_ms != null
                        ? `${assessment.processing_time_ms} ms`
                        : "—"
                    }}
                  </strong>
                  <p>
                    {{
                      assessment.completed_at
                        ? formatDateTime(assessment.completed_at)
                        : "Not completed"
                    }}
                  </p>
                </div>
              </section>

              <section class="advisory">
                <TriangleAlert :size="19" />
                <div>
                  <strong>AI supports. BFP decides.</strong>
                  <p>
                    This assessment cannot verify or reject a report, create an
                    official incident, dispatch personnel, or override BFP
                    priority and severity decisions.
                  </p>
                </div>
              </section>
            </template>

            <div v-else class="load-error">
              <CircleAlert :size="28" />
              <strong>Assessment unavailable</strong>
              <p>{{ errorMessage }}</p>
            </div>
          </div>

          <footer class="modal-footer">
            <button
              class="secondary"
              type="button"
              @click="requestClose"
            >
              Close
            </button>

            <button
              v-if="assessment?.report_id"
              class="primary"
              type="button"
              @click="openReport"
            >
              <ExternalLink :size="16" />
              Open Source Report
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import {
  nextTick,
  onBeforeUnmount,
  ref,
  watch,
} from "vue";
import { useRouter } from "vue-router";
import {
  BrainCircuit,
  CircleAlert,
  Cloud,
  Clock3,
  ExternalLink,
  Flame,
  Images,
  LoaderCircle,
  ShieldCheck,
  Siren,
  TriangleAlert,
} from "lucide-vue-next";
import AiEvidencePreview from "./AiEvidencePreview.vue";
import { fetchAiAssessment } from "../services/aiAssessments";
import { formatDateTime } from "../utils/incidentUi";

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  assessmentId: {
    type: [Number, String],
    default: null,
  },
});

const emit = defineEmits(["update:open"]);

const router = useRouter();
const dialogRef = ref(null);
const assessment = ref(null);
const loading = ref(false);
const errorMessage = ref("");
let previousBodyOverflow = "";

async function load() {
  if (!props.assessmentId) {
    assessment.value = null;
    errorMessage.value = "No assessment was selected.";
    return;
  }

  loading.value = true;
  errorMessage.value = "";

  try {
    const payload = await fetchAiAssessment(props.assessmentId);
    assessment.value = payload.assessment || null;
  } catch (error) {
    assessment.value = null;
    errorMessage.value =
      error?.response?.data?.message ||
      error?.message ||
      "The AI assessment could not be loaded.";
  } finally {
    loading.value = false;
  }
}

function requestClose() {
  emit("update:open", false);
}

function openReport() {
  const id = assessment.value?.report_id;
  if (!id) return;
  requestClose();
  router.push(`/admin/reports/${id}`);
}

function percent(value) {
  if (value == null) return "—";
  return `${Math.round(Number(value) * 100)}%`;
}

function scoreDegrees(value) {
  const score = Math.max(0, Math.min(1, Number(value || 0)));
  return `${Math.round(score * 360)}deg`;
}

function capitalize(value) {
  const text = String(value || "");
  return text.charAt(0).toUpperCase() + text.slice(1);
}

function statusLabel(status) {
  return {
    queued: "Queued",
    processing: "Analyzing",
    completed: "Completed",
    failed: "Failed",
    no_visual_evidence: "No image",
    model_unavailable: "Model unavailable",
  }[status] || "Unknown";
}

function stateIcon(status) {
  if (status === "queued" || status === "processing") {
    return LoaderCircle;
  }
  if (status === "no_visual_evidence") {
    return Images;
  }
  return CircleAlert;
}

function stateTitle(status) {
  return {
    queued: "Assessment queued",
    processing: "Analyzing submitted evidence",
    failed: "AI assessment failed",
    no_visual_evidence: "AI visual assessment unavailable",
    model_unavailable: "AI model unavailable",
  }[status] || "Assessment unavailable";
}

function stateMessage(item) {
  if (item.status === "no_visual_evidence") {
    return (
      item.analysis_summary ||
      "No compatible JPEG, PNG, or WebP image was submitted. The report remains fully reviewable by BFP."
    );
  }

  if (item.status === "queued") {
    return "The report is waiting for the local AI service.";
  }

  if (item.status === "processing") {
    return "YOLO is examining compatible submitted images. BFP review can continue while this runs.";
  }

  return (
    item.error?.message ||
    "The AI subsystem could not complete this assessment. BFP verification remains available."
  );
}

watch(
  () => [props.open, props.assessmentId],
  async ([isOpen]) => {
    if (typeof document === "undefined") return;

    if (isOpen) {
      previousBodyOverflow = document.body.style.overflow;
      document.body.style.overflow = "hidden";
      await load();
      await nextTick();
      dialogRef.value?.focus();
    } else {
      document.body.style.overflow = previousBodyOverflow;
    }
  },
);

onBeforeUnmount(() => {
  if (typeof document !== "undefined") {
    document.body.style.overflow = previousBodyOverflow;
  }
});
</script>

<style scoped>
.backdrop {
  position: fixed;
  inset: 0;
  z-index: 2300;
  display: grid;
  place-items: center;
  padding: 1.25rem;
  background: rgba(15, 23, 42, 0.64);
  backdrop-filter: blur(5px);
}

.dialog {
  display: flex;
  width: min(980px, 100%);
  max-height: min(92vh, 980px);
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 22px;
  background: var(--bg-primary);
  color: var(--text-primary);
  box-shadow: 0 30px 90px rgba(0, 0, 0, 0.32);
  outline: none;
}

.modal-header,
.modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-shrink: 0;
  padding: 1rem 1.1rem;
  background: var(--bg-primary);
}

.modal-header {
  border-bottom: 1px solid var(--border-light);
}

.modal-footer {
  justify-content: flex-end;
  border-top: 1px solid var(--border-light);
}

.header-title {
  display: flex;
  align-items: center;
  gap: 0.7rem;
}

.header-icon {
  display: inline-flex;
  width: 42px;
  height: 42px;
  align-items: center;
  justify-content: center;
  border-radius: 14px;
  background: rgba(220, 38, 38, 0.1);
  color: #dc2626;
}

.header-title h2 {
  margin: 0;
  font-size: 1.04rem;
}

.header-title p {
  margin: 0.18rem 0 0;
  color: var(--text-tertiary);
  font-size: 0.72rem;
}

.close-button {
  display: inline-flex;
  width: 38px;
  height: 38px;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  line-height: 0;
}

.close-button svg {
  display: block;
  fill: none;
  stroke: currentColor;
  stroke-width: 2.4;
  stroke-linecap: round;
}

.close-button:hover {
  color: #dc2626;
}

.modal-scroll {
  flex: 1;
  overflow-y: auto;
  padding: 1rem 1.1rem;
}

.report-strip,
.score-card,
.section-card,
.state-card,
.advisory {
  border: 1px solid var(--border-light);
  border-radius: 16px;
  background: var(--bg-secondary);
}

.report-strip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.85rem;
  padding: 0.9rem;
}

.report-strip strong {
  display: block;
  margin-top: 0.2rem;
}

.report-strip p {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: 0.75rem;
}

.label {
  color: var(--text-tertiary);
  font-size: 0.65rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.status-pill {
  display: inline-flex;
  padding: 0.32rem 0.55rem;
  border-radius: 999px;
  font-size: 0.69rem;
  font-weight: 800;
}

.status-pill.completed {
  color: #15803d;
  background: rgba(34, 197, 94, 0.11);
}

.status-pill.processing,
.status-pill.queued {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.11);
}

.status-pill.no_visual_evidence {
  color: #64748b;
  background: rgba(100, 116, 139, 0.12);
}

.status-pill.failed,
.status-pill.model_unavailable {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.1);
}

.score-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.2rem;
  margin-bottom: 0.85rem;
  padding: 1rem;
}

.score-copy {
  min-width: 0;
  flex: 1;
}

.score-number {
  display: block;
  margin: 0.15rem 0 0.35rem;
  font-size: clamp(2rem, 5vw, 3.2rem);
  line-height: 1;
}

.score-copy p {
  margin: 0;
  color: var(--text-secondary);
  line-height: 1.55;
}

.score-copy small {
  display: block;
  margin-top: 0.55rem;
  color: var(--text-tertiary);
  line-height: 1.45;
}

.score-ring {
  display: grid;
  width: 116px;
  height: 116px;
  place-items: center;
  flex-shrink: 0;
  border-radius: 50%;
  background:
    radial-gradient(circle, var(--bg-secondary) 61%, transparent 62%),
    conic-gradient(#dc2626 var(--score), var(--bg-tertiary) 0);
}

.score-ring span {
  font-size: 1.15rem;
  font-weight: 850;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.7rem;
  margin-bottom: 0.85rem;
}

.metrics-grid article {
  padding: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-secondary);
}

.metrics-grid article > span {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-tertiary);
  font-size: 0.68rem;
}

.metrics-grid article > strong {
  display: block;
  margin-top: 0.3rem;
  font-size: 1.04rem;
}

.priority.critical {
  color: #dc2626;
}

.priority.high {
  color: #ea580c;
}

.priority.medium {
  color: #b45309;
}

.priority.low {
  color: #15803d;
}

.section-card {
  margin-bottom: 0.85rem;
  padding: 0.9rem;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.7rem;
}

.section-heading h3 {
  margin: 0.14rem 0 0;
  font-size: 0.95rem;
}

.muted {
  max-width: 360px;
  color: var(--text-tertiary);
  font-size: 0.68rem;
  text-align: right;
}

.reasons {
  display: grid;
  gap: 0.45rem;
  margin: 0;
  padding-left: 1.15rem;
  color: var(--text-secondary);
  line-height: 1.5;
}

.evidence-grid,
.evidence-skeleton-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
}

.model-card {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
}

.model-card strong,
.model-card p {
  display: block;
}

.model-card strong {
  margin-top: 0.2rem;
  overflow-wrap: anywhere;
}

.model-card p {
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: 0.72rem;
}

.state-card {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  margin-bottom: 0.85rem;
  padding: 1rem;
}

.state-card.processing svg,
.state-card.queued svg {
  color: #2563eb;
  animation: spin 1s linear infinite;
}

.state-card.no_visual_evidence svg {
  color: #64748b;
}

.state-card.failed svg,
.state-card.model_unavailable svg {
  color: #dc2626;
}

.state-card strong {
  display: block;
}

.state-card p {
  margin: 0.25rem 0 0;
  color: var(--text-secondary);
  line-height: 1.5;
}

.advisory {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.85rem;
  border-color: rgba(245, 158, 11, 0.25);
  background: rgba(245, 158, 11, 0.07);
}

.advisory svg {
  flex-shrink: 0;
  color: #d97706;
}

.advisory strong {
  display: block;
}

.advisory p {
  margin: 0.22rem 0 0;
  color: var(--text-secondary);
  font-size: 0.76rem;
  line-height: 1.5;
}

.secondary,
.primary {
  display: inline-flex;
  min-height: 40px;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.55rem 0.8rem;
  border-radius: 10px;
  font-size: 0.78rem;
  font-weight: 800;
  cursor: pointer;
}

.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.primary {
  border: 0;
  background: #dc2626;
  color: #fff;
}

.load-error {
  display: flex;
  min-height: 360px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  text-align: center;
}

.load-error strong {
  margin-top: 0.6rem;
  color: var(--text-primary);
}

.load-error p {
  max-width: 440px;
}

.skeleton {
  position: relative;
  overflow: hidden;
  border-radius: 8px;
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
  margin-top: 0.4rem;
}

.line.short {
  width: 34%;
}

.line.medium {
  width: 58%;
}

.line.long {
  width: 88%;
}

.badge {
  width: 78px;
  height: 28px;
  border-radius: 999px;
}

.score-value {
  width: 130px;
  height: 48px;
  margin-top: 0.3rem;
}

.metric-value {
  width: 70%;
  height: 22px;
  margin-top: 0.4rem;
}

.evidence-skeleton {
  padding: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
}

.evidence-skeleton .image {
  width: 100%;
  aspect-ratio: 4 / 3;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.ai-detail-enter-active,
.ai-detail-leave-active {
  transition: opacity 0.18s ease;
}

.ai-detail-enter-active .dialog,
.ai-detail-leave-active .dialog {
  transition: transform 0.2s ease, opacity 0.2s ease;
}

.ai-detail-enter-from,
.ai-detail-leave-to {
  opacity: 0;
}

.ai-detail-enter-from .dialog,
.ai-detail-leave-to .dialog {
  opacity: 0;
  transform: translateY(16px) scale(0.985);
}

@media (max-width: 760px) {
  .backdrop {
    align-items: end;
    padding: 0;
  }

  .dialog {
    width: 100%;
    max-height: 95vh;
    border-radius: 22px 22px 0 0;
  }

  .metrics-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .evidence-grid,
  .evidence-skeleton-grid,
  .model-card {
    grid-template-columns: 1fr;
  }

  .score-card {
    align-items: flex-start;
  }

  .score-ring {
    width: 92px;
    height: 92px;
  }
}

@media (max-width: 500px) {
  .metrics-grid {
    grid-template-columns: 1fr;
  }

  .score-card {
    flex-direction: column;
  }

  .score-ring {
    align-self: center;
  }

  .modal-footer button {
    flex: 1;
  }
}
</style>
