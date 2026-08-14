<template>
  <MainLayout>
    <main
      class="legal-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <div class="page-content">
        <section class="legal-hero">
          <div class="hero-main">
            <span class="hero-icon">
              <Scale :size="27" />
            </span>

            <div>
              <span class="eyebrow">{{ t("legal.center") }}</span>
              <h1>{{ t("legal.pageTitle") }}</h1>
              <p>{{ t("legal.heroHelp") }}</p>

              <div class="hero-meta">
                <span>
                  <CalendarClock :size="15" />
                  {{ t("legal.lastUpdated") }}
                </span>

                <span>
                  <ShieldCheck :size="15" />
                  {{ t("legal.publicPage") }}
                </span>
              </div>
            </div>
          </div>

          <div class="hero-actions">
            <RouterLink :to="backTarget" class="secondary-btn">
              <ArrowLeft :size="16" />
              {{ backLabel }}
            </RouterLink>

            <button type="button" class="secondary-btn" @click="printPolicy">
              <Printer :size="16" />
              {{ t("legal.print") }}
            </button>
          </div>
        </section>

        <section class="source-language-note">
          <Languages :size="18" />
          <p>{{ t("legal.sourceLanguageNote") }}</p>
        </section>

        <section
          class="policy-tabs"
          :aria-label="t('legal.documentTabs')"
        >
          <button
            type="button"
            :class="{ active: activeDocument === 'terms' }"
            @click="selectDocument('terms')"
          >
            <FileCheck2 :size="17" />

            <span>
              <strong>{{ t("legal.termsTab") }}</strong>
              <small>{{ t("legal.termsTabHelp") }}</small>
            </span>
          </button>

          <button
            type="button"
            :class="{ active: activeDocument === 'privacy' }"
            @click="selectDocument('privacy')"
          >
            <ShieldCheck :size="17" />

            <span>
              <strong>{{ t("legal.privacyTab") }}</strong>
              <small>{{ t("legal.privacyTabHelp") }}</small>
            </span>
          </button>
        </section>

        <section class="summary-grid">
          <article
            v-for="card in summaryCards"
            :key="card.title"
            class="summary-card"
          >
            <span class="summary-icon" :class="card.tone">
              <component :is="card.icon" :size="19" />
            </span>

            <div>
              <strong>{{ card.title }}</strong>
              <p>{{ card.help }}</p>
            </div>
          </article>
        </section>

        <section class="legal-shell">
          <aside class="toc-panel">
            <div class="toc-heading">
              <span class="eyebrow">{{ t("legal.onThisPage") }}</span>
              <strong>{{ activeDocumentTitle }}</strong>
            </div>

            <nav
              class="toc-list"
              :aria-label="t('legal.sectionNavigation')"
            >
              <button
                v-for="section in activeToc"
                :key="section.id"
                type="button"
                @click="scrollToSection(section.id)"
              >
                <span>{{ section.number }}</span>
                <strong>{{ section.title }}</strong>
                <ChevronRight :size="15" />
              </button>
            </nav>

            <div class="toc-help">
              <CircleHelp :size="17" />

              <div>
                <strong>{{ t("legal.questions") }}</strong>
                <p>{{ t("legal.questionsHelp") }}</p>
              </div>
            </div>
          </aside>

          <article class="policy-document">
            <header class="document-heading">
              <span
                class="document-icon"
                :class="
                  activeDocument === 'terms'
                    ? 'tone-red'
                    : 'tone-blue'
                "
              >
                <FileCheck2
                  v-if="activeDocument === 'terms'"
                  :size="22"
                />
                <ShieldCheck v-else :size="22" />
              </span>

              <div>
                <span class="eyebrow">{{ t("legal.bfpAlert") }}</span>
                <h2>{{ activeDocumentTitle }}</h2>
                <p>
                  {{
                    activeDocument === "terms"
                      ? t("legal.termsIntro")
                      : t("legal.privacyIntro")
                  }}
                </p>
              </div>
            </header>

            <div
              v-show="activeDocument === 'terms'"
              class="document-body source-policy"
            >
              <h3 id="terms-agreement">1. Agreement to Terms</h3>
            <p>
              By accessing and using BFP-Alert, you accept and agree to be bound
              by the terms and provision of this agreement. If you do not agree
              to abide by the above, please do not use this service.
            </p>

            <h3 id="terms-license">2. Use License</h3>
            <p>
              Permission is granted to temporarily download one copy of the
              materials (information or software) on BFP-Alert for personal,
              non-commercial transitory viewing only. This is the grant of a
              license, not a transfer of title, and under this license you may
              not:
            </p>
            <ul>
              <li>Modify or copy the materials</li>
              <li>
                Use the materials for any commercial purpose or for any public
                display
              </li>
              <li>
                Attempt to decompile or reverse engineer any software contained
                on BFP-Alert
              </li>
              <li>
                Remove any copyright or other proprietary notations from the
                materials
              </li>
              <li>
                Transfer the materials to another person or "mirror" the
                materials on any other server
              </li>
            </ul>

            <h3 id="terms-warranties">3. Disclaimer of Warranties</h3>
            <p>
              The materials on BFP-Alert are provided on an 'as is' basis.
              BFP-Alert makes no warranties, expressed or implied, and hereby
              disclaims and negates all other warranties including, without
              limitation, implied warranties or conditions of merchantability,
              fitness for a particular purpose, or non-infringement of
              intellectual property or other violation of rights.
            </p>

            <h3 id="terms-liability">4. Limitations of Liability</h3>
            <p>
              In no event shall BFP-Alert or its suppliers be liable for any
              damages (including, without limitation, damages for loss of data
              or profit, or due to business interruption) arising out of the use
              or inability to use the materials on BFP-Alert, even if BFP-Alert
              or an authorized representative has been notified orally or in
              writing of the possibility of such damage.
            </p>

            <h3 id="terms-reporting">5. Incident Reporting</h3>
            <p>
              When reporting fire incidents, you agree to provide accurate and
              truthful information. False or misleading reports may result in
              legal action and account termination.
            </p>

            <h3 id="terms-modifications">6. Modifications</h3>
            <p>
              BFP-Alert may revise these Terms of Service for its website at any
              time without notice. By using this website, you are agreeing to be
              bound by the then current version of these Terms of Service.
            </p>

            <h3 id="terms-law">7. Governing Law</h3>
            <p>
              These terms and conditions are governed by and construed in
              accordance with the laws of the Republic of the Philippines, and
              you irrevocably submit to the exclusive jurisdiction of the courts
              in that location.
            </p>
          
            </div>

            <div
              v-show="activeDocument === 'privacy'"
              class="document-body source-policy"
            >
              <h3 id="privacy-introduction">1. Introduction</h3>
            <p>
              BFP-Alert is committed to protecting your privacy. This Privacy
              Policy explains how we collect, use, disclose, and safeguard your
              information when you use our website and services.
            </p>

            <h3 id="privacy-collection">2. Information We Collect</h3>
            <p>
              We may collect information about you in a variety of ways. The
              information we may collect on the site includes:
            </p>
            <ul>
              <li>
                <strong>Personal Data:</strong> Name, email address, phone
                number, and other information you willingly provide when
                registering an account or submitting incident reports
              </li>
              <li>
                <strong>Location Data:</strong> Geographic information from
                incident reports to facilitate emergency response
              </li>
              <li>
                <strong>Device Information:</strong> IP address, browser type,
                operating system, and other technical information
              </li>
              <li>
                <strong>Usage Information:</strong> Pages visited, time spent on
                pages, and links clicked
              </li>
              <li>
                <strong>Social Sign-In Data:</strong> If you register or sign in
                with Google or Facebook, we receive your provider account ID,
                name, email address, and an optional profile image. BFP-Alert
                does not receive or store your Google or Facebook password or
                provider access token.
              </li>
            </ul>

            <h3 id="privacy-use">3. Use of Your Information</h3>
            <p>
              Having accurate information about you permits us to provide you
              with a smooth, efficient, and customized experience. Specifically,
              we may use information collected about you via the site to:
            </p>
            <ul>
              <li>
                Process your incident reports and facilitate emergency response
              </li>
              <li>
                Email you regarding your account status or incident report
                updates
              </li>
              <li>
                Fulfill and manage purchases, orders, payments, and other
                transactions related to services
              </li>
              <li>
                Generate a personal profile about you so that future visits to
                our site will be personalized
              </li>
              <li>Increase the efficiency and operation of the site</li>
              <li>
                Monitor and analyze usage and trends to improve your experience
                with the site
              </li>
              <li>Notify you of updates to the site</li>
              <li>
                Create and authenticate a Citizen account when you choose
                Google or Facebook registration
              </li>
            </ul>

            <h3 id="privacy-security">4. Data Security</h3>
            <p>
              We implement appropriate technical and organizational measures
              designed to protect personal information against accidental or
              unlawful destruction, loss, alteration, unauthorized disclosure,
              or access. However, please be aware that no method of transmission
              over the Internet or method of electronic storage is 100% secure.
            </p>

            <h3 id="privacy-retention">5. Retention of Data</h3>
            <p>
              Personal data will be retained only for as long as necessary to
              fulfill the purposes for which it was collected, or as required by
              applicable law.
            </p>

            <h3 id="privacy-sharing">6. Sharing Your Information</h3>
            <p>
              We do not sell, trade, or rent your personal identification
              information to others. We may share information with the Bureau of
              Fire Protection and other authorized emergency response agencies
              as necessary to fulfill incident reports and facilitate emergency
              services. When you choose social registration, Google or Facebook
              processes the authorization request under its own privacy terms;
              BFP-Alert requests only the account information described above.
            </p>

            <h3 id="privacy-rights">7. Your Privacy Rights</h3>
            <p>You have the right to:</p>
            <ul>
              <li>Access the personal data we hold about you</li>
              <li>Request correction of inaccurate data</li>
              <li>
                Request deletion of your data, subject to legal obligations
              </li>
              <li>Object to certain data processing activities</li>
              <li>Request a copy of your data in a portable format</li>
            </ul>

            <h3 id="privacy-third-party">8. Third-Party Websites</h3>
            <p>
              Our website may contain links to external websites. We are not
              responsible for the privacy practices of those websites. We
              encourage you to review the privacy policies of any website before
              providing personal information. Google and Facebook sign-in are
              optional. You may instead create and use a BFP-Alert account with
              an email address and password.
            </p>

            <h3 id="privacy-contact">9. Contact Us</h3>
            <p>
              If you have questions about this Privacy Policy or our privacy
              practices, please contact us at:
            </p>
            <div class="contact-info">
              <p><strong>Email:</strong> privacy@bfp-alert.gov.ph</p>
              <p>
                <strong>Address:</strong> Bureau of Fire Protection, Philippines
              </p>
            </div>

            <h3 id="privacy-changes">10. Changes to This Policy</h3>
            <p>
              We reserve the right to modify this privacy policy at any time.
              Changes will be effective immediately upon posting to the website.
              Your continued use of the website following the posting of revised
              Privacy Policy means that you accept and agree to the changes.
            </p>
          
            </div>

            <footer class="document-footer">
              <div>
                <ShieldCheck :size="17" />

                <span>
                  <strong>{{ t("legal.reviewCarefully") }}</strong>
                  <small>{{ t("legal.reviewCarefullyHelp") }}</small>
                </span>
              </div>

              <RouterLink :to="backTarget" class="primary-btn">
                <ArrowLeft :size="16" />
                {{ backLabel }}
              </RouterLink>
            </footer>
          </article>
        </section>
      </div>
    </main>
  </MainLayout>
</template>

<script setup>
import {
  computed,
  nextTick,
  onMounted,
  ref,
  watch,
} from "vue";
import {
  ArrowLeft,
  CalendarClock,
  ChevronRight,
  CircleHelp,
  Database,
  FileCheck2,
  Flame,
  Languages,
  MapPin,
  Printer,
  Scale,
  ShieldCheck,
  UserRoundCheck,
} from "lucide-vue-next";
import {
  RouterLink,
  useRoute,
  useRouter,
} from "vue-router";
import MainLayout from "../layouts/MainLayout.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "legal.center": "BFP-Alert legal center",
    "legal.pageTitle": "Terms & Privacy Policy",
    "legal.heroHelp":
      "Review the rules for using BFP-Alert and the privacy information that explains how account, report, location, device, and usage data may be handled.",
    "legal.lastUpdated": "Last updated: August 12, 2026",
    "legal.publicPage": "Available without signing in",
    "legal.print": "Print",
    "legal.backHome": "Back to home",
    "legal.backRegister": "Back to registration",
    "legal.sourceLanguageNote":
      "The legal policy is written in English. Interface labels follow your BFP-Alert language preference.",
    "legal.documentTabs": "Terms and privacy documents",
    "legal.termsTab": "Terms of Service",
    "legal.termsTabHelp": "Rules and conditions for using BFP-Alert",
    "legal.privacyTab": "Privacy Policy",
    "legal.privacyTabHelp": "How information is collected, used, shared, and protected",
    "legal.onThisPage": "On this page",
    "legal.sectionNavigation": "Legal document section navigation",
    "legal.questions": "Questions about the policy?",
    "legal.questionsHelp":
      "The Privacy Policy lists privacy@bfp-alert.gov.ph as the contact for privacy questions.",
    "legal.bfpAlert": "BFP-Alert",
    "legal.termsIntro":
      "The Terms of Service below are the same terms contained in the source page you provided.",
    "legal.privacyIntro":
      "This Privacy Policy includes the information used for optional Google and Facebook Citizen registration.",
    "legal.reviewCarefully": "Review before creating an account",
    "legal.reviewCarefullyHelp":
      "Registration requires acceptance of the Terms & Privacy Policy.",
    "summary.accuracy": "Accurate incident reporting",
    "summary.accuracyHelp":
      "The Terms require truthful information when reporting fire incidents.",
    "summary.license": "Personal use terms",
    "summary.licenseHelp":
      "The source Terms include restrictions on copying, commercial use, reverse engineering, and redistribution.",
    "summary.law": "Philippine governing law",
    "summary.lawHelp":
      "The source Terms state that the agreement is governed by the laws of the Republic of the Philippines.",
    "summary.data": "Information collected",
    "summary.dataHelp":
      "The Privacy Policy lists personal, social sign-in, location, device, and usage information.",
    "summary.location": "Emergency-response use",
    "summary.locationHelp":
      "Location and report information may be used to facilitate emergency response.",
    "summary.rights": "Privacy rights",
    "summary.rightsHelp":
      "The source policy lists access, correction, deletion, objection, and portable-copy rights.",
  },

  fil: {
    "legal.center": "BFP-Alert legal center",
    "legal.pageTitle": "Terms & Privacy Policy",
    "legal.heroHelp":
      "Suriin ang rules sa paggamit ng BFP-Alert at ang privacy information tungkol sa account, report, location, device, at usage data.",
    "legal.lastUpdated": "Huling update: August 12, 2026",
    "legal.publicPage": "Available kahit hindi naka-sign in",
    "legal.print": "I-print",
    "legal.backHome": "Bumalik sa home",
    "legal.backRegister": "Bumalik sa registration",
    "legal.sourceLanguageNote":
      "Nakasulat sa English ang legal policy. Ang interface labels ay sumusunod sa BFP-Alert language preference.",
    "legal.documentTabs": "Terms at privacy documents",
    "legal.termsTab": "Terms of Service",
    "legal.termsTabHelp": "Rules at conditions sa paggamit ng BFP-Alert",
    "legal.privacyTab": "Privacy Policy",
    "legal.privacyTabHelp": "Paano kinokolekta, ginagamit, ibinabahagi, at pinoprotektahan ang impormasyon",
    "legal.onThisPage": "Sa page na ito",
    "legal.sectionNavigation": "Navigation ng legal document sections",
    "legal.questions": "May tanong tungkol sa policy?",
    "legal.questionsHelp":
      "Nakalista sa Privacy Policy ang privacy@bfp-alert.gov.ph para sa privacy questions.",
    "legal.bfpAlert": "BFP-Alert",
    "legal.termsIntro":
      "Ang Terms of Service sa ibaba ay kaparehong terms mula sa source page na ibinigay mo.",
    "legal.privacyIntro":
      "Kasama sa Privacy Policy ang impormasyong ginagamit para sa optional Google at Facebook Citizen registration.",
    "legal.reviewCarefully": "Suriin bago gumawa ng account",
    "legal.reviewCarefullyHelp":
      "Kailangan sa registration ang pagsang-ayon sa Terms & Privacy Policy.",
    "summary.accuracy": "Tamang incident reporting",
    "summary.accuracyHelp":
      "Hinihingi ng Terms ang truthful information kapag nagre-report ng fire incidents.",
    "summary.license": "Personal use terms",
    "summary.licenseHelp":
      "May restrictions ang source Terms sa copying, commercial use, reverse engineering, at redistribution.",
    "summary.law": "Philippine governing law",
    "summary.lawHelp":
      "Nakasaad sa source Terms na ang agreement ay governed by the laws of the Republic of the Philippines.",
    "summary.data": "Kinokolektang impormasyon",
    "summary.dataHelp":
      "Nakalista sa Privacy Policy ang personal, social sign-in, location, device, at usage information.",
    "summary.location": "Emergency-response use",
    "summary.locationHelp":
      "Maaaring gamitin ang location at report information upang makatulong sa emergency response.",
    "summary.rights": "Privacy rights",
    "summary.rightsHelp":
      "Nakalista sa source policy ang access, correction, deletion, objection, at portable-copy rights.",
  },
};

const route = useRoute();
const router = useRouter();
const {
  compactLayout,
  reducedMotion,
} = useTheme();
const { t } = useI18n(messages);

const activeDocument = ref(
  route.query.section === "privacy"
    ? "privacy"
    : "terms",
);

const termsToc = [
  { id: "terms-agreement", number: "01", title: "Agreement to Terms" },
  { id: "terms-license", number: "02", title: "Use License" },
  { id: "terms-warranties", number: "03", title: "Disclaimer of Warranties" },
  { id: "terms-liability", number: "04", title: "Limitations of Liability" },
  { id: "terms-reporting", number: "05", title: "Incident Reporting" },
  { id: "terms-modifications", number: "06", title: "Modifications" },
  { id: "terms-law", number: "07", title: "Governing Law" },
];

const privacyToc = [
  { id: "privacy-introduction", number: "01", title: "Introduction" },
  { id: "privacy-collection", number: "02", title: "Information We Collect" },
  { id: "privacy-use", number: "03", title: "Use of Your Information" },
  { id: "privacy-security", number: "04", title: "Data Security" },
  { id: "privacy-retention", number: "05", title: "Retention of Data" },
  { id: "privacy-sharing", number: "06", title: "Sharing Your Information" },
  { id: "privacy-rights", number: "07", title: "Your Privacy Rights" },
  { id: "privacy-third-party", number: "08", title: "Third-Party Websites" },
  { id: "privacy-contact", number: "09", title: "Contact Us" },
  { id: "privacy-changes", number: "10", title: "Changes to This Policy" },
];

const activeToc = computed(() =>
  activeDocument.value === "terms"
    ? termsToc
    : privacyToc,
);

const activeDocumentTitle = computed(() =>
  activeDocument.value === "terms"
    ? t("legal.termsTab")
    : t("legal.privacyTab"),
);

const backTarget = computed(() =>
  route.query.from === "register"
    ? "/register"
    : "/",
);

const backLabel = computed(() =>
  route.query.from === "register"
    ? t("legal.backRegister")
    : t("legal.backHome"),
);

const summaryCards = computed(() =>
  activeDocument.value === "terms"
    ? [
        {
          icon: Flame,
          tone: "tone-red",
          title: t("summary.accuracy"),
          help: t("summary.accuracyHelp"),
        },
        {
          icon: FileCheck2,
          tone: "tone-purple",
          title: t("summary.license"),
          help: t("summary.licenseHelp"),
        },
        {
          icon: Scale,
          tone: "tone-blue",
          title: t("summary.law"),
          help: t("summary.lawHelp"),
        },
      ]
    : [
        {
          icon: Database,
          tone: "tone-purple",
          title: t("summary.data"),
          help: t("summary.dataHelp"),
        },
        {
          icon: MapPin,
          tone: "tone-blue",
          title: t("summary.location"),
          help: t("summary.locationHelp"),
        },
        {
          icon: UserRoundCheck,
          tone: "tone-green",
          title: t("summary.rights"),
          help: t("summary.rightsHelp"),
        },
      ],
);

function selectDocument(document) {
  activeDocument.value = document;

  router.replace({
    query: {
      ...route.query,
      section: document,
    },
    hash: "",
  });
}

function scrollToSection(id) {
  const element = document.getElementById(id);

  if (!element) return;

  const reduceMotion =
    document.documentElement.classList.contains(
      "reduce-motion",
    );

  element.scrollIntoView({
    behavior: reduceMotion ? "auto" : "smooth",
    block: "start",
  });
}

function printPolicy() {
  window.print();
}

async function scrollRouteHash() {
  if (!route.hash) return;

  await nextTick();

  const id = route.hash.replace(/^#/, "");

  window.setTimeout(
    () => scrollToSection(id),
    0,
  );
}

watch(
  () => route.query.section,
  (section) => {
    activeDocument.value =
      section === "privacy"
        ? "privacy"
        : "terms";
  },
);

watch(
  () => route.hash,
  scrollRouteHash,
);

onMounted(scrollRouteHash);
</script>

<style scoped>
.legal-page {
  min-height: 100vh;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.page-content {
  box-sizing: border-box;
  width: min(1180px, 100%);
  min-width: 0;
  margin: 0 auto;
  padding: 1.3rem clamp(1rem, 2.4vw, 1.65rem) 2.4rem;
}

.legal-hero,
.policy-tabs,
.summary-card,
.legal-shell,
.source-language-note {
  min-width: 0;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.legal-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem;
  border-radius: 1rem;
}

.hero-main {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.7rem;
}

.hero-main > div {
  min-width: 0;
}

.hero-icon {
  display: grid;
  width: 3.35rem;
  height: 3.35rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.95rem;
  background: rgba(124, 58, 237, 0.09);
  color: #7c3aed;
}

.eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}

.legal-hero h1 {
  margin: 0.13rem 0 0.28rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.16;
  overflow-wrap: anywhere;
}

.legal-hero p {
  max-width: 760px;
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.5;
}

.hero-meta {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
  margin-top: 0.62rem;
}

.hero-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  padding: 0.28rem 0.43rem;
  border: 1px solid var(--border-light);
  border-radius: 0.5rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  font-weight: 720;
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.42rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.primary-btn,
.secondary-btn {
  display: inline-flex;
  min-height: 2.35rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.47rem 0.65rem;
  border-radius: 0.58rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  text-decoration: none;
  cursor: pointer;
}

.primary-btn {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
}

.secondary-btn {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.source-language-note {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  margin-top: 0.7rem;
  padding: 0.62rem 0.7rem;
  border-color: rgba(37, 99, 235, 0.18);
  border-radius: 0.68rem;
  background: rgba(37, 99, 235, 0.045);
}

.source-language-note > svg {
  flex-shrink: 0;
  margin-top: 0.05rem;
  color: #2563eb;
}

.source-language-note p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.45;
}

.policy-tabs {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.5rem;
  margin-top: 0.7rem;
  padding: 0.55rem;
  border-radius: 0.82rem;
}

.policy-tabs button {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.48rem;
  padding: 0.62rem;
  border: 1px solid transparent;
  border-radius: 0.64rem;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.policy-tabs button:hover {
  background: var(--bg-primary);
}

.policy-tabs button.active {
  border-color: rgba(255, 68, 68, 0.22);
  background: rgba(255, 68, 68, 0.07);
  color: #ff4444;
}

.policy-tabs button > svg {
  flex-shrink: 0;
}

.policy-tabs button span {
  min-width: 0;
}

.policy-tabs strong,
.policy-tabs small {
  display: block;
  overflow-wrap: anywhere;
}

.policy-tabs strong {
  font-size: var(--bfp-font-label);
}

.policy-tabs small {
  margin-top: 0.05rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.3;
}

.summary-grid {
  display: grid;
  grid-template-columns:
    repeat(
      auto-fit,
      minmax(min(100%, 250px), 1fr)
    );
  gap: 0.55rem;
  margin-top: 0.7rem;
}

.summary-card {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.48rem;
  padding: 0.68rem;
  border-radius: 0.7rem;
}

.summary-icon,
.document-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.summary-icon {
  width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.67rem;
}

.summary-card > div {
  min-width: 0;
}

.summary-card strong {
  display: block;
  font-size: var(--bfp-font-label);
}

.summary-card p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.42;
}

.legal-shell {
  display: grid;
  grid-template-columns:
    minmax(min(100%, 250px), 0.28fr)
    minmax(0, 0.72fr);
  margin-top: 0.75rem;
  overflow: visible;
  border-radius: 1rem;
}

.toc-panel {
  position: sticky;
  top: 5rem;
  align-self: start;
  box-sizing: border-box;
  min-width: 0;
  max-height: calc(100vh - 6rem);
  overflow-y: auto;
  padding: 0.78rem;
  border-right: 1px solid var(--border-light);
  border-radius: 1rem 0 0 1rem;
  background: var(--bg-secondary);
}

.toc-heading {
  padding: 0.12rem 0.12rem 0.55rem;
}

.toc-heading strong {
  display: block;
  margin-top: 0.08rem;
  font-size: var(--bfp-font-section);
}

.toc-list {
  display: grid;
  gap: 0.18rem;
}

.toc-list button {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.38rem;
  align-items: center;
  width: 100%;
  min-width: 0;
  padding: 0.5rem;
  border: 1px solid transparent;
  border-radius: 0.58rem;
  background: transparent;
  color: var(--text-secondary);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.toc-list button:hover {
  border-color: var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}

.toc-list button > span {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  border-radius: 0.48rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
  font-size: var(--bfp-font-small);
  font-weight: 850;
}

.toc-list strong {
  min-width: 0;
  font-size: var(--bfp-font-meta);
  line-height: 1.3;
  overflow-wrap: anywhere;
}

.toc-list svg {
  flex-shrink: 0;
  color: var(--text-tertiary);
}

.toc-help {
  display: flex;
  align-items: flex-start;
  gap: 0.38rem;
  margin-top: 0.62rem;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
}

.toc-help > svg {
  flex-shrink: 0;
  color: #2563eb;
}

.toc-help strong {
  display: block;
  font-size: var(--bfp-font-small);
}

.toc-help p {
  margin: 0.07rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.38;
}

.policy-document {
  box-sizing: border-box;
  min-width: 0;
  padding: 1rem;
  border-radius: 0 1rem 1rem 0;
}

.document-heading {
  display: flex;
  align-items: flex-start;
  gap: 0.58rem;
  padding-bottom: 0.78rem;
  border-bottom: 1px solid var(--border-light);
}

.document-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.76rem;
}

.document-heading > div {
  min-width: 0;
}

.document-heading h2 {
  margin: 0.08rem 0 0.17rem;
  font-size: var(--bfp-font-subtitle);
}

.document-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.45;
}

.document-body {
  min-width: 0;
  padding-top: 0.25rem;
}

.source-policy :deep(h3) {
  scroll-margin-top: 6rem;
  margin: 1rem 0 0.3rem;
  padding-top: 0.7rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
  line-height: 1.3;
}

.source-policy :deep(h3:first-child) {
  border-top: 0;
}

.source-policy :deep(p) {
  margin: 0 0 0.68rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-body);
  line-height: 1.7;
}

.source-policy :deep(ul) {
  margin: 0 0 0.75rem;
  padding-left: 1.35rem;
}

.source-policy :deep(li) {
  margin-bottom: 0.38rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-body);
  line-height: 1.62;
}

.source-policy :deep(li::marker) {
  color: #ff4444;
}

.source-policy :deep(.contact-info) {
  margin: 0.65rem 0;
  padding: 0.68rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  border-left: 4px solid #2563eb;
  border-radius: 0.62rem;
  background: rgba(37, 99, 235, 0.045);
}

.source-policy :deep(.contact-info p) {
  margin: 0.18rem 0;
}

.document-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  margin-top: 0.9rem;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border-light);
}

.document-footer > div {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 0.38rem;
  color: var(--text-secondary);
}

.document-footer > div > svg {
  flex-shrink: 0;
  color: #16a34a;
}

.document-footer strong,
.document-footer small {
  display: block;
}

.document-footer strong {
  color: var(--text-primary);
  font-size: var(--bfp-font-meta);
}

.document-footer small {
  margin-top: 0.05rem;
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.tone-red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.09);
}

.tone-blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.09);
}

.tone-purple {
  color: #7c3aed;
  background: rgba(124, 58, 237, 0.09);
}

.tone-green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.09);
}

.compact-ui .page-content {
  padding-top: 1rem;
}

.compact-ui .legal-hero,
.compact-ui .policy-document,
.compact-ui .toc-panel {
  padding: 0.75rem;
}

.compact-ui .source-policy :deep(p),
.compact-ui .source-policy :deep(li) {
  line-height: 1.55;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  transition-duration: 0s !important;
  animation-duration: 0s !important;
}

@media (max-width: 900px) {
  .legal-shell {
    grid-template-columns: 1fr;
    overflow: hidden;
  }

  .toc-panel {
    position: static;
    display: flex;
    gap: 0.35rem;
    max-height: none;
    overflow-x: auto;
    overflow-y: hidden;
    padding: 0.65rem;
    border-right: 0;
    border-bottom: 1px solid var(--border-light);
    border-radius: 1rem 1rem 0 0;
  }

  .toc-heading,
  .toc-help {
    display: none;
  }

  .toc-list {
    display: flex;
    gap: 0.3rem;
  }

  .toc-list button {
    min-width: 11rem;
    flex: 0 0 11rem;
    border: 1px solid var(--border-light);
    background: var(--bg-primary);
  }

  .policy-document {
    border-radius: 0 0 1rem 1rem;
  }
}

@media (max-width: 720px) {
  .legal-hero {
    align-items: flex-start;
    flex-direction: column;
  }

  .hero-actions {
    justify-content: flex-start;
  }

  .policy-tabs {
    grid-template-columns: 1fr;
  }

  .document-footer {
    align-items: stretch;
    flex-direction: column;
  }

  .document-footer .primary-btn {
    width: 100%;
  }
}

@media (max-width: 520px) {
  .page-content {
    padding: 1rem;
  }

  .hero-main,
  .document-heading {
    align-items: flex-start;
  }

  .hero-actions {
    width: 100%;
  }

  .hero-actions .secondary-btn {
    flex: 1 1 auto;
  }
}

@media print {
  .source-language-note,
  .policy-tabs,
  .summary-grid,
  .toc-panel,
  .hero-actions,
  .document-footer {
    display: none !important;
  }

  .legal-page,
  .legal-hero,
  .legal-shell,
  .policy-document {
    background: #fff !important;
    color: #000 !important;
    box-shadow: none !important;
  }

  .legal-shell {
    display: block;
    border: 0;
  }

  .policy-document {
    padding: 0;
  }

  .source-policy :deep(p),
  .source-policy :deep(li) {
    color: #222 !important;
  }
}
</style>
