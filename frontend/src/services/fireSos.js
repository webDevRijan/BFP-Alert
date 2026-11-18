import api from "./api";

export async function fetchFireSosSetup() {
  const { data } = await api.get("/citizen/fire-sos/setup", { timeout: 15000 });
  return data;
}

export async function saveFireSosSetup(payload) {
  const { data } = await api.put("/citizen/fire-sos/setup", payload);
  return data;
}

export async function submitFireSos(payload) {
  const { data } = await api.post("/citizen/fire-sos", payload);
  return data;
}

export async function fetchMyFireSos() {
  const { data } = await api.get("/citizen/fire-sos");
  return data;
}

export async function fetchEmergencyAlerts() {
  const { data } = await api.get("/admin/emergency-alerts");
  return data;
}

export async function claimEmergencyAlert(id) {
  const { data } = await api.post(`/admin/emergency-alerts/${id}/claim`);
  return data;
}

export async function releaseEmergencyAlert(id) {
  const { data } = await api.post(`/admin/emergency-alerts/${id}/release-claim`);
  return data;
}

export async function updateEmergencyAlert(id, status) {
  const { data } = await api.patch(`/admin/emergency-alerts/${id}/status`, { status });
  return data;
}

export async function queueFireSosForVerification(id) {
  const { data } = await api.post(`/admin/emergency-alerts/${id}/queue-for-verification`);
  return data;
}
