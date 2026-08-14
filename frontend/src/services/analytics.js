import api from "./api";

export async function fetchAnalytics(params = {}) {
  const { data } = await api.get("/admin/analytics", { params });
  return data;
}
