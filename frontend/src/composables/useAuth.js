import { computed, ref } from "vue";
import {
  ADMIN_SIDE_ROLES,
  ROLES,
  dashboardForRole,
  hasAnyRole,
  roleLabel,
} from "../constants/roles";
import {
  AUTH_SESSION_CHANGED_EVENT,
  clearStoredSession,
  getStoredToken,
  readStoredSession,
  replaceStoredUser,
} from "../services/session";

const user = ref(readStoredSession().user);

function syncStoredSession() {
  user.value = readStoredSession().user;
}

if (typeof window !== "undefined") {
  window.addEventListener(AUTH_SESSION_CHANGED_EVENT, (event) => {
    user.value = event.detail?.user ?? null;
  });

  window.addEventListener("storage", (event) => {
    if (event.key === "token" || event.key === "user" || event.key === null) {
      syncStoredSession();
    }
  });
}

const isAuthenticated = computed(() =>
  Boolean(user.value && getStoredToken()),
);
const userRole = computed(() => user.value?.role ?? ROLES.GUEST);
const userRoleLabel = computed(() => roleLabel(userRole.value));
const permissions = computed(() => user.value?.permissions ?? []);
const dashboardPath = computed(() => dashboardForRole(userRole.value));
const isAdminSideUser = computed(() =>
  ADMIN_SIDE_ROLES.includes(userRole.value),
);

export function useAuth() {
  const login = (userData) => {
    if (!replaceStoredUser(userData)) {
      user.value = null;
      return false;
    }

    user.value = userData;
    return true;
  };

  const logout = () => {
    clearStoredSession();
  };

  const setUser = (userData) => {
    if (userData) {
      if (!replaceStoredUser(userData)) return false;
      user.value = userData;
    } else {
      clearStoredSession();
      user.value = null;
    }

    return true;
  };

  const hasRole = (role) => userRole.value === role;
  const hasAnyAllowedRole = (roles) => hasAnyRole(userRole.value, roles);
  const can = (permission) => permissions.value.includes(permission);

  return {
    user,
    isAuthenticated,
    userRole,
    userRoleLabel,
    permissions,
    dashboardPath,
    isAdminSideUser,
    login,
    logout,
    setUser,
    hasRole,
    hasAnyRole: hasAnyAllowedRole,
    can,
  };
}
