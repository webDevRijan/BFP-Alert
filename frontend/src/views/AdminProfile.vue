<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar
        title="BFP Profile"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      />

      <main class="content">
        <section class="identity-card">
          <div class="identity-icon tone-red"><UserRound :size="24" /></div>
          <div class="identity-copy">
            <span class="eyebrow">BFP account</span>
            <template v-if="profileLoading">
              <span class="skeleton name-skeleton"></span>
              <span class="skeleton email-skeleton"></span>
            </template>
            <template v-else>
              <h2>{{ profile.name || "BFP User" }}</h2>
              <p><Mail :size="14" /> {{ profile.email || "No email available" }}</p>
            </template>
          </div>
          <span class="role-chip"><ShieldCheck :size="14" /> {{ userRoleLabel }}</span>
        </section>

        <div class="profile-grid">
          <section class="card">
            <div class="section-heading">
              <div class="section-icon tone-blue"><ContactRound :size="19" /></div>
              <div>
                <span class="section-eyebrow">Account details</span>
                <h3>Personal information</h3>
                <p>Keep your operational contact details accurate for coordination and accountability.</p>
              </div>
            </div>

            <div class="form-grid">
              <label class="field">
                <span><UserRound :size="14" /> Full name</span>
                <span v-if="profileLoading" class="skeleton input-skeleton"></span>
                <input v-else v-model.trim="profile.name" type="text" autocomplete="name" />
              </label>

              <label class="field">
                <span><Mail :size="14" /> Email <small>Read-only</small></span>
                <span v-if="profileLoading" class="skeleton input-skeleton"></span>
                <input v-else v-model="profile.email" type="email" readonly class="readonly" />
              </label>

              <label class="field">
                <span><Phone :size="14" /> Phone number</span>
                <span v-if="profileLoading" class="skeleton input-skeleton"></span>
                <input v-else v-model.trim="profile.phone" type="tel" autocomplete="tel" placeholder="Add your phone number" />
              </label>

              <label class="field">
                <span><Building2 :size="14" /> Department <small>Read-only</small></span>
                <span v-if="profileLoading" class="skeleton input-skeleton"></span>
                <input v-else v-model="profile.department" type="text" readonly class="readonly" />
              </label>

              <label class="field full-width">
                <span><MapPin :size="14" /> Address</span>
                <span v-if="profileLoading" class="skeleton input-skeleton"></span>
                <input v-else v-model.trim="profile.address" type="text" autocomplete="street-address" placeholder="Add your address" />
              </label>
            </div>

            <div class="card-actions">
              <button class="secondary-btn" type="button" :disabled="profileLoading || savingProfile" @click="resetProfile">
                <RotateCcw :size="16" /> Reset
              </button>
              <button class="primary-btn" type="button" :disabled="profileLoading || savingProfile" @click="saveProfile">
                <LoaderCircle v-if="savingProfile" :size="16" class="spinning" />
                <Save v-else :size="16" />
                {{ savingProfile ? "Saving..." : "Save profile" }}
              </button>
            </div>
          </section>

          <section class="card security-card">
            <div class="section-heading">
              <div class="section-icon tone-purple"><KeyRound :size="19" /></div>
              <div>
                <span class="section-eyebrow">Account security</span>
                <h3>Change password</h3>
                <p>Use at least 8 characters and keep your password private.</p>
              </div>
            </div>

            <div class="security-note">
              <ShieldCheck :size="17" />
              <p>Changing your password signs out your other active sessions according to the current authentication policy.</p>
            </div>

            <label class="field">
              <span>Current password</span>
              <div class="password-control">
                <input v-model="passwordForm.currentPassword" :type="showCurrent ? 'text' : 'password'" autocomplete="current-password" placeholder="Enter current password" />
                <button type="button" aria-label="Toggle current password visibility" @click="showCurrent = !showCurrent">
                  <component :is="showCurrent ? EyeOff : Eye" :size="17" />
                </button>
              </div>
            </label>

            <label class="field">
              <span>New password</span>
              <div class="password-control">
                <input v-model="passwordForm.newPassword" :type="showNew ? 'text' : 'password'" autocomplete="new-password" placeholder="Enter new password" />
                <button type="button" aria-label="Toggle new password visibility" @click="showNew = !showNew">
                  <component :is="showNew ? EyeOff : Eye" :size="17" />
                </button>
              </div>
            </label>

            <label class="field">
              <span>Confirm new password</span>
              <div class="password-control">
                <input v-model="passwordForm.confirmPassword" :type="showConfirm ? 'text' : 'password'" autocomplete="new-password" placeholder="Confirm new password" />
                <button type="button" aria-label="Toggle password confirmation visibility" @click="showConfirm = !showConfirm">
                  <component :is="showConfirm ? EyeOff : Eye" :size="17" />
                </button>
              </div>
            </label>

            <div class="card-actions security-actions">
              <button class="secondary-btn" type="button" :disabled="changingPassword" @click="clearPassword">
                <X :size="16" /> Clear
              </button>
              <button class="primary-btn" type="button" :disabled="changingPassword" @click="changePassword">
                <LoaderCircle v-if="changingPassword" :size="16" class="spinning" />
                <KeyRound v-else :size="16" />
                {{ changingPassword ? "Updating..." : "Change password" }}
              </button>
            </div>
          </section>
        </div>
      </main>

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import {
  Building2,
  ContactRound,
  Eye,
  EyeOff,
  KeyRound,
  LoaderCircle,
  Mail,
  MapPin,
  Phone,
  RotateCcw,
  Save,
  ShieldCheck,
  UserRound,
  X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useAuth } from "../composables/useAuth";
import { AuthService } from "../services/auth";

const { theme, toggleTheme } = useTheme();
const { setUser, userRoleLabel } = useAuth();
const profileLoading = ref(true);
const savingProfile = ref(false);
const changingPassword = ref(false);
const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);

const profile = reactive({ name: "", email: "", phone: "", address: "", department: "" });
const passwordForm = reactive({ currentPassword: "", newPassword: "", confirmPassword: "" });
const notice = reactive({ open: false, variant: "info", title: "", message: "" });

function notify(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}

function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);
    if (first) return String(first);
  }
  return error?.response?.data?.message || error?.message || fallback;
}

function applyProfile(userData) {
  profile.name = userData?.name || "";
  profile.email = userData?.email || "";
  profile.phone = userData?.phone || "";
  profile.address = userData?.address || "";
  profile.department = userData?.department || userData?.position || "Administration";
}

async function loadProfile(showNotice = true) {
  profileLoading.value = true;
  try {
    const userData = await AuthService.getCurrentUser();
    applyProfile(userData);
    setUser(userData);
  } catch (error) {
    const savedUser = localStorage.getItem("user");
    if (savedUser) {
      try {
        applyProfile(JSON.parse(savedUser));
      } catch {
        // Keep empty placeholders if the local fallback is invalid.
      }
    }
    if (showNotice) {
      notify("error", "Unable to load profile", apiError(error, "Your profile could not be loaded."));
    }
  } finally {
    profileLoading.value = false;
  }
}

async function saveProfile() {
  if (!profile.name.trim()) {
    return notify("warning", "Name required", "Enter your full name before saving your profile.");
  }

  savingProfile.value = true;
  try {
    const result = await AuthService.updateProfile({
      name: profile.name.trim(),
      phone: profile.phone.trim(),
      address: profile.address.trim(),
    });
    if (result?.user) {
      applyProfile(result.user);
      setUser(result.user);
    }
    notify("success", "Profile updated", "Your personal information was saved successfully.");
  } catch (error) {
    notify("error", "Unable to save profile", apiError(error, "Your profile changes could not be saved."));
  } finally {
    savingProfile.value = false;
  }
}

function clearPassword() {
  passwordForm.currentPassword = "";
  passwordForm.newPassword = "";
  passwordForm.confirmPassword = "";
}

async function changePassword() {
  if (!passwordForm.currentPassword) {
    return notify("warning", "Current password required", "Enter your current password first.");
  }
  if (!passwordForm.newPassword) {
    return notify("warning", "New password required", "Enter a new password.");
  }
  if (passwordForm.newPassword.length < 8) {
    return notify("warning", "Password too short", "Your new password must be at least 8 characters long.");
  }
  if (passwordForm.newPassword !== passwordForm.confirmPassword) {
    return notify("warning", "Passwords do not match", "Confirm your new password using the same value.");
  }

  changingPassword.value = true;
  try {
    await AuthService.changePassword({
      current_password: passwordForm.currentPassword,
      password: passwordForm.newPassword,
      password_confirmation: passwordForm.confirmPassword,
    });
    clearPassword();
    notify("success", "Password changed", "Your password was updated successfully.");
  } catch (error) {
    notify("error", "Unable to change password", apiError(error, "Your password could not be changed."));
  } finally {
    changingPassword.value = false;
  }
}

function resetProfile() {
  loadProfile(false);
}

onMounted(() => loadProfile(true));
</script>

<style scoped>
.page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.content {
  width: min(1100px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.4rem clamp(1rem, 2.4vw, 1.6rem) 2rem;
}

.identity-card,
.card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.identity-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.72rem;
  align-items: center;
  margin-bottom: 0.85rem;
  padding: 0.95rem 1rem;
  border-radius: 15px;
}

.identity-icon,
.section-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 12px;
}

.identity-icon { width: 46px; height: 46px; }
.section-icon { width: 38px; height: 38px; border-radius: 11px; }

.identity-copy { min-width: 0; }
.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: 0.65rem;
  font-weight: 850;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.identity-copy h2 { margin: 0.12rem 0 0.16rem; font-size: 1.2rem; }
.identity-copy p {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.72rem;
}

.role-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.36rem 0.55rem;
  border: 1px solid rgba(124, 58, 237, 0.2);
  border-radius: 999px;
  background: rgba(124, 58, 237, 0.07);
  color: #7c3aed;
  font-size: 0.66rem;
  font-weight: 800;
}

.profile-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(330px, 0.75fr);
  gap: 0.85rem;
  align-items: start;
}

.card { padding: 1rem; border-radius: 15px; }

.section-heading {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  margin-bottom: 0.85rem;
}
.section-heading h3 { margin: 0.08rem 0 0.13rem; font-size: 0.94rem; }
.section-heading p { margin: 0; color: var(--text-secondary); font-size: 0.7rem; }

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.68rem;
}

.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.3rem;
  margin-bottom: 0.65rem;
}
.field.full-width { grid-column: 1 / -1; }
.field > span:first-child {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-secondary);
  font-size: 0.68rem;
  font-weight: 760;
}
.field small {
  margin-left: auto;
  color: var(--text-tertiary);
  font-size: 0.58rem;
  font-weight: 650;
}

.field input,
.password-control {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid var(--border-light);
  border-radius: 9px;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
}
.field input { padding: 0.64rem 0.68rem; font-size: 0.76rem; }
.field input:focus { outline: none; border-color: rgba(255, 68, 68, 0.65); box-shadow: 0 0 0 2px rgba(255, 68, 68, 0.08); }
.field input.readonly { color: var(--text-secondary); cursor: not-allowed; }

.password-control { display: flex; align-items: center; }
.password-control input { min-width: 0; flex: 1; border: 0; outline: 0; background: transparent; box-shadow: none; }
.password-control button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  margin-right: 0.16rem;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
}

.security-note {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  margin-bottom: 0.75rem;
  padding: 0.62rem;
  border: 1px solid rgba(37, 99, 235, 0.17);
  border-radius: 10px;
  background: rgba(37, 99, 235, 0.055);
  color: #2563eb;
}
.security-note svg { flex-shrink: 0; }
.security-note p { margin: 0; color: var(--text-secondary); font-size: 0.66rem; line-height: 1.45; }

.card-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.45rem;
  margin-top: 0.2rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-light);
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 38px;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.52rem 0.68rem;
  border-radius: 9px;
  font: inherit;
  font-size: 0.7rem;
  font-weight: 780;
  cursor: pointer;
}
.primary-btn { border: 1px solid #ff4444; background: #ff4444; color: #fff; }
.secondary-btn { border: 1px solid var(--border-light); background: var(--bg-primary); color: var(--text-primary); }
.primary-btn:disabled,
.secondary-btn:disabled { opacity: 0.5; cursor: not-allowed; }

.tone-red { color: #dc2626; background: rgba(220, 38, 38, 0.09); }
.tone-blue { color: #2563eb; background: rgba(37, 99, 235, 0.09); }
.tone-purple { color: #7c3aed; background: rgba(124, 58, 237, 0.09); }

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
  animation: shimmer 1.2s infinite;
}
.name-skeleton { width: min(240px, 48vw); height: 20px; margin-top: 0.22rem; }
.email-skeleton { width: min(220px, 45vw); height: 10px; margin-top: 0.32rem; }
.input-skeleton { width: 100%; height: 40px; border-radius: 9px; }
.spinning { animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes shimmer { to { transform: translateX(100%); } }

@media (max-width: 900px) {
  .profile-grid { grid-template-columns: 1fr; }
}

@media (max-width: 640px) {
  .content { padding: 1rem; }
  .identity-card { grid-template-columns: auto minmax(0, 1fr); }
  .role-chip { grid-column: 2; justify-self: start; }
  .form-grid { grid-template-columns: 1fr; }
  .field.full-width { grid-column: auto; }
}

@media (max-width: 460px) {
  .card-actions { align-items: stretch; flex-direction: column-reverse; }
  .primary-btn, .secondary-btn { width: 100%; }
}
</style>
