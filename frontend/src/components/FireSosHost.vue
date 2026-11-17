<template>
  <div v-if="isCitizen" class="sos-host">
    <button class="sos-fab" type="button" @click="openPanel" aria-label="Open Fire SOS">
      <Siren :size="22" /> <span>Fire SOS</span>
    </button>

    <Modal :is-open="introOpen" title="Fire SOS — important information" @close="introOpen = false">
      <div class="sos-stack">
        <p>Fire SOS sends a high-priority, <strong>unverified</strong> fire alert to BFP-Alert administrators. It is not a replacement for calling emergency services.</p>
        <p>You'll confirm the fire location and hold the button to submit. Please use this only for a real fire concern.</p>
        <label class="sos-inline"><input v-model="dontShowAgain" type="checkbox" /> Don't show this introduction again</label>
        <button type="button" class="sos-primary" @click="dismissIntro">I understand</button>
      </div>
    </Modal>

    <Modal :is-open="panelOpen" title="Report a Fire — SOS" @close="closePanel">
      <div class="sos-stack">
        <p class="sos-warning"><ShieldAlert :size="18" /> For immediate response, call <a href="tel:911">911</a>. App submission does not confirm dispatch.</p>
        <p v-if="loading">Loading your SOS settings...</p>
        <template v-else>
          <div v-if="setupError" role="alert" class="sos-error">{{ setupError }}</div>
          <div class="sos-person"><strong>{{ user?.name }}</strong><small>{{ user?.phone || "No phone number" }} · {{ user?.email }}</small></div>

          <div v-if="!profileComplete" class="sos-error">
            Complete your profile before using in-app Fire SOS. Missing:
            {{ missingFields.join(", ") }}.
            <router-link to="/citizen/profile" @click="closePanel">Open profile</router-link>
          </div>
          <template v-else>
            <div v-if="!defaultLocation" class="sos-notice">Save your default SOS location first. This will be available every time you open Fire SOS.</div>
            <div v-if="defaultLocation" class="sos-choice">
              <button v-if="!editingDefault" type="button" class="sos-alt" @click="startEditDefault">Update saved default location</button>
              <label><input v-model="choice" type="radio" value="default" /> Use my default location</label>
              <label><input v-model="choice" type="radio" value="new" /> Choose a new fire location</label>
            </div>
            <div v-if="defaultLocation && choice === 'default'" class="sos-location-box">
              <MapPin :size="17" /><div><strong>Default fire location</strong><p>{{ defaultLocation.address }}</p></div>
            </div>

            <template v-if="!defaultLocation || choice === 'new' || editingDefault">
              <h4>{{ editingDefault ? "Update your default SOS location" : (defaultLocation ? "New fire location" : "Set your default location") }}</h4>
              <label class="sos-field">Location address or landmark
                <input v-model.trim="locationAddress" type="text" maxlength="500" placeholder="Street / barangay / municipality" />
              </label>
              <IncidentLocationPicker v-if="panelOpen" v-model="mapLocation" :locale="locale" @location-error="setError" />
              <p class="sos-help">Choose the actual fire location on the map. GPS detects your position, which might differ from the fire's location.</p>
              <button v-if="!defaultLocation || editingDefault" class="sos-primary" type="button" :disabled="savingDefault || !validLocation" @click="saveDefault">
                {{ savingDefault ? "Saving..." : (editingDefault ? "Update default location" : "Save default location") }}
              </button>
              <button v-if="editingDefault" class="sos-alt" type="button" @click="cancelEditDefault">Cancel editing</button>
            </template>

            <template v-if="defaultLocation && !editingDefault">
              <label class="sos-field">Short note (optional)
                <textarea v-model.trim="note" rows="2" maxlength="500" placeholder="Visible smoke, landmark or other useful detail"></textarea>
              </label>
              <div class="sos-confirm">
                <strong>{{ choice === "default" ? defaultLocation.address : locationAddress || "Choose fire location" }}</strong>
                <small>Unverified Fire SOS · BFP-Alert administrators will be notified.</small>
              </div>
              <button
                class="sos-hold"
                type="button"
                :disabled="sending || (choice === 'new' && !validLocation)"
                :style="{ '--sos-progress': `${holdProgress}%` }"
                @pointerdown="startHold"
                @pointerup="stopHold"
                @pointerleave="stopHold"
                @pointercancel="stopHold"
                @contextmenu.prevent
                @keydown.space.prevent="startKeyboardHold"
                @keyup.space.prevent="stopHold"
                @keydown.enter.prevent="startKeyboardHold"
                @keyup.enter.prevent="stopHold"
              >
                <Siren :size="18" /> {{ sending ? "Sending..." : "Hold 2 seconds to send Fire SOS" }}
              </button>
              <button class="sos-alt" type="button" :disabled="sending || (choice === 'new' && !validLocation)" @click="confirmOpen = true">
                Accessible alternative: confirm with a tap
              </button>
            </template>
            <div v-if="error" class="sos-error" role="alert">{{ error }}</div>
          </template>
        </template>
      </div>
    </Modal>

    <Modal :is-open="confirmOpen" title="Confirm Fire SOS" @close="confirmOpen = false">
      <div class="sos-stack">
        <p>Send this unverified fire alert to BFP-Alert administrators? Only submit for a genuine concern.</p>
        <button type="button" class="sos-hold" @click="confirmAndSend">Yes, send Fire SOS</button>
        <button type="button" class="sos-alt" @click="confirmOpen = false">Cancel</button>
      </div>
    </Modal>

    <Modal :is-open="successOpen" title="Fire SOS received" @close="successOpen = false">
      <div class="sos-stack">
        <p><strong>Alert received by BFP-Alert.</strong> BFP has not yet acknowledged or verified it.</p>
        <p>Reference: <strong>{{ lastReference }}</strong></p>
        <p>For immediate help, call <a href="tel:911">911</a>.</p>
        <button type="button" class="sos-primary" @click="successOpen = false">Understood</button>
      </div>
    </Modal>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { MapPin, ShieldAlert, Siren } from "lucide-vue-next";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import { fetchFireSosSetup, saveFireSosSetup, submitFireSos } from "../services/fireSos";
import IncidentLocationPicker from "./IncidentLocationPicker.vue";
import Modal from "./Modal.vue";

const { isAuthenticated, user, userRole } = useAuth();
const { language } = useTheme();
const locale = computed(() => language.value === "fil" ? "fil-PH" : "en-PH");
const isCitizen = computed(() => isAuthenticated.value && userRole.value === "citizen");
const introOpen = ref(false);
const panelOpen = ref(false);
const confirmOpen = ref(false);
const successOpen = ref(false);
const dontShowAgain = ref(false);
const loading = ref(false);
const savingDefault = ref(false);
const editingDefault = ref(false);
const sending = ref(false);
const setupError = ref("");
const error = ref("");
const profileComplete = ref(false);
const missingFields = ref([]);
const defaultLocation = ref(null);
const locationAddress = ref("");
const mapLocation = ref({ lat: null, lng: null });
const choice = ref("default");
const note = ref("");
const holdProgress = ref(0);
const lastReference = ref("");
const introDismissed = ref(false);
let holdTimer = null;
let progressTimer = null;
let holdStarted = 0;
let requestId = null;

const validLocation = computed(() =>
  Boolean(locationAddress.value.trim().length >= 5
    && mapLocation.value?.lat != null && mapLocation.value?.lng != null)
);

function setError(message) { error.value = message; }

async function loadSetup() {
  if (!isCitizen.value) return;
  loading.value = true;
  setupError.value = "";
  try {
    const info = await fetchFireSosSetup();
    profileComplete.value = info.profile_complete;
    missingFields.value = info.missing_profile_fields || [];
    defaultLocation.value = info.default_location;
    introDismissed.value = info.intro_dismissed;
    if (info.default_location) {
      choice.value = "default";
      mapLocation.value = { lat: info.default_location.lat, lng: info.default_location.lng };
    } else {
      choice.value = "new";
    }
  } catch (e) {
    setupError.value = e?.response?.data?.message || "Unable to retrieve SOS setup. Try again.";
  } finally {
    loading.value = false;
  }
}

watch(() => [isCitizen.value, user.value?.id], async ([active]) => {
  if (!active) {
    introOpen.value = false;
    panelOpen.value = false;
    successOpen.value = false;
    defaultLocation.value = null;
    cancelHold();
    return;
  }
  await loadSetup();
  if (!introDismissed.value) introOpen.value = true;
}, { immediate: true });

async function dismissIntro() {
  introOpen.value = false;
  if (dontShowAgain.value) {
    try {
      await saveFireSosSetup({ intro_dismissed: true });
      introDismissed.value = true;
    } catch (_) { /* Retry next sign-in if unable to save. */ }
  }
}

async function openPanel() {
  panelOpen.value = true;
  error.value = "";
  note.value = "";
  requestId = null;
  editingDefault.value = false;
  await loadSetup();
}

function startEditDefault() {
  if (!defaultLocation.value) return;
  editingDefault.value = true;
  choice.value = "default";
  locationAddress.value = defaultLocation.value.address;
  mapLocation.value = { lat: defaultLocation.value.lat, lng: defaultLocation.value.lng };
}

function cancelEditDefault() {
  editingDefault.value = false;
  error.value = "";
}

watch(choice, (value) => {
  if (editingDefault.value) return;
  if (value === "new") {
    locationAddress.value = "";
    mapLocation.value = { lat: null, lng: null };
  } else if (defaultLocation.value) {
    mapLocation.value = { lat: defaultLocation.value.lat, lng: defaultLocation.value.lng };
  }
});

function closePanel() {
  cancelHold();
  panelOpen.value = false;
  confirmOpen.value = false;
}

async function saveDefault() {
  if (!validLocation.value) return;
  savingDefault.value = true;
  error.value = "";
  try {
    const data = await saveFireSosSetup({
      default_location: {
        address: locationAddress.value.trim(),
        lat: Number(mapLocation.value.lat),
        lng: Number(mapLocation.value.lng),
      },
    });
    defaultLocation.value = data.default_location;
    editingDefault.value = false;
    choice.value = "default";
  } catch (e) {
    error.value = e?.response?.data?.message || "Unable to save default location.";
  } finally {
    savingDefault.value = false;
  }
}

function cancelHold() {
  if (holdTimer) clearTimeout(holdTimer);
  if (progressTimer) clearInterval(progressTimer);
  holdTimer = null;
  progressTimer = null;
  holdProgress.value = 0;
}
function stopHold() { cancelHold(); }

function startHold(event) {
  if (event.button !== undefined && event.button !== 0) return;
  if (sending.value || holdTimer || !profileComplete.value) return;
  if (choice.value === "new" && !validLocation.value) return;
  holdStarted = Date.now();
  holdProgress.value = 0;
  progressTimer = setInterval(() => {
    holdProgress.value = Math.min(100, Math.round((Date.now() - holdStarted) / 20));
  }, 40);
  holdTimer = setTimeout(() => {
    cancelHold();
    void send();
  }, 2000);
}
function startKeyboardHold(event) {
  if (event.repeat) return;
  startHold({ button: 0 });
}
async function confirmAndSend() {
  confirmOpen.value = false;
  await send();
}
async function send() {
  if (sending.value || !defaultLocation.value || !profileComplete.value) return;
  sending.value = true;
  error.value = "";
  if (!requestId) requestId = globalThis.crypto?.randomUUID?.();
  if (!requestId) {
    error.value = "This browser does not support secure request IDs. Use a current browser over HTTPS.";
    sending.value = false;
    return;
  }
  try {
    const response = await submitFireSos({
      request_id: requestId,
      use_default: choice.value === "default",
      ...(choice.value === "new" ? {
        address: locationAddress.value.trim(),
        lat: Number(mapLocation.value.lat),
        lng: Number(mapLocation.value.lng),
      } : {}),
      note: note.value || null,
    });
    lastReference.value = response.alert?.reference_number || "Received";
    closePanel();
    successOpen.value = true;
  } catch (e) {
    error.value = e?.response?.data?.message || "Could not confirm delivery. Check your recent alerts before retrying.";
  } finally {
    sending.value = false;
  }
}
onBeforeUnmount(cancelHold);
</script>

<style scoped>
.sos-fab { position: fixed; right: 22px; bottom: 22px; z-index: 950; border: 2px solid #fff; background: #b91c1c; color: #fff; display: flex; gap: 9px; align-items: center; padding: 14px 18px; border-radius: 100px; font: inherit; font-weight: 800; cursor: pointer; box-shadow: 0 8px 28px #0004; }
.sos-fab:hover { background: #991b1b; }
.sos-stack { display: flex; flex-direction: column; gap: 13px; color: var(--text-primary); }
.sos-stack p { margin: 0; line-height: 1.5; }
.sos-stack a { color: #dc2626; text-decoration: underline; }
.sos-warning { display: flex; align-items: flex-start; gap: 8px; background: var(--bg-secondary); padding: 12px; border: 1px solid var(--border-light); border-radius: 10px; }
.sos-person, .sos-confirm, .sos-location-box { padding: 12px; border: 1px solid var(--border-light); background: var(--bg-secondary); border-radius: 10px; }
.sos-person, .sos-confirm { display: flex; flex-direction: column; gap: 3px; }
.sos-person small, .sos-confirm small { color: var(--text-secondary); overflow-wrap: anywhere; }
.sos-location-box { display: flex; gap: 10px; }
.sos-location-box p { color: var(--text-secondary); font-size: .85rem; }
.sos-choice { display: grid; gap: 10px; }
.sos-choice label { display: flex; align-items: center; gap: 9px; }
.sos-inline { display: flex; align-items: center; gap: 8px; }
.sos-field { display: grid; gap: 7px; font-weight: 650; }
.sos-field input, .sos-field textarea { box-sizing: border-box; width: 100%; color: var(--text-primary); background: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: 9px; padding: 11px; font: inherit; }
.sos-notice, .sos-error { border-radius: 9px; padding: 10px; background: var(--bg-secondary); border: 1px solid var(--border-light); }
.sos-error { color: #dc2626; }
.sos-primary, .sos-hold { border: 0; border-radius: 10px; padding: 13px; background: #b91c1c; color: #fff; font: inherit; font-weight: 800; cursor: pointer; }
.sos-primary:disabled, .sos-hold:disabled { opacity: .55; cursor: not-allowed; }
.sos-hold { width: 100%; display: flex; align-items: center; justify-content: center; gap: 9px; user-select: none; touch-action: none; background: linear-gradient(to right, #7f1d1d var(--sos-progress, 0%), #b91c1c var(--sos-progress, 0%)); }
.sos-alt { border: 1px solid var(--border-light); background: var(--bg-secondary); color: var(--text-primary); border-radius: 9px; padding: 10px; cursor: pointer; }
.sos-help { color: var(--text-secondary); font-size: .78rem; }
@media (max-width: 700px) { .sos-fab { bottom: 16px; right: 12px; padding: 12px 14px; } }
@media (prefers-reduced-motion: reduce) { .sos-fab { transition: none; } }
</style>
