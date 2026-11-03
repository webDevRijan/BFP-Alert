<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="settings-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="pageTitle"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleSettingsTheme"
      >
        <template #actions>
          <span v-if="settingsDirty" class="unsaved-chip">
            <CircleDot :size="14" />
            {{ t("settings.unsaved") }}
          </span>

          <button
            type="button"
            class="action-btn save-action"
            :disabled="initialLoading || saving || !settingsDirty"
            @click="saveAll"
          >
            <LoaderCircle v-if="saving" :size="17" class="spinning" />
            <Save v-else :size="17" />
            <span>{{
              saving ? t("settings.saving") : t("settings.save")
            }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section v-if="loadIssues.length" class="load-error" role="status">
          <div class="load-error-icon">
            <CircleAlert :size="20" />
          </div>

          <div>
            <strong>{{ t("settings.loadErrorTitle") }}</strong>
            <p>{{ loadIssues.join(" ") }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn retry-btn"
            :disabled="initialLoading"
            @click="loadAll"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="settings-hero">
          <div class="hero-copy">
            <span class="eyebrow">{{ roleDisplayName }}</span>
            <h1>{{ heroTitle }}</h1>
            <p>{{ roleDescription }}</p>

            <div class="hero-meta">
              <span>
                <CloudCog :size="15" />
                {{ t("settings.accountSaved") }}
              </span>
              <span>
                <Languages :size="15" />
                {{ t("settings.bilingual") }}
              </span>
              <span>
                <Accessibility :size="15" />
                {{ t("settings.accessibilityReady") }}
              </span>
              <span v-if="isProvincialAdministrator">
                <RadioTower :size="15" />
                {{ t("settings.provincialControl") }}
              </span>
              <span v-if="isSystemAdministrator">
                <ServerCog :size="15" />
                {{ t("settings.systemControl") }}
              </span>
            </div>
          </div>

          <div class="hero-visual" aria-hidden="true">
            <div class="visual-core">
              <SlidersHorizontal :size="50" stroke-width="1.7" />
            </div>
            <span class="visual-node node-bell"><Bell :size="18" /></span>
            <span class="visual-node node-language"
              ><Languages :size="18"
            /></span>
            <span class="visual-node node-shield"
              ><ShieldCheck :size="18"
            /></span>
            <span class="visual-node node-system">
              <ServerCog v-if="isSystemAdministrator" :size="18" />
              <RadioTower v-else :size="18" />
            </span>
          </div>
        </section>

        <section class="settings-shell">
          <nav
            class="category-nav"
            :aria-label="t('settings.categoryNavigation')"
          >
            <div class="category-nav-head">
              <span class="eyebrow">{{ t("settings.categoriesEyebrow") }}</span>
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
              v-if="!initialLoading"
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
            <div v-if="initialLoading" class="content-loading">
              <div class="content-heading skeleton-heading">
                <span class="skeleton section-icon-skeleton"></span>
                <div>
                  <span class="skeleton eyebrow-skeleton"></span>
                  <span class="skeleton title-skeleton"></span>
                  <span class="skeleton line-skeleton"></span>
                </div>
              </div>
              <div class="skeleton-grid">
                <span
                  v-for="n in 4"
                  :key="n"
                  class="skeleton setting-skeleton"
                ></span>
              </div>
            </div>

            <template v-else-if="activeCategory === 'appearance'">
              <div class="content-heading">
                <div class="section-icon tone-purple">
                  <Palette :size="20" />
                </div>
                <div>
                  <span class="eyebrow">{{
                    t("settings.appearanceEyebrow")
                  }}</span>
                  <h2>{{ t("settings.appearanceTitle") }}</h2>
                  <p>{{ t("settings.appearanceHelp") }}</p>
                </div>
              </div>

              <UnavailableState
                v-if="!personalLoaded"
                :title="t('settings.unavailableTitle')"
                :message="t('settings.personalUnavailable')"
              />

              <template v-else>
                <div class="form-grid">
                  <label class="field">
                    <span class="field-label">
                      <span
                        ><SunMoon :size="15" />{{ t("settings.theme") }}</span
                      >
                      <small>{{ t("settings.livePreview") }}</small>
                    </span>
                    <select v-model="personal.theme" :disabled="saving">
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
                      <span
                        ><Languages :size="15" />{{
                          t("settings.myLanguage")
                        }}</span
                      >
                      <small>{{ t("settings.livePreview") }}</small>
                    </span>
                    <select v-model="personal.language" :disabled="saving">
                      <option value="en">English</option>
                      <option value="fil">Filipino</option>
                    </select>
                  </label>
                </div>

                <div class="preview-card">
                  <div class="preview-copy">
                    <span class="preview-icon tone-purple"
                      ><Sparkles :size="18"
                    /></span>
                    <div>
                      <strong>{{ t("settings.previewTitle") }}</strong>
                      <p>{{ t("settings.previewHelp") }}</p>
                    </div>
                  </div>
                  <span class="preview-pill">{{
                    t("settings.previewActive")
                  }}</span>
                </div>

                <div class="settings-list">
                  <SettingsToggle
                    v-model="personal.larger_text"
                    :disabled="saving"
                    :label="t('settings.largerText')"
                    :description="t('settings.largerTextHelp')"
                  />
                  <SettingsToggle
                    v-model="personal.reduced_motion"
                    :disabled="saving"
                    :label="t('settings.reduceMotion')"
                    :description="t('settings.reduceMotionHelp')"
                  />
                  <SettingsToggle
                    v-model="personal.compact_layout"
                    :disabled="saving"
                    :label="t('settings.compactLayout')"
                    :description="t('settings.compactLayoutHelp')"
                  />
                </div>

                <div v-if="personalDirty" class="preview-warning">
                  <CircleAlert :size="17" />
                  <p>{{ t("settings.previewUnsaved") }}</p>
                </div>
              </template>
            </template>

            <template v-else-if="activeCategory === 'operations'">
              <div class="content-heading">
                <div class="section-icon tone-red"><Bell :size="20" /></div>
                <div>
                  <span class="eyebrow">{{
                    t("settings.operationsEyebrow")
                  }}</span>
                  <h2>{{ t("settings.operationsTitle") }}</h2>
                  <p>{{ t("settings.operationsHelp") }}</p>
                </div>
              </div>

              <UnavailableState
                v-if="!personalLoaded"
                :title="t('settings.unavailableTitle')"
                :message="t('settings.personalUnavailable')"
              />

              <template v-else>
                <div class="settings-list">
                  <SettingsToggle
                    v-model="personal.assignment_notifications"
                    :disabled="saving"
                    :label="t('settings.assignmentAlerts')"
                    :description="t('settings.assignmentAlertsHelp')"
                  />
                  <SettingsToggle
                    v-model="personal.escalation_notifications"
                    :disabled="saving"
                    :label="t('settings.escalationAlerts')"
                    :description="t('settings.escalationAlertsHelp')"
                  />
                  <SettingsToggle
                    v-model="personal.status_reminder_notifications"
                    :disabled="saving"
                    :label="t('settings.statusReminders')"
                    :description="t('settings.statusRemindersHelp')"
                  />
                  <SettingsToggle
                    v-model="personal.critical_alert_sound"
                    :disabled="saving"
                    :label="t('settings.criticalSound')"
                    :description="t('settings.criticalSoundHelp')"
                  />
                  <SettingsToggle
                    v-model="personal.show_assigned_incidents_first"
                    :disabled="saving"
                    :label="t('settings.assignedFirst')"
                    :description="t('settings.assignedFirstHelp')"
                  />
                </div>

                <div class="form-grid">
                  <label class="field">
                    <span class="field-label">
                      <span
                        ><ListFilter :size="15" />{{
                          t("settings.defaultSort")
                        }}</span
                      >
                    </span>
                    <select
                      v-model="personal.default_incident_sort"
                      :disabled="saving"
                    >
                      <option value="priority">
                        {{ t("settings.sortPriority") }}
                      </option>
                      <option value="newest">
                        {{ t("settings.sortNewest") }}
                      </option>
                      <option value="oldest">
                        {{ t("settings.sortOldest") }}
                      </option>
                    </select>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Map :size="15" />{{ t("settings.defaultMap") }}</span
                      >
                    </span>
                    <select
                      v-model="personal.default_map_view"
                      :disabled="saving"
                    >
                      <option value="street">
                        {{ t("settings.mapStreet") }}
                      </option>
                      <option value="terrain">
                        {{ t("settings.mapTerrain") }}
                      </option>
                    </select>
                  </label>
                </div>

                <div class="info-callout">
                  <BellRing :size="18" />
                  <p>{{ t("settings.operationsNote") }}</p>
                </div>
              </template>
            </template>

            <template v-else-if="activeCategory === 'operational-defaults'">
              <div class="content-heading">
                <div class="section-icon tone-orange">
                  <RadioTower :size="20" />
                </div>
                <div>
                  <span class="eyebrow">{{
                    t("settings.defaultsEyebrow")
                  }}</span>
                  <h2>{{ t("settings.defaultsTitle") }}</h2>
                  <p>{{ t("settings.defaultsHelp") }}</p>
                </div>
              </div>

              <UnavailableState
                v-if="!operationalLoaded"
                :title="t('settings.unavailableTitle')"
                :message="t('settings.operationalUnavailable')"
              />

              <template v-else>
                <div class="scope-badge">
                  <ShieldCheck :size="15" />
                  {{ t("settings.provincialOnly") }}
                </div>

                <div class="form-grid">
                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Radar :size="15" />{{
                          t("settings.alertRadius")
                        }}</span
                      >
                    </span>
                    <select
                      v-model.number="operational.default_alert_radius_m"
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
                      <span
                        ><Clock3 :size="15" />{{
                          t("settings.verificationReminder")
                        }}</span
                      >
                    </span>
                    <div class="number-with-unit">
                      <input
                        v-model.number="
                          operational.verification_reminder_minutes
                        "
                        type="number"
                        min="1"
                        max="240"
                        :disabled="saving"
                      />
                      <span>{{ t("settings.minutes") }}</span>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><TimerReset :size="15" />{{
                          t("settings.assignmentReminder")
                        }}</span
                      >
                    </span>
                    <div class="number-with-unit">
                      <input
                        v-model.number="operational.assignment_reminder_minutes"
                        type="number"
                        min="1"
                        max="240"
                        :disabled="saving"
                      />
                      <span>{{ t("settings.minutes") }}</span>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Mail :size="15" />{{
                          t("settings.operationalEmail")
                        }}</span
                      >
                    </span>
                    <input
                      v-model.trim="operational.operational_contact_email"
                      type="email"
                      maxlength="255"
                      placeholder="operations@example.gov.ph"
                      :disabled="saving"
                    />
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Phone :size="15" />{{
                          t("settings.operationalPhone")
                        }}</span
                      >
                    </span>
                    <input
                      v-model.trim="operational.operational_contact_phone"
                      type="tel"
                      maxlength="30"
                      placeholder="+63..."
                      :disabled="saving"
                    />
                  </label>
                </div>

                <div class="settings-list">
                  <SettingsToggle
                    v-model="operational.public_alert_requires_manual_approval"
                    :disabled="saving"
                    :label="t('settings.manualApproval')"
                    :description="t('settings.manualApprovalHelp')"
                  />
                </div>

                <section
                  class="status-group"
                  role="group"
                  :aria-labelledby="'public-alert-status-title'"
                >
                  <div class="status-group-head">
                    <strong id="public-alert-status-title">
                      {{ t("settings.publicStatuses") }}
                    </strong>
                    <p>{{ t("settings.publicStatusesHelp") }}</p>
                  </div>

                  <div class="status-options">
                    <label
                      v-for="status in publicStatuses"
                      :key="status.value"
                      class="status-option"
                      :class="{
                        selected: operational.public_alert_statuses.includes(
                          status.value,
                        ),
                      }"
                    >
                      <input
                        v-model="operational.public_alert_statuses"
                        type="checkbox"
                        :value="status.value"
                        :disabled="saving"
                      />
                      <span>{{ status.label }}</span>
                    </label>
                  </div>
                </section>
              </template>
            </template>

            <template v-else-if="activeCategory === 'system'">
              <div class="content-heading">
                <div class="section-icon tone-blue">
                  <ServerCog :size="20" />
                </div>
                <div>
                  <span class="eyebrow">{{ t("settings.systemEyebrow") }}</span>
                  <h2>{{ t("settings.systemTitle") }}</h2>
                  <p>{{ t("settings.systemHelp") }}</p>
                </div>
              </div>

              <UnavailableState
                v-if="!systemLoaded"
                :title="t('settings.unavailableTitle')"
                :message="t('settings.systemUnavailable')"
              />

              <template v-else>
                <div class="scope-badge blue">
                  <LockKeyhole :size="15" />
                  {{ t("settings.systemOnly") }}
                </div>

                <div class="form-grid">
                  <label class="field">
                    <span class="field-label">
                      <span
                        ><AppWindow :size="15" />{{
                          t("settings.appTitle")
                        }}</span
                      >
                    </span>
                    <input
                      v-model.trim="system.app_title"
                      type="text"
                      maxlength="100"
                      :disabled="saving"
                    />
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Globe2 :size="15" />{{
                          t("settings.platformLanguage")
                        }}</span
                      >
                      <small>{{
                        t("settings.platformLanguageHelpShort")
                      }}</small>
                    </span>
                    <select
                      v-model="system.default_language"
                      :disabled="saving"
                    >
                      <option value="en">English</option>
                      <option value="fil">Filipino</option>
                    </select>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Mail :size="15" />{{
                          t("settings.supportEmail")
                        }}</span
                      >
                    </span>
                    <input
                      v-model.trim="system.support_email"
                      type="email"
                      maxlength="255"
                      :disabled="saving"
                    />
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Phone :size="15" />{{
                          t("settings.supportPhone")
                        }}</span
                      >
                    </span>
                    <input
                      v-model.trim="system.support_phone"
                      type="tel"
                      maxlength="30"
                      :disabled="saving"
                    />
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Clock3 :size="15" />{{
                          t("settings.sessionTimeout")
                        }}</span
                      >
                    </span>
                    <div class="number-with-unit">
                      <input
                        v-model.number="system.session_timeout_minutes"
                        type="number"
                        min="5"
                        max="480"
                        :disabled="saving"
                      />
                      <span>{{ t("settings.minutes") }}</span>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><History :size="15" />{{
                          t("settings.loginRetention")
                        }}</span
                      >
                    </span>
                    <div class="number-with-unit">
                      <input
                        v-model.number="system.login_log_retention_days"
                        type="number"
                        min="30"
                        max="730"
                        :disabled="saving"
                      />
                      <span>{{ t("settings.days") }}</span>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><Database :size="15" />{{
                          t("settings.auditRetention")
                        }}</span
                      >
                    </span>
                    <div class="number-with-unit">
                      <input
                        v-model.number="system.audit_log_retention_days"
                        type="number"
                        min="90"
                        max="2555"
                        :disabled="saving"
                      />
                      <span>{{ t("settings.days") }}</span>
                    </div>
                  </label>

                  <label class="field">
                    <span class="field-label">
                      <span
                        ><UserRoundX :size="15" />{{
                          t("settings.deletionDelay")
                        }}</span
                      >
                    </span>
                    <div class="number-with-unit">
                      <input
                        v-model.number="system.account_deletion_delay_days"
                        type="number"
                        min="7"
                        max="90"
                        :disabled="saving"
                      />
                      <span>{{ t("settings.days") }}</span>
                    </div>
                  </label>
                </div>

                <div class="settings-list">
                  <SettingsToggle
                    v-model="system.allow_public_registration"
                    :disabled="saving"
                    :label="t('settings.publicRegistration')"
                    :description="t('settings.publicRegistrationHelp')"
                  />
                </div>

                <div class="info-callout">
                  <Globe2 :size="18" />
                  <p>{{ t("settings.platformLanguageHelp") }}</p>
                </div>
              </template>
            </template>

            <template v-else-if="activeCategory === 'integrations'">
              <div class="content-heading">
                <div class="section-icon tone-green"><Wrench :size="20" /></div>
                <div>
                  <span class="eyebrow">{{
                    t("settings.integrationsEyebrow")
                  }}</span>
                  <h2>{{ t("settings.integrationsTitle") }}</h2>
                  <p>{{ t("settings.integrationsHelp") }}</p>
                </div>
              </div>

              <UnavailableState
                v-if="!systemLoaded"
                :title="t('settings.unavailableTitle')"
                :message="t('settings.systemUnavailable')"
              />

              <div v-else class="integration-grid">
                <article
                  v-for="item in integrationEntries"
                  :key="item.key"
                  class="integration-card"
                >
                  <span class="integration-icon" :class="item.tone">
                    <component :is="item.icon" :size="19" />
                  </span>
                  <div>
                    <strong>{{ item.label }}</strong>
                    <p>{{ item.description }}</p>
                  </div>
                  <span class="status-pill" :class="{ enabled: item.enabled }">
                    <CircleCheck v-if="item.enabled" :size="13" />
                    <CircleX v-else :size="13" />
                    {{
                      item.enabled
                        ? t("settings.configured")
                        : t("settings.notConfigured")
                    }}
                  </span>
                </article>
              </div>
            </template>

            <template v-else>
              <div class="content-heading">
                <div class="section-icon tone-green">
                  <ShieldCheck :size="20" />
                </div>
                <div>
                  <span class="eyebrow">{{
                    t("settings.securityEyebrow")
                  }}</span>
                  <h2>{{ t("settings.securityTitle") }}</h2>
                  <p>{{ t("settings.securityHelp") }}</p>
                </div>
              </div>

              <div class="security-grid">
                <button
                  type="button"
                  class="security-action-card"
                  :disabled="confirm.loading"
                  @click="openConfirmation('revoke')"
                >
                  <span class="security-action-icon tone-orange"
                    ><LogOut :size="20"
                  /></span>
                  <div>
                    <strong>{{ t("settings.signOutOthers") }}</strong>
                    <p>{{ t("settings.signOutOthersHelp") }}</p>
                  </div>
                  <ChevronRight :size="18" />
                </button>

                <button
                  type="button"
                  class="security-action-card"
                  :disabled="initialLoading || confirm.loading"
                  @click="openConfirmation('reset')"
                >
                  <span class="security-action-icon tone-red"
                    ><RotateCcw :size="20"
                  /></span>
                  <div>
                    <strong>{{ t("settings.resetAvailable") }}</strong>
                    <p>{{ resetDescription }}</p>
                  </div>
                  <ChevronRight :size="18" />
                </button>
              </div>

              <div class="info-callout security-callout">
                <LockKeyhole :size="18" />
                <p>{{ t("settings.securityNote") }}</p>
              </div>
            </template>

            <footer
              v-if="
                activeCategory !== 'integrations' &&
                activeCategory !== 'security'
              "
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
                @click="saveAll"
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
import {
  computed,
  defineComponent,
  h,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import {
  Accessibility,
  AppWindow,
  Bell,
  BellRing,
  BrainCircuit,
  ChevronRight,
  CircleAlert,
  CircleCheck,
  CircleDot,
  CircleX,
  Clock3,
  CloudCog,
  Database,
  Globe2,
  History,
  Languages,
  ListFilter,
  LoaderCircle,
  LockKeyhole,
  LogOut,
  Mail,
  Map,
  Palette,
  Phone,
  Radar,
  RadioTower,
  RefreshCw,
  RotateCcw,
  Save,
  ServerCog,
  ShieldCheck,
  SlidersHorizontal,
  Sparkles,
  SunMoon,
  TimerReset,
  UserRoundX,
  Wrench,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import SettingsToggle from "../components/SettingsToggle.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { OPERATIONAL_ROLES, ROLES } from "../constants/roles";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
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
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "settings.pageTitle": "Settings",
    "settings.systemPageTitle": "System Settings",
    "settings.adminPageTitle": "Administration Settings",
    "settings.operationsPageTitle": "BFP Settings",
    "settings.unsaved": "Unsaved",
    "settings.saving": "Saving...",
    "settings.save": "Save",
    "settings.saveChanges": "Save changes",
    "settings.loadErrorTitle": "Some settings could not be loaded",
    "settings.accountSaved": "Saved to your account",
    "settings.bilingual": "English / Filipino",
    "settings.accessibilityReady": "Accessibility controls",
    "settings.provincialControl": "Province-wide defaults",
    "settings.systemControl": "Platform controls",
    "settings.categoryNavigation": "Settings categories",
    "settings.categoriesEyebrow": "Settings center",
    "settings.categoriesTitle": "Categories",
    "settings.unsavedHelp": "Changes have not been saved yet.",
    "settings.savedState": "Your saved settings are up to date.",
    "settings.unavailableTitle": "Settings unavailable",
    "settings.personalUnavailable":
      "Your personal account settings did not load. Retry before editing this category.",
    "settings.operationalUnavailable":
      "Province-wide operational defaults did not load. Retry before editing this category.",
    "settings.systemUnavailable":
      "Global system settings did not load. Retry before editing this category.",

    "settings.category.appearance": "Appearance",
    "settings.category.appearanceHelp": "Theme, language, accessibility",
    "settings.category.operations": "Operational preferences",
    "settings.category.operationsHelp": "Alerts, lists, and map defaults",
    "settings.category.defaults": "Operational defaults",
    "settings.category.defaultsHelp": "Province-wide response defaults",
    "settings.category.system": "System configuration",
    "settings.category.systemHelp": "Platform policy and defaults",
    "settings.category.integrations": "Integration status",
    "settings.category.integrationsHelp": "Connected service readiness",
    "settings.category.security": "Security",
    "settings.category.securityHelp": "Sessions and preference reset",

    "settings.appearanceEyebrow": "Appearance & accessibility",
    "settings.appearanceTitle": "Adjust your BFP-Alert interface",
    "settings.appearanceHelp":
      "Theme, language, text size, spacing, and motion preview immediately on this browser. Save to keep the changes on your account.",
    "settings.theme": "Theme",
    "settings.myLanguage": "My interface language",
    "settings.livePreview": "Live preview",
    "settings.themeLight": "Light",
    "settings.themeDark": "Dark",
    "settings.themeSystem": "Use device setting",
    "settings.previewTitle": "Live interface preview",
    "settings.previewHelp":
      "Appearance and language changes are applied immediately so you can review them before saving.",
    "settings.previewActive": "Preview active",
    "settings.largerText": "Larger text",
    "settings.largerTextHelp":
      "Increase the base text size throughout supported BFP-Alert pages.",
    "settings.reduceMotion": "Reduce animation",
    "settings.reduceMotionHelp":
      "Minimize transitions and moving effects on supported pages.",
    "settings.compactLayout": "Compact layout",
    "settings.compactLayoutHelp":
      "Use tighter spacing on supported pages without making text smaller.",
    "settings.previewUnsaved":
      "These appearance changes are only a preview until you save. Leaving this page without saving restores your last saved appearance.",

    "settings.operationsEyebrow": "Personal operations",
    "settings.operationsTitle": "Tune your operational workspace",
    "settings.operationsHelp":
      "Choose which operational alerts you receive and how incident information is prioritized for your account.",
    "settings.assignmentAlerts": "New assignment alerts",
    "settings.assignmentAlertsHelp":
      "Notify me when an incident or response assignment is assigned to me.",
    "settings.escalationAlerts": "Incident escalation alerts",
    "settings.escalationAlertsHelp":
      "Notify me when an incident I am handling becomes more urgent.",
    "settings.statusReminders": "Status update reminders",
    "settings.statusRemindersHelp":
      "Remind me when an active assignment may need a status update.",
    "settings.criticalSound": "Critical alert sound",
    "settings.criticalSoundHelp":
      "Allow an audible cue for critical operational notices on supported devices.",
    "settings.assignedFirst": "Show my assigned incidents first",
    "settings.assignedFirstHelp":
      "Prioritize incidents assigned to you in supported incident lists.",
    "settings.defaultSort": "Default incident sorting",
    "settings.sortPriority": "Priority first",
    "settings.sortNewest": "Newest first",
    "settings.sortOldest": "Oldest first",
    "settings.defaultMap": "Default map view",
    "settings.mapStreet": "Street map",
    "settings.mapTerrain": "Terrain map",
    "settings.operationsNote":
      "These are personal workspace preferences. They do not change dispatch authority, report verification rules, or another user's settings.",

    "settings.defaultsEyebrow": "Provincial operational policy",
    "settings.defaultsTitle": "Set province-wide operational defaults",
    "settings.defaultsHelp":
      "These defaults support verified-alert behavior and response reminders across the provincial workflow.",
    "settings.provincialOnly": "Provincial BFP Administrator only",
    "settings.alertRadius": "Default nearby-alert radius",
    "settings.radius500": "500 meters",
    "settings.radius1000": "1 kilometer",
    "settings.radius3000": "3 kilometers",
    "settings.radius5000": "5 kilometers",
    "settings.verificationReminder": "Verification reminder",
    "settings.assignmentReminder": "Assignment reminder",
    "settings.minutes": "minutes",
    "settings.days": "days",
    "settings.operationalEmail": "Operational contact email",
    "settings.operationalPhone": "Operational contact phone",
    "settings.manualApproval":
      "Require manual approval for public nearby alerts",
    "settings.manualApprovalHelp":
      "Keep public nearby alerts under BFP control instead of allowing an unverified citizen report to trigger them automatically.",
    "settings.publicStatuses":
      "Incident statuses allowed to trigger public alerts",
    "settings.publicStatusesHelp":
      "Select the verified incident stages that are eligible for nearby public alerts.",

    "settings.systemEyebrow": "Global platform policy",
    "settings.systemTitle": "Configure BFP-Alert platform defaults",
    "settings.systemHelp":
      "These settings affect platform-wide behavior and are restricted to the technical System Administrator.",
    "settings.systemOnly": "System Administrator only",
    "settings.appTitle": "Application title",
    "settings.platformLanguage": "Platform default language",
    "settings.platformLanguageHelpShort": "Deployment default",
    "settings.platformLanguageHelp":
      "The platform default language is different from your personal interface language. Your personal language controls this signed-in account; the platform default is the deployment fallback used by system behavior that has no user-specific preference.",
    "settings.supportEmail": "Support email",
    "settings.supportPhone": "Support phone",
    "settings.sessionTimeout": "Browser inactivity timeout",
    "settings.loginRetention": "Login-log retention",
    "settings.auditRetention": "Audit-log retention",
    "settings.deletionDelay": "Account deletion delay",
    "settings.publicRegistration": "Allow public citizen registration",
    "settings.publicRegistrationHelp":
      "When disabled, the public registration endpoint rejects new citizen registrations.",

    "settings.integrationsEyebrow": "Service readiness",
    "settings.integrationsTitle": "Review integration status",
    "settings.integrationsHelp":
      "This page shows configuration readiness only. Secret keys and credentials are never displayed.",
    "settings.configured": "Configured",
    "settings.notConfigured": "Not configured",
    "settings.integration.gemini": "Gemini chatbot",
    "settings.integration.geminiHelp":
      "AI responses for normal fire-safety and system-guidance questions.",
    "settings.integration.firebase": "Firebase Cloud Messaging",
    "settings.integration.firebaseHelp":
      "Push-notification delivery for supported browser and mobile clients.",
    "settings.integration.sms": "SMS provider",
    "settings.integration.smsHelp":
      "Urgent text-message delivery when a provider is configured.",
    "settings.integration.email": "Email delivery",
    "settings.integration.emailHelp":
      "Server mail transport used for email notifications.",
    "settings.integration.map": "OpenStreetMap / Leaflet",
    "settings.integration.mapHelp":
      "Map rendering for incidents, stations, routes, and location selection.",

    "settings.securityEyebrow": "Account security",
    "settings.securityTitle": "Protect your administrative session",
    "settings.securityHelp":
      "End other sessions or restore the settings available to your current role.",
    "settings.signOutOthers": "Sign out other devices",
    "settings.signOutOthersHelp":
      "End all other active sessions while keeping this current device signed in.",
    "settings.resetAvailable": "Reset available settings",
    "settings.resetPersonalHelp":
      "Restore your personal settings to server defaults.",
    "settings.resetProvincialHelp":
      "Restore your personal settings and province-wide operational defaults to server defaults.",
    "settings.resetSystemHelp":
      "Restore your personal settings and global system settings to server defaults.",
    "settings.securityNote":
      "Resetting settings does not delete your account, reports, incidents, operational records, or audit logs.",

    "settings.savedTitle": "Settings saved",
    "settings.savedMessage": "Your changed settings were saved successfully.",
    "settings.partialSaveTitle": "Some settings were not saved",
    "settings.partialSaveMessage":
      "At least one settings scope could not be saved. Review the error and retry.",
    "settings.resetTitle": "Reset settings?",
    "settings.resetButton": "Reset settings",
    "settings.resetSuccessTitle": "Settings reset",
    "settings.resetSuccessMessage":
      "The settings available to your role were reset successfully.",
    "settings.revokeTitle": "Sign out other devices?",
    "settings.revokeDescription":
      "This signs out all other devices using your account. Your current session remains active.",
    "settings.revokeButton": "Sign out other devices",
    "settings.revokeSuccessTitle": "Other devices signed out",
    "settings.revokeSuccessMessage": "All other active sessions were ended.",
    "settings.actionErrorTitle": "Unable to complete action",
    "settings.actionErrorMessage":
      "The requested settings action could not be completed.",

    "role.system": "System Administrator",
    "role.provincialAdmin": "Provincial BFP Administrator",
    "role.operationsAdmin": "Provincial Operations Administrator",
    "role.municipalAdmin": "Municipal/City BFP Administrator",
    "role.personnel": "BFP Personnel",
    "role.systemHero":
      "Manage platform policy, personal preferences, integration readiness, and administrative session security from one organized settings center.",
    "role.provincialHero":
      "Manage your personal operational workspace together with the province-wide defaults you are authorized to control.",
    "role.operationsHero":
      "Manage the personal alerts, display preferences, and workspace defaults you use while verifying and coordinating incidents.",
    "role.municipalHero":
      "Manage the personal alerts, display preferences, and workspace defaults used while coordinating station response.",
    "role.personnelHero":
      "Manage the personal alerts, display preferences, and workspace defaults used during incident response.",
    "hero.system": "Control the platform without mixing personal preferences",
    "hero.provincial": "Keep response work fast, clear, and consistent",
    "hero.operational": "Shape your BFP-Alert operational workspace",
  },

  fil: {
    "settings.pageTitle": "Mga Setting",
    "settings.systemPageTitle": "Mga Setting ng System",
    "settings.adminPageTitle": "Mga Setting ng Administrasyon",
    "settings.operationsPageTitle": "Mga Setting ng BFP",
    "settings.unsaved": "Hindi pa naka-save",
    "settings.saving": "Sine-save...",
    "settings.save": "I-save",
    "settings.saveChanges": "I-save ang pagbabago",
    "settings.loadErrorTitle": "May mga setting na hindi ma-load",
    "settings.accountSaved": "Naka-save sa iyong account",
    "settings.bilingual": "English / Filipino",
    "settings.accessibilityReady": "Accessibility controls",
    "settings.provincialControl": "Province-wide defaults",
    "settings.systemControl": "Platform controls",
    "settings.categoryNavigation": "Mga kategorya ng setting",
    "settings.categoriesEyebrow": "Settings center",
    "settings.categoriesTitle": "Mga Kategorya",
    "settings.unsavedHelp": "May mga pagbabagong hindi pa naka-save.",
    "settings.savedState": "Updated ang iyong naka-save na settings.",
    "settings.unavailableTitle": "Hindi available ang settings",
    "settings.personalUnavailable":
      "Hindi na-load ang personal settings ng account mo. Subukan muli bago mag-edit.",
    "settings.operationalUnavailable":
      "Hindi na-load ang province-wide operational defaults. Subukan muli bago mag-edit.",
    "settings.systemUnavailable":
      "Hindi na-load ang global system settings. Subukan muli bago mag-edit.",

    "settings.category.appearance": "Itsura",
    "settings.category.appearanceHelp": "Theme, wika, accessibility",
    "settings.category.operations": "Operational preferences",
    "settings.category.operationsHelp": "Alerts, lists, at map defaults",
    "settings.category.defaults": "Operational defaults",
    "settings.category.defaultsHelp": "Province-wide response defaults",
    "settings.category.system": "System configuration",
    "settings.category.systemHelp": "Platform policy at defaults",
    "settings.category.integrations": "Integration status",
    "settings.category.integrationsHelp": "Kahandaan ng connected services",
    "settings.category.security": "Seguridad",
    "settings.category.securityHelp": "Sessions at preference reset",

    "settings.appearanceEyebrow": "Itsura at accessibility",
    "settings.appearanceTitle": "Ayusin ang iyong BFP-Alert interface",
    "settings.appearanceHelp":
      "Ang theme, wika, laki ng text, spacing, at motion ay agad na pine-preview sa browser na ito. I-save para manatili ang pagbabago sa iyong account.",
    "settings.theme": "Theme",
    "settings.myLanguage": "Wika ng aking interface",
    "settings.livePreview": "Live preview",
    "settings.themeLight": "Maliwanag",
    "settings.themeDark": "Madilim",
    "settings.themeSystem": "Gamitin ang setting ng device",
    "settings.previewTitle": "Live interface preview",
    "settings.previewHelp":
      "Agad na ina-apply ang pagbabago sa itsura at wika para makita mo muna bago i-save.",
    "settings.previewActive": "Aktibo ang preview",
    "settings.largerText": "Mas malaking text",
    "settings.largerTextHelp":
      "Palakihin ang base text size sa mga suportadong BFP-Alert page.",
    "settings.reduceMotion": "Bawasan ang animation",
    "settings.reduceMotionHelp":
      "Bawasan ang transitions at gumagalaw na effects sa mga suportadong page.",
    "settings.compactLayout": "Compact layout",
    "settings.compactLayoutHelp":
      "Gumamit ng mas masikip na spacing nang hindi pinapaliit ang text.",
    "settings.previewUnsaved":
      "Preview lamang ang mga pagbabagong ito hanggang i-save mo. Kapag umalis nang hindi nagse-save, ibabalik ang huling naka-save na itsura.",

    "settings.operationsEyebrow": "Personal operations",
    "settings.operationsTitle": "Ayusin ang iyong operational workspace",
    "settings.operationsHelp":
      "Piliin ang operational alerts na matatanggap mo at kung paano ipa-prioritize ang incident information para sa account mo.",
    "settings.assignmentAlerts": "Bagong assignment alerts",
    "settings.assignmentAlertsHelp":
      "Abisuhan ako kapag may incident o response assignment na itinalaga sa akin.",
    "settings.escalationAlerts": "Incident escalation alerts",
    "settings.escalationAlertsHelp":
      "Abisuhan ako kapag mas naging urgent ang incident na hinahawakan ko.",
    "settings.statusReminders": "Status update reminders",
    "settings.statusRemindersHelp":
      "Paalalahanan ako kapag maaaring kailangan nang i-update ang status ng active assignment.",
    "settings.criticalSound": "Critical alert sound",
    "settings.criticalSoundHelp":
      "Payagan ang tunog para sa critical operational notices sa suportadong devices.",
    "settings.assignedFirst":
      "Ipakita muna ang incidents na naka-assign sa akin",
    "settings.assignedFirstHelp":
      "Unahin ang incidents na naka-assign sa iyo sa mga suportadong incident list.",
    "settings.defaultSort": "Default incident sorting",
    "settings.sortPriority": "Priority muna",
    "settings.sortNewest": "Pinakabago muna",
    "settings.sortOldest": "Pinakaluma muna",
    "settings.defaultMap": "Default map view",
    "settings.mapStreet": "Street map",
    "settings.mapTerrain": "Terrain map",
    "settings.operationsNote":
      "Personal workspace preferences lamang ang mga ito. Hindi nito binabago ang dispatch authority, report verification rules, o settings ng ibang user.",

    "settings.defaultsEyebrow": "Provincial operational policy",
    "settings.defaultsTitle": "Itakda ang province-wide operational defaults",
    "settings.defaultsHelp":
      "Sinusuportahan ng defaults na ito ang verified-alert behavior at response reminders sa provincial workflow.",
    "settings.provincialOnly": "Para lamang sa Provincial BFP Administrator",
    "settings.alertRadius": "Default nearby-alert radius",
    "settings.radius500": "500 metro",
    "settings.radius1000": "1 kilometro",
    "settings.radius3000": "3 kilometro",
    "settings.radius5000": "5 kilometro",
    "settings.verificationReminder": "Verification reminder",
    "settings.assignmentReminder": "Assignment reminder",
    "settings.minutes": "minuto",
    "settings.days": "araw",
    "settings.operationalEmail": "Operational contact email",
    "settings.operationalPhone": "Operational contact phone",
    "settings.manualApproval":
      "Kailangan ng manual approval para sa public nearby alerts",
    "settings.manualApprovalHelp":
      "Panatilihin sa kontrol ng BFP ang public nearby alerts at huwag hayaang automatic itong ma-trigger ng hindi pa beripikadong citizen report.",
    "settings.publicStatuses":
      "Incident statuses na maaaring mag-trigger ng public alerts",
    "settings.publicStatusesHelp":
      "Piliin ang verified incident stages na maaaring gamitin para sa nearby public alerts.",

    "settings.systemEyebrow": "Global platform policy",
    "settings.systemTitle": "I-configure ang BFP-Alert platform defaults",
    "settings.systemHelp":
      "Platform-wide ang epekto ng mga setting na ito at para lamang sa technical System Administrator.",
    "settings.systemOnly": "Para lamang sa System Administrator",
    "settings.appTitle": "Pangalan ng application",
    "settings.platformLanguage": "Default na wika ng platform",
    "settings.platformLanguageHelpShort": "Deployment default",
    "settings.platformLanguageHelp":
      "Magkaiba ang platform default language at personal interface language. Ang personal language ang ginagamit ng kasalukuyang account; ang platform default ay fallback ng deployment kapag walang user-specific preference.",
    "settings.supportEmail": "Support email",
    "settings.supportPhone": "Support phone",
    "settings.sessionTimeout": "Browser inactivity timeout",
    "settings.loginRetention": "Login-log retention",
    "settings.auditRetention": "Audit-log retention",
    "settings.deletionDelay": "Account deletion delay",
    "settings.publicRegistration": "Payagan ang public citizen registration",
    "settings.publicRegistrationHelp":
      "Kapag naka-disable, tatanggihan ng public registration endpoint ang bagong citizen registrations.",

    "settings.integrationsEyebrow": "Kahandaan ng serbisyo",
    "settings.integrationsTitle": "Suriin ang integration status",
    "settings.integrationsHelp":
      "Configuration readiness lamang ang ipinapakita rito. Hindi kailanman ipinapakita ang secret keys at credentials.",
    "settings.configured": "Naka-configure",
    "settings.notConfigured": "Hindi naka-configure",
    "settings.integration.gemini": "Gemini chatbot",
    "settings.integration.geminiHelp":
      "AI responses para sa normal na fire-safety at system-guidance questions.",
    "settings.integration.firebase": "Firebase Cloud Messaging",
    "settings.integration.firebaseHelp":
      "Push-notification delivery para sa suportadong browser at mobile clients.",
    "settings.integration.sms": "SMS provider",
    "settings.integration.smsHelp":
      "Urgent text-message delivery kapag may naka-configure na provider.",
    "settings.integration.email": "Email delivery",
    "settings.integration.emailHelp":
      "Server mail transport para sa email notifications.",
    "settings.integration.map": "OpenStreetMap / Leaflet",
    "settings.integration.mapHelp":
      "Map rendering para sa incidents, stations, routes, at location selection.",

    "settings.securityEyebrow": "Seguridad ng account",
    "settings.securityTitle": "Protektahan ang administrative session",
    "settings.securityHelp":
      "I-end ang ibang sessions o ibalik ang settings na available sa kasalukuyang role.",
    "settings.signOutOthers": "I-sign out ang ibang devices",
    "settings.signOutOthersHelp":
      "I-end ang lahat ng ibang active sessions habang nananatiling signed in ang device na ito.",
    "settings.resetAvailable": "I-reset ang available settings",
    "settings.resetPersonalHelp":
      "Ibalik ang personal settings sa server defaults.",
    "settings.resetProvincialHelp":
      "Ibalik ang personal settings at province-wide operational defaults sa server defaults.",
    "settings.resetSystemHelp":
      "Ibalik ang personal settings at global system settings sa server defaults.",
    "settings.securityNote":
      "Ang pag-reset ng settings ay hindi nagde-delete ng account, reports, incidents, operational records, o audit logs.",

    "settings.savedTitle": "Na-save ang settings",
    "settings.savedMessage": "Matagumpay na na-save ang mga binagong setting.",
    "settings.partialSaveTitle": "May settings na hindi na-save",
    "settings.partialSaveMessage":
      "May hindi na-save na settings scope. Tingnan ang error at subukan muli.",
    "settings.resetTitle": "I-reset ang settings?",
    "settings.resetButton": "I-reset ang settings",
    "settings.resetSuccessTitle": "Na-reset ang settings",
    "settings.resetSuccessMessage":
      "Matagumpay na na-reset ang settings na available sa iyong role.",
    "settings.revokeTitle": "I-sign out ang ibang devices?",
    "settings.revokeDescription":
      "Isi-sign out nito ang lahat ng ibang devices na gumagamit ng account mo. Mananatiling active ang kasalukuyang session.",
    "settings.revokeButton": "I-sign out ang ibang devices",
    "settings.revokeSuccessTitle": "Na-sign out ang ibang devices",
    "settings.revokeSuccessMessage":
      "Na-end ang lahat ng ibang active sessions.",
    "settings.actionErrorTitle": "Hindi makumpleto ang action",
    "settings.actionErrorMessage":
      "Hindi makumpleto ang hinihinging settings action.",

    "role.system": "System Administrator",
    "role.provincialAdmin": "Provincial BFP Administrator",
    "role.operationsAdmin": "Provincial Operations Administrator",
    "role.municipalAdmin": "Municipal/City BFP Administrator",
    "role.personnel": "BFP Personnel",
    "role.systemHero":
      "Pamahalaan ang platform policy, personal preferences, integration readiness, at administrative session security sa isang organisadong settings center.",
    "role.provincialHero":
      "Pamahalaan ang personal operational workspace kasama ang province-wide defaults na awtorisado mong kontrolin.",
    "role.operationsHero":
      "Pamahalaan ang personal alerts, display preferences, at workspace defaults habang nagbe-verify at nagko-coordinate ng incidents.",
    "role.municipalHero":
      "Pamahalaan ang personal alerts, display preferences, at workspace defaults habang nagko-coordinate ng station response.",
    "role.personnelHero":
      "Pamahalaan ang personal alerts, display preferences, at workspace defaults habang tumutugon sa incident.",
    "hero.system":
      "Kontrolin ang platform nang hindi hinahalo ang personal preferences",
    "hero.provincial":
      "Panatilihing mabilis, malinaw, at consistent ang response work",
    "hero.operational": "Ayusin ang iyong BFP-Alert operational workspace",
  },
};

const { userRole } = useAuth();
const { theme, compactLayout, reducedMotion, toggleTheme, applyPreferences } =
  useTheme();
const { t } = useI18n(messages);

const isOperationalUser = computed(() =>
  OPERATIONAL_ROLES.includes(userRole.value),
);
const isProvincialAdministrator = computed(
  () => userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
);
const isSystemAdministrator = computed(
  () => userRole.value === ROLES.SYSTEM_ADMINISTRATOR,
);

const pageTitle = computed(() => {
  if (isSystemAdministrator.value) return t("settings.systemPageTitle");
  if (isProvincialAdministrator.value) return t("settings.adminPageTitle");
  return t("settings.operationsPageTitle");
});

const roleDisplayName = computed(() => {
  if (userRole.value === ROLES.SYSTEM_ADMINISTRATOR) return t("role.system");
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR)
    return t("role.provincialAdmin");
  if (userRole.value === ROLES.PROVINCIAL_OPERATIONS_ADMIN)
    return t("role.operationsAdmin");
  if (
    userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR ||
    userRole.value === ROLES.LEGACY_BFP_ADMINISTRATOR
  )
    return t("role.municipalAdmin");
  return t("role.personnel");
});

const heroTitle = computed(() => {
  if (isSystemAdministrator.value) return t("hero.system");
  if (isProvincialAdministrator.value) return t("hero.provincial");
  return t("hero.operational");
});

const roleDescription = computed(() => {
  if (isSystemAdministrator.value) return t("role.systemHero");
  if (isProvincialAdministrator.value) return t("role.provincialHero");
  if (userRole.value === ROLES.PROVINCIAL_OPERATIONS_ADMIN)
    return t("role.operationsHero");
  if (
    userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR ||
    userRole.value === ROLES.LEGACY_BFP_ADMINISTRATOR
  )
    return t("role.municipalHero");
  return t("role.personnelHero");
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

const savedPersonal = reactive({ ...personal });
const savedOperational = reactive({
  ...operational,
  public_alert_statuses: [...operational.public_alert_statuses],
});
const savedSystem = reactive({ ...system });
const integrations = reactive({});

const initialLoading = ref(true);
const personalLoaded = ref(false);
const operationalLoaded = ref(false);
const systemLoaded = ref(false);
const saving = ref(false);
const loadIssues = ref([]);
const activeCategory = ref("appearance");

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

const PERSONAL_KEYS = [
  "theme",
  "language",
  "larger_text",
  "reduced_motion",
  "compact_layout",
  "email_notifications",
  "announcement_notifications",
  "safety_reminders",
  "assignment_notifications",
  "escalation_notifications",
  "status_reminder_notifications",
  "critical_alert_sound",
  "show_assigned_incidents_first",
  "default_incident_sort",
  "default_map_view",
];

const APPEARANCE_KEYS = [
  "theme",
  "language",
  "larger_text",
  "reduced_motion",
  "compact_layout",
];

const OPERATIONAL_KEYS = [
  "default_alert_radius_m",
  "public_alert_requires_manual_approval",
  "public_alert_statuses",
  "verification_reminder_minutes",
  "assignment_reminder_minutes",
  "operational_contact_email",
  "operational_contact_phone",
  "default_map_latitude",
  "default_map_longitude",
];

const SYSTEM_KEYS = [
  "app_title",
  "support_email",
  "support_phone",
  "default_language",
  "session_timeout_minutes",
  "allow_public_registration",
  "login_log_retention_days",
  "audit_log_retention_days",
  "account_deletion_delay_days",
];

const categories = computed(() => {
  const items = [
    {
      key: "appearance",
      icon: Palette,
      tone: "tone-purple",
      label: t("settings.category.appearance"),
      description: t("settings.category.appearanceHelp"),
    },
  ];

  if (isOperationalUser.value) {
    items.push({
      key: "operations",
      icon: Bell,
      tone: "tone-red",
      label: t("settings.category.operations"),
      description: t("settings.category.operationsHelp"),
    });
  }

  if (isProvincialAdministrator.value) {
    items.push({
      key: "operational-defaults",
      icon: RadioTower,
      tone: "tone-orange",
      label: t("settings.category.defaults"),
      description: t("settings.category.defaultsHelp"),
    });
  }

  if (isSystemAdministrator.value) {
    items.push(
      {
        key: "system",
        icon: ServerCog,
        tone: "tone-blue",
        label: t("settings.category.system"),
        description: t("settings.category.systemHelp"),
      },
      {
        key: "integrations",
        icon: Wrench,
        tone: "tone-green",
        label: t("settings.category.integrations"),
        description: t("settings.category.integrationsHelp"),
      },
    );
  }

  items.push({
    key: "security",
    icon: ShieldCheck,
    tone: "tone-green",
    label: t("settings.category.security"),
    description: t("settings.category.securityHelp"),
  });

  return items;
});

const activeCategoryLabel = computed(
  () =>
    categories.value.find((category) => category.key === activeCategory.value)
      ?.label || pageTitle.value,
);

const publicStatuses = computed(() => [
  { value: "verified", label: t("status.verified") },
  { value: "responding", label: t("status.responding") },
  { value: "contained", label: t("status.contained") },
]);

const integrationEntries = computed(() => [
  {
    key: "gemini",
    icon: BrainCircuit,
    tone: "tone-purple",
    label: t("settings.integration.gemini"),
    description: t("settings.integration.geminiHelp"),
    enabled: Boolean(integrations.gemini_configured),
  },
  {
    key: "firebase",
    icon: BellRing,
    tone: "tone-red",
    label: t("settings.integration.firebase"),
    description: t("settings.integration.firebaseHelp"),
    enabled: Boolean(integrations.firebase_configured),
  },
  {
    key: "sms",
    icon: Phone,
    tone: "tone-orange",
    label: t("settings.integration.sms"),
    description: t("settings.integration.smsHelp"),
    enabled: Boolean(integrations.sms_configured),
  },
  {
    key: "email",
    icon: Mail,
    tone: "tone-blue",
    label: t("settings.integration.email"),
    description: t("settings.integration.emailHelp"),
    enabled: Boolean(integrations.email_delivery_available),
  },
  {
    key: "map",
    icon: Map,
    tone: "tone-green",
    label: t("settings.integration.map"),
    description: t("settings.integration.mapHelp"),
    enabled: Boolean(integrations.map_service_configured),
  },
]);

function canonical(value) {
  if (Array.isArray(value)) return JSON.stringify([...value].sort());
  if (value === null || value === undefined) return "";
  return JSON.stringify(value);
}

function scopeDirty(source, saved, keys) {
  return keys.some((key) => canonical(source[key]) !== canonical(saved[key]));
}

const personalDirty = computed(
  () =>
    personalLoaded.value && scopeDirty(personal, savedPersonal, PERSONAL_KEYS),
);
const operationalDirty = computed(
  () =>
    isProvincialAdministrator.value &&
    operationalLoaded.value &&
    scopeDirty(operational, savedOperational, OPERATIONAL_KEYS),
);
const systemDirty = computed(
  () =>
    isSystemAdministrator.value &&
    systemLoaded.value &&
    scopeDirty(system, savedSystem, SYSTEM_KEYS),
);
const settingsDirty = computed(
  () => personalDirty.value || operationalDirty.value || systemDirty.value,
);

const resetDescription = computed(() => {
  if (isSystemAdministrator.value) return t("settings.resetSystemHelp");
  if (isProvincialAdministrator.value) return t("settings.resetProvincialHelp");
  return t("settings.resetPersonalHelp");
});

watch(
  () => APPEARANCE_KEYS.map((key) => personal[key]),
  () => {
    if (personalLoaded.value && !initialLoading.value) {
      applyPreferences(personal, false);
    }
  },
);

watch(categories, (next) => {
  if (!next.some((item) => item.key === activeCategory.value)) {
    activeCategory.value = next[0]?.key || "appearance";
  }
});

function assignScope(target, saved, data, keys) {
  for (const key of keys) {
    if (Object.prototype.hasOwnProperty.call(data ?? {}, key)) {
      target[key] = Array.isArray(data[key]) ? [...data[key]] : data[key];
    }
  }

  for (const key of keys) {
    saved[key] = Array.isArray(target[key]) ? [...target[key]] : target[key];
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

async function loadAll() {
  initialLoading.value = true;
  loadIssues.value = [];

  personalLoaded.value = false;
  operationalLoaded.value = false;
  systemLoaded.value = false;

  const tasks = [
    {
      key: "personal",
      promise: fetchMySettings(),
    },
  ];

  if (isProvincialAdministrator.value) {
    tasks.push({
      key: "operational",
      promise: fetchOperationalSettings(),
    });
  }

  if (isSystemAdministrator.value) {
    tasks.push({
      key: "system",
      promise: fetchSystemSettings(),
    });
  }

  const results = await Promise.allSettled(tasks.map((task) => task.promise));

  results.forEach((result, index) => {
    const task = tasks[index];

    if (result.status === "fulfilled") {
      if (task.key === "personal") {
        assignScope(
          personal,
          savedPersonal,
          result.value.settings ?? {},
          PERSONAL_KEYS,
        );
        personalLoaded.value = true;
        applyPreferences(personal, true);
      }

      if (task.key === "operational") {
        assignScope(
          operational,
          savedOperational,
          result.value.settings ?? {},
          OPERATIONAL_KEYS,
        );
        operationalLoaded.value = true;
      }

      if (task.key === "system") {
        assignScope(
          system,
          savedSystem,
          result.value.settings ?? {},
          SYSTEM_KEYS,
        );
        Object.assign(integrations, result.value.integrations ?? {});
        systemLoaded.value = true;
        if (system.app_title) document.title = system.app_title;
      }

      return;
    }

    const fallback =
      task.key === "personal"
        ? t("settings.personalUnavailable")
        : task.key === "operational"
          ? t("settings.operationalUnavailable")
          : t("settings.systemUnavailable");

    loadIssues.value.push(apiError(result.reason, fallback));
  });

  initialLoading.value = false;
}

async function saveAll() {
  if (!settingsDirty.value || saving.value) return;

  saving.value = true;

  const tasks = [];

  if (personalDirty.value) {
    tasks.push({
      key: "personal",
      promise: updateMySettings({ ...personal }),
    });
  }

  if (operationalDirty.value) {
    tasks.push({
      key: "operational",
      promise: updateOperationalSettings({
        ...operational,
        public_alert_statuses: [...operational.public_alert_statuses],
      }),
    });
  }

  if (systemDirty.value) {
    tasks.push({
      key: "system",
      promise: updateSystemSettings({ ...system }),
    });
  }

  try {
    const results = await Promise.allSettled(tasks.map((task) => task.promise));
    const failures = [];

    results.forEach((result, index) => {
      const task = tasks[index];

      if (result.status === "fulfilled") {
        if (task.key === "personal") {
          assignScope(
            personal,
            savedPersonal,
            result.value.settings ?? {},
            PERSONAL_KEYS,
          );
          applyPreferences(personal, true);
        }

        if (task.key === "operational") {
          assignScope(
            operational,
            savedOperational,
            result.value.settings ?? {},
            OPERATIONAL_KEYS,
          );
        }

        if (task.key === "system") {
          assignScope(
            system,
            savedSystem,
            result.value.settings ?? {},
            SYSTEM_KEYS,
          );
          Object.assign(integrations, result.value.integrations ?? {});
          document.title = system.app_title || "BFP-Alert";
        }

        return;
      }

      failures.push(apiError(result.reason, t("settings.partialSaveMessage")));
    });

    if (failures.length) {
      showNotice("error", t("settings.partialSaveTitle"), failures.join(" "));
    } else {
      showNotice(
        "success",
        t("settings.savedTitle"),
        t("settings.savedMessage"),
      );
    }
  } finally {
    saving.value = false;
  }
}

function toggleSettingsTheme() {
  if (!personalLoaded.value) {
    toggleTheme();
    return;
  }

  const resolved = document.documentElement.getAttribute("data-theme");
  personal.theme = resolved === "dark" ? "light" : "dark";
}

function openConfirmation(action) {
  pendingAction.value = action;
  confirm.open = true;
  confirm.loading = false;
  confirm.variant = "warning";

  if (action === "reset") {
    confirm.title = t("settings.resetTitle");
    confirm.description = resetDescription.value;
    confirm.confirmText = t("settings.resetButton");
  } else {
    confirm.title = t("settings.revokeTitle");
    confirm.description = t("settings.revokeDescription");
    confirm.confirmText = t("settings.revokeButton");
  }
}

async function performPendingAction({ close }) {
  if (!pendingAction.value) return;

  confirm.loading = true;

  try {
    if (pendingAction.value === "revoke") {
      const data = await signOutOtherDevices();
      close();
      showNotice(
        "success",
        t("settings.revokeSuccessTitle"),
        data.message || t("settings.revokeSuccessMessage"),
      );
      return;
    }

    const tasks = [{ key: "personal", promise: resetMySettings() }];

    if (isProvincialAdministrator.value) {
      tasks.push({
        key: "operational",
        promise: resetOperationalSettings(),
      });
    }

    if (isSystemAdministrator.value) {
      tasks.push({
        key: "system",
        promise: resetSystemSettings(),
      });
    }

    const results = await Promise.allSettled(tasks.map((task) => task.promise));
    const failures = [];

    results.forEach((result, index) => {
      const task = tasks[index];

      if (result.status === "fulfilled") {
        if (task.key === "personal") {
          assignScope(
            personal,
            savedPersonal,
            result.value.settings ?? {},
            PERSONAL_KEYS,
          );
          personalLoaded.value = true;
          applyPreferences(personal, true);
        }

        if (task.key === "operational") {
          assignScope(
            operational,
            savedOperational,
            result.value.settings ?? {},
            OPERATIONAL_KEYS,
          );
          operationalLoaded.value = true;
        }

        if (task.key === "system") {
          assignScope(
            system,
            savedSystem,
            result.value.settings ?? {},
            SYSTEM_KEYS,
          );
          Object.assign(integrations, result.value.integrations ?? {});
          systemLoaded.value = true;
          document.title = system.app_title || "BFP-Alert";
        }

        return;
      }

      failures.push(apiError(result.reason, t("settings.actionErrorMessage")));
    });

    close();

    if (failures.length) {
      showNotice("error", t("settings.actionErrorTitle"), failures.join(" "));
    } else {
      showNotice(
        "success",
        t("settings.resetSuccessTitle"),
        t("settings.resetSuccessMessage"),
      );
    }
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

const UnavailableState = defineComponent({
  name: "UnavailableState",
  props: {
    title: { type: String, required: true },
    message: { type: String, required: true },
  },
  setup(props) {
    return () =>
      h("div", { class: "unavailable-state" }, [
        h(CircleAlert, { size: 28 }),
        h("h3", props.title),
        h("p", props.message),
      ]);
  },
});

onMounted(loadAll);

onBeforeUnmount(() => {
  if (personalLoaded.value && personalDirty.value) {
    applyPreferences(savedPersonal, true);
  }
});
</script>

<style scoped>
.settings-page {
  display: flex;
  width: 100%;
  min-width: 0;
  min-height: 100vh;
  flex-direction: column;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1180px, 100%);
  min-width: 0;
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

.action-btn,
.primary-btn,
.secondary-btn,
.category-btn,
.security-action-card {
  font: inherit;
}

.save-action,
.primary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  border: 1px solid #ff4444;
  border-radius: 0.62rem;
  background: #ff4444;
  color: #fff;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.save-action {
  min-height: 2.42rem;
  padding: 0.52rem 0.7rem;
}

.primary-btn {
  min-height: 2.35rem;
  padding: 0.5rem 0.68rem;
}

.save-action:disabled,
.primary-btn:disabled,
.secondary-btn:disabled,
.security-action-card:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.secondary-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.64rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 750;
  cursor: pointer;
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
  grid-template-columns: minmax(0, 1.4fr) minmax(min(100%, 280px), 0.6fr);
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
  max-width: 800px;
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

.hero-meta span,
.scope-badge {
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
      rgba(220, 38, 38, 0.08),
      transparent 60%
    ),
    var(--bg-primary);
  isolation: isolate;
}

.hero-visual::before,
.hero-visual::after {
  content: "";
  position: absolute;
  border: 1px solid rgba(220, 38, 38, 0.12);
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
  border: 1px solid rgba(220, 38, 38, 0.22);
  border-radius: 1.55rem;
  background: var(--bg-secondary);
  color: #dc2626;
  transform: rotate(-3deg);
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
.node-language {
  top: 0.8rem;
  right: 0.9rem;
  color: #7c3aed;
}
.node-shield {
  bottom: 0.8rem;
  left: 0.9rem;
  color: #16a34a;
}
.node-system {
  right: 0.9rem;
  bottom: 0.8rem;
  color: #2563eb;
}

.settings-shell {
  display: grid;
  grid-template-columns: minmax(min(100%, 270px), 0.32fr) minmax(0, 0.68fr);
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
  border-radius: 1rem 0 0 1rem;
  background: var(--bg-secondary);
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

.category-icon,
.section-icon,
.preview-icon,
.security-action-icon,
.integration-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.category-icon {
  width: 2.35rem;
  height: 2.35rem;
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
  width: 2.5rem;
  height: 2.5rem;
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
.field select {
  box-sizing: border-box;
  width: 100%;
  min-height: 2.65rem;
  padding: 0.58rem 0.66rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.field input:focus,
.field select:focus {
  outline: none;
  border-color: rgba(255, 68, 68, 0.58);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.number-with-unit {
  display: flex;
  align-items: center;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
}

.number-with-unit input {
  min-width: 0;
  flex: 1;
  border: 0;
  border-radius: 0;
  box-shadow: none;
}

.number-with-unit > span {
  flex-shrink: 0;
  padding: 0 0.68rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 700;
}

.settings-list {
  display: grid;
  margin-top: 0.72rem;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.75rem;
  background: var(--bg-primary);
}

.settings-list :deep(.toggle-row) {
  min-width: 0;
  padding: 0.74rem;
  border-bottom: 1px solid var(--border-light);
}

.settings-list :deep(.toggle-row:last-child) {
  border-bottom: 0;
}

.settings-list :deep(.toggle-row > div) {
  min-width: 0;
}

.settings-list :deep(.toggle-row strong) {
  font-size: var(--bfp-font-label);
}

.settings-list :deep(.toggle-row p) {
  margin-top: 0.12rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.settings-list :deep(.switch input:focus-visible + .slider) {
  outline: 3px solid rgba(255, 68, 68, 0.14);
  outline-offset: 2px;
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
  width: 2.2rem;
  height: 2.2rem;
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

.preview-warning,
.info-callout {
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

.preview-warning {
  border-color: rgba(217, 119, 6, 0.18);
  background: rgba(217, 119, 6, 0.055);
}

.preview-warning > svg {
  color: #d97706;
}

.info-callout > svg {
  color: #2563eb;
}

.preview-warning > svg,
.info-callout > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
}

.preview-warning p,
.info-callout p {
  margin: 0;
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.scope-badge {
  width: fit-content;
  margin-top: 0.72rem;
  border-color: rgba(234, 88, 12, 0.18);
  background: rgba(234, 88, 12, 0.055);
  color: #ea580c;
}

.scope-badge.blue {
  border-color: rgba(37, 99, 235, 0.18);
  background: rgba(37, 99, 235, 0.055);
  color: #2563eb;
}

.status-group {
  box-sizing: border-box;
  width: 100%;
  max-width: 100%;
  min-width: 0;
  margin-top: 0.72rem;
  padding: 0.72rem;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.status-group-head {
  min-width: 0;
  max-width: 100%;
  padding-bottom: 0.62rem;
  margin-bottom: 0.6rem;
  border-bottom: 1px solid var(--border-light);
}

.status-group-head strong {
  display: block;
  max-width: 100%;
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 800;
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.status-group-head p {
  max-width: 100%;
  margin: 0.18rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
  overflow-wrap: anywhere;
}

.status-options {
  display: flex;
  max-width: 100%;
  min-width: 0;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.status-option {
  position: relative;
  display: inline-flex;
  align-items: center;
  min-height: 2rem;
  margin: 0;
  padding: 0.35rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-secondary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 750;
  cursor: pointer;
}

.status-option.selected {
  border-color: rgba(255, 68, 68, 0.25);
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
}

.status-option input {
  position: absolute;
  width: 1px;
  height: 1px;
  min-width: 0;
  margin: 0;
  padding: 0;
  overflow: hidden;
  border: 0;
  clip: rect(0 0 0 0);
  clip-path: inset(50%);
  white-space: nowrap;
  opacity: 0;
}

.status-option:has(input:focus-visible) {
  outline: 3px solid rgba(255, 68, 68, 0.14);
  outline-offset: 2px;
}

.integration-grid {
  display: grid;
  gap: 0.55rem;
  margin-top: 0.75rem;
}

.integration-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.55rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.integration-icon {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: 0.72rem;
}

.integration-card > div {
  min-width: 0;
}

.integration-card strong {
  display: block;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.integration-card p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  flex-shrink: 0;
  padding: 0.26rem 0.44rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
  font-size: var(--bfp-font-small);
  font-weight: 800;
  white-space: nowrap;
}

.status-pill.enabled {
  background: rgba(22, 163, 74, 0.09);
  color: #15803d;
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
  cursor: pointer;
}

.security-action-card:hover:not(:disabled) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.24);
  box-shadow: var(--shadow-sm);
}

.security-action-icon {
  width: 2.45rem;
  height: 2.45rem;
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

.unavailable-state {
  display: grid;
  min-height: 18rem;
  place-items: center;
  align-content: center;
  padding: 1rem;
  text-align: center;
  color: var(--text-secondary);
}

.unavailable-state svg {
  color: #dc2626;
}

.unavailable-state h3 {
  margin: 0.55rem 0 0.2rem;
  font-size: var(--bfp-font-section);
}

.unavailable-state p {
  max-width: 540px;
  margin: 0;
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

.tone-red {
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}
.tone-orange {
  background: rgba(234, 88, 12, 0.09);
  color: #ea580c;
}
.tone-blue {
  background: rgba(37, 99, 235, 0.09);
  color: #2563eb;
}
.tone-green {
  background: rgba(22, 163, 74, 0.09);
  color: #16a34a;
}
.tone-purple {
  background: rgba(124, 58, 237, 0.09);
  color: #7c3aed;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.55rem;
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
  animation: settings-shimmer 1.2s infinite;
}

.skeleton-heading {
  align-items: flex-start;
}

.section-icon-skeleton {
  width: 2.5rem;
  height: 2.5rem;
}

.eyebrow-skeleton {
  width: 8rem;
  height: 0.6rem;
}

.title-skeleton {
  width: min(18rem, 70vw);
  height: 1rem;
  margin-top: 0.4rem;
}

.line-skeleton {
  width: min(30rem, 75vw);
  height: 0.65rem;
  margin-top: 0.45rem;
}

.skeleton-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.65rem;
  margin-top: 0.75rem;
}

.setting-skeleton {
  height: 4.5rem;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes settings-shimmer {
  to {
    transform: translateX(100%);
  }
}

@media (max-width: 900px) {
  .settings-hero {
    grid-template-columns: 1fr;
  }

  .hero-visual {
    min-height: 8rem;
  }

  .settings-shell {
    grid-template-columns: 1fr;
  }

  .category-nav {
    position: static;
    display: flex;
    max-height: none;
    gap: 0.35rem;
    overflow-x: auto;
    overflow-y: hidden;
    border-right: 0;
    border-bottom: 1px solid var(--border-light);
    border-radius: 1rem 1rem 0 0;
  }

  .category-nav-head,
  .save-state {
    display: none;
  }

  .category-btn {
    width: auto;
    min-width: 12rem;
    flex: 0 0 auto;
  }

  .category-btn + .category-btn {
    margin-top: 0;
  }

  .settings-content {
    min-height: 32rem;
    border-radius: 0 0 1rem 1rem;
  }
}

@media (max-width: 700px) {
  .page-content {
    padding: 1rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .retry-btn {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .integration-card {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .integration-card .status-pill {
    grid-column: 2;
    justify-self: start;
  }

  .content-footer {
    align-items: stretch;
    flex-direction: column;
  }

  .primary-btn {
    width: 100%;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.8rem;
  }

  .settings-hero,
  .settings-content {
    padding: 0.8rem;
  }

  .hero-visual {
    display: none;
  }

  .category-nav {
    padding: 0.6rem;
  }

  .category-btn {
    min-width: 10.5rem;
    padding: 0.52rem;
  }

  .category-copy small {
    display: none;
  }

  .settings-content {
    min-height: 28rem;
  }

  .preview-card {
    align-items: flex-start;
    flex-direction: column;
  }

  .status-options {
    display: grid;
    width: 100%;
    min-width: 0;
    grid-template-columns: minmax(0, 1fr);
  }

  .status-option {
    box-sizing: border-box;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    justify-content: center;
  }

  .skeleton-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .settings-page *,
  .settings-page *::before,
  .settings-page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
