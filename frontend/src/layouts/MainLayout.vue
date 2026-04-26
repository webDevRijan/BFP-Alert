<template>
  <div class="main-layout">
    <Navbar />
    <main class="main-content">
      <div class="container">
        <slot></slot>
      </div>
    </main>
    <ChatBot />
    <footer class="footer">
      <div class="container">
        <p>
          &copy; 2026 BFP-Alert System. Fire Safety is Everyone's
          Responsibility.
        </p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import Navbar from "../components/Navbar.vue";
import ChatBot from "../components/ChatBot.vue";
</script>

<style scoped>
.main-layout {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  background-color: var(--bg-primary);
}

.main-content {
  flex: 1;
  padding: 2rem 0;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 1rem;
}

.footer {
  background-color: var(--bg-secondary);
  border-top: 1px solid var(--border-light);
  padding: 2rem 0;
  margin-top: 4rem;
  text-align: center;
  color: var(--text-secondary);
  font-size: 0.875rem;
}

.footer p {
  margin: 0;
}

@media (max-width: 768px) {
  .main-content {
    padding: 1rem 0;
  }
}
</style>
