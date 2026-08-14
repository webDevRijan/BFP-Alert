import api from "./api";

export async function fetchMySettings() {
  const { data } = await api.get("/settings/me");
  return data;
}

export async function updateMySettings(settings) {
  const { data } = await api.put("/settings/me", settings);
  return data;
}

export async function resetMySettings() {
  const { data } = await api.delete("/settings/me");
  return data;
}

export async function fetchRuntimeSettings() {
  const { data } = await api.get("/settings/runtime");
  return data;
}

export async function signOutOtherDevices() {
  const { data } = await api.post("/settings/sign-out-other-devices");
  return data;
}

export async function exportMyAccountData() {
  const response = await api.get("/settings/export", {
    responseType: "blob",
  });

  const disposition = response.headers["content-disposition"] || "";
  const matchedName = disposition.match(/filename="?([^"]+)"?/i);
  const filename = matchedName?.[1] || "bfp-alert-account-export.json";

  const url = URL.createObjectURL(response.data);
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = filename;
  document.body.appendChild(anchor);
  anchor.click();
  anchor.remove();
  URL.revokeObjectURL(url);
}

export async function fetchDeletionRequest() {
  const { data } = await api.get("/settings/account-deletion-request");
  return data;
}

export async function requestAccountDeletion(reason = "") {
  const { data } = await api.post("/settings/account-deletion-request", {
    reason,
  });
  return data;
}

export async function cancelAccountDeletion() {
  const { data } = await api.delete("/settings/account-deletion-request");
  return data;
}

export async function fetchOperationalSettings() {
  const { data } = await api.get("/admin/operational-settings");
  return data;
}

export async function updateOperationalSettings(settings) {
  const { data } = await api.put("/admin/operational-settings", settings);
  return data;
}

export async function resetOperationalSettings() {
  const { data } = await api.delete("/admin/operational-settings");
  return data;
}

export async function fetchSystemSettings() {
  const { data } = await api.get("/admin/system-settings");
  return data;
}

export async function updateSystemSettings(settings) {
  const { data } = await api.put("/admin/system-settings", settings);
  return data;
}

export async function resetSystemSettings() {
  const { data } = await api.delete("/admin/system-settings");
  return data;
}
