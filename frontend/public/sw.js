const CACHE_NAME = "bfp-alert-shell-v3-auth-safe";
const APP_SHELL = ["/", "/index.html"];

function isSensitiveRequest(request) {
  const url = new URL(request.url);

  return request.headers.has("Authorization") ||
    url.pathname.startsWith("/api/") ||
    url.pathname.startsWith("/auth/") ||
    url.pathname.startsWith("/sanctum/");
}

async function cacheApplicationShell() {
  const cache = await caches.open(CACHE_NAME);

  await Promise.allSettled(
    APP_SHELL.map(async (path) => {
      const response = await fetch(path, { cache: "no-store" });
      if (response.ok) await cache.put(path, response);
    }),
  );

  try {
    const response = await fetch("/index.html", { cache: "no-store" });
    const html = await response.text();
    const assets = [...html.matchAll(/(?:src|href)="(\/assets\/[^\"]+)"/g)]
      .map((match) => match[1]);

    await Promise.allSettled(
      [...new Set(assets)].map(async (path) => {
        const assetResponse = await fetch(path, { cache: "no-store" });
        if (assetResponse.ok) await cache.put(path, assetResponse);
      }),
    );
  } catch {
    // The basic shell remains available if generated assets cannot be cached.
  }
}

async function removeLegacyCachesAndSensitiveEntries() {
  const cacheNames = await caches.keys();

  await Promise.all(
    cacheNames.map(async (cacheName) => {
      if (cacheName.startsWith("bfp-alert-") && cacheName !== CACHE_NAME) {
        await caches.delete(cacheName);
        return;
      }

      const cache = await caches.open(cacheName);
      const requests = await cache.keys();
      await Promise.all(
        requests
          .filter((request) => isSensitiveRequest(request))
          .map((request) => cache.delete(request)),
      );
    }),
  );
}

self.addEventListener("install", (event) => {
  event.waitUntil(cacheApplicationShell());
  self.skipWaiting();
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    removeLegacyCachesAndSensitiveEntries()
      .then(() => self.clients.claim()),
  );
});

self.addEventListener("fetch", (event) => {
  const request = event.request;
  if (request.method !== "GET") return;

  const url = new URL(request.url);

  // Never intercept another origin. The Laravel API runs on a different
  // localhost port during development, and its authenticated responses must
  // always come directly from the network.
  if (url.origin !== self.location.origin || isSensitiveRequest(request)) {
    return;
  }

  if (request.mode === "navigate") {
    event.respondWith(
      fetch(request)
        .then((response) => {
          if (response.ok) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put("/index.html", copy));
          }
          return response;
        })
        .catch(() => caches.match("/index.html")),
    );
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      if (cached) return cached;

      return fetch(request).then((response) => {
        if (response.ok && response.type === "basic") {
          const copy = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
        }
        return response;
      });
    }),
  );
});

self.addEventListener("sync", (event) => {
  if (event.tag !== "bfp-alert-report-sync") return;

  event.waitUntil(
    self.clients
      .matchAll({ type: "window", includeUncontrolled: true })
      .then((clients) => {
        clients.forEach((client) => {
          client.postMessage({ type: "BFP_SYNC_OFFLINE_REPORTS" });
        });
      }),
  );
});
