<template>
  <MainLayout>
    <div class="not-found-container">
      <div class="not-found-content">
        <div class="error-code">
          <span class="code-404">404</span>
        </div>

        <div class="error-message">
          <h1>Page Not Found</h1>
          <p>
            Sorry, the page you're looking for doesn't exist or has been moved.
          </p>
        </div>

        <div class="error-illustration">
          <div class="illustration">
            <div class="not-found-icon">
              <SearchX size="120" stroke-width="1.5" />
            </div>
          </div>
        </div>

        <div class="error-actions">
          <router-link to="/" class="btn btn-primary btn-lg">
            <Home size="20" class="icon-btn" />
            Back to Home
          </router-link>
          <router-link to="/announcements" class="btn btn-secondary btn-lg">
            <Megaphone size="20" class="icon-btn" />
            Announcements
          </router-link>
        </div>

        <div class="suggestions">
          <p>Here are some helpful links:</p>
          <ul>
            <li><router-link to="/">Home</router-link></li>
            <li><router-link to="/announcements">Announcements</router-link></li>
            <li><router-link to="/login">Login</router-link></li>
            <li><router-link to="/register">Register</router-link></li>
          </ul>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<script setup>
import { SearchX, Home, Megaphone } from "lucide-vue-next";
import MainLayout from "../layouts/MainLayout.vue";
</script>

<style scoped>
.not-found-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 80vh;
  padding: 2rem 1rem;
}

.not-found-content {
  max-width: 600px;
  width: 100%;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2rem;
}

.error-code {
  display: flex;
  justify-content: center;
  align-items: center;
}

.code-404 {
  font-size: 9rem;
  font-weight: 800;
  background: linear-gradient(
    135deg,
    var(--primary-color),
    var(--accent-color)
  );
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  line-height: 1;
  display: block;
  margin: 0;
  text-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.error-message {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.error-message h1 {
  margin: 0;
  font-size: 2.5rem;
  color: var(--text-primary);
}

.error-message p {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-secondary);
}

.error-illustration {
  display: flex;
  justify-content: center;
  align-items: center;
  margin: 1rem 0;
}

.illustration {
  display: flex;
  justify-content: center;
  align-items: center;
}

.not-found-icon {
  color: var(--primary-color);
  opacity: 0.7;
  animation: float 3s ease-in-out infinite;
}

@keyframes float {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-20px);
  }
}

.error-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  flex-wrap: wrap;
  margin: 1rem 0;
}

.btn {
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.icon-btn {
  width: 20px;
  height: 20px;
}

.suggestions {
  margin-top: 2rem;
  padding-top: 2rem;
  border-top: 1px solid var(--border-light);
  width: 100%;
}

.suggestions p {
  margin: 0 0 1rem 0;
  color: var(--text-secondary);
  font-weight: 500;
}

.suggestions ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  gap: 1.5rem;
  justify-content: center;
  flex-wrap: wrap;
}

.suggestions li {
  margin: 0;
}

.suggestions a {
  color: var(--primary-color);
  text-decoration: none;
  transition: color 0.3s ease;
}

.suggestions a:hover {
  color: var(--accent-color);
  text-decoration: underline;
}

@media (max-width: 768px) {
  .not-found-container {
    min-height: 60vh;
  }

  .code-404 {
    font-size: 6rem;
  }

  .error-message h1 {
    font-size: 1.75rem;
  }

  .error-message p {
    font-size: 1rem;
  }

  .error-actions {
    flex-direction: column;
    gap: 1rem;
  }

  .btn {
    width: 100%;
    justify-content: center;
  }

  .suggestions ul {
    flex-direction: column;
    gap: 1rem;
  }
}
</style>
