<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar
        title="Incident Command"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="back action-btn"
            type="button"
            @click="router.back()"
          >
            <ArrowLeft :size="16" />
            Incidents
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <!--
          Initial loading keeps the real page structure, labels, section titles,
          icons, and controls visible. Only unresolved incident values are
          replaced by element-shaped skeletons.
        -->
        <template v-if="incidentLoading && !incident">
          <section class="hero">
            <div class="hero-main">
              <span class="hero-icon tone-red">
                <Flame :size="22" />
              </span>

              <div class="hero-copy">
                <span class="eyebrow">Official incident</span>
                <span class="skeleton skeleton-ref"></span>
                <span class="skeleton skeleton-title"></span>
                <span class="skeleton skeleton-location"></span>
              </div>
            </div>

            <div class="hero-state">
              <span class="skeleton skeleton-status"></span>
              <span class="skeleton skeleton-priority"></span>
            </div>
          </section>

          <section class="summary-grid" aria-label="Loading incident summary">
            <article
              v-for="item in loadingSummaryCards"
              :key="item.label"
              class="summary-card"
            >
              <span class="summary-icon" :class="item.tone">
                <component :is="item.icon" :size="19" />
              </span>
              <div>
                <span class="summary-label">{{ item.label }}</span>
                <span class="skeleton skeleton-summary-value"></span>
                <small>{{ item.help }}</small>
              </div>
            </article>
          </section>

          <div class="command-layout">
            <div class="main-column">
              <section v-if="isBfpAdmin" class="card assignment-card">
                <SectionTitle
                  eyebrow="Dispatch coordination"
                  title="Personnel assignment"
                  :icon="UsersRound"
                  tone="blue"
                />

                <div class="assignment-toolbar">
                  <label class="field">
                    <span>Responding station</span>
                    <span class="skeleton skeleton-control"></span>
                  </label>

                  <label class="field">
                    <span>Find personnel</span>
                    <span class="skeleton skeleton-control"></span>
                  </label>
                </div>

                <div class="personnel-grid">
                  <article
                    v-for="n in 4"
                    :key="`personnel-loading-${n}`"
                    class="personnel-card personnel-loading-card"
                  >
                    <span class="summary-icon tone-blue">
                      <UserRound :size="18" />
                    </span>
                    <div class="personnel-copy">
                      <span class="skeleton skeleton-person-name"></span>
                      <span class="skeleton skeleton-person-meta"></span>
                    </div>
                  </article>
                </div>
              </section>

              <section class="card map-card">
                <SectionTitle
                  eyebrow="GIS operations"
                  title="Exact operational map"
                  :icon="MapPinned"
                  tone="red"
                />
                <div class="skeleton skeleton-map"></div>
              </section>

              <section class="card timeline-card">
                <TimelineHeader
                  :count="null"
                  loading
                />

                <div class="timeline">
                  <div
                    v-for="n in 3"
                    :key="`timeline-loading-${n}`"
                    class="timeline-row"
                  >
                    <div class="spine">
                      <div class="timeline-marker loading-marker">
                        <span class="skeleton skeleton-marker"></span>
                      </div>
                      <div v-if="n < 3" class="timeline-line"></div>
                    </div>

                    <article class="timeline-event-card">
                      <div class="event-top">
                        <div class="event-title-wrap loading-event-title">
                          <span class="skeleton skeleton-event-title"></span>
                          <span class="skeleton skeleton-event-badge"></span>
                        </div>
                        <span class="skeleton skeleton-event-time"></span>
                      </div>
                      <span class="skeleton skeleton-event-copy"></span>
                      <span class="skeleton skeleton-event-copy short"></span>
                    </article>
                  </div>
                </div>
              </section>

              <section class="card reports-card">
                <SectionTitle
                  eyebrow="Source records"
                  title="Linked reports"
                  :icon="FileText"
                  tone="purple"
                >
                  <template #aside>
                    <span class="skeleton skeleton-count"></span>
                  </template>
                </SectionTitle>

                <div class="linked-list">
                  <div
                    v-for="n in 2"
                    :key="`linked-loading-${n}`"
                    class="linked linked-loading"
                  >
                    <span class="summary-icon tone-purple">
                      <FileText :size="17" />
                    </span>
                    <div class="linked-copy">
                      <span class="skeleton skeleton-linked-ref"></span>
                      <span class="skeleton skeleton-linked-title"></span>
                    </div>
                    <span class="skeleton skeleton-status"></span>
                  </div>
                </div>
              </section>
            </div>

            <aside class="command-aside">
              <section class="card response-card sticky-response">
                <SectionTitle
                  eyebrow="Operational control"
                  title="Response control"
                  :icon="Radio"
                  tone="orange"
                />

                <div class="response-facts">
                  <article>
                    <span class="fact-icon tone-blue">
                      <Building2 :size="16" />
                    </span>
                    <div>
                      <span>Station</span>
                      <span class="skeleton skeleton-fact"></span>
                    </div>
                  </article>

                  <article>
                    <span class="fact-icon tone-purple">
                      <UserRoundCog :size="16" />
                    </span>
                    <div>
                      <span>Commander</span>
                      <span class="skeleton skeleton-fact"></span>
                    </div>
                  </article>

                  <article>
                    <span class="fact-icon tone-green">
                      <ShieldCheck :size="16" />
                    </span>
                    <div>
                      <span>Verified</span>
                      <span class="skeleton skeleton-fact"></span>
                    </div>
                  </article>
                </div>

                <div class="status-control">
                  <div class="status-control-head">
                    <strong>Update response status</strong>
                    <span class="skeleton skeleton-small-pill"></span>
                  </div>

                  <div class="status-actions">
                    <span
                      v-for="n in 3"
                      :key="`action-loading-${n}`"
                      class="skeleton skeleton-action"
                    ></span>
                  </div>
                </div>
              </section>
            </aside>
          </div>
        </template>

        <template v-else-if="incident">
          <section class="hero">
            <div class="hero-main">
              <span class="hero-icon tone-red">
                <Flame :size="22" />
              </span>

              <div class="hero-copy">
                <span class="eyebrow">Official incident</span>
                <span class="ref">{{ incident.incident_number }}</span>
                <h2>{{ incident.title }}</h2>
                <p>
                  <MapPin :size="14" />
                  {{
                    incident.location?.address ||
                    incident.location?.barangay ||
                    "Incident location"
                  }}
                </p>
              </div>
            </div>

            <div class="hero-state">
              <StatusBadge :status="incident.status" />
              <span class="priority-pill" :class="priorityTone(incident.priority)">
                <Siren :size="13" />
                {{ formatPriority(incident.priority) }} priority
              </span>
            </div>
          </section>

          <!-- CitizenHistory-inspired summary cards with compact colored icons. -->
          <section class="summary-grid">
            <article class="summary-card">
              <span class="summary-icon" :class="statusTone(incident.status)">
                <component :is="timelineIcon({ status: incident.status })" :size="19" />
              </span>
              <div>
                <span class="summary-label">Response status</span>
                <strong>{{ statusLabel(incident.status) }}</strong>
                <small>Current official state</small>
              </div>
            </article>

            <article class="summary-card">
              <span class="summary-icon tone-red">
                <Siren :size="19" />
              </span>
              <div>
                <span class="summary-label">Priority</span>
                <strong>{{ formatPriority(incident.priority) }}</strong>
                <small>{{ formatPriority(incident.severity || incident.priority) }} severity</small>
              </div>
            </article>

            <article class="summary-card">
              <span class="summary-icon tone-blue">
                <Building2 :size="19" />
              </span>
              <div>
                <span class="summary-label">Responding station</span>
                <strong>{{ incident.station?.name || "Not assigned" }}</strong>
                <small>Current station assignment</small>
              </div>
            </article>

            <article class="summary-card">
              <span class="summary-icon tone-purple">
                <UsersRound :size="19" />
              </span>
              <div>
                <span class="summary-label">Assigned personnel</span>
                <strong>{{ assignedPersonnel.length }}</strong>
                <small>
                  {{
                    assignedPersonnel.length === 1
                      ? "Responder assigned"
                      : "Responders assigned"
                  }}
                </small>
              </div>
            </article>
          </section>

          <div class="command-layout">
            <div class="main-column">
              <!--
                Personnel assignment now lives in the LEFT / MAIN column.
                It can no longer be covered by the sticky Response control card.
              -->
              <section v-if="isBfpAdmin" class="card assignment-card">
                <SectionTitle
                  eyebrow="Dispatch coordination"
                  title="Personnel assignment"
                  :icon="UsersRound"
                  tone="blue"
                >
                  <template #aside>
                    <span class="selection-pill">
                      {{ assignment.user_ids.length }}
                      selected
                    </span>
                  </template>
                </SectionTitle>

                <div v-if="assignedPersonnel.length" class="current-assignment">
                  <div class="current-assignment-head">
                    <span>
                      <UserRoundCheck :size="16" />
                      Currently assigned
                    </span>
                    <small>
                      {{ assignedPersonnel.length }}
                      {{
                        assignedPersonnel.length === 1
                          ? "person"
                          : "people"
                      }}
                    </small>
                  </div>

                  <div class="assigned-chips">
                    <span
                      v-for="person in assignedPersonnel"
                      :key="`assigned-${person.id || person.name}`"
                    >
                      <UserRound :size="13" />
                      {{ person.name }}
                    </span>
                  </div>
                </div>

                <template v-if="directoryLoading">
                  <div class="assignment-toolbar">
                    <label class="field">
                      <span>Responding station</span>
                      <span class="skeleton skeleton-control"></span>
                    </label>

                    <label class="field">
                      <span>Find personnel</span>
                      <span class="skeleton skeleton-control"></span>
                    </label>
                  </div>

                  <div class="personnel-grid">
                    <article
                      v-for="n in 4"
                      :key="`directory-loading-${n}`"
                      class="personnel-card personnel-loading-card"
                    >
                      <span class="summary-icon tone-blue">
                        <UserRound :size="18" />
                      </span>
                      <div class="personnel-copy">
                        <span class="skeleton skeleton-person-name"></span>
                        <span class="skeleton skeleton-person-meta"></span>
                      </div>
                    </article>
                  </div>
                </template>

                <template v-else-if="directoryError">
                  <div class="directory-error">
                    <CircleAlert :size="22" />
                    <div>
                      <strong>Personnel directory unavailable</strong>
                      <p>{{ directoryError }}</p>
                    </div>
                    <button class="secondary compact" type="button" @click="loadDirectory">
                      <RefreshCw :size="15" />
                      Retry
                    </button>
                  </div>
                </template>

                <template v-else>
                  <div class="assignment-toolbar">
                    <label class="field">
                      <span>Responding station</span>
                      <select v-model.number="assignment.station_id">
                        <option :value="null">Use personnel station</option>
                        <option
                          v-for="station in stations"
                          :key="station.id"
                          :value="station.id"
                        >
                          {{ station.name }}
                        </option>
                      </select>
                    </label>

                    <label class="field personnel-search">
                      <span>Find personnel</span>
                      <div class="search-control">
                        <Search :size="15" />
                        <input
                          v-model.trim="personnelSearch"
                          type="search"
                          placeholder="Name, rank, station..."
                        />
                      </div>
                    </label>
                  </div>

                  <div class="assignment-meta">
                    <span>
                      <UsersRound :size="14" />
                      {{ filteredPersonnel.length }}
                      {{
                        filteredPersonnel.length === 1
                          ? "person shown"
                          : "people shown"
                      }}
                    </span>

                    <button
                      v-if="assignment.user_ids.length"
                      class="clear-selection"
                      type="button"
                      @click="assignment.user_ids = []"
                    >
                      Clear selection
                    </button>
                  </div>

                  <div v-if="filteredPersonnel.length" class="personnel-grid">
                    <label
                      v-for="person in filteredPersonnel"
                      :key="person.id"
                      class="personnel-card"
                      :class="{ selected: assignment.user_ids.includes(person.id) }"
                    >
                      <input
                        v-model="assignment.user_ids"
                        class="personnel-checkbox"
                        type="checkbox"
                        :value="person.id"
                      />

                      <span class="summary-icon tone-blue personnel-avatar">
                        <UserRound :size="18" />
                      </span>

                      <span class="personnel-copy">
                        <strong>{{ person.name }}</strong>
                        <small>
                          {{ person.position || "BFP Personnel" }}
                        </small>
                        <span class="personnel-station">
                          <Building2 :size="12" />
                          {{ person.station?.name || "No station" }}
                        </span>
                      </span>

                      <CheckCircle2
                        v-if="assignment.user_ids.includes(person.id)"
                        :size="17"
                        class="selected-check"
                      />
                    </label>
                  </div>

                  <div v-else class="personnel-empty">
                    <SearchX :size="28" />
                    <strong>No personnel match your search</strong>
                    <p>Try a different name, position, or station.</p>
                  </div>

                  <div class="assignment-footer">
                    <div>
                      <strong>
                        {{ assignment.user_ids.length }}
                        {{
                          assignment.user_ids.length === 1
                            ? "responder selected"
                            : "responders selected"
                        }}
                      </strong>
                      <span>
                        Assignment requires BFP administrator confirmation.
                      </span>
                    </div>

                    <button
                      class="primary"
                      type="button"
                      :disabled="!assignment.user_ids.length || busy"
                      @click="askAssignment"
                    >
                      <UsersRound :size="16" />
                      Assign Selected Personnel
                    </button>
                  </div>
                </template>
              </section>

              <section class="card map-card">
                <SectionTitle
                  eyebrow="GIS operations"
                  title="Exact operational map"
                  :icon="MapPinned"
                  tone="red"
                >
                  <template #aside>
                    <span class="section-note">
                      BFP operational view
                    </span>
                  </template>
                </SectionTitle>

                <IncidentMap
                  :incidents="[incident]"
                  :show-legend="false"
                />
              </section>

              <!-- CitizenReportDetails-inspired timeline -->
              <section class="card timeline-card">
                <TimelineHeader :count="timelineEvents.length" />

                <div v-if="timelineEvents.length" class="timeline">
                  <div
                    v-for="(event, index) in timelineEvents"
                    :key="event.id || `${event.status}-${event.occurred_at}-${index}`"
                    class="timeline-row"
                  >
                    <div class="spine">
                      <div
                        class="timeline-marker"
                        :class="timelineKind(event)"
                      >
                        <component
                          :is="timelineIcon(event)"
                          :size="18"
                          stroke-width="2.2"
                        />
                      </div>

                      <div
                        v-if="index < timelineEvents.length - 1"
                        class="timeline-line"
                      ></div>
                    </div>

                    <article
                      class="timeline-event-card"
                      :class="{ latest: index === 0 }"
                    >
                      <div class="event-top">
                        <div class="event-title-wrap">
                          <h4>{{ timelineTitle(event) }}</h4>

                          <span
                            class="timeline-badge"
                            :class="timelineKind(event)"
                          >
                            {{ timelineLabel(event) }}
                          </span>

                          <span v-if="index === 0" class="latest-pill">
                            Latest
                          </span>
                        </div>

                        <time :datetime="event.occurred_at">
                          {{ formatDateTime(event.occurred_at) }}
                        </time>
                      </div>

                      <p v-if="event.description">
                        {{ event.description }}
                      </p>

                      <div v-if="event.actor" class="event-actor">
                        <UserRoundCheck :size="13" />
                        Updated by {{ event.actor.name }}
                      </div>
                    </article>
                  </div>
                </div>

                <div v-else class="timeline-empty">
                  <Clock3 :size="32" stroke-width="1.8" />
                  <h4>No response timeline updates yet</h4>
                  <p>
                    BFP assignment and response-status changes will appear here.
                  </p>
                </div>
              </section>

              <section class="card reports-card">
                <SectionTitle
                  eyebrow="Source records"
                  title="Linked reports"
                  :icon="FileText"
                  tone="purple"
                >
                  <template #aside>
                    <span class="count-pill">
                      {{ incident.reports?.length || 0 }}
                      {{
                        incident.reports?.length === 1
                          ? "report"
                          : "reports"
                      }}
                    </span>
                  </template>
                </SectionTitle>

                <div v-if="incident.reports?.length" class="linked-list">
                  <RouterLink
                    v-for="report in incident.reports"
                    :key="report.id"
                    :to="`/admin/reports/${report.id}`"
                    class="linked"
                  >
                    <span class="summary-icon tone-purple">
                      <FileText :size="17" />
                    </span>

                    <div class="linked-copy">
                      <span>{{ report.reference_number }}</span>
                      <strong>{{ report.title }}</strong>
                    </div>

                    <StatusBadge :status="report.verification_status" />
                    <ChevronRight :size="16" class="linked-chevron" />
                  </RouterLink>
                </div>

                <div v-else class="linked-empty">
                  <FileText :size="28" />
                  <p>No report records are linked to this incident.</p>
                </div>
              </section>
            </div>

            <aside class="command-aside">
              <!--
                Response control remains isolated on the RIGHT. It is the only
                sticky card in this column, so it cannot cover Personnel assignment.
              -->
              <section class="card response-card sticky-response">
                <SectionTitle
                  eyebrow="Operational control"
                  title="Response control"
                  :icon="Radio"
                  tone="orange"
                />

                <div class="response-facts">
                  <article>
                    <span class="fact-icon tone-blue">
                      <Building2 :size="16" />
                    </span>
                    <div>
                      <span>Station</span>
                      <strong>
                        {{ incident.station?.name || "Not assigned" }}
                      </strong>
                    </div>
                  </article>

                  <article>
                    <span class="fact-icon tone-purple">
                      <UserRoundCog :size="16" />
                    </span>
                    <div>
                      <span>Commander</span>
                      <strong>
                        {{ incident.commander?.name || "Not assigned" }}
                      </strong>
                    </div>
                  </article>

                  <article>
                    <span class="fact-icon tone-green">
                      <ShieldCheck :size="16" />
                    </span>
                    <div>
                      <span>Verified</span>
                      <strong>{{ formatDateTime(incident.verified_at) }}</strong>
                    </div>
                  </article>
                </div>

                <div class="status-control">
                  <div class="status-control-head">
                    <strong>Update response status</strong>
                    <span class="current-status-pill" :class="timelineKind({ status: incident.status })">
                      {{ statusLabel(incident.status) }}
                    </span>
                  </div>

                  <p class="status-help">
                    Status updates become part of the operational and citizen
                    response timeline.
                  </p>

                  <label
                    v-if="incident.allowed_transitions?.includes('cancelled')"
                    class="field cancellation-field"
                  >
                    <span>Operational note / cancellation reason</span>
                    <textarea
                      v-model.trim="statusNote"
                      rows="2"
                      placeholder="Required before cancelling an incident..."
                    ></textarea>
                  </label>

                  <div
                    v-if="incident.allowed_transitions?.length"
                    class="status-actions"
                  >
                    <button
                      v-for="status in incident.allowed_transitions"
                      :key="status"
                      type="button"
                      :class="status === 'cancelled' ? 'danger' : 'status-button'"
                      :disabled="busy"
                      @click="askStatus(status)"
                    >
                      <component
                        :is="statusActionIcon(status)"
                        :size="16"
                      />
                      <span>{{ statusAction(status) }}</span>
                      <ChevronRight
                        v-if="status !== 'cancelled'"
                        :size="15"
                        class="action-chevron"
                      />
                    </button>
                  </div>

                  <div v-else class="no-status-action">
                    <ShieldCheck :size="19" />
                    <p>
                      No status action is available for your role in the current state.
                    </p>
                  </div>
                </div>
              </section>
            </aside>
          </div>
        </template>

        <section v-else class="not-found-card">
          <CircleAlert :size="32" />
          <h2>Incident unavailable</h2>
          <p>
            The requested incident could not be loaded or is no longer
            available to this account.
          </p>
          <button class="secondary" type="button" @click="router.back()">
            <ArrowLeft :size="16" />
            Back to incidents
          </button>
        </section>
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
import {
  computed,
  defineComponent,
  h,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
} from "vue";
import {
  RouterLink,
  useRoute,
  useRouter,
} from "vue-router";
import {
  Activity,
  ArrowDown,
  ArrowLeft,
  Building2,
  CheckCircle2,
  ChevronRight,
  CircleAlert,
  Clock3,
  FileText,
  Flame,
  MapPin,
  MapPinned,
  Radio,
  RefreshCw,
  Search,
  SearchX,
  ShieldCheck,
  Siren,
  Truck,
  UserRound,
  UserRoundCheck,
  UserRoundCog,
  UsersRound,
  XCircle,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentMap from "../components/IncidentMap.vue";
import StatusBadge from "../components/StatusBadge.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { ROLES } from "../constants/roles";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import {
  assignIncident,
  fetchAdminIncident,
  updateIncidentStatus,
} from "../services/incidents";
import {
  fetchOperationalPersonnel,
  fetchOperationalStations,
} from "../services/directory";
import { subscribeOperations } from "../realtime/echo";
import {
  firstApiError,
  formatDateTime,
} from "../utils/incidentUi";

const route = useRoute();
const router = useRouter();
const { theme, toggleTheme } = useTheme();
const { userRole } = useAuth();

const incident = ref(null);
const incidentLoading = ref(true);
const directoryLoading = ref(false);
const directoryError = ref("");
const busy = ref(false);

const stations = ref([]);
const personnel = ref([]);
const personnelSearch = ref("");
const statusNote = ref("");

const assignment = reactive({
  station_id: null,
  user_ids: [],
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

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const isBfpAdmin = computed(
  () => userRole.value === ROLES.BFP_ADMINISTRATOR,
);

const timelineEvents = computed(() =>
  [...(incident.value?.status_history || [])].sort(
    (a, b) => timelineTimestamp(b) - timelineTimestamp(a),
  ),
);

const filteredPersonnel = computed(() => {
  const query = personnelSearch.value.trim().toLowerCase();

  if (!query) {
    return personnel.value;
  }

  return personnel.value.filter((person) => {
    const haystack = [
      person.name,
      person.position,
      person.station?.name,
    ]
      .filter(Boolean)
      .join(" ")
      .toLowerCase();

    return haystack.includes(query);
  });
});

const assignedPersonnel = computed(() => {
  const seen = new Set();
  const people = [];

  for (const item of incident.value?.assignments || []) {
    const person =
      item?.personnel ||
      item?.user ||
      item?.responder ||
      null;

    if (!person) continue;

    const key = person.id ?? person.name;
    if (key == null || seen.has(String(key))) continue;

    seen.add(String(key));
    people.push(person);
  }

  return people;
});

const loadingSummaryCards = [
  {
    label: "Response status",
    help: "Current official state",
    icon: Activity,
    tone: "tone-orange",
  },
  {
    label: "Priority",
    help: "Operational urgency",
    icon: Siren,
    tone: "tone-red",
  },
  {
    label: "Responding station",
    help: "Current station assignment",
    icon: Building2,
    tone: "tone-blue",
  },
  {
    label: "Assigned personnel",
    help: "Responders assigned",
    icon: UsersRound,
    tone: "tone-purple",
  },
];

let off = null;

const SectionTitle = defineComponent({
  name: "SectionTitle",
  props: {
    eyebrow: {
      type: String,
      required: true,
    },
    title: {
      type: String,
      required: true,
    },
    icon: {
      type: [Object, Function],
      required: true,
    },
    tone: {
      type: String,
      default: "red",
    },
  },
  setup(props, { slots }) {
    return () =>
      h(
        "div",
        { class: "section-title" },
        [
          h(
            "div",
            { class: "section-title-main" },
            [
              h(
                "span",
                {
                  class: [
                    "section-title-icon",
                    `tone-${props.tone}`,
                  ],
                },
                [h(props.icon, { size: 18 })],
              ),
              h(
                "div",
                null,
                [
                  h(
                    "span",
                    { class: "section-eyebrow" },
                    props.eyebrow,
                  ),
                  h("h3", null, props.title),
                ],
              ),
            ],
          ),
          slots.aside
            ? h("div", { class: "section-title-aside" }, slots.aside())
            : null,
        ],
      );
  },
});

const TimelineHeader = defineComponent({
  name: "TimelineHeader",
  props: {
    count: {
      type: Number,
      default: 0,
    },
    loading: {
      type: Boolean,
      default: false,
    },
  },
  setup(props) {
    return () =>
      h(
        "div",
        { class: "timeline-header" },
        [
          h(
            "div",
            null,
            [
              h(
                "span",
                { class: "timeline-eyebrow" },
                "Response history",
              ),
              h("h3", null, "Incident timeline"),
              h(
                "p",
                null,
                "Follow assignment and response updates. The latest activity appears first.",
              ),
            ],
          ),
          h(
            "div",
            { class: "timeline-meta" },
            [
              props.loading
                ? h(
                    "span",
                    { class: "timeline-count" },
                    [
                      h("span", {
                        class: "skeleton skeleton-count",
                      }),
                    ],
                  )
                : h(
                    "span",
                    { class: "timeline-count" },
                    `${props.count} ${props.count === 1 ? "update" : "updates"}`,
                  ),
              h(
                "span",
                { class: "sort-pill" },
                [
                  h(ArrowDown, { size: 13 }),
                  "Newest first",
                ],
              ),
            ],
          ),
        ],
      );
  },
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

async function loadIncident(silent = false) {
  if (!silent && !incident.value) {
    incidentLoading.value = true;
  }

  try {
    const data = await fetchAdminIncident(route.params.id);
    incident.value = data.incident;

    if (
      assignment.station_id == null &&
      incident.value?.station?.id
    ) {
      assignment.station_id = incident.value.station.id;
    }
  } catch (error) {
    if (!silent) {
      incident.value = null;
      notify(
        "error",
        "Unable to load incident",
        firstApiError(
          error,
          "Incident details could not be loaded.",
        ),
      );
    }
  } finally {
    incidentLoading.value = false;
  }
}

async function loadDirectory() {
  if (!isBfpAdmin.value) return;

  directoryLoading.value = true;
  directoryError.value = "";

  try {
    const [stationData, personnelData] = await Promise.all([
      fetchOperationalStations(),
      fetchOperationalPersonnel(),
    ]);

    stations.value = stationData.stations || [];
    personnel.value = personnelData.personnel || [];

    if (
      assignment.station_id == null &&
      incident.value?.station?.id
    ) {
      assignment.station_id = incident.value.station.id;
    }
  } catch (error) {
    directoryError.value = firstApiError(
      error,
      "The personnel and station directory could not be loaded.",
    );
  } finally {
    directoryLoading.value = false;
  }
}

function timelineTimestamp(event) {
  const value =
    event?.occurred_at ||
    event?.created_at ||
    event?.updated_at;

  const time = value ? new Date(value).getTime() : 0;
  return Number.isFinite(time) ? time : 0;
}

function normalizeStatus(status) {
  return String(status || "")
    .trim()
    .toLowerCase()
    .replaceAll("-", "_");
}

function timelineKind(event) {
  const raw = normalizeStatus(event?.status);
  const text = `${event?.title || ""} ${event?.description || ""}`.toLowerCase();

  if (raw === "resolved" || text.includes("resolve")) return "resolved";
  if (raw === "contained" || text.includes("contain")) return "contained";
  if (raw === "on_scene" || text.includes("on scene") || text.includes("arriv")) {
    return "on_scene";
  }
  if (raw === "responding" || text.includes("respond")) return "responding";
  if (raw === "assigned" || text.includes("assign")) return "assigned";
  if (raw === "cancelled" || text.includes("cancel")) return "cancelled";
  if (raw === "verified" || text.includes("verif")) return "verified";

  return raw || "verified";
}

function timelineLabel(event) {
  return {
    verified: "Verified",
    assigned: "Assigned",
    responding: "Responding",
    on_scene: "On scene",
    contained: "Contained",
    resolved: "Resolved",
    cancelled: "Cancelled",
  }[timelineKind(event)] || statusLabel(event?.status);
}

function timelineTitle(event) {
  return event?.title || timelineLabel(event);
}

function timelineIcon(event) {
  return {
    verified: ShieldCheck,
    assigned: UsersRound,
    responding: Truck,
    on_scene: MapPin,
    contained: Flame,
    resolved: CheckCircle2,
    cancelled: XCircle,
  }[timelineKind(event)] || Activity;
}

function statusLabel(status) {
  return {
    verified: "Verified",
    assigned: "Assigned",
    responding: "Responding",
    on_scene: "On Scene",
    contained: "Contained",
    resolved: "Resolved",
    cancelled: "Cancelled",
  }[normalizeStatus(status)] ||
    String(status || "Unknown")
      .replaceAll("_", " ")
      .replace(/\b\w/g, (character) => character.toUpperCase());
}

function statusTone(status) {
  return {
    verified: "tone-green",
    assigned: "tone-yellow",
    responding: "tone-orange",
    on_scene: "tone-orange",
    contained: "tone-blue",
    resolved: "tone-green",
    cancelled: "tone-red",
  }[normalizeStatus(status)] || "tone-gray";
}

function priorityTone(priority) {
  return {
    critical: "critical",
    high: "high",
    medium: "medium",
    low: "low",
  }[normalizeStatus(priority)] || "medium";
}

function formatPriority(value) {
  const normalized = normalizeStatus(value || "medium");
  return normalized.charAt(0).toUpperCase() + normalized.slice(1);
}

function statusAction(status) {
  return {
    assigned: "Mark Assigned",
    responding: "Responding / Departed",
    on_scene: "Arrived On Scene",
    contained: "Mark Contained",
    resolved: "Resolve Incident",
    cancelled: "Cancel Incident",
  }[status] || statusLabel(status);
}

function statusActionIcon(status) {
  return {
    assigned: UsersRound,
    responding: Truck,
    on_scene: MapPin,
    contained: Flame,
    resolved: CheckCircle2,
    cancelled: XCircle,
  }[status] || Activity;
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

function askStatus(status) {
  if (
    status === "cancelled" &&
    !statusNote.value.trim()
  ) {
    return notify(
      "warning",
      "Reason required",
      "Enter an operational reason before cancelling an incident.",
    );
  }

  ask({
    variant: status === "cancelled" ? "danger" : "primary",
    title: `${statusAction(status)}?`,
    description:
      status === "cancelled"
        ? "This closes the official incident and releases active assignments. Type CANCEL to continue."
        : "This status update will be recorded in the official incident timeline and may be shown to the reporting citizen.",
    confirmText: statusAction(status),
    requireText: status === "cancelled" ? "CANCEL" : "",
    action: async () => {
      const data = await updateIncidentStatus(incident.value.id, {
        status,
        note: statusNote.value || undefined,
      });

      incident.value = data.incident;
      statusNote.value = "";

      notify(
        "success",
        "Incident updated",
        data.message,
      );
    },
  });
}

function askAssignment() {
  if (!assignment.user_ids.length) {
    return notify(
      "warning",
      "Select personnel",
      "Choose at least one BFP personnel member before assigning.",
    );
  }

  ask({
    variant: "primary",
    title: "Assign selected personnel?",
    description:
      `${assignment.user_ids.length} BFP ${assignment.user_ids.length === 1 ? "person" : "personnel"} will be assigned to this incident. ` +
      "BFP-Alert records the assignment but does not automatically dispatch units.",
    confirmText: "Assign Personnel",
    action: async () => {
      const data = await assignIncident(
        incident.value.id,
        { ...assignment },
      );

      incident.value = data.incident;
      assignment.user_ids = [];

      notify(
        "success",
        "Personnel assigned",
        data.message,
      );
    },
  });
}

async function runConfirm({ close }) {
  if (!confirm.action) return;

  busy.value = true;

  try {
    await confirm.action();
    close();
  } catch (error) {
    notify(
      "error",
      "Action failed",
      firstApiError(
        error,
        "The operational action could not be completed.",
      ),
    );
  } finally {
    busy.value = false;
  }
}

onMounted(async () => {
  const incidentPromise = loadIncident(false);

  if (isBfpAdmin.value) {
    loadDirectory();
  }

  await incidentPromise;

  off = subscribeOperations({
    onIncident: ({ incident: incoming }) => {
      if (
        Number(incoming?.id) === Number(route.params.id)
      ) {
        loadIncident(true);
      }
    },
  });
});

onBeforeUnmount(() => off?.());
</script>

<style scoped>
.page {
  display: flex;
  height: 100vh;
  flex-direction: column;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.content {
  width: min(1280px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.45rem clamp(1rem, 2.4vw, 1.6rem) 2.2rem;
}

.back,
.primary,
.secondary,
.danger,
.status-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  min-height: 39px;
  padding: 0.55rem 0.72rem;
  border-radius: 10px;
  font: inherit;
  font-size: 0.76rem;
  font-weight: 780;
  cursor: pointer;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    background 0.18s ease;
}

.back,
.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.primary,
.status-button {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.danger {
  border: 1px solid rgba(220, 38, 38, 0.55);
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.back:hover,
.secondary:hover,
.primary:hover,
.danger:hover,
.status-button:hover {
  transform: translateY(-1px);
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
}

.compact {
  min-height: 35px;
  padding: 0.45rem 0.6rem;
}

.hero,
.card,
.summary-card,
.not-found-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.85rem;
  padding: 1.05rem 1.1rem;
  border-radius: 16px;
}

.hero-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.8rem;
}

.hero-icon,
.summary-icon,
.section-title-icon,
.fact-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.hero-icon {
  width: 46px;
  height: 46px;
  border-radius: 14px;
}

.hero-copy {
  min-width: 0;
}

.eyebrow,
.section-eyebrow,
.timeline-eyebrow {
  display: block;
  color: #ff4444;
  font-size: 0.66rem;
  font-weight: 850;
  letter-spacing: 0.09em;
  text-transform: uppercase;
}

.ref {
  display: block;
  margin-top: 0.18rem;
  color: #ff4444;
  font-size: 0.72rem;
  font-weight: 850;
}

.hero h2 {
  margin: 0.14rem 0 0.25rem;
  font-size: clamp(1.2rem, 3vw, 1.65rem);
  line-height: 1.2;
}

.hero p {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.78rem;
}

.hero-state {
  display: flex;
  align-items: flex-end;
  flex-direction: column;
  gap: 0.42rem;
  flex-shrink: 0;
}

.priority-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  padding: 0.3rem 0.52rem;
  border-radius: 999px;
  font-size: 0.67rem;
  font-weight: 820;
}

.priority-pill.critical {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.11);
}

.priority-pill.high {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.11);
}

.priority-pill.medium {
  color: #b45309;
  background: rgba(180, 83, 9, 0.11);
}

.priority-pill.low {
  color: #15803d;
  background: rgba(21, 128, 61, 0.1);
}

/* CitizenHistory-inspired icon summary cards */
.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.7rem;
  margin-bottom: 0.9rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.68rem;
  padding: 0.82rem;
  border-radius: 13px;
}

.summary-icon {
  width: 39px;
  height: 39px;
  border-radius: 12px;
}

.summary-card > div {
  min-width: 0;
}

.summary-label,
.summary-card small {
  display: block;
  color: var(--text-tertiary);
}

.summary-label {
  font-size: 0.66rem;
  font-weight: 760;
}

.summary-card strong {
  display: block;
  overflow: hidden;
  margin-top: 0.12rem;
  font-size: 0.9rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.summary-card small {
  margin-top: 0.12rem;
  font-size: 0.62rem;
}

.tone-red {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.22);
  background: rgba(220, 38, 38, 0.09);
}

.tone-orange {
  color: #ea580c;
  border-color: rgba(234, 88, 12, 0.22);
  background: rgba(234, 88, 12, 0.09);
}

.tone-yellow {
  color: #ca8a04;
  border-color: rgba(202, 138, 4, 0.22);
  background: rgba(202, 138, 4, 0.09);
}

.tone-blue {
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.22);
  background: rgba(37, 99, 235, 0.09);
}

.tone-purple {
  color: #7c3aed;
  border-color: rgba(124, 58, 237, 0.22);
  background: rgba(124, 58, 237, 0.09);
}

.tone-green {
  color: #16a34a;
  border-color: rgba(22, 163, 74, 0.22);
  background: rgba(22, 163, 74, 0.09);
}

.tone-gray {
  color: #64748b;
  border-color: rgba(100, 116, 139, 0.22);
  background: rgba(100, 116, 139, 0.09);
}

.command-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(300px, 350px);
  gap: 0.9rem;
  align-items: start;
}

.main-column,
.command-aside {
  min-width: 0;
}

/* Keep the whole right column sticky. A sticky child inside a short aside
   cannot travel because it is constrained by that aside's own height. */
.command-aside {
  position: sticky;
  top: calc(var(--page-header-height, 64px) + 1.15rem);
  align-self: start;
  z-index: 8;
}

.card {
  min-width: 0;
  margin-bottom: 0.9rem;
  padding: 1rem;
  border-radius: 15px;
}

.section-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  margin-bottom: 0.85rem;
}

.section-title-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.58rem;
}

.section-title-icon {
  width: 36px;
  height: 36px;
  border-radius: 11px;
}

.section-title h3 {
  margin: 0.1rem 0 0;
  font-size: 0.95rem;
}

.section-title-aside {
  min-width: 0;
  flex-shrink: 0;
}

.section-note {
  color: var(--text-tertiary);
  font-size: 0.65rem;
}

/* Personnel assignment moved into left column */
.assignment-card {
  overflow: hidden;
}

.current-assignment {
  margin-bottom: 0.8rem;
  padding: 0.72rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  border-radius: 11px;
  background: rgba(37, 99, 235, 0.055);
}

.current-assignment-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
}

.current-assignment-head > span {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  color: #2563eb;
  font-size: 0.7rem;
  font-weight: 800;
}

.current-assignment-head small {
  color: var(--text-tertiary);
  font-size: 0.64rem;
}

.assigned-chips {
  display: flex;
  gap: 0.36rem;
  flex-wrap: wrap;
  margin-top: 0.55rem;
}

.assigned-chips span {
  display: inline-flex;
  align-items: center;
  gap: 0.26rem;
  padding: 0.3rem 0.48rem;
  border: 1px solid rgba(37, 99, 235, 0.17);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.65rem;
}

.assignment-toolbar {
  display: grid;
  grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
  gap: 0.62rem;
  margin-bottom: 0.65rem;
}

.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.3rem;
}

.field > span {
  color: var(--text-secondary);
  font-size: 0.69rem;
  font-weight: 760;
}

.field select,
.field textarea,
.search-control {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
}

.field select,
.field textarea {
  padding: 0.52rem 0.58rem;
}

.search-control {
  display: flex;
  align-items: center;
  gap: 0.42rem;
  padding: 0 0.62rem;
  color: var(--text-tertiary);
}

.search-control input {
  min-width: 0;
  width: 100%;
  padding: 0.62rem 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
}

.assignment-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  margin-bottom: 0.55rem;
}

.assignment-meta > span {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  color: var(--text-tertiary);
  font-size: 0.65rem;
}

.clear-selection {
  padding: 0;
  border: 0;
  background: transparent;
  color: #dc2626;
  font: inherit;
  font-size: 0.65rem;
  font-weight: 760;
  cursor: pointer;
}

.selection-pill,
.count-pill,
.current-status-pill,
.timeline-count,
.sort-pill,
.latest-pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  white-space: nowrap;
}

.selection-pill,
.count-pill {
  padding: 0.32rem 0.54rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.66rem;
  font-weight: 800;
}

.personnel-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.48rem;
  max-height: 360px;
  overflow-y: auto;
  padding-right: 0.1rem;
}

.personnel-card {
  position: relative;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  min-width: 0;
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 11px;
  background: var(--bg-primary);
  cursor: pointer;
  transition:
    border-color 0.18s ease,
    background 0.18s ease,
    transform 0.18s ease;
}

.personnel-card:hover {
  transform: translateY(-1px);
  border-color: rgba(37, 99, 235, 0.3);
}

.personnel-card.selected {
  border-color: rgba(37, 99, 235, 0.42);
  background: rgba(37, 99, 235, 0.055);
}

.personnel-checkbox {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  opacity: 0;
}

.personnel-avatar {
  width: 36px;
  height: 36px;
  border-radius: 11px;
}

.personnel-copy {
  min-width: 0;
}

.personnel-copy strong,
.personnel-copy small,
.personnel-station {
  display: flex;
}

.personnel-copy strong {
  overflow: hidden;
  font-size: 0.76rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.personnel-copy small {
  margin-top: 0.1rem;
  color: var(--text-secondary);
  font-size: 0.64rem;
}

.personnel-station {
  align-items: center;
  gap: 0.22rem;
  overflow: hidden;
  margin-top: 0.18rem;
  color: var(--text-tertiary);
  font-size: 0.61rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.selected-check {
  color: #2563eb;
}

.personnel-empty,
.directory-error {
  border: 1px dashed var(--border-light);
  border-radius: 11px;
  background: var(--bg-primary);
}

.personnel-empty {
  display: flex;
  min-height: 150px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: var(--text-secondary);
  text-align: center;
}

.personnel-empty strong {
  margin-top: 0.45rem;
  color: var(--text-primary);
  font-size: 0.78rem;
}

.personnel-empty p {
  margin: 0.2rem 0 0;
  font-size: 0.68rem;
}

.directory-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.75rem;
}

.directory-error > svg {
  color: #dc2626;
}

.directory-error strong {
  display: block;
  font-size: 0.75rem;
}

.directory-error p {
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: 0.66rem;
}

.assignment-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  margin-top: 0.7rem;
  padding-top: 0.7rem;
  border-top: 1px solid var(--border-light);
}

.assignment-footer strong,
.assignment-footer span {
  display: block;
}

.assignment-footer strong {
  font-size: 0.74rem;
}

.assignment-footer span {
  margin-top: 0.14rem;
  color: var(--text-tertiary);
  font-size: 0.62rem;
}

/* Isolated right-side response controls */
.sticky-response {
  position: static;
}

.response-card {
  padding: 0.88rem;
}

.response-card .section-title {
  margin-bottom: 0.65rem;
}

.response-facts {
  display: grid;
  gap: 0.38rem;
}

.response-facts article {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.52rem;
  align-items: center;
  padding: 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
}

.fact-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
}

.response-facts article > div {
  min-width: 0;
}

.response-facts span:not(.fact-icon) {
  display: block;
  color: var(--text-tertiary);
  font-size: 0.62rem;
}

.response-facts strong {
  display: block;
  overflow: hidden;
  margin-top: 0.1rem;
  font-size: 0.72rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.status-control {
  margin-top: 0.62rem;
  padding-top: 0.6rem;
  border-top: 1px solid var(--border-light);
}

.status-control-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
}

.status-control-head > strong {
  font-size: 0.74rem;
}

.current-status-pill {
  padding: 0.25rem 0.46rem;
  border: 1px solid var(--border-light);
  font-size: 0.61rem;
  font-weight: 820;
}

.current-status-pill.verified {
  color: #059669;
  border-color: rgba(5, 150, 105, 0.25);
  background: rgba(5, 150, 105, 0.08);
}

.current-status-pill.assigned {
  color: #ca8a04;
  border-color: rgba(202, 138, 4, 0.25);
  background: rgba(202, 138, 4, 0.08);
}

.current-status-pill.responding,
.current-status-pill.on_scene {
  color: #ea580c;
  border-color: rgba(234, 88, 12, 0.25);
  background: rgba(234, 88, 12, 0.08);
}

.current-status-pill.contained {
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.25);
  background: rgba(37, 99, 235, 0.08);
}

.current-status-pill.resolved {
  color: #16a34a;
  border-color: rgba(22, 163, 74, 0.25);
  background: rgba(22, 163, 74, 0.08);
}

.current-status-pill.cancelled {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.25);
  background: rgba(220, 38, 38, 0.08);
}

.status-help {
  margin: 0.3rem 0 0;
  color: var(--text-tertiary);
  font-size: 0.63rem;
  line-height: 1.35;
}

.cancellation-field {
  margin-top: 0.48rem;
}

.cancellation-field textarea {
  min-height: 54px;
  max-height: 72px;
  resize: vertical;
  padding: 0.5rem 0.56rem;
  line-height: 1.3;
}

.status-actions {
  display: grid;
  gap: 0.32rem;
  margin-top: 0.48rem;
}

.status-button,
.danger {
  width: 100%;
}

.response-card .status-button,
.response-card .danger {
  min-height: 35px;
  padding-top: 0.43rem;
  padding-bottom: 0.43rem;
  font-size: 0.72rem;
}

.status-button {
  justify-content: flex-start;
}

.status-button .action-chevron {
  margin-left: auto;
  opacity: 0.75;
}

.no-status-action {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  margin-top: 0.65rem;
  padding: 0.62rem;
  border: 1px solid rgba(22, 163, 74, 0.18);
  border-radius: 10px;
  background: rgba(22, 163, 74, 0.055);
  color: #16a34a;
}

.no-status-action p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.66rem;
  line-height: 1.45;
}

/* CitizenReportDetails-inspired timeline */
.timeline-card {
  overflow: hidden;
}

.timeline-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.1rem;
}

.timeline-header h3 {
  margin: 0.15rem 0 0.25rem;
}

.timeline-header p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.8rem;
}

.timeline-meta {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.42rem;
  flex-wrap: wrap;
}

.timeline-count,
.sort-pill,
.latest-pill {
  gap: 0.3rem;
  font-size: 0.67rem;
  font-weight: 800;
}

.timeline-count {
  min-height: 28px;
  padding: 0.32rem 0.56rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.sort-pill {
  padding: 0.32rem 0.56rem;
  border: 1px solid rgba(255, 68, 68, 0.2);
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
}

.latest-pill {
  padding: 0.2rem 0.44rem;
  background: #ff4444;
  color: #fff;
}

.timeline {
  display: flex;
  flex-direction: column;
  gap: 0.74rem;
}

.timeline-row {
  display: grid;
  grid-template-columns: 46px minmax(0, 1fr);
  gap: 0.72rem;
  align-items: stretch;
}

.spine {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.timeline-marker {
  position: relative;
  z-index: 1;
  display: grid;
  width: 40px;
  height: 40px;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-primary);
  color: var(--text-primary);
  box-shadow: var(--shadow-sm);
}

.timeline-line {
  width: 2px;
  min-height: 28px;
  flex: 1;
  margin-top: 0.32rem;
  border-radius: 99px;
  background: var(--border-light);
}

.timeline-event-card {
  min-width: 0;
  padding: 0.84rem 0.92rem;
  border: 1px solid var(--border-light);
  border-radius: 13px;
  background: var(--bg-primary);
  box-shadow: var(--shadow-sm);
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.timeline-event-card:hover {
  transform: translateY(-1px);
  box-shadow: var(--shadow-md);
}

.timeline-event-card.latest {
  border-color: rgba(255, 68, 68, 0.27);
  background:
    linear-gradient(
      135deg,
      rgba(255, 68, 68, 0.05),
      var(--bg-primary) 42%
    );
}

.event-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.72rem;
}

.event-title-wrap {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
  flex-wrap: wrap;
}

.event-title-wrap h4 {
  margin: 0;
  color: var(--text-primary);
  font-size: 0.88rem;
}

.event-top time {
  color: var(--text-secondary);
  font-size: 0.67rem;
  white-space: nowrap;
}

.timeline-event-card > p {
  margin: 0.46rem 0 0;
  color: var(--text-secondary);
  font-size: 0.8rem;
  line-height: 1.5;
}

.timeline-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem 0.45rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  font-size: 0.61rem;
  font-weight: 850;
  line-height: 1.2;
}

.timeline-marker.verified,
.timeline-badge.verified {
  color: #059669;
  border-color: rgba(5, 150, 105, 0.3);
  background: rgba(5, 150, 105, 0.1);
}

.timeline-marker.assigned,
.timeline-badge.assigned {
  color: #ca8a04;
  border-color: rgba(202, 138, 4, 0.3);
  background: rgba(202, 138, 4, 0.1);
}

.timeline-marker.responding,
.timeline-badge.responding {
  color: #ea580c;
  border-color: rgba(234, 88, 12, 0.3);
  background: rgba(234, 88, 12, 0.1);
}

.timeline-marker.on_scene,
.timeline-badge.on_scene {
  color: #f97316;
  border-color: rgba(249, 115, 22, 0.3);
  background: rgba(249, 115, 22, 0.1);
}

.timeline-marker.contained,
.timeline-badge.contained {
  color: #2563eb;
  border-color: rgba(37, 99, 235, 0.3);
  background: rgba(37, 99, 235, 0.1);
}

.timeline-marker.resolved,
.timeline-badge.resolved {
  color: #16a34a;
  border-color: rgba(22, 163, 74, 0.3);
  background: rgba(22, 163, 74, 0.1);
}

.timeline-marker.cancelled,
.timeline-badge.cancelled {
  color: #dc2626;
  border-color: rgba(220, 38, 38, 0.3);
  background: rgba(220, 38, 38, 0.1);
}

.event-actor {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  margin-top: 0.48rem;
  color: var(--text-tertiary);
  font-size: 0.63rem;
}

.timeline-empty {
  display: flex;
  min-height: 165px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.25rem;
  border: 1px dashed var(--border-light);
  border-radius: 13px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.timeline-empty h4 {
  margin: 0.5rem 0 0.18rem;
  color: var(--text-primary);
}

.timeline-empty p {
  margin: 0;
  font-size: 0.75rem;
}

/* Linked reports */
.linked-list {
  display: grid;
  gap: 0.45rem;
}

.linked {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.55rem;
  align-items: center;
  min-width: 0;
  padding: 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: inherit;
  text-decoration: none;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease;
}

.linked:hover {
  transform: translateY(-1px);
  border-color: rgba(124, 58, 237, 0.28);
}

.linked .summary-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
}

.linked-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.linked-copy > span {
  color: #7c3aed;
  font-size: 0.62rem;
  font-weight: 820;
}

.linked-copy > strong {
  overflow: hidden;
  margin-top: 0.08rem;
  font-size: 0.74rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.linked-chevron {
  color: var(--text-tertiary);
}

.linked-empty {
  display: flex;
  min-height: 120px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border: 1px dashed var(--border-light);
  border-radius: 11px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  text-align: center;
}

.linked-empty p {
  margin: 0.35rem 0 0;
  font-size: 0.72rem;
}

/* Element-aligned loading skeletons */
.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 7px;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background:
    linear-gradient(
      90deg,
      transparent,
      rgba(148, 163, 184, 0.16),
      transparent
    );
  animation: shimmer 1.2s infinite;
}

.skeleton-ref {
  width: 125px;
  height: 10px;
  margin-top: 0.2rem;
}

.skeleton-title {
  width: min(380px, 56vw);
  height: 24px;
  margin-top: 0.34rem;
}

.skeleton-location {
  width: min(300px, 48vw);
  height: 11px;
  margin-top: 0.34rem;
}

.skeleton-status {
  width: 78px;
  height: 26px;
  border-radius: 999px;
}

.skeleton-priority {
  width: 92px;
  height: 24px;
  border-radius: 999px;
}

.skeleton-summary-value {
  width: 76px;
  height: 16px;
  margin-top: 0.18rem;
}

.skeleton-control {
  width: 100%;
  height: 40px;
  border-radius: 9px;
}

.personnel-loading-card {
  cursor: default;
}

.personnel-loading-card:hover {
  transform: none;
  border-color: var(--border-light);
}

.skeleton-person-name {
  width: 68%;
  height: 13px;
}

.skeleton-person-meta {
  width: 88%;
  height: 10px;
  margin-top: 0.34rem;
}

.skeleton-map {
  width: 100%;
  height: 340px;
  border-radius: 12px;
}

.loading-marker {
  background: var(--bg-primary);
}

.skeleton-marker {
  width: 18px;
  height: 18px;
  border-radius: 6px;
}

.loading-event-title {
  min-width: 55%;
}

.skeleton-event-title {
  width: 170px;
  height: 15px;
}

.skeleton-event-badge {
  width: 72px;
  height: 22px;
  border-radius: 999px;
}

.skeleton-event-time {
  width: 105px;
  height: 10px;
}

.skeleton-event-copy {
  width: 84%;
  height: 10px;
  margin-top: 0.52rem;
}

.skeleton-event-copy.short {
  width: 58%;
  margin-top: 0.36rem;
}

.skeleton-count {
  width: 52px;
  height: 10px;
}

.linked-loading {
  cursor: default;
}

.linked-loading:hover {
  transform: none;
  border-color: var(--border-light);
}

.skeleton-linked-ref {
  width: 96px;
  height: 9px;
}

.skeleton-linked-title {
  width: 72%;
  height: 12px;
  margin-top: 0.28rem;
}

.skeleton-fact {
  width: 82%;
  height: 12px;
  margin-top: 0.22rem;
}

.skeleton-small-pill {
  width: 68px;
  height: 23px;
  border-radius: 999px;
}

.skeleton-action {
  width: 100%;
  height: 39px;
  border-radius: 10px;
}

.not-found-card {
  display: flex;
  min-height: 360px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  border-radius: 16px;
  color: var(--text-secondary);
  text-align: center;
}

.not-found-card > svg {
  color: #dc2626;
}

.not-found-card h2 {
  margin: 0.65rem 0 0.2rem;
  color: var(--text-primary);
}

.not-found-card p {
  max-width: 470px;
  margin: 0 0 0.8rem;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 1050px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .command-layout {
    grid-template-columns: 1fr;
  }

  .sticky-response {
    position: static;
  }

  .command-aside {
    position: static;
    top: auto;
    z-index: auto;
    order: -1;
  }

  .response-facts {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .content {
    padding: 1rem;
  }

  .hero,
  .timeline-header,
  .assignment-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .hero-state {
    align-items: flex-start;
    flex-direction: row;
    flex-wrap: wrap;
  }

  .assignment-toolbar,
  .personnel-grid {
    grid-template-columns: 1fr;
  }

  .response-facts {
    grid-template-columns: 1fr;
  }

  .section-title {
    align-items: flex-start;
  }

  .section-title-aside {
    margin-top: 0.1rem;
  }
}

@media (max-width: 520px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .timeline-meta {
    justify-content: flex-start;
  }

  .timeline-row {
    grid-template-columns: 40px minmax(0, 1fr);
    gap: 0.55rem;
  }

  .timeline-marker {
    width: 35px;
    height: 35px;
    border-radius: 11px;
  }

  .event-top {
    flex-direction: column;
  }

  .event-top time {
    white-space: normal;
  }

  .linked {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  .linked > :deep(.status-badge),
  .linked :deep(.status-badge) {
    grid-column: 2;
    justify-self: start;
  }

  .linked-chevron {
    grid-column: 3;
    grid-row: 1 / 3;
  }

  .directory-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .directory-error button {
    grid-column: 2;
    justify-self: start;
  }
}
</style>
