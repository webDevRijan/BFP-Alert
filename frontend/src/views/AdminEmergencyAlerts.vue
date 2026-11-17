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
        <div class="emergency-intro">
          <div>
            <h1><Siren :size="26" /> Emergency Fire Alerts</h1>
            <p>High-priority, unverified citizen SOS requests. A notification is not confirmation that fire personnel have been dispatched.</p>
          </div>
          <button type="button" class="refresh" :disabled="loading" @click="loadAlerts"><RefreshCw :size="17" /> Refresh</button>
        </div>
        <div class="emergency-stats">
          <article><span>New</span><strong>{{ newCount }}</strong></article>
          <article><span>Acknowledged</span><strong>{{ acknowledgedCount }}</strong></article>
          <article><span>Total shown</span><strong>{{ alerts.length }}</strong></article>
        </div>
        <p v-if="error" role="alert" class="error">{{ error }}</p>
        <p v-if="loading">Loading emergency alerts...</p>
        <p v-else-if="alerts.length === 0">No Fire SOS alerts have been received.</p>
        <div v-else class="alert-list">
          <article v-for="alert in alerts" :key="alert.id" class="alert-card">
            <header>
              <div><strong>{{ alert.reference_number }}</strong><small>{{ formatDate(alert.created_at) }}</small></div>
              <span class="status" :class="alert.status">{{ alert.status }}</span>
            </header>
            <p><MapPin :size="15" /> {{ alert.address }}</p>
            <p><UserRound :size="15" /> {{ alert.citizen?.name || "Registered citizen" }} · {{ alert.citizen?.phone || "No phone" }}</p>
            <p v-if="alert.note">{{ alert.note }}</p>
            <a :href="mapLink(alert)" target="_blank" rel="noopener noreferrer">View reported location on map</a>
            <div class="actions">
              <button v-if="alert.status === 'new'" type="button" :disabled="busyId === alert.id" @click="change(alert, 'acknowledged')">Acknowledge</button>
              <button v-if="['new', 'acknowledged'].includes(alert.status)" type="button" :disabled="busyId === alert.id" @click="change(alert, 'closed')">Close</button>
              <button v-if="['new', 'acknowledged'].includes(alert.status)" type="button" :disabled="busyId === alert.id" @click="change(alert, 'rejected')">Mark not valid</button>
            </div>
          </article>
        </div>
      </main>
    </section>
  </AdminLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { MapPin, RefreshCw, Siren, UserRound } from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useTheme } from "../composables/useTheme";
import { fetchEmergencyAlerts, updateEmergencyAlert } from "../services/fireSos";
import { subscribeUser } from "../realtime/echo";
import { useAuth } from "../composables/useAuth";

const { theme, toggleTheme } = useTheme();
const { user } = useAuth();
const alerts = ref([]);
const loading = ref(true);
const error = ref("");
const busyId = ref(null);
const newCount = computed(() => alerts.value.filter((a) => a.status === "new").length);
const acknowledgedCount = computed(() => alerts.value.filter((a) => a.status === "acknowledged").length);
let timer = null;
let unsubscribe = null;

function formatDate(value) { return value ? new Date(value).toLocaleString() : ""; }
function mapLink(alert) {
  return `https://www.openstreetmap.org/?mlat=${encodeURIComponent(alert.latitude)}&mlon=${encodeURIComponent(alert.longitude)}#map=17/${encodeURIComponent(alert.latitude)}/${encodeURIComponent(alert.longitude)}`;
}
async function loadAlerts() {
  loading.value = true;
  error.value = "";
  try { alerts.value = (await fetchEmergencyAlerts()).alerts || []; }
  catch (e) { error.value = e?.response?.data?.message || "Unable to load emergency alerts."; }
  finally { loading.value = false; }
}
async function change(alert, status) {
  if (!window.confirm(`Mark ${alert.reference_number} as ${status}?`)) return;
  busyId.value = alert.id;
  try { await updateEmergencyAlert(alert.id, status); await loadAlerts(); }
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
.emergency-page { min-height: 100vh; background: var(--bg-primary); color: var(--text-primary); }
.emergency-main { padding: 24px; max-width: 1200px; margin: auto; }
.emergency-intro { display: flex; justify-content: space-between; align-items: start; gap: 18px; }
.emergency-intro h1 { display: flex; align-items: center; gap: 9px; margin: 0 0 10px; font-size: 1.55rem; }
.emergency-intro p { margin: 0; color: var(--text-secondary); max-width: 720px; }
.refresh, .actions button { background: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: 9px; padding: 10px 12px; color: var(--text-primary); cursor: pointer; display: inline-flex; align-items: center; gap: 7px; }
.emergency-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 22px 0; }
.emergency-stats article, .alert-card { background: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: 13px; padding: 16px; }
.emergency-stats span, .alert-card small { color: var(--text-secondary); display: block; }
.emergency-stats strong { font-size: 1.6rem; }
.alert-list { display: grid; gap: 12px; }
.alert-card header { display: flex; justify-content: space-between; gap: 12px; }
.alert-card p { display: flex; gap: 8px; align-items: center; }
.alert-card a { color: #dc2626; }
.status { text-transform: capitalize; background: var(--bg-primary); border-radius: 999px; padding: 5px 10px; }
.status.new { color: #dc2626; font-weight: 800; }
.actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 15px; }
.error { color: #dc2626; }
@media (max-width: 640px) { .emergency-main { padding: 12px; } .emergency-stats { gap: 6px; } .emergency-stats article { padding: 10px; } }
</style>
