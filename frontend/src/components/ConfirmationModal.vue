<template>
  <teleport to="body">
    <transition name="cm-fade">
      <div
        v-if="modelValue"
        class="cm-overlay"
        role="presentation"
        @mousedown.self="handleOverlay"
      >
        <div
          ref="dialogRef"
          class="cm-modal"
          role="alertdialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          :aria-describedby="descriptionId"
          :style="{ maxWidth }"
          tabindex="-1"
          @keydown="handleDialogKeydown"
        >
          <div class="cm-header">
            <div class="cm-left">
              <div class="cm-icon" :class="safeVariant" aria-hidden="true">
                <AlertTriangle v-if="safeVariant === 'danger'" :size="19" />
                <CircleAlert v-else-if="safeVariant === 'warning'" :size="19" />
                <HelpCircle v-else :size="19" />
              </div>

              <div class="cm-title-block">
                <h3 :id="titleId" class="cm-title">
                  {{ title }}
                </h3>

                <p
                  v-if="description"
                  :id="descriptionId"
                  class="cm-desc"
                >
                  {{ description }}
                </p>
              </div>
            </div>

            <button
              v-if="showCloseButton"
              class="cm-icon-btn"
              type="button"
              aria-label="Close confirmation"
              title="Close"
              :disabled="closeDisabled"
              @click="cancel"
            >
              <X :size="18" />
            </button>
          </div>

          <div
            v-if="$slots.default || requireText"
            class="cm-body"
          >
            <slot />

            <div v-if="requireText" class="cm-confirmation-field">
              <label :for="inputId" class="cm-input-label">
                {{ inputLabel }}
              </label>

              <p class="cm-input-instruction">
                Type
                <code>{{ requireText }}</code>
                {{ caseSensitive ? "exactly" : "" }}
                to continue.
              </p>

              <input
                :id="inputId"
                ref="inputRef"
                v-model="typed"
                class="cm-input"
                :class="{ invalid: showInputError }"
                type="text"
                :placeholder="inputPlaceholder || requireText"
                :autocomplete="inputAutocomplete"
                :autocapitalize="caseSensitive ? 'off' : 'sentences'"
                spellcheck="false"
                :disabled="loading"
                :aria-invalid="showInputError"
                :aria-describedby="inputHelpId"
                @input="inputTouched = true"
              />

              <div
                :id="inputHelpId"
                class="cm-input-help"
                aria-live="polite"
              >
                <span v-if="showInputError" class="cm-input-error">
                  The entered text does not match.
                </span>
                <span v-else-if="inputHint">
                  {{ inputHint }}
                </span>
                <span v-else>
                  This extra step helps prevent accidental actions.
                </span>
              </div>
            </div>
          </div>

          <div class="cm-footer">
            <button
              ref="cancelButtonRef"
              class="cm-btn cm-btn-ghost"
              type="button"
              :disabled="closeDisabled"
              @click="cancel"
            >
              {{ cancelText }}
            </button>

            <button
              ref="confirmButtonRef"
              class="cm-btn"
              :class="confirmButtonClass"
              type="button"
              :disabled="confirmDisabled"
              :aria-busy="loading"
              @click="confirm"
            >
              <LoaderCircle
                v-if="loading"
                class="cm-spinner"
                :size="17"
                aria-hidden="true"
              />
              <span>{{ loading ? loadingText : confirmText }}</span>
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
  AlertTriangle,
  CircleAlert,
  HelpCircle,
  LoaderCircle,
  X,
} from "lucide-vue-next";

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },

  // "danger" | "warning" | "primary"
  variant: {
    type: String,
    default: "danger",
    validator: (value) =>
      ["danger", "warning", "primary"].includes(value),
  },

  title: {
    type: String,
    required: true,
  },

  description: {
    type: String,
    default: "",
  },

  confirmText: {
    type: String,
    default: "Confirm",
  },

  cancelText: {
    type: String,
    default: "Cancel",
  },

  loading: {
    type: Boolean,
    default: false,
  },

  loadingText: {
    type: String,
    default: "Processing...",
  },

  disabled: {
    type: Boolean,
    default: false,
  },

  /*
   * Safer defaults:
   * - Clicking the overlay does not close a destructive confirmation.
   * - Escape can close it unless an operation is currently running.
   */
  closeOnOverlay: {
    type: Boolean,
    default: false,
  },

  closeOnEscape: {
    type: Boolean,
    default: true,
  },

  closeOnConfirm: {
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

  /*
   * Optional secure text confirmation.
   * Example: require-text="DELETE"
   */
  requireText: {
    type: String,
    default: "",
  },

  caseSensitive: {
    type: Boolean,
    default: true,
  },

  inputLabel: {
    type: String,
    default: "Confirmation text",
  },

  inputPlaceholder: {
    type: String,
    default: "",
  },

  inputHint: {
    type: String,
    default: "",
  },

  inputAutocomplete: {
    type: String,
    default: "off",
  },

  maxWidth: {
    type: String,
    default: "540px",
  },
});

const emit = defineEmits([
  "update:modelValue",
  "confirm",
  "cancel",
  "blocked",
]);

const dialogRef = ref(null);
const inputRef = ref(null);
const cancelButtonRef = ref(null);
const confirmButtonRef = ref(null);

const typed = ref("");
const inputTouched = ref(false);
const previouslyFocused = ref(null);
const bodyLocked = ref(false);

const componentId = useId();
const titleId = `confirmation-title-${componentId}`;
const descriptionId = `confirmation-description-${componentId}`;
const inputId = `confirmation-input-${componentId}`;
const inputHelpId = `confirmation-input-help-${componentId}`;

const safeVariant = computed(() =>
  ["danger", "warning", "primary"].includes(props.variant)
    ? props.variant
    : "danger",
);

const normalizedTyped = computed(() => typed.value.trim());
const normalizedRequired = computed(() => props.requireText.trim());

const textMatches = computed(() => {
  if (!props.requireText) return true;

  if (props.caseSensitive) {
    return normalizedTyped.value === normalizedRequired.value;
  }

  return (
    normalizedTyped.value.toLocaleLowerCase() ===
    normalizedRequired.value.toLocaleLowerCase()
  );
});

const showInputError = computed(
  () =>
    Boolean(props.requireText) &&
    inputTouched.value &&
    normalizedTyped.value.length > 0 &&
    !textMatches.value,
);

const confirmDisabled = computed(
  () =>
    props.disabled ||
    props.loading ||
    !textMatches.value,
);

const closeDisabled = computed(
  () => props.loading && props.preventCloseWhileLoading,
);

const confirmButtonClass = computed(() => ({
  "cm-btn-danger": safeVariant.value === "danger",
  "cm-btn-warning": safeVariant.value === "warning",
  "cm-btn-primary": safeVariant.value === "primary",
}));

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

function close({ force = false } = {}) {
  if (!force && closeDisabled.value) {
    emit("blocked", { reason: "loading" });
    return false;
  }

  emit("update:modelValue", false);
  return true;
}

function cancel() {
  if (!close()) return;

  emit("cancel");
}

function confirm() {
  inputTouched.value = true;

  if (confirmDisabled.value) {
    emit("blocked", {
      reason: props.loading
        ? "loading"
        : !textMatches.value
          ? "confirmation_text_mismatch"
          : "disabled",
    });

    if (props.requireText && !textMatches.value) {
      inputRef.value?.focus();
    }

    return;
  }

  emit("confirm", {
    typedText: normalizedTyped.value,
    close: () => close({ force: true }),
  });

  if (props.closeOnConfirm) {
    close({ force: true });
  }
}

function handleOverlay() {
  if (props.closeOnOverlay) {
    cancel();
  }
}

function handleDialogKeydown(event) {
  if (event.key === "Escape") {
    event.preventDefault();

    if (props.closeOnEscape) {
      cancel();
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
  await nextTick();

  /*
   * When typed confirmation is required, focus the field.
   * Otherwise focus Cancel, not Confirm, to reduce accidental actions.
   */
  if (props.requireText) {
    inputRef.value?.focus();
  } else {
    cancelButtonRef.value?.focus();
  }
}

watch(
  () => props.modelValue,
  async (open) => {
    if (open) {
      typed.value = "";
      inputTouched.value = false;
      previouslyFocused.value = document.activeElement;

      lockBodyScroll();
      await focusInitialElement();
      return;
    }

    typed.value = "";
    inputTouched.value = false;
    unlockBodyScroll();

    await nextTick();
    previouslyFocused.value?.focus?.();
    previouslyFocused.value = null;
  },
  { immediate: true },
);

watch(
  () => props.requireText,
  () => {
    typed.value = "";
    inputTouched.value = false;
  },
);

onBeforeUnmount(() => {
  unlockBodyScroll();
});
</script>

<style scoped>
.cm-overlay {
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

.cm-modal {
  width: 100%;
  max-height: min(88vh, 760px);
  overflow: auto;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  outline: none;
  background: var(--bg-primary);
  box-shadow: var(--shadow-xl);
}

.cm-header {
  position: sticky;
  top: 0;
  z-index: 2;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem 1rem 0.9rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.cm-left {
  display: flex;
  align-items: flex-start;
  min-width: 0;
  gap: 0.75rem;
}

.cm-icon {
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

.cm-icon.danger {
  border-color: rgba(220, 38, 38, 0.26);
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.cm-icon.warning {
  border-color: rgba(245, 158, 11, 0.3);
  background: rgba(245, 158, 11, 0.13);
  color: #b45309;
}

.cm-icon.primary {
  border-color: rgba(255, 68, 68, 0.26);
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.cm-title-block {
  min-width: 0;
}

.cm-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  line-height: 1.25;
}

.cm-desc {
  margin: 0.32rem 0 0;
  color: var(--text-secondary);
  font-size: 0.91rem;
  line-height: 1.5;
}

.cm-icon-btn {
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

.cm-icon-btn:hover:not(:disabled) {
  border-color: #ff4444;
  background: var(--bg-primary);
  color: #ff4444;
}

.cm-icon-btn:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.cm-body {
  padding: 1rem;
  color: var(--text-primary);
}

.cm-confirmation-field {
  margin-top: 0.25rem;
  padding: 1rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-secondary);
}

.cm-input-label {
  display: block;
  color: var(--text-primary);
  font-size: 0.84rem;
  font-weight: 800;
}

.cm-input-instruction {
  margin: 0.4rem 0 0.75rem;
  color: var(--text-secondary);
  font-size: 0.86rem;
  line-height: 1.5;
}

.cm-input-instruction code {
  padding: 0.16rem 0.38rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-weight: 800;
  user-select: all;
}

.cm-input {
  width: 100%;
  box-sizing: border-box;
  padding: 0.72rem 0.78rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  outline: none;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  transition: 0.2s ease;
}

.cm-input:focus {
  border-color: #ff4444;
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.11);
}

.cm-input.invalid {
  border-color: #dc2626;
}

.cm-input.invalid:focus {
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.11);
}

.cm-input:disabled {
  cursor: not-allowed;
  opacity: 0.65;
}

.cm-input-help {
  min-height: 1.15rem;
  margin-top: 0.42rem;
  color: var(--text-secondary);
  font-size: 0.75rem;
  line-height: 1.4;
}

.cm-input-error {
  color: #dc2626;
  font-weight: 700;
}

.cm-footer {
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

.cm-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: auto;
  min-width: 104px;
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

.cm-btn:hover:not(:disabled) {
  border-color: #ff4444;
  background: var(--bg-primary);
  color: #ff4444;
}

.cm-btn:focus-visible,
.cm-icon-btn:focus-visible {
  outline: 3px solid rgba(255, 68, 68, 0.25);
  outline-offset: 2px;
}

.cm-btn:disabled {
  cursor: not-allowed;
  opacity: 0.55;
}

.cm-btn-ghost {
  background: transparent;
}

.cm-btn-primary {
  border-color: #ff4444;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.cm-btn-primary:hover:not(:disabled) {
  background: #ff2222;
  color: #fff;
}

.cm-btn-warning {
  border-color: #d97706;
  background: rgba(245, 158, 11, 0.13);
  color: #b45309;
}

.cm-btn-warning:hover:not(:disabled) {
  background: #d97706;
  color: #fff;
}

.cm-btn-danger {
  border-color: #dc2626;
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.cm-btn-danger:hover:not(:disabled) {
  background: #dc2626;
  color: #fff;
}

.cm-spinner {
  animation: cm-spin 0.8s linear infinite;
}

.cm-fade-enter-active,
.cm-fade-leave-active {
  transition: opacity 0.18s ease;
}

.cm-fade-enter-active .cm-modal,
.cm-fade-leave-active .cm-modal {
  transition:
    transform 0.18s ease,
    opacity 0.18s ease;
}

.cm-fade-enter-from,
.cm-fade-leave-to {
  opacity: 0;
}

.cm-fade-enter-from .cm-modal,
.cm-fade-leave-to .cm-modal {
  opacity: 0;
  transform: translateY(8px) scale(0.985);
}

@keyframes cm-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .cm-fade-enter-active,
  .cm-fade-leave-active,
  .cm-fade-enter-active .cm-modal,
  .cm-fade-leave-active .cm-modal {
    transition-duration: 0.001ms;
  }

  .cm-spinner {
    animation-duration: 1.6s;
  }
}

@media (max-width: 480px) {
  .cm-overlay {
    align-items: flex-end;
    padding: 0;
  }

  .cm-modal {
    max-height: 92vh;
    border-radius: 16px 16px 0 0;
  }

  .cm-footer {
    flex-direction: column-reverse;
  }

  .cm-btn {
    width: 100%;
  }
}
</style>
