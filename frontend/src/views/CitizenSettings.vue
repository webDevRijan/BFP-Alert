<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="settings-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('settings.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <span v-if="settingsLoaded && settingsDirty" class="unsaved-chip">
            <CircleDot :size="14" />
            {{ t("settings.unsaved") }}
          </span>

          <button
            type="button"
            class="action-btn save-action"
            :disabled="
              initialLoading || !settingsLoaded || saving || !settingsDirty
            "
            @click="saveSettings"
          >
            <LoaderCircle v-if="saving" :size="17" class="spinning" />
            <Save v-else :size="17" />

            <span>
              {{ saving ? t("settings.saving") : t("settings.save") }}
            </span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section
          v-if="loadError && !initialLoading"
          class="load-error"
          role="status"
        >
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>

          <div>
            <strong>{{ t("settings.loadErrorTitle") }}</strong>
            <p>{{ loadErrorMessage }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            :disabled="initialLoading"
            @click="loadSettings"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="settings-hero">
          <div class="hero-copy">
            <span class="eyebrow">
              {{ t("settings.personalizationCenter") }}
            </span>
            <h1>{{ t("settings.heroTitle") }}</h1>
            <p>{{ t("settings.heroHelp") }}</p>

            <div class="hero-meta">
              <span>
                <CloudCog :size="15" />
                {{ t("settings.accountSaved") }}
              </span>

              <span>
                <Accessibility :size="15" />
                {{ t("settings.accessibilityReady") }}
              </span>

              <span>
                <Languages :size="15" />
                {{ t("settings.bilingual") }}
              </span>
            </div>
          </div>

          <div class="hero-visual" aria-hidden="true">
            <div class="visual-core">
              <SlidersHorizontal :size="52" stroke-width="1.7" />
            </div>

            <span class="visual-node node-bell">
              <Bell :size="19" />
            </span>
            <span class="visual-node node-map">
              <MapPin :size="19" />
            </span>
            <span class="visual-node node-eye">
              <Eye :size="19" />
            </span>
            <span class="visual-node node-shield">
              <ShieldCheck :size="19" />
            </span>
          </div>
        </section>

        <section class="settings-shell">
          <nav
            class="category-nav"
            :aria-label="t('settings.categoryNavigation')"
          >
            <div class="category-nav-head">
              <span class="eyebrow">
                {{ t("settings.categoriesEyebrow") }}
              </span>
              <strong>{{ t("settings.categoriesTitle") }}</strong>
            </div>

            <button
              v-for="category in categories"
              :key="category.key"
              type="button"
              class="category-btn"
              :class="{ active: activeCategory === category.key }"
              @click="activeCategory = category.key"
            >
              <span class="category-icon" :class="category.tone">
                <component :is="category.icon" :size="18" />
              </span>

              <span class="category-copy">
                <strong>{{ category.label }}</strong>
                <small>{{ category.description }}</small>
              </span>

              <ChevronRight :size="17" />
            </button>

            <div
              v-if="settingsLoaded"
              class="save-state"
              :class="{ changed: settingsDirty }"
            >
              <CircleDot :size="14" />
              <span>
                {{
                  settingsDirty
                    ? t("settings.unsavedHelp")
                    : t("settings.savedState")
                }}
              </span>
            </div>
          </nav>

          <section class="settings-content" :aria-label="activeCategoryLabel">
            <!-- Notifications -->
            <template v-if="activeCategory === 'notifications'">
              <div class="content-heading">
                <div class="section-icon tone-red">
                  <Bell :size="20" />
                </div>

                <div>
                  <span class="eyebrow">
                    {{ t("settings.notificationsEyebrow") }}
                  </span>
                  <h2>{{ t("settings.notificationsTitle") }}</h2>
                  <p>{{ t("settings.notificationsHelp") }}</p>
                </div>
              </div>

              <div
                v-if="!settingsLoaded && !initialLoading"
                class="unavailable-state"
              >
                <CircleAlert :size="28" />
                <h3>{{ t("settings.unavailableTitle") }}</h3>
                <p>{{ t("settings.unavailableHelp") }}</p>
              </div>

              <template v-else>
                <div class="settings-list">
                  <label
                    v-for="item in notificationToggles"
                    :key="item.key"
                    class="toggle-row"
                    :class="{
                      disabled: item.disabledWhen && item.disabledWhen(),
                    }"
                  >
                    <div class="toggle-copy">
                      <span class="row-icon" :class="item.tone">
                        <component :is="item.icon" :size="17" />
                      </span>

                      <span>
                        <strong>{{ item.label }}</strong>
                        <small>{{ item.description }}</small>

                        <span
                          v-if="item.badge"
                          class="inline-badge"
                          :class="item.badgeTone"
                        >
                          {{ item.badge }}
                        </span>
                      </span>
                    </div>

                    <span
                      v-if="initialLoading"
                      class="skeleton toggle-skeleton"
                    ></span>

                    <span v-else class="switch">
                      <input
                        v-model="settings[item.key]"
                        type="checkbox"
                        :disabled="
                          saving || (item.disabledWhen && item.disabledWhen())
                        "
                      />
                      <span class="switch-track"></span>
                    </span>
                  </label>
                </div>

                <div class="delivery-grid">
                  <article class="delivery-card">
                    <div class="delivery-head">
                      <span class="delivery-icon tone-blue">
                        <Mail :size="18" />
                      </span>

                      <div>
                        <strong>{{ t("settings.emailDelivery") }}</strong>
                        <p>{{ t("settings.emailDeliveryHelp") }}</p>
                      </div>

                      <span
                        v-if="initialLoading"
                        class="skeleton capability-skeleton"
                      ></span>

                      <span
                        v-else
                        class="capability-badge"
                        :class="{
                          available: capabilities.email_delivery_available,
                        }"
                      >
                        {{
                          capabilities.email_delivery_available
                            ? t("settings.available")
                            : t("settings.notConfigured")
                        }}
                      </span>
                    </div>
                  </article>

                  <article class="delivery-card">
                    <div class="delivery-head">
                      <span class="delivery-icon tone-orange">
                        <MessageSquareText :size="18" />
                      </span>

                      <div>
                        <strong>{{ t("settings.smsDelivery") }}</strong>
                        <p>{{ t("settings.smsDeliveryHelp") }}</p>
                      </div>

                      <span
                        v-if="initialLoading"
                        class="skeleton capability-skeleton"
                      ></span>

                      <span
                        v-else
                        class="capability-badge"
                        :class="{
                          available: capabilities.sms_delivery_available,
                        }"
                      >
                        {{
                          capabilities.sms_delivery_available
                            ? t("settings.available")
                            : t("settings.notConfigured")
                        }}
                      </span>
                    </div>
                  </article>
                </div>

                <PushSettingsCard
                  :delivery-available="capabilities.push_delivery_available"
                  :parent-loading="initialLoading"
                  @updated="handlePushUpdated"
                />
              </template>
            </template>

            <!-- Nearby/location -->
            <template v-else-if="activeCategory === 'location'">
              <div class="content-heading">
                <div class="section-icon tone-blue">
                  <MapPinned :size="20" />
                </div>

                <div>
                  <span class="eyebrow">
                    {{ t("settings.locationEyebrow") }}
                  </span>
                  <h2>{{ t("settings.locationTitle") }}</h2>
                  <p>{{ t("settings.locationHelp") }}</p>
                </div>
              </div>

              <div
                v-if="!settingsLoaded && !initialLoading"
                class="unavailable-state"
              >
                <CircleAlert :size="28" />
                <h3>{{ t("settings.unavailableTitle") }}</h3>
                <p>{{ t("settings.unavailableHelp") }}</p>
              </div>

              <template v-else>
                <div class="form-grid">
                  <label class="field">
                    <span class="field-label">
                      <span>
                        <Radar :size="15" />
                        {{ t("settings.alertRadius") }}
                      </span>
                      <small>{{ t("settings.nearbyAlerts") }}</small>
                    </span>

                    <span
                      v-if="initialLoading"
                      class="skeleton control-skeleton"
                    ></span>

                    <select
                      v-else
                      v-model.number="settings.nearby_alert_radius_m"
                      :disabled="saving"
                    >
                      <option :value="500">
                        {{ t("settings.radius500") }}
                      </option>
                      <option :value="1000">
                        {{ t("settings.radius1000") }}
                      </option>
                      <option :value="3000">
                        {{ t("settings.radius3000") }}
                      </option>
                      <option :value="5000">
                        {{ t("settings.radius5000") }}
                      </option>
                    </select>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span>
                        <MapPin :size="15" />
                        {{ t("settings.savedBarangay") }}
                      </span>
                      <small>{{ t("settings.optional") }}</small>
                    </span>

                    <span
                      v-if="initialLoading"
                      class="skeleton control-skeleton"
                    ></span>

                    <input
                      v-else
                      v-model.trim="settings.saved_barangay"
                      type="text"
                      maxlength="150"
                      :placeholder="t('settings.barangayPlaceholder')"
                      :disabled="saving"
                    />
                  </label>
                </div>

                <div class="settings-list">
                  <label
                    v-for="item in locationToggles"
                    :key="item.key"
                    class="toggle-row"
                  >
                    <div class="toggle-copy">
                      <span class="row-icon" :class="item.tone">
                        <component :is="item.icon" :size="17" />
                      </span>

                      <span>
                        <strong>{{ item.label }}</strong>
                        <small>{{ item.description }}</small>
                      </span>
                    </div>

                    <span
                      v-if="initialLoading"
                      class="skeleton toggle-skeleton"
                    ></span>

                    <span v-else class="switch">
                      <input
                        v-model="settings[item.key]"
                        type="checkbox"
                        :disabled="saving"
                      />
                      <span class="switch-track"></span>
                    </span>
                  </label>
                </div>

                <div class="info-callout">
                  <ShieldCheck :size="18" />
                  <p>{{ t("settings.locationPrivacyNote") }}</p>
                </div>
              </template>
            </template>

            <!-- Appearance/accessibility -->
            <template v-else-if="activeCategory === 'appearance'">
              <div class="content-heading">
                <div class="section-icon tone-purple">
                  <Palette :size="20" />
                </div>

                <div>
                  <span class="eyebrow">
                    {{ t("settings.appearanceEyebrow") }}
                  </span>
                  <h2>{{ t("settings.appearanceTitle") }}</h2>
                  <p>{{ t("settings.appearanceHelp") }}</p>
                </div>
              </div>

              <div
                v-if="!settingsLoaded && !initialLoading"
                class="unavailable-state"
              >
                <CircleAlert :size="28" />
                <h3>{{ t("settings.unavailableTitle") }}</h3>
                <p>{{ t("settings.unavailableHelp") }}</p>
              </div>

              <template v-else>
                <div class="form-grid">
                  <label class="field">
                    <span class="field-label">
                      <span>
                        <SunMoon :size="15" />
                        {{ t("settings.theme") }}
                      </span>
                      <small>{{ t("settings.livePreview") }}</small>
                    </span>

                    <span
                      v-if="initialLoading"
                      class="skeleton control-skeleton"
                    ></span>

                    <select v-else v-model="settings.theme" :disabled="saving">
                      <option value="light">
                        {{ t("settings.themeLight") }}
                      </option>
                      <option value="dark">
                        {{ t("settings.themeDark") }}
                      </option>
                      <option value="system">
                        {{ t("settings.themeSystem") }}
                      </option>
                    </select>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span>
                        <Languages :size="15" />
                        {{ t("settings.language") }}
                      </span>
                      <small>{{ t("settings.livePreview") }}</small>
                    </span>

                    <span
                      v-if="initialLoading"
                      class="skeleton control-skeleton"
                    ></span>

                    <select
                      v-else
                      v-model="settings.language"
                      :disabled="saving"
                    >
                      <option value="en">English</option>
                      <option value="fil">Filipino</option>
                    </select>
                  </label>
                </div>

                <div class="preview-card">
                  <div class="preview-copy">
                    <span class="preview-icon tone-purple">
                      <Sparkles :size="18" />
                    </span>

                    <div>
                      <strong>{{ t("settings.previewTitle") }}</strong>
                      <p>{{ t("settings.previewHelp") }}</p>
                    </div>
                  </div>

                  <span class="preview-pill">
                    {{ t("settings.previewActive") }}
                  </span>
                </div>

                <div class="settings-list">
                  <label
                    v-for="item in appearanceToggles"
                    :key="item.key"
                    class="toggle-row"
                  >
                    <div class="toggle-copy">
                      <span class="row-icon" :class="item.tone">
                        <component :is="item.icon" :size="17" />
                      </span>

                      <span>
                        <strong>{{ item.label }}</strong>
                        <small>{{ item.description }}</small>
                      </span>
                    </div>

                    <span
                      v-if="initialLoading"
                      class="skeleton toggle-skeleton"
                    ></span>

                    <span v-else class="switch">
                      <input
                        v-model="settings[item.key]"
                        type="checkbox"
                        :disabled="saving"
                      />
                      <span class="switch-track"></span>
                    </span>
                  </label>
                </div>

                <div v-if="settingsDirty" class="preview-warning">
                  <CircleAlert :size="17" />
                  <p>{{ t("settings.previewUnsaved") }}</p>
                </div>
              </template>
            </template>

            <!-- Security/data -->
            <template v-else-if="activeCategory === 'security'">
              <div class="content-heading">
                <div class="section-icon tone-green">
                  <ShieldCheck :size="20" />
                </div>

                <div>
                  <span class="eyebrow">
                    {{ t("settings.securityEyebrow") }}
                  </span>
                  <h2>{{ t("settings.securityTitle") }}</h2>
                  <p>{{ t("settings.securityHelp") }}</p>
                </div>
              </div>

              <section class="sos-access-card" aria-label="Fire SOS after logout">
                <div class="sos-access-heading">
                  <span class="section-icon tone-red"><ShieldAlert :size="21" /></span>
                  <div><span class="eyebrow">{{ t("settings.sosEyebrow") }}</span><h3>{{ t("settings.sosTitle") }}</h3><p>{{ t("settings.sosHelp") }}</p></div>
                  <span class="sos-access-state" :class="{ enabled: hasCurrentSosPass }">{{ hasCurrentSosPass ? t("settings.sosEnabled") : t("settings.sosDisabled") }}</span>
                </div>
                <div class="sos-access-details">
                  <p><ShieldCheck :size="17" /> {{ t("settings.sosSecurity") }}</p>
                  <p><LockKeyhole :size="17" /> {{ t("settings.sosTrusted") }}</p>
                </div>
                <div class="sos-access-prerequisites">
                  <div><CheckCircle2 v-if="sosSetup?.profile_complete" :size="16" class="prerequisite-ok" /><CircleAlert v-else :size="16" /> <span>{{ t("settings.sosProfileRequirement") }}</span></div>
                  <div><CheckCircle2 v-if="sosSetup?.default_location" :size="16" class="prerequisite-ok" /><CircleAlert v-else :size="16" /> <span>{{ t("settings.sosLocationRequirement") }}</span></div>
                  <p v-if="sosSetupError" role="alert" class="sos-access-error">{{ sosSetupError }}</p>
                </div>
                <div class="sos-access-actions">
                  <button v-if="!hasCurrentSosPass" type="button" class="primary-btn" :disabled="sosDeviceBusy || sosSetupLoading || !sosSetup?.profile_complete || !sosSetup?.default_location" @click="enableSosDevice">
                    <ShieldCheck :size="17" /> {{ sosDeviceBusy ? t("settings.sosEnabling") : t("settings.sosEnable") }}
                  </button>
                  <button v-else type="button" class="secondary-btn" :disabled="sosDeviceBusy" @click="disableSosDevice">
                    <ShieldAlert :size="17" /> {{ sosDeviceBusy ? t("settings.sosDisabling") : t("settings.sosDisable") }}
                  </button>
                  <button type="button" class="secondary-btn" :disabled="sosSetupLoading" @click="loadSosSetup"><RefreshCw :size="16" /> {{ t("settings.sosRecheck") }}</button>
                </div>
                <p v-if="sosDeviceNotice" role="status" class="sos-access-feedback">{{ sosDeviceNotice }}</p>
              </section>
              <div class="security-grid">
                <RouterLink
                  to="/citizen/login-history"
                  class="security-action-card"
                >
                  <span class="security-action-icon tone-blue">
                    <History :size="20" />
                  </span>

                  <div>
                    <strong>{{ t("settings.loginHistory") }}</strong>
                    <p>{{ t("settings.loginHistoryHelp") }}</p>
                  </div>

                  <ChevronRight :size="18" />
                </RouterLink>

                <button
                  type="button"
                  class="security-action-card"
                  :disabled="confirm.loading"
                  @click="openConfirmation('revoke')"
                >
                  <span class="security-action-icon tone-orange">
                    <LogOut :size="20" />
                  </span>

                  <div>
                    <strong>{{ t("settings.signOutOthers") }}</strong>
                    <p>{{ t("settings.signOutOthersHelp") }}</p>
                  </div>

                  <ChevronRight :size="18" />
                </button>

                <button
                  type="button"
                  class="security-action-card"
                  :disabled="exporting"
                  @click="downloadExport"
                >
                  <span class="security-action-icon tone-purple">
                    <Download :size="20" />
                  </span>

                  <div>
                    <strong>
                      {{
                        exporting
                          ? t("settings.exporting")
                          : t("settings.exportData")
                      }}
                    </strong>
                    <p>{{ t("settings.exportDataHelp") }}</p>
                  </div>

                  <LoaderCircle v-if="exporting" :size="18" class="spinning" />
                  <ChevronRight v-else :size="18" />
                </button>

                <button
                  type="button"
                  class="security-action-card"
                  :disabled="
                    initialLoading || !settingsLoaded || confirm.loading
                  "
                  @click="openConfirmation('reset')"
                >
                  <span class="security-action-icon tone-red">
                    <RotateCcw :size="20" />
                  </span>

                  <div>
                    <strong>{{ t("settings.resetPreferences") }}</strong>
                    <p>{{ t("settings.resetPreferencesHelp") }}</p>
                  </div>

                  <ChevronRight :size="18" />
                </button>
              </div>

              <div class="info-callout security-callout">
                <LockKeyhole :size="18" />
                <p>{{ t("settings.securityNote") }}</p>
              </div>
            </template>

            <!-- Deletion -->
            <template v-else>
              <div class="content-heading">
                <div class="section-icon tone-red">
                  <Trash2 :size="20" />
                </div>

                <div>
                  <span class="eyebrow">
                    {{ t("settings.deletionEyebrow") }}
                  </span>
                  <h2>{{ t("settings.deletionTitle") }}</h2>
                  <p>{{ t("settings.deletionHelp") }}</p>
                </div>
              </div>

              <div v-if="initialLoading" class="deletion-loading">
                <div class="deletion-loading-copy">
                  <span class="skeleton deletion-title-skeleton"></span>
                  <span class="skeleton deletion-line-skeleton"></span>
                  <span class="skeleton deletion-line-skeleton short"></span>
                </div>

                <span class="skeleton deletion-button-skeleton"></span>
              </div>

              <div v-else-if="!settingsLoaded" class="unavailable-state">
                <CircleAlert :size="28" />
                <h3>{{ t("settings.unavailableTitle") }}</h3>
                <p>{{ t("settings.unavailableHelp") }}</p>
              </div>

              <div v-else-if="deletionRequest" class="pending-deletion">
                <div class="pending-icon">
                  <Clock3 :size="22" />
                </div>

                <div class="pending-copy">
                  <span class="status-pill warning">
                    <Clock3 :size="13" />
                    {{ t("settings.pending") }}
                  </span>

                  <h3>{{ t("settings.deletionPending") }}</h3>
                  <p>
                    {{
                      t("settings.scheduledReview", {
                        date: formatDate(deletionRequest.scheduled_for),
                      })
                    }}
                  </p>
                  <small>{{ t("settings.deletionPendingHelp") }}</small>
                </div>

                <button
                  type="button"
                  class="secondary-btn"
                  :disabled="confirm.loading"
                  @click="openConfirmation('cancelDeletion')"
                >
                  <RotateCcw :size="16" />
                  {{ t("settings.cancelDeletion") }}
                </button>
              </div>

              <template v-else>
                <div class="danger-explainer">
                  <span class="danger-explainer-icon">
                    <ShieldAlert :size="21" />
                  </span>

                  <div>
                    <strong>{{ t("settings.beforeDeletion") }}</strong>
                    <p>{{ t("settings.beforeDeletionHelp") }}</p>
                  </div>
                </div>

                <label class="field full-width">
                  <span class="field-label">
                    <span>
                      <MessageSquareText :size="15" />
                      {{ t("settings.deletionReason") }}
                    </span>

                    <small> {{ deletionReason.length }}/1000 </small>
                  </span>

                  <textarea
                    v-model.trim="deletionReason"
                    maxlength="1000"
                    rows="4"
                    :placeholder="t('settings.deletionPlaceholder')"
                  ></textarea>
                </label>

                <button
                  type="button"
                  class="danger-btn"
                  :disabled="confirm.loading"
                  @click="openConfirmation('delete')"
                >
                  <Trash2 :size="17" />
                  {{ t("settings.requestDeletion") }}
                </button>
              </template>
            </template>

            <footer
              v-if="settingsLoaded && activeCategory !== 'deletion'"
              class="content-footer"
            >
              <div class="footer-state" :class="{ changed: settingsDirty }">
                <CircleDot :size="14" />
                <span>
                  {{
                    settingsDirty
                      ? t("settings.unsavedHelp")
                      : t("settings.savedState")
                  }}
                </span>
              </div>

              <button
                type="button"
                class="primary-btn"
                :disabled="saving || !settingsDirty"
                @click="saveSettings"
              >
                <LoaderCircle v-if="saving" :size="16" class="spinning" />
                <Save v-else :size="16" />

                {{ saving ? t("settings.saving") : t("settings.saveChanges") }}
              </button>
            </footer>
          </section>
        </section>
      </main>

      <ConfirmationModal
        v-model="confirm.open"
        :title="confirm.title"
        :description="confirm.description"
        :variant="confirm.variant"
        :confirm-text="confirm.confirmText"
        :loading="confirm.loading"
        @confirm="performConfirmedAction"
      />

      <NotificationModal
        v-model="notification.open"
        :variant="notification.variant"
        :title="notification.title"
        :message="notification.message"
      />
    </div>
  </CitizenLayout>
</template>

<script setup>
import {
  computed,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import { RouterLink } from "vue-router";
import {
  Accessibility,
  Bell,
  BellRing,
  ChevronRight,
  CircleAlert,
  CheckCircle2,
  CircleDot,
  CloudCog,
  Clock3,
  Download,
  Eye,
  FileCheck2,
  Flame,
  History,
  Languages,
  LoaderCircle,
  LockKeyhole,
  LogOut,
  Mail,
  MapPin,
  MapPinned,
  MessageSquareText,
  Palette,
  Radar,
  RefreshCw,
  RotateCcw,
  Save,
  ShieldAlert,
  ShieldCheck,
  SlidersHorizontal,
  Sparkles,
  SunMoon,
  Trash2,
  Type,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PushSettingsCard from "../components/PushSettingsCard.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import {
  cancelAccountDeletion,
  exportMyAccountData,
  fetchMySettings,
  requestAccountDeletion,
  resetMySettings,
  signOutOtherDevices,
  updateMySettings,
} from "../services/settings";
import "../styles/bfpTypography.css";
import { useAuth } from "../composables/useAuth";
import { fetchFireSosSetup } from "../services/fireSos";
import { getSosDevicePass, enableSosOnDevice, disableSosOnDevice, SOS_DEVICE_CHANGED } from "../services/fireSosDevice";

const messages = {
  en: {
    "settings.pageTitle": "Settings",
    "settings.sosEyebrow": "TRUSTED DEVICE",
    "settings.sosTitle": "Fire SOS after logout",
    "settings.sosHelp": "Keep Fire SOS available on this personal browser even when you sign out.",
    "settings.sosEnabled": "Enabled on this browser",
    "settings.sosDisabled": "Not enabled",
    "settings.sosSecurity": "Your profile and default SOS location remain on the server. No password is stored for this feature.",
    "settings.sosTrusted": "Anyone using this browser can submit an SOS under your account for up to 30 days. Enable only on a trusted device.",
    "settings.sosProfileRequirement": "Citizen profile must be complete (name, email, phone and address).",
    "settings.sosLocationRequirement": "A default Fire SOS location must already be saved.",
    "settings.sosEnable": "Enable Fire SOS after logout",
    "settings.sosDisable": "Disable on this browser",
    "settings.sosEnabling": "Enabling...",
    "settings.sosDisabling": "Disabling...",
    "settings.sosRecheck": "Recheck requirements",
    "settings.sosEnableSuccess": "This browser can now use Fire SOS after logout for up to 30 days.",
    "settings.sosDisableSuccess": "Fire SOS device access revoked.",
    "settings.sosLoadError": "Could not check Fire SOS requirements.",
    "settings.sosActionError": "Could not enable Fire SOS on this browser.",
    "settings.sosRevokeError": "Server revocation could not be confirmed. Retry disabling when connected.",
    "settings.unsaved": "Unsaved",
    "settings.saving": "Saving...",
    "settings.save": "Save",
    "settings.saveChanges": "Save changes",
    "settings.loadErrorTitle": "Settings could not be loaded",
    "settings.loadErrorFallback":
      "BFP-Alert could not load your account preferences.",
    "settings.personalizationCenter": "Personalization center",
    "settings.heroTitle": "Make BFP-Alert work the way you need",
    "settings.heroHelp":
      "Manage notification preferences, nearby-alert behavior, language, accessibility, account security, and data controls from one place.",
    "settings.accountSaved": "Saved to your account",
    "settings.accessibilityReady": "Accessibility controls",
    "settings.bilingual": "English / Filipino",
    "settings.categoryNavigation": "Settings categories",
    "settings.categoriesEyebrow": "Settings center",
    "settings.categoriesTitle": "Categories",
    "settings.unsavedHelp": "Changes have not been saved yet.",
    "settings.savedState": "Your saved preferences are up to date.",

    "settings.category.notifications": "Notifications",
    "settings.category.notificationsHelp": "Alerts and delivery channels",
    "settings.category.location": "Nearby & location",
    "settings.category.locationHelp": "Radius and location sharing",
    "settings.category.appearance": "Appearance",
    "settings.category.appearanceHelp": "Theme, language, accessibility",
    "settings.category.security": "Security & data",
    "settings.category.securityHelp": "Sessions and account export",
    "settings.category.deletion": "Account deletion",
    "settings.category.deletionHelp": "Delayed deletion request",

    "settings.notificationsEyebrow": "Notification preferences",
    "settings.notificationsTitle": "Choose the updates that matter to you",
    "settings.notificationsHelp":
      "These preferences control which BFP-Alert events you want to receive. Actual delivery also depends on the channels configured by the system.",
    "settings.reportStatus": "Report status updates",
    "settings.reportStatusHelp":
      "Receive updates when your submitted report is verified, assigned, contained, or resolved.",
    "settings.nearbyIncidents": "Nearby verified-fire alerts",
    "settings.nearbyIncidentsHelp":
      "Receive alerts only after a nearby incident is verified or approved by BFP.",
    "settings.announcements": "BFP announcements",
    "settings.announcementsHelp":
      "Receive official safety advisories and announcements.",
    "settings.safetyReminders": "Fire-safety reminders",
    "settings.safetyRemindersHelp":
      "Receive occasional prevention and preparedness reminders.",
    "settings.emailPreference": "Email preference",
    "settings.emailPreferenceHelp":
      "Allow email delivery when the server email service is configured.",
    "settings.smsPreference": "SMS preference",
    "settings.smsPreferenceHelp":
      "Allow SMS delivery when an SMS provider and messaging credits are available.",
    "settings.emailDelivery": "Email delivery",
    "settings.emailDeliveryHelp":
      "Server email availability is controlled by the BFP-Alert deployment.",
    "settings.smsDelivery": "SMS delivery",
    "settings.smsDeliveryHelp":
      "SMS requires a configured provider and available messaging credits.",
    "settings.available": "Available",
    "settings.notConfigured": "Not configured",

    "settings.locationEyebrow": "Nearby alerts & location",
    "settings.locationTitle": "Control how location is used",
    "settings.locationHelp":
      "Set the distance used for nearby alerts and decide when precise or current location can be used by the Citizen interface.",
    "settings.alertRadius": "Alert radius",
    "settings.nearbyAlerts": "Nearby alerts",
    "settings.radius500": "500 meters",
    "settings.radius1000": "1 kilometer",
    "settings.radius3000": "3 kilometers",
    "settings.radius5000": "5 kilometers",
    "settings.savedBarangay": "Saved barangay",
    "settings.optional": "Optional",
    "settings.barangayPlaceholder": "Example: Barangay Poblacion",
    "settings.shareLocation": "Share precise location when submitting a report",
    "settings.shareLocationHelp":
      "Adds your selected GPS or map-pin location to an incident report.",
    "settings.currentLocation":
      "Use current location only while the app is open",
    "settings.currentLocationHelp":
      "BFP-Alert will not continuously track your location in the background.",
    "settings.locationPrivacyNote":
      "These preferences do not give BFP-Alert permission to bypass browser or device location controls. Your browser still controls whether location access is allowed.",

    "settings.appearanceEyebrow": "Appearance & accessibility",
    "settings.appearanceTitle": "Adjust the Citizen interface",
    "settings.appearanceHelp":
      "Theme, language, text size, spacing, and motion preferences preview immediately on this browser. Save them to keep the changes on your account.",
    "settings.theme": "Theme",
    "settings.language": "Language",
    "settings.livePreview": "Live preview",
    "settings.themeLight": "Light",
    "settings.themeDark": "Dark",
    "settings.themeSystem": "Use device setting",
    "settings.previewTitle": "Live accessibility preview",
    "settings.previewHelp":
      "Changes in this section are applied immediately so you can judge readability before saving.",
    "settings.previewActive": "Preview active",
    "settings.largerText": "Larger text",
    "settings.largerTextHelp":
      "Increase the base text size throughout supported BFP-Alert pages.",
    "settings.reduceMotion": "Reduce animation",
    "settings.reduceMotionHelp":
      "Minimize transitions, motion effects, and animated loading indicators on supported pages.",
    "settings.compactLayout": "Compact layout",
    "settings.compactLayoutHelp":
      "Reduce spacing in supported pages without making text smaller.",
    "settings.previewUnsaved":
      "These appearance changes are only a preview until you save. Leaving this page without saving restores the last saved appearance preferences.",

    "settings.securityEyebrow": "Account security & data",
    "settings.securityTitle": "Protect and review your account",
    "settings.securityHelp":
      "Review account access, sign out other sessions, export your data, or restore preference defaults.",
    "settings.loginHistory": "Login & Security History",
    "settings.loginHistoryHelp":
      "Review login, logout, device, browser, and network records associated with your account.",
    "settings.signOutOthers": "Sign out other devices",
    "settings.signOutOthersHelp":
      "End other active sessions while keeping this current session signed in.",
    "settings.exportData": "Export account data",
    "settings.exporting": "Exporting...",
    "settings.exportDataHelp":
      "Download the account-data export produced by the existing BFP-Alert export service.",
    "settings.resetPreferences": "Reset preferences",
    "settings.resetPreferencesHelp":
      "Restore personal settings to server-defined defaults without deleting account data.",
    "settings.securityNote":
      "Changing your password is handled from the Citizen Profile page. Login & Security History can help you identify unfamiliar activity before taking action.",

    "settings.deletionEyebrow": "Danger zone",
    "settings.deletionTitle": "Account deletion request",
    "settings.deletionHelp":
      "Account deletion is delayed so you can cancel the request. Emergency and audit records may be retained or anonymized according to system policy.",
    "settings.pending": "Pending",
    "settings.deletionPending": "Deletion request pending",
    "settings.scheduledReview": "Scheduled review date: {date}",
    "settings.deletionPendingHelp":
      "Your account remains active while the request is pending unless the system policy says otherwise.",
    "settings.cancelDeletion": "Cancel deletion request",
    "settings.beforeDeletion": "Before requesting deletion",
    "settings.beforeDeletionHelp":
      "Consider exporting your account data first. A deletion request may be reviewed before permanent removal, and required emergency or audit records may be retained or anonymized.",
    "settings.deletionReason": "Reason for deletion",
    "settings.deletionPlaceholder":
      "Optionally tell us why you are requesting account deletion.",
    "settings.requestDeletion": "Request account deletion",

    "settings.unavailableTitle": "Settings unavailable",
    "settings.unavailableHelp":
      "This category cannot be edited until your account preferences load successfully.",
    "settings.success": "Success",
    "settings.error": "Error",
    "settings.savedTitle": "Settings saved",
    "settings.savedMessage": "Your account preferences were saved.",
    "settings.saveErrorTitle": "Unable to save settings",
    "settings.saveErrorMessage": "Your settings could not be saved.",
    "settings.resetSuccess": "Your preferences were reset successfully.",
    "settings.revokeSuccess": "Other devices were signed out.",
    "settings.deletionRequestedTitle": "Deletion requested",
    "settings.deletionRequestedMessage": "Your deletion request was submitted.",
    "settings.deletionCanceledTitle": "Deletion canceled",
    "settings.deletionCanceledMessage": "Your deletion request was canceled.",
    "settings.actionErrorTitle": "Unable to complete action",
    "settings.actionErrorMessage":
      "The requested account action could not be completed.",
    "settings.exportSuccessTitle": "Account export ready",
    "settings.exportSuccessMessage": "Your account data export was downloaded.",
    "settings.exportErrorTitle": "Export failed",
    "settings.exportErrorMessage": "Your account data could not be exported.",
    "settings.dateUnavailable": "Not available",

    "confirm.reset.title": "Reset personal settings?",
    "confirm.reset.description":
      "Restore your personal preferences to the server defaults. Your account, reports, and account data will remain intact.",
    "confirm.reset.button": "Reset settings",
    "confirm.revoke.title": "Sign out other devices?",
    "confirm.revoke.description":
      "This will sign out all other devices using your account. Your current session will remain active.",
    "confirm.revoke.button": "Sign out other devices",
    "confirm.delete.title": "Submit account deletion request?",
    "confirm.delete.description":
      "Submit a deletion request for your account. The request may be reviewed before permanent removal, and required emergency or audit records may be retained or anonymized.",
    "confirm.delete.button": "Submit deletion request",
    "confirm.cancelDeletion.title": "Cancel deletion request?",
    "confirm.cancelDeletion.description":
      "Cancel your pending account deletion request. Your account will remain active.",
    "confirm.cancelDeletion.button": "Cancel request",
  },

  fil: {
    "settings.sosEyebrow": "PINAGKAKATIWALAANG DEVICE",
    "settings.sosTitle": "Fire SOS kahit naka-log out",
    "settings.sosHelp": "Gamitin pa rin ang Fire SOS sa personal na browser kahit naka-log out.",
    "settings.sosEnabled": "Naka-enable sa browser",
    "settings.sosDisabled": "Hindi naka-enable",
    "settings.sosSecurity": "Nananatili sa server ang profile at default SOS location. Walang password na naka-save para rito.",
    "settings.sosTrusted": "Maaaring makapagpadala ng SOS ang sinumang gumagamit ng browser na ito sa ilalim ng iyong account hanggang 30 araw. Gamitin lamang sa personal na device.",
    "settings.sosProfileRequirement": "Kumpleto dapat ang profile (pangalan, email, telepono at address).",
    "settings.sosLocationRequirement": "Dapat naka-save na ang default Fire SOS location.",
    "settings.sosEnable": "I-enable ang Fire SOS kahit naka-log out",
    "settings.sosDisable": "I-disable sa browser na ito",
    "settings.sosEnabling": "Ine-enable...",
    "settings.sosDisabling": "Dini-disable...",
    "settings.sosRecheck": "Suriin muli",
    "settings.sosEnableSuccess": "Maaari nang gamitin ang Fire SOS sa browser na ito kahit naka-log out hanggang 30 araw.",
    "settings.sosDisableSuccess": "Binawi na ang Fire SOS device access.",
    "settings.sosLoadError": "Hindi masuri ang Fire SOS requirements.",
    "settings.sosActionError": "Hindi ma-enable ang Fire SOS sa browser na ito.",
    "settings.sosRevokeError": "Hindi makumpirma ang pag-disable sa server. Subukan muli kapag may koneksyon.",
    "settings.pageTitle": "Mga Setting",
    "settings.unsaved": "Hindi pa naka-save",
    "settings.saving": "Sine-save...",
    "settings.save": "I-save",
    "settings.saveChanges": "I-save ang changes",
    "settings.loadErrorTitle": "Hindi ma-load ang settings",
    "settings.loadErrorFallback":
      "Hindi ma-load ng BFP-Alert ang iyong account preferences.",
    "settings.personalizationCenter": "Personalization center",
    "settings.heroTitle": "Iangkop ang BFP-Alert sa kailangan mo",
    "settings.heroHelp":
      "Pamahalaan sa iisang lugar ang notification preferences, nearby-alert behavior, language, accessibility, account security, at data controls.",
    "settings.accountSaved": "Naka-save sa iyong account",
    "settings.accessibilityReady": "Accessibility controls",
    "settings.bilingual": "English / Filipino",
    "settings.categoryNavigation": "Mga kategorya ng settings",
    "settings.categoriesEyebrow": "Settings center",
    "settings.categoriesTitle": "Mga kategorya",
    "settings.unsavedHelp": "Hindi pa nase-save ang mga pagbabago.",
    "settings.savedState": "Updated ang iyong naka-save na preferences.",

    "settings.category.notifications": "Notifications",
    "settings.category.notificationsHelp": "Alerts at delivery channels",
    "settings.category.location": "Nearby at location",
    "settings.category.locationHelp": "Radius at location sharing",
    "settings.category.appearance": "Appearance",
    "settings.category.appearanceHelp": "Theme, language, accessibility",
    "settings.category.security": "Security at data",
    "settings.category.securityHelp": "Sessions at account export",
    "settings.category.deletion": "Account deletion",
    "settings.category.deletionHelp": "Delayed deletion request",

    "settings.notificationsEyebrow": "Notification preferences",
    "settings.notificationsTitle": "Piliin ang updates na mahalaga sa iyo",
    "settings.notificationsHelp":
      "Kinokontrol ng preferences na ito kung aling BFP-Alert events ang gusto mong matanggap. Nakadepende rin ang aktuwal na delivery sa channels na naka-configure sa system.",
    "settings.reportStatus": "Report status updates",
    "settings.reportStatusHelp":
      "Tumanggap ng updates kapag ang report mo ay verified, assigned, contained, o resolved.",
    "settings.nearbyIncidents": "Nearby verified-fire alerts",
    "settings.nearbyIncidentsHelp":
      "Tumanggap lamang ng alert pagkatapos ma-verify o ma-approve ng BFP ang nearby incident.",
    "settings.announcements": "BFP announcements",
    "settings.announcementsHelp":
      "Tumanggap ng official safety advisories at announcements.",
    "settings.safetyReminders": "Fire-safety reminders",
    "settings.safetyRemindersHelp":
      "Tumanggap ng paminsan-minsang prevention at preparedness reminders.",
    "settings.emailPreference": "Email preference",
    "settings.emailPreferenceHelp":
      "Payagan ang email delivery kapag naka-configure ang server email service.",
    "settings.smsPreference": "SMS preference",
    "settings.smsPreferenceHelp":
      "Payagan ang SMS delivery kapag may configured SMS provider at messaging credits.",
    "settings.emailDelivery": "Email delivery",
    "settings.emailDeliveryHelp":
      "Ang availability ng server email ay kontrolado ng BFP-Alert deployment.",
    "settings.smsDelivery": "SMS delivery",
    "settings.smsDeliveryHelp":
      "Kailangan ng SMS ng configured provider at available messaging credits.",
    "settings.available": "Available",
    "settings.notConfigured": "Hindi configured",

    "settings.locationEyebrow": "Nearby alerts at location",
    "settings.locationTitle": "Kontrolin kung paano ginagamit ang location",
    "settings.locationHelp":
      "Itakda ang distansya para sa nearby alerts at piliin kung kailan maaaring gamitin ang precise o current location ng Citizen interface.",
    "settings.alertRadius": "Alert radius",
    "settings.nearbyAlerts": "Nearby alerts",
    "settings.radius500": "500 metro",
    "settings.radius1000": "1 kilometro",
    "settings.radius3000": "3 kilometro",
    "settings.radius5000": "5 kilometro",
    "settings.savedBarangay": "Naka-save na barangay",
    "settings.optional": "Optional",
    "settings.barangayPlaceholder": "Halimbawa: Barangay Poblacion",
    "settings.shareLocation":
      "I-share ang precise location kapag nagsusumite ng report",
    "settings.shareLocationHelp":
      "Idinadagdag ang napiling GPS o map-pin location sa incident report.",
    "settings.currentLocation":
      "Gamitin ang current location habang bukas lamang ang app",
    "settings.currentLocationHelp":
      "Hindi tuloy-tuloy na ita-track ng BFP-Alert ang location mo sa background.",
    "settings.locationPrivacyNote":
      "Hindi binibigyan ng preferences na ito ang BFP-Alert ng pahintulot na lampasan ang browser o device location controls. Ang browser mo pa rin ang kumokontrol kung papayagan ang location access.",

    "settings.appearanceEyebrow": "Appearance at accessibility",
    "settings.appearanceTitle": "Ayusin ang Citizen interface",
    "settings.appearanceHelp":
      "Agad na nagpi-preview sa browser na ito ang theme, language, text size, spacing, at motion preferences. I-save upang manatili ang changes sa iyong account.",
    "settings.theme": "Theme",
    "settings.language": "Language",
    "settings.livePreview": "Live preview",
    "settings.themeLight": "Light",
    "settings.themeDark": "Dark",
    "settings.themeSystem": "Gamitin ang device setting",
    "settings.previewTitle": "Live accessibility preview",
    "settings.previewHelp":
      "Agad na ina-apply ang changes sa section na ito upang makita mo muna ang readability bago mag-save.",
    "settings.previewActive": "Active ang preview",
    "settings.largerText": "Larger text",
    "settings.largerTextHelp":
      "Palakihin ang base text size sa supported BFP-Alert pages.",
    "settings.reduceMotion": "Reduce animation",
    "settings.reduceMotionHelp":
      "Bawasan ang transitions, motion effects, at animated loading indicators sa supported pages.",
    "settings.compactLayout": "Compact layout",
    "settings.compactLayoutHelp":
      "Bawasan ang spacing sa supported pages nang hindi pinapaliit ang text.",
    "settings.previewUnsaved":
      "Preview lamang ang appearance changes na ito hanggang ma-save. Kapag umalis sa page nang hindi nagse-save, ibabalik ang huling naka-save na appearance preferences.",

    "settings.securityEyebrow": "Account security at data",
    "settings.securityTitle": "Protektahan at suriin ang iyong account",
    "settings.securityHelp":
      "Suriin ang account access, i-sign out ang ibang sessions, i-export ang data, o ibalik sa default ang preferences.",
    "settings.loginHistory": "Login at Security History",
    "settings.loginHistoryHelp":
      "Suriin ang login, logout, device, browser, at network records na nauugnay sa iyong account.",
    "settings.signOutOthers": "I-sign out ang ibang devices",
    "settings.signOutOthersHelp":
      "Tapusin ang ibang active sessions habang nananatiling signed in ang kasalukuyang session.",
    "settings.exportData": "I-export ang account data",
    "settings.exporting": "Ine-export...",
    "settings.exportDataHelp":
      "I-download ang account-data export na ginagawa ng existing BFP-Alert export service.",
    "settings.resetPreferences": "I-reset ang preferences",
    "settings.resetPreferencesHelp":
      "Ibalik ang personal settings sa server-defined defaults nang hindi binubura ang account data.",
    "settings.securityNote":
      "Sa Citizen Profile page ginagawa ang pagpapalit ng password. Makakatulong ang Login at Security History upang makita ang hindi pamilyar na activity bago gumawa ng aksyon.",

    "settings.deletionEyebrow": "Danger zone",
    "settings.deletionTitle": "Account deletion request",
    "settings.deletionHelp":
      "Delayed ang account deletion upang maaari mong kanselahin ang request. Maaaring panatilihin o i-anonymize ang emergency at audit records ayon sa system policy.",
    "settings.pending": "Pending",
    "settings.deletionPending": "Pending ang deletion request",
    "settings.scheduledReview": "Scheduled review date: {date}",
    "settings.deletionPendingHelp":
      "Mananatiling active ang account habang pending ang request maliban kung iba ang system policy.",
    "settings.cancelDeletion": "Kanselahin ang deletion request",
    "settings.beforeDeletion": "Bago humiling ng deletion",
    "settings.beforeDeletionHelp":
      "Isaalang-alang munang i-export ang account data. Maaaring i-review ang deletion request bago permanenteng alisin, at maaaring panatilihin o i-anonymize ang kinakailangang emergency o audit records.",
    "settings.deletionReason": "Dahilan ng deletion",
    "settings.deletionPlaceholder":
      "Opsyonal na sabihin kung bakit mo gustong i-delete ang account.",
    "settings.requestDeletion": "Humiling ng account deletion",

    "settings.unavailableTitle": "Hindi available ang settings",
    "settings.unavailableHelp":
      "Hindi mae-edit ang category na ito hangga't hindi matagumpay na na-load ang account preferences.",
    "settings.success": "Tagumpay",
    "settings.error": "Error",
    "settings.savedTitle": "Na-save ang settings",
    "settings.savedMessage": "Na-save ang iyong account preferences.",
    "settings.saveErrorTitle": "Hindi ma-save ang settings",
    "settings.saveErrorMessage": "Hindi ma-save ang iyong settings.",
    "settings.resetSuccess": "Matagumpay na na-reset ang iyong preferences.",
    "settings.revokeSuccess": "Na-sign out ang ibang devices.",
    "settings.deletionRequestedTitle": "Naisumite ang deletion request",
    "settings.deletionRequestedMessage":
      "Naisumite ang iyong deletion request.",
    "settings.deletionCanceledTitle": "Nakansela ang deletion",
    "settings.deletionCanceledMessage": "Nakansela ang iyong deletion request.",
    "settings.actionErrorTitle": "Hindi makumpleto ang aksyon",
    "settings.actionErrorMessage":
      "Hindi makumpleto ang hinihinging account action.",
    "settings.exportSuccessTitle": "Handa na ang account export",
    "settings.exportSuccessMessage":
      "Na-download ang iyong account data export.",
    "settings.exportErrorTitle": "Hindi ma-export",
    "settings.exportErrorMessage": "Hindi ma-export ang iyong account data.",
    "settings.dateUnavailable": "Hindi available",

    "confirm.reset.title": "I-reset ang personal settings?",
    "confirm.reset.description":
      "Ibalik ang personal preferences sa server defaults. Mananatili ang iyong account, reports, at account data.",
    "confirm.reset.button": "I-reset ang settings",
    "confirm.revoke.title": "I-sign out ang ibang devices?",
    "confirm.revoke.description":
      "Isi-sign out nito ang lahat ng ibang devices na gumagamit ng account mo. Mananatiling active ang kasalukuyang session.",
    "confirm.revoke.button": "I-sign out ang ibang devices",
    "confirm.delete.title": "Isumite ang account deletion request?",
    "confirm.delete.description":
      "Magsumite ng deletion request para sa iyong account. Maaaring i-review ito bago permanenteng alisin, at maaaring panatilihin o i-anonymize ang kinakailangang emergency o audit records.",
    "confirm.delete.button": "Isumite ang deletion request",
    "confirm.cancelDeletion.title": "Kanselahin ang deletion request?",
    "confirm.cancelDeletion.description":
      "Kanselahin ang pending account deletion request. Mananatiling active ang iyong account.",
    "confirm.cancelDeletion.button": "Kanselahin ang request",
  },
};

const { theme, toggleTheme, compactLayout, reducedMotion, applyPreferences } =
  useTheme();

const { t, locale } = useI18n(messages);
const { user: authenticatedUser } = useAuth();
const sosSetup = ref(null);
const sosSetupLoading = ref(false);
const sosSetupError = ref("");
const sosDeviceBusy = ref(false);
const sosDeviceNotice = ref("");
const currentSosPass = ref(getSosDevicePass());
const hasCurrentSosPass = computed(() => {
  const pass = currentSosPass.value;
  return Boolean(pass) && String(pass.user_id) === String(authenticatedUser.value?.id);
});
function syncSosDevicePass() { currentSosPass.value = getSosDevicePass(); }
async function loadSosSetup() {
  sosSetupLoading.value = true;
  sosSetupError.value = "";
  try { sosSetup.value = await fetchFireSosSetup(); }
  catch (error) { sosSetup.value = null; sosSetupError.value = apiError(error, t("settings.sosLoadError")); }
  finally { sosSetupLoading.value = false; }
}
async function enableSosDevice() {
  if (!sosSetup.value?.profile_complete || !sosSetup.value?.default_location) return;
  sosDeviceBusy.value = true;
  sosDeviceNotice.value = "";
  try {
    await enableSosOnDevice();
    syncSosDevicePass();
    sosDeviceNotice.value = t("settings.sosEnableSuccess");
  } catch (error) {
    sosDeviceNotice.value = apiError(error, t("settings.sosActionError"));
  } finally { sosDeviceBusy.value = false; }
}
async function disableSosDevice() {
  sosDeviceBusy.value = true;
  sosDeviceNotice.value = "";
  try {
    await disableSosOnDevice();
    syncSosDevicePass();
    sosDeviceNotice.value = t("settings.sosDisableSuccess");
  } catch (error) {
    sosDeviceNotice.value = apiError(error, t("settings.sosRevokeError"));
  } finally { sosDeviceBusy.value = false; }
}

const settings = reactive({
  theme: "light",
  language: "en",
  larger_text: false,
  reduced_motion: false,
  compact_layout: false,
  email_notifications: true,
  push_notifications: false,
  sms_notifications: false,
  announcement_notifications: true,
  safety_reminders: true,
  report_status_notifications: true,
  nearby_incident_notifications: true,
  nearby_alert_radius_m: 1000,
  share_location_on_report: true,
  use_current_location_while_open: false,
  saved_barangay: "",
});

const savedSettings = reactive({ ...settings });

const capabilities = reactive({
  email_delivery_available: false,
  push_delivery_available: false,
  sms_delivery_available: false,
});

const initialLoading = ref(true);
const settingsLoaded = ref(false);
const saving = ref(false);
const exporting = ref(false);
const loadError = ref(false);
const loadErrorMessage = ref("");
const deletionRequest = ref(null);
const deletionReason = ref("");
const activeCategory = ref("notifications");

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
  confirmText: "",
  loading: false,
});

const pendingAction = ref("");

const SETTING_KEYS = [
  "theme",
  "language",
  "larger_text",
  "reduced_motion",
  "compact_layout",
  "email_notifications",
  "push_notifications",
  "sms_notifications",
  "announcement_notifications",
  "safety_reminders",
  "report_status_notifications",
  "nearby_incident_notifications",
  "nearby_alert_radius_m",
  "share_location_on_report",
  "use_current_location_while_open",
  "saved_barangay",
];

const APPEARANCE_KEYS = [
  "theme",
  "language",
  "larger_text",
  "reduced_motion",
  "compact_layout",
];

const categories = computed(() => [
  {
    key: "notifications",
    icon: Bell,
    tone: "tone-red",
    label: t("settings.category.notifications"),
    description: t("settings.category.notificationsHelp"),
  },
  {
    key: "location",
    icon: MapPinned,
    tone: "tone-blue",
    label: t("settings.category.location"),
    description: t("settings.category.locationHelp"),
  },
  {
    key: "appearance",
    icon: Palette,
    tone: "tone-purple",
    label: t("settings.category.appearance"),
    description: t("settings.category.appearanceHelp"),
  },
  {
    key: "security",
    icon: ShieldCheck,
    tone: "tone-green",
    label: t("settings.category.security"),
    description: t("settings.category.securityHelp"),
  },
  {
    key: "deletion",
    icon: Trash2,
    tone: "tone-orange",
    label: t("settings.category.deletion"),
    description: t("settings.category.deletionHelp"),
  },
]);

const activeCategoryLabel = computed(
  () =>
    categories.value.find((category) => category.key === activeCategory.value)
      ?.label || t("settings.pageTitle"),
);

const notificationToggles = computed(() => [
  {
    key: "report_status_notifications",
    icon: FileCheck2,
    tone: "tone-red",
    label: t("settings.reportStatus"),
    description: t("settings.reportStatusHelp"),
  },
  {
    key: "nearby_incident_notifications",
    icon: Flame,
    tone: "tone-orange",
    label: t("settings.nearbyIncidents"),
    description: t("settings.nearbyIncidentsHelp"),
  },
  {
    key: "announcement_notifications",
    icon: BellRing,
    tone: "tone-blue",
    label: t("settings.announcements"),
    description: t("settings.announcementsHelp"),
  },
  {
    key: "safety_reminders",
    icon: ShieldCheck,
    tone: "tone-green",
    label: t("settings.safetyReminders"),
    description: t("settings.safetyRemindersHelp"),
  },
  {
    key: "email_notifications",
    icon: Mail,
    tone: "tone-purple",
    label: t("settings.emailPreference"),
    description: t("settings.emailPreferenceHelp"),
    badge: capabilities.email_delivery_available
      ? t("settings.available")
      : t("settings.notConfigured"),
    badgeTone: capabilities.email_delivery_available
      ? "badge-green"
      : "badge-slate",
  },
  {
    key: "sms_notifications",
    icon: MessageSquareText,
    tone: "tone-orange",
    label: t("settings.smsPreference"),
    description: t("settings.smsPreferenceHelp"),
    badge: capabilities.sms_delivery_available
      ? t("settings.available")
      : t("settings.notConfigured"),
    badgeTone: capabilities.sms_delivery_available
      ? "badge-green"
      : "badge-slate",
    disabledWhen: () => !capabilities.sms_delivery_available,
  },
]);

const locationToggles = computed(() => [
  {
    key: "share_location_on_report",
    icon: MapPin,
    tone: "tone-red",
    label: t("settings.shareLocation"),
    description: t("settings.shareLocationHelp"),
  },
  {
    key: "use_current_location_while_open",
    icon: Radar,
    tone: "tone-blue",
    label: t("settings.currentLocation"),
    description: t("settings.currentLocationHelp"),
  },
]);

const appearanceToggles = computed(() => [
  {
    key: "larger_text",
    icon: Type,
    tone: "tone-blue",
    label: t("settings.largerText"),
    description: t("settings.largerTextHelp"),
  },
  {
    key: "reduced_motion",
    icon: Eye,
    tone: "tone-purple",
    label: t("settings.reduceMotion"),
    description: t("settings.reduceMotionHelp"),
  },
  {
    key: "compact_layout",
    icon: SlidersHorizontal,
    tone: "tone-green",
    label: t("settings.compactLayout"),
    description: t("settings.compactLayoutHelp"),
  },
]);

const settingsDirty = computed(() =>
  SETTING_KEYS.some(
    (key) =>
      normalizeValue(settings[key]) !== normalizeValue(savedSettings[key]),
  ),
);

watch(
  () => APPEARANCE_KEYS.map((key) => settings[key]),
  () => {
    if (settingsLoaded.value && !initialLoading.value) {
      applyPreferences(settings);
    }
  },
);

function normalizeValue(value) {
  return value === null || value === undefined ? "" : String(value);
}

function cleanSettings(source) {
  const next = {};

  for (const key of SETTING_KEYS) {
    next[key] = source?.[key] ?? settings[key];
  }

  next.saved_barangay = next.saved_barangay ?? "";

  return next;
}

function assignSettings(data, { snapshot = false } = {}) {
  const next = cleanSettings(data ?? {});
  Object.assign(settings, next);

  if (snapshot) {
    Object.assign(savedSettings, next);
  }
}

function showNotice(variant, title, message) {
  Object.assign(notification, {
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

  return error?.response?.data?.message || error?.message || fallback;
}

async function loadSettings() {
  initialLoading.value = true;
  loadError.value = false;
  loadErrorMessage.value = "";

  try {
    const data = await fetchMySettings();

    assignSettings(data.settings, {
      snapshot: true,
    });

    Object.assign(capabilities, data.capabilities ?? {});

    deletionRequest.value = data.deletion_request ?? null;

    settingsLoaded.value = true;
    applyPreferences(settings);
  } catch (error) {
    settingsLoaded.value = false;
    loadError.value = true;
    loadErrorMessage.value = apiError(error, t("settings.loadErrorFallback"));

    showNotice("error", t("settings.loadErrorTitle"), loadErrorMessage.value);
  } finally {
    initialLoading.value = false;
  }
}

async function saveSettings() {
  if (!settingsLoaded.value || !settingsDirty.value) {
    return;
  }

  saving.value = true;

  try {
    const data = await updateMySettings({
      ...settings,
    });

    assignSettings(data.settings, {
      snapshot: true,
    });

    Object.assign(capabilities, data.capabilities ?? {});

    applyPreferences(settings);

    showNotice(
      "success",
      t("settings.savedTitle"),
      data.message || t("settings.savedMessage"),
    );
  } catch (error) {
    showNotice(
      "error",
      t("settings.saveErrorTitle"),
      apiError(error, t("settings.saveErrorMessage")),
    );
  } finally {
    saving.value = false;
  }
}

function openConfirmation(action) {
  pendingAction.value = action;
  confirm.open = true;
  confirm.loading = false;

  const config = {
    reset: {
      title: t("confirm.reset.title"),
      description: t("confirm.reset.description"),
      confirmText: t("confirm.reset.button"),
      variant: "warning",
    },
    revoke: {
      title: t("confirm.revoke.title"),
      description: t("confirm.revoke.description"),
      confirmText: t("confirm.revoke.button"),
      variant: "warning",
    },
    delete: {
      title: t("confirm.delete.title"),
      description: t("confirm.delete.description"),
      confirmText: t("confirm.delete.button"),
      variant: "danger",
    },
    cancelDeletion: {
      title: t("confirm.cancelDeletion.title"),
      description: t("confirm.cancelDeletion.description"),
      confirmText: t("confirm.cancelDeletion.button"),
      variant: "warning",
    },
  }[action];

  if (!config) {
    confirm.open = false;
    pendingAction.value = "";
    return;
  }

  Object.assign(confirm, config);
}

async function performConfirmedAction({ close } = {}) {
  if (!pendingAction.value) {
    return;
  }

  confirm.loading = true;

  try {
    if (pendingAction.value === "reset") {
      const data = await resetMySettings();

      assignSettings(data.settings, {
        snapshot: true,
      });

      Object.assign(capabilities, data.capabilities ?? {});

      applyPreferences(settings);

      showNotice(
        "success",
        t("settings.success"),
        data.message || t("settings.resetSuccess"),
      );
    } else if (pendingAction.value === "revoke") {
      const data = await signOutOtherDevices();

      showNotice(
        "success",
        t("settings.success"),
        data.message || t("settings.revokeSuccess"),
      );
    } else if (pendingAction.value === "delete") {
      const data = await requestAccountDeletion(deletionReason.value);

      deletionRequest.value = data.deletion_request;

      deletionReason.value = "";

      showNotice(
        "success",
        t("settings.deletionRequestedTitle"),
        data.message || t("settings.deletionRequestedMessage"),
      );
    } else if (pendingAction.value === "cancelDeletion") {
      const data = await cancelAccountDeletion();

      deletionRequest.value = null;

      showNotice(
        "success",
        t("settings.deletionCanceledTitle"),
        data.message || t("settings.deletionCanceledMessage"),
      );
    }

    close?.();
    confirm.open = false;
  } catch (error) {
    showNotice(
      "error",
      t("settings.actionErrorTitle"),
      apiError(error, t("settings.actionErrorMessage")),
    );
  } finally {
    confirm.loading = false;
    pendingAction.value = "";
  }
}

async function downloadExport() {
  if (exporting.value) return;

  exporting.value = true;

  try {
    await exportMyAccountData();

    showNotice(
      "success",
      t("settings.exportSuccessTitle"),
      t("settings.exportSuccessMessage"),
    );
  } catch (error) {
    showNotice(
      "error",
      t("settings.exportErrorTitle"),
      apiError(error, t("settings.exportErrorMessage")),
    );
  } finally {
    exporting.value = false;
  }
}

function handlePushUpdated(enabled) {
  settings.push_notifications = Boolean(enabled);

  savedSettings.push_notifications = Boolean(enabled);
}

function formatDate(value) {
  if (!value) {
    return t("settings.dateUnavailable");
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return t("settings.dateUnavailable");
  }

  const datePart = new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);

  return `${datePart}, ${timePart}`;
}

onMounted(() => {
  void loadSettings();
  void loadSosSetup();
  window.addEventListener(SOS_DEVICE_CHANGED, syncSosDevicePass);
});
onBeforeUnmount(() => window.removeEventListener(SOS_DEVICE_CHANGED, syncSosDevicePass));

onBeforeUnmount(() => {
  if (settingsLoaded.value && settingsDirty.value) {
    applyPreferences(savedSettings);
  }
});
</script>

<style scoped>
.sos-access-card{display:grid;gap:.8rem;margin-top:1rem;padding:1rem;border:1px solid var(--border-light);border-radius:.9rem;background:var(--bg-primary)}
.sos-access-heading{display:flex;align-items:flex-start;gap:.7rem;flex-wrap:wrap}
.sos-access-heading>div{flex:1;min-width:180px}
.sos-access-heading h3{font-size:var(--bfp-font-section,1rem);margin:.15rem 0}
.sos-access-heading p,.sos-access-details p{margin:0;color:var(--text-secondary);font-size:var(--bfp-font-secondary,.79rem);line-height:1.55}
.sos-access-state{display:inline-flex;align-items:center;border-radius:999px;padding:.3rem .6rem;border:1px solid var(--border-light);font-size:.72rem;font-weight:800;color:var(--text-secondary)}
.sos-access-state.enabled{color:#15803d;background:rgba(22,163,74,.08);border-color:rgba(22,163,74,.25)}
.sos-access-details{display:grid;gap:.5rem}
.sos-access-details p,.sos-access-prerequisites>div{display:flex;align-items:flex-start;gap:.5rem}
.sos-access-details svg,.sos-access-prerequisites svg{flex:none;margin-top:.1rem;color:#d97706}
.sos-access-prerequisites{display:grid;gap:.45rem;padding:.75rem;border:1px solid var(--border-light);border-radius:.75rem;background:var(--bg-secondary);font-size:.78rem}
.sos-access-prerequisites .prerequisite-ok{color:#16a34a}
.sos-access-error{color:#dc2626;margin:0;overflow-wrap:anywhere}
.sos-access-actions{display:flex;flex-wrap:wrap;gap:.6rem}
.sos-access-actions button{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:2.55rem}
.sos-access-feedback{margin:0;color:var(--text-secondary);font-size:.78rem;line-height:1.5;overflow-wrap:anywhere}
@media(max-width:580px){.sos-access-actions{display:grid;grid-template-columns:1fr}.sos-access-heading{gap:.5rem}}

.settings-page {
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
  width: min(1180px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.35rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.unsaved-chip {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  gap: 0.3rem;
  padding: 0.34rem 0.5rem;
  border: 1px solid rgba(217, 119, 6, 0.24);
  border-radius: 999px;
  background: rgba(217, 119, 6, 0.08);
  color: #d97706;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
}

.save-action,
.primary-btn,
.secondary-btn,
.danger-btn,
.category-btn,
.security-action-card {
  font: inherit;
}

.save-action {
  display: inline-flex;
  min-height: 2.42rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.52rem 0.7rem;
  border: 1px solid #ff4444;
  border-radius: 0.62rem;
  background: #ff4444;
  color: #fff;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.save-action:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.load-error,
.settings-hero,
.settings-shell {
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

.settings-hero {
  display: grid;
  grid-template-columns:
    minmax(0, 1.4fr)
    minmax(min(100%, 280px), 0.6fr);
  gap: 1rem;
  align-items: stretch;
  padding: 1rem;
  border-radius: 1rem;
}

.hero-copy {
  min-width: 0;
  padding: 0.3rem 0.15rem;
}

.eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.hero-copy h1 {
  max-width: 760px;
  margin: 0.55rem 0 0.35rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.18;
  overflow-wrap: anywhere;
}

.hero-copy > p {
  max-width: 780px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.52;
}

.hero-meta {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
  margin-top: 0.75rem;
}

.hero-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.32rem 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 720;
}

.hero-visual {
  position: relative;
  display: grid;
  min-height: 11rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.88rem;
  background:
    radial-gradient(
      circle at 50% 50%,
      rgba(124, 58, 237, 0.1),
      transparent 58%
    ),
    var(--bg-primary);
  isolation: isolate;
}

.hero-visual::before,
.hero-visual::after {
  content: "";
  position: absolute;
  border: 1px solid rgba(124, 58, 237, 0.15);
  border-radius: 50%;
}

.hero-visual::before {
  width: 9rem;
  height: 9rem;
}

.hero-visual::after {
  width: 13rem;
  height: 13rem;
}

.visual-core {
  position: relative;
  z-index: 2;
  display: grid;
  width: 6rem;
  height: 6rem;
  place-items: center;
  border: 1px solid rgba(124, 58, 237, 0.25);
  border-radius: 1.7rem;
  background: var(--bg-secondary);
  color: #7c3aed;
  transform: rotate(-4deg);
}

.visual-node {
  position: absolute;
  z-index: 3;
  display: grid;
  width: 2.5rem;
  height: 2.5rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-secondary);
}

.node-bell {
  top: 0.8rem;
  left: 0.9rem;
  color: #dc2626;
}

.node-map {
  top: 0.8rem;
  right: 0.9rem;
  color: #2563eb;
}

.node-eye {
  bottom: 0.8rem;
  left: 0.9rem;
  color: #7c3aed;
}

.node-shield {
  right: 0.9rem;
  bottom: 0.8rem;
  color: #16a34a;
}

.settings-shell {
  display: grid;
  grid-template-columns:
    minmax(min(100%, 270px), 0.32fr)
    minmax(0, 0.68fr);
  gap: 0;
  margin-top: 0.85rem;
  overflow: visible;
  border-radius: 1rem;
}

.category-nav {
  position: sticky;
  top: 4.85rem;
  align-self: start;
  box-sizing: border-box;
  min-width: 0;
  max-height: calc(100vh - 6rem);
  overflow-y: auto;
  padding: 0.8rem;
  border-right: 1px solid var(--border-light);
  background: var(--bg-secondary);
  border-radius: 1rem 0 0 1rem;
}

.category-nav-head {
  padding: 0.18rem 0.18rem 0.6rem;
}

.category-nav-head strong {
  display: block;
  margin-top: 0.08rem;
  font-size: var(--bfp-font-section);
}

.category-btn {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.5rem;
  align-items: center;
  width: 100%;
  min-width: 0;
  padding: 0.62rem;
  border: 1px solid transparent;
  border-radius: 0.7rem;
  background: transparent;
  color: var(--text-primary);
  text-align: left;
  cursor: pointer;
}

.category-btn + .category-btn {
  margin-top: 0.22rem;
}

.category-btn:hover {
  background: var(--bg-primary);
}

.category-btn.active {
  border-color: rgba(255, 68, 68, 0.23);
  background: rgba(255, 68, 68, 0.07);
}

.category-icon {
  display: inline-flex;
  width: 2.35rem;
  height: 2.35rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.68rem;
}

.category-copy {
  min-width: 0;
}

.category-copy strong,
.category-copy small {
  display: block;
  overflow-wrap: anywhere;
}

.category-copy strong {
  font-size: var(--bfp-font-label);
}

.category-copy small {
  margin-top: 0.08rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.3;
}

.category-btn > svg {
  flex-shrink: 0;
  color: var(--text-tertiary);
}

.category-btn.active > svg {
  color: #ff4444;
}

.save-state {
  display: flex;
  align-items: flex-start;
  gap: 0.35rem;
  margin-top: 0.65rem;
  padding: 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.64rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.38;
}

.save-state.changed {
  border-color: rgba(217, 119, 6, 0.2);
  background: rgba(217, 119, 6, 0.06);
  color: #d97706;
}

.save-state svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
}

.settings-content {
  box-sizing: border-box;
  min-width: 0;
  min-height: 38rem;
  padding: 1rem;
  border-radius: 0 1rem 1rem 0;
}

.content-heading {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  min-width: 0;
  padding-bottom: 0.8rem;
  border-bottom: 1px solid var(--border-light);
}

.content-heading > div:last-child {
  min-width: 0;
}

.section-icon {
  display: inline-flex;
  width: 2.5rem;
  height: 2.5rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.76rem;
}

.content-heading h2 {
  margin: 0.08rem 0 0.18rem;
  font-size: var(--bfp-font-section);
  overflow-wrap: anywhere;
}

.content-heading p {
  max-width: 760px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.settings-list {
  display: grid;
  gap: 0;
  margin-top: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.75rem;
  overflow: hidden;
  background: var(--bg-primary);
}

.toggle-row {
  display: flex;
  min-width: 0;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.72rem;
  border-bottom: 1px solid var(--border-light);
  cursor: pointer;
}

.toggle-row:last-child {
  border-bottom: 0;
}

.toggle-row.disabled {
  opacity: 0.62;
  cursor: not-allowed;
}

.toggle-copy {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.52rem;
}

.row-icon {
  display: inline-flex;
  width: 2.25rem;
  height: 2.25rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.65rem;
}

.toggle-copy > span:last-child {
  min-width: 0;
}

.toggle-copy strong,
.toggle-copy small {
  display: block;
}

.toggle-copy strong {
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.toggle-copy small {
  max-width: 680px;
  margin-top: 0.12rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.inline-badge {
  display: inline-flex;
  margin-top: 0.3rem;
  padding: 0.22rem 0.4rem;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 800;
}

.badge-green {
  background: rgba(22, 163, 74, 0.09);
  color: #15803d;
}

.badge-slate {
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.switch {
  position: relative;
  display: inline-flex;
  width: 2.85rem;
  height: 1.55rem;
  flex: 0 0 2.85rem;
}

.switch input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.switch-track {
  position: absolute;
  inset: 0;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-tertiary);
  cursor: pointer;
  transition:
    background 0.18s ease,
    border-color 0.18s ease;
}

.switch-track::before {
  content: "";
  position: absolute;
  top: 0.17rem;
  left: 0.18rem;
  width: 1.05rem;
  height: 1.05rem;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.2);
  transition: transform 0.18s ease;
}

.switch input:checked + .switch-track {
  border-color: #ff4444;
  background: #ff4444;
}

.switch input:checked + .switch-track::before {
  transform: translateX(1.26rem);
}

.switch input:focus-visible + .switch-track {
  outline: 3px solid rgba(255, 68, 68, 0.15);
  outline-offset: 2px;
}

.delivery-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
  gap: 0.55rem;
  margin-top: 0.65rem;
}

.delivery-card {
  min-width: 0;
  padding: 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.7rem;
  background: var(--bg-primary);
}

.delivery-head {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.48rem;
  align-items: start;
  min-width: 0;
}

.delivery-icon {
  display: inline-flex;
  width: 2.2rem;
  height: 2.2rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.64rem;
}

.delivery-head > div {
  min-width: 0;
}

.delivery-head strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.delivery-head p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.capability-badge {
  display: inline-flex;
  padding: 0.25rem 0.42rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
  font-size: var(--bfp-font-small);
  font-weight: 800;
  white-space: nowrap;
}

.capability-badge.available {
  background: rgba(22, 163, 74, 0.09);
  color: #15803d;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
  gap: 0.65rem;
  margin-top: 0.72rem;
}

.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.3rem;
}

.field.full-width {
  width: 100%;
  margin-top: 0.75rem;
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
  align-items: center;
  gap: 0.3rem;
}

.field-label small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 650;
}

.field input,
.field select,
.field textarea {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.field input,
.field select {
  min-height: 2.65rem;
  padding: 0.58rem 0.66rem;
}

.field textarea {
  min-height: 6rem;
  padding: 0.62rem 0.68rem;
  resize: vertical;
  line-height: 1.48;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: none;
  border-color: rgba(255, 68, 68, 0.58);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.info-callout,
.preview-warning {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  margin-top: 0.65rem;
  padding: 0.62rem 0.68rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  border-radius: 0.64rem;
  background: rgba(37, 99, 235, 0.055);
  color: var(--text-secondary);
}

.info-callout > svg,
.preview-warning > svg {
  flex-shrink: 0;
  margin-top: 0.06rem;
  color: #2563eb;
}

.info-callout p,
.preview-warning p {
  margin: 0;
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.preview-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  min-width: 0;
  margin-top: 0.7rem;
  padding: 0.68rem;
  border: 1px solid rgba(124, 58, 237, 0.18);
  border-radius: 0.7rem;
  background: rgba(124, 58, 237, 0.05);
}

.preview-copy {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.48rem;
}

.preview-icon {
  display: inline-flex;
  width: 2.2rem;
  height: 2.2rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.64rem;
}

.preview-copy > div {
  min-width: 0;
}

.preview-copy strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.preview-copy p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.preview-pill {
  flex-shrink: 0;
  padding: 0.28rem 0.46rem;
  border-radius: 999px;
  background: rgba(124, 58, 237, 0.09);
  color: #7c3aed;
  font-size: var(--bfp-font-small);
  font-weight: 800;
}

.preview-warning {
  border-color: rgba(217, 119, 6, 0.18);
  background: rgba(217, 119, 6, 0.055);
}

.preview-warning > svg {
  color: #d97706;
}

.security-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
  gap: 0.58rem;
  margin-top: 0.75rem;
}

.security-action-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  text-align: left;
  text-decoration: none;
  cursor: pointer;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.security-action-card:hover:not(:disabled) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.24);
  box-shadow: var(--shadow-sm);
}

.security-action-card:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.security-action-icon {
  display: inline-flex;
  width: 2.45rem;
  height: 2.45rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.72rem;
}

.security-action-card > div {
  min-width: 0;
}

.security-action-card strong {
  display: block;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.security-action-card p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.security-action-card > svg {
  flex-shrink: 0;
  color: var(--text-tertiary);
}

.security-callout {
  border-color: rgba(22, 163, 74, 0.18);
  background: rgba(22, 163, 74, 0.05);
}

.security-callout > svg {
  color: #16a34a;
}

.pending-deletion {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-top: 0.75rem;
  padding: 0.8rem;
  border: 1px solid rgba(217, 119, 6, 0.22);
  border-radius: 0.75rem;
  background: rgba(217, 119, 6, 0.055);
}

.pending-icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border-radius: 0.78rem;
  background: rgba(217, 119, 6, 0.1);
  color: #d97706;
}

.pending-copy {
  min-width: 0;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  padding: 0.24rem 0.42rem;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 800;
}

.status-pill.warning {
  background: rgba(217, 119, 6, 0.09);
  color: #d97706;
}

.pending-copy h3 {
  margin: 0.38rem 0 0.14rem;
  font-size: var(--bfp-font-label);
}

.pending-copy p,
.pending-copy small {
  display: block;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.pending-copy small {
  margin-top: 0.15rem;
  color: var(--text-tertiary);
}

.danger-explainer {
  display: flex;
  align-items: flex-start;
  gap: 0.52rem;
  margin-top: 0.75rem;
  padding: 0.72rem;
  border: 1px solid rgba(220, 38, 38, 0.2);
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.05);
}

.danger-explainer-icon {
  display: grid;
  width: 2.4rem;
  height: 2.4rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.7rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.danger-explainer strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.danger-explainer p {
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.content-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  margin-top: 0.82rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-light);
}

.footer-state {
  display: inline-flex;
  align-items: center;
  gap: 0.32rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
}

.footer-state.changed {
  color: #d97706;
}

.primary-btn,
.secondary-btn,
.danger-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.34rem;
  padding: 0.48rem 0.66rem;
  border-radius: 0.58rem;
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

.danger-btn {
  margin-top: 0.65rem;
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.primary-btn:disabled,
.secondary-btn:disabled,
.danger-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.unavailable-state {
  display: flex;
  min-height: 18rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1.2rem;
  color: var(--text-secondary);
  text-align: center;
}

.unavailable-state > svg {
  color: #dc2626;
}

.unavailable-state h3 {
  margin: 0.48rem 0 0.16rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.unavailable-state p {
  max-width: 480px;
  margin: 0;
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.deletion-loading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  margin-top: 0.75rem;
  padding: 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.deletion-loading-copy {
  display: grid;
  gap: 0.35rem;
  min-width: 0;
  flex: 1;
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
  background: linear-gradient(
    90deg,
    transparent,
    rgba(148, 163, 184, 0.16),
    transparent
  );
  animation: shimmer 1.2s infinite;
}

.toggle-skeleton {
  width: 2.85rem;
  height: 1.55rem;
  flex-shrink: 0;
  border-radius: 999px;
}

.capability-skeleton {
  width: 5.8rem;
  height: 1.45rem;
  border-radius: 999px;
}

.control-skeleton {
  width: 100%;
  height: 2.65rem;
  border-radius: 0.62rem;
}

.deletion-title-skeleton {
  width: min(15rem, 55%);
  height: 0.8rem;
}

.deletion-line-skeleton {
  width: min(30rem, 84%);
  height: 0.6rem;
}

.deletion-line-skeleton.short {
  width: min(19rem, 58%);
}

.deletion-button-skeleton {
  width: 9rem;
  height: 2.35rem;
  border-radius: 0.58rem;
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

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-orange {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .settings-hero,
.compact-ui .settings-content,
.compact-ui .category-nav {
  padding: 0.75rem;
}

.compact-ui .toggle-row,
.compact-ui .security-action-card {
  padding: 0.62rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
  animation-iteration-count: 1 !important;
}

@media (max-width: 900px) {
  .settings-hero {
    grid-template-columns: 1fr;
  }

  .hero-visual {
    min-height: 9.5rem;
  }

  .settings-shell {
    grid-template-columns: 1fr;
    overflow: hidden;
  }

  .category-nav {
    position: static;
    max-height: none;
    overflow-x: auto;
    overflow-y: hidden;
    display: flex;
    gap: 0.4rem;
    padding: 0.7rem;
    border-right: 0;
    border-bottom: 1px solid var(--border-light);
    border-radius: 1rem 1rem 0 0;
  }

  .category-nav-head,
  .save-state {
    display: none;
  }

  .category-btn {
    min-width: 11.5rem;
    flex: 0 0 11.5rem;
    margin: 0 !important;
  }

  .settings-content {
    min-height: 34rem;
    border-radius: 0 0 1rem 1rem;
  }
}

@media (max-width: 680px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .unsaved-chip {
    display: none;
  }

  .delivery-head {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .capability-badge,
  .capability-skeleton {
    grid-column: 2;
    justify-self: start;
  }

  .toggle-row {
    align-items: flex-start;
  }

  .switch,
  .toggle-skeleton {
    margin-top: 0.18rem;
  }

  .preview-card,
  .content-footer {
    align-items: stretch;
    flex-direction: column;
  }

  .preview-pill {
    align-self: flex-start;
  }

  .primary-btn {
    width: 100%;
  }

  .pending-deletion {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
  }

  .pending-deletion .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 2;
    justify-self: start;
  }
}

@media (max-width: 460px) {
  .category-btn {
    min-width: 10.3rem;
    flex-basis: 10.3rem;
  }

  .category-copy small {
    display: none;
  }

  .toggle-copy {
    gap: 0.4rem;
  }

  .row-icon {
    width: 2.05rem;
    height: 2.05rem;
  }

  .deletion-loading {
    align-items: stretch;
    flex-direction: column;
  }
}
</style>
