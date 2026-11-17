import { deleteToken, getToken, onMessage } from "firebase/messaging";
import { firebaseConfigured, getFirebaseMessaging } from "../firebase";
import {
  registerNotificationDevice,
  revokeCurrentNotificationDevice,
} from "./notificationDevices";

const VAPID_KEY = import.meta.env.VITE_FIREBASE_VAPID_KEY || "";
const MESSAGING_WORKER_URL = "/firebase-messaging-sw.js";
const MESSAGING_WORKER_SCOPE = "/firebase-cloud-messaging-push-scope/";
const WORKER_ACTIVATION_TIMEOUT_MS = 20000;

let messagingWorkerPromise = null;
let foregroundUnsubscribe = null;

function browserName() {
  const userAgent = navigator.userAgent;
  if (/Edg\//.test(userAgent)) return "Microsoft Edge";
  if (/Firefox\//.test(userAgent)) return "Firefox";
  if (/Chrome\//.test(userAgent)) return "Chrome";
  if (/Safari\//.test(userAgent)) return "Safari";
  return "Unknown Browser";
}

function platformName() {
  const userAgent = navigator.userAgent;
  if (/Windows/.test(userAgent)) return "Windows";
  if (/Android/.test(userAgent)) return "Android";
  if (/iPhone|iPad|iPod/.test(userAgent)) return "iOS";
  if (/Macintosh|Mac OS X/.test(userAgent)) return "macOS";
  if (/Linux/.test(userAgent)) return "Linux";
  return navigator.platform || "Unknown Platform";
}

export function pushSupportStatus() {
  const browserAvailable =
    typeof window !== "undefined" && typeof navigator !== "undefined";
  const notificationsAvailable = browserAvailable && "Notification" in window;

  return {
    supported: Boolean(
      browserAvailable &&
      window.isSecureContext &&
      firebaseConfigured &&
      VAPID_KEY &&
      notificationsAvailable &&
      "serviceWorker" in navigator &&
      "PushManager" in window,
    ),
    permission: notificationsAvailable
      ? Notification.permission
      : "unsupported",
  };
}

function waitForMessagingWorkerActivation(registration) {
  if (registration.active?.state === "activated") {
    return Promise.resolve(registration);
  }

  return new Promise((resolve, reject) => {
    const observedWorkers = new Set();
    let finished = false;
    let timeoutId;

    function cleanup() {
      clearTimeout(timeoutId);
      registration.removeEventListener("updatefound", checkState);

      for (const worker of observedWorkers) {
        worker.removeEventListener("statechange", checkState);
      }
    }

    function finish(error) {
      if (finished) return;
      finished = true;
      cleanup();

      if (error) reject(error);
      else resolve(registration);
    }

    function checkState() {
      if (registration.active?.state === "activated") {
        finish();
        return;
      }

      for (const worker of [
        registration.installing,
        registration.waiting,
        registration.active,
      ]) {
        if (worker && !observedWorkers.has(worker)) {
          observedWorkers.add(worker);
          worker.addEventListener("statechange", checkState);
        }
      }
    }

    registration.addEventListener("updatefound", checkState);

    timeoutId = setTimeout(() => {
      finish(
        new Error(
          "Firebase messaging Service Worker did not activate. " +
            "Check DevTools > Application > Service Workers and the Console " +
            "for installation or importScripts errors.",
        ),
      );
    }, WORKER_ACTIVATION_TIMEOUT_MS);

    checkState();
  });
}

export async function registerMessagingServiceWorker() {
  if (typeof navigator === "undefined" || !("serviceWorker" in navigator)) {
    throw new Error("Service Workers are not supported in this browser.");
  }

  if (!messagingWorkerPromise) {
    messagingWorkerPromise = (async () => {
      const registration = await navigator.serviceWorker.register(
        MESSAGING_WORKER_URL,
        {
          scope: MESSAGING_WORKER_SCOPE,
          updateViaCache: "none",
        },
      );

      return waitForMessagingWorkerActivation(registration);
    })().finally(() => {
      // Allow later calls to recheck the registration.
      messagingWorkerPromise = null;
    });
  }

  return messagingWorkerPromise;
}

export async function getCurrentPushToken({ requestPermission = false } = {}) {
  if (!pushSupportStatus().supported) {
    throw new Error(
      "Push requires HTTPS (or localhost), browser support, " +
        "Firebase configuration, and VITE_FIREBASE_VAPID_KEY.",
    );
  }

  if (requestPermission && Notification.permission === "default") {
    await Notification.requestPermission();
  }

  if (Notification.permission !== "granted") {
    return {
      permission: Notification.permission,
      token: null,
    };
  }

  const messaging = await getFirebaseMessaging();

  if (!messaging) {
    throw new Error("Firebase Messaging is not supported in this browser.");
  }

  // Wait until the exact Firebase worker is activated.
  const registration = await registerMessagingServiceWorker();

  const token = await getToken(messaging, {
    vapidKey: VAPID_KEY,
    serviceWorkerRegistration: registration,
  });

  return {
    permission: Notification.permission,
    token: token || null,
  };
}

export async function enablePushNotifications() {
  const { permission, token } = await getCurrentPushToken({
    requestPermission: true,
  });

  if (permission !== "granted") {
    return {
      enabled: false,
      permission,
    };
  }

  if (!token) {
    throw new Error("Firebase did not return a push registration token.");
  }

  // Register the token with the Laravel backend.
  await registerNotificationDevice({
    fcm_token: token,
    device_name: `${browserName()} on ${platformName()}`,
    browser: browserName(),
    platform: platformName(),
    permission,
  });

  // Save locally only after Laravel registration succeeds.
  localStorage.setItem("bfp_alert_fcm_token", token);
  localStorage.setItem("bfp_alert_push_enabled", "true");

  return {
    enabled: true,
    permission,
  };
}

export async function disablePushNotifications() {
  const token = localStorage.getItem("bfp_alert_fcm_token");

  if (!token) {
    throw new Error(
      "The saved FCM token is missing. " +
        "Cannot confirm that Laravel has revoked this device.",
    );
  }

  // STEP 1: Revoke the device from our Laravel backend.
  // If this fails, do not mark push notifications as disabled.
  await revokeCurrentNotificationDevice(token);

  // Laravel has accepted the revocation.
  localStorage.setItem("bfp_alert_push_enabled", "false");

  // STEP 2: Attempt Firebase cleanup independently.
  let firebaseCleanupPending = false;

  try {
    const messaging = await getFirebaseMessaging();

    if (!messaging) {
      throw new Error("Firebase Messaging is unavailable.");
    }

    const deleted = await deleteToken(messaging);

    if (!deleted) {
      throw new Error("Firebase could not confirm browser unsubscription.");
    }

    // Both Laravel and Firebase operations succeeded.
    localStorage.removeItem("bfp_alert_fcm_token");
    localStorage.removeItem("bfp_alert_push_cleanup_pending");
  } catch (error) {
    firebaseCleanupPending = true;

    // Preserve the token for potential future cleanup.
    // Keep the application setting disabled.
    localStorage.setItem("bfp_alert_push_cleanup_pending", "true");

    console.warn(
      "[BFP-Alert] Laravel device revoked, but Firebase " +
        "cleanup is incomplete:",
      error?.code || error?.name || "unknown-error",
    );
  }

  return {
    enabled: false,
    firebaseCleanupPending,
  };
}

export async function synchronizePushRegistration() {
  if (localStorage.getItem("bfp_alert_push_enabled") !== "true") {
    return { enabled: false };
  }

  if (
    typeof Notification === "undefined" ||
    Notification.permission !== "granted"
  ) {
    localStorage.setItem("bfp_alert_push_enabled", "false");
    return { enabled: false };
  }

  const { token } = await getCurrentPushToken();

  if (!token) {
    return { enabled: false };
  }

  const savedToken = localStorage.getItem("bfp_alert_fcm_token");

  if (savedToken !== token) {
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
  const messaging = await getFirebaseMessaging();

  if (!messaging) {
    return () => {};
  }

  foregroundUnsubscribe?.();

  const unsubscribe = onMessage(messaging, callback);
  foregroundUnsubscribe = unsubscribe;

  return () => {
    unsubscribe();

    if (foregroundUnsubscribe === unsubscribe) {
      foregroundUnsubscribe = null;
    }
  };
}
