import axios from "axios";
import {
  clearStoredSession,
  getStoredToken,
} from "./session";

const API_BASE = import.meta.env.VITE_API_URL || "http://localhost:8000/api";

const api = axios.create({
  baseURL: API_BASE,
  headers: {
    Accept: "application/json",
  },
});

function authenticatedRequestNonce() {
  const randomPart = globalThis.crypto?.randomUUID?.() ??
    Math.random().toString(36).slice(2);

  return `${Date.now()}-${randomPart}`;
}

api.interceptors.request.use((config) => {
  const token = getStoredToken();

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;

    if (String(config.method || "get").toLowerCase() === "get") {
      // A previous offline worker cached authenticated GET responses without
      // separating users. A unique query key bypasses every legacy entry.
      config.params = {
        ...(config.params || {}),
        _auth_request: authenticatedRequestNonce(),
      };
      config.headers["Cache-Control"] = "no-store, no-cache";
      config.headers.Pragma = "no-cache";
    }
  }

  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      const headers = error.config?.headers;
      const authorization =
        headers?.Authorization ?? headers?.get?.("Authorization");
      const failedToken =
        typeof authorization === "string" &&
        authorization.startsWith("Bearer ")
          ? authorization.slice(7)
          : null;

      // A late 401 from the previous account must not erase a newer login.
      if (failedToken && failedToken === getStoredToken()) {
        clearStoredSession({ expectedToken: failedToken });
      }
    }

    return Promise.reject(error);
  },
);

export default api;
