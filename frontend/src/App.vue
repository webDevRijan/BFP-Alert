<template>
  <div id="app">
    <RouterView />
  </div>
</template>

<script setup>
import { onMounted } from "vue";
import { useTheme } from "./composables/useTheme";

// Initialize theme on app mount
useTheme();
</script>

<style>
#app {
  width: 100%;
  min-height: 100vh;
}
</style>
