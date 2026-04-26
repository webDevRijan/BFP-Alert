<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Profile"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <!-- Content -->
      <div class="page-content">
        <div class="profile-container">
          <!-- Profile Header -->
          <div class="profile-header">
            <div class="avatar">
              <User size="64" />
            </div>
            <div class="profile-info">
              <h2>Admin User</h2>
              <p class="role">Administrator</p>
              <p class="email">admin@bfp-alert.local</p>
            </div>
          </div>

          <!-- Profile Form -->
          <div class="profile-form">
            <h3>Personal Information</h3>

            <div class="form-group">
              <label>Full Name</label>
              <input
                type="text"
                v-model="profile.fullName"
                class="input-field"
              />
            </div>

            <div class="form-group">
              <label>Email</label>
              <input type="email" v-model="profile.email" class="input-field" />
            </div>

            <div class="form-group">
              <label>Phone Number</label>
              <input type="tel" v-model="profile.phone" class="input-field" />
            </div>

            <div class="form-group">
              <label>Department</label>
              <input
                type="text"
                v-model="profile.department"
                class="input-field"
              />
            </div>

            <h3 style="margin-top: 2rem">Change Password</h3>

            <!-- Current Password -->
            <div class="form-group password-group">
              <label>Current Password</label>
              <div class="password-input-wrap">
                <input
                  v-model="passwordForm.currentPassword"
                  :type="showCurrent ? 'text' : 'password'"
                  class="input-field"
                  placeholder="Enter current password"
                />
                <button
                  type="button"
                  class="eye-btn"
                  @click="toggleShowCurrent"
                >
                  <component :is="showCurrent ? EyeOff : Eye" />
                </button>
              </div>
            </div>

            <!-- New Password -->
            <div class="form-group password-group">
              <label>New Password</label>
              <div class="password-input-wrap">
                <input
                  v-model="passwordForm.newPassword"
                  :type="showNew ? 'text' : 'password'"
                  class="input-field"
                  placeholder="Enter new password"
                />
                <button type="button" class="eye-btn" @click="toggleShowNew">
                  <component :is="showNew ? EyeOff : Eye" />
                </button>
              </div>
            </div>

            <!-- Confirm Password -->
            <div class="form-group password-group">
              <label>Confirm Password</label>
              <div class="password-input-wrap">
                <input
                  v-model="passwordForm.confirmPassword"
                  :type="showConfirm ? 'text' : 'password'"
                  class="input-field"
                  placeholder="Confirm new password"
                />
                <button
                  type="button"
                  class="eye-btn"
                  @click="toggleShowConfirm"
                >
                  <component :is="showConfirm ? EyeOff : Eye" />
                </button>
              </div>
            </div>

            <div class="form-actions">
              <button class="btn btn-primary" @click="saveProfile">
                <Save size="18" />
                Save Changes
              </button>
              <button class="btn btn-secondary" @click="resetForm">
                <X size="18" />
                Cancel
              </button>
            </div>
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
import { User, Save, X, Eye, EyeOff } from "lucide-vue-next";

const theme = ref("light");
const profile = ref({
  fullName: "Admin User",
  email: "admin@bfp-alert.local",
  phone: "+63 2 1234 5678",
  department: "Administration",
});

// password state for admin
const passwordForm = ref({
  currentPassword: "",
  newPassword: "",
  confirmPassword: "",
});

const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);

const toggleShowCurrent = () => (showCurrent.value = !showCurrent.value);
const toggleShowNew = () => (showNew.value = !showNew.value);
const toggleShowConfirm = () => (showConfirm.value = !showConfirm.value);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const saveProfile = () => {
  // TODO: Implement profile + password update API call
  // passwordForm.value has currentPassword, newPassword, confirmPassword
  alert("Profile updated! (This would save in production)");
};

const resetForm = () => {
  // Reset password fields
  passwordForm.value = {
    currentPassword: "",
    newPassword: "",
    confirmPassword: "",
  };
  // Optionally reset profile fields to original if you store originals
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

.profile-container {
  max-width: 600px;
  margin: 0 auto;
}

.profile-header {
  display: flex;
  align-items: center;
  gap: 2rem;
  padding: 2rem;
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  margin-bottom: 2rem;
}

.avatar {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100px;
  height: 100px;
  background-color: var(--bg-primary);
  border-radius: 50%;
  color: #ff4444;
  flex-shrink: 0;
}

.profile-info h2 {
  margin: 0 0 0.5rem 0;
  color: var(--text-primary);
  font-size: 1.5rem;
}

.profile-info .role {
  margin: 0.25rem 0;
  color: #ff4444;
  font-weight: 600;
}

.profile-info .email {
  margin: 0.25rem 0;
  color: var(--text-secondary);
}

.profile-form {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 8px;
  padding: 2rem;
}

.profile-form h3 {
  margin: 0 0 1.5rem 0;
  color: var(--text-primary);
  font-size: 1.2rem;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  color: var(--text-primary);
  font-weight: 600;
  font-size: 0.9rem;
}

.input-field {
  width: 100%;
  padding: 0.75rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.9rem;
  box-sizing: border-box;
}

.input-field:focus {
  outline: none;
  border-color: #ff4444;
  box-shadow: 0 0 0 2px rgba(255, 68, 68, 0.1);
}

/* 🔐 Password + eye icon layout */
.password-input-wrap {
  position: relative;
  width: 100%;
}

.password-input-wrap .input-field {
  padding-right: 2.5rem; /* space for eye icon */
}

.eye-btn {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: transparent;
  padding: 0;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.eye-btn svg {
  width: 18px;
  height: 18px;
}

.form-actions {
  display: flex;
  gap: 1rem;
  margin-top: 2rem;
  padding-top: 2rem;
  border-top: 1px solid var(--border-light);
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
}

.btn-primary:hover {
  background-color: #ff2222;
  transform: translateY(-1px);
}

.btn-secondary {
  background-color: transparent;
  border: 1px solid var(--border-light);
  color: var(--text-primary);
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

  .profile-container {
    max-width: 100%;
  }

  .profile-header {
    flex-direction: column;
    text-align: center;
    padding: 1rem;
    gap: 1rem;
  }

  .profile-form {
    padding: 1rem;
  }

  .profile-form h3 {
    font-size: 1.1rem;
  }

  .form-group {
    margin-bottom: 1rem;
  }

  .form-group label {
    font-size: 0.85rem;
  }

  .input-field {
    font-size: 0.9rem;
    padding: 0.6rem 0.8rem;
  }

  .password-input-wrap .input-field {
    padding-right: 2.2rem;
  }

  .form-actions {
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

  .profile-header {
    padding: 0.75rem;
  }

  .avatar {
    width: 80px;
    height: 80px;
  }

  .profile-form {
    padding: 0.75rem;
  }

  .profile-form h3 {
    font-size: 1rem;
  }

  .btn {
    font-size: 0.8rem;
    padding: 0.5rem 1rem;
  }
}
</style>
