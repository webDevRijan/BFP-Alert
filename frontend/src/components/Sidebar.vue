<template>
  <aside
    class="sidebar"
    :class="{
      visible: isOpen,
      'compact-ui': compactLayout,
      'reduce-motion-ui': reducedMotion,
    }"
  >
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
          <small class="role-text">{{ localizedRoleLabel }}</small>
        </div>
      </div>
    </div>

    <nav
      ref="navigationRef"
      class="sidebar-nav"
      @scroll="saveScrollPosition"
    >
      <div
        v-for="section in navigation"
        :key="section.title"
        class="nav-section"
      >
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
          <span class="nav-label">{{ item.label }}</span>
          <span
            v-if="item.badge"
            class="notification-badge"
            :class="item.badgeKind || 'verification'"
            :title="item.badgeLabel"
            :aria-label="item.badgeLabel"
          >
            {{ formatBadge(item.badge) }}
          </span>
        </router-link>
      </div>
    </nav>

    <button class="logout-btn" type="button" @click="logoutConfirmOpen = true">
      <LogOut size="18" class="nav-icon" />
      <span>{{ t("sidebar.logout") }}</span>
    </button>

    <ConfirmationModal
      v-model="logoutConfirmOpen"
      variant="primary"
      :loading="isLoggingOut"
      :title="t('sidebar.logoutTitle')"
      :description="t('sidebar.logoutDescription')"
      :confirm-text="t('sidebar.logoutConfirm')"
      :cancel-text="t('sidebar.logoutStay')"
      :close-on-overlay="true"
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
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { useSidebarScrollPosition } from "../composables/useSidebarScrollPosition";
import { DISPATCH_ROLES, ROLES, VERIFICATION_ROLES } from "../constants/roles";
import { fetchAdminIncidents } from "../services/incidents";
import { fetchDispatchQueue } from "../services/operations";
import { fetchAdminReports } from "../services/reports";
import { fetchEmergencyAlerts } from "../services/fireSos";
import { subscribeOperations, subscribeUser } from "../realtime/echo";
import {
  fetchUserNotifications,
  NOTIFICATIONS_CHANGED_EVENT,
} from "../services/userNotifications";
import {
  AlertCircle,
  BarChart3,
  BrainCircuit,
  ClipboardCheck,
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

const messages = {
  en: {
    "sidebar.systemAdministration": "System Administration",
    "sidebar.account": "Account",
    "sidebar.responseOperations": "Response Operations",
    "sidebar.resources": "Resources",
    "sidebar.recordsInsights": "Records & Insights",
    "sidebar.provincialManagement": "Provincial Management",
    "sidebar.stationManagement": "Station Management",

    "sidebar.usersRoles": "Users & Roles",
    "sidebar.securityLogs": "Security Logs",
    "sidebar.systemSettings": "System Settings",
    "sidebar.profile": "Profile",
    "sidebar.operationalDashboard": "Operational Dashboard",
    "sidebar.reportVerification": "Report Verification",
    "sidebar.emergencyAlerts": "Emergency Fire Alerts",
    "sidebar.aiAssessments": "AI Assessments",
    "sidebar.provincialDispatch": "Provincial Dispatch",
    "sidebar.stationAssignments": "Station Assignments",
    "sidebar.activeIncidents": "Active Incidents",
    "sidebar.communication": "BFP Communication",
    "sidebar.notifications": "Notifications",
    "sidebar.stationReadiness": "Station Readiness",
    "sidebar.personnel": "Personnel",
    "sidebar.incidentRecords": "Incident Records",
    "sidebar.analytics": "Analytics",
    "sidebar.fireHeatmap": "Fire Heatmap",
    "sidebar.operationalAccounts": "Operational Accounts",
    "sidebar.jurisdictions": "Jurisdictions",
    "sidebar.announcements": "Announcements",
    "sidebar.operationalLogs": "Operational Logs",
    "sidebar.stationAccounts": "Station Accounts",
    "sidebar.settings": "Settings",

    "sidebar.badgeVerificationOne": "{count} report awaiting verification",
    "sidebar.badgeVerification": "{count} reports awaiting verification",
    "sidebar.badgeDispatchOne":
      "{count} incident needs provincial dispatch attention",
    "sidebar.badgeDispatch":
      "{count} incidents need provincial dispatch attention",
    "sidebar.badgeActiveOne": "{count} active operational incident",
    "sidebar.badgeActive": "{count} active operational incidents",
    "sidebar.badgeSosOne": "{count} unclaimed Fire SOS alert",
    "sidebar.badgeSos": "{count} unclaimed Fire SOS alerts",
    "sidebar.badgeNotificationOne": "{count} unread notification",
    "sidebar.badgeNotification": "{count} unread notifications",

    "sidebar.logout": "Logout",
    "sidebar.logoutTitle": "Log out?",
    "sidebar.logoutDescription": "You will be returned to the landing page.",
    "sidebar.logoutConfirm": "Log out",
    "sidebar.logoutStay": "Stay",

    "role.bfpPersonnel": "BFP Personnel",
    "role.municipal": "Municipal/City BFP Administrator",
    "role.provincialOps": "Provincial Operations Administrator",
    "role.provincialAdmin": "Provincial BFP Administrator",
    "role.system": "System Administrator",
    "role.unknown": "BFP User",
  },
  fil: {
    "sidebar.systemAdministration": "Pangangasiwa ng Sistema",
    "sidebar.account": "Account",
    "sidebar.responseOperations": "Mga Operasyon sa Pagtugon",
    "sidebar.resources": "Mga Resource",
    "sidebar.recordsInsights": "Mga Record at Insight",
    "sidebar.provincialManagement": "Pamamahalang Panlalawigan",
    "sidebar.stationManagement": "Pamamahala ng Estasyon",

    "sidebar.usersRoles": "Mga User at Role",
    "sidebar.securityLogs": "Security Logs",
    "sidebar.systemSettings": "System Settings",
    "sidebar.profile": "Profile",
    "sidebar.operationalDashboard": "Operational Dashboard",
    "sidebar.reportVerification": "Pag-verify ng Report",
    "sidebar.emergencyAlerts": "Mga Emergency Fire Alert",
    "sidebar.aiAssessments": "AI Assessments",
    "sidebar.provincialDispatch": "Panlalawigang Dispatch",
    "sidebar.stationAssignments": "Mga Takdang-Estasyon",
    "sidebar.activeIncidents": "Aktibong Insidente",
    "sidebar.communication": "Komunikasyon ng BFP",
    "sidebar.notifications": "Mga Notification",
    "sidebar.stationReadiness": "Kahandaan ng Estasyon",
    "sidebar.personnel": "Personnel",
    "sidebar.incidentRecords": "Mga Incident Record",
    "sidebar.analytics": "Analytics",
    "sidebar.fireHeatmap": "Heatmap ng Sunog",
    "sidebar.operationalAccounts": "Mga Operational Account",
    "sidebar.jurisdictions": "Mga Hurisdiksyon",
    "sidebar.announcements": "Mga Anunsyo",
    "sidebar.operationalLogs": "Operational Logs",
    "sidebar.stationAccounts": "Mga Station Account",
    "sidebar.settings": "Settings",

    "sidebar.badgeVerificationOne":
      "{count} report ang naghihintay ng verification",
    "sidebar.badgeVerification":
      "{count} reports ang naghihintay ng verification",
    "sidebar.badgeDispatchOne":
      "{count} incident ang nangangailangan ng provincial dispatch action",
    "sidebar.badgeDispatch":
      "{count} incidents ang nangangailangan ng provincial dispatch action",
    "sidebar.badgeActiveOne": "{count} aktibong operational incident",
    "sidebar.badgeActive": "{count} aktibong operational incidents",
    "sidebar.badgeSosOne": "{count} Fire SOS alert ang hindi pa na-claim",
    "sidebar.badgeSos": "{count} Fire SOS alerts ang hindi pa na-claim",
    "sidebar.badgeNotificationOne": "{count} hindi pa nababasang notification",
    "sidebar.badgeNotification": "{count} hindi pa nababasang notifications",

    "sidebar.logout": "Mag-logout",
    "sidebar.logoutTitle": "Mag-logout?",
    "sidebar.logoutDescription": "Babalik ka sa landing page.",
    "sidebar.logoutConfirm": "Mag-logout",
    "sidebar.logoutStay": "Manatili",

    "role.bfpPersonnel": "BFP Personnel",
    "role.municipal": "Municipal/City BFP Administrator",
    "role.provincialOps": "Provincial Operations Administrator",
    "role.provincialAdmin": "Provincial BFP Administrator",
    "role.system": "System Administrator",
    "role.unknown": "BFP User",
  },
};

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(["close"]);
const route = useRoute();
const { logout, user, userRole, userRoleLabel } = useAuth();
const { theme, compactLayout, reducedMotion } = useTheme();
const { t } = useI18n(messages);
const { navigationRef, saveScrollPosition } = useSidebarScrollPosition(
  "admin",
  user,
);

const brandLogo = computed(() =>
  theme.value === "dark" ? logoDark : logoLight,
);

const logoutConfirmOpen = ref(false);
const isLoggingOut = ref(false);
const pendingVerificationCount = ref(0);
const unclaimedSosCount = ref(0);
const dispatchAttentionCount = ref(0);
const activeIncidentCount = ref(0);
const unreadNotificationCount = ref(0);

const BADGE_CACHE_VERSION = 2;
const BADGE_CACHE_TTL_MS = 60_000;
const BADGE_FALLBACK_SYNC_MS = 120_000;
const BADGE_EVENT_DEBOUNCE_MS = 350;

let unsubscribeOperations = null;
let unsubscribeUserNotifications = null;
let badgeRefreshTimer = null;
let fallbackSyncTimer = null;
const queuedBadgeRefreshes = new Set();
const badgeRequests = new Map();

const canVerifyReports = computed(() =>
  VERIFICATION_ROLES.includes(userRole.value),
);

const canCoordinateDispatch = computed(
  () =>
    DISPATCH_ROLES.includes(userRole.value) &&
    userRole.value !== ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
);

const isSystemAdmin = computed(
  () => userRole.value === ROLES.SYSTEM_ADMINISTRATOR,
);

const isBfpPersonnel = computed(() => userRole.value === ROLES.BFP_PERSONNEL);

const localizedRoleLabel = computed(() => {
  const key = {
    [ROLES.BFP_PERSONNEL]: "role.bfpPersonnel",
    [ROLES.MUNICIPAL_BFP_ADMINISTRATOR]: "role.municipal",
    [ROLES.LEGACY_BFP_ADMINISTRATOR]: "role.municipal",
    [ROLES.PROVINCIAL_OPERATIONS_ADMIN]: "role.provincialOps",
    [ROLES.PROVINCIAL_BFP_ADMINISTRATOR]: "role.provincialAdmin",
    [ROLES.SYSTEM_ADMINISTRATOR]: "role.system",
  }[userRole.value];

  return key ? t(key) : userRoleLabel.value || t("role.unknown");
});

function badgeLabel(kind, count) {
  const singular = Number(count) === 1;
  const key = {
    sos: singular ? "sidebar.badgeSosOne" : "sidebar.badgeSos",
    verification: singular
      ? "sidebar.badgeVerificationOne"
      : "sidebar.badgeVerification",
    dispatch: singular ? "sidebar.badgeDispatchOne" : "sidebar.badgeDispatch",
    active: singular ? "sidebar.badgeActiveOne" : "sidebar.badgeActive",
    notification: singular
      ? "sidebar.badgeNotificationOne"
      : "sidebar.badgeNotification",
  }[kind];

  return t(key, { count });
}

const navigation = computed(() => {
  if (isSystemAdmin.value) {
    return [
      {
        title: t("sidebar.systemAdministration"),
        items: [
          { to: "/admin/users", label: t("sidebar.usersRoles"), icon: Users },
          { to: "/admin/logs", label: t("sidebar.securityLogs"), icon: Server },
          {
            to: "/admin/settings",
            label: t("sidebar.systemSettings"),
            icon: Settings,
          },
        ],
      },
      {
        title: t("sidebar.account"),
        items: [
          { to: "/admin/profile", label: t("sidebar.profile"), icon: User },
        ],
      },
    ];
  }

  const responseOperations = [
    {
      to: "/admin/dashboard",
      label: t("sidebar.operationalDashboard"),
      icon: LayoutDashboard,
    },
    ...(isBfpPersonnel.value
      ? []
      : [
          {
            to: "/admin/emergency-alerts",
            label: t("sidebar.emergencyAlerts"),
            icon: Siren,
            badge: unclaimedSosCount.value,
            badgeKind: "sos",
            badgeLabel: badgeLabel("sos", unclaimedSosCount.value),
          },
          {
            to: "/admin/reports",
            label: t("sidebar.reportVerification"),
            icon: ClipboardCheck,
            badge: canVerifyReports.value ? pendingVerificationCount.value : 0,
            badgeKind: "verification",
            badgeLabel: badgeLabel(
              "verification",
              pendingVerificationCount.value,
            ),
          },
          {
            to: "/admin/ai-assessments",
            label: t("sidebar.aiAssessments"),
            icon: BrainCircuit,
          },
        ]),
  ];

  if (canCoordinateDispatch.value) {
    responseOperations.push({
      to: "/admin/dispatch",
      label: t("sidebar.provincialDispatch"),
      icon: RadioTower,
      badge: dispatchAttentionCount.value,
      badgeKind: "dispatch",
      badgeLabel: badgeLabel("dispatch", dispatchAttentionCount.value),
    });
  }

  if (userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR) {
    responseOperations.push({
      to: "/admin/station-assignments",
      label: t("sidebar.stationAssignments"),
      icon: Siren,
    });
  }

  responseOperations.push(
    {
      to: "/admin/incidents",
      label: t("sidebar.activeIncidents"),
      icon: AlertCircle,
      badge: activeIncidentCount.value,
      badgeKind: "active",
      badgeLabel: badgeLabel("active", activeIncidentCount.value),
    },
    {
      to: "/admin/communication",
      label: t("sidebar.communication"),
      icon: MessagesSquare,
    },
    {
      to: "/admin/notifications",
      label: t("sidebar.notifications"),
      icon: Bell,
      badge: unreadNotificationCount.value,
      badgeKind: "notifications",
      badgeLabel: badgeLabel("notification", unreadNotificationCount.value),
    },
  );

  const sections = [
    {
      title: t("sidebar.responseOperations"),
      items: responseOperations,
    },
    {
      title: t("sidebar.resources"),
      items: [
        ...(isBfpPersonnel.value
          ? []
          : [
              {
                to: "/admin/stations",
                label: t("sidebar.stationReadiness"),
                icon: Building2,
              },
            ]),
        { to: "/admin/personnel", label: t("sidebar.personnel"), icon: Users },
      ],
    },
    ...(isBfpPersonnel.value
      ? []
      : [
          {
            title: t("sidebar.recordsInsights"),
            items: [
              {
                to: "/admin/records",
                label: t("sidebar.incidentRecords"),
                icon: Archive,
              },
              {
                to: "/admin/fire-heatmap",
                label: t("sidebar.fireHeatmap"),
                icon: MapPin,
              },
              {
                to: "/admin/analytics",
                label: t("sidebar.analytics"),
                icon: BarChart3,
              },
            ],
          },
        ]),
  ];

  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    sections.push({
      title: t("sidebar.provincialManagement"),
      items: [
        {
          to: "/admin/users",
          label: t("sidebar.operationalAccounts"),
          icon: Users,
        },
        {
          to: "/admin/barangays",
          label: t("sidebar.jurisdictions"),
          icon: MapPin,
        },
        {
          to: "/admin/announcements",
          label: t("sidebar.announcements"),
          icon: Megaphone,
        },
        {
          to: "/admin/logs",
          label: t("sidebar.operationalLogs"),
          icon: Server,
        },
      ],
    });
  } else if (userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR) {
    sections.push({
      title: t("sidebar.stationManagement"),
      items: [
        {
          to: "/admin/users",
          label: t("sidebar.stationAccounts"),
          icon: Users,
        },
        {
          to: "/admin/announcements",
          label: t("sidebar.announcements"),
          icon: Megaphone,
        },
        {
          to: "/admin/logs",
          label: t("sidebar.operationalLogs"),
          icon: Server,
        },
      ],
    });
  } else if (userRole.value === ROLES.LEGACY_BFP_ADMINISTRATOR) {
    sections.push({
      title: t("sidebar.stationManagement"),
      items: [
        {
          to: "/admin/announcements",
          label: t("sidebar.announcements"),
          icon: Megaphone,
        },
      ],
    });
  }

  sections.push({
    title: t("sidebar.account"),
    items: [
      { to: "/admin/profile", label: t("sidebar.profile"), icon: User },
      { to: "/admin/settings", label: t("sidebar.settings"), icon: Settings },
    ],
  });

  return sections;
});

function formatBadge(value) {
  const count = Number(value || 0);
  return count > 99 ? "99+" : String(count);
}

function badgeCacheKey() {
  const identity = user.value?.id || "anonymous";
  const role = userRole.value || "unknown";
  return `bfp-alert:sidebar-badges:v${BADGE_CACHE_VERSION}:${identity}:${role}`;
}

function readBadgeCache() {
  try {
    const raw = window.sessionStorage.getItem(badgeCacheKey());
    if (!raw) return {};

    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === "object" ? parsed : {};
  } catch {
    return {};
  }
}

function writeBadgeCache(cache) {
  try {
    window.sessionStorage.setItem(badgeCacheKey(), JSON.stringify(cache));
  } catch {
    // Session storage is an optimization only. Realtime/API behavior continues
    // normally when the browser blocks storage.
  }
}

function hydrateBadgeCache() {
  if (isSystemAdmin.value) return;

  const cache = readBadgeCache();
  pendingVerificationCount.value = Number(cache.verification?.value || 0);
  unclaimedSosCount.value = Number(cache.sos?.value || 0);
  activeIncidentCount.value = Number(cache.active?.value || 0);
  dispatchAttentionCount.value = Number(cache.dispatch?.value || 0);
  unreadNotificationCount.value = Number(cache.notifications?.value || 0);
}

function cachedBadgeIsFresh(kind) {
  const updatedAt = Number(readBadgeCache()?.[kind]?.updatedAt || 0);
  return updatedAt > 0 && Date.now() - updatedAt < BADGE_CACHE_TTL_MS;
}

function rememberBadge(kind, value) {
  const count = Math.max(0, Number(value || 0));
  const cache = readBadgeCache();

  cache[kind] = {
    value: count,
    updatedAt: Date.now(),
  };

  writeBadgeCache(cache);
  return count;
}

function runBadgeRequest(kind, task) {
  if (badgeRequests.has(kind)) {
    return badgeRequests.get(kind);
  }

  const request = Promise.resolve()
    .then(task)
    .finally(() => {
      if (badgeRequests.get(kind) === request) {
        badgeRequests.delete(kind);
      }
    });

  badgeRequests.set(kind, request);
  return request;
}

async function loadSosBadge() {
  if (isBfpPersonnel.value || isSystemAdmin.value) {
    unclaimedSosCount.value = 0;
    return;
  }
  return runBadgeRequest("sos", async () => {
    try {
      const data = await fetchEmergencyAlerts();
      unclaimedSosCount.value = rememberBadge("sos", data?.unclaimed_count ?? (data?.alerts || []).filter(
        (alert) => ["new", "acknowledged"].includes(alert.status) && !alert.claimed_by
      ).length);
    } catch (error) {
      console.warn("Unable to refresh Fire SOS badge:", error);
    }
  });
}

async function loadVerificationBadge() {
  if (!canVerifyReports.value) {
    pendingVerificationCount.value = 0;
    rememberBadge("verification", 0);
    return;
  }

  return runBadgeRequest("verification", async () => {
    try {
      const data = await fetchAdminReports({
        status: "pending",
        page: 1,
        per_page: 5,
      });

      pendingVerificationCount.value = rememberBadge(
        "verification",
        data?.counts?.pending || 0,
      );
    } catch (error) {
      console.warn("Unable to refresh report verification badge:", error);
    }
  });
}

async function loadActiveIncidentBadge() {
  if (isSystemAdmin.value) {
    activeIncidentCount.value = 0;
    return;
  }

  return runBadgeRequest("active", async () => {
    try {
      const data = await fetchAdminIncidents({
        page: 1,
        per_page: 5,
      });

      const counts = data?.counts || {};
      let activeCount;

      if (counts.active != null) {
        activeCount = Number(counts.active || 0);
      } else {
        // Backward-compatible fallback for deployments that do not yet expose
        // the aggregate `active` count.
        activeCount =
          Number(counts.verified || 0) +
          Number(counts.dispatching || 0) +
          Number(counts.assigned || 0) +
          Number(counts.responding || 0) +
          Number(counts.on_scene || 0) +
          Number(counts.contained || 0);
      }

      activeIncidentCount.value = rememberBadge("active", activeCount);
    } catch (error) {
      console.warn("Unable to refresh active incident badge:", error);
    }
  });
}

async function loadDispatchBadge() {
  if (!canCoordinateDispatch.value) {
    dispatchAttentionCount.value = 0;
    rememberBadge("dispatch", 0);
    return;
  }

  return runBadgeRequest("dispatch", async () => {
    try {
      const data = await fetchDispatchQueue({
        page: 1,
        per_page: 100,
      });

      let attentionCount;

      if (data?.counts?.attention_required != null) {
        attentionCount = Number(data.counts.attention_required || 0);
      } else {
        // Backward-compatible fallback. Only verified or dispatching incidents
        // without an active dispatch claim should create an attention badge.
        attentionCount = (data?.incidents || []).filter((item) => {
          const status = String(item?.status || "").toLowerCase();
          return (
            ["verified", "dispatching"].includes(status) &&
            !item?.dispatch_claim?.active
          );
        }).length;
      }

      dispatchAttentionCount.value = rememberBadge("dispatch", attentionCount);
    } catch (error) {
      console.warn("Unable to refresh provincial dispatch badge:", error);
    }
  });
}

async function loadNotificationBadge() {
  if (isSystemAdmin.value) {
    unreadNotificationCount.value = 0;
    return;
  }

  return runBadgeRequest("notifications", async () => {
    try {
      const data = await fetchUserNotifications({
        page: 1,
        per_page: 5,
      });

      unreadNotificationCount.value = rememberBadge(
        "notifications",
        data?.unread_count || 0,
      );
    } catch (error) {
      console.warn("Unable to refresh notification badge:", error);
    }
  });
}

function badgeLoader(kind) {
  return {
    sos: loadSosBadge,
    verification: loadVerificationBadge,
    active: loadActiveIncidentBadge,
    dispatch: loadDispatchBadge,
    notifications: loadNotificationBadge,
  }[kind];
}

async function refreshBadgeKinds(kinds, { staleOnly = false } = {}) {
  if (isSystemAdmin.value) return;

  const uniqueKinds = [...new Set(kinds)].filter((kind) => {
    if (kind === "sos" && isBfpPersonnel.value) return false;
    if (kind === "verification" && !canVerifyReports.value) return false;
    if (kind === "dispatch" && !canCoordinateDispatch.value) return false;
    return !staleOnly || !cachedBadgeIsFresh(kind);
  });

  await Promise.allSettled(
    uniqueKinds.map((kind) => badgeLoader(kind)?.()).filter(Boolean),
  );
}

function loadBadgeCounts(options = {}) {
  return refreshBadgeKinds(
    ["sos", "verification", "active", "dispatch", "notifications"],
    options,
  );
}

function scheduleBadgeRefresh(kinds) {
  if (isSystemAdmin.value) return;

  for (const kind of Array.isArray(kinds) ? kinds : [kinds]) {
    if (kind) queuedBadgeRefreshes.add(kind);
  }

  if (badgeRefreshTimer) {
    window.clearTimeout(badgeRefreshTimer);
  }

  badgeRefreshTimer = window.setTimeout(() => {
    badgeRefreshTimer = null;
    const kindsToRefresh = [...queuedBadgeRefreshes];
    queuedBadgeRefreshes.clear();
    refreshBadgeKinds(kindsToRefresh);
  }, BADGE_EVENT_DEBOUNCE_MS);
}

function handleReportRealtimeUpdate() {
  scheduleBadgeRefresh("verification");
}

function handleIncidentRealtimeUpdate() {
  scheduleBadgeRefresh(["active", "dispatch"]);
}

function handleNotificationsChanged() {
  scheduleBadgeRefresh(["notifications", "sos"]);
}

function handleSosChanged() {
  scheduleBadgeRefresh("sos");
}

function handleWindowFocus() {
  // Reverb is the primary live-update path. Focus only repairs values that have
  // become stale while the tab was inactive; it does not force another request
  // on every route navigation/window focus.
  loadBadgeCounts({ staleOnly: true });
}

function isActive(path) {
  return route.path === path || route.path.startsWith(`${path}/`);
}

function handleNavigate() {
  saveScrollPosition();
  emit("close");
}

async function confirmLogout() {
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
    logoutConfirmOpen.value = false;
    emit("close");
    window.location.href = "/";
  }
}

onMounted(() => {
  if (isSystemAdmin.value) return;

  // Restore the previous values before any network request. Because every admin
  // page currently mounts its own AdminLayout, this prevents the sidebar badges
  // from visually resetting to zero during normal route navigation.
  hydrateBadgeCache();

  // Only repair cache entries that are missing or older than the TTL. Fresh
  // navigation within the admin area therefore causes no badge API burst.
  loadBadgeCounts({ staleOnly: true });

  unsubscribeOperations = subscribeOperations({
    onReport: handleReportRealtimeUpdate,
    onIncident: handleIncidentRealtimeUpdate,
  });

  unsubscribeUserNotifications = subscribeUser(user.value?.id, {
    onNotification: () => scheduleBadgeRefresh(["notifications", "sos"]),
  });

  window.addEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationsChanged,
  );
  window.addEventListener("focus", handleWindowFocus);
  window.addEventListener("bfp-alert:sos-alerts-changed", handleSosChanged);

  // Reverb is primary. This slow sync is only a recovery path for a missed
  // websocket event, temporary disconnect, or background-tab suspension.
  fallbackSyncTimer = window.setInterval(
    () => loadBadgeCounts({ staleOnly: true }),
    BADGE_FALLBACK_SYNC_MS,
  );
});

onBeforeUnmount(() => {
  if (badgeRefreshTimer) {
    window.clearTimeout(badgeRefreshTimer);
  }

  if (fallbackSyncTimer) {
    window.clearInterval(fallbackSyncTimer);
  }

  queuedBadgeRefreshes.clear();

  window.removeEventListener(
    NOTIFICATIONS_CHANGED_EVENT,
    handleNotificationsChanged,
  );
  window.removeEventListener("focus", handleWindowFocus);
  window.removeEventListener("bfp-alert:sos-alerts-changed", handleSosChanged);

  unsubscribeOperations?.();
  unsubscribeUserNotifications?.();
});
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

.sidebar-logo > div {
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  justify-content: center;
  gap: 0.16rem;
}

.brand-logo {
  display: block;
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  object-fit: contain;
  object-position: center;
}

.logo-text {
  display: block;
  overflow: hidden;
  color: var(--text-primary);
  font-size: 1rem;
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -0.5px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.role-text {
  overflow: hidden;
  color: var(--text-secondary);
  font-size: 0.68rem;
  line-height: 1.2;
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
  margin: 0 0 0.25rem;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  color: var(--text-secondary);
  letter-spacing: 0.8px;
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

.nav-label {
  min-width: 0;
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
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
  color: #ffffff;
  box-shadow: 0 0 0 2px var(--bg-secondary);
  font-size: 0.68rem;
  font-weight: 800;
  line-height: 1;
}

.notification-badge.verification {
  background: #ff4444;
}
.notification-badge.sos {
  background: #b91c1c;
}

.notification-badge.dispatch {
  background: #ea580c;
}

.notification-badge.active {
  background: #dc2626;
}

.notification-badge.notifications {
  background: #7c3aed;
}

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
  flex-shrink: 0;
}

.logout-btn:hover {
  background-color: #ff4444;
  color: #ffffff;
}

.sidebar.compact-ui .sidebar-nav {
  padding: 1rem 0;
  gap: 1rem;
}

.sidebar.compact-ui .nav-section {
  gap: 0.32rem;
}

.sidebar.compact-ui .nav-item {
  padding-top: 0.58rem;
  padding-bottom: 0.58rem;
}

.sidebar.compact-ui .logout-btn {
  padding-top: 0.7rem;
  padding-bottom: 0.7rem;
}

.sidebar.reduce-motion-ui,
.sidebar.reduce-motion-ui *,
.sidebar.reduce-motion-ui *::before,
.sidebar.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: 0.001ms !important;
}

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

  .role-text {
    font-size: 0.62rem;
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

  .notification-badge {
    min-width: 20px;
    height: 19px;
    padding-inline: 0.3rem;
    font-size: 0.61rem;
  }

  .logout-btn {
    margin: 0.5rem;
    min-height: 44px;
    padding: 0.5rem;
    font-size: 0.75rem;
    width: calc(100% - 1rem);
  }
}
</style>
