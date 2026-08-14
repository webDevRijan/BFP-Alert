import api from "./api";

function storeSession({ token, user }) {
  localStorage.setItem("token", token);
  localStorage.setItem("user", JSON.stringify(user));
  return { token, user };
}

function backendBaseUrl() {
  const configured = import.meta.env.VITE_BACKEND_URL;
  if (configured) return configured.replace(/\/$/, "");

  const apiUrl = import.meta.env.VITE_API_URL || "http://localhost:8000/api";
  return apiUrl.replace(/\/api\/?$/, "");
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

  socialRedirectUrl(provider, intent, termsAccepted = false) {
    const allowedProviders = ["google", "facebook"];
    if (!allowedProviders.includes(provider)) throw new Error("Unsupported social provider.");
    if (!["login", "register"].includes(intent)) throw new Error("Unsupported social authentication intent.");

    const query = new URLSearchParams({ intent });
    if (intent === "register") query.set("terms_accepted", termsAccepted ? "1" : "0");
    return `${backendBaseUrl()}/auth/social/${provider}/redirect?${query.toString()}`;
  },

  async exchangeSocialCode(code) {
    const response = await api.post("/auth/social/exchange", { code });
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
