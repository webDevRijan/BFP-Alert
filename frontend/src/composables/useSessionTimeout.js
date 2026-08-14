import { onBeforeUnmount, onMounted, watch } from "vue";
import { useAuth } from "./useAuth";
import { AuthService } from "../services/auth";
import { fetchRuntimeSettings } from "../services/settings";

const activityEvents = [
  "click",
  "keydown",
  "mousemove",
  "scroll",
  "touchstart",
];

export function useSessionTimeout() {
  const { isAuthenticated, logout } = useAuth();

  let timer = null;
  let timeoutMinutes = 30;
  let listenersAttached = false;

  function clearTimer() {
    if (timer) {
      window.clearTimeout(timer);
      timer = null;
    }
  }

  function schedule() {
    clearTimer();

    if (!isAuthenticated.value) {
      return;
    }

    timer = window.setTimeout(async () => {
      try {
        await AuthService.logout();
      } finally {
        logout();
        sessionStorage.setItem(
          "session_notice",
          "You were signed out because of inactivity.",
        );
        window.location.href = "/login?reason=timeout";
      }
    }, timeoutMinutes * 60 * 1000);
  }

  function attachListeners() {
    if (listenersAttached) return;

    activityEvents.forEach((event) => {
      window.addEventListener(event, schedule, { passive: true });
    });

    listenersAttached = true;
  }

  function detachListeners() {
    if (!listenersAttached) return;

    activityEvents.forEach((event) => {
      window.removeEventListener(event, schedule);
    });

    listenersAttached = false;
  }

  async function initialize() {
    if (!isAuthenticated.value) {
      clearTimer();
      detachListeners();
      return;
    }

    try {
      const data = await fetchRuntimeSettings();
      const runtime = data?.runtime ?? {};

      timeoutMinutes = Math.max(
        5,
        Number(runtime.session_timeout_minutes) || 30,
      );

      if (runtime.app_title) {
        document.title = runtime.app_title;
      }
    } catch {
      timeoutMinutes = 30;
    }

    attachListeners();
    schedule();
  }

  watch(isAuthenticated, initialize);

  onMounted(initialize);

  onBeforeUnmount(() => {
    clearTimer();
    detachListeners();
  });
}
