<template>
  <section
    v-if="visibleReports.length"
    class="offline-records"
    :aria-label="t('offline.aria')"
  >
    <header>
      <div class="header-icon"><CloudUpload :size="20" /></div>
      <div>
        <span>{{ t("offline.eyebrow") }}</span>
        <h3>{{ t("offline.title") }}</h3>
        <p>{{ t("offline.help") }}</p>
      </div>
      <strong>{{ visibleReports.length }}</strong>
    </header>

    <div class="record-list">
      <article
        v-for="record in visibleReports"
        :key="record.clientSubmissionId"
      >
        <div class="state-icon" :class="record.status">
          <FilePenLine v-if="record.status === 'draft'" :size="17" />
          <LoaderCircle
            v-else-if="record.status === 'uploading'"
            class="spin"
            :size="17"
          />
          <CircleAlert v-else-if="record.status === 'failed'" :size="17" />
          <Clock3 v-else :size="17" />
        </div>

        <div class="record-copy">
          <strong>{{
            record.payload?.title || typeLabel(record.payload?.incident_type)
          }}</strong>
          <span
            >{{ statusLabel(record.status) }} ·
            {{ formatTime(record.updatedAt) }}</span
          >
          <small v-if="record.lastError">{{ record.lastError }}</small>
          <small v-else-if="record.status !== 'draft'">{{
            t("offline.notReceived")
          }}</small>
        </div>

        <div class="record-actions">
          <RouterLink v-if="record.status === 'draft'" :to="draftRoute(record)">
            {{ t("offline.continue") }}
          </RouterLink>
          <button
            v-else
            type="button"
            :disabled="!online || syncing"
            @click="retry(record.clientSubmissionId)"
          >
            <RefreshCw :size="14" /> {{ t("offline.retry") }}
          </button>
          <button type="button" class="remove" @click="askRemove(record)">
            <Trash2 :size="14" /> {{ t("offline.remove") }}
          </button>
        </div>
      </article>
    </div>

    <footer v-if="visiblePending.length">
      <WifiOff v-if="!online" :size="16" />
      <CloudUpload v-else :size="16" />
      <span v-if="!online">{{ t("offline.waiting") }}</span>
      <span v-else>{{ t("offline.autoSync") }}</span>
      <button
        v-if="online"
        type="button"
        :disabled="syncing"
        @click="retryVisible"
      >
        {{ t("offline.retryAll") }}
      </button>
    </footer>

    <ConfirmationModal
      v-model="removeConfirmation"
      variant="danger"
      :title="t('offline.removeTitle')"
      :description="t('offline.removeHelp')"
      :confirm-text="t('offline.removeConfirm')"
      @confirm="removeSelected"
    />
  </section>
</template>

<script setup>
import { computed, ref } from "vue";
import { RouterLink } from "vue-router";
import {
  CircleAlert,
  Clock3,
  CloudUpload,
  FilePenLine,
  LoaderCircle,
  RefreshCw,
  Trash2,
  WifiOff,
} from "lucide-vue-next";
import ConfirmationModal from "./ConfirmationModal.vue";
import { useConnectivity } from "../composables/useConnectivity";
import { useI18n } from "../composables/useI18n";

const messages = {
  en: {
    "offline.aria": "Reports saved on this device",
    "offline.eyebrow": "Offline reporting",
    "offline.title": "Saved on this device",
    "offline.help":
      "Drafts stay private. Pending reports have not reached BFP until synchronization succeeds.",
    "offline.notReceived":
      "The BFP-Alert server has not confirmed receipt yet.",
    "offline.continue": "Continue",
    "offline.retry": "Retry",
    "offline.remove": "Remove",
    "offline.waiting":
      "Waiting for internet. Pending reports remain on this device until synchronization succeeds.",
    "offline.autoSync": "Automatic synchronization is active.",
    "offline.retryAll": "Retry all",
    "offline.removeTitle": "Remove this saved report?",
    "offline.removeHelp":
      "This removes the local copy and its selected evidence from this device. This cannot be undone.",
    "offline.removeConfirm": "Remove Report",
    "offline.fire": "Fire report",
    "offline.smoke": "Smoke report",
    "offline.chemical": "Chemical incident",
    "offline.other": "Emergency report",
    "offline.draft": "Device draft",
    "offline.pending": "Pending upload",
    "offline.uploading": "Sending",
    "offline.failed": "Upload failed",
    "offline.saved": "Saved",
    "offline.timeUnavailable": "Time unavailable",
  },
  fil: {
    "offline.aria": "Mga report na naka-save sa device",
    "offline.eyebrow": "Offline na pag-uulat",
    "offline.title": "Naka-save sa device",
    "offline.help":
      "Pribado ang mga draft. Hindi pa natatanggap ng BFP ang pending report hangga't hindi matagumpay ang pagpapadala.",
    "offline.notReceived":
      "Hindi pa kinukumpirma ng BFP-Alert server ang pagtanggap.",
    "offline.continue": "Ipagpatuloy",
    "offline.retry": "Subukan muli",
    "offline.remove": "Alisin",
    "offline.waiting":
      "Naghihintay ng internet. Mananatili muna sa device ang pending reports hanggang matagumpay ang synchronization.",
    "offline.autoSync": "Aktibo ang awtomatikong pagpapadala.",
    "offline.retryAll": "Subukan lahat",
    "offline.removeTitle": "Alisin ang naka-save na report?",
    "offline.removeHelp":
      "Aalisin nito sa device ang lokal na kopya at napiling evidence. Hindi na ito maibabalik.",
    "offline.removeConfirm": "Alisin ang Report",
    "offline.fire": "Report ng sunog",
    "offline.smoke": "Report ng usok",
    "offline.chemical": "Chemical incident",
    "offline.other": "Emergency report",
    "offline.draft": "Draft sa device",
    "offline.pending": "Naghihintay ma-upload",
    "offline.uploading": "Ipinapadala",
    "offline.failed": "Hindi na-upload",
    "offline.saved": "Naka-save",
    "offline.timeUnavailable": "Hindi available ang oras",
  },
};

const { online, reports, syncing, retry, remove } = useConnectivity();
const { t, locale } = useI18n(messages);
const props = defineProps({ kind: { type: String, default: null } });
const visibleReports = computed(() =>
  props.kind
    ? reports.value.filter((record) => record.kind === props.kind)
    : reports.value,
);
const visiblePending = computed(() =>
  visibleReports.value.filter((record) => record.status !== "draft"),
);
const removeConfirmation = ref(false);
const selected = ref(null);

function typeLabel(type) {
  return t(
    `offline.${["fire", "smoke", "chemical", "other"].includes(type) ? type : "other"}`,
  );
}

function statusLabel(status) {
  const key = ["draft", "pending", "uploading", "failed"].includes(status)
    ? status
    : "saved";
  return t(`offline.${key}`);
}

function formatTime(value) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("offline.timeUnavailable");
  const datePart = new Intl.DateTimeFormat(locale.value, {
    month: "long",
    day: "numeric",
  }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);
  return `${datePart}, ${timePart}`;
}

function draftRoute(record) {
  if (record.kind === "citizen") return "/citizen/report";
  if (record.kind === "bfp_manual") return "/admin/reports/manual";
  return "/report";
}

function askRemove(record) {
  selected.value = record;
  removeConfirmation.value = true;
}

async function removeSelected({ close } = {}) {
  if (selected.value) await remove(selected.value.clientSubmissionId);
  selected.value = null;
  close?.();
}

async function retryVisible() {
  for (const record of visiblePending.value) {
    await retry(record.clientSubmissionId);
  }
}
</script>

<style scoped>
.offline-records {
  overflow: hidden;
  margin-bottom: 1rem;
  border: 1px solid rgba(217, 119, 6, 0.25);
  border-radius: 1rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  box-shadow: var(--shadow-sm);
}
.offline-records > header {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: start;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border-light);
  background: rgba(217, 119, 6, 0.045);
}
.header-icon,
.state-icon {
  display: grid;
  place-items: center;
  border-radius: 0.65rem;
}
.header-icon {
  width: 2.5rem;
  height: 2.5rem;
  background: rgba(217, 119, 6, 0.11);
  color: #d97706;
}
.offline-records header span {
  color: #d97706;
  font-size: 0.65rem;
  font-weight: 850;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.offline-records h3 {
  margin: 0.08rem 0;
  font-size: 1rem;
}
.offline-records header p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.72rem;
  line-height: 1.4;
}
.offline-records header > strong {
  display: grid;
  min-width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  border-radius: 999px;
  background: #d97706;
  color: #fff;
  font-size: 0.72rem;
}
.record-list {
  padding: 0 1rem;
}
.record-list article {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.75rem 0;
  border-bottom: 1px solid var(--border-light);
}
.record-list article:last-child {
  border-bottom: 0;
}
.state-icon {
  width: 2.15rem;
  height: 2.15rem;
  background: var(--bg-tertiary);
  color: #64748b;
}
.state-icon.pending,
.state-icon.uploading {
  color: #d97706;
}
.state-icon.failed {
  color: #dc2626;
}
.state-icon.draft {
  color: #7c3aed;
}
.record-copy {
  min-width: 0;
}
.record-copy strong,
.record-copy span,
.record-copy small {
  display: block;
}
.record-copy strong {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.77rem;
}
.record-copy span {
  margin-top: 0.08rem;
  color: var(--text-secondary);
  font-size: 0.67rem;
}
.record-copy small {
  margin-top: 0.12rem;
  color: #b45309;
  font-size: 0.64rem;
  line-height: 1.35;
}
.record-actions {
  display: flex;
  gap: 0.35rem;
}
.record-actions a,
.record-actions button,
.offline-records footer button {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.42rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
  color: inherit;
  font: inherit;
  font-size: 0.66rem;
  font-weight: 800;
  text-decoration: none;
  cursor: pointer;
}
.record-actions .remove {
  color: #dc2626;
}
.record-actions button:disabled,
.offline-records footer button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.offline-records > footer {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.65rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.68rem;
}
.offline-records > footer svg {
  color: #d97706;
}
.offline-records > footer button {
  margin-left: auto;
}
.spin {
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
@media (max-width: 680px) {
  .record-list article {
    grid-template-columns: auto minmax(0, 1fr);
  }
  .record-actions {
    grid-column: 2;
    flex-wrap: wrap;
  }
  .offline-records > footer {
    align-items: flex-start;
    flex-wrap: wrap;
  }
  .offline-records > footer button {
    margin-left: 0;
  }
}
</style>
