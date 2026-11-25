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
        :title="t('analytics.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="header-action"
            type="button"
            :disabled="!analytics || exporting"
            :title="t('analytics.exportExcel')"
            @click="exportExcel"
          >
            <FileSpreadsheet :size="16" />
            <span>{{ t("analytics.excel") }}</span>
          </button>
          <button
            class="header-action primary"
            type="button"
            :disabled="!analytics || exporting"
            :title="t('analytics.exportPdf')"
            @click="exportPdf('download')"
          >
            <LoaderCircle v-if="exporting" class="spinning" :size="16" />
            <FileText v-else :size="16" />
            <span>{{ t("analytics.pdf") }}</span>
          </button>
          <button
            class="header-action"
            type="button"
            :disabled="!analytics || exporting || loading"
            :title="t('analytics.printReport')"
            :aria-label="t('analytics.printReport')"
            @click="exportPdf('print')"
          >
            <Printer :size="16" />
            <span>{{ t("analytics.print") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="hero-card">
          <span class="hero-icon"><BarChart3 :size="22" /></span>
          <div class="hero-copy">
            <span class="eyebrow">{{ t("analytics.eyebrow") }}</span>
            <h1>{{ analytics?.scope?.label || t("analytics.authorizedScope") }}</h1>
            <p>{{ t("analytics.scopeHelp") }}</p>
          </div>
          <div class="hero-meta">
            <div>
              <span>{{ t("analytics.lastUpdated") }}</span>
              <strong>{{ formatDateTime(analytics?.generated_at) }}</strong>
            </div>
            <button
              class="icon-button"
              type="button"
              :disabled="loading"
              :title="t('analytics.refresh')"
              :aria-label="t('analytics.refresh')"
              @click="refresh"
            >
              <RefreshCw :size="16" :class="{ spinning: loading }" />
            </button>
          </div>
        </section>

        <form class="filter-card" @submit.prevent="applyFilters">
          <div class="filter-primary">
            <label>
              <span><CalendarDays :size="13" />{{ t("analytics.from") }}</span>
              <input v-model="filters.from" type="date" required />
            </label>
            <label>
              <span><CalendarDays :size="13" />{{ t("analytics.to") }}</span>
              <input v-model="filters.to" type="date" required />
            </label>
            <label>
              <span><Layers3 :size="13" />{{ t("analytics.groupBy") }}</span>
              <select v-model="filters.group_by">
                <option value="day">{{ t("analytics.day") }}</option>
                <option value="week">{{ t("analytics.week") }}</option>
                <option value="month">{{ t("analytics.month") }}</option>
              </select>
            </label>
            <button
              class="filter-toggle"
              type="button"
              :aria-expanded="advancedOpen"
              @click="advancedOpen = !advancedOpen"
            >
              <SlidersHorizontal :size="15" />
              <span>{{ t("analytics.moreFilters") }}</span>
              <b v-if="activeFilterCount">{{ activeFilterCount }}</b>
              <ChevronDown :size="14" :class="{ rotated: advancedOpen }" />
            </button>
            <button class="primary-button" type="submit" :disabled="loading">
              <RefreshCw :size="15" :class="{ spinning: loading }" />
              {{ t("analytics.apply") }}
            </button>
          </div>

          <div v-show="advancedOpen" class="filter-advanced">
            <label>
              <span><Building2 :size="13" />{{ t("analytics.station") }}</span>
              <select v-model="filters.station_id">
                <option value="">{{ t("analytics.allStations") }}</option>
                <option
                  v-for="station in options.stations"
                  :key="station.id"
                  :value="station.id"
                >
                  {{ station.name }}
                </option>
              </select>
            </label>
            <label>
              <span><MapPin :size="13" />{{ t("analytics.municipality") }}</span>
              <select v-model="filters.municipality">
                <option value="">{{ t("analytics.allMunicipalities") }}</option>
                <option
                  v-for="municipality in options.municipalities"
                  :key="municipality"
                  :value="municipality"
                >
                  {{ municipality }}
                </option>
              </select>
            </label>
            <label>
              <span><Siren :size="13" />{{ t("analytics.incidentStatus") }}</span>
              <select v-model="filters.incident_status">
                <option value="">{{ t("analytics.allStatuses") }}</option>
                <option
                  v-for="status in options.incident_statuses"
                  :key="status"
                  :value="status"
                >
                  {{ label(status) }}
                </option>
              </select>
            </label>
            <label>
              <span><FileCheck2 :size="13" />{{ t("analytics.reportDecision") }}</span>
              <select v-model="filters.report_status">
                <option value="">{{ t("analytics.allDecisions") }}</option>
                <option
                  v-for="status in options.report_statuses"
                  :key="status"
                  :value="status"
                >
                  {{ label(status) }}
                </option>
              </select>
            </label>
            <label>
              <span><AlertTriangle :size="13" />{{ t("analytics.severity") }}</span>
              <select v-model="filters.severity">
                <option value="">{{ t("analytics.allSeverities") }}</option>
                <option
                  v-for="severity in options.severities"
                  :key="severity"
                  :value="severity"
                >
                  {{ label(severity) }}
                </option>
              </select>
            </label>
            <div class="advanced-actions">
              <span v-if="hasUnappliedChanges" class="pending-note">
                <CircleAlert :size="13" />{{ t("analytics.unapplied") }}
              </span>
              <button class="ghost-button" type="button" :disabled="loading" @click="resetFilters">
                <RotateCcw :size="14" />{{ t("analytics.reset") }}
              </button>
            </div>
          </div>
        </form>

        <template v-if="loading && !analytics">
          <section class="summary-grid">
            <article v-for="n in 8" :key="n" class="summary-card skeleton-card">
              <i></i><div><i></i><i></i><i></i></div>
            </article>
          </section>
          <section class="chart-grid">
            <article v-for="n in 5" :key="n" class="chart-card skeleton-chart"></article>
          </section>
        </template>

        <template v-else-if="analytics">
          <section class="summary-grid" :aria-label="t('analytics.summaryAria')">
            <article v-for="card in summaryCards" :key="card.key" class="summary-card">
              <span class="summary-icon" :class="card.tone">
                <component :is="card.icon" :size="18" />
              </span>
              <div>
                <small>{{ card.label }}</small>
                <strong>{{ card.value }}</strong>
                <p>{{ card.detail }}</p>
              </div>
            </article>
          </section>

          <section class="section-heading">
            <div>
              <span class="section-mark"><TrendingUp :size="16" /></span>
              <div>
                <span class="eyebrow">{{ t("analytics.patternsEyebrow") }}</span>
                <h2>{{ t("analytics.patternsTitle") }}</h2>
              </div>
            </div>
            <p>{{ t("analytics.patternsHelp") }}</p>
          </section>

          <section class="chart-grid">
            <article class="chart-card trend-card">
              <header>
                <div>
                  <span>{{ t("analytics.activityTrend") }}</span>
                  <h3>{{ t("analytics.activityTrendTitle") }}</h3>
                </div>
                <TrendingUp :size="19" />
              </header>
              <AnalyticsChart
                ref="trendChart"
                :title="t('analytics.activityTrendTitle')"
                type="line"
                :labels="trendLabels"
                :datasets="trendDatasets"
                :height="300"
                :theme-key="theme"
                :reduced-motion="reducedMotion"
                :empty-text="t('analytics.noChartData')"
              />
            </article>

            <article class="chart-card">
              <header>
                <div>
                  <span>{{ t("analytics.lifecycle") }}</span>
                  <h3>{{ t("analytics.statusDistribution") }}</h3>
                </div>
                <Activity :size="19" />
              </header>
              <AnalyticsChart
                ref="statusChart"
                :title="t('analytics.statusDistribution')"
                type="doughnut"
                :labels="breakdownLabels('incident_status')"
                :datasets="singleDataset('incident_status')"
                :height="270"
                :theme-key="theme"
                :reduced-motion="reducedMotion"
                :empty-text="t('analytics.noChartData')"
              />
            </article>

            <article class="chart-card">
              <header>
                <div>
                  <span>{{ t("analytics.urgency") }}</span>
                  <h3>{{ t("analytics.severityDistribution") }}</h3>
                </div>
                <Flame :size="19" />
              </header>
              <AnalyticsChart
                ref="severityChart"
                :title="t('analytics.severityDistribution')"
                type="bar"
                :labels="breakdownLabels('severity')"
                :datasets="singleDataset('severity', severityColors)"
                :height="270"
                :theme-key="theme"
                :reduced-motion="reducedMotion"
                :empty-text="t('analytics.noChartData')"
              />
            </article>

            <article class="chart-card">
              <header>
                <div>
                  <span>{{ t("analytics.geography") }}</span>
                  <h3>{{ t("analytics.byMunicipality") }}</h3>
                </div>
                <MapPinned :size="19" />
              </header>
              <AnalyticsChart
                ref="municipalityChart"
                :title="t('analytics.byMunicipality')"
                type="bar"
                index-axis="y"
                :labels="breakdownLabels('municipality')"
                :datasets="singleDataset('municipality', ['#dc2626'])"
                :height="300"
                :theme-key="theme"
                :reduced-motion="reducedMotion"
                :empty-text="t('analytics.noChartData')"
              />
            </article>

            <article class="chart-card">
              <header>
                <div>
                  <span>{{ t("analytics.aiEvidence") }}</span>
                  <h3>{{ t("analytics.confidenceBands") }}</h3>
                </div>
                <BrainCircuit :size="19" />
              </header>
              <AnalyticsChart
                ref="aiChart"
                :title="t('analytics.confidenceBands')"
                type="doughnut"
                :labels="aiConfidenceLabels"
                :datasets="aiConfidenceDataset"
                :height="270"
                :theme-key="theme"
                :reduced-motion="reducedMotion"
                :empty-text="t('analytics.noChartData')"
              />
            </article>

            <article class="chart-card">
              <header>
                <div>
                  <span>{{ t("analytics.resourceDemand") }}</span>
                  <h3>{{ t("analytics.stationWorkload") }}</h3>
                </div>
                <Building2 :size="19" />
              </header>
              <AnalyticsChart
                ref="stationChart"
                :title="t('analytics.stationWorkload')"
                type="bar"
                index-axis="y"
                :labels="stationLabels"
                :datasets="stationWorkloadDataset"
                :height="300"
                :theme-key="theme"
                :reduced-motion="reducedMotion"
                :empty-text="t('analytics.noChartData')"
              />
            </article>
          </section>

          <section class="ai-panel">
            <header>
              <span class="section-mark red"><BrainCircuit :size="17" /></span>
              <div>
                <span class="eyebrow">{{ t("analytics.aiEyebrow") }}</span>
                <h2>{{ t("analytics.aiTitle") }}</h2>
              </div>
            </header>
            <div class="ai-metrics">
              <article v-for="metric in aiMetrics" :key="metric.key">
                <component :is="metric.icon" :size="17" />
                <div><span>{{ metric.label }}</span><strong>{{ metric.value }}</strong></div>
              </article>
            </div>
          </section>

          <section class="section-heading">
            <div>
              <span class="section-mark"><Building2 :size="16" /></span>
              <div>
                <span class="eyebrow">{{ t("analytics.readinessEyebrow") }}</span>
                <h2>{{ t("analytics.readinessTitle") }}</h2>
              </div>
            </div>
            <p>{{ t("analytics.readinessHelp") }}</p>
          </section>

          <section class="data-card station-data-card">
            <div class="desktop-table">
              <table>
                <thead>
                  <tr>
                    <th>{{ t("analytics.station") }}</th>
                    <th>{{ t("analytics.readiness") }}</th>
                    <th>{{ t("analytics.personnel") }}</th>
                    <th>{{ t("analytics.trucks") }}</th>
                    <th>{{ t("analytics.incidents") }}</th>
                    <th>{{ t("analytics.acceptance") }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="station in analytics.stations" :key="station.id">
                    <td><strong>{{ station.name }}</strong><small>{{ station.municipality_city }}</small></td>
                    <td><b class="status-pill" :class="station.readiness">{{ label(station.readiness) }}</b></td>
                    <td><strong>{{ station.available_personnel }} / {{ station.total_personnel }}</strong><small>{{ t("analytics.available") }}</small></td>
                    <td><strong>{{ station.available_trucks }} / {{ station.total_trucks }}</strong><small>{{ t("analytics.available") }}</small></td>
                    <td><strong>{{ station.incident_workload }}</strong><small>{{ t("analytics.activeCount", { count: station.active_incidents }) }}</small></td>
                    <td>{{ minutes(station.average_acceptance_minutes) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-if="analytics.stations.length" class="mobile-stations">
              <article v-for="station in analytics.stations" :key="`mobile-${station.id}`" class="station-card">
                <header>
                  <span class="station-icon"><Building2 :size="16" /></span>
                  <div><strong>{{ station.name }}</strong><span>{{ station.municipality_city }}</span></div>
                  <b class="status-pill" :class="station.readiness">{{ label(station.readiness) }}</b>
                </header>
                <div class="station-metrics">
                  <span><Users :size="13" /><b>{{ station.available_personnel }}/{{ station.total_personnel }}</b>{{ t("analytics.personnel") }}</span>
                  <span><Truck :size="13" /><b>{{ station.available_trucks }}/{{ station.total_trucks }}</b>{{ t("analytics.trucks") }}</span>
                  <span><Siren :size="13" /><b>{{ station.incident_workload }}</b>{{ t("analytics.incidents") }}</span>
                  <span><Clock3 :size="13" /><b>{{ minutes(station.average_acceptance_minutes) }}</b>{{ t("analytics.acceptance") }}</span>
                </div>
              </article>
            </div>

            <div v-if="!analytics.stations.length" class="empty-state compact-empty">
              <Building2 :size="26" />
              <strong>{{ t("analytics.noStations") }}</strong>
              <span>{{ t("analytics.noStationsHelp") }}</span>
            </div>
          </section>

          <section class="section-heading">
            <div>
              <span class="section-mark"><ClipboardList :size="16" /></span>
              <div>
                <span class="eyebrow">{{ t("analytics.incidentEyebrow") }}</span>
                <h2>{{ t("analytics.incidentTitle") }}</h2>
              </div>
            </div>
            <p>{{ t("analytics.incidentHelp", { count: analytics.incidents.length }) }}</p>
          </section>

          <section class="data-card incident-data-card">
            <div class="desktop-table">
              <table>
                <thead>
                  <tr>
                    <th>{{ t("analytics.incident") }}</th>
                    <th>{{ t("analytics.location") }}</th>
                    <th>{{ t("analytics.severity") }}</th>
                    <th>{{ t("analytics.status") }}</th>
                    <th>{{ t("analytics.station") }}</th>
                    <th>{{ t("analytics.verified") }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="incident in visibleIncidents" :key="incident.id">
                    <td><strong>{{ incident.incident_number || `#${incident.id}` }}</strong><small>{{ incident.title || label(incident.incident_type) }}</small></td>
                    <td><strong>{{ incident.barangay || t("common.notRecorded") }}</strong><small>{{ incident.municipality || t("common.notRecorded") }}</small></td>
                    <td><b class="severity-pill" :class="incident.severity">{{ label(incident.severity) }}</b></td>
                    <td><b class="status-pill" :class="incident.status">{{ label(incident.status) }}</b></td>
                    <td>{{ incident.station || t("analytics.unassigned") }}</td>
                    <td>{{ formatDateTime(incident.verified_at) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-if="visibleIncidents.length" class="mobile-incidents">
              <article v-for="incident in visibleIncidents" :key="`mobile-incident-${incident.id}`" class="incident-card">
                <header>
                  <span class="incident-icon" :class="`severity-${incident.severity}`"><Siren :size="16" /></span>
                  <div>
                    <strong>{{ incident.incident_number || `#${incident.id}` }}</strong>
                    <span>{{ incident.title || label(incident.incident_type) }}</span>
                  </div>
                  <b class="status-pill" :class="incident.status">{{ label(incident.status) }}</b>
                </header>
                <div class="incident-meta">
                  <span><MapPin :size="12" />{{ incident.barangay || t("common.notRecorded") }}, {{ incident.municipality || t("common.notRecorded") }}</span>
                  <span><Building2 :size="12" />{{ incident.station || t("analytics.unassigned") }}</span>
                  <span><Clock3 :size="12" />{{ formatDateTime(incident.verified_at) }}</span>
                  <b class="severity-pill" :class="incident.severity">{{ label(incident.severity) }}</b>
                </div>
              </article>
            </div>

            <div v-if="!analytics.incidents.length" class="empty-state compact-empty">
              <ArchiveX :size="26" />
              <strong>{{ t("analytics.noIncidents") }}</strong>
              <span>{{ t("analytics.noIncidentsHelp") }}</span>
            </div>

            <footer v-if="analytics.incidents.length > pageSize" class="pagination">
              <span>{{ t("analytics.pageOf", { page: incidentPage, pages: incidentPages }) }}</span>
              <div>
                <button class="page-button" type="button" :disabled="incidentPage === 1" @click="incidentPage--">
                  <ChevronLeft :size="14" />{{ t("analytics.previous") }}
                </button>
                <button class="page-button" type="button" :disabled="incidentPage === incidentPages" @click="incidentPage++">
                  {{ t("analytics.next") }}<ChevronRight :size="14" />
                </button>
              </div>
            </footer>
          </section>
        </template>

        <section v-else-if="!loading" class="empty-state page-empty">
          <BarChart3 :size="30" />
          <strong>{{ t("analytics.unavailableTitle") }}</strong>
          <span>{{ t("analytics.unavailableHelp") }}</span>
          <button class="primary-button" type="button" @click="refresh"><RefreshCw :size="14" />{{ t("analytics.retry") }}</button>
        </section>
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
import { computed, onMounted, reactive, ref } from "vue";
import {
  Activity,
  AlertTriangle,
  ArchiveX,
  BarChart3,
  BrainCircuit,
  Building2,
  CalendarDays,
  CheckCircle2,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  ClipboardList,
  Clock3,
  FileCheck2,
  FileSpreadsheet,
  FileText,
  Printer,
  Flame,
  Gauge,
  Layers3,
  LoaderCircle,
  MapPin,
  MapPinned,
  RefreshCw,
  RotateCcw,
  ScanSearch,
  Siren,
  SlidersHorizontal,
  Timer,
  TrendingUp,
  Truck,
  Users,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import AnalyticsChart from "../components/AnalyticsChart.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { fetchAnalytics } from "../services/analytics";
import { openPrintReport } from "../services/printReport";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "analytics.pageTitle": "BFP Analytics",
    "analytics.eyebrow": "Operational intelligence",
    "analytics.authorizedScope": "Authorized BFP scope",
    "analytics.scopeHelp": "Database-backed analytics restricted to your operational role, province, and assigned station.",
    "analytics.lastUpdated": "Last updated",
    "analytics.refresh": "Refresh analytics",
    "analytics.from": "From",
    "analytics.to": "To",
    "analytics.groupBy": "Group by",
    "analytics.day": "Day",
    "analytics.week": "Week",
    "analytics.month": "Month",
    "analytics.moreFilters": "More filters",
    "analytics.apply": "Apply",
    "analytics.station": "Station",
    "analytics.municipality": "Municipality / City",
    "analytics.allStations": "All authorized stations",
    "analytics.allMunicipalities": "All municipalities / cities",
    "analytics.incidentStatus": "Incident status",
    "analytics.reportDecision": "Report decision",
    "analytics.severity": "Severity",
    "analytics.allStatuses": "All statuses",
    "analytics.allDecisions": "All decisions",
    "analytics.allSeverities": "All severities",
    "analytics.unapplied": "Filters changed — apply to update analytics.",
    "analytics.reset": "Reset",
    "analytics.summaryAria": "Analytics summary",
    "analytics.reportsReceived": "Reports received",
    "analytics.awaitingDecision": "{count} awaiting decision",
    "analytics.verificationRate": "Verification rate",
    "analytics.verifiedCount": "{count} verified",
    "analytics.averageVerification": "Average verification",
    "analytics.submissionToDecision": "Submission to decision",
    "analytics.officialIncidents": "Official incidents",
    "analytics.activeCount": "{count} active",
    "analytics.averageDispatch": "Average dispatch",
    "analytics.verificationToAssignment": "Verification to assignment",
    "analytics.averageArrival": "Average arrival",
    "analytics.verificationToScene": "Verification to on-scene",
    "analytics.availablePersonnel": "Available personnel",
    "analytics.stationCount": "{count} station(s)",
    "analytics.availableTrucks": "Available trucks",
    "analytics.currentReadiness": "Current readiness",
    "analytics.patternsEyebrow": "Operational patterns",
    "analytics.patternsTitle": "Reports and incidents",
    "analytics.patternsHelp": "Charts reflect the currently applied database filters only.",
    "analytics.activityTrend": "Activity trend",
    "analytics.activityTrendTitle": "Reports, decisions, and official incidents",
    "analytics.lifecycle": "Incident lifecycle",
    "analytics.statusDistribution": "Status distribution",
    "analytics.urgency": "Operational urgency",
    "analytics.severityDistribution": "Severity distribution",
    "analytics.geography": "Geographic concentration",
    "analytics.byMunicipality": "Incidents by municipality",
    "analytics.aiEvidence": "AI advisory evidence",
    "analytics.confidenceBands": "Confidence bands",
    "analytics.resourceDemand": "Resource demand",
    "analytics.stationWorkload": "Station incident workload",
    "analytics.noChartData": "No data for the selected filters.",
    "analytics.aiEyebrow": "AI advisory analytics",
    "analytics.aiTitle": "Assessment performance",
    "analytics.aiAssessments": "Assessments",
    "analytics.completed": "Completed",
    "analytics.positiveEvidence": "Positive visual evidence",
    "analytics.averageConfidence": "Average confidence",
    "analytics.averageProcessing": "Average processing",
    "analytics.readinessEyebrow": "Readiness and workload",
    "analytics.readinessTitle": "Authorized fire stations",
    "analytics.readinessHelp": "Calculated from current personnel, trucks, resources, and filtered incidents.",
    "analytics.readiness": "Readiness",
    "analytics.personnel": "Personnel",
    "analytics.trucks": "Trucks",
    "analytics.incidents": "Incidents",
    "analytics.acceptance": "Acceptance",
    "analytics.available": "Available",
    "analytics.noStations": "No stations match the filters",
    "analytics.noStationsHelp": "Adjust the station or municipality filters and apply again.",
    "analytics.incidentEyebrow": "Incident register",
    "analytics.incidentTitle": "Filtered official incidents",
    "analytics.incidentHelp": "Showing up to {count} incident rows returned by the analytics endpoint.",
    "analytics.incident": "Incident",
    "analytics.location": "Location",
    "analytics.status": "Status",
    "analytics.verified": "Verified",
    "analytics.unassigned": "Unassigned",
    "analytics.noIncidents": "No incidents match the filters",
    "analytics.noIncidentsHelp": "Try another date range or clear one of the incident filters.",
    "analytics.pageOf": "Page {page} of {pages}",
    "analytics.previous": "Previous",
    "analytics.next": "Next",
    "analytics.excel": "Excel",
    "analytics.pdf": "PDF",
    "analytics.print": "Print",
    "analytics.printReport": "Print filtered analytics and incident register",
    "analytics.preparingPrint": "Preparing print report…",
    "analytics.printFailed": "Unable to print report",
    "analytics.exportExcel": "Export analytics to Excel",
    "analytics.exportPdf": "Export analytics to PDF",
    "analytics.invalidDateTitle": "Invalid date range",
    "analytics.invalidDateHelp": "The From date must be earlier than or equal to the To date.",
    "analytics.loadErrorTitle": "Analytics unavailable",
    "analytics.loadErrorHelp": "Unable to load analytics data.",
    "analytics.excelSuccess": "Excel export ready",
    "analytics.excelSuccessHelp": "The filtered analytics workbook was created and sent to the browser file-save flow.",
    "analytics.excelError": "Excel export failed",
    "analytics.pdfSuccess": "PDF downloaded",
    "analytics.pdfSuccessHelp": "The filtered analytics report and chart snapshots were created successfully.",
    "analytics.pdfError": "PDF export failed",
    "analytics.exportErrorHelp": "Unable to create the export.",
    "analytics.unavailableTitle": "Analytics are unavailable",
    "analytics.unavailableHelp": "The analytics response could not be loaded.",
    "analytics.retry": "Retry",
    "value.pending": "Pending",
    "value.under_review": "Under review",
    "value.needs_information": "Needs information",
    "value.verified": "Verified",
    "value.rejected": "Rejected",
    "value.duplicate": "Duplicate",
    "value.dispatching": "Dispatching",
    "value.assigned": "Assigned",
    "value.responding": "Responding",
    "value.on_scene": "On scene",
    "value.contained": "Contained",
    "value.resolved": "Resolved",
    "value.cancelled": "Cancelled",
    "value.low": "Low",
    "value.medium": "Medium",
    "value.high": "High",
    "value.critical": "Critical",
    "value.ready": "Ready",
    "value.limited": "Limited",
    "value.unavailable": "Unavailable",
    "value.offline": "Offline",
    "value.citizen": "Citizen",
    "value.guest": "Guest",
    "common.notRecorded": "Not recorded",
  },
  fil: {
    "analytics.pageTitle": "BFP Analytics",
    "analytics.eyebrow": "Operational intelligence",
    "analytics.authorizedScope": "Awtorisadong BFP scope",
    "analytics.scopeHelp": "Database-backed analytics na limitado ayon sa iyong operational role, probinsya, at nakatalagang estasyon.",
    "analytics.lastUpdated": "Huling update",
    "analytics.refresh": "I-refresh ang analytics",
    "analytics.from": "Mula",
    "analytics.to": "Hanggang",
    "analytics.groupBy": "I-group ayon sa",
    "analytics.day": "Araw",
    "analytics.week": "Linggo",
    "analytics.month": "Buwan",
    "analytics.moreFilters": "Ibang filters",
    "analytics.apply": "I-apply",
    "analytics.station": "Estasyon",
    "analytics.municipality": "Munisipyo / Lungsod",
    "analytics.allStations": "Lahat ng awtorisadong estasyon",
    "analytics.allMunicipalities": "Lahat ng munisipyo / lungsod",
    "analytics.incidentStatus": "Incident status",
    "analytics.reportDecision": "Desisyon sa report",
    "analytics.severity": "Severity",
    "analytics.allStatuses": "Lahat ng status",
    "analytics.allDecisions": "Lahat ng desisyon",
    "analytics.allSeverities": "Lahat ng severity",
    "analytics.unapplied": "May binagong filters — i-apply para ma-update ang analytics.",
    "analytics.reset": "I-reset",
    "analytics.summaryAria": "Buod ng analytics",
    "analytics.reportsReceived": "Natanggap na reports",
    "analytics.awaitingDecision": "{count} naghihintay ng desisyon",
    "analytics.verificationRate": "Verification rate",
    "analytics.verifiedCount": "{count} verified",
    "analytics.averageVerification": "Average verification",
    "analytics.submissionToDecision": "Mula submission hanggang decision",
    "analytics.officialIncidents": "Opisyal na incidents",
    "analytics.activeCount": "{count} aktibo",
    "analytics.averageDispatch": "Average dispatch",
    "analytics.verificationToAssignment": "Verification hanggang assignment",
    "analytics.averageArrival": "Average arrival",
    "analytics.verificationToScene": "Verification hanggang on-scene",
    "analytics.availablePersonnel": "Available na personnel",
    "analytics.stationCount": "{count} estasyon",
    "analytics.availableTrucks": "Available na trucks",
    "analytics.currentReadiness": "Kasalukuyang readiness",
    "analytics.patternsEyebrow": "Operational patterns",
    "analytics.patternsTitle": "Reports at incidents",
    "analytics.patternsHelp": "Ang charts ay mula lamang sa kasalukuyang applied database filters.",
    "analytics.activityTrend": "Activity trend",
    "analytics.activityTrendTitle": "Reports, decisions, at official incidents",
    "analytics.lifecycle": "Incident lifecycle",
    "analytics.statusDistribution": "Distribusyon ng status",
    "analytics.urgency": "Operational urgency",
    "analytics.severityDistribution": "Distribusyon ng severity",
    "analytics.geography": "Geographic concentration",
    "analytics.byMunicipality": "Incidents ayon sa munisipyo",
    "analytics.aiEvidence": "AI advisory evidence",
    "analytics.confidenceBands": "Confidence bands",
    "analytics.resourceDemand": "Resource demand",
    "analytics.stationWorkload": "Incident workload ng estasyon",
    "analytics.noChartData": "Walang data para sa napiling filters.",
    "analytics.aiEyebrow": "AI advisory analytics",
    "analytics.aiTitle": "Assessment performance",
    "analytics.aiAssessments": "Assessments",
    "analytics.completed": "Completed",
    "analytics.positiveEvidence": "Positive visual evidence",
    "analytics.averageConfidence": "Average confidence",
    "analytics.averageProcessing": "Average processing",
    "analytics.readinessEyebrow": "Readiness at workload",
    "analytics.readinessTitle": "Awtorisadong fire stations",
    "analytics.readinessHelp": "Kinakalkula mula sa kasalukuyang personnel, trucks, resources, at filtered incidents.",
    "analytics.readiness": "Readiness",
    "analytics.personnel": "Personnel",
    "analytics.trucks": "Trucks",
    "analytics.incidents": "Incidents",
    "analytics.acceptance": "Acceptance",
    "analytics.available": "Available",
    "analytics.noStations": "Walang estasyong tumutugma sa filters",
    "analytics.noStationsHelp": "Baguhin ang station o municipality filters at i-apply muli.",
    "analytics.incidentEyebrow": "Incident register",
    "analytics.incidentTitle": "Filtered official incidents",
    "analytics.incidentHelp": "Hanggang {count} incident rows ang ibinabalik ng analytics endpoint.",
    "analytics.incident": "Incident",
    "analytics.location": "Lokasyon",
    "analytics.status": "Status",
    "analytics.verified": "Na-verify",
    "analytics.unassigned": "Hindi nakatalaga",
    "analytics.noIncidents": "Walang incident na tumutugma sa filters",
    "analytics.noIncidentsHelp": "Subukan ang ibang date range o alisin ang isang incident filter.",
    "analytics.pageOf": "Page {page} ng {pages}",
    "analytics.previous": "Nakaraan",
    "analytics.next": "Susunod",
    "analytics.excel": "Excel",
    "analytics.pdf": "PDF",
    "analytics.print": "I-print",
    "analytics.printReport": "I-print ang filtered analytics at incident register",
    "analytics.preparingPrint": "Inihahanda ang print report…",
    "analytics.printFailed": "Hindi ma-print ang report",
    "analytics.exportExcel": "I-export ang analytics sa Excel",
    "analytics.exportPdf": "I-export ang analytics sa PDF",
    "analytics.invalidDateTitle": "Hindi wastong date range",
    "analytics.invalidDateHelp": "Ang Mula na petsa ay dapat mas maaga o kapareho ng Hanggang na petsa.",
    "analytics.loadErrorTitle": "Hindi available ang analytics",
    "analytics.loadErrorHelp": "Hindi ma-load ang analytics data.",
    "analytics.excelSuccess": "Handa na ang Excel export",
    "analytics.excelSuccessHelp": "Nagawa ang filtered analytics workbook at ipinadala sa browser file-save flow.",
    "analytics.excelError": "Hindi nagawa ang Excel export",
    "analytics.pdfSuccess": "Na-download ang PDF",
    "analytics.pdfSuccessHelp": "Matagumpay na nagawa ang filtered analytics report at chart snapshots.",
    "analytics.pdfError": "Hindi nagawa ang PDF export",
    "analytics.exportErrorHelp": "Hindi magawa ang export.",
    "analytics.unavailableTitle": "Hindi available ang analytics",
    "analytics.unavailableHelp": "Hindi ma-load ang analytics response.",
    "analytics.retry": "Subukan muli",
    "value.pending": "Pending",
    "value.under_review": "Under review",
    "value.needs_information": "Kailangan ng impormasyon",
    "value.verified": "Verified",
    "value.rejected": "Rejected",
    "value.duplicate": "Duplicate",
    "value.dispatching": "Dispatching",
    "value.assigned": "Naitalaga",
    "value.responding": "Responding",
    "value.on_scene": "Nasa scene",
    "value.contained": "Contained",
    "value.resolved": "Resolved",
    "value.cancelled": "Cancelled",
    "value.low": "Low",
    "value.medium": "Medium",
    "value.high": "High",
    "value.critical": "Critical",
    "value.ready": "Ready",
    "value.limited": "Limited",
    "value.unavailable": "Hindi available",
    "value.offline": "Offline",
    "value.citizen": "Citizen",
    "value.guest": "Guest",
    "common.notRecorded": "Walang naitala",
  },
};

const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);

const analytics = ref(null);
const loading = ref(false);
const exporting = ref(false);
const advancedOpen = ref(false);
const incidentPage = ref(1);
const pageSize = 20;
const appliedFilters = ref(null);
let loadRequestId = 0;

const notice = reactive({ open: false, variant: "info", title: "", message: "" });
const trendChart = ref(null);
const statusChart = ref(null);
const severityChart = ref(null);
const municipalityChart = ref(null);
const aiChart = ref(null);
const stationChart = ref(null);

function localDateString(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function initialFilters() {
  const to = new Date();
  const from = new Date();
  from.setDate(from.getDate() - 29);
  return {
    from: localDateString(from),
    to: localDateString(to),
    group_by: "day",
    station_id: "",
    municipality: "",
    incident_status: "",
    report_status: "",
    severity: "",
  };
}

const filters = reactive(initialFilters());
appliedFilters.value = { ...filters };

const options = computed(() => analytics.value?.filter_options ?? {
  stations: [], municipalities: [], incident_statuses: [], report_statuses: [], severities: [],
});

function normalizedFilters(source) {
  return Object.fromEntries(
    Object.entries(source).map(([key, value]) => [key, value ?? ""]),
  );
}

const hasUnappliedChanges = computed(() =>
  JSON.stringify(normalizedFilters(filters)) !== JSON.stringify(normalizedFilters(appliedFilters.value || {})),
);

const activeFilterCount = computed(() => [
  filters.station_id,
  filters.municipality,
  filters.incident_status,
  filters.report_status,
  filters.severity,
].filter(Boolean).length);

const palette = ["#dc2626", "#f97316", "#f59e0b", "#2563eb", "#7c3aed", "#0891b2", "#16a34a", "#64748b"];
const severityColors = ["#16a34a", "#f59e0b", "#f97316", "#dc2626"];

const trendLabels = computed(() => analytics.value?.trends?.map((row) => row.label) ?? []);
const trendDatasets = computed(() => [
  { label: t("analytics.reportsReceived"), data: analytics.value?.trends?.map((row) => row.reports) ?? [], borderColor: "#2563eb", backgroundColor: "rgba(37,99,235,.12)", tension: .28, fill: true, borderWidth: 2 },
  { label: label("verified"), data: analytics.value?.trends?.map((row) => row.verified) ?? [], borderColor: "#16a34a", backgroundColor: "rgba(22,163,74,.08)", tension: .28, borderWidth: 2 },
  { label: label("rejected"), data: analytics.value?.trends?.map((row) => row.rejected) ?? [], borderColor: "#f97316", backgroundColor: "rgba(249,115,22,.08)", tension: .28, borderWidth: 2 },
  { label: t("analytics.incidents"), data: analytics.value?.trends?.map((row) => row.incidents) ?? [], borderColor: "#dc2626", backgroundColor: "rgba(220,38,38,.08)", tension: .28, borderWidth: 2 },
]);

function rows(name) { return analytics.value?.breakdowns?.[name] ?? []; }
function breakdownLabels(name) { return rows(name).map((row) => label(row.label)); }
function singleDataset(name, colors = palette) {
  const values = rows(name);
  return [{ label: "Count", data: values.map((row) => row.count), backgroundColor: values.map((_, i) => colors[i % colors.length]), borderWidth: 0, borderRadius: name === "severity" ? 5 : 0 }];
}

const aiConfidenceLabels = computed(() => analytics.value?.ai?.confidence_bands?.map((row) => row.label) ?? []);
const aiConfidenceDataset = computed(() => [{ label: t("analytics.aiAssessments"), data: analytics.value?.ai?.confidence_bands?.map((row) => row.count) ?? [], backgroundColor: ["#64748b", "#f59e0b", "#dc2626"], borderWidth: 0 }]);
const stationLabels = computed(() => analytics.value?.stations?.map((station) => station.name) ?? []);
const stationWorkloadDataset = computed(() => [
  { label: t("analytics.incidents"), data: analytics.value?.stations?.map((station) => station.incident_workload) ?? [], backgroundColor: "#dc2626", borderRadius: 4 },
  { label: t("analytics.activeCount", { count: "" }).replace(/^\s+/, "").replace(/\s+active$/i, "Active"), data: analytics.value?.stations?.map((station) => station.active_incidents) ?? [], backgroundColor: "#f59e0b", borderRadius: 4 },
]);

const summaryCards = computed(() => {
  const value = analytics.value?.summary ?? {};
  return [
    { key: "reports", label: t("analytics.reportsReceived"), value: number(value.total_reports), detail: t("analytics.awaitingDecision", { count: number(value.pending_reports) }), icon: FileText, tone: "tone-blue" },
    { key: "verification", label: t("analytics.verificationRate"), value: percent(value.verification_rate), detail: t("analytics.verifiedCount", { count: number(value.verified_reports) }), icon: CheckCircle2, tone: "tone-green" },
    { key: "verification-time", label: t("analytics.averageVerification"), value: minutes(value.average_verification_minutes), detail: t("analytics.submissionToDecision"), icon: Clock3, tone: "tone-orange" },
    { key: "incidents", label: t("analytics.officialIncidents"), value: number(value.total_incidents), detail: t("analytics.activeCount", { count: number(value.active_incidents) }), icon: Siren, tone: "tone-red" },
    { key: "dispatch", label: t("analytics.averageDispatch"), value: minutes(value.average_dispatch_minutes), detail: t("analytics.verificationToAssignment"), icon: Timer, tone: "tone-purple" },
    { key: "arrival", label: t("analytics.averageArrival"), value: minutes(value.average_arrival_minutes), detail: t("analytics.verificationToScene"), icon: MapPin, tone: "tone-cyan" },
    { key: "personnel", label: t("analytics.availablePersonnel"), value: number(value.available_personnel), detail: t("analytics.stationCount", { count: number(value.stations_reporting) }), icon: Users, tone: "tone-green" },
    { key: "trucks", label: t("analytics.availableTrucks"), value: number(value.available_trucks), detail: t("analytics.currentReadiness"), icon: Truck, tone: "tone-red" },
  ];
});

const aiMetrics = computed(() => {
  const value = analytics.value?.ai?.summary ?? {};
  return [
    { key: "total", label: t("analytics.aiAssessments"), value: number(value.total), icon: BrainCircuit },
    { key: "completed", label: t("analytics.completed"), value: number(value.completed), icon: CheckCircle2 },
    { key: "positive", label: t("analytics.positiveEvidence"), value: number(value.positive_visual_evidence), icon: ScanSearch },
    { key: "confidence", label: t("analytics.averageConfidence"), value: percent(value.average_confidence), icon: Gauge },
    { key: "processing", label: t("analytics.averageProcessing"), value: `${number(value.average_processing_ms)} ms`, icon: Timer },
  ];
});

const incidentPages = computed(() => Math.max(1, Math.ceil((analytics.value?.incidents?.length ?? 0) / pageSize)));
const visibleIncidents = computed(() => analytics.value?.incidents?.slice((incidentPage.value - 1) * pageSize, incidentPage.value * pageSize) ?? []);

function paramsFrom(source) {
  return Object.fromEntries(Object.entries(source).filter(([, value]) => value !== "" && value !== null && value !== undefined));
}

async function load(source = appliedFilters.value) {
  const requestId = ++loadRequestId;
  loading.value = true;
  try {
    const requested = { ...source };
    const data = await fetchAnalytics(paramsFrom(requested));
    if (requestId !== loadRequestId) return;
    analytics.value = data;
    appliedFilters.value = { ...requested };
    incidentPage.value = 1;
  } catch (error) {
    if (requestId !== loadRequestId) return;
    notify("error", t("analytics.loadErrorTitle"), apiError(error, t("analytics.loadErrorHelp")));
  } finally {
    if (requestId === loadRequestId) loading.value = false;
  }
}

function applyFilters() {
  if (new Date(filters.from) > new Date(filters.to)) {
    notify("error", t("analytics.invalidDateTitle"), t("analytics.invalidDateHelp"));
    return;
  }
  load({ ...filters });
}

function resetFilters() {
  Object.assign(filters, initialFilters());
  load({ ...filters });
}

function refresh() { load({ ...(appliedFilters.value || filters) }); }
function notify(variant, title, message) { Object.assign(notice, { open: true, variant, title, message }); }
function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors) return Object.values(errors).flat()[0] || fallback;
  return error?.response?.data?.message || error?.message || fallback;
}

function label(value) {
  if (value === null || value === undefined || value === "") return t("common.notRecorded");
  const raw = String(value);
  const key = `value.${raw}`;
  const translated = t(key);
  if (translated !== key) return translated;
  return raw.replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function number(value) { return Number(value ?? 0).toLocaleString(locale.value); }
function percent(value) { return `${Number(value ?? 0).toLocaleString(locale.value, { maximumFractionDigits: 1 })}%`; }
function minutes(value) {
  const amount = Number(value ?? 0);
  return amount ? `${amount.toLocaleString(locale.value, { maximumFractionDigits: 1 })} min` : "—";
}
function formatDateTime(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  const datePart = new Intl.DateTimeFormat(locale.value, { year: "numeric", month: "long", day: "numeric" }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, { hour: "numeric", minute: "2-digit" }).format(date);
  return `${datePart}, ${timePart}`;
}
function filename(extension) {
  const source = appliedFilters.value || filters;
  return `BFP-Analytics_${source.from}_to_${source.to}.${extension}`;
}

function excelSheet(headers, rowsData, title = null) {
  const heading = (value) => ({ value, type: String, fontWeight: "bold", textColor: "#ffffff", backgroundColor: "#dc2626", wrap: true });
  const cell = (value) => ({ value: value ?? "", type: typeof value === "number" ? Number : String, wrap: true });
  const rows = [headers.map(heading), ...rowsData.map((row) => row.map(cell))];
  if (title) rows.unshift([{ value: title, type: String, fontWeight: "bold", fontSize: 16 }, ...Array.from({ length: Math.max(0, headers.length - 1) }, () => ({ value: "", type: String }))]);
  return rows;
}

async function exportExcel() {
  if (!analytics.value || exporting.value) return;
  exporting.value = true;
  try {
    const { default: writeXlsxFile } = await import("write-excel-file/browser");
    const source = appliedFilters.value || filters;
    const summary = excelSheet(["Metric", "Value"], [
      ["Scope", analytics.value.scope.label],
      ["Date range", `${source.from} to ${source.to}`],
      ["Generated", formatDateTime(analytics.value.generated_at)],
      ...summaryCards.value.map((card) => [card.label, card.value]),
      [t("analytics.aiAssessments"), analytics.value.ai.summary.total],
      [t("analytics.completed"), analytics.value.ai.summary.completed],
      [t("analytics.positiveEvidence"), analytics.value.ai.summary.positive_visual_evidence],
      [t("analytics.averageConfidence"), percent(analytics.value.ai.summary.average_confidence)],
    ], "BFP-Alert Analytics Report");
    const trends = excelSheet(["Period", "Reports", "Verified", "Rejected", "Incidents"], analytics.value.trends.map((row) => [row.label, row.reports, row.verified, row.rejected, row.incidents]));
    const incidents = excelSheet(["Incident No.", "Title", "Type", "Severity", "Priority", "Status", "Barangay", "Municipality", "Station", "Verified", "Assigned", "Responding", "On Scene", "Resolved"], analytics.value.incidents.map((row) => [row.incident_number, row.title, label(row.incident_type), label(row.severity), label(row.priority), label(row.status), row.barangay, row.municipality, row.station, formatDateTime(row.verified_at), formatDateTime(row.assigned_at), formatDateTime(row.responding_at), formatDateTime(row.on_scene_at), formatDateTime(row.resolved_at)]));
    const stations = excelSheet(["Station", "Municipality", "Readiness", "Personnel Available", "Personnel Total", "Trucks Available", "Trucks Total", "Resource Shortages", "Incident Workload", "Active Incidents", "Avg Acceptance Minutes"], analytics.value.stations.map((row) => [row.name, row.municipality_city, label(row.readiness), row.available_personnel, row.total_personnel, row.available_trucks, row.total_trucks, row.resource_shortages, row.incident_workload, row.active_incidents, row.average_acceptance_minutes]));
    const ai = excelSheet(["AI Metric", "Value"], [
      ["Total", analytics.value.ai.summary.total], ["Completed", analytics.value.ai.summary.completed], ["Pending", analytics.value.ai.summary.pending], ["Failed", analytics.value.ai.summary.failed], ["Positive visual evidence", analytics.value.ai.summary.positive_visual_evidence], ["Average confidence (%)", analytics.value.ai.summary.average_confidence], ["Average processing (ms)", analytics.value.ai.summary.average_processing_ms],
    ]);

    await writeXlsxFile([
      { data: summary, sheet: "Summary" },
      { data: trends, sheet: "Trends" },
      { data: incidents, sheet: "Incidents", orientation: "landscape" },
      { data: stations, sheet: "Stations", orientation: "landscape" },
      { data: ai, sheet: "AI Analytics" },
    ]).toFile(filename("xlsx"));
    notify("success", t("analytics.excelSuccess"), t("analytics.excelSuccessHelp"));
  } catch (error) {
    notify("error", t("analytics.excelError"), apiError(error, t("analytics.exportErrorHelp")));
  } finally {
    exporting.value = false;
  }
}

async function exportPdf(mode = "download") {
  if (!analytics.value || exporting.value || loading.value) return;
  let printReport = null;
  exporting.value = true;
  try {
    if (mode === "print") {
      printReport = openPrintReport({
        title: "BFP-Alert Analytics Report",
        preparing: t("analytics.preparingPrint"),
        printLabel: t("analytics.print"),
      });
    }
    const [{ jsPDF }, autoTableModule] = await Promise.all([import("jspdf"), import("jspdf-autotable")]);
    const tablePlugin = autoTableModule.default || autoTableModule.autoTable;
    if (typeof tablePlugin !== "function") throw new Error("PDF table plugin could not be loaded.");
    const autoTable = (doc, options) => {
      if (printReport) printReport.table(options);
      tablePlugin(doc, options);
    };

    const source = appliedFilters.value || filters;
    printReport?.text(`${analytics.value.scope.label} · ${source.from} to ${source.to}`);
    printReport?.text(`Generated: ${formatDateTime(analytics.value.generated_at)}`);
    printReport?.text(Object.entries(source).filter(([key, value]) => value != null && value !== "" && !["from","to"].includes(key)).map(([key,value]) => `${label(key)}: ${value}`).join(" · "));
    printReport?.heading("Analytics summary");
    const doc = new jsPDF({ unit: "mm", format: "a4" });
    doc.setProperties({ title: "BFP-Alert Analytics Report", author: "BFP-Alert" });
    doc.setFillColor(220, 38, 38);
    doc.rect(0, 0, 210, 32, "F");
    doc.setTextColor(255);
    doc.setFontSize(19);
    doc.text("BFP-Alert Analytics Report", 14, 17);
    doc.setFontSize(9);
    doc.text(`${analytics.value.scope.label} · ${source.from} to ${source.to}`, 14, 24);
    doc.setTextColor(31);
    doc.setFontSize(10);
    doc.text(`Generated: ${formatDateTime(analytics.value.generated_at)}`, 14, 42);

    autoTable(doc, {
      startY: 48,
      head: [["Metric", "Value", "Operational note"]],
      body: summaryCards.value.map((card) => [card.label, card.value, card.detail]),
      theme: "grid",
      styles: { fontSize: 8 },
      headStyles: { fillColor: [220, 38, 38] },
    });

    printReport?.heading("AI analytics");
    autoTable(doc, {
      startY: doc.lastAutoTable.finalY + 8,
      head: [["AI metric", "Value"]],
      body: [["Assessments", analytics.value.ai.summary.total], ["Completed", analytics.value.ai.summary.completed], ["Positive visual evidence", analytics.value.ai.summary.positive_visual_evidence], ["Average confidence", percent(analytics.value.ai.summary.average_confidence)]],
      theme: "striped",
      styles: { fontSize: 8 },
      headStyles: { fillColor: [220, 38, 38] },
    });

    const charts = [[trendChart, t("analytics.activityTrendTitle")], [statusChart, t("analytics.statusDistribution")], [severityChart, t("analytics.severityDistribution")], [municipalityChart, t("analytics.byMunicipality")], [aiChart, t("analytics.confidenceBands")], [stationChart, t("analytics.stationWorkload")]];
    charts.forEach(([chartRef, title], index) => {
      if (index % 2 === 0) doc.addPage("a4", "landscape");
      const y = index % 2 === 0 ? 18 : 112;
      doc.setTextColor(31);
      doc.setFontSize(12);
      doc.text(String(title), 14, y);
      const image = chartRef.value?.image?.();
      printReport?.heading(title);
      if (image) printReport?.chart(image, title);
      else printReport?.text("Chart snapshot unavailable.");
      if (image) doc.addImage(image, "PNG", 14, y + 5, 269, 82, undefined, "FAST");
    });

    doc.addPage("a4", "landscape");
    doc.setFontSize(15);
    doc.text("Station readiness and workload", 14, 15);
    printReport?.heading("Station readiness and workload");
    autoTable(doc, {
      startY: 21,
      head: [["Station", "Municipality", "Readiness", "Personnel", "Trucks", "Workload", "Active", "Acceptance"]],
      body: analytics.value.stations.map((row) => [row.name, row.municipality_city, label(row.readiness), `${row.available_personnel}/${row.total_personnel}`, `${row.available_trucks}/${row.total_trucks}`, row.incident_workload, row.active_incidents, minutes(row.average_acceptance_minutes)]),
      styles: { fontSize: 8 },
      headStyles: { fillColor: [220, 38, 38] },
    });

    doc.addPage("a4", "landscape");
    doc.setFontSize(15);
    doc.text("Filtered incident register", 14, 15);
    printReport?.heading("Filtered incident register");
    printReport?.text(`${analytics.value.incidents.length} incident entries in the analytics dataset.`);
    autoTable(doc, {
      startY: 21,
      head: [["Incident", "Title", "Location", "Severity", "Status", "Station", "Verified"]],
      body: analytics.value.incidents.map((row) => [row.incident_number || `#${row.id}`, row.title || label(row.incident_type), `${row.barangay || "—"}, ${row.municipality || "—"}`, label(row.severity), label(row.status), row.station || "Unassigned", formatDateTime(row.verified_at)]),
      styles: { fontSize: 7.5 },
      headStyles: { fillColor: [220, 38, 38] },
    });

    const pages = doc.getNumberOfPages();
    for (let page = 1; page <= pages; page++) {
      doc.setPage(page);
      doc.setFontSize(7);
      doc.setTextColor(100);
      doc.text(`BFP-Alert · Advisory analytics · Page ${page} of ${pages}`, 14, doc.internal.pageSize.height - 7);
    }
    if (printReport) {
      await printReport.finish();
      return;
    }
    doc.save(filename("pdf"));
    notify("success", t("analytics.pdfSuccess"), t("analytics.pdfSuccessHelp"));
  } catch (error) {
    printReport?.close();
    notify("error", t(mode === "print" ? "analytics.printFailed" : "analytics.pdfError"), apiError(error, t("analytics.exportErrorHelp")));
  } finally {
    exporting.value = false;
  }
}

onMounted(() => load({ ...filters }));
</script>

<style scoped>
.page { width:100%; min-width:0; min-height:100%; overflow-x:clip; background:var(--bg-primary); color:var(--text-primary); font-size:var(--bfp-font-body); }
.content { box-sizing:border-box; width:min(1480px,100%); max-width:100%; margin:0 auto; padding:1rem clamp(.78rem,2vw,1.3rem) 1.7rem; }
.hero-card,.filter-card,.summary-card,.chart-card,.ai-panel,.data-card { box-sizing:border-box; min-width:0; border:1px solid var(--border-light); background:var(--bg-secondary); box-shadow:var(--shadow-sm); }
.hero-card { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:.65rem; align-items:center; padding:.7rem; border-radius:.78rem; }
.hero-icon,.summary-icon,.section-mark,.station-icon,.incident-icon { display:grid; place-items:center; flex-shrink:0; }
.hero-icon { width:2.55rem; height:2.55rem; border-radius:.65rem; background:rgba(220,38,38,.08); color:#dc2626; }
.hero-copy { min-width:0; }
.eyebrow { display:block; color:#dc2626; font-size:var(--bfp-font-small); font-weight:850; letter-spacing:.055em; text-transform:uppercase; }
.hero-copy h1 { overflow:hidden; margin:.03rem 0 0; font-size:var(--bfp-font-subtitle); line-height:1.2; text-overflow:ellipsis; white-space:nowrap; }
.hero-copy p,.section-heading p { margin:.1rem 0 0; color:var(--text-secondary); font-size:var(--bfp-font-meta); line-height:1.4; }
.hero-meta { display:flex; min-width:190px; align-items:center; gap:.42rem; padding:.42rem .48rem; border:1px solid var(--border-light); border-radius:.55rem; background:var(--bg-primary); }
.hero-meta > div { min-width:0; flex:1; }
.hero-meta span,.hero-meta strong { display:block; }
.hero-meta span { color:var(--text-tertiary); font-size:.55rem; }
.hero-meta strong { overflow:hidden; margin-top:.04rem; font-size:.58rem; text-overflow:ellipsis; white-space:nowrap; }
.header-action,.primary-button,.ghost-button,.filter-toggle,.icon-button,.page-button { display:inline-flex; min-height:2.15rem; align-items:center; justify-content:center; gap:.3rem; box-sizing:border-box; padding:.38rem .56rem; border:1px solid var(--border-light); border-radius:.52rem; background:var(--bg-secondary); color:var(--text-primary); font:inherit; font-size:var(--bfp-font-label); font-weight:780; cursor:pointer; }
.header-action.primary,.primary-button { border-color:#dc2626; background:#dc2626; color:#fff; }
.header-action:hover:not(:disabled),.ghost-button:hover:not(:disabled),.filter-toggle:hover:not(:disabled),.icon-button:hover:not(:disabled),.page-button:hover:not(:disabled) { border-color:rgba(220,38,38,.28); color:#dc2626; }
.header-action.primary:hover:not(:disabled),.primary-button:hover:not(:disabled) { border-color:#dc2626; background:#dc2626; color:#fff; }
.header-action:disabled,.primary-button:disabled,.ghost-button:disabled,.icon-button:disabled,.page-button:disabled { opacity:.48; cursor:not-allowed; }
.icon-button { width:2rem; min-width:2rem; padding:0; }
.filter-card { margin-top:.58rem; padding:.46rem; border-radius:.68rem; }
.filter-primary { display:grid; grid-template-columns:minmax(135px,.55fr) minmax(135px,.55fr) minmax(125px,.45fr) auto auto; gap:.38rem; align-items:end; }
.filter-card label { display:grid; min-width:0; gap:.18rem; }
.filter-card label > span { display:flex; align-items:center; gap:.18rem; color:var(--text-secondary); font-size:.57rem; font-weight:760; }
.filter-card input,.filter-card select { box-sizing:border-box; width:100%; min-width:0; min-height:2.1rem; padding:.4rem .44rem; border:1px solid var(--border-light); border-radius:.46rem; outline:0; background:var(--bg-primary); color:var(--text-primary); font:inherit; font-size:var(--bfp-font-meta); }
.filter-card input:focus,.filter-card select:focus { border-color:rgba(220,38,38,.4); box-shadow:0 0 0 3px rgba(220,38,38,.05); }
.filter-toggle { white-space:nowrap; }
.filter-toggle b { display:grid; min-width:1.2rem; height:1.2rem; place-items:center; padding:0 .18rem; border-radius:999px; background:#dc2626; color:#fff; font-size:.52rem; }
.rotated { transform:rotate(180deg); }
.filter-advanced { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)) minmax(200px,auto); gap:.38rem; align-items:end; margin-top:.42rem; padding-top:.42rem; border-top:1px solid var(--border-light); }
.advanced-actions { display:flex; min-width:0; align-items:center; justify-content:flex-end; gap:.35rem; }
.pending-note { display:flex; min-width:0; align-items:center; gap:.18rem; color:#d97706; font-size:.54rem; }
.filter-card select option { background:#fff; color:#111827; }
:global(html[data-theme="dark"]) .filter-card select { color-scheme:dark; }
:global(html[data-theme="dark"]) .filter-card select option { background:#0b0b0b; color:#fff; }
.summary-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.43rem; margin-top:.58rem; }
.summary-card { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.4rem; align-items:center; padding:.48rem; border-radius:.62rem; }
.summary-icon { width:2rem; height:2rem; border-radius:.52rem; }
.summary-card small,.summary-card strong,.summary-card p { display:block; margin:0; }
.summary-card small { color:var(--text-tertiary); font-size:.56rem; font-weight:760; }
.summary-card strong { margin-top:.03rem; font-size:var(--bfp-font-stat); line-height:1; }
.summary-card p { overflow:hidden; margin-top:.05rem; color:var(--text-tertiary); font-size:.54rem; text-overflow:ellipsis; white-space:nowrap; }
.tone-red { background:rgba(220,38,38,.08); color:#dc2626; }.tone-blue { background:rgba(37,99,235,.08); color:#2563eb; }.tone-green { background:rgba(22,163,74,.08); color:#16a34a; }.tone-orange { background:rgba(234,88,12,.08); color:#ea580c; }.tone-purple { background:rgba(124,58,237,.08); color:#7c3aed; }.tone-cyan { background:rgba(8,145,178,.08); color:#0891b2; }
.section-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:.7rem; margin:1rem 0 .44rem; }
.section-heading > div { display:flex; min-width:0; align-items:center; gap:.38rem; }
.section-mark { width:2rem; height:2rem; border-radius:.52rem; background:rgba(220,38,38,.08); color:#dc2626; }
.section-mark.red { background:#dc2626; color:#fff; }
.section-heading h2,.ai-panel h2 { margin:.02rem 0 0; font-size:var(--bfp-font-section); }
.section-heading p { max-width:560px; text-align:right; }
.chart-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.48rem; }
.chart-card { overflow:hidden; border-radius:.72rem; }
.trend-card { grid-column:1/-1; }
.chart-card header { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.53rem .6rem; border-bottom:1px solid var(--border-light); background:linear-gradient(180deg,rgba(220,38,38,.035),transparent); color:#dc2626; }
.chart-card header > div { min-width:0; }
.chart-card header span,.chart-card header h3 { display:block; margin:0; }
.chart-card header span { color:var(--text-tertiary); font-size:.52rem; font-weight:760; text-transform:uppercase; }
.chart-card header h3 { overflow:hidden; margin-top:.03rem; color:var(--text-primary); font-size:var(--bfp-font-meta); text-overflow:ellipsis; white-space:nowrap; }
.chart-card :deep(.chart-shell) { padding:.42rem; box-sizing:border-box; }
.ai-panel { margin-top:.58rem; padding:.56rem; border-radius:.7rem; }
.ai-panel > header { display:flex; align-items:center; gap:.38rem; margin-bottom:.45rem; }
.ai-metrics { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.36rem; }
.ai-metrics article { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.3rem; align-items:center; padding:.42rem; border:1px solid var(--border-light); border-radius:.5rem; background:var(--bg-primary); color:#dc2626; }
.ai-metrics span,.ai-metrics strong { display:block; }
.ai-metrics span { color:var(--text-tertiary); font-size:.53rem; }
.ai-metrics strong { margin-top:.03rem; color:var(--text-primary); font-size:.67rem; }
.data-card { overflow:hidden; border-radius:.72rem; }
.desktop-table { width:100%; overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th,td { padding:.58rem .62rem; border-bottom:1px solid var(--border-light); text-align:left; vertical-align:middle; }
th { color:var(--text-tertiary); font-size:.57rem; font-weight:820; letter-spacing:.035em; text-transform:uppercase; }
td { font-size:var(--bfp-font-small); }
td strong,td small { display:block; }td small { margin-top:.03rem; color:var(--text-tertiary); font-size:.53rem; }
.status-pill,.severity-pill { display:inline-flex; min-height:1.25rem; align-items:center; padding:.08rem .3rem; border-radius:999px; background:rgba(100,116,139,.1); color:var(--text-primary); font-size:.51rem; font-weight:820; white-space:nowrap; }
.status-pill.ready,.status-pill.resolved,.status-pill.verified { background:rgba(22,163,74,.09); color:#15803d; }.status-pill.limited,.status-pill.dispatching,.status-pill.assigned,.status-pill.responding,.status-pill.on_scene,.status-pill.contained { background:rgba(245,158,11,.1); color:#b45309; }.status-pill.unavailable,.status-pill.offline,.status-pill.cancelled,.status-pill.rejected { background:rgba(220,38,38,.09); color:#dc2626; }
.severity-pill.low { background:rgba(22,163,74,.09); color:#15803d; }.severity-pill.medium { background:rgba(245,158,11,.1); color:#b45309; }.severity-pill.high,.severity-pill.critical { background:rgba(220,38,38,.09); color:#dc2626; }
.mobile-stations,.mobile-incidents { display:none; }
.pagination { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.48rem .58rem; border-top:1px solid var(--border-light); color:var(--text-secondary); font-size:.55rem; }
.pagination > div { display:flex; gap:.3rem; }
.page-button { min-height:1.9rem; padding:.28rem .38rem; font-size:.54rem; }
.empty-state { display:grid; place-items:center; align-content:center; padding:1rem; color:var(--text-tertiary); text-align:center; }
.empty-state strong { margin-top:.3rem; color:var(--text-primary); font-size:var(--bfp-font-meta); }.empty-state span { max-width:480px; margin-top:.08rem; font-size:var(--bfp-font-small); }.compact-empty { min-height:180px; }.page-empty { min-height:55vh; }.page-empty .primary-button { margin-top:.45rem; }
.skeleton-card i,.skeleton-chart { position:relative; overflow:hidden; background:var(--bg-tertiary); }.skeleton-card > i { width:2rem; height:2rem; border-radius:.52rem; }.skeleton-card > div { display:grid; gap:.22rem; }.skeleton-card > div i { display:block; height:.42rem; border-radius:.28rem; }.skeleton-card > div i:nth-child(1){width:58%;}.skeleton-card > div i:nth-child(2){width:34%;height:.75rem;}.skeleton-card > div i:nth-child(3){width:72%;}.skeleton-chart { min-height:290px; border-radius:.72rem; }
.skeleton-card i::after,.skeleton-chart::after { content:""; position:absolute; inset:0; transform:translateX(-100%); background:linear-gradient(90deg,transparent,rgba(148,163,184,.18),transparent); animation:shimmer 1.15s infinite; }
.spinning { animation:spin .8s linear infinite; }
.compact-ui .content { padding-top:.7rem; }.compact-ui .filter-card,.compact-ui .summary-card,.compact-ui th,.compact-ui td { padding-top:.38rem; padding-bottom:.38rem; }.compact-ui .summary-grid,.compact-ui .filter-card,.compact-ui .ai-panel { margin-top:.4rem; }.compact-ui .section-heading { margin-top:.72rem; }
.reduce-motion-ui *, .reduce-motion-ui *::before, .reduce-motion-ui *::after { scroll-behavior:auto !important; animation-duration:.001ms !important; animation-iteration-count:1 !important; transition-duration:.001ms !important; }
@keyframes shimmer { to { transform:translateX(100%); } } @keyframes spin { to { transform:rotate(360deg); } }
@media (max-width:1120px) { .filter-advanced { grid-template-columns:repeat(3,minmax(0,1fr)); }.advanced-actions { grid-column:span 1; }.summary-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }.ai-metrics { grid-template-columns:repeat(3,minmax(0,1fr)); } }
@media (max-width:820px) { .hero-card { grid-template-columns:auto minmax(0,1fr); }.hero-meta { grid-column:1/-1; min-width:0; }.filter-primary { grid-template-columns:repeat(2,minmax(0,1fr)); }.filter-primary .filter-toggle,.filter-primary .primary-button { width:100%; }.filter-advanced { grid-template-columns:repeat(2,minmax(0,1fr)); }.advanced-actions { grid-column:1/-1; justify-content:space-between; }.chart-grid { grid-template-columns:1fr; }.trend-card { grid-column:auto; }.section-heading { align-items:flex-start; flex-direction:column; }.section-heading p { margin-left:2.38rem; text-align:left; }.ai-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); }.desktop-table { display:none; }.mobile-stations,.mobile-incidents { display:grid; gap:.34rem; padding:.4rem; }.station-card,.incident-card { display:grid; gap:.38rem; min-width:0; padding:.46rem; border:1px solid var(--border-light); border-radius:.56rem; background:var(--bg-primary); }.station-card header,.incident-card header { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:.34rem; align-items:center; }.station-icon,.incident-icon { width:1.95rem; height:1.95rem; border-radius:.5rem; background:rgba(220,38,38,.08); color:#dc2626; }.station-card header > div,.incident-card header > div { min-width:0; }.station-card header strong,.station-card header span,.incident-card header strong,.incident-card header span { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }.station-card header strong,.incident-card header strong { font-size:var(--bfp-font-small); }.station-card header span,.incident-card header span { margin-top:.03rem; color:var(--text-tertiary); font-size:.53rem; }.station-metrics { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.24rem; }.station-metrics span { display:flex; min-width:0; align-items:center; gap:.17rem; padding:.26rem .3rem; border-radius:.4rem; background:var(--bg-secondary); color:var(--text-secondary); font-size:.51rem; }.station-metrics b { color:var(--text-primary); }.incident-meta { display:flex; flex-wrap:wrap; gap:.22rem; padding-top:.32rem; border-top:1px solid var(--border-light); }.incident-meta > span { display:inline-flex; align-items:center; gap:.14rem; color:var(--text-secondary); font-size:.51rem; }.incident-meta .severity-pill { margin-left:auto; }.incident-icon.severity-medium { background:rgba(245,158,11,.1); color:#b45309; }.incident-icon.severity-high,.incident-icon.severity-critical { background:rgba(220,38,38,.09); color:#dc2626; }.incident-icon.severity-low { background:rgba(22,163,74,.09); color:#15803d; } }
@media (max-width:560px) { .header-action { width:36px; min-width:36px; height:36px; min-height:36px; padding:0; }.header-action span { display:none; }.content { padding:.55rem; }.hero-card { padding:.52rem; }.hero-copy p { display:none; }.filter-card { margin-top:.42rem; padding:.36rem; }.filter-primary,.filter-advanced { grid-template-columns:1fr; }.summary-grid { gap:.32rem; margin-top:.42rem; }.summary-card { padding:.38rem; }.summary-icon { width:1.82rem; height:1.82rem; }.summary-card strong { font-size:1.05rem; }.summary-card p { white-space:normal; }.section-heading { margin:.72rem 0 .36rem; }.section-heading p { display:none; }.chart-card header { padding:.46rem .5rem; }.chart-card :deep(.chart-shell) { min-height:220px; }.ai-panel { margin-top:.42rem; padding:.42rem; }.ai-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.28rem; }.ai-metrics article { padding:.34rem; }.pagination { align-items:flex-start; flex-direction:column; }.pagination > div { width:100%; justify-content:space-between; }.page-button { flex:1; }.pending-note { white-space:normal; } }
@media (max-width:380px) { .summary-grid { grid-template-columns:1fr; }.ai-metrics { grid-template-columns:1fr; }.station-metrics { grid-template-columns:1fr; } }
@media (prefers-reduced-motion:reduce) { .page *, .page *::before, .page *::after { animation-duration:.001ms !important; transition-duration:.001ms !important; } }
</style>
