<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <PageHeaderBar
        :title="pageTitle"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button
            type="button"
            class="action-btn secondary"
            :disabled="loading || saving"
            @click="resetAll"
          >
            <RotateCcw :size="17" />
            <span>Reset</span>
          </button>
          <button
            type="button"
            class="action-btn primary"
            :disabled="loading || saving"
            @click="saveAll"
          >
            <Save :size="17" />
            <span>{{ saving ? "Saving..." : "Save" }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <div class="role-banner">
          <div>
            <span class="eyebrow">{{ userRoleLabel }}</span>
            <h2>{{ pageTitle }}</h2>
            <p>{{ roleDescription }}</p>
          </div>
          <ShieldCheck :size="28" />
        </div>

        <template v-if="loading">
          <section class="settings-card">
            <div class="section-heading">
              <Palette :size="21" />
              <div><h3>Personal appearance and accessibility</h3><p>These preferences belong only to your account.</p></div>
            </div>
            <div class="form-grid">
              <label class="field"><span>Theme</span><span class="skeleton control-skeleton"></span></label>
              <label class="field"><span>Language</span><span class="skeleton control-skeleton"></span></label>
            </div>
            <div v-for="label in ['Larger text','Reduce animation','Compact layout']" :key="label" class="setting-skeleton-row">
              <div><strong>{{ label }}</strong><span class="skeleton description-skeleton"></span></div>
              <span class="skeleton toggle-skeleton"></span>
            </div>
          </section>

          <section v-if="isOperationalUser" class="settings-card">
            <div class="section-heading">
              <Bell :size="21" />
              <div><h3>Operational preferences</h3><p>Control assignment alerts and incident-list preferences.</p></div>
            </div>
            <div v-for="label in ['New assignment alerts','Incident escalation alerts','Status update reminders','Critical alert sound','Show my assigned incidents first']" :key="label" class="setting-skeleton-row">
              <div><strong>{{ label }}</strong><span class="skeleton description-skeleton"></span></div>
              <span class="skeleton toggle-skeleton"></span>
            </div>
            <div class="form-grid skeleton-form-gap">
              <label class="field"><span>Default incident sorting</span><span class="skeleton control-skeleton"></span></label>
              <label class="field"><span>Default map view</span><span class="skeleton control-skeleton"></span></label>
            </div>
          </section>

          <section v-if="isBfpAdministrator" class="settings-card">
            <div class="section-heading">
              <Radio :size="21" />
              <div><h3>Jurisdiction operational defaults</h3><p>Defaults used by verified alerts and incident workflows.</p></div>
            </div>
            <div class="form-grid">
              <label v-for="label in ['Default nearby-alert radius','Verification reminder','Assignment reminder','Operational contact email','Operational contact phone']" :key="label" class="field">
                <span>{{ label }}</span><span class="skeleton control-skeleton"></span>
              </label>
            </div>
            <div class="setting-skeleton-row">
              <div><strong>Require manual approval for public nearby alerts</strong><span class="skeleton description-skeleton"></span></div>
              <span class="skeleton toggle-skeleton"></span>
            </div>
            <div class="checkbox-skeleton-group">
              <strong>Incident statuses allowed to trigger public alerts</strong>
              <span v-for="n in 4" :key="n" class="skeleton checkbox-skeleton"></span>
            </div>
          </section>

          <section v-if="isSystemAdministrator" class="settings-card">
            <div class="section-heading">
              <ServerCog :size="21" />
              <div><h3>Global system settings</h3><p>Technical settings that apply across the BFP-Alert platform.</p></div>
            </div>
            <div class="form-grid">
              <label v-for="label in ['Application title','Default language','Support email','Support phone','Browser inactivity timeout','Login-log retention','Audit-log retention','Account deletion delay']" :key="label" class="field">
                <span>{{ label }}</span><span class="skeleton control-skeleton"></span>
              </label>
            </div>
            <div class="setting-skeleton-row">
              <div><strong>Allow public citizen registration</strong><span class="skeleton description-skeleton"></span></div>
              <span class="skeleton toggle-skeleton"></span>
            </div>
          </section>

          <section v-if="isSystemAdministrator" class="settings-card">
            <div class="section-heading">
              <Wrench :size="21" />
              <div><h3>Integration status</h3><p>Configuration status only. Secret keys are never displayed here.</p></div>
            </div>
            <div class="integration-grid">
              <div v-for="n in 4" :key="n" class="integration-item">
                <div><span class="skeleton integration-name-skeleton"></span><span class="skeleton integration-copy-skeleton"></span></div>
                <span class="skeleton status-skeleton"></span>
              </div>
            </div>
          </section>

          <section class="settings-card">
            <div class="section-heading">
              <ShieldCheck :size="21" />
              <div><h3>Session security</h3><p>Remove other active Sanctum tokens without signing out this device.</p></div>
            </div>
            <button type="button" class="secondary-button" @click="revokeOtherSessions"><LogOut :size="17" /> Sign out other devices</button>
          </section>
        </template>

        <template v-else>
          <section class="settings-card">
            <div class="section-heading">
              <Palette :size="21" />
              <div>
                <h3>Personal appearance and accessibility</h3>
                <p>These preferences belong only to your account.</p>
              </div>
            </div>

            <div class="form-grid">
              <label class="field">
                <span>Theme</span>
                <select v-model="personal.theme">
                  <option value="light">Light</option>
                  <option value="dark">Dark</option>
                  <option value="system">Use device setting</option>
                </select>
              </label>

              <label class="field">
                <span>Language</span>
                <select v-model="personal.language">
                  <option value="en">English</option>
                  <option value="fil">Filipino</option>
                </select>
              </label>
            </div>

            <SettingsToggle
              v-model="personal.larger_text"
              label="Larger text"
              description="Increase the interface base text size."
            />
            <SettingsToggle
              v-model="personal.reduced_motion"
              label="Reduce animation"
              description="Minimize transitions and moving interface effects."
            />
            <SettingsToggle
              v-model="personal.compact_layout"
              label="Compact layout"
              description="Use tighter spacing in supported pages."
            />
          </section>

          <section v-if="isOperationalUser" class="settings-card">
            <div class="section-heading">
              <Bell :size="21" />
              <div>
                <h3>Operational preferences</h3>
                <p>
                  Control assignment alerts and the way incident lists are
                  displayed.
                </p>
              </div>
            </div>

            <SettingsToggle
              v-model="personal.assignment_notifications"
              label="New assignment alerts"
              description="Notify me when I am assigned to an incident."
            />
            <SettingsToggle
              v-model="personal.escalation_notifications"
              label="Incident escalation alerts"
              description="Notify me when an assigned incident becomes more urgent."
            />
            <SettingsToggle
              v-model="personal.status_reminder_notifications"
              label="Status update reminders"
              description="Remind me to update an active assignment."
            />
            <SettingsToggle
              v-model="personal.critical_alert_sound"
              label="Critical alert sound"
              description="Play an alert sound for critical operational notices."
            />
            <SettingsToggle
              v-model="personal.show_assigned_incidents_first"
              label="Show my assigned incidents first"
              description="Prioritize assigned incidents when the backend incident module is connected."
            />

            <div class="form-grid">
              <label class="field">
                <span>Default incident sorting</span>
                <select v-model="personal.default_incident_sort">
                  <option value="priority">Priority first</option>
                  <option value="newest">Newest first</option>
                  <option value="oldest">Oldest first</option>
                </select>
              </label>

              <label class="field">
                <span>Default map view</span>
                <select v-model="personal.default_map_view">
                  <option value="street">Street map</option>
                  <option value="terrain">Terrain map</option>
                </select>
              </label>
            </div>
          </section>

          <section v-if="isBfpAdministrator" class="settings-card">
            <div class="section-heading">
              <Radio :size="21" />
              <div>
                <h3>Jurisdiction operational defaults</h3>
                <p>
                  These values will be used by verified alerts and incident
                  workflows once those modules are connected.
                </p>
              </div>
            </div>

            <div class="form-grid">
              <label class="field">
                <span>Default nearby-alert radius</span>
                <select v-model.number="operational.default_alert_radius_m">
                  <option :value="500">500 meters</option>
                  <option :value="1000">1 kilometer</option>
                  <option :value="3000">3 kilometers</option>
                  <option :value="5000">5 kilometers</option>
                </select>
              </label>

              <label class="field">
                <span>Verification reminder</span>
                <div class="number-with-unit">
                  <input
                    v-model.number="operational.verification_reminder_minutes"
                    type="number"
                    min="1"
                    max="240"
                  />
                  <span>minutes</span>
                </div>
              </label>

              <label class="field">
                <span>Assignment reminder</span>
                <div class="number-with-unit">
                  <input
                    v-model.number="operational.assignment_reminder_minutes"
                    type="number"
                    min="1"
                    max="240"
                  />
                  <span>minutes</span>
                </div>
              </label>

              <label class="field">
                <span>Operational contact email</span>
                <input
                  v-model.trim="operational.operational_contact_email"
                  type="email"
                  placeholder="station@example.gov.ph"
                />
              </label>

              <label class="field">
                <span>Operational contact phone</span>
                <input
                  v-model.trim="operational.operational_contact_phone"
                  type="tel"
                  placeholder="+63..."
                />
              </label>
            </div>

            <SettingsToggle
              v-model="operational.public_alert_requires_manual_approval"
              label="Require manual approval for public nearby alerts"
              description="Prevents an unverified citizen report from automatically warning nearby users."
            />

            <fieldset class="checkbox-group">
              <legend>
                Incident statuses allowed to trigger public alerts
              </legend>
              <label v-for="status in publicStatuses" :key="status.value">
                <input
                  v-model="operational.public_alert_statuses"
                  type="checkbox"
                  :value="status.value"
                />
                {{ status.label }}
              </label>
            </fieldset>
          </section>

          <section v-if="isSystemAdministrator" class="settings-card">
            <div class="section-heading">
              <ServerCog :size="21" />
              <div>
                <h3>Global system settings</h3>
                <p>
                  Technical settings that apply across the BFP-Alert platform.
                </p>
              </div>
            </div>

            <div class="form-grid">
              <label class="field">
                <span>Application title</span>
                <input
                  v-model.trim="system.app_title"
                  type="text"
                  maxlength="100"
                />
              </label>

              <label class="field">
                <span>Default language</span>
                <select v-model="system.default_language">
                  <option value="en">English</option>
                  <option value="fil">Filipino</option>
                </select>
              </label>

              <label class="field">
                <span>Support email</span>
                <input v-model.trim="system.support_email" type="email" />
              </label>

              <label class="field">
                <span>Support phone</span>
                <input v-model.trim="system.support_phone" type="tel" />
              </label>

              <label class="field">
                <span>Browser inactivity timeout</span>
                <div class="number-with-unit">
                  <input
                    v-model.number="system.session_timeout_minutes"
                    type="number"
                    min="5"
                    max="480"
                  />
                  <span>minutes</span>
                </div>
              </label>

              <label class="field">
                <span>Login-log retention</span>
                <div class="number-with-unit">
                  <input
                    v-model.number="system.login_log_retention_days"
                    type="number"
                    min="30"
                    max="730"
                  />
                  <span>days</span>
                </div>
              </label>

              <label class="field">
                <span>Audit-log retention</span>
                <div class="number-with-unit">
                  <input
                    v-model.number="system.audit_log_retention_days"
                    type="number"
                    min="90"
                    max="2555"
                  />
                  <span>days</span>
                </div>
              </label>

              <label class="field">
                <span>Account deletion delay</span>
                <div class="number-with-unit">
                  <input
                    v-model.number="system.account_deletion_delay_days"
                    type="number"
                    min="7"
                    max="90"
                  />
                  <span>days</span>
                </div>
              </label>
            </div>

            <SettingsToggle
              v-model="system.allow_public_registration"
              label="Allow public citizen registration"
              description="When disabled, the Laravel registration endpoint rejects new public registrations."
            />
          </section>

          <section v-if="isSystemAdministrator" class="settings-card">
            <div class="section-heading">
              <Wrench :size="21" />
              <div>
                <h3>Integration status</h3>
                <p>
                  Configuration status only. Secret keys are never displayed
                  here.
                </p>
              </div>
            </div>

            <div class="integration-grid">
              <div
                v-for="item in integrationEntries"
                :key="item.key"
                class="integration-item"
              >
                <div>
                  <strong>{{ item.label }}</strong>
                  <p>{{ item.description }}</p>
                </div>
                <span
                  :class="[
                    'status-pill',
                    item.enabled ? 'enabled' : 'disabled',
                  ]"
                >
                  {{ item.enabled ? "Configured" : "Not configured" }}
                </span>
              </div>
            </div>
          </section>

          <section class="settings-card">
            <div class="section-heading">
              <ShieldCheck :size="21" />
              <div>
                <h3>Session security</h3>
                <p>
                  Remove other active Sanctum tokens without signing out this
                  device.
                </p>
              </div>
            </div>

            <button
              type="button"
              class="secondary-button"
              @click="revokeOtherSessions"
            >
              <LogOut :size="17" />
              Sign out other devices
            </button>
          </section>
        </template>
      </main>

      <ConfirmationModal
        v-model="confirm.open"
        :title="confirm.title"
        :description="confirm.description"
        :variant="confirm.variant"
        :confirm-text="confirm.confirmText"
        :close-on-confirm="false"
        :loading="confirm.loading"
        @confirm="performPendingAction"
      />

      <NotificationModal
        v-model="notification.open"
        :variant="notification.variant"
        :title="notification.title"
        :message="notification.message"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  Bell,
  CircleCheck,
  LogOut,
  Palette,
  Radio,
  RotateCcw,
  Save,
  ServerCog,
  ShieldCheck,
  TriangleAlert,
  Wrench,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import SettingsToggle from "../components/SettingsToggle.vue";
import { OPERATIONAL_ROLES, ROLES } from "../constants/roles";
import { useAuth } from "../composables/useAuth";
import { useTheme } from "../composables/useTheme";
import {
  fetchMySettings,
  fetchOperationalSettings,
  fetchSystemSettings,
  resetMySettings,
  resetOperationalSettings,
  resetSystemSettings,
  signOutOtherDevices,
  updateMySettings,
  updateOperationalSettings,
  updateSystemSettings,
} from "../services/settings";

const { userRole, userRoleLabel } = useAuth();
const { theme, toggleTheme, applyPreferences } = useTheme();

const isOperationalUser = computed(() =>
  OPERATIONAL_ROLES.includes(userRole.value),
);
const isBfpAdministrator = computed(
  () => userRole.value === ROLES.BFP_ADMINISTRATOR,
);
const isSystemAdministrator = computed(
  () => userRole.value === ROLES.SYSTEM_ADMINISTRATOR,
);

const pageTitle = computed(() => {
  if (isSystemAdministrator.value) return "System Settings";
  if (isBfpAdministrator.value) return "BFP Administration Settings";
  return "BFP Personnel Settings";
});

const roleDescription = computed(() => {
  if (isSystemAdministrator.value) {
    return "Manage global platform configuration and review integration readiness.";
  }

  if (isBfpAdministrator.value) {
    return "Manage your preferences and jurisdiction-wide operational defaults.";
  }

  return "Manage personal operational alerts, display preferences, and session security.";
});

const personal = reactive({
  theme: "light",
  language: "en",
  larger_text: false,
  reduced_motion: false,
  compact_layout: false,
  email_notifications: true,
  announcement_notifications: true,
  safety_reminders: true,
  assignment_notifications: true,
  escalation_notifications: true,
  status_reminder_notifications: true,
  critical_alert_sound: true,
  show_assigned_incidents_first: true,
  default_incident_sort: "priority",
  default_map_view: "street",
});

const operational = reactive({
  default_alert_radius_m: 1000,
  public_alert_requires_manual_approval: true,
  public_alert_statuses: ["verified", "responding"],
  verification_reminder_minutes: 5,
  assignment_reminder_minutes: 5,
  operational_contact_email: "",
  operational_contact_phone: "",
  default_map_latitude: 13.3233,
  default_map_longitude: 121.3028,
});

const system = reactive({
  app_title: "BFP-Alert",
  support_email: "",
  support_phone: "",
  default_language: "en",
  session_timeout_minutes: 30,
  allow_public_registration: true,
  login_log_retention_days: 180,
  audit_log_retention_days: 365,
  account_deletion_delay_days: 30,
});

const integrations = reactive({});
const loading = ref(true);
const saving = ref(false);
const notification = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const confirm = reactive({
  open: false,
  title: "",
  description: "",
  variant: "warning",
  confirmText: "Confirm",
  loading: false,
  requireText: "",
  caseSensitive: false,
  inputLabel: "Confirmation text",
  inputPlaceholder: "",
});

const pendingAction = ref("");

const publicStatuses = [
  { value: "verified", label: "Verified" },
  { value: "responding", label: "Responding" },
  { value: "contained", label: "Contained" },
];

const integrationEntries = computed(() => [
  {
    key: "gemini",
    label: "Gemini chatbot",
    description: "AI responses for normal fire-safety questions.",
    enabled: Boolean(integrations.gemini_configured),
  },
  {
    key: "firebase",
    label: "Firebase Cloud Messaging",
    description: "Browser and mobile push notification delivery.",
    enabled: Boolean(integrations.firebase_configured),
  },
  {
    key: "sms",
    label: "SMS provider",
    description: "Urgent text-message delivery.",
    enabled: Boolean(integrations.sms_configured),
  },
  {
    key: "email",
    label: "Email delivery",
    description: "Server mail transport for email notifications.",
    enabled: Boolean(integrations.email_delivery_available),
  },
  {
    key: "map",
    label: "OpenStreetMap / Leaflet",
    description: "Map rendering for incident and station views.",
    enabled: Boolean(integrations.map_service_configured),
  },
]);

function showNotification({ variant = "info", title = "", message = "" }) {
  notification.variant = variant;
  notification.title = title;
  notification.message = message;
  notification.open = true;
}

async function loadAll() {
  loading.value = true;

  try {
    const personalData = await fetchMySettings();
    Object.assign(personal, personalData.settings ?? {});
    applyPreferences(personal);

    if (isBfpAdministrator.value) {
      const operationalData = await fetchOperationalSettings();
      Object.assign(operational, operationalData.settings ?? {});
    }

    if (isSystemAdministrator.value) {
      const systemData = await fetchSystemSettings();
      Object.assign(system, systemData.settings ?? {});
      Object.assign(integrations, systemData.integrations ?? {});
      if (system.app_title) document.title = system.app_title;
    }
  } catch (error) {
    showNotification({
      variant: "error",
      title: "Unable to load settings",
      message: error.response?.data?.message || "Unable to load settings.",
    });
  } finally {
    loading.value = false;
  }
}

async function saveAll() {
  saving.value = true;

  try {
    const personalData = await updateMySettings({ ...personal });
    Object.assign(personal, personalData.settings ?? {});
    applyPreferences(personal);

    if (isBfpAdministrator.value) {
      const operationalData = await updateOperationalSettings({
        ...operational,
      });
      Object.assign(operational, operationalData.settings ?? {});
    }

    if (isSystemAdministrator.value) {
      const systemData = await updateSystemSettings({ ...system });
      Object.assign(system, systemData.settings ?? {});
      Object.assign(integrations, systemData.integrations ?? {});
      document.title = system.app_title || "BFP-Alert";
    }

    showNotification({
      variant: "success",
      title: "Settings saved",
      message: "Settings saved successfully.",
    });
  } catch (error) {
    const errors = error.response?.data?.errors;
    const firstValidationError = errors
      ? Object.values(errors).flat()[0]
      : null;

    showNotification({
      variant: "error",
      title: "Unable to save settings",
      message:
        firstValidationError ||
        error.response?.data?.message ||
        "Unable to save settings.",
    });
  } finally {
    saving.value = false;
  }
}

async function resetAll() {
  openConfirmation("reset");
}

async function revokeOtherSessions() {
  openConfirmation("revoke");
}

async function performPendingAction({ close }) {
  if (!pendingAction.value) return;

  confirm.loading = true;

  try {
    if (pendingAction.value === "reset") {
      const personalData = await resetMySettings();
      Object.assign(personal, personalData.settings ?? {});
      applyPreferences(personal);

      if (isBfpAdministrator.value) {
        const operationalData = await resetOperationalSettings();
        Object.assign(operational, operationalData.settings ?? {});
      }

      if (isSystemAdministrator.value) {
        const systemData = await resetSystemSettings();
        Object.assign(system, systemData.settings ?? {});
        Object.assign(integrations, systemData.integrations ?? {});
      }

      close();
      showNotification({
        variant: "success",
        title: "Settings reset",
        message: "The selected settings were reset successfully.",
      });
    } else if (pendingAction.value === "revoke") {
      const data = await signOutOtherDevices();
      close();
      showNotification({
        variant: "success",
        title: "Signed out other devices",
        message: data.message || "All other devices were signed out.",
      });
    }
  } catch (error) {
    showNotification({
      variant: "error",
      title: "Action failed",
      message:
        error.response?.data?.message ||
        "Unable to complete the action. Please try again.",
    });
  } finally {
    confirm.loading = false;
    pendingAction.value = "";
  }
}

function openConfirmation(action) {
  pendingAction.value = action;
  confirm.open = true;
  confirm.loading = false;

  if (action === "reset") {
    confirm.title = "Reset settings";
    confirm.description =
      "Reset the settings available to your role. Your account data itself will remain intact.";
    confirm.variant = "warning";
    confirm.confirmText = "Reset settings";
    confirm.requireText = "";
  } else if (action === "revoke") {
    confirm.title = "Sign out other devices";
    confirm.description =
      "This will sign out all other devices using this account. Your current session will remain active.";
    confirm.variant = "warning";
    confirm.confirmText = "Sign out other devices";
    confirm.requireText = "";
  }
}

onMounted(loadAll);
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.page-content {
  width: min(1000px, 100%);
  margin: 0 auto;
  padding: 2rem;
}

.role-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.25rem;
  margin-bottom: 1rem;
  border: 1px solid rgba(255, 68, 68, 0.25);
  border-radius: 16px;
  background: rgba(255, 68, 68, 0.06);
  color: var(--text-primary);
}

.eyebrow {
  color: #ff4444;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.role-banner h2 {
  margin: 0.25rem 0;
  font-size: 1.25rem;
}

.role-banner p {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.88rem;
}

.action-btn,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.58rem 0.8rem;
  border-radius: 10px;
  font-weight: 700;
  cursor: pointer;
}

.action-btn.primary {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: white;
}

.action-btn.secondary,
.secondary-button {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.action-btn:disabled {
  cursor: not-allowed;
  opacity: 0.65;
}

.notice {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.8rem 1rem;
  margin-bottom: 1rem;
  border-radius: 12px;
  font-weight: 600;
}

.notice.success {
  background: rgba(34, 197, 94, 0.12);
  color: #15803d;
}

.notice.error {
  background: rgba(245, 158, 11, 0.14);
  color: #92400e;
}

.loading-card {
  display: grid;
  place-items: center;
  min-height: 280px;
  color: var(--text-secondary);
}

.spin {
  animation: spin 0.8s linear infinite;
}

.settings-card {
  padding: 1.4rem;
  margin-bottom: 1rem;
  border: 1px solid var(--border-light);
  border-radius: 18px;
  background: var(--bg-secondary);
}

.section-heading {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding-bottom: 1rem;
  margin-bottom: 0.3rem;
  border-bottom: 1px solid var(--border-light);
  color: #ff4444;
}

.section-heading h3 {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.05rem;
}

.section-heading p,
.toggle-row p,
.integration-item p {
  margin: 0.3rem 0 0;
  color: var(--text-secondary);
  font-size: 0.83rem;
  line-height: 1.5;
}

.toggle-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 0;
  border-bottom: 1px solid var(--border-light);
}

.toggle-row strong {
  color: var(--text-primary);
  font-size: 0.92rem;
}

.switch {
  position: relative;
  width: 48px;
  height: 26px;
  flex-shrink: 0;
}

.switch input {
  width: 0;
  height: 0;
  opacity: 0;
}

.slider {
  position: absolute;
  inset: 0;
  border-radius: 999px;
  background: var(--border-light);
  cursor: pointer;
  transition: 0.2s;
}

.slider::before {
  position: absolute;
  content: "";
  width: 20px;
  height: 20px;
  left: 3px;
  bottom: 3px;
  border-radius: 50%;
  background: white;
  transition: 0.2s;
}

.switch input:checked + .slider {
  background: #ff4444;
}

.switch input:checked + .slider::before {
  transform: translateX(22px);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
  padding: 1rem 0;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.field > span,
.checkbox-group legend {
  color: var(--text-primary);
  font-size: 0.82rem;
  font-weight: 700;
}

.field input,
.field select {
  width: 100%;
  box-sizing: border-box;
  padding: 0.72rem 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
}

.number-with-unit {
  display: flex;
  align-items: center;
  border: 1px solid var(--border-light);
  border-radius: 10px;
  background: var(--bg-primary);
  overflow: hidden;
}

.number-with-unit input {
  border: 0;
  border-radius: 0;
}

.number-with-unit span {
  padding: 0 0.75rem;
  color: var(--text-secondary);
  font-size: 0.78rem;
}

.checkbox-group {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8rem;
  padding: 1rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
}

.checkbox-group label {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  color: var(--text-secondary);
  font-size: 0.84rem;
}

.integration-grid {
  display: grid;
  gap: 0.7rem;
  margin-top: 1rem;
}

.integration-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  background: var(--bg-primary);
}

.status-pill {
  flex-shrink: 0;
  padding: 0.32rem 0.55rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
}

.status-pill.enabled {
  background: rgba(34, 197, 94, 0.12);
  color: #15803d;
}

.status-pill.disabled {
  background: rgba(100, 116, 139, 0.12);
  color: var(--text-secondary);
}

.secondary-button {
  margin-top: 1rem;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 700px) {
  .page-content {
    padding: 1rem;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .integration-item,
  .toggle-row {
    align-items: flex-start;
  }
}

/* Exact-element settings skeletons. Headings and labels stay visible while only
   server-backed values/controls are unresolved. */
.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 7px;
  background: var(--bg-tertiary);
}
.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.16), transparent);
  animation: settings-shimmer 1.2s infinite;
}
.control-skeleton { width: 100%; height: 42px; border-radius: 9px; }
.setting-skeleton-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 0; border-top: 1px solid var(--border-light); }
.setting-skeleton-row > div { min-width: 0; flex: 1; }
.setting-skeleton-row strong { display: block; color: var(--text-primary); font-size: .86rem; }
.description-skeleton { width: min(430px, 75%); height: 9px; margin-top: .38rem; }
.toggle-skeleton { width: 44px; height: 24px; flex-shrink: 0; border-radius: 999px; }
.skeleton-form-gap { margin-top: .7rem; }
.checkbox-skeleton-group { display: flex; gap: .55rem; flex-wrap: wrap; padding-top: .8rem; border-top: 1px solid var(--border-light); }
.checkbox-skeleton-group strong { width: 100%; font-size: .82rem; }
.checkbox-skeleton { width: 95px; height: 25px; border-radius: 8px; }
.integration-name-skeleton { width: 145px; height: 12px; }
.integration-copy-skeleton { width: min(260px, 60vw); height: 9px; margin-top: .35rem; }
.status-skeleton { width: 92px; height: 25px; border-radius: 999px; }
@keyframes settings-shimmer { to { transform: translateX(100%); } }

</style>
