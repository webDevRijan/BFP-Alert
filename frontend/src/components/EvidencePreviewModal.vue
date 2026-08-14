<template>
  <teleport to="body">
    <transition name="epm-fade">
      <div
        v-if="modelValue"
        class="epm-overlay"
        role="presentation"
        @mousedown.self="handleOverlay"
      >
        <div
          ref="dialogRef"
          class="epm-modal"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          :aria-describedby="descriptionId"
          tabindex="-1"
          @keydown="handleKeydown"
        >
          <div class="epm-header">
            <div class="epm-title-wrap">
              <div class="epm-icon" aria-hidden="true">
                <ImageIcon v-if="safeType === 'image'" :size="19" />
                <Video v-else :size="19" />
              </div>

              <div class="epm-title-block">
                <h3 :id="titleId" class="epm-title">
                  {{ t("evidence.previewTitle") }}
                </h3>
                <p :id="descriptionId" class="epm-subtitle">
                  {{
                    subtitle ||
                    (safeType === "image"
                      ? t("evidence.photoSubtitle")
                      : t("evidence.videoSubtitle"))
                  }}
                </p>
              </div>
            </div>

            <button
              ref="closeButtonRef"
              class="epm-icon-btn"
              type="button"
              :aria-label="t('evidence.close')"
              :title="t('evidence.close')"
              @click="close"
            >
              <X :size="18" />
            </button>
          </div>

          <div class="epm-body">
            <div class="epm-viewer">
              <img
                v-if="safeType === 'image' && src"
                :src="src"
                :alt="alt || t('evidence.photoAlt')"
              />

              <video
                v-else-if="safeType === 'video' && src"
                ref="videoRef"
                :src="src"
                controls
                preload="metadata"
              ></video>

              <div v-else class="epm-unavailable">
                <ImageOff :size="34" />
                <strong>{{ t("evidence.unavailable") }}</strong>
              </div>
            </div>

            <div class="epm-meta">
              <div class="epm-meta-main">
                <span class="epm-type-chip">
                  <ImageIcon v-if="safeType === 'image'" :size="14" />
                  <Video v-else :size="14" />
                  {{
                    safeType === "image"
                      ? t("evidence.photo")
                      : t("evidence.video")
                  }}
                </span>

                <span v-if="displayName" class="epm-filename">
                  <FileText :size="14" />
                  {{ displayName }}
                </span>
              </div>

              <span v-if="displaySize" class="epm-size">
                {{ displaySize }}
              </span>
            </div>
          </div>

          <div class="epm-footer">
            <span class="epm-secure-note">
              <ShieldCheck :size="15" />
              {{ t("evidence.secureNote") }}
            </span>

            <button
              class="epm-btn"
              type="button"
              @click="close"
            >
              {{ t("evidence.close") }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
import {
  computed,
  nextTick,
  onBeforeUnmount,
  ref,
  useId,
  watch,
} from "vue";
import {
  FileText,
  Image as ImageIcon,
  ImageOff,
  ShieldCheck,
  Video,
  X,
} from "lucide-vue-next";
import { useI18n } from "../composables/useI18n";

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  src: {
    type: String,
    default: "",
  },
  mediaType: {
    type: String,
    default: "image",
  },
  alt: {
    type: String,
    default: "",
  },
  subtitle: {
    type: String,
    default: "",
  },
  filename: {
    type: String,
    default: "",
  },
  fileSize: {
    type: [Number, String],
    default: "",
  },
  closeOnOverlay: {
    type: Boolean,
    default: true,
  },
  closeOnEscape: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits([
  "update:modelValue",
  "close",
]);

const messages = {
  en: {
    "evidence.previewTitle": "Evidence Preview",
    "evidence.photoSubtitle":
      "View the full photo attached to this report.",
    "evidence.videoSubtitle":
      "Review the video attached to this report.",
    "evidence.photoAlt": "Submitted incident evidence",
    "evidence.photo": "Photo",
    "evidence.video": "Video",
    "evidence.close": "Close",
    "evidence.unavailable": "Evidence unavailable",
    "evidence.secureNote":
      "Protected report evidence",
  },
  fil: {
    "evidence.previewTitle": "Preview ng Ebidensya",
    "evidence.photoSubtitle":
      "Tingnan ang buong larawang kalakip ng ulat na ito.",
    "evidence.videoSubtitle":
      "Panoorin ang video na kalakip ng ulat na ito.",
    "evidence.photoAlt": "Isinumiteng ebidensya ng insidente",
    "evidence.photo": "Larawan",
    "evidence.video": "Video",
    "evidence.close": "Isara",
    "evidence.unavailable": "Hindi available ang ebidensya",
    "evidence.secureNote":
      "Protektadong ebidensya ng ulat",
  },
};

const { t } = useI18n(messages);

const dialogRef = ref(null);
const closeButtonRef = ref(null);
const videoRef = ref(null);
const previouslyFocused = ref(null);
const bodyLocked = ref(false);

const componentId = useId();
const titleId = `evidence-preview-title-${componentId}`;
const descriptionId =
  `evidence-preview-description-${componentId}`;

const safeType = computed(() =>
  props.mediaType === "video" ? "video" : "image",
);

const displayName = computed(() =>
  String(props.filename || "").trim(),
);

const displaySize = computed(() => {
  const raw = Number(props.fileSize);

  if (!Number.isFinite(raw) || raw <= 0) {
    return "";
  }

  if (raw < 1024) {
    return `${raw} B`;
  }

  if (raw < 1024 * 1024) {
    return `${(raw / 1024).toFixed(1)} KB`;
  }

  return `${(raw / (1024 * 1024)).toFixed(1)} MB`;
});

function getFocusableElements() {
  if (!dialogRef.value) return [];

  return Array.from(
    dialogRef.value.querySelectorAll(
      [
        "button:not([disabled])",
        "[href]",
        "video[controls]",
        '[tabindex]:not([tabindex="-1"])',
      ].join(","),
    ),
  ).filter(
    (element) =>
      !element.hasAttribute("hidden") &&
      element.getAttribute("aria-hidden") !== "true",
  );
}

function lockBodyScroll() {
  if (
    bodyLocked.value ||
    typeof document === "undefined"
  ) {
    return;
  }

  const body = document.body;
  const count = Number(
    body.dataset.bfpModalLockCount || 0,
  );

  if (count === 0) {
    body.dataset.bfpModalPreviousOverflow =
      body.style.overflow || "__empty__";
    body.style.overflow = "hidden";
  }

  body.dataset.bfpModalLockCount =
    String(count + 1);
  bodyLocked.value = true;
}

function unlockBodyScroll() {
  if (
    !bodyLocked.value ||
    typeof document === "undefined"
  ) {
    return;
  }

  const body = document.body;
  const count = Math.max(
    Number(body.dataset.bfpModalLockCount || 1) - 1,
    0,
  );

  if (count === 0) {
    const previous =
      body.dataset.bfpModalPreviousOverflow;

    body.style.overflow =
      !previous || previous === "__empty__"
        ? ""
        : previous;

    delete body.dataset.bfpModalLockCount;
    delete body.dataset.bfpModalPreviousOverflow;
  } else {
    body.dataset.bfpModalLockCount =
      String(count);
  }

  bodyLocked.value = false;
}

function pauseVideo() {
  videoRef.value?.pause?.();
}

function close({ reason = "manual" } = {}) {
  pauseVideo();
  emit("update:modelValue", false);
  emit("close", { reason });
}

function handleOverlay() {
  if (props.closeOnOverlay) {
    close({ reason: "overlay" });
  }
}

function handleKeydown(event) {
  if (event.key === "Escape") {
    if (props.closeOnEscape) {
      event.preventDefault();
      close({ reason: "escape" });
    }

    return;
  }

  if (event.key !== "Tab") return;

  const focusable = getFocusableElements();

  if (!focusable.length) {
    event.preventDefault();
    dialogRef.value?.focus();
    return;
  }

  const first = focusable[0];
  const last = focusable[focusable.length - 1];

  if (
    event.shiftKey &&
    document.activeElement === first
  ) {
    event.preventDefault();
    last.focus();
  } else if (
    !event.shiftKey &&
    document.activeElement === last
  ) {
    event.preventDefault();
    first.focus();
  }
}

watch(
  () => props.modelValue,
  async (open) => {
    if (open) {
      previouslyFocused.value =
        typeof document !== "undefined"
          ? document.activeElement
          : null;

      lockBodyScroll();

      await nextTick();

      closeButtonRef.value?.focus?.();
    } else {
      pauseVideo();
      unlockBodyScroll();

      await nextTick();

      previouslyFocused.value?.focus?.();
      previouslyFocused.value = null;
    }
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  pauseVideo();
  unlockBodyScroll();
});
</script>

<style scoped>
.epm-overlay {
  position: fixed;
  inset: 0;
  z-index: 2050;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgba(0, 0, 0, 0.56);
  backdrop-filter: blur(2px);
}

.epm-modal {
  position: relative;
  display: flex;
  width: min(980px, 100%);
  max-height: min(92vh, 860px);
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  outline: none;
  background: var(--bg-primary);
  box-shadow: var(--shadow-xl);
}

.epm-header {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  flex-shrink: 0;
  padding: 1rem 1rem 0.88rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.epm-title-wrap {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.75rem;
}

.epm-icon {
  display: inline-flex;
  width: 40px;
  height: 40px;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid rgba(124, 58, 237, 0.26);
  border-radius: 12px;
  background: rgba(124, 58, 237, 0.12);
  color: #7c3aed;
}

.epm-title-block {
  min-width: 0;
}

.epm-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  line-height: 1.25;
}

.epm-subtitle {
  margin: 0.27rem 0 0;
  color: var(--text-secondary);
  font-size: 0.89rem;
  line-height: 1.4;
}

.epm-icon-btn {
  display: inline-flex;
  width: 38px;
  height: 38px;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  transition: 0.2s ease;
}

.epm-icon-btn:hover {
  border-color: #ff4444;
  background: var(--bg-primary);
  color: #ff4444;
}

.epm-icon-btn:focus-visible,
.epm-btn:focus-visible {
  outline: 3px solid rgba(255, 68, 68, 0.25);
  outline-offset: 2px;
}

.epm-body {
  min-height: 0;
  flex: 1;
  overflow: auto;
  padding: 1rem;
}

.epm-viewer {
  display: grid;
  width: 100%;
  min-height: 320px;
  max-height: calc(92vh - 220px);
  place-items: center;
  overflow: auto;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background:
    linear-gradient(
      45deg,
      rgba(148, 163, 184, 0.045) 25%,
      transparent 25%,
      transparent 75%,
      rgba(148, 163, 184, 0.045) 75%
    ),
    linear-gradient(
      45deg,
      rgba(148, 163, 184, 0.045) 25%,
      var(--bg-secondary) 25%,
      var(--bg-secondary) 75%,
      rgba(148, 163, 184, 0.045) 75%
    );
  background-position:
    0 0,
    12px 12px;
  background-size: 24px 24px;
}

.epm-viewer img,
.epm-viewer video {
  display: block;
  width: 100%;
  max-width: 100%;
  height: auto;
  max-height: calc(92vh - 240px);
  object-fit: contain;
}

.epm-viewer video {
  min-height: min(50vh, 430px);
  background: #000;
}

.epm-unavailable {
  display: flex;
  min-height: 320px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
}

.epm-unavailable strong {
  margin-top: 0.5rem;
  font-size: 0.95rem;
}

.epm-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
  margin-top: 0.75rem;
}

.epm-meta-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.epm-type-chip,
.epm-filename,
.epm-size,
.epm-secure-note {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.8125rem;
}

.epm-type-chip {
  padding: 0.3rem 0.5rem;
  border: 1px solid rgba(124, 58, 237, 0.22);
  border-radius: 999px;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
  font-weight: 800;
}

.epm-filename {
  min-width: 0;
  max-width: min(440px, 100%);
  color: var(--text-secondary);
  overflow-wrap: anywhere;
}

.epm-size {
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-weight: 700;
}

.epm-footer {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-shrink: 0;
  padding: 0.95rem 1rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.epm-secure-note {
  color: var(--text-secondary);
}

.epm-secure-note svg {
  color: #16a34a;
}

.epm-btn {
  display: inline-flex;
  width: auto;
  min-width: 100px;
  align-items: center;
  justify-content: center;
  padding: 0.62rem 0.95rem;
  border: 1px solid #ff4444;
  border-radius: 12px;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
  cursor: pointer;
  font: inherit;
  font-size: 0.9rem;
  font-weight: 750;
  transition: 0.2s ease;
}

.epm-btn:hover {
  background: #ff2222;
  color: #fff;
}

.epm-fade-enter-active,
.epm-fade-leave-active {
  transition: opacity 0.18s ease;
}

.epm-fade-enter-active .epm-modal,
.epm-fade-leave-active .epm-modal {
  transition:
    transform 0.18s ease,
    opacity 0.18s ease;
}

.epm-fade-enter-from,
.epm-fade-leave-to {
  opacity: 0;
}

.epm-fade-enter-from .epm-modal,
.epm-fade-leave-to .epm-modal {
  opacity: 0;
  transform: translateY(8px) scale(0.985);
}

@media (prefers-reduced-motion: reduce) {
  .epm-fade-enter-active,
  .epm-fade-leave-active,
  .epm-fade-enter-active .epm-modal,
  .epm-fade-leave-active .epm-modal {
    transition-duration: 0.001ms;
  }
}

@media (max-width: 640px) {
  .epm-overlay {
    align-items: flex-end;
    padding: 0;
  }

  .epm-modal {
    width: 100%;
    max-height: 94vh;
    border-radius: 16px 16px 0 0;
  }

  .epm-body {
    padding: 0.75rem;
  }

  .epm-viewer {
    min-height: 240px;
    max-height: calc(94vh - 230px);
  }

  .epm-viewer img,
  .epm-viewer video {
    max-height: calc(94vh - 250px);
  }

  .epm-meta,
  .epm-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .epm-btn {
    width: 100%;
  }
}
</style>
