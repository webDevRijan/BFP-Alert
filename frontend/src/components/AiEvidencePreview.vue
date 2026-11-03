<template>
  <article
    class="evidence-card"
    :class="{
      'compact-ui': compactLayout,
      'reduce-motion-ui': reducedMotion,
    }"
  >
    <header class="evidence-head">
      <div class="evidence-title">
        <span class="evidence-icon"><ImageIcon :size="16" /></span>
        <div>
          <span class="eyebrow">{{ t("evidence.number", { number: index + 1 }) }}</span>
          <strong :title="fileName">{{ fileName }}</strong>
        </div>
      </div>

      <span class="detection-count" :class="{ empty: detectionCount === 0 }">
        <ScanSearch :size="12" />
        {{ t(detectionCount === 1 ? "evidence.detection" : "evidence.detections", { count: detectionCount }) }}
      </span>
    </header>

    <div class="image-wrap">
      <div v-if="loading" class="image-skeleton skeleton">
        <LoaderCircle :size="22" class="spinning" />
      </div>

      <div v-else-if="imageUrl" class="image-stage">
        <img :src="imageUrl" :alt="t('evidence.alt', { number: index + 1 })" />

        <div
          v-for="(detection, detectionIndex) in evidence.detections || []"
          :key="`${detection.label}-${detectionIndex}`"
          class="detection-box"
          :class="detection.label"
          :style="boxStyle(detection)"
        >
          <span>{{ detectionLabel(detection.label) }} {{ percent(detection.confidence) }}</span>
        </div>

        <span class="ai-overlay-label">
          <BrainCircuit :size="12" />
          {{ t("evidence.aiOverlay") }}
        </span>
      </div>

      <div v-else class="image-error">
        <ImageOff :size="25" />
        <div>
          <strong>{{ t("evidence.unavailable") }}</strong>
          <p>{{ errorMessage }}</p>
        </div>
      </div>
    </div>

    <div class="metrics">
      <article>
        <span><Flame :size="13" /> {{ t("evidence.fire") }}</span>
        <strong>{{ percent(evidence.fire_confidence) }}</strong>
      </article>
      <article>
        <span><Cloud :size="13" /> {{ t("evidence.smoke") }}</span>
        <strong>{{ percent(evidence.smoke_confidence) }}</strong>
      </article>
      <article>
        <span><Gauge :size="13" /> {{ t("evidence.inference") }}</span>
        <strong>{{ evidence.inference_time_ms != null ? `${Math.round(evidence.inference_time_ms)} ms` : "—" }}</strong>
      </article>
    </div>

    <footer class="evidence-note">
      <Info :size="13" />
      <span>{{ t("evidence.note") }}</span>
    </footer>
  </article>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import {
  BrainCircuit,
  Cloud,
  Flame,
  Gauge,
  Image as ImageIcon,
  ImageOff,
  Info,
  LoaderCircle,
  ScanSearch,
} from "lucide-vue-next";
import api from "../services/api";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import "../styles/bfpTypography.css";

const props = defineProps({
  evidence: { type: Object, required: true },
  index: { type: Number, default: 0 },
});

const messages = {
  en: {
    "evidence.number":"Evidence {number}","evidence.detection":"{count} detection","evidence.detections":"{count} detections",
    "evidence.alt":"Submitted evidence {number} with AI detection overlay","evidence.aiOverlay":"AI detection overlay",
    "evidence.unavailable":"Evidence preview unavailable","evidence.loadError":"The protected evidence image could not be loaded.",
    "evidence.noEndpoint":"No secure media endpoint was returned.","evidence.fire":"Fire","evidence.smoke":"Smoke","evidence.inference":"Inference",
    "evidence.note":"Bounding boxes are model detections only; they are not BFP verification.","evidence.fireLabel":"Fire","evidence.smokeLabel":"Smoke"
  },
  fil: {
    "evidence.number":"Ebidensya {number}","evidence.detection":"{count} detection","evidence.detections":"{count} detections",
    "evidence.alt":"Isinumiteng ebidensya {number} na may AI detection overlay","evidence.aiOverlay":"AI detection overlay",
    "evidence.unavailable":"Hindi available ang preview ng ebidensya","evidence.loadError":"Hindi ma-load ang protektadong evidence image.",
    "evidence.noEndpoint":"Walang secure media endpoint na ibinalik.","evidence.fire":"Sunog","evidence.smoke":"Usok","evidence.inference":"Inference",
    "evidence.note":"Model detections lamang ang bounding boxes; hindi ito BFP verification.","evidence.fireLabel":"Sunog","evidence.smokeLabel":"Usok"
  },
};

const { compactLayout, reducedMotion } = useTheme();
const { t } = useI18n(messages);
const loading = ref(false);
const imageUrl = ref("");
const errorMessage = ref(t("evidence.loadError"));
let objectUrl = null;

const fileName = computed(() => props.evidence?.media?.original_name || `Image #${props.evidence?.report_media_id || props.index + 1}`);
const detectionCount = computed(() => Number(props.evidence?.detection_count ?? props.evidence?.detections?.length ?? 0) || 0);

function revoke() {
  if (objectUrl) URL.revokeObjectURL(objectUrl);
  objectUrl = null;
  imageUrl.value = "";
}

async function loadImage() {
  revoke();
  const endpoint = props.evidence?.media?.endpoint;
  if (!endpoint) {
    errorMessage.value = t("evidence.noEndpoint");
    return;
  }
  loading.value = true;
  errorMessage.value = t("evidence.loadError");
  try {
    const response = await api.get(endpoint, { responseType: "blob" });
    objectUrl = URL.createObjectURL(response.data);
    imageUrl.value = objectUrl;
  } catch (error) {
    errorMessage.value = error?.response?.data?.message || t("evidence.loadError");
  } finally {
    loading.value = false;
  }
}

function clamp(value) { return Math.max(0, Math.min(1, Number(value || 0))); }
function boxStyle(detection) {
  const box = detection?.bbox || {};
  const x1 = clamp(box.x1), y1 = clamp(box.y1), x2 = clamp(box.x2), y2 = clamp(box.y2);
  return { left:`${x1*100}%`, top:`${y1*100}%`, width:`${Math.max(0,x2-x1)*100}%`, height:`${Math.max(0,y2-y1)*100}%` };
}
function percent(value) { return value == null ? "—" : `${Math.round(Number(value) * 100)}%`; }
function detectionLabel(value) { return value === "fire" ? t("evidence.fireLabel") : t("evidence.smokeLabel"); }

watch(() => props.evidence?.media?.endpoint, loadImage, { immediate: true });
onBeforeUnmount(revoke);
</script>

<style scoped>
.evidence-card{min-width:0;overflow:hidden;border:1px solid var(--border-light);border-radius:.72rem;background:var(--bg-primary);color:var(--text-primary)}
.evidence-head{display:flex;align-items:center;justify-content:space-between;gap:.45rem;min-width:0;padding:.52rem .58rem;border-bottom:1px solid var(--border-light)}
.evidence-title{display:flex;min-width:0;align-items:center;gap:.38rem}.evidence-icon{display:grid;width:1.9rem;height:1.9rem;place-items:center;flex-shrink:0;border-radius:.52rem;background:rgba(124,58,237,.08);color:#7c3aed}.evidence-title>div{min-width:0}
.eyebrow{display:block;color:#7c3aed;font-size:.58rem;font-weight:850;letter-spacing:.045em;text-transform:uppercase}.evidence-title strong{display:block;max-width:100%;overflow:hidden;margin-top:.04rem;font-size:var(--bfp-font-small);text-overflow:ellipsis;white-space:nowrap}
.detection-count{display:inline-flex;min-height:1.45rem;align-items:center;gap:.18rem;flex-shrink:0;padding:.16rem .32rem;border-radius:999px;background:rgba(220,38,38,.07);color:#dc2626;font-size:.59rem;font-weight:780}.detection-count.empty{background:rgba(100,116,139,.08);color:#64748b}
.image-wrap{position:relative;min-height:205px;background:rgba(15,23,42,.04)}.image-stage{position:relative;width:100%;min-height:205px;overflow:hidden;background:#09090b}.image-stage img{display:block;width:100%;height:100%;min-height:205px;max-height:360px;object-fit:contain}
.ai-overlay-label{position:absolute;top:.45rem;left:.45rem;display:inline-flex;min-height:1.45rem;align-items:center;gap:.2rem;padding:.18rem .34rem;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(15,23,42,.74);color:#fff;backdrop-filter:blur(6px);font-size:.58rem;font-weight:780}
.detection-box{position:absolute;box-sizing:border-box;border:2px solid #f97316;pointer-events:none}.detection-box.smoke{border-color:#60a5fa}.detection-box>span{position:absolute;top:-1.35rem;left:-2px;min-width:max-content;padding:.15rem .28rem;background:#f97316;color:#fff;font-size:.56rem;font-weight:850}.detection-box.smoke>span{background:#2563eb}
.image-skeleton{display:grid;min-height:205px;place-items:center;color:var(--text-tertiary)}.image-error{display:flex;min-height:205px;align-items:center;justify-content:center;gap:.48rem;padding:.8rem;color:var(--text-tertiary)}.image-error strong{display:block;color:var(--text-primary);font-size:var(--bfp-font-label)}.image-error p{max-width:300px;margin:.1rem 0 0;color:var(--text-secondary);font-size:var(--bfp-font-small);line-height:1.38}
.metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.35rem;padding:.5rem}.metrics article{min-width:0;padding:.4rem;border:1px solid var(--border-light);border-radius:.5rem;background:var(--bg-secondary)}.metrics span{display:flex;align-items:center;gap:.18rem;color:var(--text-tertiary);font-size:.58rem}.metrics strong{display:block;margin-top:.1rem;font-size:var(--bfp-font-small)}
.evidence-note{display:flex;align-items:flex-start;gap:.25rem;padding:.42rem .52rem;border-top:1px solid var(--border-light);color:var(--text-tertiary);font-size:.57rem;line-height:1.35}.evidence-note svg{flex-shrink:0}
.skeleton{position:relative;overflow:hidden;background:var(--bg-tertiary)}.skeleton::after{content:"";position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(148,163,184,.16),transparent);animation:evidence-shimmer 1.2s infinite}.spinning{animation:evidence-spin .8s linear infinite}@keyframes evidence-shimmer{to{transform:translateX(100%)}}@keyframes evidence-spin{to{transform:rotate(360deg)}}
.compact-ui .evidence-head,.compact-ui .metrics,.compact-ui .evidence-note{padding:.4rem}.compact-ui .metrics{gap:.26rem}.reduce-motion-ui *,.reduce-motion-ui *::before,.reduce-motion-ui *::after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important}
@media(max-width:420px){.evidence-head{align-items:flex-start}.metrics{grid-template-columns:repeat(3,minmax(0,1fr));gap:.25rem}.image-wrap,.image-stage,.image-stage img,.image-skeleton,.image-error{min-height:185px}.metrics article{padding:.32rem}.metrics span{font-size:.54rem}}
@media(prefers-reduced-motion:reduce){.evidence-card *,.evidence-card *::before,.evidence-card *::after{animation-duration:.001ms!important;transition-duration:.001ms!important}}
</style>
