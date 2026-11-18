<template>
  <div id="app">
    <RouterView />
    <ChatBot v-if="showChatBot" />
    <PushNotificationHost />
    <FireSosHost />
    <ConnectivityIndicator />
  </div>
</template>

<script setup>
import { computed, onMounted } from "vue";
import { RouterView, useRoute } from "vue-router";
import ChatBot from "./components/ChatBot.vue";
import PushNotificationHost from "./components/PushNotificationHost.vue";
import FireSosHost from "./components/FireSosHost.vue";
import ConnectivityIndicator from "./components/ConnectivityIndicator.vue";
import { useSessionTimeout } from "./composables/useSessionTimeout";
import { useTheme } from "./composables/useTheme";
import { usePushNotifications } from "./composables/usePushNotifications";
import { fetchMySettings } from "./services/settings";
import { getStoredToken } from "./services/session";
import "./preferences.css";

const route = useRoute();
const { applyPreferences } = useTheme();

const showChatBot = computed(() => !route.path.startsWith("/admin"));

usePushNotifications();
useSessionTimeout();

/*
  Restore server-saved personal preferences once for authenticated sessions.
  This keeps language, theme, text size, motion, and compact-layout preferences
  consistent when the user opens BFP-Alert on a new browser/device.
*/
onMounted(async () => {
  if (!getStoredToken()) return;

  try {
    const data = await fetchMySettings();
    if (data?.settings) {
      applyPreferences(data.settings, true);
    }
  } catch (error) {
    // The app can still use locally stored preferences if the settings endpoint
    // is temporarily unavailable. Avoid blocking the interface during startup.
    console.warn("Saved interface preferences could not be restored:", error);
  }
});
</script>

<style>
#app {
  width: 100%;
  min-height: 100vh;
}
</style>
