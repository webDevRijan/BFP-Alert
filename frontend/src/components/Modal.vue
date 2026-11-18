<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="isOpen" class="modal-overlay" @click.self="close">
        <div class="modal" :class="{ 'modal-scroll-body': scrollBody }" role="dialog" aria-modal="true" :aria-label="title">
          <div class="modal-header">
            <h3>{{ title }}</h3>
            <button type="button" class="close-btn" @click="close" title="Close" aria-label="Close dialog">
              <X size="24" />
            </button>
          </div>
          <div class="modal-body">
            <slot></slot>
          </div>
          <div v-if="$slots.footer" class="modal-footer">
            <slot name="footer"></slot>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { X } from "lucide-vue-next";
defineProps({
  isOpen: {
    type: Boolean,
    required: true,
  },
  title: {
    type: String,
    default: "Modal",
  },
  scrollBody: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["close"]);

const close = () => {
  emit("close");
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
  padding: 1rem;
}

.modal {
  background-color: var(--bg-primary);
  border-radius: var(--radius-lg);
  max-width: 500px;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: var(--shadow-xl);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid var(--border-light);
}

.modal-header h3 {
  margin: 0;
  font-size: 1.25rem;
}

.close-btn {
  background: none;
  border: none;
  cursor: pointer;
  color: var(--text-secondary);
  padding: 0;
  transition:
    color 0.2s ease,
    transform 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-btn:hover {
  color: var(--text-primary);
  transform: rotate(90deg);
}

.modal-body {
  padding: 1.5rem;
}

.modal.modal-scroll-body {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  max-height: min(90dvh, 850px);
  min-height: 0;
}
.modal-scroll-body .modal-header {
  flex: 0 0 auto;
  padding: clamp(.85rem, 2vw, 1.25rem);
  background: var(--bg-primary);
  z-index: 1;
}
.modal-scroll-body .modal-header h3 {
  font-size: clamp(.98rem, 2.2vw, 1.2rem);
  line-height: 1.35;
}
.modal-scroll-body .modal-body {
  flex: 1 1 auto;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: clamp(.8rem, 2.4vw, 1.4rem);
  scrollbar-gutter: stable;
}
.modal-scroll-body .modal-footer { flex: 0 0 auto; }
@media (max-width: 560px) {
  .modal-overlay { padding: max(.5rem, env(safe-area-inset-top)) .55rem max(.5rem, env(safe-area-inset-bottom)); }
  .modal-scroll-body .modal-header { padding: .75rem .9rem; }
  .modal-scroll-body .modal-body { padding: .85rem; }
  .modal-scroll-body .close-btn { width: 36px; height: 36px; flex: 0 0 36px; }
}
.modal-footer {
  padding: 1.5rem;
  border-top: 1px solid var(--border-light);
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
}

::-webkit-scrollbar {
  width: 8px;
}

::-webkit-scrollbar-track {
  background: var(--bg-secondary);
}

::-webkit-scrollbar-thumb {
  background: var(--border-color);
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: var(--text-tertiary);
}
</style>
