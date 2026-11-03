export const ROLES = Object.freeze({
  GUEST: "guest",
  CITIZEN: "citizen",
  BFP_PERSONNEL: "bfp_personnel",
  MUNICIPAL_BFP_ADMINISTRATOR: "municipal_bfp_administrator",
  PROVINCIAL_OPERATIONS_ADMIN: "provincial_operations_admin",
  PROVINCIAL_BFP_ADMINISTRATOR: "provincial_bfp_administrator",
  SYSTEM_ADMINISTRATOR: "system_administrator",
  BFP_ADMINISTRATOR: "municipal_bfp_administrator",
  LEGACY_BFP_ADMINISTRATOR: "bfp_administrator",
});

export const ROLE_LABELS = Object.freeze({
  [ROLES.GUEST]: "Guest",
  [ROLES.CITIZEN]: "Citizen",
  [ROLES.BFP_PERSONNEL]: "BFP Personnel",
  [ROLES.MUNICIPAL_BFP_ADMINISTRATOR]: "Municipal/City BFP Administrator",
  [ROLES.PROVINCIAL_OPERATIONS_ADMIN]: "Provincial Operations Administrator",
  [ROLES.PROVINCIAL_BFP_ADMINISTRATOR]: "Provincial BFP Administrator",
  [ROLES.SYSTEM_ADMINISTRATOR]: "System Administrator",
  [ROLES.LEGACY_BFP_ADMINISTRATOR]: "Municipal/City BFP Administrator",
});

export const OPERATIONAL_ROLES = Object.freeze([
  ROLES.BFP_PERSONNEL,
  ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ROLES.PROVINCIAL_OPERATIONS_ADMIN,
  ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
  ROLES.LEGACY_BFP_ADMINISTRATOR,
]);

export const VERIFICATION_ROLES = Object.freeze([
  ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ROLES.PROVINCIAL_OPERATIONS_ADMIN,
  ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
  ROLES.LEGACY_BFP_ADMINISTRATOR,
]);

export const DISPATCH_ROLES = VERIFICATION_ROLES;

export const STATION_MANAGER_ROLES = Object.freeze([
  ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
  ROLES.LEGACY_BFP_ADMINISTRATOR,
]);

export const ADMIN_SIDE_ROLES = Object.freeze([
  ...OPERATIONAL_ROLES,
  ROLES.SYSTEM_ADMINISTRATOR,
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
