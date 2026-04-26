<template>
  <MainLayout>
    <div class="auth-container">
      <div class="auth-card">
        <div class="auth-header">
          <h1>Welcome Back</h1>
          <p>Login to your BFP-Alert account</p>
        </div>

        <form @submit.prevent="handleLogin" class="auth-form">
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

          <button
            type="submit"
            class="btn btn-primary btn-block"
            :disabled="loading"
          >
            {{ loading ? "Logging in..." : "Login" }}
          </button>
        </form>

        <div class="auth-footer">
          <p>
            Don't have an account?
            <router-link to="/register">Register here</router-link>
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
import { validateLoginForm } from "../utils/validators";
import { AuthService } from "../services/auth";
import MainLayout from "../layouts/MainLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";

// adjust this depending on your install: "lucide-vue-next" or "lucide-vue"
import { Eye, EyeOff } from "lucide-vue-next";

const router = useRouter();
const { login } = useAuth();

const form = reactive({
  email: "",
  password: "",
});

const errors = reactive({});
const loading = ref(false);
const showPassword = ref(false);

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
  const result = validateLoginForm(form);
  if (result.errors[field]) {
    errors[field] = result.errors[field];
  } else {
    errors[field] = null;
  }
};

const useDemoCredentials = () => {
  form.email = "user@example.com";
  form.password = "password123";
};

const handleLogin = async () => {
  const validation = validateLoginForm(form);

  if (!validation.isValid) {
    Object.assign(errors, validation.errors);
    return;
  }

  loading.value = true;

  try {
    const result = await AuthService.login(form.email, form.password);
    login(result.user);

    // Show success notification
    showNotification("success", "Login Successful", "Redirecting to dashboard...");

    // Redirect based on user role
    setTimeout(() => {
      if (result.user.role === "bfp_personnel") {
        router.push("/admin/dashboard");
      } else {
        router.push("/citizen/dashboard");
      }
    }, 1000);
  } catch (error) {
    showNotification(
      "error",
      "Login Failed",
      error.response?.data?.message || "Invalid email or password. Please try again."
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
  max-width: 400px;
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

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  margin-bottom: 2rem;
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

.link-btn {
  background: none;
  border: none;
  color: var(--primary-color);
  cursor: pointer;
  font-weight: 500;
  text-decoration: underline;
  padding: 0;
}

.link-btn:hover {
  color: var(--primary-dark);
}

/* ✅ Password input with eye icon – same pattern as working register page */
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

.icon-button {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  border: none;
  background: transparent;
  padding: 0;
  width: 24px; /* prevent global width:100% from affecting it */
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 1;
}

.icon {
  width: 18px;
  height: 18px;
}
</style>
