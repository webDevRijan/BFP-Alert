import api from "./api";

export async function fetchDispatchQueue(params={}) { const {data}=await api.get("/admin/dispatch",{params}); return data; }
export async function fetchDispatchIncident(id) { const {data}=await api.get(`/admin/dispatch/${id}`); return data; }
export async function claimDispatch(id) { const {data}=await api.post(`/admin/dispatch/${id}/claim`); return data; }
export async function releaseDispatch(id) { const {data}=await api.post(`/admin/dispatch/${id}/release`); return data; }
export async function takeOverDispatch(id,reason) { const {data}=await api.post(`/admin/dispatch/${id}/take-over`,{reason}); return data; }
export async function generateDispatchRecommendations(id) { const {data}=await api.post(`/admin/dispatch/${id}/recommendations`); return data; }
export async function assignDispatchStations(id,stationIds,notes="") { const {data}=await api.post(`/admin/dispatch/${id}/stations`,{station_ids:stationIds,notes}); return data; }
export async function acceptStationAssignment(id) { const {data}=await api.post(`/admin/station-assignments/${id}/accept`); return data; }
export async function declineStationAssignment(id,reason) { const {data}=await api.post(`/admin/station-assignments/${id}/decline`,{reason}); return data; }
export async function composeStationResponse(id,payload) { const {data}=await api.post(`/admin/station-assignments/${id}/compose-response`,payload); return data; }
export async function fetchStationAssignments(params={}) { const {data}=await api.get("/admin/station-assignments",{params}); return data; }

export async function fetchStationReadiness(params={}) { const {data}=await api.get("/admin/operations/stations",{params}); return data; }
export async function createStation(payload) { const {data}=await api.post("/admin/operations/stations",payload); return data; }
export async function updateStation(id,payload) { const {data}=await api.put(`/admin/operations/stations/${id}`,payload); return data; }
export async function fetchStationPersonnel(id) { const {data}=await api.get(`/admin/operations/stations/${id}/personnel`); return data; }
export async function createStationPersonnel(id,payload) { const {data}=await api.post(`/admin/operations/stations/${id}/personnel`,payload); return data; }
export async function updateStationPersonnel(stationId,userId,payload) { const {data}=await api.put(`/admin/operations/stations/${stationId}/personnel/${userId}`,payload); return data; }
export async function fetchStationTrucks(id) { const {data}=await api.get(`/admin/operations/stations/${id}/trucks`); return data; }
export async function createStationTruck(id,payload) { const {data}=await api.post(`/admin/operations/stations/${id}/trucks`,payload); return data; }
export async function updateStationTruck(stationId,truckId,payload) { const {data}=await api.put(`/admin/operations/stations/${stationId}/trucks/${truckId}`,payload); return data; }
export async function fetchStationResources(id) { const {data}=await api.get(`/admin/operations/stations/${id}/resources`); return data; }
export async function saveStationResource(id,payload) { const {data}=await api.put(`/admin/operations/stations/${id}/resources`,payload); return data; }

export async function fetchCommunicationThreads() { const {data}=await api.get("/admin/communications/threads"); return data; }
export async function fetchIncidentMessages(id,params={}) { const {data}=await api.get(`/admin/communications/incidents/${id}/messages`,{params}); return data; }
export async function sendIncidentMessage(id,message) { const {data}=await api.post(`/admin/communications/incidents/${id}/messages`,{message}); return data; }
