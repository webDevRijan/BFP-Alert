import { createCitizenReport, createGuestReport, createManualReport } from "./reports";
import {
  deleteLocalReport,
  getLocalReport,
  listLocalReports,
  OFFLINE_REPORTS_CHANGED,
  patchLocalReport,
  saveLocalReport,
} from "./offlineReportStore";

export const OFFLINE_SYNC_EVENT = "bfp-alert:offline-sync";
let synchronizationPromise = null;
let initialized = false;
let retryTimer = null;

function emitSync(detail) {
  window.dispatchEvent(new CustomEvent(OFFLINE_SYNC_EVENT, { detail }));
}

function apiMessage(error) {
  const errors = error?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);
    if (first) return String(first);
  }
  return error?.response?.data?.message || error?.message || "The upload failed.";
}

function transientFailure(error) {
  const status = Number(error?.response?.status || 0);
  return !error?.response || status === 408 || status === 429 || status >= 500;
}

function nextRetry(attemptCount) {
  const delay = Math.min(5 * 60_000, 5_000 * 2 ** Math.min(attemptCount, 6));
  return new Date(Date.now() + delay).toISOString();
}

function submissionPayload(record) {
  return {
    ...record.payload,
    media: record.media || [],
    client_submission_id: record.clientSubmissionId,
    original_reported_at: record.originalReportedAt,
    offline_created_at: record.offlineCreatedAt || undefined,
    save_as_draft: false,
  };
}

export function isNetworkFailure(error) {
  return !navigator.onLine || !error?.response || error?.code === "ERR_NETWORK";
}

export async function queueReportForUpload(options) {
  return saveLocalReport({ ...options, status: "pending", lastError: null });
}

export async function syncReport(clientSubmissionId, { force = false } = {}) {
  if (!navigator.onLine) return { queued: true, offline: true };
  const record = await getLocalReport(clientSubmissionId);
  if (!record || record.status === "draft") return { skipped: true };
  if (!force && record.status === "failed" && !record.nextRetryAt) {
    return { skipped: true, needsAttention: true };
  }

  if (!force && record.nextRetryAt && new Date(record.nextRetryAt).getTime() > Date.now()) {
    return { queued: true, retryAt: record.nextRetryAt };
  }

  const attemptCount = Number(record.attemptCount || 0) + 1;
  await patchLocalReport(clientSubmissionId, {
    status: "uploading",
    attemptCount,
    lastAttemptAt: new Date().toISOString(),
    nextRetryAt: null,
    lastError: null,
  });

  emitSync({ action: "uploading", clientSubmissionId });

  try {
    let data;

    if (record.kind === "citizen") {
      data = await createCitizenReport(submissionPayload(record));
    } else if (record.kind === "bfp_manual") {
      data = await createManualReport(submissionPayload(record));
    } else {
      data = await createGuestReport(submissionPayload(record));
    }

    await deleteLocalReport(clientSubmissionId);
    emitSync({
      action: "synced",
      clientSubmissionId,
      report: data.report,
      alreadyReceived: Boolean(data.already_received),
    });
    return { synced: true, data };
  } catch (error) {
    const retryable = transientFailure(error);
    const retryAt = retryable ? nextRetry(attemptCount) : null;
    await patchLocalReport(clientSubmissionId, {
      status: retryable ? "pending" : "failed",
      lastError: apiMessage(error),
      nextRetryAt: retryAt,
    });
    emitSync({
      action: retryable ? "retry-scheduled" : "failed",
      clientSubmissionId,
      message: apiMessage(error),
      retryAt,
    });
    scheduleNextRetry();
    return { queued: retryable, failed: !retryable, error };
  }
}

export async function syncPendingReports({ force = false } = {}) {
  if (!navigator.onLine) return { synced: 0, pending: true };
  if (synchronizationPromise) return synchronizationPromise;

  synchronizationPromise = (async () => {
    const records = await listLocalReports({ includeDrafts: false });
    let synced = 0;
    for (const record of records) {
      const result = await syncReport(record.clientSubmissionId, { force });
      if (result.synced) synced += 1;
    }
    return { synced };
  })().finally(() => {
    synchronizationPromise = null;
    scheduleNextRetry();
  });

  return synchronizationPromise;
}

export async function retryReport(clientSubmissionId) {
  await patchLocalReport(clientSubmissionId, {
    status: "pending",
    nextRetryAt: null,
    lastError: null,
  });
  return syncReport(clientSubmissionId, { force: true });
}

async function scheduleNextRetry() {
  window.clearTimeout(retryTimer);
  if (!navigator.onLine) return;
  const records = await listLocalReports({ includeDrafts: false });
  const dueTimes = records
    .map((record) => new Date(record.nextRetryAt || 0).getTime())
    .filter((time) => Number.isFinite(time) && time > Date.now());
  if (!dueTimes.length) return;
  const delay = Math.max(500, Math.min(...dueTimes) - Date.now());
  retryTimer = window.setTimeout(() => syncPendingReports(), delay);
}

export function initializeOfflineReportSync() {
  if (initialized) return;
  initialized = true;

  window.addEventListener("online", () => syncPendingReports({ force: true }));
  window.addEventListener(OFFLINE_REPORTS_CHANGED, scheduleNextRetry);
  navigator.serviceWorker?.addEventListener("message", (event) => {
    if (event.data?.type === "BFP_SYNC_OFFLINE_REPORTS") {
      syncPendingReports({ force: true });
    }
  });

  if (navigator.onLine) syncPendingReports();
}
