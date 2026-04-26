<template>
  <MainLayout>
    <div class="report-view">
      <!-- Page Header -->
      <header class="page-header">
        <span class="page-pill">
          <AlertCircle size="16" />
          Emergency Report
        </span>

        <h1>Report Fire Incident</h1>
        <p class="page-subtitle">
          Help us respond faster by providing clear and accurate information
          about the fire incident.
        </p>

        <div class="page-meta">
          <span class="meta-item">
            <Clock size="14" />
            Takes about 2–3 minutes to complete
          </span>
          <span class="meta-item">
            <Lock size="14" />
            Your data is protected
          </span>
        </div>
      </header>

      <!-- Main Layout -->
      <div class="report-container">
        <!-- Left: Form -->
        <section class="report-form-section">
          <div class="form-header">
            <div class="form-title-block">
              <div class="form-icon-pill">
                <FileText size="18" />
              </div>
              <div>
                <h2>Incident Details</h2>
                <p class="form-subtitle">
                  Fill out the form with what you see so responders can act
                  quickly and accurately.
                </p>
              </div>
            </div>

            <div class="form-hint">
              <span class="hint-dot"></span>
              <span>Fields marked with * are required</span>
            </div>
          </div>

          <IncidentForm @success="handleSuccess" @cancel="goBack" />
        </section>

        <!-- Right: Info / Help -->
        <aside class="report-info-section">
          <!-- Important Information -->
          <article class="info-card info-card-accent">
            <div class="info-card-inner">
              <div class="info-header">
                <div class="info-icon">
                  <AlertCircle size="20" />
                </div>
                <h3>Before You Submit</h3>
              </div>
              <ul class="info-list">
                <li>Provide as much detail as you can about the incident.</li>
                <li>Ensure the location is accurate for faster response.</li>
                <li>Upload clear photos when it’s safe to do so.</li>
                <li>All reports are reviewed by BFP personnel.</li>
                <li>If anyone is in immediate danger, call 911 first.</li>
              </ul>
            </div>
          </article>

          <!-- Privacy -->
          <article class="info-card">
            <div class="info-card-inner">
              <div class="info-header">
                <div class="info-icon info-icon-soft">
                  <Lock size="18" />
                </div>
                <h3>Your Privacy</h3>
              </div>
              <p>
                Your location and personal information are protected in
                accordance with RA 10173 (Data Privacy Act). We only collect
                information necessary for emergency response and incident
                verification.
              </p>
            </div>
          </article>

          <!-- Emergency Call -->
          <article class="info-card info-card-emergency">
            <div class="info-card-inner">
              <div class="info-header">
                <div class="info-icon info-icon-strong">
                  <Phone size="18" />
                </div>
                <h3>Immediate Emergency</h3>
              </div>
              <p class="emergency-text">
                If this is a life-threatening situation or someone is in
                immediate danger, please call 911 right away.
              </p>
              <button
                class="btn btn-danger btn-block emergency-btn"
                @click="callEmergency"
                title="Call 911"
              >
                <Phone size="18" class="icon-btn" />
                Call 911
              </button>
            </div>
          </article>
        </aside>
      </div>

      <!-- Success Modal -->
      <Modal
        :is-open="successModal"
        title="Report Submitted"
        @close="closeSuccessModal"
      >
        <div class="success-content">
          <div class="success-icon-wrap">
            <CheckCircle size="40" class="success-icon" />
          </div>
          <p class="success-message">
            Your incident report has been submitted successfully!
          </p>
          <p>
            Your report ID:
            <strong>{{ reportId }}</strong>
          </p>
          <p class="success-note">
            You can track the status of your report using this ID in the
            BFP-Alert system.
          </p>
        </div>
        <template #footer>
          <router-link to="/" class="btn btn-primary">
            Back to Home
          </router-link>
          <button class="btn btn-outline" @click="submitAnother">
            Submit Another
          </button>
        </template>
      </Modal>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";
import {
  AlertCircle,
  FileText,
  Lock,
  CheckCircle,
  Phone,
  Clock,
} from "lucide-vue-next";
import MainLayout from "../layouts/MainLayout.vue";
import IncidentForm from "../components/IncidentForm.vue";
import Modal from "../components/Modal.vue";

const router = useRouter();
const successModal = ref(false);
const reportId = ref(null);

const handleSuccess = (result) => {
  reportId.value = result.id;
  successModal.value = true;
};

const closeSuccessModal = () => {
  successModal.value = false;
  router.push("/");
};

const submitAnother = () => {
  successModal.value = false;
  window.location.reload();
};

const goBack = () => {
  router.back();
};

const callEmergency = () => {
  alert("Call 911 immediately for emergency assistance.");
};
</script>

<style scoped>
.report-view {
  display: flex;
  flex-direction: column;
  gap: 2.5rem;
  max-width: 1100px;
  margin: 0 auto;
  padding: 2.5rem 1.5rem 3.5rem;
}

/* Page Header */
.page-header {
  text-align: center;
  max-width: 640px;
  margin: 0 auto;
}

.page-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.8rem;
  border-radius: 999px;
  font-size: 0.75rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  margin-bottom: 0.8rem;
  background-color: rgba(15, 23, 42, 0.8);
  border: 1px solid rgba(148, 163, 184, 0.7);
  color: rgba(248, 250, 252, 0.92);
}

.page-header h1 {
  margin: 0 0 0.5rem 0;
  font-size: 2rem;
  letter-spacing: -0.02em;
  color: var(--text-primary);
}

.page-subtitle {
  margin: 0;
  font-size: 0.98rem;
  color: var(--text-secondary);
}

.page-meta {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.7rem;
  margin-top: 1rem;
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.3rem 0.7rem;
  border-radius: 999px;
  font-size: 0.8rem;
  color: var(--text-secondary);
  background-color: var(--bg-secondary);
  border: 1px solid var(--border-light);
}

/* Main layout */
.report-container {
  display: grid;
  grid-template-columns: minmax(0, 2.1fr) minmax(0, 1.1fr);
  gap: 2rem;
  align-items: flex-start;
}

/* Form section */
.report-form-section {
  background:
    radial-gradient(
      circle at top left,
      rgba(248, 113, 113, 0.12),
      transparent 55%
    ),
    var(--bg-secondary);
  padding: 2rem 1.8rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  box-shadow: var(--shadow-md);
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.form-header {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 0.5rem;
}

.form-title-block {
  display: flex;
  align-items: flex-start;
  gap: 0.9rem;
}

.form-icon-pill {
  flex-shrink: 0;
  width: 32px;
  height: 32px;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(
    135deg,
    var(--primary-color),
    var(--accent-color)
  );
  color: white;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.35);
}

.form-header h2 {
  margin: 0 0 0.15rem 0;
  font-size: 1.2rem;
  color: var(--text-primary);
}

.form-subtitle {
  margin: 0;
  font-size: 0.9rem;
  color: var(--text-secondary);
}

.form-hint {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.8rem;
  color: var(--text-secondary);
}

.hint-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background-color: var(--accent-color);
}

/* Sidebar / Info section */
.report-info-section {
  display: flex;
  flex-direction: column;
  gap: 1.3rem;
}

/* Info cards */
.info-card {
  position: relative;
  background-color: var(--bg-secondary);
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  overflow: hidden;
}

.info-card-inner {
  position: relative;
  padding: 1.4rem 1.4rem 1.3rem;
  z-index: 1;
}

.info-card::before {
  content: "";
  position: absolute;
  inset: 0;
  background: radial-gradient(
    circle at top right,
    rgba(148, 163, 184, 0.13),
    transparent 55%
  );
  pointer-events: none;
  opacity: 0.7;
}

/* Accent card for "Before you submit" */
.info-card-accent::before {
  background: radial-gradient(
    circle at top right,
    rgba(248, 113, 113, 0.16),
    transparent 60%
  );
}

/* Emergency card stronger red accent */
.info-card-emergency::before {
  background: radial-gradient(
    circle at top right,
    rgba(248, 113, 113, 0.22),
    transparent 60%
  );
}

/* Info header */
.info-header {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  margin-bottom: 0.7rem;
}

.info-header h3 {
  margin: 0;
  font-size: 1rem;
  color: var(--text-primary);
}

/* Icon styles */
.info-icon {
  width: 34px;
  height: 34px;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(
    135deg,
    var(--primary-color),
    var(--accent-color)
  );
  color: white;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.28);
}

.info-icon-soft {
  background: linear-gradient(
    135deg,
    rgba(148, 163, 184, 0.7),
    rgba(148, 163, 184, 0.4)
  );
}

.info-icon-strong {
  background: linear-gradient(135deg, #ef4444, var(--accent-color));
}

/* Info text & list */
.info-card p {
  margin: 0;
  font-size: 0.9rem;
  color: var(--text-secondary);
  line-height: 1.5;
}

.info-list {
  margin: 0.35rem 0 0;
  padding-left: 0;
  list-style: none;
}

.info-list li {
  position: relative;
  padding-left: 1.2rem;
  margin-bottom: 0.4rem;
  font-size: 0.9rem;
  color: var(--text-secondary);
}

.info-list li::before {
  content: "";
  position: absolute;
  left: 0;
  top: 0.55em;
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background-color: var(--accent-color);
}

/* Emergency block */
.emergency-text {
  margin-top: 0.3rem;
  margin-bottom: 0.7rem;
}

.emergency-btn {
  margin-top: 0.2rem;
}

/* Make the button fill card width nicely */
.btn-block {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
}

/* Success modal */
.success-content {
  text-align: center;
}

.success-icon-wrap {
  width: 56px;
  height: 56px;
  margin: 0 auto 0.8rem;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(
    circle at top,
    rgba(34, 197, 94, 0.18),
    transparent 60%
  );
}

.success-icon {
  color: var(--success-color);
}

.success-message {
  font-size: 1.1rem;
  color: var(--text-primary);
  font-weight: 600;
  margin-bottom: 0.4rem;
}

.success-note {
  font-size: 0.9rem;
  color: var(--text-secondary);
  margin-top: 0.2rem;
}

/* Responsive */
@media (max-width: 968px) {
  .report-container {
    grid-template-columns: 1fr;
  }

  .report-form-section {
    padding: 1.75rem 1.4rem;
  }
}

@media (max-width: 768px) {
  .report-view {
    padding: 2.1rem 1.1rem 3rem;
    gap: 2.2rem;
  }

  .page-header h1 {
    font-size: 1.8rem;
  }

  .page-meta {
    justify-content: flex-start;
  }

  .report-container {
    gap: 1.6rem;
  }
}

@media (max-width: 480px) {
  .report-view {
    padding: 1.8rem 1rem 2.5rem;
  }

  .page-header {
    text-align: left;
  }

  .page-meta {
    justify-content: flex-start;
  }

  .meta-item {
    width: 100%;
    justify-content: flex-start;
  }
}
</style>
