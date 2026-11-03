<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="admin-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('page.title')"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button
            class="refresh-btn"
            type="button"
            :disabled="loading"
            @click="loadAnnouncements({ refresh: true })"
          >
            <RefreshCw :size="16" :class="{ spinning: loading }" />
            <span>{{ t('actions.refresh') }}</span>
          </button>
          <button class="header-action-btn primary create-action" type="button" @click="openComposer()">
            <Plus :size="16" />
            <span>{{ t('actions.newAnnouncement') }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="scope-banner">
          <div class="scope-icon"><RadioTower :size="20" /></div>
          <div class="scope-copy">
            <span class="eyebrow">{{ t('scope.eyebrow') }}</span>
            <strong>{{ t('scope.title') }}</strong>
            <p>{{ t('scope.description') }}</p>
          </div>
          <span class="authority-badge">
            <ShieldCheck :size="14" />
            {{ t('scope.authorized') }}
          </span>
        </section>

        <section class="summary-grid" :aria-label="t('summary.aria')">
          <article class="summary-card">
            <span class="summary-icon tone-green">
              <Radio :size="19" />
            </span>
            <div>
              <span class="summary-label">{{ t('summary.active') }}</span>
              <span v-if="initialLoading" class="skeleton summary-value-skeleton"></span>
              <strong v-else>{{ formatCount(summary.active) }}</strong>
              <small>{{ t('summary.activeHelp') }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-blue">
              <Archive :size="19" />
            </span>
            <div>
              <span class="summary-label">{{ t('summary.archived') }}</span>
              <span v-if="initialLoading" class="skeleton summary-value-skeleton"></span>
              <strong v-else>{{ formatCount(summary.archived) }}</strong>
              <small>{{ t('summary.archivedHelp') }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-red">
              <Siren :size="19" />
            </span>
            <div>
              <span class="summary-label">{{ t('summary.urgent') }}</span>
              <span v-if="initialLoading" class="skeleton summary-value-skeleton"></span>
              <strong v-else>{{ formatCount(summary.urgent) }}</strong>
              <small>{{ t('summary.urgentHelp') }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-rose">
              <Heart :size="19" />
            </span>
            <div>
              <span class="summary-label">{{ t('summary.likes') }}</span>
              <span v-if="initialLoading" class="skeleton summary-value-skeleton"></span>
              <strong v-else>{{ formatCount(summary.total_likes) }}</strong>
              <small>{{ t('summary.likesHelp') }}</small>
            </div>
          </article>
        </section>

        <section class="feed-shell">
          <header class="feed-shell-header">
            <div>
              <span class="eyebrow">{{ t('feed.eyebrow') }}</span>
              <h2>{{ t('feed.title') }}</h2>
              <p>{{ t('feed.subtitle') }}</p>
            </div>
            <span class="result-pill" v-if="!initialLoading">
              {{ meta.total }} {{ meta.total === 1 ? t('feed.post') : t('feed.posts') }}
            </span>
            <span v-else class="skeleton result-skeleton"></span>
          </header>

          <form class="filter-panel" @submit.prevent="applyFilters">
            <label class="search-field">
              <Search :size="16" />
              <input
                v-model.trim="draftFilters.search"
                type="search"
                :placeholder="t('filters.searchPlaceholder')"
              />
            </label>

            <label class="select-field">
              <span>{{ t('filters.status') }}</span>
              <select v-model="draftFilters.status">
                <option value="">{{ t('filters.allStatuses') }}</option>
                <option value="active">{{ t('status.active') }}</option>
                <option value="archived">{{ t('status.archived') }}</option>
              </select>
            </label>

            <label class="select-field">
              <span>{{ t('filters.priority') }}</span>
              <select v-model="draftFilters.priority">
                <option value="">{{ t('filters.allPriorities') }}</option>
                <option value="general">{{ t('priority.general') }}</option>
                <option value="important">{{ t('priority.important') }}</option>
                <option value="urgent">{{ t('priority.urgent') }}</option>
              </select>
            </label>

            <label class="select-field">
              <span>{{ t('filters.sort') }}</span>
              <select v-model="draftFilters.sort">
                <option value="newest">{{ t('sort.newest') }}</option>
                <option value="most_liked">{{ t('sort.mostLiked') }}</option>
                <option value="most_commented">{{ t('sort.mostCommented') }}</option>
              </select>
            </label>

            <div class="filter-actions">
              <button class="filter-btn ghost" type="button" :disabled="loading || !hasAnyFilter" @click="resetFilters">
                <RotateCcw :size="15" />
                {{ t('actions.reset') }}
              </button>
              <button class="filter-btn primary" type="submit" :disabled="loading">
                <SlidersHorizontal :size="15" />
                {{ t('actions.apply') }}
              </button>
            </div>
          </form>

          <div v-if="filtersDirty" class="filter-notice">
            <CircleAlert :size="15" />
            <span>{{ t('filters.unapplied') }}</span>
          </div>

          <div v-if="initialLoading" class="feed-grid skeleton-feed" aria-label="Loading announcements">
            <article v-for="n in 4" :key="n" class="announcement-card skeleton-card">
              <div class="skeleton-card-head">
                <span class="skeleton skeleton-avatar"></span>
                <div>
                  <span class="skeleton skeleton-line medium"></span>
                  <span class="skeleton skeleton-line small"></span>
                </div>
              </div>
              <span class="skeleton skeleton-line wide"></span>
              <span class="skeleton skeleton-line wide"></span>
              <span class="skeleton skeleton-line short"></span>
              <span class="skeleton skeleton-image"></span>
            </article>
          </div>

          <div v-else-if="loadError && !announcements.length" class="state-card error-state">
            <span class="state-icon"><WifiOff :size="24" /></span>
            <div>
              <h3>{{ t('states.loadFailed') }}</h3>
              <p>{{ loadError }}</p>
            </div>
            <button class="filter-btn primary" type="button" @click="loadAnnouncements({ skeleton: true })">
              <RefreshCw :size="15" />{{ t('actions.retry') }}
            </button>
          </div>

          <div v-else-if="!announcements.length" class="state-card empty-state">
            <span class="state-icon"><Megaphone :size="26" /></span>
            <div>
              <h3>{{ t('states.emptyTitle') }}</h3>
              <p>{{ hasAppliedFilter ? t('states.emptyFiltered') : t('states.emptyDefault') }}</p>
            </div>
            <button v-if="!hasAppliedFilter" class="filter-btn primary" type="button" @click="openComposer()">
              <Plus :size="15" />{{ t('actions.newAnnouncement') }}
            </button>
          </div>

          <div v-else class="feed-grid" :class="{ refreshing: loading }">
            <article
              v-for="announcement in announcements"
              :key="announcement.id"
              class="announcement-card"
              :class="[`priority-${announcement.priority}`, { archived: announcement.status === 'archived' }]"
            >
              <header class="announcement-head post-style-head">
                <div class="author-block">
                  <span class="official-avatar"><ShieldCheck :size="19" /></span>
                  <div class="author-copy">
                    <div class="author-line">
                      <strong>{{ announcement.author?.name || t('feed.defaultAuthor') }}</strong>
                      <span class="official-badge">
                        <BadgeCheck :size="13" />
                        {{ t('feed.official') }}
                      </span>
                    </div>
                    <p class="post-meta">
                      <span class="meta-item">
                        <Clock3 :size="12" />
                        <time :datetime="announcement.created_at">{{ formatDateTime(announcement.created_at) }}</time>
                      </span>
                    </p>
                  </div>
                </div>

                <span class="status-pill" :class="announcement.status">
                  <CircleDot :size="11" />
                  {{ statusLabel(announcement.status) }}
                </span>
              </header>

              <div class="announcement-body post-style-body">
                <div class="title-row post-title-row">
                  <h3>{{ announcement.title || t('feed.defaultTitle') }}</h3>
                  <span class="priority-pill" :class="announcement.priority">
                    <component :is="priorityIcon(announcement.priority)" :size="13" />
                    {{ priorityLabel(announcement.priority) }}
                  </span>
                </div>

                <p class="announcement-content">{{ announcement.content }}</p>

                <div
                  v-if="announcement.image && !brokenImages[announcement.id]"
                  class="announcement-image"
                  :class="{ 'is-loading': !loadedImages[announcement.id] }"
                >
                  <img
                    :src="announcement.image"
                    :alt="announcement.title || t('feed.imageAlt')"
                    loading="lazy"
                    @load="loadedImages[announcement.id] = true"
                    @error="markImageBroken(announcement.id)"
                  />
                  <span v-if="!loadedImages[announcement.id]" class="skeleton image-skeleton"></span>
                </div>

                <div v-else-if="announcement.image && brokenImages[announcement.id]" class="image-error">
                  <ImageOff :size="20" />
                  <div>
                    <strong>{{ t('feed.imageFailed') }}</strong>
                    <span>{{ t('feed.imageFailedHelp') }}</span>
                  </div>
                </div>
              </div>

              <div class="engagement-summary">
                <span class="engagement-item likes">
                  <span class="engagement-icon"><Heart :size="13" fill="currentColor" /></span>
                  <strong>{{ announcement.likes }}</strong>
                  <span>{{ t('feed.likes') }}</span>
                </span>
                <button class="engagement-item comments" type="button" @click="openAdminComments(announcement)">
                  <span class="engagement-icon"><MessageCircle :size="13" /></span>
                  <strong>{{ commentCount(announcement) }}</strong>
                  <span>{{ t('feed.comments') }}</span>
                </button>
              </div>

              <footer class="management-bar" :aria-label="t('actions.postManagement')">
                <button class="management-action" type="button" :title="t('actions.edit')" @click="openComposer(announcement)">
                  <Pencil :size="18" />
                  <span>{{ t('actions.editShort') }}</span>
                </button>

                <button
                  class="management-action"
                  type="button"
                  :title="announcement.status === 'active' ? t('actions.archive') : t('actions.activate')"
                  @click="askToggle(announcement)"
                >
                  <Archive v-if="announcement.status === 'active'" :size="18" />
                  <ArchiveRestore v-else :size="18" />
                  <span>{{ announcement.status === 'active' ? t('actions.archiveShort') : t('actions.activateShort') }}</span>
                </button>

                <button class="management-action" type="button" :title="t('actions.manageComments')" @click="openAdminComments(announcement)">
                  <MessagesSquare :size="18" />
                  <span>{{ t('actions.commentsShort') }}</span>
                </button>

                <button class="management-action danger-action" type="button" :title="t('actions.delete')" @click="askDelete(announcement)">
                  <Trash2 :size="18" />
                  <span>{{ t('actions.deleteShort') }}</span>
                </button>
              </footer>
            </article>
          </div>

          <footer v-if="!initialLoading && meta.total > 0" class="pagination-bar">
            <div>
              <strong>{{ t('pagination.page') }} {{ meta.current_page }} {{ t('pagination.of') }} {{ meta.last_page }}</strong>
              <span>{{ meta.total }} {{ t('pagination.total') }}</span>
            </div>
            <div class="pagination-actions">
              <label>
                <span>{{ t('pagination.perPage') }}</span>
                <select v-model.number="draftFilters.per_page" @change="applyFilters">
                  <option :value="8">8</option>
                  <option :value="12">12</option>
                  <option :value="24">24</option>
                  <option :value="48">48</option>
                </select>
              </label>
              <button class="page-btn" type="button" :disabled="meta.current_page <= 1 || loading" @click="goToPage(meta.current_page - 1)">
                <ChevronLeft :size="15" />{{ t('pagination.previous') }}
              </button>
              <button class="page-btn" type="button" :disabled="meta.current_page >= meta.last_page || loading" @click="goToPage(meta.current_page + 1)">
                {{ t('pagination.next') }}<ChevronRight :size="15" />
              </button>
            </div>
          </footer>
        </section>
      </main>

      <AnnouncementComposerModal
        v-model:open="composerOpen"
        :announcement="editingAnnouncement"
        :saving="saving"
        @save="saveAnnouncementFromModal"
      />

      <AnnouncementCommentsModal
        v-model:open="commentsOpen"
        :announcement="selectedAnnouncement"
        mode="admin"
        :loading="commentsLoading"
        :reply-pending="replyPending"
        :like-pending="commentLikePending"
        @submit-reply="submitAdminReply"
        @toggle-comment-like="toggleAdminCommentLike"
      />

      <ConfirmationModal
        v-model="confirmation.open"
        :variant="confirmation.kind === 'delete' ? 'danger' : 'primary'"
        :title="confirmationTitle"
        :description="confirmationDescription"
        :confirmText="confirmationConfirmText"
        :cancelText="t('actions.cancel')"
        :loading="confirmation.loading"
        @confirm="performConfirmedAction"
      />

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
        :autoCloseMs="notice.autoCloseMs"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  Archive,
  ArchiveRestore,
  BadgeCheck,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  CircleDot,
  Clock3,
  Heart,
  ImageOff,
  Megaphone,
  MessageCircle,
  MessagesSquare,
  Pencil,
  Plus,
  Radio,
  RadioTower,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  Siren,
  SlidersHorizontal,
  Trash2,
  TriangleAlert,
  WifiOff,
} from "lucide-vue-next";
import AnnouncementCommentsModal from "../components/AnnouncementCommentsModal.vue";
import AnnouncementComposerModal from "../components/AnnouncementComposerModal.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { AnnouncementService } from "../services/announcements.js";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "page.title": "Announcements",
    "actions.refresh": "Refresh",
    "actions.newAnnouncement": "New Announcement",
    "actions.apply": "Apply",
    "actions.reset": "Reset",
    "actions.retry": "Retry",
    "actions.edit": "Edit announcement",
    "actions.archive": "Archive announcement",
    "actions.activate": "Activate announcement",
    "actions.delete": "Delete announcement",
    "actions.manageComments": "Manage comments",
    "actions.postManagement": "Announcement management actions",
    "actions.editShort": "Edit",
    "actions.archiveShort": "Archive",
    "actions.activateShort": "Activate",
    "actions.commentsShort": "Comments",
    "actions.deleteShort": "Delete",
    "actions.cancel": "Cancel",
    "scope.eyebrow": "Official public communication",
    "scope.title": "Citizen-facing BFP announcements",
    "scope.description": "Publish advisories, drills, service updates, prevention notices, and urgent safety information from your authorized BFP scope.",
    "scope.authorized": "Publishing access",
    "summary.active": "Active",
    "summary.activeHelp": "Visible to citizens",
    "summary.archived": "Archived",
    "summary.archivedHelp": "Hidden from public feed",
    "summary.urgent": "Urgent",
    "summary.urgentHelp": "High-attention notices",
    "summary.likes": "Total likes",
    "summary.likesHelp": "Citizen engagement",
    "summary.aria": "Announcement summary",
    "feed.eyebrow": "Publishing register",
    "feed.title": "Official announcement feed",
    "feed.subtitle": "Review, publish, archive, and manage citizen engagement from one place.",
    "feed.post": "post",
    "feed.posts": "posts",
    "feed.defaultTitle": "BFP Announcement",
    "feed.defaultAuthor": "BFP Administrator",
    "feed.official": "Official",
    "feed.imageAlt": "BFP announcement photo",
    "feed.imageFailed": "Photo could not be displayed",
    "feed.imageFailedHelp": "The announcement remains available without the image.",
    "feed.likes": "likes",
    "feed.comments": "comments",
    "filters.searchPlaceholder": "Search title or announcement content...",
    "filters.status": "Status",
    "filters.priority": "Priority",
    "filters.sort": "Sort",
    "filters.allStatuses": "All statuses",
    "filters.allPriorities": "All priorities",
    "filters.unapplied": "Filter changes are not applied yet.",
    "status.active": "Active",
    "status.archived": "Archived",
    "priority.general": "General",
    "priority.important": "Important",
    "priority.urgent": "Urgent",
    "sort.newest": "Newest first",
    "sort.mostLiked": "Most liked",
    "sort.mostCommented": "Most commented",
    "states.loadFailed": "Unable to load announcements",
    "states.emptyTitle": "No announcements found",
    "states.emptyFiltered": "No announcement matches the current filters.",
    "states.emptyDefault": "Create the first official announcement for your authorized scope.",
    "pagination.page": "Page",
    "pagination.of": "of",
    "pagination.total": "announcements",
    "pagination.perPage": "Per page",
    "pagination.previous": "Previous",
    "pagination.next": "Next",
    "confirm.deleteTitle": "Delete announcement?",
    "confirm.deleteDescription": "This permanently removes the announcement, its comments, likes, and stored photo. This action cannot be undone.",
    "confirm.archiveTitle": "Archive announcement?",
    "confirm.archiveDescription": "Citizens will no longer see this announcement until it is activated again.",
    "confirm.activateTitle": "Activate announcement?",
    "confirm.activateDescription": "This announcement will become visible to citizens immediately.",
    "confirm.delete": "Delete",
    "confirm.archive": "Archive",
    "confirm.activate": "Activate",
    "notice.loadFailed": "The announcement feed could not be loaded.",
    "notice.updatedTitle": "Announcement updated",
    "notice.updated": "The changes are now saved.",
    "notice.publishedTitle": "Announcement published",
    "notice.published": "Citizens can now see this announcement.",
    "notice.archivedTitle": "Announcement saved",
    "notice.archived": "The announcement was saved as archived.",
    "notice.saveFailedTitle": "Unable to save announcement",
    "notice.saveFailed": "Please review the announcement and try again.",
    "notice.commentsFailedTitle": "Unable to load comments",
    "notice.commentsFailed": "The citizen discussion could not be loaded.",
    "notice.replyPostedTitle": "Reply posted",
    "notice.replyPosted": "Your official BFP reply is now visible.",
    "notice.replyFailedTitle": "Unable to post reply",
    "notice.replyFailed": "Please try sending the reply again.",
    "notice.likeFailedTitle": "Unable to update comment",
    "notice.likeFailed": "The comment reaction could not be updated.",
    "notice.deletedTitle": "Announcement deleted",
    "notice.deleted": "The announcement was removed.",
    "notice.statusUpdatedTitle": "Announcement status updated",
    "notice.statusUpdated": "The announcement visibility was updated.",
    "notice.actionFailedTitle": "Unable to update announcement",
    "notice.actionFailed": "Please try the action again.",
  },
  fil: {
    "page.title": "Mga Anunsyo",
    "actions.refresh": "I-refresh",
    "actions.newAnnouncement": "Bagong Anunsyo",
    "actions.apply": "I-apply",
    "actions.reset": "I-reset",
    "actions.retry": "Subukan muli",
    "actions.edit": "I-edit ang anunsyo",
    "actions.archive": "I-archive ang anunsyo",
    "actions.activate": "I-activate ang anunsyo",
    "actions.delete": "Burahin ang anunsyo",
    "actions.manageComments": "Pamahalaan ang comments",
    "actions.postManagement": "Mga action para pamahalaan ang announcement",
    "actions.editShort": "I-edit",
    "actions.archiveShort": "I-archive",
    "actions.activateShort": "I-activate",
    "actions.commentsShort": "Comments",
    "actions.deleteShort": "I-delete",
    "actions.cancel": "Kanselahin",
    "scope.eyebrow": "Opisyal na komunikasyon sa publiko",
    "scope.title": "Mga anunsyo ng BFP para sa mamamayan",
    "scope.description": "Mag-publish ng advisories, drills, service updates, prevention notices, at urgent safety information mula sa awtorisadong BFP scope.",
    "scope.authorized": "May publishing access",
    "summary.active": "Aktibo",
    "summary.activeHelp": "Nakikita ng mga mamamayan",
    "summary.archived": "Naka-archive",
    "summary.archivedHelp": "Nakatago sa public feed",
    "summary.urgent": "Urgent",
    "summary.urgentHelp": "Mga abisong kailangang mapansin",
    "summary.likes": "Kabuuang likes",
    "summary.likesHelp": "Citizen engagement",
    "summary.aria": "Buod ng mga anunsyo",
    "feed.eyebrow": "Publishing register",
    "feed.title": "Opisyal na announcement feed",
    "feed.subtitle": "Suriin, i-publish, i-archive, at pamahalaan ang citizen engagement sa iisang lugar.",
    "feed.post": "post",
    "feed.posts": "posts",
    "feed.defaultTitle": "Anunsyo ng BFP",
    "feed.defaultAuthor": "BFP Administrator",
    "feed.official": "Opisyal",
    "feed.imageAlt": "Larawan ng BFP announcement",
    "feed.imageFailed": "Hindi maipakita ang larawan",
    "feed.imageFailedHelp": "Available pa rin ang anunsyo kahit walang larawan.",
    "feed.likes": "likes",
    "feed.comments": "comments",
    "filters.searchPlaceholder": "Maghanap sa title o nilalaman...",
    "filters.status": "Status",
    "filters.priority": "Priority",
    "filters.sort": "Ayos",
    "filters.allStatuses": "Lahat ng status",
    "filters.allPriorities": "Lahat ng priority",
    "filters.unapplied": "Hindi pa naka-apply ang mga binagong filter.",
    "status.active": "Aktibo",
    "status.archived": "Naka-archive",
    "priority.general": "General",
    "priority.important": "Mahalaga",
    "priority.urgent": "Urgent",
    "sort.newest": "Pinakabago muna",
    "sort.mostLiked": "Pinakamaraming likes",
    "sort.mostCommented": "Pinakamaraming comments",
    "states.loadFailed": "Hindi ma-load ang mga anunsyo",
    "states.emptyTitle": "Walang nakitang anunsyo",
    "states.emptyFiltered": "Walang anunsyong tumutugma sa kasalukuyang filters.",
    "states.emptyDefault": "Gumawa ng unang opisyal na anunsyo para sa inyong authorized scope.",
    "pagination.page": "Pahina",
    "pagination.of": "ng",
    "pagination.total": "anunsyo",
    "pagination.perPage": "Bawat pahina",
    "pagination.previous": "Nakaraan",
    "pagination.next": "Susunod",
    "confirm.deleteTitle": "Burahin ang anunsyo?",
    "confirm.deleteDescription": "Permanenteng mabubura ang anunsyo, comments, likes, at naka-save na larawan. Hindi na ito maibabalik.",
    "confirm.archiveTitle": "I-archive ang anunsyo?",
    "confirm.archiveDescription": "Hindi na ito makikita ng mamamayan hangga't hindi muling ina-activate.",
    "confirm.activateTitle": "I-activate ang anunsyo?",
    "confirm.activateDescription": "Agad itong makikita ng mga mamamayan.",
    "confirm.delete": "Burahin",
    "confirm.archive": "I-archive",
    "confirm.activate": "I-activate",
    "notice.loadFailed": "Hindi ma-load ang announcement feed.",
    "notice.updatedTitle": "Na-update ang anunsyo",
    "notice.updated": "Naka-save na ang mga pagbabago.",
    "notice.publishedTitle": "Na-publish ang anunsyo",
    "notice.published": "Makikita na ito ng mga mamamayan.",
    "notice.archivedTitle": "Na-save ang anunsyo",
    "notice.archived": "Na-save ang anunsyo bilang archived.",
    "notice.saveFailedTitle": "Hindi ma-save ang anunsyo",
    "notice.saveFailed": "Suriin ang anunsyo at subukang muli.",
    "notice.commentsFailedTitle": "Hindi ma-load ang comments",
    "notice.commentsFailed": "Hindi ma-load ang citizen discussion.",
    "notice.replyPostedTitle": "Na-post ang reply",
    "notice.replyPosted": "Nakikita na ang opisyal na BFP reply.",
    "notice.replyFailedTitle": "Hindi ma-post ang reply",
    "notice.replyFailed": "Subukang ipadala muli ang reply.",
    "notice.likeFailedTitle": "Hindi ma-update ang comment",
    "notice.likeFailed": "Hindi ma-update ang reaction sa comment.",
    "notice.deletedTitle": "Nabura ang anunsyo",
    "notice.deleted": "Inalis na ang anunsyo.",
    "notice.statusUpdatedTitle": "Na-update ang status",
    "notice.statusUpdated": "Na-update ang visibility ng anunsyo.",
    "notice.actionFailedTitle": "Hindi ma-update ang anunsyo",
    "notice.actionFailed": "Subukang muli ang action.",
  },
};

const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);

function formatCount(value) {
  return Number(value || 0).toLocaleString(locale.value || "en-PH");
}


const announcements = ref([]);
const initialLoading = ref(true);
const loading = ref(false);
const saving = ref(false);
const loadError = ref("");
let requestId = 0;

const summary = reactive({ total: 0, active: 0, archived: 0, urgent: 0, total_likes: 0 });
const meta = reactive({ current_page: 1, last_page: 1, per_page: 12, total: 0 });

const defaultFilters = () => ({ search: "", status: "", priority: "", sort: "newest", per_page: 12 });
const draftFilters = reactive(defaultFilters());
const appliedFilters = reactive(defaultFilters());

const composerOpen = ref(false);
const editingAnnouncement = ref(null);
const commentsOpen = ref(false);
const commentsLoading = ref(false);
const selectedAnnouncement = ref(null);
const replyPending = reactive({});
const commentLikePending = reactive({});
const brokenImages = reactive({});
const loadedImages = reactive({});

const notice = reactive({ open: false, variant: "info", title: "", message: "", autoCloseMs: 3200 });
const confirmation = reactive({ open: false, kind: "", item: null, loading: false });

const filtersDirty = computed(() => JSON.stringify(draftFilters) !== JSON.stringify(appliedFilters));
const hasAnyFilter = computed(() => Boolean(draftFilters.search || draftFilters.status || draftFilters.priority || draftFilters.sort !== "newest" || draftFilters.per_page !== 12));
const hasAppliedFilter = computed(() => Boolean(appliedFilters.search || appliedFilters.status || appliedFilters.priority || appliedFilters.sort !== "newest"));

const confirmationTitle = computed(() => {
  if (confirmation.kind === "delete") return t("confirm.deleteTitle");
  return confirmation.item?.status === "active" ? t("confirm.archiveTitle") : t("confirm.activateTitle");
});
const confirmationDescription = computed(() => {
  if (confirmation.kind === "delete") return t("confirm.deleteDescription");
  return confirmation.item?.status === "active" ? t("confirm.archiveDescription") : t("confirm.activateDescription");
});
const confirmationConfirmText = computed(() => {
  if (confirmation.kind === "delete") return t("confirm.delete");
  return confirmation.item?.status === "active" ? t("confirm.archive") : t("confirm.activate");
});

function notify(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message, autoCloseMs: variant === "error" ? 0 : 3200 });
}

function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);
    if (first) return String(first);
  }
  return error?.response?.data?.message || error?.message || fallback;
}

function requestParams(page = meta.current_page || 1) {
  return {
    search: appliedFilters.search || undefined,
    status: appliedFilters.status || undefined,
    priority: appliedFilters.priority || undefined,
    sort: appliedFilters.sort || undefined,
    per_page: appliedFilters.per_page,
    page,
  };
}

async function loadAnnouncements({ skeleton = false, refresh = false, page = null } = {}) {
  const id = ++requestId;
  if (skeleton || initialLoading.value) initialLoading.value = true;
  else loading.value = true;
  loadError.value = "";

  try {
    const payload = await AnnouncementService.adminIndex(requestParams(page ?? meta.current_page));
    if (id !== requestId) return;

    announcements.value = payload.announcements || [];
    Object.assign(meta, payload.meta || { current_page: 1, last_page: 1, per_page: appliedFilters.per_page, total: announcements.value.length });
    if (payload.summary) Object.assign(summary, payload.summary);

    if (refresh) {
      Object.keys(brokenImages).forEach((key) => delete brokenImages[key]);
      Object.keys(loadedImages).forEach((key) => delete loadedImages[key]);
    }
  } catch (error) {
    if (id !== requestId) return;
    loadError.value = apiError(error, t("notice.loadFailed"));
    if (announcements.value.length) notify("error", t("states.loadFailed"), loadError.value);
  } finally {
    if (id === requestId) {
      initialLoading.value = false;
      loading.value = false;
    }
  }
}

function applyFilters() {
  Object.assign(appliedFilters, draftFilters);
  meta.current_page = 1;
  loadAnnouncements({ page: 1 });
}

function resetFilters() {
  Object.assign(draftFilters, defaultFilters());
  Object.assign(appliedFilters, defaultFilters());
  meta.current_page = 1;
  loadAnnouncements({ page: 1 });
}

function goToPage(page) {
  if (page < 1 || page > meta.last_page || page === meta.current_page) return;
  meta.current_page = page;
  loadAnnouncements({ page });
  window.scrollTo({ top: 0, behavior: reducedMotion.value ? "auto" : "smooth" });
}

function openComposer(announcement = null) {
  editingAnnouncement.value = announcement ? { ...announcement } : null;
  composerOpen.value = true;
}

function adjustSummary(previous, next) {
  if (!previous && next) {
    summary.total += 1;
    summary[next.status === "active" ? "active" : "archived"] += 1;
    if (next.priority === "urgent") summary.urgent += 1;
    summary.total_likes += Number(next.likes || 0);
    return;
  }
  if (previous && !next) {
    summary.total = Math.max(0, summary.total - 1);
    summary[previous.status === "active" ? "active" : "archived"] = Math.max(0, summary[previous.status === "active" ? "active" : "archived"] - 1);
    if (previous.priority === "urgent") summary.urgent = Math.max(0, summary.urgent - 1);
    summary.total_likes = Math.max(0, summary.total_likes - Number(previous.likes || 0));
    return;
  }
  if (!previous || !next) return;
  if (previous.status !== next.status) {
    summary[previous.status === "active" ? "active" : "archived"] = Math.max(0, summary[previous.status === "active" ? "active" : "archived"] - 1);
    summary[next.status === "active" ? "active" : "archived"] += 1;
  }
  if (previous.priority !== next.priority) {
    if (previous.priority === "urgent") summary.urgent = Math.max(0, summary.urgent - 1);
    if (next.priority === "urgent") summary.urgent += 1;
  }
  summary.total_likes = Math.max(0, summary.total_likes - Number(previous.likes || 0) + Number(next.likes || 0));
}

function itemMatchesApplied(item) {
  if (appliedFilters.status && item.status !== appliedFilters.status) return false;
  if (appliedFilters.priority && item.priority !== appliedFilters.priority) return false;
  if (appliedFilters.search) {
    const q = appliedFilters.search.toLowerCase();
    const text = `${item.title || ""} ${item.content || ""}`.toLowerCase();
    if (!text.includes(q)) return false;
  }
  return true;
}

function replaceLocal(previous, next) {
  adjustSummary(previous, next);
  const index = announcements.value.findIndex((item) => item.id === next.id);
  if (!itemMatchesApplied(next)) {
    if (index !== -1) {
      announcements.value.splice(index, 1);
      meta.total = Math.max(0, meta.total - 1);
    }
    return;
  }
  if (index !== -1) announcements.value[index] = next;
  else if (meta.current_page === 1) {
    announcements.value.unshift(next);
    if (announcements.value.length > meta.per_page) announcements.value.pop();
    meta.total += 1;
  }
}

async function saveAnnouncementFromModal({ id, form, status }) {
  if (saving.value) return;
  saving.value = true;
  try {
    if (id) {
      const previous = announcements.value.find((item) => item.id === id) || editingAnnouncement.value;
      const payload = await AnnouncementService.update(id, form);
      replaceLocal(previous, payload.announcement);
      if (selectedAnnouncement.value?.id === id) selectedAnnouncement.value = { ...selectedAnnouncement.value, ...payload.announcement };
      notify("success", t("notice.updatedTitle"), t("notice.updated"));
    } else {
      const payload = await AnnouncementService.create(form);
      adjustSummary(null, payload.announcement);
      if (itemMatchesApplied(payload.announcement)) {
        meta.total += 1;
        if (meta.current_page === 1) {
          announcements.value.unshift(payload.announcement);
          if (announcements.value.length > meta.per_page) announcements.value.pop();
        }
      }
      notify(
        "success",
        status === "active" ? t("notice.publishedTitle") : t("notice.archivedTitle"),
        status === "active" ? t("notice.published") : t("notice.archived"),
      );
    }
    composerOpen.value = false;
    editingAnnouncement.value = null;
  } catch (error) {
    notify("error", t("notice.saveFailedTitle"), apiError(error, t("notice.saveFailed")));
  } finally {
    saving.value = false;
  }
}

async function openAdminComments(announcement) {
  selectedAnnouncement.value = { ...announcement, comments: [] };
  commentsOpen.value = true;
  commentsLoading.value = true;
  try {
    const detailed = await AnnouncementService.adminDetail(announcement.id);
    if (detailed && selectedAnnouncement.value?.id === announcement.id) {
      selectedAnnouncement.value = detailed;
      const index = announcements.value.findIndex((item) => item.id === detailed.id);
      if (index !== -1) announcements.value[index] = { ...announcements.value[index], comments_count: detailed.comments_count };
    }
  } catch (error) {
    notify("error", t("notice.commentsFailedTitle"), apiError(error, t("notice.commentsFailed")));
  } finally {
    commentsLoading.value = false;
  }
}

async function submitAdminReply({ announcement, comment, text, done }) {
  if (!announcement?.id || !comment?.id) return;
  replyPending[comment.id] = true;
  try {
    const payload = await AnnouncementService.adminReply(announcement.id, comment.id, { text });
    if (payload.reply && selectedAnnouncement.value?.id === announcement.id) {
      const parent = selectedAnnouncement.value.comments?.find((item) => item.id === comment.id);
      if (parent) {
        parent.replies = Array.isArray(parent.replies) ? [...parent.replies, payload.reply] : [payload.reply];
        selectedAnnouncement.value.comments_count = Number(selectedAnnouncement.value.comments_count || 0) + 1;
        const row = announcements.value.find((item) => item.id === announcement.id);
        if (row) row.comments_count = Number(row.comments_count || 0) + 1;
      }
    }
    done?.();
    notify("success", t("notice.replyPostedTitle"), t("notice.replyPosted"));
  } catch (error) {
    notify("error", t("notice.replyFailedTitle"), apiError(error, t("notice.replyFailed")));
  } finally {
    delete replyPending[comment.id];
  }
}

async function toggleAdminCommentLike({ announcement, comment }) {
  if (!announcement?.id || !comment?.id || commentLikePending[comment.id]) return;
  commentLikePending[comment.id] = true;
  try {
    const payload = comment.liked
      ? await AnnouncementService.adminUnlikeComment(announcement.id, comment.id)
      : await AnnouncementService.adminLikeComment(announcement.id, comment.id);
    comment.liked = Boolean(payload.liked);
    comment.likes = Number(payload.likes || 0);
  } catch (error) {
    notify("error", t("notice.likeFailedTitle"), apiError(error, t("notice.likeFailed")));
  } finally {
    delete commentLikePending[comment.id];
  }
}

function askToggle(announcement) {
  Object.assign(confirmation, { open: true, kind: "toggle", item: announcement, loading: false });
}
function askDelete(announcement) {
  Object.assign(confirmation, { open: true, kind: "delete", item: announcement, loading: false });
}

async function performConfirmedAction({ close } = {}) {
  const item = confirmation.item;
  if (!item || confirmation.loading) return;
  confirmation.loading = true;
  try {
    if (confirmation.kind === "delete") {
      await AnnouncementService.delete(item.id);
      const index = announcements.value.findIndex((row) => row.id === item.id);
      if (index !== -1) announcements.value.splice(index, 1);
      adjustSummary(item, null);
      meta.total = Math.max(0, meta.total - 1);
      if (!announcements.value.length && meta.current_page > 1) {
        meta.current_page -= 1;
        await loadAnnouncements({ page: meta.current_page });
      }
      notify("success", t("notice.deletedTitle"), t("notice.deleted"));
    } else {
      const payload = await AnnouncementService.toggleStatus(item.id);
      replaceLocal(item, payload.announcement);
      notify("success", t("notice.statusUpdatedTitle"), payload.message || t("notice.statusUpdated"));
    }
    close?.();
    confirmation.open = false;
  } catch (error) {
    notify("error", t("notice.actionFailedTitle"), apiError(error, t("notice.actionFailed")));
  } finally {
    confirmation.loading = false;
    confirmation.item = null;
  }
}

function markImageBroken(id) {
  brokenImages[id] = true;
  loadedImages[id] = true;
}
function commentCount(announcement) {
  return Number(announcement?.comments_count || 0);
}
function priorityLabel(priority) {
  return t(`priority.${priority || "general"}`);
}
function priorityIcon(priority) {
  if (priority === "urgent") return Siren;
  if (priority === "important") return TriangleAlert;
  return Megaphone;
}
function statusLabel(status) {
  return t(`status.${status === "archived" ? "archived" : "active"}`);
}
function formatDateTime(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  const datePart = new Intl.DateTimeFormat(locale.value || "en-PH", {
    year: "numeric", month: "long", day: "numeric",
  }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value || "en-PH", {
    hour: "numeric", minute: "2-digit",
  }).format(date);
  return `${datePart}, ${timePart}`;
}

onMounted(() => loadAnnouncements({ skeleton: true, page: 1 }));
</script>

<style scoped>
.admin-page{min-height:100vh;background:var(--bg-primary);color:var(--text-primary)}
.page-content{width:min(1280px,100%);margin:0 auto;padding:1.2rem 1.4rem 2.5rem}
.header-action-btn,
.refresh-btn{font:inherit}
.refresh-btn{display:inline-flex;align-items:center;justify-content:center;gap:.38rem;min-height:2.35rem;padding:.5rem .68rem;border:1px solid var(--border-light);border-radius:.62rem;background:var(--bg-secondary);color:var(--text-primary);font-size:var(--bfp-font-label);font-weight:780;cursor:pointer}
.refresh-btn:hover:not(:disabled){border-color:rgba(255,68,68,.28);background:var(--bg-primary)}
.refresh-btn:disabled{opacity:.52;cursor:not-allowed}
.header-action-btn{display:inline-flex;min-height:36px;align-items:center;justify-content:center;gap:.38rem;padding:.45rem .68rem;border:1px solid var(--border-light);border-radius:9px;background:var(--bg-secondary);color:var(--text-primary);font-size:.75rem;font-weight:750;cursor:pointer;transition:border-color .16s ease,background .16s ease,color .16s ease,transform .16s ease}
.header-action-btn:hover:not(:disabled){transform:translateY(-1px)}
.header-action-btn.primary{border-color:#dc2626;background:#dc2626;color:#fff}
.header-action-btn.primary:hover:not(:disabled){background:#b91c1c;color:#fff}
.header-action-btn:disabled{opacity:.55;cursor:not-allowed}
.scope-banner{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.8rem;align-items:center;margin-bottom:.8rem;padding:.85rem .95rem;border:1px solid var(--border-light);border-left:3px solid #dc2626;border-radius:12px;background:var(--bg-secondary)}
.scope-icon{display:inline-flex;width:40px;height:40px;align-items:center;justify-content:center;border-radius:11px;background:rgba(220,38,38,.1);color:#dc2626}.scope-copy{min-width:0}.eyebrow{display:block;margin-bottom:.16rem;color:#dc2626;font-size:.64rem;font-weight:850;letter-spacing:.07em;text-transform:uppercase}.scope-copy strong{display:block;font-size:.9rem}.scope-copy p{margin:.16rem 0 0;color:var(--text-secondary);font-size:.73rem;line-height:1.45}.authority-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.38rem .55rem;border:1px solid rgba(22,163,74,.2);border-radius:999px;background:rgba(22,163,74,.08);color:#15803d;font-size:.68rem;font-weight:800;white-space:nowrap}
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:.65rem;margin-bottom:.9rem}
.summary-card{display:flex;min-width:0;align-items:center;gap:.65rem;padding:.8rem;border:1px solid var(--border-light);border-radius:.82rem;background:var(--bg-secondary);box-shadow:var(--shadow-sm)}
.summary-card>div{min-width:0}
.summary-icon{display:inline-flex;width:2.55rem;height:2.55rem;align-items:center;justify-content:center;flex-shrink:0;border-radius:.78rem}
.summary-label,.summary-card small{display:block;color:var(--text-tertiary)}
.summary-label{font-size:var(--bfp-font-label);font-weight:760}
.summary-card strong{display:block;margin-top:.1rem;color:var(--text-primary);font-size:var(--bfp-font-stat);line-height:1.08}
.summary-card small{margin-top:.12rem;font-size:var(--bfp-font-meta);line-height:1.35}
.summary-value-skeleton{width:2.8rem;height:1.55rem;margin-top:.15rem}
.tone-green{color:#16a34a;background:rgba(22,163,74,.09)}
.tone-blue{color:#2563eb;background:rgba(37,99,235,.09)}
.tone-red{color:#dc2626;background:rgba(220,38,38,.09)}
.tone-rose{color:#e11d48;background:rgba(225,29,72,.09)}
.feed-shell{overflow:hidden;border:1px solid var(--border-light);border-radius:14px;background:var(--bg-secondary)}.feed-shell-header{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;padding:.9rem 1rem;border-bottom:1px solid var(--border-light)}.feed-shell-header h2{margin:0;font-size:1rem}.feed-shell-header p{margin:.18rem 0 0;color:var(--text-secondary);font-size:.72rem}.result-pill{padding:.35rem .55rem;border-radius:999px;background:var(--bg-tertiary);color:var(--text-secondary);font-size:.68rem;font-weight:800}.result-skeleton{width:64px;height:25px;border-radius:999px}
.filter-panel{display:grid;grid-template-columns:minmax(230px,1.25fr) minmax(130px,.55fr) minmax(130px,.55fr) minmax(150px,.65fr) auto;gap:.5rem;align-items:end;padding:.72rem 1rem;border-bottom:1px solid var(--border-light);background:var(--bg-primary)}.search-field{display:flex;align-items:center;gap:.45rem;height:38px;padding:0 .65rem;border:1px solid var(--border-light);border-radius:9px;background:var(--bg-secondary);color:var(--text-tertiary)}.search-field input{width:100%;border:0;outline:0;background:transparent;color:var(--text-primary);font-size:.73rem}.select-field{display:flex;flex-direction:column;gap:.22rem}.select-field>span{color:var(--text-tertiary);font-size:.6rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.select-field select,.pagination-actions select{height:38px;border:1px solid var(--border-light);border-radius:9px;padding:0 .55rem;background:var(--bg-secondary);color:var(--text-primary);font-size:.7rem}.filter-actions{display:flex;gap:.38rem}.filter-btn,.page-btn,.comments-btn{display:inline-flex;align-items:center;justify-content:center;gap:.34rem;height:38px;padding:0 .65rem;border:1px solid var(--border-light);border-radius:9px;background:var(--bg-secondary);color:var(--text-primary);font-size:.7rem;font-weight:800;cursor:pointer}.filter-btn.primary{border-color:#dc2626;background:#dc2626;color:#fff}.filter-btn.ghost:hover,.page-btn:hover:not(:disabled),.comments-btn:hover{border-color:rgba(220,38,38,.3);color:#dc2626}.filter-btn:disabled,.page-btn:disabled{opacity:.5;cursor:not-allowed}.filter-notice{display:flex;align-items:center;gap:.4rem;padding:.5rem 1rem;border-bottom:1px solid rgba(202,138,4,.15);background:rgba(202,138,4,.07);color:#a16207;font-size:.68rem;font-weight:700}
.feed-grid{display:flex;flex-direction:column;padding:0;transition:opacity .15s ease}.feed-grid.refreshing{opacity:.58;pointer-events:none}.announcement-card{display:flex;min-width:0;flex-direction:column;overflow:hidden;border:0;border-bottom:1px solid var(--border-light);border-radius:0;background:var(--bg-secondary);box-shadow:inset 4px 0 transparent;transition:background .16s ease,box-shadow .16s ease}.announcement-card:last-child{border-bottom:0}.announcement-card.priority-important{box-shadow:inset 4px 0 #f59e0b}.announcement-card.priority-urgent{box-shadow:inset 4px 0 #dc2626}.announcement-card.archived{background:color-mix(in srgb,var(--bg-secondary) 94%,#64748b 6%)}.announcement-head{display:flex;align-items:center;justify-content:space-between;gap:.8rem;min-width:0;padding:.9rem 1rem .65rem}.author-block{display:flex;min-width:0;align-items:center;gap:.62rem}.official-avatar{display:inline-flex;width:40px;height:40px;align-items:center;justify-content:center;flex-shrink:0;border-radius:12px;background:rgba(220,38,38,.1);color:#dc2626;box-shadow:inset 0 0 0 1px rgba(220,38,38,.08)}.author-copy{min-width:0}.author-line{display:flex;align-items:center;gap:.42rem;flex-wrap:wrap}.author-line>strong{color:var(--text-primary);font-size:.78rem;line-height:1.25}.official-badge{display:inline-flex;align-items:center;gap:.2rem;padding:.2rem .38rem;border:1px solid rgba(37,99,235,.18);border-radius:999px;background:rgba(37,99,235,.08);color:#2563eb;font-size:.58rem;font-weight:850}.post-meta{display:flex;align-items:center;gap:.38rem;margin:.2rem 0 0!important;color:var(--text-tertiary);font-size:.63rem!important}.meta-item{display:inline-flex;align-items:center;gap:.25rem}.status-pill{display:inline-flex;align-items:center;gap:.25rem;flex-shrink:0;padding:.27rem .46rem;border:1px solid transparent;border-radius:999px;font-size:.59rem;font-weight:850;white-space:nowrap}.status-pill.active{border-color:rgba(22,163,74,.18);background:rgba(22,163,74,.09);color:#16a34a}.status-pill.archived{border-color:rgba(100,116,139,.18);background:rgba(100,116,139,.1);color:#64748b}
.announcement-body{padding:0 1rem .82rem}.post-title-row{display:flex;align-items:flex-start;justify-content:space-between;gap:.55rem;flex-wrap:wrap;margin-bottom:.45rem}.post-title-row h3{min-width:0;flex:1 1 280px;margin:0;color:var(--text-primary);font-size:.94rem;line-height:1.4;overflow-wrap:anywhere}.priority-pill{display:inline-flex;align-items:center;gap:.25rem;padding:.26rem .44rem;border:1px solid rgba(100,116,139,.2);border-radius:999px;background:rgba(100,116,139,.08);color:#64748b;font-size:.59rem;font-weight:850;white-space:nowrap}.priority-pill.important{border-color:rgba(245,158,11,.22);background:rgba(245,158,11,.1);color:#b45309}.priority-pill.urgent{border-color:rgba(239,68,68,.22);background:rgba(239,68,68,.09);color:#dc2626}.announcement-content{margin:0;color:var(--text-secondary);font-size:.76rem;line-height:1.62;white-space:pre-line;overflow-wrap:anywhere}.announcement-image{position:relative;display:grid;max-height:30rem;place-items:center;overflow:hidden;margin-top:.78rem;border:1px solid var(--border-light);border-radius:11px;background:var(--bg-primary)}.announcement-image img{display:block;width:100%;max-width:100%;max-height:30rem;object-fit:contain}.announcement-image.is-loading{min-height:12rem}.image-skeleton{position:absolute;inset:0}.image-error{display:flex;gap:.55rem;align-items:center;margin-top:.75rem;padding:.72rem;border:1px dashed rgba(234,88,12,.28);border-radius:10px;background:rgba(234,88,12,.05);color:#ea580c}.image-error strong,.image-error span{display:block}.image-error strong{font-size:.7rem;color:var(--text-primary)}.image-error span{margin-top:.08rem;color:var(--text-tertiary);font-size:.63rem}
.engagement-summary{display:flex;align-items:center;justify-content:space-between;gap:.7rem;padding:.22rem 1rem .58rem;color:var(--text-secondary);font-size:.64rem}.engagement-item{display:inline-flex;align-items:center;gap:.28rem;min-width:0}.engagement-item button{font:inherit}.engagement-item.comments{padding:0;border:0;background:transparent;color:inherit;cursor:pointer}.engagement-item.comments:hover{color:#2563eb}.engagement-icon{display:inline-flex;width:24px;height:24px;align-items:center;justify-content:center;border-radius:999px}.engagement-item.likes .engagement-icon{background:rgba(225,29,72,.09);color:#e11d48}.engagement-item.comments .engagement-icon{background:rgba(37,99,235,.09);color:#2563eb}.engagement-item strong{color:var(--text-primary);font-size:.68rem}
.management-bar{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.2rem;padding:.32rem .72rem;border-top:1px solid var(--border-light)}
.management-action{display:inline-flex;min-width:0;min-height:2.55rem;align-items:center;justify-content:center;gap:.38rem;padding:.4rem;border:0;border-radius:.58rem;background:transparent;color:var(--text-secondary);font:inherit;font-size:var(--bfp-font-label);font-weight:760;cursor:pointer;transition:background .15s ease,color .15s ease}
.management-action svg{display:block;flex-shrink:0;color:currentColor;stroke:currentColor}
.management-action:hover:not(:disabled){background:var(--bg-primary);color:var(--text-primary)}
.management-action.danger-action:hover:not(:disabled){color:#dc2626}
.management-action:disabled{opacity:.62;cursor:wait}
.state-card{display:flex;min-height:220px;align-items:center;justify-content:center;gap:.8rem;padding:2rem;text-align:left}.state-card .state-icon{display:inline-flex;width:48px;height:48px;align-items:center;justify-content:center;flex-shrink:0;border-radius:14px;background:var(--bg-tertiary);color:var(--text-tertiary)}.state-card h3{margin:0;font-size:.9rem}.state-card p{max-width:440px;margin:.2rem 0 0;color:var(--text-secondary);font-size:.72rem}.error-state .state-icon{background:rgba(220,38,38,.08);color:#dc2626}
.pagination-bar{display:flex;align-items:center;justify-content:space-between;gap:.8rem;padding:.7rem 1rem;border-top:1px solid var(--border-light);background:var(--bg-primary)}.pagination-bar>div:first-child strong,.pagination-bar>div:first-child span{display:block}.pagination-bar>div:first-child strong{font-size:.7rem}.pagination-bar>div:first-child span{margin-top:.08rem;color:var(--text-tertiary);font-size:.62rem}.pagination-actions{display:flex;align-items:center;gap:.4rem}.pagination-actions label{display:flex;align-items:center;gap:.3rem;color:var(--text-tertiary);font-size:.62rem}.pagination-actions select{height:34px}.page-btn{height:34px;padding:0 .55rem}
.skeleton{display:inline-block;background:linear-gradient(90deg,var(--bg-tertiary),var(--bg-secondary),var(--bg-tertiary));background-size:200% 100%;animation:shimmer 1.25s linear infinite}.skeleton-feed{pointer-events:none}.skeleton-card{padding:.8rem}.skeleton-card-head{display:flex;gap:.55rem;align-items:center;margin-bottom:.75rem}.skeleton-card-head>div{flex:1}.skeleton-avatar{width:34px;height:34px;border-radius:10px}.skeleton-line{display:block;height:10px;margin:.26rem 0;border-radius:5px}.skeleton-line.wide{width:100%}.skeleton-line.medium{width:58%}.skeleton-line.small{width:36%}.skeleton-line.short{width:44%}.skeleton-image{display:block;width:100%;height:150px;margin-top:.75rem;border-radius:10px}@keyframes shimmer{to{background-position:-200% 0}}.spinning{animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
.compact-ui .page-content{padding-top:.8rem}.compact-ui .scope-banner{padding:.58rem .65rem}.compact-ui .summary-card{padding:.7rem}.compact-ui .feed-shell-header,.compact-ui .filter-panel{padding-top:.58rem;padding-bottom:.58rem}.compact-ui .announcement-head,.compact-ui .announcement-body{padding:.58rem .62rem}.reduce-motion-ui *{scroll-behavior:auto!important;animation-duration:.001ms!important;transition-duration:.001ms!important}
@media(max-width:1080px){.filter-panel{grid-template-columns:minmax(220px,1fr) repeat(3,minmax(120px,.55fr))}.filter-actions{grid-column:1/-1;justify-content:flex-end}}
@media(max-width:820px){.page-content{padding:1rem}.filter-panel{grid-template-columns:1fr 1fr}.search-field{grid-column:1/-1}.filter-actions{grid-column:1/-1}.scope-banner{grid-template-columns:auto 1fr}.authority-badge{grid-column:1/-1;width:max-content;margin-left:48px}.management-action>span:last-child{font-size:.62rem}}
@media(max-width:560px){.page-content{padding:.75rem}.summary-grid{gap:.55rem}.summary-card{padding:.72rem}.summary-icon{width:2.35rem;height:2.35rem;border-radius:.72rem}.scope-banner{grid-template-columns:1fr}.scope-icon{display:none}.authority-badge{grid-column:auto;margin-left:0}.feed-shell-header{align-items:flex-start}.filter-panel{grid-template-columns:repeat(3,minmax(0,1fr));gap:.42rem}.search-field{grid-column:1/-1}.select-field{min-width:0}.select-field>span{font-size:.54rem}.select-field select{min-width:0;width:100%;padding:0 .35rem;font-size:.62rem}.filter-actions{grid-column:1/-1}.filter-actions>*{flex:1}.announcement-head{align-items:flex-start}.status-pill{margin-left:46px}.announcement-body{padding-left:.78rem;padding-right:.78rem}.engagement-summary{padding-left:.78rem;padding-right:.78rem}.management-bar{grid-template-columns:repeat(4,minmax(0,1fr));padding:.32rem .42rem}.management-action{min-height:2.55rem;gap:.24rem;padding:.34rem .12rem;font-size:.56rem}.management-action svg{width:16px;height:16px}.management-action>span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pagination-bar{align-items:flex-start;flex-direction:column}.pagination-actions{width:100%;flex-wrap:wrap}.pagination-actions label{width:100%;justify-content:space-between}.page-btn{flex:1}.header-action-btn span,.refresh-btn span{display:none}.header-action-btn,.refresh-btn{width:36px;padding:0}}
</style>
