<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page-shell">
      <PageHeaderBar
        title="Station Assignments"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="header-btn secondary"
            type="button"
            :disabled="loading"
            @click="load"
          >
            <RefreshCw :size="16" :class="{ spinning: loading }" />
            <span>{{ loading ? "Refreshing" : "Refresh" }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="overview-card">
          <div class="overview-mark">
            <Siren :size="24" />
          </div>

          <div class="overview-copy">
            <span class="eyebrow">Municipal operations</span>
            <h1>Station readiness board</h1>
            <p>
              Review provincial assignments, accept your station dispatch, and
              deploy available trucks and personnel to the incident without
              delay.
            </p>
          </div>

          <span class="live-state">
            <span class="live-dot"></span>
            Live
          </span>
        </section>

        <section class="command-strip" aria-label="Station summary">
          <article class="stat-card">
            <span class="stat-icon danger">
              <Inbox :size="18" />
            </span>
            <div>
              <span>Awaiting decision</span>
              <strong>{{
                assignments.filter((a) => a.status === "assigned").length
              }}</strong>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon success">
              <CircleCheck :size="18" />
            </span>
            <div>
              <span>Accepted</span>
              <strong>{{
                assignments.filter((a) => a.status === "accepted").length
              }}</strong>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon amber">
              <Truck :size="18" />
            </span>
            <div>
              <span>Available trucks</span>
              <strong>{{ trucks.length }}</strong>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon blue">
              <Users :size="18" />
            </span>
            <div>
              <span>Available personnel</span>
              <strong>{{ personnel.length }}</strong>
            </div>
          </article>
        </section>

        <div class="workspace">
          <section class="panel queue-panel">
            <header class="panel-head">
              <div class="panel-title">
                <span class="panel-icon danger">
                  <Inbox :size="18" />
                </span>
                <div>
                  <span class="eyebrow">Municipal response queue</span>
                  <h2>Provincial assignments</h2>
                </div>
              </div>
            </header>

            <div class="queue-list">
              <template v-if="loading">
                <article
                  v-for="n in 5"
                  :key="n"
                  class="assignment-row skeleton-row"
                >
                  <span class="skeleton priority-skeleton"></span>
                  <div>
                    <span class="skeleton line title-skeleton"></span>
                    <span class="skeleton line meta-skeleton"></span>
                  </div>
                  <span class="skeleton badge-skeleton"></span>
                </article>
              </template>

              <template v-else>
                <button
                  v-for="assignment in assignments"
                  :key="assignment.id"
                  class="assignment-row"
                  :class="{ selected: selected?.id === assignment.id }"
                  type="button"
                  @click="open(assignment)"
                >
                  <span
                    class="priority-icon"
                    :class="assignment.incident.priority || 'medium'"
                  >
                    <Siren :size="18" />
                  </span>

                  <div class="assignment-copy">
                    <div class="assignment-headline">
                      <strong>{{ assignment.incident.incident_number }}</strong>
                      <span
                        class="priority-label"
                        :class="assignment.incident.priority || 'medium'"
                      >
                        {{
                          (
                            assignment.incident.priority || "medium"
                          ).toUpperCase()
                        }}
                      </span>
                    </div>
                    <span class="assignment-title">{{
                      assignment.incident.title
                    }}</span>
                    <small>
                      <span class="dot"></span>
                      {{
                        assignment.incident.barangay ||
                        assignment.incident.address ||
                        "Location pending"
                      }}
                    </small>
                  </div>

                  <StatusBadge :status="assignment.status" />
                </button>

                <div v-if="!assignments.length" class="empty-state">
                  <span class="empty-icon">
                    <Inbox :size="32" />
                  </span>
                  <h3>No station assignments</h3>
                  <p>
                    Provincial dispatch assignments will appear here once they
                    are issued.
                  </p>
                </div>
              </template>
            </div>
          </section>

          <section class="panel detail-panel">
            <template v-if="selected">
              <header class="detail-header">
                <div class="detail-title-wrap">
                  <span
                    class="detail-mark"
                    :class="selected.incident.priority || 'medium'"
                  >
                    <Siren :size="20" />
                  </span>
                  <div>
                    <span class="eyebrow">{{
                      selected.assignment_type.replaceAll("_", " ")
                    }}</span>
                    <h2>{{ selected.incident.incident_number }}</h2>
                    <p>{{ selected.incident.title }}</p>
                  </div>
                </div>

                <StatusBadge :status="selected.status" />
              </header>

              <div class="detail-content">
                <div class="detail-metadata">
                  <div class="detail-pill">
                    <span class="pill-label">Location</span>
                    <strong>{{
                      selected.incident.address ||
                      selected.incident.barangay ||
                      "Location pending"
                    }}</strong>
                  </div>
                  <div class="detail-pill">
                    <span class="pill-label">Priority</span>
                    <strong>{{
                      (selected.incident.priority || "medium").toUpperCase()
                    }}</strong>
                  </div>
                </div>

                <div v-if="selected.status === 'assigned'" class="decision-box">
                  <div class="guardrail">
                    <ShieldCheck :size="16" />
                    <span>
                      Confirm station readiness before accepting. Declines
                      require an operational reason so Provincial Operations can
                      immediately reassign.
                    </span>
                  </div>

                  <label class="field-group">
                    <span>Decline reason</span>
                    <textarea
                      v-model.trim="note"
                      rows="3"
                      placeholder="Resource shortage, conflicting response, maintenance, or coverage risk"
                    ></textarea>
                  </label>

                  <div class="action-row">
                    <button
                      class="secondary danger-btn"
                      type="button"
                      @click="askDecline"
                    >
                      <XCircle :size="16" />
                      Decline
                    </button>

                    <button class="primary" type="button" @click="askAccept">
                      <CircleCheck :size="16" />
                      Accept assignment
                    </button>
                  </div>
                </div>

                <div
                  v-else-if="selected.status === 'accepted'"
                  class="compose-box"
                >
                  <div class="guardrail">
                    <ShieldCheck :size="16" />
                    <span>
                      Only available resources from this station are shown. The
                      response commander must be selected from the chosen
                      personnel.
                    </span>
                  </div>

                  <section class="resource-group">
                    <div class="section-header">
                      <h3>Fire truck(s)</h3>
                    </div>

                    <label
                      v-for="truck in trucks"
                      :key="truck.id"
                      class="choice-item"
                    >
                      <input
                        v-model="truckIds"
                        type="checkbox"
                        :value="truck.id"
                      />
                      <div class="choice-body">
                        <span class="choice-icon">
                          <Truck :size="17" />
                        </span>
                        <div>
                          <strong
                            >{{ truck.unit_code }} · {{ truck.name }}</strong
                          >
                          <small
                            >{{ truck.type.replaceAll("_", " ") }} ·
                            {{ truck.water_capacity_liters || "—" }} L</small
                          >
                        </div>
                      </div>
                    </label>

                    <p v-if="!trucks.length" class="muted-copy">
                      No available fire trucks are recorded for this station.
                    </p>
                  </section>

                  <section class="resource-group">
                    <div class="section-header">
                      <h3>Responders</h3>
                    </div>

                    <label
                      v-for="person in personnel"
                      :key="person.id"
                      class="choice-item"
                    >
                      <input
                        v-model="personnelIds"
                        type="checkbox"
                        :value="person.id"
                      />
                      <span class="avatar-badge">{{
                        initials(person.name)
                      }}</span>
                      <div class="choice-body compact">
                        <div>
                          <strong>{{ person.rank }} {{ person.name }}</strong>
                          <small>{{
                            person.position || "BFP Personnel"
                          }}</small>
                        </div>
                      </div>
                    </label>

                    <p v-if="!personnel.length" class="muted-copy">
                      No personnel are currently marked available.
                    </p>
                  </section>

                  <label class="field-group">
                    <span>Response commander</span>
                    <select v-model.number="commanderId">
                      <option :value="0">Select from chosen personnel</option>
                      <option
                        v-for="person in chosenPersonnel"
                        :key="person.id"
                        :value="person.id"
                      >
                        {{ person.rank }} {{ person.name }}
                      </option>
                    </select>
                  </label>

                  <label class="field-group">
                    <span>Deployment note</span>
                    <textarea
                      v-model.trim="note"
                      rows="3"
                      placeholder="Equipment, route, water support, or response instruction"
                    ></textarea>
                  </label>

                  <button
                    class="primary deploy-btn"
                    type="button"
                    :disabled="!canDeploy"
                    @click="askDeploy"
                  >
                    <Send :size="16" />
                    Deploy response team
                  </button>
                </div>

                <div v-else class="deployed-box">
                  <span class="success-mark">
                    <CircleCheck :size="38" />
                  </span>
                  <h3>Response team deployed</h3>
                  <p>
                    {{ selected.personnel_ids.length }} personnel and
                    {{ selected.truck_ids.length }} truck(s) are recorded for
                    this station.
                  </p>
                  <RouterLink :to="`/admin/incidents/${selected.incident.id}`">
                    Open incident operations
                    <ChevronRight :size="16" />
                  </RouterLink>
                </div>
              </div>
            </template>

            <div v-else class="empty-state large-empty">
              <span class="empty-icon">
                <MousePointerClick :size="30" />
              </span>
              <h3>Select an assignment</h3>
              <p>
                Review the incident, accept or decline it, then compose the
                station response.
              </p>
            </div>
          </section>
        </div>
      </main>

      <ConfirmationModal
        v-model="confirm.open"
        :variant="confirm.variant"
        :title="confirm.title"
        :description="confirm.description"
        :confirm-text="confirm.confirmText"
        :require-text="confirm.requireText"
        :loading="busy"
        :close-on-confirm="false"
        @confirm="runConfirm"
      />

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { RouterLink } from "vue-router";
import {
  ChevronRight,
  CircleCheck,
  Inbox,
  MousePointerClick,
  RefreshCw,
  Send,
  ShieldCheck,
  Siren,
  Truck,
  Users,
  XCircle,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useTheme } from "../composables/useTheme";
import { firstApiError } from "../utils/incidentUi";
import {
  acceptStationAssignment,
  composeStationResponse,
  declineStationAssignment,
  fetchStationAssignments,
} from "../services/operations";
import "../styles/bfpTypography.css";

const { theme, toggleTheme } = useTheme();
const assignments = ref([]);
const trucks = ref([]);
const personnel = ref([]);
const selected = ref(null);
const truckIds = ref([]);
const personnelIds = ref([]);
const commanderId = ref(0);
const note = ref("");
const loading = ref(true);
const busy = ref(false);

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});
const confirm = reactive({
  open: false,
  variant: "warning",
  title: "",
  description: "",
  confirmText: "Confirm",
  requireText: "",
  action: null,
});

const chosenPersonnel = computed(() =>
  personnel.value.filter((person) => personnelIds.value.includes(person.id)),
);

const canDeploy = computed(
  () =>
    truckIds.value.length &&
    personnelIds.value.length &&
    personnelIds.value.includes(commanderId.value),
);

function initials(name) {
  return String(name || "BFP")
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase();
}

function notify(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}

function ask(config) {
  Object.assign(confirm, {
    open: true,
    variant: config.variant || "warning",
    title: config.title,
    description: config.description,
    confirmText: config.confirmText,
    requireText: config.requireText || "",
    action: config.action,
  });
}

async function load() {
  loading.value = true;

  try {
    const data = await fetchStationAssignments();
    assignments.value = data.assignments || [];
    trucks.value = data.available_trucks || [];
    personnel.value = data.available_personnel || [];

    if (selected.value) {
      selected.value =
        assignments.value.find(
          (assignment) => assignment.id === selected.value.id,
        ) || null;
    }
  } catch (error) {
    notify(
      "error",
      "Unable to load station assignments",
      firstApiError(error, "Assignments could not be loaded."),
    );
  } finally {
    loading.value = false;
  }
}

function open(item) {
  selected.value = item;
  truckIds.value = [...(item.truck_ids || [])];
  personnelIds.value = [...(item.personnel_ids || [])];
  commanderId.value = item.commander_id || 0;
  note.value = "";
}

function askAccept() {
  ask({
    variant: "primary",
    title: "Accept this station assignment?",
    description:
      "After acceptance, select the actual trucks, responders, and response commander.",
    confirmText: "Accept Assignment",
    action: async () => {
      const data = await acceptStationAssignment(selected.value.id);
      notify("success", "Assignment accepted", data.message);
      await load();
    },
  });
}

function askDecline() {
  if (note.value.length < 5) {
    return notify(
      "warning",
      "Reason required",
      "Enter a clear operational reason before declining.",
    );
  }

  ask({
    variant: "danger",
    title: "Decline this assignment?",
    description:
      "Provincial Operations will see the reason and can immediately coordinate another station.",
    confirmText: "Decline Assignment",
    requireText: "DECLINE",
    action: async () => {
      const data = await declineStationAssignment(
        selected.value.id,
        note.value,
      );
      notify("success", "Assignment declined", data.message);
      selected.value = null;
      await load();
    },
  });
}

function askDeploy() {
  ask({
    variant: "primary",
    title: "Deploy this response team?",
    description: `This assigns ${personnelIds.value.length} responder(s) and ${truckIds.value.length} truck(s) to the official incident.`,
    confirmText: "Deploy Team",
    requireText: "DEPLOY",
    action: async () => {
      const data = await composeStationResponse(selected.value.id, {
        truck_ids: truckIds.value,
        personnel_ids: personnelIds.value,
        commander_id: commanderId.value,
        notes: note.value || undefined,
      });
      notify("success", "Response team deployed", data.message);
      await load();
    },
  });
}

async function runConfirm({ close }) {
  busy.value = true;

  try {
    await confirm.action?.();
    close();
  } catch (error) {
    notify(
      "error",
      "Action failed",
      firstApiError(error, "The station response could not be updated."),
    );
  } finally {
    busy.value = false;
  }
}

onMounted(load);
</script>

<style scoped>
.page-shell {
  min-height: 100vh;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.content {
  width: min(1500px, 100%);
  margin: 0 auto;
  padding: 1.4rem 1.25rem 2rem;
}

.eyebrow {
  display: inline-block;
  font-size: 0.7rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--text-secondary);
  font-weight: 700;
}

.overview-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.2rem 1.2rem 1.2rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 18px;
  background: linear-gradient(
    135deg,
    rgba(230, 57, 70, 0.08),
    rgba(15, 23, 42, 0.02)
  );
  box-shadow: 0 14px 28px rgba(15, 23, 42, 0.04);
}

.overview-mark {
  width: 56px;
  height: 56px;
  display: grid;
  place-items: center;
  border-radius: 16px;
  background: rgba(230, 57, 70, 0.12);
  color: #e63946;
}

.overview-copy {
  flex: 1;
  min-width: 0;
}

.overview-copy h1 {
  margin: 0.2rem 0 0.35rem;
  font-size: clamp(1.6rem, 2vw, 2.2rem);
  line-height: 1.15;
}

.overview-copy p {
  margin: 0;
  max-width: 820px;
  color: var(--text-secondary);
  font-size: 0.95rem;
  line-height: 1.6;
}

.live-state {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0.8rem;
  border-radius: 999px;
  border: 1px solid rgba(34, 197, 94, 0.22);
  background: rgba(34, 197, 94, 0.08);
  color: #15803d;
  font-size: 0.78rem;
  font-weight: 700;
}

.live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: currentColor;
  box-shadow: 0 0 0 6px rgba(34, 197, 94, 0.12);
}

.command-strip {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.8rem;
  margin-top: 1rem;
}

.stat-card {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  padding: 0.9rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 14px;
  background: var(--bg-secondary);
  box-shadow: 0 12px 22px rgba(15, 23, 42, 0.02);
}

.stat-icon {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border-radius: 12px;
}

.stat-icon.danger {
  background: rgba(230, 57, 70, 0.12);
  color: #e63946;
}

.stat-icon.success {
  background: rgba(34, 197, 94, 0.1);
  color: #15803d;
}

.stat-icon.amber {
  background: rgba(245, 158, 11, 0.14);
  color: #b45309;
}

.stat-icon.blue {
  background: rgba(59, 130, 246, 0.12);
  color: #1d4ed8;
}

.stat-card div {
  display: grid;
  gap: 0.2rem;
}

.stat-card span {
  color: var(--text-secondary);
  font-size: 0.72rem;
}

.stat-card strong {
  font-size: 1.5rem;
  line-height: 1.1;
}

.workspace {
  display: grid;
  grid-template-columns: minmax(360px, 440px) minmax(0, 1fr);
  gap: 1rem;
  margin-top: 1rem;
  align-items: start;
}

.panel {
  border: 1px solid var(--border-light);
  border-radius: 18px;
  background: var(--bg-secondary);
  box-shadow: 0 14px 24px rgba(15, 23, 42, 0.02);
  overflow: hidden;
}

.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1rem 0.85rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title {
  display: flex;
  align-items: flex-start;
  gap: 0.8rem;
}

.panel-icon {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 12px;
}

.panel-icon.danger {
  background: rgba(230, 57, 70, 0.1);
  color: #e63946;
}

.panel-title h2 {
  margin: 0.15rem 0 0;
  font-size: 1.08rem;
}

.queue-list {
  display: grid;
  padding: 0.65rem;
  gap: 0.6rem;
}

.assignment-row {
  width: 100%;
  display: grid;
  grid-template-columns: 42px minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.8rem;
  padding: 0.8rem 0.7rem;
  border: 1px solid transparent;
  border-radius: 14px;
  background: transparent;
  text-align: left;
  color: inherit;
  cursor: pointer;
  transition: all 0.2s ease;
}

.assignment-row:hover,
.assignment-row.selected {
  background: rgba(230, 57, 70, 0.04);
  border-color: rgba(230, 57, 70, 0.12);
}

.priority-icon,
.detail-mark {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  border-radius: 12px;
  background: rgba(230, 57, 70, 0.1);
  color: #e63946;
}

.priority-icon.low,
.detail-mark.low {
  background: rgba(59, 130, 246, 0.1);
  color: #1d4ed8;
}

.priority-icon.medium,
.detail-mark.medium {
  background: rgba(245, 158, 11, 0.12);
  color: #b45309;
}

.priority-icon.high,
.detail-mark.high {
  background: rgba(230, 57, 70, 0.12);
  color: #b91c1c;
}

.priority-icon.critical,
.detail-mark.critical {
  background: rgba(127, 29, 29, 0.12);
  color: #7f1d1d;
}

.assignment-copy {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.assignment-headline {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  min-width: 0;
}

.assignment-headline strong {
  font-size: 0.9rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.priority-label {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  padding: 0.2rem 0.46rem;
  font-size: 0.58rem;
  font-weight: 800;
  letter-spacing: 0.04em;
  background: rgba(15, 23, 42, 0.06);
  color: var(--text-primary);
}

.priority-label.low {
  background: rgba(59, 130, 246, 0.12);
  color: #1d4ed8;
}

.priority-label.medium {
  background: rgba(245, 158, 11, 0.12);
  color: #b45309;
}

.priority-label.high {
  background: rgba(230, 57, 70, 0.12);
  color: #b91c1c;
}

.priority-label.critical {
  background: rgba(127, 29, 29, 0.14);
  color: #7f1d1d;
}

.assignment-title {
  font-weight: 700;
  line-height: 1.3;
}

.assignment-copy small {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  color: var(--text-secondary);
  font-size: 0.7rem;
}

.dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: rgba(148, 163, 184, 0.9);
}

.detail-panel {
  min-height: 620px;
}

.detail-header {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  align-items: flex-start;
  padding: 1rem 1rem 0.9rem;
  border-bottom: 1px solid var(--border-light);
}

.detail-title-wrap {
  display: flex;
  align-items: flex-start;
  gap: 0.9rem;
  min-width: 0;
}

.detail-mark {
  width: 52px;
  height: 52px;
}

.detail-title-wrap h2 {
  margin: 0.15rem 0;
  font-size: 1.5rem;
}

.detail-title-wrap p {
  margin: 0;
  color: var(--text-secondary);
}

.detail-content {
  padding: 1rem;
  display: grid;
  gap: 1rem;
}

.detail-metadata {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
}

.detail-pill {
  display: grid;
  gap: 0.4rem;
  padding: 0.8rem 0.9rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
}

.pill-label {
  font-size: 0.7rem;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.06em;
}

.decision-box,
.compose-box,
.deployed-box {
  display: grid;
  gap: 1rem;
  padding: 1rem;
  border-radius: 16px;
  border: 1px solid var(--border-light);
  background: rgba(15, 23, 42, 0.015);
}

.guardrail {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  padding: 0.8rem 0.9rem;
  border-radius: 12px;
  border: 1px solid rgba(59, 130, 246, 0.12);
  background: rgba(59, 130, 246, 0.04);
  color: var(--text-primary);
  font-size: 0.84rem;
  line-height: 1.5;
}

.field-group {
  display: grid;
  gap: 0.45rem;
}

.field-group span {
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--text-secondary);
}

.field-group textarea,
.field-group select {
  width: 100%;
  padding: 0.8rem 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  resize: vertical;
}

.action-row {
  display: flex;
  justify-content: flex-end;
  gap: 0.7rem;
  flex-wrap: wrap;
}

.primary,
.secondary,
.header-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.72rem 1rem;
  border-radius: 10px;
  border: 1px solid transparent;
  font-weight: 800;
  cursor: pointer;
  transition:
    transform 0.15s ease,
    opacity 0.15s ease;
}

.primary {
  background: linear-gradient(135deg, #e63946, #d72638);
  border-color: #e63946;
  color: #fff;
}

.secondary {
  background: rgba(239, 68, 68, 0.08);
  border-color: rgba(239, 68, 68, 0.2);
  color: #b91c1c;
}

.header-btn {
  border-color: var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.primary:hover,
.secondary:hover,
.header-btn:hover,
.assignment-row:hover {
  transform: translateY(-1px);
}

.resource-group {
  display: grid;
  gap: 0.7rem;
}

.section-header h3 {
  margin: 0;
  font-size: 0.98rem;
}

.choice-item {
  display: grid;
  grid-template-columns: 18px minmax(0, 1fr);
  align-items: center;
  gap: 0.7rem;
  padding: 0.75rem 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
}

.choice-item input {
  accent-color: #e63946;
}

.choice-body {
  display: flex;
  align-items: center;
  gap: 0.7rem;
}

.choice-icon {
  width: 34px;
  height: 34px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: rgba(230, 57, 70, 0.08);
  color: #e63946;
}

.choice-body strong,
.choice-body small {
  display: block;
}

.choice-body small {
  color: var(--text-secondary);
  font-size: 0.7rem;
}

.avatar-badge {
  display: grid;
  place-items: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ef4444, #f59e0b);
  color: white;
  font-size: 0.68rem;
  font-weight: 800;
}

.muted-copy {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.8rem;
}

.deploy-btn {
  width: fit-content;
  margin-top: 0.2rem;
}

.success-mark {
  width: 72px;
  height: 72px;
  display: grid;
  place-items: center;
  margin: 0 auto;
  border-radius: 20px;
  background: rgba(34, 197, 94, 0.12);
  color: #15803d;
}

.deployed-box {
  text-align: center;
  padding: 1.5rem 1rem;
}

.deployed-box h3 {
  margin: 0;
  font-size: 1.2rem;
}

.deployed-box p {
  margin: 0;
  color: var(--text-secondary);
}

.deployed-box a {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  color: #e63946;
  font-weight: 700;
  text-decoration: none;
}

.empty-state {
  display: grid;
  place-items: center;
  text-align: center;
  gap: 0.5rem;
  min-height: 220px;
  padding: 1.5rem 1rem;
  color: var(--text-secondary);
}

.empty-icon {
  width: 64px;
  height: 64px;
  display: grid;
  place-items: center;
  border-radius: 18px;
  background: rgba(148, 163, 184, 0.08);
  color: var(--text-secondary);
}

.empty-state h3 {
  margin: 0;
  color: var(--text-primary);
}

.large-empty {
  min-height: 100%;
}

.skeleton-row {
  display: grid;
  grid-template-columns: 42px minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.8rem;
  padding: 0.8rem 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 14px;
}

.skeleton {
  display: block;
  position: relative;
  overflow: hidden;
  border-radius: 10px;
  background: linear-gradient(
    90deg,
    rgba(148, 163, 184, 0.18),
    rgba(203, 213, 225, 0.32),
    rgba(148, 163, 184, 0.18)
  );
  background-size: 200% 100%;
  animation: shimmer 1.2s linear infinite;
}

.priority-skeleton,
.badge-skeleton {
  width: 42px;
  height: 42px;
  border-radius: 12px;
}

.line {
  display: block;
  height: 11px;
  border-radius: 8px;
}

.title-skeleton {
  width: 100%;
  max-width: 210px;
}

.meta-skeleton {
  width: 90%;
  margin-top: 0.35rem;
}

@keyframes shimmer {
  0% {
    background-position: 200% 0;
  }
  100% {
    background-position: -200% 0;
  }
}

@media (max-width: 980px) {
  .workspace {
    grid-template-columns: 1fr;
  }

  .command-strip {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .content {
    padding: 1rem 0.8rem 1.5rem;
  }

  .overview-card {
    flex-direction: column;
    align-items: flex-start;
  }

  .command-strip {
    grid-template-columns: 1fr;
  }

  .detail-metadata {
    grid-template-columns: 1fr;
  }

  .detail-header {
    flex-direction: column;
  }

  .action-row {
    justify-content: stretch;
  }

  .action-row > button,
  .deploy-btn {
    flex: 1 1 100%;
  }
}
</style>
