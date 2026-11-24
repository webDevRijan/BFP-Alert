<template>
  <div v-if="showFloatingSos" class="sos-host">
    <div class="sos-fab-container" :style="fabStyle" :class="{ dragging: draggingFab }">
      <button ref="fab" class="sos-fab" type="button"
        aria-label="Open Fire SOS. Drag to move, arrow keys to reposition."
        title="Fire SOS · Drag to move"
        @pointerdown="fabDown" @pointermove="fabMove" @pointerup="fabUp"
        @pointercancel="fabCancel" @lostpointercapture="fabCancel"
        @keydown="fabKeydown" @click="fabClick">
        <span class="sos-fab-disc" aria-hidden="true">
          <span class="sos-fab-metal"></span>
          <span class="sos-fab-cap"><Siren :size="21" /></span>
          <span class="sos-fab-lens"></span>
        </span>
        <span class="sos-fab-text"><strong>FIRE SOS</strong><small>Tap to review location</small></span>
        <GripVertical :size="17" class="sos-fab-grip" aria-hidden="true"/>
      </button>
    </div>

    <Modal :is-open="guestOpen" title="Fire SOS — guest reporting" :scroll-body="true" @close="guestOpen = false">
      <div class="sos-stack">
        <div class="sos-heading"><span class="sos-heading-icon"><ShieldAlert :size="23" /></span><div><span class="sos-eyebrow">PUBLIC EMERGENCY REPORTING</span><h3>Report a fire without signing in</h3><p>Public reports are reviewed by BFP. They are not automatically dispatched.</p></div></div>
        <p class="sos-warning"><PhoneCall :size="18" /> For immediate help, call <a href="tel:911">911</a>. Never rely only on the website for emergency assistance.</p>
        <p>You can submit a guest incident report without an account. If you previously enabled this browser for signed-out Fire SOS, the shorter SOS form opens automatically. Otherwise, sign in once and enable SOS on this device.</p>
        <router-link class="sos-primary" to="/report" @click="guestOpen = false"><Flame :size="18" /> Continue to guest fire report</router-link>
        <router-link class="sos-alt" to="/login" @click="guestOpen = false"><UserRound :size="18" /> Sign in for Fire SOS</router-link>
      </div>
    </Modal>
    <Modal :is-open="introOpen" title="Fire SOS — important information" :scroll-body="true" @close="introOpen = false">
      <div class="sos-stack">
        <div class="sos-heading"><span class="sos-heading-icon"><ShieldAlert :size="23" /></span><div><span class="sos-eyebrow">IMPORTANT INFORMATION</span><h3>How Fire SOS works</h3></div></div>
        <p>Fire SOS sends a high-priority, <strong>unverified</strong> fire alert to BFP-Alert administrators. It is not a replacement for calling emergency services.</p>
        <p>You'll confirm the fire location and hold the button to submit. Please use this only for a real fire concern.</p>
        <label class="sos-inline"><input v-model="dontShowAgain" type="checkbox" /> Don't show this introduction again</label>
        <button type="button" class="sos-primary" @click="dismissIntro">I understand</button>
      </div>
    </Modal>

    <Modal :is-open="panelOpen" title="Report a Fire — SOS" :scroll-body="true" @close="closePanel">
      <div class="sos-stack">
        <div class="sos-heading"><span class="sos-heading-icon"><Flame :size="22" /></span><div><span class="sos-eyebrow">CITIZEN EMERGENCY ALERT</span><h3>Confirm the fire location</h3><p>Review the details below before sending an alert for BFP review.</p></div></div>
        <p class="sos-warning"><PhoneCall :size="18" /> For immediate assistance <a href="tel:911">call 911</a>. An in-app alert does not confirm dispatch.</p>
        <p v-if="loading">Loading your SOS settings...</p>
        <template v-else>
          <div v-if="setupError" role="alert" class="sos-error">
            <div>{{ setupError }}</div>
            <button type="button" class="sos-alt" @click="loadSetup">Retry loading SOS settings</button>
            <router-link v-if="!isCitizen" to="/report" @click="closePanel">Use guest fire report instead</router-link>
          </div>
          <template v-if="!setupError">
          <div class="sos-section-label"><UserRound :size="15" /> REPORTER DETAILS</div>
          <div class="sos-person"><span class="sos-person-icon"><UserRound :size="20" /></span><div><strong>{{ activeIdentity.name || "Citizen" }}</strong><small>{{ activeIdentity.phone || "No phone number" }}</small><small v-if="isCitizen">{{ user?.email }}</small><small v-else>Signed-out SOS access · this device only</small></div><CheckCircle2 v-if="profileComplete" :size="18" class="sos-checked" /></div>

          <div v-if="!profileComplete" class="sos-error">
            Complete your profile before using in-app Fire SOS. Missing:
            {{ missingFields.join(", ") }}.
            <router-link v-if="isCitizen" to="/citizen/profile" @click="closePanel">Open profile</router-link><router-link v-else to="/login" @click="closePanel">Sign in</router-link>
          </div>
          <template v-else>
            <div v-if="activeAlert" class="sos-notice" role="status">
              Your Fire SOS alert <strong>{{ activeAlert.reference_number }}</strong> is already recorded
              ({{ activeAlert.status === "acknowledged" ? "acknowledged" : "awaiting BFP review" }}).
              You cannot send a duplicate until BFP closes or rejects it. For immediate help, call 911.
              <button type="button" class="sos-alt" :disabled="loading" @click="loadSetup">Refresh alert status</button>
            </div>
            <div v-if="!defaultLocation" class="sos-notice">Save your default SOS location first. This will be available every time you open Fire SOS.</div>
            <div class="sos-section-label"><MapPinned :size="15" /> FIRE LOCATION</div>
            <div v-if="defaultLocation" class="sos-choice">
              <label class="sos-option" :class="{ selected: choice === 'default' && !editingDefault }"><input v-model="choice" type="radio" value="default" /><Home :size="20" /><span><strong>Saved default</strong><small>Use my saved location</small></span></label>
              <label class="sos-option" :class="{ selected: choice === 'new' && !editingDefault }"><input v-model="choice" type="radio" value="new" /><MapPin :size="20" /><span><strong>Other location</strong><small>Choose a different fire location</small></span></label>
              <button v-if="isCitizen && !editingDefault" type="button" class="sos-edit-link" @click="startEditDefault"><Pencil :size="14" /> Edit saved location</button>
            </div>
            <div v-if="defaultLocation && choice === 'default' && !editingDefault" class="sos-location-box">
              <MapPin :size="17" /><div><strong>Default fire location</strong><p>{{ defaultLocation.address }}</p></div>
            </div>

            <template v-if="!defaultLocation || choice === 'new' || editingDefault">
              <h4>{{ editingDefault ? "Update your default SOS location" : (defaultLocation ? "New fire location" : "Set your default location") }}</h4>
              <label class="sos-field">Location address or landmark
                <input v-model.trim="locationAddress" type="text" maxlength="500" placeholder="Street / barangay / municipality" />
              </label>
              <IncidentLocationPicker v-if="panelOpen" v-model="mapLocation" :locale="locale" @location-error="setError" />
              <p class="sos-help"><Info :size="16" /> Select the fire's actual location; your GPS location might be somewhere else.</p>
              <button v-if="isCitizen && (!defaultLocation || editingDefault)" class="sos-primary" type="button" :disabled="savingDefault || !validLocation" @click="saveDefault">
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
              <div
                class="sos-safety-area"
                :class="{ 'cover-open': safetyCoverOpen, pressing: holding || sending, locked: sending || Boolean(activeAlert) || (choice === 'new' && !validLocation) }"
                :style="{ '--sos-progress': holdProgress + '%', '--sos-press-depth': (sending ? 9 : Math.round(holdProgress * 0.09)) + 'px' }"
              >
                <div class="sos-safety-heading">
                  <span><ShieldCheck :size="15" /> PROTECTED FIRE SOS</span>
                  <span>{{ safetyCoverOpen ? 'STEP 2 OF 2' : 'STEP 1 OF 2' }}</span>
                </div>
                <div class="sos-emergency-console">
                  <div class="sos-guard-machine">
                    <span class="sos-machine-plinth" aria-hidden="true"></span>
                    <span class="sos-machine-ring" aria-hidden="true"></span>
                    <button
                      ref="pressButton"
                      class="sos-machine-push"
                      type="button"
                      :disabled="!safetyCoverOpen || sending || Boolean(activeAlert) || (choice === 'new' && !validLocation)"
                      aria-label="Hold Fire SOS for two seconds to send an unverified alert"
                      aria-describedby="fire-sos-hold-instruction"
                      @pointerdown="startHold"
                      @pointerup="stopHold"
                      @pointerleave="stopHold"
                      @pointercancel="stopHold"
                      @blur="stopHold"
                      @contextmenu.prevent
                      @keydown.space.prevent="startKeyboardHold"
                      @keyup.space.prevent="stopHold"
                      @keydown.enter.prevent="startKeyboardHold"
                      @keyup.enter.prevent="stopHold"
                    >
                      <span class="sos-machine-face">
                        <Siren :size="23" aria-hidden="true" />
                        <strong>SOS</strong>
                      </span>
                    </button>
                    <button
                      type="button"
                      class="sos-safety-cover"
                      :disabled="safetyCoverOpen || sending || Boolean(activeAlert) || (choice === 'new' && !validLocation)"
                      :tabindex="safetyCoverOpen ? -1 : 0"
                      :aria-hidden="safetyCoverOpen"
                      aria-label="Lift transparent safety cover to arm Fire SOS"
                      @click="liftSafetyCover"
                    >
                      <span class="sos-cover-hinge" aria-hidden="true"></span>
                      <span class="sos-cover-glass" aria-hidden="true">
                        <span class="sos-cover-caption"><ShieldCheck :size="17" /> LIFT COVER</span>
                      </span>
                      <span class="sos-cover-latch" aria-hidden="true"></span>
                    </button>
                  </div>
                </div>
                <div id="fire-sos-hold-instruction" class="sos-action-helper" role="status">
                  <strong>{{ sending ? "Sending Fire SOS…" : holding ? "Keep holding — do not release" : safetyCoverOpen ? "Press and hold the red button for 2 seconds" : "Tap the transparent cover to open it" }}</strong>
                  <span>{{ safetyCoverOpen ? "Release early to cancel. Sending begins only after the full hold." : "The cover must be open before you can press SOS." }}</span>
                </div>
                <div v-if="safetyCoverOpen" class="sos-press-meter" role="progressbar" aria-label="Two-second hold progress" :aria-valuenow="holdProgress" aria-valuemin="0" aria-valuemax="100">
                  <span :style="{ width: holdProgress + '%' }"></span>
                </div>
              </div>
              <button class="sos-alt" type="button" :disabled="!safetyCoverOpen || sending || Boolean(activeAlert) || (choice === 'new' && !validLocation)" @click="confirmOpen = true">
                Can't hold? Use accessible confirmation instead
              </button>
            </template>
            <button type="button" class="sos-edit-link sos-reset" @click="resetFab"><GripVertical :size="14" /> Reset floating SOS position</button>
            <router-link v-if="isCitizen" to="/citizen/settings" class="sos-edit-link" @click="closePanel"><ShieldCheck :size="15" /> Manage signed-out SOS in Settings</router-link>
            <div v-if="error" class="sos-error" role="alert">{{ error }}</div>
          </template>
          </template>
        </template>
      </div>
    </Modal>

    <Modal :is-open="confirmOpen" title="Confirm Fire SOS" :scroll-body="true" @close="confirmOpen = false">
      <div class="sos-stack">
        <p>Send this unverified fire alert to BFP-Alert administrators? Only submit for a genuine concern.</p>
        <button type="button" class="sos-hold" @click="confirmAndSend">Yes, send Fire SOS</button>
        <button type="button" class="sos-alt" @click="confirmOpen = false">Cancel</button>
      </div>
    </Modal>

    <Modal :is-open="successOpen" title="Fire SOS received" :scroll-body="true" @close="successOpen = false">
      <div class="sos-stack">
        <div class="sos-heading"><span class="sos-heading-icon sos-success-icon"><CheckCircle2 :size="23" /></span><div><span class="sos-eyebrow">ALERT RECORDED</span><h3>Fire SOS received</h3></div></div>
        <p><strong>Alert received by BFP-Alert.</strong> BFP has not yet acknowledged or verified it.</p>
        <p>Reference: <strong>{{ lastReference }}</strong></p>
        <p>For immediate help, call <a href="tel:911">911</a>.</p>
        <button type="button" class="sos-primary" @click="successOpen = false">Understood</button>
      </div>
    </Modal>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onBeforeUnmount, ref, watch } from "vue";
import { useRoute } from "vue-router";
import { CheckCircle2, Flame, GripVertical, Home, Info, MapPin, MapPinned, Pencil, PhoneCall, ShieldAlert, ShieldCheck, Siren, UserRound } from "lucide-vue-next";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import { fetchFireSosSetup, saveFireSosSetup, submitFireSos } from "../services/fireSos";
import { getSosDevicePass, getDeviceSosSetup, sendDeviceSos, clearSosDevicePass } from "../services/fireSosDevice";
import IncidentLocationPicker from "./IncidentLocationPicker.vue";
import Modal from "./Modal.vue";

const { isAuthenticated, user, userRole } = useAuth();
const route = useRoute();
const { language } = useTheme();
const locale = computed(() => language.value === "fil" ? "fil-PH" : "en-PH");
const isCitizen = computed(() => isAuthenticated.value && userRole.value === "citizen");
const isGuest = computed(() => !isAuthenticated.value);
const showFloatingSos = computed(() => isCitizen.value || (
  isGuest.value && !route.path.startsWith("/admin") && !route.path.startsWith("/oauth")
));
const guestOpen = ref(false);
const deviceIdentity = ref({ name: "", phone: "" });
const activeIdentity = computed(() => isCitizen.value ? (user.value || {}) : deviceIdentity.value);
const fab = ref(null);
const draggingFab = ref(false);
const fabPosition = ref(null);
const fabStyle = computed(() => fabPosition.value
  ? { left: fabPosition.value.x + "px", top: fabPosition.value.y + "px" }
  : { left: "50%", top: "105px", transform: "translateX(-50%)" });
let activeDrag = null;
let ignoreFabClick = false;
const fabStorageKey = computed(() => "bfp-alert:sos-position:" + String(user.value?.id ?? "guest"));
function clampFab(x, y) {
  const w = fab.value?.offsetWidth || 160;
  const h = fab.value?.offsetHeight || 62;
  return {
    x: Math.max(10, Math.min(x, Math.max(10, window.innerWidth - w - 10))),
    y: Math.max(10, Math.min(y, Math.max(10, window.innerHeight - h - 10))),
  };
}
function defaultFab() { return clampFab((window.innerWidth - (fab.value?.offsetWidth || 160)) / 2, 105); }
function storeFab() {
  if (!fabPosition.value) return;
  try { localStorage.setItem(fabStorageKey.value, JSON.stringify(fabPosition.value)); } catch (_) {}
}
function loadFab() {
  let next;
  try { next = JSON.parse(localStorage.getItem(fabStorageKey.value) || "null"); } catch (_) {}
  fabPosition.value = next && Number.isFinite(next.x) && Number.isFinite(next.y)
    ? clampFab(next.x, next.y) : defaultFab();
}
function resetFab() { fabPosition.value = defaultFab(); storeFab(); }
function fabDown(e) {
  if (e.button !== 0) return;
  const p = fabPosition.value || defaultFab();
  activeDrag = { id: e.pointerId, x: e.clientX, y: e.clientY, ox: p.x, oy: p.y, moved: false };
  e.currentTarget.setPointerCapture(e.pointerId);
}
function fabMove(e) {
  if (!activeDrag || activeDrag.id !== e.pointerId) return;
  const dx = e.clientX - activeDrag.x, dy = e.clientY - activeDrag.y;
  if (!activeDrag.moved && Math.hypot(dx, dy) < 7) return;
  activeDrag.moved = true;
  draggingFab.value = true;
  fabPosition.value = clampFab(activeDrag.ox + dx, activeDrag.oy + dy);
}
function fabUp(e) {
  if (!activeDrag || activeDrag.id !== e.pointerId) return;
  const moved = activeDrag.moved;
  activeDrag = null;
  draggingFab.value = false;
  if (e.currentTarget.hasPointerCapture(e.pointerId)) e.currentTarget.releasePointerCapture(e.pointerId);
  if (moved) { ignoreFabClick = true; storeFab(); }
}
function fabCancel() { activeDrag = null; draggingFab.value = false; }
function fabClick() {
  if (ignoreFabClick) { ignoreFabClick = false; return; }
  if (!isCitizen.value && !getSosDevicePass()) { guestOpen.value = true; return; }
  void openPanel();
}
function fabKeydown(e) {
  const direction = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
  if (!direction) return;
  e.preventDefault();
  const p = fabPosition.value || defaultFab(), step = e.shiftKey ? 32 : 12;
  fabPosition.value = clampFab(p.x + direction[0] * step, p.y + direction[1] * step);
  storeFab();
}
function resizeFab() { if (fabPosition.value) { fabPosition.value = clampFab(fabPosition.value.x, fabPosition.value.y); storeFab(); } }
onMounted(async () => {
  await nextTick();
  if (showFloatingSos.value) loadFab();
  window.addEventListener("resize", resizeFab);
});
onBeforeUnmount(() => {
  window.removeEventListener("resize", resizeFab);
});
watch(() => [showFloatingSos.value, user.value?.id], async ([visible]) => {
  if (visible) { await nextTick(); loadFab(); }
  else { guestOpen.value = false; }
});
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
const activeAlert = ref(null);
const locationAddress = ref("");
const mapLocation = ref({ lat: null, lng: null });
const choice = ref("default");
const note = ref("");
const holdProgress = ref(0);
const holding = ref(false);
const safetyCoverOpen = ref(false);
const pressButton = ref(null);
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
  if (!isCitizen.value && !getSosDevicePass()) return;
  loading.value = true;
  setupError.value = "";
  try {
    const info = isCitizen.value ? await fetchFireSosSetup() : await getDeviceSosSetup();
    if (!isCitizen.value) deviceIdentity.value = info.citizen || { name: "", phone: "" };
    profileComplete.value = info.profile_complete;
    missingFields.value = info.missing_profile_fields || [];
    defaultLocation.value = info.default_location;
    activeAlert.value = info.active_alert || null;
    introDismissed.value = info.intro_dismissed;
    if (info.default_location) {
      choice.value = "default";
      mapLocation.value = { lat: info.default_location.lat, lng: info.default_location.lng };
    } else {
      choice.value = "new";
    }
  } catch (e) {
    setupError.value = e?.code === "ECONNABORTED"
      ? "The SOS server did not respond within 15 seconds. Check the backend connection and retry."
      : e?.response?.data?.message || e?.message || "Unable to retrieve SOS setup. Try again.";
    if (!isCitizen.value && [401, 403].includes(e?.response?.status)) {
      clearSosDevicePass();
      panelOpen.value = false;
      guestOpen.value = true;
    }
  } finally {
    loading.value = false;
  }
}

watch(() => [isCitizen.value, user.value?.id], async ([active]) => {
  if (!active) {
    introOpen.value = false;
    panelOpen.value = false;
    guestOpen.value = false;
    successOpen.value = false;
    defaultLocation.value = null;
    activeAlert.value = null;
    deviceIdentity.value = { name: "", phone: "" };
    cancelHold();
    safetyCoverOpen.value = false;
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
  cancelHold();
  safetyCoverOpen.value = false;
  guestOpen.value = false;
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
  safetyCoverOpen.value = false;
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
  holding.value = false;
  holdProgress.value = 0;
}
function stopHold() {
  if (!sending.value) cancelHold();
}
async function liftSafetyCover() {
  if (safetyCoverOpen.value || sending.value || activeAlert.value || setupError.value) return;
  if (choice.value === "new" && !validLocation.value) return;
  safetyCoverOpen.value = true;
  await nextTick();
  pressButton.value?.focus({ preventScroll: true });
}

function startHold(event) {
  if (event.button !== undefined && event.button !== 0) return;
  if (!safetyCoverOpen.value || sending.value || activeAlert.value || holdTimer || !profileComplete.value || setupError.value) return;
  if (choice.value === "new" && !validLocation.value) return;
  holdStarted = Date.now();
  holdProgress.value = 0;
  holding.value = true;
  progressTimer = setInterval(() => {
    holdProgress.value = Math.min(100, Math.round((Date.now() - holdStarted) / 20));
  }, 40);
  holdTimer = setTimeout(() => {
    if (progressTimer) clearInterval(progressTimer);
    holdTimer = null;
    progressTimer = null;
    holding.value = false;
    holdProgress.value = 100;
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
  if (!safetyCoverOpen.value || sending.value || activeAlert.value || !defaultLocation.value || !profileComplete.value || setupError.value) return;
  sending.value = true;
  error.value = "";
  if (!requestId) requestId = globalThis.crypto?.randomUUID?.();
  if (!requestId) {
    error.value = "This browser does not support secure request IDs. Use a current browser over HTTPS.";
    sending.value = false;
    return;
  }
  try {
    const payload = {
      request_id: requestId,
      use_default: choice.value === "default",
      ...(choice.value === "new" ? {
        address: locationAddress.value.trim(),
        lat: Number(mapLocation.value.lat),
        lng: Number(mapLocation.value.lng),
      } : {}),
      note: note.value || null,
    };
    const response = isCitizen.value ? await submitFireSos(payload) : await sendDeviceSos(payload);
    lastReference.value = response.alert?.reference_number || "Received";
    activeAlert.value = response.alert ? {
      reference_number: response.alert.reference_number,
      status: response.alert.status,
      created_at: response.alert.created_at,
    } : null;
    closePanel();
    successOpen.value = true;
  } catch (e) {
    if (e?.response?.status === 409) {
      error.value = "A Fire SOS alert is already active for this citizen. Checking its status now.";
      await loadSetup();
    } else if (e?.response?.status === 429) {
      error.value = "Too many SOS attempts. Please do not retry repeatedly. Check your active alert, or call 911 for immediate assistance.";
    } else {
      error.value = e?.response?.data?.message || "Could not confirm delivery. Check your recent alerts before retrying.";
    }
  } finally {
    sending.value = false;
    holdProgress.value = 0;
  }
}
onBeforeUnmount(cancelHold);
</script>

<style scoped>
.sos-fab-container{position:fixed;z-index:980;touch-action:none;max-width:calc(100vw - 20px)}
.sos-fab{display:flex;align-items:center;gap:.6rem;min-height:62px;max-width:100%;padding:.5rem .7rem .5rem .53rem;border:1px solid rgba(255,255,255,.35);border-radius:1rem;background:linear-gradient(135deg,#df3434,#a91818);color:#fff;box-shadow:0 7px 22px rgba(127,29,29,.29),0 2px 6px #0002;font:inherit;cursor:grab;touch-action:none;user-select:none;text-align:left}
.sos-fab:hover{background:linear-gradient(135deg,#eb4646,#991b1b)}
.sos-fab:focus-visible{outline:3px solid #fbbf24;outline-offset:3px}
.dragging .sos-fab{cursor:grabbing;box-shadow:0 15px 30px rgba(127,29,29,.32)}
.sos-fab-icon{display:grid;place-items:center;width:2.55rem;height:2.55rem;flex:none;border-radius:.7rem;background:rgba(255,255,255,.15)}
.sos-fab-text{display:grid;line-height:1.25;gap:0}
.sos-fab-text strong{font-size:.9rem;font-weight:900}
.sos-fab-text small{font-size:.67rem;font-weight:650;color:rgba(255,255,255,.82)}
.sos-fab-grip{opacity:.75}
.sos-stack{display:flex;flex-direction:column;gap:.85rem;color:var(--text-primary);font-size:var(--bfp-font-body,.9rem)}
.sos-stack p{margin:0;line-height:1.55}
.sos-stack a{color:#dc2626;font-weight:800;text-decoration:underline}
.sos-heading{display:flex;align-items:flex-start;gap:.75rem;padding:.1rem 0}
.sos-heading>div{min-width:0}
.sos-heading-icon{display:grid;place-items:center;flex:none;width:2.9rem;height:2.9rem;border-radius:.85rem;border:1px solid rgba(220,38,38,.19);color:#dc2626;background:rgba(220,38,38,.08)}
.sos-heading-icon.sos-success-icon{color:#16a34a;background:rgba(22,163,74,.08);border-color:rgba(22,163,74,.25)}
.sos-heading h3{margin:.2rem 0;font-size:1.03rem;font-weight:850}
.sos-heading p{color:var(--text-secondary);font-size:.77rem}
.sos-eyebrow,.sos-section-label{font-size:.68rem;font-weight:850;letter-spacing:.08em;color:#dc2626}
.sos-section-label{display:flex;align-items:center;gap:.4rem;margin-top:.2rem;color:var(--text-primary)}
.sos-section-label svg{color:#dc2626}
.sos-warning{display:flex;align-items:flex-start;gap:.55rem;padding:.75rem .8rem;border:1px solid rgba(217,119,6,.26);border-radius:.8rem;background:rgba(245,158,11,.065);font-size:.78rem}
.sos-warning svg{flex:none;color:#d97706;margin-top:.1rem}
.sos-person,.sos-confirm,.sos-location-box{padding:.85rem;border:1px solid var(--border-light);background:var(--bg-secondary);border-radius:.85rem}
.sos-person{display:flex;align-items:center;gap:.65rem}
.sos-person>div{display:grid;gap:.13rem;min-width:0;flex:1}
.sos-person strong{font-size:.85rem}
.sos-person small,.sos-confirm small{display:block;color:var(--text-secondary);font-size:.74rem;overflow-wrap:anywhere}
.sos-person-icon{display:grid;place-items:center;flex:none;width:2.5rem;height:2.5rem;border-radius:.7rem;background:rgba(220,38,38,.09);color:#dc2626}
.sos-checked{flex:none;color:#16a34a}
.sos-choice{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.sos-option{display:flex;align-items:center;gap:.5rem;padding:.8rem .65rem;border:1px solid var(--border-light);border-radius:.85rem;background:var(--bg-secondary);cursor:pointer;min-width:0}
.sos-option.selected{border-color:rgba(220,38,38,.56);background:rgba(220,38,38,.07)}
.sos-option input{width:1rem;height:1rem;accent-color:#dc2626;flex:none}
.sos-option>svg{color:#dc2626;flex:none}
.sos-option span{display:grid;gap:.12rem;min-width:0}
.sos-option strong{font-size:.73rem;color:var(--text-primary)}
.sos-option small{font-size:.67rem;color:var(--text-secondary);line-height:1.4}
.sos-edit-link{border:0;background:transparent;color:#dc2626;font:inherit;font-size:.74rem;font-weight:800;display:flex;align-items:center;justify-content:center;gap:.35rem;cursor:pointer;padding:.32rem}
.sos-choice .sos-edit-link{grid-column:1/-1}
.sos-location-box{display:flex;gap:.5rem;align-items:flex-start}
.sos-location-box>svg{flex:none;color:#dc2626}
.sos-location-box strong{font-size:.8rem}
.sos-location-box p{color:var(--text-secondary);font-size:.78rem;overflow-wrap:anywhere}
.sos-inline{display:flex;align-items:center;gap:.5rem;font-size:.78rem}
.sos-inline input{accent-color:#dc2626}
.sos-field{display:grid;gap:.35rem;font-size:.78rem;font-weight:800}
.sos-field input,.sos-field textarea{box-sizing:border-box;width:100%;min-height:2.65rem;padding:.75rem;border:1px solid var(--border-light);border-radius:.72rem;color:var(--text-primary);background:var(--bg-secondary);font:inherit}
.sos-field input:focus-visible,.sos-field textarea:focus-visible{outline:2px solid #dc2626;outline-offset:1px}
.sos-help{display:flex;align-items:flex-start;gap:.4rem;color:var(--text-secondary);font-size:.74rem}
.sos-help svg{flex:none;color:#dc2626;margin-top:.18rem}
.sos-notice,.sos-error{padding:.8rem;border:1px solid var(--border-light);border-radius:.75rem;background:var(--bg-secondary);font-size:.79rem}
.sos-error{color:#dc2626}
.sos-primary,.sos-hold,.sos-alt{display:flex;align-items:center;justify-content:center;gap:.45rem;width:100%;min-height:2.85rem;padding:.73rem .85rem;border-radius:.72rem;font:inherit;font-size:.81rem;font-weight:850;cursor:pointer;text-decoration:none!important}
.sos-primary,.sos-hold{border:0;background:#c62828;color:#fff;box-shadow:0 3px 9px rgba(185,28,28,.15)}
.sos-primary:hover,.sos-hold:hover{background:#a91c1c}
.sos-primary:disabled,.sos-hold:disabled,.sos-alt:disabled{opacity:.55;cursor:not-allowed}
.sos-hold{user-select:none;touch-action:none;background:linear-gradient(to right,#7f1d1d var(--sos-progress,0%),#c62828 var(--sos-progress,0%))}
.sos-alt{border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-primary)}
.sos-alt:hover{border-color:rgba(220,38,38,.35)}
.sos-confirm{display:grid;gap:.3rem;border-color:rgba(220,38,38,.25);background:rgba(220,38,38,.05)}
.sos-confirm strong{font-size:.83rem;overflow-wrap:anywhere}
.sos-reset{margin-top:.15rem}
@media(max-width:580px){.sos-choice{grid-template-columns:1fr}.sos-option{min-height:55px}.sos-fab{min-height:56px}}
@media(prefers-reduced-motion:reduce){.sos-fab{transition:none}}

/* Dimensional floating launcher: sculpted red actuator over a steel pedestal. */
.sos-fab{min-height:78px;gap:.75rem;padding:.45rem .95rem .55rem .52rem;border:1px solid rgba(255,255,255,.4);border-radius:1.3rem;background:linear-gradient(145deg,#bb2029 0%,#870e18 85%);box-shadow:inset 0 1px 1px #ffffff55,inset 0 -3px 0 #490911,0 13px 24px #49091148,0 3px 6px #0003;transition:box-shadow .2s ease,transform .2s ease}
.sos-fab:hover{background:linear-gradient(145deg,#d52b34,#8b0e19);box-shadow:inset 0 1px 1px #ffffff55,inset 0 -3px 0 #490911,0 16px 28px #49091155,0 3px 6px #0003}
.sos-fab-disc{position:relative;width:70px;height:63px;flex:none;display:block;filter:drop-shadow(0 4px 3px #28040988)}
.sos-fab-metal{position:absolute;left:5px;right:5px;bottom:2px;height:31px;border:2px solid #444752;border-radius:50%;background:linear-gradient(180deg,#949ca7 0%,#5d6670 45%,#333b48 88%);box-shadow:inset 0 2px 2px #ffffff88,0 3px 0 #202630}
.sos-fab-cap{position:absolute;left:10px;right:10px;top:6px;height:43px;border:2px solid #8d0711;border-radius:50%;display:grid;place-items:center;color:white;background:radial-gradient(ellipse at 35% 20%,#ff777a,#f20b1e 43%,#b70014 80%);box-shadow:0 8px 0 #990315,0 10px 2px #22020870,inset 0 3px 4px #ffffff99}
.sos-fab-lens{position:absolute;left:18px;right:18px;top:10px;height:10px;border-radius:50%;background:#ffffff35;filter:blur(2px);pointer-events:none}
.sos-fab-text{gap:.15rem}.sos-fab-text strong{font-size:.92rem;letter-spacing:.05em}.sos-fab-text small{font-size:.7rem}.sos-fab-grip{flex:none}
.sos-fab:focus-visible{outline:3px solid #fbbf24;outline-offset:3px}
/* Protective glass cover and physical actuator inside the confirmation dialog. */
.sos-safety-area{display:grid;gap:.75rem;padding:1rem .75rem 1.1rem;border:1px solid rgba(220,38,38,.24);border-radius:1.1rem;background:linear-gradient(160deg,var(--bg-secondary),var(--bg-primary));box-shadow:inset 0 1px 0 #ffffff12}
.sos-safety-heading{display:flex;justify-content:space-between;align-items:center;gap:.6rem;font-size:.67rem;letter-spacing:.065em;font-weight:900;color:var(--text-secondary)}
.sos-safety-heading>span:first-child{display:flex;align-items:center;gap:.35rem;color:#c62828}
.sos-emergency-console{display:grid;place-items:center;min-height:196px;overflow:visible;perspective:650px}
.sos-guard-machine{position:relative;width:230px;height:182px;display:grid;place-items:center;isolation:isolate}
.sos-machine-plinth{position:absolute;left:24px;right:24px;bottom:7px;height:73px;border-radius:50%;border:3px solid #49505c;background:linear-gradient(180deg,#a7afb9 0%,#777e89 29%,#444b55 61%,#282e38 84%);box-shadow:inset 0 3px 3px #fff8,inset 0 -4px 2px #2228,0 12px 15px #0005}
.sos-machine-ring{position:absolute;left:37px;right:37px;bottom:39px;height:58px;border-radius:50%;border:3px solid #343a44;background:radial-gradient(ellipse at 50% 30%,#aeb4be,#585e68 68%,#343944);box-shadow:inset 0 3px 3px #fff8,0 4px 3px #0005}
.sos-machine-push{position:absolute;left:54px;top:30px;width:122px;height:118px;display:grid;place-items:center;border:0;background:none;cursor:pointer;touch-action:none;user-select:none;z-index:2;outline-offset:6px;transform:translateY(var(--sos-press-depth,0px));transition:transform .09s linear}
.sos-machine-push::before{content:"";position:absolute;inset:10px 0 2px;border:3px solid #8b0e16;border-radius:50%;background:linear-gradient(#f40b23 0%,#e4081e 60%,#9f0618 61%,#770616 100%);box-shadow:0 14px 0 #8e0717,0 18px 4px #2801098c,inset 0 5px 8px #ffffff90,inset 0 -3px 5px #64000988}
.sos-machine-face{position:relative;display:grid;justify-items:center;gap:0;transform:translateY(-4px);color:#fff;text-shadow:0 2px 2px #63000d;pointer-events:none}
.sos-machine-face strong{font-weight:1000;font-size:1.13rem;letter-spacing:.14em}
.sos-machine-push:focus-visible{outline:3px solid #fbbf24;border-radius:50%}
.sos-machine-push:disabled{cursor:not-allowed}
.sos-safety-cover{position:absolute;inset:0;z-index:4;background:transparent;border:0;padding:0;cursor:pointer;transform-origin:50% 25%;transform:rotateX(0deg);transition:transform .62s cubic-bezier(.15,.8,.2,1),opacity .42s ease;transform-style:preserve-3d}
.sos-safety-cover:focus-visible{outline:3px solid #fbbf24;border-radius:1rem}
.sos-cover-hinge{position:absolute;left:50px;right:50px;top:0;height:14px;border-radius:12px;background:linear-gradient(#b6c5d5,#4d5969 62%,#2e3541);box-shadow:0 3px 4px #0004}
.sos-cover-glass{position:absolute;left:38px;right:38px;top:10px;bottom:5px;border:3px solid #c4ebff99;border-radius:45% 45% 30% 30% / 37% 37% 18% 18%;background:linear-gradient(120deg,#ffffff52 0%,#b4e7ff22 31%,#ffffff0a 51%,#f1fbff48 95%);box-shadow:inset 5px 5px 11px #ffffff70,inset -5px -8px 10px #5187a036,0 9px 20px #283b4a42;backdrop-filter:blur(1.5px);display:grid;place-items:start center;padding-top:2rem;box-sizing:border-box}
.sos-cover-caption{display:flex;align-items:center;gap:.3rem;padding:.28rem .55rem;border-radius:999px;border:1px solid #ffffffa8;background:#091d3480;color:white;font-size:.65rem;font-weight:900;letter-spacing:.07em;white-space:nowrap}
.sos-cover-latch{position:absolute;bottom:9px;left:91px;right:91px;height:14px;background:linear-gradient(#c7d2dd,#5e6d7c);border-radius:4px 4px 8px 8px;box-shadow:0 2px 4px #0004}
.cover-open .sos-safety-cover{transform:rotateX(-105deg) translateY(-12px);opacity:0;pointer-events:none}
.cover-open .sos-machine-push:not(:disabled):hover{filter:brightness(1.08)}
.sos-safety-area.pressing .sos-machine-face{filter:brightness(.96)}
.sos-action-helper{display:grid;text-align:center;gap:.27rem;color:var(--text-primary);line-height:1.35}
.sos-action-helper strong{font-size:.84rem}.sos-action-helper span{font-size:.74rem;color:var(--text-secondary)}
.sos-press-meter{overflow:hidden;height:8px;border-radius:100px;background:var(--border-light);box-shadow:inset 0 1px 2px #0002}
.sos-press-meter>span{display:block;height:100%;border-radius:inherit;background:linear-gradient(90deg,#ef4444,#9f1239);transition:width .04s linear}
.sos-safety-area.locked .sos-machine-push{opacity:.76}
@media(max-width:580px){.sos-fab{min-height:70px;padding:.35rem .6rem}.sos-fab-disc{width:62px;transform:scale(.9);transform-origin:left center}.sos-fab-text strong{font-size:.81rem}.sos-fab-text small{font-size:.62rem}.sos-emergency-console{min-height:190px}}
@media(prefers-reduced-motion:reduce){.sos-safety-cover,.sos-machine-push,.sos-fab{transition:none}.sos-press-meter>span{transition:none}}
</style>
