<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="citizen-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('notifications.title')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            v-if="initialLoading || unreadCount > 0"
            class="action-btn header-action"
            type="button"
            :disabled="initialLoading || markingAll"
            @click="askMarkAllRead"
          >
            <LoaderCircle
              v-if="markingAll"
              :size="17"
              class="spinning"
            />
            <CheckCheck v-else :size="17" />
            <span>
              {{
                markingAll
                  ? t("notifications.updating")
                  : t("notifications.markAllRead")
              }}
            </span>
          </button>

          <button
            class="action-btn header-action"
            type="button"
            :disabled="initialLoading || refreshing"
            @click="refreshNotifications"
          >
            <RefreshCw
              :size="17"
              :class="{ spinning: refreshing }"
            />
            <span>{{ t("notifications.refresh") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="intro-card">
          <div class="intro-main">
            <div class="intro-icon tone-red">
              <BellRing :size="22" />
            </div>

            <div>
              <p class="eyebrow">
                {{ t("notifications.inboxEyebrow") }}
              </p>
              <h2>{{ t("notifications.inboxTitle") }}</h2>
              <p class="intro-description">
                {{ t("notifications.inboxDescription") }}
              </p>
            </div>
          </div>

          <div class="private-chip">
            <ShieldCheck :size="18" />
            <span>{{ t("notifications.private") }}</span>
          </div>
        </section>

        <section
          v-if="loadError && !initialLoading"
          class="load-error"
          role="status"
        >
          <div class="load-error-icon">
            <CircleAlert :size="19" />
          </div>

          <div>
            <strong>{{ t("notifications.loadErrorTitle") }}</strong>
            <p>{{ t("notifications.loadErrorHelp") }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            @click="retryLoad"
          >
            <RefreshCw :size="15" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section
          class="summary-grid"
          :aria-label="t('notifications.summaryAria')"
        >
          <article class="summary-card">
            <div class="summary-icon tone-red">
              <BellRing :size="20" />
            </div>
            <div class="summary-copy">
              <span class="summary-label">
                {{ t("notifications.unread") }}
              </span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : unreadCount }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("notifications.unreadHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-blue">
              <Inbox :size="20" />
            </div>
            <div class="summary-copy">
              <span class="summary-label">
                {{ t("notifications.allNotifications") }}
              </span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : notifications.length }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("notifications.allHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-orange">
              <TriangleAlert :size="20" />
            </div>
            <div class="summary-copy">
              <span class="summary-label">
                {{ t("notifications.emergencyAlerts") }}
              </span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : emergencyCount }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("notifications.emergencyHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-green">
              <CalendarDays :size="20" />
            </div>
            <div class="summary-copy">
              <span class="summary-label">
                {{ t("notifications.receivedToday") }}
              </span>
              <strong v-if="!initialLoading">
                {{ loadError ? "—" : todayCount }}
              </strong>
              <span
                v-else
                class="skeleton summary-value-skeleton"
              ></span>
              <small>{{ t("notifications.todayHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="notifications-panel">
          <div class="panel-header">
            <div class="panel-heading">
              <div class="section-icon tone-purple">
                <Bell :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("notifications.activityEyebrow") }}
                </span>
                <h3>{{ t("notifications.activityTitle") }}</h3>
                <p>{{ t("notifications.activityHelp") }}</p>
              </div>
            </div>

            <div class="panel-count">
              <span v-if="!initialLoading">
                {{
                  t("notifications.itemCount", {
                    count: filteredNotifications.length,
                  })
                }}
              </span>
              <span
                v-else
                class="skeleton panel-count-skeleton"
              ></span>
            </div>
          </div>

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
                    unreadCount
                  "
                >
                  {{ unreadCount }}
                </span>
              </button>
            </div>

            <div class="filter-tools">
              <label class="search-box">
                <Search :size="17" />
                <input
                  v-model.trim="search"
                  type="search"
                  :placeholder="t('notifications.searchPlaceholder')"
                  :aria-label="t('notifications.searchAria')"
                />
              </label>

              <label class="select-wrap">
                <Filter :size="16" />
                <select
                  v-model="categoryFilter"
                  :aria-label="t('notifications.categoryAria')"
                >
                  <option value="all">
                    {{ t("notifications.allCategories") }}
                  </option>
                  <option value="report">
                    {{ t("category.report") }}
                  </option>
                  <option value="incident">
                    {{ t("category.incident") }}
                  </option>
                  <option value="emergency">
                    {{ t("category.emergency") }}
                  </option>
                  <option value="announcement">
                    {{ t("category.announcement") }}
                  </option>
                  <option value="safety">
                    {{ t("category.safety") }}
                  </option>
                  <option value="system">
                    {{ t("category.system") }}
                  </option>
                </select>
              </label>

              <button
                v-if="hasFilters"
                class="clear-btn"
                type="button"
                @click="clearFilters"
              >
                <RotateCcw :size="16" />
                {{ t("notifications.clear") }}
              </button>
            </div>
          </div>

          <!--
            Initial load keeps the real list structure visible.
            Only API-owned notification fields are skeletonized.
          -->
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
              <div class="notification-icon tone-system">
                <Bell :size="21" />
              </div>

              <div class="notification-content">
                <div class="notification-top">
                  <div class="title-row">
                    <span
                      class="skeleton skeleton-category"
                    ></span>
                    <span
                      class="skeleton skeleton-new-badge"
                    ></span>
                  </div>

                  <span class="skeleton skeleton-relative-time"></span>
                </div>

                <span class="skeleton skeleton-notification-title"></span>
                <span class="skeleton skeleton-message"></span>
                <span class="skeleton skeleton-message short"></span>

                <div class="notification-footer">
                  <span class="exact-time">
                    <Clock3 :size="14" />
                    <span class="skeleton skeleton-exact-time"></span>
                  </span>

                  <div class="notification-actions">
                    <span class="skeleton skeleton-action"></span>
                  </div>
                </div>
              </div>
            </article>
          </div>

          <div
            v-else-if="loadError && notifications.length === 0"
            class="empty-state error-state"
          >
            <div class="empty-icon error-icon">
              <CircleAlert :size="34" stroke-width="1.8" />
            </div>
            <h3>{{ t("notifications.unavailableTitle") }}</h3>
            <p>{{ t("notifications.unavailableHelp") }}</p>
            <button
              class="empty-action"
              type="button"
              @click="retryLoad"
            >
              <RefreshCw :size="16" />
              {{ t("common.retry") }}
            </button>
          </div>

          <div
            v-else-if="filteredNotifications.length === 0"
            class="empty-state"
          >
            <div class="empty-icon">
              <BellOff :size="34" stroke-width="1.8" />
            </div>
            <h3>
              {{
                hasFilters
                  ? t("notifications.noMatching")
                  : t("notifications.noNotifications")
              }}
            </h3>
            <p v-if="hasFilters">
              {{ t("notifications.noMatchingHelp") }}
            </p>
            <p v-else>
              {{ t("notifications.noNotificationsHelp") }}
            </p>
            <button
              v-if="hasFilters"
              class="empty-action"
              type="button"
              @click="clearFilters"
            >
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
              <div
                class="notification-icon"
                :class="toneClass(notification)"
              >
                <component
                  :is="notificationIcon(notification)"
                  :size="21"
                  stroke-width="2"
                />
              </div>

              <div class="notification-content">
                <div class="notification-top">
                  <div class="title-row">
                    <span
                      class="category-chip"
                      :class="toneClass(notification)"
                    >
                      {{ categoryLabel(notification) }}
                    </span>
                    <span
                      v-if="!notification.read_at"
                      class="new-badge"
                    >
                      {{ t("notifications.new") }}
                    </span>
                  </div>

                  <time :datetime="notification.created_at">
                    {{ relativeTime(notification.created_at) }}
                  </time>
                </div>

                <h3>
                  {{
                    notification.title ||
                    t("notifications.defaultTitle")
                  }}
                </h3>
                <p>
                  {{
                    notification.message ||
                    t("notifications.defaultMessage")
                  }}
                </p>

                <div
                  v-if="contextSummary(notification)"
                  class="context-line"
                >
                  <Info :size="14" />
                  <span>{{ contextSummary(notification) }}</span>
                </div>

                <div class="notification-footer">
                  <span class="exact-time">
                    <Clock3 :size="14" />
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
                        :size="15"
                        class="spinning"
                      />
                      <Check v-else :size="15" />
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
                      <component
                        :is="targetIcon(notification)"
                        :size="15"
                      />
                      {{ targetLabel(notification) }}
                      <ChevronRight :size="15" />
                    </button>
                  </div>
                </div>
              </div>
            </article>
          </div>

          <div
            v-if="
              !initialLoading &&
              !loadError &&
              filteredNotifications.length > 0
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
                type="button"
                class="page-btn"
                :disabled="currentPage <= 1"
                @click="changePage(currentPage - 1)"
              >
                <ChevronLeft :size="17" />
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
                type="button"
                class="page-btn"
                :disabled="currentPage >= totalPages"
                @click="changePage(currentPage + 1)"
              >
                <span>{{ t("common.next") }}</span>
                <ChevronRight :size="17" />
              </button>
            </div>
          </div>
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
  </CitizenLayout>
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
  MapPinned,
  Megaphone,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  Siren,
  TriangleAlert,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useAuth } from "../composables/useAuth";
import {
  fetchAllUserNotifications,
  markAllNotificationsRead,
  markNotificationRead,
  NOTIFICATIONS_CHANGED_EVENT,
} from "../services/userNotifications";
import { subscribeUser } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const NOTIFICATIONS_PER_PAGE = 6;

const notificationMessages = {
  en: {
    "notifications.title": "Notifications",
    "notifications.markAllRead": "Mark all read",
    "notifications.updating": "Updating...",
    "notifications.refresh": "Refresh",
    "notifications.inboxEyebrow": "Your notification inbox",
    "notifications.inboxTitle":
      "Stay updated when something important changes",
    "notifications.inboxDescription":
      "Report updates, official incident response activity, nearby verified-fire alerts, advisories, and safety information are kept here so you can review them even after a push notification is dismissed.",
    "notifications.private": "Only visible to you",
    "notifications.loadErrorTitle": "Notifications could not be refreshed",
    "notifications.loadErrorHelp":
      "Your current inbox remains visible. Retry to load the latest notifications.",
    "notifications.summaryAria": "Notification summary",
    "notifications.unread": "Unread",
    "notifications.unreadHelp": "Notifications that need your attention",
    "notifications.allNotifications": "All notifications",
    "notifications.allHelp": "Notifications currently in your inbox",
    "notifications.emergencyAlerts": "Emergency alerts",
    "notifications.emergencyHelp": "Urgent safety and nearby alerts",
    "notifications.receivedToday": "Received today",
    "notifications.todayHelp": "Notifications received today",
    "notifications.activityEyebrow": "Inbox activity",
    "notifications.activityTitle": "Notification activity",
    "notifications.activityHelp":
      "Newest notifications appear first. Six items are shown per page.",
    "notifications.itemCount": "{count} item(s)",
    "notifications.readFilterAria": "Read status filter",
    "notifications.all": "All",
    "notifications.read": "Read",
    "notifications.searchPlaceholder": "Search notifications...",
    "notifications.searchAria": "Search notifications",
    "notifications.categoryAria": "Notification category",
    "notifications.allCategories": "All categories",
    "notifications.clear": "Clear",
    "notifications.loadingAria": "Loading notifications",
    "notifications.unavailableTitle": "Notifications unavailable",
    "notifications.unavailableHelp":
      "BFP-Alert could not load your notification inbox.",
    "notifications.noMatching": "No matching notifications",
    "notifications.noNotifications": "No notifications yet",
    "notifications.noMatchingHelp":
      "Try changing the selected filters or search terms.",
    "notifications.noNotificationsHelp":
      "BFP-Alert will keep your report, incident, and public-safety updates here.",
    "notifications.clearFilters": "Clear filters",
    "notifications.new": "New",
    "notifications.defaultTitle": "BFP-Alert update",
    "notifications.defaultMessage": "A new update is available.",
    "notifications.markAsRead": "Mark as read",
    "notifications.paginationAria": "Notifications pagination",
    "notifications.showingRange": "Showing {start}–{end} of {total}",
    "notifications.pageOf": "Page {page} of {total}",
    "notifications.markAllConfirmTitle": "Mark all notifications as read?",
    "notifications.markAllConfirmDescription":
      "This will mark every unread notification currently in your inbox as read.",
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
    "notifications.distanceAway": "{distance} km away",
    "target.viewReport": "View report",
    "target.viewIncidentMap": "View incident map",
    "target.viewIncident": "View incident",
    "target.viewAnnouncements": "View announcements",
    "target.viewSafetyTips": "View safety tips",
    "target.open": "Open",
    "category.report": "Report",
    "category.incident": "Incident",
    "category.emergency": "Emergency",
    "category.announcement": "Announcement",
    "category.safety": "Safety",
    "category.system": "Update",
  },

  fil: {
    "notifications.title": "Mga Abiso",
    "notifications.markAllRead": "Markahang nabasa lahat",
    "notifications.updating": "Ina-update...",
    "notifications.refresh": "I-refresh",
    "notifications.inboxEyebrow": "Iyong inbox ng mga abiso",
    "notifications.inboxTitle":
      "Manatiling updated kapag may mahalagang pagbabago",
    "notifications.inboxDescription":
      "Dito nakaayos ang mga update sa ulat, opisyal na pagtugon sa insidente, beripikadong alerto sa sunog na malapit sa iyo, mga abiso, at impormasyong pangkaligtasan upang maaari mong balikan ang mga ito kahit na-dismiss na ang push notification.",
    "notifications.private": "Ikaw lamang ang makakakita",
    "notifications.loadErrorTitle": "Hindi na-refresh ang mga abiso",
    "notifications.loadErrorHelp":
      "Makikita pa rin ang kasalukuyang inbox. Subukan muli upang makuha ang pinakabagong mga abiso.",
    "notifications.summaryAria": "Buod ng mga abiso",
    "notifications.unread": "Hindi pa nababasa",
    "notifications.unreadHelp": "Mga abisong kailangan mong pansinin",
    "notifications.allNotifications": "Lahat ng abiso",
    "notifications.allHelp": "Mga abisong kasalukuyang nasa iyong inbox",
    "notifications.emergencyAlerts": "Mga alertong pang-emergency",
    "notifications.emergencyHelp":
      "Agarang alerto sa kaligtasan at mga insidenteng malapit",
    "notifications.receivedToday": "Natanggap ngayong araw",
    "notifications.todayHelp": "Mga abisong natanggap ngayong araw",
    "notifications.activityEyebrow": "Aktibidad ng inbox",
    "notifications.activityTitle": "Aktibidad ng mga abiso",
    "notifications.activityHelp":
      "Nauuna ang pinakabagong abiso. Anim na item ang ipinapakita bawat pahina.",
    "notifications.itemCount": "{count} item",
    "notifications.readFilterAria": "Filter ayon sa nabasa",
    "notifications.all": "Lahat",
    "notifications.read": "Nabasa",
    "notifications.searchPlaceholder": "Maghanap ng abiso...",
    "notifications.searchAria": "Maghanap ng abiso",
    "notifications.categoryAria": "Kategorya ng abiso",
    "notifications.allCategories": "Lahat ng kategorya",
    "notifications.clear": "I-clear",
    "notifications.loadingAria": "Naglo-load ng mga abiso",
    "notifications.unavailableTitle": "Hindi makuha ang mga abiso",
    "notifications.unavailableHelp":
      "Hindi ma-load ng BFP-Alert ang iyong inbox ng mga abiso.",
    "notifications.noMatching": "Walang tumutugmang abiso",
    "notifications.noNotifications": "Wala pang abiso",
    "notifications.noMatchingHelp":
      "Subukang baguhin ang napiling filter o salitang hinahanap.",
    "notifications.noNotificationsHelp":
      "Dito ilalagay ng BFP-Alert ang mga update sa iyong ulat, insidente, at kaligtasan ng publiko.",
    "notifications.clearFilters": "I-clear ang mga filter",
    "notifications.new": "Bago",
    "notifications.defaultTitle": "Update mula sa BFP-Alert",
    "notifications.defaultMessage": "May bagong update.",
    "notifications.markAsRead": "Markahang nabasa",
    "notifications.paginationAria": "Paglipat ng pahina ng mga abiso",
    "notifications.showingRange":
      "Ipinapakita ang {start}–{end} sa {total}",
    "notifications.pageOf": "Pahina {page} ng {total}",
    "notifications.markAllConfirmTitle":
      "Markahan bang nabasa ang lahat ng abiso?",
    "notifications.markAllConfirmDescription":
      "Mamarkahan nitong nabasa ang lahat ng hindi pa nababasang abiso sa iyong inbox.",
    "notifications.markAllConfirmButton": "Markahang nabasa lahat",
    "notifications.updatedTitle": "Na-update ang mga abiso",
    "notifications.updatedMessage":
      "Namarkahan nang nabasa ang lahat ng abiso.",
    "notifications.updateErrorTitle": "Hindi ma-update ang abiso",
    "notifications.updateErrorMessage":
      "Hindi mamarkahang nabasa ang abiso.",
    "notifications.markAllErrorTitle":
      "Hindi mamarkahang nabasa ang lahat",
    "notifications.markAllErrorMessage":
      "Hindi ma-update ang iyong mga abiso.",
    "notifications.loadErrorFallback":
      "Hindi ma-load ang iyong mga abiso. Subukan muli.",
    "notifications.timeUnavailable": "Hindi available ang oras",
    "notifications.justNow": "Ngayon lang",
    "notifications.minutesAgo": "{count} min ang nakalipas",
    "notifications.hoursAgo": "{count} oras ang nakalipas",
    "notifications.daysAgo": "{count} araw ang nakalipas",
    "notifications.distanceAway": "{distance} km ang layo",
    "target.viewReport": "Tingnan ang ulat",
    "target.viewIncidentMap": "Tingnan ang mapa ng insidente",
    "target.viewIncident": "Tingnan ang insidente",
    "target.viewAnnouncements": "Tingnan ang mga anunsyo",
    "target.viewSafetyTips": "Tingnan ang mga payong pangkaligtasan",
    "target.open": "Buksan",
    "category.report": "Ulat",
    "category.incident": "Insidente",
    "category.emergency": "Emergency",
    "category.announcement": "Anunsyo",
    "category.safety": "Kaligtasan",
    "category.system": "Update",
  },
};

const router = useRouter();

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(notificationMessages);
const { user } = useAuth();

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
  {
    value: "all",
    label: t("notifications.all"),
  },
  {
    value: "unread",
    label: t("notifications.unread"),
  },
  {
    value: "read",
    label: t("notifications.read"),
  },
]);

const unreadCount = computed(() => {
  const local = notifications.value.filter(
    (notification) => !notification.read_at,
  ).length;

  return Math.max(
    local,
    Number(serverUnreadCount.value || 0),
  );
});

const emergencyCount = computed(() =>
  notifications.value.filter(
    (notification) =>
      notificationCategory(notification) === "emergency",
  ).length,
);

const todayCount = computed(() =>
  notifications.value.filter((notification) =>
    isToday(notification.created_at),
  ).length,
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
    .sort(
      (a, b) =>
        timestamp(b.created_at) -
        timestamp(a.created_at),
    )
    .filter((notification) => {
      if (
        readFilter.value === "unread" &&
        notification.read_at
      ) {
        return false;
      }

      if (
        readFilter.value === "read" &&
        !notification.read_at
      ) {
        return false;
      }

      const category = notificationCategory(notification);

      if (
        categoryFilter.value !== "all" &&
        category !== categoryFilter.value
      ) {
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

        if (!haystack.includes(query)) {
          return false;
        }
      }

      return true;
    });
});

const totalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      filteredNotifications.value.length /
        NOTIFICATIONS_PER_PAGE,
    ),
  ),
);

const pagedNotifications = computed(() => {
  const start =
    (currentPage.value - 1) *
    NOTIFICATIONS_PER_PAGE;

  return filteredNotifications.value.slice(
    start,
    start + NOTIFICATIONS_PER_PAGE,
  );
});

const pageStart = computed(() =>
  filteredNotifications.value.length
    ? (currentPage.value - 1) *
        NOTIFICATIONS_PER_PAGE +
      1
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
    return Array.from(
      { length: totalPages.value },
      (_, index) => index + 1,
    );
  }

  const start = Math.max(
    1,
    Math.min(currentPage.value - 2, totalPages.value - 4),
  );

  return Array.from(
    { length: 5 },
    (_, index) => start + index,
  );
});

watch(
  [readFilter, categoryFilter, search],
  () => {
    currentPage.value = 1;
  },
);

watch(totalPages, (value) => {
  if (currentPage.value > value) {
    currentPage.value = value;
  }
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

async function loadNotifications({
  silent = false,
  refresh = false,
} = {}) {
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
    serverUnreadCount.value = Number(
      payload?.unread_count || 0,
    );
    loadError.value = false;
  } catch (error) {
    loadError.value = true;

    if (!silent || !notifications.value.length) {
      notify(
        "error",
        t("notifications.loadErrorTitle"),
        firstApiError(
          error,
          t("notifications.loadErrorFallback"),
        ),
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
  await loadNotifications({
    silent: false,
    refresh: true,
  });
}

async function retryLoad() {
  await loadNotifications({
    silent: false,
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
    const payload = await markNotificationRead(
      notification.id,
    );

    const updated = payload?.notification;

    notification.read_at =
      updated?.read_at ||
      new Date().toISOString();

    serverUnreadCount.value = Math.max(
      0,
      Number(serverUnreadCount.value || 0) - 1,
    );
  } catch (error) {
    notify(
      "error",
      t("notifications.updateErrorTitle"),
      firstApiError(
        error,
        t("notifications.updateErrorMessage"),
      ),
    );
  } finally {
    markingOne.value = null;
  }
}

function askMarkAllRead() {
  if (
    unreadCount.value === 0 ||
    markingAll.value ||
    initialLoading.value
  ) {
    return;
  }

  markAllConfirmation.value = true;
}

async function confirmMarkAllRead({ close } = {}) {
  if (
    unreadCount.value === 0 ||
    markingAll.value
  ) {
    close?.();
    markAllConfirmation.value = false;
    return;
  }

  markingAll.value = true;

  try {
    await markAllNotificationsRead();

    const now = new Date().toISOString();

    notifications.value =
      notifications.value.map((notification) => ({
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
      firstApiError(
        error,
        t("notifications.markAllErrorMessage"),
      ),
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

  if (target) {
    router.push(target);
  }
}

function notificationCategory(notification) {
  const type = String(
    notification?.type || "",
  ).toLowerCase();

  const text = `${type} ${notification?.title || ""} ${
    notification?.message || ""
  }`.toLowerCase();

  if (
    /(nearby|evacuat|road|area warning|emergency|critical|urgent safety)/.test(
      text,
    )
  ) {
    return "emergency";
  }

  if (
    type.startsWith("report.") ||
    type.includes("report")
  ) {
    return "report";
  }

  if (
    type.startsWith("incident.") ||
    type.includes("incident")
  ) {
    return "incident";
  }

  if (
    type.startsWith("announcement.") ||
    type.includes("announcement") ||
    type.includes("advisory")
  ) {
    return "announcement";
  }

  if (
    type.startsWith("safety.") ||
    type.includes("safety") ||
    type.includes("prevention")
  ) {
    return "safety";
  }

  return "system";
}

function categoryLabel(notification) {
  return t(
    `category.${notificationCategory(notification)}`,
  );
}

function notificationIcon(notification) {
  const category = notificationCategory(notification);

  if (category === "report") return FileText;
  if (category === "incident") return Flame;
  if (category === "emergency") return Siren;
  if (category === "announcement") return Megaphone;
  if (category === "safety") return ShieldCheck;

  return Bell;
}

function toneClass(notification) {
  return `tone-${notificationCategory(notification)}`;
}

function notificationTarget(notification) {
  const data = notification?.data || {};

  if (data.report_id) {
    return `/citizen/my-reports/${data.report_id}`;
  }

  if (data.incident_id) {
    return `/citizen/incident/${data.incident_id}`;
  }

  if (data.announcement_id) {
    return "/citizen/announcements";
  }

  const safePath = String(
    data.path || data.url || "",
  );

  if (safePath.startsWith("/citizen/")) {
    return safePath;
  }

  const category = notificationCategory(notification);

  if (category === "announcement") {
    return "/citizen/announcements";
  }

  if (category === "safety") {
    return "/citizen/safety-tips";
  }

  return null;
}

function targetLabel(notification) {
  const data = notification?.data || {};

  if (data.report_id) {
    return t("target.viewReport");
  }

  if (data.incident_id) {
    return notificationCategory(notification) === "emergency"
      ? t("target.viewIncidentMap")
      : t("target.viewIncident");
  }

  if (
    data.announcement_id ||
    notificationCategory(notification) === "announcement"
  ) {
    return t("target.viewAnnouncements");
  }

  if (
    notificationCategory(notification) === "safety"
  ) {
    return t("target.viewSafetyTips");
  }

  return t("target.open");
}

function targetIcon(notification) {
  const data = notification?.data || {};

  if (data.report_id) return FileText;

  if (data.incident_id) {
    return notificationCategory(notification) === "emergency"
      ? MapPinned
      : Flame;
  }

  if (
    data.announcement_id ||
    notificationCategory(notification) === "announcement"
  ) {
    return Megaphone;
  }

  if (
    notificationCategory(notification) === "safety"
  ) {
    return ShieldCheck;
  }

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

  if (
    data.distance_km !== undefined &&
    data.distance_km !== null
  ) {
    pieces.push(
      t("notifications.distanceAway", {
        distance: Number(data.distance_km).toFixed(1),
      }),
    );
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

  if (translated !== `status.${key}`) {
    return translated;
  }

  return humanize(value);
}

function clearFilters() {
  readFilter.value = "all";
  categoryFilter.value = "all";
  search.value = "";
  currentPage.value = 1;
}

function changePage(pageNumber) {
  currentPage.value = Math.min(
    totalPages.value,
    Math.max(1, pageNumber),
  );
}

function timestamp(value) {
  if (!value) return 0;

  const parsed = new Date(value).getTime();

  return Number.isFinite(parsed)
    ? parsed
    : 0;
}

function isToday(value) {
  if (!value) return false;

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return false;
  }

  const now = new Date();

  return (
    date.getFullYear() === now.getFullYear() &&
    date.getMonth() === now.getMonth() &&
    date.getDate() === now.getDate()
  );
}

function relativeTime(value) {
  if (!value) {
    return t("notifications.timeUnavailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("notifications.timeUnavailable");
  }

  const diffMs = Date.now() - date.getTime();
  const diffMinutes = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMinutes < 1) {
    return t("notifications.justNow");
  }

  if (diffMinutes < 60) {
    return t("notifications.minutesAgo", {
      count: diffMinutes,
    });
  }

  if (diffHours < 24) {
    return t("notifications.hoursAgo", {
      count: diffHours,
    });
  }

  if (diffDays < 7) {
    return t("notifications.daysAgo", {
      count: diffDays,
    });
  }

  return formatDateTime(value);
}

function formatDateTime(value) {
  if (!value) {
    return t("notifications.timeUnavailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("notifications.timeUnavailable");
  }

  return new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "numeric",
    minute: "2-digit",
  }).format(date);
}

function humanize(value) {
  return String(value || "")
    .replace(/[_-]+/g, " ")
    .replace(
      /\b\w/g,
      (letter) => letter.toUpperCase(),
    );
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

  unsubscribeRealtime = subscribeUser(
    user.value?.id,
    {
      onNotification: () => {
        loadNotifications({ silent: true });

        window.dispatchEvent(
          new CustomEvent(
            NOTIFICATIONS_CHANGED_EVENT,
          ),
        );
      },
    },
  );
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
.citizen-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1160px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.4rem clamp(1rem, 2.4vw, 1.65rem) 2rem;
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

.header-action {
  display: inline-flex;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.42rem;
  padding: 0.55rem 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.header-action:hover:not(:disabled) {
  border-color: rgba(255, 68, 68, 0.45);
  color: #ff4444;
}

.header-action:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.spinning {
  animation: spin 0.8s linear infinite;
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
  gap: 1rem;
  margin-bottom: 0.95rem;
  padding: 1.05rem;
  border-radius: 1rem;
}

.intro-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.78rem;
}

.intro-icon,
.section-icon,
.summary-icon,
.load-error-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.intro-icon {
  width: 3rem;
  height: 3rem;
  border-radius: 0.9rem;
}

.eyebrow,
.section-eyebrow {
  margin: 0;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.intro-card h2 {
  margin: 0.15rem 0 0.28rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
}

.intro-description {
  max-width: 760px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.private-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.42rem;
  flex-shrink: 0;
  padding: 0.48rem 0.7rem;
  border: 1px solid rgba(22, 163, 74, 0.22);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-bottom: 0.95rem;
  padding: 0.72rem 0.8rem;
  border-color: rgba(220, 38, 38, 0.22);
  border-radius: 0.82rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 0.7rem;
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.secondary-btn {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.45rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.65rem;
  margin-bottom: 0.95rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.65rem;
  padding: 0.8rem;
  border-radius: 0.82rem;
}

.summary-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
}

.summary-copy {
  min-width: 0;
}

.summary-label,
.summary-copy small {
  display: block;
  color: var(--text-tertiary);
}

.summary-label {
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.summary-copy strong {
  display: block;
  margin-top: 0.1rem;
  font-size: var(--bfp-font-stat);
  line-height: 1.08;
}

.summary-copy small {
  overflow: hidden;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.notifications-panel {
  overflow: hidden;
  border-radius: 1rem;
}

.panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.58rem;
}

.section-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 0.75rem;
}

.panel-heading h3 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.panel-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
}

.panel-count {
  display: inline-flex;
  min-width: 5.5rem;
  min-height: 2rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.32rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
}

.filters {
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.filter-tabs,
.filter-tools {
  display: flex;
  align-items: center;
  gap: 0.48rem;
  flex-wrap: wrap;
}

.filter-tabs {
  margin-bottom: 0.65rem;
}

.filter-tab,
.clear-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
  cursor: pointer;
  transition:
    border-color 0.18s ease,
    color 0.18s ease,
    background 0.18s ease;
}

.filter-tab {
  min-height: 2.1rem;
  padding: 0.42rem 0.65rem;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.filter-tab span {
  display: inline-flex;
  min-width: 1.35rem;
  height: 1.35rem;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
  font-size: var(--bfp-font-small);
}

.filter-tab:hover,
.filter-tab.active,
.clear-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: rgba(255, 68, 68, 0.07);
}

.search-box,
.select-wrap {
  display: flex;
  min-height: 2.55rem;
  align-items: center;
  gap: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.search-box {
  flex: 1;
  min-width: 230px;
  padding: 0 0.75rem;
}

.search-box input,
.select-wrap select {
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.search-box input {
  min-width: 0;
  width: 100%;
  padding: 0.55rem 0;
  border: 0;
  outline: 0;
  background: transparent;
}

.select-wrap {
  padding-left: 0.7rem;
}

.select-wrap select {
  min-width: 165px;
  padding: 0.5rem 0.6rem 0.5rem 0;
  border: 0;
  outline: 0;
  background: transparent;
}

.clear-btn {
  min-height: 2.55rem;
  padding: 0.5rem 0.7rem;
  border-radius: 0.68rem;
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.notification-list {
  display: flex;
  flex-direction: column;
  min-height: 34.5rem;
}

.notification-card {
  display: flex;
  gap: 0.82rem;
  min-height: 5.75rem;
  box-sizing: border-box;
  padding: 0.88rem 1rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
  transition: background 0.18s ease;
}

.notification-card:last-child {
  border-bottom: 0;
}

.notification-card:hover:not(.loading-card) {
  background: var(--bg-primary);
}

.notification-card.unread {
  background:
    linear-gradient(
      90deg,
      rgba(255, 68, 68, 0.07),
      transparent 34%
    ),
    var(--bg-secondary);
}

.notification-card.unread:hover {
  background:
    linear-gradient(
      90deg,
      rgba(255, 68, 68, 0.09),
      transparent 34%
    ),
    var(--bg-primary);
}

.notification-icon {
  display: inline-flex;
  width: 2.7rem;
  height: 2.7rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.82rem;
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
  gap: 0.8rem;
  margin-bottom: 0.4rem;
}

.title-row {
  gap: 0.4rem;
  flex-wrap: wrap;
}

.notification-top time {
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  font-weight: 600;
}

.category-chip,
.new-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 820;
  letter-spacing: 0.01em;
}

.category-chip {
  padding: 0.28rem 0.52rem;
}

.new-badge {
  padding: 0.25rem 0.46rem;
  background: #ff4444;
  color: #fff;
}

.notification-content h3 {
  margin: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.notification-content > p {
  margin: 0.3rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.context-line {
  width: fit-content;
  max-width: 100%;
  gap: 0.35rem;
  margin-top: 0.5rem;
  padding: 0.35rem 0.52rem;
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.notification-footer {
  justify-content: space-between;
  gap: 0.8rem;
  margin-top: 0.62rem;
}

.exact-time {
  gap: 0.3rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.notification-actions {
  justify-content: flex-end;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.text-action,
.view-action {
  display: inline-flex;
  min-height: 2.05rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.42rem 0.58rem;
  border-radius: 0.55rem;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  cursor: pointer;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease;
}

.text-action {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.view-action {
  border: 1px solid rgba(255, 68, 68, 0.3);
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
}

.text-action:hover:not(:disabled),
.view-action:hover {
  transform: translateY(-1px);
}

.text-action:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.tone-red,
.tone-incident {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-blue,
.tone-report {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-orange,
.tone-emergency {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.tone-green,
.tone-safety {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.tone-purple,
.tone-announcement {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.tone-system {
  color: #64748b;
  background: rgba(100, 116, 139, 0.09);
}

.empty-state {
  display: flex;
  min-height: 25rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  text-align: center;
}

.empty-icon {
  display: inline-flex;
  width: 3.75rem;
  height: 3.75rem;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.75rem;
  border-radius: 1.1rem;
  background: rgba(255, 68, 68, 0.09);
  color: #ff4444;
}

.error-icon {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.empty-state h3 {
  margin: 0;
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 500px;
  margin: 0.38rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.empty-action {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  margin-top: 0.75rem;
  padding: 0.48rem 0.7rem;
  border: 1px solid #ff4444;
  border-radius: 0.6rem;
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 0.75rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.page-summary {
  display: flex;
  min-width: 0;
  flex-direction: column;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.page-summary strong {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
}

.page-controls {
  display: flex;
  align-items: center;
  gap: 0.38rem;
}

.page-btn {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.44rem 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.page-btn:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.page-indicator {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.page-indicator button {
  display: inline-grid;
  width: 2.1rem;
  height: 2.1rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.54rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  cursor: pointer;
}

.page-indicator button.active {
  border-color: #ff4444;
  background: #ff4444;
  color: #fff;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.4rem;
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

.summary-value-skeleton {
  width: 2.7rem;
  height: 1.55rem;
  margin-top: 0.15rem;
}

.panel-count-skeleton {
  width: 4rem;
  height: 0.72rem;
}

.skeleton-category {
  width: 4.2rem;
  height: 1.45rem;
  border-radius: 999px;
}

.skeleton-new-badge {
  width: 2.8rem;
  height: 1.35rem;
  border-radius: 999px;
}

.skeleton-relative-time {
  width: 5rem;
  height: 0.62rem;
}

.skeleton-notification-title {
  width: min(20rem, 62%);
  height: 0.82rem;
}

.skeleton-message {
  width: min(42rem, 92%);
  height: 0.68rem;
  margin-top: 0.38rem;
}

.skeleton-message.short {
  width: min(28rem, 62%);
  margin-top: 0.28rem;
}

.skeleton-exact-time {
  width: 7rem;
  height: 0.58rem;
}

.skeleton-action {
  width: 6.5rem;
  height: 2.05rem;
  border-radius: 0.55rem;
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .intro-card,
.compact-ui .summary-card {
  padding: 0.68rem;
}

.compact-ui .panel-header,
.compact-ui .filters,
.compact-ui .notification-card {
  padding-top: 0.68rem;
  padding-bottom: 0.68rem;
}

.compact-ui .notification-list {
  min-height: 31rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 920px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .notification-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .notification-actions {
    justify-content: flex-start;
  }
}

@media (max-width: 720px) {
  .page-content {
    padding: 1rem;
  }

  .intro-card,
  .panel-header,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .private-chip {
    align-self: flex-start;
  }

  .filter-tools {
    align-items: stretch;
    flex-direction: column;
  }

  .search-box,
  .select-wrap,
  .clear-btn {
    width: 100%;
  }

  .select-wrap select {
    width: 100%;
  }

  .page-controls {
    width: 100%;
    justify-content: space-between;
  }

  .page-indicator {
    display: none;
  }
}

@media (max-width: 560px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .notification-card {
    gap: 0.68rem;
    padding: 0.8rem;
  }

  .notification-icon {
    width: 2.45rem;
    height: 2.45rem;
    border-radius: 0.72rem;
  }

  .notification-top {
    align-items: flex-start;
    flex-direction: column;
    gap: 0.35rem;
  }

  .notification-actions {
    width: 100%;
  }

  .text-action,
  .view-action {
    flex: 1;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }
}
</style>
