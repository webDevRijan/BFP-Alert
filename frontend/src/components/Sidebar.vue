<template>
  <aside class="sidebar" :class="{ visible: isOpen }">
    <div class="sidebar-header">
      <div class="sidebar-logo">
        <img
          :src="brandLogo"
          class="brand-logo"
          alt="BFP-Alert logo"
          width="38"
          height="38"
        />
        <div>
          <span class="logo-text">BFP-Alert</span>
          <small class="role-text">{{ userRoleLabel }}</small>
        </div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div v-for="section in navigation" :key="section.title" class="nav-section">
        <p class="nav-section-title">{{ section.title }}</p>

        <router-link
          v-for="item in section.items"
          :key="item.to"
          :to="item.to"
          class="nav-item"
          :class="{ active: isActive(item.to) }"
          @click="handleNavigate"
        >
          <component :is="item.icon" size="18" class="nav-icon" />
          <span>{{ item.label }}</span>
        </router-link>
      </div>
    </nav>

    <button class="logout-btn" type="button" @click="logoutConfirmOpen = true">
      <LogOut size="18" class="nav-icon" />
      <span>Logout</span>
    </button>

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
import { computed, ref } from "vue";
import { useRoute } from "vue-router";
import logoDark from "../assets/branding/bfp-alert-logo-dark.png";
import logoLight from "../assets/branding/bfp-alert-logo-light.png";
import ConfirmationModal from "./ConfirmationModal.vue";
import { AuthService } from "../services/auth";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";
import {
  AlertCircle,
  BarChart3,
  BrainCircuit,
  Bell,
  Building2,
  LayoutDashboard,
  LogOut,
  MapPin,
  Megaphone,
  MessagesSquare,
  RadioTower,
  Archive,
  Siren,
  Server,
  Settings,
  User,
  Users,
} from "lucide-vue-next";

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(["close"]);
const route = useRoute();
const { logout, userRole, userRoleLabel } = useAuth();
const { theme } = useTheme();
const brandLogo = computed(() =>
  theme.value === "dark" ? logoDark : logoLight,
);

const logoutConfirmOpen = ref(false);

const navigation = computed(() => {
  if (userRole.value === ROLES.SYSTEM_ADMINISTRATOR) {
    return [
      {
        title: "System",
        items: [
          { to: "/admin/users", label: "Users & Roles", icon: Users },
          { to: "/admin/logs", label: "Security Logs", icon: Server },
          { to: "/admin/settings", label: "System Settings", icon: Settings },
        ],
      },
      {
        title: "Account",
        items: [{ to: "/admin/profile", label: "Profile", icon: User }],
      },
    ];
  }

  const operations = [
    { to: "/admin/dashboard", label: "Operational Dashboard", icon: LayoutDashboard },
    { to: "/admin/analytics", label: "Analytics", icon: BarChart3 },
    { to: "/admin/records", label: "Incident Records", icon: Archive },
    { to: "/admin/incidents", label: "Incidents", icon: AlertCircle },
    { to: "/admin/reports", label: "Report Verification", icon: BarChart3 },
    { to: "/admin/ai-assessments", label: "AI Assessments", icon: BrainCircuit },
    { to: "/admin/stations", label: "Station Readiness", icon: Building2 },
    { to: "/admin/personnel", label: "Personnel", icon: Users },
    { to: "/admin/communication", label: "BFP Communication", icon: MessagesSquare },
    { to: "/admin/notifications", label: "Notifications", icon: Bell },
  ];

  if ([ROLES.PROVINCIAL_OPERATIONS_ADMIN, ROLES.PROVINCIAL_BFP_ADMINISTRATOR].includes(userRole.value)) {
    operations.splice(3, 0, { to: "/admin/dispatch", label: "Provincial Dispatch", icon: RadioTower });
  }
  if (userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR) {
    operations.splice(3, 0, { to: "/admin/station-assignments", label: "Station Assignments", icon: Siren });
  }

  const sections = [{ title: "Operations", items: operations }];

  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    sections.push({
      title: "Provincial Management",
      items: [
        { to: "/admin/users", label: "Operational Accounts", icon: Users },
        { to: "/admin/barangays", label: "Jurisdictions", icon: MapPin },
        { to: "/admin/announcements", label: "Announcements", icon: Megaphone },
        { to: "/admin/logs", label: "Operational Logs", icon: Server },
      ],
    });
  } else if (userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR) {
    sections.push({ title: "Station Management", items: [
      { to: "/admin/users", label: "Station Accounts", icon: Users },
    ]});
  }

  sections.push({ title: "Account", items: [
    { to: "/admin/profile", label: "Profile", icon: User },
    { to: "/admin/settings", label: "Settings", icon: Settings },
  ]});

  return sections;
});

function isActive(path) {
  return route.path === path || route.path.startsWith(`${path}/`);
}

function handleNavigate() {
  emit("close");
}

async function confirmLogout() {
  try {
    await AuthService.logout();
  } catch (error) {
    console.error("Logout API error:", error);
  } finally {
    logout();
    logoutConfirmOpen.value = false;
    emit("close");
    window.location.href = "/";
  }
}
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
    width: calc(100% - 1rem);
  }
}

.role-text {
  display: block;
  margin-top: 0.15rem;
  color: var(--text-secondary);
  font-size: 0.7rem;
  font-weight: 600;
}

</style>
