<template>
  <section class="ai-card">
    <div class="card-heading">
      <div class="heading-title">
        <div class="heading-icon">
          <BrainCircuit :size="20" />
        </div>
        <div>
          <span class="eyebrow">Decision support</span>
          <h3>AI Incident Assessment</h3>
        </div>
      </div>

      <span
        v-if="assessment"
        class="status-pill"
        :class="assessment.status"
      >
        <component
          :is="statusIcon(assessment.status)"
          :size="13"
          :class="{ spinning: isPending }"
        />
        {{ statusLabel(assessment.status) }}
      </span>
    </div>

    <template v-if="loading">
      <!-- Only unresolved AI values are skeletonized. The card title,
           explanation, and action context remain visible. -->
      <div class="score-area">
        <div class="score-copy">
          <span class="metric-label">AI visual confidence</span>
          <div class="skeleton score-value"></div>
          <p>Loading the latest AI assessment for this report…</p>
        </div>
        <div class="skeleton ring-placeholder"></div>
      </div>

      <div class="metric-grid">
        <article>
          <span><Flame :size="14" /> Fire confidence</span>
          <div class="skeleton metric-value"></div>
        </article>
        <article>
          <span><Cloud :size="14" /> Smoke confidence</span>
          <div class="skeleton metric-value"></div>
        </article>
        <article>
          <span><Siren :size="14" /> Suggested priority</span>
          <div class="skeleton metric-value"></div>
        </article>
      </div>
    </template>

    <template v-else-if="assessment?.status === 'completed'">
      <div class="score-area">
        <div class="score-copy">
          <span class="metric-label">AI visual confidence</span>
          <strong class="score-number">
            {{ percent(assessment.overall_confidence) }}
          </strong>
          <p>{{ assessment.analysis_summary }}</p>
        </div>

        <div
          class="score-ring"
          :style="{ '--score': scoreDegrees(assessment.overall_confidence) }"
        >
          <span>{{ percent(assessment.overall_confidence) }}</span>
        </div>
      </div>

      <div class="metric-grid">
        <article>
          <span><Flame :size="14" /> Fire confidence</span>
          <strong>{{ percent(assessment.fire_confidence) }}</strong>
        </article>
        <article>
          <span><Cloud :size="14" /> Smoke confidence</span>
          <strong>{{ percent(assessment.smoke_confidence) }}</strong>
        </article>
        <article>
          <span><Siren :size="14" /> Suggested priority</span>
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
      </div>

      <div v-if="assessment.reasons?.length" class="reason-block">
        <span class="metric-label">Why the AI suggested this</span>
        <ul>
          <li
            v-for="reason in assessment.reasons.slice(0, 3)"
            :key="reason"
          >
            {{ reason }}
          </li>
        </ul>
      </div>

      <div class="model-line">
        <span>
          <Cpu :size="13" />
          {{ assessment.model?.name || "Fire/smoke model" }}
        </span>
        <span>
          <Images :size="13" />
          {{ assessment.evidence_count || 0 }}
          {{ assessment.evidence_count === 1 ? "image" : "images" }}
        </span>
        <span v-if="assessment.completed_at">
          <Clock3 :size="13" />
          {{ formatDateTime(assessment.completed_at) }}
        </span>
      </div>
    </template>

    <template v-else-if="assessment">
      <div class="state-block" :class="assessment.status">
        <component
          :is="statusIcon(assessment.status)"
          :size="27"
          :class="{ spinning: isPending }"
        />
        <div>
          <strong>{{ stateTitle(assessment.status) }}</strong>
          <p>{{ stateMessage(assessment) }}</p>
        </div>
      </div>

      <div
        v-if="isPending"
        class="pending-metrics"
      >
        <div>
          <span>AI visual confidence</span>
          <div class="skeleton metric-value wide"></div>
        </div>
        <div>
          <span>Fire confidence</span>
          <div class="skeleton metric-value"></div>
        </div>
        <div>
          <span>Smoke confidence</span>
          <div class="skeleton metric-value"></div>
        </div>
      </div>
    </template>

    <template v-else>
      <div class="state-block waiting">
        <BrainCircuit :size="27" />
        <div>
          <strong>Assessment state not loaded yet</strong>
          <p>
            BFP verification remains available. Refresh the assessment or
            request a new analysis if compatible image evidence exists.
          </p>
        </div>
      </div>
    </template>

    <div class="advisory">
      <ShieldCheck :size="16" />
      <p>
        <strong>AI supports. BFP decides.</strong>
        The score does not verify or reject this report and never changes the
        official BFP priority or severity automatically.
      </p>
    </div>

    <div class="actions">
      <button
        v-if="assessment?.id"
        class="secondary"
        type="button"
        @click="$emit('view', assessment)"
      >
        <ExternalLink :size="15" />
        View Full Assessment
      </button>

      <button
        class="reanalyze"
        type="button"
        :disabled="reanalyzing || isPending"
        @click="$emit('reanalyze')"
      >
        <RefreshCw
          :size="15"
          :class="{ spinning: reanalyzing }"
        />
        {{ reanalyzing ? "Queuing…" : "Re-analyze" }}
      </button>
    </div>
  </section>
</template>

<script setup>
import { computed } from "vue";
import {
  BrainCircuit,
  CheckCircle2,
  CircleAlert,
  Clock3,
  Cloud,
  Cpu,
  ExternalLink,
  Flame,
  Images,
  LoaderCircle,
  RefreshCw,
  ShieldCheck,
  Siren,
} from "lucide-vue-next";
import { formatDateTime } from "../utils/incidentUi";

const props = defineProps({
  assessment: {
    type: Object,
    default: null,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  reanalyzing: {
    type: Boolean,
    default: false,
  },
});

defineEmits(["view", "reanalyze"]);

const isPending = computed(() =>
  ["queued", "processing"].includes(props.assessment?.status),
);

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
    processing: "Processing",
    completed: "Completed",
    no_visual_evidence: "No image",
    model_unavailable: "Model unavailable",
    failed: "Failed",
  }[status] || "Unknown";
}

function statusIcon(status) {
  if (status === "completed") return CheckCircle2;
  if (status === "queued" || status === "processing") return LoaderCircle;
  if (status === "no_visual_evidence") return Images;
  if (status === "model_unavailable") return Cpu;
  return CircleAlert;
}

function stateTitle(status) {
  return {
    queued: "Assessment queued",
    processing: "Analyzing submitted images",
    no_visual_evidence: "No visual confidence score generated",
    model_unavailable: "AI model is not ready",
    failed: "AI assessment failed",
  }[status] || "Assessment unavailable";
}

function stateMessage(item) {
  if (item.status === "no_visual_evidence") {
    return (
      item.analysis_summary ||
      "No compatible JPEG, PNG, or WebP image was submitted. This is N/A, not 0%, and BFP can continue normal verification."
    );
  }

  if (item.status === "queued") {
    return "The assessment is waiting to run. BFP verification is not blocked.";
  }

  if (item.status === "processing") {
    return "YOLO is analyzing compatible image evidence. BFP can continue reviewing the report while this completes.";
  }

  return (
    item.error?.message ||
    "The AI subsystem could not finish this assessment. BFP verification remains available."
  );
}
</script>

<style scoped>
.ai-card {
  margin-bottom: 1rem;
  padding: 1rem;
  border: 1px solid var(--border-light);
  border-radius: 15px;
  background: var(--bg-secondary);
}

.card-heading,
.heading-title,
.status-pill,
.model-line,
.actions {
  display: flex;
  align-items: center;
}

.card-heading {
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.85rem;
}

.heading-title {
  gap: 0.6rem;
}

.heading-icon {
  display: inline-flex;
  width: 38px;
  height: 38px;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 12px;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.eyebrow,
.metric-label {
  display: block;
  color: var(--text-tertiary);
  font-size: 0.64rem;
  font-weight: 850;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.heading-title h3 {
  margin: 0.1rem 0 0;
  font-size: 0.95rem;
}

.status-pill {
  gap: 0.25rem;
  flex-shrink: 0;
  padding: 0.28rem 0.5rem;
  border-radius: 999px;
  font-size: 0.65rem;
  font-weight: 850;
}

.status-pill.completed {
  color: #15803d;
  background: rgba(34, 197, 94, 0.11);
}

.status-pill.queued,
.status-pill.processing {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.1);
}

.status-pill.no_visual_evidence {
  color: #64748b;
  background: rgba(100, 116, 139, 0.12);
}

.status-pill.model_unavailable,
.status-pill.failed {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.1);
}

.score-area {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-primary);
}

.score-copy {
  min-width: 0;
  flex: 1;
}

.score-number {
  display: block;
  margin: 0.18rem 0 0.3rem;
  font-size: 2rem;
}

.score-copy p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.77rem;
  line-height: 1.48;
}

.score-ring,
.ring-placeholder {
  width: 88px;
  height: 88px;
  flex-shrink: 0;
  border-radius: 50%;
}

.score-ring {
  display: grid;
  place-items: center;
  background:
    radial-gradient(circle, var(--bg-primary) 60%, transparent 61%),
    conic-gradient(#dc2626 var(--score), var(--bg-tertiary) 0);
}

.score-ring span {
  font-size: 0.9rem;
  font-weight: 850;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
  margin-top: 0.65rem;
}

.metric-grid article {
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
}

.metric-grid span {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  color: var(--text-tertiary);
  font-size: 0.64rem;
}

.metric-grid strong {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.92rem;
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

.reason-block {
  margin-top: 0.65rem;
  padding: 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
}

.reason-block ul {
  display: grid;
  gap: 0.3rem;
  margin: 0.35rem 0 0;
  padding-left: 1rem;
  color: var(--text-secondary);
  font-size: 0.72rem;
  line-height: 1.4;
}

.model-line {
  gap: 0.6rem;
  flex-wrap: wrap;
  margin-top: 0.65rem;
  color: var(--text-tertiary);
  font-size: 0.65rem;
}

.model-line span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

.state-block {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
}

.state-block > svg {
  flex-shrink: 0;
}

.state-block.queued > svg,
.state-block.processing > svg {
  color: #2563eb;
}

.state-block.no_visual_evidence > svg,
.state-block.waiting > svg {
  color: #64748b;
}

.state-block.model_unavailable > svg,
.state-block.failed > svg {
  color: #dc2626;
}

.state-block strong {
  display: block;
  font-size: 0.8rem;
}

.state-block p {
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: 0.72rem;
  line-height: 1.45;
}

.pending-metrics {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
  margin-top: 0.6rem;
}

.pending-metrics > div {
  padding: 0.6rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
}

.pending-metrics span {
  color: var(--text-tertiary);
  font-size: 0.62rem;
}

.advisory {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  margin-top: 0.7rem;
  padding: 0.65rem;
  border: 1px solid rgba(245, 158, 11, 0.22);
  border-radius: 10px;
  background: rgba(245, 158, 11, 0.07);
}

.advisory svg {
  margin-top: 0.05rem;
  flex-shrink: 0;
  color: #d97706;
}

.advisory p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.68rem;
  line-height: 1.45;
}

.advisory strong {
  color: var(--text-primary);
}

.actions {
  justify-content: flex-end;
  gap: 0.45rem;
  margin-top: 0.7rem;
}

.secondary,
.reanalyze {
  display: inline-flex;
  min-height: 37px;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.62rem;
  border-radius: 9px;
  font-size: 0.7rem;
  font-weight: 800;
  cursor: pointer;
}

.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.reanalyze {
  border: 1px solid rgba(220, 38, 38, 0.25);
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.reanalyze:disabled {
  opacity: 0.5;
  cursor: not-allowed;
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

.score-value {
  width: 105px;
  height: 34px;
  margin: 0.3rem 0;
}

.metric-value {
  width: 64px;
  height: 19px;
  margin-top: 0.25rem;
}

.metric-value.wide {
  width: 92px;
}

.spinning {
  animation: spin 0.9s linear infinite;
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

@media (max-width: 600px) {
  .metric-grid,
  .pending-metrics {
    grid-template-columns: 1fr;
  }

  .score-area {
    align-items: flex-start;
  }

  .score-ring,
  .ring-placeholder {
    width: 72px;
    height: 72px;
  }

  .actions {
    align-items: stretch;
    flex-direction: column;
  }

  .actions button {
    width: 100%;
  }
}
</style>
