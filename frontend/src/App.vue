<template>
  <div id="app">
    <RouterView />
    <ChatBot />
    <PushNotificationHost />
  </div>
</template>

<script setup>
import { RouterView } from "vue-router";
import ChatBot from "./components/ChatBot.vue";
import { useSessionTimeout } from "./composables/useSessionTimeout";
import { useTheme } from "./composables/useTheme";
import "./preferences.css";
import PushNotificationHost from "./components/PushNotificationHost.vue";
import { usePushNotifications } from "./composables/usePushNotifications";

useTheme();
usePushNotifications();
useSessionTimeout();
</script>

<style>
#app {
  width: 100%;
  min-height: 100vh;
}
</style>
