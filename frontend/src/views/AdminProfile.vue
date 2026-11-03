<template>
  <AdminLayout v-slot="{ toggleSidebar }">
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
          <span class="load-error-icon">
            <CircleAlert :size="19" />
          </span>

          <div>
            <strong>
              {{
                usingLocalFallback
                  ? t('profile.fallbackTitle')
                  : t('profile.loadErrorTitle')
              }}
            </strong>
            <p>
              {{
                usingLocalFallback
                  ? t('profile.fallbackHelp')
                  : t('profile.loadErrorHelp')
              }}
            </p>
          </div>

          <button
            class="secondary-btn retry-btn"
            type="button"
            :disabled="profileLoading"
            @click="loadProfile(true)"
          >
            <RefreshCw :size="15" />
            {{ t('common.retry') }}
          </button>
        </section>

        <section class="identity-card">
          <div class="identity-main">
            <div class="avatar-wrap">
              <div class="identity-avatar">
                <span
                  v-if="profileLoading"
                  class="skeleton avatar-skeleton"
                ></span>
                <span v-else>{{ initials }}</span>
              </div>

              <span
                class="verified-dot"
                :title="t('profile.verifiedBfpAccount')"
              >
                <ShieldCheck :size="14" />
              </span>
            </div>

            <div class="identity-copy">
              <span class="eyebrow">
                {{ t('profile.bfpAccount') }}
              </span>

              <span
                v-if="profileLoading"
                class="skeleton name-skeleton"
              ></span>
              <h1 v-else>
                {{ profile.name || t('profile.bfpUser') }}
              </h1>

              <div class="identity-meta">
                <span>
                  <Mail :size="14" />
                  <span
                    v-if="profileLoading"
                    class="skeleton meta-skeleton"
                  ></span>
                  <template v-else>
                    {{ profile.email || t('profile.noEmail') }}
                  </template>
                </span>

                <span v-if="!profileLoading && profile.phone">
                  <Phone :size="14" />
                  {{ profile.phone }}
                </span>
              </div>
            </div>
          </div>

          <div class="identity-side">
            <span class="role-chip">
              <ShieldCheck :size="15" />
              {{ userRoleLabel || t('profile.bfpRole') }}
            </span>

            <div class="completion-block">
              <div class="completion-copy">
                <span>{{ t('profile.completion') }}</span>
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
                role="progressbar"
                :aria-label="t('profile.completion')"
                :aria-valuenow="profileLoading ? 0 : profileCompletion"
                aria-valuemin="0"
                aria-valuemax="100"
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
                    ? t('profile.checkingProfile')
                    : profileCompletion === 100
                      ? t('profile.completeHelp')
                      : t('profile.incompleteHelp')
                }}
              </small>
            </div>
          </div>
        </section>

        <div class="profile-layout">
          <div class="main-column">
            <section class="card personal-card">
              <div class="section-heading">
                <span class="section-icon tone-blue">
                  <ContactRound :size="19" />
                </span>
                <div>
                  <span class="section-eyebrow">
                    {{ t('profile.detailsEyebrow') }}
                  </span>
                  <h2>{{ t('profile.personalInfo') }}</h2>
                  <p>{{ t('profile.personalInfoHelp') }}</p>
                </div>
              </div>

              <div class="form-grid">
                <label class="field">
                  <span class="field-label">
                    <span>
                      <UserRound :size="14" />
                      {{ t('profile.fullName') }}
                    </span>
                    <small>{{ t('profile.required') }}</small>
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
                    maxlength="255"
                    :placeholder="t('profile.namePlaceholder')"
                    :disabled="savingProfile"
                  />
                </label>

                <label class="field">
                  <span class="field-label">
                    <span>
                      <Mail :size="14" />
                      {{ t('profile.email') }}
                    </span>
                    <small>{{ t('profile.readOnly') }}</small>
                  </span>

                  <span
                    v-if="profileLoading"
                    class="skeleton input-skeleton"
                  ></span>
                  <input
                    v-else
                    v-model="profile.email"
                    class="readonly"
                    type="email"
                    autocomplete="email"
                    readonly
                  />
                </label>

                <label class="field">
                  <span class="field-label">
                    <span>
                      <Phone :size="14" />
                      {{ t('profile.phone') }}
                    </span>
                    <small>{{ t('profile.optional') }}</small>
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
                    maxlength="40"
                    :placeholder="t('profile.phonePlaceholder')"
                    :disabled="savingProfile"
                  />
                </label>

                <label class="field full-width">
                  <span class="field-label">
                    <span>
                      <MapPin :size="14" />
                      {{ t('profile.address') }}
                    </span>
                    <small>{{ t('profile.optional') }}</small>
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
                    maxlength="500"
                    :placeholder="t('profile.addressPlaceholder')"
                    :disabled="savingProfile"
                  />
                </label>
              </div>

              <div class="profile-guidance">
                <span class="guidance-icon tone-green">
                  <BadgeCheck :size="18" />
                </span>
                <div>
                  <strong>{{ t('profile.accurateDetails') }}</strong>
                  <p>{{ t('profile.accurateDetailsHelp') }}</p>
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
                      ? t('profile.unsavedChanges')
                      : t('profile.noUnsavedChanges')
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
                    <RotateCcw :size="15" />
                    {{ t('profile.reset') }}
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
                        ? t('profile.saving')
                        : t('profile.saveProfile')
                    }}
                  </button>
                </div>
              </div>
            </section>

            <section class="card security-card">
              <div class="section-heading">
                <span class="section-icon tone-purple">
                  <KeyRound :size="19" />
                </span>
                <div>
                  <span class="section-eyebrow">
                    {{ t('profile.securityEyebrow') }}
                  </span>
                  <h2>
                    {{
                      canChangePassword
                        ? t('profile.changePassword')
                        : t('profile.socialPasswordTitle')
                    }}
                  </h2>
                  <p>
                    {{
                      canChangePassword
                        ? t('profile.changePasswordHelp')
                        : t('profile.socialPasswordHelp')
                    }}
                  </p>
                </div>
              </div>

              <template v-if="canChangePassword">
                <div class="security-note">
                  <ShieldCheck :size="17" />
                  <div>
                    <strong>{{ t('profile.sessionSecurity') }}</strong>
                    <p>{{ t('profile.sessionSecurityHelp') }}</p>
                  </div>
                </div>

                <div class="password-grid">
                  <label class="field">
                    <span class="field-label">
                      <span>
                        <LockKeyhole :size="14" />
                        {{ t('profile.currentPassword') }}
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
                          :size="16"
                        />
                      </button>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span>
                        <KeyRound :size="14" />
                        {{ t('profile.newPassword') }}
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
                          :size="16"
                        />
                      </button>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span>
                        <ShieldCheck :size="14" />
                        {{ t('profile.confirmPassword') }}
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
                          :size="16"
                        />
                      </button>
                    </div>
                  </label>
                </div>

                <div
                  v-if="passwordDirty"
                  class="password-checks"
                >
                  <span :class="{ passed: passwordChecks.hasMinimum }">
                    <component
                      :is="
                        passwordChecks.hasMinimum
                          ? CircleCheck
                          : Circle
                      "
                      :size="13"
                    />
                    {{ t('profile.minimumEight') }}
                  </span>
                  <span :class="{ passed: passwordChecks.matches }">
                    <component
                      :is="
                        passwordChecks.matches
                          ? CircleCheck
                          : Circle
                      "
                      :size="13"
                    />
                    {{ t('profile.passwordsMatch') }}
                  </span>
                  <span :class="{ passed: passwordChecks.different }">
                    <component
                      :is="
                        passwordChecks.different
                          ? CircleCheck
                          : Circle
                      "
                      :size="13"
                    />
                    {{ t('profile.differentPassword') }}
                  </span>
                </div>

                <div class="card-actions security-actions">
                  <span
                    class="change-state"
                    :class="{ changed: passwordDirty }"
                  >
                    <CircleDot :size="14" />
                    {{
                      passwordDirty
                        ? t('profile.passwordDraft')
                        : t('profile.passwordEmpty')
                    }}
                  </span>

                  <div class="action-buttons">
                    <button
                      class="secondary-btn"
                      type="button"
                      :disabled="changingPassword || !passwordDirty"
                      @click="clearPassword"
                    >
                      <X :size="15" />
                      {{ t('profile.clear') }}
                    </button>
                    <button
                      class="primary-btn"
                      type="button"
                      :disabled="changingPassword || !passwordReady"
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
                          ? t('profile.updating')
                          : t('profile.changePassword')
                      }}
                    </button>
                  </div>
                </div>
              </template>

              <div v-else class="social-password-panel">
                <div class="social-password-summary">
                  <Link2 :size="22" />
                  <div>
                    <strong>{{ t('profile.noLocalPassword') }}</strong>
                    <p>{{ t('profile.noLocalPasswordHelp') }}</p>
                  </div>
                </div>

                <div
                  v-if="socialProviders.length"
                  class="provider-list"
                >
                  <a
                    v-for="provider in socialProviders"
                    :key="provider"
                    :href="providerManageUrl(provider)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="provider-card"
                  >
                    <span class="provider-icon">
                      <Link2 :size="16" />
                    </span>
                    <span>
                      <strong>{{ providerLabel(provider) }}</strong>
                      <small>{{ t('profile.manageAccount') }}</small>
                    </span>
                    <ExternalLink :size="15" />
                  </a>
                </div>

                <div class="security-note social-security-note">
                  <ShieldCheck :size="17" />
                  <div>
                    <strong>{{ t('profile.providerPasswordPrivate') }}</strong>
                    <p>{{ t('profile.providerPasswordPrivateHelp') }}</p>
                  </div>
                </div>
              </div>
            </section>
          </div>

          <aside class="side-column">
            <section class="card operational-card">
              <div class="section-heading compact-heading">
                <span class="section-icon tone-red">
                  <BadgeInfo :size="19" />
                </span>
                <div>
                  <span class="section-eyebrow">
                    {{ t('profile.operationalEyebrow') }}
                  </span>
                  <h2>{{ t('profile.operationalIdentity') }}</h2>
                </div>
              </div>

              <div class="operational-list">
                <div>
                  <span class="info-icon tone-red">
                    <ShieldCheck :size="15" />
                  </span>
                  <p>
                    <span>{{ t('profile.role') }}</span>
                    <strong>{{ userRoleLabel || t('profile.bfpRole') }}</strong>
                  </p>
                </div>
                <div>
                  <span class="info-icon tone-blue">
                    <BadgeInfo :size="15" />
                  </span>
                  <p>
                    <span>{{ t('profile.rankPosition') }}</span>
                    <strong>{{ rankPosition }}</strong>
                  </p>
                </div>
                <div>
                  <span class="info-icon tone-orange">
                    <Building2 :size="15" />
                  </span>
                  <p>
                    <span>{{ t('profile.station') }}</span>
                    <strong>{{ operational.station }}</strong>
                  </p>
                </div>
                <div>
                  <span class="info-icon tone-green">
                    <MapPinned :size="15" />
                  </span>
                  <p>
                    <span>{{ t('profile.province') }}</span>
                    <strong>{{ operational.province }}</strong>
                  </p>
                </div>
              </div>

              <div class="readonly-note">
                <LockKeyhole :size="14" />
                <span>{{ t('profile.operationalReadOnly') }}</span>
              </div>
            </section>

            <section class="card tips-card">
              <div class="section-heading compact-heading">
                <span class="section-icon tone-green">
                  <Lightbulb :size="19" />
                </span>
                <div>
                  <span class="section-eyebrow">
                    {{ t('profile.accountTipsEyebrow') }}
                  </span>
                  <h2>{{ t('profile.accountTips') }}</h2>
                </div>
              </div>

              <ul>
                <li>
                  <Phone :size="15" />
                  <span>{{ t('profile.tipPhone') }}</span>
                </li>
                <li>
                  <MapPin :size="15" />
                  <span>{{ t('profile.tipAddress') }}</span>
                </li>
                <li>
                  <LockKeyhole :size="15" />
                  <span>
                    {{
                      canChangePassword
                        ? t('profile.tipPassword')
                        : t('profile.tipSocialPassword')
                    }}
                  </span>
                </li>
                <li>
                  <ShieldCheck :size="15" />
                  <span>{{ t('profile.tipPrivacy') }}</span>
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
  </AdminLayout>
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
  BadgeInfo,
  Building2,
  Circle,
  CircleAlert,
  CircleCheck,
  CircleDot,
  ContactRound,
  ExternalLink,
  Eye,
  EyeOff,
  KeyRound,
  Lightbulb,
  Link2,
  LoaderCircle,
  LockKeyhole,
  Mail,
  MapPin,
  MapPinned,
  Phone,
  RefreshCw,
  RotateCcw,
  Save,
  ShieldCheck,
  UserRound,
  X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { AuthService } from "../services/auth";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "profile.pageTitle": "BFP Profile",
    "profile.fallbackTitle": "Using your saved profile",
    "profile.fallbackHelp":
      "BFP-Alert could not reach the server, so the last locally saved account details are shown. Retry when the connection is available.",
    "profile.loadErrorTitle": "Profile unavailable",
    "profile.loadErrorHelp":
      "Your BFP account details could not be loaded. Retry to get the latest profile information.",
    "profile.bfpAccount": "BFP operational account",
    "profile.verifiedBfpAccount": "Verified BFP operational account",
    "profile.bfpUser": "BFP User",
    "profile.noEmail": "No email available",
    "profile.bfpRole": "BFP operational user",
    "profile.completion": "Profile completion",
    "profile.checkingProfile": "Checking profile details",
    "profile.completeHelp": "Your available contact profile is complete.",
    "profile.incompleteHelp":
      "Add optional contact details to keep your operational profile complete.",
    "profile.detailsEyebrow": "Account details",
    "profile.personalInfo": "Personal information",
    "profile.personalInfoHelp":
      "Keep your operational contact details accurate for coordination, accountability, and incident follow-up.",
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
    "profile.accurateDetails": "Keep operational details current",
    "profile.accurateDetailsHelp":
      "Email and BFP assignment information are read-only here. Name, phone number, and address use the existing account profile service.",
    "profile.unsavedChanges": "Unsaved profile changes",
    "profile.noUnsavedChanges": "Profile is up to date",
    "profile.reset": "Reset",
    "profile.saving": "Saving...",
    "profile.saveProfile": "Save profile",
    "profile.securityEyebrow": "Account security",
    "profile.changePassword": "Change password",
    "profile.changePasswordHelp":
      "Use at least 8 characters and choose a password different from your current one.",
    "profile.socialPasswordTitle": "Connected sign-in security",
    "profile.socialPasswordHelp":
      "This account is using a connected sign-in provider for the current authentication method.",
    "profile.sessionSecurity": "Other sessions are protected",
    "profile.sessionSecurityHelp":
      "After a successful password change, other active sessions are signed out according to the current authentication policy.",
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
    "profile.differentPassword": "Different from current password",
    "profile.passwordDraft": "Password fields have changes",
    "profile.passwordEmpty": "No password change in progress",
    "profile.clear": "Clear",
    "profile.updating": "Updating...",
    "profile.noLocalPassword": "Password is managed by your sign-in provider",
    "profile.noLocalPasswordHelp":
      "BFP-Alert does not see or change your Google or Facebook password. Manage it directly with the connected provider.",
    "profile.manageAccount": "Manage provider security",
    "profile.providerPasswordPrivate": "Provider password stays private",
    "profile.providerPasswordPrivateHelp":
      "Change a Google or Facebook password only through that provider's account settings.",
    "profile.operationalEyebrow": "BFP assignment",
    "profile.operationalIdentity": "Operational identity",
    "profile.role": "System role",
    "profile.rankPosition": "Rank / Position",
    "profile.station": "Assigned station",
    "profile.province": "Province",
    "profile.operationalReadOnly":
      "Role and assignment information is controlled by authorized BFP administration and cannot be edited from this profile page.",
    "profile.accountTipsEyebrow": "Account reminders",
    "profile.accountTips": "Profile & security tips",
    "profile.tipPassword": "Never share your BFP-Alert password with another person.",
    "profile.tipSocialPassword":
      "Connected-provider passwords remain outside BFP-Alert.",
    "profile.tipPhone":
      "Keep your phone number current for operational coordination.",
    "profile.tipAddress":
      "Review your saved address whenever your personal details change.",
    "profile.tipPrivacy":
      "Use your own account and sign out after using a shared device.",
    "profile.nameRequiredTitle": "Name required",
    "profile.nameRequiredMessage":
      "Enter your full name before saving your profile.",
    "profile.saveSuccessTitle": "Profile updated",
    "profile.saveSuccessMessage":
      "Your personal information was saved successfully.",
    "profile.saveErrorTitle": "Unable to save profile",
    "profile.saveErrorMessage": "Your profile changes could not be saved.",
    "profile.currentRequiredTitle": "Current password required",
    "profile.currentRequiredMessage": "Enter your current password first.",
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
    "profile.passwordSuccessMessage": "Your password was updated successfully.",
    "profile.passwordErrorTitle": "Unable to change password",
    "profile.passwordErrorMessage": "Your password could not be changed.",
    "profile.loadErrorNoticeTitle": "Unable to load profile",
    "profile.loadErrorNoticeMessage": "Your profile could not be loaded.",
    "profile.resetConfirmTitle": "Discard profile changes?",
    "profile.resetConfirmDescription":
      "Your unsaved name, phone number, and address changes will be restored to the last profile loaded or successfully saved.",
    "profile.resetConfirmButton": "Discard changes",
    "profile.passwordConfirmTitle": "Change your password?",
    "profile.passwordConfirmDescription":
      "After the password changes, your other active sessions will be signed out according to the current authentication policy.",
    "profile.passwordConfirmButton": "Change password",
    "common.retry": "Retry",
    "common.notRecorded": "Not recorded",
  },
  fil: {
    "profile.pageTitle": "BFP Profile",
    "profile.fallbackTitle": "Ginagamit ang naka-save mong profile",
    "profile.fallbackHelp":
      "Hindi maabot ng BFP-Alert ang server kaya ipinapakita ang huling locally saved account details. Subukan muli kapag available ang connection.",
    "profile.loadErrorTitle": "Hindi available ang profile",
    "profile.loadErrorHelp":
      "Hindi ma-load ang BFP account details. Subukan muli upang makuha ang pinakabagong profile information.",
    "profile.bfpAccount": "BFP operational account",
    "profile.verifiedBfpAccount": "Verified na BFP operational account",
    "profile.bfpUser": "BFP User",
    "profile.noEmail": "Walang available na email",
    "profile.bfpRole": "BFP operational user",
    "profile.completion": "Profile completion",
    "profile.checkingProfile": "Sinusuri ang profile details",
    "profile.completeHelp": "Kumpleto ang available mong contact profile.",
    "profile.incompleteHelp":
      "Magdagdag ng optional contact details upang manatiling kumpleto ang operational profile.",
    "profile.detailsEyebrow": "Account details",
    "profile.personalInfo": "Personal na impormasyon",
    "profile.personalInfoHelp":
      "Panatilihing tama ang operational contact details para sa coordination, accountability, at incident follow-up.",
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
    "profile.accurateDetails": "Panatilihing current ang operational details",
    "profile.accurateDetailsHelp":
      "Read-only dito ang email at BFP assignment information. Ginagamit ng name, phone number, at address ang existing account profile service.",
    "profile.unsavedChanges": "May hindi pa nase-save na profile changes",
    "profile.noUnsavedChanges": "Updated ang profile",
    "profile.reset": "I-reset",
    "profile.saving": "Sine-save...",
    "profile.saveProfile": "I-save ang profile",
    "profile.securityEyebrow": "Account security",
    "profile.changePassword": "Palitan ang password",
    "profile.changePasswordHelp":
      "Gumamit ng hindi bababa sa 8 characters at pumili ng password na iba sa kasalukuyan.",
    "profile.socialPasswordTitle": "Connected sign-in security",
    "profile.socialPasswordHelp":
      "Gumagamit ang account na ito ng connected sign-in provider para sa kasalukuyang authentication method.",
    "profile.sessionSecurity": "Protektado ang ibang sessions",
    "profile.sessionSecurityHelp":
      "Pagkatapos ng successful password change, isi-sign out ang iba pang active sessions ayon sa current authentication policy.",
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
    "profile.differentPassword": "Iba sa kasalukuyang password",
    "profile.passwordDraft": "May pagbabago sa password fields",
    "profile.passwordEmpty": "Walang password change na ginagawa",
    "profile.clear": "I-clear",
    "profile.updating": "Ina-update...",
    "profile.noLocalPassword": "Ang password ay mina-manage ng sign-in provider",
    "profile.noLocalPasswordHelp":
      "Hindi nakikita o binabago ng BFP-Alert ang Google o Facebook password. Sa connected provider ito i-manage.",
    "profile.manageAccount": "I-manage ang provider security",
    "profile.providerPasswordPrivate": "Pribado ang provider password",
    "profile.providerPasswordPrivateHelp":
      "Sa account settings lamang ng Google o Facebook dapat palitan ang provider password.",
    "profile.operationalEyebrow": "BFP assignment",
    "profile.operationalIdentity": "Operational identity",
    "profile.role": "System role",
    "profile.rankPosition": "Rank / Position",
    "profile.station": "Nakatalagang estasyon",
    "profile.province": "Probinsya",
    "profile.operationalReadOnly":
      "Ang role at assignment information ay kontrolado ng awtorisadong BFP administration at hindi mae-edit mula sa profile page na ito.",
    "profile.accountTipsEyebrow": "Account reminders",
    "profile.accountTips": "Profile at security tips",
    "profile.tipPassword": "Huwag ibahagi sa ibang tao ang iyong BFP-Alert password.",
    "profile.tipSocialPassword":
      "Nananatili sa labas ng BFP-Alert ang connected-provider passwords.",
    "profile.tipPhone":
      "Panatilihing current ang phone number para sa operational coordination.",
    "profile.tipAddress":
      "Suriin ang naka-save na address kapag nagbago ang personal details.",
    "profile.tipPrivacy":
      "Gamitin ang sarili mong account at mag-sign out pagkatapos gumamit ng shared device.",
    "profile.nameRequiredTitle": "Kailangan ang pangalan",
    "profile.nameRequiredMessage":
      "Ilagay ang buong pangalan bago i-save ang profile.",
    "profile.saveSuccessTitle": "Na-update ang profile",
    "profile.saveSuccessMessage":
      "Matagumpay na na-save ang personal information.",
    "profile.saveErrorTitle": "Hindi ma-save ang profile",
    "profile.saveErrorMessage": "Hindi ma-save ang profile changes.",
    "profile.currentRequiredTitle": "Kailangan ang kasalukuyang password",
    "profile.currentRequiredMessage": "Ilagay muna ang kasalukuyang password.",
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
    "profile.passwordSuccessMessage": "Matagumpay na na-update ang password.",
    "profile.passwordErrorTitle": "Hindi mapalitan ang password",
    "profile.passwordErrorMessage": "Hindi ma-update ang password.",
    "profile.loadErrorNoticeTitle": "Hindi ma-load ang profile",
    "profile.loadErrorNoticeMessage": "Hindi ma-load ang iyong profile.",
    "profile.resetConfirmTitle": "I-discard ang profile changes?",
    "profile.resetConfirmDescription":
      "Ibabalik ang hindi pa nase-save na name, phone number, at address sa huling profile na na-load o matagumpay na na-save.",
    "profile.resetConfirmButton": "I-discard ang changes",
    "profile.passwordConfirmTitle": "Palitan ang password?",
    "profile.passwordConfirmDescription":
      "Pagkatapos mapalitan ang password, isi-sign out ang iba pang active sessions ayon sa current authentication policy.",
    "profile.passwordConfirmButton": "Palitan ang password",
    "common.retry": "Subukan muli",
    "common.notRecorded": "Walang naitala",
  },
};

const {
  theme,
  compactLayout,
  reducedMotion,
  toggleTheme,
} = useTheme();
const { t } = useI18n(messages);
const { setUser, userRoleLabel } = useAuth();

const profileLoading = ref(true);
const savingProfile = ref(false);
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

const operational = reactive({
  rank: "",
  position: "",
  station: "",
  province: "",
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
  const name = String(profile.name || t("profile.bfpUser")).trim();
  return (
    name
      .split(/\s+/)
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase())
      .join("") || "BF"
  );
});

const profileCompletion = computed(() => {
  const fields = [
    profile.name,
    profile.email,
    profile.phone,
    profile.address,
  ];
  const complete = fields.filter((value) =>
    String(value || "").trim(),
  ).length;
  return Math.round((complete / fields.length) * 100);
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
  hasMinimum: passwordForm.newPassword.length >= 8,
  matches:
    Boolean(passwordForm.newPassword) &&
    passwordForm.newPassword === passwordForm.confirmPassword,
  different:
    Boolean(passwordForm.newPassword) &&
    passwordForm.newPassword !== passwordForm.currentPassword,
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

const rankPosition = computed(() => {
  const parts = [operational.rank, operational.position].filter(Boolean);
  return parts.join(" · ") || t("common.notRecorded");
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors && typeof errors === "object") {
    const first = Object.values(errors).flat().find(Boolean);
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

  operational.rank = userData?.rank || "";
  operational.position =
    userData?.position || userData?.department || "";
  operational.station =
    userData?.station?.name ||
    userData?.station_name ||
    t("common.notRecorded");
  operational.province =
    userData?.province || t("common.notRecorded");

  applyAuthMethods(userData);

  if (snapshot) {
    Object.assign(originalProfile, next);
  }
}

async function loadProfile(showNotice = true) {
  profileLoading.value = true;
  loadError.value = false;
  usingLocalFallback.value = false;

  try {
    const userData = await AuthService.getCurrentUser();
    applyProfile(userData);
    setUser(userData);
  } catch (error) {
    loadError.value = true;

    const savedUser = localStorage.getItem("user");
    if (savedUser) {
      try {
        const localUser = JSON.parse(savedUser);
        applyProfile(localUser);
        usingLocalFallback.value = true;
      } catch {
        // Keep the current safe empty state if local data is invalid.
      }
    }

    if (showNotice) {
      notify(
        "error",
        t("profile.loadErrorNoticeTitle"),
        apiError(error, t("profile.loadErrorNoticeMessage")),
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

  if (!profileDirty.value) return;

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
    } else {
      Object.assign(originalProfile, profilePayload(profile));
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
      apiError(error, t("profile.saveErrorMessage")),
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
  Object.assign(profile, profilePayload(originalProfile));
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

  if (passwordForm.newPassword !== passwordForm.confirmPassword) {
    notify(
      "warning",
      t("profile.passwordMatchTitle"),
      t("profile.passwordMatchMessage"),
    );
    return false;
  }

  if (passwordForm.newPassword === passwordForm.currentPassword) {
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
  if (!validatePassword()) return;
  passwordConfirmation.value = true;
}

async function performPasswordChange({ close } = {}) {
  if (!validatePassword()) {
    close?.();
    passwordConfirmation.value = false;
    return;
  }

  changingPassword.value = true;

  try {
    await AuthService.changePassword({
      current_password: passwordForm.currentPassword,
      password: passwordForm.newPassword,
      password_confirmation: passwordForm.confirmPassword,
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
      apiError(error, t("profile.passwordErrorMessage")),
    );
  } finally {
    changingPassword.value = false;
  }
}

onMounted(() => loadProfile(true));
</script>

<style scoped>
.profile-page {
  width: 100%;
  min-width: 0;
  min-height: 100%;
  overflow-x: clip;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1200px, 100%);
  max-width: 100%;
  min-width: 0;
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.identity-card,
.card,
.load-error {
  box-sizing: border-box;
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  margin-bottom: 0.6rem;
  padding: 0.62rem;
  border-color: rgba(234, 88, 12, 0.2);
  border-radius: 0.68rem;
  background: rgba(234, 88, 12, 0.045);
}

.load-error-icon {
  display: grid;
  width: 2.25rem;
  height: 2.25rem;
  place-items: center;
  border-radius: 0.55rem;
  background: rgba(234, 88, 12, 0.1);
  color: #ea580c;
}

.load-error strong,
.load-error p {
  display: block;
  margin: 0;
}

.load-error strong {
  font-size: var(--bfp-font-small);
}

.load-error p {
  margin-top: 0.06rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.identity-card {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(245px, 0.42fr);
  gap: 0.75rem;
  align-items: center;
  padding: 0.78rem;
  border-radius: 0.82rem;
  background:
    linear-gradient(110deg, rgba(220, 38, 38, 0.055), transparent 38%),
    var(--bg-secondary);
}

.identity-main {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.68rem;
}

.avatar-wrap {
  position: relative;
  flex: 0 0 auto;
}

.identity-avatar {
  display: grid;
  width: 3.3rem;
  height: 3.3rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid rgba(220, 38, 38, 0.18);
  border-radius: 0.85rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
  font-size: 0.92rem;
  font-weight: 900;
  letter-spacing: 0.02em;
}

.verified-dot {
  position: absolute;
  right: -0.22rem;
  bottom: -0.18rem;
  display: grid;
  width: 1.45rem;
  height: 1.45rem;
  place-items: center;
  border: 3px solid var(--bg-secondary);
  border-radius: 50%;
  background: #16a34a;
  color: white;
}

.identity-copy {
  min-width: 0;
}

.eyebrow,
.section-eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.055em;
  text-transform: uppercase;
}

.identity-copy h1 {
  overflow: hidden;
  margin: 0.05rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.2;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.identity-meta {
  display: flex;
  min-width: 0;
  flex-wrap: wrap;
  gap: 0.28rem 0.65rem;
  margin-top: 0.2rem;
}

.identity-meta > span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.22rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.identity-side {
  display: grid;
  min-width: 0;
  gap: 0.45rem;
}

.role-chip {
  display: inline-flex;
  min-height: 1.65rem;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  justify-self: end;
  padding: 0.16rem 0.48rem;
  border: 1px solid rgba(220, 38, 38, 0.18);
  border-radius: 999px;
  background: rgba(220, 38, 38, 0.07);
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 800;
}

.completion-block {
  min-width: 0;
  padding: 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.completion-copy {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.35rem;
}

.completion-copy span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 720;
}

.completion-copy strong {
  color: #dc2626;
  font-size: var(--bfp-font-meta);
}

.completion-track {
  height: 0.32rem;
  margin-top: 0.3rem;
  overflow: hidden;
  border-radius: 999px;
  background: var(--bg-tertiary);
}

.completion-track > span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: #dc2626;
  transition: width 0.2s ease;
}

.completion-block small {
  display: block;
  margin-top: 0.28rem;
  color: var(--text-tertiary);
  font-size: 0.56rem;
  line-height: 1.35;
}

.profile-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(270px, 0.34fr);
  gap: 0.62rem;
  align-items: start;
  margin-top: 0.62rem;
}

.main-column,
.side-column {
  display: grid;
  min-width: 0;
  gap: 0.62rem;
}

.side-column {
  position: sticky;
  top: 83px;
}

.card {
  padding: 0.72rem;
  border-radius: 0.76rem;
}

.section-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
  margin-bottom: 0.68rem;
}

.compact-heading {
  margin-bottom: 0.54rem;
}

.section-heading > div:last-child {
  min-width: 0;
}

.section-icon,
.guidance-icon,
.info-icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
}

.section-icon {
  width: 2.15rem;
  height: 2.15rem;
  border-radius: 0.56rem;
}

.section-heading h2 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-section);
  line-height: 1.25;
}

.section-heading p {
  margin: 0.07rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.form-grid,
.password-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.48rem;
}

.password-grid {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.field {
  display: grid;
  min-width: 0;
  align-content: start;
  gap: 0.22rem;
}

.field.full-width {
  grid-column: 1 / -1;
}

.field-label {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.35rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.field-label > span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.22rem;
}

.field-label small {
  flex: 0 0 auto;
  color: var(--text-tertiary);
  font-size: 0.54rem;
  font-weight: 650;
}

.field input,
.password-control {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
}

.field input {
  min-height: 2.35rem;
  padding: 0.5rem 0.56rem;
  font-size: var(--bfp-font-meta);
}

.field input:focus,
.password-control:focus-within {
  outline: 0;
  border-color: rgba(220, 38, 38, 0.42);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.045);
}

.field input.readonly {
  color: var(--text-secondary);
  background:
    linear-gradient(0deg, rgba(100, 116, 139, 0.035), rgba(100, 116, 139, 0.035)),
    var(--bg-primary);
  cursor: not-allowed;
}

.password-control {
  display: flex;
  min-height: 2.35rem;
  align-items: center;
}

.password-control input {
  min-width: 0;
  min-height: 2.2rem;
  flex: 1;
  padding: 0.48rem 0 0.48rem 0.56rem;
  border: 0;
  outline: 0;
  background: transparent;
  box-shadow: none;
}

.password-control button {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  flex: 0 0 2.05rem;
  margin-right: 0.12rem;
  padding: 0;
  border: 0;
  border-radius: 0.45rem;
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
}

.password-control button:hover {
  background: var(--bg-tertiary);
  color: #dc2626;
}

.profile-guidance,
.security-note,
.readonly-note {
  display: flex;
  align-items: flex-start;
  gap: 0.4rem;
  margin-top: 0.58rem;
  padding: 0.48rem;
  border-radius: 0.55rem;
}

.profile-guidance {
  border: 1px solid rgba(22, 163, 74, 0.16);
  background: rgba(22, 163, 74, 0.045);
}

.guidance-icon {
  width: 1.9rem;
  height: 1.9rem;
  border-radius: 0.48rem;
}

.profile-guidance strong,
.security-note strong {
  display: block;
  font-size: var(--bfp-font-small);
}

.profile-guidance p,
.security-note p {
  margin: 0.06rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.42;
}

.security-note {
  margin-top: 0;
  margin-bottom: 0.55rem;
  border: 1px solid rgba(37, 99, 235, 0.16);
  background: rgba(37, 99, 235, 0.045);
  color: #2563eb;
}

.security-note > svg {
  flex: 0 0 auto;
}

.password-checks {
  display: flex;
  flex-wrap: wrap;
  gap: 0.28rem;
  margin-top: 0.48rem;
}

.password-checks span {
  display: inline-flex;
  min-height: 1.55rem;
  align-items: center;
  gap: 0.18rem;
  padding: 0.12rem 0.34rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-tertiary);
  font-size: 0.55rem;
  font-weight: 700;
}

.password-checks span.passed {
  border-color: rgba(22, 163, 74, 0.18);
  background: rgba(22, 163, 74, 0.065);
  color: #15803d;
}

.card-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.55rem;
  margin-top: 0.62rem;
  padding-top: 0.58rem;
  border-top: 1px solid var(--border-light);
}

.action-buttons {
  display: flex;
  align-items: center;
  gap: 0.36rem;
}

.change-state {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.22rem;
  color: var(--text-tertiary);
  font-size: 0.56rem;
  font-weight: 700;
}

.change-state.changed {
  color: #ca8a04;
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  justify-content: center;
  gap: 0.28rem;
  box-sizing: border-box;
  padding: 0.4rem 0.58rem;
  border-radius: 0.52rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.primary-btn {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: white;
}

.primary-btn:hover:not(:disabled) {
  border-color: #b91c1c;
  background: #b91c1c;
}

.secondary-btn {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.secondary-btn:hover:not(:disabled) {
  border-color: rgba(220, 38, 38, 0.22);
  color: #dc2626;
}

.primary-btn:disabled,
.secondary-btn:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.operational-list {
  display: grid;
  gap: 0.32rem;
}

.operational-list > div {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.34rem;
  align-items: center;
  padding: 0.4rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
}

.info-icon {
  width: 1.8rem;
  height: 1.8rem;
  border-radius: 0.46rem;
}

.operational-list p,
.operational-list span,
.operational-list strong {
  display: block;
  min-width: 0;
  margin: 0;
}

.operational-list p > span {
  color: var(--text-tertiary);
  font-size: 0.53rem;
  font-weight: 700;
  text-transform: uppercase;
}

.operational-list strong {
  overflow-wrap: anywhere;
  margin-top: 0.04rem;
  font-size: var(--bfp-font-small);
  line-height: 1.3;
}

.readonly-note {
  margin-top: 0.42rem;
  border: 1px dashed rgba(220, 38, 38, 0.2);
  background: rgba(220, 38, 38, 0.035);
  color: var(--text-secondary);
  font-size: 0.55rem;
  line-height: 1.4;
}

.readonly-note svg {
  flex: 0 0 auto;
  color: #dc2626;
}

.tips-card ul {
  display: grid;
  gap: 0.34rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.tips-card li {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.3rem;
  align-items: start;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.tips-card li svg {
  margin-top: 0.04rem;
  color: #dc2626;
}

.social-password-panel {
  display: grid;
  gap: 0.48rem;
}

.social-password-summary {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.45rem;
  align-items: center;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.social-password-summary > svg {
  color: #7c3aed;
}

.social-password-summary strong,
.social-password-summary p {
  display: block;
  margin: 0;
}

.social-password-summary strong {
  font-size: var(--bfp-font-small);
}

.social-password-summary p {
  margin-top: 0.06rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.provider-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.38rem;
}

.provider-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.34rem;
  align-items: center;
  min-width: 0;
  padding: 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  text-decoration: none;
}

.provider-card:hover {
  border-color: rgba(124, 58, 237, 0.23);
}

.provider-icon {
  display: grid;
  width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  border-radius: 0.45rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.provider-card strong,
.provider-card small {
  display: block;
}

.provider-card strong {
  font-size: var(--bfp-font-small);
}

.provider-card small {
  margin-top: 0.03rem;
  color: var(--text-tertiary);
  font-size: 0.53rem;
}

.social-security-note {
  margin: 0;
}

.tone-red {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.tone-blue {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.tone-purple {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.tone-green {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.tone-orange {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.34rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(
    90deg,
    transparent,
    rgba(148, 163, 184, 0.16),
    transparent
  );
  animation: shimmer 1.15s infinite;
}

.avatar-skeleton {
  width: 100%;
  height: 100%;
}

.name-skeleton {
  width: min(250px, 60vw);
  height: 1rem;
  margin-top: 0.16rem;
}

.meta-skeleton {
  width: 10rem;
  height: 0.52rem;
}

.completion-number-skeleton {
  width: 2rem;
  height: 0.65rem;
}

.input-skeleton {
  width: 100%;
  height: 2.35rem;
  border-radius: 0.52rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .page-content {
  padding-top: 0.72rem;
}

.compact-ui .identity-card,
.compact-ui .card {
  padding-top: 0.58rem;
  padding-bottom: 0.58rem;
}

.compact-ui .profile-layout,
.compact-ui .main-column,
.compact-ui .side-column {
  gap: 0.45rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: 0.001ms !important;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 1000px) {
  .profile-layout {
    grid-template-columns: 1fr;
  }

  .side-column {
    position: static;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 760px) {
  .identity-card {
    grid-template-columns: 1fr;
  }

  .identity-side {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: center;
  }

  .role-chip {
    justify-self: start;
  }

  .password-grid {
    grid-template-columns: 1fr;
  }

  .side-column {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 620px) {
  .page-content {
    padding: 0.68rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .retry-btn {
    grid-column: 1 / -1;
    width: 100%;
  }

  .identity-card {
    padding: 0.62rem;
  }

  .identity-side {
    grid-template-columns: 1fr;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .field.full-width {
    grid-column: 1;
  }

  .card-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .action-buttons {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: 100%;
  }

  .action-buttons > button {
    width: 100%;
  }

  .provider-list {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 420px) {
  .page-content {
    padding: 0.52rem;
  }

  .identity-main {
    align-items: flex-start;
  }

  .identity-avatar {
    width: 2.8rem;
    height: 2.8rem;
  }

  .identity-meta {
    display: grid;
    gap: 0.2rem;
  }

  .action-buttons {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .profile-page *,
  .profile-page *::before,
  .profile-page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
