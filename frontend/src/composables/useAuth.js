import { computed, ref } from "vue";
import {
  ADMIN_SIDE_ROLES,
  ROLES,
  dashboardForRole,
  hasAnyRole,
  roleLabel,
} from "../constants/roles";

const user = ref(null);

function loadStoredUser() {
  const saved = localStorage.getItem("user");

  if (!saved) {
    user.value = null;
    return;
  }

  try {
    user.value = JSON.parse(saved);
  } catch {
    localStorage.removeItem("user");
    localStorage.removeItem("token");
    user.value = null;
  }
}

loadStoredUser();

const isAuthenticated = computed(() =>
  Boolean(user.value && localStorage.getItem("token")),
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
    user.value = userData;
    localStorage.setItem("user", JSON.stringify(userData));
  };

  const logout = () => {
    user.value = null;
    localStorage.removeItem("token");
    localStorage.removeItem("user");
  };

  const setUser = (userData) => {
    user.value = userData;

    if (userData) {
      localStorage.setItem("user", JSON.stringify(userData));
    } else {
      localStorage.removeItem("user");
    }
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
