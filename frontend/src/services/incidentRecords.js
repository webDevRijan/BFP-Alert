import api from "./api";

export async function fetchIncidentRecords(params = {}) {
  const { data } = await api.get("/admin/records", { params });
  return data;
}

export async function fetchIncidentRecord(id) {
  const { data } = await api.get(`/admin/records/${id}`);
  return data;
}

export async function fetchIncidentRecordsExport(params = {}) {
  const { data } = await api.get("/admin/records/export", { params });
  return data;
}
