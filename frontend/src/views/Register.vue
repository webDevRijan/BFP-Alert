<template>
  <MainLayout>
    <div class="auth-container">
      <div class="auth-card">
        <div class="auth-header">
          <h1>Create Account</h1>
          <p>Join BFP-Alert and help save lives</p>
        </div>

        <form @submit.prevent="handleRegister" class="auth-form">
          <!-- Full Name -->
          <div class="form-group">
            <label for="name">Full Name</label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              placeholder="Juan Dela Cruz"
              @blur="validateField('name')"
            />
            <span v-if="errors.name" class="form-error">{{ errors.name }}</span>
          </div>

          <!-- Email -->
          <div class="form-group">
            <label for="email">Email Address</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              placeholder="your@email.com"
              @blur="validateField('email')"
            />
            <span v-if="errors.email" class="form-error">
              {{ errors.email }}
            </span>
          </div>

          <!-- Phone Number -->
          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input
              id="phone"
              v-model="form.phone"
              type="tel"
              placeholder="09XX XXX XXXX"
              @blur="validateField('phone')"
            />
            <span v-if="errors.phone" class="form-error">
              {{ errors.phone }}
            </span>
          </div>

          <!-- Address -->
          <div class="form-group">
            <label for="address">Address</label>
            <input
              id="address"
              v-model="form.address"
              type="text"
              placeholder="House #, Street, Barangay, City"
              @blur="validateField('address')"
            />
            <span v-if="errors.address" class="form-error">
              {{ errors.address }}
            </span>
          </div>

          <!-- Password -->
          <div class="form-group">
            <label for="password">Password</label>
            <div class="password-input">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                placeholder="••••••••"
                @blur="validateField('password')"
              />
              <button
                type="button"
                class="icon-button"
                @click="showPassword = !showPassword"
              >
                <Eye v-if="!showPassword" class="icon" />
                <EyeOff v-else class="icon" />
              </button>
            </div>
            <span v-if="errors.password" class="form-error">
              {{ errors.password }}
            </span>
          </div>

          <!-- Confirm Password -->
          <div class="form-group">
            <label for="password_confirmation">Confirm Password</label>
            <div class="password-input">
              <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                :type="showConfirmPassword ? 'text' : 'password'"
                placeholder="••••••••"
                @blur="validateField('password_confirmation')"
              />
              <button
                type="button"
                class="icon-button"
                @click="showConfirmPassword = !showConfirmPassword"
              >
                <Eye v-if="!showConfirmPassword" class="icon" />
                <EyeOff v-else class="icon" />
              </button>
            </div>
            <span v-if="errors.password_confirmation" class="form-error">
              {{ errors.password_confirmation }}
            </span>
          </div>

          <!-- Terms -->
          <div class="form-group form-group--terms">
            <label>
              <input v-model="form.agree" type="checkbox" />
              <span>
                I agree to the
                <router-link to="/terms-privacy">
                  terms and privacy policy
                </router-link>
              </span>
            </label>
          </div>

          <!-- Submit -->
          <div class="form-actions">
            <button
              type="submit"
              class="btn btn-primary btn-block"
              :disabled="loading"
            >
              {{ loading ? "Creating account..." : "Create Account" }}
            </button>
          </div>
        </form>

        <div class="auth-footer">
          <p>
            Already have an account?
            <router-link to="/login">Login here</router-link>
          </p>
          <p><router-link to="/">Back to home</router-link></p>
        </div>
      </div>
    </div>
  </MainLayout>

  <!-- Notification Modal -->
  <NotificationModal
    v-model="notification.show"
    :variant="notification.variant"
    :title="notification.title"
    :message="notification.message"
    :autoCloseMs="3000"
  />
</template>

<script setup>
import { ref, reactive } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "../composables/useAuth";
import { validateRegisterForm } from "../utils/validators";
import { AuthService } from "../services/auth";
import MainLayout from "../layouts/MainLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";

// adjust depending on your install: "lucide-vue-next" or "lucide-vue"
import { Eye, EyeOff } from "lucide-vue-next";

const router = useRouter();
const { login } = useAuth();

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

const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Notification state
const notification = reactive({
  show: false,
  variant: "info",
  title: "",
  message: "",
});

const showNotification = (variant, title, message) => {
  notification.variant = variant;
  notification.title = title;
  notification.message = message;
  notification.show = true;
};

const validateField = (field) => {
  const result = validateRegisterForm(form);
  if (result.errors[field]) {
    errors[field] = result.errors[field];
  } else {
    errors[field] = null;
  }
};

const handleRegister = async () => {
  const validation = validateRegisterForm(form);

  if (!validation.isValid) {
    Object.assign(errors, validation.errors);
    return;
  }

  if (!form.agree) {
    showNotification("warning", "Terms Required", "Please agree to the terms and privacy policy.");
    return;
  }

  loading.value = true;

  try {
    const result = await AuthService.register(form);
    login(result.user);

    // Show success notification
    showNotification("success", "Registration Successful", "Redirecting to dashboard...");

    // Redirect based on user role (citizens go to citizen dashboard)
    setTimeout(() => {
      router.push("/citizen/dashboard");
    }, 1000);
  } catch (error) {
    showNotification(
      "error",
      "Registration Failed",
      error.response?.data?.message || "Unable to create account. Please try again."
    );
  } finally {
    loading.value = false;
  }
};
</script>
<style scoped>
.auth-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 60vh;
  padding: 2rem 1rem;
}

.auth-card {
  background-color: var(--bg-secondary);
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-light);
  padding: 3rem;
  max-width: 680px;
  width: 100%;
  box-shadow: var(--shadow-lg);
}

.auth-header {
  text-align: center;
  margin-bottom: 2rem;
}

.auth-header h1 {
  margin: 0 0 0.5rem 0;
  font-size: 1.75rem;
}

.auth-header p {
  margin: 0;
  color: var(--text-secondary);
}

/* FORM LAYOUT: 1 column mobile, 2 columns on larger screens */
.auth-form {
  display: grid;
  gap: 1.5rem;
  margin-bottom: 2rem;
}

/* Default: single column */
.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

/* On larger screens: 2 columns */
@media (min-width: 768px) {
  .auth-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .form-group--full,
  .form-actions,
  .alert {
    grid-column: 1 / -1;
  }

  /* Terms on the right column, single line, right-aligned */
  .form-group--terms {
    grid-column: 2 / 3;
    align-self: center;
  }

  .form-group--terms label {
    justify-content: flex-end;
    white-space: nowrap;
  }

  .form-group--terms label span {
    white-space: nowrap;
  }
}

.form-group label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 500;
}

.form-group label span {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

.form-group label a {
  color: var(--primary-color);
  text-decoration: none;
  border-bottom: 1px solid var(--primary-color);
  transition: color 0.3s ease;
}

.form-group label a:hover {
  color: var(--accent-color);
  border-bottom-color: var(--accent-color);
}

.form-group input[type="checkbox"] {
  width: auto;
  margin: 0;
}

/* ✅ Password input with eye icon – fixed for mobile and desktop */
.password-input {
  position: relative;
  width: 100%;
}

.password-input input {
  width: 100%;
  border-radius: var(--radius-md);
  border: 1px solid var(--border-light);
  background-color: var(--bg-primary);
  padding: 0.5rem 2.5rem 0.5rem 0.75rem; /* extra right padding for icon */
  outline: none;
  box-sizing: border-box;
}

.password-input input:focus {
  border-color: var(--primary-color);
}

/* This is the critical part – small, fixed-size button on the right */
.icon-button {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: transparent;
  padding: 0;
  width: 24px; /* prevent global width:100% */
  height: 24px; /* prevent global height */
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 1; /* sits above input, but only in this small area */
}

.icon {
  width: 18px;
  height: 18px;
}

.form-actions {
  /* grid-column handled in media query */
}

.auth-footer {
  text-align: center;
  border-top: 1px solid var(--border-light);
  padding-top: 1.5rem;
}

.auth-footer p {
  margin: 0.5rem 0;
  font-size: 0.9rem;
}
</style>
