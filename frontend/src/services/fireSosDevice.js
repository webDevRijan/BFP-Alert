import api from "./api";

const DEVICE_KEY = "bfp-alert:fire-sos-device-access";
export const SOS_DEVICE_CHANGED = "bfp-alert:sos-device-changed";

function announceChange() {
  if (typeof window !== "undefined") {
    window.dispatchEvent(new Event(SOS_DEVICE_CHANGED));
  }
}

/**
 * This is an SOS-only capability, NOT a sign-in session or a copy of the
 * citizen's profile. It can submit Fire SOS but cannot read private account
 * pages, change a profile, or authenticate to other API endpoints.
 */
export function getSosDevicePass() {
  let pass = null;
  try {
    pass = JSON.parse(localStorage.getItem(DEVICE_KEY) || "null");
  } catch (_) {}
  if (
    typeof pass?.token !== "string" ||
    !/^[a-f0-9]{64}$/.test(pass.token) ||
    !pass.expires_at ||
    !Number.isFinite(Date.parse(pass.expires_at)) ||
    Date.parse(pass.expires_at) <= Date.now()
  ) {
    if (localStorage.getItem(DEVICE_KEY)) clearSosDevicePass();
    return null;
  }
  return pass;
}

export function clearSosDevicePass() {
  localStorage.removeItem(DEVICE_KEY);
  announceChange();
}

function saveSosDevicePass(data) {
  if (!/^[a-f0-9]{64}$/.test(data?.token || "")) {
    throw new Error("The server did not provide a valid device access pass.");
  }
  localStorage.setItem(DEVICE_KEY, JSON.stringify({
    token: data.token,
    user_id: data.user_id,
    expires_at: data.expires_at,
  }));
  announceChange();
}

export async function enableSosOnDevice() {
  // This browser may retain a pass from a different citizen. Revoke it
  // before replacing with the current citizen's explicit enrollment.
  if (getSosDevicePass()) await disableSosOnDevice();

  // Only a normal logged-in citizen can enroll this browser.
  const { data } = await api.post("/citizen/fire-sos/device");
  saveSosDevicePass(data);
  return data;
}

function deviceHeaders() {
  const pass = getSosDevicePass();
  if (!pass) throw new Error("SOS device access is not enabled. Sign in to enable it.");
  return { "X-Fire-SOS-Device": pass.token, "Cache-Control": "no-store" };
}

export async function getDeviceSosSetup() {
  const { data } = await api.get("/public/fire-sos/device/setup", {
    headers: deviceHeaders(),
    timeout: 15000,
    params: { _sos_request: globalThis.crypto?.randomUUID?.() || Date.now() },
  });
  return data;
}

export async function sendDeviceSos(payload) {
  const { data } = await api.post("/public/fire-sos/device/send", payload, {
    headers: deviceHeaders(),
  });
  return data;
}

export async function disableSosOnDevice() {
  const pass = getSosDevicePass();
  if (!pass) { clearSosDevicePass(); return; }
  try {
    await api.delete("/public/fire-sos/device", {
      headers: { "X-Fire-SOS-Device": pass.token },
    });
    clearSosDevicePass();
  } catch (error) {
    if ([401, 403].includes(error?.response?.status)) {
      // Already revoked, expired or no longer valid.
      clearSosDevicePass();
      return;
    }
    // Preserve the pass so this browser can retry server-side revocation
    // once connectivity is restored. Never claim an offline revoke worked.
    throw error;
  }
}
