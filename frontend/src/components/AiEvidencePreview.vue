<template>
  <article class="evidence-card">
    <header>
      <div>
        <span class="eyebrow">Evidence {{ index + 1 }}</span>
        <strong>{{ evidence.media?.original_name || `Image #${evidence.report_media_id}` }}</strong>
      </div>
      <span class="detection-count">
        {{ evidence.detection_count || 0 }}
        {{ evidence.detection_count === 1 ? "detection" : "detections" }}
      </span>
    </header>

    <div class="image-wrap">
      <div v-if="loading" class="image-skeleton skeleton"></div>

      <div v-else-if="imageUrl" class="image-stage">
        <img
          :src="imageUrl"
          :alt="`Submitted evidence ${index + 1}`"
        />

        <div
          v-for="(detection, detectionIndex) in evidence.detections || []"
          :key="`${detection.label}-${detectionIndex}`"
          class="detection-box"
          :class="detection.label"
          :style="boxStyle(detection)"
        >
          <span>
            {{ label(detection.label) }}
            {{ percent(detection.confidence) }}
          </span>
        </div>
      </div>

      <div v-else class="image-error">
        <ImageOff :size="24" />
        <div>
          <strong>Evidence preview unavailable</strong>
          <p>{{ errorMessage }}</p>
        </div>
      </div>
    </div>

    <div class="metrics">
      <div>
        <span><Flame :size="14" /> Fire</span>
        <strong>{{ percent(evidence.fire_confidence) }}</strong>
      </div>
      <div>
        <span><Cloud :size="14" /> Smoke</span>
        <strong>{{ percent(evidence.smoke_confidence) }}</strong>
      </div>
      <div>
        <span><Gauge :size="14" /> Inference</span>
        <strong>
          {{
            evidence.inference_time_ms != null
              ? `${Math.round(evidence.inference_time_ms)} ms`
              : "—"
          }}
        </strong>
      </div>
    </div>
  </article>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from "vue";
import { Cloud, Flame, Gauge, ImageOff } from "lucide-vue-next";
import api from "../services/api";

const props = defineProps({
  evidence: {
    type: Object,
    required: true,
  },
  index: {
    type: Number,
    default: 0,
  },
});

const loading = ref(false);
const imageUrl = ref("");
const errorMessage = ref("The protected evidence image could not be loaded.");
let objectUrl = null;

function revoke() {
  if (objectUrl) {
    URL.revokeObjectURL(objectUrl);
    objectUrl = null;
  }
  imageUrl.value = "";
}

async function loadImage() {
  revoke();

  const endpoint = props.evidence?.media?.endpoint;
  if (!endpoint) {
    errorMessage.value = "No secure media endpoint was returned.";
    return;
  }

  loading.value = true;

  try {
    const response = await api.get(endpoint, {
      responseType: "blob",
    });

    objectUrl = URL.createObjectURL(response.data);
    imageUrl.value = objectUrl;
  } catch (error) {
    errorMessage.value =
      error?.response?.data?.message ||
      "The protected evidence image could not be loaded.";
  } finally {
    loading.value = false;
  }
}

function boxStyle(detection) {
  const box = detection?.bbox || {};
  const x1 = clamp(box.x1);
  const y1 = clamp(box.y1);
  const x2 = clamp(box.x2);
  const y2 = clamp(box.y2);

  return {
    left: `${x1 * 100}%`,
    top: `${y1 * 100}%`,
    width: `${Math.max(0, x2 - x1) * 100}%`,
    height: `${Math.max(0, y2 - y1) * 100}%`,
  };
}

function clamp(value) {
  return Math.max(0, Math.min(1, Number(value || 0)));
}

function percent(value) {
  if (value == null) return "—";
  return `${Math.round(Number(value) * 100)}%`;
}

function label(value) {
  return value === "fire" ? "Fire" : "Smoke";
}

watch(
  () => props.evidence?.media?.endpoint,
  loadImage,
  { immediate: true },
);

onBeforeUnmount(revoke);
</script>

<style scoped>
.evidence-card {
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  background: var(--bg-secondary);
}

.evidence-card > header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.8rem 0.9rem;
  border-bottom: 1px solid var(--border-light);
}

.evidence-card header div {
  min-width: 0;
}

.eyebrow {
  display: block;
  margin-bottom: 0.15rem;
  color: #dc2626;
  font-size: 0.65rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.evidence-card header strong {
  display: block;
  overflow: hidden;
  font-size: 0.8rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.detection-count {
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-size: 0.7rem;
}

.image-wrap {
  position: relative;
  min-height: 220px;
  background: var(--bg-primary);
}

.image-stage {
  position: relative;
  width: 100%;
}

.image-stage img {
  display: block;
  width: 100%;
  height: auto;
}

.image-skeleton {
  width: 100%;
  aspect-ratio: 4 / 3;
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

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

.detection-box {
  position: absolute;
  z-index: 2;
  border: 2px solid currentColor;
  pointer-events: none;
}

.detection-box.fire {
  color: #dc2626;
}

.detection-box.smoke {
  color: #f59e0b;
}

.detection-box span {
  position: absolute;
  top: -1px;
  left: -1px;
  padding: 0.18rem 0.3rem;
  transform: translateY(-100%);
  background: currentColor;
  color: #fff;
  font-size: 0.6rem;
  font-weight: 800;
  white-space: nowrap;
}

.image-error {
  display: flex;
  min-height: 220px;
  align-items: center;
  justify-content: center;
  gap: 0.7rem;
  padding: 1rem;
  color: var(--text-secondary);
  text-align: left;
}

.image-error strong {
  display: block;
  color: var(--text-primary);
}

.image-error p {
  margin: 0.2rem 0 0;
  font-size: 0.74rem;
}

.metrics {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1px;
  border-top: 1px solid var(--border-light);
  background: var(--border-light);
}

.metrics > div {
  padding: 0.65rem;
  background: var(--bg-secondary);
}

.metrics span,
.metrics strong {
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.metrics span {
  color: var(--text-tertiary);
  font-size: 0.66rem;
}

.metrics strong {
  margin-top: 0.22rem;
  font-size: 0.86rem;
}

@media (max-width: 520px) {
  .metrics {
    grid-template-columns: 1fr;
  }
}
</style>
