<template>
  <teleport to="body">
    <transition name="cm-fade">
      <div
        v-if="modelValue"
        class="cm-overlay"
        role="presentation"
        @click.self="handleOverlay"
      >
        <div
          class="cm-modal"
          role="dialog"
          aria-modal="true"
          :aria-label="title || 'Confirmation'"
          tabindex="-1"
          ref="dialogRef"
        >
          <div class="cm-header">
            <div class="cm-left">
              <div class="cm-icon" :class="variant">
                <AlertTriangle v-if="variant === 'danger'" size="18" />
                <HelpCircle v-else size="18" />
              </div>
              <div class="cm-title-block">
                <h3 class="cm-title">{{ title }}</h3>
                <p v-if="description" class="cm-desc">{{ description }}</p>
              </div>
            </div>

            <button
              class="cm-icon-btn"
              type="button"
              aria-label="Close"
              title="Close"
              @click="cancel"
            >
              <X size="18" />
            </button>
          </div>

          <div v-if="$slots.default" class="cm-body">
            <slot />
          </div>

          <div class="cm-footer">
            <button class="cm-btn cm-btn-ghost" type="button" @click="cancel">
              {{ cancelText }}
            </button>

            <button
              class="cm-btn"
              :class="variant === 'danger' ? 'cm-btn-danger' : 'cm-btn-primary'"
              type="button"
              @click="confirm"
            >
              {{ confirmText }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from "vue";
import { X, AlertTriangle, HelpCircle } from "lucide-vue-next";

const props = defineProps({
  modelValue: { type: Boolean, default: false },

  // "danger" | "primary"
  variant: { type: String, default: "danger" },

  title: { type: String, required: true },
  description: { type: String, default: "" },

  confirmText: { type: String, default: "Confirm" },
  cancelText: { type: String, default: "Cancel" },

  closeOnOverlay: { type: Boolean, default: true },

  // Optional: require the user to type a keyword (e.g. DELETE)
  requireText: { type: String, default: "" },
});

const emit = defineEmits(["update:modelValue", "confirm", "cancel"]);

const dialogRef = ref(null);
const typed = ref("");

const close = () => emit("update:modelValue", false);

const cancel = () => {
  emit("cancel");
  typed.value = "";
  close();
};

const confirm = () => {
  if (props.requireText && typed.value.trim() !== props.requireText) return;
  emit("confirm");
  typed.value = "";
  close();
};

const handleOverlay = () => {
  if (props.closeOnOverlay) cancel();
};

const onKeydown = (e) => {
  if (!props.modelValue) return;
  if (e.key === "Escape") cancel();
  if (e.key === "Enter") confirm();
};

watch(
  () => props.modelValue,
  (open) => {
    window.removeEventListener("keydown", onKeydown);
    if (open) {
      typed.value = "";
      window.addEventListener("keydown", onKeydown);
      setTimeout(() => dialogRef.value?.focus?.(), 0);
    }
  },
  { immediate: true },
);

onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
});
</script>

<style scoped>
.cm-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.52);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
  padding: 1rem;
}

.cm-modal {
  width: 100%;
  max-width: 520px;
  background: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 16px;
  box-shadow: var(--shadow-xl);
  overflow: hidden;
  outline: none;
}

.cm-header {
  padding: 1rem 1rem 0.9rem;
  border-bottom: 1px solid var(--border-light);
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
}

.cm-left {
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
  min-width: 0;
}

.cm-icon {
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

.cm-icon.danger {
  background: rgba(220, 38, 38, 0.12);
  border-color: rgba(220, 38, 38, 0.25);
  color: #dc2626;
}

.cm-icon.primary {
  background: rgba(255, 68, 68, 0.1);
  border-color: rgba(255, 68, 68, 0.25);
  color: #ff4444;
}

.cm-title-block {
  min-width: 0;
}

.cm-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  line-height: 1.2;
}

.cm-desc {
  margin: 0.3rem 0 0;
  color: var(--text-secondary);
  font-size: 0.92rem;
  line-height: 1.45;
}

.cm-icon-btn {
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

.cm-icon-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
}

.cm-body {
  padding: 1rem;
  color: var(--text-primary);
}

.cm-footer {
  padding: 0.95rem 1rem 1rem;
  border-top: 1px solid var(--border-light);
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.cm-btn {
  width: auto;
  border-radius: 12px;
  padding: 0.6rem 0.95rem;
  font-size: 0.9rem;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  transition: all 0.2s ease;
}

.cm-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
}

.cm-btn-ghost {
  background: transparent;
}

.cm-btn-primary {
  border-color: #ff4444;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.cm-btn-primary:hover {
  background: #ff2222;
  color: #fff;
}

.cm-btn-danger {
  border-color: #dc2626;
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.cm-btn-danger:hover {
  background: #dc2626;
  color: #fff;
}

/* transitions */
.cm-fade-enter-active,
.cm-fade-leave-active {
  transition: opacity 0.18s ease;
}

.cm-fade-enter-from,
.cm-fade-leave-to {
  opacity: 0;
}

@media (max-width: 480px) {
  .cm-modal {
    border-radius: 14px;
  }

  .cm-footer {
    justify-content: stretch;
  }

  .cm-btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
