import api from "./api";
import {
  clearStoredSession,
  getStoredToken,
  purgeAuthenticatedResponseCaches,
  replaceStoredSession,
  replaceStoredUser,
} from "./session";

function sessionChangedError() {
  const error = new Error(
    "The active account changed while the request was in progress.",
  );
  error.code = "auth_session_changed";
  return error;
}

function backendBaseUrl() {
  const configured = import.meta.env.VITE_BACKEND_URL;
  if (configured) return configured.replace(/\/$/, "");

  const apiUrl = import.meta.env.VITE_API_URL || "http://localhost:8000/api";
  return apiUrl.replace(/\/api\/?$/, "");
}

async function acceptLoginSession(data) {
  await purgeAuthenticatedResponseCaches();
  return replaceStoredSession(data);
}

export const AuthService = {
  async register(data) {
    const response = await api.post("/auth/register", data);
    return acceptLoginSession(response.data);
  },

  async login(email, password) {
    const response = await api.post("/auth/login", { email, password });
    return acceptLoginSession(response.data);
  },

  async bfpLogin(email, password) {
    const response = await api.post("/auth/bfp-login", { email, password });
    return acceptLoginSession(response.data);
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
    return acceptLoginSession(response.data);
  },

  async logout() {
    const sessionToken = getStoredToken();

    try {
      if (sessionToken) {
        await api.post("/auth/logout");
      }
    } finally {
      await purgeAuthenticatedResponseCaches();
      clearStoredSession({ expectedToken: sessionToken });
    }
  },

  clearLocalSession() {
    void purgeAuthenticatedResponseCaches();
    clearStoredSession();
  },

  async getCurrentUser() {
    const sessionToken = getStoredToken();

    if (!sessionToken) {
      clearStoredSession();
      throw new Error("There is no active login session.");
    }

    try {
      const response = await api.get("/auth/user");

      if (getStoredToken() !== sessionToken) {
        throw sessionChangedError();
      }

      replaceStoredUser(response.data, sessionToken);
      return response.data;
    } catch (error) {
      if (error.response?.status === 401 || error.response?.status === 403) {
        clearStoredSession({ expectedToken: sessionToken });
      }

      throw error;
    }
  },

  async updateProfile(data) {
    const sessionToken = getStoredToken();
    const response = await api.put("/auth/profile", data);

    if (getStoredToken() !== sessionToken) {
      throw sessionChangedError();
    }

    replaceStoredUser(response.data.user, sessionToken);
    return response.data;
  },

  async changePassword(data) {
    const response = await api.put("/auth/password", data);
    return response.data;
  },
};
