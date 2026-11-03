import api from "./api.js";

function backendOrigin() {
  try {
    const configuredBackend = import.meta.env.VITE_BACKEND_URL;
    if (configuredBackend)
      return new URL(configuredBackend, window.location.origin).origin;
    return new URL(
      api.defaults.baseURL || import.meta.env.VITE_API_URL || "/api",
      window.location.origin,
    ).origin;
  } catch {
    return window.location.origin;
  }
}

export function resolveAnnouncementImage(value) {
  if (!value) return null;
  const raw = String(value).trim().replaceAll("\\", "/");
  if (!raw) return null;
  if (raw.startsWith("blob:") || raw.startsWith("data:")) return raw;

  const origin = backendOrigin();
  try {
    const parsed = new URL(raw, origin);

    // Preserve external image URLs, including Cloudflare R2 URLs.
    // Do not rewrite them to the Laravel backend origin.
    if (/^https?:\/\//i.test(raw) && parsed.origin !== origin) {
      return parsed.toString();
    }

    const storagePosition = parsed.pathname.indexOf("/storage/");
    if (storagePosition !== -1) {
      const storagePath = parsed.pathname.slice(storagePosition);
      return `${origin}${storagePath}${parsed.search}${parsed.hash}`;
    }

    const announcementPosition = parsed.pathname.indexOf("/announcements/");
    if (announcementPosition !== -1) {
      const announcementPath = parsed.pathname.slice(announcementPosition + 1);
      return `${origin}/storage/${announcementPath}${parsed.search}${parsed.hash}`;
    }

    if (/^https?:\/\//i.test(raw)) return parsed.toString();
  } catch {
    // Continue with legacy path normalization.
  }

  const normalized = raw.replace(/^\/+/, "");
  if (normalized.startsWith("storage/")) return `${origin}/${normalized}`;
  if (normalized.startsWith("public/")) {
    return `${origin}/storage/${normalized.slice("public/".length)}`;
  }
  if (normalized.startsWith("announcements/")) {
    return `${origin}/storage/${normalized}`;
  }
  return `${origin}/${normalized}`;
}

function normalizeComment(comment = {}) {
  return {
    ...comment,
    id: comment.id,
    name: comment.name || "Citizen",
    text: comment.text || "",
    role: comment.role || null,
    is_official: Boolean(comment.is_official),
    likes: Number(comment.likes || 0),
    liked: Boolean(comment.liked),
    created_at: comment.created_at || null,
    replies: Array.isArray(comment.replies)
      ? comment.replies.map(normalizeComment)
      : [],
  };
}

export function normalizeAnnouncement(item = {}) {
  return {
    ...item,
    title: item.title || "",
    content: item.content || "",
    status: item.status || "active",
    priority: item.priority || "general",
    likes: Number(item.likes || 0),
    liked: Boolean(item.liked),
    comments_count: Number(item.comments_count || 0),
    comments: Array.isArray(item.comments)
      ? item.comments.map(normalizeComment)
      : [],
    image_raw: item.image || null,
    image: resolveAnnouncementImage(item.image),
  };
}

function normalizeList(payload = {}) {
  return {
    ...payload,
    announcements: Array.isArray(payload.announcements)
      ? payload.announcements.map(normalizeAnnouncement)
      : [],
    meta: payload.meta || null,
    summary: payload.summary || null,
  };
}

function normalizeSingle(payload = {}) {
  return {
    ...payload,
    announcement: payload.announcement
      ? normalizeAnnouncement(payload.announcement)
      : null,
  };
}

export const AnnouncementService = {
  async adminIndex(params = {}) {
    const { data } = await api.get("/admin/announcements", { params });
    return normalizeList(data);
  },

  async adminDetail(id) {
    const { data } = await api.get("/admin/announcements", {
      params: {
        announcement_id: id,
        include_comments: 1,
        per_page: 1,
        page: 1,
      },
    });
    const normalized = normalizeList(data);
    return normalized.announcements[0] || null;
  },

  async create(form) {
    const { data } = await api.post("/admin/announcements", form);
    return normalizeSingle(data);
  },

  async update(id, form) {
    if (form instanceof FormData) {
      if (!form.has("_method")) form.append("_method", "PUT");
      const { data } = await api.post(`/admin/announcements/${id}`, form);
      return normalizeSingle(data);
    }
    const { data } = await api.put(`/admin/announcements/${id}`, form);
    return normalizeSingle(data);
  },

  async toggleStatus(id) {
    const { data } = await api.patch(`/admin/announcements/${id}/toggle`);
    return normalizeSingle(data);
  },

  async delete(id) {
    const { data } = await api.delete(`/admin/announcements/${id}`);
    return data;
  },

  async adminReply(announcementId, commentId, body) {
    const { data } = await api.post(
      `/admin/announcements/${announcementId}/comments/${commentId}/reply`,
      body,
    );
    return {
      ...data,
      reply: data?.reply ? normalizeComment(data.reply) : null,
    };
  },

  async adminLikeComment(announcementId, commentId) {
    const { data } = await api.post(
      `/admin/announcements/${announcementId}/comments/${commentId}/like`,
    );
    return data;
  },

  async adminUnlikeComment(announcementId, commentId) {
    const { data } = await api.delete(
      `/admin/announcements/${announcementId}/comments/${commentId}/like`,
    );
    return data;
  },

  async index(params = {}) {
    const { data } = await api.get("/announcements", { params });
    return normalizeList(data);
  },

  async addComment(id, body) {
    const { data } = await api.post(`/announcements/${id}/comment`, body);
    return {
      ...data,
      comment: data?.comment ? normalizeComment(data.comment) : null,
    };
  },

  async like(id) {
    const { data } = await api.post(`/announcements/${id}/like`);
    return data;
  },

  async unlike(id) {
    const { data } = await api.delete(`/announcements/${id}/like`);
    return data;
  },
};
