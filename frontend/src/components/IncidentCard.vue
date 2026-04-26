<template>
  <div class="incident-card card animate-slide-in-up">
    <div class="card-header">
      <div class="incident-title">
        <h4>{{ incident.title }}</h4>
        <span
          :class="getStatusBadgeClass(incident.status)"
          class="animate-pulse"
          >{{ incident.status }}</span
        >
      </div>
    </div>

    <div class="card-body">
      <div class="incident-meta">
        <div class="meta-item">
          <MapPin class="icon-meta" />
          <span class="meta-label">Location:</span>
          <span class="meta-value">{{ incident.location }}</span>
        </div>
        <div class="meta-item">
          <Clock class="icon-meta" />
          <span class="meta-label">Reported:</span>
          <span class="meta-value">{{ formatDate(incident.created_at) }}</span>
        </div>
        <div v-if="incident.responder" class="meta-item">
          <Users class="icon-meta" />
          <span class="meta-label">Responder:</span>
          <span class="meta-value">{{ incident.responder }}</span>
        </div>
      </div>

      <div class="incident-description">
        <p>{{ truncateText(incident.description, 150) }}</p>
      </div>

      <div v-if="incident.photo" class="incident-photo">
        <img :src="incident.photo" :alt="incident.title" />
      </div>

      <div class="incident-stats">
        <div class="stat">
          <span class="stat-label">Responses</span>
          <span class="stat-value">{{ incident.responses_count || 0 }}</span>
        </div>
        <div class="stat">
          <span class="stat-label">Status</span>
          <span class="stat-value">{{ incident.status }}</span>
        </div>
      </div>
    </div>

    <div class="card-footer">
      <router-link
        :to="`/incident/${incident.id}`"
        class="btn btn-primary btn-sm"
      >
        View Details
      </router-link>
      <button
        v-if="canEdit"
        class="btn btn-secondary btn-sm"
        @click="$emit('edit')"
        title="Edit"
      >
        <Edit size="16" class="icon-btn" />Edit
      </button>
      <button
        v-if="canDelete"
        class="btn btn-danger btn-sm"
        @click="$emit('delete')"
        title="Delete"
      >
        <Trash2 size="16" class="icon-btn" />Delete
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";
import { MapPin, Clock, Users, Edit, Trash2 } from "lucide-vue-next";
import { useAuth } from "../composables/useAuth";
import { formatDate } from "../utils/helpers";

const props = defineProps({
  incident: {
    type: Object,
    required: true,
  },
  showActions: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(["edit", "delete"]);

const { user } = useAuth();

const canEdit = computed(() => {
  if (!props.showActions) return false;
  return (
    user.value?.id === props.incident.user_id || user.value?.role === "admin"
  );
});

const canDelete = computed(() => {
  if (!props.showActions) return false;
  return user.value?.role === "admin";
});

const getStatusBadgeClass = (status) => {
  return `badge badge-${status?.toLowerCase() || "pending"}`;
};

const truncateText = (text, length) => {
  return text?.length > length ? text.substring(0, length) + "..." : text;
};
</script>

<style scoped>
.incident-card {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.card-header {
  margin-bottom: 1rem;
}

.incident-title {
  display: flex;
  justify-content: space-between;
  align-items: start;
  gap: 1rem;
}

.incident-title h4 {
  flex: 1;
  margin: 0;
}

.badge {
  flex-shrink: 0;
}

.incident-meta {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.meta-item {
  display: flex;
  gap: 0.5rem;
  font-size: 0.875rem;
}

.meta-label {
  color: var(--text-tertiary);
  font-weight: 500;
}

.meta-value {
  color: var(--text-secondary);
}

.incident-description {
  margin-bottom: 1rem;
}

.incident-description p {
  margin: 0;
  font-size: 0.95rem;
}

.incident-photo {
  margin-bottom: 1rem;
  border-radius: var(--radius-md);
  overflow: hidden;
  max-height: 200px;
}

.incident-photo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.incident-stats {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  margin-bottom: 1rem;
  padding: 1rem;
  background-color: var(--bg-tertiary);
  border-radius: var(--radius-md);
}

.stat {
  text-align: center;
}

.stat-label {
  display: block;
  font-size: 0.75rem;
  text-transform: uppercase;
  color: var(--text-tertiary);
  margin-bottom: 0.25rem;
}

.stat-value {
  display: block;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--primary-color);
}

.card-footer {
  display: flex;
  gap: 0.5rem;
}

.card-footer button,
.card-footer a {
  flex: 1;
}

@media (max-width: 600px) {
  .incident-stats {
    grid-template-columns: 1fr;
  }

  .card-footer {
    flex-direction: column;
  }
}
</style>
