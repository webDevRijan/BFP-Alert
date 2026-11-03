<template>
  <MainLayout>
    <main class="callback-page">
      <section class="callback-card" role="status" aria-live="polite">
        <div class="status-icon" :class="state">
          <LoaderCircle v-if="state === 'loading'" :size="30" class="spin" />
          <CheckCircle2 v-else-if="state === 'success'" :size="30" />
          <CircleAlert v-else :size="30" />
        </div>
        <span class="eyebrow">Citizen account</span>
        <h1>{{ title }}</h1>
        <p>{{ message }}</p>
        <div v-if="state === 'error'" class="actions">
          <RouterLink to="/login" class="primary-link"><LogIn :size="17" />Citizen sign in</RouterLink>
          <RouterLink to="/register" class="secondary-link"><UserPlus :size="17" />Citizen registration</RouterLink>
        </div>
        <p class="security-note"><ShieldCheck :size="15" />BFP-Alert never receives your Google or Facebook password.</p>
      </section>
    </main>
  </MainLayout>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import { CheckCircle2, CircleAlert, LoaderCircle, LogIn, ShieldCheck, UserPlus } from "lucide-vue-next";
import MainLayout from "../layouts/MainLayout.vue";
import { useAuth } from "../composables/useAuth";
import { AuthService } from "../services/auth";
import "../styles/bfpTypography.css";

const route = useRoute();
const router = useRouter();
const { login } = useAuth();
const state = ref("loading");
const detail = ref("");
const destination = ref("/citizen/dashboard");

const errors = {
  registration_disabled: "Citizen registration is currently disabled.",
  terms_required: "Accept the Terms and Privacy Policy before using social registration.",
  session_expired: "The social sign-in session expired. Please start again.",
  provider_identity_missing: "The provider did not return a valid account identity.",
  email_permission_required: "BFP-Alert needs your account email to create a Citizen account.",
  citizen_only: "Google and Facebook sign-in is available only for Citizen accounts.",
  account_inactive: "This Citizen account has been deactivated.",
  social_account_not_registered: "This social account is not registered yet. Use Citizen registration first.",
  email_already_registered: "This email already has a BFP-Alert account. Sign in using its existing method; it was not automatically linked.",
  provider_callback_failed: "Google or Facebook could not complete the request. Please try again.",
};

const title = computed(() => state.value === "loading" ? "Completing secure sign-in" : state.value === "success" ? "Sign-in successful" : "Social sign-in was not completed");
const message = computed(() => detail.value || (state.value === "loading" ? "Please wait while BFP-Alert verifies the one-time authorization." : "Opening your Citizen dashboard…"));

onMounted(async () => {
  const providerError = typeof route.query.error === "string" ? route.query.error : null;
  const code = typeof route.query.code === "string" ? route.query.code : null;
  const provider = typeof route.query.provider === "string" ? route.query.provider : null;

  // The callback must replace any previous browser session. Leaving stale
  // credentials here can make the previous Citizen appear after social login.
  AuthService.clearLocalSession();

  try {
    await router.replace({ path: route.path, hash: route.hash });
    const currentRoute = router.currentRoute.value;
    if (currentRoute.path !== route.path || Object.keys(currentRoute.query).length > 0) {
      throw new Error("The callback URL could not be cleaned.");
    }
  } catch {
    state.value = "error";
    detail.value = "Could not securely prepare social sign-in. Please start again.";
    return;
  }

  if (providerError) {
    state.value = "error";
    detail.value = errors[providerError] || "Social sign-in could not be completed.";
    return;
  }

  if (!code) {
    state.value = "error";
    detail.value = "The one-time social sign-in code is missing.";
    return;
  }

  try {
    const result = await AuthService.exchangeSocialCode(code);
    const verifiedUser = await AuthService.getCurrentUser();

    if (String(verifiedUser.id) !== String(result.user.id)) {
      AuthService.clearLocalSession();
      throw new Error("The social session did not match the verified account.");
    }

    login(verifiedUser);
    const profileIncomplete = !verifiedUser.phone || !verifiedUser.address;
    destination.value = profileIncomplete ? "/citizen/profile?complete=1" : "/citizen/dashboard";
    detail.value = profileIncomplete
      ? "Your Citizen account is ready. Complete your phone number and address before submitting account-based reports."
      : "Opening your Citizen dashboard…";
    state.value = "success";
    window.setTimeout(() => router.replace(destination.value), 850);
  } catch (error) {
    state.value = "error";
    const validationErrors = error.response?.data?.errors;
    detail.value = validationErrors ? Object.values(validationErrors).flat()[0] : error.response?.data?.message || "The one-time social sign-in code is invalid or expired.";
  }
});
</script>

<style scoped>
.callback-page{display:grid;min-height:calc(100vh - 4rem);place-items:center;padding:1rem;background:radial-gradient(circle at 50% 15%,rgba(220,38,38,.1),transparent 34%),var(--bg-primary);color:var(--text-primary)}
.callback-card{width:min(100%,470px);padding:clamp(1.2rem,4vw,2rem);text-align:center;border:1px solid var(--border-light);border-radius:1rem;background:var(--bg-secondary);box-shadow:var(--shadow-lg)}
.status-icon{display:grid;width:3.5rem;height:3.5rem;place-items:center;margin:0 auto .8rem;border-radius:1rem}.status-icon.loading{color:#2563eb;background:rgba(37,99,235,.09)}.status-icon.success{color:#16a34a;background:rgba(22,163,74,.09)}.status-icon.error{color:#dc2626;background:rgba(220,38,38,.09)}
.eyebrow{color:#dc2626;font-size:var(--bfp-font-small);font-weight:850;letter-spacing:.08em;text-transform:uppercase}.callback-card h1{margin:.25rem 0 .45rem;font-size:var(--bfp-font-title)}.callback-card>p{margin:0;color:var(--text-secondary);font-size:var(--bfp-font-secondary);line-height:1.55}
.actions{display:grid;grid-template-columns:1fr 1fr;gap:.55rem;margin-top:1rem}.actions a{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;min-height:2.55rem;padding:.5rem;border-radius:.6rem;font-size:var(--bfp-font-label);font-weight:800;text-decoration:none}.primary-link{background:#dc2626;color:#fff}.secondary-link{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-primary)}
.security-note{display:flex;align-items:center;justify-content:center;gap:.3rem;margin-top:1rem!important;padding-top:.8rem;border-top:1px solid var(--border-light);font-size:var(--bfp-font-small)!important}.security-note svg{color:#16a34a;flex-shrink:0}.spin{animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:480px){.actions{grid-template-columns:1fr}}
</style>
