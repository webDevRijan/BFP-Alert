import api from "./api";

export async function fetchUsers(params = {}) {
  const { data } = await api.get("/admin/users", { params });
  return data;
}

export async function createUser(payload) {
  const { data } = await api.post("/admin/users", payload);
  return data;
}

export async function updateUser(id, payload) {
  const { data } = await api.put(`/admin/users/${id}`, payload);
  return data;
}

export async function toggleUserActive(id) {
  const { data } = await api.patch(`/admin/users/${id}/toggle-active`);
  return data;
}
