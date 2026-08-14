<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page">
      <PageHeaderBar :title="t('title')" :theme="theme" :toggle-sidebar="toggleSidebar" :toggle-theme="toggleTheme" />
      <main class="content">
        <section class="communication-shell">
          <aside class="threads">
            <div class="threads-head"><div><span>{{ t('operations') }}</span><h2>{{ t('incidentChannels') }}</h2></div><button type="button" title="Refresh" @click="loadThreads"><RefreshCw :size="16" /></button></div>
            <label class="search"><Search :size="16" /><input v-model.trim="search" :placeholder="t('search')" /></label>
            <div v-if="loading" class="thread-list"><article v-for="n in 7" :key="n" class="thread skeleton"><i></i><div><span></span><span></span></div></article></div>
            <div v-else class="thread-list">
              <button v-for="thread in filteredThreads" :key="thread.incident_id" type="button" class="thread" :class="{active:selected?.incident_id===thread.incident_id}" @click="selectThread(thread)">
                <span class="thread-icon"><RadioTower :size="17" /></span>
                <div><strong>{{ thread.incident_number }}</strong><span>{{ thread.title }}</span><small>{{ thread.stations.map(s=>s.name).filter(Boolean).join(' · ') || t('provincial') }}</small></div>
                <StatusBadge :status="thread.status" />
              </button>
              <div v-if="!filteredThreads.length" class="empty"><MessagesSquare :size="32" /><p>{{ t('none') }}</p></div>
            </div>
          </aside>

          <section class="conversation">
            <template v-if="selected">
              <header class="conversation-head"><div><span>{{ selected.incident_number }}</span><h2>{{ selected.title }}</h2><small>{{ selected.stations.map(s=>s.name).filter(Boolean).join(' · ') }}</small></div><StatusBadge :status="selected.status" /></header>
              <div ref="messagePane" class="messages">
                <div v-if="messageLoading" class="message-loading"><div v-for="n in 6" :key="n"></div></div>
                <article v-for="message in messages" v-else :key="message.id" class="message" :class="{system:message.is_system_message}">
                  <span class="avatar">{{ initials(message.sender_name_snapshot) }}</span>
                  <div><header><strong>{{ message.sender_name_snapshot }}</strong><span>{{ roleLabel(message.sender_role_snapshot) }}<template v-if="message.sender_rank_snapshot"> · {{ message.sender_rank_snapshot }}</template></span><time>{{ formatDateTime(message.created_at) }}</time></header><p>{{ message.message }}</p></div>
                </article>
                <div v-if="!messageLoading && !messages.length" class="empty messages-empty"><MessageCircle :size="32" /><p>{{ t('start') }}</p></div>
              </div>
              <form class="composer" @submit.prevent="send"><textarea v-model.trim="draft" rows="2" :placeholder="t('placeholder')" @keydown.ctrl.enter.prevent="send"></textarea><button class="send" type="submit" :disabled="sending || !draft"><LoaderCircle v-if="sending" :size="17" class="spin" /><Send v-else :size="17" />{{ t('send') }}</button></form>
            </template>
            <div v-else class="empty conversation-empty"><MessagesSquare :size="42" /><h3>{{ t('select') }}</h3><p>{{ t('selectCopy') }}</p></div>
          </section>
        </section>
      </main>
      <NotificationModal v-model="notice.open" :variant="notice.variant" :title="notice.title" :message="notice.message" />
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed,nextTick,onBeforeUnmount,onMounted,reactive,ref } from "vue";
import { useRoute } from "vue-router";
import { LoaderCircle,MessageCircle,MessagesSquare,RadioTower,RefreshCw,Search,Send } from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import StatusBadge from "../components/StatusBadge.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { subscribeOperations } from "../realtime/echo";
import { roleLabel } from "../constants/roles";
import { firstApiError,formatDateTime } from "../utils/incidentUi";
import { fetchCommunicationThreads,fetchIncidentMessages,sendIncidentMessage } from "../services/operations";
import "../styles/bfpTypography.css";
const {theme,toggleTheme}=useTheme();
const route=useRoute();
const {t}=useI18n({en:{title:"BFP Communication",operations:"Operational channels",incidentChannels:"Incident communication",search:"Search incident or station",provincial:"Provincial Operations",none:"No active incident channels.",start:"No messages yet. Start the operational update.",placeholder:"Share a concise operational update…",send:"Send",select:"Select an incident channel",selectCopy:"Messages preserve the sender’s name, rank, operational role, and station at the time sent."},fil:{title:"Komunikasyon ng BFP",operations:"Mga channel ng operasyon",incidentChannels:"Komunikasyon sa insidente",search:"Hanapin ang insidente o estasyon",provincial:"Operasyong Panlalawigan",none:"Walang aktibong channel.",start:"Wala pang mensahe. Magsimula ng update.",placeholder:"Magpadala ng maikling update sa operasyon…",send:"Ipadala",select:"Pumili ng channel",selectCopy:"Naka-save ang pangalan, ranggo, tungkulin, at estasyon ng nagpadala."}});
const threads=ref([]),selected=ref(null),messages=ref([]),search=ref(""),draft=ref(""),loading=ref(true),messageLoading=ref(false),sending=ref(false),messagePane=ref(null);
const notice=reactive({open:false,variant:"error",title:"",message:""});let off=null;
const filteredThreads=computed(()=>{const q=search.value.toLowerCase();return !q?threads.value:threads.value.filter(item=>[item.incident_number,item.title,...item.stations.map(s=>s.name)].join(' ').toLowerCase().includes(q));});
function initials(name){return String(name||"BFP").split(/\s+/).slice(0,2).map(v=>v[0]).join("").toUpperCase();}
function notify(variant,title,message){Object.assign(notice,{open:true,variant,title,message});}
async function loadThreads(silent=false){if(!silent)loading.value=true;try{const data=await fetchCommunicationThreads();threads.value=data.threads||[];if(selected.value){const fresh=threads.value.find(t=>t.incident_id===selected.value.incident_id);if(fresh)selected.value=fresh;}}catch(error){notify("error","Unable to load communication",firstApiError(error,"Operational channels could not be loaded."));}finally{loading.value=false;}}
async function selectThread(thread){selected.value=thread;messageLoading.value=true;try{const data=await fetchIncidentMessages(thread.incident_id,{per_page:100});messages.value=data.messages||[];await nextTick();messagePane.value?.scrollTo({top:messagePane.value.scrollHeight});}catch(error){notify("error","Unable to load messages",firstApiError(error,"Messages could not be loaded."));}finally{messageLoading.value=false;}}
async function send(){if(!draft.value||sending.value)return;const text=draft.value;sending.value=true;try{const data=await sendIncidentMessage(selected.value.incident_id,text);messages.value.push(data.data);draft.value="";await nextTick();messagePane.value?.scrollTo({top:messagePane.value.scrollHeight,behavior:"smooth"});}catch(error){notify("error","Message not sent",firstApiError(error,"The operational message could not be sent."));}finally{sending.value=false;}}
onMounted(async()=>{await loadThreads();const requested=threads.value.find(item=>String(item.incident_id)===String(route.query.incident||""));if(requested)await selectThread(requested);off=subscribeOperations({onIncident:async()=>{await loadThreads(true);if(selected.value)await selectThread(selected.value);}});});onBeforeUnmount(()=>off?.());
</script>

<style scoped>
.page{height:100vh;overflow:auto;background:var(--bg-primary);color:var(--text-primary)}.content{width:min(1450px,100%);margin:auto;padding:1.5rem}.communication-shell{display:grid;grid-template-columns:380px minmax(0,1fr);min-height:calc(100vh - 125px);overflow:hidden;border:1px solid var(--border-light);border-radius:15px;background:var(--bg-secondary)}.threads{border-right:1px solid var(--border-light);overflow:hidden}.threads-head,.conversation-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.7rem;padding:1rem;border-bottom:1px solid var(--border-light)}.threads-head span,.conversation-head span{color:#e63946;font-size:.67rem;font-weight:850;text-transform:uppercase}.threads-head h2,.conversation-head h2{margin:.15rem 0}.threads-head button{display:grid;width:34px;height:34px;place-items:center;border:1px solid var(--border-light);border-radius:8px;background:var(--bg-primary);color:inherit;cursor:pointer}.search{display:flex;align-items:center;gap:.4rem;margin:.8rem;padding:0 .7rem;border:1px solid var(--border-light);border-radius:9px;background:var(--bg-primary)}.search input{width:100%;padding:.65rem 0;border:0;outline:0;background:transparent;color:inherit}.thread-list{max-height:calc(100vh - 230px);overflow:auto}.thread{width:100%;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.65rem;align-items:center;padding:.8rem;border:0;border-top:1px solid var(--border-light);background:transparent;color:inherit;text-align:left;cursor:pointer}.thread:hover,.thread.active{background:var(--bg-tertiary)}.thread-icon{display:grid;width:38px;height:38px;place-items:center;border-radius:10px;background:rgba(230,57,70,.1);color:#e63946}.thread div{display:grid;gap:.12rem;min-width:0}.thread div span,.thread small,.conversation-head small{overflow:hidden;color:var(--text-secondary);font-size:.7rem;text-overflow:ellipsis;white-space:nowrap}.conversation{display:flex;min-width:0;flex-direction:column}.messages{flex:1;min-height:450px;max-height:calc(100vh - 280px);overflow:auto;padding:1rem}.message{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.7rem;padding:.7rem 0}.avatar{display:grid;width:34px;height:34px;place-items:center;border-radius:50%;background:var(--bg-tertiary);color:#e63946;font-size:.7rem;font-weight:850}.message>div{min-width:0;padding:.7rem;border:1px solid var(--border-light);border-radius:0 12px 12px 12px;background:var(--bg-primary)}.message.system>div{border-left:3px solid #e63946;background:rgba(230,57,70,.05)}.message header{display:flex;gap:.45rem;align-items:baseline;flex-wrap:wrap}.message header span,.message time{color:var(--text-secondary);font-size:.66rem}.message time{margin-left:auto}.message p{margin:.4rem 0 0;white-space:pre-wrap}.composer{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.6rem;padding:1rem;border-top:1px solid var(--border-light)}.composer textarea{resize:none;padding:.7rem;border:1px solid var(--border-light);border-radius:10px;background:var(--bg-primary);color:inherit}.send{display:inline-flex;align-items:center;gap:.4rem;padding:.65rem 1rem;border:0;border-radius:9px;background:#e63946;color:#fff;font-weight:800;cursor:pointer}.send:disabled{opacity:.5}.empty{display:grid;place-content:center;justify-items:center;gap:.5rem;min-height:220px;padding:1rem;color:var(--text-secondary);text-align:center}.conversation-empty{min-height:600px}.skeleton i,.skeleton div span,.message-loading div{display:block;border-radius:7px;background:var(--bg-tertiary);animation:pulse 1.3s infinite}.skeleton i{width:38px;height:38px}.skeleton div span{width:190px;height:12px;margin:.2rem}.message-loading{display:grid;gap:.8rem}.message-loading div{width:70%;height:70px}.message-loading div:nth-child(even){margin-left:auto}.spin{animation:spin 1s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}@keyframes pulse{50%{opacity:.45}}@media(max-width:820px){.communication-shell{grid-template-columns:1fr}.threads{border-right:0;border-bottom:1px solid var(--border-light)}.thread-list{max-height:360px}.conversation-empty{min-height:400px}}@media(max-width:520px){.content{padding:1rem}.composer{grid-template-columns:1fr}.send{justify-content:center}.message header{display:grid}.message time{margin:0}}
</style>
