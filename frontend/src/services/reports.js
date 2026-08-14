import api from "./api";
function formData(payload={}) {
 const data=new FormData();
 Object.entries(payload).forEach(([key,value])=>{
  if(key==="media"&&Array.isArray(value)){value.forEach(file=>data.append("media[]",file));return;}
  if(value===undefined||value===null)return;
  data.append(key,typeof value==="boolean"?(value?"1":"0"):String(value));
 });
 return data;
}
export async function createGuestReport(payload){const {data}=await api.post("/reports",formData(payload),{headers:{"Content-Type":"multipart/form-data"}});return data;}
export async function createCitizenReport(payload){const {data}=await api.post("/citizen/reports",formData(payload),{headers:{"Content-Type":"multipart/form-data"}});return data;}
export async function updateCitizenReport(id,payload){const {data}=await api.post(`/citizen/reports/${id}`,formData(payload),{headers:{"Content-Type":"multipart/form-data"}});return data;}
export async function fetchMyReports(params={}){const {data}=await api.get("/citizen/reports",{params});return data;}
export async function fetchMyReport(id){const {data}=await api.get(`/citizen/reports/${id}`);return data;}
export async function submitDraft(id){const {data}=await api.post(`/citizen/reports/${id}/submit`);return data;}
export async function deleteDraft(id){const {data}=await api.delete(`/citizen/reports/${id}`);return data;}
export async function fetchAdminReports(params={}){const {data}=await api.get("/admin/reports",{params});return data;}
export async function fetchAdminReport(id){const {data}=await api.get(`/admin/reports/${id}`);return data;}
export async function startReportReview(id){const {data}=await api.post(`/admin/reports/${id}/start-review`);return data;}
export async function releaseReportReview(id){const {data}=await api.post(`/admin/reports/${id}/release-review`);return data;}
export async function takeOverReportReview(id,reason){const {data}=await api.post(`/admin/reports/${id}/take-over-review`,{reason});return data;}
export async function requestReportInformation(id,message){const {data}=await api.post(`/admin/reports/${id}/request-information`,{message});return data;}
export async function rejectReport(id,reason){const {data}=await api.post(`/admin/reports/${id}/reject`,{reason});return data;}
export async function verifyReport(id,payload={}){const {data}=await api.post(`/admin/reports/${id}/verify`,payload);return data;}
export async function attachReportToIncident(id,payload){const {data}=await api.post(`/admin/reports/${id}/attach`,payload);return data;}
export async function createManualReport(payload){const {data}=await api.post("/admin/reports/manual",formData(payload),{headers:{"Content-Type":"multipart/form-data"}});return data;}
