<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
        'conversation-open': Boolean(selected),
      }"
    >
      <PageHeaderBar
        :title="t('communication.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="header-action"
            type="button"
            :disabled="refreshing || loading"
            @click="refreshWorkspace"
          >
            <RefreshCw
              :size="16"
              :class="{ spinning: refreshing }"
            />
            <span>
              {{
                refreshing
                  ? t("communication.refreshing")
                  : t("communication.refresh")
              }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <span class="intro-icon">
            <MessagesSquare :size="23" />
          </span>

          <div class="intro-copy">
            <span class="eyebrow">{{ t("communication.eyebrow") }}</span>
            <h1>{{ t("communication.title") }}</h1>
            <p>{{ t("communication.help") }}</p>
          </div>

          <div class="workspace-state">
            <span class="state-dot"></span>
            <div>
              <span>{{ t("communication.realtime") }}</span>
              <strong>
                {{
                  t(
                    threads.length === 1
                      ? "communication.channelOne"
                      : "communication.channels",
                    { count: threads.length },
                  )
                }}
              </strong>
            </div>
          </div>
        </section>

        <section class="communication-shell">
          <aside class="threads-panel">
            <header class="panel-head">
              <div class="panel-title">
                <span class="panel-icon channels-tone">
                  <RadioTower :size="17" />
                </span>
                <div>
                  <span class="eyebrow">{{ t("communication.operations") }}</span>
                  <h2>{{ t("communication.incidentChannels") }}</h2>
                  <p>{{ t("communication.channelHelp") }}</p>
                </div>
              </div>

              <button
                class="icon-button"
                type="button"
                :title="t('communication.refreshChannels')"
                :aria-label="t('communication.refreshChannels')"
                :disabled="refreshing || loading"
                @click="loadThreads()"
              >
                <RefreshCw
                  :size="15"
                  :class="{ spinning: refreshing }"
                />
              </button>
            </header>

            <div class="thread-tools">
              <label class="search-control">
                <Search :size="15" />
                <input
                  v-model="search"
                  type="search"
                  :placeholder="t('communication.search')"
                  :aria-label="t('communication.searchAria')"
                />
                <button
                  v-if="search"
                  type="button"
                  class="clear-search"
                  :aria-label="t('communication.clearSearch')"
                  @click="search = ''"
                >
                  <X :size="13" />
                </button>
              </label>
            </div>

            <div class="thread-list">
              <template v-if="loading">
                <article
                  v-for="n in 7"
                  :key="`thread-loading-${n}`"
                  class="thread-row skeleton-thread"
                >
                  <span class="skeleton thread-icon-skeleton"></span>
                  <div>
                    <span class="skeleton line thread-ref-skeleton"></span>
                    <span class="skeleton line thread-title-skeleton"></span>
                    <span class="skeleton line thread-meta-skeleton"></span>
                  </div>
                  <span class="skeleton thread-status-skeleton"></span>
                </article>
              </template>

              <template v-else-if="threadError">
                <div class="state-panel thread-state">
                  <span class="state-icon error-tone">
                    <TriangleAlert :size="23" />
                  </span>
                  <div>
                    <h3>{{ t("communication.threadErrorTitle") }}</h3>
                    <p>{{ threadError }}</p>
                    <button
                      type="button"
                      class="state-action"
                      @click="loadThreads()"
                    >
                      <RefreshCw :size="14" />
                      {{ t("common.retry") }}
                    </button>
                  </div>
                </div>
              </template>

              <template v-else-if="filteredThreads.length">
                <button
                  v-for="thread in filteredThreads"
                  :key="thread.incident_id"
                  type="button"
                  class="thread-row"
                  :class="{
                    active: selected?.incident_id === thread.incident_id,
                  }"
                  @click="selectThread(thread)"
                >
                  <span
                    class="thread-icon"
                    :class="normalizeStatus(thread.status)"
                  >
                    <component
                      :is="statusIcon(thread.status)"
                      :size="16"
                    />
                  </span>

                  <div class="thread-copy">
                    <div class="thread-reference-line">
                      <strong>
                        {{
                          thread.incident_number ||
                          t("communication.incidentFallback")
                        }}
                      </strong>

                      <span
                        class="status-pill"
                        :class="normalizeStatus(thread.status)"
                      >
                        {{ statusLabel(thread.status) }}
                      </span>
                    </div>

                    <span class="thread-title">
                      {{ thread.title || t("communication.untitledIncident") }}
                    </span>

                    <span class="thread-stations">
                      <Building2 :size="11" />
                      {{ threadStations(thread) }}
                    </span>

                    <span
                      v-if="thread.last_message"
                      class="last-message"
                    >
                      <MessageCircle :size="11" />
                      {{ lastMessagePreview(thread.last_message) }}
                    </span>
                  </div>

                  <span
                    v-if="thread.last_message?.created_at"
                    class="thread-time"
                  >
                    {{ formatCompactDate(thread.last_message.created_at) }}
                  </span>
                </button>
              </template>

              <div v-else class="state-panel thread-state">
                <span class="state-icon neutral-tone">
                  <RadioTower :size="23" />
                </span>
                <div>
                  <h3>{{ t("communication.noneTitle") }}</h3>
                  <p>
                    {{
                      search
                        ? t("communication.noneFiltered")
                        : t("communication.none")
                    }}
                  </p>
                  <button
                    v-if="search"
                    type="button"
                    class="state-action"
                    @click="search = ''"
                  >
                    <X :size="14" />
                    {{ t("communication.clearSearch") }}
                  </button>
                </div>
              </div>
            </div>
          </aside>

          <section class="conversation-panel">
            <template v-if="selected">
              <header class="conversation-head">
                <button
                  type="button"
                  class="mobile-back"
                  :aria-label="t('communication.backToChannels')"
                  @click="closeMobileConversation"
                >
                  <ArrowLeft :size="17" />
                </button>

                <span class="conversation-icon">
                  <RadioTower :size="18" />
                </span>

                <div class="conversation-title">
                  <div class="conversation-reference">
                    <strong>
                      {{
                        selected.incident_number ||
                        t("communication.incidentFallback")
                      }}
                    </strong>

                    <span
                      class="status-pill"
                      :class="normalizeStatus(selected.status)"
                    >
                      {{ statusLabel(selected.status) }}
                    </span>
                  </div>

                  <h2>
                    {{ selected.title || t("communication.untitledIncident") }}
                  </h2>

                  <div class="conversation-meta">
                    <span v-if="selected.barangay">
                      <MapPin :size="12" />
                      {{ selected.barangay }}
                    </span>
                    <span>
                      <Building2 :size="12" />
                      {{ threadStations(selected) }}
                    </span>
                  </div>
                </div>

                <button
                  class="icon-button"
                  type="button"
                  :title="t('communication.refreshMessages')"
                  :aria-label="t('communication.refreshMessages')"
                  :disabled="messageLoading || messageRefreshing"
                  @click="refreshMessages({ forceBottom: false })"
                >
                  <RefreshCw
                    :size="15"
                    :class="{ spinning: messageRefreshing }"
                  />
                </button>
              </header>

              <div
                ref="messagePane"
                class="messages"
                @scroll="handleMessageScroll"
              >
                <div
                  v-if="messageLoading"
                  class="message-loading"
                  aria-hidden="true"
                >
                  <article
                    v-for="n in 7"
                    :key="`message-loading-${n}`"
                    :class="{ right: n % 3 === 0 }"
                  >
                    <span class="skeleton message-avatar-skeleton"></span>
                    <span class="skeleton message-bubble-skeleton"></span>
                  </article>
                </div>

                <div
                  v-else-if="messageError"
                  class="state-panel message-state"
                >
                  <span class="state-icon error-tone">
                    <TriangleAlert :size="24" />
                  </span>
                  <div>
                    <h3>{{ t("communication.messageErrorTitle") }}</h3>
                    <p>{{ messageError }}</p>
                    <button
                      type="button"
                      class="state-action"
                      @click="refreshMessages({ forceBottom: true })"
                    >
                      <RefreshCw :size="14" />
                      {{ t("common.retry") }}
                    </button>
                  </div>
                </div>

                <template v-else-if="messages.length">
                  <div class="history-note">
                    <LockKeyhole :size="12" />
                    <span>{{ t("communication.snapshotNotice") }}</span>
                  </div>

                  <article
                    v-for="message in messages"
                    :key="message.id"
                    class="message"
                    :class="{
                      own: isOwnMessage(message),
                      system: message.is_system_message,
                    }"
                  >
                    <span
                      v-if="!isOwnMessage(message)"
                      class="avatar"
                      :class="{ system: message.is_system_message }"
                    >
                      <Bot
                        v-if="message.is_system_message"
                        :size="15"
                      />
                      <template v-else>
                        {{ initials(message.sender_name_snapshot) }}
                      </template>
                    </span>

                    <div class="message-stack">
                      <header class="message-author">
                        <div class="author-primary">
                          <strong>
                            {{
                              message.is_system_message
                                ? t("communication.systemSender")
                                : message.sender_name_snapshot ||
                                  t("communication.bfpSender")
                            }}
                          </strong>

                          <span
                            v-if="isOwnMessage(message)"
                            class="you-chip"
                          >
                            {{ t("communication.you") }}
                          </span>
                        </div>

                        <div
                          v-if="!message.is_system_message"
                          class="authority-line"
                        >
                          <ShieldCheck :size="11" />
                          <span>{{ senderAuthority(message) }}</span>
                        </div>
                      </header>

                      <div class="message-bubble">
                        <p>{{ displayMessage(message) }}</p>
                      </div>

                      <time class="message-time">
                        <Clock3 :size="10" />
                        {{ formatDateTime(message.created_at) }}
                      </time>
                    </div>
                  </article>

                  <button
                    v-if="showJumpToLatest"
                    type="button"
                    class="jump-latest"
                    @click="scrollToBottom()"
                  >
                    <ArrowDown :size="14" />
                    {{ t("communication.jumpLatest") }}
                  </button>
                </template>

                <div v-else class="state-panel message-state">
                  <span class="state-icon neutral-tone">
                    <MessageCircle :size="24" />
                  </span>
                  <div>
                    <h3>{{ t("communication.startTitle") }}</h3>
                    <p>{{ t("communication.start") }}</p>
                  </div>
                </div>
              </div>

              <form class="composer" @submit.prevent="send">
                <div class="composer-field">
                  <textarea
                    v-model="draft"
                    rows="2"
                    maxlength="4000"
                    :placeholder="t('communication.placeholder')"
                    :aria-label="t('communication.messageAria')"
                    @keydown.ctrl.enter.prevent="send"
                  ></textarea>

                  <div class="composer-meta">
                    <span>
                      <ShieldCheck :size="11" />
                      {{ t("communication.identityRecorded") }}
                    </span>
                    <span>{{ draft.length }}/4000</span>
                  </div>
                </div>

                <button
                  class="send-button"
                  type="submit"
                  :disabled="sending || !draft.trim()"
                >
                  <LoaderCircle
                    v-if="sending"
                    :size="16"
                    class="spinning"
                  />
                  <Send v-else :size="16" />
                  <span>
                    {{
                      sending
                        ? t("communication.sending")
                        : t("communication.send")
                    }}
                  </span>
                </button>
              </form>
            </template>

            <div v-else class="conversation-empty">
              <span class="empty-illustration">
                <MessagesSquare :size="31" />
              </span>
              <span class="eyebrow">{{ t("communication.workspace") }}</span>
              <h2>{{ t("communication.select") }}</h2>
              <p>{{ t("communication.selectCopy") }}</p>

              <div class="identity-preview">
                <span>
                  <UserRound :size="13" />
                  {{ t("communication.identityName") }}
                </span>
                <span>
                  <BadgeCheck :size="13" />
                  {{ t("communication.identityRole") }}
                </span>
                <span>
                  <Building2 :size="13" />
                  {{ t("communication.identityStation") }}
                </span>
              </div>
            </div>
          </section>
        </section>
      </main>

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
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
} from "vue";
import { useRoute } from "vue-router";
import {
  ArrowDown,
  ArrowLeft,
  BadgeCheck,
  Bot,
  Building2,
  CheckCircle2,
  Clock3,
  Flame,
  LoaderCircle,
  LockKeyhole,
  MapPin,
  MessageCircle,
  MessagesSquare,
  RadioTower,
  RefreshCw,
  Search,
  Send,
  ShieldCheck,
  Siren,
  TriangleAlert,
  Truck,
  UserRound,
  X,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { ROLES, roleLabel } from "../constants/roles";
import { subscribeOperations } from "../realtime/echo";
import {
  fetchCommunicationThreads,
  fetchIncidentMessages,
  sendIncidentMessage,
} from "../services/operations";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messagesUi = {
  en: {
    "communication.pageTitle": "BFP Communication",
    "communication.refresh": "Refresh",
    "communication.refreshing": "Refreshing...",
    "communication.eyebrow": "Incident coordination",
    "communication.title": "Operational communication workspace",
    "communication.help":
      "Coordinate incident updates through authorized channels while preserving sender identity and operational context.",
    "communication.realtime": "Realtime operations",
    "communication.channelOne": "{count} active channel",
    "communication.channels": "{count} active channels",
    "communication.operations": "Operational channels",
    "communication.incidentChannels": "Incident communication",
    "communication.channelHelp":
      "Channels are limited to incidents your BFP role is authorized to coordinate.",
    "communication.refreshChannels": "Refresh incident channels",
    "communication.search": "Incident, barangay, or station...",
    "communication.searchAria": "Search incident communication channels",
    "communication.clearSearch": "Clear search",
    "communication.threadErrorTitle": "Unable to load channels",
    "communication.threadErrorFallback":
      "Operational communication channels could not be loaded.",
    "communication.noneTitle": "No active incident channels",
    "communication.none":
      "A communication channel appears when your role is authorized for an active incident.",
    "communication.noneFiltered":
      "No incident channel matches the current search.",
    "communication.incidentFallback": "Incident",
    "communication.untitledIncident": "Untitled incident",
    "communication.provincial": "Provincial Operations",
    "communication.noStation": "No station assigned",
    "communication.noMessage": "No messages yet",
    "communication.systemPreview": "System update",
    "communication.systemPrimaryStation": "Itinalaga ang {station} bilang pangunahing estasyon.",
    "communication.systemSupportingStation": "Itinalaga ang {station} bilang estasyong sumusuporta.",
    "communication.systemBackupStation": "Itinalaga ang {station} bilang backup na estasyon.",
    "communication.systemPrimaryStation": "{station} was assigned as the primary station.",
    "communication.systemSupportingStation": "{station} was assigned as a supporting station.",
    "communication.systemBackupStation": "{station} was assigned as a backup station.",
    "communication.refreshMessages": "Refresh messages",
    "communication.backToChannels": "Back to incident channels",
    "communication.messageErrorTitle": "Unable to load messages",
    "communication.messageErrorFallback":
      "Incident messages could not be loaded.",
    "communication.snapshotNotice":
      "Sender identity shown here comes from the immutable snapshot recorded when each message was sent.",
    "communication.systemSender": "BFP-Alert System",
    "communication.bfpSender": "BFP operational user",
    "communication.you": "You",
    "communication.roleBfpPersonnel": "BFP Personnel",
    "communication.roleMunicipal": "Municipal/City BFP Administrator",
    "communication.roleProvincialOps": "Provincial Operations Administrator",
    "communication.roleProvincialAdmin": "Provincial BFP Administrator",
    "communication.roleLegacyMunicipal": "Municipal/City BFP Administrator",
    "communication.roleSystem": "System Administrator",
    "communication.roleUnknown": "Operational role unavailable",
    "communication.rankUnavailable": "Rank unavailable",
    "communication.stationFallback": "Station #{id}",
    "communication.positionSeparator": "·",
    "communication.startTitle": "No messages yet",
    "communication.start":
      "Start the incident channel with a concise operational update.",
    "communication.placeholder": "Share a concise operational update...",
    "communication.messageAria": "Operational message",
    "communication.identityRecorded":
      "Your operational identity is recorded with this message.",
    "communication.send": "Send",
    "communication.sending": "Sending...",
    "communication.sendFailedTitle": "Message not sent",
    "communication.sendFailedHelp":
      "The operational message could not be sent.",
    "communication.jumpLatest": "Jump to latest",
    "communication.workspace": "Operations messaging",
    "communication.select": "Select an incident channel",
    "communication.selectCopy":
      "Every message preserves the sender's name, rank or position, operational role, and station snapshot for accountability.",
    "communication.identityName": "Sender identity",
    "communication.identityRole": "Operational authority",
    "communication.identityStation": "Station context",
    "communication.channelClosedTitle": "Channel closed",
    "communication.channelClosedHelp":
      "This incident is no longer available in your active communication channels.",
    "communication.dateUnavailable": "Time unavailable",

    "status.verified": "Verified",
    "status.dispatching": "Dispatching",
    "status.assigned": "Assigned",
    "status.responding": "Responding",
    "status.on_scene": "On scene",
    "status.contained": "Contained",
    "status.resolved": "Resolved",
    "status.cancelled": "Cancelled",
    "status.unknown": "Unknown",
  },

  fil: {
    "communication.pageTitle": "Komunikasyon ng BFP",
    "communication.refresh": "I-refresh",
    "communication.refreshing": "Nagre-refresh...",
    "communication.eyebrow": "Koordinasyon ng insidente",
    "communication.title": "Workspace ng operational communication",
    "communication.help":
      "I-coordinate ang incident updates sa mga authorized channel habang pinapanatili ang sender identity at operational context.",
    "communication.realtime": "Realtime operations",
    "communication.channelOne": "{count} aktibong channel",
    "communication.channels": "{count} aktibong channel",
    "communication.operations": "Mga channel ng operasyon",
    "communication.incidentChannels": "Komunikasyon sa insidente",
    "communication.channelHelp":
      "Mga incident na awtorisadong i-coordinate ng iyong BFP role lamang ang makikita rito.",
    "communication.refreshChannels": "I-refresh ang incident channels",
    "communication.search": "Insidente, barangay, o estasyon...",
    "communication.searchAria": "Maghanap sa incident communication channels",
    "communication.clearSearch": "Burahin ang search",
    "communication.threadErrorTitle": "Hindi ma-load ang channels",
    "communication.threadErrorFallback":
      "Hindi ma-load ang operational communication channels.",
    "communication.noneTitle": "Walang aktibong incident channel",
    "communication.none":
      "Lalabas ang communication channel kapag awtorisado ang iyong role para sa isang aktibong incident.",
    "communication.noneFiltered":
      "Walang incident channel na tugma sa kasalukuyang search.",
    "communication.incidentFallback": "Insidente",
    "communication.untitledIncident": "Insidenteng walang title",
    "communication.provincial": "Operasyong Panlalawigan",
    "communication.noStation": "Wala pang nakatalagang estasyon",
    "communication.noMessage": "Wala pang mensahe",
    "communication.systemPreview": "System update",
    "communication.refreshMessages": "I-refresh ang mga mensahe",
    "communication.backToChannels": "Bumalik sa incident channels",
    "communication.messageErrorTitle": "Hindi ma-load ang mga mensahe",
    "communication.messageErrorFallback":
      "Hindi ma-load ang incident messages.",
    "communication.snapshotNotice":
      "Ang sender identity dito ay mula sa immutable snapshot na naitala noong ipinadala ang bawat mensahe.",
    "communication.systemSender": "BFP-Alert System",
    "communication.bfpSender": "BFP operational user",
    "communication.you": "Ikaw",
    "communication.roleBfpPersonnel": "BFP Personnel",
    "communication.roleMunicipal": "Municipal/City BFP Administrator",
    "communication.roleProvincialOps": "Provincial Operations Administrator",
    "communication.roleProvincialAdmin": "Provincial BFP Administrator",
    "communication.roleLegacyMunicipal": "Municipal/City BFP Administrator",
    "communication.roleSystem": "System Administrator",
    "communication.roleUnknown": "Walang operational role information",
    "communication.rankUnavailable": "Walang rank information",
    "communication.stationFallback": "Estasyon #{id}",
    "communication.positionSeparator": "·",
    "communication.startTitle": "Wala pang mensahe",
    "communication.start":
      "Simulan ang incident channel sa isang maikli at malinaw na operational update.",
    "communication.placeholder": "Magbahagi ng maikling operational update...",
    "communication.messageAria": "Operational na mensahe",
    "communication.identityRecorded":
      "Itatala ang iyong operational identity kasama ng mensaheng ito.",
    "communication.send": "Ipadala",
    "communication.sending": "Ipinapadala...",
    "communication.sendFailedTitle": "Hindi naipadala ang mensahe",
    "communication.sendFailedHelp":
      "Hindi maipadala ang operational message.",
    "communication.jumpLatest": "Pumunta sa pinakabago",
    "communication.workspace": "Operations messaging",
    "communication.select": "Pumili ng incident channel",
    "communication.selectCopy":
      "Pinapanatili ng bawat mensahe ang pangalan, rank o position, operational role, at station snapshot ng sender para sa accountability.",
    "communication.identityName": "Sender identity",
    "communication.identityRole": "Operational authority",
    "communication.identityStation": "Station context",
    "communication.channelClosedTitle": "Sarado na ang channel",
    "communication.channelClosedHelp":
      "Hindi na available ang incident na ito sa iyong active communication channels.",
    "communication.dateUnavailable": "Walang oras",

    "status.verified": "Beripikado",
    "status.dispatching": "Dini-dispatch",
    "status.assigned": "Naitalaga",
    "status.responding": "Tumutugon",
    "status.on_scene": "Nasa lugar",
    "status.contained": "Nakontrol",
    "status.resolved": "Nalutas",
    "status.cancelled": "Kinansela",
    "status.unknown": "Hindi alam",
  },
};

const route = useRoute();

const {
  theme,
  compactLayout,
  reducedMotion,
  toggleTheme,
} = useTheme();

const { user } = useAuth();
const { t, locale } = useI18n(messagesUi);

const threads = ref([]);
const selected = ref(null);
const messages = ref([]);
const search = ref("");
const draft = ref("");

const loading = ref(true);
const refreshing = ref(false);
const messageLoading = ref(false);
const messageRefreshing = ref(false);
const sending = ref(false);

const threadError = ref("");
const messageError = ref("");
const messagePane = ref(null);
const showJumpToLatest = ref(false);

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

let unsubscribeOperations = null;
let realtimeTimer = null;
let threadRequestSequence = 0;
let messageRequestSequence = 0;

const filteredThreads = computed(() => {
  const query = search.value.trim().toLowerCase();

  if (!query) return threads.value;

  return threads.value.filter((item) => {
    const values = [
      item.incident_number,
      item.title,
      item.barangay,
      ...(item.stations || []).map((station) => station?.name),
      item.last_message?.message,
      item.last_message?.sender_name_snapshot,
    ];

    return values
      .filter(Boolean)
      .join(" ")
      .toLowerCase()
      .includes(query);
  });
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function normalizeStatus(value) {
  return String(value || "")
    .trim()
    .toLowerCase();
}

function humanize(value) {
  return value
    ? String(value)
        .replaceAll("_", " ")
        .replace(/\b\w/g, (character) => character.toUpperCase())
    : "";
}

function statusLabel(value) {
  const normalized = normalizeStatus(value);
  const known = new Set([
    "verified",
    "dispatching",
    "assigned",
    "responding",
    "on_scene",
    "contained",
    "resolved",
    "cancelled",
  ]);

  return known.has(normalized)
    ? t(`status.${normalized}`)
    : t("status.unknown");
}

function statusIcon(value) {
  const normalized = normalizeStatus(value);

  if (normalized === "verified") return ShieldCheck;
  if (normalized === "dispatching") return RadioTower;
  if (normalized === "assigned") return Building2;
  if (normalized === "responding") return Truck;
  if (normalized === "on_scene") return MapPin;
  if (normalized === "contained") return Flame;
  if (normalized === "resolved") return CheckCircle2;

  return Siren;
}

function roleUiLabel(value) {
  if (!value) {
    return t("communication.roleUnknown");
  }

  const key = {
    [ROLES.BFP_PERSONNEL]: "communication.roleBfpPersonnel",
    [ROLES.MUNICIPAL_BFP_ADMINISTRATOR]:
      "communication.roleMunicipal",
    [ROLES.PROVINCIAL_OPERATIONS_ADMIN]:
      "communication.roleProvincialOps",
    [ROLES.PROVINCIAL_BFP_ADMINISTRATOR]:
      "communication.roleProvincialAdmin",
    [ROLES.LEGACY_BFP_ADMINISTRATOR]:
      "communication.roleLegacyMunicipal",
    [ROLES.SYSTEM_ADMINISTRATOR]:
      "communication.roleSystem",
  }[value];

  if (key) return t(key);

  // Never call roleLabel with a missing snapshot. This fallback only handles
  // non-empty legacy/unknown role strings.
  const fallback = roleLabel(value);
  return fallback && fallback !== "Unknown Role"
    ? fallback
    : humanize(value) || t("communication.roleUnknown");
}

function initials(name) {
  return String(name || "BFP")
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase();
}

function threadStations(thread) {
  const names = (thread?.stations || [])
    .map((station) => station?.name)
    .filter(Boolean);

  if (names.length) {
    return names.join(" · ");
  }

  return t("communication.provincial");
}

function stationSnapshotName(message) {
  const stationId = message?.sender_station_id_snapshot;

  if (!stationId) return "";

  const station = selected.value?.stations?.find(
    (item) => Number(item?.id) === Number(stationId),
  );

  if (station?.name) return station.name;

  return t("communication.stationFallback", {
    id: stationId,
  });
}

function senderAuthority(message) {
  const parts = [];

  if (message?.sender_rank_snapshot) {
    parts.push(message.sender_rank_snapshot);
  }

  if (message?.sender_position_snapshot) {
    parts.push(message.sender_position_snapshot);
  }

  parts.push(roleUiLabel(message?.sender_role_snapshot));

  const station = stationSnapshotName(message);
  if (station) parts.push(station);

  return parts.filter(Boolean).join(" · ");
}

function isOwnMessage(message) {
  return Boolean(
    user.value?.id &&
      message?.sender_id &&
      Number(user.value.id) === Number(message.sender_id),
  );
}

function formatDateTime(value) {
  if (!value) return t("communication.dateUnavailable");

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("communication.dateUnavailable");
  }

  const datePart = new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date);

  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);

  return `${datePart}, ${timePart}`;
}

function formatCompactDate(value) {
  if (!value) return "";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) return "";

  return new Intl.DateTimeFormat(locale.value, {
    month: "short",
    day: "numeric",
  }).format(date);
}

function displayMessage(message) {
  const body = String(message?.message || "").trim();

  // Human-written BFP messages must remain exactly as the sender wrote them.
  if (!message?.is_system_message || !body) {
    return body;
  }

  // System messages are stored as immutable English text today. Translate
  // recognized event patterns at render time so existing database records
  // follow the viewer's current interface language without rewriting history.
  const stationAssignment = body.match(
    /^(.+?) was assigned as (?:the |a )?(primary|supporting|support|backup) station\.?$/i,
  );

  if (stationAssignment) {
    const station = stationAssignment[1].trim();
    const type = stationAssignment[2].toLowerCase();

    if (type === "primary") {
      return t("communication.systemPrimaryStation", { station });
    }

    if (type === "supporting" || type === "support") {
      return t("communication.systemSupportingStation", { station });
    }

    if (type === "backup") {
      return t("communication.systemBackupStation", { station });
    }
  }

  // Unknown system events remain verbatim until their event pattern is added.
  return body;
}

function lastMessagePreview(message) {
  if (!message) return t("communication.noMessage");

  const prefix = message.is_system_message
    ? t("communication.systemPreview")
    : message.sender_name_snapshot || t("communication.bfpSender");

  const body = displayMessage(message).replace(/\s+/g, " ").trim();

  if (!body) return prefix;

  return `${prefix}: ${body}`;
}

function mergeMessages(items = []) {
  const byId = new Map();

  for (const item of [...messages.value, ...items]) {
    if (!item?.id) continue;
    byId.set(String(item.id), item);
  }

  messages.value = [...byId.values()].sort((left, right) => {
    const leftTime = new Date(left.created_at || 0).getTime();
    const rightTime = new Date(right.created_at || 0).getTime();

    if (leftTime !== rightTime) return leftTime - rightTime;

    return Number(left.id || 0) - Number(right.id || 0);
  });
}

function isNearBottom() {
  const pane = messagePane.value;

  if (!pane) return true;

  return (
    pane.scrollHeight -
      pane.scrollTop -
      pane.clientHeight <
    110
  );
}

function scrollToBottom({
  behavior = reducedMotion.value ? "auto" : "smooth",
} = {}) {
  nextTick(() => {
    const pane = messagePane.value;
    if (!pane) return;

    pane.scrollTo({
      top: pane.scrollHeight,
      behavior,
    });

    showJumpToLatest.value = false;
  });
}

function handleMessageScroll() {
  showJumpToLatest.value = !isNearBottom();
}

async function loadThreads({
  silent = false,
  preserveSelection = true,
} = {}) {
  const sequence = ++threadRequestSequence;

  if (silent) {
    refreshing.value = true;
  } else {
    loading.value = true;
  }

  threadError.value = "";

  try {
    const data = await fetchCommunicationThreads();

    if (sequence !== threadRequestSequence) return;

    threads.value = Array.isArray(data?.threads)
      ? data.threads
      : [];

    if (preserveSelection && selected.value) {
      const fresh = threads.value.find(
        (thread) =>
          Number(thread.incident_id) ===
          Number(selected.value.incident_id),
      );

      if (fresh) {
        selected.value = fresh;
      } else {
        selected.value = null;
        messages.value = [];
        messageError.value = "";
        showJumpToLatest.value = false;

        notify(
          "info",
          t("communication.channelClosedTitle"),
          t("communication.channelClosedHelp"),
        );
      }
    }
  } catch (error) {
    if (sequence !== threadRequestSequence) return;

    threadError.value = firstApiError(
      error,
      t("communication.threadErrorFallback"),
    );

    if (!silent) {
      notify(
        "error",
        t("communication.threadErrorTitle"),
        threadError.value,
      );
    }
  } finally {
    if (sequence === threadRequestSequence) {
      loading.value = false;
      refreshing.value = false;
    }
  }
}

async function refreshMessages({
  forceBottom = false,
  silent = false,
} = {}) {
  if (!selected.value?.incident_id) return;

  const incidentId = selected.value.incident_id;
  const sequence = ++messageRequestSequence;
  const wasNearBottom = isNearBottom();

  if (silent) {
    messageRefreshing.value = true;
  } else if (!messages.value.length) {
    messageLoading.value = true;
  } else {
    messageRefreshing.value = true;
  }

  messageError.value = "";

  try {
    const data = await fetchIncidentMessages(
      incidentId,
      { per_page: 100 },
    );

    if (
      sequence !== messageRequestSequence ||
      Number(selected.value?.incident_id) !== Number(incidentId)
    ) {
      return;
    }

    const incoming = Array.isArray(data?.messages)
      ? data.messages
      : [];

    // The endpoint returns the current page. Replace the known set before
    // merging to ensure deleted/updated records cannot remain stale.
    const localPending = messages.value.filter(
      (item) =>
        item?.id &&
        !incoming.some(
          (serverItem) =>
            String(serverItem?.id) === String(item.id),
        ),
    );

    messages.value = [];
    mergeMessages([...incoming, ...localPending]);

    await nextTick();

    if (forceBottom || wasNearBottom) {
      scrollToBottom({
        behavior: forceBottom ? "auto" : undefined,
      });
    } else {
      showJumpToLatest.value = true;
    }
  } catch (error) {
    if (sequence !== messageRequestSequence) return;

    messageError.value = firstApiError(
      error,
      t("communication.messageErrorFallback"),
    );

    if (!silent) {
      notify(
        "error",
        t("communication.messageErrorTitle"),
        messageError.value,
      );
    }
  } finally {
    if (sequence === messageRequestSequence) {
      messageLoading.value = false;
      messageRefreshing.value = false;
    }
  }
}

async function selectThread(thread) {
  if (!thread?.incident_id) return;

  const changed =
    Number(selected.value?.incident_id) !==
    Number(thread.incident_id);

  selected.value = thread;
  messageError.value = "";
  showJumpToLatest.value = false;

  if (changed) {
    messages.value = [];
  }

  await refreshMessages({
    forceBottom: true,
    silent: false,
  });
}

function closeMobileConversation() {
  selected.value = null;
  messages.value = [];
  messageError.value = "";
  showJumpToLatest.value = false;
}

async function send() {
  const text = draft.value.trim();

  if (
    !text ||
    sending.value ||
    !selected.value?.incident_id
  ) {
    return;
  }

  const incidentId = selected.value.incident_id;
  sending.value = true;

  try {
    const data = await sendIncidentMessage(
      incidentId,
      text,
    );

    if (data?.data) {
      mergeMessages([data.data]);
    }

    draft.value = "";
    await nextTick();
    scrollToBottom();

    // Refresh only the channel metadata here. The backend already emits an
    // incident realtime event for the newly created message; message merging
    // by ID prevents that later refresh from duplicating the local result.
    await loadThreads({
      silent: true,
      preserveSelection: true,
    });
  } catch (error) {
    notify(
      "error",
      t("communication.sendFailedTitle"),
      firstApiError(
        error,
        t("communication.sendFailedHelp"),
      ),
    );
  } finally {
    sending.value = false;
  }
}

async function refreshWorkspace() {
  await loadThreads({
    silent: true,
    preserveSelection: true,
  });

  if (selected.value) {
    await refreshMessages({
      silent: true,
      forceBottom: false,
    });
  }
}

function scheduleRealtimeRefresh(event = {}) {
  if (realtimeTimer) {
    window.clearTimeout(realtimeTimer);
  }

  realtimeTimer = window.setTimeout(async () => {
    const eventIncidentId =
      event?.incident?.id ??
      event?.incident_id ??
      event?.id ??
      null;

    const selectedId = selected.value?.incident_id;

    await loadThreads({
      silent: true,
      preserveSelection: true,
    });

    if (
      selected.value &&
      (
        eventIncidentId == null ||
        Number(eventIncidentId) === Number(selectedId)
      )
    ) {
      await refreshMessages({
        silent: true,
        forceBottom: false,
      });
    }
  }, 250);
}

onMounted(async () => {
  await loadThreads({
    preserveSelection: false,
  });

  const requested = threads.value.find(
    (thread) =>
      String(thread.incident_id) ===
      String(route.query.incident || ""),
  );

  if (requested) {
    await selectThread(requested);
  }

  unsubscribeOperations = subscribeOperations({
    onIncident: scheduleRealtimeRefresh,
  });
});

onBeforeUnmount(() => {
  unsubscribeOperations?.();

  if (realtimeTimer) {
    window.clearTimeout(realtimeTimer);
  }
});
</script>

<style scoped>
.page {
  width: 100%;
  min-width: 0;
  min-height: 100%;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.content {
  box-sizing: border-box;
  width: min(1450px, 100%);
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.header-action,
.icon-button,
.state-action,
.mobile-back {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  cursor: pointer;
}

.header-action {
  min-height: 2.3rem;
  gap: 0.28rem;
  padding: 0.4rem 0.58rem;
  border-radius: 0.56rem;
  font-size: var(--bfp-font-label);
  font-weight: 780;
}

.header-action:disabled,
.icon-button:disabled,
.state-action:disabled {
  opacity: 0.46;
  cursor: not-allowed;
}

.intro-card,
.communication-shell {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.72rem;
  border-radius: 0.8rem;
}

.intro-icon {
  display: grid;
  width: 2.65rem;
  height: 2.65rem;
  place-items: center;
  border-radius: 0.68rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.intro-copy {
  min-width: 0;
}

.eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.055em;
  text-transform: uppercase;
}

.intro-copy h1 {
  margin: 0.04rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.intro-copy p {
  max-width: 850px;
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.workspace-state {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.4rem;
  align-items: center;
  min-width: 145px;
  padding: 0.42rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
}

.state-dot {
  width: 0.55rem;
  height: 0.55rem;
  border-radius: 999px;
  background: #16a34a;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.08);
}

.workspace-state span,
.workspace-state strong {
  display: block;
}

.workspace-state div > span {
  color: var(--text-tertiary);
  font-size: 0.61rem;
}

.workspace-state strong {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-small);
}

.communication-shell {
  display: grid;
  grid-template-columns: minmax(310px, 370px) minmax(0, 1fr);
  height: clamp(620px, calc(100svh - 155px), 820px);
  min-height: 620px;
  overflow: hidden;
  margin-top: 0.6rem;
  border-radius: 0.82rem;
}

.threads-panel,
.conversation-panel {
  min-width: 0;
  min-height: 0;
}

.threads-panel {
  display: flex;
  flex-direction: column;
  border-right: 1px solid var(--border-light);
}

.conversation-panel {
  display: flex;
  flex-direction: column;
  background: var(--bg-secondary);
}

.panel-head,
.conversation-head {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: space-between;
  gap: 0.55rem;
  padding: 0.62rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
}

.panel-icon,
.conversation-icon {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.52rem;
}

.channels-tone,
.conversation-icon {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.panel-title h2,
.conversation-title h2 {
  margin: 0.03rem 0 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
  line-height: 1.25;
}

.panel-title p {
  margin: 0.04rem 0 0;
  color: var(--text-secondary);
  font-size: 0.6rem;
  line-height: 1.35;
}

.icon-button,
.mobile-back {
  width: 2rem;
  height: 2rem;
  flex-shrink: 0;
  padding: 0;
  border-radius: 0.5rem;
}

.mobile-back {
  display: none;
}

.thread-tools {
  flex-shrink: 0;
  padding: 0.5rem;
  border-bottom: 1px solid var(--border-light);
}

.search-control {
  display: flex;
  min-height: 2.2rem;
  align-items: center;
  gap: 0.3rem;
  padding: 0 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-control:focus-within {
  border-color: rgba(220, 38, 38, 0.4);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.05);
}

.search-control input {
  min-width: 0;
  width: 100%;
  padding: 0.4rem 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
}

.clear-search {
  display: grid;
  width: 1.55rem;
  height: 1.55rem;
  place-items: center;
  flex-shrink: 0;
  padding: 0;
  border: 0;
  border-radius: 0.4rem;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}

.clear-search:hover {
  background: var(--bg-tertiary);
  color: var(--text-primary);
}

.thread-list {
  min-height: 0;
  flex: 1;
  overflow-y: auto;
  overscroll-behavior: contain;
}

.thread-row {
  width: 100%;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.45rem;
  align-items: start;
  min-width: 0;
  padding: 0.56rem;
  border: 0;
  border-bottom: 1px solid var(--border-light);
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition:
    background-color 0.14s ease,
    box-shadow 0.14s ease;
}

.thread-row:hover {
  background: rgba(148, 163, 184, 0.04);
}

.thread-row.active {
  background:
    linear-gradient(90deg, rgba(220, 38, 38, 0.06), transparent),
    var(--bg-primary);
  box-shadow: inset 3px 0 #dc2626;
}

.thread-icon {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  border-radius: 0.52rem;
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.thread-icon.verified {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.thread-icon.dispatching {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.thread-icon.assigned {
  background: rgba(202, 138, 4, 0.08);
  color: #a16207;
}

.thread-icon.responding {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.thread-icon.on_scene {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.thread-icon.contained {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.thread-copy {
  min-width: 0;
}

.thread-reference-line {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.24rem;
  flex-wrap: wrap;
}

.thread-reference-line > strong {
  overflow: hidden;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.025em;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.status-pill {
  display: inline-flex;
  min-height: 1.25rem;
  align-items: center;
  padding: 0.1rem 0.28rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
  font-size: 0.56rem;
  font-weight: 820;
  line-height: 1.1;
}

.status-pill.verified {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.status-pill.dispatching,
.status-pill.on_scene {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.status-pill.assigned {
  background: rgba(202, 138, 4, 0.09);
  color: #a16207;
}

.status-pill.responding {
  background: rgba(234, 88, 12, 0.08);
  color: #c2410c;
}

.status-pill.contained {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.status-pill.resolved {
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
}

.status-pill.cancelled {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.thread-title,
.thread-stations,
.last-message {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.18rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.thread-title {
  margin-top: 0.08rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
  font-weight: 700;
}

.thread-stations {
  margin-top: 0.09rem;
  color: var(--text-secondary);
  font-size: 0.59rem;
}

.last-message {
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: 0.58rem;
}

.thread-time {
  align-self: start;
  color: var(--text-tertiary);
  font-size: 0.55rem;
  white-space: nowrap;
}

.conversation-head {
  min-height: 4.25rem;
}

.conversation-title {
  min-width: 0;
  flex: 1;
}

.conversation-reference {
  display: flex;
  align-items: center;
  gap: 0.28rem;
  flex-wrap: wrap;
}

.conversation-reference > strong {
  color: #dc2626;
  font-size: var(--bfp-font-small);
  letter-spacing: 0.025em;
}

.conversation-title h2 {
  overflow: hidden;
  margin-top: 0.1rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.conversation-meta {
  display: flex;
  gap: 0.2rem 0.55rem;
  flex-wrap: wrap;
  margin-top: 0.12rem;
  color: var(--text-secondary);
  font-size: 0.6rem;
}

.conversation-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.16rem;
}

.messages {
  position: relative;
  min-height: 0;
  flex: 1;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 0.68rem;
  background:
    radial-gradient(circle at 20% 10%, rgba(220, 38, 38, 0.025), transparent 22rem),
    var(--bg-primary);
}

.history-note {
  display: flex;
  width: fit-content;
  max-width: 650px;
  align-items: center;
  gap: 0.22rem;
  margin: 0 auto 0.58rem;
  padding: 0.28rem 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-secondary);
  color: var(--text-tertiary);
  font-size: 0.56rem;
  line-height: 1.3;
}

.message {
  display: grid;
  grid-template-columns: auto minmax(0, 76%);
  gap: 0.42rem;
  align-items: end;
  margin: 0.42rem 0;
}

.message.own {
  grid-template-columns: minmax(0, 76%);
  justify-content: end;
}

.message.system {
  grid-template-columns: auto minmax(0, 82%);
  justify-content: center;
}

.avatar {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-secondary);
  color: #dc2626;
  font-size: 0.62rem;
  font-weight: 850;
}

.avatar.system {
  color: #7c3aed;
}

.message-stack {
  min-width: 0;
}

.message.own .message-stack {
  grid-column: 1;
}

.message-author {
  margin-bottom: 0.16rem;
}

.author-primary {
  display: flex;
  align-items: center;
  gap: 0.24rem;
  flex-wrap: wrap;
}

.message.own .author-primary,
.message.own .authority-line {
  justify-content: flex-end;
}

.author-primary strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
}

.you-chip {
  display: inline-flex;
  min-height: 1.18rem;
  align-items: center;
  padding: 0.08rem 0.26rem;
  border-radius: 999px;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
  font-size: 0.54rem;
  font-weight: 820;
}

.authority-line {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.17rem;
  margin-top: 0.03rem;
  color: var(--text-tertiary);
  font-size: 0.56rem;
  line-height: 1.3;
}

.authority-line span {
  overflow-wrap: anywhere;
}

.message-bubble {
  padding: 0.52rem 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.2rem 0.7rem 0.7rem 0.7rem;
  background: var(--bg-secondary);
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}

.message.own .message-bubble {
  border-color: rgba(220, 38, 38, 0.18);
  border-radius: 0.7rem 0.2rem 0.7rem 0.7rem;
  background:
    linear-gradient(135deg, rgba(220, 38, 38, 0.055), transparent),
    var(--bg-secondary);
}

.message.system .message-bubble {
  border-style: dashed;
  border-color: rgba(124, 58, 237, 0.26);
  background:
    linear-gradient(135deg, rgba(124, 58, 237, 0.045), transparent),
    var(--bg-secondary);
}

.message-bubble p {
  margin: 0;
  overflow-wrap: anywhere;
  color: var(--text-primary);
  font-size: var(--bfp-font-meta);
  line-height: 1.48;
  white-space: pre-wrap;
}

.message-time {
  display: flex;
  align-items: center;
  gap: 0.14rem;
  margin-top: 0.14rem;
  color: var(--text-tertiary);
  font-size: 0.54rem;
}

.message.own .message-time {
  justify-content: flex-end;
}

.jump-latest {
  position: sticky;
  bottom: 0.2rem;
  left: 50%;
  z-index: 4;
  display: flex;
  width: fit-content;
  min-height: 1.9rem;
  align-items: center;
  gap: 0.2rem;
  margin: 0.4rem auto 0;
  padding: 0.28rem 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  box-shadow: var(--shadow-sm);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.composer {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.45rem;
  flex-shrink: 0;
  padding: 0.58rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.composer-field {
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.composer-field:focus-within {
  border-color: rgba(220, 38, 38, 0.4);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.05);
}

.composer textarea {
  box-sizing: border-box;
  width: 100%;
  min-height: 3.25rem;
  max-height: 8.5rem;
  padding: 0.5rem;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
  resize: vertical;
}

.composer-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.4rem;
  padding: 0.26rem 0.48rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-tertiary);
  font-size: 0.54rem;
}

.composer-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.16rem;
}

.send-button {
  display: inline-flex;
  min-width: 6.4rem;
  min-height: 2.35rem;
  align-self: stretch;
  align-items: center;
  justify-content: center;
  gap: 0.28rem;
  padding: 0.44rem 0.68rem;
  border: 1px solid #dc2626;
  border-radius: 0.56rem;
  background: #dc2626;
  color: #fff;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 820;
  cursor: pointer;
}

.send-button:hover:not(:disabled) {
  border-color: #b91c1c;
  background: #b91c1c;
}

.send-button:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.conversation-empty {
  display: grid;
  max-width: 620px;
  margin: auto;
  place-items: center;
  padding: 1.2rem;
  text-align: center;
}

.empty-illustration {
  display: grid;
  width: 4.1rem;
  height: 4.1rem;
  place-items: center;
  margin-bottom: 0.55rem;
  border-radius: 1rem;
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.conversation-empty h2 {
  margin: 0.1rem 0 0;
  font-size: var(--bfp-font-subtitle);
}

.conversation-empty > p {
  max-width: 560px;
  margin: 0.22rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.identity-preview {
  display: flex;
  justify-content: center;
  gap: 0.32rem;
  flex-wrap: wrap;
  margin-top: 0.6rem;
}

.identity-preview span {
  display: inline-flex;
  min-height: 1.7rem;
  align-items: center;
  gap: 0.2rem;
  padding: 0.25rem 0.38rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.state-panel {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.5rem;
  align-items: center;
  padding: 0.7rem;
  color: var(--text-secondary);
}

.thread-state {
  min-height: 13rem;
}

.message-state {
  min-height: 100%;
  place-content: center;
  max-width: 680px;
  margin: auto;
}

.state-icon {
  display: grid;
  width: 2.5rem;
  height: 2.5rem;
  place-items: center;
  border-radius: 0.65rem;
}

.error-tone {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.neutral-tone {
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.state-panel h3 {
  margin: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.state-panel p {
  margin: 0.1rem 0 0;
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.state-action {
  min-height: 1.95rem;
  gap: 0.18rem;
  margin-top: 0.4rem;
  padding: 0.28rem 0.38rem;
  border-radius: 0.46rem;
  font-size: var(--bfp-font-small);
  font-weight: 750;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.36rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(
    90deg,
    transparent,
    rgba(148, 163, 184, 0.16),
    transparent
  );
  animation: shimmer 1.15s infinite;
}

.skeleton-thread {
  cursor: default;
}

.thread-icon-skeleton {
  width: 2rem;
  height: 2rem;
  border-radius: 0.52rem;
}

.line {
  height: 0.46rem;
  margin-top: 0.14rem;
}

.thread-ref-skeleton {
  width: 52%;
}

.thread-title-skeleton {
  width: 82%;
  height: 0.56rem;
}

.thread-meta-skeleton {
  width: 66%;
}

.thread-status-skeleton {
  width: 3rem;
  height: 1.2rem;
  border-radius: 999px;
}

.message-loading {
  display: grid;
  gap: 0.55rem;
}

.message-loading article {
  display: grid;
  grid-template-columns: auto minmax(0, 70%);
  gap: 0.4rem;
  align-items: end;
}

.message-loading article.right {
  grid-template-columns: minmax(0, 70%);
  justify-content: end;
}

.message-loading article.right .message-avatar-skeleton {
  display: none;
}

.message-avatar-skeleton {
  width: 2rem;
  height: 2rem;
  border-radius: 999px;
}

.message-bubble-skeleton {
  height: 4rem;
  border-radius: 0.65rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 0.72rem;
}

.compact-ui .intro-card,
.compact-ui .panel-head,
.compact-ui .conversation-head,
.compact-ui .thread-row,
.compact-ui .composer {
  padding-top: 0.46rem;
  padding-bottom: 0.46rem;
}

.compact-ui .message {
  margin-top: 0.3rem;
  margin-bottom: 0.3rem;
}

.compact-ui .message-bubble {
  padding: 0.43rem 0.5rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: 0.001ms !important;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 980px) {
  .communication-shell {
    grid-template-columns: minmax(285px, 330px) minmax(0, 1fr);
  }

  .message,
  .message.own {
    grid-template-columns: minmax(0, 88%);
  }

  .message:not(.own):not(.system) {
    grid-template-columns: auto minmax(0, 84%);
  }
}

@media (max-width: 820px) {
  .content {
    padding: 0.72rem;
  }

  .communication-shell {
    display: block;
    height: min(730px, calc(100svh - 145px));
    min-height: 560px;
  }

  .threads-panel,
  .conversation-panel {
    width: 100%;
    height: 100%;
  }

  .threads-panel {
    border-right: 0;
  }

  .conversation-panel {
    display: none;
  }

  .conversation-open .threads-panel {
    display: none;
  }

  .conversation-open .conversation-panel {
    display: flex;
  }

  .mobile-back {
    display: inline-flex;
  }

  .panel-title p {
    display: none;
  }

  .thread-list {
    max-height: none;
  }
}

@media (max-width: 600px) {
  .intro-card {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .workspace-state {
    grid-column: 1 / -1;
    width: 100%;
  }

  .message,
  .message.own {
    grid-template-columns: minmax(0, 94%);
  }

  .message:not(.own):not(.system) {
    grid-template-columns: auto minmax(0, 86%);
  }

  .composer {
    grid-template-columns: 1fr;
  }

  .send-button {
    min-height: 2.2rem;
    align-self: auto;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.56rem;
  }

  .intro-card,
  .communication-shell {
    border-radius: 0.68rem;
  }

  .intro-card {
    padding: 0.56rem;
  }

  .intro-icon {
    width: 2.3rem;
    height: 2.3rem;
  }

  .intro-copy h1 {
    font-size: var(--bfp-font-section);
  }

  .intro-copy p {
    display: none;
  }

  .communication-shell {
    height: calc(100svh - 135px);
    min-height: 520px;
    margin-top: 0.42rem;
  }

  .panel-head,
  .conversation-head {
    padding: 0.5rem;
  }

  .panel-icon,
  .conversation-icon {
    width: 1.85rem;
    height: 1.85rem;
  }

  .thread-tools {
    padding: 0.4rem;
  }

  .thread-row {
    gap: 0.34rem;
    padding: 0.48rem;
  }

  .thread-icon {
    width: 1.85rem;
    height: 1.85rem;
  }

  .last-message {
    max-width: 100%;
  }

  .conversation-title h2 {
    font-size: var(--bfp-font-label);
  }

  .conversation-meta span:nth-child(2) {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .messages {
    padding: 0.5rem;
  }

  .history-note {
    max-width: 95%;
    border-radius: 0.55rem;
  }

  .avatar {
    width: 1.82rem;
    height: 1.82rem;
  }

  .message,
  .message.own {
    grid-template-columns: minmax(0, 96%);
  }

  .message:not(.own):not(.system) {
    grid-template-columns: auto minmax(0, 88%);
  }

  .message-bubble {
    padding: 0.46rem 0.5rem;
  }

  .authority-line {
    font-size: 0.54rem;
  }

  .composer {
    gap: 0.34rem;
    padding: 0.46rem;
  }

  .composer textarea {
    min-height: 2.9rem;
  }

  .composer-meta {
    gap: 0.25rem;
  }

  .composer-meta span:first-child {
    overflow: hidden;
    max-width: 78%;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

@media (max-width: 360px) {
  .content {
    padding: 0.46rem;
  }

  .intro-card {
    gap: 0.4rem;
  }

  .thread-time {
    display: none;
  }

  .thread-row {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .status-pill {
    font-size: 0.53rem;
  }

  .conversation-icon {
    display: none;
  }

  .message:not(.own):not(.system) {
    grid-template-columns: auto minmax(0, 90%);
  }

  .composer-meta span:first-child {
    max-width: 70%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .page *,
  .page *::before,
  .page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
