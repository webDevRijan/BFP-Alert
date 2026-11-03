<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('logs.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="header-action"
            type="button"
            :disabled="loading"
            :title="t('logs.refresh')"
            @click="loadLogs"
          >
            <RefreshCw :size="16" :class="{ spinning: loading }" />
            <span>{{ t("logs.refresh") }}</span>
          </button>
          <button
            class="header-action"
            type="button"
            :disabled="!meta.total || exporting"
            :title="t('logs.exportCsv')"
            @click="exportCsv"
          >
            <LoaderCircle v-if="exporting" :size="16" class="spinning" />
            <FileSpreadsheet v-else :size="16" />
            <span>{{ t("logs.csv") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="scope-card">
          <span class="scope-icon">
            <ShieldCheck :size="21" />
          </span>

          <div class="scope-copy">
            <span class="eyebrow">{{ t("logs.eyebrow") }}</span>
            <h1>{{ t("logs.securityEvidence") }}</h1>
            <p>{{ visibilityText }}</p>
          </div>

          <div class="scope-meta">
            <div>
              <span>{{ t("logs.lastUpdated") }}</span>
              <strong>{{ formatDateTime(response?.generated_at) }}</strong>
            </div>
            <span class="actor-chip">
              <Users :size="13" />
              {{ t("logs.uniqueActors", { count: number(summary.unique_actors) }) }}
            </span>
          </div>
        </section>

        <section class="stats-grid" :aria-label="t('logs.summaryAria')">
          <article class="stat-card">
            <span class="stat-icon tone-red"><Database :size="17" /></span>
            <div>
              <span>{{ t("logs.totalEvents") }}</span>
              <span v-if="loading" class="stat-number-skeleton skeleton" aria-hidden="true"></span>
              <strong v-else>{{ number(summary.total) }}</strong>
              <small>{{ t("logs.currentFilters") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-blue"><Fingerprint :size="17" /></span>
            <div>
              <span>{{ t("logs.loginEvents") }}</span>
              <span v-if="loading" class="stat-number-skeleton skeleton" aria-hidden="true"></span>
              <strong v-else>{{ number(summary.login_logs) }}</strong>
              <small>{{ t("logs.authenticationEvidence") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-purple"><FileClock :size="17" /></span>
            <div>
              <span>{{ t("logs.auditEvents") }}</span>
              <span v-if="loading" class="stat-number-skeleton skeleton" aria-hidden="true"></span>
              <strong v-else>{{ number(summary.audit_logs) }}</strong>
              <small>{{ t("logs.operationalEvidence") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-orange"><ShieldAlert :size="17" /></span>
            <div>
              <span>{{ t("logs.warningEvents") }}</span>
              <span v-if="loading" class="stat-number-skeleton skeleton" aria-hidden="true"></span>
              <strong v-else>{{ number(summary.warning_events) }}</strong>
              <small>{{ t("logs.reviewRecommended") }}</small>
            </div>
          </article>
        </section>

        <form class="filters-card" @submit.prevent="applyFilters">
          <div class="filter-primary">
            <label class="search-control">
              <Search :size="15" />
              <input
                v-model.trim="filters.search"
                type="search"
                :placeholder="t('logs.searchPlaceholder')"
                :aria-label="t('logs.searchAria')"
              />
              <button
                v-if="filters.search"
                class="clear-search"
                type="button"
                :aria-label="t('common.clear')"
                @click="filters.search = ''"
              >
                <X :size="13" />
              </button>
            </label>

            <label class="select-control">
              <ListChecks :size="15" />
              <select v-model="filters.category" :aria-label="t('logs.category')">
                <option value="all">{{ t("logs.allCategories") }}</option>
                <option value="login">{{ t("logs.loginCategory") }}</option>
                <option value="audit">{{ t("logs.auditCategory") }}</option>
              </select>
            </label>

            <label class="select-control">
              <Users :size="15" />
              <select v-model="filters.role" :aria-label="t('logs.role')">
                <option value="">{{ t("logs.allRoles") }}</option>
                <option
                  v-for="option in roleOptions"
                  :key="option.value"
                  :value="option.value"
                >
                  {{ roleLabel(option.value, option.label) }}
                </option>
              </select>
            </label>

            <button
              class="ghost filter-toggle"
              type="button"
              :aria-expanded="advancedOpen"
              @click="advancedOpen = !advancedOpen"
            >
              <Filter :size="15" />
              <span>{{ t("logs.moreFilters") }}</span>
              <b v-if="activeFilterCount">{{ activeFilterCount }}</b>
              <ChevronDown :size="14" :class="{ rotated: advancedOpen }" />
            </button>

            <button class="primary apply-button" type="submit" :disabled="loading">
              <Search :size="15" />
              {{ t("logs.apply") }}
            </button>
          </div>

          <div v-show="advancedOpen" class="filter-advanced">
            <label>
              <span>{{ t("logs.eventAction") }}</span>
              <input
                v-model.trim="filters.event"
                type="text"
                maxlength="120"
                :placeholder="t('logs.eventPlaceholder')"
              />
            </label>

            <label>
              <span>{{ t("logs.from") }}</span>
              <input v-model="filters.date_from" type="date" />
            </label>

            <label>
              <span>{{ t("logs.to") }}</span>
              <input v-model="filters.date_to" type="date" />
            </label>

            <label v-if="filters.category === 'login'">
              <span>{{ t("logs.loginResult") }}</span>
              <select v-model="filters.success">
                <option value="">{{ t("logs.allResults") }}</option>
                <option value="true">{{ t("logs.successful") }}</option>
                <option value="false">{{ t("logs.unsuccessful") }}</option>
              </select>
            </label>

            <label>
              <span>{{ t("logs.perPage") }}</span>
              <select v-model.number="filters.per_page">
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>
            </label>

            <div class="advanced-actions">
              <span v-if="hasUnappliedChanges" class="pending-filter-note">
                {{ t("logs.unappliedChanges") }}
              </span>
              <button class="ghost" type="button" @click="resetFilters">
                <RotateCcw :size="14" />
                {{ t("logs.reset") }}
              </button>
            </div>
          </div>
        </form>

        <section class="logs-panel" :class="{ 'is-refreshing': loading && response }">
          <header class="panel-head">
            <div class="panel-title">
              <span class="section-icon tone-red"><History :size="17" /></span>
              <div>
                <span class="eyebrow">{{ t("logs.registerEyebrow") }}</span>
                <h2>{{ t("logs.registerTitle") }}</h2>
                <p>{{ t("logs.registerHelp") }}</p>
              </div>
            </div>

            <div class="panel-meta">
              <span v-if="loading && response" class="refreshing-chip">
                <LoaderCircle class="spinning" :size="13" />
                {{ t("logs.refreshing") }}
              </span>
              <span class="count-chip">
                {{ t("logs.matching", { count: number(meta.total) }) }}
              </span>
            </div>
          </header>

          <div v-if="initialLoading && !response" class="loading-register">
            <article v-for="n in 7" :key="`log-loading-${n}`" class="loading-record">
              <span class="skeleton icon-skeleton"></span>
              <div>
                <span class="skeleton line wide-line"></span>
                <span class="skeleton line medium-line"></span>
              </div>
              <span class="skeleton line short-line"></span>
              <span class="skeleton line medium-line"></span>
              <span class="skeleton pill-skeleton"></span>
            </article>
          </div>

          <div v-else-if="logs.length" class="log-list">
            <article
              v-for="log in logs"
              :key="log.id"
              class="log-row"
              tabindex="0"
              role="button"
              :aria-label="t('logs.openEvidence', { action: humanize(log.action) })"
              @click="openEvidence(log)"
              @keydown.enter.prevent="openEvidence(log)"
              @keydown.space.prevent="openEvidence(log)"
            >
              <div class="event-identity">
                <span class="event-icon" :class="eventTone(log)">
                  <component :is="eventIcon(log)" :size="17" />
                </span>
                <div>
                  <div class="event-topline">
                    <span class="category-pill" :class="log.category">
                      {{ categoryLabel(log.category) }}
                    </span>
                    <span v-if="log.scope" class="scope-pill">{{ humanize(log.scope) }}</span>
                  </div>
                  <strong>{{ humanize(log.action) }}</strong>
                  <p>{{ log.message || t("logs.noMessage") }}</p>
                </div>
              </div>

              <div class="log-field actor-field">
                <span><Users :size="13" />{{ t("logs.actor") }}</span>
                <strong>{{ log.user || t("logs.system") }}</strong>
                <small>{{ log.email || roleLabel(log.role, log.role_label) }}</small>
              </div>

              <div class="log-field network-field">
                <span><Globe2 :size="13" />{{ t("logs.network") }}</span>
                <strong>{{ log.ip || "—" }}</strong>
                <small>{{ clientSummary(log.user_agent) }}</small>
              </div>

              <div class="log-time">
                <span><CalendarDays :size="13" />{{ t("logs.occurred") }}</span>
                <strong>{{ formatCompactDate(log.timestamp) }}</strong>
                <small>{{ formatTime(log.timestamp) }}</small>
              </div>

              <span class="row-chevron"><ChevronRight :size="17" /></span>
            </article>
          </div>

          <div v-else class="empty-state">
            <span class="empty-icon tone-red"><SearchX :size="28" /></span>
            <h3>{{ t("logs.emptyTitle") }}</h3>
            <p>{{ t("logs.emptyHelp") }}</p>
            <button class="ghost" type="button" @click="resetFilters">
              <RotateCcw :size="14" />{{ t("logs.resetFilters") }}
            </button>
          </div>

          <footer v-if="meta.total" class="pagination">
            <span>
              {{ t("logs.showing", { from: meta.from || 0, to: meta.to || 0, total: number(meta.total) }) }}
            </span>
            <div v-if="meta.last_page > 1">
              <button
                class="page-button"
                type="button"
                :disabled="meta.current_page <= 1 || loading"
                @click="changePage(meta.current_page - 1)"
              >
                <ChevronLeft :size="15" /><span>{{ t("logs.previous") }}</span>
              </button>
              <strong>{{ t("logs.pageOf", { page: meta.current_page, pages: meta.last_page }) }}</strong>
              <button
                class="page-button"
                type="button"
                :disabled="meta.current_page >= meta.last_page || loading"
                @click="changePage(meta.current_page + 1)"
              >
                <span>{{ t("logs.next") }}</span><ChevronRight :size="15" />
              </button>
            </div>
          </footer>
        </section>

        <section class="retention-note">
          <LockKeyhole :size="17" />
          <div>
            <strong>{{ t("logs.evidenceRetention") }}</strong>
            <p>{{ t("logs.retentionHelp") }}</p>
          </div>
        </section>
      </main>

      <Teleport to="body">
        <div v-if="selectedLog" class="evidence-overlay" @mousedown.self="closeEvidence">
          <section
            class="evidence-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="evidence-title"
          >
            <header class="evidence-head">
              <div class="evidence-head-main">
                <button
                  class="evidence-back mobile-only"
                  type="button"
                  :aria-label="t('logs.back')"
                  @click="closeEvidence"
                >
                  <ChevronLeft :size="19" />
                </button>

                <span class="evidence-title-icon"><ShieldCheck :size="20" /></span>

                <div class="evidence-heading">
                  <span>{{ t("logs.securityEvidence") }}</span>
                  <h2 id="evidence-title">{{ humanize(selectedLog.action) }}</h2>
                  <p>{{ selectedLog.message || t("logs.noMessage") }}</p>
                </div>

                <button
                  class="evidence-close desktop-only"
                  type="button"
                  :aria-label="t('common.close')"
                  @click="closeEvidence"
                >
                  <X :size="18" />
                </button>
              </div>

              <div class="evidence-head-meta">
                <span class="head-meta-chip">
                  <Activity :size="13" />
                  <small>{{ t("logs.category") }}</small>
                  <strong>{{ categoryLabel(selectedLog.category) }}</strong>
                </span>
                <span class="head-meta-chip">
                  <ShieldAlert :size="13" />
                  <small>{{ t("logs.classification") }}</small>
                  <strong>{{ humanize(selectedLog.type || "info") }}</strong>
                </span>
                <span class="head-meta-chip head-meta-time">
                  <CalendarDays :size="13" />
                  <small>{{ t("logs.occurred") }}</small>
                  <strong>{{ formatDateTime(selectedLog.timestamp) }}</strong>
                </span>
              </div>
            </header>

            <div class="evidence-scroll">

              <EvidenceSection :icon="Activity" :title="t('logs.eventDetails')">
                <div class="evidence-message">
                  <span class="detail-icon tone-red"><FileClock :size="16" /></span>
                  <div>
                    <span>{{ t("logs.recordedMessage") }}</span>
                    <strong>{{ selectedLog.message || t("logs.noMessage") }}</strong>
                  </div>
                </div>
                <div class="detail-grid">
                  <DetailItem :icon="ListChecks" :label="t('logs.action')" :value="humanize(selectedLog.action)" />
                  <DetailItem :icon="ShieldCheck" :label="t('logs.scope')" :value="humanize(selectedLog.scope || 'not_recorded')" />
                  <DetailItem :icon="Database" :label="t('logs.evidenceId')" :value="selectedLog.id" />
                </div>
              </EvidenceSection>

              <EvidenceSection :icon="Users" :title="t('logs.actorDetails')">
                <div class="actor-card">
                  <span class="avatar">{{ initials(selectedLog.user) }}</span>
                  <div class="actor-copy">
                    <strong>{{ selectedLog.user || t("logs.system") }}</strong>
                    <span class="actor-email">{{ selectedLog.email || t("common.notRecorded") }}</span>
                    <span class="actor-role-chip">
                      <ShieldCheck :size="12" />
                      {{ roleLabel(selectedLog.role, selectedLog.role_label) }}
                    </span>
                  </div>
                </div>
              </EvidenceSection>

              <EvidenceSection :icon="Globe2" :title="t('logs.networkClient')">
                <div class="detail-grid two-columns">
                  <DetailItem :icon="Globe2" :label="t('logs.ipAddress')" :value="selectedLog.ip" />
                  <DetailItem :icon="Laptop" :label="t('logs.client')" :value="clientSummary(selectedLog.user_agent)" />
                </div>
                <div class="user-agent-box">
                  <div class="user-agent-label"><Laptop :size="14" /><span>{{ t("logs.userAgent") }}</span></div>
                  <code>{{ selectedLog.user_agent || t("common.notRecorded") }}</code>
                </div>
              </EvidenceSection>

              <EvidenceSection
                v-if="selectedLog.auditable_type || selectedLog.auditable_id"
                :icon="Database"
                :title="t('logs.targetRecord')"
              >
                <div class="detail-grid two-columns">
                  <DetailItem :icon="Database" :label="t('logs.targetType')" :value="shortClass(selectedLog.auditable_type)" />
                  <DetailItem :icon="Fingerprint" :label="t('logs.targetId')" :value="selectedLog.auditable_id" />
                </div>
              </EvidenceSection>

              <EvidenceSection :icon="LockKeyhole" :title="t('logs.metadata')">
                <div v-if="hasMetadataComparison" class="metadata-compare">
                  <article class="metadata-snapshot before-snapshot">
                    <header>
                      <span class="snapshot-icon"><History :size="15" /></span>
                      <div>
                        <span>{{ t("logs.before") }}</span>
                        <small>{{ t("logs.beforeHelp") }}</small>
                      </div>
                    </header>
                    <code>{{ metadataValue(metadataBefore) }}</code>
                  </article>

                  <span class="compare-arrow" aria-hidden="true"><ChevronRight :size="18" /></span>

                  <article class="metadata-snapshot after-snapshot">
                    <header>
                      <span class="snapshot-icon"><ShieldCheck :size="15" /></span>
                      <div>
                        <span>{{ t("logs.after") }}</span>
                        <small>{{ t("logs.afterHelp") }}</small>
                      </div>
                    </header>
                    <code>{{ metadataValue(metadataAfter) }}</code>
                  </article>
                </div>

                <div v-if="metadataOtherEntries.length" class="metadata-list" :class="{ 'has-comparison': hasMetadataComparison }">
                  <article v-for="([key, value], index) in metadataOtherEntries" :key="`${key}-${index}`">
                    <span class="metadata-key"><Database :size="12" />{{ humanize(key) }}</span>
                    <code>{{ metadataValue(value) }}</code>
                  </article>
                </div>

                <div v-if="!metadataEntries(selectedLog).length" class="empty-inline">
                  <Database :size="18" />
                  <span>{{ t("logs.noMetadata") }}</span>
                </div>
                <p class="redaction-note">
                  <span class="redaction-icon"><LockKeyhole :size="13" /></span>
                  {{ t("logs.redactionHelp") }}
                </p>
              </EvidenceSection>
            </div>
          </section>
        </div>
      </Teleport>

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
  defineComponent,
  h,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import {
  Activity,
  CalendarDays,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Database,
  FileSpreadsheet,
  FileClock,
  Filter,
  Fingerprint,
  Globe2,
  History,
  Laptop,
  ListChecks,
  LoaderCircle,
  LockKeyhole,
  RefreshCw,
  RotateCcw,
  Search,
  SearchX,
  ShieldAlert,
  ShieldCheck,
  UserRoundCheck,
  Users,
  X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";
import { fetchAdminLogs, fetchAdminLogsExport } from "../services/logs";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "logs.pageTitle": "Access & Audit Logs",
    "logs.eyebrow": "Security and accountability",
    "logs.securityEvidence": "Security evidence register",
    "logs.visibilityAll": "You can review all authentication, security, and audit evidence recorded by the system.",
    "logs.visibilityOperational": "Your visibility is limited to BFP operational and BFP account evidence.",
    "logs.lastUpdated": "Last updated",
    "logs.uniqueActors": "{count} unique actors",
    "logs.summaryAria": "Log evidence summary",
    "logs.totalEvents": "Total events",
    "logs.currentFilters": "Across the applied filters",
    "logs.loginEvents": "Login events",
    "logs.authenticationEvidence": "Authentication evidence",
    "logs.auditEvents": "Audit events",
    "logs.operationalEvidence": "Operational and security actions",
    "logs.warningEvents": "Warnings",
    "logs.reviewRecommended": "Events that may need review",
    "logs.searchPlaceholder": "Search actor, email, IP, action, or message...",
    "logs.searchAria": "Search access and audit logs",
    "logs.category": "Category",
    "logs.allCategories": "Login + Audit",
    "logs.loginCategory": "Login",
    "logs.auditCategory": "Audit",
    "logs.role": "Role",
    "logs.allRoles": "All visible roles",
    "logs.moreFilters": "More filters",
    "logs.apply": "Apply",
    "logs.eventAction": "Exact event / action",
    "logs.eventPlaceholder": "e.g. login_success or user_updated",
    "logs.from": "From",
    "logs.to": "To",
    "logs.loginResult": "Login result",
    "logs.allResults": "All results",
    "logs.successful": "Successful",
    "logs.unsuccessful": "Unsuccessful",
    "logs.perPage": "Records per page",
    "logs.unappliedChanges": "Filters changed — apply to update the evidence register.",
    "logs.reset": "Reset",
    "logs.registerEyebrow": "Append-only evidence",
    "logs.registerTitle": "Visible security events",
    "logs.registerHelp": "Open a record to inspect the actor, network context, target record, and sanitized metadata.",
    "logs.refreshing": "Refreshing",
    "logs.matching": "{count} matching",
    "logs.actor": "Actor",
    "logs.network": "Network / Client",
    "logs.occurred": "Occurred",
    "logs.system": "System",
    "logs.noMessage": "No message was recorded.",
    "logs.openEvidence": "Open evidence for {action}",
    "logs.emptyTitle": "No matching evidence",
    "logs.emptyHelp": "Try widening the date range or clearing one or more filters.",
    "logs.resetFilters": "Reset filters",
    "logs.showing": "Showing {from}–{to} of {total}",
    "logs.previous": "Previous",
    "logs.next": "Next",
    "logs.pageOf": "Page {page} of {pages}",
    "logs.evidenceRetention": "Evidence retention",
    "logs.retentionHelp": "These records are append-only evidence. Sensitive metadata keys such as passwords, tokens, secrets, authorization values, cookies, and API keys are redacted before they reach this page.",
    "logs.refresh": "Refresh",
    "logs.csv": "CSV",
    "logs.exportCsv": "Export all matching logs to CSV",
    "logs.exporting": "Preparing CSV export...",
    "logs.exportSuccess": "CSV export ready",
    "logs.exportSuccessHelp": "Exported {count} matching log records.",
    "logs.exportLimited": "Export limit applied",
    "logs.exportLimitedHelp": "The CSV contains the first {limit} of {total} matching records. Narrow the filters to export the remainder.",
    "logs.exportFailed": "CSV export failed",
    "logs.exportFailedHelp": "Unable to export the matching security logs.",
    "logs.loadFailed": "Unable to load logs",
    "logs.loadFailedHelp": "Unable to load the security evidence register.",
    "logs.invalidDate": "Invalid date range",
    "logs.invalidDateHelp": "The From date must be earlier than or equal to the To date.",
    "logs.back": "Back to logs",
    "logs.classification": "Classification",
    "logs.eventDetails": "Event details",
    "logs.recordedMessage": "Recorded message",
    "logs.action": "Action",
    "logs.scope": "Scope",
    "logs.evidenceId": "Evidence ID",
    "logs.actorDetails": "Actor identity",
    "logs.networkClient": "Network & client",
    "logs.ipAddress": "IP address",
    "logs.client": "Client",
    "logs.userAgent": "User agent",
    "logs.targetRecord": "Target record",
    "logs.targetType": "Target type",
    "logs.targetId": "Target ID",
    "logs.metadata": "Sanitized metadata",
    "logs.noMetadata": "No additional metadata was recorded.",
    "logs.redactionHelp": "Sensitive metadata values are automatically redacted by the server.",
    "logs.before": "Before",
    "logs.after": "After",
    "logs.beforeHelp": "Recorded state before the action",
    "logs.afterHelp": "Recorded state after the action",
    "logs.notRecorded": "Not recorded",
    "logs.unknownClient": "Unknown client",
    "logs.login": "Login",
    "logs.audit": "Audit",
    "common.clear": "Clear",
    "common.close": "Close",
    "common.notRecorded": "Not recorded",
    "role.citizen": "Citizen",
    "role.bfp_personnel": "BFP Personnel",
    "role.municipal_bfp_administrator": "Municipal/City BFP Administrator",
    "role.provincial_operations_admin": "Provincial Operations Administrator",
    "role.provincial_bfp_administrator": "Provincial BFP Administrator",
    "role.system_administrator": "System Administrator",
    "role.bfp_administrator": "Municipal/City BFP Administrator",
  },
  fil: {
    "logs.pageTitle": "Access at Audit Logs",
    "logs.eyebrow": "Seguridad at pananagutan",
    "logs.securityEvidence": "Security evidence register",
    "logs.visibilityAll": "Maaari mong suriin ang lahat ng authentication, security, at audit evidence na naitala ng system.",
    "logs.visibilityOperational": "Limitado ang iyong nakikitang records sa BFP operational at BFP account evidence.",
    "logs.lastUpdated": "Huling update",
    "logs.uniqueActors": "{count} natatanging actor",
    "logs.summaryAria": "Buod ng log evidence",
    "logs.totalEvents": "Kabuuang events",
    "logs.currentFilters": "Sa kasalukuyang applied filters",
    "logs.loginEvents": "Login events",
    "logs.authenticationEvidence": "Authentication evidence",
    "logs.auditEvents": "Audit events",
    "logs.operationalEvidence": "Operational at security actions",
    "logs.warningEvents": "Warnings",
    "logs.reviewRecommended": "Mga event na maaaring kailanganing suriin",
    "logs.searchPlaceholder": "Hanapin actor, email, IP, action, o message...",
    "logs.searchAria": "Maghanap sa access at audit logs",
    "logs.category": "Category",
    "logs.allCategories": "Login + Audit",
    "logs.loginCategory": "Login",
    "logs.auditCategory": "Audit",
    "logs.role": "Role",
    "logs.allRoles": "Lahat ng nakikitang role",
    "logs.moreFilters": "Ibang filters",
    "logs.apply": "I-apply",
    "logs.eventAction": "Eksaktong event / action",
    "logs.eventPlaceholder": "hal. login_success o user_updated",
    "logs.from": "Mula",
    "logs.to": "Hanggang",
    "logs.loginResult": "Resulta ng login",
    "logs.allResults": "Lahat ng resulta",
    "logs.successful": "Matagumpay",
    "logs.unsuccessful": "Hindi matagumpay",
    "logs.perPage": "Records bawat page",
    "logs.unappliedChanges": "May binagong filters — i-apply para ma-update ang evidence register.",
    "logs.reset": "I-reset",
    "logs.registerEyebrow": "Append-only evidence",
    "logs.registerTitle": "Nakikitang security events",
    "logs.registerHelp": "Buksan ang record para suriin ang actor, network context, target record, at sanitized metadata.",
    "logs.refreshing": "Nagre-refresh",
    "logs.matching": "{count} tugma",
    "logs.actor": "Actor",
    "logs.network": "Network / Client",
    "logs.occurred": "Nangyari",
    "logs.system": "System",
    "logs.noMessage": "Walang naitalang message.",
    "logs.openEvidence": "Buksan ang evidence para sa {action}",
    "logs.emptyTitle": "Walang tugmang evidence",
    "logs.emptyHelp": "Subukang palawakin ang date range o alisin ang ilang filters.",
    "logs.resetFilters": "I-reset ang filters",
    "logs.showing": "Ipinapakita ang {from}–{to} sa {total}",
    "logs.previous": "Nakaraan",
    "logs.next": "Susunod",
    "logs.pageOf": "Page {page} ng {pages}",
    "logs.evidenceRetention": "Evidence retention",
    "logs.retentionHelp": "Append-only evidence ang mga record na ito. Ang sensitibong metadata keys gaya ng passwords, tokens, secrets, authorization values, cookies, at API keys ay nire-redact bago makarating sa page na ito.",
    "logs.refresh": "I-refresh",
    "logs.csv": "CSV",
    "logs.exportCsv": "I-export lahat ng tugmang logs sa CSV",
    "logs.exporting": "Inihahanda ang CSV export...",
    "logs.exportSuccess": "Handa na ang CSV export",
    "logs.exportSuccessHelp": "Na-export ang {count} tugmang log records.",
    "logs.exportLimited": "May export limit",
    "logs.exportLimitedHelp": "Ang CSV ay naglalaman ng unang {limit} sa {total} tugmang records. Paliitin ang filters para ma-export ang natitira.",
    "logs.exportFailed": "Hindi nagawa ang CSV export",
    "logs.exportFailedHelp": "Hindi ma-export ang tugmang security logs.",
    "logs.loadFailed": "Hindi ma-load ang logs",
    "logs.loadFailedHelp": "Hindi ma-load ang security evidence register.",
    "logs.invalidDate": "Hindi wastong date range",
    "logs.invalidDateHelp": "Ang Mula na petsa ay dapat mas maaga o kapareho ng Hanggang na petsa.",
    "logs.back": "Bumalik sa logs",
    "logs.classification": "Classification",
    "logs.eventDetails": "Detalye ng event",
    "logs.recordedMessage": "Naitalang message",
    "logs.action": "Action",
    "logs.scope": "Scope",
    "logs.evidenceId": "Evidence ID",
    "logs.actorDetails": "Pagkakakilanlan ng actor",
    "logs.networkClient": "Network at client",
    "logs.ipAddress": "IP address",
    "logs.client": "Client",
    "logs.userAgent": "User agent",
    "logs.targetRecord": "Target record",
    "logs.targetType": "Target type",
    "logs.targetId": "Target ID",
    "logs.metadata": "Sanitized metadata",
    "logs.noMetadata": "Walang karagdagang metadata na naitala.",
    "logs.redactionHelp": "Awtomatikong nire-redact ng server ang sensitibong metadata values.",
    "logs.before": "Bago",
    "logs.after": "Pagkatapos",
    "logs.beforeHelp": "Naitalang estado bago ang action",
    "logs.afterHelp": "Naitalang estado pagkatapos ng action",
    "logs.notRecorded": "Walang naitala",
    "logs.unknownClient": "Hindi matukoy na client",
    "logs.login": "Login",
    "logs.audit": "Audit",
    "common.clear": "Burahin",
    "common.close": "Isara",
    "common.notRecorded": "Walang naitala",
    "role.citizen": "Citizen",
    "role.bfp_personnel": "BFP Personnel",
    "role.municipal_bfp_administrator": "Municipal/City BFP Administrator",
    "role.provincial_operations_admin": "Provincial Operations Administrator",
    "role.provincial_bfp_administrator": "Provincial BFP Administrator",
    "role.system_administrator": "System Administrator",
    "role.bfp_administrator": "Municipal/City BFP Administrator",
  },
};

const DetailItem = defineComponent({
  props: { label: String, value: [String, Number], icon: [Object, Function] },
  setup: (props) => () =>
    h("div", { class: "detail-item" }, [
      props.icon
        ? h("span", { class: "detail-item-icon" }, [h(props.icon, { size: 14 })])
        : null,
      h("div", { class: "detail-item-copy" }, [
        h("span", { class: "detail-label" }, props.label),
        h("strong", props.value === null || props.value === undefined || props.value === "" ? "—" : String(props.value)),
      ]),
    ]),
});

const EvidenceSection = defineComponent({
  props: { title: String, icon: [Object, Function] },
  setup: (props, { slots }) => () =>
    h("section", { class: "evidence-section" }, [
      h("header", [
        h("span", { class: "section-icon tone-red" }, [h(props.icon, { size: 16 })]),
        h("h3", props.title),
      ]),
      h("div", { class: "evidence-section-body" }, slots.default?.()),
    ]),
});

const { userRole } = useAuth();
const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);

const response = ref(null);
const loading = ref(false);
const initialLoading = ref(true);
const exporting = ref(false);
const advancedOpen = ref(false);
const selectedLog = ref(null);
const metadataBefore = computed(() => selectedLog.value?.metadata?.before ?? null);
const metadataAfter = computed(() => selectedLog.value?.metadata?.after ?? null);
const hasMetadataComparison = computed(() => metadataBefore.value !== null || metadataAfter.value !== null);
const metadataOtherEntries = computed(() =>
  metadataEntries(selectedLog.value).filter(([key]) => !["before", "after"].includes(String(key).toLowerCase())),
);
const notice = reactive({ open: false, variant: "error", title: "", message: "" });
let loadRequestId = 0;

const defaultFilters = () => ({
  search: "",
  category: "all",
  role: "",
  event: "",
  success: "",
  date_from: "",
  date_to: "",
  per_page: 50,
  page: 1,
});

const filters = reactive(defaultFilters());
const appliedFilters = reactive(defaultFilters());

const logs = computed(() => response.value?.logs ?? []);
const meta = computed(() => ({
  current_page: response.value?.meta?.current_page ?? 1,
  last_page: response.value?.meta?.last_page ?? 1,
  per_page: response.value?.meta?.per_page ?? appliedFilters.per_page,
  total: response.value?.meta?.total ?? 0,
  from: response.value?.meta?.from ?? null,
  to: response.value?.meta?.to ?? null,
}));
const summary = computed(() => ({
  total: response.value?.summary?.total ?? 0,
  login_logs: response.value?.summary?.login_logs ?? 0,
  audit_logs: response.value?.summary?.audit_logs ?? 0,
  warning_events: response.value?.summary?.warning_events ?? 0,
  unique_actors: response.value?.summary?.unique_actors ?? 0,
}));
const roleOptions = computed(() => response.value?.filter_options?.roles ?? []);
const isSystemAdministrator = computed(() => userRole.value === ROLES.SYSTEM_ADMINISTRATOR);
const visibilityText = computed(() =>
  isSystemAdministrator.value ? t("logs.visibilityAll") : t("logs.visibilityOperational"),
);
const hasUnappliedChanges = computed(() =>
  filterSignature(filters) !== filterSignature(appliedFilters),
);
const activeFilterCount = computed(() => {
  let count = 0;
  if (filters.search) count += 1;
  if (filters.category !== "all") count += 1;
  if (filters.role) count += 1;
  if (filters.event) count += 1;
  if (filters.date_from) count += 1;
  if (filters.date_to) count += 1;
  if (filters.category === "login" && filters.success !== "") count += 1;
  return count;
});

function filterSignature(source) {
  return JSON.stringify({
    search: source.search || "",
    category: source.category || "all",
    role: source.role || "",
    event: source.event || "",
    success: source.category === "login" ? source.success : "",
    date_from: source.date_from || "",
    date_to: source.date_to || "",
    per_page: Number(source.per_page) || 50,
  });
}

function requestParams(source = appliedFilters) {
  return {
    search: source.search || undefined,
    category: source.category || "all",
    role: source.role || undefined,
    event: source.event || undefined,
    success: source.category === "login" && source.success !== "" ? source.success : undefined,
    date_from: source.date_from || undefined,
    date_to: source.date_to || undefined,
    page: Number(source.page) || 1,
    per_page: Number(source.per_page) || 50,
  };
}

async function loadLogs() {
  const requestId = ++loadRequestId;
  loading.value = true;

  try {
    const result = await fetchAdminLogs(requestParams());
    if (requestId !== loadRequestId) return;
    response.value = result;
  } catch (error) {
    if (requestId !== loadRequestId) return;
    showNotice("error", t("logs.loadFailed"), apiError(error, t("logs.loadFailedHelp")));
  } finally {
    if (requestId === loadRequestId) {
      loading.value = false;
      initialLoading.value = false;
    }
  }
}

function applyFilters() {
  if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
    showNotice("warning", t("logs.invalidDate"), t("logs.invalidDateHelp"));
    return;
  }

  if (filters.category !== "login") filters.success = "";
  Object.assign(appliedFilters, filters, { page: 1 });
  filters.page = 1;
  loadLogs();
}

function resetFilters() {
  const defaults = defaultFilters();
  Object.assign(filters, defaults);
  Object.assign(appliedFilters, defaults);
  advancedOpen.value = false;
  loadLogs();
}

function changePage(page) {
  const next = Math.max(1, Math.min(Number(page) || 1, meta.value.last_page || 1));
  appliedFilters.page = next;
  filters.page = next;
  loadLogs();
  window.requestAnimationFrame(() => {
    document.querySelector(".logs-panel")?.scrollIntoView({
      behavior: reducedMotion.value ? "auto" : "smooth",
      block: "start",
    });
  });
}

async function exportCsv() {
  if (!meta.value.total || exporting.value) return;
  exporting.value = true;

  try {
    const result = await fetchAdminLogsExport(requestParams());
    const rows = result.logs ?? [];
    const header = [
      "Timestamp",
      "Category",
      "Classification",
      "Action",
      "Scope",
      "Actor",
      "Email",
      "Role",
      "Message",
      "IP Address",
      "User Agent",
      "Target Type",
      "Target ID",
      "Metadata",
    ];
    const data = rows.map((log) => [
      log.timestamp,
      log.category,
      log.type,
      log.action,
      log.scope,
      log.user,
      log.email,
      log.role_label,
      log.message,
      log.ip,
      log.user_agent,
      log.auditable_type,
      log.auditable_id,
      JSON.stringify(log.metadata ?? {}),
    ]);
    const csv = "\uFEFF" + [header, ...data].map((row) => row.map(csvCell).join(",")).join("\r\n");
    downloadBlob(
      new Blob([csv], { type: "text/csv;charset=utf-8" }),
      `bfp-alert-security-logs-${new Date().toISOString().slice(0, 10)}.csv`,
    );

    if (result.meta?.export_truncated) {
      showNotice(
        "warning",
        t("logs.exportLimited"),
        t("logs.exportLimitedHelp", {
          limit: number(result.meta.export_limit),
          total: number(result.meta.total),
        }),
      );
    } else {
      showNotice(
        "success",
        t("logs.exportSuccess"),
        t("logs.exportSuccessHelp", { count: number(rows.length) }),
      );
    }
  } catch (error) {
    showNotice("error", t("logs.exportFailed"), apiError(error, t("logs.exportFailedHelp")));
  } finally {
    exporting.value = false;
  }
}

function openEvidence(log) {
  selectedLog.value = log;
}

function closeEvidence() {
  selectedLog.value = null;
}

function handleKeydown(event) {
  if (event.key === "Escape" && selectedLog.value) closeEvidence();
}

function showNotice(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}

function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors) return Object.values(errors).flat()[0] || fallback;
  return error?.response?.data?.message ?? fallback;
}

function number(value) {
  return new Intl.NumberFormat(locale.value).format(Number(value) || 0);
}

function formatDateTime(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  const datePart = new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
    second: "2-digit",
  }).format(date);
  return `${datePart}, ${timePart}`;
}

function formatCompactDate(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  return new Intl.DateTimeFormat(locale.value, {
    month: "short",
    day: "numeric",
    year: "numeric",
  }).format(date);
}

function formatTime(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  return new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
    second: "2-digit",
  }).format(date);
}

function humanize(value) {
  if (!value || value === "not_recorded") return t("common.notRecorded");
  return String(value)
    .replaceAll("_", " ")
    .replaceAll("-", " ")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function roleLabel(role, fallback = "") {
  if (!role) return fallback || t("logs.system");
  const key = `role.${role}`;
  const translated = t(key);
  return translated === key ? fallback || humanize(role) : translated;
}

function categoryLabel(category) {
  return category === "login" ? t("logs.login") : category === "audit" ? t("logs.audit") : humanize(category);
}

function eventTone(log) {
  const action = String(log.action || "").toLowerCase();
  if (
    action.includes("failed") ||
    action.includes("blocked") ||
    action.includes("denied") ||
    action.includes("deactivated")
  ) return "tone-danger";
  if (log.type === "warning") return "tone-warning";
  if (log.category === "login") return "tone-success";
  return "tone-info";
}

function eventIcon(log) {
  const tone = eventTone(log);
  if (tone === "tone-danger" || tone === "tone-warning") return ShieldAlert;
  if (log.category === "login") return UserRoundCheck;
  return FileClock;
}

function clientSummary(userAgent) {
  const ua = String(userAgent || "");
  if (!ua) return t("logs.unknownClient");
  const os = ua.includes("Windows")
    ? "Windows"
    : ua.includes("Android")
      ? "Android"
      : /iPhone|iPad|iOS/.test(ua)
        ? "iOS"
        : ua.includes("Mac OS")
          ? "macOS"
          : ua.includes("Linux")
            ? "Linux"
            : "";
  const browser = ua.includes("Edg/")
    ? "Edge"
    : ua.includes("Firefox/")
      ? "Firefox"
      : ua.includes("Chrome/")
        ? "Chrome"
        : ua.includes("Safari/")
          ? "Safari"
          : "Browser";
  return [browser, os].filter(Boolean).join(" · ");
}

function metadataEntries(log) {
  const metadata = log?.metadata;
  if (!metadata || typeof metadata !== "object" || Array.isArray(metadata)) return [];
  return Object.entries(metadata).filter(([, value]) => value !== null && value !== "");
}

function metadataValue(value) {
  if (value === true) return "true";
  if (value === false) return "false";
  if (value === null || value === undefined || value === "") return "—";
  if (typeof value === "object") return JSON.stringify(value, null, 2);
  return String(value);
}

function shortClass(value) {
  if (!value) return t("common.notRecorded");
  return String(value).split("\\").pop() || String(value);
}

function initials(value) {
  const text = String(value || t("logs.system")).trim();
  return text
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase())
    .join("") || "SY";
}

function csvCell(value) {
  const text = value == null ? "" : String(value);
  return `"${text.replaceAll('"', '""')}"`;
}

function downloadBlob(blob, filename) {
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 0);
}

watch(
  () => filters.category,
  (category) => {
    if (category !== "login") filters.success = "";
  },
);

watch(selectedLog, (value) => {
  document.body.style.overflow = value ? "hidden" : "";
});

onMounted(() => {
  window.addEventListener("keydown", handleKeydown);
  loadLogs();
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", handleKeydown);
  document.body.style.overflow = "";
});
</script>

<style scoped>
.page {
  min-height: 100%;
  background: var(--bg-primary);
  color: var(--text-primary);
}
.content {
  width: min(1440px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1rem clamp(.72rem, 2vw, 1.35rem) 1.8rem;
}
.scope-card,
.filters-card,
.logs-panel,
.retention-note,
.stat-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}
.scope-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: .62rem;
  align-items: center;
  padding: .72rem .8rem;
  border-radius: 12px;
}
.scope-icon,
.stat-icon,
.section-icon,
.detail-icon,
.summary-icon,
.empty-icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
}
.scope-icon {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: .62rem;
  background: rgba(220, 38, 38, .09);
  color: #dc2626;
}
.scope-copy { min-width: 0; }
.eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-label);
  font-weight: 820;
  letter-spacing: .065em;
  text-transform: uppercase;
}
.scope-copy h1 {
  margin: .05rem 0 0;
  font-size: var(--bfp-font-section);
}
.scope-copy p {
  margin: .08rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}
.scope-meta {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: .55rem;
  min-width: 0;
}
.scope-meta > div span,
.scope-meta > div strong { display: block; text-align: right; }
.scope-meta > div span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-label);
  text-transform: uppercase;
}
.scope-meta > div strong {
  margin-top: .05rem;
  font-size: var(--bfp-font-meta);
}
.actor-chip,
.count-chip,
.refreshing-chip {
  display: inline-flex;
  min-height: 1.65rem;
  align-items: center;
  gap: .22rem;
  padding: .16rem .4rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 740;
  white-space: nowrap;
}
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: .48rem;
  margin-top: .55rem;
}
.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .42rem;
  align-items: center;
  min-width: 0;
  padding: .54rem;
  border-radius: 10px;
}
.stat-icon {
  width: 2rem;
  height: 2rem;
  border-radius: .52rem;
}
.stat-card span,
.stat-card strong,
.stat-card small { display: block; }
.stat-card > div > span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 720;
}
.stat-card strong {
  margin-top: .02rem;
  font-size: 1.12rem;
  line-height: 1.05;
}
.stat-card small {
  margin-top: .04rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-caption);
}
.stat-number-skeleton {
  width: 3.1rem;
  height: 1.08rem;
  margin-top: .06rem;
  border-radius: .28rem;
}
.header-action {
  display: inline-flex;
  min-height: 2.15rem;
  align-items: center;
  justify-content: center;
  gap: .3rem;
  box-sizing: border-box;
  padding: .38rem .56rem;
  border: 1px solid var(--border-light);
  border-radius: .52rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}
.header-action:hover:not(:disabled) {
  border-color: rgba(220,38,38,.28);
  color: #dc2626;
}
.header-action:disabled { opacity: .48; cursor: not-allowed; }
.filters-card {
  margin-top: .55rem;
  padding: .5rem;
  border-radius: 11px;
}
.filter-primary {
  display: grid;
  grid-template-columns: minmax(250px, 1.35fr) minmax(145px, .65fr) minmax(180px, .75fr) auto auto;
  gap: .4rem;
}
.search-control,
.select-control {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: .28rem;
  padding: 0 .48rem;
  border: 1px solid var(--border-light);
  border-radius: .52rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}
.search-control input,
.select-control select,
.filter-advanced input,
.filter-advanced select {
  width: 100%;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
}
.search-control input,
.select-control select { min-height: 2.25rem; }
.clear-search {
  display: grid;
  width: 1.55rem;
  height: 1.55rem;
  place-items: center;
  padding: 0;
  border: 0;
  border-radius: .4rem;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}
.filter-toggle,
.apply-button,
.ghost,
.primary,
.page-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: .28rem;
  border-radius: .52rem;
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 740;
  cursor: pointer;
}
.ghost,
.filter-toggle,
.page-button {
  min-height: 2.25rem;
  padding: .36rem .52rem;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}
.primary,
.apply-button {
  min-height: 2.25rem;
  padding: .36rem .58rem;
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}
.filter-toggle b {
  display: grid;
  min-width: 1.15rem;
  height: 1.15rem;
  place-items: center;
  border-radius: 999px;
  background: rgba(220,38,38,.11);
  color: #dc2626;
  font-size: .54rem;
}
.rotated { transform: rotate(180deg); }
.filter-advanced {
  display: grid;
  grid-template-columns: repeat(5, minmax(0,1fr)) minmax(180px, auto);
  gap: .42rem;
  margin-top: .45rem;
  padding-top: .45rem;
  border-top: 1px solid var(--border-light);
}
.filter-advanced label { min-width: 0; }
.filter-advanced label > span {
  display: block;
  margin-bottom: .18rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-label);
  font-weight: 730;
}
.filter-advanced input,
.filter-advanced select {
  min-height: 2.12rem;
  padding: .36rem .42rem;
  border: 1px solid var(--border-light);
  border-radius: .48rem;
  background: var(--bg-primary);
}
.advanced-actions {
  display: flex;
  min-width: 0;
  align-items: flex-end;
  justify-content: flex-end;
  gap: .35rem;
}
.pending-filter-note {
  align-self: center;
  color: #b45309;
  font-size: var(--bfp-font-caption);
  font-weight: 680;
}
.logs-panel {
  position: relative;
  margin-top: .55rem;
  overflow: hidden;
  scroll-margin-top: .5rem;
  border-radius: 12px;
}
.logs-panel.is-refreshing::before {
  content: "";
  position: absolute;
  z-index: 3;
  top: 0;
  left: -32%;
  width: 32%;
  height: 2px;
  background: #dc2626;
  animation: loading-bar 1s linear infinite;
}
.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .55rem;
  padding: .6rem .68rem;
  border-bottom: 1px solid var(--border-light);
}
.panel-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: .42rem;
}
.section-icon {
  width: 2rem;
  height: 2rem;
  border-radius: .52rem;
}
.panel-title h2 {
  margin: .03rem 0 0;
  font-size: var(--bfp-font-section);
}
.panel-title p {
  margin: .04rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}
.panel-meta { display: flex; align-items: center; gap: .3rem; }
.refreshing-chip { color: #dc2626; }
.log-list { display: grid; }
.log-row {
  display: grid;
  grid-template-columns: minmax(310px, 1.55fr) minmax(190px,.85fr) minmax(155px,.7fr) minmax(145px,.65fr) auto;
  gap: .5rem;
  align-items: center;
  min-width: 0;
  padding: .58rem .66rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
  cursor: pointer;
  transition: background .18s ease;
}
.log-row:last-child { border-bottom: 0; }
.log-row:hover,
.log-row:focus-visible {
  outline: 0;
  background: rgba(220,38,38,.025);
}
.event-identity {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .4rem;
  align-items: center;
  min-width: 0;
}
.event-icon {
  display: grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  border-radius: .58rem;
}
.tone-danger { background: rgba(220,38,38,.1); color: #dc2626; }
.tone-warning { background: rgba(234,88,12,.1); color: #ea580c; }
.tone-success { background: rgba(22,163,74,.1); color: #16a34a; }
.tone-info { background: rgba(37,99,235,.1); color: #2563eb; }
.event-topline {
  display: flex;
  flex-wrap: wrap;
  gap: .2rem;
  margin-bottom: .08rem;
}
.category-pill,
.scope-pill {
  display: inline-flex;
  min-height: 1.22rem;
  align-items: center;
  padding: .06rem .28rem;
  border-radius: 999px;
  font-size: .5rem;
  font-weight: 800;
  text-transform: uppercase;
}
.category-pill.login { background: rgba(37,99,235,.1); color: #2563eb; }
.category-pill.audit { background: rgba(124,58,237,.1); color: #7c3aed; }
.scope-pill { background: rgba(100,116,139,.1); color: var(--text-secondary); }
.event-identity strong {
  display: block;
  overflow: hidden;
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}
.event-identity p {
  display: -webkit-box;
  overflow: hidden;
  margin: .05rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-caption);
  line-height: 1.35;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}
.log-field,
.log-time { min-width: 0; }
.log-field > span,
.log-time > span {
  display: flex;
  align-items: center;
  gap: .15rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-label);
  font-weight: 720;
  text-transform: uppercase;
}
.log-field strong,
.log-field small,
.log-time strong,
.log-time small {
  display: block;
  overflow: hidden;
  margin-top: .05rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.log-field strong,
.log-time strong { font-size: var(--bfp-font-meta); }
.log-field small,
.log-time small { color: var(--text-tertiary); font-size: var(--bfp-font-caption); }
.row-chevron { color: var(--text-tertiary); }
.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .55rem;
  padding: .52rem .66rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}
.pagination > div { display: flex; align-items: center; gap: .42rem; }
.page-button { min-height: 1.9rem; padding: .3rem .42rem; }
.empty-state {
  display: grid;
  min-height: 260px;
  place-items: center;
  align-content: center;
  padding: 1rem;
  text-align: center;
}
.empty-icon { width: 2.75rem; height: 2.75rem; border-radius: .68rem; }
.empty-state h3 { margin: .4rem 0 0; font-size: var(--bfp-font-section); }
.empty-state p { max-width: 520px; margin: .1rem 0 .42rem; color: var(--text-secondary); font-size: var(--bfp-font-small); }
.loading-register { display: grid; }
.loading-record {
  display: grid;
  grid-template-columns: auto minmax(0,1fr) minmax(130px,.45fr) minmax(130px,.45fr) auto;
  gap: .48rem;
  align-items: center;
  padding: .62rem .66rem;
  border-bottom: 1px solid var(--border-light);
}
.skeleton { position: relative; display: block; overflow: hidden; border-radius: .34rem; background: var(--bg-tertiary); }
.skeleton::after { content: ""; position: absolute; inset: 0; transform: translateX(-100%); background: linear-gradient(90deg,transparent,rgba(148,163,184,.16),transparent); animation: shimmer 1.15s infinite; }
.icon-skeleton { width: 2.15rem; height: 2.15rem; }
.line { height: .48rem; }
.wide-line { width: min(280px,82%); }
.medium-line { width: min(170px,70%); margin-top: .2rem; }
.short-line { width: min(120px,55%); }
.pill-skeleton { width: 1.8rem; height: 1.2rem; border-radius: 999px; }
.retention-note {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .42rem;
  margin-top: .55rem;
  padding: .52rem .6rem;
  border-radius: 10px;
  color: var(--text-secondary);
}
.retention-note > svg { margin-top: .08rem; color: #dc2626; }
.retention-note strong { display: block; color: var(--text-primary); font-size: var(--bfp-font-small); }
.retention-note p { margin: .05rem 0 0; font-size: var(--bfp-font-caption); line-height: 1.45; }
.evidence-overlay {
  position: fixed;
  inset: 0;
  z-index: 1350;
  display: grid;
  place-items: center;
  padding: 1rem;
  background: rgba(2,6,23,.68);
  backdrop-filter: blur(5px);
}
.evidence-modal {
  display: flex;
  width: min(920px, 96vw);
  max-height: min(90dvh, 920px);
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 15px;
  background: var(--bg-primary);
  color: var(--text-primary);
  box-shadow: 0 30px 80px rgba(0,0,0,.34);
}
.evidence-head {
  padding: .72rem .78rem .66rem;
  background: #dc2626;
  color: #fff;
}
.evidence-head-main {
  display: grid;
  grid-template-columns: auto minmax(0,1fr) auto;
  gap: .5rem;
  align-items: center;
}
.evidence-title-icon {
  display: grid;
  width: 2.25rem;
  height: 2.25rem;
  place-items: center;
  border: 1px solid rgba(255,255,255,.24);
  border-radius: .62rem;
  background: rgba(255,255,255,.14);
  color: #fff;
}
.evidence-heading { min-width: 0; }
.evidence-heading > span {
  display: block;
  font-size: .54rem;
  font-weight: 850;
  letter-spacing: .075em;
  opacity: .84;
  text-transform: uppercase;
}
.evidence-heading h2 {
  overflow: hidden;
  margin: .03rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.18;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.evidence-heading p {
  overflow: hidden;
  margin: .08rem 0 0;
  font-size: var(--bfp-font-small);
  line-height: 1.35;
  opacity: .93;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.evidence-head-meta {
  display: flex;
  flex-wrap: wrap;
  gap: .3rem;
  margin-top: .56rem;
  padding-top: .54rem;
  border-top: 1px solid rgba(255,255,255,.17);
}
.head-meta-chip {
  display: inline-grid;
  grid-template-columns: auto auto;
  column-gap: .24rem;
  align-items: center;
  min-width: 0;
  padding: .26rem .42rem;
  border: 1px solid rgba(255,255,255,.2);
  border-radius: .5rem;
  background: rgba(255,255,255,.1);
}
.head-meta-chip > svg { grid-row: 1 / span 2; opacity: .9; }
.head-meta-chip small,
.head-meta-chip strong { display: block; min-width: 0; }
.head-meta-chip small { font-size: .48rem; line-height: 1.05; opacity: .75; text-transform: uppercase; }
.head-meta-chip strong { overflow: hidden; max-width: 245px; margin-top: .03rem; font-size: .56rem; line-height: 1.15; text-overflow: ellipsis; white-space: nowrap; }
.head-meta-time { margin-left: auto; }
.evidence-close,
.evidence-back {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  padding: 0;
  border: 1px solid rgba(255,255,255,.28);
  border-radius: .56rem;
  background: rgba(255,255,255,.12);
  color: #fff;
  cursor: pointer;
  transition: background .18s ease, border-color .18s ease, transform .18s ease;
}
.evidence-close:hover,
.evidence-back:hover {
  border-color: rgba(255,255,255,.44);
  background: rgba(255,255,255,.19);
  transform: translateY(-1px);
}
.evidence-scroll {
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: .72rem;
  background: linear-gradient(180deg, rgba(220,38,38,.025), transparent 180px), var(--bg-primary);
}
.evidence-section {
  margin-bottom: .6rem;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: .76rem;
  background: var(--bg-secondary);
  box-shadow: 0 8px 24px rgba(15,23,42,.035);
}
.evidence-section:last-child { margin-bottom: 0; }
.evidence-section > header {
  display: flex;
  align-items: center;
  gap: .42rem;
  padding: .56rem .62rem;
  border-bottom: 1px solid var(--border-light);
  background: linear-gradient(90deg, rgba(220,38,38,.055), transparent 60%);
}
.evidence-section > header .section-icon {
  width: 1.9rem;
  height: 1.9rem;
  border-radius: .52rem;
}
.evidence-section h3 { margin: 0; font-size: var(--bfp-font-section); }
.evidence-section-body { padding: .62rem; }
.evidence-message {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .44rem;
  align-items: flex-start;
  padding: .5rem;
  border: 1px solid var(--border-light);
  border-left: 3px solid #dc2626;
  border-radius: .58rem;
  background: var(--bg-primary);
}
.detail-icon { width: 2rem; height: 2rem; border-radius: .54rem; }
.evidence-message span,
.evidence-message strong { display: block; }
.evidence-message div > span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  text-transform: uppercase;
}
.evidence-message strong { margin-top: .09rem; font-size: var(--bfp-font-small); line-height: 1.48; }
.detail-grid {
  display: grid;
  grid-template-columns: repeat(3,minmax(0,1fr));
  gap: .4rem;
  margin-top: .42rem;
}
.detail-grid.two-columns { grid-template-columns: repeat(2,minmax(0,1fr)); margin-top: 0; }
.detail-item {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .34rem;
  align-items: flex-start;
  min-width: 0;
  padding: .44rem;
  border: 1px solid var(--border-light);
  border-radius: .56rem;
  background: var(--bg-primary);
}
.detail-item-icon {
  display: grid;
  width: 1.85rem;
  height: 1.85rem;
  place-items: center;
  border-radius: .48rem;
  background: rgba(220,38,38,.075);
  color: #dc2626;
}
.detail-item-copy { min-width: 0; }
.detail-label {
  display: block;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-label);
  font-weight: 740;
  text-transform: uppercase;
}
.detail-item strong {
  display: block;
  overflow-wrap: anywhere;
  margin-top: .08rem;
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}
.actor-card {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .52rem;
  align-items: center;
  padding: .55rem;
  border: 1px solid var(--border-light);
  border-radius: .62rem;
  background: var(--bg-primary);
}
.avatar {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border: 1px solid rgba(220,38,38,.16);
  border-radius: .7rem;
  background: rgba(220,38,38,.09);
  color: #dc2626;
  font-size: .72rem;
  font-weight: 880;
}
.actor-copy { min-width: 0; }
.actor-copy > strong { display: block; font-size: var(--bfp-font-small); }
.actor-email { display: block; overflow: hidden; margin-top: .05rem; color: var(--text-secondary); font-size: var(--bfp-font-caption); text-overflow: ellipsis; white-space: nowrap; }
.actor-role-chip {
  display: inline-flex;
  align-items: center;
  gap: .2rem;
  margin-top: .24rem;
  padding: .14rem .34rem;
  border: 1px solid rgba(220,38,38,.14);
  border-radius: 999px;
  background: rgba(220,38,38,.06);
  color: #dc2626;
  font-size: var(--bfp-font-label);
  font-weight: 760;
}
.user-agent-box {
  margin-top: .42rem;
  padding: .46rem;
  border: 1px solid var(--border-light);
  border-radius: .56rem;
  background: var(--bg-primary);
}
.user-agent-label {
  display: flex;
  align-items: center;
  gap: .22rem;
  color: #dc2626;
}
.user-agent-label span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-label);
  font-weight: 740;
  text-transform: uppercase;
}
.user-agent-box code {
  display: block;
  overflow-wrap: anywhere;
  margin-top: .22rem;
  padding: .38rem .42rem;
  border-radius: .42rem;
  background: var(--bg-secondary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-caption);
  line-height: 1.48;
}
.metadata-compare {
  display: grid;
  grid-template-columns: minmax(0,1fr) auto minmax(0,1fr);
  gap: .38rem;
  align-items: stretch;
}
.metadata-snapshot {
  min-width: 0;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: .62rem;
  background: var(--bg-primary);
}
.metadata-snapshot > header {
  display: flex;
  align-items: center;
  gap: .34rem;
  padding: .42rem .46rem;
  border-bottom: 1px solid var(--border-light);
}
.metadata-snapshot > header > div { min-width: 0; }
.metadata-snapshot > header span,
.metadata-snapshot > header small { display: block; }
.metadata-snapshot > header span { font-size: var(--bfp-font-meta); font-weight: 800; }
.metadata-snapshot > header small { margin-top: .02rem; color: var(--text-tertiary); font-size: var(--bfp-font-label); }
.snapshot-icon {
  display: grid;
  width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  flex: 0 0 auto;
  border-radius: .48rem;
}
.before-snapshot .snapshot-icon { background: rgba(234,88,12,.08); color: #ea580c; }
.after-snapshot .snapshot-icon { background: rgba(22,163,74,.08); color: #16a34a; }
.metadata-snapshot code {
  display: block;
  min-height: 118px;
  overflow: auto;
  padding: .48rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-caption);
  line-height: 1.48;
  white-space: pre-wrap;
}
.before-snapshot { border-top: 2px solid rgba(234,88,12,.65); }
.after-snapshot { border-top: 2px solid rgba(22,163,74,.65); }
.compare-arrow {
  display: grid;
  width: 1.9rem;
  height: 1.9rem;
  place-items: center;
  align-self: center;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-secondary);
  color: var(--text-tertiary);
}
.metadata-list { display: grid; gap: .34rem; }
.metadata-list.has-comparison { margin-top: .42rem; padding-top: .42rem; border-top: 1px dashed var(--border-light); }
.metadata-list article {
  display: grid;
  grid-template-columns: minmax(140px,.32fr) minmax(0,1fr);
  gap: .42rem;
  min-width: 0;
  padding: .44rem;
  border: 1px solid var(--border-light);
  border-radius: .52rem;
  background: var(--bg-primary);
}
.metadata-key {
  display: flex;
  align-items: flex-start;
  gap: .2rem;
  color: #dc2626;
  font-size: var(--bfp-font-label);
  font-weight: 760;
}
.metadata-list code {
  overflow-wrap: anywhere;
  white-space: pre-wrap;
  color: var(--text-primary);
  font-size: var(--bfp-font-caption);
  line-height: 1.45;
}
.empty-inline {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: .28rem;
  padding: .8rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.redaction-note {
  display: flex;
  align-items: flex-start;
  gap: .3rem;
  margin: .48rem 0 0;
  padding: .4rem .44rem;
  border: 1px solid rgba(37,99,235,.12);
  border-radius: .5rem;
  background: rgba(37,99,235,.045);
  color: var(--text-secondary);
  font-size: var(--bfp-font-caption);
  line-height: 1.4;
}
.redaction-icon {
  display: grid;
  width: 1.55rem;
  height: 1.55rem;
  place-items: center;
  flex: 0 0 auto;
  border-radius: .4rem;
  background: rgba(37,99,235,.08);
  color: #2563eb;
}
.tone-red { background: rgba(220,38,38,.08); color: #dc2626; }
.tone-blue { background: rgba(37,99,235,.08); color: #2563eb; }
.tone-purple { background: rgba(124,58,237,.08); color: #7c3aed; }
.tone-orange { background: rgba(234,88,12,.08); color: #ea580c; }
.mobile-only { display: none; }
.spinning { animation: spin .8s linear infinite; }
.compact-ui .content { padding-top: .72rem; }
.compact-ui .scope-card,
.compact-ui .filters-card,
.compact-ui .panel-head,
.compact-ui .log-row { padding-top: .4rem; padding-bottom: .4rem; }
.compact-ui .stats-grid,
.compact-ui .filters-card,
.compact-ui .logs-panel { margin-top: .4rem; }
.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: .001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: .001ms !important;
}
:global([data-theme="dark"] .page select option) {
  background: #111827;
  color: #f8fafc;
}
@keyframes shimmer { to { transform: translateX(100%); } }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes loading-bar { from { left: -32%; } to { left: 100%; } }
@media (max-width: 1180px) {
  .filter-primary { grid-template-columns: minmax(240px,1.3fr) repeat(2,minmax(150px,.7fr)) auto; }
  .apply-button { grid-column: auto; }
  .filter-advanced { grid-template-columns: repeat(3,minmax(0,1fr)); }
  .advanced-actions { grid-column: 1/-1; }
  .log-row { grid-template-columns: minmax(300px,1.4fr) minmax(180px,.8fr) minmax(145px,.65fr) auto; }
  .log-time { display: none; }
}
@media (max-width: 900px) {
  .scope-card { grid-template-columns: auto minmax(0,1fr); }
  .scope-meta { grid-column: 1/-1; justify-content: space-between; }
  .scope-meta > div span,
  .scope-meta > div strong { text-align: left; }
  .stats-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
  .filter-primary { grid-template-columns: repeat(2,minmax(0,1fr)); }
  .search-control { grid-column: 1/-1; }
  .filter-advanced { grid-template-columns: repeat(2,minmax(0,1fr)); }
  .log-row {
    grid-template-columns: minmax(0,1.2fr) minmax(0,.8fr) auto;
    grid-template-areas: "identity actor chevron" "network network chevron";
  }
  .event-identity { grid-area: identity; }
  .actor-field { grid-area: actor; }
  .network-field { grid-area: network; }
  .row-chevron { grid-area: chevron; align-self: center; }
}
@media (max-width: 700px) {
  .header-action { width: 36px; min-width: 36px; height: 36px; min-height: 36px; padding: 0; flex: 0 0 36px; }
  .header-action > span { display: none; }
  .content { padding: .62rem; }
  .panel-title p { display: none; }
  .log-row {
    grid-template-columns: minmax(0,1fr) auto;
    grid-template-areas: "identity chevron" "actor actor" "network network";
    gap: .34rem;
  }
  .log-field {
    display: grid;
    grid-template-columns: 92px minmax(0,1fr);
    gap: .04rem .3rem;
    align-items: center;
  }
  .log-field > span { grid-row: 1/3; }
  .network-field { padding-top: .22rem; border-top: 1px solid var(--border-light); }
  .evidence-overlay { display: block; padding: 0; background: var(--bg-primary); backdrop-filter: none; }
  .evidence-modal { width: 100%; height: 100dvh; max-height: none; border: 0; border-radius: 0; box-shadow: none; }
  .evidence-head {
    padding-top: max(.65rem, env(safe-area-inset-top));
    padding-left: max(.58rem, env(safe-area-inset-left));
    padding-right: max(.58rem, env(safe-area-inset-right));
  }
  .evidence-head-main { grid-template-columns: auto auto minmax(0,1fr); }
  .evidence-title-icon { width: 2.05rem; height: 2.05rem; }
  .evidence-head-meta { gap: .25rem; }
  .head-meta-chip { flex: 1 1 calc(50% - .25rem); }
  .head-meta-time { flex-basis: 100%; margin-left: 0; }
  .mobile-only { display: grid; }
  .desktop-only { display: none; }
  .evidence-scroll { flex: 1 1 auto; padding: .48rem; padding-bottom: max(.6rem, env(safe-area-inset-bottom)); }
  .detail-grid,
  .detail-grid.two-columns { grid-template-columns: 1fr; }
  .metadata-compare { grid-template-columns: 1fr; }
  .compare-arrow { transform: rotate(90deg); justify-self: center; }
}
@media (max-width: 520px) {
  .content { padding: .5rem; }
  .scope-copy p { display: none; }
  .scope-meta { align-items: flex-start; flex-direction: column; gap: .28rem; }
  .stats-grid { gap: .3rem; margin-top: .4rem; }
  .stat-card { padding: .38rem; }
  .stat-icon { width: 1.8rem; height: 1.8rem; }
  .stat-card strong { font-size: 1rem; }
  .filters-card { margin-top: .4rem; padding: .36rem; }
  .filter-primary,
  .filter-advanced { grid-template-columns: 1fr; }
  .search-control,
  .filter-primary > * { grid-column: 1; }
  .filter-toggle,
  .apply-button { width: 100%; }
  .advanced-actions { grid-column: 1; justify-content: space-between; }
  .pending-filter-note { white-space: normal; }
  .logs-panel { margin-top: .4rem; border-radius: .64rem; }
  .panel-head { padding: .48rem; }
  .refreshing-chip { display: none; }
  .log-row { padding: .5rem; }
  .pagination { align-items: flex-start; flex-direction: column; }
  .pagination > div { width: 100%; justify-content: space-between; }
  .page-button span { display: none; }
  .evidence-head { padding-bottom: .56rem; }
  .evidence-title-icon { display: none; }
  .evidence-head-main { grid-template-columns: auto minmax(0,1fr); }
  .evidence-heading h2 { font-size: var(--bfp-font-section); }
  .head-meta-chip { min-width: 0; }
  .head-meta-chip strong { max-width: none; }
  .evidence-scroll { padding: .4rem; }
  .evidence-section-body { padding: .48rem; }
  .metadata-list article { grid-template-columns: 1fr; }
  .evidence-heading p { display: none; }
  .metadata-list article { grid-template-columns: 1fr; gap: .14rem; }
}
</style>
