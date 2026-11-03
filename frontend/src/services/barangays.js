import api from "./api";

export async function fetchBarangays(params = {}) {
  const { data } = await api.get("/admin/barangays", { params });
  return data;
}

export async function createBarangay(payload) {
  const { data } = await api.post("/admin/barangays", payload);
  return data;
}

export async function updateBarangay(id, payload) {
  const { data } = await api.put(`/admin/barangays/${id}`, payload);
  return data;
}

export async function toggleBarangayActive(id) {
  const { data } = await api.patch(`/admin/barangays/${id}/toggle-active`);
  return data;
}

export async function deleteBarangay(id) {
  const { data } = await api.delete(`/admin/barangays/${id}`);
  return data;
}
