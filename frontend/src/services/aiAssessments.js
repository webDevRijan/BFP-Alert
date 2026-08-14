import api from "./api";

export async function fetchAiAssessments(params = {}) {
  const { data } = await api.get("/admin/ai-assessments", { params });
  return data;
}

export async function fetchAiAssessment(id) {
  const { data } = await api.get(`/admin/ai-assessments/${id}`);
  return data;
}

export async function fetchReportAiAssessment(reportId) {
  const { data } = await api.get(
    `/admin/reports/${reportId}/ai-assessment`,
  );
  return data;
}

export async function reanalyzeReport(reportId) {
  const { data } = await api.post(
    `/admin/reports/${reportId}/ai-assessment/reanalyze`,
  );
  return data;
}

export async function fetchAiHealth() {
  const { data } = await api.get("/admin/ai-assessments/health");
  return data;
}
