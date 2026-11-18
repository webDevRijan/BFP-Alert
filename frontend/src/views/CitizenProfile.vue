<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="profile-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('profile.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      />

      <main class="page-content">
        <section
          v-if="loadError && !profileLoading"
          class="load-error"
          role="status"
        >
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>

          <div>
            <strong>
              {{
                usingLocalFallback
                  ? t("profile.fallbackTitle")
                  : t("profile.loadErrorTitle")
              }}
            </strong>
            <p>
              {{
                usingLocalFallback
                  ? t("profile.fallbackHelp")
                  : t("profile.loadErrorHelp")
              }}
            </p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            :disabled="profileLoading"
            @click="loadProfile(true)"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="identity-card">
          <div class="identity-main">
            <div class="avatar-wrap">
              <div class="identity-avatar">
                <span v-if="profileLoading" class="skeleton avatar-skeleton"></span>
                <span v-else>{{ initials }}</span>
              </div>

              <span class="verified-dot" :title="t('profile.citizenAccount')">
                <ShieldCheck :size="14" />
              </span>
            </div>

            <div class="identity-copy">
              <span class="eyebrow">
                {{ t("profile.citizenAccount") }}
              </span>

              <span
                v-if="profileLoading"
                class="skeleton name-skeleton"
              ></span>
              <h1 v-else>
                {{ profile.name || t("profile.citizen") }}
              </h1>

              <div class="identity-meta">
                <span>
                  <Mail :size="14" />
                  <span
                    v-if="profileLoading"
                    class="skeleton meta-skeleton"
                  ></span>
                  <template v-else>
                    {{
                      profile.email ||
                      t("profile.noEmail")
                    }}
                  </template>
                </span>

                <span
                  v-if="!profileLoading && profile.phone"
                >
                  <Phone :size="14" />
                  {{ profile.phone }}
                </span>
              </div>
            </div>
          </div>

          <div class="identity-side">
            <span class="role-chip">
              <UserRoundCheck :size="15" />
              {{ t("profile.citizenRole") }}
            </span>

            <div class="completion-block">
              <div class="completion-copy">
                <span>{{ t("profile.completion") }}</span>

                <strong v-if="!profileLoading">
                  {{ profileCompletion }}%
                </strong>
                <span
                  v-else
                  class="skeleton completion-number-skeleton"
                ></span>
              </div>

              <div
                class="completion-track"
                :aria-label="t('profile.completion')"
                :aria-valuenow="profileLoading ? 0 : profileCompletion"
                aria-valuemin="0"
                aria-valuemax="100"
                role="progressbar"
              >
                <span
                  :style="{
                    width: profileLoading
                      ? '0%'
                      : `${profileCompletion}%`,
                  }"
                ></span>
              </div>

              <small>
                {{
                  profileLoading
                    ? t("profile.checkingProfile")
                    : profileCompletion === 100
                      ? t("profile.completeHelp")
                      : t("profile.incompleteHelp")
                }}
              </small>
            </div>
          </div>
        </section>

        <div class="profile-layout">
          <section class="card personal-card">
            <div class="section-heading">
              <div class="section-icon tone-blue">
                <ContactRound :size="19" />
              </div>

              <div>
                <span class="section-eyebrow">
                  {{ t("profile.detailsEyebrow") }}
                </span>
                <h2>{{ t("profile.personalInfo") }}</h2>
                <p>{{ t("profile.personalInfoHelp") }}</p>
              </div>
            </div>

            <div class="form-grid">
              <label class="field">
                <span class="field-label">
                  <span>
                    <UserRound :size="14" />
                    {{ t("profile.fullName") }}
                  </span>
                  <small>{{ t("profile.required") }}</small>
                </span>

                <span
                  v-if="profileLoading"
                  class="skeleton input-skeleton"
                ></span>

                <input
                  v-else
                  v-model.trim="profile.name"
                  type="text"
                  autocomplete="name"
                  :placeholder="t('profile.namePlaceholder')"
                  :disabled="savingProfile"
                />
              </label>

              <label class="field">
                <span class="field-label">
                  <span>
                    <Mail :size="14" />
                    {{ t("profile.email") }}
                  </span>
                  <small>{{ t("profile.readOnly") }}</small>
                </span>

                <span
                  v-if="profileLoading"
                  class="skeleton input-skeleton"
                ></span>

                <input
                  v-else
                  v-model="profile.email"
                  type="email"
                  autocomplete="email"
                  readonly
                  class="readonly"
                />
              </label>

              <label class="field">
                <span class="field-label">
                  <span>
                    <Phone :size="14" />
                    {{ t("profile.phone") }}
                  </span>
                  <small>{{ t("profile.optional") }}</small>
                </span>

                <span
                  v-if="profileLoading"
                  class="skeleton input-skeleton"
                ></span>

                <input
                  v-else
                  v-model.trim="profile.phone"
                  type="tel"
                  autocomplete="tel"
                  :placeholder="t('profile.phonePlaceholder')"
                  :disabled="savingProfile"
                />
              </label>

              <label class="field full-width">
                <span class="field-label">
                  <span>
                    <MapPin :size="14" />
                    {{ t("profile.address") }}
                  </span>
                  <small>{{ t("profile.optional") }}</small>
                </span>

                <span
                  v-if="profileLoading"
                  class="skeleton input-skeleton"
                ></span>

                <input
                  v-else
                  v-model.trim="profile.address"
                  type="text"
                  autocomplete="street-address"
                  :placeholder="t('profile.addressPlaceholder')"
                  :disabled="savingProfile"
                />
              </label>
            </div>

            <div class="profile-guidance">
              <div class="guidance-icon tone-green">
                <BadgeCheck :size="18" />
              </div>

              <div>
                <strong>{{ t("profile.accurateDetails") }}</strong>
                <p>{{ t("profile.accurateDetailsHelp") }}</p>
              </div>
            </div>

            <div class="card-actions">
              <span
                class="change-state"
                :class="{ changed: profileDirty }"
              >
                <CircleDot :size="14" />
                {{
                  profileDirty
                    ? t("profile.unsavedChanges")
                    : t("profile.noUnsavedChanges")
                }}
              </span>

              <div class="action-buttons">
                <button
                  class="secondary-btn"
                  type="button"
                  :disabled="
                    profileLoading ||
                    savingProfile ||
                    !profileDirty
                  "
                  @click="askResetProfile"
                >
                  <RotateCcw :size="16" />
                  {{ t("profile.reset") }}
                </button>

                <button
                  class="primary-btn"
                  type="button"
                  :disabled="
                    profileLoading ||
                    savingProfile ||
                    !profileDirty
                  "
                  @click="saveProfile"
                >
                  <LoaderCircle
                    v-if="savingProfile"
                    :size="16"
                    class="spinning"
                  />
                  <Save v-else :size="16" />

                  {{
                    savingProfile
                      ? t("profile.saving")
                      : t("profile.saveProfile")
                  }}
                </button>
              </div>
            </div>
          </section>

          <aside class="profile-aside">
            <section class="card sos-device-card" aria-label="Signed-out Fire SOS access">
              <div class="section-heading">
                <div class="section-icon tone-red"><ShieldAlert :size="19" /></div>
                <div><span class="section-eyebrow">EMERGENCY ACCESS</span><h2>Fire SOS on this device</h2><p>Enable the shorter Fire SOS flow even after signing out of this browser.</p></div>
              </div>
              <div class="sos-device-information">
                <p>This is optional and intended only for a trusted personal device. Anyone with access to this browser could send an emergency alert under your account for 30 days.</p>
                <p>Your personal details and saved SOS location remain on the server. The browser stores an SOS-only access pass, not your password.</p>
                <p v-if="profileCompletion !== 100" class="sos-device-warning">Save your complete profile, including phone number and address, before enabling SOS access.</p>
                <p v-else class="sos-device-warning">Also save your default location in the Fire SOS button before enabling.</p>
              </div>
              <button v-if="!hasCurrentSosPass" type="button" class="sos-device-button" :disabled="profileCompletion !== 100 || profileDirty || profileLoading || sosDeviceBusy" @click="enableSosDevice">
                <ShieldCheck :size="17" /> {{ sosDeviceBusy ? "Enabling..." : "Enable Fire SOS after logout" }}
              </button>
              <button v-else type="button" class="sos-device-button is-secondary" :disabled="sosDeviceBusy" @click="disableSosDevice">
                <ShieldAlert :size="17" /> {{ sosDeviceBusy ? "Disabling..." : "Disable on this browser" }}
              </button>
              <p v-if="sosDeviceNotice" class="sos-device-message" role="status">{{ sosDeviceNotice }}</p>
            </section>
            <section class="card security-card">
              <div class="section-heading">
                <div class="section-icon tone-purple">
                  <KeyRound :size="19" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("profile.securityEyebrow") }}
                  </span>
                  <h2>
                    {{
                      canChangePassword
                        ? t("profile.changePassword")
                        : t("profile.socialPasswordTitle")
                    }}
                  </h2>
                  <p>
                    {{
                      canChangePassword
                        ? t("profile.changePasswordHelp")
                        : t("profile.socialPasswordHelp")
                    }}
                  </p>
                </div>
              </div>

              <template v-if="canChangePassword">
              <div class="security-note">
                <ShieldCheck :size="18" />

                <div>
                  <strong>{{ t("profile.sessionSecurity") }}</strong>
                  <p>{{ t("profile.sessionSecurityHelp") }}</p>
                </div>
              </div>

              <label class="field">
                <span class="field-label">
                  <span>
                    <LockKeyhole :size="14" />
                    {{ t("profile.currentPassword") }}
                  </span>
                </span>

                <div class="password-control">
                  <input
                    v-model="passwordForm.currentPassword"
                    :type="showCurrent ? 'text' : 'password'"
                    autocomplete="current-password"
                    :placeholder="t('profile.currentPasswordPlaceholder')"
                    :disabled="changingPassword"
                  />

                  <button
                    type="button"
                    :aria-label="
                      showCurrent
                        ? t('profile.hideCurrentPassword')
                        : t('profile.showCurrentPassword')
                    "
                    @click="showCurrent = !showCurrent"
                  >
                    <component
                      :is="showCurrent ? EyeOff : Eye"
                      :size="17"
                    />
                  </button>
                </div>
              </label>

              <label class="field">
                <span class="field-label">
                  <span>
                    <KeyRound :size="14" />
                    {{ t("profile.newPassword") }}
                  </span>
                </span>

                <div class="password-control">
                  <input
                    v-model="passwordForm.newPassword"
                    :type="showNew ? 'text' : 'password'"
                    autocomplete="new-password"
                    :placeholder="t('profile.newPasswordPlaceholder')"
                    :disabled="changingPassword"
                  />

                  <button
                    type="button"
                    :aria-label="
                      showNew
                        ? t('profile.hideNewPassword')
                        : t('profile.showNewPassword')
                    "
                    @click="showNew = !showNew"
                  >
                    <component
                      :is="showNew ? EyeOff : Eye"
                      :size="17"
                    />
                  </button>
                </div>
              </label>

              <label class="field">
                <span class="field-label">
                  <span>
                    <CheckCircle2 :size="14" />
                    {{ t("profile.confirmPassword") }}
                  </span>
                </span>

                <div class="password-control">
                  <input
                    v-model="passwordForm.confirmPassword"
                    :type="showConfirm ? 'text' : 'password'"
                    autocomplete="new-password"
                    :placeholder="t('profile.confirmPasswordPlaceholder')"
                    :disabled="changingPassword"
                  />

                  <button
                    type="button"
                    :aria-label="
                      showConfirm
                        ? t('profile.hideConfirmPassword')
                        : t('profile.showConfirmPassword')
                    "
                    @click="showConfirm = !showConfirm"
                  >
                    <component
                      :is="showConfirm ? EyeOff : Eye"
                      :size="17"
                    />
                  </button>
                </div>
              </label>

              <div class="password-rules">
                <div
                  class="password-rule"
                  :class="{
                    valid: passwordChecks.hasMinimum,
                  }"
                >
                  <component
                    :is="
                      passwordChecks.hasMinimum
                        ? CheckCircle2
                        : Circle
                    "
                    :size="15"
                  />
                  <span>{{ t("profile.minimumEight") }}</span>
                </div>

                <div
                  class="password-rule"
                  :class="{
                    valid: passwordChecks.matches,
                  }"
                >
                  <component
                    :is="
                      passwordChecks.matches
                        ? CheckCircle2
                        : Circle
                    "
                    :size="15"
                  />
                  <span>{{ t("profile.passwordsMatch") }}</span>
                </div>

                <div
                  class="password-rule"
                  :class="{
                    valid: passwordChecks.different,
                  }"
                >
                  <component
                    :is="
                      passwordChecks.different
                        ? CheckCircle2
                        : Circle
                    "
                    :size="15"
                  />
                  <span>{{ t("profile.differentPassword") }}</span>
                </div>
              </div>

              <div class="card-actions security-actions">
                <div class="action-buttons">
                  <button
                    class="secondary-btn"
                    type="button"
                    :disabled="
                      changingPassword ||
                      !passwordDirty
                    "
                    @click="clearPassword"
                  >
                    <X :size="16" />
                    {{ t("profile.clear") }}
                  </button>

                  <button
                    class="primary-btn"
                    type="button"
                    :disabled="
                      changingPassword ||
                      !passwordReady
                    "
                    @click="askChangePassword"
                  >
                    <LoaderCircle
                      v-if="changingPassword"
                      :size="16"
                      class="spinning"
                    />
                    <KeyRound v-else :size="16" />

                    {{
                      changingPassword
                        ? t("profile.updating")
                        : t("profile.changePassword")
                    }}
                  </button>
                </div>
              </div>
              </template>

              <div v-else class="social-password-panel">
                <div class="social-password-summary">
                  <ShieldCheck :size="20" />
                  <div>
                    <strong>{{ t("profile.noLocalPassword") }}</strong>
                    <p>{{ t("profile.noLocalPasswordHelp") }}</p>
                  </div>
                </div>

                <div class="sign-in-methods">
                  <article
                    v-for="provider in socialProviders"
                    :key="provider"
                    class="sign-in-method"
                  >
                    <img
                      class="provider-logo"
                      :src="`/${provider}-logo.svg`"
                      alt=""
                      aria-hidden="true"
                    />
                    <div>
                      <strong>{{ providerLabel(provider) }}</strong>
                      <small>{{ t("profile.connectedSignIn") }}</small>
                    </div>
                    <a
                      :href="providerManageUrl(provider)"
                      target="_blank"
                      rel="noopener noreferrer"
                    >
                      {{ t("profile.manageAccount") }}
                      <ExternalLink :size="14" />
                    </a>
                  </article>
                </div>

                <div class="security-note social-security-note">
                  <LockKeyhole :size="18" />
                  <div>
                    <strong>{{ t("profile.providerPasswordPrivate") }}</strong>
                    <p>{{ t("profile.providerPasswordPrivateHelp") }}</p>
                  </div>
                </div>
              </div>
            </section>

            <section class="account-tips card">
              <div class="section-heading compact-heading">
                <div class="section-icon tone-orange">
                  <ShieldAlert :size="19" />
                </div>

                <div>
                  <span class="section-eyebrow">
                    {{ t("profile.accountTipsEyebrow") }}
                  </span>
                  <h2>{{ t("profile.accountTips") }}</h2>
                </div>
              </div>

              <ul>
                <li>
                  <LockKeyhole :size="16" />
                  <span>
                    {{
                      canChangePassword
                        ? t("profile.tipPassword")
                        : t("profile.tipSocialPassword")
                    }}
                  </span>
                </li>

                <li>
                  <Phone :size="16" />
                  <span>{{ t("profile.tipPhone") }}</span>
                </li>

                <li>
                  <MapPin :size="16" />
                  <span>{{ t("profile.tipAddress") }}</span>
                </li>

                <li>
                  <ShieldCheck :size="16" />
                  <span>{{ t("profile.tipPrivacy") }}</span>
                </li>
              </ul>
            </section>
          </aside>
        </div>
      </main>

      <ConfirmationModal
        v-model="resetConfirmation"
        variant="warning"
        :title="t('profile.resetConfirmTitle')"
        :description="t('profile.resetConfirmDescription')"
        :confirm-text="t('profile.resetConfirmButton')"
        @confirm="resetProfile"
      />

      <ConfirmationModal
        v-model="passwordConfirmation"
        variant="warning"
        :title="t('profile.passwordConfirmTitle')"
        :description="t('profile.passwordConfirmDescription')"
        :confirm-text="t('profile.passwordConfirmButton')"
        @confirm="performPasswordChange"
      />

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />
    </div>
  </CitizenLayout>
</template>

<script setup>
import {
  computed,
  onMounted,
  reactive,
  ref,
} from "vue";
import {
  BadgeCheck,
  CheckCircle2,
  Circle,
  CircleAlert,
  CircleDot,
  ContactRound,
  ExternalLink,
  Eye,
  EyeOff,
  KeyRound,
  LoaderCircle,
  LockKeyhole,
  Mail,
  MapPin,
  Phone,
  RefreshCw,
  RotateCcw,
  Save,
  ShieldAlert,
  ShieldCheck,
  UserRound,
  UserRoundCheck,
  X,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { useAuth } from "../composables/useAuth";
import { AuthService } from "../services/auth";
import { getSosDevicePass, enableSosOnDevice, disableSosOnDevice } from "../services/fireSosDevice";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "profile.pageTitle": "Profile",
    "profile.fallbackTitle": "Using your saved profile",
    "profile.fallbackHelp":
      "BFP-Alert could not reach the server, so your last locally saved account details are being shown. Retry when your connection is available.",
    "profile.loadErrorTitle": "Profile unavailable",
    "profile.loadErrorHelp":
      "Your account details could not be loaded. Retry to request the latest profile information.",
    "profile.citizenAccount": "Citizen account",
    "profile.citizen": "Citizen",
    "profile.noEmail": "No email available",
    "profile.citizenRole": "Citizen",
    "profile.completion": "Profile completion",
    "profile.checkingProfile": "Checking profile details",
    "profile.completeHelp": "Your available profile details are complete.",
    "profile.incompleteHelp":
      "Add optional contact details to make your Citizen profile more complete.",
    "profile.detailsEyebrow": "Account details",
    "profile.personalInfo": "Personal information",
    "profile.personalInfoHelp":
      "Keep your contact details accurate so BFP-Alert can display current information when report follow-up requires it.",
    "profile.fullName": "Full name",
    "profile.required": "Required",
    "profile.email": "Email",
    "profile.readOnly": "Read-only",
    "profile.phone": "Phone number",
    "profile.optional": "Optional",
    "profile.address": "Address",
    "profile.namePlaceholder": "Enter your full name",
    "profile.phonePlaceholder": "Add your phone number",
    "profile.addressPlaceholder": "Add your address",
    "profile.accurateDetails": "Keep profile details current",
    "profile.accurateDetailsHelp":
      "Your email is read-only on this page. Name, phone number, and address can be updated using the existing account service.",
    "profile.unsavedChanges": "Unsaved profile changes",
    "profile.noUnsavedChanges": "Profile is up to date",
    "profile.reset": "Reset",
    "profile.saving": "Saving...",
    "profile.saveProfile": "Save profile",
    "profile.securityEyebrow": "Account security",
    "profile.changePassword": "Change password",
    "profile.changePasswordHelp":
      "Use a password that is at least 8 characters long and keep it private.",
    "profile.socialPasswordTitle": "Social sign-in security",
    "profile.socialPasswordHelp":
      "This session signed in through a connected provider.",
    "profile.noLocalPassword": "Signed in with a connected provider",
    "profile.noLocalPasswordHelp":
      "BFP-Alert cannot view or change your Google or Facebook password. Manage that password through the connected provider.",
    "profile.connectedSignIn": "Connected sign-in method",
    "profile.manageAccount": "Manage account",
    "profile.providerPasswordPrivate": "Your provider password stays private",
    "profile.providerPasswordPrivateHelp":
      "Password changes must be made in your Google or Facebook account settings, never inside BFP-Alert.",
    "profile.sessionSecurity": "Other sessions are protected",
    "profile.sessionSecurityHelp":
      "After a successful password change, the current authentication policy signs out your other active sessions.",
    "profile.currentPassword": "Current password",
    "profile.newPassword": "New password",
    "profile.confirmPassword": "Confirm new password",
    "profile.currentPasswordPlaceholder": "Enter current password",
    "profile.newPasswordPlaceholder": "Enter new password",
    "profile.confirmPasswordPlaceholder": "Confirm new password",
    "profile.showCurrentPassword": "Show current password",
    "profile.hideCurrentPassword": "Hide current password",
    "profile.showNewPassword": "Show new password",
    "profile.hideNewPassword": "Hide new password",
    "profile.showConfirmPassword": "Show password confirmation",
    "profile.hideConfirmPassword": "Hide password confirmation",
    "profile.minimumEight": "At least 8 characters",
    "profile.passwordsMatch": "New passwords match",
    "profile.differentPassword":
      "New password differs from the current password",
    "profile.clear": "Clear",
    "profile.updating": "Updating...",
    "profile.accountTipsEyebrow": "Account reminders",
    "profile.accountTips": "Profile & security tips",
    "profile.tipPassword":
      "Do not share your BFP-Alert password with other people.",
    "profile.tipSocialPassword":
      "This session uses Google or Facebook sign-in. Provider passwords remain outside BFP-Alert.",
    "profile.tipPhone":
      "Keep your phone number current if you choose to provide one.",
    "profile.tipAddress":
      "Review your saved address when you move or your details change.",
    "profile.tipPrivacy":
      "Use your own account and sign out when using a shared device.",
    "profile.nameRequiredTitle": "Name required",
    "profile.nameRequiredMessage":
      "Enter your full name before saving your profile.",
    "profile.saveSuccessTitle": "Profile updated",
    "profile.saveSuccessMessage":
      "Your personal information was saved successfully.",
    "profile.saveErrorTitle": "Unable to save profile",
    "profile.saveErrorMessage":
      "Your profile changes could not be saved.",
    "profile.currentRequiredTitle": "Current password required",
    "profile.currentRequiredMessage":
      "Enter your current password first.",
    "profile.newRequiredTitle": "New password required",
    "profile.newRequiredMessage": "Enter a new password.",
    "profile.passwordShortTitle": "Password too short",
    "profile.passwordShortMessage":
      "Your new password must be at least 8 characters long.",
    "profile.passwordMatchTitle": "Passwords do not match",
    "profile.passwordMatchMessage":
      "Confirm your new password using the same value.",
    "profile.passwordSameTitle": "Choose a different password",
    "profile.passwordSameMessage":
      "Your new password must be different from your current password.",
    "profile.passwordSuccessTitle": "Password changed",
    "profile.passwordSuccessMessage":
      "Your password was updated successfully.",
    "profile.passwordErrorTitle": "Unable to change password",
    "profile.passwordErrorMessage":
      "Your password could not be changed.",
    "profile.loadErrorNoticeTitle": "Unable to load profile",
    "profile.loadErrorNoticeMessage":
      "Your profile could not be loaded.",
    "profile.resetConfirmTitle": "Discard profile changes?",
    "profile.resetConfirmDescription":
      "Your unsaved name, phone number, and address changes will be restored to the last profile loaded or successfully saved.",
    "profile.resetConfirmButton": "Discard changes",
    "profile.passwordConfirmTitle": "Change your password?",
    "profile.passwordConfirmDescription":
      "After the password is changed, your other active sessions will be signed out according to the current authentication policy.",
    "profile.passwordConfirmButton": "Change password",
  },

  fil: {
    "profile.pageTitle": "Profile",
    "profile.fallbackTitle": "Ginagamit ang naka-save mong profile",
    "profile.fallbackHelp":
      "Hindi maabot ng BFP-Alert ang server kaya ipinapakita ang huling locally saved account details. Subukan muli kapag available ang iyong connection.",
    "profile.loadErrorTitle": "Hindi available ang profile",
    "profile.loadErrorHelp":
      "Hindi ma-load ang account details. Subukan muli upang makuha ang pinakabagong profile information.",
    "profile.citizenAccount": "Citizen account",
    "profile.citizen": "Mamamayan",
    "profile.noEmail": "Walang available na email",
    "profile.citizenRole": "Citizen",
    "profile.completion": "Profile completion",
    "profile.checkingProfile": "Sinusuri ang profile details",
    "profile.completeHelp": "Kumpleto ang available mong profile details.",
    "profile.incompleteHelp":
      "Magdagdag ng optional contact details upang maging mas kumpleto ang iyong Citizen profile.",
    "profile.detailsEyebrow": "Account details",
    "profile.personalInfo": "Personal na impormasyon",
    "profile.personalInfoHelp":
      "Panatilihing tama ang iyong contact details upang maipakita ng BFP-Alert ang current information kapag kailangan sa report follow-up.",
    "profile.fullName": "Buong pangalan",
    "profile.required": "Required",
    "profile.email": "Email",
    "profile.readOnly": "Read-only",
    "profile.phone": "Numero ng telepono",
    "profile.optional": "Optional",
    "profile.address": "Address",
    "profile.namePlaceholder": "Ilagay ang buong pangalan",
    "profile.phonePlaceholder": "Idagdag ang phone number",
    "profile.addressPlaceholder": "Idagdag ang address",
    "profile.accurateDetails": "Panatilihing updated ang profile details",
    "profile.accurateDetailsHelp":
      "Read-only ang email sa page na ito. Maaaring i-update ang pangalan, phone number, at address gamit ang existing account service.",
    "profile.unsavedChanges": "May hindi pa nase-save na pagbabago",
    "profile.noUnsavedChanges": "Updated ang profile",
    "profile.reset": "I-reset",
    "profile.saving": "Sine-save...",
    "profile.saveProfile": "I-save ang profile",
    "profile.securityEyebrow": "Account security",
    "profile.changePassword": "Palitan ang password",
    "profile.changePasswordHelp":
      "Gumamit ng password na hindi bababa sa 8 characters at panatilihin itong pribado.",
    "profile.socialPasswordTitle": "Seguridad ng social sign-in",
    "profile.socialPasswordHelp":
      "Nag-sign in ang session na ito gamit ang connected provider.",
    "profile.noLocalPassword": "Naka-sign in gamit ang connected provider",
    "profile.noLocalPasswordHelp":
      "Hindi nakikita o napapalitan ng BFP-Alert ang Google o Facebook password mo. Sa connected provider ito i-manage.",
    "profile.connectedSignIn": "Connected na sign-in method",
    "profile.manageAccount": "I-manage ang account",
    "profile.providerPasswordPrivate": "Pribado ang provider password mo",
    "profile.providerPasswordPrivateHelp":
      "Sa Google o Facebook account settings lamang dapat palitan ang password, hindi sa BFP-Alert.",
    "profile.sessionSecurity": "Protektado ang ibang sessions",
    "profile.sessionSecurityHelp":
      "Pagkatapos ng successful password change, isi-sign out ng current authentication policy ang iba mong active sessions.",
    "profile.currentPassword": "Kasalukuyang password",
    "profile.newPassword": "Bagong password",
    "profile.confirmPassword": "Kumpirmahin ang bagong password",
    "profile.currentPasswordPlaceholder": "Ilagay ang kasalukuyang password",
    "profile.newPasswordPlaceholder": "Ilagay ang bagong password",
    "profile.confirmPasswordPlaceholder": "Kumpirmahin ang bagong password",
    "profile.showCurrentPassword": "Ipakita ang kasalukuyang password",
    "profile.hideCurrentPassword": "Itago ang kasalukuyang password",
    "profile.showNewPassword": "Ipakita ang bagong password",
    "profile.hideNewPassword": "Itago ang bagong password",
    "profile.showConfirmPassword": "Ipakita ang password confirmation",
    "profile.hideConfirmPassword": "Itago ang password confirmation",
    "profile.minimumEight": "Hindi bababa sa 8 characters",
    "profile.passwordsMatch": "Magkapareho ang bagong passwords",
    "profile.differentPassword":
      "Iba ang bagong password sa kasalukuyang password",
    "profile.clear": "I-clear",
    "profile.updating": "Ina-update...",
    "profile.accountTipsEyebrow": "Account reminders",
    "profile.accountTips": "Profile at security tips",
    "profile.tipPassword":
      "Huwag ibahagi sa ibang tao ang iyong BFP-Alert password.",
    "profile.tipSocialPassword":
      "Gumagamit ang session na ito ng Google o Facebook sign-in. Nananatili sa provider ang password nito.",
    "profile.tipPhone":
      "Panatilihing current ang phone number kung pinili mong maglagay nito.",
    "profile.tipAddress":
      "Suriin ang naka-save na address kapag lumipat o nagbago ang iyong detalye.",
    "profile.tipPrivacy":
      "Gamitin ang sarili mong account at mag-sign out kapag gumagamit ng shared device.",
    "profile.nameRequiredTitle": "Kailangan ang pangalan",
    "profile.nameRequiredMessage":
      "Ilagay ang buong pangalan bago i-save ang profile.",
    "profile.saveSuccessTitle": "Na-update ang profile",
    "profile.saveSuccessMessage":
      "Matagumpay na na-save ang personal information.",
    "profile.saveErrorTitle": "Hindi ma-save ang profile",
    "profile.saveErrorMessage":
      "Hindi ma-save ang mga pagbabago sa profile.",
    "profile.currentRequiredTitle": "Kailangan ang kasalukuyang password",
    "profile.currentRequiredMessage":
      "Ilagay muna ang kasalukuyang password.",
    "profile.newRequiredTitle": "Kailangan ang bagong password",
    "profile.newRequiredMessage": "Maglagay ng bagong password.",
    "profile.passwordShortTitle": "Masyadong maikli ang password",
    "profile.passwordShortMessage":
      "Dapat hindi bababa sa 8 characters ang bagong password.",
    "profile.passwordMatchTitle": "Hindi magkapareho ang passwords",
    "profile.passwordMatchMessage":
      "Kumpirmahin ang bagong password gamit ang parehong value.",
    "profile.passwordSameTitle": "Pumili ng ibang password",
    "profile.passwordSameMessage":
      "Dapat iba ang bagong password sa kasalukuyang password.",
    "profile.passwordSuccessTitle": "Napalitan ang password",
    "profile.passwordSuccessMessage":
      "Matagumpay na na-update ang password.",
    "profile.passwordErrorTitle": "Hindi mapalitan ang password",
    "profile.passwordErrorMessage":
      "Hindi ma-update ang iyong password.",
    "profile.loadErrorNoticeTitle": "Hindi ma-load ang profile",
    "profile.loadErrorNoticeMessage":
      "Hindi ma-load ang iyong profile.",
    "profile.resetConfirmTitle": "I-discard ang profile changes?",
    "profile.resetConfirmDescription":
      "Ibabalik ang hindi pa nase-save na name, phone number, at address sa huling profile na na-load o matagumpay na na-save.",
    "profile.resetConfirmButton": "I-discard ang changes",
    "profile.passwordConfirmTitle": "Palitan ang iyong password?",
    "profile.passwordConfirmDescription":
      "Pagkatapos mapalitan ang password, isi-sign out ang iba mong active sessions ayon sa current authentication policy.",
    "profile.passwordConfirmButton": "Palitan ang password",
  },
};

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t } = useI18n(messages);
const { setUser, user: authenticatedUser } = useAuth();

const profileLoading = ref(true);
const savingProfile = ref(false);
const sosDeviceBusy = ref(false);
const sosDeviceNotice = ref("");
const currentSosPass = ref(getSosDevicePass());
const hasCurrentSosPass = computed(() => {
  const pass = currentSosPass.value;
  return pass && String(pass.user_id) === String(authenticatedUser.value?.id);
});
async function enableSosDevice() {
  if (profileCompletion.value !== 100 || profileDirty.value) return;
  sosDeviceBusy.value = true;
  sosDeviceNotice.value = "";
  try {
    await enableSosOnDevice();
    currentSosPass.value = getSosDevicePass();
    sosDeviceNotice.value = "This trusted browser is now enabled for signed-out Fire SOS for 30 days.";
  } catch (e) {
    sosDeviceNotice.value = e?.response?.data?.message || e?.message || "Unable to enable SOS access.";
  } finally { sosDeviceBusy.value = false; }
}
async function disableSosDevice() {
  sosDeviceBusy.value = true;
  sosDeviceNotice.value = "";
  try {
    await disableSosOnDevice();
    sosDeviceNotice.value = "SOS access disabled on this browser.";
  } catch (e) {
    sosDeviceNotice.value = e?.response?.data?.message || "Server revocation was not confirmed. Retry disabling when connected.";
  } finally { currentSosPass.value = getSosDevicePass(); sosDeviceBusy.value = false; }
}
const changingPassword = ref(false);
const loadError = ref(false);
const usingLocalFallback = ref(false);
const hasLocalPassword = ref(true);
const socialProviders = ref([]);
const currentSignInMethod = ref("password");

const showCurrent = ref(false);
const showNew = ref(false);
const showConfirm = ref(false);

const resetConfirmation = ref(false);
const passwordConfirmation = ref(false);

const profile = reactive({
  name: "",
  email: "",
  phone: "",
  address: "",
});

const originalProfile = reactive({
  name: "",
  email: "",
  phone: "",
  address: "",
});

const passwordForm = reactive({
  currentPassword: "",
  newPassword: "",
  confirmPassword: "",
});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const initials = computed(() => {
  const name = String(
    profile.name || t("profile.citizen"),
  ).trim();

  const parts = name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2);

  return (
    parts
      .map((part) => part[0]?.toUpperCase())
      .join("") || "C"
  );
});

const profileCompletion = computed(() => {
  const fields = [
    profile.name,
    profile.email,
    profile.phone,
    profile.address,
  ];

  const complete = fields.filter(
    (value) => String(value || "").trim(),
  ).length;

  return Math.round(
    (complete / fields.length) * 100,
  );
});

const profileDirty = computed(() =>
  ["name", "phone", "address"].some(
    (key) =>
      String(profile[key] || "").trim() !==
      String(originalProfile[key] || "").trim(),
  ),
);

const passwordDirty = computed(() =>
  Boolean(
    passwordForm.currentPassword ||
      passwordForm.newPassword ||
      passwordForm.confirmPassword,
  ),
);

const passwordChecks = computed(() => ({
  hasMinimum:
    passwordForm.newPassword.length >= 8,
  matches:
    Boolean(passwordForm.newPassword) &&
    passwordForm.newPassword ===
      passwordForm.confirmPassword,
  different:
    Boolean(passwordForm.newPassword) &&
    passwordForm.newPassword !==
      passwordForm.currentPassword,
}));

const passwordReady = computed(
  () =>
    Boolean(passwordForm.currentPassword) &&
    passwordChecks.value.hasMinimum &&
    passwordChecks.value.matches &&
    passwordChecks.value.different,
);

const canChangePassword = computed(
  () =>
    currentSignInMethod.value === "password" &&
    hasLocalPassword.value,
);

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function apiError(error, fallback) {
  const errors =
    error?.response?.data?.errors;

  if (
    errors &&
    typeof errors === "object"
  ) {
    const first = Object.values(errors)
      .flat()
      .find(Boolean);

    if (first) return String(first);
  }

  return (
    error?.response?.data?.message ||
    error?.message ||
    fallback
  );
}

function profilePayload(source) {
  return {
    name: source?.name || "",
    email: source?.email || "",
    phone: source?.phone || "",
    address: source?.address || "",
  };
}

function applyAuthMethods(userData) {
  const providers = Array.isArray(userData?.social_providers)
    ? userData.social_providers
    : Array.isArray(userData?.auth_methods?.social)
      ? userData.auth_methods.social
      : [];

  socialProviders.value = providers.filter((provider) =>
    ["google", "facebook"].includes(provider),
  );

  if (typeof userData?.has_local_password === "boolean") {
    hasLocalPassword.value = userData.has_local_password;
  } else if (typeof userData?.auth_methods?.password === "boolean") {
    hasLocalPassword.value = userData.auth_methods.password;
  }

  const signInMethod = String(
    userData?.current_sign_in_method || "",
  ).toLowerCase();

  if (["password", "google", "facebook", "social"].includes(signInMethod)) {
    currentSignInMethod.value = signInMethod;
  } else {
    currentSignInMethod.value =
      socialProviders.value.length && !hasLocalPassword.value
        ? "social"
        : "password";
  }
}

function providerLabel(provider) {
  return provider === "facebook" ? "Facebook" : "Google";
}

function providerManageUrl(provider) {
  return provider === "facebook"
    ? "https://www.facebook.com/settings?tab=security"
    : "https://myaccount.google.com/security";
}

function applyProfile(userData, { snapshot = true } = {}) {
  const next = profilePayload(userData);

  Object.assign(profile, next);
  applyAuthMethods(userData);

  if (snapshot) {
    Object.assign(originalProfile, next);
  }
}

async function loadProfile(showNotice = true) {
  profileLoading.value = true;
  loadError.value = false;
  usingLocalFallback.value = false;
  applyProfile(null);

  try {
    const userData =
      await AuthService.getCurrentUser();

    applyProfile(userData);
    setUser(userData);
  } catch (error) {
    loadError.value = true;

    if (showNotice) {
      notify(
        "error",
        t("profile.loadErrorNoticeTitle"),
        apiError(
          error,
          t("profile.loadErrorNoticeMessage"),
        ),
      );
    }
  } finally {
    profileLoading.value = false;
  }
}

async function saveProfile() {
  if (!profile.name.trim()) {
    notify(
      "warning",
      t("profile.nameRequiredTitle"),
      t("profile.nameRequiredMessage"),
    );
    return;
  }

  if (!profileDirty.value) {
    return;
  }

  savingProfile.value = true;

  try {
    const result =
      await AuthService.updateProfile({
        name: profile.name.trim(),
        phone: profile.phone.trim(),
        address: profile.address.trim(),
      });

    if (result?.user) {
      applyProfile(result.user);
      setUser(result.user);
    } else {
      Object.assign(
        originalProfile,
        profilePayload(profile),
      );
    }

    loadError.value = false;
    usingLocalFallback.value = false;

    notify(
      "success",
      t("profile.saveSuccessTitle"),
      t("profile.saveSuccessMessage"),
    );
  } catch (error) {
    notify(
      "error",
      t("profile.saveErrorTitle"),
      apiError(
        error,
        t("profile.saveErrorMessage"),
      ),
    );
  } finally {
    savingProfile.value = false;
  }
}

function askResetProfile() {
  if (!profileDirty.value) return;
  resetConfirmation.value = true;
}

function resetProfile({ close } = {}) {
  Object.assign(
    profile,
    profilePayload(originalProfile),
  );

  close?.();
  resetConfirmation.value = false;
}

function clearPassword() {
  passwordForm.currentPassword = "";
  passwordForm.newPassword = "";
  passwordForm.confirmPassword = "";
  showCurrent.value = false;
  showNew.value = false;
  showConfirm.value = false;
}

function validatePassword() {
  if (!passwordForm.currentPassword) {
    notify(
      "warning",
      t("profile.currentRequiredTitle"),
      t("profile.currentRequiredMessage"),
    );
    return false;
  }

  if (!passwordForm.newPassword) {
    notify(
      "warning",
      t("profile.newRequiredTitle"),
      t("profile.newRequiredMessage"),
    );
    return false;
  }

  if (passwordForm.newPassword.length < 8) {
    notify(
      "warning",
      t("profile.passwordShortTitle"),
      t("profile.passwordShortMessage"),
    );
    return false;
  }

  if (
    passwordForm.newPassword !==
    passwordForm.confirmPassword
  ) {
    notify(
      "warning",
      t("profile.passwordMatchTitle"),
      t("profile.passwordMatchMessage"),
    );
    return false;
  }

  if (
    passwordForm.newPassword ===
    passwordForm.currentPassword
  ) {
    notify(
      "warning",
      t("profile.passwordSameTitle"),
      t("profile.passwordSameMessage"),
    );
    return false;
  }

  return true;
}

function askChangePassword() {
  if (!validatePassword()) {
    return;
  }

  passwordConfirmation.value = true;
}

async function performPasswordChange(
  { close } = {},
) {
  if (!validatePassword()) {
    close?.();
    passwordConfirmation.value = false;
    return;
  }

  changingPassword.value = true;

  try {
    await AuthService.changePassword({
      current_password:
        passwordForm.currentPassword,
      password:
        passwordForm.newPassword,
      password_confirmation:
        passwordForm.confirmPassword,
    });

    clearPassword();

    close?.();
    passwordConfirmation.value = false;

    notify(
      "success",
      t("profile.passwordSuccessTitle"),
      t("profile.passwordSuccessMessage"),
    );
  } catch (error) {
    close?.();
    passwordConfirmation.value = false;

    notify(
      "error",
      t("profile.passwordErrorTitle"),
      apiError(
        error,
        t("profile.passwordErrorMessage"),
      ),
    );
  } finally {
    changingPassword.value = false;
  }
}

onMounted(() => loadProfile(true));
</script>

<style scoped>
.sos-device-card{display:grid;gap:.8rem;padding:1.05rem;border:1px solid var(--border-light);border-radius:1rem;background:var(--bg-secondary);box-shadow:var(--shadow-sm)}
.sos-device-card .section-heading{margin-bottom:0}
.sos-device-information{display:grid;gap:.5rem}
.sos-device-information p{margin:0;color:var(--text-secondary);font-size:var(--bfp-font-secondary,.78rem);line-height:1.55}
.sos-device-information .sos-device-warning{color:var(--text-primary);border:1px solid rgba(217,119,6,.26);border-radius:.7rem;background:rgba(245,158,11,.06);padding:.65rem}
.sos-device-button{display:flex;align-items:center;justify-content:center;gap:.5rem;min-height:2.65rem;width:100%;border:0;border-radius:.7rem;padding:.65rem .85rem;font:inherit;font-size:var(--bfp-font-label,.81rem);font-weight:800;background:#c62828;color:#fff;cursor:pointer}
.sos-device-button.is-secondary{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-primary)}
.sos-device-button:disabled{opacity:.55;cursor:not-allowed}
.sos-device-message{margin:0;color:var(--text-secondary);font-size:.78rem;line-height:1.5;overflow-wrap:anywhere}

.profile-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1160px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.35rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.load-error,
.identity-card,
.card {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-bottom: 0.85rem;
  padding: 0.72rem 0.8rem;
  border-color: rgba(220, 38, 38, 0.22);
  border-radius: 0.82rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  display: inline-flex;
  width: 2.3rem;
  height: 2.3rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.72rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.identity-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem;
  border-radius: 1rem;
}

.identity-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.75rem;
  flex: 1 1 420px;
}

.avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.identity-avatar {
  display: grid;
  width: 4rem;
  height: 4rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid rgba(220, 38, 38, 0.2);
  border-radius: 1.2rem;
  background:
    linear-gradient(
      145deg,
      rgba(220, 38, 38, 0.12),
      rgba(220, 38, 38, 0.04)
    );
  color: #dc2626;
  font-size: var(--bfp-font-subtitle);
  font-weight: 900;
  letter-spacing: 0.03em;
}

.verified-dot {
  position: absolute;
  right: -0.25rem;
  bottom: -0.25rem;
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  border: 3px solid var(--bg-secondary);
  border-radius: 50%;
  background: #16a34a;
  color: #fff;
}

.identity-copy {
  min-width: 0;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.identity-copy h1 {
  margin: 0.16rem 0 0.28rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.18;
  overflow-wrap: anywhere;
}

.identity-meta {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.55rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.identity-meta > span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.28rem;
  overflow-wrap: anywhere;
}

.identity-meta svg {
  flex-shrink: 0;
}

.identity-side {
  display: flex;
  min-width: min(100%, 250px);
  flex: 0 1 280px;
  flex-direction: column;
  align-items: stretch;
  gap: 0.55rem;
}

.role-chip {
  display: inline-flex;
  align-self: flex-end;
  align-items: center;
  gap: 0.3rem;
  padding: 0.34rem 0.55rem;
  border: 1px solid rgba(22, 163, 74, 0.22);
  border-radius: 999px;
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
  font-size: var(--bfp-font-meta);
  font-weight: 820;
}

.completion-block {
  min-width: 0;
}

.completion-copy {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.completion-copy span,
.completion-block small {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.completion-copy strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
}

.completion-track {
  height: 0.42rem;
  overflow: hidden;
  margin-top: 0.3rem;
  border-radius: 999px;
  background: var(--bg-tertiary);
}

.completion-track span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: #16a34a;
  transition: width 0.2s ease;
}

.completion-block small {
  display: block;
  margin-top: 0.3rem;
  line-height: 1.4;
}

.profile-layout {
  display: grid;
  grid-template-columns:
    minmax(0, 1.3fr)
    minmax(min(100%, 360px), 0.7fr);
  gap: 0.85rem;
  min-width: 0;
  margin-top: 0.85rem;
  align-items: start;
}

.card {
  box-sizing: border-box;
  min-width: 0;
  padding: 1rem;
  border-radius: 1rem;
}

.profile-aside {
  display: grid;
  min-width: 0;
  gap: 0.85rem;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  gap: 0.58rem;
  min-width: 0;
  margin-bottom: 0.85rem;
}

.section-heading > div:last-child {
  min-width: 0;
}

.compact-heading {
  margin-bottom: 0.65rem;
}

.section-icon,
.guidance-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.section-icon {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: 0.75rem;
}

.guidance-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 0.7rem;
}

.section-heading h2 {
  margin: 0.08rem 0 0.14rem;
  font-size: var(--bfp-font-section);
  overflow-wrap: anywhere;
}

.section-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.form-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 230px), 1fr)
    );
  gap: 0.68rem;
  min-width: 0;
}

.field {
  display: flex;
  min-width: 0;
  max-width: 100%;
  flex-direction: column;
  gap: 0.32rem;
}

.field.full-width {
  grid-column: 1 / -1;
}

.field-label {
  display: flex;
  min-width: 0;
  align-items: center;
  justify-content: space-between;
  gap: 0.4rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
}

.field-label > span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.3rem;
}

.field-label small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 650;
}

.field input,
.password-control {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
}

.field input {
  min-height: 2.65rem;
  padding: 0.58rem 0.66rem;
  font-size: var(--bfp-font-label);
}

.field input:focus,
.password-control:focus-within {
  outline: none;
  border-color: rgba(255, 68, 68, 0.6);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.field input:disabled {
  opacity: 0.62;
  cursor: not-allowed;
}

.field input.readonly {
  color: var(--text-secondary);
  cursor: not-allowed;
}

.password-control {
  display: flex;
  min-width: 0;
  align-items: center;
  overflow: hidden;
}

.password-control input {
  min-width: 0;
  flex: 1;
  border: 0;
  border-radius: 0;
  outline: 0;
  background: transparent;
  box-shadow: none;
}

.password-control input:focus {
  box-shadow: none;
}

.password-control button {
  display: inline-flex;
  width: 2.4rem;
  height: 2.4rem;
  align-items: center;
  justify-content: center;
  flex: 0 0 2.4rem;
  margin-right: 0.12rem;
  border: 0;
  border-radius: 0.55rem;
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
}

.password-control button:hover {
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.profile-guidance,
.security-note {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  margin-top: 0.78rem;
  padding: 0.68rem;
  border-radius: 0.7rem;
}

.profile-guidance {
  border: 1px solid rgba(22, 163, 74, 0.2);
  background: rgba(22, 163, 74, 0.05);
}

.profile-guidance > div:last-child,
.security-note > div {
  min-width: 0;
}

.profile-guidance strong,
.security-note strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.profile-guidance p,
.security-note p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.security-note {
  margin: 0 0 0.75rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  background: rgba(37, 99, 235, 0.055);
}

.security-note > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
  color: #2563eb;
}

.social-password-panel {
  display: grid;
  gap: 0.7rem;
}

.social-password-summary {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  padding: 0.72rem;
  border: 1px solid rgba(22, 163, 74, 0.2);
  border-radius: 0.7rem;
  background: rgba(22, 163, 74, 0.055);
}

.social-password-summary > svg {
  flex-shrink: 0;
  color: #16a34a;
}

.social-password-summary strong,
.sign-in-method strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.social-password-summary p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.sign-in-methods {
  display: grid;
  gap: 0.5rem;
}

.sign-in-method {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: center;
  gap: 0.55rem;
  padding: 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
}

.provider-logo {
  display: block;
  width: 2rem;
  height: 2rem;
  flex: 0 0 2rem;
  object-fit: contain;
}

.sign-in-method small {
  display: block;
  margin-top: 0.08rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.sign-in-method a {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: #2563eb;
  font-size: var(--bfp-font-small);
  font-weight: 760;
  text-decoration: none;
}

.sign-in-method a:hover {
  text-decoration: underline;
}

.social-security-note {
  margin: 0;
}

.security-card .field + .field {
  margin-top: 0.62rem;
}

.password-rules {
  display: grid;
  gap: 0.38rem;
  margin-top: 0.7rem;
  padding: 0.65rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
}

.password-rule {
  display: flex;
  align-items: center;
  gap: 0.38rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.password-rule > svg {
  flex-shrink: 0;
}

.password-rule.valid {
  color: #16a34a;
}

.card-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
  margin-top: 0.8rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-light);
}

.security-actions {
  justify-content: flex-end;
}

.change-state {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  font-weight: 720;
}

.change-state.changed {
  color: #d97706;
}

.action-buttons {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 2.4rem;
  align-items: center;
  justify-content: center;
  gap: 0.34rem;
  padding: 0.5rem 0.68rem;
  border-radius: 0.6rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.primary-btn {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.secondary-btn {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.primary-btn:disabled,
.secondary-btn:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.account-tips ul {
  display: grid;
  gap: 0.5rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.account-tips li {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  min-width: 0;
  padding: 0.55rem 0.6rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.account-tips li > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
  color: #ea580c;
}

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.tone-green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.tone-orange {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.42rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background:
    linear-gradient(
      90deg,
      transparent,
      rgba(148, 163, 184, 0.16),
      transparent
    );
  animation: shimmer 1.2s infinite;
}

.avatar-skeleton {
  width: 100%;
  height: 100%;
  border-radius: 0;
}

.name-skeleton {
  width: min(16rem, 78%);
  height: 1.35rem;
  margin-top: 0.2rem;
}

.meta-skeleton {
  width: min(13rem, 68%);
  height: 0.62rem;
}

.completion-number-skeleton {
  width: 2.4rem;
  height: 0.75rem;
}

.input-skeleton {
  width: 100%;
  height: 2.65rem;
  border-radius: 0.62rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .identity-card,
.compact-ui .card {
  padding: 0.75rem;
}

.compact-ui .profile-layout {
  gap: 0.65rem;
}

.compact-ui .profile-aside {
  gap: 0.65rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@media (max-width: 980px) {
  .profile-layout {
    grid-template-columns: 1fr;
  }

  .profile-aside {
    grid-template-columns:
      repeat(
        auto-fit,
        minmax(min(100%, 320px), 1fr)
      );
  }
}

@media (max-width: 760px) {
  .identity-card {
    align-items: flex-start;
    flex-direction: column;
  }

  .identity-side {
    width: 100%;
    max-width: none;
    flex-basis: auto;
  }

  .role-chip {
    align-self: flex-start;
  }
}

@media (max-width: 620px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .field.full-width {
    grid-column: auto;
  }

  .card-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .change-state {
    align-self: flex-start;
  }

  .action-buttons {
    width: 100%;
    flex-direction: column-reverse;
  }

  .primary-btn,
  .secondary-btn {
    width: 100%;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
    width: auto;
  }
}

@media (max-width: 440px) {
  .identity-main {
    align-items: flex-start;
  }

  .identity-avatar {
    width: 3.45rem;
    height: 3.45rem;
    border-radius: 1rem;
  }

  .verified-dot {
    right: -0.3rem;
    bottom: -0.3rem;
  }
}
</style>
