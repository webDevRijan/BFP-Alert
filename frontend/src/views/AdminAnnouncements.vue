<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <PageHeaderBar
        title="Announcements"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="loading"
            @click="loadAnnouncements(false)"
          >
            <RefreshCw :size="17" :class="{ spinning: loading }" />
            <span>Refresh</span>
          </button>

          <button
            class="action-btn primary"
            type="button"
            @click="openComposer()"
          >
            <Plus :size="18" />
            <span>New Announcement</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="intro-card">
          <div>
            <p class="eyebrow">Official public communication</p>
            <h2>Post updates that citizens can immediately see</h2>
            <p>
              Publish fire-prevention notices, service updates, drills,
              advisories, and urgent public-safety announcements. Only BFP
              Administrators have publishing controls.
            </p>
          </div>

          <div class="authority-chip">
            <ShieldCheck :size="18" />
            BFP Administrator
          </div>
        </section>

        <section class="summary-grid">
          <article class="summary-card">
            <div class="summary-icon active"><Radio :size="20" /></div>
            <div>
              <span>Active</span>
              <strong v-if="!initialLoading">{{ activeCount }}</strong><span v-else class="skeleton summary-value-skeleton"></span>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon archived"><Archive :size="20" /></div>
            <div>
              <span>Archived</span>
              <strong v-if="!initialLoading">{{ archivedCount }}</strong><span v-else class="skeleton summary-value-skeleton"></span>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon urgent"><Siren :size="20" /></div>
            <div>
              <span>Urgent</span>
              <strong v-if="!initialLoading">{{ urgentCount }}</strong><span v-else class="skeleton summary-value-skeleton"></span>
            </div>
          </article>

          <article class="summary-card">
            <div class="summary-icon engagement"><Heart :size="20" /></div>
            <div>
              <span>Total likes</span>
              <strong v-if="!initialLoading">{{ totalLikes }}</strong><span v-else class="skeleton summary-value-skeleton"></span>
            </div>
          </article>
        </section>

        <section class="feed-section">
          <div class="feed-heading">
            <div>
              <h3>Announcement feed</h3>
              <p>Manage every announcement from one place.</p>
            </div>
            <span class="result-count">
              <template v-if="!initialLoading">
                {{ filteredAnnouncements.length }}
                {{ filteredAnnouncements.length === 1 ? "post" : "posts" }}
              </template>
              <span v-else class="skeleton result-count-skeleton"></span>
            </span>
          </div>

          <div class="filters">
            <label class="search-box">
              <Search :size="17" />
              <input
                v-model.trim="searchQuery"
                type="search"
                placeholder="Search announcements..."
              />
            </label>

            <select v-model="statusFilter" aria-label="Filter by status">
              <option value="all">All statuses</option>
              <option value="active">Active</option>
              <option value="archived">Archived</option>
            </select>

            <select v-model="priorityFilter" aria-label="Filter by priority">
              <option value="all">All priorities</option>
              <option value="general">General</option>
              <option value="important">Important</option>
              <option value="urgent">Urgent</option>
            </select>

            <select v-model="sortBy" aria-label="Sort announcements">
              <option value="newest">Newest first</option>
              <option value="most_liked">Most liked</option>
              <option value="most_commented">Most commented</option>
            </select>
          </div>

          <div v-if="initialLoading" class="feed skeleton-feed" aria-label="Loading announcements">
            <article v-for="n in 3" :key="`admin-announcement-skeleton-${n}`" class="post-card skeleton-post">
              <header class="post-header">
                <div class="post-author">
                  <div class="post-avatar"><ShieldCheck :size="19" /></div>
                  <div class="skeleton-author-copy">
                    <span class="skeleton post-title-skeleton"></span>
                    <span class="skeleton author-meta-skeleton"></span>
                  </div>
                </div>
              </header>
              <div class="post-body">
                <span class="skeleton content-skeleton"></span>
                <span class="skeleton content-skeleton"></span>
                <span class="skeleton content-skeleton short"></span>
              </div>
              <div class="post-actions skeleton-actions">
                <span class="skeleton action-skeleton"></span>
                <span class="skeleton action-skeleton"></span>
                <span class="skeleton action-skeleton"></span>
              </div>
            </article>
          </div>

          <div v-else-if="filteredAnnouncements.length === 0" class="empty-state">
            <div class="empty-icon"><Megaphone :size="30" /></div>
            <h3>No announcements found</h3>
            <p>
              {{
                hasFilters
                  ? "Try changing the search or filters."
                  : "Create your first official BFP announcement above."
              }}
            </p>
          </div>

          <div v-else class="feed">
            <article
              v-for="announcement in filteredAnnouncements"
              :key="announcement.id"
              class="post-card"
              :class="[
                `priority-${announcement.priority}`,
                { archived: announcement.status === 'archived' },
              ]"
            >
              <header class="post-header">
                <div class="post-author">
                  <div class="post-avatar">
                    <ShieldCheck :size="19" />
                  </div>
                  <div>
                    <div class="post-title-line">
                      <strong>
                        {{ announcement.title || "BFP Announcement" }}
                      </strong>
                      <span
                        class="priority-pill"
                        :class="`priority-${announcement.priority}`"
                      >
                        <component
                          :is="priorityIcon(announcement.priority)"
                          :size="13"
                        />
                        {{ priorityLabel(announcement.priority) }}
                      </span>
                      <span
                        class="status-pill"
                        :class="announcement.status"
                      >
                        {{ humanize(announcement.status) }}
                      </span>
                    </div>
                    <p>
                      <span>
                        {{ announcement.author?.name || "BFP Administrator" }}
                      </span>
                      <span>•</span>
                      <time :datetime="announcement.created_at">
                        {{ formatDateTime(announcement.created_at) }}
                      </time>
                    </p>
                  </div>
                </div>

                <div class="post-actions">
                  <button
                    class="icon-action"
                    type="button"
                    title="Edit announcement"
                    aria-label="Edit announcement"
                    @click="openComposer(announcement)"
                  >
                    <Pencil :size="16" />
                  </button>

                  <button
                    class="icon-action"
                    type="button"
                    :title="
                      announcement.status === 'active'
                        ? 'Archive announcement'
                        : 'Activate announcement'
                    "
                    @click="askToggle(announcement)"
                  >
                    <ArchiveRestore :size="16" />
                  </button>

                  <button
                    class="icon-action danger"
                    type="button"
                    title="Delete announcement"
                    aria-label="Delete announcement"
                    @click="askDelete(announcement)"
                  >
                    <Trash2 :size="16" />
                  </button>
                </div>
              </header>

              <div class="post-body">
                <p class="post-content">{{ announcement.content }}</p>

                <div
                  v-if="announcement.image && !brokenImages[announcement.id]"
                  class="post-image"
                  :class="{ 'is-loading': !loadedImages[announcement.id] }"
                >
                  <img
                    :src="announcement.image"
                    :alt="announcement.title || 'BFP announcement photo'"
                    loading="lazy"
                    @load="loadedImages[announcement.id] = true"
                    @error="brokenImages[announcement.id] = true; loadedImages[announcement.id] = true"
                  />
                  <div
                    v-if="!loadedImages[announcement.id]"
                    class="image-loading-overlay skeleton"
                    aria-hidden="true"
                  ></div>
                </div>

                <div
                  v-else-if="announcement.image && brokenImages[announcement.id]"
                  class="image-error"
                >
                  <ImageOff :size="22" />
                  <div>
                    <strong>Photo could not be displayed</strong>
                    <span>
                      Check the Laravel storage link if this is an older upload.
                    </span>
                  </div>
                </div>
              </div>

              <footer class="post-footer">
                <div class="engagement">
                  <span><Heart :size="16" /> {{ announcement.likes }} likes</span>
                  <button
                    type="button"
                    class="comments-toggle"
                    @click="openAdminComments(announcement)"
                  >
                    <MessageCircle :size="16" />
                    {{ commentCount(announcement) }} comments
                  </button>
                </div>

                <button
                  class="status-action"
                  type="button"
                  @click="askToggle(announcement)"
                >
                  <ArchiveRestore :size="16" />
                  {{
                    announcement.status === "active"
                      ? "Archive"
                      : "Activate"
                  }}
                </button>
              </footer>
</article>
          </div>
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
        cancelText="Cancel"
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
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
} from "vue";
import {
  Archive,
  ArchiveRestore,
  Heart,
  ImageOff,
  ImagePlus,
  LoaderCircle,
  Megaphone,
  MessageCircle,
  Pencil,
  Plus,
  Radio,
  RefreshCw,
  Search,
  Send,
  ShieldCheck,
  Siren,
  Trash2,
  TriangleAlert,
  User,
  X,
} from "lucide-vue-next";
import AnnouncementCommentsModal from "../components/AnnouncementCommentsModal.vue";
import AnnouncementComposerModal from "../components/AnnouncementComposerModal.vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useTheme } from "../composables/useTheme";
import { AnnouncementService } from "../services/announcements.js";

const { theme, toggleTheme } = useTheme();

const announcements = ref([]);
const initialLoading = ref(true);
const loading = ref(false);
const saving = ref(false);
const editingId = ref(null);
const selectedFile = ref(null);
const removeExistingImage = ref(false);
const previewObjectUrl = ref(null);
const composerRef = ref(null);
const titleInput = ref(null);
const fileInput = ref(null);
const openCommentsId = ref(null);
const composerOpen = ref(false);
const commentsOpen = ref(false);
const selectedAnnouncementId = ref(null);
const replyPending = reactive({});
const commentLikePending = reactive({});
const brokenImages = reactive({});
const loadedImages = reactive({});

const searchQuery = ref("");
const statusFilter = ref("all");
const priorityFilter = ref("all");
const sortBy = ref("newest");

const draft = reactive({
  title: "",
  content: "",
  status: "active",
  priority: "general",
  imagePreview: "",
});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  autoCloseMs: 3200,
});

const confirmation = reactive({
  open: false,
  kind: "",
  item: null,
});

const activeCount = computed(
  () => announcements.value.filter((item) => item.status === "active").length,
);
const archivedCount = computed(
  () =>
    announcements.value.filter((item) => item.status === "archived").length,
);
const urgentCount = computed(
  () => announcements.value.filter((item) => item.priority === "urgent").length,
);
const totalLikes = computed(() =>
  announcements.value.reduce(
    (total, item) => total + Number(item.likes || 0),
    0,
  ),
);

const canSave = computed(
  () => draft.content.trim().length > 0 && !saving.value,
);

const hasFilters = computed(
  () =>
    Boolean(searchQuery.value) ||
    statusFilter.value !== "all" ||
    priorityFilter.value !== "all" ||
    sortBy.value !== "newest",
);

const filteredAnnouncements = computed(() => {
  const query = searchQuery.value.toLowerCase();

  const filtered = announcements.value.filter((item) => {
    if (
      statusFilter.value !== "all" &&
      item.status !== statusFilter.value
    ) {
      return false;
    }

    if (
      priorityFilter.value !== "all" &&
      item.priority !== priorityFilter.value
    ) {
      return false;
    }

    if (query) {
      const text = `${item.title || ""} ${item.content || ""}`.toLowerCase();
      if (!text.includes(query)) return false;
    }

    return true;
  });

  if (sortBy.value === "most_liked") {
    return [...filtered].sort(
      (a, b) => Number(b.likes || 0) - Number(a.likes || 0),
    );
  }

  if (sortBy.value === "most_commented") {
    return [...filtered].sort(
      (a, b) => commentCount(b) - commentCount(a),
    );
  }

  return [...filtered].sort(
    (a, b) =>
      new Date(b.created_at).getTime() - new Date(a.created_at).getTime(),
  );
});

const editingAnnouncement = computed(() =>
  announcements.value.find(
    (announcement) => announcement.id === editingId.value,
  ) || null,
);

const selectedAnnouncement = computed(() =>
  announcements.value.find(
    (announcement) => announcement.id === selectedAnnouncementId.value,
  ) || null,
);

const confirmationTitle = computed(() => {
  if (confirmation.kind === "delete") return "Delete announcement?";
  if (confirmation.item?.status === "active") return "Archive announcement?";
  return "Activate announcement?";
});

const confirmationDescription = computed(() => {
  if (confirmation.kind === "delete") {
    return "This permanently removes the announcement, its comments, likes, and stored photo. This cannot be undone.";
  }

  if (confirmation.item?.status === "active") {
    return "Citizens will no longer see this announcement until it is activated again.";
  }

  return "This announcement will become visible to citizens immediately.";
});

const confirmationConfirmText = computed(() => {
  if (confirmation.kind === "delete") return "Delete";
  return confirmation.item?.status === "active" ? "Archive" : "Activate";
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
    autoCloseMs: variant === "error" ? 0 : 3200,
  });
}

function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);
    if (first) return String(first);
  }

  return (
    error?.response?.data?.message ||
    error?.message ||
    fallback
  );
}

async function loadAnnouncements(showSkeleton = false) {
  if (showSkeleton) initialLoading.value = true;
  else loading.value = true;

  try {
    const payload = await AnnouncementService.adminIndex();
    announcements.value = payload.announcements || [];
  } catch (error) {
    notify(
      "error",
      "Unable to load announcements",
      apiError(error, "The announcement feed could not be loaded."),
    );
  } finally {
    initialLoading.value = false;
    loading.value = false;
  }
}

async function focusComposer() {
  if (editingId.value) cancelEdit();
  await nextTick();
  composerRef.value?.scrollIntoView({
    behavior: "smooth",
    block: "start",
  });
  window.setTimeout(() => titleInput.value?.focus(), 300);
}

function revokePreviewUrl() {
  if (previewObjectUrl.value) {
    URL.revokeObjectURL(previewObjectUrl.value);
    previewObjectUrl.value = null;
  }
}

function handleImageSelected(event) {
  const file = event.target.files?.[0];
  if (!file) return;

  const allowed = ["image/jpeg", "image/png", "image/webp"];
  if (!allowed.includes(file.type)) {
    event.target.value = "";
    notify(
      "warning",
      "Unsupported photo",
      "Please choose a JPG, PNG, or WebP image.",
    );
    return;
  }

  if (file.size > 5 * 1024 * 1024) {
    event.target.value = "";
    notify(
      "warning",
      "Photo is too large",
      "Announcement photos must be 5 MB or smaller.",
    );
    return;
  }

  revokePreviewUrl();
  selectedFile.value = file;
  previewObjectUrl.value = URL.createObjectURL(file);
  draft.imagePreview = previewObjectUrl.value;
  removeExistingImage.value = false;
}

function removeDraftImage() {
  revokePreviewUrl();
  selectedFile.value = null;
  removeExistingImage.value = Boolean(
    editingId.value && draft.imagePreview,
  );
  draft.imagePreview = "";
  if (fileInput.value) fileInput.value.value = "";
}

function resetDraft() {
  revokePreviewUrl();
  editingId.value = null;
  selectedFile.value = null;
  removeExistingImage.value = false;
  Object.assign(draft, {
    title: "",
    content: "",
    status: "active",
    priority: "general",
    imagePreview: "",
  });

  if (fileInput.value) fileInput.value.value = "";
}

function beginEdit(announcement) {
  revokePreviewUrl();
  editingId.value = announcement.id;
  selectedFile.value = null;
  removeExistingImage.value = false;
  Object.assign(draft, {
    title: announcement.title || "",
    content: announcement.content || "",
    status: announcement.status || "active",
    priority: announcement.priority || "general",
    imagePreview: announcement.image || "",
  });

  nextTick(() => {
    composerRef.value?.scrollIntoView({
      behavior: "smooth",
      block: "start",
    });
    window.setTimeout(() => titleInput.value?.focus(), 300);
  });
}

function cancelEdit() {
  resetDraft();
}

async function saveAnnouncement() {
  if (!canSave.value) return;

  saving.value = true;

  try {
    const form = new FormData();
    form.append("title", draft.title.trim());
    form.append("content", draft.content.trim());
    form.append("status", draft.status);
    form.append("priority", draft.priority);

    if (selectedFile.value) {
      form.append("image", selectedFile.value);
    }

    if (removeExistingImage.value) {
      form.append("remove_image", "1");
    }

    if (editingId.value) {
      const payload = await AnnouncementService.update(
        editingId.value,
        form,
      );
      const updated = payload.announcement;
      const index = announcements.value.findIndex(
        (item) => item.id === updated.id,
      );
      if (index !== -1) {
        announcements.value[index] = updated;
      }

      notify(
        "success",
        "Announcement updated",
        "The changes are now saved.",
      );
    } else {
      const payload = await AnnouncementService.create(form);
      announcements.value.unshift(payload.announcement);

      notify(
        "success",
        draft.status === "active"
          ? "Announcement published"
          : "Announcement saved",
        draft.status === "active"
          ? "Citizens can now see this announcement."
          : "The announcement was saved as archived.",
      );
    }

    resetDraft();
  } catch (error) {
    notify(
      "error",
      "Unable to save announcement",
      apiError(error, "Please review the announcement and try again."),
    );
  } finally {
    saving.value = false;
  }
}

function openComposer(announcement = null) {
  editingId.value = announcement?.id || null;
  composerOpen.value = true;
}

async function saveAnnouncementFromModal({ id, form, status }) {
  if (saving.value) return;

  saving.value = true;

  try {
    if (id) {
      const payload = await AnnouncementService.update(id, form);
      replaceAnnouncement(payload.announcement);
      notify(
        "success",
        "Announcement updated",
        "The changes are now saved.",
      );
    } else {
      const payload = await AnnouncementService.create(form);
      announcements.value.unshift(payload.announcement);
      notify(
        "success",
        status === "active"
          ? "Announcement published"
          : "Announcement saved",
        status === "active"
          ? "Citizens can now see this announcement."
          : "The announcement was saved as archived.",
      );
    }

    composerOpen.value = false;
    editingId.value = null;
  } catch (error) {
    notify(
      "error",
      "Unable to save announcement",
      apiError(error, "Please review the announcement and try again."),
    );
  } finally {
    saving.value = false;
  }
}

function openAdminComments(announcement) {
  selectedAnnouncementId.value = announcement.id;
  commentsOpen.value = true;
}

async function submitAdminReply({
  announcement,
  comment,
  text,
  done,
}) {
  if (!announcement || !comment || replyPending[comment.id]) return;

  replyPending[comment.id] = true;

  try {
    const payload = await AnnouncementService.adminReply(
      announcement.id,
      comment.id,
      { text },
    );

    if (payload.reply) {
      if (!Array.isArray(comment.replies)) comment.replies = [];
      comment.replies.push(payload.reply);
      announcement.comments_count =
        Number(announcement.comments_count || 0) + 1;
    }

    done?.();

    notify(
      "success",
      "Reply posted",
      "Your official BFP reply is now visible to citizens.",
    );
  } catch (error) {
    notify(
      "error",
      "Unable to post reply",
      apiError(error, "The BFP reply could not be posted."),
    );
  } finally {
    replyPending[comment.id] = false;
  }
}

async function toggleAdminCommentLike({ announcement, comment }) {
  if (!announcement || !comment || commentLikePending[comment.id]) return;

  commentLikePending[comment.id] = true;

  try {
    const payload = comment.liked
      ? await AnnouncementService.adminUnlikeComment(
          announcement.id,
          comment.id,
        )
      : await AnnouncementService.adminLikeComment(
          announcement.id,
          comment.id,
        );

    comment.liked = Boolean(payload.liked);
    comment.likes = Number(payload.likes || 0);
  } catch (error) {
    notify(
      "error",
      "Unable to update comment like",
      apiError(error, "The citizen comment could not be updated."),
    );
  } finally {
    commentLikePending[comment.id] = false;
  }
}

function replaceAnnouncement(updated) {
  if (!updated) return;

  const index = announcements.value.findIndex(
    (announcement) => announcement.id === updated.id,
  );

  if (index !== -1) {
    announcements.value[index] = updated;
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

function askToggle(announcement) {
  Object.assign(confirmation, {
    open: true,
    kind: "toggle",
    item: announcement,
  });
}

function askDelete(announcement) {
  Object.assign(confirmation, {
    open: true,
    kind: "delete",
    item: announcement,
  });
}

async function performConfirmedAction() {
  const item = confirmation.item;
  const kind = confirmation.kind;

  if (!item) return;

  try {
    if (kind === "delete") {
      await AnnouncementService.delete(item.id);
      announcements.value = announcements.value.filter(
        (announcement) => announcement.id !== item.id,
      );

      if (editingId.value === item.id) resetDraft();

      notify(
        "success",
        "Announcement deleted",
        "The announcement and its stored photo were removed.",
      );
    } else {
      const payload = await AnnouncementService.toggleStatus(item.id);
      const updated = payload.announcement;
      const index = announcements.value.findIndex(
        (announcement) => announcement.id === updated.id,
      );

      if (index !== -1) {
        announcements.value[index] = updated;
      }

      notify(
        "success",
        updated.status === "active"
          ? "Announcement activated"
          : "Announcement archived",
        payload.message ||
          "The announcement visibility was updated.",
      );
    }
  } catch (error) {
    notify(
      "error",
      "Action failed",
      apiError(error, "The announcement could not be updated."),
    );
  } finally {
    confirmation.item = null;
    confirmation.kind = "";
  }
}

function toggleAdminComments(id) {
  openCommentsId.value =
    openCommentsId.value === id ? null : id;
}

function priorityLabel(priority) {
  if (priority === "urgent") return "Urgent";
  if (priority === "important") return "Important";
  return "General";
}

function priorityIcon(priority) {
  return priority === "urgent" ? Siren : priority === "important"
    ? TriangleAlert
    : Megaphone;
}

function humanize(value) {
  return String(value || "")
    .replace(/[_-]+/g, " ")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function formatDateTime(value) {
  if (!value) return "Time unavailable";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "Time unavailable";

  return date.toLocaleString("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "numeric",
    minute: "2-digit",
  });
}

function formatRelative(value) {
  if (!value) return "";
  const date = new Date(value);
  const diff = Date.now() - date.getTime();
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);

  if (minutes < 1) return "Just now";
  if (minutes < 60) return `${minutes}m ago`;
  if (hours < 24) return `${hours}h ago`;
  if (days < 7) return `${days}d ago`;
  return formatDateTime(value);
}

onMounted(() => loadAnnouncements(true));
onBeforeUnmount(revokePreviewUrl);
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.page-content {
  flex: 1 0 auto;
  width: min(1120px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.5rem;
}

.header-action {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.intro-card,
.summary-card,
.composer-card,
.feed-section {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: flex;
  justify-content: space-between;
  gap: 1.5rem;
  margin-bottom: 1rem;
  padding: 1.4rem;
  border-radius: 18px;
}

.eyebrow {
  margin: 0 0 0.4rem;
  color: #ef4444;
  font-size: 0.73rem;
  font-weight: 800;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}

.intro-card h2,
.composer-header h3,
.feed-heading h3 {
  margin: 0;
  color: var(--text-primary);
}

.intro-card p:not(.eyebrow),
.feed-heading p {
  margin: 0.45rem 0 0;
  color: var(--text-secondary);
  line-height: 1.6;
}

.authority-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  height: fit-content;
  flex-shrink: 0;
  padding: 0.58rem 0.8rem;
  border: 1px solid rgba(239, 68, 68, 0.22);
  border-radius: 999px;
  background: rgba(239, 68, 68, 0.08);
  color: #ef4444;
  font-size: 0.8rem;
  font-weight: 800;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.8rem;
  margin-bottom: 1rem;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
  padding: 0.95rem;
  border-radius: 15px;
}

.summary-card span {
  display: block;
  color: var(--text-secondary);
  font-size: 0.76rem;
  font-weight: 700;
}

.summary-card strong {
  display: block;
  margin-top: 0.1rem;
  font-size: 1.35rem;
}

.summary-icon,
.composer-avatar,
.post-avatar,
.comment-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.summary-icon {
  width: 40px;
  height: 40px;
  border-radius: 13px;
}

.summary-icon.active {
  color: #16a34a;
  background: rgba(34, 197, 94, 0.11);
}
.summary-icon.archived {
  color: #64748b;
  background: rgba(100, 116, 139, 0.12);
}
.summary-icon.urgent {
  color: #dc2626;
  background: rgba(239, 68, 68, 0.12);
}
.summary-icon.engagement {
  color: #db2777;
  background: rgba(219, 39, 119, 0.1);
}

.composer-card {
  margin-bottom: 1rem;
  padding: 1.25rem;
  border-radius: 18px;
  scroll-margin-top: 90px;
}

.composer-header {
  display: flex;
  gap: 0.8rem;
  align-items: center;
  margin-bottom: 1rem;
}

.composer-avatar,
.post-avatar {
  width: 42px;
  height: 42px;
  border: 1px solid rgba(239, 68, 68, 0.2);
  border-radius: 14px;
  background: rgba(239, 68, 68, 0.09);
  color: #ef4444;
}

.composer-form,
.field {
  display: flex;
  flex-direction: column;
}

.composer-form {
  gap: 0.9rem;
}

.field {
  gap: 0.4rem;
}

.field > span {
  color: var(--text-primary);
  font-size: 0.82rem;
  font-weight: 800;
}

.field > span small {
  color: var(--text-tertiary);
  font-weight: 600;
}

.field input,
.field textarea,
.field select,
.filters input,
.filters select {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.field input,
.field textarea,
.field select {
  width: 100%;
  border-radius: 11px;
  padding: 0.7rem 0.8rem;
}

.field textarea {
  resize: vertical;
  line-height: 1.55;
}

.character-count {
  align-self: flex-end;
  color: var(--text-tertiary);
  font-size: 0.72rem;
}

.composer-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
}

.photo-toolbar,
.composer-footer,
.feed-heading,
.post-header,
.post-footer,
.engagement,
.post-title-line,
.comment-meta {
  display: flex;
  align-items: center;
}

.photo-toolbar {
  gap: 0.7rem;
  flex-wrap: wrap;
}

.secondary-btn,
.publish-btn,
.status-action,
.comments-toggle,
.icon-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.42rem;
  cursor: pointer;
}

.secondary-btn {
  padding: 0.58rem 0.78rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-weight: 750;
}

.photo-help {
  color: var(--text-tertiary);
  font-size: 0.76rem;
}

.file-input {
  display: none;
}

.photo-preview {
  position: relative;
  overflow: hidden;
  margin-top: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  background: var(--bg-primary);
}

.photo-preview img {
  display: block;
  width: 100%;
  max-height: 480px;
  object-fit: contain;
}

.remove-photo {
  position: absolute;
  top: 0.7rem;
  right: 0.7rem;
  display: inline-flex;
  width: 36px;
  height: 36px;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(255,255,255,.25);
  border-radius: 999px;
  background: rgba(15,23,42,.72);
  color: #fff;
  cursor: pointer;
}

.composer-footer {
  justify-content: flex-end;
  gap: 0.65rem;
  padding-top: 0.2rem;
}

.publish-btn {
  padding: 0.68rem 0.9rem;
  border: 0;
  border-radius: 11px;
  background: #dc2626;
  color: #fff;
  font-weight: 800;
}

.publish-btn:disabled,
.secondary-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.feed-section {
  overflow: hidden;
  border-radius: 18px;
}

.feed-heading {
  justify-content: space-between;
  gap: 1rem;
  padding: 1.15rem 1.25rem;
  border-bottom: 1px solid var(--border-light);
}

.result-count {
  padding: 0.35rem 0.6rem;
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.75rem;
  font-weight: 750;
}

.filters {
  display: grid;
  grid-template-columns: minmax(220px, 1fr) repeat(3, auto);
  gap: 0.65rem;
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--border-light);
}

.search-box {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.search-box input {
  min-width: 0;
  border: 0;
  background: transparent;
  box-shadow: none;
}

.filters select {
  min-width: 135px;
  padding: 0.58rem 0.65rem;
  border-radius: 10px;
}

.feed {
  display: flex;
  flex-direction: column;
}

.post-card {
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.post-card:last-child {
  border-bottom: 0;
}

.post-card.archived {
  opacity: 0.72;
}

.post-card.priority-urgent {
  box-shadow: inset 4px 0 #dc2626;
}

.post-card.priority-important {
  box-shadow: inset 4px 0 #f59e0b;
}

.post-header {
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.25rem 0.8rem;
}

.post-author {
  display: flex;
  gap: 0.75rem;
  min-width: 0;
}

.post-title-line {
  gap: 0.45rem;
  flex-wrap: wrap;
}

.post-title-line > strong {
  overflow-wrap: anywhere;
}

.post-author p {
  display: flex;
  gap: 0.35rem;
  flex-wrap: wrap;
  margin: 0.35rem 0 0;
  color: var(--text-tertiary);
  font-size: 0.76rem;
}

.priority-pill,
.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.25rem 0.48rem;
  border-radius: 999px;
  font-size: 0.68rem;
  font-weight: 800;
}

.priority-pill.priority-general {
  color: #475569;
  background: rgba(100,116,139,.12);
}
.priority-pill.priority-important {
  color: #b45309;
  background: rgba(245,158,11,.13);
}
.priority-pill.priority-urgent {
  color: #dc2626;
  background: rgba(239,68,68,.12);
}
.status-pill.active {
  color: #15803d;
  background: rgba(34,197,94,.11);
}
.status-pill.archived {
  color: #64748b;
  background: rgba(100,116,139,.12);
}

.post-actions {
  display: flex;
  gap: 0.35rem;
}

.icon-action {
  width: 36px;
  height: 36px;
  padding: 0;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.icon-action:hover {
  border-color: rgba(239,68,68,.35);
  color: #ef4444;
}

.icon-action.danger:hover {
  background: rgba(220,38,38,.09);
  color: #dc2626;
}

.post-body {
  padding: 0 1.25rem 1rem;
}

.post-content {
  margin: 0;
  white-space: pre-line;
  color: var(--text-secondary);
  line-height: 1.65;
}

.post-image {
  overflow: hidden;
  margin-top: 0.9rem;
  border: 1px solid var(--border-light);
  border-radius: 14px;
  background: var(--bg-primary);
}

.post-image img {
  display: block;
  width: 100%;
  max-height: 620px;
  object-fit: contain;
}

.image-error {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  margin-top: 0.9rem;
  padding: 0.9rem;
  border: 1px dashed var(--border-color);
  border-radius: 12px;
  color: var(--text-secondary);
}

.image-error strong,
.image-error span {
  display: block;
}

.image-error span {
  margin-top: 0.15rem;
  font-size: 0.77rem;
  color: var(--text-tertiary);
}

.post-footer {
  justify-content: space-between;
  gap: 1rem;
  padding: 0.75rem 1.25rem;
  border-top: 1px solid var(--border-light);
}

.engagement {
  gap: 0.8rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: 0.8rem;
}

.engagement > span,
.comments-toggle {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
}

.comments-toggle,
.status-action {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text-secondary);
  font-size: 0.8rem;
}

.comments-toggle:hover,
.status-action:hover {
  color: #ef4444;
}

.admin-comments {
  padding: 0.8rem 1.25rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.comment {
  display: flex;
  gap: 0.65rem;
  padding: 0.6rem 0;
}

.comment + .comment {
  border-top: 1px solid var(--border-light);
}

.comment-avatar {
  width: 31px;
  height: 31px;
  border-radius: 10px;
  background: var(--bg-tertiary);
  color: var(--text-secondary);
}

.comment-meta {
  gap: 0.5rem;
  flex-wrap: wrap;
}

.comment-meta strong {
  font-size: 0.79rem;
}

.comment-meta span {
  color: var(--text-tertiary);
  font-size: 0.7rem;
}

.comment p {
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: 0.86rem;
}

.comment-empty {
  color: var(--text-secondary);
  font-size: 0.86rem;
}

.empty-state {
  display: flex;
  min-height: 280px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  text-align: center;
}

.empty-icon {
  display: inline-flex;
  width: 58px;
  height: 58px;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.8rem;
  border-radius: 18px;
  background: rgba(239,68,68,.09);
  color: #ef4444;
}

.empty-state h3 {
  margin: 0;
}

.empty-state p {
  margin: 0.4rem 0 0;
  color: var(--text-secondary);
}

@media (max-width: 920px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: 1fr 1fr;
  }

  .search-box {
    grid-column: 1 / -1;
  }
}

@media (max-width: 700px) {
  .page-content {
    padding: 1rem;
  }

  .intro-card,
  .post-header,
  .post-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .composer-options,
  .filters,
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .search-box {
    grid-column: auto;
  }

  .filters select {
    width: 100%;
  }

  .post-actions {
    align-self: flex-end;
  }

  .composer-footer {
    align-items: stretch;
    flex-direction: column-reverse;
  }

  .composer-footer button {
    width: 100%;
  }
}

/* Element-matched loading: static controls and labels remain visible. */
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
  background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.16), transparent);
  animation: skeleton-shimmer 1.2s infinite;
}
.summary-value-skeleton { width: 42px; height: 22px; margin-top: .22rem; }
.result-count-skeleton { width: 50px; height: 10px; }
.skeleton-post { pointer-events: none; }
.skeleton-author-copy { display: grid; gap: .35rem; min-width: 220px; }
.post-title-skeleton { width: min(310px, 55vw); height: 15px; }
.author-meta-skeleton { width: 145px; height: 9px; }
.content-skeleton { width: 100%; height: 10px; margin-top: .48rem; }
.content-skeleton.short { width: 63%; }
.skeleton-actions { pointer-events: none; }
.action-skeleton { width: 74px; height: 29px; border-radius: 8px; }
.post-image { position: relative; }
.post-image.is-loading { min-height: clamp(180px, 34vw, 300px); }
.image-loading-overlay { position: absolute; inset: 0; border-radius: inherit; }
@keyframes skeleton-shimmer { to { transform: translateX(100%); } }

</style>
