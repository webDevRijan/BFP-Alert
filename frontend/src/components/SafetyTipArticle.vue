<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="safety-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="content.title"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <RouterLink
            to="/citizen/safety-tips"
            class="action-btn header-action"
          >
            <ArrowLeft :size="17" />
            <span>{{ t("safety.back") }}</span>
          </RouterLink>

          <button
            class="action-btn emergency-action"
            type="button"
            @click="callConfirmation = true"
          >
            <PhoneCall :size="17" />
            <span>{{ t("safety.call911") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="hero-card">
          <div class="hero-copy">
            <div class="topic-label">
              <ShieldCheck :size="15" />
              {{ t("safety.preparednessGuide") }}
            </div>

            <h1>{{ content.heroTitle }}</h1>
            <p>{{ content.heroSubtitle }}</p>

            <div class="hero-meta">
              <span>
                <BookOpenCheck :size="15" />
                {{ t("safety.fourPartGuide") }}
              </span>
              <span>
                <Clock3 :size="15" />
                {{ t("safety.quickRead") }}
              </span>
            </div>
          </div>

          <div
            class="hero-visual"
            :class="`tone-${tip.tone}`"
            aria-hidden="true"
          >
            <div class="visual-orbit orbit-one"></div>
            <div class="visual-orbit orbit-two"></div>

            <div class="visual-main-icon">
              <component
                :is="tipIcon"
                :size="58"
                stroke-width="1.7"
              />
            </div>

            <div class="visual-mini mini-one">
              <ShieldCheck :size="18" />
            </div>
            <div class="visual-mini mini-two">
              <Sparkles :size="18" />
            </div>
          </div>
        </section>

        <section class="lesson-nav-card">
          <div class="lesson-progress">
            <div>
              <span class="progress-label">
                {{
                  t("safety.sectionProgress", {
                    current: activeSection + 1,
                    total: sections.length,
                  })
                }}
              </span>
              <strong>{{ sections[activeSection].label }}</strong>
            </div>

            <span>
              {{
                Math.round(
                  ((activeSection + 1) /
                    sections.length) *
                    100,
                )
              }}%
            </span>
          </div>

          <div class="progress-track" aria-hidden="true">
            <span
              :style="{
                width: `${
                  ((activeSection + 1) /
                    sections.length) *
                  100
                }%`,
              }"
            ></span>
          </div>

          <div
            class="lesson-tabs"
            role="tablist"
            :aria-label="t('safety.sectionNavigation')"
          >
            <button
              v-for="(section, index) in sections"
              :key="section.key"
              type="button"
              role="tab"
              :aria-selected="activeSection === index"
              :class="{ active: activeSection === index }"
              @click="selectSection(index)"
            >
              <component :is="section.icon" :size="16" />
              <span>{{ section.label }}</span>
            </button>
          </div>
        </section>

        <section
          ref="articleRef"
          class="lesson-card"
        >
          <Transition
            :name="reducedMotion ? undefined : 'lesson-fade'"
            mode="out-in"
          >
            <div
              :key="sections[activeSection].key"
              class="lesson-content"
            >
              <!-- Overview -->
              <template v-if="sections[activeSection].key === 'overview'">
                <div class="section-heading">
                  <div class="section-icon tone-blue">
                    <Info :size="20" />
                  </div>

                  <div>
                    <span class="eyebrow">
                      {{ t("safety.startHere") }}
                    </span>
                    <h2>{{ content.overviewTitle }}</h2>
                    <p>{{ content.overview }}</p>
                  </div>
                </div>

                <div class="quick-facts">
                  <article
                    v-for="(fact, index) in content.quickFacts"
                    :key="fact"
                    class="fact-card"
                  >
                    <div class="fact-number">
                      {{ String(index + 1).padStart(2, "0") }}
                    </div>

                    <p>{{ fact }}</p>
                  </article>
                </div>

                <div class="visual-tip">
                  <div
                    class="visual-tip-icon"
                    :class="`tone-${tip.tone}`"
                  >
                    <component :is="tipIcon" :size="24" />
                  </div>

                  <div>
                    <strong>{{ t("safety.rememberThis") }}</strong>
                    <p>{{ content.quickFacts[0] }}</p>
                  </div>
                </div>
              </template>

              <!-- Guide -->
              <template v-else-if="sections[activeSection].key === 'guide'">
                <div class="section-heading">
                  <div class="section-icon tone-orange">
                    <ListChecks :size="20" />
                  </div>

                  <div>
                    <span class="eyebrow">
                      {{ t("safety.stepByStep") }}
                    </span>
                    <h2>{{ t("safety.guideTitle") }}</h2>
                    <p>{{ t("safety.guideHelp") }}</p>
                  </div>
                </div>

                <div class="steps-grid">
                  <article
                    v-for="(step, index) in content.steps"
                    :key="step.title"
                    class="step-card"
                  >
                    <div class="step-top">
                      <span class="step-number">
                        {{ index + 1 }}
                      </span>

                      <h3>{{ step.title }}</h3>
                    </div>

                    <p>{{ step.body }}</p>

                    <ul>
                      <li
                        v-for="bullet in step.bullets"
                        :key="bullet"
                      >
                        <CheckCircle2 :size="15" />
                        <span>{{ bullet }}</span>
                      </li>
                    </ul>
                  </article>
                </div>
              </template>

              <!-- Reminders -->
              <template v-else-if="sections[activeSection].key === 'remember'">
                <div class="section-heading">
                  <div class="section-icon tone-red">
                    <ShieldAlert :size="20" />
                  </div>

                  <div>
                    <span class="eyebrow">
                      {{ t("safety.safetyFirst") }}
                    </span>
                    <h2>{{ t("safety.remindersTitle") }}</h2>
                    <p>{{ t("safety.remindersHelp") }}</p>
                  </div>
                </div>

                <div class="warning-card">
                  <div class="warning-icon">
                    <TriangleAlert :size="22" />
                  </div>

                  <div>
                    <strong>{{ content.warningTitle }}</strong>
                    <p>{{ content.warning }}</p>
                  </div>
                </div>

                <div class="reminder-grid">
                  <article
                    v-for="reminder in content.reminders"
                    :key="reminder"
                    class="reminder-card"
                  >
                    <ShieldCheck :size="18" />
                    <p>{{ reminder }}</p>
                  </article>
                </div>
              </template>

              <!-- Checklist -->
              <template v-else>
                <div class="section-heading">
                  <div class="section-icon tone-green">
                    <ClipboardCheck :size="20" />
                  </div>

                  <div>
                    <span class="eyebrow">
                      {{ t("safety.selfCheck") }}
                    </span>
                    <h2>{{ t("safety.checklistTitle") }}</h2>
                    <p>{{ t("safety.checklistHelp") }}</p>
                  </div>
                </div>

                <div class="checklist-summary">
                  <div>
                    <strong>
                      {{ checkedCount }}/{{ content.checklist.length }}
                    </strong>
                    <span>{{ t("safety.completed") }}</span>
                  </div>

                  <div class="check-progress">
                    <span
                      :style="{
                        width: `${
                          content.checklist.length
                            ? (checkedCount /
                                content.checklist.length) *
                              100
                            : 0
                        }%`,
                      }"
                    ></span>
                  </div>

                  <button
                    v-if="checkedCount"
                    type="button"
                    class="reset-checklist"
                    @click="resetChecklist"
                  >
                    <RotateCcw :size="15" />
                    {{ t("safety.reset") }}
                  </button>
                </div>

                <div class="checklist">
                  <label
                    v-for="(item, index) in content.checklist"
                    :key="item"
                    class="check-item"
                    :class="{ checked: checklist[index] }"
                  >
                    <input
                      v-model="checklist[index]"
                      type="checkbox"
                    />

                    <span class="check-box">
                      <Check :size="15" />
                    </span>

                    <span>{{ item }}</span>
                  </label>
                </div>

                <div
                  v-if="
                    checkedCount ===
                    content.checklist.length
                  "
                  class="complete-card"
                >
                  <PartyPopper :size="22" />
                  <div>
                    <strong>{{ t("safety.completeTitle") }}</strong>
                    <p>{{ t("safety.completeHelp") }}</p>
                  </div>
                </div>
              </template>
            </div>
          </Transition>

          <div class="lesson-footer">
            <button
              type="button"
              class="nav-btn secondary-nav"
              :disabled="activeSection === 0"
              @click="selectSection(activeSection - 1)"
            >
              <ChevronLeft :size="17" />
              <span>{{ t("common.previous") }}</span>
            </button>

            <span>
              {{ sections[activeSection].label }}
            </span>

            <button
              type="button"
              class="nav-btn primary-nav"
              :disabled="
                activeSection === sections.length - 1
              "
              @click="selectSection(activeSection + 1)"
            >
              <span>{{ t("common.next") }}</span>
              <ChevronRight :size="17" />
            </button>
          </div>
        </section>

        <section class="related-section">
          <div class="related-heading">
            <div>
              <span class="eyebrow">
                {{ t("safety.keepLearning") }}
              </span>
              <h2>{{ t("safety.relatedTitle") }}</h2>
            </div>

            <RouterLink
              to="/citizen/safety-tips"
              class="all-guides-link"
            >
              {{ t("safety.allGuides") }}
              <ArrowRight :size="15" />
            </RouterLink>
          </div>

          <div class="related-grid">
            <RouterLink
              v-for="related in relatedTips"
              :key="related.id"
              :to="`/citizen/safety-tip/${related.id}`"
              class="related-card"
            >
              <span
                class="related-icon"
                :class="`tone-${related.tone}`"
              >
                <component
                  :is="iconFor(related.icon)"
                  :size="20"
                />
              </span>

              <div>
                <strong>
                  {{
                    related[
                      isFilipino ? "fil" : "en"
                    ].title
                  }}
                </strong>
                <p>
                  {{
                    related[
                      isFilipino ? "fil" : "en"
                    ].cardDescription
                  }}
                </p>
              </div>

              <ChevronRight :size="17" />
            </RouterLink>
          </div>
        </section>
      </main>

      <ConfirmationModal
        v-model="callConfirmation"
        variant="warning"
        :title="t('safety.callConfirmTitle')"
        :description="t('safety.callConfirmDescription')"
        :confirm-text="t('safety.callConfirmButton')"
        @confirm="call911"
      />
    </div>
  </CitizenLayout>
</template>

<script setup>
import {
  computed,
  ref,
  watch,
} from "vue";
import { RouterLink } from "vue-router";
import {
  AlarmSmoke,
  ArrowLeft,
  ArrowRight,
  Backpack,
  BookOpenCheck,
  Check,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  ClipboardCheck,
  Clock3,
  DoorOpen,
  FireExtinguisher,
  Footprints,
  Info,
  ListChecks,
  MapPinned,
  PartyPopper,
  PhoneCall,
  RotateCcw,
  ShieldAlert,
  ShieldCheck,
  Sparkles,
  TriangleAlert,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "./PageHeaderBar.vue";
import ConfirmationModal from "./ConfirmationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { safetyTips } from "../data/safetyTips";
import "../styles/bfpTypography.css";

const props = defineProps({
  tip: {
    type: Object,
    required: true,
  },
});

const messages = {
  en: {
    "safety.back": "Safety Tips",
    "safety.call911": "Call 911",
    "safety.preparednessGuide": "BFP-Alert safety guide",
    "safety.fourPartGuide": "4-part learning guide",
    "safety.quickRead": "Quick, practical lesson",
    "safety.sectionProgress": "Section {current} of {total}",
    "safety.sectionNavigation": "Safety lesson sections",
    "safety.startHere": "Start here",
    "safety.rememberThis": "Remember this",
    "safety.stepByStep": "Step-by-step",
    "safety.guideTitle": "What to do",
    "safety.guideHelp":
      "Work through each step and use the bullet points as a quick reference.",
    "safety.safetyFirst": "Safety first",
    "safety.remindersTitle": "Important reminders",
    "safety.remindersHelp":
      "These are the points worth remembering when conditions become stressful.",
    "safety.selfCheck": "Self-check",
    "safety.checklistTitle": "Preparedness checklist",
    "safety.checklistHelp":
      "Check each item as you review or prepare it with your household.",
    "safety.completed": "completed",
    "safety.reset": "Reset",
    "safety.completeTitle": "Checklist complete",
    "safety.completeHelp":
      "You reviewed every preparation item in this guide. Revisit the checklist whenever your home or family situation changes.",
    "safety.keepLearning": "Keep learning",
    "safety.relatedTitle": "Related safety guides",
    "safety.allGuides": "View all guides",
    "safety.callConfirmTitle": "Call emergency services?",
    "safety.callConfirmDescription":
      "Confirm to open your device's phone service and call 911. Use this for an active emergency from a safe location.",
    "safety.callConfirmButton": "Continue to call",
    "section.overview": "Overview",
    "section.guide": "Guide",
    "section.remember": "Remember",
    "section.checklist": "Checklist",
  },
  fil: {
    "safety.back": "Safety Tips",
    "safety.call911": "Tumawag sa 911",
    "safety.preparednessGuide": "BFP-Alert safety guide",
    "safety.fourPartGuide": "4-part learning guide",
    "safety.quickRead": "Mabilis at praktikal na lesson",
    "safety.sectionProgress": "Seksyon {current} ng {total}",
    "safety.sectionNavigation": "Mga seksyon ng safety lesson",
    "safety.startHere": "Magsimula rito",
    "safety.rememberThis": "Tandaan ito",
    "safety.stepByStep": "Hakbang-hakbang",
    "safety.guideTitle": "Ano ang gagawin",
    "safety.guideHelp":
      "Sundan ang bawat hakbang at gamitin ang bullet points bilang mabilis na reference.",
    "safety.safetyFirst": "Kaligtasan muna",
    "safety.remindersTitle": "Mahahalagang paalala",
    "safety.remindersHelp":
      "Ito ang mga puntong dapat tandaan kapag nagiging stressful ang sitwasyon.",
    "safety.selfCheck": "Sariling pagsusuri",
    "safety.checklistTitle": "Preparedness checklist",
    "safety.checklistHelp":
      "I-check ang bawat item habang nire-review o inihahanda ito kasama ang pamilya.",
    "safety.completed": "kumpleto",
    "safety.reset": "I-reset",
    "safety.completeTitle": "Kumpleto ang checklist",
    "safety.completeHelp":
      "Na-review mo ang lahat ng preparation item sa guide na ito. Balikan ang checklist kapag may nagbago sa bahay o pamilya.",
    "safety.keepLearning": "Ipagpatuloy ang pag-aaral",
    "safety.relatedTitle": "Kaugnay na safety guides",
    "safety.allGuides": "Tingnan lahat",
    "safety.callConfirmTitle": "Tumawag sa emergency services?",
    "safety.callConfirmDescription":
      "Kumpirmahin upang buksan ang phone service ng iyong device at tumawag sa 911. Gamitin ito para sa aktibong emergency mula sa ligtas na lugar.",
    "safety.callConfirmButton": "Magpatuloy sa pagtawag",
    "section.overview": "Pangkalahatan",
    "section.guide": "Gabay",
    "section.remember": "Tandaan",
    "section.checklist": "Checklist",
  },
};

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, isFilipino } = useI18n(messages);

const activeSection = ref(0);
const checklist = ref([]);
const articleRef = ref(null);
const callConfirmation = ref(false);

const content = computed(() =>
  props.tip[isFilipino.value ? "fil" : "en"],
);

const sections = computed(() => [
  {
    key: "overview",
    label: t("section.overview"),
    icon: Info,
  },
  {
    key: "guide",
    label: t("section.guide"),
    icon: ListChecks,
  },
  {
    key: "remember",
    label: t("section.remember"),
    icon: ShieldAlert,
  },
  {
    key: "checklist",
    label: t("section.checklist"),
    icon: ClipboardCheck,
  },
]);

const iconMap = {
  route: Footprints,
  alarm: AlarmSmoke,
  extinguisher: FireExtinguisher,
  kit: Backpack,
  meeting: MapPinned,
  escape: DoorOpen,
};

const tipIcon = computed(() =>
  iconFor(props.tip.icon),
);

const relatedTips = computed(() => {
  const currentIndex = safetyTips.findIndex(
    (item) => item.id === props.tip.id,
  );

  if (currentIndex < 0) {
    return safetyTips
      .filter((item) => item.id !== props.tip.id)
      .slice(0, 2);
  }

  return [
    safetyTips[
      (currentIndex + 1) % safetyTips.length
    ],
    safetyTips[
      (currentIndex + 2) % safetyTips.length
    ],
  ].filter((item) => item.id !== props.tip.id);
});

const checkedCount = computed(() =>
  checklist.value.filter(Boolean).length,
);

watch(
  () => props.tip.id,
  () => {
    activeSection.value = 0;
    checklist.value = Array(
      content.value.checklist.length,
    ).fill(false);
  },
  { immediate: true },
);

watch(
  () => content.value.checklist.length,
  (length) => {
    if (checklist.value.length !== length) {
      checklist.value = Array(length).fill(false);
    }
  },
);

function iconFor(key) {
  return iconMap[key] || ShieldCheck;
}

function selectSection(index) {
  if (
    index < 0 ||
    index >= sections.value.length
  ) {
    return;
  }

  activeSection.value = index;

  requestAnimationFrame(() => {
    articleRef.value?.scrollIntoView?.({
      behavior: reducedMotion.value
        ? "auto"
        : "smooth",
      block: "start",
    });
  });
}

function resetChecklist() {
  checklist.value = Array(
    content.value.checklist.length,
  ).fill(false);
}

function call911({ close } = {}) {
  close?.();
  callConfirmation.value = false;
  window.location.href = "tel:911";
}
</script>

<style scoped>
.safety-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  overflow-y: auto;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1160px, 100%);
  min-width: 0;
  flex: 0 0 auto;
  margin: 0 auto;
  padding: 1.35rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.header-action,
.emergency-action,
.lesson-tabs button,
.nav-btn,
.reset-checklist {
  font: inherit;
}

.header-action,
.emergency-action {
  display: inline-flex;
  min-height: 2.42rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.52rem 0.7rem;
  border-radius: 0.62rem;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  text-decoration: none;
  cursor: pointer;
}

.header-action {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.emergency-action {
  border: 1px solid rgba(220, 38, 38, 0.26);
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.hero-card,
.lesson-nav-card,
.lesson-card,
.related-section {
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 1rem;
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero-card {
  display: grid;
  grid-template-columns:
    minmax(0, 1.45fr)
    minmax(min(100%, 260px), 0.55fr);
  gap: 1rem;
  align-items: stretch;
  padding: 1rem;
}

.hero-copy {
  min-width: 0;
  padding: 0.35rem 0.2rem;
}

.topic-label,
.hero-meta span,
.progress-label,
.eyebrow {
  font-size: var(--bfp-font-small);
  font-weight: 820;
}

.topic-label {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.34rem 0.55rem;
  border: 1px solid rgba(255, 68, 68, 0.2);
  border-radius: 999px;
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
}

.hero-copy h1 {
  max-width: 760px;
  margin: 0.7rem 0 0.4rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.18;
  overflow-wrap: anywhere;
}

.hero-copy > p {
  max-width: 760px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.55;
}

.hero-meta {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
  margin-top: 0.78rem;
}

.hero-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.32rem 0.48rem;
  border-radius: 0.5rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
}

.hero-visual {
  position: relative;
  display: grid;
  min-height: 13rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.9rem;
  isolation: isolate;
}

.visual-main-icon {
  position: relative;
  z-index: 3;
  display: grid;
  width: 7rem;
  height: 7rem;
  place-items: center;
  border: 1px solid currentColor;
  border-radius: 2rem;
  background: color-mix(
    in srgb,
    var(--bg-secondary) 88%,
    transparent
  );
  box-shadow: 0 12px 36px
    color-mix(in srgb, currentColor 14%, transparent);
  transform: rotate(-4deg);
}

.visual-orbit {
  position: absolute;
  border: 1px solid currentColor;
  border-radius: 50%;
  opacity: 0.16;
}

.orbit-one {
  width: 11rem;
  height: 11rem;
}

.orbit-two {
  width: 15rem;
  height: 15rem;
}

.visual-mini {
  position: absolute;
  z-index: 3;
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border: 1px solid currentColor;
  border-radius: 0.8rem;
  background: var(--bg-secondary);
}

.mini-one {
  top: 1.2rem;
  right: 1.2rem;
  transform: rotate(8deg);
}

.mini-two {
  bottom: 1.2rem;
  left: 1.2rem;
  transform: rotate(-10deg);
}

.lesson-nav-card {
  margin-top: 0.85rem;
  padding: 0.85rem 1rem;
}

.lesson-progress {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.75rem;
}

.lesson-progress > div {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.progress-label {
  color: var(--text-tertiary);
}

.lesson-progress strong {
  margin-top: 0.1rem;
  font-size: var(--bfp-font-label);
}

.lesson-progress > span {
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 850;
}

.progress-track,
.check-progress {
  overflow: hidden;
  border-radius: 999px;
  background: var(--bg-tertiary);
}

.progress-track {
  height: 0.36rem;
  margin-top: 0.55rem;
}

.progress-track > span,
.check-progress > span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: #ff4444;
  transition: width 0.2s ease;
}

.lesson-tabs {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 140px), 1fr)
    );
  gap: 0.45rem;
  margin-top: 0.7rem;
}

.lesson-tabs button {
  display: inline-flex;
  min-width: 0;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.5rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
  cursor: pointer;
  transition:
    border-color 0.18s ease,
    background 0.18s ease,
    color 0.18s ease;
}

.lesson-tabs button.active {
  border-color: #ff4444;
  background: rgba(255, 68, 68, 0.08);
  color: #ff4444;
}

.lesson-card {
  scroll-margin-top: 5rem;
  margin-top: 0.85rem;
  overflow: hidden;
}

.lesson-content {
  min-height: 31rem;
  padding: 1rem;
}

.section-heading {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.65rem;
  padding-bottom: 0.8rem;
  border-bottom: 1px solid var(--border-light);
}

.section-heading > div:last-child {
  min-width: 0;
}

.section-icon {
  display: inline-flex;
  width: 2.55rem;
  height: 2.55rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.78rem;
}

.eyebrow {
  display: block;
  color: #ff4444;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.section-heading h2,
.related-heading h2 {
  margin: 0.08rem 0 0.2rem;
  font-size: var(--bfp-font-section);
}

.section-heading p {
  max-width: 820px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.quick-facts {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 230px), 1fr)
    );
  gap: 0.65rem;
  margin-top: 0.8rem;
}

.fact-card,
.step-card,
.reminder-card,
.visual-tip,
.warning-card,
.check-item,
.complete-card {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.fact-card {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.58rem;
  padding: 0.75rem;
  border-radius: 0.72rem;
}

.fact-number {
  display: inline-flex;
  width: 2rem;
  height: 2rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.6rem;
  background: rgba(124, 58, 237, 0.09);
  color: #7c3aed;
  font-size: var(--bfp-font-meta);
  font-weight: 850;
}

.fact-card p,
.visual-tip p,
.warning-card p,
.reminder-card p,
.complete-card p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.visual-tip {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  margin-top: 0.8rem;
  padding: 0.75rem;
  border-radius: 0.72rem;
}

.visual-tip-icon {
  display: grid;
  width: 2.8rem;
  height: 2.8rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.78rem;
}

.visual-tip strong,
.warning-card strong,
.complete-card strong {
  display: block;
  margin-bottom: 0.15rem;
  font-size: var(--bfp-font-label);
}

.steps-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 300px), 1fr)
    );
  gap: 0.65rem;
  margin-top: 0.8rem;
}

.step-card {
  min-width: 0;
  padding: 0.8rem;
  border-radius: 0.76rem;
}

.step-top {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.step-number {
  display: inline-flex;
  width: 2rem;
  height: 2rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.6rem;
  background: #ff4444;
  color: #fff;
  font-size: var(--bfp-font-meta);
  font-weight: 850;
}

.step-card h3 {
  margin: 0;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.step-card > p {
  margin: 0.48rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.step-card ul {
  display: grid;
  gap: 0.38rem;
  margin: 0.58rem 0 0;
  padding: 0;
  list-style: none;
}

.step-card li {
  display: flex;
  align-items: flex-start;
  gap: 0.38rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.step-card li svg {
  flex-shrink: 0;
  margin-top: 0.1rem;
  color: #16a34a;
}

.warning-card {
  display: flex;
  align-items: flex-start;
  gap: 0.62rem;
  margin-top: 0.8rem;
  padding: 0.8rem;
  border-color: rgba(220, 38, 38, 0.24);
  border-radius: 0.76rem;
  background: rgba(220, 38, 38, 0.055);
}

.warning-icon {
  display: inline-flex;
  width: 2.5rem;
  height: 2.5rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.72rem;
  background: rgba(220, 38, 38, 0.1);
  color: #dc2626;
}

.reminder-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 260px), 1fr)
    );
  gap: 0.6rem;
  margin-top: 0.75rem;
}

.reminder-card {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.48rem;
  padding: 0.72rem;
  border-radius: 0.7rem;
}

.reminder-card > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
  color: #16a34a;
}

.checklist-summary {
  display: grid;
  grid-template-columns: auto minmax(100px, 1fr) auto;
  gap: 0.7rem;
  align-items: center;
  margin-top: 0.8rem;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.checklist-summary > div:first-child {
  display: flex;
  align-items: baseline;
  gap: 0.35rem;
}

.checklist-summary strong {
  font-size: var(--bfp-font-section);
}

.checklist-summary span {
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
}

.check-progress {
  height: 0.42rem;
}

.reset-checklist {
  display: inline-flex;
  min-height: 2rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.4rem 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-secondary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  cursor: pointer;
}

.checklist {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 290px), 1fr)
    );
  gap: 0.55rem;
  margin-top: 0.7rem;
}

.check-item {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.5rem;
  padding: 0.72rem;
  border-radius: 0.7rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
  cursor: pointer;
}

.check-item input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.check-box {
  display: inline-flex;
  width: 1.3rem;
  height: 1.3rem;
  align-items: center;
  justify-content: center;
  flex: 0 0 1.3rem;
  margin-top: 0.03rem;
  border: 1px solid var(--border-light);
  border-radius: 0.38rem;
  background: var(--bg-secondary);
  color: transparent;
}

.check-item.checked {
  border-color: rgba(22, 163, 74, 0.28);
  background: rgba(22, 163, 74, 0.05);
  color: var(--text-primary);
}

.check-item.checked .check-box {
  border-color: #16a34a;
  background: #16a34a;
  color: #fff;
}

.complete-card {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  margin-top: 0.7rem;
  padding: 0.75rem;
  border-color: rgba(22, 163, 74, 0.28);
  border-radius: 0.72rem;
  background: rgba(22, 163, 74, 0.06);
}

.complete-card > svg {
  flex-shrink: 0;
  color: #16a34a;
}

.lesson-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.7rem;
  padding: 0.75rem 1rem;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.lesson-footer > span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  font-weight: 760;
  text-align: center;
}

.nav-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.65rem;
  border-radius: 0.6rem;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.secondary-nav {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.primary-nav {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.nav-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.related-section {
  margin-top: 0.85rem;
  padding: 1rem;
}

.related-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.75rem;
}

.related-heading > div {
  min-width: 0;
}

.all-guides-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  flex-shrink: 0;
  color: #ff4444;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}

.related-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 300px), 1fr)
    );
  gap: 0.6rem;
  margin-top: 0.7rem;
}

.related-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.58rem;
  align-items: center;
  min-width: 0;
  padding: 0.72rem;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  text-decoration: none;
}

.related-icon {
  display: inline-flex;
  width: 2.45rem;
  height: 2.45rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.72rem;
}

.related-card > div {
  min-width: 0;
}

.related-card strong {
  display: block;
  font-size: var(--bfp-font-label);
  overflow-wrap: anywhere;
}

.related-card p {
  display: -webkit-box;
  overflow: hidden;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-orange {
  color: #ea580c;
  background: rgba(234, 88, 12, 0.09);
}

.tone-yellow {
  color: #ca8a04;
  background: rgba(202, 138, 4, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.lesson-fade-enter-active,
.lesson-fade-leave-active {
  transition:
    opacity 0.14s ease,
    transform 0.14s ease;
}

.lesson-fade-enter-from {
  opacity: 0;
  transform: translateY(4px);
}

.lesson-fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .hero-card,
.compact-ui .lesson-nav-card,
.compact-ui .lesson-content,
.compact-ui .related-section {
  padding: 0.75rem;
}

.compact-ui .lesson-content {
  min-height: 28rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
}

@media (max-width: 800px) {
  .hero-card {
    grid-template-columns: 1fr;
  }

  .hero-visual {
    min-height: 10.5rem;
  }

  .related-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 620px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .lesson-tabs {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .lesson-content {
    min-height: 0;
  }

  .checklist-summary {
    grid-template-columns: 1fr;
  }

  .reset-checklist {
    justify-self: start;
  }

  .lesson-footer {
    align-items: stretch;
    flex-direction: column;
  }

  .lesson-footer > span {
    order: -1;
  }

  .nav-btn {
    width: 100%;
  }
}

@media (max-width: 420px) {
  .lesson-tabs {
    grid-template-columns: 1fr;
  }

  .section-heading {
    align-items: flex-start;
  }

  .hero-meta {
    align-items: stretch;
    flex-direction: column;
  }

  .hero-meta span {
    width: fit-content;
  }
}
</style>
