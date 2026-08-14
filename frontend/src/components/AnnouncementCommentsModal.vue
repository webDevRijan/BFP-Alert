<template>
  <Teleport to="body">
    <Transition name="comments-modal">
      <div v-if="open" class="comments-backdrop" @mousedown.self="requestClose">
        <section
          ref="dialogRef"
          class="comments-dialog"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          @keydown.esc="requestClose"
        >
          <header class="comments-header">
            <div class="header-title">
              <div class="header-icon"><MessageCircle :size="21" /></div>
              <div>
                <h2>Comments</h2>
                <p>
                  {{ totalComments }} {{ totalComments === 1 ? "comment" : "comments" }}
                  <span v-if="mode === 'admin'">· BFP response view</span>
                </p>
              </div>
            </div>
            <button class="close-button" type="button" aria-label="Close comments" @click="requestClose">
              <svg
                class="button-icon close-icon"
                viewBox="0 0 24 24"
                width="20"
                height="20"
                aria-hidden="true"
                focusable="false"
              >
                <path d="M6 6l12 12M18 6L6 18" />
              </svg>
            </button>
          </header>

          <div v-if="announcement" class="post-context">
            <div class="context-author">
              <div class="official-avatar"><ShieldCheck :size="17" /></div>
              <div>
                <strong>Bureau of Fire Protection</strong>
                <span>{{ formatRelative(announcement.created_at) }}</span>
              </div>
            </div>
            <h3>{{ announcement.title || "BFP Announcement" }}</h3>
            <p>{{ truncate(announcement.content, 220) }}</p>
          </div>

          <div class="comments-scroll">
            <div v-if="comments.length === 0" class="comments-empty">
              <div class="empty-icon"><MessageSquareDashed :size="29" /></div>
              <h3>No comments yet</h3>
              <p v-if="mode === 'citizen'">
                Be the first to leave a respectful comment on this announcement.
              </p>
              <p v-else>Citizen comments will appear here when they are posted.</p>
            </div>

            <div v-else class="comments-list">
              <article v-for="comment in comments" :key="comment.id" class="comment-thread">
                <div class="comment-row">
                  <div class="comment-avatar" :class="{ official: comment.is_official }">
                    <ShieldCheck v-if="comment.is_official" :size="16" />
                    <UserRound v-else :size="16" />
                  </div>

                  <div class="comment-main">
                    <div class="comment-bubble">
                      <div class="comment-name-row">
                        <strong>{{ comment.name || "Citizen" }}</strong>
                        <span v-if="comment.is_official" class="official-label">
                          <BadgeCheck :size="13" /> BFP
                        </span>
                      </div>
                      <p>{{ comment.text }}</p>
                    </div>

                    <div class="comment-actions">
                      <span>{{ formatRelative(comment.created_at) }}</span>

                      <template v-if="mode === 'admin' && !comment.is_official">
                        <button
                          class="comment-action"
                          :class="{ liked: comment.liked }"
                          type="button"
                          :disabled="Boolean(likePending[comment.id])"
                          @click="toggleLike(comment)"
                        >
                          <Heart :size="14" :fill="comment.liked ? 'currentColor' : 'none'" />
                          {{
                            likePending[comment.id]
                              ? "Updating..."
                              : comment.liked
                                ? "Liked"
                                : "Like"
                          }}
                        </button>

                        <button class="comment-action" type="button" @click="startReply(comment)">
                          <Reply :size="14" /> Reply
                        </button>
                      </template>

                      <span v-if="Number(comment.likes || 0) > 0" class="like-count">
                        <Heart :size="12" fill="currentColor" /> {{ comment.likes }}
                      </span>
                    </div>

                    <div
                      v-if="mode === 'admin' && replyingTo === comment.id"
                      class="reply-composer"
                    >
                      <div class="reply-avatar"><ShieldCheck :size="15" /></div>
                      <div class="reply-input-wrap">
                        <div class="replying-label">Replying as BFP Administrator</div>
                        <textarea
                          v-model="replyDrafts[comment.id]"
                          rows="2"
                          maxlength="1000"
                          placeholder="Write an official BFP reply..."
                          @keydown.ctrl.enter.prevent="submitReply(comment)"
                        ></textarea>
                        <div class="reply-footer">
                          <span>Ctrl + Enter to send</span>
                          <div>
                            <button class="reply-cancel" type="button" @click="cancelReply(comment.id)">
                              Cancel
                            </button>
                            <button
                              class="reply-send"
                              type="button"
                              :disabled="
                                !String(replyDrafts[comment.id] || '').trim() ||
                                Boolean(replyPending[comment.id])
                              "
                              @click="submitReply(comment)"
                            >
                              <LoaderCircle
                                v-if="replyPending[comment.id]"
                                :size="15"
                                class="spinning"
                              />
                              <Send v-else :size="15" stroke-width="2.6" />
                              <span>{{ replyPending[comment.id] ? "Sending..." : "Reply" }}</span>
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div v-if="comment.replies?.length" class="replies">
                      <div v-for="replyItem in comment.replies" :key="replyItem.id" class="reply-row">
                        <div class="comment-avatar small" :class="{ official: replyItem.is_official }">
                          <ShieldCheck v-if="replyItem.is_official" :size="14" />
                          <UserRound v-else :size="14" />
                        </div>
                        <div class="reply-main">
                          <div class="comment-bubble reply-bubble">
                            <div class="comment-name-row">
                              <strong>{{ replyItem.name || "BFP Administrator" }}</strong>
                              <span v-if="replyItem.is_official" class="official-label">
                                <BadgeCheck :size="12" /> BFP Official
                              </span>
                            </div>
                            <p>{{ replyItem.text }}</p>
                          </div>
                          <div class="comment-actions">
                            <span>{{ formatRelative(replyItem.created_at) }}</span>
                            <span v-if="Number(replyItem.likes || 0) > 0" class="like-count">
                              <Heart :size="11" fill="currentColor" /> {{ replyItem.likes }}
                            </span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          </div>

          <footer v-if="mode === 'citizen'" class="citizen-composer">
            <div class="citizen-avatar"><UserRound :size="17" /></div>
            <div class="citizen-input-wrap">
              <textarea
                ref="citizenInput"
                v-model="citizenDraft"
                rows="1"
                maxlength="1000"
                placeholder="Write a respectful comment..."
                @keydown.ctrl.enter.prevent="submitCitizenComment"
              ></textarea>
              <span class="input-hint">{{ citizenDraft.length }}/1000</span>
            </div>
            <button
              class="citizen-send"
              type="button"
              aria-label="Send comment"
              title="Send comment"
              :disabled="!citizenDraft.trim() || submittingComment"
              @click="submitCitizenComment"
            >
              <LoaderCircle v-if="submittingComment" :size="18" class="spinning" />
              <svg
                v-else
                class="button-icon send-icon"
                viewBox="0 0 24 24"
                width="20"
                height="20"
                aria-hidden="true"
                focusable="false"
              >
                <path d="M22 2L11 13" />
                <path d="M22 2L15 22L11 13L2 9L22 2Z" />
              </svg>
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
  BadgeCheck, Heart, LoaderCircle, MessageCircle, MessageSquareDashed,
  Reply, Send, ShieldCheck, UserRound,
} from "lucide-vue-next";

const props = defineProps({
  open: { type: Boolean, default: false },
  announcement: { type: Object, default: null },
  mode: { type: String, default: "citizen" },
  submittingComment: { type: Boolean, default: false },
  replyPending: { type: Object, default: () => ({}) },
  likePending: { type: Object, default: () => ({}) },
});

const emit = defineEmits([
  "update:open", "submit-comment", "submit-reply", "toggle-comment-like",
]);

const dialogRef = ref(null);
const citizenInput = ref(null);
const citizenDraft = ref("");
const replyingTo = ref(null);
const replyDrafts = ref({});
let previousBodyOverflow = "";

const comments = computed(() => Array.isArray(props.announcement?.comments) ? props.announcement.comments : []);
const totalComments = computed(() =>
  comments.value.reduce((total, comment) => total + 1 + (comment.replies?.length || 0), 0),
);

function requestClose() { emit("update:open", false); }

function submitCitizenComment() {
  const text = citizenDraft.value.trim();
  if (!text || props.submittingComment) return;
  emit("submit-comment", {
    announcement: props.announcement,
    text,
    done: () => {
      citizenDraft.value = "";
      nextTick(() => citizenInput.value?.focus());
    },
  });
}

function startReply(comment) {
  replyingTo.value = comment.id;
  if (!(comment.id in replyDrafts.value)) replyDrafts.value[comment.id] = "";
}

function cancelReply(id) {
  replyingTo.value = null;
  replyDrafts.value[id] = "";
}

function submitReply(comment) {
  const text = String(replyDrafts.value[comment.id] || "").trim();
  if (!text || props.replyPending[comment.id]) return;
  emit("submit-reply", {
    announcement: props.announcement,
    comment,
    text,
    done: () => {
      replyDrafts.value[comment.id] = "";
      replyingTo.value = null;
    },
  });
}

function toggleLike(comment) {
  emit("toggle-comment-like", { announcement: props.announcement, comment });
}

function truncate(value, limit) {
  const text = String(value || "").trim();
  return text.length <= limit ? text : `${text.slice(0, limit).trim()}…`;
}

function formatRelative(value) {
  if (!value) return "Time unavailable";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "Time unavailable";
  const diff = Date.now() - date.getTime();
  const minutes = Math.floor(diff / 60000);
  const hours = Math.floor(diff / 3600000);
  const days = Math.floor(diff / 86400000);
  if (minutes < 1) return "Just now";
  if (minutes < 60) return `${minutes}m`;
  if (hours < 24) return `${hours}h`;
  if (days < 7) return `${days}d`;
  return date.toLocaleDateString("en-PH", { year: "numeric", month: "short", day: "numeric" });
}

watch(() => props.open, async (isOpen) => {
  if (typeof document === "undefined") return;
  if (isOpen) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    await nextTick();
    dialogRef.value?.focus();
    if (props.mode === "citizen") window.setTimeout(() => citizenInput.value?.focus(), 100);
  } else {
    document.body.style.overflow = previousBodyOverflow;
    citizenDraft.value = "";
    replyingTo.value = null;
    replyDrafts.value = {};
  }
});

onBeforeUnmount(() => {
  if (typeof document !== "undefined") document.body.style.overflow = previousBodyOverflow;
});
</script>

<style scoped>
.comments-backdrop{position:fixed;inset:0;z-index:2200;display:grid;place-items:center;padding:1.25rem;background:rgba(15,23,42,.58);backdrop-filter:blur(4px)}
.comments-dialog{display:flex;width:min(760px,100%);max-height:min(84vh,820px);flex-direction:column;overflow:hidden;border:1px solid var(--border-light);border-radius:22px;background:var(--bg-primary);color:var(--text-primary);box-shadow:0 28px 80px rgba(0,0,0,.28);outline:none}
.comments-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-shrink:0;padding:1rem 1.1rem;border-bottom:1px solid var(--border-light)}
.header-title{display:flex;align-items:center;gap:.7rem}.header-icon{display:inline-flex;width:42px;height:42px;align-items:center;justify-content:center;border-radius:14px;background:rgba(239,68,68,.1);color:#dc2626}.header-title h2{margin:0;font-size:1.06rem}.header-title p{margin:.2rem 0 0;color:var(--text-tertiary);font-size:.75rem}
.close-button{display:inline-flex;width:38px;height:38px;align-items:center;justify-content:center;flex-shrink:0;border:1px solid var(--border-light);border-radius:12px;background:var(--bg-secondary);color:var(--text-primary);cursor:pointer;line-height:0}.close-button:hover{border-color:rgba(220,38,38,.35);background:rgba(220,38,38,.08);color:#dc2626}.button-icon{display:block!important;width:20px!important;height:20px!important;min-width:20px!important;min-height:20px!important;overflow:visible!important;fill:none!important;stroke:currentColor!important;stroke-width:2.4!important;stroke-linecap:round!important;stroke-linejoin:round!important;pointer-events:none!important}.close-icon{color:inherit!important}
.post-context{flex-shrink:0;padding:.9rem 1.1rem;border-bottom:1px solid var(--border-light);background:var(--bg-secondary)}.context-author{display:flex;align-items:center;gap:.55rem}.official-avatar,.comment-avatar,.reply-avatar,.citizen-avatar{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}.official-avatar{width:32px;height:32px;border-radius:10px;background:rgba(239,68,68,.1);color:#dc2626}.context-author strong,.context-author span{display:block}.context-author strong{font-size:.78rem}.context-author span{color:var(--text-tertiary);font-size:.68rem}.post-context h3{margin:.65rem 0 0;font-size:.96rem}.post-context>p{margin:.3rem 0 0;color:var(--text-secondary);font-size:.82rem;line-height:1.5}
.comments-scroll{flex:1;min-height:180px;overflow-y:auto;padding:1rem 1.1rem;overscroll-behavior:contain}.comments-list{display:flex;flex-direction:column;gap:1rem}.comment-row,.reply-row{display:flex;align-items:flex-start;gap:.65rem}.comment-avatar{width:34px;height:34px;border-radius:11px;background:var(--bg-tertiary);color:var(--text-secondary)}.comment-avatar.small{width:30px;height:30px}.comment-avatar.official{background:rgba(239,68,68,.1);color:#dc2626}.comment-main,.reply-main{min-width:0;flex:1}.comment-bubble{width:fit-content;max-width:100%;padding:.65rem .78rem;border-radius:6px 16px 16px 16px;background:var(--bg-secondary)}.reply-bubble{background:var(--bg-tertiary)}.comment-name-row{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}.comment-name-row strong{font-size:.78rem}.official-label{display:inline-flex;align-items:center;gap:.25rem;color:#dc2626;font-size:.65rem;font-weight:800}.comment-bubble p{margin:.22rem 0 0;color:var(--text-secondary);font-size:.86rem;line-height:1.5;overflow-wrap:anywhere}
.comment-actions{display:flex;align-items:center;gap:.55rem;min-height:26px;padding:.15rem .2rem 0;color:var(--text-tertiary);font-size:.68rem}.comment-action{display:inline-flex;align-items:center;gap:.25rem;padding:0;border:0;background:transparent;color:var(--text-secondary);font-size:.7rem;font-weight:800;cursor:pointer}.comment-action:hover,.comment-action.liked{color:#dc2626}.like-count{display:inline-flex;align-items:center;gap:.2rem;margin-left:auto;color:#dc2626}
.replies{position:relative;display:flex;flex-direction:column;gap:.65rem;margin-top:.55rem;padding-left:1.15rem}.replies:before{content:"";position:absolute;top:0;bottom:.45rem;left:.22rem;width:2px;border-radius:999px;background:var(--border-light)}
.reply-composer{display:flex;align-items:flex-start;gap:.55rem;margin-top:.55rem;padding:.7rem;border:1px solid var(--border-light);border-radius:14px;background:var(--bg-secondary)}.reply-avatar{width:31px;height:31px;border-radius:10px;background:rgba(239,68,68,.1);color:#dc2626}.reply-input-wrap{min-width:0;flex:1}.replying-label{margin-bottom:.35rem;color:#dc2626;font-size:.68rem;font-weight:800}.reply-input-wrap textarea{width:100%;resize:vertical;border:1px solid var(--border-light);border-radius:10px;padding:.6rem .7rem;background:var(--bg-primary);color:var(--text-primary)}.reply-footer{display:flex;align-items:center;justify-content:space-between;gap:.7rem;margin-top:.45rem}.reply-footer>span{color:var(--text-tertiary);font-size:.65rem}.reply-footer>div{display:flex;gap:.4rem}.reply-cancel,.reply-send{display:inline-flex;align-items:center;gap:.32rem;padding:.44rem .62rem;border-radius:9px;font-size:.72rem;font-weight:800;cursor:pointer}.reply-cancel{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-secondary)}.reply-send{border:0;background:#dc2626!important;color:#fff!important}.reply-send svg{display:block!important;color:#fff!important;stroke:#fff!important;fill:none!important;min-width:15px!important;min-height:15px!important}.reply-send:disabled{opacity:.55}
.comments-empty{display:flex;min-height:240px;flex-direction:column;align-items:center;justify-content:center;text-align:center}.empty-icon{display:inline-flex;width:58px;height:58px;align-items:center;justify-content:center;margin-bottom:.75rem;border-radius:18px;background:var(--bg-secondary);color:var(--text-tertiary)}.comments-empty h3{margin:0}.comments-empty p{max-width:380px;margin:.35rem 0 0;color:var(--text-secondary);font-size:.8rem}
.citizen-composer{display:flex;align-items:flex-end;gap:.6rem;flex-shrink:0;padding:.85rem 1rem;border-top:1px solid var(--border-light);background:var(--bg-primary)}.citizen-avatar{width:34px;height:34px;margin-bottom:.1rem;border-radius:11px;background:var(--bg-tertiary);color:var(--text-secondary)}.citizen-input-wrap{position:relative;min-width:0;flex:1}.citizen-input-wrap textarea{display:block;width:100%;min-height:42px;max-height:120px;resize:none;border:1px solid var(--border-light);border-radius:16px;padding:.62rem 3.2rem .62rem .78rem;background:var(--bg-secondary);color:var(--text-primary)}.input-hint{position:absolute;right:.65rem;bottom:.38rem;color:var(--text-tertiary);font-size:.6rem}.citizen-send{display:inline-flex;width:42px;height:42px;align-items:center;justify-content:center;flex-shrink:0;border:0;border-radius:13px;background:#dc2626!important;color:#fff!important;cursor:pointer;line-height:0;box-shadow:0 5px 14px rgba(220,38,38,.2)}.citizen-send:hover:not(:disabled){background:#b91c1c!important}.citizen-send .send-icon{display:block!important;color:#fff!important;stroke:#fff!important;fill:none!important;width:20px!important;height:20px!important}.citizen-send:disabled{opacity:.45;cursor:not-allowed}
.spinning{animation:commentsSpin .8s linear infinite}@keyframes commentsSpin{to{transform:rotate(360deg)}}.comments-modal-enter-active,.comments-modal-leave-active{transition:opacity .18s ease}.comments-modal-enter-active .comments-dialog,.comments-modal-leave-active .comments-dialog{transition:transform .2s ease,opacity .2s ease}.comments-modal-enter-from,.comments-modal-leave-to{opacity:0}.comments-modal-enter-from .comments-dialog,.comments-modal-leave-to .comments-dialog{opacity:0;transform:translateY(18px) scale(.985)}
@media(max-width:640px){.comments-backdrop{align-items:end;padding:0}.comments-dialog{width:100%;max-height:91vh;border-radius:22px 22px 0 0}.post-context{display:none}.comments-scroll{padding:.85rem}.reply-footer{align-items:flex-start;flex-direction:column}.reply-footer>div{align-self:flex-end}}
</style>
