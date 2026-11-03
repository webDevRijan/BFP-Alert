<template>
  <aside
    v-if="!online || pending.length || failed.length"
    class="connectivity-indicator"
    :class="{ offline: !online, failed: failed.length }"
    role="status"
    aria-live="polite"
  >
    <WifiOff v-if="!online" :size="18" />
    <CloudUpload v-else-if="pending.length" :size="18" />
    <CircleAlert v-else :size="18" />

    <div>
      <strong>{{ title }}</strong>
      <span>{{ description }}</span>
    </div>

    <button
      v-if="online && pending.length"
      type="button"
      :disabled="syncing"
      @click="retryAll"
    >
      <RefreshCw :size="15" :class="{ spin: syncing }" />
      {{ syncing ? t("connectivity.sending") : t("connectivity.retry") }}
    </button>
  </aside>
</template>

<script setup>
import { computed } from "vue";
import { CircleAlert, CloudUpload, RefreshCw, WifiOff } from "lucide-vue-next";
import { useConnectivity } from "../composables/useConnectivity";
import { useI18n } from "../composables/useI18n";

const messages = {
  en: {
    "connectivity.offline": "You are offline",
    "connectivity.failed": "A saved report needs attention",
    "connectivity.waiting": "{count} report(s) waiting to send",
    "connectivity.offlinePending": "Your saved report has not reached BFP. It will send when the connection returns.",
    "connectivity.offlineEmpty": "You can prepare a report, but BFP cannot receive it until you reconnect.",
    "connectivity.failedHelp": "Open the saved reports list to review the error and retry.",
    "connectivity.syncing": "BFP-Alert is synchronizing the report with the server.",
    "connectivity.sending": "Sending",
    "connectivity.retry": "Retry",
  },
  fil: {
    "connectivity.offline": "Offline ka",
    "connectivity.failed": "May naka-save na report na kailangang suriin",
    "connectivity.waiting": "{count} report ang naghihintay maipadala",
    "connectivity.offlinePending": "Hindi pa natatanggap ng BFP ang naka-save na report. Maipapadala ito kapag bumalik ang internet.",
    "connectivity.offlineEmpty": "Maaari kang gumawa ng report, pero hindi ito matatanggap ng BFP hangga't hindi ka nakakonekta.",
    "connectivity.failedHelp": "Buksan ang listahan ng mga naka-save na report upang suriin ang error at subukan muli.",
    "connectivity.syncing": "Ipinapadala ng BFP-Alert ang report sa server.",
    "connectivity.sending": "Ipinapadala",
    "connectivity.retry": "Subukan muli",
  },
};

const { online, pending, failed, syncing, retryAll } = useConnectivity();
const { t } = useI18n(messages);

const title = computed(() => {
  if (!online.value) return t("connectivity.offline");
  if (failed.value.length) return t("connectivity.failed");
  return t("connectivity.waiting", { count: pending.value.length });
});

const description = computed(() => {
  if (!online.value) {
    return pending.value.length
      ? t("connectivity.offlinePending")
      : t("connectivity.offlineEmpty");
  }
  if (failed.value.length) return t("connectivity.failedHelp");
  return t("connectivity.syncing");
});
</script>

<style scoped>
.connectivity-indicator{position:fixed;right:1rem;bottom:1rem;z-index:2500;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.65rem;align-items:center;width:min(31rem,calc(100vw - 2rem));box-sizing:border-box;padding:.75rem .8rem;border:1px solid rgba(217,119,6,.3);border-radius:.85rem;background:var(--bg-secondary,#fff);color:var(--text-primary,#111827);box-shadow:0 14px 38px rgba(15,23,42,.2)}
.connectivity-indicator>svg{color:#d97706}.connectivity-indicator.offline{border-color:rgba(220,38,38,.35)}.connectivity-indicator.offline>svg,.connectivity-indicator.failed>svg{color:#dc2626}.connectivity-indicator div{min-width:0}.connectivity-indicator strong,.connectivity-indicator span{display:block}.connectivity-indicator strong{font-size:.78rem}.connectivity-indicator span{margin-top:.08rem;color:var(--text-secondary,#64748b);font-size:.68rem;line-height:1.38}.connectivity-indicator button{display:inline-flex;align-items:center;gap:.3rem;padding:.46rem .58rem;border:1px solid var(--border-light,#e2e8f0);border-radius:.55rem;background:var(--bg-primary,#f8fafc);color:inherit;font:inherit;font-size:.7rem;font-weight:800;cursor:pointer}.connectivity-indicator button:disabled{opacity:.55;cursor:wait}.spin{animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:560px){.connectivity-indicator{left:1rem;right:1rem;grid-template-columns:auto minmax(0,1fr)}.connectivity-indicator button{grid-column:2;justify-self:start}}
</style>
