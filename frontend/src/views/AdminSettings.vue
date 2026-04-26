<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Settings"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <!-- Content -->
      <div class="page-content">
        <div class="settings-container">
          <!-- General Settings -->
          <div class="settings-section">
            <h3>General Settings</h3>

            <div class="setting-item">
              <div class="setting-label">
                <p class="label">Application Title</p>
                <p class="description">Name of the application</p>
              </div>
              <input
                type="text"
                v-model="settings.appTitle"
                class="input-field"
              />
            </div>

            <div class="setting-item">
              <div class="setting-label">
                <p class="label">Support Email</p>
                <p class="description">Email for user support</p>
              </div>
              <input
                type="email"
                v-model="settings.supportEmail"
                class="input-field"
              />
            </div>

            <div class="setting-item">
              <div class="setting-label">
                <p class="label">Support Phone</p>
                <p class="description">Phone number for support</p>
              </div>
              <input
                type="tel"
                v-model="settings.supportPhone"
                class="input-field"
              />
            </div>
          </div>

          <!-- Notification Settings -->
          <div class="settings-section">
            <h3>Notification Settings</h3>

            <div class="toggle-item">
              <div class="toggle-label">
                <p class="label">Email Notifications</p>
                <p class="description">Send email alerts for incidents</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" v-model="settings.emailNotifications" />
                <span></span>
              </label>
            </div>

            <div class="toggle-item">
              <div class="toggle-label">
                <p class="label">SMS Notifications</p>
                <p class="description">Send SMS alerts for incidents</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" v-model="settings.smsNotifications" />
                <span></span>
              </label>
            </div>

            <div class="toggle-item">
              <div class="toggle-label">
                <p class="label">Push Notifications</p>
                <p class="description">Send push notifications</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" v-model="settings.pushNotifications" />
                <span></span>
              </label>
            </div>
          </div>

          <!-- Security Settings -->
          <div class="settings-section">
            <h3>Security Settings</h3>

            <div class="setting-item">
              <div class="setting-label">
                <p class="label">Session Timeout (minutes)</p>
                <p class="description">Auto logout after inactivity</p>
              </div>
              <input
                type="number"
                v-model="settings.sessionTimeout"
                class="input-field"
              />
            </div>

            <div class="toggle-item">
              <div class="toggle-label">
                <p class="label">Two-Factor Authentication</p>
                <p class="description">Require 2FA for all users</p>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" v-model="settings.twoFactorAuth" />
                <span></span>
              </label>
            </div>
          </div>

          <!-- Save Button -->
          <div class="settings-actions">
            <button class="btn btn-primary" @click="saveSettings">
              <Save size="18" />
              Save Settings
            </button>
            <button class="btn btn-secondary" @click="resetSettings">
              <RotateCcw size="18" />
              Reset to Default
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Save, RotateCcw } from "lucide-vue-next";

const theme = ref("light");
const settings = ref({
  appTitle: "BFP Alert",
  supportEmail: "support@bfp-alert.local",
  supportPhone: "+63 2 1234 5678",
  emailNotifications: true,
  smsNotifications: true,
  pushNotifications: true,
  sessionTimeout: 30,
  twoFactorAuth: false,
});

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const saveSettings = () => {
  // TODO: Implement settings save API call
  alert("Settings saved! (This would save in production)");
};

const resetSettings = () => {
  if (confirm("Reset all settings to default? This action cannot be undone.")) {
    // TODO: Implement settings reset
    alert("Settings reset! (This would reset in production)");
  }
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-left h1 {
  margin: 0;
  font-size: 1.75rem;
  color: var(--text-primary);
  font-weight: 700;
}

.menu-btn {
  display: none;
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  padding: 0.5rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  justify-content: center;
  align-items: center;
}

.menu-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.theme-toggle-btn {
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  padding: 0.5rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.theme-toggle-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

.page-content {
  flex: 1;
  padding: 2rem;
}

.settings-container {
  max-width: 700px;
  margin: 0 auto;
}

.settings-section {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 2rem;
  margin-bottom: 2rem;
}

.settings-section h3 {
  margin: 0 0 1.5rem 0;
  color: var(--text-primary);
  font-size: 1.2rem;
  border-bottom: 2px solid var(--border-light);
  padding-bottom: 0.75rem;
}

.setting-item {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
  align-items: center;
  margin-bottom: 1.5rem;
}

.setting-item:last-child {
  margin-bottom: 0;
}

.setting-label {
  display: flex;
  flex-direction: column;
}

.setting-label .label {
  margin: 0;
  color: var(--text-primary);
  font-weight: 600;
  font-size: 0.95rem;
}

.setting-label .description {
  margin: 0.25rem 0 0 0;
  color: var(--text-secondary);
  font-size: 0.85rem;
}

.input-field {
  padding: 0.75rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.9rem;
  width: 100%;
  box-sizing: border-box;
}

.input-field:focus {
  outline: none;
  border-color: #ff4444;
  box-shadow: 0 0 0 2px rgba(255, 68, 68, 0.1);
}

.toggle-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background-color: var(--bg-primary);
  border-radius: 6px;
  margin-bottom: 1rem;
}

.toggle-item:last-child {
  margin-bottom: 0;
}

.toggle-label {
  flex: 1;
}

.toggle-label .label {
  margin: 0;
  color: var(--text-primary);
  font-weight: 600;
  font-size: 0.95rem;
}

.toggle-label .description {
  margin: 0.25rem 0 0 0;
  color: var(--text-secondary);
  font-size: 0.85rem;
}

.toggle-switch {
  position: relative;
  display: inline-block;
  width: 50px;
  height: 26px;
}

.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.toggle-switch span {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: var(--border-light);
  border-radius: 26px;
  transition: 0.3s;
}

.toggle-switch span:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: 0.3s;
}

.toggle-switch input:checked + span {
  background-color: #ff4444;
}

.toggle-switch input:checked + span:before {
  transform: translateX(24px);
}

.settings-actions {
  display: flex;
  gap: 1rem;
  margin-top: 2rem;
}

.btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
  font-size: 0.9rem;
}

.btn-primary {
  background-color: #ff4444;
  color: white;
  flex: 1;
}

.btn-primary:hover {
  background-color: #ff2222;
  transform: translateY(-1px);
}

.btn-secondary {
  background-color: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  flex: 1;
}

.btn-secondary:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

@media (max-width: 768px) {
  .page-header-bar {
    flex-direction: row;
    gap: 0.5rem;
    padding: 1rem 1.5rem;
    flex-wrap: wrap;
  }

  .header-left {
    flex: 1;
  }

  .header-left h1 {
    font-size: 1.3rem;
  }

  .menu-btn {
    display: flex;
  }

  .header-right {
    gap: 0.5rem;
  }

  .page-content {
    padding: 1rem;
  }

  .settings-container {
    max-width: 100%;
  }

  .settings-section {
    padding: 1rem;
    margin-bottom: 1rem;
  }

  .settings-section h3 {
    font-size: 1.1rem;
    margin-bottom: 1rem;
  }

  .setting-item {
    grid-template-columns: 1fr;
    gap: 1rem;
  }

  .setting-label .label {
    font-size: 0.9rem;
  }

  .setting-label .description {
    font-size: 0.8rem;
  }

  .input-field {
    font-size: 0.9rem;
    padding: 0.6rem 0.8rem;
  }

  .toggle-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
    padding: 0.75rem;
  }

  .toggle-label .label {
    font-size: 0.9rem;
  }

  .toggle-label .description {
    font-size: 0.8rem;
  }

  .settings-actions {
    flex-direction: column;
    gap: 0.75rem;
  }

  .btn {
    width: 100%;
    font-size: 0.9rem;
    padding: 0.6rem 1.2rem;
  }
}

@media (max-width: 480px) {
  .page-header-bar {
    padding: 0.75rem 1rem;
  }

  .header-left h1 {
    font-size: 1.1rem;
  }

  .page-content {
    padding: 0.75rem;
  }

  .settings-section {
    padding: 0.75rem;
  }

  .settings-section h3 {
    font-size: 1rem;
  }

  .toggle-item {
    padding: 0.5rem;
  }

  .btn {
    font-size: 0.8rem;
    padding: 0.5rem 1rem;
  }
}
</style>
