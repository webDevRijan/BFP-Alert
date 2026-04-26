import { createRouter, createWebHistory } from "vue-router";
import HomeView from "../views/Home.vue";
import AdminDashboard from "../views/AdminDashboard.vue";
import AdminIncidents from "../views/AdminIncidents.vue";
import AdminReports from "../views/AdminReports.vue";
import AdminUsers from "../views/AdminUsers.vue";
import AdminStations from "../views/AdminStations.vue";
import AdminBarangays from "../views/AdminBarangays.vue";
import AdminAnnouncements from "../views/AdminAnnouncements.vue";
import AdminPersonnel from "../views/AdminPersonnel.vue";
import AdminNotifications from "../views/AdminNotifications.vue";
import AdminLogs from "../views/AdminLogs.vue";
import AdminProfile from "../views/AdminProfile.vue";
import AdminSettings from "../views/AdminSettings.vue";
import ReportView from "../views/Report.vue";
import LoginView from "../views/Login.vue";
import RegisterView from "../views/Register.vue";
import TermsPrivacy from "../views/TermsPrivacy.vue";
import NotFoundView from "../views/NotFound.vue";
import CitizenDashboard from "../views/CitizenDashboard.vue";
import CitizenReportIncident from "../views/CitizenReportIncident.vue";
import CitizenMyReports from "../views/CitizenMyReports.vue";
import CitizenNearbyIncidents from "../views/CitizenNearbyIncidents.vue";
import CitizenHistory from "../views/CitizenHistory.vue";
import CitizenSafetyTips from "../views/CitizenSafetyTips.vue";
import CitizenAnnouncements from "../views/CitizenAnnouncements.vue";
import CitizenHelp from "../views/CitizenHelp.vue";
import CitizenProfile from "../views/CitizenProfile.vue";
import CitizenSettings from "../views/CitizenSettings.vue";
import SafetyTipEvacuation from "../views/SafetyTipEvacuation.vue";
import SafetyTipSmokeDetectors from "../views/SafetyTipSmokeDetectors.vue";
import SafetyTipFireExtinguisher from "../views/SafetyTipFireExtinguisher.vue";
import SafetyTipEmergencyKit from "../views/SafetyTipEmergencyKit.vue";
import SafetyTipMeetingPlace from "../views/SafetyTipMeetingPlace.vue";
import SafetyTipFireEscape from "../views/SafetyTipFireEscape.vue";
import CitizenIncidentDetails from "../views/CitizenIncidentDetails.vue";
import EasterEgg from "../views/EasterEgg.vue";

const routes = [
  { path: "/", name: "Home", component: HomeView },
  { path: "/login", name: "Login", component: LoginView },
  { path: "/register", name: "Register", component: RegisterView },
  { path: "/report", name: "Report", component: ReportView },
  { path: "/terms-privacy", name: "TermsPrivacy", component: TermsPrivacy },
  {
    path: "/admin/dashboard",
    name: "AdminDashboard",
    component: AdminDashboard,
  },
  {
    path: "/admin/incidents",
    name: "AdminIncidents",
    component: AdminIncidents,
  },
  {
    path: "/admin/reports",
    name: "AdminReports",
    component: AdminReports,
  },
  {
    path: "/admin/users",
    name: "AdminUsers",
    component: AdminUsers,
  },
  {
    path: "/admin/stations",
    name: "AdminStations",
    component: AdminStations,
  },
  {
    path: "/admin/barangays",
    name: "AdminBarangays",
    component: AdminBarangays,
  },
  {
    path: "/admin/announcements",
    name: "AdminAnnouncements",
    component: AdminAnnouncements,
  },
  {
    path: "/admin/personnel",
    name: "AdminPersonnel",
    component: AdminPersonnel,
  },
  {
    path: "/admin/notifications",
    name: "AdminNotifications",
    component: AdminNotifications,
  },
  {
    path: "/admin/logs",
    name: "AdminLogs",
    component: AdminLogs,
  },
  {
    path: "/admin/profile",
    name: "AdminProfile",
    component: AdminProfile,
  },
  {
    path: "/admin/settings",
    name: "AdminSettings",
    component: AdminSettings,
  },
  {
    path: "/citizen/dashboard",
    name: "CitizenDashboard",
    component: CitizenDashboard,
  },
  {
    path: "/citizen/report",
    name: "CitizenReportIncident",
    component: CitizenReportIncident,
  },
  {
    path: "/citizen/my-reports",
    name: "CitizenMyReports",
    component: CitizenMyReports,
  },
  {
    path: "/citizen/nearby",
    name: "CitizenNearbyIncidents",
    component: CitizenNearbyIncidents,
  },
  {
    path: "/citizen/incident/:id",
    name: "CitizenIncidentDetails",
    component: CitizenIncidentDetails,
  },
  {
    path: "/citizen/history",
    name: "CitizenHistory",
    component: CitizenHistory,
  },
  {
    path: "/citizen/safety-tips",
    name: "CitizenSafetyTips",
    component: CitizenSafetyTips,
  },
  {
    path: "/citizen/announcements",
    name: "CitizenAnnouncements",
    component: CitizenAnnouncements,
  },
  { path: "/citizen/help", name: "CitizenHelp", component: CitizenHelp },
  {
    path: "/citizen/profile",
    name: "CitizenProfile",
    component: CitizenProfile,
  },
  {
    path: "/citizen/settings",
    name: "CitizenSettings",
    component: CitizenSettings,
  },
  {
    path: "/citizen/safety-tip/1",
    name: "SafetyTipEvacuation",
    component: SafetyTipEvacuation,
  },
  {
    path: "/citizen/safety-tip/2",
    name: "SafetyTipSmokeDetectors",
    component: SafetyTipSmokeDetectors,
  },
  {
    path: "/citizen/safety-tip/3",
    name: "SafetyTipFireExtinguisher",
    component: SafetyTipFireExtinguisher,
  },
  {
    path: "/citizen/safety-tip/4",
    name: "SafetyTipEmergencyKit",
    component: SafetyTipEmergencyKit,
  },
  {
    path: "/citizen/safety-tip/5",
    name: "SafetyTipMeetingPlace",
    component: SafetyTipMeetingPlace,
  },
  {
    path: "/citizen/safety-tip/6",
    name: "SafetyTipFireEscape",
    component: SafetyTipFireEscape,
  },
  {
    path: "/easter-egg",
    name: "EasterEgg",
    component: EasterEgg,
  },
  { path: "/:pathMatch(.*)*", name: "NotFound", component: NotFoundView },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
});

// Check if user is authenticated
const isAuthenticated = () => {
  const user = localStorage.getItem("user");
  return !!user;
};

// Get user role
const getUserRole = () => {
  const user = localStorage.getItem("user");
  return user ? JSON.parse(user).role : null;
};

// Navigation guard - redirect authenticated users away from public pages
router.beforeEach((to, from, next) => {
  const authenticated = isAuthenticated();
  const userRole = getUserRole();

  // Redirect authenticated users from public pages
  if (
    authenticated &&
    (to.path === "/" || to.path === "/login" || to.path === "/register")
  ) {
    if (userRole === "bfp_personnel") {
      next("/admin/dashboard");
    } else {
      next("/citizen/dashboard");
    }
    return;
  }

  // Redirect unauthenticated users from protected pages
  const protectedCitizenRoutes = [
    "/citizen/dashboard",
    "/citizen/report",
    "/citizen/my-reports",
    "/citizen/nearby",
    "/citizen/history",
    "/citizen/safety-tips",
    "/citizen/announcements",
    "/citizen/help",
    "/citizen/profile",
    "/citizen/settings",
  ];

  const protectedAdminRoutes = [
    "/admin/dashboard",
    "/admin/incidents",
    "/admin/reports",
    "/admin/users",
    "/admin/stations",
    "/admin/barangays",
    "/admin/announcements",
    "/admin/personnel",
    "/admin/notifications",
    "/admin/logs",
    "/admin/profile",
    "/admin/settings",
  ];

  const isProtectedCitizen = protectedCitizenRoutes.some((route) =>
    to.path.startsWith(route),
  );
  const isProtectedAdmin = protectedAdminRoutes.some((route) =>
    to.path.startsWith(route),
  );

  if (!authenticated) {
    if (isProtectedCitizen || isProtectedAdmin) {
      next("/login");
      return;
    }
  }

  next();
});

export default router;
