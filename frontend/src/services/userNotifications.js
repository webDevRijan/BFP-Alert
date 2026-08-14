import api from "./api";

export const NOTIFICATIONS_CHANGED_EVENT =
  "bfp-alert:notifications-changed";

function emitNotificationsChanged() {
  window.dispatchEvent(new CustomEvent(NOTIFICATIONS_CHANGED_EVENT));
}

export async function fetchUserNotifications(params = {}) {
  const { data } = await api.get("/notifications", { params });
  return data;
}

export async function fetchAllUserNotifications(params = {}) {
  const notifications = [];
  let page = 1;
  let lastPage = 1;
  let unreadCount = 0;

  do {
    const payload = await fetchUserNotifications({
      ...params,
      page,
      per_page: 100,
    });

    notifications.push(...(payload?.notifications || []));
    unreadCount = Number(payload?.unread_count || 0);
    lastPage = Number(payload?.meta?.last_page || 1);
    page += 1;
  } while (page <= lastPage);

  return {
    notifications,
    unread_count: unreadCount,
    meta: {
      current_page: Math.max(1, lastPage),
      last_page: Math.max(1, lastPage),
      total: notifications.length,
    },
  };
}

export async function markNotificationRead(id) {
  const { data } = await api.patch(`/notifications/${id}/read`);
  emitNotificationsChanged();
  return data;
}

export async function markAllNotificationsRead() {
  const { data } = await api.post("/notifications/read-all");
  emitNotificationsChanged();
  return data;
}
