<template>
  <aside class="sidebar" :class="{ visible: isOpen }">
    <!-- Sidebar Header with Logo -->
    <div class="sidebar-header">
      <div class="sidebar-logo">
        <Flame class="logo-icon" size="24" />
        <span class="logo-text">BFP-Alert Admin</span>
      </div>
    </div>

    <!-- Navigation Sections -->
    <nav class="sidebar-nav">
      <!-- Main Section -->
      <div class="nav-section">
        <p class="nav-section-title">Main</p>
        <router-link
          to="/admin/dashboard"
          class="nav-item"
          :class="{ active: isActive('/admin/dashboard') }"
          @click="handleNavigate"
        >
          <LayoutDashboard size="18" class="nav-icon" />
          <span>Dashboard</span>
        </router-link>
        <router-link
          to="/admin/incidents"
          class="nav-item"
          :class="{ active: isActive('/admin/incidents') }"
          @click="handleNavigate"
        >
          <AlertCircle size="18" class="nav-icon" />
          <span>Incidents</span>
        </router-link>
        <router-link
          to="/admin/reports"
          class="nav-item"
          :class="{ active: isActive('/admin/reports') }"
          @click="handleNavigate"
        >
          <BarChart3 size="18" class="nav-icon" />
          <span>Reports & Analytics</span>
        </router-link>
      </div>

      <!-- Management Section -->
      <div class="nav-section">
        <p class="nav-section-title">Management</p>
        <router-link
          to="/admin/users"
          class="nav-item"
          :class="{ active: isActive('/admin/users') }"
          @click="handleNavigate"
        >
          <Users size="18" class="nav-icon" />
          <span>Users</span>
        </router-link>
        <router-link
          to="/admin/stations"
          class="nav-item"
          :class="{ active: isActive('/admin/stations') }"
          @click="handleNavigate"
        >
          <Building2 size="18" class="nav-icon" />
          <span>Fire Stations</span>
        </router-link>
        <router-link
          to="/admin/barangays"
          class="nav-item"
          :class="{ active: isActive('/admin/barangays') }"
          @click="handleNavigate"
        >
          <MapPin size="18" class="nav-icon" />
          <span>Barangays</span>
        </router-link>
        <router-link
          to="/admin/announcements"
          class="nav-item"
          :class="{ active: isActive('/admin/announcements') }"
          @click="handleNavigate"
        >
          <Megaphone size="18" class="nav-icon" />
          <span>Announcements</span>
        </router-link>
        <router-link
          to="/admin/personnel"
          class="nav-item"
          :class="{ active: isActive('/admin/personnel') }"
          @click="handleNavigate"
        >
          <Users size="18" class="nav-icon" />
          <span>Personnel</span>
        </router-link>
        <router-link
          to="/admin/notifications"
          class="nav-item"
          :class="{ active: isActive('/admin/notifications') }"
          @click="handleNavigate"
        >
          <Bell size="18" class="nav-icon" />
          <span>Notifications</span>
        </router-link>
        <router-link
          to="/admin/logs"
          class="nav-item"
          :class="{ active: isActive('/admin/logs') }"
          @click="handleNavigate"
        >
          <Server size="18" class="nav-icon" />
          <span>System Logs</span>
        </router-link>
      </div>

      <!-- Account Section -->
      <div class="nav-section">
        <p class="nav-section-title">Account</p>
        <router-link
          to="/admin/profile"
          class="nav-item"
          :class="{ active: isActive('/admin/profile') }"
          @click="handleNavigate"
        >
          <User size="18" class="nav-icon" />
          <span>Profile</span>
        </router-link>
        <router-link
          to="/admin/settings"
          class="nav-item"
          :class="{ active: isActive('/admin/settings') }"
          @click="handleNavigate"
        >
          <Settings size="18" class="nav-icon" />
          <span>Settings</span>
        </router-link>
      </div>
    </nav>

    <!-- Logout Button at Bottom -->
    <button class="logout-btn" type="button" @click="openLogoutConfirm">
      <LogOut size="18" class="nav-icon" />
      <span>Logout</span>
    </button>

    <!-- ✅ Logout Confirmation Modal -->
    <ConfirmationModal
      v-model="logoutConfirmOpen"
      variant="primary"
      title="Log out?"
      description="You will be returned to the landing page. (No database yet — this is just a UI confirmation.)"
      confirmText="Log out"
      cancelText="Stay"
      :closeOnOverlay="true"
      @confirm="confirmLogout"
      @cancel="logoutConfirmOpen = false"
    />
  </aside>
</template>

<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import ConfirmationModal from "./ConfirmationModal.vue";
import { AuthService } from "../services/auth";
import { useAuth } from "../composables/useAuth";

import {
  Flame,
  LayoutDashboard,
  AlertCircle,
  BarChart3,
  Building2,
  Users,
  MapPin,
  Megaphone,
  Bell,
  Server,
  User,
  Settings,
  LogOut,
} from "lucide-vue-next";

defineProps({
  isOpen: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(["close"]);

const route = useRoute();
const router = useRouter();
const { logout } = useAuth();

const logoutConfirmOpen = ref(false);

const isActive = (path) => {
  return route.path === path || route.path.startsWith(path + "/");
};

const handleNavigate = () => {
  emit("close");
};

const openLogoutConfirm = () => {
  logoutConfirmOpen.value = true;
};

const confirmLogout = async () => {
  try {
    // Call the backend logout API
    await AuthService.logout();
  } catch (error) {
    // Continue with logout even if API call fails
    console.error("Logout API error:", error);
  } finally {
    // Clear user from local state
    logout();

    // Force clear localStorage to ensure clean state
    localStorage.removeItem("token");
    localStorage.removeItem("user");

    // Close modal
    logoutConfirmOpen.value = false;
    emit("close");

    // Force page reload to clear all state and reinitialize
    window.location.href = "/";
  }
};
</script>

<style scoped>
.sidebar {
  width: 280px;
  background-color: var(--bg-secondary);
  border-right: 1px solid var(--border-light);
  height: 100vh;
  overflow-y: auto;
  padding: 0;
  display: flex;
  flex-direction: column;
  box-shadow: 2px 0 8px rgba(0, 0, 0, 0.2);
  flex-shrink: 0;
  position: fixed;
  left: 0;
  top: 0;
  z-index: 100;
  transition: transform 0.3s ease;
}

.sidebar-header {
  padding: 1.5rem;
  border-bottom: 1px solid var(--border-light);
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  white-space: nowrap;
}

.logo-icon {
  color: #ff4444;
  flex-shrink: 0;
}

.logo-text {
  font-size: 1rem;
  font-weight: 700;
  color: var(--text-primary);
  letter-spacing: -0.5px;
}

.sidebar-nav {
  flex: 1;
  padding: 1.5rem 0;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  overflow-y: auto;
}

.nav-section {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.nav-section-title {
  padding: 0 1.5rem;
  margin: 0;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  color: var(--text-secondary);
  letter-spacing: 0.8px;
  margin-bottom: 0.25rem;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1.5rem;
  color: var(--text-secondary);
  text-decoration: none;
  transition: all 0.2s ease;
  border-left: 3px solid transparent;
  position: relative;
}

.nav-item:hover {
  color: #ff4444;
  background-color: rgba(255, 68, 68, 0.05);
}

.nav-item.active {
  color: #ff4444;
  background-color: rgba(255, 68, 68, 0.1);
  border-left-color: #ff4444;
  font-weight: 600;
}

.nav-icon {
  flex-shrink: 0;
  width: 18px;
  height: 18px;
}

/* 🔴 Fixed logout button sizing so it doesn't overflow on mobile */
.logout-btn {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  background-color: rgba(255, 68, 68, 0.1);
  border: 1px solid #ff4444;
  border-radius: 6px;
  color: #ff4444;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  margin: 1rem;
  margin-top: auto;
  font-size: 0.9rem;
  width: calc(100% - 2rem);
  box-sizing: border-box;
}

.logout-btn:hover {
  background-color: #ff4444;
  color: #ffffff;
}

/* Scrollbar styling */
.sidebar::-webkit-scrollbar {
  width: 6px;
}

.sidebar::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
  background: var(--border-light);
  border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
  background: var(--text-secondary);
}

@media (max-width: 768px) {
  .sidebar {
    transform: translateX(-100%);
    width: 250px;
  }

  .sidebar.visible {
    transform: translateX(0);
  }

  .logo-text {
    font-size: 0.95rem;
  }

  .nav-section-title {
    padding: 0 1rem;
    font-size: 0.65rem;
  }

  .nav-item {
    padding: 0.65rem 1rem;
    font-size: 0.9rem;
  }

  .logout-btn {
    margin: 0.75rem 1rem;
    padding: 0.65rem 1rem;
    font-size: 0.85rem;
    width: calc(100% - 2rem);
  }
}

@media (max-width: 480px) {
  .sidebar {
    transform: translateX(-100%);
    width: 200px;
  }

  .sidebar.visible {
    transform: translateX(0);
  }

  .sidebar-header {
    padding: 1rem;
  }

  .sidebar-logo {
    gap: 0.5rem;
  }

  .logo-text {
    font-size: 0.85rem;
  }

  .logo-icon {
    width: 20px;
    height: 20px;
  }

  .sidebar-nav {
    padding: 1rem 0;
    gap: 1rem;
  }

  .nav-section-title {
    padding: 0 0.75rem;
    font-size: 0.6rem;
  }

  .nav-item {
    padding: 0.5rem 0.75rem;
    font-size: 0.8rem;
    gap: 0.5rem;
  }

  .nav-icon {
    width: 16px;
    height: 16px;
  }

  .logout-btn {
    margin: 0.5rem;
    padding: 0.5rem;
    font-size: 0.75rem;
    width: calc(100% - 1rem);
  }
}
</style>
