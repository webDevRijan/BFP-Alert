const DATABASE_NAME = "bfp-alert-offline-reports";
const DATABASE_VERSION = 1;
const REPORT_STORE = "reports";
const DEVICE_KEY = "bfp_alert_offline_device_id";
export const OFFLINE_REPORTS_CHANGED = "bfp-alert:offline-reports-changed";

let databasePromise;

function requestResult(request) {
  return new Promise((resolve, reject) => {
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });
}

function transactionDone(transaction) {
  return new Promise((resolve, reject) => {
    transaction.oncomplete = () => resolve();
    transaction.onerror = () => reject(transaction.error);
    transaction.onabort = () => reject(transaction.error);
  });
}

function openDatabase() {
  if (!databasePromise) {
    databasePromise = new Promise((resolve, reject) => {
      if (!globalThis.indexedDB) {
        reject(new Error("Offline storage is not supported by this browser."));
        return;
      }

      const request = indexedDB.open(DATABASE_NAME, DATABASE_VERSION);
      request.onupgradeneeded = () => {
        const database = request.result;
        if (!database.objectStoreNames.contains(REPORT_STORE)) {
          const store = database.createObjectStore(REPORT_STORE, {
            keyPath: "clientSubmissionId",
          });
          store.createIndex("ownerKey", "ownerKey", { unique: false });
          store.createIndex("status", "status", { unique: false });
          store.createIndex("updatedAt", "updatedAt", { unique: false });
        }
      };
      request.onsuccess = () => resolve(request.result);
      request.onerror = () => reject(request.error);
    });
  }

  return databasePromise;
}

export function createClientSubmissionId() {
  if (globalThis.crypto?.randomUUID) return crypto.randomUUID();

  return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (token) => {
    const value = Math.floor(Math.random() * 16);
    const nibble = token === "x" ? value : (value & 0x3) | 0x8;
    return nibble.toString(16);
  });
}

function currentUser() {
  try {
    return JSON.parse(localStorage.getItem("user") || "null");
  } catch {
    return null;
  }
}

function deviceId() {
  let value = localStorage.getItem(DEVICE_KEY);
  if (!value) {
    value = createClientSubmissionId();
    localStorage.setItem(DEVICE_KEY, value);
  }
  return value;
}

const BFP_MANUAL_ROLES = new Set([
  "municipal_bfp_administrator",
  "provincial_operations_admin",
  "provincial_bfp_administrator",
  "bfp_administrator",
]);

function canOwnBfpManualDraft(user) {
  return Boolean(
    user?.id && BFP_MANUAL_ROLES.has(String(user.role || "").toLowerCase()),
  );
}

export function ownerKeyFor(kind) {
  if (kind === "citizen") {
    const user = currentUser();
    if (!user?.id)
      throw new Error("Sign in again before saving a citizen report.");
    return `citizen:${user.id}`;
  }

  if (kind === "bfp_manual") {
    const user = currentUser();
    if (!canOwnBfpManualDraft(user)) {
      throw new Error(
        "Sign in again with an authorized BFP verification account before saving this external report.",
      );
    }
    return `bfp_manual:${user.id}`;
  }

  return `guest:${deviceId()}`;
}

export function activeOwnerKeys() {
  const keys = new Set([`guest:${deviceId()}`]);
  const user = currentUser();
  const role = String(user?.role || "").toLowerCase();

  if (user?.id && role === "citizen") {
    keys.add(`citizen:${user.id}`);
  }

  if (canOwnBfpManualDraft(user)) {
    keys.add(`bfp_manual:${user.id}`);
  }

  return keys;
}

function emitChanged(detail = {}) {
  window.dispatchEvent(new CustomEvent(OFFLINE_REPORTS_CHANGED, { detail }));
}

function cleanPayload(payload = {}) {
  return Object.fromEntries(
    Object.entries(payload).filter(
      ([key, value]) => key !== "media" && value !== undefined,
    ),
  );
}

function cleanMedia(media = []) {
  return Array.from(media)
    .filter((file) => file instanceof Blob)
    .slice(0, 5);
}

export async function getLocalReport(clientSubmissionId) {
  const database = await openDatabase();
  const transaction = database.transaction(REPORT_STORE, "readonly");
  return requestResult(
    transaction.objectStore(REPORT_STORE).get(clientSubmissionId),
  );
}

export async function saveLocalReport({
  clientSubmissionId = createClientSubmissionId(),
  kind,
  payload,
  media = [],
  status = "draft",
  originalReportedAt = new Date().toISOString(),
  lastError = null,
}) {
  const existing = await getLocalReport(clientSubmissionId);
  const now = new Date().toISOString();
  const record = {
    clientSubmissionId,
    kind,
    ownerKey: existing?.ownerKey || ownerKeyFor(kind),
    payload: cleanPayload(payload),
    media: cleanMedia(media),
    status,
    originalReportedAt: existing?.originalReportedAt || originalReportedAt,
    offlineCreatedAt:
      existing?.offlineCreatedAt || (!navigator.onLine ? now : null),
    createdAt: existing?.createdAt || now,
    updatedAt: now,
    attemptCount: existing?.attemptCount || 0,
    lastAttemptAt: existing?.lastAttemptAt || null,
    nextRetryAt: existing?.nextRetryAt || null,
    lastError,
  };

  const database = await openDatabase();
  const transaction = database.transaction(REPORT_STORE, "readwrite");
  transaction.objectStore(REPORT_STORE).put(record);
  await transactionDone(transaction);
  emitChanged({ action: "saved", clientSubmissionId });
  return record;
}

export async function patchLocalReport(clientSubmissionId, changes) {
  const current = await getLocalReport(clientSubmissionId);
  if (!current) return null;

  const next = {
    ...current,
    ...changes,
    clientSubmissionId,
    updatedAt: new Date().toISOString(),
  };
  const database = await openDatabase();
  const transaction = database.transaction(REPORT_STORE, "readwrite");
  transaction.objectStore(REPORT_STORE).put(next);
  await transactionDone(transaction);
  emitChanged({ action: "updated", clientSubmissionId });
  return next;
}

export async function deleteLocalReport(clientSubmissionId) {
  const database = await openDatabase();
  const transaction = database.transaction(REPORT_STORE, "readwrite");
  transaction.objectStore(REPORT_STORE).delete(clientSubmissionId);
  await transactionDone(transaction);
  emitChanged({ action: "deleted", clientSubmissionId });
}

export async function listLocalReports({ includeDrafts = true } = {}) {
  const database = await openDatabase();
  const transaction = database.transaction(REPORT_STORE, "readonly");
  const records = await requestResult(
    transaction.objectStore(REPORT_STORE).getAll(),
  );
  const owners = activeOwnerKeys();

  return records
    .filter((record) => owners.has(record.ownerKey))
    .filter((record) => includeDrafts || record.status !== "draft")
    .sort((left, right) =>
      String(right.updatedAt).localeCompare(String(left.updatedAt)),
    );
}

export async function latestLocalDraft(kind) {
  const ownerKey = ownerKeyFor(kind);
  const records = await listLocalReports();
  return records.find(
    (record) =>
      record.kind === kind &&
      record.ownerKey === ownerKey &&
      record.status === "draft",
  );
}

export function offlineStorageError(error) {
  if (error?.name === "QuotaExceededError") {
    return "This device does not have enough storage for the selected evidence. Remove a large file and try again.";
  }
  return error?.message || "The report could not be saved on this device.";
}
