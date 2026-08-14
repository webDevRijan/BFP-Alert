import api from "./api";
export async function fetchOperationalStations(){const {data}=await api.get("/admin/directory/stations");return data;}
export async function fetchOperationalPersonnel(){const {data}=await api.get("/admin/directory/personnel");return data;}
