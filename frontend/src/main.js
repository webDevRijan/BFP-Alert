import { createApp } from "vue";
import "./style.css";
import App from "./App.vue";
import router from "./routes";
import { AuthService } from "./services/auth";
import { getStoredToken } from "./services/session";

/**
 * Remove only the offline PWA Service Worker during development.
 *
 * IMPORTANT:
 * Do not unregister the Firebase Messaging Service Worker.
 * Firebase needs its registration to remain active for push notifications.
 */
async function clearDevelopmentWorkersAndCaches() {
  if (!("serviceWorker" in navigator)) return;

  const registrations = await navigator.serviceWorker.getRegistrations();

  // Identify only the offline PWA worker: /sw.js
  const offlineRegistrations = registrations.filter((registration) => {
    const workers = [
      registration.active,
      registration.waiting,
      registration.installing,
    ].filter(Boolean);

    return workers.some((worker) => {
      try {
        const scriptURL = new URL(worker.scriptURL);

        return (
          scriptURL.origin === window.location.origin &&
          scriptURL.pathname === "/sw.js"
        );
      } catch {
        return false;
      }
    });
  });

  // Unregister only the offline PWA worker.
  // Preserve firebase-messaging-sw.js.
  await Promise.all(
    offlineRegistrations.map(async (registration) => {
      const success = await registration.unregister();

      if (success) {
        console.info(
          "[BFP-Alert] Development offline worker unregistered:",
          registration.scope,
        );
      }
    }),
  );

  // Clear only application-shell caches during development.
  // Do not delete Firebase storage or unrelated offline data.
  if ("caches" in window) {
    const cacheNames = await caches.keys();

    await Promise.all(
      cacheNames
        .filter((name) => name.startsWith("bfp-alert-shell-"))
        .map((name) => caches.delete(name)),
    );
  }
}

/**
 * Configure offline PWA support.
 *
 * Development:
 * - Remove only the offline /sw.js worker.
 * - Keep the Firebase Messaging worker available.
 *
 * Production:
 * - Register the offline PWA worker.
 * - Firebase Messaging uses its own dedicated worker scope.
 */
async function configureServiceWorker() {
  if (!("serviceWorker" in navigator)) {
    console.warn(
      "[BFP-Alert] Service Workers are not supported in this browser.",
    );
    return;
  }

  if (import.meta.env.DEV) {
    await clearDevelopmentWorkersAndCaches();
    return;
  }

  // Production offline support.
  const registration = await navigator.serviceWorker.register("/sw.js", {
    scope: "/",
    updateViaCache: "none",
  });

  await registration.update();

  console.info(
    "[BFP-Alert] Offline PWA Service Worker registered:",
    registration.scope,
  );
}

/**
 * Start the Vue application.
 *
 * Service Worker initialization happens before mounting.
 * Authentication is restored before router navigation.
 */
async function startApplication() {
  // 1. Configure offline Service Worker behavior.
  try {
    await configureServiceWorker();
  } catch (error) {
    console.warn("[BFP-Alert] Offline support could not be configured:", error);
  }

  // 2. Restore and verify the existing authenticated session.
  //
  // The token is the source of identity.
  // Verify its owner before the router decides whether to
  // open Citizen, BFP, or System Administrator pages.
  if (getStoredToken()) {
    try {
      await AuthService.getCurrentUser();
    } catch (error) {
      console.warn(
        "[BFP-Alert] Saved login session could not be verified:",
        error,
      );
    }
  }

  // 3. Initialize and mount the Vue application.
  createApp(App).use(router).mount("#app");
}

// Start BFP-Alert.
void startApplication();
