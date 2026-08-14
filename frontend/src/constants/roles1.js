export const ROLES = Object.freeze({
  GUEST: "guest",
  CITIZEN: "citizen",
  BFP_PERSONNEL: "bfp_personnel",
  BFP_ADMINISTRATOR: "bfp_administrator",
  SYSTEM_ADMINISTRATOR: "system_administrator",
});

export const ROLE_LABELS = Object.freeze({
  [ROLES.GUEST]: "Guest",
  [ROLES.CITIZEN]: "Citizen",
  [ROLES.BFP_PERSONNEL]: "BFP Personnel",
  [ROLES.BFP_ADMINISTRATOR]: "BFP Administrator",
  [ROLES.SYSTEM_ADMINISTRATOR]: "System Administrator",
});

export const ADMIN_SIDE_ROLES = Object.freeze([
  ROLES.BFP_PERSONNEL,
  ROLES.BFP_ADMINISTRATOR,
  ROLES.SYSTEM_ADMINISTRATOR,
]);

export const OPERATIONAL_ROLES = Object.freeze([
  ROLES.BFP_PERSONNEL,
  ROLES.BFP_ADMINISTRATOR,
]);

export function roleLabel(role) {
  return ROLE_LABELS[role] ?? "Unknown Role";
}

export function dashboardForRole(role) {
  if (role === ROLES.CITIZEN) return "/citizen/dashboard";
  if (role === ROLES.SYSTEM_ADMINISTRATOR) return "/admin/users";
  if (OPERATIONAL_ROLES.includes(role)) return "/admin/dashboard";
  return "/";
}

export function hasAnyRole(role, allowedRoles = []) {
  return allowedRoles.includes(role);
}
