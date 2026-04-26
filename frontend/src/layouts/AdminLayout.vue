<template>
  <div class="admin-layout">
    <div class="layout-container" :class="{ 'sidebar-open': sidebarOpen }">
      <Sidebar :is-open="sidebarOpen" @close="sidebarOpen = false" />
      <main class="admin-content">
        <div class="admin-container">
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
</template>

<script setup>
import { ref } from "vue";
import Sidebar from "../components/Sidebar.vue";

const sidebarOpen = ref(true);

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value;
};
</script>

<style scoped>
.admin-layout {
  display: flex;
  flex-direction: row;
  min-height: 100vh;
  background-color: var(--bg-primary);
  position: relative;
}

.layout-container {
  display: flex;
  flex: 1;
  /* ❌ was: overflow: hidden; */
  overflow: visible; /* allow natural page scrolling */
  background-color: var(--bg-primary);
  margin-left: 280px; /* space for fixed sidebar */
}

.admin-content {
  flex: 1;
  background-color: var(--bg-primary);
  width: 100%;
  /* ❌ was: overflow-y: auto; */
  overflow: visible; /* don't trap scroll here */
}

.admin-container {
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

/* These scrollbar styles are now mostly unused since .admin-content doesn't scroll,
   but you can keep or delete them */
.admin-content::-webkit-scrollbar {
  width: 8px;
}

.admin-content::-webkit-scrollbar-track {
  background: transparent;
}

.admin-content::-webkit-scrollbar-thumb {
  background: var(--border-light);
  border-radius: 4px;
}

.admin-content::-webkit-scrollbar-thumb:hover {
  background: var(--text-secondary);
}

@media (max-width: 768px) {
  .layout-container {
    flex-direction: column;
    margin-left: 0;
  }

  .admin-content {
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

  .admin-content {
    margin-left: 0;
  }

  .mobile-overlay {
    display: block;
  }
}
</style>
