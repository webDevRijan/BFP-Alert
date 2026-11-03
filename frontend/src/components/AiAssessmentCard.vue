<template>
  <section class="ai-card" :class="{ 'compact-ui': compactLayout, 'reduce-motion-ui': reducedMotion }">
    <div class="card-heading">
      <div class="heading-title">
        <div class="heading-icon">
          <BrainCircuit :size="20" />
        </div>
        <div>
          <span class="eyebrow">{{ t("ai.eyebrow") }}</span>
          <h3>{{ t("ai.title") }}</h3>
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
          <span class="metric-label">{{ t("ai.visualConfidence") }}</span>
          <div class="skeleton score-value"></div>
          <p>{{ t("ai.loading") }}</p>
        </div>
        <div class="skeleton ring-placeholder"></div>
      </div>

      <div class="metric-grid">
        <article>
          <span><Flame :size="14" /> {{ t("ai.fireConfidence") }}</span>
          <div class="skeleton metric-value"></div>
        </article>
        <article>
          <span><Cloud :size="14" /> {{ t("ai.smokeConfidence") }}</span>
          <div class="skeleton metric-value"></div>
        </article>
        <article>
          <span><Siren :size="14" /> {{ t("ai.suggestedPriority") }}</span>
          <div class="skeleton metric-value"></div>
        </article>
      </div>
    </template>

    <template v-else-if="assessment?.status === 'completed'">
      <div class="score-area">
        <div class="score-copy">
          <span class="metric-label">{{ t("ai.visualConfidence") }}</span>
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
          <span><Flame :size="14" /> {{ t("ai.fireConfidence") }}</span>
          <strong>{{ percent(assessment.fire_confidence) }}</strong>
        </article>
        <article>
          <span><Cloud :size="14" /> {{ t("ai.smokeConfidence") }}</span>
          <strong>{{ percent(assessment.smoke_confidence) }}</strong>
        </article>
        <article>
          <span><Siren :size="14" /> {{ t("ai.suggestedPriority") }}</span>
          <strong
            class="priority"
            :class="assessment.suggested_priority"
          >
            {{
              assessment.suggested_priority
                ? capitalize(assessment.suggested_priority)
                : t("ai.notGenerated")
            }}
          </strong>
        </article>
      </div>

      <div v-if="assessment.reasons?.length" class="reason-block">
        <span class="metric-label">{{ t("ai.reasons") }}</span>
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
          {{ assessment.model?.name || t("ai.modelFallback") }}
        </span>
        <span>
          <Images :size="13" />
          {{ assessment.evidence_count || 0 }}
          {{ t(assessment.evidence_count === 1 ? "ai.image" : "ai.images") }}
        </span>
        <span v-if="assessment.completed_at">
          <Clock3 :size="13" />
          {{ formatUiDate(assessment.completed_at) }}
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
          <span>{{ t("ai.visualConfidence") }}</span>
          <div class="skeleton metric-value wide"></div>
        </div>
        <div>
          <span>{{ t("ai.fireConfidence") }}</span>
          <div class="skeleton metric-value"></div>
        </div>
        <div>
          <span>{{ t("ai.smokeConfidence") }}</span>
          <div class="skeleton metric-value"></div>
        </div>
      </div>
    </template>

    <template v-else>
      <div class="state-block waiting">
        <BrainCircuit :size="27" />
        <div>
          <strong>{{ t("ai.notLoadedTitle") }}</strong>
          <p>
            {{ t("ai.notLoadedHelp") }}
          </p>
        </div>
      </div>
    </template>

    <div class="advisory">
      <ShieldCheck :size="16" />
      <p>
        <strong>{{ t("ai.advisoryTitle") }}</strong>
        {{ t("ai.advisoryHelp") }}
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
        {{ t("ai.viewFull") }}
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
        {{ reanalyzing ? t("ai.queuing") : t("ai.reanalyze") }}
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
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import "../styles/bfpTypography.css";


const messages = {
  en: {
    "ai.eyebrow":"Decision support","ai.title":"AI Incident Assessment","ai.visualConfidence":"AI visual confidence","ai.loading":"Loading the latest AI assessment for this report…",
    "ai.fireConfidence":"Fire confidence","ai.smokeConfidence":"Smoke confidence","ai.suggestedPriority":"Suggested priority","ai.notGenerated":"Not generated","ai.reasons":"Why the AI suggested this",
    "ai.modelFallback":"Fire/smoke model","ai.image":"image","ai.images":"images","ai.notLoadedTitle":"Assessment state not loaded yet","ai.notLoadedHelp":"BFP verification remains available. Refresh the assessment or request a new analysis if compatible image evidence exists.",
    "ai.advisoryTitle":"AI supports. BFP decides.","ai.advisoryHelp":"The score does not verify or reject this report and never changes the official BFP priority or severity automatically.",
    "ai.viewFull":"View Full Assessment","ai.queuing":"Queuing…","ai.reanalyze":"Re-analyze","ai.dateUnavailable":"Time unavailable",
    "ai.status.queued":"Queued","ai.status.processing":"Processing","ai.status.completed":"Completed","ai.status.no_visual_evidence":"No image","ai.status.model_unavailable":"Model unavailable","ai.status.failed":"Failed","ai.status.unknown":"Unknown",
    "ai.state.queued":"Assessment queued","ai.state.processing":"Analyzing submitted images","ai.state.no_visual_evidence":"No visual confidence score generated","ai.state.model_unavailable":"AI model is not ready","ai.state.failed":"AI assessment failed","ai.state.unknown":"Assessment unavailable",
    "ai.message.no_visual_evidence":"No compatible JPEG, PNG, or WebP image was submitted. This is N/A, not 0%, and BFP can continue normal verification.","ai.message.queued":"The assessment is waiting to run. BFP verification is not blocked.","ai.message.processing":"YOLO is analyzing compatible image evidence. BFP can continue reviewing the report while this completes.","ai.message.failed":"The AI subsystem could not finish this assessment. BFP verification remains available.",
    "severity.low":"Low","severity.medium":"Medium","severity.high":"High","severity.critical":"Critical"
  },
  fil: {
    "ai.eyebrow":"Suporta sa desisyon","ai.title":"AI Incident Assessment","ai.visualConfidence":"AI visual confidence","ai.loading":"Nilo-load ang pinakabagong AI assessment para sa report na ito…",
    "ai.fireConfidence":"Fire confidence","ai.smokeConfidence":"Smoke confidence","ai.suggestedPriority":"Iminungkahing priority","ai.notGenerated":"Hindi nagawa","ai.reasons":"Bakit ito ang iminungkahi ng AI",
    "ai.modelFallback":"Fire/smoke model","ai.image":"image","ai.images":"images","ai.notLoadedTitle":"Hindi pa loaded ang assessment state","ai.notLoadedHelp":"Available pa rin ang BFP verification. I-refresh ang assessment o humiling ng bagong analysis kapag may compatible image evidence.",
    "ai.advisoryTitle":"AI ang sumusuporta. BFP ang nagdedesisyon.","ai.advisoryHelp":"Hindi vine-verify o nire-reject ng score ang report at hindi nito awtomatikong binabago ang official BFP priority o severity.",
    "ai.viewFull":"Tingnan ang Buong Assessment","ai.queuing":"Ikinu-queue…","ai.reanalyze":"I-re-analyze","ai.dateUnavailable":"Walang oras na available",
    "ai.status.queued":"Naka-queue","ai.status.processing":"Pinoproseso","ai.status.completed":"Tapos","ai.status.no_visual_evidence":"Walang image","ai.status.model_unavailable":"Hindi available ang model","ai.status.failed":"Nabigo","ai.status.unknown":"Hindi alam",
    "ai.state.queued":"Naka-queue ang assessment","ai.state.processing":"Sinusuri ang isinumiteng images","ai.state.no_visual_evidence":"Walang visual confidence score","ai.state.model_unavailable":"Hindi handa ang AI model","ai.state.failed":"Nabigo ang AI assessment","ai.state.unknown":"Hindi available ang assessment",
    "ai.message.no_visual_evidence":"Walang compatible JPEG, PNG, o WebP image na isinumite. N/A ito, hindi 0%, at maaaring magpatuloy ang normal na BFP verification.","ai.message.queued":"Naghihintay na tumakbo ang assessment. Hindi nito bina-block ang BFP verification.","ai.message.processing":"Sinusuri ng YOLO ang compatible image evidence. Maaaring magpatuloy ang BFP review habang tinatapos ito.","ai.message.failed":"Hindi natapos ng AI subsystem ang assessment. Available pa rin ang BFP verification.",
    "severity.low":"Mababa","severity.medium":"Katamtaman","severity.high":"Mataas","severity.critical":"Kritikal"
  }
};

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

const { compactLayout, reducedMotion } = useTheme();
const { t, locale } = useI18n(messages);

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
  const key = `severity.${value}`;
  const translated = t(key);
  return translated === key ? String(value || "") : translated;
}

function statusLabel(status) {
  const key = `ai.status.${status || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("ai.status.unknown") : translated;
}

function statusIcon(status) {
  if (status === "completed") return CheckCircle2;
  if (status === "queued" || status === "processing") return LoaderCircle;
  if (status === "no_visual_evidence") return Images;
  if (status === "model_unavailable") return Cpu;
  return CircleAlert;
}

function stateTitle(status) {
  const key = `ai.state.${status || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("ai.state.unknown") : translated;
}

function stateMessage(item) {
  if (item.status === "no_visual_evidence") return item.analysis_summary || t("ai.message.no_visual_evidence");
  if (item.status === "queued") return t("ai.message.queued");
  if (item.status === "processing") return t("ai.message.processing");
  return item.error?.message || t("ai.message.failed");
}

function formatUiDate(value) {
  if (!value) return t("ai.dateUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("ai.dateUnavailable");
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

</script>

<style scoped>
.ai-card {
  min-width: 0;
  padding: 0.78rem;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  box-shadow: var(--shadow-sm);
}

.card-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.58rem;
  padding-bottom: 0.54rem;
  border-bottom: 1px solid var(--border-light);
}

.heading-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.44rem;
}

.heading-icon {
  display: grid;
  width: 2.2rem;
  height: 2.2rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.64rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.heading-title > div {
  min-width: 0;
}

.eyebrow,
.metric-label {
  display: block;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 800;
  letter-spacing: 0.045em;
  text-transform: uppercase;
}

.eyebrow {
  color: #7c3aed;
}

.card-heading h3 {
  margin: 0.05rem 0 0;
  font-size: var(--bfp-font-section);
  line-height: 1.22;
}

.status-pill {
  display: inline-flex;
  min-height: 1.5rem;
  align-items: center;
  justify-content: center;
  gap: 0.22rem;
  flex-shrink: 0;
  padding: 0.18rem 0.34rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
  font-size: var(--bfp-font-small);
  font-weight: 780;
}

.status-pill.completed { color: #15803d; background: rgba(22,163,74,.08); }
.status-pill.queued,
.status-pill.processing { color: #2563eb; background: rgba(37,99,235,.08); }
.status-pill.failed,
.status-pill.model_unavailable { color: #dc2626; background: rgba(220,38,38,.08); }
.status-pill.no_visual_evidence { color: #64748b; background: rgba(100,116,139,.08); }

.score-area {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  padding: 0.58rem;
  border: 1px solid rgba(124, 58, 237, 0.14);
  border-radius: 0.64rem;
  background: rgba(124, 58, 237, 0.035);
}

.score-copy {
  min-width: 0;
}

.score-number {
  display: block;
  margin-top: 0.06rem;
  color: #7c3aed;
  font-size: 1.5rem;
  line-height: 1;
}

.score-copy p {
  display: -webkit-box;
  overflow: hidden;
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.38;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.score-ring {
  display: grid;
  width: 4.1rem;
  height: 4.1rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 999px;
  background:
    radial-gradient(circle at center, var(--bg-secondary) 59%, transparent 60%),
    conic-gradient(#7c3aed var(--score), rgba(124, 58, 237, 0.12) 0);
}

.score-ring span {
  color: #7c3aed;
  font-size: 0.66rem;
  font-weight: 850;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.36rem;
  margin-top: 0.42rem;
}

.metric-grid article {
  min-width: 0;
  padding: 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
}

.metric-grid article > span {
  display: flex;
  align-items: center;
  gap: 0.18rem;
  color: var(--text-tertiary);
  font-size: 0.6rem;
  line-height: 1.2;
}

.metric-grid article strong {
  display: block;
  margin-top: 0.1rem;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.priority.low { color: #2563eb; }
.priority.medium { color: #ca8a04; }
.priority.high { color: #ea580c; }
.priority.critical { color: #dc2626; }

.reason-block {
  margin-top: 0.42rem;
  padding: 0.48rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
}

.reason-block ul {
  display: grid;
  gap: 0.2rem;
  margin: 0.26rem 0 0;
  padding-left: 1rem;
}

.reason-block li {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.34;
}

.model-line {
  display: flex;
  gap: 0.28rem 0.45rem;
  flex-wrap: wrap;
  margin-top: 0.4rem;
  color: var(--text-tertiary);
  font-size: 0.6rem;
}

.model-line span {
  display: inline-flex;
  align-items: center;
  gap: 0.18rem;
}

.state-block {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.46rem;
  align-items: start;
  padding: 0.56rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
}

.state-block.queued,
.state-block.processing {
  border-color: rgba(37, 99, 235, 0.17);
  background: rgba(37, 99, 235, 0.035);
  color: #2563eb;
}

.state-block.failed,
.state-block.model_unavailable {
  border-color: rgba(220, 38, 38, 0.17);
  background: rgba(220, 38, 38, 0.035);
  color: #dc2626;
}

.state-block strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.state-block p {
  margin: 0.08rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.38;
}

.pending-metrics {
  display: grid;
  grid-template-columns: 1.3fr 1fr 1fr;
  gap: 0.34rem;
  margin-top: 0.4rem;
}

.pending-metrics > div {
  min-width: 0;
  padding: 0.4rem;
  border: 1px solid var(--border-light);
  border-radius: 0.5rem;
  background: var(--bg-primary);
}

.pending-metrics span {
  color: var(--text-tertiary);
  font-size: 0.59rem;
}

.advisory {
  display: flex;
  align-items: flex-start;
  gap: 0.38rem;
  margin-top: 0.45rem;
  padding: 0.46rem 0.5rem;
  border: 1px solid rgba(22, 163, 74, 0.16);
  border-radius: 0.55rem;
  background: rgba(22, 163, 74, 0.035);
  color: #16a34a;
}

.advisory svg {
  flex-shrink: 0;
}

.advisory p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.62rem;
  line-height: 1.38;
}

.advisory strong {
  color: var(--text-primary);
}

.actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.36rem;
  margin-top: 0.45rem;
}

.actions button {
  display: inline-flex;
  min-height: 2.1rem;
  align-items: center;
  justify-content: center;
  gap: 0.23rem;
  padding: 0.38rem 0.46rem;
  border-radius: 0.5rem;
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 780;
  cursor: pointer;
}

.actions .secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.actions .reanalyze {
  border: 1px solid rgba(124, 58, 237, 0.2);
  background: rgba(124, 58, 237, 0.05);
  color: #7c3aed;
}

.actions button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.4rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(90deg, transparent, rgba(148,163,184,.16), transparent);
  animation: ai-shimmer 1.2s infinite;
}

.score-value { width: 3.8rem; height: 1.25rem; margin-top: .15rem; }
.ring-placeholder { width: 4.1rem; height: 4.1rem; border-radius: 999px; }
.metric-value { width: 2.7rem; height: .68rem; margin-top: .18rem; }
.metric-value.wide { width: 3.8rem; }

.spinning {
  animation: ai-spin .8s linear infinite;
}

@keyframes ai-spin {
  to { transform: rotate(360deg); }
}

@keyframes ai-shimmer {
  to { transform: translateX(100%); }
}

@media (max-width: 430px) {
  .ai-card {
    padding: 0.64rem;
  }

  .card-heading {
    align-items: flex-start;
  }

  .score-area {
    grid-template-columns: 1fr;
  }

  .score-ring,
  .ring-placeholder {
    width: 3.7rem;
    height: 3.7rem;
  }

  .metric-grid,
  .pending-metrics,
  .actions {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ai-card *,
  .ai-card *::before,
  .ai-card *::after {
    animation-duration: .001ms !important;
    transition-duration: .001ms !important;
  }
}

.compact-ui { padding: 0.64rem; }
.compact-ui .score-area, .compact-ui .state-block, .compact-ui .reason-block { padding: 0.42rem; }
.compact-ui .metric-grid, .compact-ui .pending-metrics, .compact-ui .actions { gap: 0.28rem; }
.reduce-motion-ui *, .reduce-motion-ui *::before, .reduce-motion-ui *::after { animation-duration:0.001ms !important; animation-iteration-count:1 !important; transition-duration:0.001ms !important; }

</style>
