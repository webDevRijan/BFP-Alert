<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="reports-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="pageTitle"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            type="button"
            class="header-btn secondary"
            :disabled="refreshing"
            @click="loadReports({ manual: true })"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>{{
              refreshing ? t("reports.refreshing") : t("reports.refresh")
            }}</span>
          </button>

          <RouterLink
            v-if="can('reports.encode-manual')"
            to="/admin/reports/manual"
            class="header-btn primary"
          >
            <Plus :size="16" />
            <span>{{ t("reports.encodeExternal") }}</span>
          </RouterLink>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section v-if="loadError" class="load-error" role="status">
          <span class="load-error-icon">
            <CircleAlert :size="20" />
          </span>

          <div>
            <strong>{{ t("reports.loadErrorTitle") }}</strong>
            <p>{{ loadError }}</p>
          </div>

          <button
            type="button"
            class="secondary-btn"
            :disabled="refreshing"
            @click="loadReports({ manual: true })"
          >
            <RefreshCw :size="16" />
            {{ t("common.retry") }}
          </button>
        </section>

        <section class="reports-hero">
          <div class="hero-copy">
            <span class="eyebrow">{{ roleLabel }}</span>
            <h1>{{ heroTitle }}</h1>
            <p>{{ heroDescription }}</p>

            <div class="hero-meta">
              <span
                v-if="canVerifyReports"
                class="attention-chip"
                :class="{ clear: attentionCount === 0 }"
              >
                <ClipboardCheck :size="14" />
                {{
                  t("reports.attentionCount", {
                    count: attentionCount,
                  })
                }}
              </span>

              <span class="meta-chip">
                <FileText :size="14" />
                {{
                  t("reports.totalReports", {
                    count: totalCount,
                  })
                }}
              </span>

              <span v-if="lastUpdated" class="meta-chip">
                <Clock3 :size="14" />
                {{
                  t("reports.updated", {
                    time: formattedLastUpdated,
                  })
                }}
              </span>
            </div>
          </div>

          <div class="hero-guide">
            <span
              class="guide-icon"
              :class="canVerifyReports ? 'tone-red' : 'tone-blue'"
            >
              <ShieldCheck v-if="canVerifyReports" :size="21" />
              <Eye v-else :size="21" />
            </span>

            <div>
              <small>{{ t("reports.roleScope") }}</small>
              <strong>{{ roleGuideTitle }}</strong>
              <p>{{ roleGuideHelp }}</p>
            </div>
          </div>
        </section>

        <section class="status-section">
          <div class="section-heading">
            <div>
              <span class="eyebrow">{{ t("reports.queueOverview") }}</span>
              <h2>{{ t("reports.statusOverview") }}</h2>
            </div>

            <button
              v-if="filters.status"
              type="button"
              class="text-btn"
              @click="setStatus('')"
            >
              <X :size="14" />
              {{ t("reports.showAllStatuses") }}
            </button>
          </div>

          <div class="stats-grid" :aria-label="t('reports.statusOverview')">
            <button
              v-for="card in statCards"
              :key="card.key"
              type="button"
              class="stat-card"
              :class="[card.tone, { active: filters.status === card.key }]"
              :aria-pressed="filters.status === card.key"
              @click="setStatus(card.key)"
            >
              <span class="stat-icon">
                <component :is="card.icon" :size="18" />
              </span>

              <span class="stat-copy">
                <span>{{ card.label }}</span>
                <strong v-if="!initialLoading">{{ card.value }}</strong>
                <span v-else class="skeleton stat-skeleton"></span>
              </span>
            </button>
          </div>
        </section>

        <section class="queue-shell">
          <div class="queue-toolbar">
            <div class="toolbar-copy">
              <span class="eyebrow">{{ queueEyebrow }}</span>
              <h2>{{ queueTitle }}</h2>
              <p>{{ queueHelp }}</p>
            </div>

            <div class="result-summary">
              <span v-if="refreshing && !initialLoading" class="refresh-state">
                <LoaderCircle :size="14" class="spinning" />
                {{ t("reports.updating") }}
              </span>

              <span>
                {{
                  t("reports.resultRange", {
                    start: rangeStart,
                    end: rangeEnd,
                    total: meta.total,
                  })
                }}
              </span>
            </div>
          </div>

          <div class="filters-bar">
            <label class="search-field">
              <Search :size="16" />
              <input
                v-model="filters.search"
                type="search"
                :placeholder="t('reports.searchPlaceholder')"
                :aria-label="t('reports.searchPlaceholder')"
              />
              <LoaderCircle
                v-if="searching"
                :size="15"
                class="spinning search-loader"
              />
            </label>

            <label class="select-field">
              <ListFilter :size="15" />
              <select
                v-model="filters.status"
                :aria-label="t('reports.statusFilter')"
                @change="applyFilterChange"
              >
                <option value="">{{ t("reports.allStatuses") }}</option>
                <option value="pending">{{ t("status.pending") }}</option>
                <option value="under_review">
                  {{ t("status.under_review") }}
                </option>
                <option value="needs_information">
                  {{ t("status.needs_information") }}
                </option>
                <option value="verified">{{ t("status.verified") }}</option>
                <option value="duplicate">{{ t("status.duplicate") }}</option>
                <option value="rejected">{{ t("status.rejected") }}</option>
              </select>
            </label>

            <label class="select-field">
              <RadioTower :size="15" />
              <select
                v-model="filters.source"
                :aria-label="t('reports.sourceFilter')"
                @change="applyFilterChange"
              >
                <option value="">{{ t("reports.allSources") }}</option>
                <option value="guest">{{ t("source.guest") }}</option>
                <option value="citizen">{{ t("source.citizen") }}</option>
                <option value="911">{{ t("source.911") }}</option>
                <option value="station_call">
                  {{ t("source.station_call") }}
                </option>
                <option value="radio">{{ t("source.radio") }}</option>
                <option value="walk_in">{{ t("source.walk_in") }}</option>
                <option value="barangay_official">
                  {{ t("source.barangay_official") }}
                </option>
                <option value="agency">{{ t("source.agency") }}</option>
                <option value="bfp_manual">{{ t("source.bfp_manual") }}</option>
              </select>
            </label>

            <button
              v-if="hasActiveFilters"
              type="button"
              class="clear-btn"
              @click="clearFilters"
            >
              <RotateCcw :size="15" />
              {{ t("reports.clearFilters") }}
            </button>
          </div>

          <section class="report-list" :aria-label="queueTitle">
            <template v-if="initialLoading">
              <article
                v-for="n in 6"
                :key="`report-skeleton-${n}`"
                class="report-card skeleton-card"
              >
                <span class="skeleton severity-skeleton"></span>

                <div class="report-main">
                  <div class="report-card-head">
                    <div class="skeleton-copy">
                      <span class="skeleton ref-skeleton"></span>
                      <span class="skeleton title-skeleton"></span>
                    </div>
                    <span class="skeleton badge-skeleton"></span>
                  </div>

                  <span class="skeleton description-skeleton"></span>
                  <span class="skeleton meta-skeleton"></span>
                </div>

                <div class="ai-panel">
                  <span class="skeleton ai-label-skeleton"></span>
                  <span class="skeleton ai-score-skeleton"></span>
                </div>
              </article>
            </template>

            <template v-else-if="reports.length">
              <RouterLink
                v-for="report in reports"
                :key="report.id"
                :to="`/admin/reports/${report.id}`"
                class="report-card"
                :class="{
                  urgent: ['critical', 'high'].includes(
                    report.severity_reported,
                  ),
                  claimed: report.review_claim?.active,
                }"
              >
                <span
                  class="severity-icon"
                  :class="severityTone(report.severity_reported)"
                  :title="severityLabel(report.severity_reported)"
                >
                  <Flame :size="19" />
                </span>

                <div class="report-main">
                  <div class="report-card-head">
                    <div class="title-block">
                      <div class="reference-line">
                        <span class="reference">
                          {{ report.reference_number || t("reports.report") }}
                        </span>

                        <span class="source-chip">
                          {{ sourceLabel(report.source) }}
                        </span>

                        <span
                          v-if="report.received_from_offline_queue"
                          class="offline-chip"
                        >
                          <CloudOff :size="12" />
                          {{ t("reports.syncedOffline") }}
                        </span>
                      </div>

                      <h3>
                        {{
                          report.title ||
                          incidentTypeLabel(report.incident_type)
                        }}
                      </h3>
                    </div>

                    <StatusBadge :status="report.verification_status" />
                  </div>

                  <p class="description">
                    {{ report.description || t("reports.noDescription") }}
                  </p>

                  <div class="report-meta">
                    <span>
                      <MapPin :size="13" />
                      {{ locationLabel(report) }}
                    </span>

                    <span>
                      <Clock3 :size="13" />
                      {{ formatReportDate(report.submitted_at) }}
                    </span>

                    <span>
                      <UserRound :size="13" />
                      {{ reporterLabel(report) }}
                    </span>

                    <span v-if="report.media?.length">
                      <Paperclip :size="13" />
                      {{
                        t("reports.evidenceCount", {
                          count: report.media.length,
                        })
                      }}
                    </span>
                  </div>

                  <div
                    v-if="report.review_claim?.active || report.decision?.actor"
                    class="workflow-state"
                  >
                    <span
                      v-if="report.review_claim?.active"
                      class="claim-chip"
                      :class="{ mine: report.review_claim?.owned_by_viewer }"
                    >
                      <UserRoundCheck :size="13" />
                      {{
                        report.review_claim?.owned_by_viewer
                          ? t("reports.reviewingByYou")
                          : t("reports.reviewingBy", {
                              name:
                                report.reviewer?.name ||
                                t("reports.operationsAdmin"),
                            })
                      }}
                    </span>

                    <span
                      v-else-if="report.decision?.actor"
                      class="decision-chip"
                    >
                      <ShieldCheck :size="13" />
                      {{
                        t("reports.decisionBy", {
                          action: decisionLabel(report.decision.action),
                          name: report.decision.actor.name,
                        })
                      }}
                    </span>
                  </div>
                </div>

                <aside class="ai-panel">
                  <span class="ai-label">
                    <BrainCircuit :size="13" />
                    {{ t("reports.aiAssessment") }}
                  </span>

                  <template v-if="report.ai_assessment">
                    <strong
                      v-if="report.ai_assessment.status === 'completed'"
                      class="ai-score"
                    >
                      {{ percent(report.ai_assessment.overall_confidence) }}
                    </strong>

                    <strong
                      v-else-if="
                        ['queued', 'processing'].includes(
                          report.ai_assessment.status,
                        )
                      "
                      class="ai-state processing"
                    >
                      <LoaderCircle :size="13" class="spinning" />
                      {{ aiStatusLabel(report.ai_assessment.status) }}
                    </strong>

                    <strong
                      v-else
                      class="ai-state"
                      :class="report.ai_assessment.status"
                    >
                      {{ aiStatusLabel(report.ai_assessment.status) }}
                    </strong>

                    <small v-if="report.ai_assessment.suggested_priority">
                      {{
                        t("reports.suggestedPriority", {
                          priority: severityLabel(
                            report.ai_assessment.suggested_priority,
                          ),
                        })
                      }}
                    </small>

                    <small
                      v-else-if="
                        report.ai_assessment.status === 'no_visual_evidence'
                      "
                    >
                      {{ t("reports.scoreUnavailable") }}
                    </small>
                  </template>

                  <template v-else>
                    <strong class="ai-state muted">
                      {{ t("reports.aiNotLoaded") }}
                    </strong>
                  </template>
                </aside>

                <ChevronRight :size="18" class="card-chevron" />
              </RouterLink>
            </template>

            <div v-else class="empty-state">
              <span class="empty-icon">
                <Inbox :size="30" />
              </span>
              <h3>{{ t("reports.emptyTitle") }}</h3>
              <p>{{ t("reports.emptyHelp") }}</p>

              <button
                v-if="hasActiveFilters"
                type="button"
                class="secondary-btn"
                @click="clearFilters"
              >
                <RotateCcw :size="15" />
                {{ t("reports.clearFilters") }}
              </button>
            </div>
          </section>

          <footer v-if="meta.total > 0" class="pagination">
            <div class="pagination-summary">
              {{
                t("reports.paginationSummary", {
                  page: meta.current_page,
                  pages: meta.last_page,
                  total: meta.total,
                })
              }}
            </div>

            <div
              class="page-controls"
              :aria-label="t('reports.paginationAria')"
            >
              <button
                type="button"
                class="page-btn prev-next"
                :disabled="meta.current_page <= 1 || refreshing"
                @click="goToPage(meta.current_page - 1)"
              >
                <ChevronLeft :size="16" />
                <span>{{ t("reports.previous") }}</span>
              </button>

              <button
                v-for="page in visiblePages"
                :key="page"
                type="button"
                class="page-btn number"
                :class="{ active: page === meta.current_page }"
                :aria-current="page === meta.current_page ? 'page' : undefined"
                :disabled="refreshing"
                @click="goToPage(page)"
              >
                {{ page }}
              </button>

              <button
                type="button"
                class="page-btn prev-next"
                :disabled="meta.current_page >= meta.last_page || refreshing"
                @click="goToPage(meta.current_page + 1)"
              >
                <span>{{ t("reports.next") }}</span>
                <ChevronRight :size="16" />
              </button>
            </div>
          </footer>
        </section>
      </main>
    </div>
  </AdminLayout>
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
  BrainCircuit,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  ClipboardCheck,
  Clock3,
  CloudOff,
  Copy,
  Eye,
  FileQuestion,
  FileText,
  Flame,
  Inbox,
  ListFilter,
  LoaderCircle,
  MapPin,
  Paperclip,
  Plus,
  RadioTower,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  UserRound,
  UserRoundCheck,
  X,
  XCircle,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useTheme } from "../composables/useTheme";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { VERIFICATION_ROLES, ROLES } from "../constants/roles";
import { fetchAdminReports } from "../services/reports";
import { subscribeOperations } from "../realtime/echo";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "reports.pageTitleVerify": "Report Verification",
    "reports.pageTitleActivity": "Incoming Reports",
    "reports.refresh": "Refresh",
    "reports.refreshing": "Refreshing...",
    "reports.updating": "Updating",
    "reports.encodeExternal": "Encode External Report",
    "reports.loadErrorTitle": "Unable to load reports",
    "reports.loadErrorFallback": "The BFP report queue could not be loaded.",

    "reports.role.provincialAdmin": "Provincial BFP Administrator",
    "reports.role.operationsAdmin": "Provincial Operations Administrator",
    "reports.role.municipalAdmin": "Municipal/City BFP Administrator",
    "reports.role.personnel": "BFP Personnel",
    "reports.heroVerify":
      "Review incoming reports before they become official incidents",
    "reports.heroVerifyHelp":
      "Prioritize new reports, review AI assessment, claim verification work, and make the human decision required before incident response.",
    "reports.heroActivity":
      "Monitor incoming report activity and verification progress",
    "reports.heroActivityHelp":
      "Review reports visible to your operational role while provincial verification administrators handle formal report decisions.",
    "reports.attentionCount": "{count} need attention",
    "reports.totalReports": "{count} total results",
    "reports.updated": "Updated {time}",
    "reports.roleScope": "Your role on this page",
    "reports.roleGuideVerify": "Verification authority",
    "reports.roleGuideVerifyHelp":
      "You can open eligible reports, claim review work, and make verification decisions according to your report capabilities.",
    "reports.roleGuideObserve": "Operational visibility",
    "reports.roleGuideObserveHelp":
      "You can inspect report activity and status, but report verification decisions remain with provincial verification roles.",

    "reports.queueOverview": "Verification workload",
    "reports.statusOverview": "Report status overview",
    "reports.showAllStatuses": "Show all",
    "reports.queueVerifyEyebrow": "Provincial verification queue",
    "reports.queueVerifyTitle": "Reports requiring review",
    "reports.queueVerifyHelp":
      "Use the filters to focus on new, claimed, information-requested, or completed reports.",
    "reports.queueObserveEyebrow": "Operational report activity",
    "reports.queueObserveTitle": "Incoming reports",
    "reports.queueObserveHelp":
      "Browse the latest report activity and verification status available to your role.",

    "reports.searchPlaceholder":
      "Search reference, title, reporter, barangay, or address",
    "reports.statusFilter": "Filter by verification status",
    "reports.sourceFilter": "Filter by report source",
    "reports.allStatuses": "All statuses",
    "reports.allSources": "All sources",
    "reports.clearFilters": "Clear filters",
    "reports.resultRange": "Showing {start}–{end} of {total}",
    "reports.report": "Report",
    "reports.noDescription": "No additional description was provided.",
    "reports.noLocation": "Location label unavailable",
    "reports.reporterUnknown": "Reporter not listed",
    "reports.guestReporter": "Guest reporter",
    "reports.evidenceCount": "{count} evidence",
    "reports.syncedOffline": "Synced offline",
    "reports.reviewingByYou": "Reviewing: You",
    "reports.reviewingBy": "Reviewing: {name}",
    "reports.operationsAdmin": "Operations Admin",
    "reports.decisionBy": "{action} by {name}",
    "reports.aiAssessment": "AI assessment",
    "reports.suggestedPriority": "Suggested {priority}",
    "reports.scoreUnavailable": "Score unavailable",
    "reports.aiNotLoaded": "Not loaded",
    "reports.emptyTitle": "No reports match these filters",
    "reports.emptyHelp":
      "Adjust the filters or search terms. New citizen, guest, and manually encoded reports will appear here.",
    "reports.dateUnavailable": "Time unavailable",

    "reports.paginationSummary": "Page {page} of {pages} · {total} reports",
    "reports.paginationAria": "Report result pages",
    "reports.previous": "Previous",
    "reports.next": "Next",

    "severity.low": "Low",
    "severity.medium": "Medium",
    "severity.high": "High",
    "severity.critical": "Critical",
    "severity.unknown": "Unspecified",

    "incident.fire": "Fire incident",
    "incident.smoke": "Smoke incident",
    "incident.chemical": "Chemical incident",
    "incident.other": "Other emergency",
    "incident.unknown": "Incident report",

    "source.guest": "Guest",
    "source.citizen": "Citizen",
    "source.911": "911",
    "source.station_call": "Station call",
    "source.radio": "Radio",
    "source.walk_in": "Walk-in",
    "source.barangay_official": "Barangay official",
    "source.agency": "Agency",
    "source.bfp_manual": "BFP manual",
    "source.unknown": "Unknown source",

    "ai.queued": "Queued",
    "ai.processing": "Analyzing",
    "ai.completed": "Completed",
    "ai.no_visual_evidence": "No image",
    "ai.model_unavailable": "Model unavailable",
    "ai.failed": "Failed",
    "ai.unknown": "Unknown",

    "decision.verified": "Verified",
    "decision.rejected": "Rejected",
    "decision.duplicate": "Duplicate",
    "decision.unknown": "Decision recorded",
  },

  fil: {
    "reports.pageTitleVerify": "Pag-verify ng Reports",
    "reports.pageTitleActivity": "Incoming Reports",
    "reports.refresh": "I-refresh",
    "reports.refreshing": "Nagre-refresh...",
    "reports.updating": "Ina-update",
    "reports.encodeExternal": "Mag-encode ng External Report",
    "reports.loadErrorTitle": "Hindi ma-load ang reports",
    "reports.loadErrorFallback": "Hindi ma-load ang BFP report queue.",

    "reports.role.provincialAdmin": "Provincial BFP Administrator",
    "reports.role.operationsAdmin": "Provincial Operations Administrator",
    "reports.role.municipalAdmin": "Municipal/City BFP Administrator",
    "reports.role.personnel": "BFP Personnel",
    "reports.heroVerify":
      "Suriin ang incoming reports bago maging official incidents",
    "reports.heroVerifyHelp":
      "Unahin ang bagong reports, suriin ang AI assessment, i-claim ang verification work, at gawin ang human decision bago ang incident response.",
    "reports.heroActivity":
      "Subaybayan ang incoming report activity at verification progress",
    "reports.heroActivityHelp":
      "Suriin ang reports na visible sa iyong operational role habang ang provincial verification administrators ang humahawak ng formal report decisions.",
    "reports.attentionCount": "{count} kailangang asikasuhin",
    "reports.totalReports": "{count} kabuuang resulta",
    "reports.updated": "Na-update {time}",
    "reports.roleScope": "Iyong role sa page na ito",
    "reports.roleGuideVerify": "May verification authority",
    "reports.roleGuideVerifyHelp":
      "Maaari mong buksan ang eligible reports, i-claim ang review work, at gumawa ng verification decisions ayon sa report capabilities.",
    "reports.roleGuideObserve": "Operational visibility",
    "reports.roleGuideObserveHelp":
      "Maaari mong tingnan ang report activity at status, ngunit ang report verification decisions ay para sa provincial verification roles.",

    "reports.queueOverview": "Verification workload",
    "reports.statusOverview": "Report status overview",
    "reports.showAllStatuses": "Ipakita lahat",
    "reports.queueVerifyEyebrow": "Provincial verification queue",
    "reports.queueVerifyTitle": "Reports na kailangang suriin",
    "reports.queueVerifyHelp":
      "Gamitin ang filters para tumuon sa bago, claimed, information-requested, o completed reports.",
    "reports.queueObserveEyebrow": "Operational report activity",
    "reports.queueObserveTitle": "Incoming reports",
    "reports.queueObserveHelp":
      "Tingnan ang pinakabagong report activity at verification status na available sa iyong role.",

    "reports.searchPlaceholder":
      "Hanapin ang reference, title, reporter, barangay, o address",
    "reports.statusFilter": "I-filter ayon sa verification status",
    "reports.sourceFilter": "I-filter ayon sa report source",
    "reports.allStatuses": "Lahat ng status",
    "reports.allSources": "Lahat ng source",
    "reports.clearFilters": "I-clear ang filters",
    "reports.resultRange": "Ipinapakita ang {start}–{end} sa {total}",
    "reports.report": "Report",
    "reports.noDescription": "Walang karagdagang description na ibinigay.",
    "reports.noLocation": "Walang location label",
    "reports.reporterUnknown": "Walang nakalistang reporter",
    "reports.guestReporter": "Guest reporter",
    "reports.evidenceCount": "{count} ebidensya",
    "reports.syncedOffline": "Na-sync mula offline",
    "reports.reviewingByYou": "Nagre-review: Ikaw",
    "reports.reviewingBy": "Nagre-review: {name}",
    "reports.operationsAdmin": "Operations Admin",
    "reports.decisionBy": "{action} ni {name}",
    "reports.aiAssessment": "AI assessment",
    "reports.suggestedPriority": "Suggested {priority}",
    "reports.scoreUnavailable": "Walang score",
    "reports.aiNotLoaded": "Hindi na-load",
    "reports.emptyTitle": "Walang report na tumutugma sa filters",
    "reports.emptyHelp":
      "Baguhin ang filters o search terms. Lalabas dito ang bagong citizen, guest, at manually encoded reports.",
    "reports.dateUnavailable": "Walang oras na available",

    "reports.paginationSummary": "Page {page} sa {pages} · {total} reports",
    "reports.paginationAria": "Mga page ng report results",
    "reports.previous": "Nakaraan",
    "reports.next": "Susunod",

    "severity.low": "Mababa",
    "severity.medium": "Katamtaman",
    "severity.high": "Mataas",
    "severity.critical": "Kritikal",
    "severity.unknown": "Hindi tinukoy",

    "incident.fire": "Fire incident",
    "incident.smoke": "Smoke incident",
    "incident.chemical": "Chemical incident",
    "incident.other": "Ibang emergency",
    "incident.unknown": "Incident report",

    "source.guest": "Guest",
    "source.citizen": "Citizen",
    "source.911": "911",
    "source.station_call": "Station call",
    "source.radio": "Radio",
    "source.walk_in": "Walk-in",
    "source.barangay_official": "Barangay official",
    "source.agency": "Agency",
    "source.bfp_manual": "BFP manual",
    "source.unknown": "Hindi kilalang source",

    "ai.queued": "Naka-queue",
    "ai.processing": "Sinusuri",
    "ai.completed": "Tapos",
    "ai.no_visual_evidence": "Walang image",
    "ai.model_unavailable": "Hindi available ang model",
    "ai.failed": "Nabigo",
    "ai.unknown": "Hindi alam",

    "decision.verified": "Na-verify",
    "decision.rejected": "Na-reject",
    "decision.duplicate": "Duplicate",
    "decision.unknown": "Naitala ang decision",
  },
};

const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { can, userRole } = useAuth();
const { t, locale } = useI18n(messages);

const reports = ref([]);
const counts = reactive({
  pending: 0,
  under_review: 0,
  needs_information: 0,
  verified: 0,
  rejected: 0,
  duplicate: 0,
});

const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
});

const filters = reactive({
  search: "",
  status: "",
  source: "",
});

const initialLoading = ref(true);
const refreshing = ref(false);
const searching = ref(false);
const loadError = ref("");
const lastUpdated = ref(null);

let unsubscribeOperations = null;
let searchTimer = null;
let realtimeTimer = null;
let requestSequence = 0;

const canVerifyReports = computed(() =>
  VERIFICATION_ROLES.includes(userRole.value),
);

const pageTitle = computed(() =>
  canVerifyReports.value
    ? t("reports.pageTitleVerify")
    : t("reports.pageTitleActivity"),
);

const roleLabel = computed(() => {
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    return t("reports.role.provincialAdmin");
  }
  if (userRole.value === ROLES.PROVINCIAL_OPERATIONS_ADMIN) {
    return t("reports.role.operationsAdmin");
  }
  if (
    userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR ||
    userRole.value === ROLES.LEGACY_BFP_ADMINISTRATOR
  ) {
    return t("reports.role.municipalAdmin");
  }
  return t("reports.role.personnel");
});

const heroTitle = computed(() =>
  canVerifyReports.value ? t("reports.heroVerify") : t("reports.heroActivity"),
);

const heroDescription = computed(() =>
  canVerifyReports.value
    ? t("reports.heroVerifyHelp")
    : t("reports.heroActivityHelp"),
);

const roleGuideTitle = computed(() =>
  canVerifyReports.value
    ? t("reports.roleGuideVerify")
    : t("reports.roleGuideObserve"),
);

const roleGuideHelp = computed(() =>
  canVerifyReports.value
    ? t("reports.roleGuideVerifyHelp")
    : t("reports.roleGuideObserveHelp"),
);

const queueEyebrow = computed(() =>
  canVerifyReports.value
    ? t("reports.queueVerifyEyebrow")
    : t("reports.queueObserveEyebrow"),
);

const queueTitle = computed(() =>
  canVerifyReports.value
    ? t("reports.queueVerifyTitle")
    : t("reports.queueObserveTitle"),
);

const queueHelp = computed(() =>
  canVerifyReports.value
    ? t("reports.queueVerifyHelp")
    : t("reports.queueObserveHelp"),
);

const attentionCount = computed(
  () =>
    Number(counts.pending || 0) +
    Number(counts.under_review || 0) +
    Number(counts.needs_information || 0),
);

const totalCount = computed(
  () =>
    Number(counts.pending || 0) +
    Number(counts.under_review || 0) +
    Number(counts.needs_information || 0) +
    Number(counts.verified || 0) +
    Number(counts.rejected || 0) +
    Number(counts.duplicate || 0),
);

const statCards = computed(() => [
  {
    key: "pending",
    label: t("status.pending"),
    value: counts.pending || 0,
    icon: Clock3,
    tone: "tone-yellow",
  },
  {
    key: "under_review",
    label: t("status.under_review"),
    value: counts.under_review || 0,
    icon: Eye,
    tone: "tone-blue",
  },
  {
    key: "needs_information",
    label: t("status.needs_information"),
    value: counts.needs_information || 0,
    icon: FileQuestion,
    tone: "tone-purple",
  },
  {
    key: "verified",
    label: t("status.verified"),
    value: counts.verified || 0,
    icon: CheckCircle2,
    tone: "tone-green",
  },
  {
    key: "rejected",
    label: t("status.rejected"),
    value: counts.rejected || 0,
    icon: XCircle,
    tone: "tone-red",
  },
  {
    key: "duplicate",
    label: t("status.duplicate"),
    value: counts.duplicate || 0,
    icon: Copy,
    tone: "tone-slate",
  },
]);

const hasActiveFilters = computed(() =>
  Boolean(filters.search.trim() || filters.status || filters.source),
);

const rangeStart = computed(() => {
  if (!meta.total) return 0;
  return (meta.current_page - 1) * meta.per_page + 1;
});

const rangeEnd = computed(() => {
  if (!meta.total) return 0;
  return Math.min(meta.current_page * meta.per_page, meta.total);
});

const visiblePages = computed(() => {
  const total = Math.max(1, Number(meta.last_page || 1));
  const current = Math.max(1, Number(meta.current_page || 1));

  let start = Math.max(1, current - 2);
  let end = Math.min(total, start + 4);

  start = Math.max(1, end - 4);

  return Array.from(
    { length: Math.max(0, end - start + 1) },
    (_, index) => start + index,
  );
});

const formattedLastUpdated = computed(() => {
  if (!lastUpdated.value) return "";

  return new Intl.DateTimeFormat(locale.value, {
    hour: "numeric",
    minute: "2-digit",
  }).format(lastUpdated.value);
});

function sourceLabel(value) {
  const key = `source.${value || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("source.unknown") : translated;
}

function severityLabel(value) {
  const key = `severity.${value || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("severity.unknown") : translated;
}

function severityTone(value) {
  return (
    {
      critical: "severity-critical",
      high: "severity-high",
      medium: "severity-medium",
      low: "severity-low",
    }[value] || "severity-unknown"
  );
}

function incidentTypeLabel(value) {
  const key = `incident.${value || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("incident.unknown") : translated;
}

function aiStatusLabel(status) {
  const key = `ai.${status || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("ai.unknown") : translated;
}

function decisionLabel(action) {
  const key = `decision.${action || "unknown"}`;
  const translated = t(key);
  return translated === key ? t("decision.unknown") : translated;
}

function locationLabel(report) {
  return (
    report?.location?.barangay ||
    report?.location?.address ||
    report?.location?.municipality_city ||
    t("reports.noLocation")
  );
}

function reporterLabel(report) {
  if (report?.reporter?.name) return report.reporter.name;
  if (report?.source === "guest") return t("reports.guestReporter");
  return t("reports.reporterUnknown");
}

function formatReportDate(value) {
  if (!value) return t("reports.dateUnavailable");

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return t("reports.dateUnavailable");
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

function percent(value) {
  if (value == null || Number.isNaN(Number(value))) return "—";
  return `${Math.round(Number(value) * 100)}%`;
}

function applyMeta(next = {}) {
  meta.current_page = Number(next.current_page || 1);
  meta.last_page = Number(next.last_page || 1);
  meta.per_page = Number(next.per_page || 10);
  meta.total = Number(next.total || 0);
}

async function loadReports({ manual = false, page = meta.current_page } = {}) {
  const sequence = ++requestSequence;

  if (manual) {
    loadError.value = "";
  }

  if (initialLoading.value) {
    // Exact-element skeletons remain visible.
  } else {
    refreshing.value = true;
  }

  try {
    const data = await fetchAdminReports({
      search: filters.search.trim() || undefined,
      status: filters.status || undefined,
      source: filters.source || undefined,
      page,
      per_page: 10,
    });

    if (sequence !== requestSequence) return;

    reports.value = Array.isArray(data?.reports) ? data.reports : [];

    Object.assign(counts, {
      pending: Number(data?.counts?.pending || 0),
      under_review: Number(data?.counts?.under_review || 0),
      needs_information: Number(data?.counts?.needs_information || 0),
      verified: Number(data?.counts?.verified || 0),
      rejected: Number(data?.counts?.rejected || 0),
      duplicate: Number(data?.counts?.duplicate || 0),
    });

    applyMeta(data?.meta || {});
    loadError.value = "";
    lastUpdated.value = new Date();
  } catch (error) {
    if (sequence !== requestSequence) return;

    loadError.value = firstApiError(error, t("reports.loadErrorFallback"));
  } finally {
    if (sequence === requestSequence) {
      initialLoading.value = false;
      refreshing.value = false;
      searching.value = false;
    }
  }
}

function applyFilterChange() {
  meta.current_page = 1;
  loadReports({ page: 1 });
}

function setStatus(status) {
  filters.status = filters.status === status ? "" : status;
  applyFilterChange();
}

function clearFilters() {
  filters.search = "";
  filters.status = "";
  filters.source = "";

  if (searchTimer) {
    clearTimeout(searchTimer);
    searchTimer = null;
  }

  searching.value = false;
  meta.current_page = 1;
  loadReports({ page: 1 });
}

function goToPage(page) {
  const next = Math.min(
    Math.max(1, Number(page || 1)),
    Math.max(1, meta.last_page),
  );

  if (next === meta.current_page || refreshing.value) return;

  loadReports({ page: next });
  window.scrollTo({
    top: 0,
    behavior: reducedMotion.value ? "auto" : "smooth",
  });
}

function scheduleRealtimeRefresh() {
  if (realtimeTimer) {
    clearTimeout(realtimeTimer);
  }

  realtimeTimer = window.setTimeout(() => {
    realtimeTimer = null;
    loadReports({ page: meta.current_page });
  }, 500);
}

watch(
  () => filters.search,
  () => {
    if (searchTimer) {
      clearTimeout(searchTimer);
    }

    searching.value = true;

    searchTimer = window.setTimeout(() => {
      searchTimer = null;
      meta.current_page = 1;
      loadReports({ page: 1 });
    }, 400);
  },
);

onMounted(async () => {
  await loadReports({ page: 1 });

  unsubscribeOperations = subscribeOperations({
    onReport: scheduleRealtimeRefresh,
  });
});

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
  if (realtimeTimer) clearTimeout(realtimeTimer);
  unsubscribeOperations?.();
});
</script>

<style scoped>
.reports-page {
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
  width: min(1280px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.2rem clamp(1rem, 2.4vw, 1.6rem) 2rem;
}

.header-btn,
.secondary-btn,
.text-btn,
.clear-btn,
.page-btn {
  font: inherit;
}

.header-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.65rem;
  border-radius: 0.6rem;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  text-decoration: none;
}

.header-btn.primary {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.header-btn.secondary {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}

.header-btn:disabled,
.secondary-btn:disabled,
.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.secondary-btn {
  display: inline-flex;
  min-height: 2.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.45rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
}

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.62rem;
  align-items: center;
  margin-bottom: 0.75rem;
  padding: 0.7rem 0.78rem;
  border: 1px solid rgba(220, 38, 38, 0.22);
  border-radius: 0.78rem;
  background: rgba(220, 38, 38, 0.045);
}

.load-error-icon {
  display: grid;
  width: 2.25rem;
  height: 2.25rem;
  place-items: center;
  border-radius: 0.68rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.load-error strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.load-error p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.reports-hero,
.status-section,
.queue-shell {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.reports-hero {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(min(100%, 390px), 0.65fr);
  gap: 0.8rem;
  align-items: stretch;
  padding: 0.92rem;
  border-radius: 0.95rem;
}

.hero-copy {
  min-width: 0;
  padding: 0.12rem;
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
  margin: 0.42rem 0 0.28rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.17;
  overflow-wrap: anywhere;
}

.hero-copy > p {
  max-width: 800px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.hero-meta {
  display: flex;
  gap: 0.38rem;
  flex-wrap: wrap;
  margin-top: 0.65rem;
}

.attention-chip,
.meta-chip,
.source-chip,
.offline-chip,
.claim-chip,
.decision-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
}

.attention-chip,
.meta-chip {
  min-height: 1.85rem;
  padding: 0.28rem 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 780;
}

.attention-chip {
  border-color: rgba(220, 38, 38, 0.18);
  background: rgba(220, 38, 38, 0.055);
  color: #dc2626;
}

.attention-chip.clear {
  border-color: rgba(22, 163, 74, 0.18);
  background: rgba(22, 163, 74, 0.05);
  color: #16a34a;
}

.hero-guide {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.55rem;
  align-items: start;
  min-width: 0;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.78rem;
  background: var(--bg-primary);
}

.guide-icon {
  display: grid;
  width: 2.55rem;
  height: 2.55rem;
  place-items: center;
  border-radius: 0.7rem;
}

.hero-guide > div {
  min-width: 0;
}

.hero-guide small {
  display: block;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 780;
  text-transform: uppercase;
  letter-spacing: 0.045em;
}

.hero-guide strong {
  display: block;
  margin-top: 0.12rem;
  font-size: var(--bfp-font-label);
}

.hero-guide p {
  margin: 0.16rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.status-section {
  margin-top: 0.72rem;
  padding: 0.75rem;
  border-radius: 0.85rem;
}

.section-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.6rem;
  margin-bottom: 0.58rem;
}

.section-heading h2 {
  margin: 0.08rem 0 0;
  font-size: var(--bfp-font-section);
}

.text-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.26rem;
  padding: 0.35rem 0.44rem;
  border: 0;
  border-radius: 0.48rem;
  background: transparent;
  color: #ff4444;
  font-size: var(--bfp-font-meta);
  font-weight: 800;
  cursor: pointer;
}

.text-btn:hover {
  background: rgba(255, 68, 68, 0.06);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.5rem;
}

.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.45rem;
  align-items: center;
  min-width: 0;
  min-height: 3.85rem;
  padding: 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.68rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  text-align: left;
  cursor: pointer;
}

.stat-card:hover,
.stat-card.active {
  border-color: color-mix(in srgb, currentColor 28%, var(--border-light));
}

.stat-card.active {
  box-shadow: inset 0 0 0 1px currentColor;
}

.stat-icon {
  display: grid;
  width: 2.1rem;
  height: 2.1rem;
  place-items: center;
  border-radius: 0.58rem;
  background: color-mix(in srgb, currentColor 9%, transparent);
}

.stat-copy {
  min-width: 0;
}

.stat-copy > span:first-child {
  display: block;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
  line-height: 1.2;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stat-copy strong {
  display: block;
  margin-top: 0.08rem;
  color: var(--text-primary);
  font-size: 1.25rem;
  line-height: 1;
}

.queue-shell {
  margin-top: 0.72rem;
  padding: 0.78rem;
  border-radius: 0.88rem;
}

.queue-toolbar {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.8rem;
  padding-bottom: 0.65rem;
  border-bottom: 1px solid var(--border-light);
}

.toolbar-copy {
  min-width: 0;
}

.toolbar-copy h2 {
  margin: 0.08rem 0 0.12rem;
  font-size: var(--bfp-font-section);
}

.toolbar-copy p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}

.result-summary {
  display: flex;
  align-items: center;
  gap: 0.42rem;
  flex-wrap: wrap;
  flex-shrink: 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 700;
}

.refresh-state {
  display: inline-flex;
  align-items: center;
  gap: 0.24rem;
  color: #2563eb;
}

.filters-bar {
  display: grid;
  grid-template-columns:
    minmax(250px, 1fr) minmax(160px, 190px) minmax(150px, 180px)
    auto;
  gap: 0.5rem;
  margin-top: 0.62rem;
}

.search-field,
.select-field {
  display: flex;
  min-width: 0;
  min-height: 2.5rem;
  align-items: center;
  gap: 0.35rem;
  padding: 0 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-field:focus-within,
.select-field:focus-within {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.07);
}

.search-field input,
.select-field select {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  min-height: 2.4rem;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.select-field select {
  color-scheme: light;
}

.select-field select option,
.select-field select optgroup {
  background: #ffffff;
  color: #111827;
}

:global(html[data-theme="dark"]) .select-field {
  background: #111111;
  border-color: var(--border-light);
}

:global(html[data-theme="dark"]) .select-field select {
  background: #111111;
  color: #ffffff;
  color-scheme: dark;
}

:global(html[data-theme="dark"]) .select-field select option,
:global(html[data-theme="dark"]) .select-field select optgroup {
  background: #0b0b0b;
  color: #ffffff;
}

.search-loader {
  flex-shrink: 0;
}

.clear-btn {
  display: inline-flex;
  min-height: 2.5rem;
  align-items: center;
  justify-content: center;
  gap: 0.28rem;
  padding: 0 0.58rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 780;
  cursor: pointer;
  white-space: nowrap;
}

.report-list {
  display: grid;
  gap: 0.48rem;
  margin-top: 0.62rem;
}

.report-card {
  position: relative;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) 9.3rem auto;
  gap: 0.62rem;
  align-items: center;
  min-width: 0;
  padding: 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
  color: inherit;
  text-decoration: none;
  transition:
    transform 0.16s ease,
    border-color 0.16s ease,
    box-shadow 0.16s ease;
}

.report-card:hover:not(.skeleton-card) {
  transform: translateY(-1px);
  border-color: rgba(255, 68, 68, 0.25);
  box-shadow: var(--shadow-sm);
}

.report-card.urgent {
  border-left: 3px solid #ea580c;
}

.report-card.urgent:has(.severity-critical) {
  border-left-color: #dc2626;
}

.report-card.claimed {
  background:
    linear-gradient(rgba(202, 138, 4, 0.025), rgba(202, 138, 4, 0.025)),
    var(--bg-primary);
}

.severity-icon {
  display: grid;
  width: 2.45rem;
  height: 2.45rem;
  place-items: center;
  border-radius: 0.68rem;
}

.severity-critical {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.1);
}
.severity-high {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.1);
}
.severity-medium {
  color: #ca8a04;
  background: rgba(202, 138, 4, 0.1);
}
.severity-low {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}
.severity-unknown {
  color: #64748b;
  background: rgba(100, 116, 139, 0.09);
}

.report-main,
.title-block {
  min-width: 0;
}

.report-card-head {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.55rem;
}

.reference-line {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.28rem;
  flex-wrap: wrap;
}

.reference {
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
}

.source-chip,
.offline-chip {
  min-height: 1.35rem;
  padding: 0.16rem 0.32rem;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.08);
  color: var(--text-secondary);
  font-size: 0.62rem;
  font-weight: 760;
}

.offline-chip {
  background: rgba(37, 99, 235, 0.07);
  color: #2563eb;
}

.report-card h3 {
  display: -webkit-box;
  overflow: hidden;
  margin: 0.12rem 0 0;
  font-size: var(--bfp-font-label);
  line-height: 1.3;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.description {
  display: -webkit-box;
  overflow: hidden;
  margin: 0.28rem 0 0.34rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.report-meta {
  display: flex;
  min-width: 0;
  gap: 0.42rem 0.58rem;
  flex-wrap: wrap;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.report-meta span {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: 0.22rem;
}

.report-meta svg {
  flex-shrink: 0;
}

.workflow-state {
  display: flex;
  margin-top: 0.35rem;
  flex-wrap: wrap;
}

.claim-chip,
.decision-chip {
  padding: 0.22rem 0.38rem;
  border-radius: 999px;
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.claim-chip {
  background: rgba(202, 138, 4, 0.08);
  color: #a16207;
}

.claim-chip.mine {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.decision-chip {
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
}

.ai-panel {
  min-width: 0;
  padding-left: 0.65rem;
  border-left: 1px solid var(--border-light);
}

.ai-label {
  display: flex;
  align-items: center;
  gap: 0.22rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.ai-panel strong {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  margin-top: 0.14rem;
  font-size: var(--bfp-font-label);
}

.ai-panel small {
  display: block;
  margin-top: 0.12rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.25;
}

.ai-score {
  color: #dc2626;
  font-size: 1.08rem !important;
}

.ai-state.processing {
  color: #2563eb;
}
.ai-state.failed,
.ai-state.model_unavailable {
  color: #dc2626;
}
.ai-state.no_visual_evidence,
.ai-state.muted {
  color: #64748b;
}

.card-chevron {
  color: var(--text-tertiary);
}

.empty-state {
  display: flex;
  min-height: 17rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.7rem;
  background: var(--bg-primary);
  text-align: center;
}

.empty-icon {
  display: grid;
  width: 3rem;
  height: 3rem;
  place-items: center;
  border-radius: 0.82rem;
  background: rgba(100, 116, 139, 0.08);
  color: var(--text-secondary);
}

.empty-state h3 {
  margin: 0.45rem 0 0.15rem;
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 520px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.empty-state .secondary-btn {
  margin-top: 0.6rem;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  margin-top: 0.7rem;
  padding-top: 0.65rem;
  border-top: 1px solid var(--border-light);
}

.pagination-summary {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}

.page-controls {
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.page-btn {
  display: inline-flex;
  min-width: 2.15rem;
  min-height: 2.15rem;
  align-items: center;
  justify-content: center;
  gap: 0.22rem;
  padding: 0.35rem 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.5rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  cursor: pointer;
}

.page-btn:hover:not(:disabled),
.page-btn.active {
  border-color: rgba(255, 68, 68, 0.28);
  color: #ff4444;
}

.page-btn.active {
  background: rgba(255, 68, 68, 0.07);
}

.tone-red {
  color: #dc2626;
}
.tone-yellow {
  color: #ca8a04;
}
.tone-blue {
  color: #2563eb;
}
.tone-purple {
  color: #7c3aed;
}
.tone-green {
  color: #16a34a;
}
.tone-slate {
  color: #64748b;
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.45rem;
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
  animation: reports-shimmer 1.2s infinite;
}

.stat-skeleton {
  width: 2rem;
  height: 1.2rem;
  margin-top: 0.12rem;
}
.severity-skeleton {
  width: 2.45rem;
  height: 2.45rem;
  border-radius: 0.68rem;
}
.ref-skeleton {
  width: 6rem;
  height: 0.48rem;
}
.title-skeleton {
  width: min(20rem, 70%);
  height: 0.8rem;
  margin-top: 0.3rem;
}
.badge-skeleton {
  width: 4.8rem;
  height: 1.45rem;
  border-radius: 999px;
}
.description-skeleton {
  width: 88%;
  height: 0.55rem;
  margin-top: 0.45rem;
}
.meta-skeleton {
  width: 62%;
  height: 0.48rem;
  margin-top: 0.34rem;
}
.ai-label-skeleton {
  width: 5.5rem;
  height: 0.45rem;
}
.ai-score-skeleton {
  width: 3rem;
  height: 1rem;
  margin-top: 0.3rem;
}

.spinning {
  animation: reports-spin 0.8s linear infinite;
}

@keyframes reports-spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes reports-shimmer {
  to {
    transform: translateX(100%);
  }
}

.reports-page.compact-ui .page-content {
  padding-top: 0.9rem;
}

.reports-page.compact-ui .reports-hero,
.reports-page.compact-ui .status-section,
.reports-page.compact-ui .queue-shell {
  padding: 0.64rem;
}

.reports-page.compact-ui .report-card {
  padding: 0.54rem;
}

@media (max-width: 1120px) {
  .stats-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .filters-bar {
    grid-template-columns: minmax(0, 1fr) repeat(2, minmax(150px, 0.45fr));
  }

  .clear-btn {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .report-card {
    grid-template-columns: auto minmax(0, 1fr) 8.4rem auto;
  }
}

@media (max-width: 900px) {
  .reports-hero {
    grid-template-columns: 1fr;
  }

  .filters-bar {
    grid-template-columns: minmax(0, 1fr) repeat(2, minmax(0, 0.5fr));
  }

  .search-field {
    grid-column: 1 / -1;
  }

  .report-card {
    grid-template-columns: auto minmax(0, 1fr) auto;
  }

  .ai-panel {
    grid-column: 2 / 3;
    padding: 0.42rem 0 0;
    border-top: 1px solid var(--border-light);
    border-left: 0;
  }

  .card-chevron {
    grid-column: 3;
    grid-row: 1 / 3;
  }
}

@media (max-width: 700px) {
  .page-content {
    padding: 0.9rem;
  }

  .load-error {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .load-error .secondary-btn {
    grid-column: 1 / -1;
    justify-self: start;
  }

  .queue-toolbar {
    align-items: flex-start;
    flex-direction: column;
  }

  .result-summary {
    width: 100%;
    justify-content: space-between;
  }

  .pagination {
    align-items: stretch;
    flex-direction: column;
  }

  .page-controls {
    width: 100%;
    justify-content: center;
    flex-wrap: wrap;
  }
}

@media (max-width: 560px) {
  .page-content {
    padding: 0.75rem;
  }

  .reports-hero,
  .status-section,
  .queue-shell {
    padding: 0.68rem;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.42rem;
  }

  .stat-card {
    min-height: 3.4rem;
    padding: 0.48rem;
  }

  .stat-icon {
    width: 1.85rem;
    height: 1.85rem;
  }

  .stat-copy > span:first-child {
    font-size: 0.64rem;
    white-space: normal;
  }

  .stat-copy strong {
    font-size: 1.15rem;
  }

  .filters-bar {
    grid-template-columns: 1fr;
  }

  .search-field,
  .select-field,
  .clear-btn {
    grid-column: 1;
  }

  .report-card {
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
    gap: 0.5rem;
  }

  .severity-icon {
    width: 2.15rem;
    height: 2.15rem;
  }

  .report-card-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 0.28rem;
  }

  .description {
    -webkit-line-clamp: 1;
  }

  .report-meta {
    gap: 0.3rem 0.45rem;
  }

  .report-meta span:nth-child(3) {
    display: none;
  }

  .ai-panel {
    grid-column: 2;
    width: 100%;
  }

  .card-chevron {
    display: none;
  }

  .page-btn.number:nth-of-type(n + 5) {
    display: none;
  }
}

@media (max-width: 360px) {
  .page-content {
    padding: 0.62rem;
  }

  .stats-grid {
    gap: 0.34rem;
  }

  .stat-card {
    gap: 0.32rem;
    padding: 0.42rem;
  }

  .stat-icon {
    width: 1.7rem;
    height: 1.7rem;
  }

  .stat-copy > span:first-child {
    font-size: 0.58rem;
  }

  .stat-copy strong {
    font-size: 1.05rem;
  }

  .page-btn.number {
    display: none;
  }

  .prev-next {
    flex: 1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .reports-page *,
  .reports-page *::before,
  .reports-page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
