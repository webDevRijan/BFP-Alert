import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import {
  createClientSubmissionId,
  deleteLocalReport,
  latestLocalDraft,
  offlineStorageError,
  saveLocalReport,
} from "../services/offlineReportStore";
import { queueReportForUpload, syncReport } from "../services/offlineReportSync";

function plainPayload(form, location) {
  const payload = {};
  for (const [key, value] of Object.entries(form)) {
    if (key !== "media") payload[key] = value;
  }
  payload.latitude = location.value?.lat ?? null;
  payload.longitude = location.value?.lng ?? null;
  return payload;
}

function meaningful(payload, media) {
  return Boolean(
    payload.title ||
      payload.description ||
      payload.address ||
      payload.barangay ||
      payload.municipality_city ||
      payload.landmark ||
      payload.people_at_risk ||
      payload.latitude != null ||
      media.length,
  );
}

function effectiveOriginalReportedAt(form, fallback) {
  return form.original_reported_at || fallback;
}

export function useOfflineReportForm({ kind, form, location, onRestored, onStorageError }) {
  const clientSubmissionId = ref(createClientSubmissionId());
  const originalReportedAt = ref(new Date().toISOString());
  const savedOnDeviceAt = ref(null);
  const restoring = ref(true);
  const finalized = ref(false);
  let timer = null;

  async function restoreDraft() {
    try {
      const draft = await latestLocalDraft(kind);
      if (!draft) return;
      clientSubmissionId.value = draft.clientSubmissionId;
      originalReportedAt.value = draft.originalReportedAt;
      Object.assign(form, draft.payload || {});
      const restoredMedia = (draft.media || []).map((file, index) =>
        file instanceof File
          ? file
          : new File([file], file.name || `offline-evidence-${index + 1}`, {
              type: file.type || "application/octet-stream",
              lastModified: file.lastModified || Date.now(),
            }),
      );
      form.media.splice(0, form.media.length, ...restoredMedia);
      location.value = {
        lat: draft.payload?.latitude ?? null,
        lng: draft.payload?.longitude ?? null,
      };
      savedOnDeviceAt.value = draft.updatedAt;
      onRestored?.(draft);
    } catch (error) {
      onStorageError?.(offlineStorageError(error));
    } finally {
      restoring.value = false;
    }
  }

  async function saveDeviceDraft({ force = true } = {}) {
    if (finalized.value || restoring.value) return null;
    const payload = plainPayload(form, location);
    if (!force && !meaningful(payload, form.media)) return null;
    try {
      const record = await saveLocalReport({
        clientSubmissionId: clientSubmissionId.value,
        kind,
        payload,
        media: form.media,
        status: "draft",
        originalReportedAt: effectiveOriginalReportedAt(
          form,
          originalReportedAt.value,
        ),
      });
      savedOnDeviceAt.value = record.updatedAt;
      return record;
    } catch (error) {
      onStorageError?.(offlineStorageError(error));
      throw error;
    }
  }

  async function queueAndSubmit() {
    finalized.value = true;
    window.clearTimeout(timer);
    try {
      const record = await queueReportForUpload({
        clientSubmissionId: clientSubmissionId.value,
        kind,
        payload: plainPayload(form, location),
        media: form.media,
        originalReportedAt: effectiveOriginalReportedAt(
          form,
          originalReportedAt.value,
        ),
      });
      return syncReport(record.clientSubmissionId, { force: true });
    } catch (error) {
      finalized.value = false;
      throw error;
    }
  }

  async function clearDeviceDraft() {
    finalized.value = true;
    window.clearTimeout(timer);
    await deleteLocalReport(clientSubmissionId.value);
  }

  function scheduleAutosave() {
    if (restoring.value || finalized.value) return;
    window.clearTimeout(timer);
    timer = window.setTimeout(() => saveDeviceDraft({ force: false }), 800);
  }

  watch(
    () => [
      form.source,
      form.original_reported_at,
      form.title,
      form.description,
      form.incident_type,
      form.severity_reported,
      form.people_at_risk,
      form.people_at_risk_details,
      form.address,
      form.province,
      form.municipality_city,
      form.municipality_psgc_code,
      form.barangay,
      form.barangay_psgc_code,
      form.landmark,
      form.reporter_name,
      form.reporter_phone,
      form.reporter_email,
      location.value?.lat,
      location.value?.lng,
      form.media.map((file) => `${file.name}:${file.size}:${file.lastModified}`).join("|"),
    ],
    scheduleAutosave,
  );

  onMounted(restoreDraft);
  onBeforeUnmount(() => {
    window.clearTimeout(timer);
    if (!restoring.value && !finalized.value) saveDeviceDraft({ force: false });
  });

  return {
    clientSubmissionId,
    originalReportedAt,
    savedOnDeviceAt,
    restoring,
    saveDeviceDraft,
    queueAndSubmit,
    clearDeviceDraft,
  };
}
