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
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem 2rem;
  background-color: var(--bg-secondary);
  border-bottom: 1px solid var(--border-light);
  position: sticky;
  top: 0;
  z-index: 50;
  height: 75px;
  flex-shrink: 0;
  min-height: 72px;
  overflow: hidden; /* avoid horizontal overflow */
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex: 1;
  min-width: 0; /* allow title to shrink */
}

.header-left h1 {
  margin: 0;
  font-size: 1.25rem;
  color: var(--text-primary);
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.menu-btn {
  background: none;
  border: none;
  color: var(--text-primary);
  cursor: pointer;
  padding: 0;
  border-radius: 6px;
  transition: all 0.2s ease;
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  display: none; /* shown only on mobile */
  align-items: center;
  justify-content: center;
}

.menu-btn:hover {
  background-color: var(--bg-primary);
}

/* ✅ Keep theme button pinned to the far right */
.header-right {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-shrink: 0;
  min-width: 0;
}

/* ✅ Actions area can shrink/wrap without pushing the theme button */
.header-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-width: 0;
  flex: 1;
  justify-content: flex-end;
}

/* ✅ Make action buttons more mobile-friendly WITHOUT changing each page CSS.
   Targets typical action button markup used in your pages. */
.header-actions :deep(.action-btn) {
  white-space: nowrap;
}

/* If action buttons have an icon + span, shrink text on smaller screens */
@media (max-width: 768px) {
  .header-actions :deep(.action-btn) {
    padding: 0.5rem 0.7rem !important;
    font-size: 0.8rem !important;
    border-radius: 10px;
    gap: 0.4rem;
  }

  .header-actions :deep(.action-btn span) {
    font-size: 0.8rem !important;
  }
}

/* Extra tight phones: hide long text but keep icon */
@media (max-width: 420px) {
  .header-actions :deep(.action-btn span) {
    display: none !important;
  }

  .header-actions :deep(.action-btn) {
    padding: 0.5rem 0.6rem !important;
  }
}

.theme-toggle-btn {
  background: none;
  border: none;
  background-color: rgba(255, 68, 68, 0.1);
  border: 1px solid #ff4444;
  color: #ff4444;
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 10px;
  transition: all 0.2s ease;
  flex-shrink: 0; /* ✅ never shrink/collapse */
  width: 38px; /* ✅ fixed tap target */
  height: 38px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.theme-toggle-btn:hover {
  background-color: #ff4444;
  color: #ffffff;
}

@media (max-width: 768px) {
  .page-header-bar {
    padding: 0.75rem 1rem;
    gap: 0.5rem;
  }

  .menu-btn {
    display: inline-flex;
  }

  .header-left {
    gap: 0.5rem;
  }

  .header-left h1 {
    font-size: 1.05rem;
  }

  .header-right {
    gap: 0.5rem;
  }

  .theme-toggle-btn {
    width: 36px;
    height: 36px;
    padding: 0.45rem;
  }
}
</style>
