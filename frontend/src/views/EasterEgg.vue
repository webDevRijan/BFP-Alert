<template>
  <div class="public-page">
    <!-- Public Header (no sidebar) -->
    <header class="page-header-bar">
      <div class="header-left">
        <div class="brand">
          <Flame class="brand-icon" :size="20" />
          <h1>Easter Eggs</h1>
        </div>
        <p class="subtitle">
          A small fun corner: mini games + fire safety trivia.
        </p>
      </div>

      <div class="header-right">
        <router-link to="/" class="back-btn" aria-label="Back to Home">
          <ArrowLeft :size="16" />
          <span>Home</span>
        </router-link>

        <button
          class="theme-toggle-btn"
          type="button"
          @click="toggleTheme"
          :title="theme === 'light' ? 'Dark Mode' : 'Light Mode'"
          aria-label="Toggle theme"
        >
          <Moon v-if="theme === 'light'" :size="18" />
          <Sun v-else :size="18" />
        </button>
      </div>
    </header>

    <main class="page-content">
      <!-- Intro -->
      <section class="hero-card">
        <div class="hero-left">
          <h2>Welcome 👋</h2>
          <p>
            These are lightweight mini-games and trivia (no backend required).
            Perfect for testing UI, animations, and keeping the app friendly.
          </p>
        </div>
        <div class="hero-right">
          <div class="pill">
            <Sparkles :size="16" />
            <span>Public page</span>
          </div>
          <div class="pill">
            <ShieldAlert :size="16" />
            <span>Safety-themed</span>
          </div>
        </div>
      </section>

      <!-- Grid -->
      <section class="grid">
        <!-- Game 1: Tap the Flame -->
        <article class="card">
          <div class="card-top">
            <div class="card-title">
              <Gamepad2 :size="18" />
              <h3>Tap the Flame</h3>
            </div>
            <span class="badge" :class="{ live: tap.running }">
              {{ tap.running ? "LIVE" : "READY" }}
            </span>
          </div>

          <p class="muted">
            Click the flame as many times as you can in
            <strong>10 seconds</strong>.
          </p>

          <div class="tap-area">
            <button
              class="flame-btn"
              type="button"
              :disabled="!tap.running && tap.finished"
              @click="handleTap"
              :aria-label="
                tap.running ? 'Tap flame' : 'Tap flame (start first)'
              "
            >
              <Flame :size="38" />
            </button>

            <div class="tap-stats">
              <div class="stat">
                <span class="stat-label">Time</span>
                <span class="stat-value">{{ tap.timeLeft }}s</span>
              </div>
              <div class="stat">
                <span class="stat-label">Taps</span>
                <span class="stat-value">{{ tap.count }}</span>
              </div>
              <div class="stat">
                <span class="stat-label">Best</span>
                <span class="stat-value">{{ tap.best }}</span>
              </div>
            </div>
          </div>

          <div class="card-actions">
            <button
              class="btn secondary"
              type="button"
              @click="startTapGame"
              :disabled="tap.running"
            >
              <Play :size="16" />
              <span>{{ tap.finished ? "Play again" : "Start" }}</span>
            </button>
            <button
              class="btn ghost"
              type="button"
              @click="resetTapGame"
              :disabled="tap.running"
            >
              <RotateCcw :size="16" />
              <span>Reset</span>
            </button>
          </div>
        </article>

        <!-- Game 2: Fire Safety Quiz -->
        <article class="card">
          <div class="card-top">
            <div class="card-title">
              <ClipboardList :size="18" />
              <h3>Quick Safety Quiz</h3>
            </div>
            <span class="badge"> {{ quizIndex + 1 }}/{{ quiz.length }} </span>
          </div>

          <p class="muted">{{ currentQuiz.question }}</p>

          <div class="choices">
            <button
              v-for="(c, idx) in currentQuiz.choices"
              :key="idx"
              class="choice"
              type="button"
              :disabled="quizAnswered"
              @click="answerQuiz(idx)"
            >
              <span class="choice-dot"></span>
              <span class="choice-text">{{ c }}</span>
            </button>
          </div>

          <div
            v-if="quizAnswered"
            class="result"
            :class="{ ok: quizWasCorrect }"
          >
            <div class="result-row">
              <CheckCircle2 v-if="quizWasCorrect" :size="18" />
              <XCircle v-else :size="18" />
              <p class="result-text">
                {{ quizWasCorrect ? "Correct!" : "Not quite." }}
                <span class="result-sub">{{ currentQuiz.explain }}</span>
              </p>
            </div>
          </div>

          <div class="card-actions">
            <button class="btn secondary" type="button" @click="nextQuiz">
              <ArrowRight :size="16" />
              <span>{{
                quizIndex === quiz.length - 1 ? "Restart" : "Next"
              }}</span>
            </button>

            <div class="score">
              <Trophy :size="16" />
              <span>Score: {{ quizScore }}/{{ quiz.length }}</span>
            </div>
          </div>
        </article>

        <!-- Fun: Hidden Message + Random Tip -->
        <article class="card">
          <div class="card-top">
            <div class="card-title">
              <Wand2 :size="18" />
              <h3>Lucky Drawer</h3>
            </div>
            <span class="badge">FUN</span>
          </div>

          <p class="muted">
            Tap the button to reveal a random fire-safety reminder (good for
            citizens too).
          </p>

          <div class="tip-box" role="status" aria-live="polite">
            <Lightbulb :size="18" />
            <p class="tip-text">
              {{ currentTip }}
            </p>
          </div>

          <div class="card-actions">
            <button class="btn primary" type="button" @click="rollTip">
              <Dice5 :size="16" />
              <span>Roll tip</span>
            </button>
            <button class="btn ghost" type="button" @click="copyTip">
              <Copy :size="16" />
              <span>Copy</span>
            </button>
          </div>
        </article>
      </section>

      <footer class="footer">
        <p class="muted small">
          ⚠️ For real emergencies, call 911 / your local BFP station. This page
          is for fun and UI testing.
        </p>
      </footer>
    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from "vue";
import {
  Flame,
  Moon,
  Sun,
  ArrowLeft,
  Sparkles,
  ShieldAlert,
  Gamepad2,
  Play,
  RotateCcw,
  ClipboardList,
  ArrowRight,
  CheckCircle2,
  XCircle,
  Trophy,
  Wand2,
  Lightbulb,
  Dice5,
  Copy,
} from "lucide-vue-next";

const theme = ref("light");

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);

  // Load best score
  const best = Number(localStorage.getItem("tapBest") || "0");
  tap.value.best = Number.isFinite(best) ? best : 0;

  // Initialize tip
  rollTip();
});

onBeforeUnmount(() => {
  stopTapTimer();
});

/* ---------------------------
   Game 1: Tap the Flame
---------------------------- */
const tap = ref({
  running: false,
  finished: false,
  count: 0,
  timeLeft: 10,
  best: 0,
});

let tapTimer = null;

const startTapGame = () => {
  if (tap.value.running) return;

  tap.value.running = true;
  tap.value.finished = false;
  tap.value.count = 0;
  tap.value.timeLeft = 10;

  stopTapTimer();
  tapTimer = window.setInterval(() => {
    tap.value.timeLeft -= 1;
    if (tap.value.timeLeft <= 0) {
      endTapGame();
    }
  }, 1000);
};

const stopTapTimer = () => {
  if (tapTimer) {
    clearInterval(tapTimer);
    tapTimer = null;
  }
};

const endTapGame = () => {
  stopTapTimer();
  tap.value.running = false;
  tap.value.finished = true;

  if (tap.value.count > tap.value.best) {
    tap.value.best = tap.value.count;
    localStorage.setItem("tapBest", String(tap.value.best));
  }
};

const handleTap = () => {
  if (!tap.value.running) return;
  tap.value.count += 1;
};

const resetTapGame = () => {
  if (tap.value.running) return;
  tap.value.finished = false;
  tap.value.count = 0;
  tap.value.timeLeft = 10;
};

/* ---------------------------
   Game 2: Quiz
---------------------------- */
const quiz = ref([
  {
    question: "If a pan catches fire on the stove, what should you do first?",
    choices: [
      "Pour water on it",
      "Cover with lid / turn off heat",
      "Throw it outside",
    ],
    correct: 1,
    explain:
      "Turn off the heat and cover the pan with a lid to smother the flames.",
  },
  {
    question: "What is the safest way to check if a door is hot during a fire?",
    choices: [
      "Use the back of your hand",
      "Kick the door",
      "Use your forehead",
    ],
    correct: 0,
    explain:
      "Use the back of your hand—it's more sensitive and helps prevent burns.",
  },
  {
    question: "In smoke, the best place to move is…",
    choices: ["High and fast", "Low and slow", "Standing still"],
    correct: 1,
    explain: "Stay low—smoke rises and air is cleaner closer to the floor.",
  },
]);

const quizIndex = ref(0);
const quizScore = ref(0);
const quizAnswered = ref(false);
const quizWasCorrect = ref(false);

const currentQuiz = computed(() => quiz.value[quizIndex.value]);

const answerQuiz = (choiceIdx) => {
  if (quizAnswered.value) return;
  quizAnswered.value = true;

  const ok = choiceIdx === currentQuiz.value.correct;
  quizWasCorrect.value = ok;
  if (ok) quizScore.value += 1;
};

const nextQuiz = () => {
  // restart if last
  if (quizIndex.value === quiz.value.length - 1) {
    quizIndex.value = 0;
    quizScore.value = 0;
    quizAnswered.value = false;
    quizWasCorrect.value = false;
    return;
  }

  quizIndex.value += 1;
  quizAnswered.value = false;
  quizWasCorrect.value = false;
};

/* ---------------------------
   Lucky Drawer Tips
---------------------------- */
const tips = [
  "Keep a small fire extinguisher in the kitchen and check its pressure gauge monthly.",
  "Do not overload extension cords—avoid using multiple high-wattage appliances on one outlet.",
  "Plan an escape route and practice it with your family. Two ways out is best.",
  "Install smoke alarms and test them regularly. Replace batteries when needed.",
  "If your clothes catch fire: STOP, DROP, and ROLL.",
  "Keep emergency numbers visible and teach kids how to call for help safely.",
];

const currentTip = ref("—");

const rollTip = () => {
  const idx = Math.floor(Math.random() * tips.length);
  currentTip.value = tips[idx];
};

const copyTip = async () => {
  try {
    await navigator.clipboard.writeText(currentTip.value);
    // Tiny inline feedback without a modal (keeps this page standalone)
    currentTip.value = "✅ Copied! " + currentTip.value;
    window.setTimeout(() => {
      rollTip();
    }, 900);
  } catch (e) {
    // If clipboard fails (some browsers), do nothing harmful
  }
};
</script>

<style scoped>
.public-page {
  min-height: 100vh;
  background-color: var(--bg-primary);
  display: flex;
  flex-direction: column;
}

/* Header (aligned with your system theme variables) */
.page-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.1rem 1.25rem;
  background-color: var(--bg-secondary);
  border-bottom: 1px solid var(--border-light);
  position: sticky;
  top: 0;
  z-index: 50;
}

.header-left {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 0;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  min-width: 0;
}

.brand-icon {
  color: #ff4444;
  flex-shrink: 0;
}

.header-left h1 {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 900;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.subtitle {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.88rem;
  line-height: 1.25;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-shrink: 0;
}

.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.55rem 0.75rem;
  border-radius: 10px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-weight: 800;
  font-size: 0.9rem;
  text-decoration: none;
}

.back-btn:hover {
  border-color: #ff4444;
  color: #ff4444;
  text-decoration: none;
}

.theme-toggle-btn {
  background: rgba(255, 68, 68, 0.1);
  border: 1px solid #ff4444;
  color: #ff4444;
  cursor: pointer;
  padding: 0.55rem;
  border-radius: 10px;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.theme-toggle-btn:hover {
  background-color: #ff4444;
  color: #ffffff;
}

.page-content {
  width: 100%;
  max-width: 1100px;
  margin: 0 auto;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.hero-card {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 16px;
  padding: 1.1rem 1.2rem;
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  align-items: center;
}

.hero-card h2 {
  margin: 0;
  font-size: 1.15rem;
  color: var(--text-primary);
  font-weight: 900;
}

.hero-card p {
  margin: 0.35rem 0 0;
  color: var(--text-secondary);
  font-size: 0.92rem;
  line-height: 1.45;
}

.hero-right {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  justify-content: flex-end;
}

.pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.45rem 0.7rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-weight: 800;
  font-size: 0.85rem;
}

.grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;
}

.card {
  background: var(--bg-secondary);
  border: 1px solid var(--border-light);
  border-radius: 16px;
  padding: 1rem;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  min-height: 320px;
}

.card-top {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  align-items: center;
}

.card-title {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  min-width: 0;
}

.card-title h3 {
  margin: 0;
  font-size: 1.02rem;
  font-weight: 900;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.muted {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.92rem;
  line-height: 1.45;
}

.muted.small {
  font-size: 0.85rem;
}

.badge {
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-weight: 900;
  font-size: 0.72rem;
  letter-spacing: 0.08em;
}

.badge.live {
  border-color: rgba(76, 175, 80, 0.35);
  background: rgba(76, 175, 80, 0.12);
  color: #2e7d32;
}

/* Tap game */
.tap-area {
  display: flex;
  gap: 0.9rem;
  align-items: center;
  justify-content: space-between;
}

.flame-btn {
  width: 96px;
  height: 96px;
  border-radius: 20px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: #ff4444;
  cursor: pointer;
  transition: transform 0.12s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.flame-btn:active {
  transform: scale(0.96);
}

.flame-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.tap-stats {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.6rem;
}

.stat {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  border-radius: 14px;
  padding: 0.55rem 0.7rem;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.stat-label {
  font-size: 0.75rem;
  color: var(--text-secondary);
  font-weight: 700;
}

.stat-value {
  font-size: 1.05rem;
  color: var(--text-primary);
  font-weight: 900;
}

/* Quiz */
.choices {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.choice {
  width: 100%;
  text-align: left;
  padding: 0.7rem 0.85rem;
  border-radius: 12px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  font-weight: 800;
  transition: all 0.15s ease;
}

.choice:hover {
  border-color: #ff4444;
  color: #ff4444;
  background-color: rgba(255, 68, 68, 0.05);
}

.choice:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.choice-dot {
  width: 10px;
  height: 10px;
  border-radius: 999px;
  background: rgba(255, 68, 68, 0.2);
  border: 1px solid rgba(255, 68, 68, 0.35);
  flex-shrink: 0;
}

.result {
  border: 1px solid rgba(255, 68, 68, 0.35);
  background: rgba(255, 68, 68, 0.08);
  border-radius: 12px;
  padding: 0.75rem 0.85rem;
}

.result.ok {
  border-color: rgba(76, 175, 80, 0.35);
  background: rgba(76, 175, 80, 0.1);
}

.result-row {
  display: flex;
  gap: 0.6rem;
  align-items: flex-start;
  color: var(--text-primary);
}

.result-text {
  margin: 0;
  font-weight: 900;
  font-size: 0.9rem;
}

.result-sub {
  display: block;
  margin-top: 0.2rem;
  font-weight: 600;
  color: var(--text-secondary);
}

/* Tips */
.tip-box {
  border: 1px dashed var(--border-light);
  background: var(--bg-primary);
  border-radius: 14px;
  padding: 0.8rem 0.9rem;
  display: flex;
  gap: 0.6rem;
  align-items: flex-start;
}

.tip-text {
  margin: 0;
  color: var(--text-primary);
  font-weight: 700;
  line-height: 1.45;
}

/* Actions */
.card-actions {
  margin-top: auto;
  display: flex;
  gap: 0.6rem;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.6rem 0.85rem;
  border-radius: 999px;
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-weight: 900;
  font-size: 0.9rem;
  cursor: pointer;
}

.btn:hover {
  border-color: #ff4444;
  color: #ff4444;
}

.btn.primary {
  border-color: #ff4444;
  background: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.btn.primary:hover {
  background: #ff2222;
  color: #fff;
}

.btn.secondary {
  border-color: #ff4444;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.btn.ghost {
  background: transparent;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.score {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  color: var(--text-secondary);
  font-weight: 800;
  font-size: 0.9rem;
}

.footer {
  padding: 0.5rem 0 1rem;
}

/* Responsive */
@media (max-width: 980px) {
  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 700px) {
  .page-content {
    padding: 1rem;
  }

  .hero-card {
    flex-direction: column;
    align-items: flex-start;
  }

  .header-left .subtitle {
    display: none;
  }

  .grid {
    grid-template-columns: 1fr;
  }

  .card {
    min-height: unset;
  }

  .tap-area {
    flex-direction: column;
    align-items: stretch;
  }

  .tap-stats {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .back-btn span {
    display: none;
  }

  .back-btn {
    padding: 0.55rem;
  }
}
</style>
