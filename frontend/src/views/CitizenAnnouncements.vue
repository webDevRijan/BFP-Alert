<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Announcements"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="section-header">
          <div class="section-left">
            <h2>Announcement Feed</h2>
            <p class="section-subtitle">
              Latest bulletins, safety advisories, and service updates from the
              Bureau of Fire Protection.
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
              aria-label="Filter announcements"
            >
              <option value="all">All</option>
              <option value="important">Important</option>
              <option value="general">General</option>
            </select>
          </div>
        </div>

        <div class="feed">
          <article
            v-for="a in filteredAnnouncements"
            :key="a.id"
            class="post-card"
            :class="{ important: a.important }"
          >
            <!-- Header -->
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

                    <span v-if="a.important" class="pill pill-important">
                      Important
                    </span>

                    <span v-if="isRecent(a.created_at)" class="pill pill-new">
                      New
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
                    <Shield
                      class="meta-icon"
                      :size="14"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                    <span>BFP Official</span>
                  </p>
                </div>
              </div>

              <div class="post-actions">
                <button
                  class="icon-btn"
                  type="button"
                  title="Share"
                  aria-label="Share announcement"
                  @click="openShare(a)"
                >
                  <Share2
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>
              </div>
            </div>

            <!-- Caption -->
            <p class="post-caption">{{ a.content }}</p>

            <!-- Photo -->
            <div v-if="a.image" class="post-image">
              <img :src="a.image" :alt="a.title || 'Announcement image'" />
            </div>

            <!-- Actions (Like / Comment / Share) -->
            <div class="social-bar">
              <button
                class="social-btn"
                type="button"
                @click="toggleLike(a.id)"
              >
                <Heart
                  class="btn-icon"
                  :size="18"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                  :class="{ active: a.liked }"
                />
                <span>{{ a.likes }}</span>
              </button>

              <button
                class="social-btn"
                type="button"
                @click="toggleComments(a.id)"
              >
                <MessageCircle
                  class="btn-icon"
                  :size="18"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <span>{{ a.comments.length }}</span>
              </button>

              <button class="social-btn" type="button" @click="openShare(a)">
                <Send
                  class="btn-icon"
                  :size="18"
                  :stroke-width="2.2"
                  :color="'currentColor'"
                />
                <span>Share</span>
              </button>
            </div>

            <!-- Comments panel -->
            <div v-if="openCommentsId === a.id" class="comments">
              <div class="comment-input">
                <div class="mini-avatar">
                  <User
                    class="mini-avatar-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </div>

                <input
                  v-model="commentDraft"
                  class="comment-field"
                  type="text"
                  placeholder="Write a comment…"
                  aria-label="Write a comment"
                  @keyup.enter="addComment(a.id)"
                />

                <button
                  class="comment-send"
                  type="button"
                  @click="addComment(a.id)"
                  :disabled="!commentDraft.trim()"
                >
                  <Send
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                </button>
              </div>

              <div v-if="a.comments.length === 0" class="comment-empty">
                No comments yet. Be the first to comment.
              </div>

              <div v-else class="comment-list">
                <div class="comment-item" v-for="c in a.comments" :key="c.id">
                  <div class="mini-avatar">
                    <User
                      class="mini-avatar-icon"
                      :size="16"
                      :stroke-width="2.2"
                      :color="'currentColor'"
                    />
                  </div>
                  <div class="comment-body">
                    <div class="comment-top">
                      <span class="comment-name">{{ c.name }}</span>
                      <span class="comment-time">{{
                        formatDateTime(c.created_at)
                      }}</span>
                    </div>
                    <p class="comment-text">{{ c.text }}</p>
                  </div>
                </div>
              </div>
            </div>
          </article>

          <div v-if="filteredAnnouncements.length === 0" class="empty-state">
            <div class="empty-icon">
              <Megaphone
                :size="28"
                :stroke-width="2.2"
                :color="'currentColor'"
              />
            </div>
            <h3>No announcements found</h3>
            <p>Try changing the filter or search keywords.</p>
          </div>
        </div>

        <!-- Share modal -->
        <div v-if="shareOpen" class="modal-overlay" @click.self="closeShare">
          <div class="modal">
            <div class="modal-header">
              <div class="modal-title">
                <h3>Share Announcement</h3>
              </div>
              <button
                class="icon-btn"
                type="button"
                title="Close"
                aria-label="Close"
                @click="closeShare"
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
              <p class="share-preview">
                <strong>{{ shareItem?.title || "BFP Announcement" }}</strong
                ><br />
                {{ shareItem?.content }}
              </p>

              <div class="share-actions">
                <button class="share-btn" type="button" @click="copyShareLink">
                  <Copy
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  Copy link
                </button>

                <button class="share-btn" type="button" @click="shareNative">
                  <Share2
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  Share…
                </button>

                <button
                  class="share-btn"
                  type="button"
                  @click="openMessengerShare"
                >
                  <MessageSquare
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  Messenger
                </button>

                <button
                  class="share-btn"
                  type="button"
                  @click="openFacebookShare"
                >
                  <Facebook
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  Facebook
                </button>

                <button
                  class="share-btn"
                  type="button"
                  @click="openTwitterShare"
                >
                  <Twitter
                    class="btn-icon"
                    :size="16"
                    :stroke-width="2.2"
                    :color="'currentColor'"
                  />
                  X / Twitter
                </button>
              </div>

              <p class="share-note">
                Note: “Messenger / Facebook / Twitter” buttons open share pages
                in a new tab. Native share works on supported devices/browsers.
              </p>
            </div>

            <div class="modal-footer">
              <button class="close-btn" type="button" @click="closeShare">
                Close
              </button>
            </div>
          </div>
        </div>
        <!-- /share modal -->
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";

import {
  Megaphone,
  Search,
  Calendar,
  Shield,
  Heart,
  MessageCircle,
  Send,
  Share2,
  X,
  User,
  Copy,
  MessageSquare,
  Facebook,
  Twitter,
} from "lucide-vue-next";

const theme = ref("light");

/**
 * Filters
 * all | important | general
 */
const statusFilter = ref("all");
const searchQuery = ref("");

/**
 * Comments UI state
 */
const openCommentsId = ref(null);
const commentDraft = ref("");

/**
 * Share modal state
 */
const shareOpen = ref(false);
const shareItem = ref(null);

/**
 * ✅ Hard-coded demo announcements to MATCH admin feed style (caption + photo)
 * In real app: fetch from API and only show active ones.
 */
const announcements = ref([
  {
    id: 301,
    title: "Fire Safety Advisory",
    content:
      "Reminder: Don’t overload extension cords. Unplug appliances when not in use. Report smoke immediately via the app or hotline.",
    created_at: "2026-02-16T09:05:00",
    important: true,
    image:
      "https://images.unsplash.com/photo-1519682577862-22b62b24e493?auto=format&fit=crop&w=1200&q=70",
    liked: false,
    likes: 24,
    comments: [
      {
        id: 1,
        name: "Juan Dela Cruz",
        text: "Thanks BFP! Very helpful reminder.",
        created_at: "2026-02-16T10:10:00",
      },
    ],
  },
  {
    id: 302,
    title: "Controlled Burn Notice",
    content:
      "A controlled vegetation burn will be conducted today 2:00–4:00 PM near the highway. Expect smoke; avoid the area if you have respiratory conditions.",
    created_at: "2026-02-15T15:20:00",
    important: false,
    image:
      "https://images.unsplash.com/photo-1520975958225-0b161f8b6fb4?auto=format&fit=crop&w=1200&q=70",
    liked: true,
    likes: 31,
    comments: [],
  },
  {
    id: 303,
    title: "Community Drill Announcement",
    content:
      "Barangay-wide fire drill on Friday, 9:00 AM. Please cooperate with marshals and follow evacuation routes. This helps improve response time.",
    created_at: "2026-02-13T08:10:00",
    important: true,
    image:
      "https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1200&q=70",
    liked: false,
    likes: 12,
    comments: [],
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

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

// Mark announcements from the last 3 days as "New"
const isRecent = (dateString) => {
  const now = new Date();
  const date = new Date(dateString);
  const diffMs = now - date;
  const diffDays = diffMs / (1000 * 60 * 60 * 24);
  return diffDays <= 3;
};

const filteredAnnouncements = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();

  return announcements.value
    .filter((a) => {
      if (statusFilter.value === "important") return a.important;
      if (statusFilter.value === "general") return !a.important;
      return true;
    })
    .filter((a) => {
      if (!q) return true;
      return (
        (a.title || "").toLowerCase().includes(q) ||
        (a.content || "").toLowerCase().includes(q)
      );
    })
    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
});

/* Reactions */
const toggleLike = (id) => {
  const idx = announcements.value.findIndex((a) => a.id === id);
  if (idx === -1) return;

  const a = announcements.value[idx];
  const nextLiked = !a.liked;
  announcements.value[idx] = {
    ...a,
    liked: nextLiked,
    likes: Math.max(0, a.likes + (nextLiked ? 1 : -1)),
  };
};

/* Comments */
const toggleComments = (id) => {
  if (openCommentsId.value === id) {
    openCommentsId.value = null;
    commentDraft.value = "";
  } else {
    openCommentsId.value = id;
    commentDraft.value = "";
  }
};

const addComment = (announcementId) => {
  const text = commentDraft.value.trim();
  if (!text) return;

  const idx = announcements.value.findIndex((a) => a.id === announcementId);
  if (idx === -1) return;

  const a = announcements.value[idx];

  const newComment = {
    id: Math.floor(100000 + Math.random() * 900000),
    name: "You", // replace with actual citizen name later
    text,
    created_at: new Date().toISOString(),
  };

  announcements.value[idx] = {
    ...a,
    comments: [newComment, ...a.comments],
  };

  commentDraft.value = "";
};

/* Sharing */
const openShare = (a) => {
  shareItem.value = a;
  shareOpen.value = true;
};

const closeShare = () => {
  shareOpen.value = false;
  shareItem.value = null;
};

const getShareUrl = () => {
  // Replace later with your real public announcement page URL
  const base = window.location.origin;
  const id = shareItem.value?.id || "";
  return `${base}/citizen/announcements?open=${id}`;
};

const getShareText = () => {
  const title = shareItem.value?.title || "BFP Announcement";
  const content = shareItem.value?.content || "";
  return `${title}\n\n${content}\n\n${getShareUrl()}`;
};

const copyShareLink = async () => {
  try {
    await navigator.clipboard.writeText(getShareUrl());
    alert("Link copied!");
  } catch {
    // Fallback
    window.prompt("Copy this link:", getShareUrl());
  }
};

const shareNative = async () => {
  const url = getShareUrl();
  const title = shareItem.value?.title || "BFP Announcement";
  const text = shareItem.value?.content || "";

  if (navigator.share) {
    try {
      await navigator.share({ title, text, url });
    } catch {
      // user cancelled, ignore
    }
  } else {
    // fallback: copy link
    await copyShareLink();
  }
};

const openFacebookShare = () => {
  const url = encodeURIComponent(getShareUrl());
  window.open(
    `https://www.facebook.com/sharer/sharer.php?u=${url}`,
    "_blank",
    "noopener,noreferrer",
  );
};

const openTwitterShare = () => {
  const text = encodeURIComponent(getShareText());
  window.open(
    `https://twitter.com/intent/tweet?text=${text}`,
    "_blank",
    "noopener,noreferrer",
  );
};

const openMessengerShare = () => {
  // Messenger share uses a facebook dialog/share link; this works best if your URL is public.
  const url = encodeURIComponent(getShareUrl());
  window.open(
    `https://www.facebook.com/dialog/send?link=${url}`,
    "_blank",
    "noopener,noreferrer",
  );
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.citizen-page {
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

/* Header */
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
  min-width: 280px;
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

.post-card.important {
  background: linear-gradient(
    135deg,
    rgba(255, 68, 68, 0.06),
    rgba(255, 68, 68, 0)
  );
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

.post-meta {
  min-width: 0;
}

.post-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.post-title {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
  font-weight: 900;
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

.pill {
  display: inline-flex;
  align-items: center;
  padding: 0.15rem 0.55rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.pill-new {
  border-color: rgba(52, 211, 153, 0.35);
  background: rgba(52, 211, 153, 0.12);
  color: #0f766e;
}

.pill-important {
  border-color: rgba(255, 68, 68, 0.35);
  background: rgba(255, 68, 68, 0.16);
  color: #b91c1c;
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

/* Social bar */
.social-bar {
  padding: 0.75rem 1rem 0.85rem;
  display: flex;
  gap: 0.5rem;
  border-bottom: 1px solid var(--border-light);
  flex-wrap: wrap;
}

.social-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.55rem 0.85rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
  font-weight: 900;
  font-size: 0.9rem;
}

.social-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
}

.social-btn .active {
  color: #ff4444;
}

/* Comments */
.comments {
  padding: 0.85rem 1rem 1rem;
}

.comment-input {
  display: flex;
  gap: 0.6rem;
  align-items: center;
}

.mini-avatar {
  width: 32px;
  height: 32px;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.mini-avatar-icon {
  color: var(--text-tertiary);
}

.comment-field {
  flex: 1;
  padding: 0.65rem 0.85rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.comment-send {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  padding: 0.6rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  cursor: pointer;
  color: var(--text-primary);
}

.comment-send:hover {
  border-color: #ff4444;
  color: #ff4444;
}

.comment-send:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.comment-empty {
  margin-top: 0.75rem;
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.comment-list {
  margin-top: 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.comment-item {
  display: flex;
  gap: 0.6rem;
  align-items: flex-start;
}

.comment-body {
  flex: 1;
  background: var(--bg-primary);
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
  font-weight: 900;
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

.empty-icon {
  width: 52px;
  height: 52px;
  margin: 0 auto 0.5rem;
  border-radius: 999px;
  background: rgba(255, 68, 68, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ff4444;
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
  max-width: 680px;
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
  align-items: center;
}

.modal-title h3 {
  margin: 0;
  color: var(--text-primary);
  font-weight: 900;
  font-size: 1.1rem;
}

.modal-body {
  padding: 1rem;
}

.share-preview {
  margin: 0 0 0.9rem;
  color: var(--text-primary);
  line-height: 1.55;
  white-space: pre-wrap;
}

.share-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.6rem;
}

.share-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.65rem 0.9rem;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  font-weight: 900;
}

.share-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
}

.share-note {
  margin: 0.85rem 0 0;
  color: var(--text-secondary);
  font-size: 0.9rem;
  line-height: 1.45;
}

.modal-footer {
  padding: 1rem;
  border-top: 1px solid var(--border-light);
  display: flex;
  justify-content: flex-end;
}

.close-btn {
  padding: 0.6rem 1rem;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  font-weight: 900;
}

.close-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  background: var(--bg-primary);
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

  .post-image img {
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

  .social-btn {
    width: 100%;
    justify-content: center;
  }

  .share-actions {
    grid-template-columns: 1fr;
  }
}
</style>
