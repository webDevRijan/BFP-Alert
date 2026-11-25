<template>
  <div class="chatbot-shell" :class="{ open: isOpen }">
    <button
      v-if="!isOpen"
      class="chatbot-launcher"
      type="button"
      @click="toggleChat"
      title="Chat with BFP-Alert Assistant"
      aria-label="Open BFP-Alert Assistant"
      aria-haspopup="dialog"
      :aria-expanded="isOpen"
    >
      <Bot :size="24" stroke-width="2.1" />
      <span class="launcher-label">Ask BFP-Alert</span>
      <span v-if="hasNewMessages" class="notification-badge" aria-label="Unread messages">
        {{ unreadCount > 9 ? "9+" : unreadCount }}
      </span>
    </button>

    <section
      v-if="isOpen"
      class="chatbot-window"
      role="dialog"
      aria-modal="false"
      aria-labelledby="chatbot-title"
      aria-describedby="chatbot-description"
    >
      <header class="chatbot-header">
        <div class="assistant-identity">
          <div class="assistant-mark" aria-hidden="true">
            <Bot :size="20" stroke-width="2.1" />
          </div>

          <div class="assistant-copy">
            <div class="assistant-title-row">
              <h2 id="chatbot-title">BFP-Alert Assistant</h2>
              <span
                class="connection-pill"
                :class="isOnline ? 'online' : 'offline'"
              >
                <span class="connection-dot" aria-hidden="true"></span>
                {{ isOnline ? "Online" : "Offline" }}
              </span>
            </div>
            <p id="chatbot-description">Fire safety and BFP-Alert guidance</p>
          </div>
        </div>

        <button
          class="header-icon-btn"
          type="button"
          @click="toggleChat"
          title="Close assistant"
          aria-label="Close BFP-Alert Assistant"
        >
          <X :size="19" />
        </button>
      </header>

      <div v-if="!isOnline" class="offline-notice" role="status">
        <WifiOff :size="16" aria-hidden="true" />
        <span>
          You are offline. AI replies may be unavailable, but emergency calling can still work on your device.
        </span>
      </div>

      <div class="chatbot-body">
        <div
          ref="messagesContainer"
          class="chatbot-messages"
          role="log"
          aria-live="polite"
          aria-relevant="additions"
        >
          <div
            v-for="message in messages"
            :key="message.id"
            :class="['message-row', message.role, { emergency: message.emergency }]"
          >
            <div v-if="message.role === 'bot'" class="message-avatar bot-avatar" aria-hidden="true">
              <Bot :size="16" />
            </div>

            <div class="message-stack">
              <div class="message-meta">
                <span>{{ message.role === "bot" ? "BFP-Alert" : "You" }}</span>
              </div>

              <div class="message-bubble">
                <div v-if="message.emergency" class="emergency-label">
                  <TriangleAlert :size="15" />
                  <span>Emergency guidance</span>
                </div>

                <p>{{ message.content }}</p>

                <div v-if="message.actions?.length" class="message-actions">
                  <button
                    v-for="action in message.actions"
                    :key="`${message.id}-${action.type}-${action.label}`"
                    type="button"
                    class="action-btn"
                    :class="{
                      danger: action.type === 'call',
                      report: action.type === 'report',
                    }"
                    @click="handleAction(action)"
                  >
                    <Phone v-if="action.type === 'call'" :size="15" />
                    <FilePlus2 v-else :size="15" />
                    <span>{{ action.label }}</span>
                  </button>
                </div>
              </div>
            </div>

            <div v-if="message.role === 'user'" class="message-avatar user-avatar" aria-hidden="true">
              <UserRound :size="16" />
            </div>
          </div>

          <div v-if="loading" class="message-row bot typing-row" aria-label="BFP-Alert Assistant is typing">
            <div class="message-avatar bot-avatar" aria-hidden="true">
              <Bot :size="16" />
            </div>
            <div class="message-stack">
              <div class="message-meta"><span>BFP-Alert</span></div>
              <div class="message-bubble typing-bubble">
                <div class="typing-indicator" aria-hidden="true">
                  <span></span><span></span><span></span>
                </div>
                <span class="typing-text">Preparing a response…</span>
              </div>
            </div>
          </div>
        </div>

        <section class="quick-section" aria-labelledby="quick-question-label">
          <div class="quick-heading">
            <div>
              <span id="quick-question-label" class="quick-eyebrow">QUICK QUESTIONS</span>
              <p>Choose a common topic or type your own question.</p>
            </div>
          </div>

          <div class="suggestions-grid">
            <button
              v-for="suggestion in suggestions"
              :key="suggestion.text"
              type="button"
              class="suggestion-btn"
              :class="`tone-${suggestion.tone}`"
              :disabled="loading"
              @click="selectSuggestion(suggestion.text)"
            >
              <span class="suggestion-icon" aria-hidden="true">
                <component :is="suggestion.icon" :size="15" />
              </span>
              <span>{{ suggestion.label }}</span>
            </button>
          </div>
        </section>
      </div>

      <form class="chatbot-composer" @submit.prevent="sendMessage">
        <div class="composer-field" :class="{ focused: composerFocused }">
          <MessageCircle class="composer-leading-icon" :size="18" aria-hidden="true" />
          <textarea
            ref="inputElement"
            v-model="userInput"
            rows="1"
            maxlength="1500"
            autocomplete="off"
            enterkeyhint="send"
            placeholder="Ask about fire safety or reporting…"
            aria-label="Message BFP-Alert Assistant"
            :disabled="loading"
            @focus="composerFocused = true"
            @blur="composerFocused = false"
            @keydown.enter.exact.prevent="sendMessage"
          ></textarea>

          <button
            type="submit"
            class="send-btn"
            :disabled="!userInput.trim() || loading"
            :aria-label="loading ? 'Waiting for response' : 'Send message'"
            title="Send message"
          >
            <LoaderCircle v-if="loading" :size="18" class="spin" />
            <Send v-else :size="18" />
          </button>
        </div>

        <div class="composer-footer">
          <span>Enter to send · Shift + Enter for a new line</span>
          <span :class="{ nearLimit: userInput.length >= 1200 }">
            {{ userInput.length }}/1500
          </span>
        </div>
      </form>
    </section>

    <ConfirmationModal
      v-model="callConfirmation.open"
      :title="callConfirmation.title"
      :description="callConfirmation.description"
      :variant="callConfirmation.variant"
      :confirm-text="callConfirmation.confirmText"
      :loading="callConfirmation.loading"
      :close-on-confirm="true"
      @confirm="executeCall"
      @cancel="closeCallConfirmation"
    />
  </div>
</template>

<script setup>
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import { useRouter } from "vue-router";
import {
  Bot,
  FilePlus2,
  Flame,
  LoaderCircle,
  MessageCircle,
  Phone,
  Send,
  ShieldCheck,
  TriangleAlert,
  UserRound,
  WifiOff,
  X,
  Zap,
} from "lucide-vue-next";
import ConfirmationModal from "./ConfirmationModal.vue";
import { sendChatMessage } from "../services/chatbot";
import "../styles/bfpTypography.css";

const router = useRouter();

const isOpen = ref(false);
const userInput = ref("");
const messages = ref([]);
const loading = ref(false);
const unreadCount = ref(0);
const messagesContainer = ref(null);
const inputElement = ref(null);
const composerFocused = ref(false);
const conversationId = ref(localStorage.getItem("bfp_chat_conversation_id"));
const isOnline = ref(typeof navigator === "undefined" ? true : navigator.onLine);

const pendingCallNumber = ref("");
const callConfirmation = reactive({
  open: false,
  title: "",
  description: "",
  variant: "warning",
  confirmText: "Call 911",
  loading: false,
});

const suggestions = [
  {
    label: "Report a fire",
    text: "How do I report a fire?",
    icon: FilePlus2,
    tone: "red",
  },
  {
    label: "Home fire safety",
    text: "Give me home fire safety tips.",
    icon: ShieldCheck,
    tone: "green",
  },
  {
    label: "Electrical fire",
    text: "Paano maiwasan ang electrical fire?",
    icon: Zap,
    tone: "orange",
  },
  {
    label: "During a fire",
    text: "What should I do during a fire?",
    icon: Flame,
    tone: "blue",
  },
];

const hasNewMessages = computed(() => unreadCount.value > 0);

function setConnectionState() {
  isOnline.value = navigator.onLine;
}

function scrollToBottom() {
  nextTick(() => {
    const element = messagesContainer.value;
    if (element) {
      element.scrollTop = element.scrollHeight;
    }
  });
}

function addMessage({ role, content, emergency = false, actions = [] }) {
  messages.value.push({
    id: `${Date.now()}-${Math.random()}`,
    role,
    content,
    emergency,
    actions,
  });
}

function initializeChat() {
  addMessage({
    role: "bot",
    content:
      "Hello! I’m the BFP-Alert Fire Safety Assistant. Ask me about fire prevention, emergency preparedness, or how to use BFP-Alert. For an active fire, move to safety and call 911.",
  });
}

function toggleChat() {
  isOpen.value = !isOpen.value;

  if (isOpen.value) {
    unreadCount.value = 0;

    if (messages.value.length === 0) {
      initializeChat();
    }

    scrollToBottom();
  }
}

async function sendMessage() {
  const content = userInput.value.trim();

  if (!content || loading.value) {
    return;
  }

  addMessage({ role: "user", content });
  userInput.value = "";
  loading.value = true;
  scrollToBottom();

  try {
    const result = await sendChatMessage({
      message: content,
      conversationId: conversationId.value,
    });

    conversationId.value = result.conversation_id;
    localStorage.setItem("bfp_chat_conversation_id", result.conversation_id);

    addMessage({
      role: "bot",
      content: result.reply,
      emergency: result.emergency,
      actions: result.actions ?? [],
    });
  } catch (error) {
    const response = error.response?.data;

    addMessage({
      role: "bot",
      content:
        response?.reply ??
        response?.message ??
        "The assistant is temporarily unavailable. For an active emergency, move to safety and call 911.",
      actions: response?.actions ?? [
        {
          type: "call",
          label: "Call 911",
          value: "911",
        },
      ],
    });
  } finally {
    loading.value = false;

    if (!isOpen.value) {
      unreadCount.value += 1;
    }

    scrollToBottom();
  }
}

function selectSuggestion(suggestion) {
  if (loading.value) return;
  userInput.value = suggestion;
  void sendMessage();
}

function openCallConfirmation(number) {
  pendingCallNumber.value = number;
  callConfirmation.title = "No internet connection";
  callConfirmation.description =
    "You are currently offline. Do you still want to call 911 from your device?";
  callConfirmation.variant = "warning";
  callConfirmation.confirmText = "Call 911";
  callConfirmation.loading = false;
  callConfirmation.open = true;
}

function executeCall() {
  if (!pendingCallNumber.value) return;
  window.location.href = `tel:${pendingCallNumber.value}`;
  pendingCallNumber.value = "";
  callConfirmation.open = false;
}

function closeCallConfirmation() {
  pendingCallNumber.value = "";
  callConfirmation.open = false;
}

function handleAction(action) {
  if (action.type === "call" && action.value) {
    if (!navigator.onLine && action.value === "911") {
      openCallConfirmation(action.value);
      return;
    }

    window.location.href = `tel:${action.value}`;
    return;
  }

  if (action.type === "report") {
    router.push("/citizen/report");
  }
}

onMounted(() => {
  window.addEventListener("online", setConnectionState);
  window.addEventListener("offline", setConnectionState);
});

onBeforeUnmount(() => {
  window.removeEventListener("online", setConnectionState);
  window.removeEventListener("offline", setConnectionState);
});

watch(messages, scrollToBottom, { deep: true });
</script>

<style scoped>
.chatbot-shell {
  position: fixed;
  right: max(1.25rem, env(safe-area-inset-right));
  bottom: max(1.25rem, env(safe-area-inset-bottom));
  z-index: 999;
  font-family: inherit;
  color: var(--text-primary);
}

.chatbot-launcher {
  position: relative;
  min-width: 3.5rem;
  height: 3.5rem;
  padding: 0 1rem;
  border: 1px solid rgba(255, 255, 255, 0.16);
  border-radius: 999px;
  background: var(--primary-color);
  color: #fff;
  box-shadow: var(--shadow-lg);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.55rem;
  cursor: pointer;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  white-space: nowrap;
  transition:
    transform 0.18s ease,
    box-shadow 0.18s ease,
    background-color 0.18s ease;
}

.chatbot-launcher:hover {
  background: var(--primary-dark);
  transform: translateY(-2px);
  box-shadow: var(--shadow-xl);
}

.chatbot-launcher:focus-visible,
.header-icon-btn:focus-visible,
.suggestion-btn:focus-visible,
.action-btn:focus-visible,
.send-btn:focus-visible {
  outline: 3px solid rgba(220, 38, 38, 0.2);
  outline-offset: 2px;
}

.launcher-label {
  line-height: 1;
}

.notification-badge {
  position: absolute;
  top: -0.35rem;
  right: -0.2rem;
  min-width: 1.35rem;
  height: 1.35rem;
  padding: 0 0.28rem;
  border: 2px solid var(--bg-primary);
  border-radius: 999px;
  background: var(--accent-color);
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.68rem;
  font-weight: 900;
  line-height: 1;
}

.chatbot-window {
  width: clamp(22rem, 30vw, 26.5rem);
  height: min(42rem, calc(100dvh - 3rem));
  max-height: 760px;
  min-height: 32rem;
  border: 1px solid var(--border-light);
  border-radius: 1rem;
  background: var(--bg-primary);
  box-shadow: var(--shadow-xl);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  animation: chatbot-enter 0.2s ease-out;
}

.chatbot-header {
  min-width: 0;
  padding: 0.8rem 0.85rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.16);
  background: var(--primary-color);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.assistant-identity {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.assistant-mark {
  width: 2.25rem;
  height: 2.25rem;
  flex: 0 0 2.25rem;
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 0.7rem;
  background: rgba(255, 255, 255, 0.14);
  display: grid;
  place-items: center;
}

.assistant-copy {
  min-width: 0;
}

.assistant-title-row {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.assistant-copy h2 {
  margin: 0;
  color: #fff;
  font-size: var(--bfp-font-body);
  font-weight: 850;
  line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.assistant-copy p {
  margin: 0.18rem 0 0;
  color: rgba(255, 255, 255, 0.82);
  font-size: var(--bfp-font-small);
  line-height: 1.25;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.connection-pill {
  flex: 0 0 auto;
  min-height: 1.35rem;
  padding: 0.16rem 0.45rem;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.65rem;
  font-weight: 800;
  line-height: 1;
}

.connection-pill.online {
  background: rgba(22, 163, 74, 0.2);
  color: #dcfce7;
}

.connection-pill.offline {
  background: rgba(245, 158, 11, 0.2);
  color: #fef3c7;
}

.connection-dot {
  width: 0.42rem;
  height: 0.42rem;
  border-radius: 50%;
  background: currentColor;
}

.header-icon-btn {
  width: 2rem;
  height: 2rem;
  flex: 0 0 2rem;
  padding: 0;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 0.6rem;
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition:
    background-color 0.18s ease,
    transform 0.18s ease;
}

.header-icon-btn:hover {
  background: rgba(255, 255, 255, 0.18);
  transform: translateY(-1px);
}

.offline-notice {
  padding: 0.55rem 0.8rem;
  border-bottom: 1px solid rgba(234, 88, 12, 0.2);
  background: rgba(234, 88, 12, 0.08);
  color: #c2410c;
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

:global([data-theme="dark"]) .offline-notice {
  color: #fdba74;
}

.chatbot-body {
  flex: 1;
  min-height: 0;
  display: grid;
  grid-template-rows: minmax(0, 1fr) auto;
  background: var(--bg-primary);
}

.chatbot-messages {
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-gutter: stable;
  padding: 0.9rem 0.85rem 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  scroll-behavior: smooth;
}

.chatbot-messages::-webkit-scrollbar {
  width: 6px;
}

.chatbot-messages::-webkit-scrollbar-track {
  background: transparent;
}

.chatbot-messages::-webkit-scrollbar-thumb {
  background: var(--border-color);
  border-radius: 999px;
}

.message-row {
  min-width: 0;
  display: flex;
  align-items: flex-end;
  gap: 0.45rem;
}

.message-row.user {
  justify-content: flex-end;
}

.message-avatar {
  width: 1.8rem;
  height: 1.8rem;
  flex: 0 0 1.8rem;
  border-radius: 0.55rem;
  display: grid;
  place-items: center;
}

.bot-avatar {
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.user-avatar {
  background: rgba(37, 99, 235, 0.09);
  color: #2563eb;
}

.message-stack {
  max-width: min(82%, 19rem);
  min-width: 0;
}

.message-row.user .message-stack {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
}

.message-meta {
  margin: 0 0 0.2rem 0.15rem;
  color: var(--text-tertiary);
  font-size: 0.67rem;
  font-weight: 700;
  line-height: 1;
}

.message-row.user .message-meta {
  margin-right: 0.15rem;
}

.message-bubble {
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 0.2rem 0.8rem 0.8rem 0.8rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  box-shadow: var(--shadow-sm);
  overflow-wrap: anywhere;
}

.message-bubble p {
  margin: 0;
  color: inherit;
  font-size: var(--bfp-font-label);
  line-height: 1.5;
  white-space: pre-wrap;
}

.message-row.user .message-bubble {
  border-color: var(--primary-color);
  border-radius: 0.8rem 0.2rem 0.8rem 0.8rem;
  background: var(--primary-color);
  color: #fff;
}

.message-row.emergency .message-bubble {
  border-color: rgba(220, 38, 38, 0.34);
  background: rgba(220, 38, 38, 0.075);
}

.emergency-label {
  margin-bottom: 0.45rem;
  color: #dc2626;
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: var(--bfp-font-small);
  font-weight: 850;
}

.message-actions {
  margin-top: 0.65rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.action-btn {
  min-height: 2rem;
  padding: 0.35rem 0.62rem;
  border: 1px solid var(--border-color);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  cursor: pointer;
  font-size: var(--bfp-font-small);
  font-weight: 800;
  transition:
    transform 0.16s ease,
    border-color 0.16s ease,
    background-color 0.16s ease;
}

.action-btn:hover {
  transform: translateY(-1px);
  border-color: var(--primary-color);
}

.action-btn.danger {
  border-color: var(--primary-color);
  background: var(--primary-color);
  color: #fff;
}

.action-btn.danger:hover {
  background: var(--primary-dark);
}

.action-btn.report {
  border-color: rgba(37, 99, 235, 0.28);
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.typing-row {
  align-items: flex-end;
}

.typing-bubble {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.typing-indicator {
  display: inline-flex;
  align-items: center;
  gap: 0.18rem;
}

.typing-indicator span {
  width: 0.34rem;
  height: 0.34rem;
  border-radius: 50%;
  background: var(--text-secondary);
  animation: typing-bounce 1.15s infinite ease-in-out;
}

.typing-indicator span:nth-child(2) {
  animation-delay: 0.12s;
}

.typing-indicator span:nth-child(3) {
  animation-delay: 0.24s;
}

.typing-text {
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}

.quick-section {
  padding: 0.65rem 0.8rem 0.75rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.quick-heading {
  margin-bottom: 0.5rem;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.75rem;
}

.quick-eyebrow {
  color: var(--primary-color);
  display: block;
  font-size: 0.65rem;
  font-weight: 900;
  letter-spacing: 0.08em;
  line-height: 1;
}

.quick-heading p {
  margin: 0.2rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.3;
}

.suggestions-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.4rem;
}

.suggestion-btn {
  min-width: 0;
  min-height: 2.25rem;
  padding: 0.38rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  display: flex;
  align-items: center;
  gap: 0.45rem;
  text-align: left;
  cursor: pointer;
  font-size: var(--bfp-font-small);
  font-weight: 750;
  line-height: 1.25;
  transition:
    transform 0.16s ease,
    border-color 0.16s ease,
    background-color 0.16s ease;
}

.suggestion-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  border-color: currentColor;
}

.suggestion-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.suggestion-icon {
  width: 1.65rem;
  height: 1.65rem;
  flex: 0 0 1.65rem;
  border-radius: 0.5rem;
  display: grid;
  place-items: center;
}

.tone-red .suggestion-icon {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-green .suggestion-icon {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.tone-orange .suggestion-icon {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.tone-blue .suggestion-icon {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.chatbot-composer {
  padding: 0.65rem 0.75rem 0.55rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.composer-field {
  min-width: 0;
  min-height: 2.65rem;
  padding: 0.28rem 0.3rem 0.28rem 0.65rem;
  border: 1px solid var(--border-color);
  border-radius: 0.75rem;
  background: var(--bg-primary);
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: end;
  gap: 0.45rem;
  transition:
    border-color 0.16s ease,
    box-shadow 0.16s ease;
}

.composer-field.focused {
  border-color: var(--primary-color);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.08);
}

.composer-leading-icon {
  align-self: center;
  color: var(--text-tertiary);
}

.composer-field textarea {
  width: 100%;
  min-height: 1.9rem;
  max-height: 6rem;
  margin: 0;
  padding: 0.36rem 0;
  border: 0;
  border-radius: 0;
  outline: 0;
  resize: none;
  overflow-y: auto;
  background: transparent;
  color: var(--text-primary);
  box-shadow: none;
  font: inherit;
  font-size: var(--bfp-font-label);
  line-height: 1.4;
}

.composer-field textarea:focus {
  border: 0;
  outline: 0;
  box-shadow: none;
}

.composer-field textarea::placeholder {
  color: var(--text-tertiary);
}

.send-btn {
  width: 2rem;
  height: 2rem;
  padding: 0;
  border: 0;
  border-radius: 0.58rem;
  background: var(--primary-color);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition:
    background-color 0.16s ease,
    transform 0.16s ease;
}

.send-btn:hover:not(:disabled) {
  background: var(--primary-dark);
  transform: translateY(-1px);
}

.send-btn:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.composer-footer {
  margin-top: 0.32rem;
  padding: 0 0.1rem;
  color: var(--text-tertiary);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  font-size: 0.66rem;
  line-height: 1.2;
}

.composer-footer .nearLimit {
  color: var(--warning-color);
  font-weight: 800;
}

.spin {
  animation: spin 0.9s linear infinite;
}

@keyframes chatbot-enter {
  from {
    opacity: 0;
    transform: translateY(0.6rem) scale(0.985);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes typing-bounce {
  0%,
  60%,
  100% {
    transform: translateY(0);
    opacity: 0.48;
  }
  30% {
    transform: translateY(-0.18rem);
    opacity: 1;
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

:global(html.compact-layout) .chatbot-messages {
  padding-top: 0.7rem;
  gap: 0.62rem;
}

:global(html.compact-layout) .quick-section,
:global(html.compact-layout) .chatbot-composer {
  padding-top: 0.5rem;
  padding-bottom: 0.5rem;
}

@media (max-width: 768px) {
  .chatbot-shell {
    right: max(0.9rem, env(safe-area-inset-right));
    bottom: max(0.9rem, env(safe-area-inset-bottom));
  }

  .chatbot-window {
    width: min(25rem, calc(100vw - 1.8rem));
    height: min(40rem, calc(100dvh - 1.8rem));
    min-height: 0;
  }

  .chatbot-launcher {
    width: 3.35rem;
    min-width: 3.35rem;
    height: 3.35rem;
    padding: 0;
    border-radius: 50%;
  }

  .launcher-label {
    display: none;
  }
}

@media (max-width: 560px) {
  .chatbot-shell.open {
    inset: 0;
    z-index: 999;
  }

  .chatbot-window {
    width: 100%;
    height: 100dvh;
    max-height: none;
    border: 0;
    border-radius: 0;
    box-shadow: none;
  }

  .chatbot-header {
    padding-top: max(0.78rem, env(safe-area-inset-top));
    padding-left: max(0.75rem, env(safe-area-inset-left));
    padding-right: max(0.75rem, env(safe-area-inset-right));
  }

  .chatbot-composer {
    padding-bottom: max(0.55rem, env(safe-area-inset-bottom));
  }

  .message-stack {
    max-width: min(84%, 22rem);
  }

  .suggestions-grid {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 390px) {
  .assistant-copy p,
  .connection-pill {
    display: none;
  }

  .suggestions-grid {
    grid-template-columns: 1fr;
  }

  .quick-heading p {
    display: none;
  }

  .composer-leading-icon,
  .composer-footer span:first-child {
    display: none;
  }

  .composer-field {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .message-avatar {
    width: 1.65rem;
    height: 1.65rem;
    flex-basis: 1.65rem;
  }
}

@media (max-height: 620px) and (min-width: 561px) {
  .chatbot-window {
    height: calc(100dvh - 1.5rem);
    min-height: 0;
  }

  .quick-heading p {
    display: none;
  }

  .suggestions-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }

  .suggestion-btn {
    justify-content: center;
  }

  .suggestion-btn > span:last-child {
    display: none;
  }
}

@media (prefers-reduced-motion: reduce) {
  .chatbot-window,
  .typing-indicator span,
  .spin {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
  }
}
</style>
