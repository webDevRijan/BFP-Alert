<template>
  <teleport to="body">
    <transition name="nm-fade">
      <div
        v-if="modelValue"
        class="nm-overlay"
        role="presentation"
        @click.self="handleOverlay"
      >
        <div
          class="nm-modal"
          role="dialog"
          aria-modal="true"
          :aria-label="title || 'Notification'"
          tabindex="-1"
          ref="dialogRef"
        >
          <div class="nm-header">
            <div class="nm-title-wrap">
              <div class="nm-icon" :class="variant">
                <CheckCircle v-if="variant === 'success'" size="18" />
                <Info v-else-if="variant === 'info'" size="18" />
                <AlertTriangle v-else-if="variant === 'warning'" size="18" />
                <XCircle v-else size="18" />
              </div>

              <div class="nm-title-block">
                <h3 class="nm-title">{{ title || fallbackTitle }}</h3>
                <p v-if="subtitle" class="nm-subtitle">{{ subtitle }}</p>
              </div>
            </div>

            <button
              class="nm-icon-btn"
              type="button"
              aria-label="Close notification"
              title="Close"
              @click="close"
            >
              <X size="18" />
            </button>
          </div>

          <div class="nm-body">
            <p v-if="message" class="nm-message">{{ message }}</p>
            <slot />
          </div>

          <div class="nm-footer">
            <button
              class="nm-btn nm-btn-primary"
              type="button"
              @click="primaryAction ? onPrimary() : close()"
            >
              {{ primaryAction?.label || "OK" }}
            </button>

            <button
              v-if="secondaryAction"
              class="nm-btn nm-btn-ghost"
              type="button"
              @click="onSecondary"
            >
              {{ secondaryAction.label }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount } from "vue";
import { X, CheckCircle, Info, AlertTriangle, XCircle } from "lucide-vue-next";

const props = defineProps({
  modelValue: { type: Boolean, default: false },

  // "success" | "info" | "warning" | "error"
  variant: { type: String, default: "info" },

  title: { type: String, default: "" },
  subtitle: { type: String, default: "" },
  message: { type: String, default: "" },

  // auto close in ms (0 disables)
  autoCloseMs: { type: Number, default: 0 },

  // click outside to close
  closeOnOverlay: { type: Boolean, default: true },

  // Optional custom actions
  primaryAction: {
    type: Object,
    default: null, // { label: "Got it", onClick: () => {} }
  },
  secondaryAction: {
    type: Object,
    default: null, // { label: "Details", onClick: () => {} }
  },
});

const emit = defineEmits(["update:modelValue", "close"]);

const dialogRef = ref(null);
let timer = null;

const fallbackTitle = computed(() => {
  if (props.variant === "success") return "Success";
  if (props.variant === "warning") return "Warning";
  if (props.variant === "error") return "Error";
  return "Notice";
});

const close = () => {
  emit("update:modelValue", false);
  emit("close");
};

const handleOverlay = () => {
  if (props.closeOnOverlay) close();
};

const onPrimary = () => {
  if (props.primaryAction?.onClick) props.primaryAction.onClick();
  close();
};

const onSecondary = () => {
  if (props.secondaryAction?.onClick) props.secondaryAction.onClick();
  close();
};

const onKeydown = (e) => {
  if (!props.modelValue) return;
  if (e.key === "Escape") close();
};

watch(
  () => props.modelValue,
  (open) => {
    window.removeEventListener("keydown", onKeydown);
    if (timer) {
      clearTimeout(timer);
      timer = null;
    }

    if (open) {
      window.addEventListener("keydown", onKeydown);
      setTimeout(() => dialogRef.value?.focus?.(), 0);

      if (props.autoCloseMs > 0) {
        timer = setTimeout(() => close(), props.autoCloseMs);
      }
    }
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  if (timer) clearTimeout(timer);
});
</script>

<style scoped>
/* overlay */
.nm-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.52);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
  padding: 1rem;
}

/* modal */
.nm-modal {
  width: 100%;
  max-width: 520px;
  background: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 16px;
  box-shadow: var(--shadow-xl);
  overflow: hidden;
  outline: none;
}

/* header */
.nm-header {
  padding: 1rem 1rem 0.85rem;
  border-bottom: 1px solid var(--border-light);
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.nm-title-wrap {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
  min-width: 0;
}

.nm-icon {
  width: 38px;
  height: 38px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.nm-icon.success {
  background: rgba(22, 163, 74, 0.12);
  border-color: rgba(22, 163, 74, 0.25);
  color: #16a34a;
}

.nm-icon.info {
  background: rgba(33, 150, 243, 0.12);
  border-color: rgba(33, 150, 243, 0.25);
  color: #2196f3;
}

.nm-icon.warning {
  background: rgba(245, 158, 11, 0.12);
  border-color: rgba(245, 158, 11, 0.25);
  color: #f59e0b;
}

.nm-icon.error {
  background: rgba(220, 38, 38, 0.12);
  border-color: rgba(220, 38, 38, 0.25);
  color: #dc2626;
}

.nm-title-block {
  min-width: 0;
}

.nm-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  font-weight: 800;
  line-height: 1.2;
}

.nm-subtitle {
  margin: 0.25rem 0 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
  line-height: 1.35;
}

/* close icon button */
.nm-icon-btn {
  width: 38px;
  height: 38px;
  padding: 0;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.nm-icon-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
}

/* body */
.nm-body {
  padding: 1rem;
}

.nm-message {
  margin: 0;
  color: var(--text-primary);
  line-height: 1.55;
  font-size: 0.95rem;
  white-space: pre-wrap;
}

/* footer */
.nm-footer {
  padding: 0.95rem 1rem 1rem;
  border-top: 1px solid var(--border-light);
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.nm-btn {
  width: auto; /* override global 100% on mobile if needed */
  border-radius: 12px;
  padding: 0.6rem 0.95rem;
  font-weight: 800;
  font-size: 0.9rem;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  transition: all 0.2s ease;
}

.nm-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
}

.nm-btn-primary {
  border-color: #ff4444;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.nm-btn-primary:hover {
  background: #ff2222;
  color: #fff;
}

.nm-btn-ghost {
  background: transparent;
}

/* transitions */
.nm-fade-enter-active,
.nm-fade-leave-active {
  transition: opacity 0.18s ease;
}

.nm-fade-enter-from,
.nm-fade-leave-to {
  opacity: 0;
}

@media (max-width: 480px) {
  .nm-modal {
    border-radius: 14px;
  }
  .nm-title {
    font-size: 1rem;
  }
  .nm-footer {
    justify-content: stretch;
  }
  .nm-btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
