<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="records-page">
      <PageHeaderBar
        title="BFP Incident Records"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn" type="button" :disabled="!records.length || exporting" @click="exportExcel">
            <FileSpreadsheet :size="17" /><span>Excel</span>
          </button>
          <button class="action-btn primary" type="button" :disabled="!records.length || exporting" @click="exportPdf">
            <FileText :size="17" /><span>PDF</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="scope-bar">
          <div><ShieldCheck :size="19" /><span><strong>{{ response?.scope?.label || "Authorized BFP records" }}</strong><small>Read-only operational records · access is role and station scoped</small></span></div>
          <span v-if="response">Updated {{ formatDateTime(response.generated_at) }}</span>
        </section>

        <form class="filters" @submit.prevent="applyFilters">
          <label class="search-field">Search<input v-model.trim="filters.search" type="search" placeholder="Incident, reporter, station, barangay…" /></label>
          <label>From<input v-model="filters.from" type="date" required /></label>
          <label>To<input v-model="filters.to" type="date" required /></label>
          <label>Status<select v-model="filters.status"><option value="">All statuses</option><option v-for="item in options.statuses" :key="item" :value="item">{{ label(item) }}</option></select></label>
          <label>Severity<select v-model="filters.severity"><option value="">All severities</option><option v-for="item in options.severities" :key="item" :value="item">{{ label(item) }}</option></select></label>
          <label>Station<select v-model="filters.station_id"><option value="">All authorized stations</option><option v-for="station in options.stations" :key="station.id" :value="station.id">{{ station.name }}</option></select></label>
          <label>Municipality<select v-model="filters.municipality"><option value="">All municipalities</option><option v-for="item in options.municipalities" :key="item" :value="item">{{ item }}</option></select></label>
          <div class="filter-actions">
            <button class="action-btn" type="button" :disabled="loading" @click="resetFilters"><RotateCcw :size="16" />Reset</button>
            <button class="action-btn primary" type="submit" :disabled="loading"><Search :size="16" />Apply</button>
          </div>
        </form>

        <section class="register-heading">
          <div><span>Official incident register</span><h2>{{ number(meta.total) }} matching record{{ meta.total === 1 ? "" : "s" }}</h2></div>
          <p>Open a record to inspect its complete reporting, verification, dispatch, response, and status history.</p>
        </section>

        <section class="table-card">
          <div v-if="loading && !response" class="loading-list"><i v-for="n in 7" :key="n"></i></div>
          <div v-else class="table-wrap">
            <table>
              <thead><tr><th>Incident</th><th>Location</th><th>Status</th><th>Responding stations</th><th>Resources</th><th>Verified</th><th></th></tr></thead>
              <tbody>
                <tr v-for="record in records" :key="record.id">
                  <td><strong>{{ record.incident_number || `#${record.id}` }}</strong><small>{{ record.title || label(record.incident_type) }}</small></td>
                  <td><strong>{{ record.barangay || "Not recorded" }}</strong><small>{{ record.municipality || "Municipality not recorded" }}</small></td>
                  <td><b class="pill" :class="record.status">{{ label(record.status) }}</b><small :class="['severity', record.severity]">{{ label(record.severity) }} severity</small></td>
                  <td><strong>{{ record.primary_station || "Unassigned" }}</strong><small>{{ record.stations?.length || 0 }} station{{ record.stations?.length === 1 ? "" : "s" }}</small></td>
                  <td><strong>{{ record.personnel_count || 0 }} personnel</strong><small>{{ record.truck_count || 0 }} truck{{ record.truck_count === 1 ? "" : "s" }} · {{ record.report_count || 0 }} report{{ record.report_count === 1 ? "" : "s" }}</small></td>
                  <td>{{ formatDateTime(record.verified_at) }}</td>
                  <td><button class="view-btn" type="button" @click="openRecord(record)">View <ChevronRight :size="16" /></button></td>
                </tr>
                <tr v-if="!records.length"><td colspan="7" class="empty"><ArchiveX :size="30" /><strong>No incident records found</strong><span>Try changing the search or filters.</span></td></tr>
              </tbody>
            </table>
          </div>
          <footer v-if="meta.last_page > 1"><span>Showing {{ meta.from || 0 }}–{{ meta.to || 0 }} of {{ number(meta.total) }}</span><div><button :disabled="meta.current_page <= 1 || loading" @click="changePage(meta.current_page - 1)">Previous</button><span>Page {{ meta.current_page }} of {{ meta.last_page }}</span><button :disabled="meta.current_page >= meta.last_page || loading" @click="changePage(meta.current_page + 1)">Next</button></div></footer>
        </section>
      </main>

      <div v-if="selectedOpen" class="drawer-overlay" @mousedown.self="closeRecord">
        <aside class="record-drawer" role="dialog" aria-modal="true" aria-labelledby="record-title">
          <header>
            <div><span>Official incident dossier</span><h2 id="record-title">{{ selected?.incident?.incident_number || selectedSummary?.incident_number || "Loading record…" }}</h2><p>{{ selected?.incident?.title || selectedSummary?.title }}</p></div>
            <button type="button" aria-label="Close record" @click="closeRecord"><X :size="21" /></button>
          </header>
          <div v-if="detailLoading" class="detail-loading"><LoaderCircle class="spin" :size="26" />Loading complete incident record…</div>
          <div v-else-if="selected" class="drawer-body">
            <section class="record-banner"><div><span>Status</span><strong>{{ label(selected.incident.status) }}</strong></div><div><span>Severity</span><strong>{{ label(selected.incident.severity) }}</strong></div><div><span>Location</span><strong>{{ selected.incident.barangay || "Not recorded" }}</strong></div><div><span>Verified</span><strong>{{ formatDateTime(selected.incident.verified_at) }}</strong></div></section>

            <RecordSection title="Incident information" subtitle="Official classification and response times" :icon="Siren">
              <div class="facts"><Fact label="Type" :value="label(selected.incident.incident_type)" /><Fact label="Priority" :value="label(selected.incident.priority)" /><Fact label="Address" :value="selected.incident.address" /><Fact label="Landmark" :value="selected.incident.landmark" /><Fact label="Primary station" :value="selected.incident.primary_station" /><Fact label="Response commander" :value="person(selected.incident.commander)" /></div>
              <div class="time-grid"><Fact v-for="(value, key) in selected.incident.timestamps" :key="key" :label="label(key)" :value="formatDateTime(value)" /></div>
            </RecordSection>

            <RecordSection title="Reports and reporters" :subtitle="`${selected.reports.length} report(s) linked to this incident`" :icon="FileWarning">
              <article v-for="report in selected.reports" :key="report.id" class="nested-card">
                <div class="card-title"><div><span>{{ report.reference_number }} <b v-if="report.is_primary">Primary</b></span><strong>{{ report.title || label(report.incident_type) }}</strong></div><b class="pill" :class="report.verification_status">{{ label(report.verification_status) }}</b></div>
                <div class="facts"><Fact label="Reporter" :value="report.reporter.name" /><Fact label="Source" :value="label(report.source)" /><Fact label="Phone" :value="report.reporter.phone" /><Fact label="Email" :value="report.reporter.email" /><Fact label="Submitted" :value="formatDateTime(report.submitted_at)" /><Fact label="People at risk" :value="report.people_at_risk ? report.people_at_risk_details || 'Yes' : 'No'" /></div>
                <p v-if="report.description" class="description">{{ report.description }}</p>
                <div class="decision-grid"><div><span>Review claimed by</span><strong>{{ person(report.reviewer) }}</strong><small>{{ formatDateTime(report.reviewed_at) }}</small></div><div><span>{{ label(report.decision.action || "Decision") }} by</span><strong>{{ person(report.decision.actor) }}</strong><small>{{ formatDateTime(report.decision.at) }}</small></div></div>
              </article>
            </RecordSection>

            <RecordSection title="Provincial dispatch" :subtitle="`${selected.dispatch.station_assignments.length} station assignment(s)`" :icon="RadioTower">
              <div class="claim-box"><span>Dispatch claim history</span><div v-if="selected.dispatch.claim_history.length"><p v-for="claim in selected.dispatch.claim_history" :key="`${claim.occurred_at}-${claim.actor?.id}`"><strong>{{ person(claim.actor) }}</strong><small>{{ label(claim.action) }} · {{ formatDateTime(claim.occurred_at) }}</small></p></div><em v-else>No dispatch claim was recorded.</em></div>
              <article v-for="assignment in selected.dispatch.station_assignments" :key="assignment.id" class="nested-card">
                <div class="card-title"><div><span>{{ label(assignment.assignment_type) }} station</span><strong>{{ assignment.station?.name }}</strong></div><b class="pill" :class="assignment.status">{{ label(assignment.status) }}</b></div>
                <div class="facts"><Fact label="Station selected by" :value="person(assignment.selected_by)" /><Fact label="Selected" :value="formatDateTime(assignment.selected_at)" /><Fact label="Accepted by" :value="person(assignment.accepted_by)" /><Fact label="Accepted" :value="formatDateTime(assignment.accepted_at)" /><Fact label="Commander" :value="person(assignment.commander)" /><Fact label="Decline reason" :value="assignment.decline_reason" /></div>
                <div class="resource-columns"><div><h4><Truck :size="16" /> Fire trucks</h4><p v-for="truck in assignment.trucks" :key="truck.id"><strong>{{ truck.unit_code }}</strong><span>{{ truck.name }} · {{ label(truck.type) }}</span></p><em v-if="!assignment.trucks.length">No truck recorded.</em></div><div><h4><Users :size="16" /> Selected personnel</h4><p v-for="member in assignment.personnel" :key="member.id"><strong>{{ member.rank ? `${member.rank} ` : "" }}{{ member.name }}</strong><span>{{ member.position || member.role_label }}</span></p><em v-if="!assignment.personnel.length">No personnel recorded.</em></div></div>
              </article>
            </RecordSection>

            <RecordSection title="Personnel assignments" :subtitle="`${selected.personnel_assignments.length} responder assignment(s)`" :icon="Users">
              <div class="assignment-list"><article v-for="assignment in selected.personnel_assignments" :key="assignment.id"><div><strong>{{ person(assignment.personnel) }}</strong><small>{{ assignment.role_on_incident || "Response Team" }} · {{ assignment.station?.name }}</small></div><div><span>{{ label(assignment.status) }}</span><small>Assigned by {{ person(assignment.assigned_by) }}</small></div><div><small>Assigned {{ formatDateTime(assignment.assigned_at) }}</small><small>Arrived {{ formatDateTime(assignment.arrived_at) }}</small></div></article><p v-if="!selected.personnel_assignments.length" class="empty-inline">No personnel assignments recorded.</p></div>
            </RecordSection>

            <RecordSection title="Incident timeline" subtitle="Chronological operational decision history" :icon="History">
              <ol class="timeline"><li v-for="(event, index) in selected.incident_timeline" :key="`${event.occurred_at}-${index}`"><i></i><time>{{ formatDateTime(event.occurred_at) }}</time><div><strong>{{ event.title }}</strong><span>{{ event.description }}</span><small>{{ person(event.actor) }}</small></div></li><li v-if="!selected.incident_timeline.length" class="empty-inline">No status history recorded.</li></ol>
            </RecordSection>
          </div>
        </aside>
      </div>

      <NotificationModal v-model="notice.open" :variant="notice.variant" :title="notice.title" :message="notice.message" />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, defineComponent, h, onMounted, reactive, ref } from "vue";
import {
  ArchiveX, ChevronRight, FileSpreadsheet, FileText, FileWarning, History,
  LoaderCircle, RadioTower, RotateCcw, Search, ShieldCheck, Siren, Truck, Users, X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useTheme } from "../composables/useTheme";
import { fetchIncidentRecord, fetchIncidentRecords, fetchIncidentRecordsExport } from "../services/incidentRecords";
import "../styles/bfpTypography.css";

const Fact = defineComponent({ props: { label: String, value: [String, Number] }, setup: (props) => () => h("div", { class: "fact" }, [h("span", props.label), h("strong", props.value || "—")]) });
const RecordSection = defineComponent({ props: { title: String, subtitle: String, icon: [Object, Function] }, setup: (props, { slots }) => () => h("section", { class: "record-section" }, [h("header", [h("div", { class: "section-icon" }, [h(props.icon)]), h("div", [h("h3", props.title), h("p", props.subtitle)])]), h("div", { class: "section-body" }, slots.default?.())]) });

const { theme, toggleTheme } = useTheme();
const response = ref(null), loading = ref(false), detailLoading = ref(false), exporting = ref(false);
const selectedOpen = ref(false), selectedSummary = ref(null), selected = ref(null);
const notice = reactive({ open: false, variant: "info", title: "", message: "" });
const records = computed(() => response.value?.records ?? []);
const meta = computed(() => response.value?.meta ?? { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 });
const options = computed(() => response.value?.filter_options ?? { stations: [], municipalities: [], statuses: [], severities: [] });

function isoDate(date) { return date.toISOString().slice(0, 10); }
const defaults = () => ({ search: "", from: isoDate(new Date(Date.now() - 365 * 86400000)), to: isoDate(new Date()), status: "", severity: "", station_id: "", municipality: "", per_page: 20, page: 1 });
const filters = reactive(defaults());
function params(includePage = true) { return Object.fromEntries(Object.entries(filters).filter(([key, value]) => value !== "" && value !== null && (includePage || !["page", "per_page"].includes(key)))); }

async function load() {
  loading.value = true;
  try { response.value = await fetchIncidentRecords(params()); }
  catch (error) { notify("error", "Records unavailable", apiError(error, "Unable to load incident records.")); }
  finally { loading.value = false; }
}
function applyFilters() { if (new Date(filters.from) > new Date(filters.to)) return notify("error", "Invalid date range", "The From date must be earlier than or equal to the To date."); filters.page = 1; load(); }
function resetFilters() { Object.assign(filters, defaults()); load(); }
function changePage(page) { filters.page = page; load(); window.scrollTo({ top: 0, behavior: "smooth" }); }
async function openRecord(record) { selectedSummary.value = record; selected.value = null; selectedOpen.value = true; detailLoading.value = true; try { selected.value = (await fetchIncidentRecord(record.id)).record; } catch (error) { closeRecord(); notify("error", "Record unavailable", apiError(error, "Unable to load the complete record.")); } finally { detailLoading.value = false; } }
function closeRecord() { selectedOpen.value = false; selected.value = null; selectedSummary.value = null; }
function notify(variant, title, message) { Object.assign(notice, { open: true, variant, title, message }); }
function apiError(error, fallback) { const errors = error.response?.data?.errors; return errors ? Object.values(errors).flat()[0] : error.response?.data?.message ?? fallback; }
function label(value) { return String(value ?? "Not recorded").replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase()); }
function number(value) { return Number(value ?? 0).toLocaleString("en-PH"); }
function formatDateTime(value) { return value ? new Date(value).toLocaleString("en-PH", { dateStyle: "medium", timeStyle: "short" }) : "—"; }
function person(actor) { if (!actor) return "Not recorded"; return `${actor.rank ? `${actor.rank} ` : ""}${actor.name}${actor.position ? ` · ${actor.position}` : ""}`; }
function filename(extension) { return `BFP-Incident-Records_${filters.from}_to_${filters.to}.${extension}`; }

async function exportData() {
  const data = await fetchIncidentRecordsExport(params(false));
  if (data.truncated) notify("warning", "Export limit applied", `The export contains the first ${number(data.limit)} of ${number(data.total_matching)} matching records. Narrow the date range to export the remainder.`);
  return data;
}

async function exportExcel() {
  exporting.value = true;
  try {
    const [data, module] = await Promise.all([exportData(), import("write-excel-file/browser")]);
    const incidents = [], reports = [], stations = [], personnel = [], trucks = [], timeline = [];
    data.records.forEach((record) => {
      const incident = record.incident;
      incidents.push([incident.incident_number, incident.title, label(incident.incident_type), label(incident.severity), label(incident.priority), label(incident.status), incident.address, incident.barangay, incident.municipality, incident.primary_station, person(incident.verifier), person(incident.commander), formatDateTime(incident.verified_at), formatDateTime(incident.timestamps.assigned_at), formatDateTime(incident.timestamps.responding_at), formatDateTime(incident.timestamps.on_scene_at), formatDateTime(incident.timestamps.contained_at), formatDateTime(incident.timestamps.resolved_at)]);
      record.reports.forEach((report) => reports.push([incident.incident_number, report.reference_number, report.is_primary ? "Yes" : "No", label(report.source), report.reporter.name, report.reporter.phone, report.reporter.email, report.title, report.description, label(report.severity_reported), report.people_at_risk ? "Yes" : "No", label(report.verification_status), person(report.reviewer), person(report.decision.actor), label(report.decision.action), report.decision.rejection_reason, formatDateTime(report.submitted_at), formatDateTime(report.decision.at)]));
      record.dispatch.station_assignments.forEach((assignment) => {
        stations.push([incident.incident_number, assignment.station?.name, label(assignment.assignment_type), label(assignment.status), person(assignment.selected_by), formatDateTime(assignment.selected_at), person(assignment.accepted_by), formatDateTime(assignment.accepted_at), person(assignment.declined_by), assignment.decline_reason, person(assignment.commander), assignment.notes]);
        assignment.trucks.forEach((truck) => trucks.push([incident.incident_number, assignment.station?.name, truck.unit_code, truck.name, label(truck.type), truck.water_capacity_liters]));
      });
      record.personnel_assignments.forEach((assignment) => personnel.push([incident.incident_number, assignment.station?.name, assignment.personnel?.name, assignment.personnel?.rank, assignment.personnel?.position, assignment.role_on_incident, label(assignment.status), person(assignment.assigned_by), formatDateTime(assignment.assigned_at), formatDateTime(assignment.accepted_at), formatDateTime(assignment.departed_at), formatDateTime(assignment.arrived_at), formatDateTime(assignment.released_at)]));
      record.incident_timeline.forEach((event) => timeline.push([incident.incident_number, "Incident", event.title, label(event.status), event.description, person(event.actor), formatDateTime(event.occurred_at)]));
      record.reports.forEach((report) => report.timeline.forEach((event) => timeline.push([incident.incident_number, report.reference_number, event.title, label(event.status), event.description, person(event.actor), formatDateTime(event.occurred_at)])));
    });
    const sheet = (headers, rows) => [headers.map(headerCell), ...rows.map((row) => row.map(cell))];
    await module.default([
      { sheet: "Incidents", data: sheet(["Incident No.", "Title", "Type", "Severity", "Priority", "Status", "Address", "Barangay", "Municipality", "Primary Station", "Verified By", "Commander", "Verified", "Assigned", "Responding", "On Scene", "Contained", "Resolved"], incidents) },
      { sheet: "Reports & Reporters", data: sheet(["Incident No.", "Report Ref.", "Primary", "Source", "Reporter", "Phone", "Email", "Title", "Description", "Reported Severity", "People at Risk", "Decision", "Reviewed By", "Decision By", "Action", "Reason", "Submitted", "Decision Time"], reports) },
      { sheet: "Station Dispatch", data: sheet(["Incident No.", "Station", "Type", "Status", "Selected By", "Selected At", "Accepted By", "Accepted At", "Declined By", "Decline Reason", "Commander", "Notes"], stations) },
      { sheet: "Personnel", data: sheet(["Incident No.", "Station", "Name", "Rank", "Position", "Incident Role", "Status", "Assigned By", "Assigned", "Accepted", "Departed", "Arrived", "Released"], personnel) },
      { sheet: "Fire Trucks", data: sheet(["Incident No.", "Station", "Unit Code", "Name", "Type", "Water Capacity (L)"], trucks) },
      { sheet: "Timelines", data: sheet(["Incident No.", "Source", "Event", "Status", "Description", "Actor", "Occurred At"], timeline) },
    ]).toFile(filename("xlsx"));
    notify("success", "Excel downloaded", `${number(data.exported_count)} complete incident record(s) were exported.`);
  } catch (error) { notify("error", "Excel export failed", apiError(error, error.message || "Unable to create the workbook.")); }
  finally { exporting.value = false; }
}
function headerCell(value) { return { value, type: String, fontWeight: "bold", textColor: "#ffffff", backgroundColor: "#991b1b", wrap: true }; }
function cell(value) { return { value: value ?? "", type: typeof value === "number" ? Number : String, wrap: true, verticalAlign: "top" }; }

async function exportPdf() {
  exporting.value = true;
  try {
    const [data, pdfModule, tableModule] = await Promise.all([exportData(), import("jspdf"), import("jspdf-autotable")]);
    const doc = new pdfModule.jsPDF({ unit: "mm", format: "a4" });
    const autoTable = tableModule.default;
    doc.setProperties({ title: "BFP-Alert Incident Records", author: "BFP-Alert" });
    data.records.forEach((record, index) => {
      if (index) doc.addPage();
      const incident = record.incident;
      doc.setFillColor(69, 10, 10); doc.rect(0, 0, 210, 31, "F"); doc.setTextColor(255); doc.setFontSize(17); doc.text("BFP-Alert Official Incident Record", 14, 14); doc.setFontSize(11); doc.text(`${incident.incident_number || `Incident #${incident.id}`} · ${incident.title || label(incident.incident_type)}`, 14, 23);
      doc.setTextColor(30); doc.setFontSize(9); doc.text(`Generated ${formatDateTime(data.generated_at)} · ${data.scope.label}`, 14, 39);
      autoTable(doc, { startY: 44, head: [["Incident", "Status", "Severity / Priority", "Location", "Verified"]], body: [[incident.incident_number, label(incident.status), `${label(incident.severity)} / ${label(incident.priority)}`, `${incident.address || incident.barangay || "—"}, ${incident.municipality || "—"}`, formatDateTime(incident.verified_at)]], theme: "grid", headStyles: pdfHead() });
      let y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, { startY: y, head: [["Verified By", "Commander", "Assigned", "Responding", "On Scene", "Resolved"]], body: [[person(incident.verifier), person(incident.commander), formatDateTime(incident.timestamps.assigned_at), formatDateTime(incident.timestamps.responding_at), formatDateTime(incident.timestamps.on_scene_at), formatDateTime(incident.timestamps.resolved_at)]], theme: "grid", headStyles: pdfHead(), styles: { fontSize: 7 } });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, { startY: y, head: [["Report / Source", "Reporter / Contact", "Report Details", "Review / Decision"]], body: record.reports.map((report) => [`${report.reference_number} / ${label(report.source)}`, `${report.reporter.name}\n${report.reporter.phone || "—"}\n${report.reporter.email || "—"}`, `${report.description || report.title || "—"}\nPeople at risk: ${report.people_at_risk ? report.people_at_risk_details || "Yes" : "No"}`, `${person(report.reviewer)}\n${label(report.decision.action || report.verification_status)} by ${person(report.decision.actor)}`]), theme: "grid", headStyles: pdfHead(), styles: { fontSize: 7, overflow: "linebreak" } });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, { startY: y, head: [["Dispatch Action", "Claimed / Taken Over By", "Time", "Details"]], body: record.dispatch.claim_history.map((claim) => [label(claim.action), person(claim.actor), formatDateTime(claim.occurred_at), claim.description || "—"]), theme: "grid", headStyles: pdfHead(), styles: { fontSize: 7 } });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, { startY: y, head: [["Station", "Type / Status", "Selected By", "Accepted By", "Trucks", "Personnel"]], body: record.dispatch.station_assignments.map((a) => [a.station?.name, `${label(a.assignment_type)} / ${label(a.status)}`, person(a.selected_by), person(a.accepted_by), a.trucks.map((t) => `${t.unit_code} ${t.name}`).join(", ") || "—", a.personnel.map((p) => `${p.rank || ""} ${p.name}`.trim()).join(", ") || "—"]), theme: "grid", headStyles: pdfHead(), styles: { fontSize: 7, overflow: "linebreak" } });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, { startY: y, head: [["Responder", "Station", "Incident Role", "Assigned By", "Assigned / Arrived"]], body: record.personnel_assignments.map((a) => [person(a.personnel), a.station?.name, a.role_on_incident, person(a.assigned_by), `${formatDateTime(a.assigned_at)} / ${formatDateTime(a.arrived_at)}`]), theme: "grid", headStyles: pdfHead(), styles: { fontSize: 7 } });
      y = doc.lastAutoTable.finalY + 7;
      const fullTimeline = [
        ...record.incident_timeline.map((event) => ({ ...event, source: "Incident" })),
        ...record.reports.flatMap((report) => report.timeline.map((event) => ({ ...event, source: report.reference_number }))),
      ].sort((a, b) => new Date(a.occurred_at || 0) - new Date(b.occurred_at || 0));
      autoTable(doc, { startY: y, head: [["Time", "Source", "Operational event", "Actor"]], body: fullTimeline.map((event) => [formatDateTime(event.occurred_at), event.source, `${event.title}${event.description ? ` — ${event.description}` : ""}`, person(event.actor)]), theme: "grid", headStyles: pdfHead(), styles: { fontSize: 7 } });
    });
    if (!data.records.length) { doc.text("No records matched the selected filters.", 14, 20); }
    doc.save(filename("pdf"));
    notify("success", "PDF downloaded", `${number(data.exported_count)} complete incident record(s) were exported.`);
  } catch (error) { notify("error", "PDF export failed", apiError(error, error.message || "Unable to create the PDF.")); }
  finally { exporting.value = false; }
}
function pdfHead() { return { fillColor: [153, 27, 27], textColor: 255 }; }

onMounted(load);
</script>

<style scoped>
.records-page { min-height: 100vh; background: var(--bg-primary); color: var(--text-primary); }
.content { width: min(100%, 1600px); margin: 0 auto; padding: 1.5rem 2rem 3rem; }
.action-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; min-height: 38px; padding: .55rem .85rem; border: 1px solid var(--border-light); border-radius: 10px; background: var(--bg-secondary); color: var(--text-primary); font-weight: 700; cursor: pointer; }
.action-btn.primary { background: #b91c1c; border-color: #b91c1c; color: white; }.action-btn:disabled { opacity: .55; cursor: not-allowed; }
.scope-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.15rem; margin-bottom: 1rem; border: 1px solid rgba(185,28,28,.2); border-radius: 14px; background: linear-gradient(100deg, rgba(127,29,29,.12), var(--bg-secondary)); }
.scope-bar > div { display: flex; align-items: center; gap: .75rem; }.scope-bar svg { color: #dc2626; }.scope-bar strong,.scope-bar small { display: block; }.scope-bar small,.scope-bar > span { color: var(--text-secondary); font-size: .77rem; margin-top: .15rem; }
.filters { display: grid; grid-template-columns: minmax(250px,2fr) repeat(6,minmax(130px,1fr)); gap: .75rem; align-items: end; padding: 1rem; background: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: 14px; }
.filters label { display: grid; gap: .35rem; color: var(--text-secondary); font-size: .73rem; font-weight: 700; }.filters input,.filters select { width: 100%; min-height: 40px; padding: .55rem .65rem; border: 1px solid var(--border-light); border-radius: 9px; background: var(--bg-primary); color: var(--text-primary); }.filter-actions { display: flex; gap: .5rem; grid-column: -3/-1; justify-content: end; }
.register-heading { display: flex; justify-content: space-between; align-items: end; gap: 2rem; margin: 1.7rem 0 .8rem; }.register-heading span { color: #dc2626; text-transform: uppercase; letter-spacing: .08em; font-size: .7rem; font-weight: 800; }.register-heading h2 { margin: .2rem 0 0; font-size: 1.25rem; }.register-heading p { max-width: 590px; color: var(--text-secondary); margin: 0; font-size: .85rem; text-align: right; }
.table-card { overflow: hidden; background: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: 14px; }.table-wrap { overflow-x: auto; }table { width: 100%; border-collapse: collapse; min-width: 1120px; }th { text-align: left; padding: .8rem 1rem; background: rgba(127,29,29,.08); color: var(--text-secondary); font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; }td { padding: .9rem 1rem; border-top: 1px solid var(--border-light); font-size: .82rem; vertical-align: middle; }td strong,td small { display: block; }td small { margin-top: .2rem; color: var(--text-secondary); }.view-btn { display: inline-flex; align-items: center; gap: .2rem; border: 0; background: transparent; color: #dc2626; font-weight: 800; cursor: pointer; white-space: nowrap; }
.pill { display: inline-flex; padding: .25rem .5rem; border-radius: 999px; background: rgba(100,116,139,.13); color: var(--text-primary); font-size: .68rem; text-transform: uppercase; }.pill.resolved,.pill.verified,.pill.accepted,.pill.deployed { color: #15803d; background: rgba(22,163,74,.12); }.pill.cancelled,.pill.declined,.pill.rejected { color: #dc2626; background: rgba(220,38,38,.12); }.pill.responding,.pill.on_scene,.pill.assigned,.pill.dispatching,.pill.under_review { color: #c2410c; background: rgba(249,115,22,.13); }.severity { font-weight: 700; }.severity.critical,.severity.high { color: #dc2626; }.severity.medium { color: #d97706; }.severity.low { color: #15803d; }
.table-card footer { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .8rem 1rem; border-top: 1px solid var(--border-light); color: var(--text-secondary); font-size: .78rem; }.table-card footer div { display: flex; align-items: center; gap: .6rem; }.table-card footer button { padding: .45rem .7rem; border: 1px solid var(--border-light); border-radius: 8px; background: var(--bg-primary); color: var(--text-primary); cursor: pointer; }.table-card footer button:disabled { opacity: .45; }.empty { text-align: center; padding: 3rem; }.empty svg,.empty strong,.empty span { display: block; margin: .3rem auto; }.empty svg { color: #dc2626; }.empty span { color: var(--text-secondary); }
.loading-list { padding: 1rem; }.loading-list i { display: block; height: 58px; margin-bottom: .6rem; border-radius: 9px; background: linear-gradient(90deg,var(--bg-primary),rgba(148,163,184,.12),var(--bg-primary)); background-size: 200% 100%; animation: shimmer 1.4s infinite; }
.drawer-overlay { position: fixed; inset: 0; z-index: 300; display: flex; justify-content: flex-end; background: rgba(17,5,5,.68); backdrop-filter: blur(3px); }.record-drawer { width: min(960px,94vw); height: 100vh; overflow: auto; background: var(--bg-primary); box-shadow: -14px 0 40px rgba(0,0,0,.3); }.record-drawer > header { position: sticky; top: 0; z-index: 5; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding: 1.25rem 1.5rem; color: white; background: linear-gradient(120deg,#450a0a,#991b1b); }.record-drawer > header span { font-size: .68rem; text-transform: uppercase; letter-spacing: .09em; opacity: .8; }.record-drawer > header h2 { margin: .25rem 0; font-size: 1.35rem; }.record-drawer > header p { margin: 0; opacity: .85; }.record-drawer > header button { display: grid; place-items: center; width: 38px; height: 38px; border: 1px solid rgba(255,255,255,.3); border-radius: 10px; background: rgba(255,255,255,.1); color: white; cursor: pointer; }
.drawer-body { padding: 1.25rem; }.detail-loading { display: flex; align-items: center; justify-content: center; gap: .7rem; min-height: 50vh; color: var(--text-secondary); }.record-banner { display: grid; grid-template-columns: repeat(4,1fr); gap: .7rem; margin-bottom: 1rem; }.record-banner div { padding: .8rem; border-radius: 11px; background: var(--bg-secondary); border: 1px solid var(--border-light); }.record-banner span,.record-banner strong { display: block; }.record-banner span { color: var(--text-secondary); font-size: .68rem; text-transform: uppercase; }.record-banner strong { margin-top: .2rem; font-size: .85rem; }
.record-section { margin-bottom: 1rem; overflow: hidden; border: 1px solid var(--border-light); border-radius: 13px; background: var(--bg-secondary); }.record-section > header { display: flex; align-items: center; gap: .7rem; padding: .85rem 1rem; border-bottom: 1px solid var(--border-light); }.section-icon { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 9px; background: rgba(185,28,28,.12); color: #dc2626; }.section-icon svg { width: 18px; }.record-section h3 { margin: 0; font-size: .95rem; }.record-section header p { margin: .15rem 0 0; color: var(--text-secondary); font-size: .72rem; }.section-body { padding: 1rem; }.facts,.time-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: .75rem; }.time-grid { margin-top: .8rem; grid-template-columns: repeat(4,1fr); }.fact span,.fact strong { display: block; }.fact span { color: var(--text-secondary); font-size: .68rem; text-transform: uppercase; letter-spacing: .03em; }.fact strong { margin-top: .2rem; font-size: .8rem; overflow-wrap: anywhere; }
.nested-card { padding: .9rem; margin-bottom: .75rem; border: 1px solid var(--border-light); border-radius: 10px; background: var(--bg-primary); }.nested-card:last-child { margin-bottom: 0; }.card-title { display: flex; justify-content: space-between; gap: .75rem; margin-bottom: .75rem; }.card-title span,.card-title strong { display: block; }.card-title span { color: var(--text-secondary); font-size: .7rem; }.card-title span b { margin-left: .3rem; color: #dc2626; }.description { padding: .7rem; border-left: 3px solid #b91c1c; background: rgba(127,29,29,.06); font-size: .8rem; line-height: 1.5; }.decision-grid,.resource-columns { display: grid; grid-template-columns: repeat(2,1fr); gap: .75rem; margin-top: .8rem; }.decision-grid > div,.claim-box { padding: .7rem; border-radius: 9px; background: rgba(127,29,29,.06); }.decision-grid span,.decision-grid strong,.decision-grid small { display: block; }.decision-grid span,.decision-grid small { color: var(--text-secondary); font-size: .7rem; }.decision-grid strong { margin: .2rem 0; font-size: .79rem; }
.claim-box { margin-bottom: .8rem; }.claim-box > span { display: block; margin-bottom: .4rem; color: var(--text-secondary); font-size: .7rem; text-transform: uppercase; }.claim-box p { display: flex; justify-content: space-between; gap: .7rem; margin: .35rem 0; font-size: .78rem; }.claim-box small { color: var(--text-secondary); }.claim-box em,.resource-columns em { color: var(--text-secondary); font-size: .75rem; }.resource-columns h4 { display: flex; align-items: center; gap: .4rem; margin: 0 0 .5rem; font-size: .78rem; }.resource-columns p { margin: .35rem 0; }.resource-columns p strong,.resource-columns p span { display: block; font-size: .75rem; }.resource-columns p span { color: var(--text-secondary); }
.assignment-list article { display: grid; grid-template-columns: 1.2fr .9fr 1fr; gap: .8rem; padding: .7rem 0; border-bottom: 1px solid var(--border-light); }.assignment-list article:last-child { border-bottom: 0; }.assignment-list strong,.assignment-list small,.assignment-list span { display: block; }.assignment-list small { margin-top: .15rem; color: var(--text-secondary); font-size: .7rem; }.assignment-list span { font-weight: 700; font-size: .75rem; }.empty-inline { color: var(--text-secondary); font-size: .8rem; font-style: italic; }
.timeline { list-style: none; padding: 0; margin: 0; }.timeline li { position: relative; display: grid; grid-template-columns: 7px 145px 1fr; gap: .8rem; padding-bottom: 1rem; }.timeline li::before { content: ""; position: absolute; left: 3px; top: 9px; bottom: -2px; width: 1px; background: var(--border-light); }.timeline li:last-child::before { display: none; }.timeline i { width: 7px; height: 7px; margin-top: 5px; border-radius: 50%; background: #dc2626; }.timeline time { color: var(--text-secondary); font-size: .68rem; }.timeline strong,.timeline span,.timeline small { display: block; }.timeline strong { font-size: .78rem; }.timeline span,.timeline small { margin-top: .2rem; color: var(--text-secondary); font-size: .72rem; line-height: 1.4; }
.spin { animation: spin .9s linear infinite; }@keyframes spin { to { transform: rotate(360deg); } }@keyframes shimmer { to { background-position: -200% 0; } }
@media (max-width: 1200px) { .filters { grid-template-columns: repeat(4,1fr); }.search-field { grid-column: span 2; }.filter-actions { grid-column: span 2; }.facts { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 768px) { .content { padding: 1rem; }.scope-bar,.register-heading { align-items: flex-start; flex-direction: column; }.register-heading p { text-align: left; }.filters { grid-template-columns: repeat(2,1fr); }.search-field,.filter-actions { grid-column: 1/-1; }.filter-actions .action-btn { flex: 1; }.record-drawer { width: 100vw; }.record-banner,.time-grid { grid-template-columns: repeat(2,1fr); }.facts,.decision-grid,.resource-columns { grid-template-columns: 1fr; }.assignment-list article { grid-template-columns: 1fr; }.timeline li { grid-template-columns: 7px 1fr; }.timeline time { grid-column: 2; }.table-card footer { align-items: flex-start; flex-direction: column; } }
@media (max-width: 480px) { .filters,.record-banner { grid-template-columns: 1fr; }.search-field { grid-column: auto; }.record-drawer > header,.drawer-body { padding: 1rem; }.facts,.time-grid { grid-template-columns: 1fr; }.claim-box p { flex-direction: column; } }
</style>
