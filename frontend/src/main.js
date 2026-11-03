import { createApp } from "vue";
import "./style.css";
import App from "./App.vue";
import router from "./routes";
import { AuthService } from "./services/auth";
import { getStoredToken } from "./services/session";

async function clearDevelopmentWorkersAndCaches() {
  const registrations = await navigator.serviceWorker.getRegistrations();
  await Promise.all(registrations.map((registration) => registration.unregister()));

  if ("caches" in window) {
    const cacheNames = await caches.keys();
    await Promise.all(
      cacheNames
        .filter((name) => name.startsWith("bfp-alert-"))
        .map((name) => caches.delete(name)),
    );
  }
}

async function configureServiceWorker() {
  if (!("serviceWorker" in navigator)) return;

  if (import.meta.env.DEV) {
    await clearDevelopmentWorkersAndCaches();
    return;
  }

  const registration = await navigator.serviceWorker.register("/sw.js", {
    updateViaCache: "none",
  });
  await registration.update();
}

async function startApplication() {
  try {
    await configureServiceWorker();
  } catch (error) {
    console.warn("Offline support could not be configured:", error);
  }

  // The token is the source of identity. Verify its owner before the router
  // decides whether to open Citizen, BFP, or System Administrator pages.
  if (getStoredToken()) {
    try {
      await AuthService.getCurrentUser();
    } catch (error) {
      console.warn("The saved login session could not be verified:", error);
    }
  }

  createApp(App).use(router).mount("#app");
}

void startApplication();
