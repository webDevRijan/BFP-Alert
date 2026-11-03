import api from "./api";

export async function fetchAdminLogs(params = {}) {
  const { data } = await api.get("/admin/logs", { params });
  return data;
}

export async function fetchAdminLogsExport(params = {}) {
  const { data } = await api.get("/admin/logs", {
    params: { ...params, export: true },
  });
  return data;
}

export async function fetchMyLoginHistory() {
  const { data } = await api.get("/auth/my-login-history");
  return data;
}
