<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <section class="emergency-page">
      <PageHeaderBar
        title="Emergency Fire SOS Alerts"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      />
      <main class="emergency-main">
        <section class="emergency-intro">
          <div class="emergency-intro-main">
            <span class="intro-icon"><Siren :size="25" /></span>
            <div>
              <span class="eyebrow">EMERGENCY OPERATIONS</span>
              <h1>Fire SOS monitoring</h1>
              <p>Review urgent citizen alerts separately from the standard report queue. Alerts remain unverified until assessed by BFP.</p>
            </div>
          </div>
          <button type="button" class="refresh" :disabled="loading" @click="loadAlerts"><RefreshCw :size="17" :class="{ spinning: loading }" /> Refresh</button>
        </section>
        <section class="emergency-stats" aria-label="Emergency alert summary">
          <article><div class="stat-caption"><span class="stat-icon red"><BellRing :size="19" /></span><span>Needs attention</span></div><strong>{{ newCount }}</strong><small>New, unverified alerts</small></article>
          <article><div class="stat-caption"><span class="stat-icon amber"><ClipboardCheck :size="19" /></span><span>Acknowledged</span></div><strong>{{ acknowledgedCount }}</strong><small>Being reviewed by BFP</small></article>
          <article><div class="stat-caption"><span class="stat-icon blue"><ListChecks :size="19" /></span><span>All records</span></div><strong>{{ alerts.length }}</strong><small>Latest 100 alerts</small></article>
        </section>
        <div class="safety-note"><ShieldAlert :size="18" /><span>Prototype workflow: acknowledgement is not verification or confirmation of emergency dispatch.</span></div>
        <p v-if="error" role="alert" class="error">{{ error }}</p>
        <p v-if="loading" class="empty-state"><RefreshCw :size="18" class="spinning" /> Loading emergency alerts...</p>
        <div v-else-if="alerts.length === 0" class="empty-state"><CheckCircle2 :size="27" /><strong>No Fire SOS alerts yet</strong><span>New citizen alerts will appear in this dedicated queue.</span></div>
        <div v-else class="alert-list">
          <article v-for="alert in alerts" :key="alert.id" class="alert-card">
            <header>
              <div class="record-heading"><span class="record-icon"><Flame :size="20" /></span><div><span class="eyebrow">FIRE SOS · {{ alert.location_choice === 'default' ? 'SAVED LOCATION' : 'OTHER LOCATION' }}</span><strong>{{ alert.reference_number }}</strong><small>{{ formatDate(alert.created_at) }}</small></div></div>
              <span class="status" :class="alert.status"><span class="status-dot"></span>{{ statusLabel(alert.status) }}</span>
            </header>
            <div class="alert-info">
              <div class="alert-detail"><span><MapPin :size="16" /> Reported fire location</span><strong>{{ alert.address }}</strong></div>
              <div class="alert-detail"><span><UserRound :size="16" /> Citizen reporter</span><strong>{{ alert.citizen?.name || "Registered citizen" }}</strong><small>{{ alert.citizen?.phone || "No phone provided" }}</small></div>
              <div class="alert-detail"><span><ClipboardCheck :size="16" /> Handling administrator</span><strong>{{ alert.claimant?.name || "Unclaimed — needs attention" }}</strong><small v-if="alert.claimed_at">Claimed {{ formatDate(alert.claimed_at) }}</small></div>
            </div>
            <div v-if="alert.note" class="alert-note"><MessageSquareText :size="16" /><span>{{ alert.note }}</span></div>
            <div v-if="alert.report_id" class="linked-report"><ClipboardCheck :size="16" /><span>Linked report:</span><router-link :to="'/admin/reports/' + alert.report_id">{{ alert.report?.reference_number || 'Open standard report' }}</router-link><small>· {{ alert.report?.verification_status || 'pending' }}</small><router-link v-if="alert.report?.incident_id" :to="'/admin/incidents/' + alert.report.incident_id">View official incident</router-link></div>
            <div class="record-footer">
              <button type="button" class="map-action" @click="openMap(alert)"><MapPinned :size="15" /> View on system map</button>
              <div class="actions">
                <button v-if="['new', 'acknowledged'].includes(alert.status) && !alert.claimed_by" type="button" class="primary-action" :disabled="busyId === alert.id" @click="claim(alert)">Claim SOS</button>
                <button v-if="['new', 'acknowledged'].includes(alert.status) && isClaimOwner(alert) && !alert.report_id" type="button" :disabled="busyId === alert.id" @click="release(alert)">Release claim</button>
                <button v-if="!alert.report_id && ['new', 'acknowledged'].includes(alert.status) && canQueueForVerification && isClaimOwner(alert)" type="button" class="handoff-action" :disabled="busyId === alert.id" @click="queueForVerification(alert)"><ClipboardCheck :size="16" /> Send to report review</button>
                <button v-if="alert.status === 'new' && isClaimOwner(alert)" class="primary-action" type="button" :disabled="busyId === alert.id" @click="change(alert, 'acknowledged')"><CheckCircle2 :size="16" /> Acknowledge</button>
                <button v-if="['new', 'acknowledged'].includes(alert.status) && isClaimOwner(alert)" type="button" :disabled="busyId === alert.id" @click="change(alert, 'closed')"><Check :size="16" /> Close</button>
                <button v-if="!alert.report_id && ['new', 'acknowledged'].includes(alert.status) && isClaimOwner(alert)" type="button" :disabled="busyId === alert.id" @click="change(alert, 'rejected')"><XCircle :size="16" /> Invalid</button>
              </div>
            </div>
          </article>
        </div>
      </main>
      <Modal :is-open="Boolean(mapAlert)" :title="mapAlert ? 'Fire SOS · ' + mapAlert.reference_number : 'Fire SOS location'" :scroll-body="true" @close="mapAlert = null">
        <div v-if="mapAlert" class="map-dialog">
          <div class="map-dialog-note"><ShieldAlert :size="17" /><span>Reported location only. This alert is unverified and its pin may need confirmation.</span></div>
          <div class="map-dialog-meta"><MapPin :size="17" /><div><span>Reported fire location</span><p>{{ mapAlert.address }}</p></div></div>
          <IncidentMap
            :key="mapAlert.id"
            :incidents="[mapIncident]"
            :center="{ lat: Number(mapAlert.latitude), lng: Number(mapAlert.longitude) }"
            :zoom="16"
            :show-legend="false"
            :show-popup-action="false"
          />
          <p class="map-coordinates">{{ Number(mapAlert.latitude).toFixed(6) }}, {{ Number(mapAlert.longitude).toFixed(6) }}</p>
        </div>
      </Modal>
    </section>
  </AdminLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { BellRing, Check, CheckCircle2, ClipboardCheck, Flame, ListChecks, MapPin, MapPinned, MessageSquareText, RefreshCw, ShieldAlert, Siren, UserRound, XCircle } from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import IncidentMap from "../components/IncidentMap.vue";
import Modal from "../components/Modal.vue";
import { useTheme } from "../composables/useTheme";
import { fetchEmergencyAlerts, updateEmergencyAlert, queueFireSosForVerification, claimEmergencyAlert, releaseEmergencyAlert } from "../services/fireSos";
import { subscribeUser } from "../realtime/echo";
import { useAuth } from "../composables/useAuth";

const { theme, toggleTheme } = useTheme();
const { user } = useAuth();
const isClaimOwner = (alert) => alert.claimed_by != null && String(alert.claimed_by) === String(user.value?.id);
const canQueueForVerification = computed(() => ['provincial_operations_admin', 'provincial_bfp_administrator'].includes(user.value?.role));
const alerts = ref([]);
const loading = ref(true);
const error = ref("");
const busyId = ref(null);
const mapAlert = ref(null);
const mapIncident = computed(() => {
  const alert = mapAlert.value;
  return alert ? {
    id: 'sos-' + alert.id,
    title: 'Unverified Fire SOS',
    reference_number: alert.reference_number,
    address: alert.address,
    latitude: Number(alert.latitude),
    longitude: Number(alert.longitude),
    status: 'pending',
    priority: 'critical',
    created_at: alert.created_at,
  } : null;
});
function openMap(alert) { mapAlert.value = alert; }
const newCount = computed(() => alerts.value.filter((a) => a.status === "new").length);
const acknowledgedCount = computed(() => alerts.value.filter((a) => a.status === "acknowledged").length);
let timer = null;
let unsubscribe = null;

function formatDate(value) { return value ? new Date(value).toLocaleString() : ""; }
function statusLabel(status) { return ({ new: "Needs review", acknowledged: "Acknowledged", closed: "Closed", rejected: "Invalid" })[status] || status; }
async function loadAlerts() {
  loading.value = true;
  error.value = "";
  try { alerts.value = (await fetchEmergencyAlerts()).alerts || []; }
  catch (e) { error.value = e?.response?.data?.message || "Unable to load emergency alerts."; }
  finally { loading.value = false; }
}
async function claim(alert) {
  busyId.value = alert.id;
  error.value = "";
  try {
    await claimEmergencyAlert(alert.id);
    window.dispatchEvent(new Event("bfp-alert:sos-alerts-changed"));
    await loadAlerts();
  } catch (e) {
    error.value = e?.response?.data?.message || "Unable to claim SOS. Another administrator may have claimed it.";
    await loadAlerts();
  } finally { busyId.value = null; }
}
async function release(alert) {
  if (!window.confirm("Release this SOS so another administrator may claim it?")) return;
  busyId.value = alert.id;
  error.value = "";
  try {
    await releaseEmergencyAlert(alert.id);
    window.dispatchEvent(new Event("bfp-alert:sos-alerts-changed"));
    await loadAlerts();
  } catch (e) {
    error.value = e?.response?.data?.message || "Unable to release SOS claim.";
  } finally { busyId.value = null; }
}
async function queueForVerification(alert) {
  if (!window.confirm('Create a pending report from ' + alert.reference_number + '? Provincial verification will still be required; this does not dispatch responders.')) return;
  busyId.value = alert.id;
  error.value = '';
  try {
    await queueFireSosForVerification(alert.id);
    window.dispatchEvent(new Event("bfp-alert:sos-alerts-changed"));
    await loadAlerts();
  } catch (e) {
    error.value = e?.response?.data?.message || 'Unable to queue this SOS for report verification.';
  } finally { busyId.value = null; }
}
async function change(alert, status) {
  if (!window.confirm(`Mark ${alert.reference_number} as ${status}?`)) return;
  busyId.value = alert.id;
  try {
    await updateEmergencyAlert(alert.id, status);
    window.dispatchEvent(new Event("bfp-alert:sos-alerts-changed"));
    await loadAlerts();
  }
  catch (e) { error.value = e?.response?.data?.message || "Unable to update alert."; }
  finally { busyId.value = null; }
}
onMounted(() => {
  void loadAlerts();
  // Refresh on live user notifications; polling serves as fallback when Reverb is unavailable.
  unsubscribe = subscribeUser(user.value?.id, { onNotification: () => void loadAlerts() });
  timer = setInterval(() => void loadAlerts(), 30000);
});
onBeforeUnmount(() => { if (timer) clearInterval(timer); unsubscribe?.(); });
</script>

<style scoped>
.emergency-page{min-height:100vh;background:var(--bg-primary);color:var(--text-primary);font-size:var(--bfp-font-body,.94rem)}
.emergency-main{box-sizing:border-box;max-width:1180px;margin:auto;padding:1.4rem clamp(1rem,2.4vw,1.65rem) 2.5rem}
.emergency-intro{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:1.2rem;border:1px solid var(--border-light);border-radius:1rem;background:var(--bg-secondary);box-shadow:var(--shadow-sm)}
.emergency-intro-main{display:flex;align-items:center;gap:.9rem;min-width:0}
.intro-icon,.record-icon{display:grid;place-items:center;flex:none;border-radius:.85rem;width:3.2rem;height:3.2rem;color:#dc2626;background:rgba(220,38,38,.09)}
.emergency-intro h1{font-size:var(--bfp-font-hero,1.4rem);margin:.2rem 0;font-weight:850}
.emergency-intro p{margin:0;color:var(--text-secondary);font-size:var(--bfp-font-secondary,.82rem);line-height:1.55;max-width:680px}
.eyebrow{color:#dc2626;font-size:var(--bfp-font-small,.69rem);font-weight:850;letter-spacing:.07em}
.refresh,.actions button,.map-action{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;font:inherit;text-decoration:none;min-height:2.45rem;padding:.5rem .8rem;border-radius:.7rem;font-size:var(--bfp-font-label,.82rem);font-weight:800;cursor:pointer}
.refresh,.actions button{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-primary)}
.refresh:hover,.actions button:hover{border-color:rgba(220,38,38,.4)}
.refresh:disabled,.actions button:disabled{cursor:wait;opacity:.6}
.emergency-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem;margin:1rem 0}
.emergency-stats article{padding:1.1rem;border:1px solid var(--border-light);border-radius:.95rem;background:var(--bg-secondary);box-shadow:var(--shadow-sm)}
.stat-caption{display:flex;align-items:center;gap:.6rem;font-weight:800;font-size:var(--bfp-font-label,.8rem)}
.stat-icon{display:grid;place-items:center;width:2.2rem;height:2.2rem;border-radius:.7rem;background:rgba(220,38,38,.08);color:#dc2626}
.stat-icon.amber{background:rgba(217,119,6,.09);color:#d97706}.stat-icon.blue{background:rgba(37,99,235,.08);color:#2563eb}
.emergency-stats strong{display:block;font-size:1.7rem;font-weight:900;margin:.4rem 0 .05rem}
.emergency-stats small{color:var(--text-secondary);font-size:var(--bfp-font-meta,.71rem)}
.safety-note{display:flex;gap:.55rem;align-items:center;border:1px solid rgba(217,119,6,.23);border-radius:.8rem;background:rgba(245,158,11,.055);padding:.76rem .85rem;color:var(--text-secondary);font-size:var(--bfp-font-secondary,.79rem);margin-bottom:1rem}
.safety-note svg{color:#d97706;flex:none}
.alert-list{display:grid;gap:.85rem}
.alert-card{padding:1.15rem;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:1rem;box-shadow:var(--shadow-sm)}
.alert-card header{display:flex;justify-content:space-between;align-items:flex-start;gap:.8rem;padding-bottom:.85rem;border-bottom:1px solid var(--border-light)}
.record-heading{display:flex;align-items:center;gap:.7rem;min-width:0}
.record-icon{width:2.75rem;height:2.75rem}
.record-heading>div{display:grid;gap:.13rem;min-width:0}
.record-heading strong{font-size:.87rem;overflow-wrap:anywhere}
.record-heading small,.alert-detail small{color:var(--text-secondary);font-size:.72rem}
.status{display:inline-flex;align-items:center;gap:.4rem;white-space:nowrap;background:var(--bg-primary);border:1px solid var(--border-light);border-radius:999px;font-size:.7rem;font-weight:800;padding:.4rem .65rem}
.status-dot{width:7px;height:7px;border-radius:50%;background:currentColor}
.status.new{color:#dc2626}.status.acknowledged{color:#d97706}.status.closed{color:#16a34a}.status.rejected{color:var(--text-secondary)}
.alert-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.7rem;margin:.9rem 0}
.alert-detail{display:grid;align-content:start;gap:.24rem;border:1px solid var(--border-light);border-radius:.78rem;background:var(--bg-primary);padding:.8rem;min-width:0}
.alert-detail>span{display:flex;align-items:center;gap:.4rem;color:var(--text-secondary);font-size:.72rem}
.alert-detail>span svg{color:#dc2626}
.alert-detail strong{font-size:.82rem;font-weight:800;overflow-wrap:anywhere;line-height:1.45}
.alert-note{display:flex;align-items:flex-start;gap:.5rem;padding:.75rem;border-radius:.7rem;background:rgba(220,38,38,.05);font-size:.78rem;line-height:1.5;overflow-wrap:anywhere}
.alert-note svg{flex:none;color:#dc2626}
.record-footer{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem}
.map-action{color:#dc2626;border:1px solid var(--border-light);background:var(--bg-primary);cursor:pointer}
.map-action:hover{border-color:rgba(220,38,38,.36)}
.linked-report{display:flex;flex-wrap:wrap;align-items:center;gap:.4rem;padding:.65rem .8rem;margin-bottom:.75rem;border-radius:.7rem;background:rgba(22,163,74,.06);border:1px solid rgba(22,163,74,.22);font-size:.77rem;color:var(--text-primary)}
.linked-report svg{color:#16a34a}
.linked-report a{color:var(--text-primary);text-decoration:underline;font-weight:800}
.linked-report small{font-size:.73rem;color:var(--text-secondary)}
.actions .handoff-action{border-color:rgba(220,38,38,.3);background:rgba(220,38,38,.07);color:var(--text-primary)}
.actions .handoff-action:hover{background:rgba(220,38,38,.12)}
.map-dialog{display:grid;gap:.85rem;min-width:0}
.map-dialog-note{display:flex;align-items:flex-start;gap:.55rem;padding:.7rem;border:1px solid rgba(217,119,6,.25);border-radius:.75rem;background:rgba(245,158,11,.06);font-size:.78rem;line-height:1.5}
.map-dialog-note svg{color:#d97706;flex:none}
.map-dialog-meta{display:flex;gap:.5rem;align-items:flex-start}
.map-dialog-meta>svg{flex:none;color:#dc2626}
.map-dialog-meta span{font-size:.68rem;color:var(--text-secondary)}
.map-dialog-meta p{margin:.12rem 0;overflow-wrap:anywhere;font-size:.85rem;font-weight:700}
.map-dialog :deep(.incident-map-shell){height:clamp(260px,42dvh,450px);border:1px solid var(--border-light);border-radius:.8rem;overflow:hidden}
.map-dialog :deep(.incident-map-canvas),.map-dialog :deep(.incident-map-skeleton){height:100%}
.map-coordinates{font-size:.73rem;color:var(--text-secondary);margin:0;text-align:right}
.actions{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}
.actions .primary-action{color:#fff;background:#c62828;border-color:#c62828}
.actions .primary-action:hover{background:#ab1d1d}
.error{border:1px solid rgba(220,38,38,.25);background:rgba(220,38,38,.06);border-radius:.75rem;padding:.8rem;color:#dc2626}
.empty-state{display:grid;justify-items:center;gap:.5rem;border:1px dashed var(--border-light);border-radius:1rem;padding:2rem 1rem;background:var(--bg-secondary);color:var(--text-secondary);text-align:center}
.empty-state strong{color:var(--text-primary)}
.spinning{animation:spin 1s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:720px){.emergency-intro{align-items:flex-start;flex-direction:column}.emergency-stats{gap:.45rem}.emergency-stats article{padding:.8rem}.stat-caption{font-size:.72rem}.alert-info{grid-template-columns:1fr}}
@media(max-width:480px){.emergency-stats{grid-template-columns:1fr}.alert-card{padding:.9rem}.alert-card header{flex-wrap:wrap}.record-footer{align-items:stretch}.actions{width:100%}.actions button{flex:1}.refresh{width:100%}}
@media(prefers-reduced-motion:reduce){.spinning{animation:none}}
</style>
