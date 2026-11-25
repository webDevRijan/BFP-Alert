import { createRouter, createWebHistory } from "vue-router";
import {
  ADMIN_SIDE_ROLES,
  DISPATCH_ROLES,
  OPERATIONAL_ROLES,
  ROLES,
  VERIFICATION_ROLES,
  dashboardForRole,
} from "../constants/roles";
import { readStoredSession } from "../services/session";

import HomeView from "../views/Home.vue";
import AdminDashboard from "../views/AdminDashboard.vue";
import AdminIncidents from "../views/AdminIncidents.vue";
import AdminReports from "../views/AdminReports.vue";
import AdminAiAssessments from "../views/AdminAiAssessments.vue";
import AdminReportDetails from "../views/AdminReportDetails.vue";
import AdminManualReport from "../views/AdminManualReport.vue";
import AdminIncidentDetails from "../views/AdminIncidentDetails.vue";
import CitizenReportDetails from "../views/CitizenReportDetails.vue";
import AdminUsers from "../views/AdminUsers.vue";
import AdminStations from "../views/AdminStations.vue";
import AdminBarangays from "../views/AdminBarangays.vue";
import AdminAnnouncements from "../views/AdminAnnouncements.vue";
import AdminPersonnel from "../views/AdminPersonnel.vue";
import AdminNotifications from "../views/AdminNotifications.vue";
import AdminEmergencyAlerts from "../views/AdminEmergencyAlerts.vue";
import AdminLogs from "../views/AdminLogs.vue";
import AdminProfile from "../views/AdminProfile.vue";
import AdminSettings from "../views/AdminSettings.vue";
import LoginView from "../views/Login.vue";
import RegisterView from "../views/Register.vue";
import OAuthCallback from "../views/OAuthCallback.vue";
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
import CitizenLoginHistory from "../views/CitizenLoginHistory.vue";
import CitizenNotifications from "../views/CitizenNotifications.vue";
import SafetyTipEvacuation from "../views/SafetyTipEvacuation.vue";
import SafetyTipSmokeDetectors from "../views/SafetyTipSmokeDetectors.vue";
import SafetyTipFireExtinguisher from "../views/SafetyTipFireExtinguisher.vue";
import SafetyTipEmergencyKit from "../views/SafetyTipEmergencyKit.vue";
import SafetyTipMeetingPlace from "../views/SafetyTipMeetingPlace.vue";
import SafetyTipFireEscape from "../views/SafetyTipFireEscape.vue";
import CitizenIncidentDetails from "../views/CitizenIncidentDetails.vue";
import EasterEgg from "../views/EasterEgg.vue";
import ProvincialDispatch from "../views/ProvincialDispatch.vue";
import BfpCommunication from "../views/BfpCommunication.vue";
import StationAssignments from "../views/StationAssignments.vue";
import AdminAnalytics from "../views/AdminAnalytics.vue";
import AdminFireHeatmap from "../views/AdminFireHeatmap.vue";
import AdminIncidentRecords from "../views/AdminIncidentRecords.vue";

const BFP_ADMIN_AND_SYSTEM = [
  ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
  ROLES.SYSTEM_ADMINISTRATOR,
];

const NON_PERSONNEL_BFP_ROLES = [
  ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ROLES.PROVINCIAL_OPERATIONS_ADMIN,
  ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
  ROLES.LEGACY_BFP_ADMINISTRATOR,
];

const ANNOUNCEMENT_MANAGEMENT_ROLES = [
  ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ROLES.LEGACY_BFP_ADMINISTRATOR,
  ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
];

const routes = [
  { path: "/", name: "Home", component: HomeView },
  {
    path: "/login",
    name: "Login",
    component: LoginView,
    meta: { guestOnly: true },
  },
  {
    path: "/register",
    name: "Register",
    component: RegisterView,
    meta: { guestOnly: true },
  },
  { path: "/oauth/callback", name: "OAuthCallback", component: OAuthCallback },
  { path: "/announcements", name: "PublicAnnouncements", component: CitizenAnnouncements, props: { publicPage: true } },
  { path: "/report", redirect: "/announcements" },
  { path: "/terms-privacy", name: "TermsPrivacy", component: TermsPrivacy },

  {
    path: "/admin/dashboard",
    name: "AdminDashboard",
    component: AdminDashboard,
    meta: { requiresAuth: true, roles: OPERATIONAL_ROLES },
  },
  {
    path: "/admin/fire-heatmap",
    name: "AdminFireHeatmap",
    component: AdminFireHeatmap,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/analytics",
    name: "AdminAnalytics",
    component: AdminAnalytics,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/records",
    name: "AdminIncidentRecords",
    component: AdminIncidentRecords,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/incidents",
    name: "AdminIncidents",
    component: AdminIncidents,
    meta: { requiresAuth: true, roles: OPERATIONAL_ROLES },
  },
  {
    path: "/admin/incidents/:id",
    name: "AdminIncidentDetails",
    component: AdminIncidentDetails,
    meta: { requiresAuth: true, roles: OPERATIONAL_ROLES },
  },
  {
    path: "/admin/reports",
    name: "AdminReports",
    component: AdminReports,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/ai-assessments",
    name: "AdminAiAssessments",
    component: AdminAiAssessments,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/reports/manual",
    name: "AdminManualReport",
    component: AdminManualReport,
    meta: { requiresAuth: true, roles: VERIFICATION_ROLES },
  },
  {
    path: "/admin/reports/:id",
    name: "AdminReportDetails",
    component: AdminReportDetails,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/dispatch",
    name: "ProvincialDispatch",
    component: ProvincialDispatch,
    meta: { requiresAuth: true, roles: DISPATCH_ROLES },
  },
  {
    path: "/admin/communication",
    name: "BfpCommunication",
    component: BfpCommunication,
    meta: { requiresAuth: true, roles: OPERATIONAL_ROLES },
  },
  {
    path: "/admin/station-assignments",
    name: "StationAssignments",
    component: StationAssignments,
    meta: { requiresAuth: true, roles: [ROLES.MUNICIPAL_BFP_ADMINISTRATOR] },
  },
  {
    path: "/admin/users",
    name: "AdminUsers",
    component: AdminUsers,
    meta: { requiresAuth: true, roles: BFP_ADMIN_AND_SYSTEM },
  },
  {
    path: "/admin/stations",
    name: "AdminStations",
    component: AdminStations,
    meta: { requiresAuth: true, roles: NON_PERSONNEL_BFP_ROLES },
  },
  {
    path: "/admin/barangays",
    name: "AdminBarangays",
    component: AdminBarangays,
    meta: { requiresAuth: true, roles: [ROLES.PROVINCIAL_BFP_ADMINISTRATOR] },
  },
  {
    path: "/admin/announcements",
    name: "AdminAnnouncements",
    component: AdminAnnouncements,
    meta: { requiresAuth: true, roles: ANNOUNCEMENT_MANAGEMENT_ROLES },
  },
  {
    path: "/admin/personnel",
    name: "AdminPersonnel",
    component: AdminPersonnel,
    meta: { requiresAuth: true, roles: OPERATIONAL_ROLES },
  },
  {
    path: "/admin/emergency-alerts",
    name: "AdminEmergencyAlerts",
    component: AdminEmergencyAlerts,
    meta: { requiresAuth: true, roles: [
      ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
      ROLES.PROVINCIAL_OPERATIONS_ADMIN,
      ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
    ] },
  },
  {
    path: "/admin/notifications",
    name: "AdminNotifications",
    component: AdminNotifications,
    meta: { requiresAuth: true, roles: OPERATIONAL_ROLES },
  },
  {
    path: "/admin/logs",
    name: "AdminLogs",
    component: AdminLogs,
    meta: { requiresAuth: true, roles: BFP_ADMIN_AND_SYSTEM },
  },
  {
    path: "/admin/profile",
    name: "AdminProfile",
    component: AdminProfile,
    meta: { requiresAuth: true, roles: ADMIN_SIDE_ROLES },
  },
  {
    path: "/admin/settings",
    name: "AdminSettings",
    component: AdminSettings,
    meta: { requiresAuth: true, roles: ADMIN_SIDE_ROLES },
  },

  {
    path: "/citizen/dashboard",
    name: "CitizenDashboard",
    component: CitizenDashboard,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/notifications",
    name: "CitizenNotifications",
    component: CitizenNotifications,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/report",
    name: "CitizenReportIncident",
    component: CitizenReportIncident,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/my-reports",
    name: "CitizenMyReports",
    component: CitizenMyReports,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/my-reports/:id",
    name: "CitizenReportDetails",
    component: CitizenReportDetails,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/nearby",
    name: "CitizenNearbyIncidents",
    component: CitizenNearbyIncidents,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/incident/:id",
    name: "CitizenIncidentDetails",
    component: CitizenIncidentDetails,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/history",
    name: "CitizenHistory",
    component: CitizenHistory,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tips",
    name: "CitizenSafetyTips",
    component: CitizenSafetyTips,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/announcements",
    name: "CitizenAnnouncements",
    component: CitizenAnnouncements,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/help",
    name: "CitizenHelp",
    component: CitizenHelp,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/profile",
    name: "CitizenProfile",
    component: CitizenProfile,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/settings",
    name: "CitizenSettings",
    component: CitizenSettings,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/login-history",
    name: "CitizenLoginHistory",
    component: CitizenLoginHistory,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tip/1",
    name: "SafetyTipEvacuation",
    component: SafetyTipEvacuation,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tip/2",
    name: "SafetyTipSmokeDetectors",
    component: SafetyTipSmokeDetectors,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tip/3",
    name: "SafetyTipFireExtinguisher",
    component: SafetyTipFireExtinguisher,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tip/4",
    name: "SafetyTipEmergencyKit",
    component: SafetyTipEmergencyKit,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tip/5",
    name: "SafetyTipMeetingPlace",
    component: SafetyTipMeetingPlace,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },
  {
    path: "/citizen/safety-tip/6",
    name: "SafetyTipFireEscape",
    component: SafetyTipFireEscape,
    meta: { requiresAuth: true, roles: [ROLES.CITIZEN] },
  },

  { path: "/easter-egg", name: "EasterEgg", component: EasterEgg },
  { path: "/:pathMatch(.*)*", name: "NotFound", component: NotFoundView },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
});

router.beforeEach((to) => {
  const { authenticated, user } = readStoredSession();
  const role = user?.role ?? ROLES.GUEST;

  if (to.meta.guestOnly && authenticated) {
    return dashboardForRole(role);
  }

  if (to.meta.requiresAuth && !authenticated) {
    return { path: "/login", query: { redirect: to.fullPath } };
  }

  const allowedRoles = to.meta.roles ?? [];

  if (
    authenticated &&
    allowedRoles.length > 0 &&
    !allowedRoles.includes(role)
  ) {
    return dashboardForRole(role);
  }

  return true;
});

export default router;
