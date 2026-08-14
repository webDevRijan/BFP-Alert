import api from "./api";

function storeSession({ token, user }) {
  localStorage.setItem("token", token);
  localStorage.setItem("user", JSON.stringify(user));
  return { token, user };
}

export const AuthService = {
  async register(data) {
    const response = await api.post("/auth/register", data);
    return storeSession(response.data);
  },

  async login(email, password) {
    const response = await api.post("/auth/login", { email, password });
    return storeSession(response.data);
  },

  async bfpLogin(email, password) {
    const response = await api.post("/auth/bfp-login", { email, password });
    return storeSession(response.data);
  },

  async logout() {
    try {
      await api.post("/auth/logout");
    } finally {
      localStorage.removeItem("token");
      localStorage.removeItem("user");
    }
  },

  async getCurrentUser() {
    try {
      const response = await api.get("/auth/user");
      localStorage.setItem("user", JSON.stringify(response.data));
      return response.data;
    } catch (error) {
      if (error.response?.status === 401 || error.response?.status === 403) {
        localStorage.removeItem("token");
        localStorage.removeItem("user");
      }
      return null;
    }
  },

  async updateProfile(data) {
    const response = await api.put("/auth/profile", data);
    localStorage.setItem("user", JSON.stringify(response.data.user));
    return response.data;
  },

  async changePassword(data) {
    const response = await api.put("/auth/password", data);
    return response.data;
  },
};
