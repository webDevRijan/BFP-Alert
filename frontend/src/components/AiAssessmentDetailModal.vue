<template>
  <Teleport to="body">
    <Transition name="assessment-modal">
      <div
        v-if="open"
        class="modal-backdrop"
        @mousedown.self="requestClose"
      >
        <section
          ref="dialogRef"
          class="assessment-modal"
          :class="{
            'compact-ui': compactLayout,
            'reduce-motion-ui': reducedMotion,
          }"
          role="dialog"
          aria-modal="true"
          :aria-label="t('modal.aria')"
          tabindex="-1"
          @keydown.esc="requestClose"
        >
          <header class="modal-header">
            <div class="header-title">
              <span class="header-icon">
                <BrainCircuit :size="21" />
              </span>
              <div>
                <span class="eyebrow">{{ t("modal.eyebrow") }}</span>
                <h2>{{ t("modal.title") }}</h2>
                <p>{{ t("modal.subtitle") }}</p>
              </div>
            </div>

            <button
              type="button"
              class="close-button"
              :aria-label="t('modal.closeAria')"
              :title="t('modal.close')"
              @click="requestClose"
            >
              <X :size="19" />
            </button>
          </header>

          <div class="modal-scroll">
            <template v-if="loading">
              <section class="report-strip">
                <div>
                  <span class="label">{{ t("modal.sourceReport") }}</span>
                  <span class="skeleton line medium"></span>
                  <span class="skeleton line short"></span>
                </div>
                <span class="skeleton badge"></span>
              </section>

              <section class="score-card">
                <div>
                  <span class="label">{{ t("modal.visualConfidence") }}</span>
                  <span class="skeleton score-value"></span>
                  <span class="skeleton line long"></span>
                  <span class="skeleton line medium"></span>
                </div>
                <span class="skeleton score-ring"></span>
              </section>

              <section class="metrics-grid">
                <article v-for="label in loadingMetricLabels" :key="label">
                  <span>{{ label }}</span>
                  <span class="skeleton metric-value"></span>
                </article>
              </section>

              <section class="section-card">
                <div class="section-heading">
                  <div>
                    <span class="label">{{ t("modal.modelEvidence") }}</span>
                    <h3>{{ t("modal.analyzedEvidence") }}</h3>
                  </div>
                </div>
                <div class="evidence-grid">
                  <div v-for="n in 2" :key="n" class="evidence-placeholder">
                    <span class="skeleton image"></span>
                    <span class="skeleton line medium"></span>
                  </div>
                </div>
              </section>
            </template>

            <template v-else-if="assessment">
              <section class="report-strip">
                <div class="report-copy">
                  <span class="label">{{ t("modal.sourceReport") }}</span>
                  <strong>{{ assessment.report?.reference_number || t("common.report") }}</strong>
                  <p>
                    {{ assessment.report?.title || t("modal.defaultReportTitle") }}
                    <span v-if="assessment.report?.location?.barangay">
                      · {{ assessment.report.location.barangay }}
                    </span>
                  </p>
                </div>

                <span class="status-pill" :class="assessment.status">
                  <component
                    :is="stateIcon(assessment.status)"
                    :size="13"
                    :class="{ spinning: isPending }"
                  />
                  {{ statusLabel(assessment.status) }}
                </span>
              </section>

              <section v-if="assessment.status === 'completed'" class="score-card">
                <div class="score-copy">
                  <span class="label">{{ t("modal.visualConfidence") }}</span>
                  <strong class="score-number">{{ percent(assessment.overall_confidence) }}</strong>
                  <p>{{ assessment.analysis_summary || t("modal.completedFallback") }}</p>
                  <small>{{ t("modal.scoreDefinition") }}</small>
                </div>
                <div
                  class="score-ring"
                  :style="{ '--score': scoreDegrees(assessment.overall_confidence) }"
                >
                  <span>{{ percent(assessment.overall_confidence) }}</span>
                </div>
              </section>

              <section v-else class="state-card" :class="assessment.status">
                <span class="state-icon-wrap">
                  <component
                    :is="stateIcon(assessment.status)"
                    :size="23"
                    :class="{ spinning: isPending }"
                  />
                </span>
                <div>
                  <strong>{{ stateTitle(assessment.status) }}</strong>
                  <p>{{ stateMessage(assessment) }}</p>
                </div>
              </section>

              <section class="metrics-grid">
                <article>
                  <span><Flame :size="14" /> {{ t("modal.fireConfidence") }}</span>
                  <strong>{{ assessment.status === "completed" ? percent(assessment.fire_confidence) : "—" }}</strong>
                </article>
                <article>
                  <span><Cloud :size="14" /> {{ t("modal.smokeConfidence") }}</span>
                  <strong>{{ assessment.status === "completed" ? percent(assessment.smoke_confidence) : "—" }}</strong>
                </article>
                <article>
                  <span><Siren :size="14" /> {{ t("modal.suggestedPriority") }}</span>
                  <strong class="priority" :class="assessment.suggested_priority">
                    {{ assessment.suggested_priority ? priorityLabel(assessment.suggested_priority) : t("modal.notGenerated") }}
                  </strong>
                </article>
                <article>
                  <span><Images :size="14" /> {{ t("modal.evidenceAnalyzed") }}</span>
                  <strong>{{ assessment.evidence_count ?? 0 }}</strong>
                </article>
              </section>

              <section v-if="assessment.status === 'completed' && assessment.reasons?.length" class="section-card">
                <div class="section-heading">
                  <div>
                    <span class="label">{{ t("modal.reasonsEyebrow") }}</span>
                    <h3>{{ t("modal.reasonsTitle") }}</h3>
                  </div>
                  <ShieldCheck :size="19" />
                </div>
                <ul class="reasons">
                  <li v-for="reason in assessment.reasons" :key="reason">{{ reason }}</li>
                </ul>
              </section>

              <section v-if="assessment.evidence?.length" class="section-card">
                <div class="section-heading">
                  <div>
                    <span class="label">{{ t("modal.modelEvidence") }}</span>
                    <h3>{{ t("modal.detectedAreas") }}</h3>
                  </div>
                  <span class="section-note">{{ t("modal.boundingBoxNote") }}</span>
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
                <article>
                  <span class="model-icon"><Cpu :size="17" /></span>
                  <div>
                    <span class="label">{{ t("modal.model") }}</span>
                    <strong>{{ assessment.model?.name || t("modal.notReported") }}</strong>
                    <p>
                      {{ assessment.model?.version || t("modal.versionUnavailable") }}
                      <span v-if="assessment.model?.license"> · {{ assessment.model.license }}</span>
                    </p>
                  </div>
                </article>
                <article>
                  <span class="model-icon"><Clock3 :size="17" /></span>
                  <div>
                    <span class="label">{{ t("modal.processing") }}</span>
                    <strong>{{ assessment.processing_time_ms != null ? `${assessment.processing_time_ms} ms` : "—" }}</strong>
                    <p>{{ assessment.completed_at ? formatUiDate(assessment.completed_at) : t("modal.notCompleted") }}</p>
                  </div>
                </article>
              </section>

              <section class="advisory">
                <TriangleAlert :size="18" />
                <div>
                  <strong>{{ t("modal.advisoryTitle") }}</strong>
                  <p>{{ t("modal.advisoryHelp") }}</p>
                </div>
              </section>
            </template>

            <div v-else class="load-error">
              <CircleAlert :size="29" />
              <strong>{{ t("modal.unavailable") }}</strong>
              <p>{{ errorMessage }}</p>
              <button type="button" class="retry" @click="load">
                <RefreshCw :size="15" />
                {{ t("common.retry") }}
              </button>
            </div>
          </div>

          <footer class="modal-footer">
            <button type="button" class="secondary" @click="requestClose">
              {{ t("modal.close") }}
            </button>
            <button v-if="assessment?.report_id" type="button" class="primary" @click="openReport">
              <ExternalLink :size="16" />
              {{ t("modal.openReport") }}
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from "vue";
import { useRouter } from "vue-router";
import {
  BrainCircuit,
  CircleAlert,
  Cloud,
  Clock3,
  Cpu,
  ExternalLink,
  Flame,
  Images,
  LoaderCircle,
  RefreshCw,
  ShieldCheck,
  Siren,
  TriangleAlert,
  X,
} from "lucide-vue-next";
import AiEvidencePreview from "./AiEvidencePreview.vue";
import { fetchAiAssessment } from "../services/aiAssessments";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import "../styles/bfpTypography.css";

const props = defineProps({
  open: { type: Boolean, default: false },
  assessmentId: { type: [Number, String], default: null },
  initialAssessment: { type: Object, default: null },
});

const emit = defineEmits(["update:open"]);

const messages = {
  en: {
    "modal.aria": "AI incident assessment details", "modal.eyebrow": "Operational decision support",
    "modal.title": "AI Incident Assessment", "modal.subtitle": "Visual evidence analysis for BFP verification",
    "modal.closeAria": "Close AI assessment", "modal.close": "Close", "modal.sourceReport": "Source report",
    "modal.visualConfidence": "AI visual confidence", "modal.fireConfidence": "Fire confidence",
    "modal.smokeConfidence": "Smoke confidence", "modal.suggestedPriority": "Suggested priority",
    "modal.evidenceAnalyzed": "Evidence analyzed", "modal.analyzedEvidence": "Analyzed evidence",
    "modal.defaultReportTitle": "Fire incident report", "modal.completedFallback": "Compatible submitted images were analyzed for visible fire and smoke indicators.",
    "modal.scoreDefinition": "This is the strongest relevant fire/smoke model detection confidence across compatible images. It is not a calibrated probability that an incident exists.",
    "modal.notGenerated": "Not generated", "modal.reasonsEyebrow": "Why this recommendation",
    "modal.reasonsTitle": "Assessment reasons", "modal.modelEvidence": "Model evidence", "modal.detectedAreas": "Detected areas",
    "modal.boundingBoxNote": "Bounding boxes are AI detections, not BFP verification.", "modal.model": "Model",
    "modal.processing": "Processing", "modal.notReported": "Not reported", "modal.versionUnavailable": "Version unavailable",
    "modal.notCompleted": "Not completed", "modal.advisoryTitle": "AI supports. BFP decides.",
    "modal.advisoryHelp": "This assessment is decision support only. It cannot verify or reject a report, create an official incident, dispatch personnel, or override BFP priority and severity decisions.",
    "modal.unavailable": "Assessment unavailable", "modal.openReport": "Open Source Report", "modal.noSelection": "No assessment was selected.",
    "modal.loadError": "The AI assessment could not be loaded.", "modal.dateUnavailable": "Time unavailable",
    "modal.status.queued":"Queued","modal.status.processing":"Analyzing","modal.status.completed":"Completed","modal.status.failed":"Failed","modal.status.no_visual_evidence":"No image","modal.status.model_unavailable":"Model unavailable","modal.status.unknown":"Unknown",
    "modal.state.queued":"Assessment queued","modal.state.processing":"Analyzing submitted evidence","modal.state.failed":"AI assessment failed","modal.state.no_visual_evidence":"AI visual assessment unavailable","modal.state.model_unavailable":"AI model unavailable","modal.state.unknown":"Assessment unavailable",
    "modal.message.no_visual_evidence":"No compatible JPEG, PNG, or WebP image was submitted. The report remains fully reviewable by BFP.","modal.message.queued":"The report is waiting for the local AI service.","modal.message.processing":"YOLO is examining compatible submitted images. BFP review can continue while this runs.","modal.message.failed":"The AI subsystem could not complete this assessment. BFP verification remains available.",
    "severity.low":"Low","severity.medium":"Medium","severity.high":"High","severity.critical":"Critical"
  },
  fil: {
    "modal.aria": "Detalye ng AI incident assessment", "modal.eyebrow": "Operational decision support",
    "modal.title": "AI Incident Assessment", "modal.subtitle": "Visual evidence analysis para sa BFP verification",
    "modal.closeAria": "Isara ang AI assessment", "modal.close": "Isara", "modal.sourceReport": "Source report",
    "modal.visualConfidence": "AI visual confidence", "modal.fireConfidence": "Fire confidence",
    "modal.smokeConfidence": "Smoke confidence", "modal.suggestedPriority": "Iminungkahing priority",
    "modal.evidenceAnalyzed": "Sinuring ebidensya", "modal.analyzedEvidence": "Sinuring ebidensya",
    "modal.defaultReportTitle": "Fire incident report", "modal.completedFallback": "Sinuri ang compatible submitted images para sa nakikitang fire at smoke indicators.",
    "modal.scoreDefinition": "Ito ang pinakamalakas na relevant fire/smoke model detection confidence sa compatible images. Hindi ito calibrated probability na may incident.",
    "modal.notGenerated": "Hindi nagawa", "modal.reasonsEyebrow": "Bakit ito ang recommendation",
    "modal.reasonsTitle": "Mga dahilan ng assessment", "modal.modelEvidence": "Ebidensya ng model", "modal.detectedAreas": "Mga natukoy na area",
    "modal.boundingBoxNote": "AI detections lamang ang bounding boxes, hindi BFP verification.", "modal.model": "Model",
    "modal.processing": "Processing", "modal.notReported": "Hindi iniulat", "modal.versionUnavailable": "Walang version",
    "modal.notCompleted": "Hindi pa tapos", "modal.advisoryTitle": "AI ang sumusuporta. BFP ang nagdedesisyon.",
    "modal.advisoryHelp": "Decision support lamang ang assessment na ito. Hindi ito maaaring mag-verify o mag-reject ng report, gumawa ng official incident, mag-dispatch ng personnel, o mag-override ng BFP priority at severity.",
    "modal.unavailable": "Hindi available ang assessment", "modal.openReport": "Buksan ang Source Report", "modal.noSelection": "Walang assessment na napili.",
    "modal.loadError": "Hindi ma-load ang AI assessment.", "modal.dateUnavailable": "Walang oras na available",
    "modal.status.queued":"Naka-queue","modal.status.processing":"Sinusuri","modal.status.completed":"Tapos","modal.status.failed":"Nabigo","modal.status.no_visual_evidence":"Walang image","modal.status.model_unavailable":"Hindi available ang model","modal.status.unknown":"Hindi alam",
    "modal.state.queued":"Naka-queue ang assessment","modal.state.processing":"Sinusuri ang isinumiteng ebidensya","modal.state.failed":"Nabigo ang AI assessment","modal.state.no_visual_evidence":"Hindi available ang AI visual assessment","modal.state.model_unavailable":"Hindi available ang AI model","modal.state.unknown":"Hindi available ang assessment",
    "modal.message.no_visual_evidence":"Walang compatible JPEG, PNG, o WebP image na isinumite. Available pa rin ang normal na BFP review.","modal.message.queued":"Naghihintay ang report sa local AI service.","modal.message.processing":"Sinusuri ng YOLO ang compatible submitted images. Maaaring magpatuloy ang BFP review habang tumatakbo ito.","modal.message.failed":"Hindi nakumpleto ng AI subsystem ang assessment. Available pa rin ang BFP verification.",
    "severity.low":"Mababa","severity.medium":"Katamtaman","severity.high":"Mataas","severity.critical":"Kritikal"
  },
};

const router = useRouter();
const { compactLayout, reducedMotion } = useTheme();
const { t, locale } = useI18n(messages);
const dialogRef = ref(null);
const assessment = ref(null);
const loading = ref(false);
const errorMessage = ref("");
let previousBodyOverflow = "";

const isPending = computed(() => ["queued", "processing"].includes(assessment.value?.status));
const loadingMetricLabels = computed(() => [t("modal.fireConfidence"), t("modal.smokeConfidence"), t("modal.suggestedPriority")]);

async function load() {
  const fallback = props.initialAssessment
    ? { ...props.initialAssessment }
    : null;

  // Render the assessment already available to the parent immediately. The
  // detail endpoint is still used to enrich it with full evidence/model data,
  // but a transient or route-level failure must not erase valid assessment
  // data that is already on screen.
  assessment.value = fallback;
  errorMessage.value = "";

  if (!props.assessmentId) {
    if (!assessment.value) {
      errorMessage.value = t("modal.noSelection");
    }
    return;
  }

  loading.value = !assessment.value;

  try {
    const payload = await fetchAiAssessment(props.assessmentId);
    const detailed = payload.assessment || null;

    if (detailed) {
      assessment.value = {
        ...(assessment.value || {}),
        ...detailed,
      };
    } else if (!assessment.value) {
      errorMessage.value = t("modal.loadError");
    }
  } catch (error) {
    if (!assessment.value) {
      errorMessage.value =
        error?.response?.data?.message ||
        error?.message ||
        t("modal.loadError");
    }
  } finally {
    loading.value = false;
  }
}

function requestClose() { emit("update:open", false); }
function openReport() {
  const id = assessment.value?.report_id;
  if (!id) return;
  requestClose();
  router.push(`/admin/reports/${id}`);
}
function percent(value) { return value == null ? "—" : `${Math.round(Number(value) * 100)}%`; }
function scoreDegrees(value) { return `${Math.round(Math.max(0, Math.min(1, Number(value || 0))) * 360)}deg`; }
function priorityLabel(value) {
  const key = `severity.${value}`;
  const translated = t(key);
  return translated === key ? String(value || "") : translated;
}
function statusLabel(status) {
  const key = `modal.status.${status || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("modal.status.unknown") : translated;
}
function stateIcon(status) {
  if (status === "queued" || status === "processing") return LoaderCircle;
  if (status === "no_visual_evidence") return Images;
  return CircleAlert;
}
function stateTitle(status) {
  const key = `modal.state.${status || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("modal.state.unknown") : translated;
}
function stateMessage(item) {
  if (item.status === "no_visual_evidence") return item.analysis_summary || t("modal.message.no_visual_evidence");
  if (item.status === "queued") return t("modal.message.queued");
  if (item.status === "processing") return t("modal.message.processing");
  return item.error?.message || t("modal.message.failed");
}
function formatUiDate(value) {
  if (!value) return t("modal.dateUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("modal.dateUnavailable");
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

watch(
  () => props.initialAssessment,
  (value) => {
    if (!props.open || !value) return;

    assessment.value = {
      ...(assessment.value || {}),
      ...value,
    };
  },
);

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
  if (typeof document !== "undefined") document.body.style.overflow = previousBodyOverflow;
});
</script>

<style scoped>
.modal-backdrop { position:fixed; inset:0; z-index:1200; display:grid; place-items:center; padding:1rem; background:rgba(2,6,23,.62); backdrop-filter:blur(5px); }
.assessment-modal { display:flex; width:min(960px,100%); max-height:min(90vh,860px); flex-direction:column; overflow:hidden; border:1px solid var(--border-light); border-radius:.9rem; background:var(--bg-secondary); color:var(--text-primary); box-shadow:0 24px 70px rgba(2,6,23,.32); outline:none; }
.modal-header,.modal-footer { display:flex; flex-shrink:0; align-items:center; justify-content:space-between; gap:.7rem; padding:.72rem .82rem; background:var(--bg-secondary); }
.modal-header { border-bottom:1px solid var(--border-light); } .modal-footer { border-top:1px solid var(--border-light); }
.header-title { display:flex; min-width:0; align-items:center; gap:.5rem; } .header-icon { display:grid; width:2.35rem; height:2.35rem; place-items:center; flex-shrink:0; border-radius:.68rem; background:rgba(124,58,237,.08); color:#7c3aed; }
.eyebrow,.label { display:block; color:var(--text-tertiary); font-size:var(--bfp-font-small); font-weight:800; letter-spacing:.045em; text-transform:uppercase; } .eyebrow { color:#7c3aed; }
.modal-header h2 { margin:.05rem 0 0; font-size:var(--bfp-font-section); } .modal-header p { margin:.05rem 0 0; color:var(--text-secondary); font-size:var(--bfp-font-small); }
.close-button { display:grid; width:2.15rem; height:2.15rem; place-items:center; flex:0 0 2.15rem; padding:0; border:1px solid var(--border-light); border-radius:.58rem; background:var(--bg-primary); color:var(--text-secondary); cursor:pointer; }
.modal-scroll { min-height:0; overflow-y:auto; padding:.78rem; }
.report-strip { display:flex; align-items:center; justify-content:space-between; gap:.7rem; min-width:0; padding:.58rem .64rem; border:1px solid var(--border-light); border-radius:.64rem; background:var(--bg-primary); }
.report-copy { min-width:0; } .report-strip strong { display:block; margin-top:.06rem; font-size:var(--bfp-font-label); } .report-strip p { overflow:hidden; margin:.08rem 0 0; color:var(--text-secondary); font-size:var(--bfp-font-small); text-overflow:ellipsis; white-space:nowrap; }
.status-pill { display:inline-flex; min-height:1.55rem; align-items:center; gap:.22rem; flex-shrink:0; padding:.18rem .36rem; border-radius:999px; background:rgba(100,116,139,.08); color:#64748b; font-size:var(--bfp-font-small); font-weight:780; }
.status-pill.completed { color:#15803d; background:rgba(22,163,74,.08); } .status-pill.queued,.status-pill.processing { color:#2563eb; background:rgba(37,99,235,.08); } .status-pill.failed,.status-pill.model_unavailable { color:#dc2626; background:rgba(220,38,38,.08); }
.score-card { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:.8rem; align-items:center; margin-top:.65rem; padding:.72rem; border:1px solid rgba(124,58,237,.16); border-radius:.7rem; background:rgba(124,58,237,.035); }
.score-number { display:block; margin-top:.08rem; color:#7c3aed; font-size:1.75rem; line-height:1; } .score-copy p { margin:.22rem 0 0; font-size:var(--bfp-font-meta); line-height:1.42; } .score-copy small { display:block; max-width:650px; margin-top:.18rem; color:var(--text-tertiary); font-size:var(--bfp-font-small); line-height:1.38; }
.score-ring { display:grid; width:5rem; height:5rem; place-items:center; border-radius:999px; background:radial-gradient(circle at center,var(--bg-secondary) 59%,transparent 60%),conic-gradient(#7c3aed var(--score),rgba(124,58,237,.12) 0); } .score-ring span { color:#7c3aed; font-size:.72rem; font-weight:850; }
.state-card { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.55rem; align-items:center; margin-top:.65rem; padding:.65rem; border:1px solid var(--border-light); border-radius:.66rem; background:var(--bg-primary); } .state-icon-wrap { display:grid; width:2.4rem; height:2.4rem; place-items:center; border-radius:.65rem; background:rgba(100,116,139,.08); color:#64748b; }
.state-card.queued,.state-card.processing { border-color:rgba(37,99,235,.17); background:rgba(37,99,235,.035); } .state-card.queued .state-icon-wrap,.state-card.processing .state-icon-wrap { color:#2563eb; }
.state-card strong { font-size:var(--bfp-font-label); } .state-card p { margin:.1rem 0 0; color:var(--text-secondary); font-size:var(--bfp-font-meta); line-height:1.4; }
.metrics-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.42rem; margin-top:.55rem; } .metrics-grid article { min-width:0; padding:.5rem; border:1px solid var(--border-light); border-radius:.58rem; background:var(--bg-primary); } .metrics-grid article>span { display:flex; align-items:center; gap:.2rem; color:var(--text-tertiary); font-size:var(--bfp-font-small); } .metrics-grid strong { display:block; margin-top:.12rem; font-size:var(--bfp-font-label); overflow-wrap:anywhere; }
.priority.low{color:#2563eb}.priority.medium{color:#ca8a04}.priority.high{color:#ea580c}.priority.critical{color:#dc2626}
.section-card { margin-top:.6rem; padding:.65rem; border:1px solid var(--border-light); border-radius:.68rem; background:var(--bg-primary); } .section-heading { display:flex; align-items:center; justify-content:space-between; gap:.6rem; margin-bottom:.5rem; } .section-heading h3 { margin:.05rem 0 0; font-size:var(--bfp-font-label); } .section-note { max-width:320px; color:var(--text-tertiary); font-size:var(--bfp-font-small); text-align:right; line-height:1.35; }
.reasons { display:grid; gap:.3rem; margin:0; padding-left:1rem; } .reasons li { color:var(--text-secondary); font-size:var(--bfp-font-meta); line-height:1.4; }
.evidence-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; } .evidence-placeholder { padding:.5rem; border:1px solid var(--border-light); border-radius:.62rem; background:var(--bg-secondary); } .evidence-placeholder .image { height:200px; }
.model-card { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; } .model-card article { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.42rem; align-items:center; padding:.5rem; border:1px solid var(--border-light); border-radius:.56rem; background:var(--bg-secondary); } .model-icon { display:grid; width:2rem; height:2rem; place-items:center; border-radius:.55rem; background:rgba(124,58,237,.08); color:#7c3aed; } .model-card strong { display:block; margin-top:.06rem; font-size:var(--bfp-font-label); } .model-card p { margin:.05rem 0 0; color:var(--text-tertiary); font-size:var(--bfp-font-small); }
.advisory { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.48rem; margin-top:.6rem; padding:.58rem; border:1px solid rgba(22,163,74,.18); border-radius:.62rem; background:rgba(22,163,74,.04); color:#16a34a; } .advisory strong { display:block; color:var(--text-primary); font-size:var(--bfp-font-label); } .advisory p { margin:.08rem 0 0; color:var(--text-secondary); font-size:var(--bfp-font-small); line-height:1.4; }
.load-error { display:flex; min-height:15rem; flex-direction:column; align-items:center; justify-content:center; padding:1rem; color:var(--text-tertiary); text-align:center; } .load-error strong { margin-top:.35rem; color:var(--text-primary); font-size:var(--bfp-font-section); } .load-error p { max-width:480px; margin:.12rem 0 0; color:var(--text-secondary); font-size:var(--bfp-font-meta); }
.retry,.modal-footer button { display:inline-flex; min-height:2.2rem; align-items:center; justify-content:center; gap:.28rem; padding:.42rem .58rem; border-radius:.54rem; font:inherit; font-size:var(--bfp-font-meta); font-weight:780; cursor:pointer; } .retry,.modal-footer .secondary { border:1px solid var(--border-light); background:var(--bg-primary); color:var(--text-primary); } .modal-footer .primary { border:1px solid #ff4444; background:#ff4444; color:#fff; }
.skeleton { position:relative; display:block; overflow:hidden; border-radius:.4rem; background:var(--bg-tertiary); } .skeleton::after { content:""; position:absolute; inset:0; transform:translateX(-100%); background:linear-gradient(90deg,transparent,rgba(148,163,184,.16),transparent); animation:modal-shimmer 1.2s infinite; } .line{height:.55rem;margin-top:.28rem}.line.medium{width:55%}.line.short{width:35%}.line.long{width:88%}.badge{width:4.5rem;height:1.5rem;border-radius:999px}.score-value{width:4rem;height:1.4rem;margin-top:.25rem}.score-ring.skeleton{width:5rem;height:5rem;border-radius:999px}.metric-value{width:3rem;height:.7rem;margin-top:.2rem}
.spinning { animation:modal-spin .8s linear infinite; } @keyframes modal-spin{to{transform:rotate(360deg)}} @keyframes modal-shimmer{to{transform:translateX(100%)}}
.compact-ui .modal-header,.compact-ui .modal-footer,.compact-ui .modal-scroll{padding:.58rem .64rem}.compact-ui .score-card,.compact-ui .section-card,.compact-ui .report-strip,.compact-ui .state-card{padding:.48rem}.compact-ui .metrics-grid,.compact-ui .evidence-grid,.compact-ui .model-card{gap:.32rem}
.reduce-motion-ui *,.reduce-motion-ui *::before,.reduce-motion-ui *::after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important}
.assessment-modal-enter-active,.assessment-modal-leave-active{transition:opacity .16s ease}.assessment-modal-enter-active .assessment-modal,.assessment-modal-leave-active .assessment-modal{transition:transform .16s ease}.assessment-modal-enter-from,.assessment-modal-leave-to{opacity:0}.assessment-modal-enter-from .assessment-modal,.assessment-modal-leave-to .assessment-modal{transform:translateY(8px) scale(.985)}
@media(max-width:760px){.modal-backdrop{padding:0;align-items:end}.assessment-modal{width:100%;max-height:94vh;border-right:0;border-bottom:0;border-left:0;border-radius:.9rem .9rem 0 0}.metrics-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.evidence-grid,.model-card{grid-template-columns:1fr}}
@media(max-width:480px){.modal-header,.modal-footer,.modal-scroll{padding-inline:.65rem}.modal-header p{display:none}.score-card{grid-template-columns:1fr}.score-ring,.score-ring.skeleton{width:4.3rem;height:4.3rem}.section-heading{align-items:flex-start;flex-direction:column}.section-note{max-width:none;text-align:left}.modal-footer{align-items:stretch}.modal-footer button{flex:1}}
@media(prefers-reduced-motion:reduce){.modal-backdrop *,.modal-backdrop *::before,.modal-backdrop *::after{animation-duration:.001ms!important;transition-duration:.001ms!important}}
</style>
