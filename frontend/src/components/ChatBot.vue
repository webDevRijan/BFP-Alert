<template>
  <div class="chatbot-container">
    <button
      class="chatbot-toggle"
      @click="toggleChat"
      title="Chat with Assistant"
      aria-label="Chat with BFP Assistant"
    >
      <MessageCircle />
      <span v-if="hasNewMessages" class="notification-badge animate-pulse">
        {{ unreadCount }}
      </span>
    </button>

    <div v-if="isOpen" class="chatbot-window animate-slide-in-right">
      <div class="chatbot-header">
        <div class="header-left">
          <div class="avatar-circle">
            <MessageCircle class="avatar-icon" />
          </div>
          <div class="header-text">
            <h4>BFP Assistant</h4>
            <p>Fire safety and BFP-Alert guidance</p>
          </div>
        </div>

        <div class="header-right">
          <span class="status-pill">
            <span class="status-dot"></span>
            Online
          </span>
          <button class="close-btn" @click="toggleChat" aria-label="Close chat">
            <X />
          </button>
        </div>
      </div>

      <div class="chatbot-body">
        <div class="chatbot-messages" ref="messagesContainer">
          <div
            v-for="message in messages"
            :key="message.id"
            :class="['message', message.role, { emergency: message.emergency }]"
          >
            <div class="message-content">
              {{ message.content }}

              <div v-if="message.actions?.length" class="message-actions">
                <button
                  v-for="action in message.actions"
                  :key="`${message.id}-${action.type}`"
                  class="action-btn"
                  :class="{ danger: action.type === 'call' }"
                  @click="handleAction(action)"
                >
                  <Phone v-if="action.type === 'call'" :size="15" />
                  <FileWarning v-else :size="15" />
                  {{ action.label }}
                </button>
              </div>
            </div>
          </div>

          <div v-if="loading" class="message bot">
            <div class="message-content">
              <div class="typing-indicator">
                <span></span><span></span><span></span>
              </div>
            </div>
          </div>
        </div>

        <div class="chatbot-suggestions">
          <p class="suggestions-label">Quick questions:</p>
          <div class="suggestions-row">
            <button
              v-for="suggestion in suggestions"
              :key="suggestion"
              class="suggestion-btn hover-lift"
              :disabled="loading"
              @click="selectSuggestion(suggestion)"
            >
              {{ suggestion }}
            </button>
          </div>
        </div>
      </div>

      <form class="chatbot-input" @submit.prevent="sendMessage">
        <input
          v-model="userInput"
          type="text"
          maxlength="1500"
          autocomplete="off"
          placeholder="Ask about fire safety or reporting..."
          :disabled="loading"
        />
        <button
          type="submit"
          :disabled="!userInput.trim() || loading"
          class="send-btn"
          aria-label="Send message"
        >
          <Send :size="18" />
        </button>
      </form>
    </div>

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
import { computed, nextTick, reactive, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { FileWarning, MessageCircle, Phone, Send, X } from "lucide-vue-next";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import { sendChatMessage } from "../services/chatbot";

const router = useRouter();

const isOpen = ref(false);
const userInput = ref("");
const messages = ref([]);
const loading = ref(false);
const unreadCount = ref(0);
const messagesContainer = ref(null);
const conversationId = ref(localStorage.getItem("bfp_chat_conversation_id"));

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
  "How do I report a fire?",
  "Give me home fire safety tips.",
  "Paano maiwasan ang electrical fire?",
  "What should I do during a fire?",
];

const hasNewMessages = computed(() => unreadCount.value > 0);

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
  userInput.value = suggestion;
  sendMessage();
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
    router.push("/report");
  }
}

watch(messages, scrollToBottom, { deep: true });
</script>

<style scoped>
.chatbot-container {
  position: fixed;
  bottom: 2rem;
  right: 2rem;
  z-index: 999;
  font-family: inherit;
}

/* Toggle button */
.chatbot-toggle {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background-color: var(--primary-color);
  color: white;
  border: none;
  cursor: pointer;
  box-shadow: var(--shadow-lg);
  transition: all 0.3s ease;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}

.chatbot-toggle:hover {
  background-color: var(--primary-dark);
  transform: scale(1.06) translateY(-2px);
  box-shadow: 0 0 20px rgba(220, 38, 38, 0.38);
}

.chatbot-toggle svg {
  width: 24px;
  height: 24px;
  transition: all 0.3s ease;
}

.notification-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background-color: var(--accent-color);
  color: white;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  font-weight: 700;
}

/* Chat window */
.chatbot-window {
  position: fixed;
  right: 2rem;
  bottom: 6rem;
  width: 360px;
  max-width: calc(100vw - 3rem);
  height: min(540px, 80vh); /* a bit taller so input doesn't get cut */
  background-color: rgba(15, 15, 15, 0.98);
  backdrop-filter: blur(16px);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-xl);
  border: 1px solid var(--border-light);
  overflow: hidden;

  /* KEY CHANGE: Use grid so header/body/input are always visible */
  display: grid;
  grid-template-rows: auto minmax(0, 1fr) auto;
}

/* Header */
.chatbot-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 1rem;
  background: linear-gradient(
    135deg,
    var(--primary-color) 0%,
    var(--primary-dark) 100%
  );
  color: white;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-width: 0;
}

.avatar-circle {
  width: 32px;
  height: 32px;
  border-radius: 999px;
  background-color: rgba(255, 255, 255, 0.18);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.avatar-icon {
  width: 18px;
  height: 18px;
}

.header-text h4 {
  margin: 0;
  font-size: 0.95rem;
  font-weight: 600;
}

.header-text p {
  margin: 0.1rem 0 0;
  font-size: 0.75rem;
  opacity: 0.9;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
  background-color: rgba(15, 255, 120, 0.16);
  font-size: 0.7rem;
  font-weight: 500;
}

.status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background-color: #22c55e;
}

.close-btn {
  background: none;
  border: none;
  color: white;
  cursor: pointer;
  padding: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform 0.3s ease;
}

.close-btn:hover {
  transform: rotate(90deg) scale(1.1);
}

.close-btn svg {
  width: 18px;
  height: 18px;
}

/* Body (messages + suggestions) */
.chatbot-body {
  min-height: 0; /* IMPORTANT so it can shrink inside grid */
  display: flex;
  flex-direction: column;
  background-color: var(--bg-primary);
}

/* Messages */
.chatbot-messages {
  flex: 1;
  min-height: 0; /* allow flex child to shrink and scroll */
  overflow-y: auto;
  padding: 0.9rem 0.9rem 0.6rem;
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}

.message {
  display: flex;
  gap: 0.5rem;
  animation: slideInUp 0.25s ease-out;
}

.message.user {
  justify-content: flex-end;
}

.message-content {
  max-width: 80%;
  padding: 0.6rem 0.9rem;
  border-radius: var(--radius-md);
  word-wrap: break-word;
  white-space: pre-wrap;
  font-size: 0.9rem;
  line-height: 1.45;
}

.message.user .message-content {
  background-color: var(--primary-color);
  color: white;
  border-radius: var(--radius-md) 0 var(--radius-md) var(--radius-md);
}

.message.bot .message-content {
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border-light);
  border-radius: 0 var(--radius-md) var(--radius-md) var(--radius-md);
}

/* Typing indicator */
.typing-indicator {
  display: flex;
  gap: 3px;
  padding: 0.25rem 0;
}

.typing-indicator span {
  width: 6px;
  height: 6px;
  background-color: var(--text-secondary);
  border-radius: 50%;
  animation: bounce 1.4s infinite;
}

.typing-indicator span:nth-child(2) {
  animation-delay: 0.2s;
}

.typing-indicator span:nth-child(3) {
  animation-delay: 0.4s;
}

/* Suggestions */
.chatbot-suggestions {
  border-top: 1px solid var(--border-light);
  padding: 0.5rem 0.9rem 0.7rem;
  background-color: var(--bg-secondary);
}

.suggestions-label {
  margin: 0 0 0.35rem;
  font-size: 0.75rem;
  color: var(--text-secondary);
}

.suggestions-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.suggestion-btn {
  padding: 0.35rem 0.7rem;
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: 999px;
  cursor: pointer;
  font-size: 0.75rem;
  transition: all 0.25s ease;
  color: var(--text-primary);
}

.suggestion-btn:hover {
  background-color: rgba(255, 68, 68, 0.08);
  border-color: var(--primary-color);
  color: var(--primary-color);
  transform: translateY(-1px);
}

/* Input — grid so input always visible, never pushed out */
.chatbot-input {
  display: grid;
  grid-template-columns: 1fr auto;
  column-gap: 0.5rem;
  align-items: center;
  padding: 0.7rem 0.8rem;
  border-top: 1px solid var(--border-light);
  background-color: var(--bg-secondary);
}

.chatbot-input input {
  width: 100%;
  margin: 0;
  padding: 0.6rem 0.75rem;
  border-radius: var(--radius-md);
  border: 1px solid var(--border-light);
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.9rem;
}

.chatbot-input input:focus {
  outline: none;
  border-color: var(--primary-color);
}

.send-btn {
  white-space: nowrap;
  padding: 0.55rem 0.9rem;
  background-color: var(--primary-color);
  color: white;
  border: none;
  border-radius: var(--radius-md);
  cursor: pointer;
  font-weight: 500;
  transition: all 0.25s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.send-btn:hover:not(:disabled) {
  background-color: var(--primary-dark);
  transform: scale(1.03) translateX(2px);
}

.send-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Animations */
@keyframes bounce {
  0%,
  80%,
  100% {
    transform: scale(0);
  }
  40% {
    transform: scale(1);
  }
}

/* Tablet */
@media (max-width: 768px) {
  .chatbot-container {
    bottom: 1.5rem;
    right: 1.5rem;
  }

  .chatbot-toggle {
    width: 54px;
    height: 54px;
  }

  .chatbot-toggle svg {
    width: 22px;
    height: 22px;
  }

  .chatbot-window {
    right: 1.25rem;
    bottom: 5.5rem;
    width: 320px;
    height: min(500px, 80vh);
  }

  .message-content {
    max-width: 85%;
    font-size: 0.88rem;
  }
}

/* Mobile */
@media (max-width: 480px) {
  .chatbot-container {
    bottom: 0.75rem;
    right: 0.75rem;
  }

  .chatbot-toggle {
    width: 48px;
    height: 48px;
  }

  .chatbot-toggle svg {
    width: 18px;
    height: 18px;
  }

  .notification-badge {
    width: 18px;
    height: 18px;
    font-size: 0.6rem;
    top: -6px;
    right: -6px;
  }

  .chatbot-window {
    right: 0.5rem;
    left: 0.5rem;
    bottom: 4.5rem;
    width: auto;
    height: min(75vh, 460px);
  }

  .chatbot-header {
    padding: 0.6rem 0.7rem;
  }

  .header-text h4 {
    font-size: 0.9rem;
  }

  .header-text p {
    font-size: 0.72rem;
  }

  .chatbot-messages {
    padding: 0.6rem 0.55rem 0.45rem;
    gap: 0.4rem;
  }

  .message-content {
    max-width: 92%;
    padding: 0.45rem 0.65rem;
    font-size: 0.8rem;
  }

  .chatbot-suggestions {
    padding: 0.45rem 0.55rem 0.55rem;
  }

  .suggestions-label {
    font-size: 0.72rem;
  }

  .suggestion-btn {
    font-size: 0.72rem;
    padding: 0.3rem 0.6rem;
  }

  .chatbot-input {
    padding: 0.5rem 0.55rem;
    column-gap: 0.4rem;
  }

  .chatbot-input input {
    font-size: 0.8rem;
    padding: 0.45rem 0.6rem;
  }

  .send-btn {
    padding: 0.45rem 0.65rem;
  }

  .send-btn svg {
    width: 14px;
    height: 14px;
  }
}

/* Ultra-small */
@media (max-width: 360px) {
  .chatbot-window {
    bottom: 4.25rem;
    left: 0.4rem;
    right: 0.4rem;
    height: min(78vh, 440px);
  }

  .message-content {
    font-size: 0.76rem;
  }
}

/* Controlled emergency response */
.message.bot.emergency .message-content {
  border-color: var(--primary-color);
  background-color: rgba(220, 38, 38, 0.09);
}

.message-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  margin-top: 0.75rem;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  padding: 0.42rem 0.7rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
  font-size: 0.76rem;
  font-weight: 600;
}

.action-btn.danger {
  border-color: var(--primary-color);
  background: var(--primary-color);
  color: white;
}

.action-btn:hover {
  transform: translateY(-1px);
}
</style>
