<template>
  <div class="page-header-bar">
    <div class="header-left">
      <button class="menu-btn" @click="toggleSidebar" title="Toggle Sidebar">
        <Menu size="20" />
      </button>
      <h1>{{ title }}</h1>
    </div>

    <div class="header-right">
      <!-- Actions should shrink first; theme button stays pinned right -->
      <div class="header-actions">
        <slot name="actions"></slot>
      </div>

      <button
        class="theme-toggle-btn"
        @click="toggleTheme"
        :title="theme === 'light' ? 'Dark Mode' : 'Light Mode'"
        aria-label="Toggle theme"
      >
        <Moon v-if="theme === 'light'" size="18" />
        <Sun v-else size="18" />
      </button>
    </div>
  </div>
</template>

<script setup>
import { Menu, Moon, Sun } from "lucide-vue-next";

defineProps({
  title: {
    type: String,
    required: true,
  },
  theme: {
    type: String,
    required: true,
  },
  toggleSidebar: {
    type: Function,
    required: true,
  },
  toggleTheme: {
    type: Function,
    required: true,
  },
});
</script>

<style scoped>
.page-header-bar {
  position: sticky;
  top: 0;
  z-index: 50;
  display: flex;
  box-sizing: border-box;
  width: 100%;
  height: 75px;
  min-height: 75px;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0 2rem;
  overflow: hidden;
  border-bottom: 1px solid var(--border-light);
  background-color: var(--bg-secondary);
  flex-shrink: 0;
}

.header-left {
  display: flex;
  min-width: 0;
  flex: 1 1 auto;
  align-items: center;
  gap: 0.8rem;
  overflow: hidden;
}

.header-left h1 {
  min-width: 0;
  margin: 0;
  overflow: hidden;
  color: var(--text-primary);
  font-size: 1.25rem;
  font-weight: 700;
  line-height: 1.2;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.menu-btn,
.theme-toggle-btn {
  display: inline-flex;
  width: 38px;
  height: 38px;
  min-width: 38px;
  min-height: 38px;
  align-items: center;
  justify-content: center;
  flex: 0 0 38px;
  box-sizing: border-box;
  border-radius: 10px;
  cursor: pointer;
  transition:
    background-color 0.18s ease,
    color 0.18s ease,
    border-color 0.18s ease;
}

.menu-btn {
  display: none;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text-primary);
}

.menu-btn:hover {
  background-color: var(--bg-primary);
}

.header-right {
  display: flex;
  min-width: 0;
  flex: 0 1 auto;
  align-items: center;
  justify-content: flex-end;
  gap: 0.55rem;
}

.header-actions {
  display: flex;
  min-width: 0;
  flex: 0 1 auto;
  align-items: center;
  justify-content: flex-end;
  gap: 0.45rem;
  overflow: hidden;
}

.header-actions :deep(.action-btn),
.header-actions :deep(.header-btn) {
  box-sizing: border-box;
  max-width: 100%;
  white-space: nowrap;
}

.theme-toggle-btn {
  padding: 0.5rem;
  border: 1px solid #ff4444;
  background-color: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.theme-toggle-btn:hover {
  background-color: #ff4444;
  color: #ffffff;
}

@media (max-width: 900px) {
  .page-header-bar {
    gap: 0.55rem;
    padding: 0 1rem;
  }

  .menu-btn {
    display: inline-flex;
  }

  .header-left {
    gap: 0.45rem;
  }

  .header-left h1 {
    font-size: 1.05rem;
  }

  .header-right {
    gap: 0.4rem;
  }

  .header-actions {
    gap: 0.35rem;
  }

  .header-actions :deep(.action-btn),
  .header-actions :deep(.header-btn) {
    min-height: 36px !important;
    padding: 0.45rem 0.58rem !important;
    border-radius: 9px !important;
    font-size: 0.78rem !important;
    gap: 0.32rem !important;
  }

  .header-actions :deep(.action-btn span),
  .header-actions :deep(.header-btn span) {
    font-size: inherit !important;
  }

  .menu-btn,
  .theme-toggle-btn {
    width: 36px;
    height: 36px;
    min-width: 36px;
    min-height: 36px;
    flex-basis: 36px;
  }
}

@media (max-width: 640px) {
  .page-header-bar {
    gap: 0.38rem;
    padding: 0 0.7rem;
  }

  .header-left {
    gap: 0.32rem;
  }

  .header-left h1 {
    font-size: 0.96rem;
  }

  .header-right,
  .header-actions {
    gap: 0.28rem;
  }

  /* Keep slotted page actions usable without letting long labels consume
     the entire header. The icons remain visible and tappable. */
  .header-actions :deep(.action-btn span),
  .header-actions :deep(.header-btn span) {
    display: none !important;
  }

  .header-actions :deep(.action-btn),
  .header-actions :deep(.header-btn) {
    width: 36px !important;
    min-width: 36px !important;
    height: 36px !important;
    min-height: 36px !important;
    padding: 0 !important;
    justify-content: center !important;
    flex: 0 0 36px !important;
  }
}

@media (max-width: 420px) {
  .page-header-bar {
    padding: 0 0.55rem;
  }

  .header-left h1 {
    font-size: 0.9rem;
  }

  .menu-btn,
  .theme-toggle-btn,
  .header-actions :deep(.action-btn),
  .header-actions :deep(.header-btn) {
    width: 34px !important;
    min-width: 34px !important;
    height: 34px !important;
    min-height: 34px !important;
    flex-basis: 34px !important;
  }
}

@media (max-width: 340px) {
  .page-header-bar {
    gap: 0.25rem;
    padding: 0 0.4rem;
  }

  .header-left {
    gap: 0.2rem;
  }

  .header-left h1 {
    font-size: 0.84rem;
  }

  .header-right,
  .header-actions {
    gap: 0.2rem;
  }
}
</style>
