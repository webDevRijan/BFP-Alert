<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Announcements"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn primary"
            type="button"
            @click="openCreateModal"
          >
            <Plus
              class="btn-icon"
              :size="18"
              :stroke-width="2.2"
              :color="'currentColor'"
            />
            <span>New Announcement</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <div class="section-left">
            <h2>Announcement Feed</h2>
            <p class="section-subtitle">
              Post public advisories and updates for citizens — just like a
              social feed (caption + photo).
            </p>
          </div>

          <div class="section-right">
            <div class="search-wrap">
              <Search
                class="search-icon"
                :size="16"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
              <input
                v-model="searchQuery"
                class="search-input"
                type="text"
                placeholder="Search announcements…"
                aria-label="Search announcements"
              />
            </div>

            <select
              v-model="statusFilter"
              class="filter-select"
              aria-label="Filter by status"
            >
              <option value="all">All Status</option>
              <option value="active">Active</option>
              <option value="archived">Archived</option>
            </select>

            <select
              v-model="sortBy"
              class="filter-select"
              aria-label="Sort announcements"
              title="Sort"
            >
              <option value="newest">Newest</option>
              <option value="most_liked">Most liked</option>
              <option value="most_commented">Most commented</option>
            </select>
          </div>
        </div>

        <!-- Composer (Facebook-like) -->
        <div class="composer">
          <div class="composer-top">
            <div class="avatar">
              <Shield
                class="avatar-icon"
                :size="18"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
            </div>

            <div class="composer-fields">
              <input
                v-model="draftTitle"
                class="composer-title"
                type="text"
                placeholder="Announcement title (optional)"
                aria-label="Announcement title"
              />

              <textarea
                v-model="draftCaption"
                class="composer-caption"
                rows="3"
                placeholder="Write a caption… (e.g., Fire safety advisory, weather update, drill notice)"
                aria-label="Announcement caption"
              ></textarea>

              <div class="composer-actions">
                <div class="upload-wrap">
                  <button
                    class="chip-btn"
                    type="button"
                    @click="openImagePicker"
                  >
                    <ImagePlus
                      class="btn-icon"
                      :size="16"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                    Add photo
                  </button>

                  <input
                    ref="fileInput"
                    type="file"
                    accept="image/*"
                    class="file-input"
                    @change="onFileChange"
                  />
                </div>

                <div class="composer-right">
                  <select
                    v-model="draftStatus"
                    class="status-select"
                    aria-label="Announcement status"
                  >
                    <option value="active">Active</option>
                    <option value="archived">Archived</option>
                  </select>

                  <button
                    class="post-btn"
                    type="button"
                    @click="createAnnouncement"
                    :disabled="!canPost"
                  >
                    <Send
                      class="btn-icon"
                      :size="16"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                    Post
                  </button>
                </div>
              </div>

              <!-- Photo preview -->
              <div v-if="draftPhoto" class="photo-preview">
                <img :src="draftPhoto" alt="Selected announcement image" />
                <button
                  class="remove-photo"
                  type="button"
                  title="Remove photo"
                  @click="removeDraftPhoto"
                >
                  <X
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>
              </div>
            </div>
          </div>

          <div class="composer-hint">
            Tip: keep captions short and actionable (what happened, where, what
            citizens should do).
          </div>
        </div>

        <!-- Feed -->
        <div class="feed">
          <div v-for="a in filteredAnnouncements" :key="a.id" class="post-card">
            <div class="post-header">
              <div class="post-left">
                <div class="avatar">
                  <Megaphone
                    class="avatar-icon"
                    :size="18"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </div>
                <div class="post-meta">
                  <div class="post-title-row">
                    <h3 class="post-title">
                      {{ a.title || "BFP Announcement" }}
                    </h3>
                    <span class="status-badge" :class="a.status">
                      {{ formatStatus(a.status) }}
                    </span>
                  </div>

                  <p class="post-sub">
                    <Calendar
                      class="meta-icon"
                      :size="14"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                    <span>{{ formatDateTime(a.created_at) }}</span>
                    <span class="dot">•</span>
                    <Users
                      class="meta-icon"
                      :size="14"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                    <span>Visible to citizens</span>
                  </p>

                  <!-- ✅ Engagement summary (likes + comments) -->
                  <div class="engagement">
                    <span class="eng-pill" :title="`${a.likes || 0} likes`">
                      <Heart
                        class="eng-icon"
                        :size="14"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                      {{ a.likes || 0 }}
                    </span>

                    <span
                      class="eng-pill"
                      :title="`${(a.comments || []).length} comments`"
                    >
                      <MessageCircle
                        class="eng-icon"
                        :size="14"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                      {{ (a.comments || []).length }}
                    </span>

                    <button
                      class="mini-link"
                      type="button"
                      @click="openEngagementModal(a)"
                      :disabled="(a.comments || []).length === 0"
                      title="View comments"
                    >
                      View comments
                    </button>
                  </div>
                </div>
              </div>

              <div class="post-actions">
                <button
                  class="icon-btn"
                  type="button"
                  title="View"
                  aria-label="View announcement"
                  @click="viewAnnouncement(a)"
                >
                  <Eye
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>

                <button
                  class="icon-btn"
                  type="button"
                  title="Edit"
                  aria-label="Edit announcement"
                  @click="editAnnouncement(a)"
                >
                  <Pencil
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>

                <button
                  class="icon-btn"
                  type="button"
                  title="Archive / Activate"
                  aria-label="Toggle status"
                  @click="toggleAnnouncementStatus(a.id)"
                >
                  <Archive
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>

                <button
                  class="icon-btn delete"
                  type="button"
                  title="Delete"
                  aria-label="Delete announcement"
                  @click="deleteAnnouncement(a.id)"
                >
                  <Trash2
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>
              </div>
            </div>

            <p class="post-caption">{{ a.content }}</p>

            <div v-if="a.image" class="post-image">
              <img :src="a.image" :alt="a.title || 'Announcement image'" />
            </div>

            <div class="post-footer">
              <button
                class="mini-btn"
                type="button"
                @click="toggleAnnouncementStatus(a.id)"
              >
                <Archive
                  class="btn-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                {{ a.status === "active" ? "Archive" : "Activate" }}
              </button>

              <button
                class="mini-btn"
                type="button"
                @click="viewAnnouncement(a)"
              >
                <Eye
                  class="btn-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                Preview citizen view
              </button>

              <button
                class="mini-btn"
                type="button"
                @click="openEngagementModal(a)"
              >
                <MessageCircle
                  class="btn-icon"
                  :size="16"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                View engagement
              </button>
            </div>
          </div>

          <div v-if="filteredAnnouncements.length === 0" class="empty-state">
            <h3>No announcements found</h3>
            <p>Try changing the status filter or search keywords.</p>
          </div>
        </div>
      </div>

      <!-- Simple View Modal -->
      <div
        v-if="viewModalOpen"
        class="modal-overlay"
        @click.self="closeViewModal"
      >
        <div class="modal">
          <div class="modal-header">
            <div class="modal-title">
              <h3>{{ viewing?.title || "BFP Announcement" }}</h3>
              <span class="status-badge" :class="viewing?.status">
                {{ viewing ? formatStatus(viewing.status) : "" }}
              </span>
            </div>
            <button
              class="icon-btn"
              type="button"
              title="Close"
              aria-label="Close"
              @click="closeViewModal"
            >
              <X
                class="btn-icon"
                :size="16"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
            </button>
          </div>

          <div class="modal-body">
            <p class="modal-meta">
              {{ viewing ? formatDateTime(viewing.created_at) : "" }}
            </p>

            <!-- ✅ show likes + comments count in preview -->
            <div v-if="viewing" class="modal-engagement">
              <span class="eng-pill">
                <Heart
                  class="eng-icon"
                  :size="14"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                {{ viewing.likes || 0 }} likes
              </span>

              <span class="eng-pill">
                <MessageCircle
                  class="eng-icon"
                  :size="14"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                {{ (viewing.comments || []).length }} comments
              </span>
            </div>

            <p class="modal-caption">{{ viewing?.content }}</p>

            <div v-if="viewing?.image" class="modal-image">
              <img :src="viewing.image" alt="Announcement image" />
            </div>
          </div>

          <div class="modal-footer">
            <button class="mini-btn" type="button" @click="closeViewModal">
              Close
            </button>
          </div>
        </div>
      </div>
      <!-- /view modal -->

      <!-- ✅ Engagement modal (comments list + likes count) -->
      <div
        v-if="engagementOpen"
        class="modal-overlay"
        @click.self="closeEngagementModal"
      >
        <div class="modal">
          <div class="modal-header">
            <div class="modal-title">
              <h3>Engagement</h3>
              <span
                v-if="engagementItem"
                class="status-badge"
                :class="engagementItem.status"
              >
                {{ formatStatus(engagementItem.status) }}
              </span>
            </div>

            <button
              class="icon-btn"
              type="button"
              title="Close"
              aria-label="Close"
              @click="closeEngagementModal"
            >
              <X
                class="btn-icon"
                :size="16"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
            </button>
          </div>

          <div class="modal-body">
            <div v-if="engagementItem" class="engagement-summary">
              <div class="summary-title">
                <strong>{{
                  engagementItem.title || "BFP Announcement"
                }}</strong>
              </div>

              <div class="summary-row">
                <span class="eng-pill">
                  <Heart
                    class="eng-icon"
                    :size="14"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  {{ engagementItem.likes || 0 }} likes
                </span>

                <span class="eng-pill">
                  <MessageCircle
                    class="eng-icon"
                    :size="14"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  {{ (engagementItem.comments || []).length }} comments
                </span>
              </div>

              <p class="summary-caption">{{ engagementItem.content }}</p>
            </div>

            <div class="comments-block">
              <h4 class="comments-title">Comments</h4>

              <div
                v-if="
                  !engagementItem ||
                  (engagementItem.comments || []).length === 0
                "
                class="comments-empty"
              >
                No comments yet.
              </div>

              <div v-else class="comments-list">
                <div
                  v-for="c in sortedComments(engagementItem.comments)"
                  :key="c.id"
                  class="comment-item"
                >
                  <div class="comment-avatar">
                    <User
                      class="btn-icon"
                      :size="16"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                  </div>

                  <div class="comment-body">
                    <div class="comment-top">
                      <span class="comment-name">{{
                        c.name || "Citizen"
                      }}</span>
                      <span class="comment-time">{{
                        formatDateTime(c.created_at)
                      }}</span>
                    </div>
                    <p class="comment-text">{{ c.text }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button
              class="mini-btn"
              type="button"
              @click="closeEngagementModal"
            >
              Close
            </button>
          </div>
        </div>
      </div>
      <!-- /engagement modal -->
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";

/**
 * ✅ lucide-vue-next icons
 */
import {
  Plus,
  Search,
  Shield,
  Megaphone,
  Calendar,
  Users,
  ImagePlus,
  Send,
  Eye,
  Pencil,
  Trash2,
  Archive,
  X,
  Heart,
  MessageCircle,
  User,
} from "lucide-vue-next";

const theme = ref("light");
const statusFilter = ref("all");
const searchQuery = ref("");
const sortBy = ref("newest"); // newest | most_liked | most_commented

/* ✅ Hard-coded demo data (caption + photo like a feed) + engagement */
const announcements = ref([
  {
    id: 201,
    title: "Fire Safety Advisory",
    content:
      "Reminder: Don’t overload extension cords. Unplug appliances when not in use. Report smoke immediately via the app or hotline.",
    status: "active",
    created_at: "2026-02-16T09:05:00",
    image:
      "https://images.unsplash.com/photo-1519682577862-22b62b24e493?auto=format&fit=crop&w=1200&q=70",
    likes: 24,
    comments: [
      {
        id: 1,
        name: "Juan Dela Cruz",
        text: "Thanks BFP! Very helpful reminder.",
        created_at: "2026-02-16T10:10:00",
      },
      {
        id: 2,
        name: "Maria Santos",
        text: "Noted po. Will remind our family at home.",
        created_at: "2026-02-16T11:02:00",
      },
    ],
  },
  {
    id: 202,
    title: "Controlled Burn Notice",
    content:
      "A controlled vegetation burn will be conducted today 2:00–4:00 PM near the highway. Expect smoke; avoid the area if you have respiratory conditions.",
    status: "active",
    created_at: "2026-02-15T15:20:00",
    image:
      "https://images.unsplash.com/photo-1520975958225-0b161f8b6fb4?auto=format&fit=crop&w=1200&q=70",
    likes: 31,
    comments: [],
  },
  {
    id: 203,
    title: "Community Drill Announcement",
    content:
      "Barangay-wide fire drill on Friday, 9:00 AM. Please cooperate with marshals and follow evacuation routes. This helps improve response time.",
    status: "archived",
    created_at: "2026-02-13T08:10:00",
    image:
      "https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1200&q=70",
    likes: 12,
    comments: [
      {
        id: 3,
        name: "Pedro Reyes",
        text: "Saan po exactly ang assembly point sa barangay hall?",
        created_at: "2026-02-13T10:45:00",
      },
    ],
  },
]);

/* Composer state */
const draftTitle = ref("");
const draftCaption = ref("");
const draftStatus = ref("active");
const draftPhoto = ref(""); // dataURL preview
const fileInput = ref(null);

/* View modal */
const viewModalOpen = ref(false);
const viewing = ref(null);

/* Engagement modal */
const engagementOpen = ref(false);
const engagementItem = ref(null);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatStatus = (status) =>
  status.charAt(0).toUpperCase() + status.slice(1);

const formatDateTime = (date) => {
  const d = new Date(date);
  return d.toLocaleString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
};

const filteredAnnouncements = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();

  const base = announcements.value
    .filter((a) =>
      statusFilter.value === "all" ? true : a.status === statusFilter.value,
    )
    .filter((a) => {
      if (!q) return true;
      return (
        (a.title || "").toLowerCase().includes(q) ||
        (a.content || "").toLowerCase().includes(q)
      );
    });

  if (sortBy.value === "most_liked") {
    return [...base].sort((a, b) => (b.likes || 0) - (a.likes || 0));
  }

  if (sortBy.value === "most_commented") {
    return [...base].sort(
      (a, b) => (b.comments?.length || 0) - (a.comments?.length || 0),
    );
  }

  // newest default
  return [...base].sort(
    (a, b) => new Date(b.created_at) - new Date(a.created_at),
  );
});

const canPost = computed(() => {
  return draftCaption.value.trim().length > 0 || draftPhoto.value;
});

const openCreateModal = () => {
  // Composer is always visible; scroll to it.
  const el = document.querySelector(".composer");
  if (el) el.scrollIntoView({ behavior: "smooth", block: "start" });
};

const openImagePicker = () => {
  if (fileInput.value) fileInput.value.click();
};

const onFileChange = (e) => {
  const file = e.target.files?.[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = () => {
    draftPhoto.value = String(reader.result || "");
  };
  reader.readAsDataURL(file);
};

const removeDraftPhoto = () => {
  draftPhoto.value = "";
  if (fileInput.value) fileInput.value.value = "";
};

const createAnnouncement = () => {
  if (!canPost.value) return;

  const now = new Date();
  const newAnnouncement = {
    id: Math.floor(100000 + Math.random() * 900000),
    title: draftTitle.value.trim(),
    content: draftCaption.value.trim(),
    status: draftStatus.value,
    created_at: now.toISOString(),
    image: draftPhoto.value || "",
    likes: 0,
    comments: [],
  };

  announcements.value = [newAnnouncement, ...announcements.value];

  // Reset
  draftTitle.value = "";
  draftCaption.value = "";
  draftStatus.value = "active";
  removeDraftPhoto();
};

const viewAnnouncement = (a) => {
  viewing.value = a;
  viewModalOpen.value = true;
};

const closeViewModal = () => {
  viewModalOpen.value = false;
  viewing.value = null;
};

const openEngagementModal = (a) => {
  engagementItem.value = a;
  engagementOpen.value = true;
};

const closeEngagementModal = () => {
  engagementOpen.value = false;
  engagementItem.value = null;
};

const sortedComments = (comments = []) => {
  return [...comments].sort(
    (a, b) => new Date(b.created_at) - new Date(a.created_at),
  );
};

const editAnnouncement = (announcement) => {
  console.log("Edit announcement:", announcement);
  // TODO: open edit modal
};

const toggleAnnouncementStatus = (id) => {
  const idx = announcements.value.findIndex((a) => a.id === id);
  if (idx === -1) return;

  const current = announcements.value[idx];
  announcements.value[idx] = {
    ...current,
    status: current.status === "active" ? "archived" : "active",
  };
};

const deleteAnnouncement = (id) => {
  console.log("Delete announcement:", id);
  announcements.value = announcements.value.filter((a) => a.id !== id);

  // Close modals if they are showing the deleted item
  if (viewing.value?.id === id) closeViewModal();
  if (engagementItem.value?.id === id) closeEngagementModal();
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.page-content {
  flex: 1;
  padding: 2rem;
  max-width: 980px;
  width: 100%;
  margin: 0 auto;
}

/* Top section header */
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1rem;
}

.section-left h2 {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.55rem;
  letter-spacing: -0.02em;
}

.section-subtitle {
  margin: 0.4rem 0 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
  line-height: 1.4;
  max-width: 62ch;
}

.section-right {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.search-wrap {
  position: relative;
  min-width: 260px;
  flex: 1;
  max-width: 420px;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-tertiary);
  pointer-events: none;
}

.search-input {
  width: 100%;
  padding: 0.6rem 0.9rem 0.6rem 2.2rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.filter-select {
  padding: 0.6rem 0.9rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}

/* Composer */
.composer {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 18px;
  padding: 1rem 1rem 0.9rem;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
  margin: 0.75rem 0 1.25rem;
}

.composer-top {
  display: flex;
  gap: 0.85rem;
  align-items: flex-start;
}

.avatar {
  width: 40px;
  height: 40px;
  border-radius: 14px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.avatar-icon {
  color: #ff4444;
}

.composer-fields {
  flex: 1;
}

.composer-title {
  width: 100%;
  padding: 0.65rem 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
  color: var(--text-primary);
  margin-bottom: 0.6rem;
}

.composer-caption {
  width: 100%;
  padding: 0.7rem 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
  color: var(--text-primary);
  resize: vertical;
}

.composer-actions {
  margin-top: 0.75rem;
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
  align-items: center;
}

.upload-wrap {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.file-input {
  display: none;
}

.chip-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.55rem 0.8rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
  font-size: 0.9rem;
}

.chip-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
}

.composer-right {
  display: flex;
  gap: 0.6rem;
  align-items: center;
}

.status-select {
  padding: 0.55rem 0.8rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
  font-size: 0.9rem;
}

.post-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.55rem 0.95rem;
  border-radius: 999px;
  border: 1px solid #ff4444;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
  cursor: pointer;
  font-size: 0.9rem;
}

.post-btn:hover {
  background: #ff2222;
  color: white;
}

.post-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.photo-preview {
  position: relative;
  margin-top: 0.85rem;
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.photo-preview img {
  width: 100%;
  height: 280px;
  object-fit: cover;
  display: block;
}

.remove-photo {
  position: absolute;
  top: 0.65rem;
  right: 0.65rem;
  border-radius: 999px;
  padding: 0.45rem;
  background: rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: #fff;
  cursor: pointer;
}

.remove-photo:hover {
  background: rgba(0, 0, 0, 0.65);
}

.composer-hint {
  margin-top: 0.85rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-secondary);
  font-size: 0.9rem;
}

/* Feed */
.feed {
  display: grid;
  gap: 1rem;
}

.post-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 18px;
  overflow: hidden;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
}

.post-header {
  padding: 0.95rem 1rem;
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  border-bottom: 1px solid var(--border-light);
}

.post-left {
  display: flex;
  gap: 0.75rem;
  min-width: 0;
}

.post-meta {
  min-width: 0;
}

.post-title-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}

.post-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  letter-spacing: -0.01em;
}

.post-sub {
  margin: 0.35rem 0 0;
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: 0.88rem;
}

.meta-icon {
  color: var(--text-tertiary);
}

.dot {
  opacity: 0.7;
}

/* Engagement row */
.engagement {
  margin-top: 0.55rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.eng-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.82rem;
}

.eng-icon {
  color: #ff4444;
}

.mini-link {
  border: none;
  background: transparent;
  color: #ff4444;
  cursor: pointer;
  padding: 0.25rem 0.25rem;
  border-radius: 8px;
}

.mini-link:hover {
  text-decoration: underline;
}

.mini-link:disabled {
  opacity: 0.55;
  cursor: not-allowed;
  text-decoration: none;
}

/* Badge */
.status-badge {
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.status-badge.active {
  border-color: rgba(76, 175, 80, 0.35);
  background: rgba(76, 175, 80, 0.1);
  color: #2e7d32;
}

.status-badge.archived {
  border-color: rgba(158, 158, 158, 0.35);
  background: rgba(158, 158, 158, 0.12);
  color: #9e9e9e;
}

.post-actions {
  display: flex;
  gap: 0.5rem;
  align-items: flex-start;
}

.post-caption {
  margin: 0;
  padding: 0.95rem 1rem 0.7rem;
  color: var(--text-primary);
  line-height: 1.55;
  white-space: pre-wrap;
}

.post-image img {
  width: 100%;
  height: 360px;
  object-fit: cover;
  display: block;
  border-top: 1px solid var(--border-light);
  border-bottom: 1px solid var(--border-light);
}

.post-footer {
  padding: 0.85rem 1rem 1rem;
  display: flex;
  gap: 0.6rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.mini-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.55rem 0.85rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
  font-size: 0.9rem;
}

.mini-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
}

/* Header action button */
.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 0.9rem;
}

.action-btn.primary {
  background-color: rgba(255, 68, 68, 0.1);
  border: 1px solid #ff4444;
  color: #ff4444;
}

.action-btn.primary:hover {
  background-color: #ff2222;
  color: white;
  transform: translateY(-1px);
}

/* ============================================
   ✅ OPTION B FIX (do NOT change global css)
   Global style.css defines `.icon-btn` as 16x16
   so we override ONLY when it is a button.
   ============================================ */
button.icon-btn {
  width: auto !important;
  height: auto !important;
  margin-right: 0 !important;
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  padding: 0.45rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  line-height: 0;
}

button.icon-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

button.icon-btn.delete:hover {
  background-color: rgba(255, 68, 68, 0.08);
  border-color: #ff4444;
  color: #ff4444;
}

button.icon-btn :deep(svg) {
  display: block !important;
  width: 16px !important;
  height: 16px !important;
  stroke: currentColor !important;
  fill: none !important;
  opacity: 1 !important;
  visibility: visible !important;
}

.btn-icon {
  display: block;
  color: currentColor;
}

/* Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1200;
  padding: 1rem;
}

.modal {
  width: 100%;
  max-width: 720px;
  background: var(--bg-primary);
  border-radius: 18px;
  border: 1px solid var(--border-light);
  box-shadow: 0 20px 35px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.modal-header {
  padding: 1rem;
  border-bottom: 1px solid var(--border-light);
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  align-items: flex-start;
}

.modal-title {
  display: flex;
  gap: 0.6rem;
  flex-wrap: wrap;
  align-items: center;
}

.modal-title h3 {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.1rem;
}

.modal-body {
  padding: 1rem;
}

.modal-meta {
  margin: 0 0 0.75rem;
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.modal-engagement {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin: 0 0 0.85rem;
}

.modal-caption {
  margin: 0;
  color: var(--text-primary);
  line-height: 1.55;
  white-space: pre-wrap;
}

.modal-image {
  margin-top: 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 16px;
  overflow: hidden;
}

.modal-image img {
  width: 100%;
  height: 360px;
  object-fit: cover;
  display: block;
}

.modal-footer {
  padding: 1rem;
  border-top: 1px solid var(--border-light);
  display: flex;
  justify-content: flex-end;
}

/* Engagement modal content */
.engagement-summary {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  border-radius: 16px;
  padding: 0.85rem;
}

.summary-title {
  color: var(--text-primary);
}

.summary-row {
  margin-top: 0.55rem;
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.summary-caption {
  margin: 0.65rem 0 0;
  color: var(--text-primary);
  line-height: 1.55;
  white-space: pre-wrap;
}

.comments-block {
  margin-top: 1rem;
}

.comments-title {
  margin: 0 0 0.6rem;
  color: var(--text-primary);
  font-size: 1rem;
}

.comments-empty {
  color: var(--text-secondary);
  padding: 0.75rem 0.2rem;
}

.comments-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.comment-item {
  display: flex;
  gap: 0.6rem;
  align-items: flex-start;
}

.comment-avatar {
  width: 32px;
  height: 32px;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.comment-body {
  flex: 1;
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 14px;
  padding: 0.65rem 0.8rem;
}

.comment-top {
  display: flex;
  justify-content: space-between;
  gap: 0.6rem;
  align-items: center;
  flex-wrap: wrap;
}

.comment-name {
  color: var(--text-primary);
  font-size: 0.9rem;
}

.comment-time {
  color: var(--text-secondary);
  font-size: 0.82rem;
}

.comment-text {
  margin: 0.35rem 0 0;
  color: var(--text-primary);
  line-height: 1.45;
  font-size: 0.92rem;
}

/* Empty state */
.empty-state {
  margin-top: 1rem;
  text-align: center;
  padding: 1.25rem 1rem;
  border-radius: 12px;
  border: 1px dashed var(--border-light);
  background: var(--bg-secondary);
}

@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .section-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .section-right {
    width: 100%;
    justify-content: flex-start;
  }

  .search-wrap {
    width: 100%;
    min-width: 0;
    max-width: none;
  }

  .filter-select {
    width: 100%;
  }

  .post-image img,
  .modal-image img {
    height: 260px;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .post-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .post-actions {
    width: 100%;
    justify-content: flex-end;
  }

  .post-footer {
    justify-content: stretch;
  }

  .mini-btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
