<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('notifications.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            v-if="initialLoading || unreadCount > 0"
            class="header-action"
            type="button"
            :disabled="initialLoading || markingAll"
            @click="askMarkAllRead"
          >
            <LoaderCircle v-if="markingAll" :size="16" class="spinning" />
            <CheckCheck v-else :size="16" />
            <span>
              {{
                markingAll
                  ? t("notifications.updating")
                  : t("notifications.markAllRead")
              }}
            </span>
          </button>

          <button
            class="header-action"
            type="button"
            :disabled="initialLoading || refreshing"
            @click="refreshNotifications"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>{{ t("notifications.refresh") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <div class="intro-main">
            <span class="intro-icon tone-red">
              <BellRing :size="22" />
            </span>

            <div>
              <span class="eyebrow">{{ t("notifications.inboxEyebrow") }}</span>
              <h1>{{ t("notifications.inboxTitle") }}</h1>
              <p>{{ t("notifications.inboxDescription") }}</p>
            </div>
          </div>

          <div class="private-chip">
            <ShieldCheck :size="16" />
            <span>{{ t("notifications.private") }}</span>
          </div>
        </section>

        <section
          v-if="loadError && !initialLoading"
          class="load-error"
          role="status"
        >
          <span class="load-error-icon">
            <CircleAlert :size="19" />
          </span>

          <div>
            <strong>{{ t("notifications.loadErrorTitle") }}</strong>
            <p>{{ t("notifications.loadErrorHelp") }}</p>
          </div>

          <button class="secondary-btn" type="button" @click="retryLoad">
            <RefreshCw :size="14" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section
          class="summary-grid"
          :aria-label="t('notifications.summaryAria')"
        >
          <article class="summary-card">
            <span class="summary-icon tone-red">
              <BellRing :size="19" />
            </span>
            <div class="summary-copy">
              <span>{{ t("notifications.unread") }}</span>
              <strong v-if="!initialLoading">{{
                loadError ? "—" : unreadCount
              }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("notifications.unreadHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-blue">
              <Inbox :size="19" />
            </span>
            <div class="summary-copy">
              <span>{{ t("notifications.allNotifications") }}</span>
              <strong v-if="!initialLoading">{{
                loadError ? "—" : notifications.length
              }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("notifications.allHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-orange">
              <Siren :size="19" />
            </span>
            <div class="summary-copy">
              <span>{{ t("notifications.operationalAlerts") }}</span>
              <strong v-if="!initialLoading">{{
                loadError ? "—" : operationalAlertCount
              }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("notifications.operationalHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-green">
              <CalendarDays :size="19" />
            </span>
            <div class="summary-copy">
              <span>{{ t("notifications.receivedToday") }}</span>
              <strong v-if="!initialLoading">{{
                loadError ? "—" : todayCount
              }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("notifications.todayHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="notifications-panel">
          <header class="panel-header">
            <div class="panel-heading">
              <span class="section-icon tone-purple">
                <Bell :size="18" />
              </span>

              <div>
                <span class="section-eyebrow">{{
                  t("notifications.activityEyebrow")
                }}</span>
                <h2>{{ t("notifications.activityTitle") }}</h2>
                <p>{{ t("notifications.activityHelp") }}</p>
              </div>
            </div>

            <span class="panel-count">
              <template v-if="!initialLoading">
                {{
                  t("notifications.itemCount", {
                    count: filteredNotifications.length,
                  })
                }}
              </template>
              <i v-else class="skeleton panel-count-skeleton"></i>
            </span>
          </header>

          <div class="filters">
            <div
              class="filter-tabs"
              :aria-label="t('notifications.readFilterAria')"
            >
              <button
                v-for="option in readFilters"
                :key="option.value"
                type="button"
                class="filter-tab"
                :class="{ active: readFilter === option.value }"
                @click="readFilter = option.value"
              >
                {{ option.label }}
                <span
                  v-if="
                    option.value === 'unread' &&
                    !initialLoading &&
                    unreadCount > 0
                  "
                >
                  {{ formatBadge(unreadCount) }}
                </span>
              </button>
            </div>

            <div class="filter-tools">
              <label class="search-box">
                <Search :size="15" />
                <input
                  v-model.trim="search"
                  type="search"
                  :placeholder="t('notifications.searchPlaceholder')"
                  :aria-label="t('notifications.searchAria')"
                />
              </label>

              <label class="select-wrap">
                <Filter :size="15" />
                <select
                  v-model="categoryFilter"
                  :aria-label="t('notifications.categoryAria')"
                >
                  <option value="all">
                    {{ t("notifications.allCategories") }}
                  </option>
                  <option value="report">{{ t("category.report") }}</option>
                  <option value="dispatch">{{ t("category.dispatch") }}</option>
                  <option value="incident">{{ t("category.incident") }}</option>
                  <option value="communication">
                    {{ t("category.communication") }}
                  </option>
                  <option value="announcement">
                    {{ t("category.announcement") }}
                  </option>
                  <option value="system">{{ t("category.system") }}</option>
                </select>
              </label>

              <button
                v-if="hasFilters"
                class="clear-btn"
                type="button"
                @click="clearFilters"
              >
                <RotateCcw :size="14" />
                {{ t("notifications.clear") }}
              </button>
            </div>
          </div>

          <div
            v-if="initialLoading"
            class="notification-list"
            :aria-label="t('notifications.loadingAria')"
          >
            <article
              v-for="n in NOTIFICATIONS_PER_PAGE"
              :key="`notification-loading-${n}`"
              class="notification-card loading-card"
            >
              <span class="skeleton notification-icon-skeleton"></span>
              <div class="notification-content">
                <div class="notification-top">
                  <div class="title-row">
                    <span class="skeleton category-skeleton"></span>
                    <span class="skeleton new-skeleton"></span>
                  </div>
                  <span class="skeleton relative-skeleton"></span>
                </div>
                <span class="skeleton title-skeleton"></span>
                <span class="skeleton message-skeleton"></span>
                <span class="skeleton message-skeleton short"></span>
                <div class="notification-footer">
                  <span class="skeleton time-skeleton"></span>
                  <span class="skeleton action-skeleton"></span>
                </div>
              </div>
            </article>
          </div>

          <div
            v-else-if="loadError && notifications.length === 0"
            class="empty-state"
          >
            <span class="empty-icon error-tone">
              <CircleAlert :size="30" />
            </span>
            <h3>{{ t("notifications.unavailableTitle") }}</h3>
            <p>{{ t("notifications.unavailableHelp") }}</p>
            <button class="empty-action" type="button" @click="retryLoad">
              <RefreshCw :size="14" />
              {{ t("common.retry") }}
            </button>
          </div>

          <div
            v-else-if="filteredNotifications.length === 0"
            class="empty-state"
          >
            <span class="empty-icon neutral-tone">
              <BellOff :size="30" />
            </span>
            <h3>
              {{
                hasFilters
                  ? t("notifications.noMatching")
                  : t("notifications.noNotifications")
              }}
            </h3>
            <p>
              {{
                hasFilters
                  ? t("notifications.noMatchingHelp")
                  : t("notifications.noNotificationsHelp")
              }}
            </p>
            <button
              v-if="hasFilters"
              class="empty-action"
              type="button"
              @click="clearFilters"
            >
              <RotateCcw :size="14" />
              {{ t("notifications.clearFilters") }}
            </button>
          </div>

          <div v-else class="notification-list">
            <article
              v-for="notification in pagedNotifications"
              :key="notification.id"
              class="notification-card"
              :class="{ unread: !notification.read_at }"
            >
              <span class="notification-icon" :class="toneClass(notification)">
                <component :is="notificationIcon(notification)" :size="20" />
              </span>

              <div class="notification-content">
                <div class="notification-top">
                  <div class="title-row">
                    <span
                      class="category-chip"
                      :class="toneClass(notification)"
                    >
                      {{ categoryLabel(notification) }}
                    </span>
                    <span v-if="!notification.read_at" class="new-badge">
                      {{ t("notifications.new") }}
                    </span>
                  </div>

                  <time :datetime="notification.created_at">
                    {{ relativeTime(notification.created_at) }}
                  </time>
                </div>

                <h3>
                  {{ notification.title || t("notifications.defaultTitle") }}
                </h3>
                <p>
                  {{
                    notification.message || t("notifications.defaultMessage")
                  }}
                </p>

                <div v-if="contextSummary(notification)" class="context-line">
                  <Info :size="13" />
                  <span>{{ contextSummary(notification) }}</span>
                </div>

                <footer class="notification-footer">
                  <span class="exact-time">
                    <Clock3 :size="13" />
                    {{ formatDateTime(notification.created_at) }}
                  </span>

                  <div class="notification-actions">
                    <button
                      v-if="!notification.read_at"
                      class="text-action"
                      type="button"
                      :disabled="markingOne === notification.id"
                      @click="markOneRead(notification)"
                    >
                      <LoaderCircle
                        v-if="markingOne === notification.id"
                        :size="14"
                        class="spinning"
                      />
                      <Check v-else :size="14" />
                      {{
                        markingOne === notification.id
                          ? t("notifications.updating")
                          : t("notifications.markAsRead")
                      }}
                    </button>

                    <button
                      v-if="notificationTarget(notification)"
                      class="view-action"
                      type="button"
                      @click="openNotification(notification)"
                    >
                      <component :is="targetIcon(notification)" :size="14" />
                      {{ targetLabel(notification) }}
                      <ChevronRight :size="14" />
                    </button>
                  </div>
                </footer>
              </div>
            </article>
          </div>

          <footer
            v-if="
              !initialLoading &&
              filteredNotifications.length > 0 &&
              totalPages > 1
            "
            class="pagination"
            :aria-label="t('notifications.paginationAria')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("notifications.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: filteredNotifications.length,
                  })
                }}
              </span>
              <strong>
                {{
                  t("notifications.pageOf", {
                    page: currentPage,
                    total: totalPages,
                  })
                }}
              </strong>
            </div>

            <div class="page-controls">
              <button
                class="page-btn"
                type="button"
                :disabled="currentPage <= 1"
                @click="changePage(currentPage - 1)"
              >
                <ChevronLeft :size="15" />
                <span>{{ t("common.previous") }}</span>
              </button>

              <div class="page-indicator" aria-hidden="true">
                <button
                  v-for="pageNumber in visiblePageNumbers"
                  :key="pageNumber"
                  type="button"
                  :class="{ active: pageNumber === currentPage }"
                  @click="changePage(pageNumber)"
                >
                  {{ pageNumber }}
                </button>
              </div>

              <button
                class="page-btn"
                type="button"
                :disabled="currentPage >= totalPages"
                @click="changePage(currentPage + 1)"
              >
                <span>{{ t("common.next") }}</span>
                <ChevronRight :size="15" />
              </button>
            </div>
          </footer>
        </section>
      </main>

      <ConfirmationModal
        v-model="markAllConfirmation"
        variant="primary"
        :title="t('notifications.markAllConfirmTitle')"
        :description="t('notifications.markAllConfirmDescription')"
        :confirm-text="t('notifications.markAllConfirmButton')"
        :loading="markingAll"
        :close-on-confirm="false"
        @confirm="confirmMarkAllRead"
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
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import { useRouter } from "vue-router";
import {
  Bell,
  BellOff,
  BellRing,
  Building2,
  CalendarDays,
  Check,
  CheckCheck,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  FileText,
  Filter,
  Flame,
  Info,
  Inbox,
  LoaderCircle,
  Megaphone,
  MessageSquareText,
  RadioTower,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  Siren,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { subscribeUser } from "../realtime/echo";
import {
  fetchAllUserNotifications,
  markAllNotificationsRead,
  markNotificationRead,
  NOTIFICATIONS_CHANGED_EVENT,
} from "../services/userNotifications";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const NOTIFICATIONS_PER_PAGE = 6;

const notificationMessages = {
  en: {
    "notifications.pageTitle": "Notifications",
    "notifications.markAllRead": "Mark all read",
    "notifications.updating": "Updating...",
    "notifications.refresh": "Refresh",
    "notifications.inboxEyebrow": "Your operational inbox",
    "notifications.inboxTitle": "Stay ahead of incident and response updates",
    "notifications.inboxDescription":
      "Report review, dispatch, station assignment, incident response, communication, announcement, and system updates are kept here for your BFP account.",
    "notifications.private": "Only visible to your account",
    "notifications.loadErrorTitle": "Notifications could not be refreshed",
    "notifications.loadErrorHelp":
      "Your current inbox remains visible. Retry to load the latest operational notifications.",
    "notifications.summaryAria": "Operational notification summary",
    "notifications.unread": "Unread",
    "notifications.unreadHelp": "Items that still need your attention",
    "notifications.allNotifications": "All notifications",
    "notifications.allHelp": "Notifications currently in your inbox",
    "notifications.operationalAlerts": "Operational alerts",
    "notifications.operationalHelp":
      "Dispatch, assignment, escalation, and urgent incident updates",
    "notifications.receivedToday": "Received today",
    "notifications.todayHelp": "Notifications received today",
    "notifications.activityEyebrow": "Inbox activity",
    "notifications.activityTitle": "Operational notification activity",
    "notifications.activityHelp":
      "Newest notifications appear first. Six items are shown per page.",
    "notifications.itemCount": "{count} item(s)",
    "notifications.readFilterAria": "Read status filter",
    "notifications.all": "All",
    "notifications.read": "Read",
    "notifications.searchPlaceholder":
      "Search title, message, incident, or report...",
    "notifications.searchAria": "Search operational notifications",
    "notifications.categoryAria": "Notification category",
    "notifications.allCategories": "All categories",
    "notifications.clear": "Clear",
    "notifications.loadingAria": "Loading operational notifications",
    "notifications.unavailableTitle": "Notifications unavailable",
    "notifications.unavailableHelp":
      "BFP-Alert could not load your operational notification inbox.",
    "notifications.noMatching": "No matching notifications",
    "notifications.noNotifications": "No notifications yet",
    "notifications.noMatchingHelp":
      "Try changing the selected filters or search terms.",
    "notifications.noNotificationsHelp":
      "Report, dispatch, assignment, incident, communication, and system updates will appear here.",
    "notifications.clearFilters": "Clear filters",
    "notifications.new": "New",
    "notifications.defaultTitle": "BFP-Alert operational update",
    "notifications.defaultMessage": "A new operational update is available.",
    "notifications.markAsRead": "Mark as read",
    "notifications.paginationAria": "Notifications pagination",
    "notifications.showingRange": "Showing {start}–{end} of {total}",
    "notifications.pageOf": "Page {page} of {total}",
    "notifications.markAllConfirmTitle": "Mark all notifications as read?",
    "notifications.markAllConfirmDescription":
      "This updates your personal BFP notification inbox only. It does not change incident or report status.",
    "notifications.markAllConfirmButton": "Mark all read",
    "notifications.updatedTitle": "Notifications updated",
    "notifications.updatedMessage":
      "All notifications have been marked as read.",
    "notifications.updateErrorTitle": "Unable to update notification",
    "notifications.updateErrorMessage":
      "The notification could not be marked as read.",
    "notifications.markAllErrorTitle": "Unable to mark all as read",
    "notifications.markAllErrorMessage":
      "Your notifications could not be updated.",
    "notifications.loadErrorFallback":
      "Your notifications could not be loaded. Please try again.",
    "notifications.timeUnavailable": "Time unavailable",
    "notifications.justNow": "Just now",
    "notifications.minutesAgo": "{count} min ago",
    "notifications.hoursAgo": "{count} hr ago",
    "notifications.daysAgo": "{count} day(s) ago",
    "notifications.station": "Station {id}",
    "target.viewReport": "View report",
    "target.viewIncident": "View incident",
    "target.viewDispatch": "Open dispatch",
    "target.viewAssignments": "Open assignments",
    "target.viewCommunication": "Open communication",
    "target.viewAnnouncements": "View announcements",
    "target.open": "Open",
    "category.report": "Report",
    "category.dispatch": "Dispatch / Assignment",
    "category.incident": "Incident",
    "category.communication": "Communication",
    "category.announcement": "Announcement",
    "category.system": "System",
  },
  fil: {
    "notifications.pageTitle": "Mga Notification",
    "notifications.markAllRead": "Markahang nabasa lahat",
    "notifications.updating": "Ina-update...",
    "notifications.refresh": "I-refresh",
    "notifications.inboxEyebrow": "Iyong operational inbox",
    "notifications.inboxTitle":
      "Manatiling updated sa incident at response activity",
    "notifications.inboxDescription":
      "Dito nakaayos ang mga update sa report review, dispatch, station assignment, incident response, communication, announcement, at system para sa iyong BFP account.",
    "notifications.private": "Para lamang sa iyong account",
    "notifications.loadErrorTitle": "Hindi na-refresh ang mga notification",
    "notifications.loadErrorHelp":
      "Makikita pa rin ang kasalukuyang inbox. Subukan muli para makuha ang pinakabagong operational notifications.",
    "notifications.summaryAria": "Buod ng operational notifications",
    "notifications.unread": "Hindi pa nababasa",
    "notifications.unreadHelp": "Mga item na kailangan mo pang pansinin",
    "notifications.allNotifications": "Lahat ng notification",
    "notifications.allHelp": "Mga notification na nasa iyong inbox",
    "notifications.operationalAlerts": "Operational alerts",
    "notifications.operationalHelp":
      "Dispatch, assignment, escalation, at agarang incident updates",
    "notifications.receivedToday": "Natanggap ngayong araw",
    "notifications.todayHelp": "Mga notification na natanggap ngayong araw",
    "notifications.activityEyebrow": "Aktibidad ng inbox",
    "notifications.activityTitle": "Aktibidad ng operational notifications",
    "notifications.activityHelp":
      "Nauuna ang pinakabagong notification. Anim na item ang ipinapakita bawat pahina.",
    "notifications.itemCount": "{count} item",
    "notifications.readFilterAria": "Filter ayon sa nabasa",
    "notifications.all": "Lahat",
    "notifications.read": "Nabasa",
    "notifications.searchPlaceholder":
      "Hanapin ang title, mensahe, incident, o report...",
    "notifications.searchAria": "Maghanap ng operational notification",
    "notifications.categoryAria": "Kategorya ng notification",
    "notifications.allCategories": "Lahat ng kategorya",
    "notifications.clear": "I-clear",
    "notifications.loadingAria": "Naglo-load ng operational notifications",
    "notifications.unavailableTitle": "Hindi makuha ang mga notification",
    "notifications.unavailableHelp":
      "Hindi ma-load ng BFP-Alert ang iyong operational notification inbox.",
    "notifications.noMatching": "Walang tumutugmang notification",
    "notifications.noNotifications": "Wala pang notification",
    "notifications.noMatchingHelp":
      "Subukang baguhin ang napiling filters o search terms.",
    "notifications.noNotificationsHelp":
      "Dito lalabas ang report, dispatch, assignment, incident, communication, at system updates.",
    "notifications.clearFilters": "I-clear ang filters",
    "notifications.new": "Bago",
    "notifications.defaultTitle": "Operational update mula sa BFP-Alert",
    "notifications.defaultMessage": "May bagong operational update.",
    "notifications.markAsRead": "Markahang nabasa",
    "notifications.paginationAria": "Paglipat ng pahina ng notifications",
    "notifications.showingRange": "Ipinapakita ang {start}–{end} sa {total}",
    "notifications.pageOf": "Pahina {page} ng {total}",
    "notifications.markAllConfirmTitle":
      "Markahan bang nabasa ang lahat ng notification?",
    "notifications.markAllConfirmDescription":
      "Personal BFP notification inbox mo lamang ang maa-update. Hindi nito babaguhin ang incident o report status.",
    "notifications.markAllConfirmButton": "Markahang nabasa lahat",
    "notifications.updatedTitle": "Na-update ang mga notification",
    "notifications.updatedMessage":
      "Namarkahan nang nabasa ang lahat ng notification.",
    "notifications.updateErrorTitle": "Hindi ma-update ang notification",
    "notifications.updateErrorMessage":
      "Hindi mamarkahang nabasa ang notification.",
    "notifications.markAllErrorTitle": "Hindi mamarkahang nabasa ang lahat",
    "notifications.markAllErrorMessage":
      "Hindi ma-update ang iyong notifications.",
    "notifications.loadErrorFallback":
      "Hindi ma-load ang iyong notifications. Subukan muli.",
    "notifications.timeUnavailable": "Walang oras",
    "notifications.justNow": "Ngayon lang",
    "notifications.minutesAgo": "{count} min ang nakalipas",
    "notifications.hoursAgo": "{count} oras ang nakalipas",
    "notifications.daysAgo": "{count} araw ang nakalipas",
    "notifications.station": "Estasyon {id}",
    "target.viewReport": "Tingnan ang report",
    "target.viewIncident": "Tingnan ang incident",
    "target.viewDispatch": "Buksan ang dispatch",
    "target.viewAssignments": "Buksan ang assignments",
    "target.viewCommunication": "Buksan ang communication",
    "target.viewAnnouncements": "Tingnan ang announcements",
    "target.open": "Buksan",
    "category.report": "Report",
    "category.dispatch": "Dispatch / Assignment",
    "category.incident": "Incident",
    "category.communication": "Communication",
    "category.announcement": "Announcement",
    "category.system": "System",
  },
};

const router = useRouter();
const { theme, toggleTheme, compactLayout, reducedMotion } = useTheme();
const { user } = useAuth();
const { t, locale } = useI18n(notificationMessages);

const notifications = ref([]);
const serverUnreadCount = ref(0);
const initialLoading = ref(true);
const refreshing = ref(false);
const markingAll = ref(false);
const markingOne = ref(null);
const loadError = ref(false);
const markAllConfirmation = ref(false);

const readFilter = ref("all");
const categoryFilter = ref("all");
const search = ref("");
const currentPage = ref(1);

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

let unsubscribeRealtime = null;

const readFilters = computed(() => [
  { value: "all", label: t("notifications.all") },
  { value: "unread", label: t("notifications.unread") },
  { value: "read", label: t("notifications.read") },
]);

const unreadCount = computed(() => {
  const local = notifications.value.filter((item) => !item.read_at).length;
  return Math.max(local, Number(serverUnreadCount.value || 0));
});

const operationalAlertCount = computed(
  () => notifications.value.filter((item) => isOperationalAlert(item)).length,
);

const todayCount = computed(
  () => notifications.value.filter((item) => isToday(item.created_at)).length,
);

const hasFilters = computed(
  () =>
    readFilter.value !== "all" ||
    categoryFilter.value !== "all" ||
    Boolean(search.value),
);

const filteredNotifications = computed(() => {
  const query = search.value.toLowerCase();

  return [...notifications.value]
    .sort((a, b) => timestamp(b.created_at) - timestamp(a.created_at))
    .filter((notification) => {
      if (readFilter.value === "unread" && notification.read_at) return false;
      if (readFilter.value === "read" && !notification.read_at) return false;

      const category = notificationCategory(notification);
      if (categoryFilter.value !== "all" && category !== categoryFilter.value) {
        return false;
      }

      if (query) {
        const haystack = [
          notification.title,
          notification.message,
          notification.type,
          categoryLabel(notification),
          contextSummary(notification),
        ]
          .filter(Boolean)
          .join(" ")
          .toLowerCase();

        if (!haystack.includes(query)) return false;
      }

      return true;
    });
});

const totalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(filteredNotifications.value.length / NOTIFICATIONS_PER_PAGE),
  ),
);

const pagedNotifications = computed(() => {
  const start = (currentPage.value - 1) * NOTIFICATIONS_PER_PAGE;
  return filteredNotifications.value.slice(
    start,
    start + NOTIFICATIONS_PER_PAGE,
  );
});

const pageStart = computed(() =>
  filteredNotifications.value.length
    ? (currentPage.value - 1) * NOTIFICATIONS_PER_PAGE + 1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    currentPage.value * NOTIFICATIONS_PER_PAGE,
    filteredNotifications.value.length,
  ),
);

const visiblePageNumbers = computed(() => {
  if (totalPages.value <= 5) {
    return Array.from({ length: totalPages.value }, (_, index) => index + 1);
  }

  const start = Math.max(
    1,
    Math.min(currentPage.value - 2, totalPages.value - 4),
  );

  return Array.from({ length: 5 }, (_, index) => start + index);
});

watch([readFilter, categoryFilter, search], () => {
  currentPage.value = 1;
});

watch(totalPages, (value) => {
  if (currentPage.value > value) currentPage.value = value;
});

function notify(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}

async function loadNotifications({ silent = false, refresh = false } = {}) {
  if (!silent) {
    if (refresh && notifications.value.length) {
      refreshing.value = true;
    } else {
      initialLoading.value = true;
    }
  }

  try {
    const payload = await fetchAllUserNotifications();
    notifications.value = payload?.notifications || [];
    serverUnreadCount.value = Number(payload?.unread_count || 0);
    loadError.value = false;
  } catch (error) {
    loadError.value = true;

    if (!silent || !notifications.value.length) {
      notify(
        "error",
        t("notifications.loadErrorTitle"),
        firstApiError(error, t("notifications.loadErrorFallback")),
      );
    }
  } finally {
    if (!silent) {
      initialLoading.value = false;
      refreshing.value = false;
    }
  }
}

async function refreshNotifications() {
  await loadNotifications({ refresh: true });
}

async function retryLoad() {
  await loadNotifications({
    refresh: Boolean(notifications.value.length),
  });
}

async function markOneRead(notification) {
  if (
    !notification ||
    notification.read_at ||
    markingOne.value === notification.id
  ) {
    return;
  }

  markingOne.value = notification.id;

  try {
    const payload = await markNotificationRead(notification.id);
    notification.read_at =
      payload?.notification?.read_at || new Date().toISOString();
    serverUnreadCount.value = Math.max(
      0,
      Number(serverUnreadCount.value || 0) - 1,
    );
  } catch (error) {
    notify(
      "error",
      t("notifications.updateErrorTitle"),
      firstApiError(error, t("notifications.updateErrorMessage")),
    );
  } finally {
    markingOne.value = null;
  }
}

function askMarkAllRead() {
  if (unreadCount.value === 0 || markingAll.value || initialLoading.value)
    return;
  markAllConfirmation.value = true;
}

async function confirmMarkAllRead({ close } = {}) {
  if (unreadCount.value === 0 || markingAll.value) {
    close?.();
    markAllConfirmation.value = false;
    return;
  }

  markingAll.value = true;

  try {
    await markAllNotificationsRead();
    const now = new Date().toISOString();

    notifications.value = notifications.value.map((notification) => ({
      ...notification,
      read_at: notification.read_at || now,
    }));

    serverUnreadCount.value = 0;

    notify(
      "success",
      t("notifications.updatedTitle"),
      t("notifications.updatedMessage"),
    );

    close?.();
    markAllConfirmation.value = false;
  } catch (error) {
    notify(
      "error",
      t("notifications.markAllErrorTitle"),
      firstApiError(error, t("notifications.markAllErrorMessage")),
    );
  } finally {
    markingAll.value = false;
  }
}

async function openNotification(notification) {
  if (!notification.read_at) {
    await markOneRead(notification);
  }

  const target = notificationTarget(notification);
  if (target) await router.push(target);
}

function notificationCategory(notification) {
  const type = String(notification?.type || "").toLowerCase();
  const text =
    `${type} ${notification?.title || ""} ${notification?.message || ""}`.toLowerCase();

  if (
    /(dispatch|station.?assignment|assignment|response team|truck|personnel assigned)/.test(
      text,
    )
  ) {
    return "dispatch";
  }

  if (/(communication|message|reply|information request)/.test(text)) {
    return "communication";
  }

  if (type.startsWith("report.") || /\breport\b/.test(text)) {
    return "report";
  }

  if (
    type.startsWith("incident.") ||
    /\bincident\b|fire status|contained|on scene/.test(text)
  ) {
    return "incident";
  }

  if (/(announcement|advisory|broadcast)/.test(text)) {
    return "announcement";
  }

  return "system";
}

function isOperationalAlert(notification) {
  const text =
    `${notification?.type || ""} ${notification?.title || ""} ${notification?.message || ""}`.toLowerCase();

  return /(critical|urgent|dispatch|assignment|escalat|respond|on scene|contained|information request)/.test(
    text,
  );
}

function categoryLabel(notification) {
  return t(`category.${notificationCategory(notification)}`);
}

function notificationIcon(notification) {
  const category = notificationCategory(notification);

  if (category === "report") return FileText;
  if (category === "dispatch") return RadioTower;
  if (category === "incident") return Flame;
  if (category === "communication") return MessageSquareText;
  if (category === "announcement") return Megaphone;

  return Bell;
}

function toneClass(notification) {
  return `tone-${notificationCategory(notification)}`;
}

function notificationTarget(notification) {
  const data = notification?.data || {};
  const safePath = String(data.path || data.url || "");

  if (safePath.startsWith("/admin/")) {
    return safePath;
  }

  if (data.report_id) {
    return `/admin/reports/${data.report_id}`;
  }

  if (data.incident_id) {
    if (notificationCategory(notification) === "communication") {
      return `/admin/communication?incident=${data.incident_id}`;
    }

    if (notificationCategory(notification) === "dispatch") {
      return `/admin/dispatch?incident=${data.incident_id}`;
    }

    return `/admin/incidents/${data.incident_id}`;
  }

  if (
    data.station_assignment_id ||
    data.assignment_id ||
    notificationCategory(notification) === "dispatch"
  ) {
    return "/admin/station-assignments";
  }

  if (data.announcement_id && safePath.startsWith("/admin/")) {
    return safePath;
  }

  return null;
}

function targetLabel(notification) {
  const category = notificationCategory(notification);
  const data = notification?.data || {};

  if (data.report_id) return t("target.viewReport");
  if (category === "communication") return t("target.viewCommunication");
  if (category === "dispatch") {
    return data.station_assignment_id || data.assignment_id
      ? t("target.viewAssignments")
      : t("target.viewDispatch");
  }
  if (data.incident_id) return t("target.viewIncident");
  if (category === "announcement") return t("target.viewAnnouncements");

  return t("target.open");
}

function targetIcon(notification) {
  const category = notificationCategory(notification);

  if (category === "report") return FileText;
  if (category === "dispatch") return Building2;
  if (category === "communication") return MessageSquareText;
  if (category === "incident") return Flame;
  if (category === "announcement") return Megaphone;

  return ChevronRight;
}

function contextSummary(notification) {
  const data = notification?.data || {};
  const pieces = [];

  if (data.reference_number) {
    pieces.push(data.reference_number);
  } else if (data.report_reference) {
    pieces.push(data.report_reference);
  } else if (data.incident_number) {
    pieces.push(data.incident_number);
  }

  if (data.station_name) {
    pieces.push(data.station_name);
  } else if (data.station_id) {
    pieces.push(t("notifications.station", { id: data.station_id }));
  }

  if (data.status) {
    pieces.push(statusLabel(data.status));
  }

  return pieces.join(" · ");
}

function statusLabel(value) {
  const key = String(value || "")
    .trim()
    .toLowerCase()
    .replaceAll("-", "_")
    .replaceAll(" ", "_");

  const translated = t(`status.${key}`);
  return translated !== `status.${key}` ? translated : humanize(value);
}

function clearFilters() {
  readFilter.value = "all";
  categoryFilter.value = "all";
  search.value = "";
  currentPage.value = 1;
}

function changePage(pageNumber) {
  currentPage.value = Math.min(totalPages.value, Math.max(1, pageNumber));
}

function formatBadge(value) {
  const count = Number(value || 0);
  return count > 99 ? "99+" : String(count);
}

function timestamp(value) {
  const parsed = value ? new Date(value).getTime() : 0;
  return Number.isFinite(parsed) ? parsed : 0;
}

function isToday(value) {
  if (!value) return false;
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return false;
  const now = new Date();

  return (
    date.getFullYear() === now.getFullYear() &&
    date.getMonth() === now.getMonth() &&
    date.getDate() === now.getDate()
  );
}

function relativeTime(value) {
  if (!value) return t("notifications.timeUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("notifications.timeUnavailable");

  const diffMs = Math.max(0, Date.now() - date.getTime());
  const diffMinutes = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMinutes < 1) return t("notifications.justNow");
  if (diffMinutes < 60)
    return t("notifications.minutesAgo", { count: diffMinutes });
  if (diffHours < 24) return t("notifications.hoursAgo", { count: diffHours });
  if (diffDays < 7) return t("notifications.daysAgo", { count: diffDays });

  return formatDateTime(value);
}

function formatDateTime(value) {
  if (!value) return t("notifications.timeUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("notifications.timeUnavailable");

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

function humanize(value) {
  return String(value || "")
    .replace(/[_-]+/g, " ")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function handleNotificationsChanged() {
  loadNotifications({ silent: true });
}

onMounted(async () => {
  await loadNotifications();

  window.addEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationsChanged,
  );

  unsubscribeRealtime = subscribeUser(user.value?.id, {
    onNotification: () => {
      window.dispatchEvent(new CustomEvent(NOTIFICATIONS_CHANGED_EVENT));
    },
  });
});

onBeforeUnmount(() => {
  window.removeEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationsChanged,
  );

  unsubscribeRealtime?.();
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
  width: min(1160px, 100%);
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.header-action,
.secondary-btn,
.filter-tab,
.clear-btn,
.text-action,
.view-action,
.empty-action,
.page-btn {
  font: inherit;
}

.header-action,
.secondary-btn {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.42rem 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.header-action:hover:not(:disabled),
.secondary-btn:hover:not(:disabled) {
  border-color: rgba(220, 38, 38, 0.42);
  color: #dc2626;
}

.header-action:disabled,
.secondary-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.intro-card,
.summary-card,
.notifications-panel,
.load-error {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.76rem;
  border-radius: 0.82rem;
}

.intro-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.62rem;
}

.intro-icon,
.section-icon,
.summary-icon,
.load-error-icon,
.notification-icon,
.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.intro-icon {
  width: 2.65rem;
  height: 2.65rem;
  border-radius: 0.7rem;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.055em;
  text-transform: uppercase;
}

.intro-card h1 {
  margin: 0.05rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.intro-card p {
  max-width: 800px;
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.private-chip {
  display: inline-flex;
  min-height: 1.9rem;
  align-items: center;
  gap: 0.3rem;
  flex-shrink: 0;
  padding: 0.3rem 0.48rem;
  border: 1px solid rgba(22, 163, 74, 0.2);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.07);
  color: #15803d;
  font-size: var(--bfp-font-small);
  font-weight: 780;
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  margin-top: 0.6rem;
  padding: 0.58rem 0.65rem;
  border-color: rgba(220, 38, 38, 0.2);
  border-radius: 0.68rem;
  background: rgba(220, 38, 38, 0.04);
}

.load-error-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.55rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin: 0.08rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.46rem;
  margin-top: 0.6rem;
}

.summary-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.5rem;
  border-radius: 0.62rem;
}

.summary-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.summary-copy {
  min-width: 0;
}

.summary-copy > span,
.summary-copy > small,
.summary-copy > strong {
  display: block;
}

.summary-copy > span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.summary-copy > strong {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-stat);
  line-height: 1;
}

.summary-copy > small {
  overflow: hidden;
  margin-top: 0.04rem;
  color: var(--text-tertiary);
  font-size: 0.59rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.notifications-panel {
  overflow: hidden;
  margin-top: 0.6rem;
  border-radius: 0.82rem;
}

.panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  padding: 0.64rem 0.7rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
}

.section-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.panel-heading h2 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-section);
}

.panel-heading p {
  margin: 0.04rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.panel-count {
  display: inline-flex;
  min-width: 4.5rem;
  min-height: 1.7rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.2rem 0.38rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.filters {
  padding: 0.54rem 0.65rem;
  border-bottom: 1px solid var(--border-light);
}

.filter-tabs,
.filter-tools {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.filter-tabs {
  margin-bottom: 0.45rem;
}

.filter-tab,
.clear-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.24rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
  cursor: pointer;
}

.filter-tab {
  min-height: 1.95rem;
  padding: 0.3rem 0.48rem;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 780;
}

.filter-tab > span {
  display: inline-flex;
  min-width: 1.2rem;
  height: 1.2rem;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
  font-size: 0.56rem;
}

.filter-tab:hover,
.filter-tab.active,
.clear-btn:hover {
  border-color: rgba(220, 38, 38, 0.42);
  color: #dc2626;
  background: rgba(220, 38, 38, 0.05);
}

.search-box,
.select-wrap {
  display: flex;
  min-height: 2.25rem;
  align-items: center;
  gap: 0.35rem;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-box {
  min-width: 250px;
  flex: 1;
  padding: 0 0.5rem;
}

.search-box input,
.select-wrap select {
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
}

.search-box input {
  min-width: 0;
  width: 100%;
  padding: 0.4rem 0;
  border: 0;
  outline: 0;
  background: transparent;
}

.select-wrap {
  padding-left: 0.5rem;
}

.select-wrap select {
  min-width: 170px;
  min-height: 2.15rem;
  padding-right: 0.45rem;
  border: 0;
  outline: 0;
  background: transparent;
  color-scheme: light;
}

.select-wrap select option {
  background: #fff;
  color: #111827;
}

:global(html[data-theme="dark"]) .select-wrap select {
  color-scheme: dark;
}

:global(html[data-theme="dark"]) .select-wrap select option {
  background: #0b0b0b;
  color: #fff;
}

.clear-btn {
  min-height: 2.25rem;
  padding: 0.34rem 0.48rem;
  border-radius: 0.54rem;
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.notification-list {
  display: flex;
  flex-direction: column;
  min-height: 31rem;
}

.notification-card {
  display: flex;
  gap: 0.65rem;
  min-height: 5.1rem;
  box-sizing: border-box;
  padding: 0.68rem 0.72rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
  transition: background-color 0.14s ease;
}

.notification-card:last-child {
  border-bottom: 0;
}

.notification-card:hover:not(.loading-card) {
  background: var(--bg-primary);
}

.notification-card.unread {
  background:
    linear-gradient(90deg, rgba(220, 38, 38, 0.06), transparent 32%),
    var(--bg-secondary);
}

.notification-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.62rem;
}

.notification-content {
  min-width: 0;
  flex: 1;
}

.notification-top,
.title-row,
.notification-footer,
.notification-actions,
.exact-time,
.context-line {
  display: flex;
  align-items: center;
}

.notification-top {
  justify-content: space-between;
  gap: 0.55rem;
  margin-bottom: 0.28rem;
}

.title-row {
  gap: 0.3rem;
  flex-wrap: wrap;
}

.notification-top time {
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-size: 0.59rem;
}

.category-chip,
.new-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  font-size: 0.56rem;
  font-weight: 820;
}

.category-chip {
  padding: 0.13rem 0.3rem;
}

.new-badge {
  padding: 0.13rem 0.3rem;
  background: #dc2626;
  color: #fff;
}

.notification-content h3 {
  margin: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  line-height: 1.28;
}

.notification-content > p {
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.context-line {
  width: fit-content;
  max-width: 100%;
  gap: 0.25rem;
  margin-top: 0.34rem;
  padding: 0.23rem 0.34rem;
  border-radius: 0.45rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.59rem;
}

.notification-footer {
  justify-content: space-between;
  gap: 0.55rem;
  margin-top: 0.42rem;
}

.exact-time {
  gap: 0.22rem;
  color: var(--text-tertiary);
  font-size: 0.58rem;
}

.notification-actions {
  justify-content: flex-end;
  gap: 0.32rem;
  flex-wrap: wrap;
}

.text-action,
.view-action {
  display: inline-flex;
  min-height: 1.9rem;
  align-items: center;
  justify-content: center;
  gap: 0.22rem;
  padding: 0.28rem 0.4rem;
  border-radius: 0.46rem;
  font-size: var(--bfp-font-small);
  font-weight: 780;
  cursor: pointer;
}

.text-action {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.view-action {
  border: 1px solid rgba(220, 38, 38, 0.24);
  background: rgba(220, 38, 38, 0.06);
  color: #dc2626;
}

.text-action:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.55rem;
  padding: 0.56rem 0.65rem;
  border-top: 1px solid var(--border-light);
}

.page-summary span,
.page-summary strong {
  display: block;
}

.page-summary span {
  color: var(--text-tertiary);
  font-size: 0.58rem;
}

.page-summary strong {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-small);
}

.page-controls {
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.page-btn,
.page-indicator button {
  display: inline-flex;
  min-width: 1.9rem;
  min-height: 1.9rem;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--border-light);
  border-radius: 0.44rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.page-btn {
  gap: 0.18rem;
  padding: 0.28rem 0.38rem;
}

.page-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.page-indicator {
  display: flex;
  gap: 0.22rem;
}

.page-indicator button.active {
  border-color: #dc2626;
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
}

.empty-state {
  display: grid;
  min-height: 21rem;
  place-items: center;
  align-content: center;
  padding: 1rem;
  text-align: center;
}

.empty-icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.75rem;
}

.empty-state h3 {
  margin: 0.45rem 0 0;
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 560px;
  margin: 0.15rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.empty-action {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  gap: 0.22rem;
  margin-top: 0.45rem;
  padding: 0.3rem 0.42rem;
  border: 1px solid var(--border-light);
  border-radius: 0.46rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
  cursor: pointer;
}

.tone-red {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.tone-blue,
.tone-incident {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.tone-orange,
.tone-dispatch {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.tone-green {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.tone-purple,
.tone-communication {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.tone-report {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.tone-announcement {
  background: rgba(202, 138, 4, 0.09);
  color: #a16207;
}

.tone-system {
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.error-tone {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.neutral-tone {
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.34rem;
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

.summary-skeleton {
  width: 2rem;
  height: 1rem;
  margin-top: 0.08rem;
}

.panel-count-skeleton {
  width: 3.5rem;
  height: 0.55rem;
}

.notification-icon-skeleton {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.62rem;
}

.category-skeleton {
  width: 4rem;
  height: 1rem;
}

.new-skeleton {
  width: 2rem;
  height: 1rem;
}

.relative-skeleton {
  width: 4.5rem;
  height: 0.48rem;
}

.title-skeleton {
  width: 46%;
  height: 0.64rem;
}

.message-skeleton {
  width: 85%;
  height: 0.48rem;
  margin-top: 0.28rem;
}

.message-skeleton.short {
  width: 58%;
}

.time-skeleton {
  width: 8rem;
  height: 0.45rem;
}

.action-skeleton {
  width: 5rem;
  height: 1.6rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 0.72rem;
}

.compact-ui .intro-card,
.compact-ui .panel-header,
.compact-ui .filters,
.compact-ui .notification-card {
  padding-top: 0.48rem;
  padding-bottom: 0.48rem;
}

.compact-ui .summary-grid,
.compact-ui .notifications-panel {
  margin-top: 0.42rem;
}

.compact-ui .summary-card {
  padding: 0.4rem;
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

@media (max-width: 900px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 700px) {
  .content {
    padding: 0.72rem;
  }

  .intro-card {
    align-items: flex-start;
  }

  .private-chip {
    max-width: 36%;
  }

  .filter-tools {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(150px, 0.55fr) auto;
  }

  .search-box {
    min-width: 0;
  }

  .notification-footer {
    align-items: flex-end;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.56rem;
  }

  .intro-card,
  .notifications-panel {
    border-radius: 0.68rem;
  }

  .intro-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    padding: 0.56rem;
  }

  .intro-main {
    align-items: flex-start;
  }

  .intro-icon {
    width: 2.3rem;
    height: 2.3rem;
  }

  .intro-card h1 {
    font-size: var(--bfp-font-section);
  }

  .intro-card p {
    font-size: var(--bfp-font-small);
  }

  .private-chip {
    max-width: none;
    width: fit-content;
  }

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.34rem;
    margin-top: 0.42rem;
  }

  .summary-card {
    min-height: 3.35rem;
    padding: 0.4rem;
  }

  .summary-icon {
    width: 1.82rem;
    height: 1.82rem;
  }

  .summary-copy > strong {
    font-size: 1.08rem;
  }

  .summary-copy > small {
    white-space: normal;
  }

  .notifications-panel {
    margin-top: 0.42rem;
  }

  .panel-header {
    padding: 0.52rem;
  }

  .panel-heading p {
    display: none;
  }

  .filters {
    padding: 0.44rem 0.5rem;
  }

  .filter-tabs {
    gap: 0.28rem;
    margin-bottom: 0.36rem;
  }

  .filter-tools {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.3rem;
  }

  .search-box {
    grid-column: 1 / -1;
  }

  .select-wrap {
    min-width: 0;
  }

  .select-wrap select {
    min-width: 0;
    width: 100%;
  }

  .notification-list {
    min-height: 28rem;
  }

  .notification-card {
    gap: 0.46rem;
    min-height: 0;
    padding: 0.54rem;
  }

  .notification-icon {
    width: 2rem;
    height: 2rem;
  }

  .notification-top {
    align-items: flex-start;
    gap: 0.35rem;
  }

  .notification-content > p {
    font-size: var(--bfp-font-small);
  }

  .notification-footer {
    display: grid;
    gap: 0.35rem;
  }

  .notification-actions {
    justify-content: flex-start;
  }

  .pagination {
    display: grid;
    gap: 0.4rem;
  }

  .page-summary {
    text-align: center;
  }

  .page-controls {
    justify-content: center;
  }
}

@media (max-width: 360px) {
  .content {
    padding: 0.46rem;
  }

  .summary-card {
    gap: 0.28rem;
    padding: 0.34rem;
  }

  .summary-icon {
    width: 1.7rem;
    height: 1.7rem;
  }

  .panel-count {
    display: none;
  }

  .filter-tools {
    grid-template-columns: 1fr 1fr;
  }

  .page-btn span {
    display: none;
  }

  .page-indicator button:nth-child(n + 4) {
    display: none;
  }

  .exact-time {
    font-size: 0.55rem;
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
