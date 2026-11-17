import { deleteToken, getToken, onMessage } from "firebase/messaging";
import { firebaseConfigured, getFirebaseMessaging } from "../firebase";
import {
  registerNotificationDevice,
  revokeCurrentNotificationDevice,
} from "./notificationDevices";
const VAPID_KEY = import.meta.env.VITE_FIREBASE_VAPID_KEY || "";
let foregroundUnsubscribe = null;
function browserName() {
  const u = navigator.userAgent;
  if (/Edg\//.test(u)) return "Microsoft Edge";
  if (/Firefox\//.test(u)) return "Firefox";
  if (/Chrome\//.test(u)) return "Chrome";
  if (/Safari\//.test(u)) return "Safari";
  return "Unknown Browser";
}
function platformName() {
  const u = navigator.userAgent;
  if (/Windows/.test(u)) return "Windows";
  if (/Android/.test(u)) return "Android";
  if (/iPhone|iPad|iPod/.test(u)) return "iOS";
  if (/Macintosh|Mac OS X/.test(u)) return "macOS";
  if (/Linux/.test(u)) return "Linux";
  return navigator.platform || "Unknown Platform";
}
export function pushSupportStatus() {
  return {
    supported:
      firebaseConfigured &&
      Boolean(VAPID_KEY) &&
      "Notification" in window &&
      "serviceWorker" in navigator &&
      "PushManager" in window,
    permission:
      "Notification" in window ? Notification.permission : "unsupported",
  };
}
export async function registerMessagingServiceWorker() {
  return navigator.serviceWorker.register("/firebase-messaging-sw.js", {
    scope: "/firebase-cloud-messaging-push-scope/",
    updateViaCache: "none",
  });
}
export async function getCurrentPushToken({ requestPermission = false } = {}) {
  const s = pushSupportStatus();
  if (!s.supported)
    throw new Error(
      "Push notifications are not supported or Firebase is not configured.",
    );
  if (requestPermission && Notification.permission === "default")
    await Notification.requestPermission();
  if (Notification.permission !== "granted")
    return { permission: Notification.permission, token: null };
  const m = await getFirebaseMessaging();
  if (!m)
    throw new Error("Firebase Messaging is not supported in this browser.");
  const sw = await registerMessagingServiceWorker();
  const token = await getToken(m, {
    vapidKey: VAPID_KEY,
    serviceWorkerRegistration: sw,
  });
  return { permission: Notification.permission, token: token || null };
}
export async function enablePushNotifications() {
  const { permission, token } = await getCurrentPushToken({
    requestPermission: true,
  });
  if (permission !== "granted") return { enabled: false, permission };
  if (!token)
    throw new Error("Firebase did not return a push registration token.");
  await registerNotificationDevice({
    fcm_token: token,
    device_name: `${browserName()} on ${platformName()}`,
    browser: browserName(),
    platform: platformName(),
    permission,
  });
  localStorage.setItem("bfp_alert_fcm_token", token);
  localStorage.setItem("bfp_alert_push_enabled", "true");
  return { enabled: true, permission };
}
export async function disablePushNotifications() {
  const m = await getFirebaseMessaging();
  const t = localStorage.getItem("bfp_alert_fcm_token");
  if (t) await revokeCurrentNotificationDevice(t).catch(() => {});
  if (m) await deleteToken(m).catch(() => {});
  localStorage.removeItem("bfp_alert_fcm_token");
  localStorage.setItem("bfp_alert_push_enabled", "false");
  return { enabled: false };
}
export async function synchronizePushRegistration() {
  if (localStorage.getItem("bfp_alert_push_enabled") !== "true")
    return { enabled: false };
  if (Notification.permission !== "granted") {
    localStorage.setItem("bfp_alert_push_enabled", "false");
    return { enabled: false };
  }
  const { token } = await getCurrentPushToken();
  if (!token) return { enabled: false };
  if (localStorage.getItem("bfp_alert_fcm_token") !== token) {
    await registerNotificationDevice({
      fcm_token: token,
      device_name: `${browserName()} on ${platformName()}`,
      browser: browserName(),
      platform: platformName(),
      permission: Notification.permission,
    });
    localStorage.setItem("bfp_alert_fcm_token", token);
  }
  return { enabled: true };
}
export async function listenForForegroundPush(callback) {
  const m = await getFirebaseMessaging();
  if (!m) return () => {};
  foregroundUnsubscribe?.();
  foregroundUnsubscribe = onMessage(m, callback);
  return foregroundUnsubscribe;
}
