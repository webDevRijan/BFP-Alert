<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="login-history-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('loginHistory.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="initialLoading || refreshing"
            @click="refreshHistory"
          >
            <RefreshCw
              :size="17"
              :class="{ spinning: refreshing }"
            />
            <span>
              {{
                refreshing
                  ? t("loginHistory.refreshing")
                  : t("loginHistory.refresh")
              }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="security-intro">
          <div class="intro-main">
            <div class="intro-icon tone-purple">
              <ShieldCheck :size="22" />
            </div>

            <div>
              <span class="eyebrow">
                {{ t("loginHistory.accountProtection") }}
              </span>
              <h1>{{ t("loginHistory.reviewActivity") }}</h1>
              <p>{{ t("loginHistory.reviewActivityHelp") }}</p>
            </div>
          </div>

          <div class="privacy-badge">
            <LockKeyhole :size="16" />
            <span>{{ t("loginHistory.onlyVisibleToYou") }}</span>
          </div>
        </section>

        <section
          v-if="loadError && !initialLoading"
          class="load-error"
          role="status"
        >
          <div class="load-error-icon">
            <TriangleAlert :size="20" />
          </div>

          <div>
            <strong>{{ t("loginHistory.loadErrorTitle") }}</strong>
            <p>{{ displayError }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            :disabled="refreshing"
            @click="refreshHistory"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section
          class="summary-grid"
          :aria-label="t('loginHistory.summaryAria')"
        >
          <article class="summary-card">
            <div class="summary-icon tone-purple">
              <Activity :size="20" />
            </div>

            <div>
              <span class="summary-label">
                {{ t("loginHistory.recordedActivity") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>

              <strong v-else>
                {{ loadError && !logs.length ? "—" : logs.length }}
              </strong>

              <small>{{ t("loginHistory.recordedActivityHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-green">
              <CircleCheck :size="20" />
            </div>

            <div>
              <span class="summary-label">
                {{ t("loginHistory.successfulEvents") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>

              <strong v-else>
                {{
                  loadError && !logs.length
                    ? "—"
                    : successfulCount
                }}
              </strong>

              <small>{{ t("loginHistory.successfulEventsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon tone-orange">
              <TriangleAlert :size="20" />
            </div>

            <div>
              <span class="summary-label">
                {{ t("loginHistory.warnings") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>

              <strong v-else>
                {{
                  loadError && !logs.length
                    ? "—"
                    : warningCount
                }}
              </strong>

              <small>{{ t("loginHistory.warningsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card latest-login-card">
            <div class="summary-icon tone-blue">
              <Clock3 :size="20" />
            </div>

            <div>
              <span class="summary-label">
                {{ t("loginHistory.latestSuccessfulLogin") }}
              </span>

              <span
                v-if="initialLoading"
                class="skeleton latest-value-skeleton"
              ></span>

              <strong
                v-else
                class="latest-login-value"
              >
                {{ latestSuccessfulLoginText }}
              </strong>

              <small>{{ t("loginHistory.latestSuccessfulLoginHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="history-panel">
          <div class="panel-header">
            <div class="panel-title">
              <div class="section-icon tone-blue">
                <History :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("loginHistory.recordsEyebrow") }}
                </span>
                <h2>{{ t("loginHistory.recordsTitle") }}</h2>
                <p>{{ t("loginHistory.recordsHelp") }}</p>
              </div>
            </div>

            <span class="page-size-chip">
              <Rows3 :size="14" />
              {{
                t("loginHistory.perPage", {
                  count: LOGS_PER_PAGE,
                })
              }}
            </span>
          </div>

          <div class="filter-bar">
            <label class="search-field">
              <Search :size="17" />
              <input
                v-model.trim="searchQuery"
                type="search"
                :placeholder="t('loginHistory.searchPlaceholder')"
                :aria-label="t('loginHistory.searchAria')"
              />
            </label>

            <div
              class="filter-group"
              :aria-label="t('loginHistory.filterAria')"
            >
              <button
                v-for="option in filterOptions"
                :key="option.value"
                type="button"
                class="filter-btn"
                :class="{
                  active: activeFilter === option.value,
                }"
                @click="activeFilter = option.value"
              >
                <component
                  :is="option.icon"
                  :size="15"
                />
                <span>{{ option.label }}</span>
              </button>
            </div>

            <button
              v-if="hasFilters"
              class="clear-filter"
              type="button"
              @click="clearFilters"
            >
              <RotateCcw :size="15" />
              {{ t("loginHistory.clear") }}
            </button>
          </div>

          <div class="results-bar">
            <div>
              <span
                v-if="initialLoading"
                class="skeleton result-count-skeleton"
              ></span>

              <strong v-else>
                {{ filteredLogs.length }}
              </strong>

              <span>{{ activityCountLabel }}</span>
            </div>

            <div class="results-meta">
              <span
                v-if="refreshing"
                class="refreshing-label"
              >
                <RefreshCw
                  :size="14"
                  class="spinning"
                />
                {{ t("loginHistory.updating") }}
              </span>

              <span
                v-if="hasFilters"
                class="filtered-label"
              >
                <Filter :size="14" />
                {{ t("loginHistory.filteredResults") }}
              </span>
            </div>
          </div>

          <div class="activity-shell">
            <div
              v-if="initialLoading"
              class="activity-list"
              :aria-label="t('loginHistory.loadingActivity')"
            >
              <article
                v-for="item in LOGS_PER_PAGE"
                :key="`activity-loading-${item}`"
                class="activity-item"
              >
                <div class="event-icon tone-slate">
                  <span class="skeleton marker-skeleton"></span>
                </div>

                <div class="event-main">
                  <div class="event-heading">
                    <div class="event-heading-copy">
                      <div class="title-row">
                        <span class="skeleton event-title-skeleton"></span>
                        <span class="skeleton status-skeleton"></span>
                      </div>

                      <span class="skeleton message-skeleton"></span>
                    </div>

                    <span class="skeleton time-skeleton"></span>
                  </div>

                  <div class="details-grid">
                    <div
                      v-for="detail in 4"
                      :key="`detail-${item}-${detail}`"
                      class="detail"
                    >
                      <CircleDot :size="16" />

                      <span>
                        <span class="skeleton detail-label-skeleton"></span>
                        <span class="skeleton detail-value-skeleton"></span>
                      </span>
                    </div>
                  </div>
                </div>
              </article>
            </div>

            <div
              v-else-if="loadError && !logs.length"
              class="state-box error-state"
            >
              <div class="state-icon tone-orange">
                <TriangleAlert :size="30" />
              </div>

              <h3>{{ t("loginHistory.unavailableTitle") }}</h3>
              <p>{{ displayError }}</p>

              <button
                type="button"
                class="secondary-btn"
                @click="refreshHistory"
              >
                <RefreshCw :size="16" />
                {{ t("common.retry") }}
              </button>
            </div>

            <div
              v-else-if="pagedLogs.length === 0"
              class="state-box empty-state"
            >
              <div class="state-icon tone-purple">
                <ShieldCheck :size="31" />
              </div>

              <h3>
                {{
                  hasFilters
                    ? t("loginHistory.noMatchingActivity")
                    : t("loginHistory.noActivity")
                }}
              </h3>

              <p>
                {{
                  hasFilters
                    ? t("loginHistory.noMatchingActivityHelp")
                    : t("loginHistory.noActivityHelp")
                }}
              </p>

              <button
                v-if="hasFilters"
                type="button"
                class="secondary-btn"
                @click="clearFilters"
              >
                <RotateCcw :size="16" />
                {{ t("loginHistory.clearFilters") }}
              </button>
            </div>

            <div v-else class="activity-list">
              <article
                v-for="log in pagedLogs"
                :key="log.id"
                class="activity-item"
                :class="{
                  warning: isWarning(log),
                }"
              >
                <div
                  class="event-icon"
                  :class="eventTone(log)"
                >
                  <component
                    :is="eventIcon(log.action)"
                    :size="20"
                  />
                </div>

                <div class="event-main">
                  <div class="event-heading">
                    <div class="event-heading-copy">
                      <div class="title-row">
                        <h3>{{ eventLabel(log.action) }}</h3>

                        <span
                          class="status-badge"
                          :class="eventTone(log)"
                        >
                          {{ eventStatus(log) }}
                        </span>
                      </div>

                      <p class="event-message">
                        {{
                          log.message ||
                          defaultEventMessage(log)
                        }}
                      </p>
                    </div>

                    <div class="event-time">
                      <time :datetime="log.timestamp">
                        {{ formatDateTime(log.timestamp) }}
                      </time>

                      <small>
                        {{ relativeTime(log.timestamp) }}
                      </small>
                    </div>
                  </div>

                  <div class="details-grid">
                    <div class="detail">
                      <MonitorSmartphone :size="16" />
                      <span>
                        <strong>{{ t("loginHistory.device") }}</strong>
                        {{ parseUserAgent(log.user_agent).device }}
                      </span>
                    </div>

                    <div class="detail">
                      <Globe2 :size="16" />
                      <span>
                        <strong>{{ t("loginHistory.browser") }}</strong>
                        {{ parseUserAgent(log.user_agent).browser }}
                      </span>
                    </div>

                    <div class="detail">
                      <Network :size="16" />
                      <span>
                        <strong>{{ t("loginHistory.ipAddress") }}</strong>
                        {{
                          log.ip ||
                          t("loginHistory.notAvailable")
                        }}
                      </span>
                    </div>

                    <div class="detail">
                      <Mail :size="16" />
                      <span>
                        <strong>{{ t("loginHistory.account") }}</strong>
                        {{
                          log.email ||
                          t("loginHistory.notAvailable")
                        }}
                      </span>
                    </div>
                  </div>

                  <div
                    v-if="log.metadata?.failure_reason"
                    class="failure-reason"
                  >
                    <TriangleAlert :size="15" />
                    <div>
                      <strong>
                        {{ t("loginHistory.failureReason") }}
                      </strong>
                      <span>{{ log.metadata.failure_reason }}</span>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          </div>

          <div
            v-if="
              !initialLoading &&
              filteredLogs.length > 0
            "
            class="pagination"
            :aria-label="t('loginHistory.paginationAria')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("loginHistory.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: filteredLogs.length,
                  })
                }}
              </span>

              <strong>
                {{
                  t("loginHistory.pageOf", {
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

              <div
                class="page-indicator"
                aria-hidden="true"
              >
                <button
                  v-for="pageNumber in visiblePageNumbers"
                  :key="pageNumber"
                  type="button"
                  :class="{
                    active: pageNumber === currentPage,
                  }"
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

        <section class="security-notice">
          <div class="notice-icon">
            <ShieldAlert :size="22" />
          </div>

          <div class="notice-copy">
            <span class="eyebrow">
              {{ t("loginHistory.securityEyebrow") }}
            </span>
            <h2>{{ t("loginHistory.unfamiliarActivity") }}</h2>
            <p>{{ t("loginHistory.unfamiliarActivityHelp") }}</p>

            <div class="notice-actions">
              <RouterLink
                to="/citizen/profile"
                class="security-link primary-security-link"
              >
                <KeyRound :size="16" />
                {{ t("loginHistory.changePassword") }}
                <ArrowRight :size="15" />
              </RouterLink>

              <RouterLink
                to="/citizen/settings"
                class="security-link"
              >
                <Settings :size="16" />
                {{ t("loginHistory.reviewSettings") }}
                <ArrowRight :size="15" />
              </RouterLink>
            </div>
          </div>
        </section>
      </main>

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
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import { RouterLink } from "vue-router";
import {
  Activity,
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  CircleCheck,
  CircleDot,
  Clock3,
  Filter,
  Globe2,
  History,
  KeyRound,
  LockKeyhole,
  LogIn,
  LogOut,
  Mail,
  MonitorSmartphone,
  Network,
  RefreshCw,
  RotateCcw,
  Rows3,
  Search,
  Settings,
  ShieldAlert,
  ShieldCheck,
  TriangleAlert,
  UserPlus,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { fetchMyLoginHistory } from "../services/logs";
import "../styles/bfpTypography.css";

const LOGS_PER_PAGE = 6;

const messages = {
  en: {
    "loginHistory.pageTitle": "Login & Security",
    "loginHistory.refresh": "Refresh",
    "loginHistory.refreshing": "Refreshing...",
    "loginHistory.accountProtection": "Account protection",
    "loginHistory.reviewActivity": "Review your account activity",
    "loginHistory.reviewActivityHelp":
      "Check when your account was accessed and review unfamiliar devices, browsers, or network addresses.",
    "loginHistory.onlyVisibleToYou": "Only visible to you",
    "loginHistory.loadErrorTitle": "Account activity could not be refreshed",
    "loginHistory.loadErrorHelp":
      "Existing records remain visible when possible. Retry to request the latest login and logout history.",
    "loginHistory.summaryAria": "Login activity summary",
    "loginHistory.recordedActivity": "Recorded activity",
    "loginHistory.recordedActivityHelp": "Login and logout security records",
    "loginHistory.successfulEvents": "Successful events",
    "loginHistory.successfulEventsHelp": "Successful security events",
    "loginHistory.warnings": "Warnings",
    "loginHistory.warningsHelp": "Failed, denied, or blocked attempts",
    "loginHistory.latestSuccessfulLogin": "Latest successful login",
    "loginHistory.latestSuccessfulLoginHelp": "Most recent recorded account access",
    "loginHistory.noLoginRecorded": "No login recorded",
    "loginHistory.recordsEyebrow": "Security records",
    "loginHistory.recordsTitle": "Login and logout history",
    "loginHistory.recordsHelp":
      "Review the latest records associated with your account. Six activities are shown per page for easier scanning.",
    "loginHistory.perPage": "{count} per page",
    "loginHistory.searchPlaceholder":
      "Search activity, device, browser, IP, or account",
    "loginHistory.searchAria": "Search account activity",
    "loginHistory.filterAria": "Filter account activity",
    "loginHistory.clear": "Clear",
    "loginHistory.activity": "activity",
    "loginHistory.activities": "activities",
    "loginHistory.updating": "Updating",
    "loginHistory.filteredResults": "Filtered results",
    "loginHistory.loadingActivity": "Loading account activity",
    "loginHistory.unavailableTitle": "Account activity unavailable",
    "loginHistory.noMatchingActivity": "No matching activity",
    "loginHistory.noMatchingActivityHelp":
      "Try changing the search or security filter.",
    "loginHistory.noActivity": "No account activity yet",
    "loginHistory.noActivityHelp":
      "Login and logout security events associated with your account will appear here.",
    "loginHistory.clearFilters": "Clear filters",
    "loginHistory.device": "Device",
    "loginHistory.browser": "Browser",
    "loginHistory.ipAddress": "IP address",
    "loginHistory.account": "Account",
    "loginHistory.notAvailable": "Not available",
    "loginHistory.failureReason": "Failure reason",
    "loginHistory.paginationAria": "Login history pagination",
    "loginHistory.showingRange": "Showing {start}–{end} of {total}",
    "loginHistory.pageOf": "Page {page} of {total}",
    "loginHistory.securityEyebrow": "Account security",
    "loginHistory.unfamiliarActivity": "Do you see unfamiliar activity?",
    "loginHistory.unfamiliarActivityHelp":
      "Change your password if you do not recognize a login attempt. A logout event is recorded when you use BFP-Alert's Logout action; simply closing the browser may not create a logout record.",
    "loginHistory.changePassword": "Change password",
    "loginHistory.reviewSettings": "Review settings",
    "loginHistory.sessionExpired":
      "Your session has expired. Please sign in again.",
    "loginHistory.forbidden":
      "Your account is not permitted to view this information.",
    "loginHistory.connectionError":
      "Please check your connection and try again.",
    "loginHistory.loadNoticeTitle": "Unable to load account activity",
    "loginHistory.timeUnavailable": "Date unavailable",
    "loginHistory.justNow": "Just now",
    "loginHistory.minutesAgo": "{count} min ago",
    "loginHistory.hoursAgo": "{count} hr ago",
    "loginHistory.daysAgo": "{count} day(s) ago",
    "loginHistory.success": "Successful",
    "loginHistory.attention": "Attention",
    "loginHistory.completed": "Completed",
    "loginHistory.defaultActivity": "Account activity",
    "loginHistory.defaultMessage":
      "A security event was recorded for your account.",
    "event.loginSuccess": "Successful login",
    "event.registrationLogin": "Registration and login",
    "event.logout": "Logged out",
    "event.loginBlocked": "Blocked login",
    "event.loginDenied": "Denied login",
    "event.loginFailed": "Failed login attempt",
    "filter.all": "All",
    "filter.successful": "Successful",
    "filter.warnings": "Warnings",
    "filter.logouts": "Logouts",
    "device.desktop": "Desktop or laptop",
    "device.android": "Android device",
    "device.iphone": "iPhone",
    "device.ipad": "iPad",
    "device.mobile": "Mobile device",
    "browser.other": "Other browser",
  },

  fil: {
    "loginHistory.pageTitle": "Login at Security",
    "loginHistory.refresh": "I-refresh",
    "loginHistory.refreshing": "Nire-refresh...",
    "loginHistory.accountProtection": "Proteksyon ng account",
    "loginHistory.reviewActivity": "Suriin ang aktibidad ng iyong account",
    "loginHistory.reviewActivityHelp":
      "Tingnan kung kailan na-access ang iyong account at suriin ang hindi pamilyar na device, browser, o network address.",
    "loginHistory.onlyVisibleToYou": "Ikaw lamang ang makakakita",
    "loginHistory.loadErrorTitle": "Hindi na-refresh ang account activity",
    "loginHistory.loadErrorHelp":
      "Mananatiling nakikita ang kasalukuyang records kung maaari. Subukan muli upang makuha ang pinakabagong login at logout history.",
    "loginHistory.summaryAria": "Buod ng login activity",
    "loginHistory.recordedActivity": "Naitalang aktibidad",
    "loginHistory.recordedActivityHelp": "Login at logout security records",
    "loginHistory.successfulEvents": "Successful events",
    "loginHistory.successfulEventsHelp": "Matagumpay na security events",
    "loginHistory.warnings": "Mga babala",
    "loginHistory.warningsHelp": "Failed, denied, o blocked attempts",
    "loginHistory.latestSuccessfulLogin": "Pinakabagong successful login",
    "loginHistory.latestSuccessfulLoginHelp": "Pinakahuling naitalang account access",
    "loginHistory.noLoginRecorded": "Walang naitalang login",
    "loginHistory.recordsEyebrow": "Security records",
    "loginHistory.recordsTitle": "Kasaysayan ng login at logout",
    "loginHistory.recordsHelp":
      "Suriin ang pinakabagong records na nauugnay sa iyong account. Anim na activity ang ipinapakita bawat page para madaling makita.",
    "loginHistory.perPage": "{count} bawat pahina",
    "loginHistory.searchPlaceholder":
      "Maghanap ng activity, device, browser, IP, o account",
    "loginHistory.searchAria": "Maghanap sa account activity",
    "loginHistory.filterAria": "I-filter ang account activity",
    "loginHistory.clear": "I-clear",
    "loginHistory.activity": "aktibidad",
    "loginHistory.activities": "mga aktibidad",
    "loginHistory.updating": "Ina-update",
    "loginHistory.filteredResults": "Na-filter na resulta",
    "loginHistory.loadingActivity": "Naglo-load ng account activity",
    "loginHistory.unavailableTitle": "Hindi available ang account activity",
    "loginHistory.noMatchingActivity": "Walang tumutugmang activity",
    "loginHistory.noMatchingActivityHelp":
      "Subukang baguhin ang search o security filter.",
    "loginHistory.noActivity": "Wala pang account activity",
    "loginHistory.noActivityHelp":
      "Dito lalabas ang login at logout security events na nauugnay sa iyong account.",
    "loginHistory.clearFilters": "I-clear ang filters",
    "loginHistory.device": "Device",
    "loginHistory.browser": "Browser",
    "loginHistory.ipAddress": "IP address",
    "loginHistory.account": "Account",
    "loginHistory.notAvailable": "Hindi available",
    "loginHistory.failureReason": "Dahilan ng failure",
    "loginHistory.paginationAria": "Paglipat ng page ng login history",
    "loginHistory.showingRange":
      "Ipinapakita ang {start}–{end} sa {total}",
    "loginHistory.pageOf": "Pahina {page} ng {total}",
    "loginHistory.securityEyebrow": "Account security",
    "loginHistory.unfamiliarActivity": "May hindi ka bang kilalang aktibidad?",
    "loginHistory.unfamiliarActivityHelp":
      "Palitan ang iyong password kung hindi mo kilala ang isang login attempt. Naitatala ang logout event kapag ginamit ang Logout action ng BFP-Alert; maaaring hindi gumawa ng logout record ang simpleng pagsara ng browser.",
    "loginHistory.changePassword": "Palitan ang password",
    "loginHistory.reviewSettings": "Suriin ang settings",
    "loginHistory.sessionExpired":
      "Nag-expire ang iyong session. Mag-sign in muli.",
    "loginHistory.forbidden":
      "Hindi pinapayagan ang iyong account na tingnan ang impormasyong ito.",
    "loginHistory.connectionError":
      "Suriin ang iyong connection at subukan muli.",
    "loginHistory.loadNoticeTitle": "Hindi ma-load ang account activity",
    "loginHistory.timeUnavailable": "Hindi available ang petsa",
    "loginHistory.justNow": "Ngayon lang",
    "loginHistory.minutesAgo": "{count} min ang nakalipas",
    "loginHistory.hoursAgo": "{count} oras ang nakalipas",
    "loginHistory.daysAgo": "{count} araw ang nakalipas",
    "loginHistory.success": "Successful",
    "loginHistory.attention": "Kailangang pansinin",
    "loginHistory.completed": "Kumpleto",
    "loginHistory.defaultActivity": "Account activity",
    "loginHistory.defaultMessage":
      "May naitalang security event para sa iyong account.",
    "event.loginSuccess": "Successful login",
    "event.registrationLogin": "Registration at login",
    "event.logout": "Nag-logout",
    "event.loginBlocked": "Blocked login",
    "event.loginDenied": "Denied login",
    "event.loginFailed": "Failed login attempt",
    "filter.all": "Lahat",
    "filter.successful": "Successful",
    "filter.warnings": "Mga babala",
    "filter.logouts": "Logouts",
    "device.desktop": "Desktop o laptop",
    "device.android": "Android device",
    "device.iphone": "iPhone",
    "device.ipad": "iPad",
    "device.mobile": "Mobile device",
    "browser.other": "Ibang browser",
  },
};

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, locale } = useI18n(messages);

const initialLoading = ref(true);
const refreshing = ref(false);
const loadError = ref(false);
const errorMessage = ref("");
const logs = ref([]);
const activeFilter = ref("all");
const searchQuery = ref("");
const currentPage = ref(1);

const notice = reactive({
  open: false,
  variant: "error",
  title: "",
  message: "",
});

const filterOptions = computed(() => [
  {
    label: t("filter.all"),
    value: "all",
    icon: Activity,
  },
  {
    label: t("filter.successful"),
    value: "successful",
    icon: CircleCheck,
  },
  {
    label: t("filter.warnings"),
    value: "warning",
    icon: TriangleAlert,
  },
  {
    label: t("filter.logouts"),
    value: "logout",
    icon: LogOut,
  },
]);

const filteredLogs = computed(() => {
  const query = searchQuery.value
    .trim()
    .toLowerCase();

  return logs.value.filter((log) => {
    if (
      activeFilter.value === "successful" &&
      !(
        log.metadata?.success === true &&
        log.action !== "logout"
      )
    ) {
      return false;
    }

    if (
      activeFilter.value === "warning" &&
      !isWarning(log)
    ) {
      return false;
    }

    if (
      activeFilter.value === "logout" &&
      log.action !== "logout"
    ) {
      return false;
    }

    if (query) {
      const agent = parseUserAgent(
        log.user_agent,
      );

      const haystack = [
        eventLabel(log.action),
        log.message,
        eventStatus(log),
        log.ip,
        log.email,
        agent.device,
        agent.browser,
        log.metadata?.failure_reason,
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

const successfulCount = computed(
  () =>
    logs.value.filter(
      (log) =>
        log.metadata?.success === true,
    ).length,
);

const warningCount = computed(
  () =>
    logs.value.filter((log) =>
      isWarning(log),
    ).length,
);

const latestSuccessfulLog = computed(
  () =>
    logs.value
      .filter(
        (log) =>
          log.metadata?.success === true &&
          [
            "login_success",
            "registration_login",
          ].includes(log.action),
      )
      .sort(
        (a, b) =>
          eventTimestamp(b.timestamp) -
          eventTimestamp(a.timestamp),
      )[0] || null,
);

const latestSuccessfulLoginText = computed(
  () =>
    latestSuccessfulLog.value
      ? formatDateTime(
          latestSuccessfulLog.value.timestamp,
        )
      : t("loginHistory.noLoginRecorded"),
);

const hasFilters = computed(
  () =>
    Boolean(searchQuery.value.trim()) ||
    activeFilter.value !== "all",
);

const activityCountLabel = computed(
  () =>
    filteredLogs.value.length === 1
      ? t("loginHistory.activity")
      : t("loginHistory.activities"),
);

const totalPages = computed(() =>
  Math.max(
    1,
    Math.ceil(
      filteredLogs.value.length /
        LOGS_PER_PAGE,
    ),
  ),
);

const pagedLogs = computed(() => {
  const start =
    (currentPage.value - 1) *
    LOGS_PER_PAGE;

  return filteredLogs.value.slice(
    start,
    start + LOGS_PER_PAGE,
  );
});

const pageStart = computed(() =>
  filteredLogs.value.length
    ? (currentPage.value - 1) *
        LOGS_PER_PAGE +
      1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    currentPage.value * LOGS_PER_PAGE,
    filteredLogs.value.length,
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
    Math.min(
      currentPage.value - 2,
      totalPages.value - 4,
    ),
  );

  return Array.from(
    { length: 5 },
    (_, index) => start + index,
  );
});

const displayError = computed(
  () =>
    errorMessage.value ||
    t("loginHistory.loadErrorHelp"),
);

watch(
  () => [
    activeFilter.value,
    searchQuery.value,
  ],
  () => {
    currentPage.value = 1;
  },
);

watch(totalPages, (pages) => {
  if (currentPage.value > pages) {
    currentPage.value = pages;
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

function errorForRequest(error) {
  if (error?.response?.status === 401) {
    return t("loginHistory.sessionExpired");
  }

  if (error?.response?.status === 403) {
    return t("loginHistory.forbidden");
  }

  return (
    error?.response?.data?.message ||
    t("loginHistory.connectionError")
  );
}

async function requestHistory({
  initial = false,
  silent = false,
} = {}) {
  if (initial) {
    initialLoading.value = true;
  } else if (!silent) {
    refreshing.value = true;
  }

  if (!silent) {
    errorMessage.value = "";
  }

  try {
    const data =
      await fetchMyLoginHistory();

    logs.value = Array.isArray(data?.logs)
      ? [...data.logs].sort(
          (a, b) =>
            eventTimestamp(b.timestamp) -
            eventTimestamp(a.timestamp),
        )
      : [];

    loadError.value = false;
    errorMessage.value = "";
  } catch (error) {
    loadError.value = true;
    errorMessage.value =
      errorForRequest(error);

    if (!silent || !logs.value.length) {
      notify(
        "error",
        t("loginHistory.loadNoticeTitle"),
        errorMessage.value,
      );
    }
  } finally {
    if (initial) {
      initialLoading.value = false;
    }

    if (!silent) {
      refreshing.value = false;
    }
  }
}

async function loadHistory() {
  await requestHistory({
    initial: true,
    silent: false,
  });
}

async function refreshHistory() {
  await requestHistory({
    initial: false,
    silent: false,
  });
}

function isWarning(log) {
  return (
    log?.type === "warning" ||
    log?.metadata?.success === false ||
    [
      "login_blocked",
      "login_denied",
      "login_failed",
    ].includes(log?.action)
  );
}

function eventTone(log) {
  if (isWarning(log)) {
    return "tone-orange";
  }

  if (log?.action === "logout") {
    return "tone-slate";
  }

  return "tone-green";
}

function eventIcon(action) {
  const icons = {
    login_success: LogIn,
    registration_login: UserPlus,
    logout: LogOut,
    login_blocked: ShieldAlert,
    login_denied: ShieldAlert,
    login_failed: TriangleAlert,
  };

  return icons[action] || Activity;
}

function eventLabel(action) {
  const labels = {
    login_success: t("event.loginSuccess"),
    registration_login: t(
      "event.registrationLogin",
    ),
    logout: t("event.logout"),
    login_blocked: t(
      "event.loginBlocked",
    ),
    login_denied: t(
      "event.loginDenied",
    ),
    login_failed: t(
      "event.loginFailed",
    ),
  };

  return (
    labels[action] ||
    t("loginHistory.defaultActivity")
  );
}

function eventStatus(log) {
  if (isWarning(log)) {
    return t("loginHistory.attention");
  }

  if (log?.action === "logout") {
    return t("loginHistory.completed");
  }

  return t("loginHistory.success");
}

function defaultEventMessage() {
  return t("loginHistory.defaultMessage");
}

function eventTimestamp(value) {
  if (!value) return 0;

  const parsed = new Date(value).getTime();

  return Number.isFinite(parsed)
    ? parsed
    : 0;
}

function formatDateTime(timestamp) {
  const value = eventTimestamp(timestamp);

  if (!value) {
    return t("loginHistory.timeUnavailable");
  }

  return new Intl.DateTimeFormat(
    locale.value,
    {
      dateStyle: "medium",
      timeStyle: "short",
    },
  ).format(new Date(value));
}

function relativeTime(timestamp) {
  const value = eventTimestamp(timestamp);

  if (!value) {
    return t("loginHistory.timeUnavailable");
  }

  const diff = Date.now() - value;
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);

  if (minutes < 1) {
    return t("loginHistory.justNow");
  }

  if (minutes < 60) {
    return t("loginHistory.minutesAgo", {
      count: minutes,
    });
  }

  if (hours < 24) {
    return t("loginHistory.hoursAgo", {
      count: hours,
    });
  }

  if (days < 7) {
    return t("loginHistory.daysAgo", {
      count: days,
    });
  }

  return formatDateTime(timestamp);
}

function parseUserAgent(userAgent) {
  if (!userAgent) {
    return {
      browser: t(
        "loginHistory.notAvailable",
      ),
      device: t(
        "loginHistory.notAvailable",
      ),
    };
  }

  const value = userAgent.toLowerCase();

  let browser = t("browser.other");

  if (value.includes("edg/")) {
    browser = "Microsoft Edge";
  } else if (
    value.includes("opr/") ||
    value.includes("opera")
  ) {
    browser = "Opera";
  } else if (value.includes("firefox/")) {
    browser = "Mozilla Firefox";
  } else if (value.includes("chrome/")) {
    browser = "Google Chrome";
  } else if (value.includes("safari/")) {
    browser = "Safari";
  }

  let device = t("device.desktop");

  if (value.includes("android")) {
    device = t("device.android");
  } else if (value.includes("iphone")) {
    device = t("device.iphone");
  } else if (value.includes("ipad")) {
    device = t("device.ipad");
  } else if (value.includes("mobile")) {
    device = t("device.mobile");
  }

  let operatingSystem = "";

  if (value.includes("windows")) {
    operatingSystem = "Windows";
  } else if (value.includes("android")) {
    operatingSystem = "Android";
  } else if (
    value.includes("iphone") ||
    value.includes("ipad")
  ) {
    operatingSystem = "iOS";
  } else if (value.includes("mac os")) {
    operatingSystem = "macOS";
  } else if (value.includes("linux")) {
    operatingSystem = "Linux";
  }

  return {
    browser,
    device: operatingSystem
      ? `${device} · ${operatingSystem}`
      : device,
  };
}

function clearFilters() {
  searchQuery.value = "";
  activeFilter.value = "all";
  currentPage.value = 1;
}

function changePage(page) {
  currentPage.value = Math.min(
    totalPages.value,
    Math.max(1, page),
  );
}

onMounted(loadHistory);
</script>

<style scoped>
.login-history-page {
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
  padding: 1.35rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.header-action,
.secondary-btn,
.filter-btn,
.clear-filter,
.page-btn {
  font: inherit;
}

.header-action {
  display: inline-flex;
  min-height: 2.42rem;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.52rem 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.header-action:hover:not(:disabled) {
  border-color: rgba(255, 68, 68, 0.42);
  color: #ff4444;
}

.header-action:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.security-intro,
.summary-card,
.history-panel,
.security-notice,
.load-error {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.security-intro {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.85rem;
  padding: 1rem;
  border-radius: 1rem;
}

.intro-main,
.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.68rem;
}

.intro-main > div:last-child,
.panel-title > div:last-child {
  min-width: 0;
}

.intro-icon,
.section-icon,
.summary-icon,
.state-icon,
.load-error-icon,
.notice-icon {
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

.section-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 0.75rem;
}

.summary-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.78rem;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.security-intro h1 {
  margin: 0.15rem 0 0.25rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.security-intro p {
  max-width: 700px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.privacy-badge,
.page-size-chip,
.filtered-label,
.refreshing-label {
  display: inline-flex;
  align-items: center;
  gap: 0.33rem;
  flex-shrink: 0;
  border-radius: 999px;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.privacy-badge {
  padding: 0.4rem 0.58rem;
  border: 1px solid rgba(22, 163, 74, 0.22);
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-bottom: 0.85rem;
  padding: 0.72rem 0.8rem;
  border-color: rgba(245, 158, 11, 0.25);
  border-radius: 0.82rem;
  background: rgba(245, 158, 11, 0.055);
}

.load-error-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.72rem;
  background: rgba(245, 158, 11, 0.12);
  color: #d97706;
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

.summary-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 220px), 1fr)
    );
  gap: 0.65rem;
  margin-bottom: 0.85rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.65rem;
  padding: 0.8rem;
  border-radius: 0.82rem;
}

.summary-card > div:last-child {
  min-width: 0;
}

.summary-label,
.summary-card small {
  display: block;
  color: var(--text-tertiary);
}

.summary-label {
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.summary-card strong {
  display: block;
  margin-top: 0.1rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-stat);
  line-height: 1.08;
}

.summary-card small {
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.35;
}

.latest-login-value {
  font-size: var(--bfp-font-label) !important;
  line-height: 1.35 !important;
  overflow-wrap: anywhere;
}

.history-panel {
  min-width: 0;
  overflow: hidden;
  border-radius: 1rem;
}

.panel-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.85rem;
  min-width: 0;
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title h2 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.panel-title p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.page-size-chip {
  padding: 0.34rem 0.55rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.filter-bar {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-wrap: wrap;
  min-width: 0;
  padding: 0.78rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.search-field {
  display: flex;
  min-width: 0;
  min-height: 2.6rem;
  align-items: center;
  gap: 0.45rem;
  flex: 2 1 310px;
  padding: 0 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-field input {
  width: 100%;
  min-width: 0;
  padding: 0.58rem 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.search-field:focus-within {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.filter-group {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.38rem;
  flex: 1 1 390px;
  flex-wrap: wrap;
}

.filter-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  flex: 0 1 auto;
  padding: 0.46rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  cursor: pointer;
}

.filter-btn:hover,
.filter-btn.active {
  border-color: rgba(255, 68, 68, 0.42);
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
}

.clear-filter {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  flex: 0 1 auto;
  padding: 0.46rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  cursor: pointer;
}

.results-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
  padding: 0.68rem 1rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
}

.results-bar > div:first-child {
  display: flex;
  align-items: baseline;
  gap: 0.35rem;
}

.results-bar strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.results-meta {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.filtered-label,
.refreshing-label {
  padding: 0.3rem 0.5rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.refreshing-label {
  border-color: rgba(37, 99, 235, 0.2);
  background: rgba(37, 99, 235, 0.07);
  color: #2563eb;
}

.activity-shell {
  min-height: 39rem;
}

.activity-list {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.activity-item {
  display: grid;
  grid-template-columns: 2.7rem minmax(0, 1fr);
  gap: 0.72rem;
  min-width: 0;
  padding: 0.82rem 1rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.activity-item:last-child {
  border-bottom: 0;
}

.activity-item.warning {
  background: rgba(245, 158, 11, 0.035);
}

.event-icon {
  display: inline-flex;
  width: 2.5rem;
  height: 2.5rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid transparent;
  border-radius: 0.75rem;
}

.event-main,
.event-heading-copy {
  min-width: 0;
}

.event-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
}

.title-row {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.title-row h3 {
  min-width: 0;
  margin: 0;
  font-size: var(--bfp-font-label);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.status-badge {
  display: inline-flex;
  min-height: 1.55rem;
  align-items: center;
  padding: 0.24rem 0.46rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 820;
}

.event-message {
  margin: 0.25rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
  overflow-wrap: anywhere;
}

.event-time {
  display: flex;
  flex-shrink: 0;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.08rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  text-align: right;
}

.event-time small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.details-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 185px), 1fr)
    );
  gap: 0.5rem;
  min-width: 0;
  margin-top: 0.6rem;
}

.detail {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.42rem;
  padding: 0.52rem 0.56rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.detail > svg {
  flex-shrink: 0;
  margin-top: 0.08rem;
  color: #ff4444;
}

.detail span {
  min-width: 0;
  overflow-wrap: anywhere;
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}

.detail strong {
  display: block;
  margin-bottom: 0.08rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
}

.failure-reason {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  margin-top: 0.55rem;
  padding: 0.58rem 0.62rem;
  border: 1px solid rgba(245, 158, 11, 0.2);
  border-radius: 0.62rem;
  background: rgba(245, 158, 11, 0.09);
  color: #a16207;
}

.failure-reason > svg {
  flex-shrink: 0;
  margin-top: 0.08rem;
}

.failure-reason strong,
.failure-reason span {
  display: block;
}

.failure-reason strong {
  font-size: var(--bfp-font-small);
}

.failure-reason span {
  margin-top: 0.05rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.state-box {
  display: flex;
  min-height: 36rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  color: var(--text-secondary);
  text-align: center;
}

.state-icon {
  width: 3.6rem;
  height: 3.6rem;
  border-radius: 1rem;
}

.state-box h3 {
  margin: 0.55rem 0 0.18rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.state-box p {
  max-width: 500px;
  margin: 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.state-box .secondary-btn {
  margin-top: 0.7rem;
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

.page-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.34rem;
  padding: 0.46rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.page-btn:disabled,
.secondary-btn:disabled {
  opacity: 0.45;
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

.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  margin-top: 0.85rem;
  padding: 0.85rem;
  border-color: rgba(255, 68, 68, 0.24);
  border-radius: 0.9rem;
  background: rgba(255, 68, 68, 0.05);
}

.notice-icon {
  width: 2.65rem;
  height: 2.65rem;
  border-radius: 0.78rem;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.notice-copy {
  min-width: 0;
}

.security-notice h2 {
  margin: 0.08rem 0 0.2rem;
  font-size: var(--bfp-font-section);
}

.security-notice p {
  max-width: 820px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.notice-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
  margin-top: 0.6rem;
}

.security-link {
  display: inline-flex;
  min-height: 2.15rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.42rem 0.56rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  text-decoration: none;
}

.primary-security-link {
  border-color: rgba(255, 68, 68, 0.25);
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
}

.tone-green {
  color: #15803d;
  border-color: rgba(22, 163, 74, 0.22);
  background: rgba(22, 163, 74, 0.09);
}

.tone-orange {
  color: #b45309;
  border-color: rgba(245, 158, 11, 0.24);
  background: rgba(245, 158, 11, 0.1);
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

.tone-slate {
  color: #64748b;
  border-color: var(--border-light);
  background: rgba(100, 116, 139, 0.08);
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.42rem;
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
  width: 2.8rem;
  height: 1.55rem;
  margin-top: 0.15rem;
}

.latest-value-skeleton {
  width: min(10rem, 88%);
  height: 0.75rem;
  margin-top: 0.25rem;
}

.result-count-skeleton {
  width: 2rem;
  height: 1rem;
}

.marker-skeleton {
  width: 1rem;
  height: 1rem;
  border-radius: 0.3rem;
}

.event-title-skeleton {
  width: min(11rem, 65%);
  height: 0.78rem;
}

.status-skeleton {
  width: 4.8rem;
  height: 1.4rem;
  border-radius: 999px;
}

.message-skeleton {
  width: min(28rem, 75%);
  height: 0.62rem;
  margin-top: 0.38rem;
}

.time-skeleton {
  width: 6.6rem;
  height: 0.62rem;
}

.detail-label-skeleton {
  width: 3.2rem;
  height: 0.5rem;
}

.detail-value-skeleton {
  width: min(8rem, 82%);
  height: 0.62rem;
  margin-top: 0.22rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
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

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .security-intro,
.compact-ui .summary-card,
.compact-ui .security-notice {
  padding: 0.7rem;
}

.compact-ui .panel-header,
.compact-ui .filter-bar,
.compact-ui .results-bar {
  padding-top: 0.62rem;
  padding-bottom: 0.62rem;
}

.compact-ui .activity-shell {
  min-height: 35rem;
}

.compact-ui .activity-item {
  padding-top: 0.7rem;
  padding-bottom: 0.7rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@media (max-width: 820px) {
  .security-intro,
  .panel-header,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .privacy-badge,
  .page-size-chip {
    align-self: flex-start;
  }

  .page-controls {
    width: 100%;
    justify-content: space-between;
  }

  .page-indicator {
    display: none;
  }
}

@media (max-width: 680px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .search-field,
  .filter-group {
    flex-basis: 100%;
  }

  .filter-btn {
    flex: 1 1 8rem;
  }

  .clear-filter {
    width: 100%;
  }

  .results-bar,
  .event-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .results-meta {
    justify-content: flex-start;
  }

  .event-time {
    align-items: flex-start;
    text-align: left;
  }

  .activity-item {
    grid-template-columns: 2.4rem minmax(0, 1fr);
    gap: 0.55rem;
    padding: 0.75rem;
  }

  .event-icon {
    width: 2.2rem;
    height: 2.2rem;
    border-radius: 0.65rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }

  .security-notice {
    flex-direction: column;
  }
}

@media (max-width: 460px) {
  .intro-main,
  .panel-title {
    align-items: flex-start;
  }

  .filter-btn {
    flex-basis: calc(50% - 0.2rem);
  }

  .notice-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .security-link {
    width: 100%;
  }
}
</style>
