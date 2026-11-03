import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import {
  deleteLocalReport,
  listLocalReports,
  OFFLINE_REPORTS_CHANGED,
} from "../services/offlineReportStore";
import {
  initializeOfflineReportSync,
  OFFLINE_SYNC_EVENT,
  retryReport,
  syncPendingReports,
} from "../services/offlineReportSync";

export function useConnectivity() {
  const online = ref(navigator.onLine);
  const reports = ref([]);
  const loading = ref(true);
  const syncing = ref(false);

  const drafts = computed(() => reports.value.filter((item) => item.status === "draft"));
  const pending = computed(() => reports.value.filter((item) => item.status !== "draft"));
  const failed = computed(() => reports.value.filter((item) => item.status === "failed"));

  async function refresh() {
    try {
      reports.value = await listLocalReports();
    } finally {
      loading.value = false;
    }
  }

  async function retry(clientSubmissionId) {
    syncing.value = true;
    try {
      return await retryReport(clientSubmissionId);
    } finally {
      syncing.value = false;
      await refresh();
    }
  }

  async function retryAll() {
    syncing.value = true;
    try {
      return await syncPendingReports({ force: true });
    } finally {
      syncing.value = false;
      await refresh();
    }
  }

  async function remove(clientSubmissionId) {
    await deleteLocalReport(clientSubmissionId);
    await refresh();
  }

  function connectionChanged() {
    online.value = navigator.onLine;
    refresh();
  }

  function storageChanged() {
    refresh();
  }

  function syncChanged(event) {
    syncing.value = event.detail?.action === "uploading";
    refresh();
  }

  onMounted(() => {
    initializeOfflineReportSync();
    window.addEventListener("online", connectionChanged);
    window.addEventListener("offline", connectionChanged);
    window.addEventListener(OFFLINE_REPORTS_CHANGED, storageChanged);
    window.addEventListener(OFFLINE_SYNC_EVENT, syncChanged);
    refresh();
  });

  onBeforeUnmount(() => {
    window.removeEventListener("online", connectionChanged);
    window.removeEventListener("offline", connectionChanged);
    window.removeEventListener(OFFLINE_REPORTS_CHANGED, storageChanged);
    window.removeEventListener(OFFLINE_SYNC_EVENT, syncChanged);
  });

  return {
    online,
    reports,
    drafts,
    pending,
    failed,
    loading,
    syncing,
    refresh,
    retry,
    retryAll,
    remove,
  };
}
