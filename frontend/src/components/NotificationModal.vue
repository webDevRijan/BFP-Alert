<template>
  <teleport to="body">
    <transition name="nm-fade">
      <div
        v-if="modelValue"
        class="nm-overlay"
        role="presentation"
        @mousedown.self="handleOverlay"
      >
        <div
          ref="dialogRef"
          class="nm-modal"
          :role="dialogRole"
          aria-modal="true"
          :aria-labelledby="titleId"
          :aria-describedby="descriptionId"
          :style="{ maxWidth }"
          tabindex="-1"
          @keydown="handleDialogKeydown"
          @mouseenter="pauseAutoClose"
          @mouseleave="resumeAutoClose"
          @focusin="pauseAutoClose"
          @focusout="handleFocusOut"
        >
          <div class="nm-header">
            <div class="nm-title-wrap">
              <div class="nm-icon" :class="safeVariant" aria-hidden="true">
                <CheckCircle v-if="safeVariant === 'success'" :size="19" />
                <Info v-else-if="safeVariant === 'info'" :size="19" />
                <AlertTriangle v-else-if="safeVariant === 'warning'" :size="19" />
                <XCircle v-else :size="19" />
              </div>

              <div class="nm-title-block">
                <h3 :id="titleId" class="nm-title">
                  {{ title || fallbackTitle }}
                </h3>

                <p v-if="subtitle" class="nm-subtitle">
                  {{ subtitle }}
                </p>
              </div>
            </div>

            <button
              v-if="showCloseButton"
              class="nm-icon-btn"
              type="button"
              aria-label="Close notification"
              title="Close"
              :disabled="closeDisabled"
              @click="close"
            >
              <X :size="18" />
            </button>
          </div>

          <div :id="descriptionId" class="nm-body">
            <p
              v-if="message"
              class="nm-message"
              :aria-live="liveRegion"
            >
              {{ message }}
            </p>

            <slot />
          </div>

          <div v-if="hasActions" class="nm-footer">
            <button
              v-if="secondaryAction"
              ref="secondaryButtonRef"
              class="nm-btn nm-btn-ghost"
              type="button"
              :disabled="actionDisabled(secondaryAction)"
              @click="runAction('secondary', secondaryAction)"
            >
              <LoaderCircle
                v-if="runningAction === 'secondary'"
                class="nm-spinner"
                :size="17"
                aria-hidden="true"
              />
              <span>
                {{
                  runningAction === "secondary"
                    ? secondaryAction.loadingLabel || "Processing..."
                    : secondaryAction.label || "Cancel"
                }}
              </span>
            </button>

            <button
              ref="primaryButtonRef"
              class="nm-btn"
              :class="primaryButtonClass"
              type="button"
              :disabled="actionDisabled(primaryAction)"
              :aria-busy="runningAction === 'primary'"
              @click="primaryAction ? runAction('primary', primaryAction) : close()"
            >
              <LoaderCircle
                v-if="runningAction === 'primary'"
                class="nm-spinner"
                :size="17"
                aria-hidden="true"
              />
              <span>
                {{
                  runningAction === "primary"
                    ? primaryAction?.loadingLabel || "Processing..."
                    : primaryAction?.label || "OK"
                }}
              </span>
            </button>
          </div>

          <div
            v-if="autoCloseMs > 0 && !persistent"
            class="nm-auto-close"
            aria-hidden="true"
          >
            <div
              class="nm-auto-close-bar"
              :style="{ width: `${autoCloseProgress}%` }"
            ></div>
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
  AlertTriangle,
  CheckCircle,
  Info,
  LoaderCircle,
  X,
  XCircle,
} from "lucide-vue-next";

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },

  // "success" | "info" | "warning" | "error"
  variant: {
    type: String,
    default: "info",
    validator: (value) =>
      ["success", "info", "warning", "error"].includes(value),
  },

  title: {
    type: String,
    default: "",
  },

  subtitle: {
    type: String,
    default: "",
  },

  message: {
    type: String,
    default: "",
  },

  // 0 disables automatic closing.
  autoCloseMs: {
    type: Number,
    default: 0,
  },

  persistent: {
    type: Boolean,
    default: false,
  },

  closeOnOverlay: {
    type: Boolean,
    default: true,
  },

  closeOnEscape: {
    type: Boolean,
    default: true,
  },

  preventCloseWhileLoading: {
    type: Boolean,
    default: true,
  },

  showCloseButton: {
    type: Boolean,
    default: true,
  },

  focusOnOpen: {
    type: Boolean,
    default: true,
  },

  maxWidth: {
    type: String,
    default: "540px",
  },

  /*
   * Action object:
   * {
   *   label: "Try again",
   *   loadingLabel: "Retrying...",
   *   onClick: async () => {},
   *   closeOnClick: true,
   *   disabled: false,
   *   variant: "primary" | "danger" | "warning"
   * }
   */
  primaryAction: {
    type: Object,
    default: null,
  },

  secondaryAction: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits([
  "update:modelValue",
  "close",
  "primary",
  "secondary",
  "action-error",
]);

const dialogRef = ref(null);
const primaryButtonRef = ref(null);
const secondaryButtonRef = ref(null);

const runningAction = ref("");
const previouslyFocused = ref(null);
const bodyLocked = ref(false);

const remainingMs = ref(0);
const startedAt = ref(0);
const timer = ref(null);
const progressTimer = ref(null);

const componentId = useId();
const titleId = `notification-title-${componentId}`;
const descriptionId = `notification-description-${componentId}`;

const safeVariant = computed(() =>
  ["success", "info", "warning", "error"].includes(props.variant)
    ? props.variant
    : "info",
);

const fallbackTitle = computed(() => {
  if (safeVariant.value === "success") return "Success";
  if (safeVariant.value === "warning") return "Warning";
  if (safeVariant.value === "error") return "Error";
  return "Notice";
});

const dialogRole = computed(() =>
  ["warning", "error"].includes(safeVariant.value)
    ? "alertdialog"
    : "dialog",
);

const liveRegion = computed(() =>
  ["warning", "error"].includes(safeVariant.value)
    ? "assertive"
    : "polite",
);

const hasActions = computed(
  () => Boolean(props.primaryAction || props.secondaryAction || !props.autoCloseMs),
);

const closeDisabled = computed(
  () =>
    Boolean(runningAction.value) &&
    props.preventCloseWhileLoading,
);

const primaryButtonClass = computed(() => {
  const requested = props.primaryAction?.variant;

  if (requested === "danger") return "nm-btn-danger";
  if (requested === "warning") return "nm-btn-warning";

  if (safeVariant.value === "error") return "nm-btn-danger";
  if (safeVariant.value === "warning") return "nm-btn-warning";

  return "nm-btn-primary";
});

const autoCloseProgress = computed(() => {
  if (!props.autoCloseMs) return 0;

  return Math.max(
    0,
    Math.min(100, (remainingMs.value / props.autoCloseMs) * 100),
  );
});

function getFocusableElements() {
  if (!dialogRef.value) return [];

  return Array.from(
    dialogRef.value.querySelectorAll(
      [
        "button:not([disabled])",
        "[href]",
        "input:not([disabled])",
        "select:not([disabled])",
        "textarea:not([disabled])",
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
  if (bodyLocked.value || typeof document === "undefined") return;

  const body = document.body;
  const count = Number(body.dataset.bfpModalLockCount || 0);

  if (count === 0) {
    body.dataset.bfpModalPreviousOverflow = body.style.overflow || "__empty__";
    body.style.overflow = "hidden";
  }

  body.dataset.bfpModalLockCount = String(count + 1);
  bodyLocked.value = true;
}

function unlockBodyScroll() {
  if (!bodyLocked.value || typeof document === "undefined") return;

  const body = document.body;
  const count = Math.max(
    Number(body.dataset.bfpModalLockCount || 1) - 1,
    0,
  );

  if (count === 0) {
    const previous = body.dataset.bfpModalPreviousOverflow;

    body.style.overflow =
      !previous || previous === "__empty__" ? "" : previous;

    delete body.dataset.bfpModalLockCount;
    delete body.dataset.bfpModalPreviousOverflow;
  } else {
    body.dataset.bfpModalLockCount = String(count);
  }

  bodyLocked.value = false;
}

function clearAutoCloseTimers() {
  if (timer.value) {
    window.clearTimeout(timer.value);
    timer.value = null;
  }

  if (progressTimer.value) {
    window.clearInterval(progressTimer.value);
    progressTimer.value = null;
  }
}

function updateRemainingTime() {
  if (!startedAt.value) return;

  const elapsed = Date.now() - startedAt.value;
  remainingMs.value = Math.max(remainingMs.value - elapsed, 0);
  startedAt.value = Date.now();
}

function startAutoClose(duration = remainingMs.value || props.autoCloseMs) {
  clearAutoCloseTimers();

  if (
    !props.modelValue ||
    props.persistent ||
    props.autoCloseMs <= 0 ||
    runningAction.value
  ) {
    return;
  }

  remainingMs.value = Math.max(duration, 0);
  startedAt.value = Date.now();

  timer.value = window.setTimeout(() => {
    remainingMs.value = 0;
    close({ force: true, reason: "auto" });
  }, remainingMs.value);

  progressTimer.value = window.setInterval(() => {
    const elapsed = Date.now() - startedAt.value;
    remainingMs.value = Math.max(duration - elapsed, 0);
  }, 100);
}

function pauseAutoClose() {
  if (!timer.value) return;

  updateRemainingTime();
  clearAutoCloseTimers();
}

function resumeAutoClose() {
  if (remainingMs.value > 0) {
    startAutoClose(remainingMs.value);
  }
}

function handleFocusOut(event) {
  const nextTarget = event.relatedTarget;

  if (!nextTarget || !dialogRef.value?.contains(nextTarget)) {
    window.setTimeout(resumeAutoClose, 0);
  }
}

function close({ force = false, reason = "manual" } = {}) {
  if (!force && closeDisabled.value) return false;

  clearAutoCloseTimers();
  emit("update:modelValue", false);
  emit("close", { reason });

  return true;
}

function handleOverlay() {
  if (props.closeOnOverlay) {
    close({ reason: "overlay" });
  }
}

function actionDisabled(action) {
  return (
    Boolean(runningAction.value) ||
    Boolean(action?.disabled)
  );
}

async function runAction(kind, action) {
  if (actionDisabled(action)) return;

  clearAutoCloseTimers();
  runningAction.value = kind;
  emit(kind);

  try {
    const result = action?.onClick?.();

    if (result && typeof result.then === "function") {
      await result;
    }

    if (action?.closeOnClick !== false) {
      close({ force: true, reason: kind });
    } else {
      runningAction.value = "";
      resumeAutoClose();
    }
  } catch (error) {
    runningAction.value = "";

    emit("action-error", {
      action: kind,
      error,
    });

    resumeAutoClose();
  }
}

function handleDialogKeydown(event) {
  if (event.key === "Escape") {
    event.preventDefault();

    if (props.closeOnEscape && !props.persistent) {
      close({ reason: "escape" });
    }

    return;
  }

  if (event.key !== "Tab") return;

  const focusable = getFocusableElements();

  if (focusable.length === 0) {
    event.preventDefault();
    dialogRef.value?.focus();
    return;
  }

  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  const active = document.activeElement;

  if (event.shiftKey && active === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && active === last) {
    event.preventDefault();
    first.focus();
  }
}

async function focusInitialElement() {
  if (!props.focusOnOpen) return;

  await nextTick();

  if (primaryButtonRef.value) {
    primaryButtonRef.value.focus();
  } else if (secondaryButtonRef.value) {
    secondaryButtonRef.value.focus();
  } else {
    dialogRef.value?.focus();
  }
}

watch(
  () => props.modelValue,
  async (open) => {
    if (open) {
      runningAction.value = "";
      previouslyFocused.value = document.activeElement;
      remainingMs.value = Math.max(props.autoCloseMs, 0);

      lockBodyScroll();
      await focusInitialElement();
      startAutoClose();
      return;
    }

    clearAutoCloseTimers();
    runningAction.value = "";
    unlockBodyScroll();

    await nextTick();
    previouslyFocused.value?.focus?.();
    previouslyFocused.value = null;
  },
  { immediate: true },
);

watch(
  () => props.autoCloseMs,
  (value) => {
    if (!props.modelValue) return;

    remainingMs.value = Math.max(value, 0);
    startAutoClose();
  },
);

onBeforeUnmount(() => {
  clearAutoCloseTimers();
  unlockBodyScroll();
});
</script>

<style scoped>
.nm-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: rgba(0, 0, 0, 0.56);
  backdrop-filter: blur(2px);
}

.nm-modal {
  position: relative;
  width: 100%;
  max-height: min(88vh, 760px);
  overflow: auto;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  outline: none;
  background: var(--bg-primary);
  box-shadow: var(--shadow-xl);
}

.nm-header {
  position: sticky;
  top: 0;
  z-index: 2;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem 1rem 0.88rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.nm-title-wrap {
  display: flex;
  align-items: flex-start;
  min-width: 0;
  gap: 0.75rem;
}

.nm-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  flex-shrink: 0;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.nm-icon.success {
  border-color: rgba(22, 163, 74, 0.26);
  background: rgba(22, 163, 74, 0.12);
  color: #16a34a;
}

.nm-icon.info {
  border-color: rgba(33, 150, 243, 0.26);
  background: rgba(33, 150, 243, 0.12);
  color: #2196f3;
}

.nm-icon.warning {
  border-color: rgba(245, 158, 11, 0.3);
  background: rgba(245, 158, 11, 0.13);
  color: #b45309;
}

.nm-icon.error {
  border-color: rgba(220, 38, 38, 0.26);
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.nm-title-block {
  min-width: 0;
}

.nm-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  line-height: 1.25;
}

.nm-subtitle {
  margin: 0.27rem 0 0;
  color: var(--text-secondary);
  font-size: 0.89rem;
  line-height: 1.4;
}

.nm-icon-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  flex-shrink: 0;
  padding: 0;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  transition: 0.2s ease;
}

.nm-icon-btn:hover:not(:disabled) {
  border-color: #ff4444;
  background: var(--bg-primary);
  color: #ff4444;
}

.nm-icon-btn:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.nm-body {
  padding: 1rem;
}

.nm-message {
  margin: 0;
  color: var(--text-primary);
  font-size: 0.95rem;
  line-height: 1.58;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.nm-footer {
  position: sticky;
  bottom: 0;
  z-index: 2;
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
  padding: 0.95rem 1rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.nm-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: auto;
  min-width: 100px;
  gap: 0.42rem;
  padding: 0.62rem 0.95rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  font-size: 0.9rem;
  font-weight: 750;
  transition: 0.2s ease;
}

.nm-btn:hover:not(:disabled) {
  border-color: #ff4444;
  background: var(--bg-primary);
  color: #ff4444;
}

.nm-btn:focus-visible,
.nm-icon-btn:focus-visible {
  outline: 3px solid rgba(255, 68, 68, 0.25);
  outline-offset: 2px;
}

.nm-btn:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.nm-btn-primary {
  border-color: #ff4444;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.nm-btn-primary:hover:not(:disabled) {
  background: #ff2222;
  color: #fff;
}

.nm-btn-warning {
  border-color: #d97706;
  background: rgba(245, 158, 11, 0.13);
  color: #b45309;
}

.nm-btn-warning:hover:not(:disabled) {
  background: #d97706;
  color: #fff;
}

.nm-btn-danger {
  border-color: #dc2626;
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.nm-btn-danger:hover:not(:disabled) {
  background: #dc2626;
  color: #fff;
}

.nm-btn-ghost {
  background: transparent;
}

.nm-spinner {
  animation: nm-spin 0.8s linear infinite;
}

.nm-auto-close {
  position: sticky;
  bottom: 0;
  z-index: 3;
  height: 3px;
  overflow: hidden;
  background: var(--border-light);
}

.nm-auto-close-bar {
  height: 100%;
  background: #ff4444;
  transition: width 0.1s linear;
}

.nm-fade-enter-active,
.nm-fade-leave-active {
  transition: opacity 0.18s ease;
}

.nm-fade-enter-active .nm-modal,
.nm-fade-leave-active .nm-modal {
  transition:
    transform 0.18s ease,
    opacity 0.18s ease;
}

.nm-fade-enter-from,
.nm-fade-leave-to {
  opacity: 0;
}

.nm-fade-enter-from .nm-modal,
.nm-fade-leave-to .nm-modal {
  opacity: 0;
  transform: translateY(8px) scale(0.985);
}

@keyframes nm-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .nm-fade-enter-active,
  .nm-fade-leave-active,
  .nm-fade-enter-active .nm-modal,
  .nm-fade-leave-active .nm-modal {
    transition-duration: 0.001ms;
  }

  .nm-spinner {
    animation-duration: 1.6s;
  }
}

@media (max-width: 480px) {
  .nm-overlay {
    align-items: flex-end;
    padding: 0;
  }

  .nm-modal {
    max-height: 92vh;
    border-radius: 16px 16px 0 0;
  }

  .nm-footer {
    flex-direction: column-reverse;
  }

  .nm-btn {
    width: 100%;
  }
}
</style>
