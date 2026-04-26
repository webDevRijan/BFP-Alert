<template>
  <div class="chatbot-container">
    <!-- Floating toggle button -->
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

    <!-- Chat window -->
    <div v-if="isOpen" class="chatbot-window animate-slide-in-right">
      <!-- Header -->
      <div class="chatbot-header">
        <div class="header-left">
          <div class="avatar-circle">
            <MessageCircle class="avatar-icon" />
          </div>
          <div class="header-text">
            <h4>BFP Assistant</h4>
            <p>Ask about fire safety, reporting, or nearby stations.</p>
          </div>
        </div>
        <div class="header-right">
          <span class="status-pill">
            <span class="status-dot"></span>
            Online
          </span>
          <button class="close-btn" @click="toggleChat">
            <X />
          </button>
        </div>
      </div>

      <!-- Body (messages + suggestions) -->
      <div class="chatbot-body">
        <!-- Messages -->
        <div class="chatbot-messages" ref="messagesContainer">
          <div
            v-for="(message, index) in messages"
            :key="index"
            :class="['message', message.role, 'animate-fade-in']"
          >
            <div class="message-content">
              {{ message.content }}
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

        <!-- Suggestions -->
        <div class="chatbot-suggestions">
          <p class="suggestions-label">Quick questions:</p>
          <div class="suggestions-row">
            <button
              v-for="suggestion in suggestions"
              :key="suggestion"
              class="suggestion-btn hover-lift"
              @click="selectSuggestion(suggestion)"
            >
              {{ suggestion }}
            </button>
          </div>
        </div>
      </div>

      <!-- Input -->
      <div class="chatbot-input">
        <input
          v-model="userInput"
          type="text"
          placeholder="Ask me something about fire safety or reporting..."
          @keyup.enter="sendMessage"
        />
        <button
          @click="sendMessage"
          :disabled="!userInput.trim() || loading"
          class="send-btn"
        >
          <Send :size="18" />
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, watch, onMounted } from "vue";
import { MessageCircle, X, Send } from "lucide-vue-next";

const isOpen = ref(false);
const userInput = ref("");
const messages = ref([]);
const loading = ref(false);
const unreadCount = ref(0);
const messagesContainer = ref(null);

const suggestions = [
  "Nearest fire station",
  "Fire safety tips",
  "How to report a fire",
  "What do I do while waiting?",
];

const hasNewMessages = computed(() => unreadCount.value > 0);

const scrollToBottom = () => {
  nextTick(() => {
    const el = messagesContainer.value;
    if (el) {
      el.scrollTop = el.scrollHeight;
    }
  });
};

const toggleChat = () => {
  isOpen.value = !isOpen.value;

  if (isOpen.value) {
    // Opening chat: reset unread counter
    unreadCount.value = 0;

    if (messages.value.length === 0) {
      initializeChat();
    } else {
      scrollToBottom();
    }
  }
};

const initializeChat = () => {
  messages.value = [
    {
      role: "bot",
      content:
        "Hello! I'm the BFP Assistant. You can ask me about fire safety, how to report an incident, or how to find the nearest fire station.",
    },
  ];
  scrollToBottom();
};

const sendMessage = async () => {
  if (!userInput.value.trim()) return;

  const content = userInput.value.trim();

  messages.value.push({
    role: "user",
    content,
  });

  userInput.value = "";
  loading.value = true;
  scrollToBottom();

  setTimeout(() => {
    const response = generateResponse(content);
    messages.value.push({
      role: "bot",
      content: response,
    });
    loading.value = false;

    // If the chat was somehow closed before response, bump unread counter
    if (!isOpen.value) {
      unreadCount.value += 1;
    }

    scrollToBottom();
  }, 500);
};

const selectSuggestion = (suggestion) => {
  userInput.value = suggestion;
  sendMessage();
};

const generateResponse = (message) => {
  const msg = message.toLowerCase();

  if (msg.includes("nearest") || msg.includes("station")) {
    return "To find your nearest fire station, open the map (or 'Nearby' section) and enable location services. The nearest BFP station will be highlighted when available.";
  }
  if (msg.includes("safety") || msg.includes("tips")) {
    return [
      "Basic Fire Safety Tips:",
      "1. Install and regularly test smoke alarms.",
      "2. Keep exits clear and know at least two escape routes.",
      "3. Keep flammable items away from stoves and open flames.",
      "4. Never leave cooking unattended.",
      "5. In case of fire: evacuate immediately and call 911 or your local BFP.",
    ].join("\n");
  }
  if (msg.includes("report") || msg.includes("incident")) {
    return [
      "To report a fire incident:",
      "1. Go to the 'Report Incident' section.",
      "2. Provide the exact location (use map or manual entry).",
      "3. Describe what you see (smoke, flames, trapped people, etc.).",
      "4. Set the severity level and attach a photo if it's safe to do so.",
      "5. Submit your report. BFP responders will be notified right away.",
    ].join("\n");
  }
  if (
    msg.includes("waiting") ||
    msg.includes("while") ||
    msg.includes("before they arrive")
  ) {
    return [
      "While waiting for BFP responders:",
      "1. Move everyone to a safe area away from the fire.",
      "2. Do not re-enter a burning building.",
      "3. If safe, turn off gas and electricity from the main switch.",
      "4. Guide responders to the exact location when they arrive.",
      "5. Stay calm and keep emergency numbers handy.",
    ].join("\n");
  }
  if (msg.includes("location")) {
    return "To share your location, enable GPS/location services on your device and use the map in the app. In a production system, the app would use your GPS automatically (with your permission).";
  }

  return "Thanks for your message! I can help with fire safety tips, how to report an incident, and how to find nearby fire stations. Try asking: “How do I report a fire?” or “Give me home fire safety tips.”";
};

// Auto-scroll whenever messages change
watch(
  messages,
  () => {
    scrollToBottom();
  },
  { deep: true },
);

onMounted(() => {
  // You can preload the welcome message here if you want:
  // initializeChat();
});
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
</style>
