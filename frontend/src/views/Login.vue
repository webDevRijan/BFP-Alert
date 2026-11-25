<template>
  <MainLayout>
    <main
      class="auth-page"
      :class="{ compact: compactLayout, 'reduce-motion': reducedMotion }"
    >
      <section class="auth-shell">
        <aside class="auth-aside">
          <span class="brand-chip"><ShieldCheck :size="15" />{{ t("secureAccess") }}</span>

          <div class="aside-copy">
            <span class="aside-icon"><Flame :size="28" /></span>
            <h1>{{ t("asideTitle") }}</h1>
            <p>{{ t("asideHelp") }}</p>
          </div>

          <div class="benefits">
            <article><span class="benefit-icon red"><ClipboardList :size="17" /></span><div><strong>{{ t("trackReports") }}</strong><p>{{ t("trackReportsHelp") }}</p></div></article>
            <article><span class="benefit-icon blue"><BellRing :size="17" /></span><div><strong>{{ t("receiveUpdates") }}</strong><p>{{ t("receiveUpdatesHelp") }}</p></div></article>
            <article><span class="benefit-icon green"><ShieldCheck :size="17" /></span><div><strong>{{ t("safetyTools") }}</strong><p>{{ t("safetyToolsHelp") }}</p></div></article>
          </div>

          <RouterLink to="/announcements" class="guest-link">
            <Megaphone :size="17" />
            <span><strong>{{ t("reportWithoutAccount") }}</strong><small>{{ t("openGuestReport") }}</small></span>
            <ArrowRight :size="16" />
          </RouterLink>
        </aside>

        <section class="auth-card">
          <div class="auth-heading">
            <span class="eyebrow">{{ t("accountAccess") }}</span>
            <h2>{{ t("welcomeBack") }}</h2>
            <p>{{ t("headingHelp") }}</p>
          </div>

          <div class="social-auth" aria-label="Social sign in options">
            <button type="button" class="social-btn google" :disabled="loading || socialLoading !== null" @click="startSocialLogin('google')">
              <LoaderCircle v-if="socialLoading === 'google'" :size="17" class="spin" />
              <img v-else src="/google-logo.svg" alt="" aria-hidden="true" />
              {{ t("continueGoogle") }}
            </button>
            <button type="button" class="social-btn facebook" :disabled="loading || socialLoading !== null" @click="startSocialLogin('facebook')">
              <LoaderCircle v-if="socialLoading === 'facebook'" :size="17" class="spin" />
              <img v-else src="/facebook-logo.svg" alt="" aria-hidden="true" />
              {{ t("continueFacebook") }}
            </button>
          </div>
          <div class="divider social-divider"><span>{{ t("orEmail") }}</span></div>

          <form class="auth-form" novalidate @submit.prevent="handleLogin">
            <label class="field">
              <span class="field-label"><span><Mail :size="14" />{{ t("email") }}</span><small>{{ t("required") }}</small></span>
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
              <span v-if="errors.email" class="error-text"><CircleAlert :size="14" />{{ errors.email }}</span>
            </label>

            <label class="field">
              <span class="field-label"><span><LockKeyhole :size="14" />{{ t("password") }}</span><small>{{ t("required") }}</small></span>
              <div class="input-shell" :class="{ invalid: errors.password }">
                <LockKeyhole :size="16" />
                <input
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  :placeholder="t('passwordPlaceholder')"
                  :aria-invalid="Boolean(errors.password)"
                  :disabled="loading"
                  @input="clearError('password')"
                  @blur="validateField('password')"
                />
                <button
                  type="button"
                  class="eye-btn"
                  :aria-label="showPassword ? t('hidePassword') : t('showPassword')"
                  :disabled="loading"
                  @click="showPassword = !showPassword"
                >
                  <EyeOff v-if="showPassword" :size="17" />
                  <Eye v-else :size="17" />
                </button>
              </div>
              <span v-if="errors.password" class="error-text"><CircleAlert :size="14" />{{ errors.password }}</span>
            </label>

            <div class="security-note"><LockKeyhole :size="16" /><span>{{ t("securityNote") }}</span></div>

            <button type="submit" class="submit-btn" :disabled="loading">
              <LoaderCircle v-if="loading" :size="17" class="spin" />
              <LogIn v-else :size="17" />
              {{ loading ? t("signingIn") : t("signIn") }}
            </button>
          </form>

          <div class="divider"><span>{{ t("newHere") }}</span></div>

          <RouterLink to="/register" class="secondary-link"><UserPlus :size="17" />{{ t("createAccount") }}</RouterLink>

          <footer class="auth-footer">
            <RouterLink to="/"><ArrowLeft :size="15" />{{ t("backHome") }}</RouterLink>
            <span>•</span>
            <RouterLink to="/terms-privacy">{{ t("termsPrivacy") }}</RouterLink>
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
import { onBeforeUnmount, reactive, ref } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import {
  ArrowLeft, ArrowRight, BellRing, CircleAlert, ClipboardList, Eye, EyeOff,
  Flame, LoaderCircle, LockKeyhole, LogIn, Mail, ShieldCheck, Megaphone, UserPlus,
} from "lucide-vue-next";
import { useAuth } from "../composables/useAuth";
import { dashboardForRole } from "../constants/roles";
import { validateLoginForm } from "../utils/validators";
import { AuthService } from "../services/auth";
import MainLayout from "../layouts/MainLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import { useTheme } from "../composables/useTheme";
import { useI18n } from "../composables/useI18n";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    secureAccess:"Secure account access", asideTitle:"Your BFP-Alert account keeps response information together", asideHelp:"Sign in to review your reports, follow verified incident updates, and use Citizen account tools.",
    trackReports:"Track your reports", trackReportsHelp:"Review reports, information requests, and linked official incidents.", receiveUpdates:"Receive account updates", receiveUpdatesHelp:"See notifications, announcements, and response progress relevant to your account.", safetyTools:"Use Citizen safety tools", safetyToolsHelp:"Access preparedness guides, nearby verified incidents, history, and security tools.",
    reportWithoutAccount:"Want to stay informed?", openGuestReport:"Read public BFP announcements",
    accountAccess:"Citizen account", welcomeBack:"Welcome back", headingHelp:"Enter your BFP-Alert credentials to continue.", email:"Email address", password:"Password", required:"Required", emailPlaceholder:"your@email.com", passwordPlaceholder:"Enter your password", showPassword:"Show password", hidePassword:"Hide password",
    securityNote:"Only enter your password on a BFP-Alert page you trust. Do not share it with another person.", signingIn:"Signing in...", signIn:"Sign in", continueGoogle:"Continue with Google", continueFacebook:"Continue with Facebook", orEmail:"or sign in with email", newHere:"New to BFP-Alert?", createAccount:"Create a Citizen account", backHome:"Back to home", termsPrivacy:"Terms & privacy",
    successTitle:"Login successful", successMessage:"Signed in as {role}.", defaultRole:"user", failedTitle:"Login failed", failedMessage:"Invalid email or password. Please try again."
  },
  fil: {
    secureAccess:"Secure account access", asideTitle:"Pinagsasama ng BFP-Alert account ang mahalagang response information", asideHelp:"Mag-sign in upang suriin ang reports, sundan ang verified incident updates, at gamitin ang Citizen account tools.",
    trackReports:"Subaybayan ang reports", trackReportsHelp:"Suriin ang reports, information requests, at linked official incidents.", receiveUpdates:"Tumanggap ng account updates", receiveUpdatesHelp:"Tingnan ang notifications, announcements, at response progress ng account.", safetyTools:"Gamitin ang Citizen safety tools", safetyToolsHelp:"Buksan ang preparedness guides, nearby verified incidents, history, at security tools.",
    reportWithoutAccount:"Gustong malaman ang mga update?", openGuestReport:"Basahin ang pampublikong mga anunsyo ng BFP",
    accountAccess:"Citizen account", welcomeBack:"Maligayang pagbabalik", headingHelp:"Ilagay ang BFP-Alert credentials upang magpatuloy.", email:"Email address", password:"Password", required:"Required", emailPlaceholder:"your@email.com", passwordPlaceholder:"Ilagay ang password", showPassword:"Ipakita ang password", hidePassword:"Itago ang password",
    securityNote:"Ilagay lamang ang password sa BFP-Alert page na pinagkakatiwalaan mo. Huwag itong ibahagi sa ibang tao.", signingIn:"Nagsa-sign in...", signIn:"Mag-sign in", continueGoogle:"Magpatuloy gamit ang Google", continueFacebook:"Magpatuloy gamit ang Facebook", orEmail:"o mag-sign in gamit ang email", newHere:"Bago sa BFP-Alert?", createAccount:"Gumawa ng Citizen account", backHome:"Bumalik sa home", termsPrivacy:"Terms at privacy",
    successTitle:"Matagumpay ang login", successMessage:"Naka-sign in bilang {role}.", defaultRole:"user", failedTitle:"Hindi nagtagumpay ang login", failedMessage:"Mali ang email o password. Subukan muli."
  }
};

const route=useRoute();
const router=useRouter();
const { login }=useAuth();
const { compactLayout, reducedMotion }=useTheme();
const { t }=useI18n(messages);

const form=reactive({email:"",password:""});
const errors=reactive({});
const loading=ref(false);
const socialLoading=ref(null);
const showPassword=ref(false);
let redirectTimer=null;
const notification=reactive({show:false,variant:"info",title:"",message:""});

function notify(variant,title,message){Object.assign(notification,{show:true,variant,title,message});}
function clearError(field){if(errors[field]) errors[field]=null;}
function validateField(field){const result=validateLoginForm(form);errors[field]=result.errors[field]??null;}
function startSocialLogin(provider){
  socialLoading.value=provider;
  AuthService.clearLocalSession();
  window.location.assign(AuthService.socialRedirectUrl(provider,"login"));
}

async function handleLogin(){
  const validation=validateLoginForm(form);
  Object.keys(errors).forEach(key=>errors[key]=null);
  if(!validation.isValid){Object.assign(errors,validation.errors);return;}
  loading.value=true;
  try{
    const result=await AuthService.login(form.email,form.password);
    login(result.user);
    notify("success",t("successTitle"),t("successMessage",{role:result.user.role_label??t("defaultRole")}));
    const requested=route.query.redirect;
    const destination=typeof requested==="string" && requested.startsWith("/") && !requested.startsWith("//")
      ? requested
      : dashboardForRole(result.user.role);
    redirectTimer=window.setTimeout(()=>router.push(destination),550);
  }catch(error){
    const errorCode=error.response?.data?.code;
    const validationErrors=error.response?.data?.errors;
    if(validationErrors&&typeof validationErrors==="object"){
      for(const [key,value] of Object.entries(validationErrors)){
        if(["email","password"].includes(key)) errors[key]=Array.isArray(value)?value[0]:String(value);
      }
    }
    const first=validationErrors?Object.values(validationErrors).flat().find(Boolean):null;
    notify(
      "error",
      t("failedTitle"),
      errorCode==="invalid_credentials"
        ? t("failedMessage")
        : first??error.response?.data?.message??t("failedMessage"),
    );
  }finally{loading.value=false;}
}

onBeforeUnmount(()=>{if(redirectTimer) window.clearTimeout(redirectTimer);});
</script>

<style scoped>
.auth-page{box-sizing:border-box;min-height:calc(100vh - 4rem);padding:clamp(1rem,3vw,2rem);background:var(--bg-primary);color:var(--text-primary);font-size:var(--bfp-font-body)}
.auth-shell{display:grid;grid-template-columns:minmax(min(100%,380px),.42fr) minmax(0,.58fr);width:min(940px,100%);min-width:0;margin:0 auto;overflow:hidden;border:1px solid var(--border-light);border-radius:1.05rem;background:var(--bg-secondary);box-shadow:var(--shadow-lg)}
.auth-aside{display:flex;min-width:0;flex-direction:column;padding:1.1rem;border-right:1px solid var(--border-light);background:radial-gradient(circle at 15% 10%,rgba(220,38,38,.1),transparent 35%),var(--bg-primary)}
.brand-chip{display:inline-flex;align-self:flex-start;align-items:center;gap:.3rem;padding:.3rem .46rem;border:1px solid rgba(22,163,74,.18);border-radius:999px;background:rgba(22,163,74,.06);color:#16a34a;font-size:var(--bfp-font-small);font-weight:800}
.aside-copy{margin-top:.9rem}.aside-icon{display:grid;width:3.4rem;height:3.4rem;place-items:center;border-radius:.95rem;background:rgba(220,38,38,.09);color:#dc2626}.aside-copy h1{margin:.62rem 0 .26rem;font-size:var(--bfp-font-subtitle);line-height:1.2;overflow-wrap:anywhere}.aside-copy p{margin:0;color:var(--text-secondary);font-size:var(--bfp-font-secondary);line-height:1.48}
.benefits{display:grid;gap:.45rem;margin-top:.8rem}.benefits article{display:flex;gap:.42rem;padding:.54rem;border:1px solid var(--border-light);border-radius:.62rem;background:var(--bg-secondary)}.benefit-icon{display:grid;width:2.1rem;height:2.1rem;place-items:center;flex-shrink:0;border-radius:.6rem}.benefits article>div{min-width:0}.benefits strong{display:block;font-size:var(--bfp-font-meta)}.benefits p{margin:.06rem 0 0;color:var(--text-secondary);font-size:var(--bfp-font-small);line-height:1.36}.red{color:#dc2626;background:rgba(220,38,38,.08)}.blue{color:#2563eb;background:rgba(37,99,235,.08)}.green{color:#16a34a;background:rgba(22,163,74,.08)}
.guest-link{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.42rem;align-items:center;margin-top:auto;padding:.58rem;border:1px solid rgba(220,38,38,.2);border-radius:.65rem;background:rgba(220,38,38,.05);color:#dc2626;text-decoration:none}.guest-link span{min-width:0}.guest-link strong,.guest-link small{display:block}.guest-link strong{font-size:var(--bfp-font-meta)}.guest-link small{margin-top:.04rem;color:var(--text-secondary);font-size:var(--bfp-font-small)}
.auth-card{box-sizing:border-box;min-width:0;align-self:center;padding:clamp(1rem,3vw,1.55rem)}.auth-heading{margin-bottom:.78rem}.eyebrow{display:block;color:#ff4444;font-size:var(--bfp-font-small);font-weight:850;letter-spacing:.07em;text-transform:uppercase}.auth-heading h2{margin:.1rem 0 .2rem;font-size:var(--bfp-font-hero);line-height:1.18}.auth-heading p{margin:0;color:var(--text-secondary);font-size:var(--bfp-font-secondary);line-height:1.46}
.auth-form{display:grid;gap:.62rem}.field{display:flex;min-width:0;flex-direction:column;gap:.28rem}.field-label{display:flex;justify-content:space-between;gap:.4rem;flex-wrap:wrap;color:var(--text-secondary);font-size:var(--bfp-font-label);font-weight:760}.field-label>span{display:inline-flex;align-items:center;gap:.27rem}.field-label small{color:var(--text-tertiary);font-size:var(--bfp-font-small);font-weight:650}
.input-shell{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;border:1px solid var(--border-light);border-radius:.62rem;background:var(--bg-primary);color:var(--text-tertiary)}.input-shell.invalid{border-color:rgba(220,38,38,.52)}.input-shell:focus-within{border-color:rgba(255,68,68,.55);box-shadow:0 0 0 3px rgba(255,68,68,.07)}.input-shell>svg:first-child{margin-left:.64rem}.input-shell input{box-sizing:border-box;width:100%;min-width:0;min-height:2.65rem;padding:.56rem .5rem;border:0;outline:0;background:transparent;color:var(--text-primary);font:inherit;font-size:var(--bfp-font-label)}.eye-btn{display:grid;width:2.25rem;height:2.25rem;place-items:center;margin-right:.12rem;border:0;border-radius:.5rem;background:transparent;color:var(--text-secondary);cursor:pointer}.eye-btn:hover{background:var(--bg-secondary)}
.error-text{display:inline-flex;align-items:flex-start;gap:.25rem;color:#dc2626;font-size:var(--bfp-font-small);line-height:1.34}.error-text svg{flex-shrink:0}.security-note{display:flex;align-items:flex-start;gap:.35rem;padding:.5rem .55rem;border:1px solid rgba(37,99,235,.17);border-radius:.6rem;background:rgba(37,99,235,.045);color:var(--text-secondary);font-size:var(--bfp-font-small);line-height:1.4}.security-note svg{flex-shrink:0;color:#2563eb}
.submit-btn,.secondary-link{display:inline-flex;width:100%;min-height:2.5rem;align-items:center;justify-content:center;gap:.34rem;padding:.5rem .68rem;border-radius:.6rem;font:inherit;font-size:var(--bfp-font-label);font-weight:800;text-decoration:none}.submit-btn{border:1px solid #ff4444;background:#ff4444;color:#fff;cursor:pointer}.submit-btn:disabled{opacity:.5;cursor:not-allowed}.secondary-link{border:1px solid var(--border-light);background:var(--bg-primary);color:var(--text-primary)}
.social-auth{display:grid;grid-template-columns:1fr 1fr;gap:.5rem}.social-btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:2.55rem;padding:.5rem;border:1px solid var(--border-light);border-radius:.6rem;background:var(--bg-primary);color:var(--text-primary);font:inherit;font-size:var(--bfp-font-label);font-weight:780;cursor:pointer}.social-btn:hover{border-color:rgba(255,68,68,.35)}.social-btn:disabled{opacity:.55;cursor:not-allowed}.social-btn img{display:block;width:1.25rem;height:1.25rem;flex:0 0 1.25rem;object-fit:contain}.social-divider{margin:.55rem 0}
.divider{display:flex;align-items:center;gap:.5rem;margin:.75rem 0;color:var(--text-tertiary);font-size:var(--bfp-font-small)}.divider:before,.divider:after{content:"";height:1px;flex:1;background:var(--border-light)}.auth-footer{display:flex;justify-content:center;gap:.4rem;flex-wrap:wrap;margin-top:.8rem;padding-top:.7rem;border-top:1px solid var(--border-light);color:var(--text-tertiary);font-size:var(--bfp-font-small)}.auth-footer a{display:inline-flex;align-items:center;gap:.22rem;color:var(--text-secondary);font-weight:720;text-decoration:none}.auth-footer a:hover{color:#ff4444}
.spin{animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}.compact.auth-page{padding-top:1rem;padding-bottom:1rem}.compact .auth-aside,.compact .auth-card{padding:.85rem}.reduce-motion *,.reduce-motion *::before,.reduce-motion *::after{transition-duration:0s!important;animation-duration:0s!important}
@media(max-width:760px){.auth-shell{grid-template-columns:1fr;max-width:560px}.auth-aside{border-right:0;border-bottom:1px solid var(--border-light)}.benefits{grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr))}.guest-link{margin-top:.75rem}}
@media(max-width:480px){.auth-page{padding:.75rem}.benefits{display:none}.social-auth{grid-template-columns:1fr}}
</style>
