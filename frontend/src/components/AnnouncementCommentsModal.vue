<template>
  <Teleport to="body">
    <Transition name="comments-modal">
      <div v-if="open" class="comments-backdrop" @mousedown.self="requestClose">
        <section
          ref="dialogRef"
          class="comments-dialog"
          :class="{ 'compact-ui': compactLayout, 'reduce-motion-ui': reducedMotion }"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          @keydown.esc="requestClose"
        >
          <header class="comments-header">
            <div class="header-identity">
              <span class="header-icon"><MessagesSquare :size="20" /></span>
              <div>
                <span class="eyebrow">{{ mode === 'admin' ? t('comments.adminEyebrow') : t('comments.citizenEyebrow') }}</span>
                <h2>{{ t('comments.title') }}</h2>
                <p>{{ t('comments.subtitle') }}</p>
              </div>
            </div>
            <button class="close-button" type="button" :aria-label="t('actions.close')" @click="requestClose">
              <span class="close-glyph" aria-hidden="true"></span>
            </button>
          </header>

          <section class="post-context">
            <div class="context-icon"><Megaphone :size="17" /></div>
            <div class="context-copy">
              <div class="context-meta">
                <span><ShieldCheck :size="12" />{{ announcement?.author?.name || t('comments.defaultAuthor') }}</span>
                <span><Clock3 :size="12" />{{ formatDateTime(announcement?.created_at) }}</span>
              </div>
              <strong>{{ announcement?.title || t('comments.defaultTitle') }}</strong>
              <p>{{ truncate(announcement?.content, 180) }}</p>
            </div>
            <span class="comment-count-badge"><MessageCircle :size="13" />{{ Number(announcement?.comments_count || totalComments) }}</span>
          </section>

          <div class="comments-scroll">
            <div v-if="loading" class="comments-skeleton" aria-label="Loading comments">
              <article v-for="n in 4" :key="n" class="skeleton-row">
                <span class="skeleton skeleton-avatar"></span>
                <div>
                  <span class="skeleton skeleton-line medium"></span>
                  <span class="skeleton skeleton-line wide"></span>
                  <span class="skeleton skeleton-line short"></span>
                </div>
              </article>
            </div>

            <div v-else-if="!comments.length" class="comments-empty">
              <span class="empty-icon"><MessageSquareDashed :size="25" /></span>
              <h3>{{ t('comments.emptyTitle') }}</h3>
              <p>{{ mode === 'admin' ? t('comments.emptyAdmin') : t('comments.emptyCitizen') }}</p>
            </div>

            <div v-else class="comments-list">
              <article v-for="comment in comments" :key="comment.id" class="comment-thread">
                <div class="comment-row">
                  <span class="comment-avatar" :class="{ official: comment.is_official }">
                    <ShieldCheck v-if="comment.is_official" :size="16" />
                    <UserRound v-else :size="16" />
                  </span>

                  <div class="comment-main">
                    <div class="comment-card">
                      <header>
                        <div>
                          <strong>{{ comment.name || t('comments.citizen') }}</strong>
                          <span v-if="comment.is_official" class="official-label"><BadgeCheck :size="12" />{{ t('comments.bfpOfficial') }}</span>
                        </div>
                        <time>{{ formatRelative(comment.created_at) }}</time>
                      </header>
                      <p>{{ comment.text }}</p>
                    </div>

                    <div class="comment-actions">
                      <template v-if="mode === 'admin' && !comment.is_official">
                        <button
                          class="text-action"
                          :class="{ liked: comment.liked }"
                          type="button"
                          :disabled="Boolean(likePending[comment.id])"
                          @click="toggleLike(comment)"
                        >
                          <LoaderCircle v-if="likePending[comment.id]" :size="13" class="spinning" />
                          <Heart v-else :size="13" :fill="comment.liked ? 'currentColor' : 'none'" />
                          {{ comment.liked ? t('comments.liked') : t('comments.like') }}
                        </button>
                        <button class="text-action" type="button" @click="startReply(comment)"><Reply :size="13" />{{ t('comments.reply') }}</button>
                      </template>
                      <span v-if="Number(comment.likes || 0)" class="like-count"><Heart :size="12" fill="currentColor" />{{ comment.likes }}</span>
                    </div>

                    <div v-if="mode === 'admin' && replyingTo === comment.id" class="reply-composer">
                      <span class="reply-avatar"><ShieldCheck :size="15" /></span>
                      <div>
                        <div class="reply-label"><BadgeCheck :size="12" />{{ t('comments.replyingAsBfp') }}</div>
                        <textarea
                          v-model="replyDrafts[comment.id]"
                          rows="3"
                          maxlength="1000"
                          :placeholder="t('comments.replyPlaceholder')"
                          @keydown.ctrl.enter.prevent="submitReply(comment)"
                        ></textarea>
                        <footer>
                          <span>{{ String(replyDrafts[comment.id] || '').length }}/1000 · Ctrl + Enter</span>
                          <div>
                            <button class="reply-cancel" type="button" @click="cancelReply(comment.id)">{{ t('actions.cancel') }}</button>
                            <button
                              class="reply-send"
                              type="button"
                              :disabled="!String(replyDrafts[comment.id] || '').trim() || Boolean(replyPending[comment.id])"
                              @click="submitReply(comment)"
                            >
                              <LoaderCircle v-if="replyPending[comment.id]" :size="14" class="spinning" />
                              <Send v-else :size="14" />
                              {{ replyPending[comment.id] ? t('comments.sending') : t('comments.sendReply') }}
                            </button>
                          </div>
                        </footer>
                      </div>
                    </div>

                    <div v-if="comment.replies?.length" class="replies">
                      <article v-for="replyItem in comment.replies" :key="replyItem.id" class="reply-row">
                        <span class="reply-node"><ShieldCheck v-if="replyItem.is_official" :size="13" /><UserRound v-else :size="13" /></span>
                        <div class="reply-card">
                          <header>
                            <div>
                              <strong>{{ replyItem.name || t('comments.defaultAuthor') }}</strong>
                              <span v-if="replyItem.is_official" class="official-label"><BadgeCheck :size="11" />{{ t('comments.bfpOfficial') }}</span>
                            </div>
                            <time>{{ formatRelative(replyItem.created_at) }}</time>
                          </header>
                          <p>{{ replyItem.text }}</p>
                        </div>
                      </article>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          </div>

          <footer v-if="mode === 'citizen'" class="citizen-composer">
            <span class="citizen-avatar"><UserRound :size="16" /></span>
            <div class="citizen-input-wrap">
              <textarea
                ref="citizenInput"
                v-model="citizenDraft"
                rows="2"
                maxlength="1000"
                :placeholder="t('comments.citizenPlaceholder')"
                @keydown.ctrl.enter.prevent="submitCitizenComment"
              ></textarea>
              <span>{{ citizenDraft.length }}/1000</span>
            </div>
            <button class="citizen-send" type="button" :disabled="!citizenDraft.trim() || submittingComment" @click="submitCitizenComment">
              <LoaderCircle v-if="submittingComment" :size="17" class="spinning" />
              <Send v-else :size="17" />
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from "vue";
import {
  BadgeCheck,
  Clock3,
  Heart,
  LoaderCircle,
  Megaphone,
  MessageCircle,
  MessageSquareDashed,
  MessagesSquare,
  Reply,
  Send,
  ShieldCheck,
  UserRound,
} from "lucide-vue-next";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";

const messages = {
  en: {
    "actions.close": "Close comments",
    "actions.cancel": "Cancel",
    "comments.adminEyebrow": "Citizen engagement",
    "comments.citizenEyebrow": "Community discussion",
    "comments.title": "Announcement comments",
    "comments.subtitle": "Review citizen feedback and official BFP replies.",
    "comments.defaultAuthor": "BFP Administrator",
    "comments.defaultTitle": "BFP Announcement",
    "comments.emptyTitle": "No comments yet",
    "comments.emptyAdmin": "There are no citizen comments to review for this announcement.",
    "comments.emptyCitizen": "Be the first to leave a respectful comment.",
    "comments.citizen": "Citizen",
    "comments.bfpOfficial": "BFP Official",
    "comments.like": "Like",
    "comments.liked": "Liked",
    "comments.reply": "Reply",
    "comments.replyingAsBfp": "Official BFP reply",
    "comments.replyPlaceholder": "Write a clear official response to this citizen...",
    "comments.sending": "Sending...",
    "comments.sendReply": "Send reply",
    "comments.citizenPlaceholder": "Write a respectful comment...",
    "comments.timeUnavailable": "Time unavailable",
    "comments.justNow": "Just now",
  },
  fil: {
    "actions.close": "Isara ang comments",
    "actions.cancel": "Kanselahin",
    "comments.adminEyebrow": "Citizen engagement",
    "comments.citizenEyebrow": "Talakayan ng komunidad",
    "comments.title": "Mga comment sa anunsyo",
    "comments.subtitle": "Suriin ang citizen feedback at opisyal na BFP replies.",
    "comments.defaultAuthor": "BFP Administrator",
    "comments.defaultTitle": "Anunsyo ng BFP",
    "comments.emptyTitle": "Wala pang comments",
    "comments.emptyAdmin": "Wala pang citizen comments na kailangang suriin sa anunsyong ito.",
    "comments.emptyCitizen": "Maging unang mag-iwan ng maayos na comment.",
    "comments.citizen": "Mamamayan",
    "comments.bfpOfficial": "Opisyal ng BFP",
    "comments.like": "Like",
    "comments.liked": "Liked",
    "comments.reply": "Reply",
    "comments.replyingAsBfp": "Opisyal na BFP reply",
    "comments.replyPlaceholder": "Sumulat ng malinaw na opisyal na tugon sa mamamayan...",
    "comments.sending": "Ipinapadala...",
    "comments.sendReply": "Ipadala",
    "comments.citizenPlaceholder": "Sumulat ng maayos na comment...",
    "comments.timeUnavailable": "Walang oras na naitala",
    "comments.justNow": "Ngayon lang",
  },
};

const props = defineProps({
  open: { type: Boolean, default: false },
  announcement: { type: Object, default: null },
  mode: { type: String, default: "citizen" },
  loading: { type: Boolean, default: false },
  submittingComment: { type: Boolean, default: false },
  replyPending: { type: Object, default: () => ({}) },
  likePending: { type: Object, default: () => ({}) },
});
const emit = defineEmits(["update:open", "submit-comment", "submit-reply", "toggle-comment-like"]);
const { compactLayout, reducedMotion } = useTheme();
const { t, locale } = useI18n(messages);

const dialogRef = ref(null);
const citizenInput = ref(null);
const citizenDraft = ref("");
const replyingTo = ref(null);
const replyDrafts = ref({});
let previousBodyOverflow = "";

const comments = computed(() => Array.isArray(props.announcement?.comments) ? props.announcement.comments : []);
const totalComments = computed(() => comments.value.reduce((total, comment) => total + 1 + (comment.replies?.length || 0), 0));

function requestClose() { emit("update:open", false); }
function submitCitizenComment() {
  const text = citizenDraft.value.trim();
  if (!text || props.submittingComment) return;
  emit("submit-comment", { announcement: props.announcement, text, done: () => { citizenDraft.value = ""; nextTick(() => citizenInput.value?.focus()); } });
}
function startReply(comment) {
  replyingTo.value = comment.id;
  if (!(comment.id in replyDrafts.value)) replyDrafts.value[comment.id] = "";
}
function cancelReply(id) { replyingTo.value = null; replyDrafts.value[id] = ""; }
function submitReply(comment) {
  const text = String(replyDrafts.value[comment.id] || "").trim();
  if (!text || props.replyPending[comment.id]) return;
  emit("submit-reply", { announcement: props.announcement, comment, text, done: () => { replyDrafts.value[comment.id] = ""; replyingTo.value = null; } });
}
function toggleLike(comment) { emit("toggle-comment-like", { announcement: props.announcement, comment }); }
function truncate(value, limit) { const text = String(value || "").trim(); return text.length <= limit ? text : `${text.slice(0, limit).trim()}…`; }
function formatDateTime(value) {
  if (!value) return t("comments.timeUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("comments.timeUnavailable");
  return new Intl.DateTimeFormat(locale.value || "en-PH", { year: "numeric", month: "short", day: "numeric", hour: "numeric", minute: "2-digit" }).format(date);
}
function formatRelative(value) {
  if (!value) return t("comments.timeUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("comments.timeUnavailable");
  const diff = Math.max(0, Date.now() - date.getTime());
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);
  if (minutes < 1) return t("comments.justNow");
  if (minutes < 60) return `${minutes}m`;
  if (hours < 24) return `${hours}h`;
  if (days < 7) return `${days}d`;
  return new Intl.DateTimeFormat(locale.value || "en-PH", { year: "numeric", month: "short", day: "numeric" }).format(date);
}

watch(() => props.open, async (isOpen) => {
  if (typeof document === "undefined") return;
  if (isOpen) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    await nextTick();
    dialogRef.value?.focus();
    if (props.mode === "citizen") window.setTimeout(() => citizenInput.value?.focus(), 80);
  } else {
    document.body.style.overflow = previousBodyOverflow;
    citizenDraft.value = "";
    replyingTo.value = null;
    replyDrafts.value = {};
  }
});
onBeforeUnmount(() => { if (typeof document !== "undefined") document.body.style.overflow = previousBodyOverflow; });
</script>

<style scoped>
.comments-backdrop{position:fixed;inset:0;z-index:2200;display:grid;place-items:center;padding:1rem;background:rgba(15,23,42,.62);backdrop-filter:blur(4px)}.comments-dialog{display:flex;width:min(820px,100%);max-height:min(92vh,900px);flex-direction:column;overflow:hidden;border:1px solid var(--border-light);border-radius:14px;background:var(--bg-primary);color:var(--text-primary);box-shadow:0 28px 90px rgba(0,0,0,.32);outline:none}.comments-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 1rem;background:#dc2626;color:#fff}.header-identity{display:flex;min-width:0;align-items:center;gap:.65rem}.header-icon{display:inline-flex;width:38px;height:38px;align-items:center;justify-content:center;flex-shrink:0;border-radius:10px;background:rgba(255,255,255,.16)}.eyebrow{display:block;color:rgba(255,255,255,.8);font-size:.58rem;font-weight:850;letter-spacing:.06em;text-transform:uppercase}.header-identity h2{margin:.05rem 0 0;font-size:1rem}.header-identity p{margin:.1rem 0 0;color:rgba(255,255,255,.8);font-size:.66rem}.close-button{position:relative;z-index:3;display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(255,255,255,.55);border-radius:9px;background:rgba(255,255,255,.16);color:#fff;cursor:pointer}.close-button:hover{border-color:rgba(255,255,255,.82);background:rgba(255,255,255,.26)}.close-glyph{position:relative;display:block;width:18px;height:18px;flex:0 0 18px}.close-glyph::before,.close-glyph::after{content:"";position:absolute;top:50%;left:50%;width:18px;height:2.5px;border-radius:999px;background:#fff!important;box-shadow:0 0 0 1px rgba(255,255,255,.04);transform-origin:center}.close-glyph::before{transform:translate(-50%,-50%) rotate(45deg)}.close-glyph::after{transform:translate(-50%,-50%) rotate(-45deg)}.post-context{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.55rem;align-items:start;padding:.68rem .8rem;border-bottom:1px solid var(--border-light);background:var(--bg-secondary)}.context-icon{display:inline-flex;width:34px;height:34px;align-items:center;justify-content:center;border-radius:9px;background:rgba(220,38,38,.09);color:#dc2626}.context-copy{min-width:0}.context-meta{display:flex;gap:.5rem;flex-wrap:wrap;color:var(--text-tertiary);font-size:.58rem}.context-meta span{display:inline-flex;align-items:center;gap:.22rem}.context-copy>strong{display:block;margin-top:.14rem;font-size:.76rem}.context-copy>p{margin:.12rem 0 0;color:var(--text-secondary);font-size:.65rem;line-height:1.4}.comment-count-badge{display:inline-flex;align-items:center;gap:.25rem;padding:.32rem .42rem;border-radius:999px;background:var(--bg-tertiary);color:var(--text-secondary);font-size:.62rem;font-weight:800}.comments-scroll{flex:1;min-height:220px;overflow-y:auto;padding:.75rem}.comments-list{display:flex;flex-direction:column;gap:.6rem}.comment-thread{border-bottom:1px solid var(--border-light);padding-bottom:.6rem}.comment-thread:last-child{border-bottom:0;padding-bottom:0}.comment-row{display:flex;align-items:flex-start;gap:.55rem}.comment-avatar{display:inline-flex;width:34px;height:34px;align-items:center;justify-content:center;flex-shrink:0;border-radius:10px;background:var(--bg-tertiary);color:var(--text-secondary)}.comment-avatar.official{background:rgba(220,38,38,.09);color:#dc2626}.comment-main{min-width:0;flex:1}.comment-card,.reply-card{padding:.58rem .65rem;border:1px solid var(--border-light);border-radius:4px 11px 11px 11px;background:var(--bg-secondary)}.comment-card header,.reply-card header{display:flex;align-items:center;justify-content:space-between;gap:.5rem}.comment-card header>div,.reply-card header>div{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}.comment-card strong,.reply-card strong{font-size:.68rem}.comment-card time,.reply-card time{color:var(--text-tertiary);font-size:.57rem}.official-label{display:inline-flex;align-items:center;gap:.2rem;color:#dc2626;font-size:.57rem;font-weight:850}.comment-card p,.reply-card p{margin:.22rem 0 0;color:var(--text-secondary);font-size:.72rem;line-height:1.5;overflow-wrap:anywhere}.comment-actions{display:flex;align-items:center;gap:.55rem;min-height:28px;padding:.15rem .2rem 0}.text-action{display:inline-flex;align-items:center;gap:.22rem;padding:0;border:0;background:transparent;color:var(--text-secondary);font-size:.61rem;font-weight:800;cursor:pointer}.text-action:hover,.text-action.liked{color:#dc2626}.like-count{display:inline-flex;align-items:center;gap:.2rem;margin-left:auto;color:#dc2626;font-size:.59rem}.reply-composer{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.45rem;margin-top:.38rem;padding:.55rem;border:1px solid rgba(220,38,38,.14);border-radius:10px;background:rgba(220,38,38,.035)}.reply-avatar{display:inline-flex;width:29px;height:29px;align-items:center;justify-content:center;border-radius:9px;background:rgba(220,38,38,.1);color:#dc2626}.reply-label{display:flex;align-items:center;gap:.22rem;margin-bottom:.3rem;color:#dc2626;font-size:.59rem;font-weight:850}.reply-composer textarea{width:100%;resize:vertical;border:1px solid var(--border-light);border-radius:8px;padding:.55rem .6rem;background:var(--bg-primary);color:var(--text-primary);font-size:.69rem}.reply-composer footer{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-top:.35rem}.reply-composer footer>span{color:var(--text-tertiary);font-size:.55rem}.reply-composer footer>div{display:flex;gap:.35rem}.reply-cancel,.reply-send{display:inline-flex;height:31px;align-items:center;justify-content:center;gap:.28rem;padding:0 .5rem;border-radius:8px;font-size:.6rem;font-weight:800;cursor:pointer}.reply-cancel{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-secondary)}.reply-send{border:1px solid #dc2626;background:#dc2626;color:#fff}.reply-send:disabled{opacity:.5}.replies{position:relative;display:flex;flex-direction:column;gap:.38rem;margin-top:.4rem;padding-left:.75rem}.replies:before{content:"";position:absolute;top:0;bottom:.25rem;left:.15rem;width:2px;border-radius:999px;background:var(--border-light)}.reply-row{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.38rem}.reply-node{display:inline-flex;width:27px;height:27px;align-items:center;justify-content:center;border-radius:8px;background:var(--bg-tertiary);color:#dc2626}.reply-card{border-radius:9px}.comments-empty{display:flex;min-height:260px;flex-direction:column;align-items:center;justify-content:center;text-align:center}.empty-icon{display:inline-flex;width:52px;height:52px;align-items:center;justify-content:center;margin-bottom:.6rem;border-radius:14px;background:var(--bg-secondary);color:var(--text-tertiary)}.comments-empty h3{margin:0;font-size:.82rem}.comments-empty p{max-width:390px;margin:.2rem 0 0;color:var(--text-secondary);font-size:.67rem}.comments-skeleton{display:flex;flex-direction:column;gap:.75rem}.skeleton-row{display:grid;grid-template-columns:auto 1fr;gap:.5rem}.skeleton-row>div{min-width:0}.skeleton{display:inline-block;background:linear-gradient(90deg,var(--bg-tertiary),var(--bg-secondary),var(--bg-tertiary));background-size:200% 100%;animation:shimmer 1.2s linear infinite}.skeleton-avatar{width:34px;height:34px;border-radius:10px}.skeleton-line{display:block;height:10px;margin:.22rem 0;border-radius:5px}.skeleton-line.medium{width:36%}.skeleton-line.wide{width:88%}.skeleton-line.short{width:52%}@keyframes shimmer{to{background-position:-200% 0}}.citizen-composer{display:flex;align-items:flex-end;gap:.5rem;padding:.65rem .75rem;border-top:1px solid var(--border-light);background:var(--bg-secondary)}.citizen-avatar{display:inline-flex;width:32px;height:32px;align-items:center;justify-content:center;border-radius:9px;background:var(--bg-tertiary);color:var(--text-secondary)}.citizen-input-wrap{position:relative;min-width:0;flex:1}.citizen-input-wrap textarea{width:100%;resize:none;border:1px solid var(--border-light);border-radius:10px;padding:.55rem 2.8rem .55rem .62rem;background:var(--bg-primary);color:var(--text-primary);font-size:.68rem}.citizen-input-wrap>span{position:absolute;right:.5rem;bottom:.35rem;color:var(--text-tertiary);font-size:.54rem}.citizen-send{display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border:0;border-radius:9px;background:#dc2626;color:#fff;cursor:pointer}.citizen-send:disabled{opacity:.5}.spinning{animation:commentsSpin .8s linear infinite}@keyframes commentsSpin{to{transform:rotate(360deg)}}.comments-modal-enter-active,.comments-modal-leave-active{transition:opacity .16s ease}.comments-modal-enter-active .comments-dialog,.comments-modal-leave-active .comments-dialog{transition:transform .18s ease,opacity .18s ease}.comments-modal-enter-from,.comments-modal-leave-to{opacity:0}.comments-modal-enter-from .comments-dialog,.comments-modal-leave-to .comments-dialog{opacity:0;transform:translateY(12px) scale(.99)}.compact-ui .comments-scroll{padding:.58rem}.compact-ui .post-context{padding:.55rem .65rem}.reduce-motion-ui *{animation-duration:.001ms!important;transition-duration:.001ms!important}
@media(max-width:640px){.close-button{width:38px;height:38px;background:rgba(255,255,255,.18)}.comments-backdrop{padding:0}.comments-dialog{width:100%;height:100%;max-height:none;border:0;border-radius:0}.comments-header{padding:.72rem}.header-identity p{display:none}.post-context{grid-template-columns:auto 1fr}.comment-count-badge{grid-column:2}.comments-scroll{padding:.6rem}.reply-composer footer{align-items:flex-start;flex-direction:column}.reply-composer footer>div{align-self:flex-end}.citizen-composer{padding:.55rem}.context-copy>p{display:none}}
</style>
