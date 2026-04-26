import api from "./api";

export const IncidentService = {
  async getIncidents(filters = {}) {
    try {
      const response = await api.get("/incidents", { params: filters });
      return response.data;
    } catch (error) {
      console.error("Error fetching incidents:", error);
      return [];
    }
  },

  async getIncidentById(id) {
    try {
      const response = await api.get(`/incidents/${id}`);
      return response.data;
    } catch (error) {
      console.error("Error fetching incident:", error);
      return null;
    }
  },

  async createIncident(data) {
    try {
      const response = await api.post("/incidents", data);
      return response.data;
    } catch (error) {
      console.error("Error creating incident:", error);
      throw error;
    }
  },

  async updateIncident(id, data) {
    try {
      const response = await api.put(`/incidents/${id}`, data);
      return response.data;
    } catch (error) {
      console.error("Error updating incident:", error);
      throw error;
    }
  },

  async updateIncidentStatus(id, status) {
    try {
      const response = await api.patch(`/incidents/${id}/status`, { status });
      return response.data;
    } catch (error) {
      console.error("Error updating status:", error);
      throw error;
    }
  },

  async deleteIncident(id) {
    try {
      await api.delete(`/incidents/${id}`);
      return true;
    } catch (error) {
      console.error("Error deleting incident:", error);
      throw error;
    }
  },

  async uploadPhoto(incidentId, file) {
    try {
      const formData = new FormData();
      formData.append("photo", file);
      const response = await api.post(
        `/incidents/${incidentId}/photo`,
        formData,
        { headers: { "Content-Type": "multipart/form-data" } },
      );
      return response.data;
    } catch (error) {
      console.error("Error uploading photo:", error);
      throw error;
    }
  },

  async getNearbyIncidents(lat, lon, radius = 5000) {
    try {
      const response = await api.get("/incidents/nearby", {
        params: { lat, lon, radius },
      });
      return response.data;
    } catch (error) {
      console.error("Error fetching nearby incidents:", error);
      return [];
    }
  },
};
