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
        <div class="sidebar-brand-copy">
          <span class="logo-text">BFP-Alert</span>
          <span class="citizen-name" :title="citizenName">{{ citizenName }}</span>
        </div>
      </div>
    </div>

    <!-- Navigation Sections -->
    <nav
      ref="navigationRef"
      class="sidebar-nav"
      @scroll="saveScrollPosition"
    >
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
      :loading="isLoggingOut"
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
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import logoDark from "../assets/branding/bfp-alert-logo-dark.png";
import logoLight from "../assets/branding/bfp-alert-logo-light.png";
import ConfirmationModal from "./ConfirmationModal.vue";
import { AuthService } from "../services/auth";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import { useSidebarScrollPosition } from "../composables/useSidebarScrollPosition";
import { subscribeUser } from "../realtime/echo";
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
const { user, logout } = useAuth();
const { theme } = useTheme();
const { navigationRef, saveScrollPosition } = useSidebarScrollPosition(
  "citizen",
  user,
);
const brandLogo = computed(() =>
  theme.value === "dark" ? logoDark : logoLight,
);

const citizenName = computed(() => {
  const name = String(user.value?.name || "").trim();
  return name || "Citizen";
});

const logoutConfirmOpen = ref(false);
const isLoggingOut = ref(false);
const unreadNotifications = ref(0);

const BADGE_CACHE_VERSION = 1;
const BADGE_CACHE_TTL_MS = 60_000;
const BADGE_FALLBACK_SYNC_MS = 120_000;
const BADGE_EVENT_DEBOUNCE_MS = 350;

let unsubscribeUserNotifications = null;
let unreadRefreshTimer = null;
let fallbackSyncTimer = null;
let unreadRequest = null;

const unreadBadgeText = computed(() =>
  unreadNotifications.value > 99 ? "99+" : String(unreadNotifications.value),
);

function badgeCacheKey() {
  const identity = user.value?.id || "anonymous";
  return `bfp-alert:citizen-sidebar-badges:v${BADGE_CACHE_VERSION}:${identity}`;
}

function readBadgeCache() {
  try {
    const raw = window.sessionStorage.getItem(badgeCacheKey());
    if (!raw) return null;

    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === "object" ? parsed : null;
  } catch {
    return null;
  }
}

function writeBadgeCache(value) {
  try {
    window.sessionStorage.setItem(
      badgeCacheKey(),
      JSON.stringify({
        unread: Math.max(0, Number(value || 0)),
        updatedAt: Date.now(),
      }),
    );
  } catch {
    // Session storage is only a UI optimization. Realtime/API updates continue
    // normally if storage is unavailable.
  }
}

function hydrateBadgeCache() {
  const cache = readBadgeCache();
  if (!cache) return;

  unreadNotifications.value = Math.max(0, Number(cache.unread || 0));
}

function cachedBadgeIsFresh() {
  const updatedAt = Number(readBadgeCache()?.updatedAt || 0);
  return updatedAt > 0 && Date.now() - updatedAt < BADGE_CACHE_TTL_MS;
}

function rememberUnreadCount(value) {
  const count = Math.max(0, Number(value || 0));
  unreadNotifications.value = count;
  writeBadgeCache(count);
  return count;
}

async function loadUnreadNotifications({ staleOnly = false } = {}) {
  if (staleOnly && cachedBadgeIsFresh()) return;
  if (unreadRequest) return unreadRequest;

  unreadRequest = (async () => {
    try {
      const payload = await fetchUserNotifications({
        page: 1,
        per_page: 5,
      });

      rememberUnreadCount(payload?.unread_count || 0);
    } catch (error) {
      console.warn("Unable to load unread notification count:", error);
    } finally {
      unreadRequest = null;
    }
  })();

  return unreadRequest;
}

function scheduleUnreadRefresh() {
  if (unreadRefreshTimer) {
    window.clearTimeout(unreadRefreshTimer);
  }

  unreadRefreshTimer = window.setTimeout(() => {
    unreadRefreshTimer = null;
    loadUnreadNotifications();
  }, BADGE_EVENT_DEBOUNCE_MS);
}

function handleNotificationRefresh() {
  scheduleUnreadRefresh();
}

function handleWindowFocus() {
  // Reverb is the primary live-update path. Focus only repairs a value that
  // became stale while the browser was inactive.
  loadUnreadNotifications({ staleOnly: true });
}

const isActive = (path) => {
  return route.path === path || route.path.startsWith(path + "/");
};

const handleNavigate = () => {
  saveScrollPosition();
  emit("close");
};

const openLogoutConfirm = () => {
  logoutConfirmOpen.value = true;
};

onMounted(() => {
  // Restore the last known value immediately. Citizen pages currently remount
  // their layout/sidebar during route navigation, so this prevents the badge
  // from visibly resetting while moving between pages.
  hydrateBadgeCache();

  // Only fetch when the cached value is missing or older than the TTL.
  loadUnreadNotifications({ staleOnly: true });

  // Reverb is the primary source of live notification changes.
  unsubscribeUserNotifications = subscribeUser(user.value?.id, {
    onNotification: scheduleUnreadRefresh,
  });

  // Local notification actions (mark read / mark all read) refresh the same
  // badge without waiting for the fallback timer.
  window.addEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationRefresh,
  );
  window.addEventListener("focus", handleWindowFocus);

  // Slow recovery sync only. This protects against missed websocket events,
  // temporary disconnects, or browser background suspension.
  fallbackSyncTimer = window.setInterval(
    () => loadUnreadNotifications({ staleOnly: true }),
    BADGE_FALLBACK_SYNC_MS,
  );
});

onBeforeUnmount(() => {
  if (unreadRefreshTimer) {
    window.clearTimeout(unreadRefreshTimer);
  }

  if (fallbackSyncTimer) {
    window.clearInterval(fallbackSyncTimer);
  }

  window.removeEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationRefresh,
  );
  window.removeEventListener("focus", handleWindowFocus);

  unsubscribeUserNotifications?.();
});

const confirmLogout = async () => {
  if (isLoggingOut.value) return;
  isLoggingOut.value = true;

  try {
    await AuthService.logout();
  } catch (error) {
    console.error("Logout API error:", error);
  } finally {
    try {
      window.sessionStorage.removeItem(badgeCacheKey());
    } catch {
      // Ignore storage failures during logout.
    }

    logout();
    localStorage.removeItem("token");
    localStorage.removeItem("user");

    logoutConfirmOpen.value = false;
    emit("close");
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
  height: 100dvh;
  overflow: hidden;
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
  display: flex;
  align-items: center;
  height: 75px;
  min-height: 75px;
  padding: 0 1.5rem;
  border-bottom: 1px solid var(--border-light);
  box-sizing: border-box;
}

.sidebar-logo {
  display: flex;
  align-items: center;
  width: 100%;
  min-width: 0;
  gap: 0.75rem;
}

.brand-logo {
  display: block;
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  object-fit: contain;
  object-position: center;
}

.sidebar-brand-copy {
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  justify-content: center;
  gap: 0.18rem;
}

.logo-text {
  overflow: hidden;
  color: var(--text-primary);
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -0.5px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.citizen-name {
  display: block;
  max-width: 100%;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: 0.72rem;
  font-weight: 500;
  line-height: 1.15;
  letter-spacing: 0;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sidebar-nav {
  flex: 1;
  min-height: 0;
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
  flex-shrink: 0;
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
    min-height: 44px;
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
    height: 75px;
    min-height: 75px;
    padding: 0 1rem;
  }

  .sidebar-logo {
    gap: 0.5rem;
  }

  .logo-text {
    font-size: 0.85rem;
  }

  .citizen-name {
    font-size: 0.66rem;
  }

  .brand-logo {
    width: 31px;
    height: 31px;
    flex-basis: 31px;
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
    min-height: 44px;
    padding: 0.5rem;
    font-size: 0.75rem;
    width: calc(100% - 1rem); /* 100% minus 0.5rem left/right */
  }
}
</style>
