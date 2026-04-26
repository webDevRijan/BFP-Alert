<template>
  <div class="citizen-layout">
    <div class="layout-container" :class="{ 'sidebar-open': sidebarOpen }">
      <CitizenSidebar :is-open="sidebarOpen" @close="sidebarOpen = false" />
      <main class="citizen-content">
        <div class="citizen-container">
          <slot :toggle-sidebar="toggleSidebar" />
        </div>
      </main>
    </div>
    <!-- Mobile overlay -->
    <div
      v-if="sidebarOpen"
      class="mobile-overlay"
      @click="sidebarOpen = false"
    ></div>
  </div>
  <ChatBot />
</template>

<script setup>
import { ref } from "vue";
import CitizenSidebar from "../components/CitizenSidebar.vue";
import ChatBot from "../components/ChatBot.vue";

const sidebarOpen = ref(true);

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value;
};
</script>

<style scoped>
.citizen-layout {
  display: flex;
  flex-direction: row;
  min-height: 100vh;
  background-color: var(--bg-primary);
  position: relative;
}

.layout-container {
  display: flex;
  flex: 1;
  overflow: hidden;
  background-color: var(--bg-primary);
  margin-left: 280px;
}

.citizen-content {
  flex: 1;
  overflow-y: auto;
  background-color: var(--bg-primary);
  width: 100%;
}

.citizen-container {
  min-height: 100%;
}

.mobile-overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 99;
}

/* Scrollbar styling */
.citizen-content::-webkit-scrollbar {
  width: 8px;
}

.citizen-content::-webkit-scrollbar-track {
  background: transparent;
}

.citizen-content::-webkit-scrollbar-thumb {
  background: var(--border-light);
  border-radius: 4px;
}

.citizen-content::-webkit-scrollbar-thumb:hover {
  background: var(--text-secondary);
}

@media (max-width: 768px) {
  .layout-container {
    flex-direction: column;
    margin-left: 0;
  }

  .citizen-content {
    margin-left: 0;
  }

  .mobile-overlay {
    display: block;
  }
}

@media (max-width: 480px) {
  .layout-container {
    flex-direction: column;
    margin-left: 0;
  }

  .citizen-content {
    margin-left: 0;
  }

  .mobile-overlay {
    display: block;
  }
}
</style>
