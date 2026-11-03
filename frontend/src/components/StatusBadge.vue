<template>
  <span class="status-badge" :class="normalized">
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from "vue";
import { useI18n } from "../composables/useI18n";

const props = defineProps({
  status: {
    type: String,
    default: "pending",
  },
});

const { t } = useI18n();

const normalized = computed(() =>
  String(props.status || "pending")
    .trim()
    .toLowerCase(),
);

const label = computed(() => {
  const translated = t(`status.${normalized.value}`);

  if (translated !== `status.${normalized.value}`) {
    return translated;
  }

  return normalized.value
    .split("_")
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join(" ");
});
</script>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  max-width: 100%;
  padding: 0.28rem 0.5rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.12);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small, 0.7rem);
  font-weight: 800;
  line-height: 1.2;
  text-align: center;
}

.pending,
.under_review,
.verified {
  background: rgba(245, 158, 11, 0.14);
  color: #b45309;
}

.needs_information,
.contained {
  background: rgba(37, 99, 235, 0.13);
  color: #2563eb;
}

.assigned {
  background: rgba(234, 179, 8, 0.14);
  color: #a16207;
}

.responding,
.on_scene {
  background: rgba(249, 115, 22, 0.14);
  color: #c2410c;
}

.resolved {
  background: rgba(22, 163, 74, 0.12);
  color: #15803d;
}

.rejected,
.cancelled {
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.duplicate {
  background: rgba(124, 58, 237, 0.12);
  color: #7c3aed;
}

.draft {
  background: rgba(100, 116, 139, 0.12);
  color: #64748b;
}
</style>
