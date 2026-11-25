<template>
  <div v-if="showFloatingSos" class="sos-host">
    <div class="sos-fab-container" :style="fabStyle" :class="{ dragging: draggingFab }">
      <button ref="fab" class="sos-fab" type="button"
        aria-label="Open Fire SOS. Drag to move, arrow keys to reposition."
        title="Fire SOS · Drag to move"
        @pointerdown="fabDown" @pointermove="fabMove" @pointerup="fabUp"
        @pointercancel="fabCancel" @lostpointercapture="fabCancel"
        @keydown="fabKeydown" @click="fabClick">
        <SosVectorArt compact class="sos-fab-vector" />
      </button>
    </div>

    <Modal :is-open="guestOpen" title="Fire SOS — sign-in required" :scroll-body="true" @close="guestOpen = false">
      <div class="sos-stack">
        <div class="sos-heading"><span class="sos-heading-icon"><ShieldAlert :size="23" /></span><div><span class="sos-eyebrow">EMERGENCY REPORTING</span><h3>Sign in to report a fire</h3><p>Reports are reviewed by BFP. They are not automatically dispatched.</p></div></div>
        <p class="sos-warning"><PhoneCall :size="18" aria-hidden="true" /><span>For immediate help, call <a href="tel:911">911</a>. Never rely only on the website for emergency assistance.</span></p>
        <p>If Fire SOS is already enabled on this browser, you can use it while signed out. Otherwise, sign in to report a fire or enable Fire SOS on this device.</p>
        <router-link class="sos-primary" :to="{ path: '/login', query: { redirect: '/citizen/report' } }" @click="guestOpen = false"><Flame :size="18" /> Sign in to report a fire</router-link>
        <router-link class="sos-alt" to="/login" @click="guestOpen = false"><UserRound :size="18" /> Sign in for Fire SOS</router-link>
      </div>
    </Modal>
    <Modal :is-open="introOpen" title="Fire SOS — important information" :scroll-body="true" @close="introOpen = false">
      <div class="sos-stack sos-intro">
        <div class="sos-heading">
          <span class="sos-heading-icon"><ShieldAlert :size="23" aria-hidden="true" /></span>
          <div>
            <span class="sos-eyebrow">IMPORTANT INFORMATION</span>
            <h3>How Fire SOS works</h3>
            <p>Send a high-priority, <strong>unverified</strong> fire alert to BFP-Alert administrators for review.</p>
          </div>
        </div>

        <p class="sos-warning sos-intro-warning">
          <PhoneCall :size="19" aria-hidden="true" />
          <span><strong>For immediate help, call <a href="tel:911">911</a>.</strong><br />Fire SOS does not replace emergency calls or guarantee dispatch.</span>
        </p>

        <section class="sos-intro-guide" aria-labelledby="sos-intro-guide-title">
          <h4 id="sos-intro-guide-title">How to send an alert</h4>
          <ol class="sos-intro-steps">
            <li>
              <span class="sos-intro-step-icon"><MapPinned :size="20" aria-hidden="true" /></span>
              <div class="sos-intro-step-copy"><strong>Confirm location</strong><p>Check the actual fire location.</p></div>
            </li>
            <li>
              <span class="sos-intro-step-icon"><ShieldCheck :size="20" aria-hidden="true" /></span>
              <div class="sos-intro-step-copy"><strong>Lift safety cover</strong><p>Tap the cover to reveal the SOS button.</p></div>
            </li>
            <li>
              <span class="sos-intro-step-icon"><Timer :size="20" aria-hidden="true" /></span>
              <div class="sos-intro-step-copy"><strong>Hold for 2 seconds</strong><p>Keep pressing the red button to send.</p></div>
            </li>
          </ol>
        </section>

        <p class="sos-intro-note"><Info :size="16" aria-hidden="true" /><span>Only use Fire SOS for a genuine fire concern. Sending an alert does not confirm BFP acknowledgment.</span></p>

        <div class="sos-intro-footer">
          <label class="sos-intro-preference">
            <input v-model="dontShowAgain" type="checkbox" />
            <span>Don't show this introduction again</span>
          </label>
          <button type="button" class="sos-primary" @click="dismissIntro"><CheckCircle2 :size="18" aria-hidden="true" /> I understand</button>
        </div>
      </div>
    </Modal>

    <Modal :is-open="panelOpen" title="Report a Fire — SOS" :scroll-body="true" @close="closePanel">
      <div class="sos-stack sos-report">
        <div class="sos-heading"><span class="sos-heading-icon"><Flame :size="22" /></span><div><span class="sos-eyebrow">CITIZEN EMERGENCY ALERT</span><h3>Confirm the fire location</h3><p>Review the details below before sending an alert for BFP review.</p></div></div>
        <p class="sos-warning sos-report-warning"><PhoneCall :size="19" aria-hidden="true" /><span><strong>For immediate assistance, <a href="tel:911">call 911</a>.</strong><br />An in-app alert does not confirm dispatch.</span></p>
        <div v-if="loading" class="sos-report-loading" role="status"><LoaderCircle :size="20" class="sos-loading-icon" aria-hidden="true" /><span>Loading your SOS settings…</span></div>
        <template v-else>
          <div v-if="setupError" role="alert" class="sos-error">
            <div>{{ setupError }}</div>
            <button type="button" class="sos-alt" @click="loadSetup">Retry loading SOS settings</button>
            <router-link v-if="!isCitizen" :to="{ path: '/login', query: { redirect: '/citizen/report' } }" @click="closePanel">Sign in to submit an incident report</router-link>
          </div>
          <template v-if="!setupError">
          <section class="sos-report-section" aria-labelledby="sos-reporter-title">
            <h4 id="sos-reporter-title" class="sos-section-label"><UserRound :size="16" aria-hidden="true" /> Reporter details</h4>
            <div class="sos-person">
              <span class="sos-person-icon"><UserRound :size="22" aria-hidden="true" /></span>
              <div class="sos-person-copy">
                <strong class="sos-person-name">{{ activeIdentity.name || "Citizen" }}</strong>
                <div class="sos-contact-grid">
                  <small><PhoneCall :size="13" aria-hidden="true" /><span>{{ activeIdentity.phone || "No phone number" }}</span></small>
                  <small v-if="isCitizen"><Mail :size="13" aria-hidden="true" /><span>{{ user?.email || "No email address" }}</span></small>
                  <small v-else><ShieldCheck :size="13" aria-hidden="true" /><span>Signed-out SOS access · this device only</span></small>
                </div>
              </div>
              <span v-if="profileComplete" class="sos-profile-ready" title="Required profile details complete" aria-label="Required profile details complete"><CheckCircle2 :size="18" aria-hidden="true" /></span>
            </div>
          </section>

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
            <section class="sos-report-section sos-location-section" aria-labelledby="sos-location-title">
            <h4 id="sos-location-title" class="sos-section-label"><MapPinned :size="16" aria-hidden="true" /> Fire location</h4>
            <div v-if="!defaultLocation" class="sos-default-tip"><Info :size="17" aria-hidden="true" /><div><strong>Set up your saved location</strong><p>Save a default location for quicker access to Fire SOS next time.</p></div></div>
            <div v-if="defaultLocation" class="sos-choice">
              <label class="sos-option" :class="{ selected: choice === 'default' && !editingDefault }"><input v-model="choice" type="radio" value="default" /><Home :size="20" /><span><strong>Saved default</strong><small>Use my saved location</small></span></label>
              <label class="sos-option" :class="{ selected: choice === 'new' && !editingDefault }"><input v-model="choice" type="radio" value="new" /><MapPin :size="20" /><span><strong>Other location</strong><small>Choose a different fire location</small></span></label>
              <button v-if="isCitizen && !editingDefault" type="button" class="sos-edit-link" @click="startEditDefault"><Pencil :size="14" aria-hidden="true" /> Edit saved location</button>
            </div>
            <div v-if="defaultLocation && choice === 'default' && !editingDefault" class="sos-location-box">
              <MapPin :size="17" /><div><strong>Default fire location</strong><p>{{ defaultLocation.address }}</p></div>
            </div>

            <template v-if="!defaultLocation || choice === 'new' || editingDefault">
              <div class="sos-location-form">
                <h5>{{ editingDefault ? "Update your default SOS location" : (defaultLocation ? "New fire location" : "Set your default location") }}</h5>
                <OfflineLocationSelector
                  :locale="locale"
                  :require-administrative-location="true"
                  :disabled="savingDefault || sending"
                  v-model:municipality="municipality"
                  v-model:municipality-code="municipalityCode"
                  v-model:barangay="barangay"
                  v-model:barangay-code="barangayCode"
                  v-model:landmark="landmark"
                  v-model:address="addressDetails"
                />
                <div v-if="locationAddress" class="sos-confirm sos-address-preview">
                  <span class="sos-confirm-label"><MapPin :size="15" aria-hidden="true" /> Complete address</span>
                  <strong>{{ locationAddress }}</strong>
                </div>
                <p v-if="locationAddress.length > 500" class="sos-error" role="alert">Shorten the address details to keep the complete address within 500 characters.</p>
                <IncidentLocationPicker v-if="panelOpen" :key="locationPickerKey" v-model="mapLocation" :locale="locale" @location-error="setError" />
                <p class="sos-help"><Info :size="16" aria-hidden="true" /><span>Choose the actual fire location. Your current GPS location may be different.</span></p>
                <div v-if="isCitizen && (!defaultLocation || editingDefault)" class="sos-save-actions">
                  <p v-if="!validLocation" class="sos-save-hint">Select a municipality and barangay, then confirm the exact location on the map.</p>
                  <div v-if="error" class="sos-error" role="alert">{{ error }}</div>
                  <button class="sos-primary" type="button" :disabled="savingDefault || !validLocation" @click="saveDefault">
                    <LoaderCircle v-if="savingDefault" :size="17" class="sos-loading-icon" aria-hidden="true" />
                    <Save v-else :size="17" aria-hidden="true" />
                    {{ savingDefault ? "Saving..." : (editingDefault ? "Update default location" : "Save default location") }}
                  </button>
                  <button v-if="editingDefault" class="sos-alt" type="button" @click="cancelEditDefault">Cancel editing</button>
                </div>
              </div>
            </template>
            </section>

            <template v-if="defaultLocation && !editingDefault">
              <label class="sos-field"><span><Pencil :size="15" aria-hidden="true" /> Short note (optional)</span>
                <textarea v-model.trim="note" rows="2" maxlength="500" placeholder="Visible smoke, landmark or other useful detail"></textarea>
              </label>
              <div class="sos-confirm">
                <span class="sos-confirm-label"><MapPin :size="15" aria-hidden="true" /> Alert location</span>
                <strong>{{ choice === "default" ? defaultLocation.address : locationAddress || "Choose fire location" }}</strong>
                <small>Unverified Fire SOS · BFP-Alert administrators will be notified.</small>
              </div>
              <div class="sos-button-control" :class="{ 'is-open': safetyCoverOpen, 'is-holding': holding }">
                <p class="sos-control-stage"><ShieldCheck :size="17" /> {{ safetyCoverOpen ? "2 / 2 · HOLD TO SEND" : "1 / 2 · LIFT THE SAFETY COVER" }}</p>
                <div class="sos-vector-stage">
                  <SosVectorArt :cover-open="safetyCoverOpen" :pressed="holding || sending" :progress="holdProgress" class="sos-button-illustration" />
                  <button v-if="!safetyCoverOpen" type="button" class="sos-cover-hit"
                    :disabled="sending || Boolean(activeAlert) || !profileComplete || (choice === 'new' && !validLocation)"
                    aria-label="Lift the transparent safety cover to reveal Fire SOS"
                    @click="liftSafetyCover">
                    <span class="sos-screen-reader">Open transparent SOS safety cover</span>
                  </button>
                  <button v-else ref="pressButton" class="sos-press-hit" type="button"
                    :disabled="sending || Boolean(activeAlert) || (choice === 'new' && !validLocation)"
                    aria-label="Press and hold Fire SOS for two seconds to send"
                    aria-describedby="fire-sos-hold-instruction"
                    @pointerdown="startHold" @pointerup="stopHold" @pointerleave="stopHold"
                    @pointercancel="stopHold" @lostpointercapture="stopHold" @blur="stopHold"
                    @contextmenu.prevent
                    @keydown.space.prevent="startKeyboardHold" @keyup.space.prevent="stopHold"
                    @keydown.enter.prevent="startKeyboardHold" @keyup.enter.prevent="stopHold">
                    <span class="sos-screen-reader">Hold for 2 seconds</span>
                  </button>
                </div>
                <p id="fire-sos-hold-instruction" class="sos-button-instruction" role="status">
                  {{ sending ? "Sending Fire SOS…" : holding ? "Keep pressing — release early to cancel" : safetyCoverOpen ? "Press and hold the red SOS button for 2 seconds" : "Tap the transparent cover to open it" }}
                </p>
                <div v-if="safetyCoverOpen" class="sos-vector-progress" role="progressbar" aria-label="Two-second hold progress"
                  :aria-valuenow="holdProgress" aria-valuemin="0" aria-valuemax="100">
                  <span :style="{ width: holdProgress + '%' }"></span>
                </div>
              </div>
              <button class="sos-alt" type="button" :disabled="!safetyCoverOpen || sending || Boolean(activeAlert) || (choice === 'new' && !validLocation)" @click="confirmOpen = true">
                Can't hold? Use accessible confirmation instead
              </button>
            </template>
            <div v-if="error && !(isCitizen && (!defaultLocation || editingDefault))" class="sos-error" role="alert">{{ error }}</div>
            <div class="sos-report-tools">
              <span class="sos-report-tools-label">SOS preferences</span>
              <button type="button" class="sos-alt" @click="resetFab"><RotateCcw :size="15" aria-hidden="true" /><span>Reset SOS position</span></button>
              <router-link v-if="isCitizen" to="/citizen/settings" class="sos-alt" @click="closePanel"><ShieldCheck :size="15" aria-hidden="true" /><span>Signed-out SOS settings</span></router-link>
            </div>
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
import { CheckCircle2, Flame, Home, Info, LoaderCircle, Mail, MapPin, MapPinned, Pencil, PhoneCall, RotateCcw, Save, ShieldAlert, ShieldCheck, Timer, UserRound } from "lucide-vue-next";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import { fetchFireSosSetup, saveFireSosSetup, submitFireSos } from "../services/fireSos";
import { getSosDevicePass, getDeviceSosSetup, sendDeviceSos, clearSosDevicePass } from "../services/fireSosDevice";
import IncidentLocationPicker from "./IncidentLocationPicker.vue";
import OfflineLocationSelector from "./OfflineLocationSelector.vue";
import locationCatalog from "../data/orientalMindoroLocations.json";
import SosVectorArt from "./SosVectorArt.vue";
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
  const w = fab.value?.offsetWidth || 124;
  const h = fab.value?.offsetHeight || 126;
  return {
    x: Math.max(10, Math.min(x, Math.max(10, window.innerWidth - w - 10))),
    y: Math.max(10, Math.min(y, Math.max(10, window.innerHeight - h - 10))),
  };
}
function defaultFab() { return clampFab((window.innerWidth - (fab.value?.offsetWidth || 124)) / 2, 105); }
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
const municipality = ref("");
const municipalityCode = ref("");
const barangay = ref("");
const barangayCode = ref("");
const landmark = ref("");
const addressDetails = ref("");
const selectedMunicipality = computed(() => locationCatalog.municipalities.find(item => item.code === municipalityCode.value && item.name === municipality.value));
const selectedBarangay = computed(() => selectedMunicipality.value?.barangays.find(item => item.code === barangayCode.value && item.name === barangay.value));
const locationAddress = computed(() => [
  addressDetails.value.trim(), landmark.value.trim(), selectedBarangay.value?.name,
  selectedMunicipality.value?.name, selectedMunicipality.value ? locationCatalog.province.name : "",
].filter(Boolean).join(", "));
function resetLocationFields(savedAddress = "") {
  municipality.value = "";
  municipalityCode.value = "";
  barangay.value = "";
  barangayCode.value = "";
  landmark.value = "";
  addressDetails.value = "";
  if (!savedAddress) return;
  for (const town of locationCatalog.municipalities) {
    for (const area of town.barangays) {
      const suffix = [area.name, town.name, locationCatalog.province.name].join(", ");
      if (savedAddress === suffix || savedAddress.endsWith(", " + suffix)) {
        municipality.value = town.name;
        municipalityCode.value = town.code;
        barangay.value = area.name;
        barangayCode.value = area.code;
        addressDetails.value = savedAddress === suffix ? "" : savedAddress.slice(0, -(suffix.length + 2));
        return;
      }
    }
  }
  addressDetails.value = savedAddress;
}
const mapLocation = ref({ lat: null, lng: null });
const locationPickerKey = ref(0);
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
  Boolean(selectedMunicipality.value && selectedBarangay.value
    && locationAddress.value.length >= 5 && locationAddress.value.length <= 500
    && mapLocation.value?.lat != null && mapLocation.value?.lng != null
    && Number.isFinite(Number(mapLocation.value.lat)) && Math.abs(Number(mapLocation.value.lat)) <= 90
    && Number.isFinite(Number(mapLocation.value.lng)) && Math.abs(Number(mapLocation.value.lng)) <= 180)
);

watch([municipalityCode, barangayCode], () => {
  mapLocation.value = { lat: null, lng: null };
  locationPickerKey.value++;
  cancelHold();
  safetyCoverOpen.value = false;
  confirmOpen.value = false;
}, { flush: "sync" });

function setError(message) { error.value = message; }

async function loadSetup() {
  if (!isCitizen.value && !getSosDevicePass()) return;
  cancelHold();
  safetyCoverOpen.value = false;
  confirmOpen.value = false;
  loading.value = true;
  setupError.value = "";
  try {
    const info = isCitizen.value ? await fetchFireSosSetup() : await getDeviceSosSetup();
    if (!isCitizen.value) deviceIdentity.value = info.citizen || { name: "", phone: "" };
    profileComplete.value = info.profile_complete;
    missingFields.value = info.missing_profile_fields || [];
    defaultLocation.value = info.default_location;
    resetLocationFields();
    activeAlert.value = info.active_alert || null;
    introDismissed.value = info.intro_dismissed;
    if (info.default_location) {
      choice.value = "default";
      mapLocation.value = { lat: info.default_location.lat, lng: info.default_location.lng };
    } else {
      mapLocation.value = { lat: null, lng: null };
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
    resetLocationFields();
    mapLocation.value = { lat: null, lng: null };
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
  cancelHold();
  safetyCoverOpen.value = false;
  confirmOpen.value = false;
  editingDefault.value = true;
  choice.value = "default";
  resetLocationFields(defaultLocation.value.address);
  mapLocation.value = { lat: defaultLocation.value.lat, lng: defaultLocation.value.lng };
}

function cancelEditDefault() {
  editingDefault.value = false;
  resetLocationFields();
  if (defaultLocation.value) mapLocation.value = { lat: defaultLocation.value.lat, lng: defaultLocation.value.lng };
  error.value = "";
}

watch(choice, (value) => {
  cancelHold();
  safetyCoverOpen.value = false;
  confirmOpen.value = false;
  if (editingDefault.value) return;
  if (value === "new") {
    resetLocationFields();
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
  if (safetyCoverOpen.value || sending.value || activeAlert.value || setupError.value || !panelOpen.value || !profileComplete.value || !defaultLocation.value || editingDefault.value) return;
  if (choice.value === "new" && !validLocation.value) return;
  safetyCoverOpen.value = true;
  await nextTick();
  pressButton.value?.focus({ preventScroll: true });
}

function startHold(event) {
  if (event.button !== undefined && event.button !== 0) return;
  if (!safetyCoverOpen.value || !panelOpen.value || sending.value || activeAlert.value || holdTimer || !profileComplete.value || !defaultLocation.value || editingDefault.value || setupError.value) return;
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
  if (!safetyCoverOpen.value || !panelOpen.value || sending.value || activeAlert.value || !defaultLocation.value || !profileComplete.value || editingDefault.value || setupError.value) return;
  if (choice.value === "new" && !validLocation.value) { cancelHold(); return; }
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
function cancelWhenHidden() {
  if (document.hidden) cancelHold();
}
onMounted(() => {
  window.addEventListener("blur", cancelHold);
  document.addEventListener("visibilitychange", cancelWhenHidden);
});
onBeforeUnmount(() => {
  window.removeEventListener("blur", cancelHold);
  document.removeEventListener("visibilitychange", cancelWhenHidden);
  cancelHold();
});
</script>

<style scoped>
.sos-fab-container{position:fixed;z-index:980;touch-action:none;max-width:calc(100vw - 20px)}
.sos-fab{display:flex;flex-direction:column;align-items:center;justify-content:center;width:124px;min-height:126px;gap:0;border:0;background:transparent;color:var(--text-primary);padding:0;cursor:grab;touch-action:none;user-select:none;font:inherit}
.sos-fab-vector{width:124px;height:126px;object-fit:contain;transition:transform .15s ease}
.sos-fab:focus-visible{outline:3px solid #f59e0b;outline-offset:4px;border-radius:50%}
.dragging .sos-fab{cursor:grabbing}
.sos-fab:hover .sos-fab-vector{transform:translateY(-2px)}
.sos-fab:active .sos-fab-vector{transform:translateY(3px)}
.sos-fab-vector{filter:drop-shadow(0 4px 3px rgba(0,0,0,.20))}
.sos-fab:focus-visible{outline-color:var(--text-primary)}
:global(html.reduce-motion) .sos-fab-vector{transition:none!important}
.sos-stack{display:flex;flex-direction:column;gap:.85rem;color:var(--text-primary);font-size:var(--bfp-font-body,.9rem)}
.sos-stack p{margin:0;line-height:1.55}
.sos-stack a:not(.sos-primary):not(.sos-alt):not(.sos-edit-link){color:#b91c1c;font-weight:800;text-decoration:underline}
:global(html[data-theme="dark"] .sos-stack a:not(.sos-primary):not(.sos-alt):not(.sos-edit-link)){color:#fca5a5}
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
.sos-primary,.sos-hold,.sos-alt{box-sizing:border-box;display:flex;align-items:center;justify-content:center;gap:.45rem;width:100%;min-height:2.85rem;padding:.73rem .85rem;border-radius:.72rem;font:inherit;font-size:.81rem;font-weight:850;cursor:pointer;text-decoration:none!important}
.sos-primary,.sos-hold{border:0;background:#c62828;color:#fff;box-shadow:0 3px 9px rgba(185,28,28,.15)}
.sos-primary:hover,.sos-hold:hover{background:#a91c1c}
.sos-stack a.sos-primary,.sos-stack a.sos-primary:visited,.sos-stack a.sos-primary:hover,.sos-stack a.sos-primary:active{color:#fff;text-decoration:none}
.sos-stack a.sos-alt,.sos-stack a.sos-alt:visited,.sos-stack a.sos-alt:hover,.sos-stack a.sos-alt:active{color:var(--text-primary);text-decoration:none}
.sos-primary svg,.sos-alt svg,.sos-hold svg{flex-shrink:0;color:currentColor}
.sos-primary:focus-visible,.sos-alt:focus-visible,.sos-hold:focus-visible{outline:2px solid var(--text-primary);outline-offset:3px}
.sos-warning>span{min-width:0;flex:1;overflow-wrap:break-word}
.sos-primary:disabled,.sos-hold:disabled,.sos-alt:disabled{opacity:.55;cursor:not-allowed}
.sos-hold{user-select:none;touch-action:none;background:#c62828}
.sos-alt{border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-primary)}
.sos-alt:hover{border-color:rgba(220,38,38,.35)}
.sos-confirm{display:grid;gap:.3rem;border-color:rgba(220,38,38,.25);background:rgba(220,38,38,.05)}
.sos-confirm strong{font-size:.83rem;overflow-wrap:anywhere}
.sos-reset{margin-top:.15rem}
@media(max-width:580px){.sos-choice{grid-template-columns:1fr}.sos-option{min-height:55px}.sos-fab{min-height:56px}}
@media(prefers-reduced-motion:reduce){.sos-fab{transition:none}}

/* Standalone SOS vector, with no rectangular card or gradients. */
.sos-button-control{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.45rem;padding:.3rem 0 .45rem;background:transparent;border:0}
.sos-control-stage{display:flex;align-items:center;gap:.4rem;color:#c62828;font-size:.7rem;font-weight:850;letter-spacing:.065em;text-align:center}
.sos-vector-stage{width:min(100%,390px);aspect-ratio:240/244;position:relative;overflow:visible;isolation:isolate}
.sos-button-illustration{width:100%;height:100%;display:block}
.sos-cover-hit,.sos-press-hit{position:absolute;z-index:2;background:transparent;border:0;touch-action:none;cursor:pointer;user-select:none}
.sos-cover-hit{inset:4% 12% 17%;border-radius:47% 47% 36% 36%}
.sos-press-hit{left:20%;top:39%;width:60%;height:42%;border-radius:50%}
.sos-cover-hit:focus-visible,.sos-press-hit:focus-visible{outline:3px solid #f59e0b;outline-offset:2px}
.sos-cover-hit:disabled,.sos-press-hit:disabled{cursor:not-allowed}
.sos-screen-reader{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.sos-button-instruction{margin:0;text-align:center;color:var(--text-primary);font-weight:800;font-size:.85rem;line-height:1.5}
.sos-vector-progress{width:min(82%,270px);height:7px;background:#d1d5db;border-radius:999px;overflow:hidden}
.sos-vector-progress span{display:block;height:100%;background:#dc2626;transition:width .04s linear}
@media(max-width:580px){.sos-vector-stage{width:min(100%,330px)}.sos-fab{width:104px;min-height:106px}.sos-fab-vector{width:104px;height:106px}}
@media(prefers-reduced-motion:reduce){.sos-fab-vector,.sos-vector-progress span{transition:none}}
/* Compact, theme-aware introduction; keep the emergency guidance readable. */
.sos-intro { gap:.7rem; min-width:0; container-type:inline-size; }
.sos-intro .sos-heading { align-items:flex-start; gap:.65rem; }
.sos-intro .sos-heading p { font-size:var(--bfp-font-meta,.8rem); line-height:1.45; }
.sos-intro .sos-heading p strong { color:var(--text-primary); }
.sos-intro-warning { padding:.65rem .7rem; }
.sos-intro-warning strong { color:var(--text-primary); }
.sos-intro-guide { display:grid; gap:.45rem; min-width:0; }
.sos-intro-guide h4 { margin:0; font-size:var(--bfp-font-label,.85rem); font-weight:800; }
.sos-intro-steps { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.4rem; padding:0; margin:0; list-style:none; counter-reset:sos-intro-step; }
.sos-intro-steps li { counter-increment:sos-intro-step; position:relative; display:flex; flex-direction:column; align-items:flex-start; gap:.4rem; min-width:0; box-sizing:border-box; padding:.65rem .55rem; border:1px solid var(--border-light); background:var(--bg-secondary); border-radius:.65rem; }
.sos-intro-step-icon { display:grid; place-items:center; width:2rem; height:2rem; flex-shrink:0; background:rgba(220,38,38,.08); color:#dc2626; border-radius:.45rem; }
.sos-intro-steps li::after { content:counter(sos-intro-step); position:absolute; top:.55rem; right:.55rem; color:var(--text-secondary); font-size:.7rem; font-weight:800; font-variant-numeric:tabular-nums; }
.sos-intro-step-copy { min-width:0; }
.sos-intro-step-copy strong { display:block; font-size:var(--bfp-font-label,.8rem); line-height:1.3; color:var(--text-primary); overflow-wrap:break-word; }
.sos-intro-step-copy p { margin-top:.18rem; color:var(--text-secondary); font-size:var(--bfp-font-meta,.75rem); line-height:1.4; overflow-wrap:break-word; }
.sos-intro-note { display:flex; gap:.4rem; align-items:flex-start; font-size:var(--bfp-font-meta,.75rem); color:var(--text-secondary); }
.sos-intro-note svg { flex-shrink:0; color:#dc2626; margin-top:.12rem; }
.sos-intro-note span { min-width:0; }
.sos-intro-footer { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:.6rem; padding-top:.65rem; border-top:1px solid var(--border-light); }
.sos-intro-preference { display:flex; align-items:center; min-width:0; min-height:2.75rem; gap:.5rem; color:var(--text-secondary); font-size:var(--bfp-font-meta,.8rem); line-height:1.35; cursor:pointer; }
.sos-intro-preference input { flex-shrink:0; width:1.1rem; height:1.1rem; margin:0; accent-color:#c62828; }
.sos-intro-preference input:focus-visible { outline:2px solid var(--text-primary); outline-offset:3px; }
.sos-intro-footer .sos-primary { width:auto; min-width:0; min-height:2.75rem; white-space:nowrap; }
:global(html[data-theme="dark"] .sos-intro-step-icon), :global(html[data-theme="dark"] .sos-intro-note svg) { color:#f87171; }
@container (max-width:420px) {
  .sos-intro-steps { grid-template-columns:minmax(0,1fr); gap:.3rem; }
  .sos-intro-steps li { flex-direction:row; align-items:center; gap:.5rem; padding:.45rem 1.65rem .45rem .5rem; }
  .sos-intro-steps li::after { top:50%; transform:translateY(-50%); right:.6rem; }
  .sos-intro-step-copy p { margin-top:.08rem; }
  .sos-intro-footer { grid-template-columns:minmax(0,1fr); gap:.3rem; }
  .sos-intro-footer .sos-primary { width:100%; }
}
/* Report modal only: preserve the shared picker and modal on other pages. */
.sos-report { gap:.7rem; min-width:0; container-type:inline-size; }
.sos-report .sos-heading { gap:.65rem; }
.sos-report .sos-heading p { font-size:var(--bfp-font-meta,.8rem); line-height:1.45; }
.sos-report-warning { padding:.65rem .7rem; }
.sos-report-warning strong { color:var(--text-primary); }
.sos-report-section { display:grid; gap:.45rem; min-width:0; }
.sos-report .sos-section-label { margin:0; font-size:var(--bfp-font-small,.72rem); text-transform:uppercase; letter-spacing:.055em; }
.sos-report .sos-person { display:grid; grid-template-columns:auto minmax(0,1fr) auto; align-items:start; gap:.55rem; padding:.65rem; border-radius:.7rem; }
.sos-report .sos-person-icon { width:2.45rem; height:2.45rem; }
.sos-person-copy { min-width:0; }
.sos-person-name { line-height:1.35; overflow-wrap:anywhere; }
.sos-report .sos-contact-grid { display:flex; flex-wrap:wrap; gap:.22rem .8rem; min-width:0; margin-top:.2rem; }
.sos-report .sos-contact-grid small { display:flex; gap:.3rem; align-items:baseline; min-width:0; max-width:100%; line-height:1.35; }
.sos-contact-grid svg { flex-shrink:0; align-self:center; }
.sos-contact-grid small span { min-width:0; overflow-wrap:anywhere; }
.sos-profile-ready { display:grid; place-items:center; width:1.65rem; height:1.65rem; border-radius:50%; background:rgba(22,163,74,.09); color:#15803d; flex-shrink:0; }
.sos-default-tip { display:flex; align-items:flex-start; gap:.45rem; min-width:0; padding:.55rem .6rem; border:1px solid var(--border-light); border-radius:.6rem; background:var(--bg-secondary); font-size:var(--bfp-font-meta,.78rem); }
.sos-default-tip svg { flex-shrink:0; color:#dc2626; margin-top:.1rem; }
.sos-default-tip > div { min-width:0; }
.sos-default-tip strong { font-size:var(--bfp-font-label,.82rem); }
.sos-default-tip p { margin-top:.12rem; color:var(--text-secondary); line-height:1.4; }
.sos-location-form { display:grid; min-width:0; gap:.5rem; padding:.65rem; border:1px solid var(--border-light); border-radius:.72rem; background:var(--bg-secondary); }
.sos-location-form h5 { margin:0; font-size:var(--bfp-font-label,.85rem); font-weight:800; }
.sos-report .sos-field { min-width:0; font-size:var(--bfp-font-label,.8rem); gap:.32rem; }
.sos-report .sos-field > span { display:flex; align-items:center; gap:.3rem; }
.sos-report .sos-field > span svg { flex-shrink:0; color:var(--text-secondary); }
.sos-report .sos-field input,.sos-report .sos-field textarea { background:var(--bg-primary); font-weight:500; padding:.58rem .65rem; }
.sos-report .sos-field input::placeholder,.sos-report .sos-field textarea::placeholder { color:var(--text-secondary); opacity:.85; }
.sos-report :deep(.location-picker-shell) { min-width:0; border-radius:.65rem; }
.sos-report :deep(.location-picker-map) { height:clamp(215px,31dvh,285px); background:var(--bg-primary); }
.sos-report :deep(.location-picker-help) { display:grid; grid-template-columns:minmax(0,1fr); gap:.4rem; padding:.5rem; }
.sos-report :deep(.location-picker-help > div) { min-width:0; align-items:flex-start; gap:.3rem; line-height:1.35; }
.sos-report :deep(.location-picker-help > div span) { min-width:0; }
.sos-report :deep(.location-picker-help button) { box-sizing:border-box; width:100%; min-height:2.5rem; color:var(--text-primary); border-color:var(--border-light); background:var(--bg-primary); }
.sos-report :deep(.location-picker-help button svg) { color:#dc2626; flex-shrink:0; }
.sos-report :deep(.location-picker-help button:focus-visible) { outline:2px solid var(--text-primary); outline-offset:2px; }
.sos-report :deep(.coordinate-strip) { flex-direction:row; flex-wrap:wrap; align-items:center; gap:.2rem .5rem; padding:.45rem .5rem; }
.sos-report :deep(.coordinate-strip strong) { overflow-wrap:anywhere; }
.sos-report .sos-help { font-size:var(--bfp-font-meta,.75rem); gap:.35rem; line-height:1.4; }
.sos-report .sos-help span { min-width:0; }
.sos-save-actions { display:grid; gap:.4rem; min-width:0; }
.sos-save-hint { font-size:var(--bfp-font-small,.72rem); color:var(--text-secondary); }
.sos-report .sos-primary:disabled { background:var(--bg-primary); color:var(--text-secondary); border:1px solid var(--border-light); opacity:1; box-shadow:none; }
.sos-report .sos-choice { gap:.4rem; grid-template-columns:repeat(2,minmax(0,1fr)); }
.sos-report .sos-option { min-height:0; padding:.55rem .5rem; gap:.35rem; }
.sos-report .sos-option > span { overflow-wrap:break-word; }
.sos-report .sos-option input { margin:0; }
.sos-report .sos-edit-link { min-height:2.3rem; }
.sos-confirm-label { display:flex; align-items:center; gap:.3rem; font-size:var(--bfp-font-small,.72rem); font-weight:800; color:var(--text-secondary); }
.sos-confirm-label svg { color:#dc2626; flex-shrink:0; }
.sos-report .sos-vector-stage { width:min(100%,300px); }
.sos-report-tools { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.4rem; padding-top:.6rem; border-top:1px solid var(--border-light); min-width:0; }
.sos-report-tools-label { grid-column:1/-1; font-size:var(--bfp-font-small,.72rem); color:var(--text-secondary); font-weight:750; }
.sos-report-tools .sos-alt { min-height:2.65rem; min-width:0; padding:.4rem; font-size:var(--bfp-font-small,.72rem); line-height:1.3; text-align:center; }
.sos-report-tools .sos-alt span { min-width:0; overflow-wrap:break-word; }
.sos-report-loading { display:flex; gap:.5rem; align-items:center; justify-content:center; padding:1rem; color:var(--text-secondary); }
.sos-loading-icon { animation:sos-loading-spin .8s linear infinite; }
@keyframes sos-loading-spin { to { transform:rotate(360deg); } }
:global(html[data-theme="dark"] .sos-profile-ready) { color:#86efac; }
:global(html[data-theme="dark"] .sos-report .sos-default-tip svg), :global(html[data-theme="dark"] .sos-report .sos-section-label svg), :global(html[data-theme="dark"] .sos-report .sos-help svg), :global(html[data-theme="dark"] .sos-report .sos-control-stage) { color:#f87171; }
@container (max-width:380px) {
  .sos-report .sos-person { gap:.4rem; padding:.55rem; }
  .sos-report .sos-contact-grid { display:grid; gap:.18rem; }
  .sos-location-form { padding:.5rem; }
  .sos-report .sos-option { display:grid; grid-template-columns:auto minmax(0,1fr); align-items:center; gap:.25rem; }
  .sos-report .sos-option > span { grid-column:1/-1; }
  .sos-report-tools .sos-alt { min-height:2.75rem; }
}
@media(prefers-reduced-motion:reduce) { .sos-loading-icon { animation:none; } }
/* SOS-only layout for shared administrative location fields. */
.sos-report :deep(.offline-location-selector) { gap:.45rem; min-width:0; }
.sos-report :deep(.selector-grid) { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.45rem; }
.sos-report :deep(.selector-field) { gap:.25rem; min-width:0; }
.sos-report :deep(.selector-field > span) { font-size:var(--bfp-font-meta,.75rem); line-height:1.35; }
.sos-report :deep(.selector-field input), .sos-report :deep(.selector-field select) { min-height:2.65rem; padding:.45rem .5rem; font-size:var(--bfp-font-label,.8rem); }
.sos-report :deep(.full-width) { grid-column:1/-1; }
.sos-report :deep(.location-accuracy-note) { padding:.45rem; font-size:var(--bfp-font-meta,.75rem); }
.sos-address-preview { padding:.55rem; }
@container (max-width:290px) { .sos-report :deep(.selector-grid) { grid-template-columns:minmax(0,1fr); } }
</style>
