<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Settings"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="settings-container">
          <div class="settings-card">
            <h2>Notification Settings</h2>
            <div class="settings-group">
              <div class="setting-item">
                <label>
                  <input
                    v-model="settings.emailNotifications"
                    type="checkbox"
                    class="checkbox"
                  />
                  <span>Email Notifications</span>
                </label>
                <p class="setting-description">Receive updates via email</p>
              </div>
              <div class="setting-item">
                <label>
                  <input
                    v-model="settings.pushNotifications"
                    type="checkbox"
                    class="checkbox"
                  />
                  <span>Push Notifications</span>
                </label>
                <p class="setting-description">Receive in-app notifications</p>
              </div>
              <div class="setting-item">
                <label>
                  <input
                    v-model="settings.smsNotifications"
                    type="checkbox"
                    class="checkbox"
                  />
                  <span>SMS Notifications</span>
                </label>
                <p class="setting-description">Receive urgent alerts via SMS</p>
              </div>
            </div>
          </div>

          <div class="settings-card">
            <h2>Privacy Settings</h2>
            <div class="settings-group">
              <div class="setting-item">
                <label>
                  <input
                    v-model="settings.shareLocation"
                    type="checkbox"
                    class="checkbox"
                  />
                  <span>Share Location for Nearby Incidents</span>
                </label>
                <p class="setting-description">
                  Allow sharing location with responders
                </p>
              </div>
              <div class="setting-item">
                <label>
                  <input
                    v-model="settings.publicProfile"
                    type="checkbox"
                    class="checkbox"
                  />
                  <span>Public Profile</span>
                </label>
                <p class="setting-description">
                  Make your profile visible to other users
                </p>
              </div>
            </div>
          </div>

          <div class="settings-card danger">
            <h2>Danger Zone</h2>
            <button class="danger-btn" @click="deleteAccount">
              Delete Account
            </button>
            <p class="danger-description">
              This action cannot be undone. All your data will be permanently
              deleted.
            </p>
          </div>

          <button class="save-btn" @click="saveSettings">Save Settings</button>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";

const theme = ref("light");
const settings = ref({
  emailNotifications: true,
  pushNotifications: true,
  smsNotifications: false,
  shareLocation: true,
  publicProfile: false,
});

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const saveSettings = () => {
  console.log("Settings saved:", settings.value);
  alert("Settings saved successfully!");
};

const deleteAccount = () => {
  if (confirm("Are you sure? This action cannot be undone.")) {
    alert(
      "Account deletion requested. This will be processed within 48 hours.",
    );
  }
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
});
</script>

<style scoped>
.citizen-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.page-content {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

.settings-container {
  max-width: 600px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.settings-card {
  padding: 1.5rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
}

.settings-card.danger {
  border-color: rgba(255, 68, 68, 0.3);
  background-color: rgba(255, 68, 68, 0.05);
}

.settings-card h2 {
  margin: 0 0 1.5rem 0;
  font-size: 1.2rem;
  color: var(--text-primary);
  font-weight: 700;
}

.settings-group {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.setting-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.setting-item label {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-weight: 600;
  color: var(--text-primary);
  cursor: pointer;
}

.checkbox {
  width: 18px;
  height: 18px;
  cursor: pointer;
  accent-color: #ff4444;
}

.setting-description {
  margin: 0 0 0 2.25rem;
  font-size: 0.9rem;
  color: var(--text-secondary);
}

.danger-btn {
  padding: 0.75rem 1.5rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.95rem;
  transition: all 0.2s ease;
  margin-bottom: 0.75rem;
}

.danger-btn:hover {
  background-color: #ff2222;
}

.danger-description {
  margin: 0;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.save-btn {
  padding: 0.85rem 1.5rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  font-size: 1rem;
  transition: all 0.2s ease;
}

.save-btn:hover {
  background-color: #ff2222;
  box-shadow: 0 4px 12px rgba(255, 68, 68, 0.3);
  transform: translateY(-2px);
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
    min-width: 100%;
  }

  .header-left h1 {
    font-size: 1.3rem;
  }

  .menu-btn {
    display: flex;
  }

  .page-content {
    padding: 1rem;
  }

  .settings-container {
    gap: 1rem;
  }

  .settings-card {
    padding: 1rem;
  }

  .settings-card h2 {
    font-size: 1.1rem;
    margin-bottom: 1rem;
  }
}

@media (max-width: 480px) {
  .page-header-bar {
    padding: 0.75rem;
  }

  .header-left h1 {
    font-size: 1rem;
  }

  .menu-btn {
    padding: 0.4rem;
  }

  .page-content {
    padding: 0.75rem;
  }

  .settings-container {
    gap: 0.75rem;
  }

  .settings-card {
    padding: 0.75rem;
  }

  .settings-card h2 {
    font-size: 1rem;
    margin-bottom: 0.75rem;
  }

  .setting-item label {
    font-size: 0.95rem;
  }

  .setting-description {
    font-size: 0.85rem;
    margin-left: 2rem;
  }

  .danger-btn {
    width: 100%;
    padding: 0.65rem 1rem;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
  }

  .save-btn {
    width: 100%;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
  }
}
</style>
