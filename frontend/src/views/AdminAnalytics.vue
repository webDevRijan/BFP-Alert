<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="analytics-page">
      <PageHeaderBar
        title="BFP Analytics"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn" type="button" :disabled="!analytics || exporting" @click="exportExcel">
            <FileSpreadsheet :size="17" /> Excel
          </button>
          <button class="action-btn primary" type="button" :disabled="!analytics || exporting" @click="exportPdf">
            <FileText :size="17" /> PDF
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="scope-bar">
          <div><ShieldCheck :size="18" /><span><strong>{{ analytics?.scope?.label || "Authorized BFP scope" }}</strong><small>Role-scoped operational analytics · read-only</small></span></div>
          <span v-if="analytics" class="generated">Updated {{ formatDateTime(analytics.generated_at) }}</span>
        </section>

        <form class="filters" @submit.prevent="applyFilters">
          <label>From<input v-model="filters.from" type="date" required /></label>
          <label>To<input v-model="filters.to" type="date" required /></label>
          <label>Group by<select v-model="filters.group_by"><option value="day">Day</option><option value="week">Week</option><option value="month">Month</option></select></label>
          <label>Station<select v-model="filters.station_id"><option value="">All authorized stations</option><option v-for="station in options.stations" :key="station.id" :value="station.id">{{ station.name }}</option></select></label>
          <label>Municipality<select v-model="filters.municipality"><option value="">All municipalities</option><option v-for="municipality in options.municipalities" :key="municipality" :value="municipality">{{ municipality }}</option></select></label>
          <label>Incident status<select v-model="filters.incident_status"><option value="">All statuses</option><option v-for="status in options.incident_statuses" :key="status" :value="status">{{ label(status) }}</option></select></label>
          <label>Report decision<select v-model="filters.report_status"><option value="">All decisions</option><option v-for="status in options.report_statuses" :key="status" :value="status">{{ label(status) }}</option></select></label>
          <label>Severity<select v-model="filters.severity"><option value="">All severities</option><option v-for="severity in options.severities" :key="severity" :value="severity">{{ label(severity) }}</option></select></label>
          <div class="filter-actions"><button class="action-btn" type="button" :disabled="loading" @click="resetFilters"><RotateCcw :size="16" />Reset</button><button class="action-btn primary" type="submit" :disabled="loading"><RefreshCw :size="16" :class="{ spin: loading }" />Apply</button></div>
        </form>

        <template v-if="loading && !analytics">
          <section class="summary-grid"><article v-for="n in 8" :key="n" class="summary-card skeleton"><i></i><i></i><i></i></article></section>
          <section class="chart-grid"><article v-for="n in 4" :key="n" class="chart-card skeleton-chart"></article></section>
        </template>

        <template v-else-if="analytics">
          <section class="summary-grid">
            <article v-for="card in summaryCards" :key="card.label" class="summary-card">
              <span :class="card.tone"><component :is="card.icon" :size="19" /></span>
              <div><small>{{ card.label }}</small><strong>{{ card.value }}</strong><p>{{ card.detail }}</p></div>
            </article>
          </section>

          <section class="section-heading"><div><span>Operational patterns</span><h2>Reports and incidents</h2></div><p>All graphs use the filters above and contain database records only.</p></section>
          <section class="chart-grid">
            <article class="chart-card wide"><header><div><span>Activity trend</span><h3>Reports, decisions, and official incidents</h3></div><TrendingUp :size="20" /></header><AnalyticsChart ref="trendChart" title="Activity trend" type="line" :labels="trendLabels" :datasets="trendDatasets" :height="320" /></article>
            <article class="chart-card"><header><div><span>Incident lifecycle</span><h3>Status distribution</h3></div><Activity :size="20" /></header><AnalyticsChart ref="statusChart" title="Incident status distribution" type="doughnut" :labels="breakdownLabels('incident_status')" :datasets="singleDataset('incident_status')" /></article>
            <article class="chart-card"><header><div><span>Operational urgency</span><h3>Severity distribution</h3></div><Flame :size="20" /></header><AnalyticsChart ref="severityChart" title="Incident severity distribution" type="bar" :labels="breakdownLabels('severity')" :datasets="singleDataset('severity', severityColors)" /></article>
            <article class="chart-card"><header><div><span>Geographic concentration</span><h3>Incidents by municipality</h3></div><MapPin :size="20" /></header><AnalyticsChart ref="municipalityChart" title="Incidents by municipality" type="bar" index-axis="y" :labels="breakdownLabels('municipality')" :datasets="singleDataset('municipality', ['#dc2626'])" /></article>
            <article class="chart-card"><header><div><span>AI advisory evidence</span><h3>Confidence bands</h3></div><BrainCircuit :size="20" /></header><AnalyticsChart ref="aiChart" title="AI confidence bands" type="doughnut" :labels="aiConfidenceLabels" :datasets="aiConfidenceDataset" /></article>
            <article class="chart-card"><header><div><span>Resource demand</span><h3>Station incident workload</h3></div><Building2 :size="20" /></header><AnalyticsChart ref="stationChart" title="Station incident workload" type="bar" index-axis="y" :labels="stationLabels" :datasets="stationWorkloadDataset" /></article>
          </section>

          <section class="ai-strip">
            <div><BrainCircuit :size="21" /><span><small>AI assessments</small><strong>{{ number(analytics.ai.summary.total) }}</strong></span></div>
            <div><CheckCircle2 :size="21" /><span><small>Completed</small><strong>{{ number(analytics.ai.summary.completed) }}</strong></span></div>
            <div><ScanSearch :size="21" /><span><small>Positive visual evidence</small><strong>{{ number(analytics.ai.summary.positive_visual_evidence) }}</strong></span></div>
            <div><Gauge :size="21" /><span><small>Average confidence</small><strong>{{ percent(analytics.ai.summary.average_confidence) }}</strong></span></div>
            <div><Timer :size="21" /><span><small>Average processing</small><strong>{{ number(analytics.ai.summary.average_processing_ms) }} ms</strong></span></div>
          </section>

          <section class="section-heading"><div><span>Readiness and workload</span><h2>Authorized fire stations</h2></div><p>Calculated from current personnel, trucks, resources, and filtered incidents.</p></section>
          <section class="table-card">
            <div class="table-wrap"><table><thead><tr><th>Station</th><th>Readiness</th><th>Personnel</th><th>Trucks</th><th>Incidents</th><th>Acceptance</th></tr></thead><tbody><tr v-for="station in analytics.stations" :key="station.id"><td><strong>{{ station.name }}</strong><small>{{ station.municipality_city }}</small></td><td><b class="status-pill" :class="station.readiness">{{ label(station.readiness) }}</b></td><td><strong>{{ station.available_personnel }} / {{ station.total_personnel }}</strong><small>available</small></td><td><strong>{{ station.available_trucks }} / {{ station.total_trucks }}</strong><small>available</small></td><td><strong>{{ station.incident_workload }}</strong><small>{{ station.active_incidents }} active</small></td><td>{{ minutes(station.average_acceptance_minutes) }}</td></tr><tr v-if="!analytics.stations.length"><td colspan="6" class="empty">No stations match the selected filters.</td></tr></tbody></table></div>
          </section>

          <section class="section-heading"><div><span>Incident register</span><h2>Filtered official incidents</h2></div><p>Showing {{ visibleIncidents.length }} of {{ analytics.incidents.length }} exportable rows.</p></section>
          <section class="table-card">
            <div class="table-wrap"><table><thead><tr><th>Incident</th><th>Location</th><th>Severity</th><th>Status</th><th>Station</th><th>Verified</th></tr></thead><tbody><tr v-for="incident in visibleIncidents" :key="incident.id"><td><strong>{{ incident.incident_number || `#${incident.id}` }}</strong><small>{{ incident.title || label(incident.incident_type) }}</small></td><td><strong>{{ incident.barangay || "Not recorded" }}</strong><small>{{ incident.municipality }}</small></td><td><b class="severity-pill" :class="incident.severity">{{ label(incident.severity) }}</b></td><td>{{ label(incident.status) }}</td><td>{{ incident.station || "Unassigned" }}</td><td>{{ formatDateTime(incident.verified_at) }}</td></tr><tr v-if="!visibleIncidents.length"><td colspan="6" class="empty">No incidents match the selected filters.</td></tr></tbody></table></div>
            <footer v-if="analytics.incidents.length > pageSize"><span>Page {{ incidentPage }} of {{ incidentPages }}</span><div><button class="page-btn" :disabled="incidentPage === 1" @click="incidentPage--">Previous</button><button class="page-btn" :disabled="incidentPage === incidentPages" @click="incidentPage++">Next</button></div></footer>
          </section>
        </template>
      </main>

      <NotificationModal v-model="notice.open" :variant="notice.variant" :title="notice.title" :message="notice.message" />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  Activity, BrainCircuit, Building2, CheckCircle2, Clock3, FileSpreadsheet,
  FileText, Flame, Gauge, MapPin, RefreshCw, RotateCcw, ScanSearch,
  ShieldCheck, Siren, Timer, TrendingUp, Users,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import AnalyticsChart from "../components/AnalyticsChart.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useTheme } from "../composables/useTheme";
import { fetchAnalytics } from "../services/analytics";
import "../styles/bfpTypography.css";

const { theme, toggleTheme } = useTheme();
const analytics = ref(null);
const loading = ref(false);
const exporting = ref(false);
const incidentPage = ref(1);
const pageSize = 20;
const notice = reactive({ open: false, variant: "info", title: "", message: "" });
const trendChart = ref(null), statusChart = ref(null), severityChart = ref(null), municipalityChart = ref(null), aiChart = ref(null), stationChart = ref(null);

function isoDate(date) { return date.toISOString().slice(0, 10); }
const initialFilters = () => ({
  from: isoDate(new Date(Date.now() - 29 * 86400000)),
  to: isoDate(new Date()),
  group_by: "day",
  station_id: "",
  municipality: "",
  incident_status: "",
  report_status: "",
  severity: "",
});
const filters = reactive(initialFilters());
const options = computed(() => analytics.value?.filter_options ?? { stations: [], municipalities: [], incident_statuses: [], report_statuses: [], severities: [] });

const palette = ["#dc2626", "#f97316", "#f59e0b", "#2563eb", "#7c3aed", "#0891b2", "#16a34a", "#64748b"];
const severityColors = ["#16a34a", "#f59e0b", "#f97316", "#dc2626"];
const trendLabels = computed(() => analytics.value?.trends.map((row) => row.label) ?? []);
const trendDatasets = computed(() => [
  { label: "Reports", data: analytics.value?.trends.map((row) => row.reports) ?? [], borderColor: "#2563eb", backgroundColor: "rgba(37,99,235,.15)", tension: .3, fill: true },
  { label: "Verified", data: analytics.value?.trends.map((row) => row.verified) ?? [], borderColor: "#16a34a", backgroundColor: "rgba(22,163,74,.1)", tension: .3 },
  { label: "Rejected", data: analytics.value?.trends.map((row) => row.rejected) ?? [], borderColor: "#f97316", backgroundColor: "rgba(249,115,22,.1)", tension: .3 },
  { label: "Incidents", data: analytics.value?.trends.map((row) => row.incidents) ?? [], borderColor: "#dc2626", backgroundColor: "rgba(220,38,38,.12)", tension: .3 },
]);
function rows(name) { return analytics.value?.breakdowns?.[name] ?? []; }
function breakdownLabels(name) { return rows(name).map((row) => label(row.label)); }
function singleDataset(name, colors = palette) { return [{ label: "Count", data: rows(name).map((row) => row.count), backgroundColor: rows(name).map((_, index) => colors[index % colors.length]), borderWidth: 0 }]; }
const aiConfidenceLabels = computed(() => analytics.value?.ai.confidence_bands.map((row) => row.label) ?? []);
const aiConfidenceDataset = computed(() => [{ label: "Assessments", data: analytics.value?.ai.confidence_bands.map((row) => row.count) ?? [], backgroundColor: ["#64748b", "#f59e0b", "#dc2626"], borderWidth: 0 }]);
const stationLabels = computed(() => analytics.value?.stations.map((station) => station.name) ?? []);
const stationWorkloadDataset = computed(() => [
  { label: "Filtered incidents", data: analytics.value?.stations.map((station) => station.incident_workload) ?? [], backgroundColor: "#dc2626" },
  { label: "Active incidents", data: analytics.value?.stations.map((station) => station.active_incidents) ?? [], backgroundColor: "#f59e0b" },
]);

const summaryCards = computed(() => {
  const value = analytics.value?.summary ?? {};
  return [
    { label: "Reports received", value: number(value.total_reports), detail: `${number(value.pending_reports)} awaiting decision`, icon: FileText, tone: "blue" },
    { label: "Verification rate", value: percent(value.verification_rate), detail: `${number(value.verified_reports)} verified`, icon: CheckCircle2, tone: "green" },
    { label: "Average verification", value: minutes(value.average_verification_minutes), detail: "submission to decision", icon: Clock3, tone: "orange" },
    { label: "Official incidents", value: number(value.total_incidents), detail: `${number(value.active_incidents)} active`, icon: Siren, tone: "red" },
    { label: "Average dispatch", value: minutes(value.average_dispatch_minutes), detail: "verification to assignment", icon: Timer, tone: "purple" },
    { label: "Average arrival", value: minutes(value.average_arrival_minutes), detail: "verification to on-scene", icon: MapPin, tone: "cyan" },
    { label: "Available personnel", value: number(value.available_personnel), detail: `${number(value.stations_reporting)} stations`, icon: Users, tone: "green" },
    { label: "Available trucks", value: number(value.available_trucks), detail: "current readiness", icon: Building2, tone: "red" },
  ];
});

const incidentPages = computed(() => Math.max(1, Math.ceil((analytics.value?.incidents.length ?? 0) / pageSize)));
const visibleIncidents = computed(() => analytics.value?.incidents.slice((incidentPage.value - 1) * pageSize, incidentPage.value * pageSize) ?? []);

async function load() {
  loading.value = true;
  try {
    const params = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== "" && value !== null));
    analytics.value = await fetchAnalytics(params);
    incidentPage.value = 1;
  } catch (error) {
    notify("error", "Analytics unavailable", apiError(error, "Unable to load analytics data."));
  } finally { loading.value = false; }
}
function applyFilters() {
  if (new Date(filters.from) > new Date(filters.to)) return notify("error", "Invalid date range", "The From date must be earlier than or equal to the To date.");
  load();
}
function resetFilters() { Object.assign(filters, initialFilters()); load(); }
function notify(variant, title, message) { Object.assign(notice, { open: true, variant, title, message }); }
function apiError(error, fallback) { const errors = error.response?.data?.errors; return errors ? Object.values(errors).flat()[0] : error.response?.data?.message ?? fallback; }
function label(value) { return String(value ?? "Not recorded").replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase()); }
function number(value) { return Number(value ?? 0).toLocaleString("en-PH"); }
function percent(value) { return `${Number(value ?? 0).toLocaleString("en-PH", { maximumFractionDigits: 1 })}%`; }
function minutes(value) { const amount = Number(value ?? 0); return amount ? `${amount.toLocaleString("en-PH", { maximumFractionDigits: 1 })} min` : "—"; }
function formatDateTime(value) { return value ? new Date(value).toLocaleString("en-PH", { dateStyle: "medium", timeStyle: "short" }) : "—"; }
function filename(extension) { return `BFP-Analytics_${filters.from}_to_${filters.to}.${extension}`; }
function download(blob, name) { const url = URL.createObjectURL(blob); const anchor = document.createElement("a"); anchor.href = url; anchor.download = name; anchor.click(); URL.revokeObjectURL(url); }

async function exportExcel() {
  if (!analytics.value) return;
  exporting.value = true;
  try {
    const { default: writeXlsxFile } = await import("write-excel-file/browser");
    const summary = excelSheet(
      ["Metric", "Value"],
      [
        ["Scope", analytics.value.scope.label],
        ["Date range", `${filters.from} to ${filters.to}`],
        ["Generated", formatDateTime(analytics.value.generated_at)],
        ...summaryCards.value.map((card) => [card.label, card.value]),
        ["AI assessments", analytics.value.ai.summary.total],
        ["AI completed", analytics.value.ai.summary.completed],
        ["Positive visual evidence", analytics.value.ai.summary.positive_visual_evidence],
        ["Average AI confidence", percent(analytics.value.ai.summary.average_confidence)],
      ],
      "BFP-Alert Analytics Report",
    );
    const trends = excelSheet(["Period", "Reports", "Verified", "Rejected", "Incidents"], analytics.value.trends.map((row) => [row.label, row.reports, row.verified, row.rejected, row.incidents]));
    const incidents = excelSheet(["Incident No.", "Title", "Type", "Severity", "Priority", "Status", "Barangay", "Municipality", "Station", "Verified", "Assigned", "Responding", "On Scene", "Resolved"], analytics.value.incidents.map((row) => [row.incident_number, row.title, label(row.incident_type), label(row.severity), label(row.priority), label(row.status), row.barangay, row.municipality, row.station, formatDateTime(row.verified_at), formatDateTime(row.assigned_at), formatDateTime(row.responding_at), formatDateTime(row.on_scene_at), formatDateTime(row.resolved_at)]));
    const stations = excelSheet(["Station", "Municipality", "Readiness", "Personnel Available", "Personnel Total", "Trucks Available", "Trucks Total", "Resource Shortages", "Incident Workload", "Active Incidents", "Avg Acceptance Minutes"], analytics.value.stations.map((row) => [row.name, row.municipality_city, label(row.readiness), row.available_personnel, row.total_personnel, row.available_trucks, row.total_trucks, row.resource_shortages, row.incident_workload, row.active_incidents, row.average_acceptance_minutes]));
    const ai = excelSheet(["AI Metric", "Value"], [["Total", analytics.value.ai.summary.total], ["Completed", analytics.value.ai.summary.completed], ["Pending", analytics.value.ai.summary.pending], ["Failed", analytics.value.ai.summary.failed], ["Positive visual evidence", analytics.value.ai.summary.positive_visual_evidence], ["Average confidence (%)", analytics.value.ai.summary.average_confidence], ["Average processing (ms)", analytics.value.ai.summary.average_processing_ms]]);
    await writeXlsxFile([
      { data: summary, sheet: "Summary" },
      { data: trends, sheet: "Trends" },
      { data: incidents, sheet: "Incidents" },
      { data: stations, sheet: "Stations" },
      { data: ai, sheet: "AI Analytics" },
    ]).toFile(filename("xlsx"));
    notify("success", "Excel downloaded", "The filtered analytics workbook was created successfully.");
  } catch (error) { notify("error", "Excel export failed", error.message || "Unable to create the workbook."); }
  finally { exporting.value = false; }
}

function excelSheet(headers, rowsData, title = null) {
  const heading = (value) => ({ value, type: String, fontWeight: "bold", textColor: "#ffffff", backgroundColor: "#b91c1c" });
  const cell = (value) => ({ value: value ?? "", type: typeof value === "number" ? Number : String, wrap: true });
  const rows = [headers.map(heading), ...rowsData.map((row) => row.map(cell))];
  if (title) rows.unshift([{ value: title, type: String, fontWeight: "bold", fontSize: 16 }, ...Array.from({ length: Math.max(0, headers.length - 1) }, () => ({ value: "", type: String }))]);
  return rows;
}

async function exportPdf() {
  if (!analytics.value) return;
  exporting.value = true;
  try {
    const [{ jsPDF }, autoTableModule] = await Promise.all([import("jspdf"), import("jspdf-autotable")]);
    const autoTable = autoTableModule.default;
    const doc = new jsPDF({ unit: "mm", format: "a4" });
    doc.setProperties({ title: "BFP-Alert Analytics Report", author: "BFP-Alert" });
    doc.setFillColor(127, 29, 29); doc.rect(0, 0, 210, 32, "F"); doc.setTextColor(255); doc.setFontSize(19); doc.text("BFP-Alert Analytics Report", 14, 17); doc.setFontSize(9); doc.text(`${analytics.value.scope.label} · ${filters.from} to ${filters.to}`, 14, 24);
    doc.setTextColor(31); doc.setFontSize(10); doc.text(`Generated: ${formatDateTime(analytics.value.generated_at)}`, 14, 42);
    autoTable(doc, { startY: 48, head: [["Metric", "Value", "Operational note"]], body: summaryCards.value.map((card) => [card.label, card.value, card.detail]), theme: "grid", headStyles: { fillColor: [185, 28, 28] } });
    autoTable(doc, { startY: doc.lastAutoTable.finalY + 8, head: [["AI metric", "Value"]], body: [["Assessments", analytics.value.ai.summary.total], ["Completed", analytics.value.ai.summary.completed], ["Positive visual evidence", analytics.value.ai.summary.positive_visual_evidence], ["Average confidence", percent(analytics.value.ai.summary.average_confidence)]], theme: "striped", headStyles: { fillColor: [37, 99, 235] } });

    const charts = [[trendChart, "Activity trend"], [statusChart, "Incident status"], [severityChart, "Incident severity"], [municipalityChart, "Municipality concentration"], [aiChart, "AI confidence"], [stationChart, "Station workload"]];
    charts.forEach(([chartRef, title], index) => {
      if (index % 2 === 0) doc.addPage("a4", "landscape");
      const y = index % 2 === 0 ? 18 : 112;
      doc.setTextColor(31); doc.setFontSize(12); doc.text(title, 14, y);
      const image = chartRef.value?.image();
      if (image) doc.addImage(image, "PNG", 14, y + 5, 269, 82, undefined, "FAST");
    });

    doc.addPage("a4", "landscape"); doc.setFontSize(15); doc.text("Station readiness and workload", 14, 15);
    autoTable(doc, { startY: 21, head: [["Station", "Municipality", "Readiness", "Personnel", "Trucks", "Workload", "Active", "Acceptance"]], body: analytics.value.stations.map((row) => [row.name, row.municipality_city, label(row.readiness), `${row.available_personnel}/${row.total_personnel}`, `${row.available_trucks}/${row.total_trucks}`, row.incident_workload, row.active_incidents, minutes(row.average_acceptance_minutes)]), styles: { fontSize: 8 }, headStyles: { fillColor: [185, 28, 28] } });
    doc.addPage("a4", "landscape"); doc.setFontSize(15); doc.text("Filtered incident register", 14, 15);
    autoTable(doc, { startY: 21, head: [["Incident", "Title", "Location", "Severity", "Status", "Station", "Verified"]], body: analytics.value.incidents.map((row) => [row.incident_number || `#${row.id}`, row.title || label(row.incident_type), `${row.barangay || "—"}, ${row.municipality}`, label(row.severity), label(row.status), row.station || "Unassigned", formatDateTime(row.verified_at)]), styles: { fontSize: 7.5 }, headStyles: { fillColor: [185, 28, 28] } });
    const pages = doc.getNumberOfPages(); for (let page = 1; page <= pages; page++) { doc.setPage(page); doc.setFontSize(7); doc.setTextColor(100); doc.text(`BFP-Alert · Advisory analytics · Page ${page} of ${pages}`, 14, doc.internal.pageSize.height - 7); }
    doc.save(filename("pdf"));
    notify("success", "PDF downloaded", "The filtered analytics report and graph snapshots were created successfully.");
  } catch (error) { notify("error", "PDF export failed", error.message || "Unable to create the PDF report."); }
  finally { exporting.value = false; }
}

onMounted(load);
</script>

<style scoped>
.analytics-page{min-height:100vh;background:var(--bg-primary);color:var(--text-primary)}.content{width:min(1480px,100%);margin:auto;padding:1.4rem}.action-btn,.page-btn{display:inline-flex;align-items:center;justify-content:center;gap:.42rem;border:1px solid var(--border-light);border-radius:9px;padding:.62rem .8rem;background:var(--bg-secondary);color:var(--text-primary);font-weight:750;cursor:pointer}.action-btn.primary{border-color:#dc2626;background:#dc2626;color:#fff}.action-btn:disabled,.page-btn:disabled{opacity:.48;cursor:not-allowed}.scope-bar{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 1rem;margin-bottom:.8rem;border:1px solid var(--border-light);border-left:4px solid #dc2626;border-radius:11px;background:var(--bg-secondary)}.scope-bar>div{display:flex;align-items:center;gap:.65rem}.scope-bar span{display:grid}.scope-bar small,.generated{color:var(--text-secondary);font-size:.72rem}.filters{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:.65rem;padding:.85rem;margin-bottom:1rem;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-secondary)}.filters label{display:grid;gap:.3rem;color:var(--text-secondary);font-size:.7rem;font-weight:750}.filters input,.filters select{min-width:0;padding:.64rem;border:1px solid var(--border-light);border-radius:8px;background:var(--bg-primary);color:var(--text-primary)}.filter-actions{display:flex;align-items:end;justify-content:flex-end;gap:.5rem}.summary-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:.7rem}.summary-card{display:flex;gap:.7rem;min-height:118px;padding:.9rem;border:1px solid var(--border-light);border-radius:13px;background:var(--bg-secondary)}.summary-card>span{display:grid;width:38px;height:38px;place-items:center;border-radius:10px}.summary-card .red{background:rgba(220,38,38,.12);color:#dc2626}.summary-card .blue{background:rgba(37,99,235,.12);color:#2563eb}.summary-card .green{background:rgba(22,163,74,.12);color:#16a34a}.summary-card .orange{background:rgba(249,115,22,.12);color:#f97316}.summary-card .purple{background:rgba(124,58,237,.12);color:#7c3aed}.summary-card .cyan{background:rgba(8,145,178,.12);color:#0891b2}.summary-card div{display:grid;align-content:start}.summary-card small,.summary-card p{color:var(--text-secondary);font-size:.69rem}.summary-card strong{margin:.15rem 0;font-size:1.42rem}.summary-card p{margin:0}.section-heading{display:flex;align-items:end;justify-content:space-between;gap:1rem;margin:1.5rem 0 .65rem}.section-heading span,.chart-card header span{color:#dc2626;font-size:.67rem;font-weight:850;text-transform:uppercase;letter-spacing:.06em}.section-heading h2,.chart-card h3{margin:.15rem 0}.section-heading p{margin:0;color:var(--text-secondary);font-size:.76rem}.chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}.chart-card{min-width:0;padding:1rem;border:1px solid var(--border-light);border-radius:13px;background:var(--bg-secondary)}.chart-card.wide{grid-column:1/-1}.chart-card header{display:flex;align-items:center;justify-content:space-between;margin-bottom:.6rem}.chart-card header svg{color:#dc2626}.chart-card h3{font-size:1rem}.ai-strip{display:grid;grid-template-columns:repeat(5,1fr);gap:.6rem;margin-top:.8rem}.ai-strip>div{display:flex;align-items:center;gap:.55rem;padding:.75rem;border:1px solid var(--border-light);border-radius:11px;background:var(--bg-secondary)}.ai-strip svg{color:#dc2626}.ai-strip span{display:grid}.ai-strip small{color:var(--text-secondary);font-size:.65rem}.table-card{overflow:hidden;border:1px solid var(--border-light);border-radius:13px;background:var(--bg-secondary)}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse}th,td{padding:.76rem;text-align:left;border-bottom:1px solid var(--border-light);white-space:nowrap}th{background:var(--bg-primary);color:var(--text-secondary);font-size:.65rem;text-transform:uppercase}td{font-size:.78rem}td strong,td small{display:block}td small{margin-top:.15rem;color:var(--text-secondary);font-size:.66rem}.status-pill,.severity-pill{display:inline-flex;padding:.27rem .48rem;border-radius:999px;font-size:.66rem}.ready,.low{background:rgba(22,163,74,.12);color:#16a34a}.limited,.medium{background:rgba(245,158,11,.14);color:#b45309}.unavailable,.offline,.high,.critical{background:rgba(220,38,38,.12);color:#dc2626}.table-card footer{display:flex;justify-content:space-between;align-items:center;padding:.7rem;color:var(--text-secondary);font-size:.72rem}.page-btn{padding:.45rem .65rem;margin-left:.35rem}.empty{text-align:center;color:var(--text-secondary);padding:2rem}.skeleton i{display:block;width:100%;height:14px;margin-bottom:.5rem;border-radius:7px;background:var(--bg-tertiary);animation:pulse 1.25s infinite}.skeleton i:nth-child(2){height:25px}.skeleton-chart{height:330px;background:linear-gradient(100deg,var(--bg-secondary),var(--bg-tertiary),var(--bg-secondary));background-size:200% 100%;animation:shimmer 1.4s infinite}.spin{animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}@keyframes pulse{50%{opacity:.45}}@keyframes shimmer{to{background-position:-200% 0}}@media(max-width:1100px){.filters{grid-template-columns:repeat(3,1fr)}.summary-grid{grid-template-columns:repeat(2,1fr)}.ai-strip{grid-template-columns:repeat(3,1fr)}}@media(max-width:760px){.content{padding:1rem}.filters,.chart-grid{grid-template-columns:1fr}.chart-card.wide{grid-column:auto}.filters{position:static}.summary-grid{grid-template-columns:1fr 1fr}.ai-strip{grid-template-columns:1fr 1fr}.scope-bar,.section-heading{align-items:flex-start;flex-direction:column}}@media(max-width:480px){.summary-grid,.ai-strip{grid-template-columns:1fr}.filter-actions{justify-content:stretch}.filter-actions button{flex:1}}
</style>
