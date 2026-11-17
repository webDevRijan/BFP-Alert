<template>
  <NotificationModal
    v-model="notification.open"
    :variant="notification.variant"
    :title="notification.title"
    :message="notification.message"
    :primary-action="notification.primaryAction"
    :auto-close-ms="notification.autoCloseMs"
  />
</template>
<script setup>
import { onBeforeUnmount, onMounted, reactive } from "vue";
import { useRouter } from "vue-router";
import NotificationModal from "./NotificationModal.vue";
const router = useRouter();
const notification = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
  autoCloseMs: 8000,
  primaryAction: null,
});
function foreground(event) {
  const p = event.detail || {},
    n = p.notification || {},
    d = p.data || {},
    target = d.url || d.click_action || "";
  notification.variant = ["warning", "error"].includes(d.variant)
    ? d.variant
    : "info";
  notification.title = n.title || d.title || "BFP-Alert Notification";
  notification.message = n.body || d.body || "You have a new notification.";
  notification.autoCloseMs = target ? 0 : 8000;
  notification.primaryAction = target
    ? {
        label: "View",
        closeOnClick: true,
        onClick: async () =>
          target.startsWith("/")
            ? router.push(target)
            : (window.location.href = target),
      }
    : null;
  notification.open = true;
}
function worker(event) {
  if (event.data?.type !== "BFP_ALERT_NOTIFICATION_CLICK") return;
  const t = event.data.url || "/";
  t.startsWith("/") ? router.push(t) : (window.location.href = t);
}
onMounted(() => {
  window.addEventListener("bfp-alert:foreground-notification", foreground);
  navigator.serviceWorker?.addEventListener("message", worker);
});
onBeforeUnmount(() => {
  window.removeEventListener("bfp-alert:foreground-notification", foreground);
  navigator.serviceWorker?.removeEventListener("message", worker);
});
</script>
