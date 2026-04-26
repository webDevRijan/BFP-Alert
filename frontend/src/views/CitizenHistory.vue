<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="History"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="history-header">
          <div>
            <h2 class="page-title">Incident History</h2>
            <!-- ✅ fixed typo: removed "andz" -->
            <p class="page-subtitle">
              Track the progress of your submitted reports.
            </p>
          </div>

          <div class="history-meta">
            <span class="meta-pill">{{ historyEvents.length }} events</span>
          </div>
        </div>

        <div class="timeline">
          <div
            class="timeline-row"
            v-for="event in historyEvents"
            :key="event.id"
          >
            <div class="spine">
              <div class="marker" :class="event.type">
                <!-- ✅ lucide icon marker -->
                <component
                  :is="getMarkerIcon(event.type)"
                  class="marker-icon"
                  :size="18"
                  stroke-width="2.2"
                />
              </div>
              <div class="line" v-if="!isLast(event.id)"></div>
            </div>

            <div class="event-card">
              <div class="event-top">
                <div class="event-title-wrap">
                  <h3 class="event-title">{{ event.title }}</h3>
                  <span class="badge" :class="event.type">
                    {{ formatType(event.type) }}
                  </span>
                </div>

                <p class="event-date">{{ formatDate(event.date) }}</p>
              </div>

              <p class="event-description">{{ event.description }}</p>
            </div>
          </div>
        </div>

        <div class="empty-state" v-if="historyEvents.length === 0">
          <!-- ✅ lucide empty icon -->
          <ClipboardList :size="40" stroke-width="1.8" class="empty-icon" />
          <h3>No history yet</h3>
          <p>Your submitted incident updates will appear here.</p>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";

/**
 * ✅ Lucide Icons (lucide-vue-next)
 * Install: npm i lucide-vue-next
 */
import { CheckCircle2, Truck, FileText, ClipboardList } from "lucide-vue-next";

const theme = ref("light");

const historyEvents = ref([
  {
    id: 1,
    title: "Report Resolved",
    type: "resolved",
    date: "2026-02-15T14:30:00",
    description:
      "Your report about the structure fire has been marked as resolved.",
  },
  {
    id: 2,
    title: "Responders On The Way",
    type: "responding",
    date: "2026-02-15T10:45:00",
    description: "Fire trucks dispatched to your reported location.",
  },
  {
    id: 3,
    title: "Report Received",
    type: "submitted",
    date: "2026-02-15T10:30:00",
    description: "Your incident report has been successfully submitted.",
  },
  {
    id: 4,
    title: "Report Resolved",
    type: "resolved",
    date: "2026-02-14T18:15:00",
    description: "Previous vehicle fire report marked as resolved.",
  },
  {
    id: 5,
    title: "Report Received",
    type: "submitted",
    date: "2026-02-14T15:45:00",
    description: "Car fire incident report submitted.",
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatDate = (dateString) => {
  const date = new Date(dateString);
  return date.toLocaleDateString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
};

const formatType = (type) => {
  if (type === "resolved") return "Resolved";
  if (type === "responding") return "Responding";
  return "Submitted";
};

/**
 * ✅ Return a lucide component (not text/emoji)
 */
const getMarkerIcon = (type) => {
  if (type === "resolved") return CheckCircle2;
  if (type === "responding") return Truck;
  return FileText;
};

const isLast = (id) => {
  const ids = historyEvents.value.map((e) => e.id);
  return id === ids[ids.length - 1];
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.citizen-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background: var(--bg-primary);
  overflow-y: auto;
}

.page-content {
  flex: 1;
  padding: 2rem;
  max-width: 920px;
  margin: 0 auto;
  width: 100%;
}

.history-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.page-title {
  margin: 0;
  font-size: 1.4rem;
  font-weight: 700;
  color: var(--text-primary);
  letter-spacing: -0.02em;
}

.page-subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
  line-height: 1.4;
}

.history-meta {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.meta-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.45rem 0.7rem;
  border-radius: 999px;
  font-size: 0.85rem;
  color: var(--text-primary);
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
}

/* Timeline layout */
.timeline {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.timeline-row {
  display: grid;
  grid-template-columns: 56px 1fr;
  gap: 1rem;
  align-items: start;
}

.spine {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding-top: 0.25rem;
}

.line {
  width: 2px;
  flex: 1;
  margin-top: 0.5rem;
  background: var(--border-light);
  border-radius: 2px;
  min-height: 40px;
}

.marker {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
}

/* ✅ lucide icon base */
.marker-icon {
  color: var(--text-primary);
}

/* ✅ Type-colored icons */
.marker.resolved .marker-icon {
  color: #4caf50;
}

.marker.responding .marker-icon {
  color: #2196f3;
}

.marker.submitted .marker-icon {
  color: #ff9800;
}

/* Marker type styles */
.marker.resolved {
  border-color: rgba(76, 175, 80, 0.45);
  background: rgba(76, 175, 80, 0.12);
}

.marker.responding {
  border-color: rgba(33, 150, 243, 0.45);
  background: rgba(33, 150, 243, 0.12);
}

.marker.submitted {
  border-color: rgba(255, 152, 0, 0.45);
  background: rgba(255, 152, 0, 0.12);
}

/* Event card */
.event-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 16px;
  padding: 1rem 1.05rem;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
  transition:
    transform 0.18s ease,
    box-shadow 0.18s ease,
    border-color 0.18s ease;
}

.event-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 14px 30px rgba(0, 0, 0, 0.09);
  border-color: rgba(120, 120, 120, 0.25);
}

.event-top {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.event-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.event-title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--text-primary);
}

.event-date {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: 0.86rem;
  white-space: nowrap;
}

.event-description {
  margin: 0.75rem 0 0;
  color: var(--text-primary);
  font-size: 0.95rem;
  line-height: 1.55;
}

/* Badges */
.badge {
  display: inline-flex;
  align-items: center;
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 700;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.badge.resolved {
  border-color: rgba(76, 175, 80, 0.35);
  background: rgba(76, 175, 80, 0.1);
}

.badge.responding {
  border-color: rgba(33, 150, 243, 0.35);
  background: rgba(33, 150, 243, 0.1);
}

.badge.submitted {
  border-color: rgba(255, 152, 0, 0.35);
  background: rgba(255, 152, 0, 0.1);
}

/* Empty state */
.empty-state {
  margin-top: 2rem;
  text-align: center;
  padding: 2.25rem 1rem;
  border-radius: 16px;
  border: 1px dashed var(--border-light);
  background: var(--bg-secondary);
}

/* ✅ lucide empty icon */
.empty-icon {
  color: var(--text-secondary);
  margin-bottom: 0.5rem;
}

.empty-state h3 {
  margin: 0.25rem 0;
  color: var(--text-primary);
}

.empty-state p {
  margin: 0;
  color: var(--text-secondary);
}

/* Responsive */
@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .timeline-row {
    grid-template-columns: 50px 1fr;
    gap: 0.75rem;
  }

  .marker {
    width: 38px;
    height: 38px;
    border-radius: 12px;
  }

  .event-card {
    border-radius: 14px;
    padding: 0.9rem;
  }
}

@media (max-width: 480px) {
  .history-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .event-date {
    white-space: normal;
  }
}
</style>
