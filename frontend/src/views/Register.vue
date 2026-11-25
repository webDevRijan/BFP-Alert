<template>
  <MainLayout>
    <main
      class="auth-page"
      :class="{ compact: compactLayout, 'reduce-motion': reducedMotion }"
    >
      <section class="auth-shell">
        <aside class="auth-aside">
          <span class="brand-chip"
            ><UserPlus :size="15" />{{ t("citizenRegistration") }}</span
          >

          <div class="aside-copy">
            <span class="aside-icon"><ShieldCheck :size="28" /></span>
            <h1>{{ t("asideTitle") }}</h1>
            <p>{{ t("asideHelp") }}</p>
          </div>

          <div class="benefits">
            <article>
              <span class="benefit-icon red"><ClipboardList :size="17" /></span>
              <div>
                <strong>{{ t("history") }}</strong>
                <p>{{ t("historyHelp") }}</p>
              </div>
            </article>
            <article>
              <span class="benefit-icon blue"><BellRing :size="17" /></span>
              <div>
                <strong>{{ t("updates") }}</strong>
                <p>{{ t("updatesHelp") }}</p>
              </div>
            </article>
            <article>
              <span class="benefit-icon green"><LockKeyhole :size="17" /></span>
              <div>
                <strong>{{ t("security") }}</strong>
                <p>{{ t("securityHelp") }}</p>
              </div>
            </article>
          </div>

          <RouterLink to="/announcements" class="guest-link">
            <Megaphone :size="17" />
            <span
              ><strong>{{ t("needReport") }}</strong
              ><small>{{ t("guestReport") }}</small></span
            >
            <ArrowRight :size="16" />
          </RouterLink>
        </aside>

        <section class="auth-card">
          <div class="auth-heading">
            <span class="eyebrow">{{ t("createCitizen") }}</span>
            <h2>{{ t("createAccount") }}</h2>
            <p>{{ t("headingHelp") }}</p>
          </div>

          <form class="auth-form" novalidate @submit.prevent="handleRegister">
            <div class="form-grid">
              <label class="field">
                <span class="field-label"
                  ><span><UserRound :size="14" />{{ t("fullName") }}</span
                  ><small>{{ t("required") }}</small></span
                >
                <div class="input-shell" :class="{ invalid: errors.name }">
                  <UserRound :size="16" />
                  <input
                    v-model.trim="form.name"
                    type="text"
                    autocomplete="name"
                    :placeholder="t('namePlaceholder')"
                    :aria-invalid="Boolean(errors.name)"
                    :disabled="loading"
                    @input="clearError('name')"
                    @blur="validateField('name')"
                  />
                </div>
                <span v-if="errors.name" class="error-text"
                  ><CircleAlert :size="14" />{{ errors.name }}</span
                >
              </label>

              <label class="field">
                <span class="field-label"
                  ><span><Mail :size="14" />{{ t("email") }}</span
                  ><small>{{ t("required") }}</small></span
                >
                <div class="input-shell" :class="{ invalid: errors.email }">
                  <Mail :size="16" />
                  <input
                    v-model.trim="form.email"
                    type="email"
                    autocomplete="email"
                    :placeholder="t('emailPlaceholder')"
                    :aria-invalid="Boolean(errors.email)"
                    :disabled="loading"
                    @input="clearError('email')"
                    @blur="validateField('email')"
                  />
                </div>
                <span v-if="errors.email" class="error-text"
                  ><CircleAlert :size="14" />{{ errors.email }}</span
                >
              </label>

              <label class="field">
                <span class="field-label"
                  ><span><Phone :size="14" />{{ t("phone") }}</span
                  ><small>{{ t("required") }}</small></span
                >
                <div class="input-shell" :class="{ invalid: errors.phone }">
                  <Phone :size="16" />
                  <input
                    v-model.trim="form.phone"
                    type="tel"
                    autocomplete="tel"
                    :placeholder="t('phonePlaceholder')"
                    :aria-invalid="Boolean(errors.phone)"
                    :disabled="loading"
                    @input="clearError('phone')"
                    @blur="validateField('phone')"
                  />
                </div>
                <span v-if="errors.phone" class="error-text"
                  ><CircleAlert :size="14" />{{ errors.phone }}</span
                >
              </label>

              <label class="field">
                <span class="field-label"
                  ><span><MapPin :size="14" />{{ t("address") }}</span
                  ><small>{{ t("required") }}</small></span
                >
                <div class="input-shell" :class="{ invalid: errors.address }">
                  <MapPin :size="16" />
                  <input
                    v-model.trim="form.address"
                    type="text"
                    autocomplete="street-address"
                    :placeholder="t('addressPlaceholder')"
                    :aria-invalid="Boolean(errors.address)"
                    :disabled="loading"
                    @input="clearError('address')"
                    @blur="validateField('address')"
                  />
                </div>
                <span v-if="errors.address" class="error-text"
                  ><CircleAlert :size="14" />{{ errors.address }}</span
                >
              </label>

              <label class="field">
                <span class="field-label"
                  ><span><KeyRound :size="14" />{{ t("password") }}</span
                  ><small>{{ t("required") }}</small></span
                >
                <div class="input-shell" :class="{ invalid: errors.password }">
                  <KeyRound :size="16" />
                  <input
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="new-password"
                    :placeholder="t('passwordPlaceholder')"
                    :aria-invalid="Boolean(errors.password)"
                    :disabled="loading"
                    @input="clearError('password')"
                    @blur="validateField('password')"
                  />
                  <button
                    type="button"
                    class="eye-btn"
                    :aria-label="
                      showPassword ? t('hidePassword') : t('showPassword')
                    "
                    :disabled="loading"
                    @click="showPassword = !showPassword"
                  >
                    <EyeOff v-if="showPassword" :size="17" /><Eye
                      v-else
                      :size="17"
                    />
                  </button>
                </div>
                <span v-if="errors.password" class="error-text"
                  ><CircleAlert :size="14" />{{ errors.password }}</span
                >
              </label>

              <label class="field">
                <span class="field-label"
                  ><span
                    ><CheckCircle2 :size="14" />{{ t("confirmPassword") }}</span
                  ><small>{{ t("required") }}</small></span
                >
                <div
                  class="input-shell"
                  :class="{ invalid: errors.password_confirmation }"
                >
                  <CheckCircle2 :size="16" />
                  <input
                    v-model="form.password_confirmation"
                    :type="showConfirm ? 'text' : 'password'"
                    autocomplete="new-password"
                    :placeholder="t('confirmPlaceholder')"
                    :aria-invalid="Boolean(errors.password_confirmation)"
                    :disabled="loading"
                    @input="clearError('password_confirmation')"
                    @blur="validateField('password_confirmation')"
                  />
                  <button
                    type="button"
                    class="eye-btn"
                    :aria-label="
                      showConfirm
                        ? t('hideConfirmation')
                        : t('showConfirmation')
                    "
                    :disabled="loading"
                    @click="showConfirm = !showConfirm"
                  >
                    <EyeOff v-if="showConfirm" :size="17" /><Eye
                      v-else
                      :size="17"
                    />
                  </button>
                </div>
                <span v-if="errors.password_confirmation" class="error-text"
                  ><CircleAlert :size="14" />{{
                    errors.password_confirmation
                  }}</span
                >
              </label>
            </div>

            <div class="password-rules">
              <span :class="{ valid: checks.minimum }"
                ><component
                  :is="checks.minimum ? CheckCircle2 : Circle"
                  :size="15"
                />{{ t("minimumEight") }}</span
              >
              <span :class="{ valid: checks.matches }"
                ><component
                  :is="checks.matches ? CheckCircle2 : Circle"
                  :size="15"
                />{{ t("passwordsMatch") }}</span
              >
            </div>

            <div class="terms-row">
              <label class="terms-consent">
                <input
                  v-model="form.agree"
                  type="checkbox"
                  :disabled="loading"
                />
                <span class="terms-check" :class="{ checked: form.agree }">
                  <Check :size="14" />
                </span>
                <span>{{ t("agreePrefix") }}</span>
              </label>

              <RouterLink
                class="terms-policy-link"
                :to="{
                  name: 'TermsPrivacy',
                  query: {
                    section: 'terms',
                    from: 'register',
                  },
                  hash: '#terms-agreement',
                }"
              >
                <BookOpenCheck :size="17" />

                <span>
                  <strong>{{ t("termsPrivacy") }}</strong>
                  <small>{{ t("viewPolicyHelp") }}</small>
                </span>

                <ChevronRight :size="16" />
              </RouterLink>
            </div>

            <div class="divider social-divider">
              <span>{{ t("orSocial") }}</span>
            </div>
            <div class="social-auth" aria-label="Social registration options">
              <button
                type="button"
                class="social-btn google"
                :disabled="loading || socialLoading || !form.agree"
                @click="startSocialRegister('google')"
              >
                <LoaderCircle
                  v-if="socialLoading === 'google'"
                  :size="17"
                  class="spin"
                />
                <img v-else src="/google-logo.svg" alt="" aria-hidden="true" />
                {{ t("registerGoogle") }}
              </button>
              <button
                type="button"
                class="social-btn facebook"
                :disabled="loading || socialLoading || !form.agree"
                @click="startSocialRegister('facebook')"
              >
                <LoaderCircle
                  v-if="socialLoading === 'facebook'"
                  :size="17"
                  class="spin"
                />
                <img
                  v-else
                  src="/facebook-logo.svg"
                  alt=""
                  aria-hidden="true"
                />
                {{ t("registerFacebook") }}
              </button>
            </div>
            <p class="social-help">
              {{ form.agree ? t("socialPrivacy") : t("socialTerms") }}
            </p>

            <button
              type="submit"
              class="submit-btn"
              :disabled="
                !isRegistrationEligible(form, {
                  loading,
                  socialLoading: Boolean(socialLoading),
                })
              "
            >
              <LoaderCircle v-if="loading" :size="17" class="spin" />
              <UserPlus v-else :size="17" />
              {{ loading ? t("creating") : t("createAccount") }}
            </button>
          </form>

          <div class="divider">
            <span>{{ t("alreadyAccount") }}</span>
          </div>
          <RouterLink to="/login" class="secondary-link"
            ><LogIn :size="17" />{{ t("signIn") }}</RouterLink
          >

          <footer class="auth-footer">
            <RouterLink to="/"
              ><ArrowLeft :size="15" />{{ t("backHome") }}</RouterLink
            >
          </footer>
        </section>
      </section>

      <NotificationModal
        v-model="notification.show"
        :variant="notification.variant"
        :title="notification.title"
        :message="notification.message"
      />
    </main>
  </MainLayout>
</template>

<script setup>
import { computed, onBeforeUnmount, reactive, ref } from "vue";
import { RouterLink, useRouter } from "vue-router";
import {
  ArrowLeft,
  ArrowRight,
  BellRing,
  BookOpenCheck,
  Check,
  CheckCircle2,
  ChevronRight,
  Circle,
  CircleAlert,
  ClipboardList,
  Eye,
  EyeOff,
  KeyRound,
  LoaderCircle,
  LockKeyhole,
  LogIn,
  Mail,
  MapPin,
  Phone,
  ShieldCheck,
  Megaphone,
  UserPlus,
  UserRound,
} from "lucide-vue-next";
import { useAuth } from "../composables/useAuth";
import {
  createRegistrationSubmitter,
  isRegistrationEligible,
  validateRegisterForm,
} from "../utils/validators";
import { AuthService } from "../services/auth";
import MainLayout from "../layouts/MainLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    citizenRegistration: "Citizen registration",
    asideTitle: "Create an account for continued access to BFP-Alert",
    asideHelp:
      "A Citizen account keeps your report history, account updates, profile, and security preferences together.",
    history: "Keep your report history",
    historyHelp:
      "Open your reports and linked response updates from one account.",
    updates: "Receive account updates",
    updatesHelp:
      "Use notifications, announcements, nearby incident views, and other Citizen tools.",
    security: "Manage profile and security",
    securityHelp:
      "Review login history, profile information, and personal settings.",
    needReport: "Want to stay informed?",
    guestReport: "Read public BFP announcements without an account",
    createCitizen: "Create Citizen account",
    createAccount: "Create account",
    headingHelp:
      "Enter your information below. After successful registration, BFP-Alert signs you in and opens the Citizen dashboard.",
    fullName: "Full name",
    email: "Email address",
    phone: "Phone number",
    address: "Address",
    password: "Password",
    confirmPassword: "Confirm password",
    required: "Required",
    namePlaceholder: "Juan Dela Cruz",
    emailPlaceholder: "your@email.com",
    phonePlaceholder: "09XX XXX XXXX",
    addressPlaceholder: "House, street, barangay, city",
    passwordPlaceholder: "Create a password",
    confirmPlaceholder: "Repeat your password",
    showPassword: "Show password",
    hidePassword: "Hide password",
    showConfirmation: "Show password confirmation",
    hideConfirmation: "Hide password confirmation",
    minimumEight: "At least 8 characters",
    passwordsMatch: "Passwords match",
    agreePrefix: "I agree to the Terms & Privacy Policy.",
    termsPrivacy: "View Terms & Privacy Policy",
    viewPolicyHelp: "Read the full policy before creating your account.",
    orSocial: "or register securely with",
    registerGoogle: "Register with Google",
    registerFacebook: "Register with Facebook",
    socialTerms:
      "Accept the Terms and Privacy Policy above to enable social registration.",
    socialPrivacy:
      "Only your name, email, provider ID, and optional profile image are requested.",
    creating: "Creating account...",
    alreadyAccount: "Already have an account?",
    signIn: "Sign in instead",
    backHome: "Back to home",
    termsTitle: "Terms required",
    termsHelp:
      "Please agree to the terms and privacy policy before creating your account.",
    successTitle: "Registration successful",
    successHelp: "Your Citizen account was created. Opening your dashboard...",
    failedTitle: "Registration failed",
    failedHelp:
      "Unable to create account. Please review the information and try again.",
  },
  fil: {
    citizenRegistration: "Citizen registration",
    asideTitle: "Gumawa ng account para sa tuloy-tuloy na access sa BFP-Alert",
    asideHelp:
      "Pinagsasama ng Citizen account ang report history, account updates, profile, at security preferences.",
    history: "Panatilihin ang report history",
    historyHelp:
      "Buksan ang reports at linked response updates mula sa iisang account.",
    updates: "Tumanggap ng account updates",
    updatesHelp:
      "Gamitin ang notifications, announcements, nearby incident views, at iba pang Citizen tools.",
    security: "Pamahalaan ang profile at security",
    securityHelp:
      "Suriin ang login history, profile information, at personal settings.",
    needReport: "Gustong malaman ang mga update?",
    guestReport:
      "Basahin ang pampublikong mga anunsyo ng BFP kahit walang account",
    createCitizen: "Gumawa ng Citizen account",
    createAccount: "Gumawa ng account",
    headingHelp:
      "Ilagay ang impormasyon sa ibaba. Pagkatapos ng successful registration, awtomatikong magsa-sign in at bubuksan ang Citizen dashboard.",
    fullName: "Buong pangalan",
    email: "Email address",
    phone: "Phone number",
    address: "Address",
    password: "Password",
    confirmPassword: "Kumpirmahin ang password",
    required: "Required",
    namePlaceholder: "Juan Dela Cruz",
    emailPlaceholder: "your@email.com",
    phonePlaceholder: "09XX XXX XXXX",
    addressPlaceholder: "House, street, barangay, city",
    passwordPlaceholder: "Gumawa ng password",
    confirmPlaceholder: "Ulitin ang password",
    showPassword: "Ipakita ang password",
    hidePassword: "Itago ang password",
    showConfirmation: "Ipakita ang password confirmation",
    hideConfirmation: "Itago ang password confirmation",
    minimumEight: "Hindi bababa sa 8 characters",
    passwordsMatch: "Magkapareho ang passwords",
    agreePrefix: "Sumasang-ayon ako sa Terms & Privacy Policy.",
    termsPrivacy: "Tingnan ang Terms & Privacy Policy",
    viewPolicyHelp: "Basahin ang buong policy bago gumawa ng account.",
    orSocial: "o ligtas na mag-register gamit ang",
    registerGoogle: "Mag-register gamit ang Google",
    registerFacebook: "Mag-register gamit ang Facebook",
    socialTerms:
      "Sumang-ayon sa Terms at Privacy Policy sa itaas upang magamit ang social registration.",
    socialPrivacy:
      "Pangalan, email, provider ID, at optional profile image lamang ang hinihingi.",
    creating: "Gumagawa ng account...",
    alreadyAccount: "May account ka na?",
    signIn: "Mag-sign in sa halip",
    backHome: "Bumalik sa home",
    termsTitle: "Kailangan ang terms",
    termsHelp:
      "Sumang-ayon muna sa terms at privacy policy bago gumawa ng account.",
    successTitle: "Matagumpay ang registration",
    successHelp: "Nagawa ang Citizen account. Binubuksan ang dashboard...",
    failedTitle: "Hindi nagtagumpay ang registration",
    failedHelp:
      "Hindi magawa ang account. Suriin ang impormasyon at subukan muli.",
  },
};

const router = useRouter();
const { login } = useAuth();
const { compactLayout, reducedMotion } = useTheme();
const { t } = useI18n(messages);

const form = reactive({
  name: "",
  email: "",
  phone: "",
  address: "",
  password: "",
  password_confirmation: "",
  agree: false,
});
const errors = reactive({});
const loading = ref(false);
const socialLoading = ref("");
const submitRegistration = createRegistrationSubmitter(AuthService.register);
const showPassword = ref(false);
const showConfirm = ref(false);
let redirectTimer = null;
const notification = reactive({
  show: false,
  variant: "info",
  title: "",
  message: "",
});
const checks = computed(() => ({
  minimum: form.password.length >= 8,
  matches:
    Boolean(form.password) && form.password === form.password_confirmation,
}));

function notify(variant, title, message) {
  Object.assign(notification, { show: true, variant, title, message });
}
function clearError(field) {
  if (errors[field]) errors[field] = null;
}
function validateField(field) {
  const result = validateRegisterForm(form);
  errors[field] = result.errors[field] ?? null;
}
function startSocialRegister(provider) {
  if (!form.agree) {
    notify("warning", t("termsTitle"), t("termsHelp"));
    return;
  }
  socialLoading.value = provider;
  window.location.assign(
    AuthService.socialRedirectUrl(provider, "register", true),
  );
}

async function handleRegister() {
  if (loading.value || socialLoading.value) return;

  const validation = validateRegisterForm(form);
  Object.keys(errors).forEach((key) => (errors[key] = null));
  if (!validation.isValid) {
    Object.assign(errors, validation.errors);
    return;
  }
  if (!form.agree) {
    notify("warning", t("termsTitle"), t("termsHelp"));
    return;
  }
  loading.value = true;
  try {
    const result = await submitRegistration(form);
    if (!result) return;
    login(result.user);
    notify("success", t("successTitle"), t("successHelp"));
    redirectTimer = window.setTimeout(
      () => router.push("/citizen/dashboard"),
      850,
    );
  } catch (error) {
    const validationErrors = error.response?.data?.errors;
    if (validationErrors && typeof validationErrors === "object") {
      for (const [key, value] of Object.entries(validationErrors)) {
        if (key in form)
          errors[key] = Array.isArray(value) ? value[0] : String(value);
      }
    }
    const first = validationErrors
      ? Object.values(validationErrors).flat().find(Boolean)
      : null;
    notify(
      "error",
      t("failedTitle"),
      first ?? error.response?.data?.message ?? t("failedHelp"),
    );
  } finally {
    loading.value = false;
  }
}

onBeforeUnmount(() => {
  if (redirectTimer) window.clearTimeout(redirectTimer);
});
</script>

<style scoped>
.auth-page {
  box-sizing: border-box;
  min-height: calc(100vh - 4rem);
  padding: clamp(1rem, 3vw, 2rem);
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}
.auth-shell {
  display: grid;
  grid-template-columns: minmax(min(100%, 350px), 0.34fr) minmax(0, 0.66fr);
  width: min(1060px, 100%);
  min-width: 0;
  margin: 0 auto;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 1.05rem;
  background: var(--bg-secondary);
  box-shadow: var(--shadow-lg);
}
.auth-aside {
  display: flex;
  min-width: 0;
  flex-direction: column;
  padding: 1.05rem;
  border-right: 1px solid var(--border-light);
  background:
    radial-gradient(circle at 15% 10%, rgba(37, 99, 235, 0.1), transparent 35%),
    var(--bg-primary);
}
.brand-chip {
  display: inline-flex;
  align-self: flex-start;
  align-items: center;
  gap: 0.28rem;
  padding: 0.3rem 0.46rem;
  border: 1px solid rgba(37, 99, 235, 0.18);
  border-radius: 999px;
  background: rgba(37, 99, 235, 0.06);
  color: #2563eb;
  font-size: var(--bfp-font-small);
  font-weight: 800;
}
.aside-copy {
  margin-top: 0.85rem;
}
.aside-icon {
  display: grid;
  width: 3.35rem;
  height: 3.35rem;
  place-items: center;
  border-radius: 0.95rem;
  background: rgba(37, 99, 235, 0.09);
  color: #2563eb;
}
.aside-copy h1 {
  margin: 0.6rem 0 0.25rem;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.2;
  overflow-wrap: anywhere;
}
.aside-copy p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.46;
}
.benefits {
  display: grid;
  gap: 0.42rem;
  margin-top: 0.75rem;
}
.benefits article {
  display: flex;
  gap: 0.4rem;
  padding: 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-secondary);
}
.benefit-icon {
  display: grid;
  width: 2.05rem;
  height: 2.05rem;
  place-items: center;
  flex-shrink: 0;
  border-radius: 0.58rem;
}
.benefits article > div {
  min-width: 0;
}
.benefits strong {
  display: block;
  font-size: var(--bfp-font-meta);
}
.benefits p {
  margin: 0.05rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.34;
}
.red {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.08);
}
.blue {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.08);
}
.green {
  color: #16a34a;
  background: rgba(22, 163, 74, 0.08);
}
.guest-link {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.4rem;
  align-items: center;
  margin-top: auto;
  padding: 0.56rem;
  border: 1px solid rgba(220, 38, 38, 0.2);
  border-radius: 0.64rem;
  background: rgba(220, 38, 38, 0.05);
  color: #dc2626;
  text-decoration: none;
}
.guest-link span {
  min-width: 0;
}
.guest-link strong,
.guest-link small {
  display: block;
}
.guest-link strong {
  font-size: var(--bfp-font-meta);
}
.guest-link small {
  margin-top: 0.04rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
}
.auth-card {
  box-sizing: border-box;
  min-width: 0;
  align-self: center;
  padding: clamp(1rem, 2.5vw, 1.45rem);
}
.auth-heading {
  margin-bottom: 0.68rem;
}
.eyebrow {
  display: block;
  color: #ff4444;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.07em;
  text-transform: uppercase;
}
.auth-heading h2 {
  margin: 0.1rem 0 0.18rem;
  font-size: var(--bfp-font-hero);
  line-height: 1.18;
}
.auth-heading p {
  margin: 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-secondary);
  line-height: 1.44;
}
.auth-form {
  display: grid;
  gap: 0.58rem;
}
.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 235px), 1fr));
  gap: 0.52rem;
}
.field {
  display: flex;
  min-width: 0;
  flex-direction: column;
  gap: 0.26rem;
}
.field-label {
  display: flex;
  justify-content: space-between;
  gap: 0.38rem;
  flex-wrap: wrap;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label);
  font-weight: 760;
}
.field-label > span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
.field-label small {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 650;
}
.input-shell {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: center;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}
.input-shell.invalid {
  border-color: rgba(220, 38, 38, 0.52);
}
.input-shell:focus-within {
  border-color: rgba(255, 68, 68, 0.55);
  box-shadow: 0 0 0 3px rgba(255, 68, 68, 0.07);
}
.input-shell > svg:first-child {
  margin-left: 0.6rem;
}
.input-shell input {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  min-height: 2.5rem;
  padding: 0.5rem 0.46rem;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
}
.eye-btn {
  display: grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  margin-right: 0.1rem;
  border: 0;
  border-radius: 0.48rem;
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
}
.eye-btn:hover {
  background: var(--bg-secondary);
}
.error-text {
  display: inline-flex;
  align-items: flex-start;
  gap: 0.24rem;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  line-height: 1.32;
}
.error-text svg {
  flex-shrink: 0;
}
.password-rules {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  padding: 0.48rem 0.54rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}
.password-rules span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.password-rules span.valid {
  color: #16a34a;
}
.terms-row {
  display: grid;
  gap: 0.42rem;
  padding: 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.6rem;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}
.terms-consent {
  position: relative;
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr);
  gap: 0.34rem;
  align-items: flex-start;
  cursor: pointer;
}
.terms-consent input {
  position: absolute;
  width: 1px;
  height: 1px;
  min-width: 0;
  margin: 0;
  padding: 0;
  overflow: hidden;
  border: 0;
  clip: rect(0 0 0 0);
  clip-path: inset(50%);
  white-space: nowrap;
  opacity: 0;
}
.terms-check {
  display: grid;
  width: 1.2rem;
  height: 1.2rem;
  place-items: center;
  margin-top: 0.03rem;
  border: 1px solid var(--border-light);
  border-radius: 0.32rem;
  color: transparent;
}
.terms-consent input:focus-visible + .terms-check {
  outline: 2px solid rgba(255, 68, 68, 0.45);
  outline-offset: 2px;
}
.terms-check.checked {
  border-color: #ff4444;
  background: #ff4444;
  color: #fff;
}
.terms-policy-link {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.38rem;
  align-items: center;
  min-width: 0;
  padding: 0.48rem 0.52rem;
  border: 1px solid rgba(255, 68, 68, 0.18);
  border-radius: 0.55rem;
  background: rgba(255, 68, 68, 0.045);
  color: #ff4444;
  text-decoration: none;
}
.terms-policy-link > svg {
  flex-shrink: 0;
}
.terms-policy-link span {
  min-width: 0;
}
.terms-policy-link strong,
.terms-policy-link small {
  display: block;
  overflow-wrap: anywhere;
}
.terms-policy-link strong {
  font-size: var(--bfp-font-meta);
}
.terms-policy-link small {
  margin-top: 0.04rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.32;
}
.terms-policy-link:hover {
  border-color: rgba(255, 68, 68, 0.34);
  background: rgba(255, 68, 68, 0.075);
}
.submit-btn,
.secondary-link {
  display: inline-flex;
  width: 100%;
  min-height: 2.45rem;
  align-items: center;
  justify-content: center;
  gap: 0.32rem;
  padding: 0.48rem 0.65rem;
  border-radius: 0.58rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 800;
  text-decoration: none;
}
.submit-btn {
  border: 1px solid #ff4444;
  background: #ff4444;
  color: #fff;
  cursor: pointer;
}
.submit-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.secondary-link {
  border: 1px solid var(--border-light);
  background: var(--bg-primary);
  color: var(--text-primary);
}
.social-auth {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem;
}
.social-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.42rem;
  min-height: 2.45rem;
  padding: 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}
.social-btn:hover {
  border-color: rgba(255, 68, 68, 0.35);
}
.social-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.social-btn img {
  display: block;
  width: 1.2rem;
  height: 1.2rem;
  flex: 0 0 1.2rem;
  object-fit: contain;
}
.social-divider {
  margin: 0.1rem 0;
}
.social-help {
  margin: -0.18rem 0 0;
  text-align: center;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}
.divider {
  display: flex;
  align-items: center;
  gap: 0.48rem;
  margin: 0.68rem 0;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
}
.divider:before,
.divider:after {
  content: "";
  height: 1px;
  flex: 1;
  background: var(--border-light);
}
.auth-footer {
  display: flex;
  justify-content: center;
  margin-top: 0.68rem;
  padding-top: 0.62rem;
  border-top: 1px solid var(--border-light);
  font-size: var(--bfp-font-small);
}
.auth-footer a {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
  color: var(--text-secondary);
  font-weight: 720;
  text-decoration: none;
}
.auth-footer a:hover {
  color: #ff4444;
}
.spin {
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
.compact.auth-page {
  padding-top: 1rem;
  padding-bottom: 1rem;
}
.compact .auth-aside,
.compact .auth-card {
  padding: 0.82rem;
}
.compact .auth-form,
.compact .form-grid {
  gap: 0.42rem;
}
.reduce-motion *,
.reduce-motion *::before,
.reduce-motion *::after {
  transition-duration: 0s !important;
  animation-duration: 0s !important;
}
@media (max-width: 850px) {
  .auth-shell {
    grid-template-columns: 1fr;
    max-width: 690px;
  }
  .auth-aside {
    border-right: 0;
    border-bottom: 1px solid var(--border-light);
  }
  .benefits {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr));
  }
  .guest-link {
    margin-top: 0.7rem;
  }
}
@media (max-width: 560px) {
  .auth-page {
    padding: 0.75rem;
  }
  .form-grid,
  .social-auth {
    grid-template-columns: 1fr;
  }
  .benefits {
    display: none;
  }
}
</style>
