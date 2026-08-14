import api from "./api";
export async function fetchPublicIncidents(params={}){const {data}=await api.get("/public/incidents",{params});return data;}
export async function fetchPublicIncident(id){const {data}=await api.get(`/public/incidents/${id}`);return data;}
export async function fetchAdminIncidents(params={}){const {data}=await api.get("/admin/incidents",{params});return data;}
export async function fetchAdminIncident(id){const {data}=await api.get(`/admin/incidents/${id}`);return data;}
export async function fetchCitizenIncident(id){const {data}=await api.get(`/citizen/incidents/${id}`);return data;}
export async function updateIncidentStatus(id,payload){const {data}=await api.patch(`/admin/incidents/${id}/status`,payload);return data;}
export async function assignIncident(id,payload){const {data}=await api.post(`/admin/incidents/${id}/assignments`,payload);return data;}
