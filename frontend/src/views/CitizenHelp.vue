<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div class="citizen-page">
      <PageHeaderBar
        title="Help & Virtual Assistant"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      />

      <div class="page-content">
        <div class="help-grid">
          <!-- LEFT: Chatbot + FAQ -->
          <div class="left-column">
            <!-- Chat Area -->
            <div class="chatbot-card">
              <div class="chat-header">
                <div class="chat-title">
                  <MessageCircle size="18" />
                  <div>
                    <h2>BFP-Alert Assistant</h2>
                    <p>
                      Ask about reporting, safety tips, or how the app works.
                    </p>
                  </div>
                </div>
                <span class="chat-status">
                  <span class="status-dot"></span>
                  Online
                </span>
              </div>

              <div class="chat-messages" ref="messagesContainer">
                <div
                  v-for="msg in messages"
                  :key="msg.id"
                  class="message"
                  :class="msg.from"
                >
                  <div class="message-content">
                    {{ msg.text }}
                  </div>
                </div>
              </div>

              <div class="quick-prompts">
                <p class="quick-label">Quick questions:</p>
                <button
                  v-for="(prompt, idx) in quickPrompts"
                  :key="idx"
                  class="chip"
                  @click="useQuickPrompt(prompt)"
                >
                  {{ prompt }}
                </button>
              </div>

              <div class="chat-input-area">
                <input
                  v-model="chatMessage"
                  type="text"
                  placeholder="Ask me about reports, safety tips, or how BFP-Alert works..."
                  @keyup.enter="sendMessage"
                  class="chat-input"
                />
                <button @click="sendMessage" class="send-btn">
                  <Send size="18" />
                </button>
              </div>
              <p class="chat-hint">
                ⚠️ For life-threatening emergencies, call 911 or your local BFP
                station first. This assistant is for guidance only.
              </p>
            </div>

            <!-- FAQ Section -->
            <div class="faq-section">
              <div class="faq-header">
                <h2>Frequently Asked Questions</h2>
                <p>Tap a question to see the answer.</p>
              </div>
              <div class="faq-item" v-for="faq in faqs" :key="faq.id">
                <input
                  :id="`faq-${faq.id}`"
                  type="checkbox"
                  class="faq-checkbox"
                />
                <label :for="`faq-${faq.id}`" class="faq-question">
                  {{ faq.question }}
                </label>
                <div class="faq-answer">
                  {{ faq.answer }}
                </div>
              </div>
            </div>
          </div>

          <!-- RIGHT: Emergency + Quick Help -->
          <div class="right-column">
            <div class="emergency-card">
              <div class="emergency-header">
                <AlertTriangle size="22" />
                <h2>In Immediate Danger?</h2>
              </div>
              <p>
                If there is an active fire, explosion, or someone is trapped,
                contact authorities first before using this app.
              </p>
              <div class="emergency-actions">
                <button class="primary-call-btn">
                  <Phone size="18" />
                  Call 911
                </button>
                <div class="bfp-contacts">
                  <p class="contacts-label">Local BFP (example):</p>
                  <p class="contact-line">
                    <MapPin size="14" />
                    BFP – Victoria Fire Station
                  </p>
                  <p class="contact-line phone">
                    <Phone size="14" />
                    (XXX) XXX-XXXX
                  </p>
                </div>
              </div>
            </div>

            <div class="quick-help-card">
              <h3>Common Actions</h3>
              <p>Select an option to go directly to that page.</p>
              <div class="quick-actions">
                <router-link to="/citizen/report" class="quick-link">
                  Report a new fire incident
                </router-link>
                <router-link to="/citizen/my-reports" class="quick-link">
                  View or follow up my reports
                </router-link>
                <router-link to="/citizen/safety-tips" class="quick-link">
                  Read fire safety tips
                </router-link>
              </div>
            </div>

            <div class="info-card">
              <div class="info-header">
                <Info size="18" />
                <h3>About BFP-Alert</h3>
              </div>
              <p>
                BFP-Alert helps citizens quickly report fire incidents,
                visualize them on a live map, and receive updates as the Bureau
                of Fire Protection responds.
              </p>
              <p>
                Use this Help page whenever you’re unsure how to report, track,
                or understand the status of a fire incident.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </CitizenLayout>
</template>

<script setup>
import { ref, onMounted, nextTick } from "vue";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import {
  Send,
  AlertTriangle,
  Phone,
  Info,
  MessageCircle,
  MapPin,
} from "lucide-vue-next";

const theme = ref("light");
const chatMessage = ref("");
const messages = ref([
  {
    id: 1,
    from: "bot",
    text: "Hello! I'm the BFP-Alert Assistant. How can I help you today?",
  },
  {
    id: 2,
    from: "bot",
    text: "You can ask about reporting fires, tracking your reports, or fire safety tips.",
  },
]);

const quickPrompts = [
  "How do I report a fire?",
  "How can I track my incident status?",
  "What should I do while waiting for BFP?",
  "What are basic fire safety tips at home?",
];

const faqs = ref([
  {
    id: 1,
    question: "How do I report a fire emergency?",
    answer:
      "Go to the “Report Incident” page from your dashboard. Provide the exact location, description of the fire, and severity level. Your report is sent immediately to the BFP.",
  },
  {
    id: 2,
    question: "What should I do if I'm in immediate danger?",
    answer:
      "If you are in immediate danger, call 911 or your local BFP station and evacuate immediately. Only use the app if it is safe to do so and you are already in a secure area.",
  },
  {
    id: 3,
    question: "Can I edit or cancel my report after submission?",
    answer:
      "You can view and update details in the “My Reports” section while it is still pending. Once responders are assigned, contact the BFP station directly for critical changes.",
  },
  {
    id: 4,
    question: "How will I know when responders are on the way?",
    answer:
      "Your report’s status will update in real-time (e.g., Pending, Responding, Contained, Resolved). You can see this in the “My Reports” page and on the incident map.",
  },
  {
    id: 5,
    question: "Is my personal information safe?",
    answer:
      "Yes. We only collect information needed for emergency response. Your data is protected and shared only with authorized BFP personnel.",
  },
]);

const messagesContainer = ref(null);

const scrollToBottom = async () => {
  await nextTick();
  if (messagesContainer.value) {
    const el = messagesContainer.value;
    el.scrollTop = el.scrollHeight;
  }
};

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const sendMessage = () => {
  const text = chatMessage.value.trim();
  if (!text) return;

  // Add user message
  messages.value.push({
    id: Date.now(),
    from: "user",
    text,
  });
  chatMessage.value = "";
  scrollToBottom();

  // Simple bot reply (placeholder – replace with real API later)
  setTimeout(() => {
    messages.value.push({
      id: Date.now() + 1,
      from: "bot",
      text: "Thanks for your question. For emergencies call 911 or your local BFP. For app-related help, check the FAQs or go to 'Report Incident' or 'My Reports'.",
    });
    scrollToBottom();
  }, 500);
};

const useQuickPrompt = (prompt) => {
  chatMessage.value = prompt;
  sendMessage();
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
  scrollToBottom();
});
</script>

<style scoped>
.citizen-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.page-content {
  flex: 1;
  padding: 2rem;
  background-color: var(--bg-primary);
}

/* GRID LAYOUT */
.help-grid {
  max-width: 1100px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 1.3fr);
  gap: 2rem;
}

.left-column,
.right-column {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

/* CHATBOT CARD */
.chatbot-card {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 10px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.chat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.chat-title {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.chat-title h2 {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-primary);
}

.chat-title p {
  margin: 0.15rem 0 0 0;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.chat-status {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.8rem;
  color: var(--text-secondary);
}

.status-dot {
  width: 8px;
  height: 8px;
  background-color: #22c55e;
  border-radius: 50%;
}

/* MESSAGES */
.chat-messages {
  background-color: var(--bg-primary);
  border-radius: 8px;
  border: 1px solid var(--border-light);
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  max-height: 260px;
  overflow-y: auto;
}

.message {
  display: flex;
}

.message.bot {
  justify-content: flex-start;
}

.message.user {
  justify-content: flex-end;
}

.message-content {
  max-width: 80%;
  padding: 0.65rem 0.85rem;
  border-radius: 8px;
  font-size: 0.9rem;
  line-height: 1.5;
}

.message.bot .message-content {
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  border: 1px solid var(--border-light);
}

.message.user .message-content {
  background-color: #ff4444;
  color: #ffffff;
}

/* QUICK PROMPTS */
.quick-prompts {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.quick-label {
  width: 100%;
  margin: 0;
  font-size: 0.8rem;
  color: var(--text-secondary);
}

.chip {
  border: 1px solid var(--border-light);
  border-radius: 999px;
  padding: 0.3rem 0.7rem;
  background-color: var(--bg-primary);
  font-size: 0.8rem;
  color: var(--text-primary);
  cursor: pointer;
  transition: all 0.2s ease;
}

.chip:hover {
  border-color: #ff4444;
  color: #ff4444;
}

/* CHAT INPUT */
.chat-input-area {
  display: flex;
  gap: 0.75rem;
  align-items: center;
}

.chat-input {
  flex: 1;
  padding: 0.85rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  font-size: 0.95rem;
  transition: border-color 0.2s ease;
}

.chat-input:focus {
  outline: none;
  border-color: #ff4444;
}

.send-btn {
  padding: 0.85rem 1rem;
  background-color: #ff4444;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.send-btn:hover {
  background-color: #ff2222;
}

.chat-hint {
  font-size: 0.8rem;
  color: var(--text-secondary);
  margin: 0.25rem 0 0 0;
}

/* FAQ */
.faq-section {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.faq-header h2 {
  margin: 0;
  font-size: 1.15rem;
  color: var(--text-primary);
}

.faq-header p {
  margin: 0.2rem 0 0 0;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.faq-item {
  border: 1px solid var(--border-light);
  border-radius: 8px;
  overflow: hidden;
  background-color: var(--bg-secondary);
}

.faq-checkbox {
  display: none;
}

.faq-question {
  display: block;
  padding: 0.85rem 1rem;
  color: var(--text-primary);
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.faq-question:hover {
  background-color: rgba(255, 68, 68, 0.05);
  color: #ff4444;
}

.faq-answer {
  max-height: 0;
  overflow: hidden;
  padding: 0 1rem;
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-size: 0.9rem;
  line-height: 1.6;
  transition: all 0.3s ease;
}

.faq-checkbox:checked + .faq-question + .faq-answer {
  max-height: 300px;
  padding: 0.75rem 1rem 1rem;
  border-top: 1px solid var(--border-light);
}

/* RIGHT COLUMN CARDS */
.emergency-card,
.quick-help-card,
.info-card {
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 10px;
  padding: 1.25rem 1.5rem;
}

.emergency-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #ff4444;
}

.emergency-header h2 {
  margin: 0;
  font-size: 1.1rem;
}

.emergency-card p {
  margin: 0.5rem 0 1rem 0;
  font-size: 0.9rem;
  color: var(--text-primary);
}

.emergency-actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.primary-call-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.7rem 1rem;
  border-radius: 6px;
  border: none;
  background-color: #ff4444;
  color: #ffffff;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.9rem;
  align-self: flex-start;
}

.primary-call-btn:hover {
  background-color: #ff2222;
}

.bfp-contacts {
  padding: 0.75rem 0.85rem;
  border-radius: 6px;
  background-color: var(--bg-primary);
  border: 1px dashed var(--border-light);
  font-size: 0.85rem;
}

.contacts-label {
  margin: 0 0 0.4rem 0;
  font-weight: 600;
  color: var(--text-secondary);
}

.contact-line {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin: 0.1rem 0;
  color: var(--text-primary);
}

.contact-line.phone {
  font-weight: 600;
}

/* QUICK HELP CARD */
.quick-help-card h3 {
  margin: 0 0 0.4rem 0;
  font-size: 1.05rem;
  color: var(--text-primary);
}

.quick-help-card p {
  margin: 0 0 0.75rem 0;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.quick-actions {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.quick-link {
  display: block;
  font-size: 0.9rem;
  padding: 0.6rem 0.75rem;
  border-radius: 6px;
  border: 1px solid var(--border-light);
  color: var(--text-primary);
  text-decoration: none;
  transition: all 0.2s ease;
}

.quick-link:hover {
  border-color: #ff4444;
  background-color: rgba(255, 68, 68, 0.05);
  color: #ff4444;
}

/* INFO CARD */
.info-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.info-header h3 {
  margin: 0;
  font-size: 1rem;
}

.info-card p {
  margin: 0.5rem 0 0 0;
  font-size: 0.85rem;
  color: var(--text-primary);
}

/* RESPONSIVE */
@media (max-width: 992px) {
  .help-grid {
    grid-template-columns: minmax(0, 1.7fr) minmax(0, 1.3fr);
  }
}

@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .help-grid {
    grid-template-columns: 1fr;
  }

  .chat-messages {
    max-height: 220px;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .chat-messages {
    max-height: 200px;
    padding: 0.75rem;
  }

  .message-content {
    max-width: 85%;
    font-size: 0.85rem;
    padding: 0.6rem 0.8rem;
  }

  .chat-title h2 {
    font-size: 1rem;
  }

  .chat-title p {
    font-size: 0.8rem;
  }

  .faq-header h2 {
    font-size: 1rem;
  }
}
</style>
