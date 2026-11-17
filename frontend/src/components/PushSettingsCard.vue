<template>
  <section
    class="push-card"
    :class="{
      'reduce-motion-ui': reducedMotion,
    }"
  >
    <div class="push-head">
      <span class="push-icon tone-purple">
        <BellRing :size="19" />
      </span>

      <div>
        <div class="push-title-row">
          <strong>{{ t("push.title") }}</strong>

          <span v-if="!loading" class="push-status" :class="statusTone">
            <component :is="statusIcon" :size="13" />
            {{ statusLabel }}
          </span>
        </div>

        <p>{{ t("push.description") }}</p>
      </div>
    </div>

    <div v-if="loading" class="push-loading" :aria-label="t('push.checking')">
      <div class="push-loading-copy">
        <span class="skeleton line-skeleton"></span>
        <span class="skeleton line-skeleton short"></span>
      </div>

      <span class="skeleton button-skeleton"></span>
    </div>

    <template v-else>
      <div class="push-details">
        <div class="detail-chip">
          <MonitorSmartphone :size="15" />
          <span>
            <strong>{{ t("push.browserSupport") }}</strong>
            {{
              support.supported ? t("push.supported") : t("push.unsupported")
            }}
          </span>
        </div>

        <div class="detail-chip">
          <ShieldCheck :size="15" />
          <span>
            <strong>{{ t("push.permission") }}</strong>
            {{ permissionLabel }}
          </span>
        </div>

        <div class="detail-chip">
          <CloudCog :size="15" />
          <span>
            <strong>{{ t("push.delivery") }}</strong>
            {{
              deliveryAvailable ? t("push.configured") : t("push.notConfigured")
            }}
          </span>
        </div>
      </div>

      <div v-if="support.permission === 'denied'" class="push-warning">
        <TriangleAlert :size="17" />
        <p>{{ t("push.permissionDeniedHelp") }}</p>
      </div>

      <div v-else-if="!deliveryAvailable" class="push-info">
        <CircleAlert :size="17" />
        <p>{{ t("push.deliveryUnavailableHelp") }}</p>
      </div>

      <div v-else-if="!support.supported" class="push-info">
        <CircleAlert :size="17" />
        <p>{{ t("push.unsupportedHelp") }}</p>
      </div>

      <div class="push-actions">
        <span class="device-note">
          <Info :size="15" />
          {{ t("push.deviceSpecific") }}
        </span>

        <button
          v-if="!enabled"
          type="button"
          class="push-btn"
          :disabled="
            busy ||
            !support.supported ||
            !deliveryAvailable ||
            support.permission === 'denied'
          "
          @click="askEnable"
        >
          <LoaderCircle v-if="busy" :size="16" class="spinning" />
          <BellPlus v-else :size="16" />

          {{ busy ? t("push.enabling") : t("push.enable") }}
        </button>

        <button
          v-else
          type="button"
          class="push-btn danger"
          :disabled="busy"
          @click="askDisable"
        >
          <LoaderCircle v-if="busy" :size="16" class="spinning" />
          <BellOff v-else :size="16" />

          {{ busy ? t("push.disabling") : t("push.disable") }}
        </button>
      </div>
    </template>

    <ConfirmationModal
      v-model="confirm.open"
      :variant="confirm.variant"
      :title="confirm.title"
      :description="confirm.description"
      :confirm-text="confirm.confirmText"
      :loading="confirm.loading"
      @confirm="runConfirm"
    />

    <NotificationModal
      v-model="notice.open"
      :variant="notice.variant"
      :title="notice.title"
      :message="notice.message"
    />
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  BellOff,
  BellPlus,
  BellRing,
  CheckCircle2,
  CircleAlert,
  CloudCog,
  Info,
  LoaderCircle,
  MonitorSmartphone,
  ShieldCheck,
  TriangleAlert,
} from "lucide-vue-next";
import ConfirmationModal from "./ConfirmationModal.vue";
import NotificationModal from "./NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import {
  disablePushNotifications,
  enablePushNotifications,
  pushSupportStatus,
  synchronizePushRegistration,
} from "../services/notifications";
import { updateMySettings } from "../services/settings";
import "../styles/bfpTypography.css";

const props = defineProps({
  deliveryAvailable: {
    type: Boolean,
    default: false,
  },
  parentLoading: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["updated"]);

const messages = {
  en: {
    "push.title": "Browser push notifications",
    "push.description":
      "Receive verified BFP-Alert updates on this browser even when the page is not in the foreground.",
    "push.checking": "Checking browser push notifications",
    "push.browserSupport": "Browser",
    "push.supported": "Supported",
    "push.unsupported": "Unsupported",
    "push.permission": "Permission",
    "push.permissionGranted": "Granted",
    "push.permissionDenied": "Blocked",
    "push.permissionDefault": "Not requested",
    "push.permissionUnknown": "Unknown",
    "push.delivery": "BFP-Alert delivery",
    "push.configured": "Configured",
    "push.notConfigured": "Not configured",
    "push.permissionDeniedHelp":
      "Notifications are blocked in this browser's site settings. Allow notifications for BFP-Alert before trying again.",
    "push.deliveryUnavailableHelp":
      "Browser push delivery is not configured on this BFP-Alert deployment yet.",
    "push.unsupportedHelp":
      "This browser or device does not support the push-notification features required by BFP-Alert.",
    "push.deviceSpecific": "Push registration applies to this browser/device.",
    "push.enable": "Enable push",
    "push.enabling": "Enabling...",
    "push.disable": "Disable push",
    "push.disabling": "Disabling...",
    "push.statusEnabled": "Enabled",
    "push.statusDisabled": "Disabled",
    "push.statusBlocked": "Blocked",
    "push.statusUnavailable": "Unavailable",
    "push.enableConfirmTitle": "Enable push notifications?",
    "push.enableConfirmDescription":
      "Your browser may ask permission to receive BFP-Alert notifications. This browser/device is registered only after permission is granted.",
    "push.enableConfirmButton": "Continue",
    "push.disableConfirmTitle": "Disable push notifications?",
    "push.disableConfirmDescription":
      "This browser/device will stop receiving BFP-Alert push notifications.",
    "push.disableConfirmButton": "Disable push",
    "push.permissionNotGrantedTitle": "Notifications not enabled",
    "push.permissionNotGrantedMessage":
      "Notification permission was not granted.",
    "push.enabledTitle": "Push notifications enabled",
    "push.enabledMessage":
      "This browser/device can now receive BFP-Alert push notifications.",
    "push.enableErrorTitle": "Unable to enable push",
    "push.enableErrorMessage":
      "Browser push registration could not be completed.",
    "push.disabledTitle": "Push notifications disabled",
    "push.disabledMessage":
      "This browser/device is no longer registered for BFP-Alert push notifications.",
    "push.disableErrorTitle": "Unable to disable push",
    "push.disableErrorMessage":
      "This browser/device could not be unregistered from push notifications.",
    "push.disabledWithWarningTitle": "Push disabled with a warning",
    "push.firebaseCleanupWarning":
      "The device was revoked in BFP-Alert, but Firebase could not complete token deletion. The browser push subscription may still exist.",
    "push.settingsUpdateWarning":
      "Your notification preference could not be saved. Please check your settings again.",
  },

  fil: {
    "push.title": "Browser push notifications",
    "push.description":
      "Tumanggap ng verified BFP-Alert updates sa browser na ito kahit hindi nasa foreground ang page.",
    "push.checking": "Sinusuri ang browser push notifications",
    "push.browserSupport": "Browser",
    "push.supported": "Supported",
    "push.unsupported": "Hindi supported",
    "push.permission": "Permission",
    "push.permissionGranted": "Pinayagan",
    "push.permissionDenied": "Blocked",
    "push.permissionDefault": "Hindi pa hinihingi",
    "push.permissionUnknown": "Hindi alam",
    "push.delivery": "BFP-Alert delivery",
    "push.configured": "Configured",
    "push.notConfigured": "Hindi configured",
    "push.permissionDeniedHelp":
      "Blocked ang notifications sa site settings ng browser na ito. Payagan ang notifications para sa BFP-Alert bago subukan muli.",
    "push.deliveryUnavailableHelp":
      "Hindi pa configured ang browser push delivery sa BFP-Alert deployment na ito.",
    "push.unsupportedHelp":
      "Hindi supported ng browser o device na ito ang push-notification features na kailangan ng BFP-Alert.",
    "push.deviceSpecific":
      "Para lamang sa browser/device na ito ang push registration.",
    "push.enable": "I-enable ang push",
    "push.enabling": "Ini-enable...",
    "push.disable": "I-disable ang push",
    "push.disabling": "Dini-disable...",
    "push.statusEnabled": "Enabled",
    "push.statusDisabled": "Disabled",
    "push.statusBlocked": "Blocked",
    "push.statusUnavailable": "Unavailable",
    "push.enableConfirmTitle": "I-enable ang push notifications?",
    "push.enableConfirmDescription":
      "Maaaring humingi ng permission ang browser upang makatanggap ng BFP-Alert notifications. Mare-register lamang ang browser/device na ito pagkatapos maibigay ang permission.",
    "push.enableConfirmButton": "Magpatuloy",
    "push.disableConfirmTitle": "I-disable ang push notifications?",
    "push.disableConfirmDescription":
      "Hihinto ang browser/device na ito sa pagtanggap ng BFP-Alert push notifications.",
    "push.disableConfirmButton": "I-disable ang push",
    "push.permissionNotGrantedTitle": "Hindi na-enable ang notifications",
    "push.permissionNotGrantedMessage":
      "Hindi naibigay ang notification permission.",
    "push.enabledTitle": "Enabled ang push notifications",
    "push.enabledMessage":
      "Maaari nang makatanggap ng BFP-Alert push notifications ang browser/device na ito.",
    "push.enableErrorTitle": "Hindi ma-enable ang push",
    "push.enableErrorMessage":
      "Hindi makumpleto ang browser push registration.",
    "push.disabledTitle": "Disabled ang push notifications",
    "push.disabledMessage":
      "Hindi na registered para sa BFP-Alert push notifications ang browser/device na ito.",
    "push.disableErrorTitle": "Hindi ma-disable ang push",
    "push.disableErrorMessage":
      "Hindi ma-unregister ang browser/device na ito mula sa push notifications.",
    "push.disabledWithWarningTitle": "Na-disable ang push, ngunit may babala",
    "push.firebaseCleanupWarning":
      "Na-revoke ang device sa BFP-Alert, pero hindi natapos ng Firebase ang pagtanggal ng token. Maaaring mayroon pang browser push subscription.",
    "push.settingsUpdateWarning":
      "Hindi na-save ang notification preference. Pakisuri muli ang settings.",
  },
};

const { reducedMotion } = useTheme();
const { t } = useI18n(messages);

const internalLoading = ref(true);
const busy = ref(false);
const enabled = ref(false);

const support = reactive(pushSupportStatus());

const confirm = reactive({
  open: false,
  variant: "warning",
  title: "",
  description: "",
  confirmText: "",
  loading: false,
  action: "",
});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const loading = computed(() => props.parentLoading || internalLoading.value);

const permissionLabel = computed(() => {
  const permission = support.permission || "unknown";

  const labels = {
    granted: t("push.permissionGranted"),
    denied: t("push.permissionDenied"),
    default: t("push.permissionDefault"),
  };

  return labels[permission] || t("push.permissionUnknown");
});

const statusLabel = computed(() => {
  if (!props.deliveryAvailable || !support.supported) {
    return t("push.statusUnavailable");
  }

  if (support.permission === "denied") {
    return t("push.statusBlocked");
  }

  return enabled.value ? t("push.statusEnabled") : t("push.statusDisabled");
});

const statusTone = computed(() => {
  if (support.permission === "denied") {
    return "status-warning";
  }

  if (!props.deliveryAvailable || !support.supported) {
    return "status-muted";
  }

  return enabled.value ? "status-success" : "status-muted";
});

const statusIcon = computed(() => {
  if (enabled.value && props.deliveryAvailable && support.supported) {
    return CheckCircle2;
  }

  if (support.permission === "denied") {
    return TriangleAlert;
  }

  return CircleAlert;
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function apiError(error, fallback) {
  return error?.response?.data?.message || error?.message || fallback;
}

function askEnable() {
  Object.assign(confirm, {
    open: true,
    variant: "warning",
    title: t("push.enableConfirmTitle"),
    description: t("push.enableConfirmDescription"),
    confirmText: t("push.enableConfirmButton"),
    action: "enable",
  });
}

function askDisable() {
  Object.assign(confirm, {
    open: true,
    variant: "warning",
    title: t("push.disableConfirmTitle"),
    description: t("push.disableConfirmDescription"),
    confirmText: t("push.disableConfirmButton"),
    action: "disable",
  });
}

async function disable() {
  busy.value = true;

  try {
    const result = await disablePushNotifications();

    // The Laravel device revocation succeeded.
    enabled.value = false;

    let settingsError = null;

    try {
      await updateMySettings({
        push_notifications: false,
      });
    } catch (error) {
      settingsError = error;
    }

    emit("updated", false);

    if (result.firebaseCleanupPending || settingsError) {
      const warnings = [];

      if (result.firebaseCleanupPending) {
        warnings.push(t("push.firebaseCleanupWarning"));
      }

      if (settingsError) {
        warnings.push(t("push.settingsUpdateWarning"));
      }

      notify("warning", t("push.disabledWithWarningTitle"), warnings.join(" "));
    } else {
      notify("success", t("push.disabledTitle"), t("push.disabledMessage"));
    }
  } catch (error) {
    notify(
      "error",
      t("push.disableErrorTitle"),
      apiError(error, t("push.disableErrorMessage")),
    );
  } finally {
    busy.value = false;
  }
}

async function runConfirm({ close } = {}) {
  if (!confirm.action) return;

  confirm.loading = true;

  try {
    if (confirm.action === "enable") {
      await enable();
    } else if (confirm.action === "disable") {
      await disable();
    }

    close?.();
    confirm.open = false;
  } finally {
    confirm.loading = false;
    confirm.action = "";
  }
}

async function enable() {
  busy.value = true;

  try {
    const result = await enablePushNotifications();

    Object.assign(support, pushSupportStatus());

    if (!result.enabled) {
      notify(
        "warning",
        t("push.permissionNotGrantedTitle"),
        t("push.permissionNotGrantedMessage"),
      );
      return;
    }

    enabled.value = true;

    await updateMySettings({
      push_notifications: true,
    });

    emit("updated", true);

    notify("success", t("push.enabledTitle"), t("push.enabledMessage"));
  } catch (error) {
    notify(
      "error",
      t("push.enableErrorTitle"),
      apiError(error, t("push.enableErrorMessage")),
    );
  } finally {
    busy.value = false;
  }
}

onMounted(async () => {
  try {
    const result = await synchronizePushRegistration();

    enabled.value = Boolean(result.enabled);
  } catch {
    // Keep the settings page usable if push synchronization is unavailable.
  } finally {
    Object.assign(support, pushSupportStatus());

    internalLoading.value = false;
  }
});
</script>

<style scoped>
.push-card {
  box-sizing: border-box;
  min-width: 0;
  margin-top: 0.65rem;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.75rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.push-head {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.5rem;
}

.push-head > div:last-child {
  min-width: 0;
  flex: 1;
}

.push-icon {
  display: inline-flex;
  width: 2.3rem;
  height: 2.3rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.68rem;
}

.push-title-row {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
}

.push-title-row strong {
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.push-head p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.push-status {
  display: inline-flex;
  align-items: center;
  gap: 0.24rem;
  padding: 0.23rem 0.4rem;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 800;
}

.status-success {
  background: rgba(22, 163, 74, 0.09);
  color: #15803d;
}

.status-warning {
  background: rgba(217, 119, 6, 0.09);
  color: #d97706;
}

.status-muted {
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.push-details {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr));
  gap: 0.45rem;
  margin-top: 0.65rem;
}

.detail-chip {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.36rem;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-secondary);
  color: var(--text-secondary);
}

.detail-chip > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
  color: #7c3aed;
}

.detail-chip span {
  min-width: 0;
  font-size: var(--bfp-font-small);
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.detail-chip strong {
  display: block;
  margin-bottom: 0.04rem;
  color: var(--text-primary);
}

.push-warning,
.push-info {
  display: flex;
  align-items: flex-start;
  gap: 0.4rem;
  margin-top: 0.6rem;
  padding: 0.55rem 0.6rem;
  border-radius: 0.62rem;
}

.push-warning {
  border: 1px solid rgba(217, 119, 6, 0.2);
  background: rgba(217, 119, 6, 0.06);
}

.push-info {
  border: 1px solid rgba(37, 99, 235, 0.18);
  background: rgba(37, 99, 235, 0.05);
}

.push-warning > svg,
.push-info > svg {
  flex-shrink: 0;
  margin-top: 0.04rem;
}

.push-warning > svg {
  color: #d97706;
}

.push-info > svg {
  color: #2563eb;
}

.push-warning p,
.push-info p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.push-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  margin-top: 0.65rem;
  padding-top: 0.6rem;
  border-top: 1px solid var(--border-light);
}

.device-note {
  display: inline-flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.3rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.device-note > svg {
  flex-shrink: 0;
  margin-top: 0.03rem;
}

.push-btn {
  display: inline-flex;
  min-height: 2.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  flex-shrink: 0;
  padding: 0.46rem 0.62rem;
  border: 1px solid #ff4444;
  border-radius: 0.58rem;
  background: #ff4444;
  color: #fff;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.push-btn.danger {
  border-color: #dc2626;
  background: transparent;
  color: #dc2626;
}

.push-btn:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.push-loading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  margin-top: 0.65rem;
}

.push-loading-copy {
  display: grid;
  gap: 0.32rem;
  min-width: 0;
  flex: 1;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.42rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(
    90deg,
    transparent,
    rgba(148, 163, 184, 0.16),
    transparent
  );
  animation: shimmer 1.2s infinite;
}

.line-skeleton {
  width: min(32rem, 85%);
  height: 0.6rem;
}

.line-skeleton.short {
  width: min(19rem, 56%);
}

.button-skeleton {
  width: 7.2rem;
  height: 2.25rem;
  flex-shrink: 0;
  border-radius: 0.58rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@media (max-width: 620px) {
  .push-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .push-btn {
    width: 100%;
  }

  .push-loading {
    align-items: stretch;
    flex-direction: column;
  }
}
</style>
