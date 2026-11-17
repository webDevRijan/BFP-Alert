import assert from "node:assert/strict";
import test from "node:test";
import { dashboardForRole, ROLES } from "../src/constants/roles.js";

test("dashboard destinations match each supported role", () => {
  assert.equal(dashboardForRole(ROLES.CITIZEN), "/citizen/dashboard");
  assert.equal(dashboardForRole(ROLES.BFP_PERSONNEL), "/admin/dashboard");
  assert.equal(
    dashboardForRole(ROLES.MUNICIPAL_BFP_ADMINISTRATOR),
    "/admin/dashboard",
  );
  assert.equal(
    dashboardForRole(ROLES.PROVINCIAL_OPERATIONS_ADMIN),
    "/admin/dashboard",
  );
  assert.equal(
    dashboardForRole(ROLES.PROVINCIAL_BFP_ADMINISTRATOR),
    "/admin/dashboard",
  );
  assert.equal(
    dashboardForRole(ROLES.SYSTEM_ADMINISTRATOR),
    "/admin/users",
  );
  assert.equal(
    dashboardForRole(ROLES.LEGACY_BFP_ADMINISTRATOR),
    "/admin/dashboard",
  );
});

test("unsupported roles use the public landing page", () => {
  assert.equal(dashboardForRole("unsupported_role"), "/");
});
