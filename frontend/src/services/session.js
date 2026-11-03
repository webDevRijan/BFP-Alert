const TOKEN_KEY = "token";
const USER_KEY = "user";

export const AUTH_SESSION_CHANGED_EVENT =
  "bfp-alert:auth-session-changed";

function notifySessionChanged(user) {
  if (typeof window === "undefined") return;

  window.dispatchEvent(
    new CustomEvent(AUTH_SESSION_CHANGED_EVENT, {
      detail: { user: user ?? null },
    }),
  );
}

export function getStoredToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export async function purgeAuthenticatedResponseCaches() {
  if (
    typeof caches === "undefined" ||
    typeof URL === "undefined"
  ) {
    return;
  }

  const cacheNames = await caches.keys();

  await Promise.all(
    cacheNames.map(async (cacheName) => {
      const cache = await caches.open(cacheName);
      const requests = await cache.keys();

      await Promise.all(
        requests.map((request) => {
          const url = new URL(request.url);
          const isApiRequest =
            url.pathname.startsWith("/api/") ||
            url.pathname.startsWith("/auth/") ||
            url.pathname.startsWith("/sanctum/");
          const hasAuthorization =
            request.headers.has("Authorization");

          return isApiRequest || hasAuthorization
            ? cache.delete(request)
            : Promise.resolve(false);
        }),
      );
    }),
  );
}

export function readStoredSession() {
  const token = getStoredToken();
  const rawUser = localStorage.getItem(USER_KEY);

  if (!token || !rawUser) {
    if (token || rawUser) {
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem(USER_KEY);
    }

    return { authenticated: false, token: null, user: null };
  }

  try {
    const user = JSON.parse(rawUser);

    if (!user || typeof user !== "object" || user.id == null) {
      throw new Error("Stored user is invalid.");
    }

    return { authenticated: true, token, user };
  } catch {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    return { authenticated: false, token: null, user: null };
  }
}

export function clearStoredSession({ expectedToken, notify = true } = {}) {
  if (
    expectedToken !== undefined &&
    getStoredToken() !== expectedToken
  ) {
    return false;
  }

  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);

  if (notify) notifySessionChanged(null);
  return true;
}

export function replaceStoredSession({ token, user }) {
  if (typeof token !== "string" || !token.trim()) {
    throw new Error("The login response did not contain a valid token.");
  }

  if (!user || typeof user !== "object" || user.id == null) {
    throw new Error("The login response did not contain a valid user.");
  }

  clearStoredSession({ notify: false });

  // The token is written last so a partially written session is never
  // considered authenticated by the route guard.
  localStorage.setItem(USER_KEY, JSON.stringify(user));
  localStorage.setItem(TOKEN_KEY, token);
  notifySessionChanged(user);

  return { token, user };
}

export function replaceStoredUser(user, expectedToken = getStoredToken()) {
  if (
    !expectedToken ||
    getStoredToken() !== expectedToken ||
    !user ||
    typeof user !== "object" ||
    user.id == null
  ) {
    return false;
  }

  localStorage.setItem(USER_KEY, JSON.stringify(user));
  notifySessionChanged(user);
  return true;
}
