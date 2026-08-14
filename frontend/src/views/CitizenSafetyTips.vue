<template>
  <CitizenLayout v-slot="{ toggleSidebar }">
    <div
      class="citizen-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('hub.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn emergency-action"
            type="button"
            @click="callConfirmation = true"
          >
            <PhoneCall :size="17" />
            <span>{{ t("hub.call911") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="hero-card">
          <div class="hero-copy">
            <div class="hero-label">
              <ShieldCheck :size="15" />
              {{ t("hub.preparednessCenter") }}
            </div>

            <h1>{{ t("hub.heroTitle") }}</h1>
            <p>{{ t("hub.heroHelp") }}</p>

            <div class="hero-actions">
              <button
                type="button"
                class="primary-cta"
                @click="openTip(1)"
              >
                <BookOpenCheck :size="17" />
                {{ t("hub.startLearning") }}
              </button>

              <a
                href="#safety-guides"
                class="secondary-cta"
              >
                <LayoutGrid :size="17" />
                {{ t("hub.browseGuides") }}
              </a>
            </div>
          </div>

          <div class="hero-visual" aria-hidden="true">
            <div class="shield-core">
              <ShieldCheck
                :size="58"
                stroke-width="1.7"
              />
            </div>

            <span class="floating-icon float-one">
              <Flame :size="20" />
            </span>
            <span class="floating-icon float-two">
              <Backpack :size="20" />
            </span>
            <span class="floating-icon float-three">
              <MapPinned :size="20" />
            </span>
          </div>
        </section>

        <section class="overview-strip">
          <article>
            <span class="overview-icon tone-red">
              <Siren :size="19" />
            </span>

            <div>
              <strong>{{ t("hub.prepareBefore") }}</strong>
              <p>{{ t("hub.prepareBeforeHelp") }}</p>
            </div>
          </article>

          <article>
            <span class="overview-icon tone-blue">
              <UsersRound :size="19" />
            </span>

            <div>
              <strong>{{ t("hub.learnTogether") }}</strong>
              <p>{{ t("hub.learnTogetherHelp") }}</p>
            </div>
          </article>

          <article>
            <span class="overview-icon tone-green">
              <CheckCircle2 :size="19" />
            </span>

            <div>
              <strong>{{ t("hub.practice") }}</strong>
              <p>{{ t("hub.practiceHelp") }}</p>
            </div>
          </article>
        </section>

        <section
          id="safety-guides"
          class="guides-section"
        >
          <div class="section-head">
            <div>
              <span class="eyebrow">
                {{ t("hub.guideEyebrow") }}
              </span>
              <h2>{{ t("hub.guideTitle") }}</h2>
              <p>{{ t("hub.guideHelp") }}</p>
            </div>

            <label class="search-box">
              <Search :size="17" />
              <input
                v-model.trim="search"
                type="search"
                :placeholder="t('hub.searchPlaceholder')"
                :aria-label="t('hub.searchAria')"
              />
            </label>
          </div>

          <div
            v-if="filteredTips.length"
            class="tips-grid"
          >
            <article
              v-for="(tip, index) in filteredTips"
              :key="tip.id"
              class="tip-card"
              tabindex="0"
              role="button"
              @click="openTip(tip.id)"
              @keydown.enter.prevent="openTip(tip.id)"
              @keydown.space.prevent="openTip(tip.id)"
            >
              <div class="card-top">
                <span
                  class="tip-icon"
                  :class="`tone-${tip.tone}`"
                >
                  <component
                    :is="iconFor(tip.icon)"
                    :size="25"
                  />
                </span>

                <span class="guide-number">
                  {{ String(tip.id).padStart(2, "0") }}
                </span>
              </div>

              <h3>{{ localized(tip).title }}</h3>
              <p>{{ localized(tip).cardDescription }}</p>

              <div class="card-footer">
                <span>
                  <BookOpen :size="15" />
                  {{ t("hub.fourSections") }}
                </span>

                <span class="learn-link">
                  {{ t("hub.openGuide") }}
                  <ArrowRight :size="16" />
                </span>
              </div>
            </article>
          </div>

          <div v-else class="empty-state">
            <div class="empty-icon tone-purple">
              <SearchX :size="30" />
            </div>

            <h3>{{ t("hub.noResults") }}</h3>
            <p>{{ t("hub.noResultsHelp") }}</p>

            <button
              type="button"
              class="clear-search"
              @click="search = ''"
            >
              <RotateCcw :size="16" />
              {{ t("hub.clearSearch") }}
            </button>
          </div>
        </section>

        <section class="emergency-banner">
          <div class="emergency-icon">
            <TriangleAlert :size="23" />
          </div>

          <div>
            <strong>{{ t("hub.emergencyTitle") }}</strong>
            <p>{{ t("hub.emergencyHelp") }}</p>
          </div>

          <button
            type="button"
            @click="callConfirmation = true"
          >
            <PhoneCall :size="17" />
            {{ t("hub.call911") }}
          </button>
        </section>
      </main>

      <ConfirmationModal
        v-model="callConfirmation"
        variant="warning"
        :title="t('hub.callConfirmTitle')"
        :description="t('hub.callConfirmDescription')"
        :confirm-text="t('hub.callConfirmButton')"
        @confirm="call911"
      />
    </div>
  </CitizenLayout>
</template>

<script setup>
import {
  computed,
  ref,
} from "vue";
import { useRouter } from "vue-router";
import {
  AlarmSmoke,
  ArrowRight,
  Backpack,
  BookOpen,
  BookOpenCheck,
  CheckCircle2,
  DoorOpen,
  FireExtinguisher,
  Flame,
  Footprints,
  LayoutGrid,
  MapPinned,
  PhoneCall,
  RotateCcw,
  Search,
  SearchX,
  ShieldCheck,
  Siren,
  TriangleAlert,
  UsersRound,
} from "lucide-vue-next";
import CitizenLayout from "../layouts/CitizenLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import { safetyTips } from "../data/safetyTips";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "hub.pageTitle": "Safety Tips",
    "hub.call911": "Call 911",
    "hub.preparednessCenter": "Preparedness center",
    "hub.heroTitle":
      "Learn simple actions that can protect your household",
    "hub.heroHelp":
      "Explore six practical BFP-Alert safety guides covering evacuation, early warning, fire extinguishers, emergency supplies, meeting places, and escape routes.",
    "hub.startLearning": "Start with evacuation",
    "hub.browseGuides": "Browse all guides",
    "hub.prepareBefore": "Prepare before an emergency",
    "hub.prepareBeforeHelp":
      "Planning is easier when there is no active danger.",
    "hub.learnTogether": "Learn as a household",
    "hub.learnTogetherHelp":
      "Review the guides with children, caregivers, and other family members.",
    "hub.practice": "Practice what you learn",
    "hub.practiceHelp":
      "Plans are more useful when the family has practiced them.",
    "hub.guideEyebrow": "Six preparedness topics",
    "hub.guideTitle": "Choose a safety guide",
    "hub.guideHelp":
      "Each guide is divided into four short sections so you can learn without scrolling through one very long article.",
    "hub.searchPlaceholder": "Search safety topics",
    "hub.searchAria": "Search safety guides",
    "hub.fourSections": "4 short sections",
    "hub.openGuide": "Open guide",
    "hub.noResults": "No safety guide found",
    "hub.noResultsHelp":
      "Try another keyword or clear the search to see all six guides.",
    "hub.clearSearch": "Clear search",
    "hub.emergencyTitle": "Is there an active emergency?",
    "hub.emergencyHelp":
      "Move to a safe location first. For an active emergency, contact emergency services instead of relying on an educational guide.",
    "hub.callConfirmTitle": "Call emergency services?",
    "hub.callConfirmDescription":
      "Confirm to open your device's phone service and call 911 from a safe location.",
    "hub.callConfirmButton": "Continue to call",
  },
  fil: {
    "hub.pageTitle": "Mga Safety Tip",
    "hub.call911": "Tumawag sa 911",
    "hub.preparednessCenter": "Preparedness center",
    "hub.heroTitle":
      "Matuto ng simpleng hakbang na makakatulong protektahan ang pamilya",
    "hub.heroHelp":
      "Tingnan ang anim na praktikal na BFP-Alert safety guide tungkol sa paglikas, early warning, fire extinguisher, emergency supplies, meeting place, at escape route.",
    "hub.startLearning": "Magsimula sa evacuation",
    "hub.browseGuides": "Tingnan lahat ng guide",
    "hub.prepareBefore": "Maghanda bago ang emergency",
    "hub.prepareBeforeHelp":
      "Mas madaling magplano habang wala pang aktibong panganib.",
    "hub.learnTogether": "Matuto bilang pamilya",
    "hub.learnTogetherHelp":
      "Balikan ang guides kasama ang mga bata, caregiver, at ibang miyembro ng pamilya.",
    "hub.practice": "Praktisin ang natutunan",
    "hub.practiceHelp":
      "Mas kapaki-pakinabang ang plano kapag napagpraktisan na ng pamilya.",
    "hub.guideEyebrow": "Anim na preparedness topic",
    "hub.guideTitle": "Pumili ng safety guide",
    "hub.guideHelp":
      "Hinati ang bawat guide sa apat na maiikling seksyon upang hindi kailangang mag-scroll sa isang napakahabang article.",
    "hub.searchPlaceholder": "Maghanap ng safety topic",
    "hub.searchAria": "Maghanap ng safety guide",
    "hub.fourSections": "4 maikling seksyon",
    "hub.openGuide": "Buksan ang guide",
    "hub.noResults": "Walang nahanap na safety guide",
    "hub.noResultsHelp":
      "Subukan ang ibang keyword o i-clear ang search upang makita ang lahat ng anim na guide.",
    "hub.clearSearch": "I-clear ang search",
    "hub.emergencyTitle": "May aktibong emergency ba?",
    "hub.emergencyHelp":
      "Pumunta muna sa ligtas na lugar. Para sa aktibong emergency, makipag-ugnayan sa emergency services sa halip na umasa lamang sa educational guide.",
    "hub.callConfirmTitle": "Tumawag sa emergency services?",
    "hub.callConfirmDescription":
      "Kumpirmahin upang buksan ang phone service ng iyong device at tumawag sa 911 mula sa ligtas na lugar.",
    "hub.callConfirmButton": "Magpatuloy sa pagtawag",
  },
};

const router = useRouter();

const {
  theme,
  toggleTheme,
  compactLayout,
  reducedMotion,
} = useTheme();

const { t, isFilipino } = useI18n(messages);

const search = ref("");
const callConfirmation = ref(false);

const iconMap = {
  route: Footprints,
  alarm: AlarmSmoke,
  extinguisher: FireExtinguisher,
  kit: Backpack,
  meeting: MapPinned,
  escape: DoorOpen,
};

const filteredTips = computed(() => {
  const query = search.value.trim().toLowerCase();

  if (!query) {
    return safetyTips;
  }

  return safetyTips.filter((tip) => {
    const content = localized(tip);

    return [
      content.title,
      content.cardDescription,
    ]
      .join(" ")
      .toLowerCase()
      .includes(query);
  });
});

function localized(tip) {
  return tip[
    isFilipino.value ? "fil" : "en"
  ];
}

function iconFor(key) {
  return iconMap[key] || ShieldCheck;
}

function openTip(id) {
  router.push(`/citizen/safety-tip/${id}`);
}

function call911({ close } = {}) {
  close?.();
  callConfirmation.value = false;
  window.location.href = "tel:911";
}
</script>

<style scoped>
.citizen-page {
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

.emergency-action,
.primary-cta,
.secondary-cta,
.clear-search,
.emergency-banner button {
  font: inherit;
}

.emergency-action {
  display: inline-flex;
  min-height: 2.42rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.52rem 0.7rem;
  border: 1px solid rgba(220, 38, 38, 0.26);
  border-radius: 0.62rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
}

.hero-card,
.overview-strip,
.guides-section,
.emergency-banner {
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: 1rem;
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.hero-card {
  display: grid;
  grid-template-columns:
    minmax(0, 1.4fr)
    minmax(min(100%, 300px), 0.6fr);
  gap: 1rem;
  align-items: stretch;
  padding: 1rem;
}

.hero-copy {
  min-width: 0;
  padding: 0.45rem 0.2rem;
}

.hero-label {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.34rem 0.55rem;
  border: 1px solid rgba(255, 68, 68, 0.2);
  border-radius: 999px;
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
}

.hero-copy h1 {
  max-width: 760px;
  margin: 0.72rem 0 0.4rem;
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

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-top: 0.8rem;
}

.primary-cta,
.secondary-cta {
  display: inline-flex;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  padding: 0.52rem 0.72rem;
  border-radius: 0.62rem;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
  cursor: pointer;
}

.primary-cta {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.secondary-cta {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.hero-visual {
  position: relative;
  display: grid;
  min-height: 14rem;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.9rem;
  background:
    radial-gradient(
      circle at 50% 50%,
      rgba(255, 68, 68, 0.12),
      transparent 56%
    ),
    var(--bg-primary);
  isolation: isolate;
}

.hero-visual::before,
.hero-visual::after {
  content: "";
  position: absolute;
  border: 1px solid rgba(255, 68, 68, 0.17);
  border-radius: 50%;
}

.hero-visual::before {
  width: 12rem;
  height: 12rem;
}

.hero-visual::after {
  width: 17rem;
  height: 17rem;
}

.shield-core {
  position: relative;
  z-index: 2;
  display: grid;
  width: 7rem;
  height: 7rem;
  place-items: center;
  border: 1px solid rgba(255, 68, 68, 0.28);
  border-radius: 2rem;
  background: var(--bg-secondary);
  color: #ff4444;
  box-shadow: 0 14px 34px rgba(255, 68, 68, 0.1);
  transform: rotate(-4deg);
}

.floating-icon {
  position: absolute;
  z-index: 3;
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-secondary);
}

.float-one {
  top: 1rem;
  right: 1.2rem;
  color: #dc2626;
  transform: rotate(8deg);
}

.float-two {
  bottom: 1.15rem;
  left: 1rem;
  color: #16a34a;
  transform: rotate(-8deg);
}

.float-three {
  bottom: 1rem;
  right: 1.4rem;
  color: #7c3aed;
  transform: rotate(6deg);
}

.overview-strip {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 250px), 1fr)
    );
  gap: 0.1rem;
  margin-top: 0.85rem;
  overflow: hidden;
}

.overview-strip article {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.58rem;
  padding: 0.78rem;
}

.overview-strip article + article {
  border-left: 1px solid var(--border-light);
}

.overview-icon {
  display: inline-flex;
  width: 2.45rem;
  height: 2.45rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  border-radius: 0.72rem;
}

.overview-strip strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.overview-strip p {
  margin: 0.14rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.guides-section {
  scroll-margin-top: 5rem;
  margin-top: 0.85rem;
  padding: 1rem;
}

.section-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 0.8rem;
  min-width: 0;
}

.section-head > div {
  min-width: 0;
}

.eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.section-head h2 {
  margin: 0.08rem 0 0.2rem;
  font-size: var(--bfp-font-section);
}

.section-head p {
  max-width: 680px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.search-box {
  display: flex;
  min-width: min(100%, 260px);
  min-height: 2.55rem;
  align-items: center;
  gap: 0.4rem;
  flex: 0 1 310px;
  padding: 0 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.65rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-box input {
  width: 100%;
  min-width: 0;
  padding: 0.55rem 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}

.search-box:focus-within {
  border-color: rgba(255, 68, 68, 0.5);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.08);
}

.tips-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 285px), 1fr)
    );
  gap: 0.65rem;
  margin-top: 0.8rem;
}

.tip-card {
  display: flex;
  min-width: 0;
  min-height: 13rem;
  flex-direction: column;
  padding: 0.82rem;
  border: 1px solid var(--border-light);
  border-radius: 0.8rem;
  outline: none;
  background: var(--bg-primary);
  cursor: pointer;
  transition:
    transform 0.18s ease,
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.tip-card:hover,
.tip-card:focus-visible {
  transform: translateY(-2px);
  border-color: rgba(255, 68, 68, 0.28);
  box-shadow: var(--shadow-md);
}

.card-top,
.card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
}

.tip-icon {
  display: inline-flex;
  width: 2.9rem;
  height: 2.9rem;
  align-items: center;
  justify-content: center;
  border-radius: 0.82rem;
}

.guide-number {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 900;
  letter-spacing: 0.08em;
}

.tip-card h3 {
  margin: 0.7rem 0 0.25rem;
  font-size: var(--bfp-font-section);
  overflow-wrap: anywhere;
}

.tip-card > p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.48;
}

.card-footer {
  margin-top: auto;
  padding-top: 0.75rem;
}

.card-footer > span {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-meta);
  font-weight: 720;
}

.card-footer .learn-link {
  color: #ff4444;
  font-weight: 820;
}

.empty-state {
  display: flex;
  min-height: 18rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 0.8rem;
  padding: 1.2rem;
  border: 1px dashed var(--border-light);
  border-radius: 0.8rem;
  background: var(--bg-primary);
  text-align: center;
}

.empty-icon {
  display: grid;
  width: 3.5rem;
  height: 3.5rem;
  place-items: center;
  border-radius: 1rem;
}

.empty-state h3 {
  margin: 0.55rem 0 0.18rem;
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 500px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
}

.clear-search {
  display: inline-flex;
  min-height: 2.3rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  margin-top: 0.65rem;
  padding: 0.48rem 0.68rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.emergency-banner {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin-top: 0.85rem;
  padding: 0.8rem;
  border-color: rgba(220, 38, 38, 0.24);
  background: rgba(220, 38, 38, 0.045);
}

.emergency-icon {
  display: grid;
  width: 2.7rem;
  height: 2.7rem;
  place-items: center;
  border-radius: 0.78rem;
  background: rgba(220, 38, 38, 0.1);
  color: #dc2626;
}

.emergency-banner strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.emergency-banner p {
  margin: 0.14rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.emergency-banner button {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.48rem 0.68rem;
  border: 1px solid #dc2626;
  border-radius: 0.6rem;
  background: #dc2626;
  color: #fff;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  cursor: pointer;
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

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .hero-card,
.compact-ui .guides-section {
  padding: 0.75rem;
}

.compact-ui .tip-card {
  min-height: 11.5rem;
  padding: 0.7rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
}

@media (max-width: 820px) {
  .hero-card {
    grid-template-columns: 1fr;
  }

  .hero-visual {
    min-height: 10rem;
  }

  .overview-strip article + article {
    border-left: 0;
    border-top: 1px solid var(--border-light);
  }

  .section-head {
    align-items: stretch;
    flex-direction: column;
  }

  .search-box {
    width: 100%;
    flex-basis: auto;
  }
}

@media (max-width: 620px) {
  .page-content {
    padding: 1rem 1rem 2rem;
  }

  .hero-actions {
    align-items: stretch;
    flex-direction: column;
  }

  .primary-cta,
  .secondary-cta {
    width: 100%;
  }

  .emergency-banner {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .emergency-banner button {
    grid-column: 2;
    justify-self: start;
  }
}
</style>
