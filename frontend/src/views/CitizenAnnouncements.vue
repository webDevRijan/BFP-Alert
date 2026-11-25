<template>
  <component :is="publicPage ? MainLayout : CitizenLayout" v-slot="{ toggleSidebar }">
    <div
      class="citizen-page"
      :class="{
        'public-page': publicPage,
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        v-if="!publicPage"
        :title="t('ann.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="initialLoading || refreshing"
            @click="refreshAnnouncements"
          >
            <RefreshCw :size="17" :class="{ spinning: refreshing }" />
            <span>
              {{ refreshing ? t("ann.refreshing") : t("ann.refresh") }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <component :is="publicPage ? 'div' : 'main'" class="page-content">
        <section class="intro-card">
          <div class="intro-main">
            <div class="intro-icon tone-red">
              <Megaphone :size="22" />
            </div>

            <div>
              <span class="eyebrow">
                {{ t("ann.officialFeed") }}
              </span>
              <h2>{{ t("ann.introTitle") }}</h2>
              <p>{{ t("ann.introHelp") }}</p>
            </div>
          </div>

          <div class="official-chip">
            <ShieldCheck :size="16" />
            {{ t("ann.verifiedPosts") }}
          </div>
        </section>

        <section v-if="publicPage && !canInteract" class="guest-notice">
          <div class="guest-notice-icon" aria-hidden="true"><LockKeyhole :size="19" /></div>
          <strong class="guest-notice-title">{{ t('ann.guestTitle') }}</strong>
          <p class="guest-notice-help">{{ t('ann.guestHelp') }}</p>
          <button v-if="!isAuthenticated" type="button" class="secondary-btn guest-login" @click="goToLogin"><LogIn :size="16" />{{ t('ann.login') }}</button>
        </section>

        <section
          v-if="loadError && !initialLoading"
          class="load-error"
          role="status"
        >
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>

          <div>
            <strong>{{ t("ann.loadErrorTitle") }}</strong>
            <p>{{ t("ann.loadErrorHelp") }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            @click="refreshAnnouncements"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="summary-grid" :aria-label="t('ann.summaryAria')">
          <article class="summary-card">
            <span class="summary-icon tone-red">
              <Megaphone :size="19" />
            </span>

            <div>
              <span class="summary-label">
                <span class="summary-label-full">{{ t("ann.totalPosts") }}</span>
                <span class="summary-label-short">{{ t("ann.totalPostsShort") }}</span>
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{
                  loadError && !announcements.length
                    ? "—"
                    : announcements.length
                }}
              </strong>

              <small>{{ t("ann.totalPostsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-rose">
              <Siren :size="19" />
            </span>

            <div>
              <span class="summary-label">
                <span class="summary-label-full">{{ t("ann.urgentPosts") }}</span>
                <span class="summary-label-short">{{ t("ann.urgentPostsShort") }}</span>
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{ loadError && !announcements.length ? "—" : urgentCount }}
              </strong>

              <small>{{ t("ann.urgentPostsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-orange">
              <TriangleAlert :size="19" />
            </span>

            <div>
              <span class="summary-label">
                <span class="summary-label-full">{{ t("ann.importantPosts") }}</span>
                <span class="summary-label-short">{{ t("ann.importantPostsShort") }}</span>
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{ loadError && !announcements.length ? "—" : importantCount }}
              </strong>

              <small>{{ t("ann.importantPostsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-blue">
              <Sparkles :size="19" />
            </span>

            <div>
              <span class="summary-label">
                <span class="summary-label-full">{{ t("ann.newPosts") }}</span>
                <span class="summary-label-short">{{ t("ann.newPostsShort") }}</span>
              </span>

              <span
                v-if="initialLoading"
                class="skeleton summary-value-skeleton"
              ></span>
              <strong v-else>
                {{ loadError && !announcements.length ? "—" : recentCount }}
              </strong>

              <small>{{ t("ann.newPostsHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="feed-panel">
          <div class="panel-head">
            <div class="panel-title">
              <div class="section-icon tone-blue">
                <Newspaper :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("ann.feedEyebrow") }}
                </span>
                <h3>{{ t("ann.feedTitle") }}</h3>
                <p>{{ t("ann.feedHelp") }}</p>
              </div>
            </div>

            <div class="feed-header-actions">
            <button v-if="publicPage" class="secondary-btn" type="button" :disabled="initialLoading || refreshing" @click="refreshAnnouncements"><RefreshCw :size="16" :class="{ spinning: refreshing }" />{{ t("ann.refresh") }}</button>
            <span class="page-size-chip">
              <Rows3 :size="14" />
              {{
                t("ann.perPage", {
                  count: POSTS_PER_PAGE,
                })
              }}
            </span>
            </div>
          </div>

          <div class="filters">
            <label class="search-box">
              <Search :size="17" />
              <input
                v-model.trim="searchQuery"
                type="search"
                :placeholder="t('ann.searchPlaceholder')"
                :aria-label="t('ann.searchAria')"
              />
            </label>

            <label class="priority-select">
              <Filter :size="16" />
              <select
                v-model="priorityFilter"
                :aria-label="t('ann.priorityAria')"
              >
                <option value="all">
                  {{ t("ann.allAnnouncements") }}
                </option>
                <option value="urgent">
                  {{ t("priority.urgent") }}
                </option>
                <option value="important">
                  {{ t("priority.important") }}
                </option>
                <option value="general">
                  {{ t("priority.general") }}
                </option>
              </select>
            </label>

            <button
              v-if="hasFilters"
              class="clear-filter"
              type="button"
              @click="clearFilters"
              :aria-label="t('ann.clearFilters')"
              :title="t('ann.clearFilters')"
            >
              <RotateCcw :size="15" />
              <span>{{ t("ann.clear") }}</span>
            </button>
          </div>

          <div class="results-bar">
            <div>
              <span
                v-if="initialLoading"
                class="skeleton result-count-skeleton"
              ></span>

              <strong v-else>
                {{ filteredAnnouncements.length }}
              </strong>

              <span>{{ postCountLabel }}</span>
            </div>

            <div class="results-meta">
              <span v-if="refreshing" class="refreshing-label">
                <RefreshCw :size="14" class="spinning" />
                {{ t("ann.updating") }}
              </span>

              <span v-if="hasFilters" class="filtered-label">
                <Filter :size="14" />
                {{ t("ann.filteredResults") }}
              </span>
            </div>
          </div>

          <div class="feed-shell">
            <!--
              Static feed structure remains visible while only unresolved
              API-owned announcement data receives skeletons.
            -->
            <div
              v-if="initialLoading"
              class="feed"
              :aria-label="t('ann.loadingFeed')"
            >
              <article
                v-for="n in POSTS_PER_PAGE"
                :key="`announcement-skeleton-${n}`"
                class="post-card skeleton-post"
              >
                <header class="post-header">
                  <div class="post-author">
                    <div class="post-avatar">
                      <ShieldCheck :size="19" />
                    </div>

                    <div class="skeleton-author-copy">
                      <span class="skeleton author-name-skeleton"></span>
                      <span class="skeleton author-meta-skeleton"></span>
                    </div>
                  </div>
                </header>

                <div class="post-body">
                  <div class="title-row">
                    <span class="skeleton post-title-skeleton"></span>
                    <span class="skeleton priority-skeleton"></span>
                  </div>

                  <span class="skeleton content-skeleton"></span>
                  <span class="skeleton content-skeleton"></span>
                  <span class="skeleton content-skeleton short"></span>
                </div>

                <div class="social-bar skeleton-social">
                  <div class="social-action skeleton-action">
                    <Heart :size="18" />
                    <span class="skeleton social-text-skeleton"></span>
                  </div>
                  <div class="social-action skeleton-action">
                    <MessageCircle :size="18" />
                    <span class="skeleton social-text-skeleton"></span>
                  </div>
                  <div class="social-action skeleton-action">
                    <Share2 :size="18" />
                    <span class="skeleton social-text-skeleton"></span>
                  </div>
                </div>
              </article>
            </div>

            <div
              v-else-if="loadError && !announcements.length"
              class="empty-state error-empty"
            >
              <div class="empty-icon tone-red">
                <CircleAlert :size="31" />
              </div>

              <h3>{{ t("ann.unavailableTitle") }}</h3>
              <p>{{ t("ann.unavailableHelp") }}</p>

              <button
                class="empty-action secondary-empty-action"
                type="button"
                @click="refreshAnnouncements"
              >
                <RefreshCw :size="16" />
                {{ t("common.retry") }}
              </button>
            </div>

            <div
              v-else-if="pagedAnnouncements.length === 0"
              class="empty-state"
            >
              <div class="empty-icon tone-purple">
                <Megaphone :size="31" />
              </div>

              <h3>{{ t("ann.noAnnouncements") }}</h3>

              <p>
                {{
                  hasFilters ? t("ann.noFilteredHelp") : t("ann.noPostsHelp")
                }}
              </p>

              <button
                v-if="hasFilters"
                class="empty-action"
                type="button"
                @click="clearFilters"
              >
                <RotateCcw :size="16" />
                {{ t("ann.clearFilters") }}
              </button>
            </div>

            <div v-else class="feed">
              <article
                v-for="announcement in pagedAnnouncements"
                :id="`announcement-${announcement.id}`"
                :key="announcement.id"
                class="post-card"
                :class="[
                  `priority-${normalizedPriority(announcement.priority)}`,
                  {
                    highlighted: highlightedId === announcement.id,
                  },
                ]"
              >
                <header class="post-header">
                  <div class="post-author">
                    <div class="post-avatar">
                      <ShieldCheck :size="19" />
                    </div>

                    <div class="author-copy">
                      <div class="author-line">
                        <strong>
                          {{ t("ann.bfpName") }}
                        </strong>

                        <span class="official-badge">
                          <BadgeCheck :size="13" />
                          {{ t("ann.official") }}
                        </span>
                      </div>

                      <p>
                        <span>
                          {{
                            announcement.author?.name ||
                            t("ann.bfpAdministrator")
                          }}
                        </span>
                        <span aria-hidden="true">•</span>
                        <time
                          :datetime="announcement.created_at"
                          :title="formatFullDate(announcement.created_at)"
                        >
                          {{ formatRelative(announcement.created_at) }}
                        </time>
                      </p>
                    </div>
                  </div>

                  <span
                    v-if="isRecent(announcement.created_at)"
                    class="new-pill desktop-new-pill"
                  >
                    <Sparkles :size="12" />
                    {{ t("ann.new") }}
                  </span>
                </header>

                <div class="post-body">
                  <div class="title-row">
                    <h3>
                      {{ announcement.title || t("ann.defaultTitle") }}
                    </h3>

                    <span
                      class="priority-pill"
                      :class="`priority-${normalizedPriority(
                        announcement.priority,
                      )}`"
                    >
                      <component
                        :is="priorityIcon(announcement.priority)"
                        :size="13"
                      />
                      {{ priorityLabel(announcement.priority) }}
                    </span>

                    <span
                      v-if="isRecent(announcement.created_at)"
                      class="new-pill mobile-new-pill"
                    >
                      <Sparkles :size="12" />
                      {{ t("ann.new") }}
                    </span>
                  </div>

                  <p class="post-content">
                    {{ announcement.content }}
                  </p>

                  <div
                    v-if="announcement.image && !brokenImages[announcement.id]"
                    class="post-image"
                    :class="{
                      'is-loading': !loadedImages[announcement.id],
                    }"
                  >
                    <img
                      :src="announcement.image"
                      :alt="announcement.title || t('ann.imageAlt')"
                      loading="lazy"
                      @load="loadedImages[announcement.id] = true"
                      @error="handleImageError(announcement.id)"
                    />

                    <div
                      v-if="!loadedImages[announcement.id]"
                      class="image-loading-overlay skeleton"
                      aria-hidden="true"
                    ></div>
                  </div>

                  <div
                    v-else-if="
                      announcement.image && brokenImages[announcement.id]
                    "
                    class="image-error"
                  >
                    <ImageOff :size="21" />

                    <div>
                      <strong>
                        {{ t("ann.photoUnavailable") }}
                      </strong>
                      <span>
                        {{ t("ann.photoUnavailableHelp") }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="engagement-summary">
                  <span v-if="Number(announcement.likes || 0) > 0">
                    <Heart :size="14" fill="currentColor" />
                    {{
                      t("ann.likeCount", {
                        count: Number(announcement.likes || 0),
                      })
                    }}
                  </span>

                  <button
                    v-if="commentCount(announcement) > 0"
                    type="button"
                    @click="openComments(announcement)"
                  >
                    <MessageCircle :size="14" />
                    {{
                      t(
                        commentCount(announcement) === 1
                          ? "ann.commentCount"
                          : "ann.commentsCount",
                        {
                          count: commentCount(announcement),
                        },
                      )
                    }}
                  </button>
                </div>

                <div class="social-bar">
                  <button
                    class="social-action"
                    :class="{
                      active: announcement.liked,
                    }"
                    type="button"
                    :disabled="Boolean(likePending[announcement.id])"
                    @click="toggleLike(announcement)"
                  >
                    <LoaderCircle
                      v-if="likePending[announcement.id]"
                      :size="18"
                      class="spinning"
                    />
                    <Heart
                      v-else
                      :size="18"
                      :fill="announcement.liked ? 'currentColor' : 'none'"
                    />

                    <span>
                      {{
                        likePending[announcement.id]
                          ? t("ann.updating")
                          : announcement.liked
                            ? t("ann.liked")
                            : t("ann.like")
                      }}
                    </span>
                  </button>

                  <button
                    class="social-action"
                    type="button"
                    @click="openComments(announcement)"
                  >
                    <MessageCircle :size="18" />
                    <span>{{ t("ann.comment") }}</span>
                  </button>

                  <button
                    class="social-action"
                    type="button"
                    @click="shareAnnouncement(announcement)"
                  >
                    <Share2 :size="18" />
                    <span>{{ t("ann.share") }}</span>
                  </button>
                </div>
              </article>
            </div>
          </div>

          <div
            v-if="!initialLoading && filteredAnnouncements.length > 0"
            class="pagination"
            :aria-label="t('ann.paginationAria')"
          >
            <div class="page-summary">
              <span>
                {{
                  t("ann.showingRange", {
                    start: pageStart,
                    end: pageEnd,
                    total: filteredAnnouncements.length,
                  })
                }}
              </span>

              <strong>
                {{
                  t("ann.pageOf", {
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
      </component>

      <AnnouncementCommentsModal
        v-if="canInteract"
        v-model:open="commentsOpen"
        :announcement="selectedAnnouncement"
        mode="citizen"
        :submitting-comment="submittingComment"
        @submit-comment="submitModalComment"
      />

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />

      <NotificationModal
        v-model="loginNoticeOpen"
        variant="info"
        :title="t('ann.loginRequired')"
        :message="t('ann.loginRequiredHelp')"
        :primary-action="{ label: t('ann.login'), onClick: goToLogin }"
        :secondary-action="{ label: t('ann.notNow') }"
      />

      <NotificationModal
        v-model="roleNoticeOpen"
        variant="info"
        :title="t('ann.citizenOnly')"
        :message="t('ann.citizenOnlyHelp')"
      />
    </div>
  </component>
</template>

<script setup>
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  BadgeCheck,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Filter,
  Heart,
  ImageOff,
  LoaderCircle,
  LockKeyhole,
  LogIn,
  Megaphone,
  MessageCircle,
  Newspaper,
  RefreshCw,
  RotateCcw,
  Rows3,
  Search,
  Share2,
  ShieldCheck,
  Siren,
  Sparkles,
  TriangleAlert,
} from "lucide-vue-next";
import AnnouncementCommentsModal from "../components/AnnouncementCommentsModal.vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import MainLayout from "../layouts/MainLayout.vue";
import { useAuth } from "../composables/useAuth";
import { ROLES } from "../constants/roles";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { AnnouncementService } from "../services/announcements.js";
import "../styles/bfpTypography.css";

defineProps({ publicPage: Boolean });
const POSTS_PER_PAGE = 4;

const messages = {
  en: {
    "ann.pageTitle": "Announcements",
    "ann.guestTitle": "Public announcements",
    "ann.guestHelp": "Log in to a citizen account to like, comment, or share BFP posts.",
    "ann.loginRequired": "Login required",
    "ann.loginRequiredHelp": "Please log in to your citizen account to react, comment, or share announcements.",
    "ann.login": "Log in",
    "ann.notNow": "Not now",
    "ann.citizenOnly": "Citizen account required",
    "ann.citizenOnlyHelp": "Only signed-in citizen accounts can interact with announcements. You can still read the public feed.",
    "ann.refresh": "Refresh",
    "ann.refreshing": "Refreshing...",
    "ann.officialFeed": "Official BFP feed",
    "ann.introTitle": "Updates, advisories, and safety information",
    "ann.introHelp":
      "Read verified posts from the Bureau of Fire Protection. Urgent and important announcements are clearly highlighted so critical information is easier to identify.",
    "ann.verifiedPosts": "Verified BFP posts",
    "ann.loadErrorTitle": "Announcements could not be refreshed",
    "ann.loadErrorHelp":
      "Existing posts remain visible when possible. Retry to request the latest official BFP feed.",
    "ann.summaryAria": "Announcement feed summary",
    "ann.totalPosts": "Official posts",
    "ann.totalPostsShort": "Posts",
    "ann.urgentPostsShort": "Urgent",
    "ann.importantPostsShort": "Important",
    "ann.newPostsShort": "New",
    "ann.totalPostsHelp": "Posts currently in this feed",
    "ann.urgentPosts": "Urgent",
    "ann.urgentPostsHelp": "Highest-priority notices",
    "ann.importantPosts": "Important",
    "ann.importantPostsHelp": "Priority advisories",
    "ann.newPosts": "New",
    "ann.newPostsHelp": "Posted within the last 3 days",
    "ann.feedEyebrow": "Official announcements",
    "ann.feedTitle": "BFP announcement feed",
    "ann.feedHelp":
      "Search, filter, react, comment, or share an official announcement.",
    "ann.perPage": "{count} per page",
    "ann.searchPlaceholder": "Search announcements",
    "ann.searchAria": "Search announcements",
    "ann.priorityAria": "Filter announcements by priority",
    "ann.allAnnouncements": "All announcements",
    "ann.clear": "Clear",
    "ann.post": "post",
    "ann.posts": "posts",
    "ann.updating": "Updating",
    "ann.filteredResults": "Filtered results",
    "ann.loadingFeed": "Loading announcements",
    "ann.unavailableTitle": "Announcement feed unavailable",
    "ann.unavailableHelp":
      "BFP-Alert could not load the official announcement feed.",
    "ann.noAnnouncements": "No announcements found",
    "ann.noFilteredHelp": "Try another search or priority filter.",
    "ann.noPostsHelp": "There are no active BFP announcements right now.",
    "ann.clearFilters": "Clear filters",
    "ann.bfpName": "Bureau of Fire Protection",
    "ann.official": "Official",
    "ann.bfpAdministrator": "BFP Administrator",
    "ann.new": "New",
    "ann.defaultTitle": "BFP Announcement",
    "ann.imageAlt": "BFP announcement photo",
    "ann.photoUnavailable": "Photo unavailable",
    "ann.photoUnavailableHelp":
      "The text of this official announcement is still available.",
    "ann.likeCount": "{count} like(s)",
    "ann.commentCount": "{count} comment",
    "ann.commentsCount": "{count} comments",
    "ann.liked": "Liked",
    "ann.like": "Like",
    "ann.comment": "Comment",
    "ann.share": "Share",
    "ann.paginationAria": "Announcements pagination",
    "ann.showingRange": "Showing {start}–{end} of {total}",
    "ann.pageOf": "Page {page} of {total}",
    "ann.timeUnavailable": "Time unavailable",
    "ann.justNow": "Just now",
    "ann.minutesAgo": "{count}m ago",
    "ann.hoursAgo": "{count}h ago",
    "ann.daysAgo": "{count}d ago",
    "ann.loadFailedTitle": "Unable to load announcements",
    "ann.loadFailedMessage": "The BFP announcement feed could not be loaded.",
    "ann.likeFailedTitle": "Unable to update like",
    "ann.likeFailedMessage": "Your reaction could not be saved.",
    "ann.commentFailedTitle": "Unable to post comment",
    "ann.commentFailedMessage": "Your comment could not be posted.",
    "ann.linkCopiedTitle": "Announcement link copied",
    "ann.linkCopiedMessage": "The link is ready to share.",
    "ann.shareTitle": "Share this announcement",
    "priority.urgent": "Urgent",
    "priority.important": "Important",
    "priority.general": "General",
  },

  fil: {
    "ann.pageTitle": "Mga Anunsyo",
    "ann.guestTitle": "Pampublikong mga anunsyo",
    "ann.guestHelp": "Mag-log in sa citizen account upang mag-like, magkomento o magbahagi ng BFP posts.",
    "ann.loginRequired": "Kailangang mag-log in",
    "ann.loginRequiredHelp": "Mag-log in sa iyong citizen account upang mag-react, magkomento o magbahagi ng mga anunsyo.",
    "ann.login": "Mag-log in",
    "ann.notNow": "Hindi muna",
    "ann.citizenOnly": "Kailangan ng citizen account",
    "ann.citizenOnlyHelp": "Tanging naka-log in na citizen account ang maaaring makipag-ugnayan sa mga anunsyo. Maaari mo pa ring basahin ang pampublikong feed.",
    "ann.refresh": "I-refresh",
    "ann.refreshing": "Nire-refresh...",
    "ann.officialFeed": "Opisyal na BFP feed",
    "ann.introTitle": "Mga update, advisory, at impormasyong pangkaligtasan",
    "ann.introHelp":
      "Basahin ang mga beripikadong post mula sa Bureau of Fire Protection. Malinaw na naka-highlight ang urgent at important announcements upang madaling makita ang kritikal na impormasyon.",
    "ann.verifiedPosts": "Beripikadong BFP posts",
    "ann.loadErrorTitle": "Hindi na-refresh ang mga anunsyo",
    "ann.loadErrorHelp":
      "Mananatiling nakikita ang kasalukuyang posts kung maaari. Subukan muli upang makuha ang pinakabagong opisyal na BFP feed.",
    "ann.summaryAria": "Buod ng announcement feed",
    "ann.totalPosts": "Opisyal na posts",
    "ann.totalPostsShort": "Posts",
    "ann.urgentPostsShort": "Urgent",
    "ann.importantPostsShort": "Important",
    "ann.newPostsShort": "Bago",
    "ann.totalPostsHelp": "Mga post sa kasalukuyang feed",
    "ann.urgentPosts": "Urgent",
    "ann.urgentPostsHelp": "Pinakamataas na priority notices",
    "ann.importantPosts": "Important",
    "ann.importantPostsHelp": "Mga priority advisory",
    "ann.newPosts": "Bago",
    "ann.newPostsHelp": "Na-post sa nakaraang 3 araw",
    "ann.feedEyebrow": "Mga opisyal na anunsyo",
    "ann.feedTitle": "BFP announcement feed",
    "ann.feedHelp":
      "Maghanap, mag-filter, mag-react, mag-comment, o mag-share ng opisyal na anunsyo.",
    "ann.perPage": "{count} bawat pahina",
    "ann.searchPlaceholder": "Maghanap ng anunsyo",
    "ann.searchAria": "Maghanap ng mga anunsyo",
    "ann.priorityAria": "I-filter ang mga anunsyo ayon sa priority",
    "ann.allAnnouncements": "Lahat ng anunsyo",
    "ann.clear": "I-clear",
    "ann.post": "post",
    "ann.posts": "posts",
    "ann.updating": "Ina-update",
    "ann.filteredResults": "Na-filter na resulta",
    "ann.loadingFeed": "Naglo-load ng mga anunsyo",
    "ann.unavailableTitle": "Hindi available ang announcement feed",
    "ann.unavailableHelp":
      "Hindi ma-load ng BFP-Alert ang opisyal na announcement feed.",
    "ann.noAnnouncements": "Walang nahanap na anunsyo",
    "ann.noFilteredHelp": "Subukan ang ibang search o priority filter.",
    "ann.noPostsHelp": "Walang aktibong BFP announcement sa ngayon.",
    "ann.clearFilters": "I-clear ang filters",
    "ann.bfpName": "Bureau of Fire Protection",
    "ann.official": "Opisyal",
    "ann.bfpAdministrator": "BFP Administrator",
    "ann.new": "Bago",
    "ann.defaultTitle": "BFP Announcement",
    "ann.imageAlt": "Larawan ng BFP announcement",
    "ann.photoUnavailable": "Hindi available ang larawan",
    "ann.photoUnavailableHelp":
      "Available pa rin ang teksto ng opisyal na anunsyo.",
    "ann.likeCount": "{count} like",
    "ann.commentCount": "{count} comment",
    "ann.commentsCount": "{count} comments",
    "ann.liked": "Nagustuhan",
    "ann.like": "Like",
    "ann.comment": "Mag-comment",
    "ann.share": "I-share",
    "ann.paginationAria": "Paglipat ng pahina ng mga anunsyo",
    "ann.showingRange": "Ipinapakita ang {start}–{end} sa {total}",
    "ann.pageOf": "Pahina {page} ng {total}",
    "ann.timeUnavailable": "Hindi available ang oras",
    "ann.justNow": "Ngayon lang",
    "ann.minutesAgo": "{count}m ang nakalipas",
    "ann.hoursAgo": "{count} oras ang nakalipas",
    "ann.daysAgo": "{count} araw ang nakalipas",
    "ann.loadFailedTitle": "Hindi ma-load ang mga anunsyo",
    "ann.loadFailedMessage": "Hindi ma-load ang BFP announcement feed.",
    "ann.likeFailedTitle": "Hindi ma-update ang like",
    "ann.likeFailedMessage": "Hindi ma-save ang iyong reaction.",
    "ann.commentFailedTitle": "Hindi ma-post ang comment",
    "ann.commentFailedMessage": "Hindi ma-post ang iyong comment.",
    "ann.linkCopiedTitle": "Nakopya ang announcement link",
    "ann.linkCopiedMessage": "Handa nang i-share ang link.",
    "ann.shareTitle": "I-share ang anunsyong ito",
    "priority.urgent": "Urgent",
    "priority.important": "Important",
    "priority.general": "General",
  },
};

const route = useRoute();
const router = useRouter();
const { isAuthenticated, userRole } = useAuth();
const canInteract = computed(() => isAuthenticated.value && userRole.value === ROLES.CITIZEN);
const loginNoticeOpen = ref(false);
const roleNoticeOpen = ref(false);
const requestedPostId = ref(null);

function goToLogin() {
  const id = requestedPostId.value || Number(route.query.open);
  const destination = router.resolve({ path: '/citizen/announcements', query: id ? { open: String(id) } : {} }).fullPath;
  return router.push({ path: '/login', query: { redirect: destination } });
}

function requireCitizen(announcement) {
  if (canInteract.value) return true;
  requestedPostId.value = announcement?.id ?? null;
  if (!isAuthenticated.value) loginNoticeOpen.value = true;
  else roleNoticeOpen.value = true;
  return false;
}

const { theme, toggleTheme, compactLayout, reducedMotion } = useTheme();

const { t, locale } = useI18n(messages);

const announcements = ref([]);
const initialLoading = ref(true);
const refreshing = ref(false);
const loadError = ref(false);
const priorityFilter = ref("all");
const searchQuery = ref("");
const highlightedId = ref(null);
const commentsOpen = ref(false);
const selectedAnnouncementId = ref(null);
const submittingComment = ref(false);
const currentPage = ref(1);

const likePending = reactive({});
const brokenImages = reactive({});
const loadedImages = reactive({});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

let highlightTimer = null;

const filteredAnnouncements = computed(() => {
  const query = searchQuery.value.trim().toLowerCase();

  return [...announcements.value]
    .filter((item) => {
      if (
        priorityFilter.value !== "all" &&
        normalizedPriority(item.priority) !== priorityFilter.value
      ) {
        return false;
      }

      if (query) {
        const haystack = [
          item.title,
          item.content,
          item.author?.name,
          priorityLabel(item.priority),
        ]
          .filter(Boolean)
          .join(" ")
          .toLowerCase();

        if (!haystack.includes(query)) {
          return false;
        }
      }

      return true;
    })
    .sort((a, b) => timestamp(b.created_at) - timestamp(a.created_at));
});

const selectedAnnouncement = computed(
  () =>
    announcements.value.find(
      (announcement) => announcement.id === selectedAnnouncementId.value,
    ) || null,
);

const urgentCount = computed(
  () =>
    announcements.value.filter(
      (item) => normalizedPriority(item.priority) === "urgent",
    ).length,
);

const importantCount = computed(
  () =>
    announcements.value.filter(
      (item) => normalizedPriority(item.priority) === "important",
    ).length,
);

const recentCount = computed(
  () => announcements.value.filter((item) => isRecent(item.created_at)).length,
);

const hasFilters = computed(
  () => Boolean(searchQuery.value.trim()) || priorityFilter.value !== "all",
);

const postCountLabel = computed(() =>
  filteredAnnouncements.value.length === 1 ? t("ann.post") : t("ann.posts"),
);

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredAnnouncements.value.length / POSTS_PER_PAGE)),
);

const pagedAnnouncements = computed(() => {
  const start = (currentPage.value - 1) * POSTS_PER_PAGE;

  return filteredAnnouncements.value.slice(start, start + POSTS_PER_PAGE);
});

const pageStart = computed(() =>
  filteredAnnouncements.value.length
    ? (currentPage.value - 1) * POSTS_PER_PAGE + 1
    : 0,
);

const pageEnd = computed(() =>
  Math.min(
    currentPage.value * POSTS_PER_PAGE,
    filteredAnnouncements.value.length,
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

watch(
  () => [searchQuery.value, priorityFilter.value],
  () => {
    currentPage.value = 1;
  },
);

watch(totalPages, (total) => {
  if (currentPage.value > total) {
    currentPage.value = total;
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

function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;

  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);

    if (first) return String(first);
  }

  return error?.response?.data?.message || error?.message || fallback;
}

async function loadAnnouncements({ initial = false, silent = false } = {}) {
  if (initial) {
    initialLoading.value = true;
  } else if (!silent) {
    refreshing.value = true;
  }

  try {
    const payload = await AnnouncementService.index();

    Object.keys(brokenImages).forEach((id) => delete brokenImages[id]);
    Object.keys(loadedImages).forEach((id) => delete loadedImages[id]);

    announcements.value = (payload.announcements || []).map((announcement) => ({
      ...announcement,
      comments: Array.isArray(announcement.comments)
        ? announcement.comments
        : [],
    }));

    loadError.value = false;

  } catch (error) {
    loadError.value = true;

    if (!silent || !announcements.value.length) {
      notify(
        "error",
        t("ann.loadFailedTitle"),
        apiError(error, t("ann.loadFailedMessage")),
      );
    }
  } finally {
    if (initial) {
      initialLoading.value = false;
    }

    if (!silent) {
      refreshing.value = false;
      if (!loadError.value) {
        await nextTick();
        openRequestedAnnouncement();
      }
    }
  }
}

async function refreshAnnouncements() {
  await loadAnnouncements({
    initial: false,
    silent: false,
  });
}

async function toggleLike(announcement) {
  if (!requireCitizen(announcement)) return;
  if (likePending[announcement.id]) {
    return;
  }

  likePending[announcement.id] = true;

  try {
    const payload = announcement.liked
      ? await AnnouncementService.unlike(announcement.id)
      : await AnnouncementService.like(announcement.id);

    announcement.liked = Boolean(payload.liked);

    announcement.likes = Number(payload.likes || 0);
  } catch (error) {
    notify(
      "error",
      t("ann.likeFailedTitle"),
      apiError(error, t("ann.likeFailedMessage")),
    );
  } finally {
    likePending[announcement.id] = false;
  }
}

function openComments(announcement) {
  if (!requireCitizen(announcement)) return;
  selectedAnnouncementId.value = announcement.id;
  commentsOpen.value = true;
}

async function submitModalComment({ announcement, text, done }) {
  if (!requireCitizen(announcement)) return;
  if (!announcement || !text || submittingComment.value) {
    return;
  }

  submittingComment.value = true;

  try {
    const payload = await AnnouncementService.addComment(announcement.id, {
      text,
    });

    if (payload.comment) {
      if (!Array.isArray(announcement.comments)) {
        announcement.comments = [];
      }

      announcement.comments.unshift(payload.comment);

      announcement.comments_count =
        Number(announcement.comments_count || 0) + 1;
    }

    done?.();
  } catch (error) {
    notify(
      "error",
      t("ann.commentFailedTitle"),
      apiError(error, t("ann.commentFailedMessage")),
    );
  } finally {
    submittingComment.value = false;
  }
}

function commentCount(announcement) {
  if (Number.isFinite(Number(announcement?.comments_count))) {
    return Number(announcement.comments_count);
  }

  return (announcement?.comments || []).reduce(
    (total, comment) =>
      total + 1 + (Array.isArray(comment.replies) ? comment.replies.length : 0),
    0,
  );
}

async function shareAnnouncement(announcement) {
  if (!requireCitizen(announcement)) return;
  const url = new URL(router.resolve({ path: "/announcements" }).href, window.location.origin);

  url.searchParams.set("open", String(announcement.id));

  const shareData = {
    title: announcement.title || t("ann.defaultTitle"),
    text: announcement.content,
    url: url.toString(),
  };

  if (navigator.share) {
    try {
      await navigator.share(shareData);
      return;
    } catch (error) {
      if (error?.name === "AbortError") {
        return;
      }
    }
  }

  try {
    await navigator.clipboard.writeText(url.toString());

    notify("success", t("ann.linkCopiedTitle"), t("ann.linkCopiedMessage"));
  } catch {
    notify("info", t("ann.shareTitle"), url.toString());
  }
}

async function openRequestedAnnouncement() {
  const requested = Number(route.query.open);

  if (!requested) return;

  const index = filteredAnnouncements.value.findIndex(
    (item) => Number(item.id) === requested,
  );

  if (index < 0) return;

  currentPage.value = Math.floor(index / POSTS_PER_PAGE) + 1;

  await nextTick();

  highlightedId.value = requested;

  document.getElementById(`announcement-${requested}`)?.scrollIntoView({
    behavior: reducedMotion.value ? "auto" : "smooth",
    block: "center",
  });

  if (highlightTimer) {
    window.clearTimeout(highlightTimer);
  }

  highlightTimer = window.setTimeout(() => {
    if (highlightedId.value === requested) {
      highlightedId.value = null;
    }
  }, 3500);
}

function normalizedPriority(priority) {
  const value = String(priority || "general")
    .trim()
    .toLowerCase();

  if (["urgent", "important", "general"].includes(value)) {
    return value;
  }

  return "general";
}

function priorityLabel(priority) {
  return t(`priority.${normalizedPriority(priority)}`);
}

function priorityIcon(priority) {
  return normalizedPriority(priority) === "urgent"
    ? Siren
    : normalizedPriority(priority) === "important"
      ? TriangleAlert
      : Megaphone;
}

function timestamp(value) {
  if (!value) return 0;

  const parsed = new Date(value).getTime();

  return Number.isFinite(parsed) ? parsed : 0;
}

function isRecent(value) {
  const createdAt = timestamp(value);

  if (!createdAt) return false;

  return Date.now() - createdAt <= 3 * 24 * 60 * 60 * 1000;
}

function formatRelative(value) {
  const createdAt = timestamp(value);

  if (!createdAt) {
    return t("ann.timeUnavailable");
  }

  const diff = Date.now() - createdAt;
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);

  if (minutes < 1) {
    return t("ann.justNow");
  }

  if (minutes < 60) {
    return t("ann.minutesAgo", {
      count: minutes,
    });
  }

  if (hours < 24) {
    return t("ann.hoursAgo", {
      count: hours,
    });
  }

  if (days < 7) {
    return t("ann.daysAgo", {
      count: days,
    });
  }

  return formatFullDate(value);
}

function formatFullDate(value) {
  const createdAt = timestamp(value);

  if (!createdAt) {
    return t("ann.timeUnavailable");
  }

  const date = new Date(createdAt);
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

function handleImageError(id) {
  brokenImages[id] = true;
  loadedImages[id] = true;
}

function clearFilters() {
  searchQuery.value = "";
  priorityFilter.value = "all";
  currentPage.value = 1;
}

function changePage(pageNumber) {
  currentPage.value = Math.min(totalPages.value, Math.max(1, pageNumber));
}

onMounted(() =>
  loadAnnouncements({
    initial: true,
    silent: false,
  }),
);

onBeforeUnmount(() => {
  if (highlightTimer) {
    window.clearTimeout(highlightTimer);
  }
});
</script>

<style scoped>
.public-page { height:auto !important; overflow:visible !important; }
.public-page .page-content { padding:0 0 1rem; }
.feed-header-actions { display:flex; align-items:center; flex-wrap:wrap; gap:.4rem; }
.guest-notice { display:grid; grid-template-columns:auto minmax(0,1fr) auto; grid-template-areas:"icon title action" "icon help action"; align-items:center; column-gap:.65rem; row-gap:.12rem; min-width:0; border:1px solid var(--border-light); border-radius:.82rem; background:var(--bg-secondary); padding:.7rem; margin-bottom:.9rem; }
.guest-notice-icon { grid-area:icon; display:grid; place-items:center; width:2.35rem; height:2.35rem; flex-shrink:0; border-radius:.65rem; color:#dc2626; background:rgba(220,38,38,.08); }
.guest-notice-title { grid-area:title; min-width:0; font-size:var(--bfp-font-label); line-height:1.3; overflow-wrap:normal; word-break:normal; }
.guest-notice-help { grid-area:help; min-width:0; margin:0; font-size:var(--bfp-font-meta); color:var(--text-secondary); line-height:1.4; overflow-wrap:normal; word-break:normal; }
.guest-notice .guest-login { grid-area:action; justify-self:end; white-space:nowrap; }
.guest-login svg { flex-shrink:0; }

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
  padding: 1.35rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.header-action,
.secondary-btn,
.clear-filter,
.empty-action,
.page-btn,
.social-action {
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

.intro-card,
.summary-card,
.feed-panel,
.load-error {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.9rem;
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
.empty-icon,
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

.intro-card h2 {
  margin: 0.15rem 0 0.25rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.2;
  overflow-wrap: anywhere;
}

.intro-card p,
.panel-head p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.official-chip,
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

.official-chip {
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
  margin-bottom: 0.9rem;
  padding: 0.72rem 0.8rem;
  border-color: rgba(220, 38, 38, 0.22);
  border-radius: 0.82rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.72rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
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
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  container: announcement-summary / inline-size;
  gap: 0.65rem;
  margin-bottom: 0.9rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.65rem;
  padding: 0.8rem;
  border-radius: 0.82rem;
}

.summary-card > div {
  min-width: 0;
}

.summary-label-short { display: none; }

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

.feed-panel {
  min-width: 0;
  overflow: hidden;
  border-radius: 1rem;
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.85rem;
  min-width: 0;
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.panel-title h3 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
}

.page-size-chip {
  padding: 0.34rem 0.55rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.filters {
  display: flex;
  align-items: stretch;
  gap: 0.55rem;
  flex-wrap: wrap;
  min-width: 0;
  padding: 0.8rem 1rem;
  border-bottom: 1px solid var(--border-light);
}

.search-box,
.priority-select {
  display: flex;
  min-width: 0;
  min-height: 2.6rem;
  align-items: center;
  gap: 0.45rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-box {
  flex: 2 1 310px;
  padding: 0 0.7rem;
}

.priority-select {
  flex: 1 1 205px;
  padding-left: 0.68rem;
}

.search-box input,
.priority-select select {
  width: 100%;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.search-box input {
  padding: 0.58rem 0;
}

.priority-select select {
  padding: 0.58rem 0.58rem 0.58rem 0;
}

.search-box:focus-within,
.priority-select:focus-within {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.clear-filter {
  display: inline-flex;
  min-height: 2.6rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  flex: 0 1 auto;
  padding: 0.52rem 0.7rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.clear-filter:hover {
  border-color: #ff4444;
  color: #ff4444;
}

.results-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
  padding: 0.7rem 1rem;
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

.feed-shell {
  min-height: 42rem;
}

.feed {
  display: flex;
  flex-direction: column;
}

.post-card {
  min-width: 0;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
  transition:
    background 0.18s ease,
    box-shadow 0.18s ease;
}

.post-card:last-child {
  border-bottom: 0;
}

.post-card.priority-urgent {
  box-shadow: inset 4px 0 #dc2626;
}

.post-card.priority-important {
  box-shadow: inset 4px 0 #f59e0b;
}

.post-card.highlighted {
  animation: highlightPost 3.5s ease;
}

.post-header,
.post-author,
.author-line,
.post-author p,
.title-row,
.engagement-summary {
  display: flex;
  align-items: center;
}

.post-header {
  justify-content: space-between;
  gap: 0.8rem;
  min-width: 0;
  padding: 0.9rem 1rem 0.65rem;
}

.post-author {
  min-width: 0;
  gap: 0.62rem;
}

.author-copy {
  min-width: 0;
}

.post-avatar {
  display: inline-flex;
  width: 2.55rem;
  height: 2.55rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border: 1px solid rgba(239, 68, 68, 0.2);
  border-radius: 0.78rem;
  background: rgba(239, 68, 68, 0.09);
  color: #ef4444;
}

.author-line {
  min-width: 0;
  gap: 0.38rem;
  flex-wrap: wrap;
}

.author-line > strong {
  min-width: 0;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.official-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.24rem;
  color: #2563eb;
  font-size: var(--bfp-font-small);
  font-weight: 820;
}

.post-author p {
  min-width: 0;
  gap: 0.32rem;
  flex-wrap: wrap;
  margin: 0.22rem 0 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.desktop-new-pill {
  flex-shrink: 0;
}

.post-body {
  min-width: 0;
  padding: 0 1rem 0.8rem;
}

.title-row {
  gap: 0.4rem;
  flex-wrap: wrap;
  margin-bottom: 0.5rem;
}

.title-row h3 {
  min-width: 0;
  margin: 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.priority-pill,
.new-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  padding: 0.26rem 0.48rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 820;
  line-height: 1.2;
}

.priority-pill.priority-general {
  border-color: rgba(100, 116, 139, 0.2);
  background: rgba(100, 116, 139, 0.1);
  color: #475569;
}

.priority-pill.priority-important {
  border-color: rgba(245, 158, 11, 0.24);
  background: rgba(245, 158, 11, 0.11);
  color: #b45309;
}

.priority-pill.priority-urgent {
  border-color: rgba(239, 68, 68, 0.24);
  background: rgba(239, 68, 68, 0.1);
  color: #dc2626;
}

.new-pill {
  border-color: rgba(37, 99, 235, 0.22);
  background: rgba(37, 99, 235, 0.09);
  color: #2563eb;
}

.mobile-new-pill {
  display: none;
}

.post-content {
  margin: 0;
  white-space: pre-line;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.58;
  overflow-wrap: anywhere;
}

.post-image {
  position: relative;
  display: grid;
  max-height: 32rem;
  place-items: center;
  overflow: hidden;
  margin-top: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
}

.post-image img {
  display: block;
  width: 100%;
  max-width: 100%;
  max-height: 32rem;
  object-fit: contain;
}

.post-image.is-loading {
  min-height: 13rem;
}

.image-loading-overlay {
  position: absolute !important;
  inset: 0;
  width: 100%;
  height: 100%;
  border-radius: inherit;
}

.image-error {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin-top: 0.8rem;
  padding: 0.75rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.7rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.image-error > svg {
  flex-shrink: 0;
  color: #ea580c;
}

.image-error strong,
.image-error span {
  display: block;
}

.image-error strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.image-error span {
  margin-top: 0.1rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.engagement-summary {
  justify-content: space-between;
  gap: 0.6rem;
  min-height: 2rem;
  padding: 0.2rem 1rem 0.5rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.engagement-summary > span,
.engagement-summary button {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

.engagement-summary button {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  cursor: pointer;
}

.social-bar {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.2rem;
  padding: 0.32rem 0.72rem;
  border-top: 1px solid var(--border-light);
}

.social-action {
  display: inline-flex;
  min-width: 0;
  min-height: 2.55rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.4rem;
  border: 0;
  border-radius: 0.58rem;
  background: transparent;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.social-action:hover {
  background: var(--bg-primary);
  color: var(--text-primary);
}

.social-action.active {
  color: #ef4444;
}

.social-action:disabled {
  opacity: 0.62;
  cursor: wait;
}

.skeleton-action {
  cursor: default;
}

.empty-state {
  display: flex;
  min-height: 34rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  background: var(--bg-secondary);
  text-align: center;
}

.empty-icon {
  width: 3.7rem;
  height: 3.7rem;
  border-radius: 1.05rem;
}

.empty-state h3 {
  margin: 0.55rem 0 0.18rem;
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 480px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.empty-action {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  margin-top: 0.7rem;
  padding: 0.48rem 0.7rem;
  border: 1px solid #ff4444;
  border-radius: 0.6rem;
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.secondary-empty-action {
  border-color: var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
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

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-rose {
  color: #e11d48;
  background: rgba(225, 29, 72, 0.09);
}

.tone-orange {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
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
  background: linear-gradient(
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

.result-count-skeleton {
  width: 2rem;
  height: 1rem;
}

.skeleton-post {
  pointer-events: none;
}

.skeleton-author-copy {
  display: grid;
  gap: 0.34rem;
  min-width: min(100%, 180px);
}

.author-name-skeleton {
  width: min(175px, 100%);
  height: 0.72rem;
}

.author-meta-skeleton {
  width: min(125px, 74%);
  height: 0.56rem;
}

.post-title-skeleton {
  width: min(390px, 68%);
  height: 1rem;
}

.priority-skeleton {
  width: 4.8rem;
  height: 1.45rem;
  border-radius: 999px;
}

.content-skeleton {
  width: 100%;
  height: 0.62rem;
  margin-top: 0.45rem;
}

.content-skeleton.short {
  width: 64%;
}

.social-text-skeleton {
  width: 3.2rem;
  height: 0.62rem;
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

@keyframes highlightPost {
  0%,
  100% {
    background: var(--bg-secondary);
  }

  20%,
  75% {
    background: rgba(239, 68, 68, 0.1);
  }
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .intro-card,
.compact-ui .summary-card {
  padding: 0.7rem;
}

.compact-ui .panel-head,
.compact-ui .filters,
.compact-ui .results-bar {
  padding-top: 0.65rem;
  padding-bottom: 0.65rem;
}

.compact-ui .feed-shell {
  min-height: 38rem;
}

.compact-ui .post-header {
  padding-top: 0.72rem;
}

.compact-ui .post-body {
  padding-bottom: 0.65rem;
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
  .intro-card,
  .panel-head,
  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .official-chip,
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

  .filters {
    flex-wrap: nowrap;
    gap: .35rem;
    padding: .55rem .65rem;
  }

  .search-box { flex: 1.35 1 0; padding-inline: .4rem; }
  .priority-select { flex: 1 1 0; padding-left: .4rem; }
  .search-box, .priority-select { gap: .25rem; min-height: 2.35rem; }
  .search-box > svg, .priority-select > svg { flex-shrink: 0; width: .9rem; }
  .search-box input, .priority-select select { font-size: var(--bfp-font-small); }
  .priority-select select { padding-right: .15rem; text-overflow: ellipsis; }
  .clear-filter { flex: 0 0 2.35rem; width: 2.35rem; min-height: 2.35rem; padding: 0; }
  .clear-filter span { display: none; }

  .results-bar {
    flex-wrap: wrap;
    gap: .35rem;
    padding: .55rem .65rem;
  }

  .results-meta {
    justify-content: flex-start;
  }

  .desktop-new-pill {
    display: none;
  }

  .mobile-new-pill {
    display: inline-flex;
  }

  .post-header,
  .post-body {
    padding-left: 0.8rem;
    padding-right: 0.8rem;
  }

  .engagement-summary {
    padding-left: 0.8rem;
    padding-right: 0.8rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }
}

@media (max-width: 480px) {
  .intro-main,
  .panel-title {
    align-items: flex-start;
  }

  .social-action {
    flex-direction: column;
    gap: 0.18rem;
    min-height: 3.2rem;
    font-size: var(--bfp-font-meta);
  }

  .post-image {
    max-height: 24rem;
  }

  .post-image img {
    max-height: 24rem;
  }
}
/* Keep simple metrics in a single four-column row even on phones.
   The shared feed is also used inside the narrower CitizenLayout. */
@container announcement-summary (max-width: 54rem) {
  .summary-card,
  .compact-ui .summary-card {
    box-sizing: border-box;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    gap: .22rem;
    padding: .42rem .2rem;
    border-radius: .6rem;
    text-align: center;
  }

  .summary-card .summary-icon {
    width: 1.55rem;
    height: 1.55rem;
    border-radius: .4rem;
  }

  .summary-card .summary-icon svg { width: .9rem; height: .9rem; }
  .summary-card > div {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: .15rem;
    width: 100%;
  }
  .summary-card strong {
    order: -1;
    margin: 0;
    font-size: 1.18rem;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
    max-width: 100%;
  }
  .summary-label {
    font-size: var(--bfp-font-small);
    line-height: 1.25;
    max-width: 100%;
    overflow-wrap: anywhere;
  }
  .summary-label-full { display: none; }
  .summary-label-short { display: inline; }
  .summary-card .summary-value-skeleton {
    order: -1;
    width: 1.65rem;
    max-width: 100%;
    height: 1rem;
    margin: .12rem 0;
  }

  /* Preserve the full descriptions for assistive technology. */
  .summary-card small {
    position: absolute;
    width: 1px;
    height: 1px;
    margin: -1px;
    padding: 0;
    overflow: hidden;
    clip-path: inset(50%);
    white-space: nowrap;
  }
}

@media (max-width: 680px) {
  .summary-grid { gap: .3rem; margin-bottom: .65rem; }
  .page-content { padding-inline: .7rem; }
  .public-page .page-content { padding-inline: 0; }
  .intro-card, .compact-ui .intro-card { gap: .55rem; padding: .7rem; margin-bottom: .65rem; }
  .intro-icon { width: 2.35rem; height: 2.35rem; border-radius: .65rem; }
  .intro-card h2 { font-size: var(--bfp-font-subtitle); }
  .guest-notice {
    grid-template-areas: "icon title action" "help help help";
    grid-template-columns: auto minmax(0,1fr) auto;
    padding: .5rem .6rem;
    margin-bottom: .65rem;
    column-gap: .4rem;
    row-gap: .25rem;
  }
  .guest-notice-title { font-size:var(--bfp-font-meta); }
  .guest-notice-help { font-size:var(--bfp-font-small); line-height:1.4; }
  .guest-notice-icon { width: 1.8rem; height: 1.8rem; }
  .guest-notice > button { min-height: 2rem; padding: .35rem .5rem; font-size: var(--bfp-font-small); }
  .panel-head { padding: .65rem; gap: .5rem; }
  .feed-header-actions { width: 100%; justify-content: space-between; }
  .feed-header-actions .secondary-btn { min-height: 2rem; font-size: var(--bfp-font-small); padding: .3rem .5rem; }
  .feed-shell, .compact-ui .feed-shell { min-height: 0; }
  .empty-state { min-height: 14rem; }
  .social-bar { gap: .12rem; padding: .25rem .35rem; }
  .social-action { min-height: 2.65rem; flex-direction: row; gap: .3rem; padding: .3rem .15rem; font-size: var(--bfp-font-small); }
  .social-action svg { flex-shrink: 0; width: 1rem; height: 1rem; }
}
@media (max-width: 350px) {
  .summary-grid { gap: .2rem; }
  .filters { flex-wrap: wrap; }
  .search-box { flex-basis: 100%; }
  .priority-select { flex: 1 1 0; }
  .social-action { flex-direction: column; gap: .15rem; min-height: 3rem; }
}
</style>
