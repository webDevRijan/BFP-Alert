<template>
  <aside class="sidebar" :class="{ visible: isOpen }">
    <!-- Sidebar Header with Logo -->
    <div class="sidebar-header">
      <div class="sidebar-logo">
        <img
          :src="brandLogo"
          class="brand-logo"
          alt="BFP-Alert logo"
          width="38"
          height="38"
        />
        <span class="logo-text">BFP-Alert</span>
      </div>
    </div>

    <!-- Navigation Sections -->
    <nav class="sidebar-nav">
      <!-- Main Section -->
      <div class="nav-section">
        <p class="nav-section-title">Main</p>
        <router-link
          to="/citizen/dashboard"
          class="nav-item"
          :class="{ active: isActive('/citizen/dashboard') }"
          @click="handleNavigate"
        >
          <LayoutDashboard size="18" class="nav-icon" />
          <span>Dashboard</span>
        </router-link>
        <router-link
          to="/citizen/report"
          class="nav-item"
          :class="{ active: isActive('/citizen/report') }"
          @click="handleNavigate"
        >
          <AlertCircle size="18" class="nav-icon" />
          <span>Report Incident</span>
        </router-link>
        <router-link
          to="/citizen/notifications"
          class="nav-item"
          :class="{ active: isActive('/citizen/notifications') }"
          @click="handleNavigate"
        >
          <Bell size="18" class="nav-icon" />
          <span>Notifications</span>
          <span
            v-if="unreadNotifications > 0"
            class="notification-badge"
            :aria-label="`${unreadNotifications} unread notifications`"
          >
            {{ unreadBadgeText }}
          </span>
        </router-link>
      </div>

      <!-- Incidents Section -->
      <div class="nav-section">
        <p class="nav-section-title">Incidents</p>
        <router-link
          to="/citizen/my-reports"
          class="nav-item"
          :class="{ active: isActive('/citizen/my-reports') }"
          @click="handleNavigate"
        >
          <FileText size="18" class="nav-icon" />
          <span>My Reports</span>
        </router-link>
        <router-link
          to="/citizen/nearby"
          class="nav-item"
          :class="{ active: isActive('/citizen/nearby') }"
          @click="handleNavigate"
        >
          <MapPin size="18" class="nav-icon" />
          <span>Nearby Incidents</span>
        </router-link>
        <router-link
          to="/citizen/history"
          class="nav-item"
          :class="{ active: isActive('/citizen/history') }"
          @click="handleNavigate"
        >
          <History size="18" class="nav-icon" />
          <span>History</span>
        </router-link>
      </div>

      <!-- Safety & Info Section -->
      <div class="nav-section">
        <p class="nav-section-title">Safety & Info</p>
        <router-link
          to="/citizen/safety-tips"
          class="nav-item"
          :class="{ active: isActive('/citizen/safety-tips') }"
          @click="handleNavigate"
        >
          <Shield size="18" class="nav-icon" />
          <span>Safety Tips</span>
        </router-link>
        <router-link
          to="/citizen/announcements"
          class="nav-item"
          :class="{ active: isActive('/citizen/announcements') }"
          @click="handleNavigate"
        >
          <Megaphone size="18" class="nav-icon" />
          <span>Announcements</span>
        </router-link>
        <router-link
          to="/citizen/help"
          class="nav-item"
          :class="{ active: isActive('/citizen/help') }"
          @click="handleNavigate"
        >
          <HelpCircle size="18" class="nav-icon" />
          <span>System Info/Help</span>
        </router-link>
      </div>

      <!-- Account Section -->
      <div class="nav-section">
        <p class="nav-section-title">Account</p>
        <router-link
          to="/citizen/profile"
          class="nav-item"
          :class="{ active: isActive('/citizen/profile') }"
          @click="handleNavigate"
        >
          <User size="18" class="nav-icon" />
          <span>Profile</span>
        </router-link>
        <router-link
          to="/citizen/login-history"
          class="nav-item"
          :class="{ active: isActive('/citizen/login-history') }"
          @click="handleNavigate"
        >
          <ShieldCheck size="18" class="nav-icon" />
          <span>Login &amp; Security</span>
        </router-link>
        <router-link
          to="/citizen/settings"
          class="nav-item"
          :class="{ active: isActive('/citizen/settings') }"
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
      description="You will be returned to the landing page."
      confirmText="Log out"
      cancelText="Stay"
      :closeOnOverlay="true"
      @confirm="confirmLogout"
      @cancel="logoutConfirmOpen = false"
    />
  </aside>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import logoDark from "../assets/branding/bfp-alert-logo-dark.png";
import logoLight from "../assets/branding/bfp-alert-logo-light.png";
import ConfirmationModal from "./ConfirmationModal.vue";
import { AuthService } from "../services/auth";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import {
  fetchUserNotifications,
  NOTIFICATIONS_CHANGED_EVENT,
} from "../services/userNotifications";

import {
  LayoutDashboard,
  AlertCircle,
  FileText,
  MapPin,
  History,
  Shield,
  Megaphone,
  HelpCircle,
  User,
  Settings,
  ShieldCheck,
  LogOut,
  Bell,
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
const { theme } = useTheme();
const brandLogo = computed(() =>
  theme.value === "dark" ? logoDark : logoLight,
);

const logoutConfirmOpen = ref(false);
const unreadNotifications = ref(0);
let unreadPollTimer = null;

const unreadBadgeText = computed(() =>
  unreadNotifications.value > 99 ? "99+" : String(unreadNotifications.value),
);

async function loadUnreadNotifications() {
  try {
    const payload = await fetchUserNotifications({
      page: 1,
      per_page: 5,
    });
    unreadNotifications.value = Number(payload?.unread_count || 0);
  } catch (error) {
    console.warn("Unable to load unread notification count:", error);
  }
}

function handleNotificationRefresh() {
  loadUnreadNotifications();
}

const isActive = (path) => {
  return route.path === path || route.path.startsWith(path + "/");
};

const handleNavigate = () => {
  emit("close");
};

const openLogoutConfirm = () => {
  logoutConfirmOpen.value = true;
};

onMounted(() => {
  loadUnreadNotifications();

  window.addEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationRefresh,
  );
  window.addEventListener("focus", handleNotificationRefresh);

  unreadPollTimer = window.setInterval(loadUnreadNotifications, 30000);
});

watch(
  () => route.fullPath,
  () => loadUnreadNotifications(),
);

onBeforeUnmount(() => {
  window.removeEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationRefresh,
  );
  window.removeEventListener("focus", handleNotificationRefresh);

  if (unreadPollTimer) {
    window.clearInterval(unreadPollTimer);
  }
});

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

.brand-logo {
  display: block;
  width: 38px;
  height: 38px;
  flex-shrink: 0;
  object-fit: contain;
  object-position: center;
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

.notification-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 23px;
  height: 22px;
  margin-left: auto;
  padding: 0 0.4rem;
  border-radius: 999px;
  background: #ff4444;
  color: #ffffff;
  box-shadow: 0 0 0 2px var(--bg-secondary);
  font-size: 0.68rem;
  font-weight: 800;
  line-height: 1;
}

/* ✅ Fixed: logout button sized to sidebar width, no overflow */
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
  width: calc(100% - 2rem); /* 100% minus 1rem left + 1rem right */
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
    width: calc(100% - 2rem); /* still fits inside sidebar */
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

  .brand-logo {
    width: 31px;
    height: 31px;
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
    width: calc(100% - 1rem); /* 100% minus 0.5rem left/right */
  }
}
</style>
