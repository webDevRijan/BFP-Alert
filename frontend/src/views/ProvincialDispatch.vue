<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar :title="t('title')" :theme="theme" :toggle-sidebar="toggleSidebar" :toggle-theme="toggleTheme" />
      <main class="content">
        <section class="command-strip">
          <div><span>{{ t('waiting') }}</span><strong>{{ queue.length }}</strong></div>
          <div><span>{{ t('unclaimed') }}</span><strong>{{ queue.filter(i => !i.dispatch_claim?.active).length }}</strong></div>
          <div><span>{{ t('readyStations') }}</span><strong>{{ stations.filter(s => s.readiness.status === 'ready').length }}</strong></div>
          <div><span>{{ t('activeResponse') }}</span><strong>{{ queue.filter(i => ['responding','on_scene'].includes(i.status)).length }}</strong></div>
        </section>

        <section class="toolbar">
          <label class="search"><Search :size="17" /><input v-model.trim="search" :placeholder="t('search')" @keyup.enter="loadQueue" /></label>
          <button class="ghost" type="button" @click="refresh"><RefreshCw :size="16" />{{ t('refresh') }}</button>
        </section>

        <div class="workspace">
          <section class="queue panel">
            <div class="panel-head"><div><span class="eyebrow">{{ t('provincialQueue') }}</span><h2>{{ t('verifiedIncidents') }}</h2></div></div>
            <template v-if="loading">
              <div v-for="n in 5" :key="n" class="incident-row skeleton-row"><i></i><div><span></span><span></span></div></div>
            </template>
            <button v-for="incident in queue" v-else :key="incident.id" class="incident-row" :class="{selected:selected?.id===incident.id}" type="button" @click="selectIncident(incident)">
              <span class="priority" :class="incident.priority"><Flame :size="18" /></span>
              <div class="incident-copy"><strong>{{ incident.incident_number }}</strong><span>{{ incident.title }}</span><small><MapPin :size="12" />{{ incident.location?.barangay || incident.location?.address || t('unknownLocation') }}</small></div>
              <div class="row-state"><StatusBadge :status="incident.status" /><small v-if="incident.dispatch_claim?.active">{{ incident.dispatch_claim.owner?.name || t('claimed') }}</small><small v-else>{{ t('available') }}</small></div>
            </button>
            <div v-if="!loading && !queue.length" class="empty"><RadioTower :size="35" /><h3>{{ t('noIncidents') }}</h3><p>{{ t('noIncidentsCopy') }}</p></div>
          </section>

          <section class="detail panel">
            <div v-if="detailLoading" class="detail-skeleton"><div v-for="n in 8" :key="n"></div></div>
            <div v-else-if="selected">
              <div class="detail-hero"><div><span class="eyebrow">{{ selected.incident_number }}</span><h2>{{ selected.title }}</h2><p>{{ selected.location?.address || selected.location?.barangay }}</p></div><StatusBadge :status="selected.status" /></div>

              <div class="claim-card" :class="{mine:selected.dispatch_claim?.owned_by_viewer}">
                <LockKeyhole :size="18" />
                <div v-if="selected.dispatch_claim?.active"><strong>{{ selected.dispatch_claim.owner?.name }}</strong><span>{{ selected.dispatch_claim.owner?.role_label }}</span><small>{{ t('expires') }} {{ formatDateTime(selected.dispatch_claim.expires_at) }}</small></div>
                <div v-else><strong>{{ t('unclaimedDispatch') }}</strong><span>{{ t('claimBefore') }}</span></div>
                <button v-if="selected.dispatch_capabilities?.can_claim" class="primary" type="button" @click="claimSelected"><Hand :size="15" />{{ t('claim') }}</button>
                <button v-if="selected.dispatch_capabilities?.can_take_over" class="ghost" type="button" @click="askTakeOver">{{ t('takeOver') }}</button>
                <button v-if="selected.dispatch_capabilities?.can_coordinate" class="ghost" type="button" @click="askRelease">{{ t('release') }}</button>
              </div>

              <section class="advisor">
                <div class="section-head"><div><span class="eyebrow">{{ t('advisoryOnly') }}</span><h3>{{ t('advisor') }}</h3></div><button class="ghost" type="button" :disabled="!selected.dispatch_capabilities?.can_coordinate || advisorBusy" @click="generateAdvice"><BrainCircuit :size="16" />{{ advisorBusy ? t('analyzing') : t('compare') }}</button></div>
                <p class="guardrail"><ShieldCheck :size="15" />{{ t('guardrail') }}</p>
                <div class="recommendations">
                  <label v-for="item in recommendations" :key="item.station.id" class="recommendation" :class="{chosen:selectedStations.includes(item.station.id)}">
                    <input v-model="selectedStations" type="checkbox" :value="item.station.id" :disabled="!selected.dispatch_capabilities?.can_coordinate" />
                    <div><strong>{{ item.station.name }}</strong><span>{{ item.station.municipality_city }}</span><small>{{ item.distance_km ?? '—' }} km · {{ item.estimated_eta_minutes ?? '—' }} min ETA · {{ item.factors.available_trucks }} trucks · {{ item.factors.available_personnel }} personnel</small></div>
                    <b>{{ Math.round(item.score) }}</b>
                  </label>
                </div>
                <label v-if="selected.dispatch_capabilities?.can_coordinate" class="notes"><span>{{ t('coordinationNote') }}</span><textarea v-model.trim="dispatchNote" rows="3" :placeholder="t('notePlaceholder')"></textarea></label>
                <button v-if="selected.dispatch_capabilities?.can_coordinate" class="primary dispatch-button" type="button" :disabled="!selectedStations.length" @click="askAssign"><Send :size="16" />{{ t('assignStations') }}</button>
              </section>

              <section v-if="selected.station_assignments?.length" class="station-assignments"><h3>{{ t('assignedStations') }}</h3><article v-for="assignment in selected.station_assignments" :key="assignment.id"><Building2 :size="18" /><div><strong>{{ assignment.station?.name }}</strong><span>{{ assignment.assignment_type.replaceAll('_',' ') }}</span></div><StatusBadge :status="assignment.status" /></article></section>
            </div>
            <div v-else class="empty large"><MousePointerClick :size="38" /><h3>{{ t('selectIncident') }}</h3><p>{{ t('selectIncidentCopy') }}</p></div>
          </section>
        </div>
      </main>

      <ConfirmationModal v-model="confirm.open" :variant="confirm.variant" :title="confirm.title" :description="confirm.description" :confirm-text="confirm.confirmText" :require-text="confirm.requireText" :loading="busy" :close-on-confirm="false" @confirm="runConfirm" />
      <NotificationModal v-model="notice.open" :variant="notice.variant" :title="notice.title" :message="notice.message" />
    </div>
  </AdminLayout>
</template>

<script setup>
import { onBeforeUnmount,onMounted,reactive,ref } from "vue";
import { useRoute } from "vue-router";
import { BrainCircuit,Building2,Flame,Hand,LockKeyhole,MapPin,MousePointerClick,RadioTower,RefreshCw,Search,Send,ShieldCheck } from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { subscribeOperations } from "../realtime/echo";
import { firstApiError,formatDateTime } from "../utils/incidentUi";
import { assignDispatchStations,claimDispatch,fetchDispatchIncident,fetchDispatchQueue,fetchStationReadiness,generateDispatchRecommendations,releaseDispatch,takeOverDispatch } from "../services/operations";
import "../styles/bfpTypography.css";

const {theme,toggleTheme}=useTheme();
const route=useRoute();
const {t}=useI18n({en:{title:"Provincial Dispatch",waiting:"Queue",unclaimed:"Unclaimed",readyStations:"Ready stations",activeResponse:"Active response",search:"Search incident, barangay, or reference",refresh:"Refresh",provincialQueue:"Provincial operations",verifiedIncidents:"Verified incidents",unknownLocation:"Location unavailable",claimed:"Claimed",available:"Available to claim",noIncidents:"Queue is clear",noIncidentsCopy:"Newly verified incidents will appear here.",expires:"Expires",unclaimedDispatch:"Dispatch is not claimed",claimBefore:"Claim it before running recommendations or assigning stations.",claim:"Claim dispatch",takeOver:"Take over",release:"Release",advisoryOnly:"Advisory only",advisor:"AI Dispatch Advisor",analyzing:"Analyzing",compare:"Compare stations",guardrail:"Recommendations compare readiness, resources, distance, workload, and coverage. BFP makes the final assignment.",coordinationNote:"Coordination note",notePlaceholder:"Mutual-aid need, hazards, water support, or coverage instruction",assignStations:"Assign selected stations",assignedStations:"Assigned stations",selectIncident:"Select an incident",selectIncidentCopy:"Review the verified report, claim dispatch, compare stations, and issue assignments."},fil:{title:"Panlalawigang Dispatch",waiting:"Nasa pila",unclaimed:"Walang may hawak",readyStations:"Handang estasyon",activeResponse:"Aktibong tugon",search:"Hanapin ang insidente, barangay, o reference",refresh:"I-refresh",provincialQueue:"Operasyong panlalawigan",verifiedIncidents:"Beripikadong insidente",unknownLocation:"Walang lokasyon",claimed:"May humawak",available:"Maaaring kunin",noIncidents:"Walang laman ang pila",noIncidentsCopy:"Lalabas dito ang bagong beripikadong insidente.",expires:"Magtatapos",unclaimedDispatch:"Wala pang may hawak ng dispatch",claimBefore:"Kunin muna bago magrekomenda o magtalaga ng estasyon.",claim:"Kunin ang dispatch",takeOver:"Palitan ang may hawak",release:"Ibalik",advisoryOnly:"Payo lamang",advisor:"AI Dispatch Advisor",analyzing:"Sinusuri",compare:"Ihambing ang mga estasyon",guardrail:"Inihahambing ang kahandaan, resources, layo, workload, at coverage. BFP ang gumagawa ng pasya.",coordinationNote:"Tala sa koordinasyon",notePlaceholder:"Mutual aid, panganib, tubig, o tagubilin",assignStations:"Italaga ang mga estasyon",assignedStations:"Nakatakdang estasyon",selectIncident:"Pumili ng insidente",selectIncidentCopy:"Suriin, kunin ang dispatch, ihambing ang estasyon, at magtalaga."}});
const queue=ref([]),stations=ref([]),selected=ref(null),recommendations=ref([]),selectedStations=ref([]);
const search=ref(""),dispatchNote=ref(""),loading=ref(true),detailLoading=ref(false),advisorBusy=ref(false),busy=ref(false);
const notice=reactive({open:false,variant:"info",title:"",message:""});
const confirm=reactive({open:false,variant:"warning",title:"",description:"",confirmText:"Confirm",requireText:"",action:null});
let off=null;
function notify(variant,title,message){Object.assign(notice,{open:true,variant,title,message});}
function ask(config){Object.assign(confirm,{open:true,variant:config.variant||"warning",title:config.title,description:config.description,confirmText:config.confirmText||"Confirm",requireText:config.requireText||"",action:config.action});}
async function loadQueue(silent=false){if(!silent)loading.value=true;try{const data=await fetchDispatchQueue({search:search.value||undefined,per_page:80});queue.value=data.incidents||[];}catch(error){notify("error","Unable to load dispatch",firstApiError(error,"The provincial dispatch queue could not be loaded."));}finally{loading.value=false;}}
async function loadStations(){try{const data=await fetchStationReadiness();stations.value=data.stations||[];}catch{stations.value=[];}}
async function selectIncident(item){detailLoading.value=true;try{const data=await fetchDispatchIncident(item.id);selected.value=data.incident;recommendations.value=selected.value.dispatch_recommendations||[];selectedStations.value=[];}catch(error){notify("error","Unable to load incident",firstApiError(error,"Incident details could not be loaded."));}finally{detailLoading.value=false;}}
async function refresh(){await Promise.all([loadQueue(true),loadStations()]);if(selected.value)await selectIncident(selected.value);}
async function claimSelected(){busy.value=true;try{const data=await claimDispatch(selected.value.id);selected.value=data.incident;notify("success","Dispatch claimed",data.message);await loadQueue(true);}catch(error){notify("error","Claim failed",firstApiError(error,"Another operations administrator may have claimed this incident."));await refresh();}finally{busy.value=false;}}
async function generateAdvice(){advisorBusy.value=true;try{const data=await generateDispatchRecommendations(selected.value.id);recommendations.value=data.recommendations||[];notify("success","Station comparison ready","The advisor ranked available stations. Review the factors before assigning.");}catch(error){notify("error","Advisor unavailable",firstApiError(error,"You may still coordinate dispatch manually."));}finally{advisorBusy.value=false;}}
function askAssign(){ask({variant:"primary",title:"Assign selected stations?",description:"The first station becomes primary and the remaining stations are recorded as mutual aid. Municipal administrators will receive the assignment.",confirmText:"Assign Stations",requireText:"ASSIGN",action:async()=>{const data=await assignDispatchStations(selected.value.id,selectedStations.value,dispatchNote.value);selected.value=data.incident;notify("success","Stations assigned",data.message);await loadQueue(true);}});}
function askRelease(){ask({title:"Release dispatch coordination?",description:"This incident will return to the provincial dispatch queue.",confirmText:"Release",action:async()=>{const data=await releaseDispatch(selected.value.id);selected.value=data.incident;notify("success","Dispatch released",data.message);await loadQueue(true);}});}
function askTakeOver(){ask({title:"Take over dispatch?",description:"The reason is preserved in the incident timeline. Enter a coordination note first, then confirm.",confirmText:"Take Over",requireText:"TAKE OVER",action:async()=>{if(dispatchNote.value.length<5)throw new Error("Enter a takeover reason in the coordination note.");const data=await takeOverDispatch(selected.value.id,dispatchNote.value);selected.value=data.incident;notify("success","Dispatch transferred",data.message);}});}
async function runConfirm({close}){busy.value=true;try{await confirm.action?.();close();}catch(error){notify("error","Action failed",firstApiError(error,error.message||"The action could not be completed."));}finally{busy.value=false;}}
onMounted(async()=>{await Promise.all([loadQueue(),loadStations()]);const requested=queue.value.find(item=>String(item.id)===String(route.query.incident||""));if(requested)await selectIncident(requested);off=subscribeOperations({onIncident:()=>loadQueue(true)});});
onBeforeUnmount(()=>off?.());
</script>

<style scoped>
.page{height:100vh;overflow:auto;background:var(--bg-primary);color:var(--text-primary)}.content{width:min(1480px,100%);margin:auto;padding:1.5rem}.command-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:.7rem;margin-bottom:1rem}.command-strip div,.panel{border:1px solid var(--border-light);background:var(--bg-secondary);border-radius:14px}.command-strip div{display:flex;justify-content:space-between;align-items:center;padding:.85rem}.command-strip span{color:var(--text-secondary);font-size:.75rem}.command-strip strong{font-size:1.3rem}.toolbar{display:flex;gap:.65rem;margin-bottom:1rem}.search{display:flex;align-items:center;gap:.45rem;flex:1;padding:0 .75rem;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-secondary)}.search input{width:100%;border:0;outline:0;padding:.72rem 0;background:transparent;color:var(--text-primary)}button{font:inherit}.ghost,.primary{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;padding:.62rem .78rem;border-radius:9px;font-weight:750;cursor:pointer}.ghost{border:1px solid var(--border-light);background:var(--bg-secondary);color:var(--text-primary)}.primary{border:1px solid #e63946;background:#e63946;color:white}.primary:disabled,.ghost:disabled{opacity:.5;cursor:not-allowed}.workspace{display:grid;grid-template-columns:minmax(330px,420px) minmax(0,1fr);gap:1rem;align-items:start}.panel{overflow:hidden}.queue{max-height:calc(100vh - 230px);overflow:auto}.panel-head,.detail-hero,.section-head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;padding:1rem;border-bottom:1px solid var(--border-light)}h2,h3,p{margin:0}.eyebrow{color:#e63946;font-size:.67rem;font-weight:850;text-transform:uppercase}.incident-row{width:100%;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.7rem;align-items:center;padding:.85rem;border:0;border-bottom:1px solid var(--border-light);background:transparent;color:inherit;text-align:left;cursor:pointer}.incident-row:hover,.incident-row.selected{background:var(--bg-tertiary)}.priority{display:grid;width:40px;height:40px;place-items:center;border-radius:10px;background:rgba(230,57,70,.1);color:#e63946}.priority.critical{background:#e63946;color:white}.incident-copy,.row-state{display:grid;gap:.18rem}.incident-copy span,.incident-copy small,.row-state small,.detail-hero p{color:var(--text-secondary);font-size:.72rem}.incident-copy small{display:flex;align-items:center;gap:.2rem}.row-state{justify-items:end}.detail{min-height:620px}.claim-card{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.7rem;align-items:center;margin:1rem;padding:.85rem;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-tertiary)}.claim-card.mine{border-color:rgba(230,57,70,.45)}.claim-card div{display:grid;gap:.12rem}.claim-card span,.claim-card small{color:var(--text-secondary);font-size:.72rem}.advisor,.station-assignments{padding:0 1rem 1rem}.advisor .section-head{padding:1rem 0}.guardrail{display:flex;gap:.45rem;margin:.8rem 0;padding:.7rem;border-radius:10px;background:rgba(230,57,70,.07);color:var(--text-secondary);font-size:.75rem}.recommendations{display:grid;gap:.55rem}.recommendation{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.7rem;align-items:center;padding:.75rem;border:1px solid var(--border-light);border-radius:11px;cursor:pointer}.recommendation.chosen{border-color:#e63946;background:rgba(230,57,70,.05)}.recommendation div{display:grid;gap:.15rem}.recommendation span,.recommendation small{color:var(--text-secondary);font-size:.7rem}.recommendation b{display:grid;width:38px;height:38px;place-items:center;border-radius:50%;background:var(--bg-tertiary);color:#e63946}.notes{display:grid;gap:.35rem;margin-top:.8rem;font-size:.75rem;font-weight:700}.notes textarea{resize:vertical;padding:.7rem;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-primary);color:var(--text-primary)}.dispatch-button{width:100%;margin-top:.7rem}.station-assignments h3{margin:.7rem 0}.station-assignments article{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.6rem;align-items:center;padding:.65rem 0;border-top:1px solid var(--border-light)}.station-assignments article div{display:grid}.station-assignments article span{color:var(--text-secondary);font-size:.7rem}.empty{display:grid;min-height:260px;place-content:center;justify-items:center;gap:.4rem;padding:1rem;color:var(--text-secondary);text-align:center}.empty.large{min-height:600px}.skeleton-row i,.skeleton-row div span,.detail-skeleton div{display:block;height:13px;border-radius:7px;background:var(--bg-tertiary);animation:pulse 1.3s ease-in-out infinite}.skeleton-row i{width:40px;height:40px}.skeleton-row div span{width:190px;margin:.3rem}.detail-skeleton{display:grid;gap:.7rem;padding:1rem}.detail-skeleton div{height:50px}@keyframes pulse{50%{opacity:.45}}@media(max-width:920px){.workspace{grid-template-columns:1fr}.queue{max-height:520px}.command-strip{grid-template-columns:repeat(2,1fr)}}@media(max-width:560px){.content{padding:1rem}.command-strip{grid-template-columns:1fr}.toolbar{flex-direction:column}.claim-card{grid-template-columns:auto 1fr}.claim-card button{grid-column:1/-1}.recommendation{grid-template-columns:auto 1fr}.recommendation b{grid-column:2}.detail-hero{flex-direction:column}}
</style>
