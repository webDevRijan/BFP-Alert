<template>
  <nav class="navbar" aria-label="Primary navigation">
    <div class="navbar-container">
      <div class="navbar-brand">
        <router-link
          to="/"
          class="logo"
          aria-label="BFP-Alert home"
          @click="closeMobileMenu"
        >
          <img
            :src="brandLogo"
            class="brand-logo"
            alt="BFP-Alert logo"
            width="40"
            height="40"
          />
          <span class="logo-text">BFP-Alert</span>
        </router-link>
      </div>

      <div
        id="primary-navigation"
        class="navbar-menu"
        :class="{ active: mobileMenuOpen }"
      >
        <ul v-if="isAuthenticated" class="nav-links">
          <li>
            <router-link
              :to="dashboardPath"
              class="nav-text-link dashboard-link"
              active-class="active"
              @click="closeMobileMenu"
            >
              {{ userRoleLabel }} Dashboard
            </router-link>
          </li>
        </ul>

        <div class="navbar-actions">
          <router-link
            v-if="!isAuthenticated"
            to="/"
            class="nav-link-btn"
            exact-active-class="active"
            @click="closeMobileMenu"
          >
            Home
          </router-link>

          <router-link
            to="/announcements"
            class="nav-link-btn"
            active-class="active"
            @click="closeMobileMenu"
          >
            Announcements
          </router-link>

          <router-link
            v-if="!isAuthenticated"
            to="/login"
            class="nav-link-btn"
            active-class="active"
            @click="closeMobileMenu"
          >
            Login
          </router-link>

          <router-link
            v-if="!isAuthenticated"
            to="/register"
            class="nav-link-btn"
            active-class="active"
            @click="closeMobileMenu"
          >
            Register
          </router-link>

          <button
            type="button"
            class="btn-theme"
            :aria-label="
              theme === 'light' ? 'Switch to dark mode' : 'Switch to light mode'
            "
            :title="theme === 'light' ? 'Dark Mode' : 'Light Mode'"
            @click="toggleTheme"
          >
            <Moon v-if="theme === 'light'" class="icon-transition moon-icon" />
            <Sun v-else class="icon-transition sun-icon" />
          </button>
        </div>
      </div>

      <button
        type="button"
        class="hamburger"
        :class="{ active: mobileMenuOpen }"
        :aria-expanded="mobileMenuOpen"
        aria-controls="primary-navigation"
        :aria-label="mobileMenuOpen ? 'Close navigation' : 'Open navigation'"
        @click="toggleMobileMenu"
      >
        <Menu v-if="!mobileMenuOpen" />
        <X v-else />
      </button>
    </div>
  </nav>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRoute } from "vue-router";
import { Menu, Moon, Sun, X } from "lucide-vue-next";
import logoDark from "../assets/branding/bfp-alert-logo-dark.png";
import logoLight from "../assets/branding/bfp-alert-logo-light.png";
import { useTheme } from "../composables/useTheme";
import { useAuth } from "../composables/useAuth";

const MOBILE_BREAKPOINT = 860;

const route = useRoute();
const { theme, toggleTheme } = useTheme();
const { isAuthenticated, userRoleLabel, dashboardPath } = useAuth();

const mobileMenuOpen = ref(false);

const brandLogo = computed(() =>
  theme.value === "dark" ? logoDark : logoLight,
);

const closeMobileMenu = () => {
  mobileMenuOpen.value = false;
};

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value;
};

const handleKeydown = (event) => {
  if (event.key === "Escape") closeMobileMenu();
};

const handleResize = () => {
  if (window.innerWidth > MOBILE_BREAKPOINT) closeMobileMenu();
};

watch(
  () => route.fullPath,
  () => closeMobileMenu(),
);

onMounted(() => {
  window.addEventListener("keydown", handleKeydown);
  window.addEventListener("resize", handleResize);
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", handleKeydown);
  window.removeEventListener("resize", handleResize);
});
</script>

<style scoped>
.navbar {
  position: sticky;
  top: 0;
  z-index: 100;
  background-color: var(--bg-secondary);
  border-bottom: 1px solid var(--border-light);
  box-shadow: var(--shadow-sm);
}

.navbar-container {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: min(100%, 1200px);
  height: 68px;
  margin: 0 auto;
  padding: 0 1rem;
}

.navbar-brand {
  min-width: 0;
  flex-shrink: 0;
}

.logo {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  min-width: 0;
  color: var(--primary-color);
  text-decoration: none;
  border-radius: var(--radius-md);
  outline: none;
}

.logo:hover {
  color: var(--primary-color);
  text-decoration: none;
}

.logo:focus-visible,
.nav-text-link:focus-visible,
.nav-link-btn:focus-visible,
.btn-theme:focus-visible,
.hamburger:focus-visible {
  outline: none;
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14);
}

.brand-logo {
  display: block;
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  object-fit: contain;
  object-position: center;
  transition: transform 0.2s ease;
}

.logo:hover .brand-logo {
  transform: scale(1.035);
}

.logo-text {
  overflow: hidden;
  color: var(--primary-color);
  font-size: 1.38rem;
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.025em;
  white-space: nowrap;
}

.navbar-menu {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  min-width: 0;
  flex: 1;
  gap: 1.25rem;
  margin-left: 2rem;
}

.nav-links {
  display: flex;
  align-items: center;
  min-width: 0;
  margin: 0;
  padding: 0;
  list-style: none;
}

.nav-links li {
  min-width: 0;
}

.navbar-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  min-width: 0;
  gap: 1.15rem;
}

.nav-text-link,
.nav-link-btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 38px;
  padding: 0.45rem 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-label, 0.875rem);
  font-weight: 500;
  line-height: 1.2;
  text-decoration: none;
  white-space: nowrap;
  transition: color 0.2s ease;
}

.nav-text-link:hover,
.nav-link-btn:hover,
.nav-text-link.active,
.nav-link-btn.active {
  color: var(--primary-color);
  text-decoration: none;
}

.nav-text-link::after,
.nav-link-btn::after {
  content: "";
  position: absolute;
  left: 50%;
  bottom: 0;
  width: 0;
  height: 2px;
  border-radius: 999px;
  background-color: var(--primary-color);
  transform: translateX(-50%);
  transition: width 0.2s ease;
}

.nav-text-link.active::after,
.nav-link-btn.active::after {
  width: 100%;
}

.dashboard-link {
  max-width: min(31vw, 300px);
  overflow: hidden;
  text-overflow: ellipsis;
}

.btn-theme {
  display: inline-grid;
  width: 38px;
  height: 38px;
  min-width: 38px;
  flex: 0 0 38px;
  place-items: center;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
  transition:
    background-color 0.2s ease,
    color 0.2s ease,
    transform 0.2s ease;
}

.btn-theme:hover {
  background: var(--bg-tertiary);
  color: var(--text-primary);
  transform: rotate(10deg);
}

.icon-transition {
  width: 19px;
  height: 19px;
}

.moon-icon {
  color: #2563eb;
}

.sun-icon {
  color: #f59e0b;
}

.hamburger {
  display: none;
  width: 38px;
  height: 38px;
  min-width: 38px;
  flex: 0 0 38px;
  align-items: center;
  justify-content: center;
  padding: 0;
  border: 0;
  border-radius: var(--radius-md);
  background: transparent;
  color: var(--text-primary);
  cursor: pointer;
  transition:
    background-color 0.2s ease,
    color 0.2s ease;
}

.hamburger:hover,
.hamburger.active {
  background: var(--bg-tertiary);
  color: var(--primary-color);
}

.hamburger :deep(svg) {
  width: 21px;
  height: 21px;
}

@media (max-width: 1040px) and (min-width: 861px) {
  .navbar-container {
    padding-inline: 0.85rem;
  }

  .brand-logo {
    width: 35px;
    height: 35px;
    flex-basis: 35px;
  }

  .logo-text {
    font-size: 1.22rem;
  }

  .navbar-menu {
    gap: 0.85rem;
    margin-left: 1.25rem;
  }

  .navbar-actions {
    gap: 0.82rem;
  }

  .nav-text-link,
  .nav-link-btn {
    font-size: var(--bfp-font-meta, 0.8125rem);
  }

  .dashboard-link {
    max-width: 220px;
  }
}

@media (max-width: 860px) {
  .navbar-container {
    height: 60px;
    padding-inline: 0.85rem;
  }

  .navbar-brand {
    position: static;
    left: auto;
    transform: none;
    max-width: calc(100% - 52px);
    flex: 1 1 auto;
  }

  .logo {
    gap: 0.42rem;
  }

  .brand-logo {
    width: 31px;
    height: 31px;
    flex-basis: 31px;
  }

  .logo-text {
    max-width: 145px;
    font-size: 1.05rem;
    text-overflow: ellipsis;
  }

  .hamburger {
    display: inline-flex;
    margin-left: auto;
  }

  .navbar-menu {
    position: absolute;
    top: calc(100% + 1px);
    left: 0.65rem;
    right: 0.65rem;
    display: block;
    max-height: calc(100dvh - 74px);
    margin: 0;
    padding: 0.75rem;
    overflow-y: auto;
    overscroll-behavior: contain;
    background: var(--bg-primary);
    border: 1px solid var(--border-light);
    border-radius: 0 0 0.9rem 0.9rem;
    box-shadow: var(--shadow-lg);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transform: translateY(-7px);
    transition:
      opacity 0.18s ease,
      transform 0.18s ease,
      visibility 0.18s ease;
  }

  .navbar-menu.active {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translateY(0);
  }

  .nav-links {
    width: 100%;
    margin-bottom: 0.55rem;
  }

  .nav-links li {
    width: 100%;
  }

  .nav-links .nav-text-link {
    width: 100%;
    max-width: none;
    min-height: 44px;
    padding: 0.7rem 0.75rem;
    white-space: normal;
    text-align: center;
  }

  .navbar-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: 100%;
    gap: 0.45rem 0.65rem;
  }

  .nav-link-btn {
    width: 100%;
    min-height: 44px;
    padding: 0.72rem 0.6rem;
    font-size: var(--bfp-font-label, 0.875rem);
    text-align: center;
    white-space: normal;
  }

  .nav-text-link::after,
  .nav-link-btn::after {
    bottom: 0.3rem;
  }

  .nav-text-link.active::after,
  .nav-link-btn.active::after {
    width: 30px;
  }

  .btn-theme {
    grid-column: 1 / -1;
    justify-self: center;
    width: 42px;
    height: 42px;
    min-width: 42px;
    margin-top: 0.2rem;
    border: 1px solid var(--border-light);
    background: var(--bg-secondary);
  }
}

@media (max-width: 480px) {
  .navbar-container {
    height: 56px;
    padding-inline: 0.7rem;
  }

  .navbar-brand {
    max-width: calc(100% - 48px);
  }

  .brand-logo {
    width: 28px;
    height: 28px;
    flex-basis: 28px;
  }

  .logo-text {
    max-width: 118px;
    font-size: 0.98rem;
  }

  .hamburger {
    width: 36px;
    height: 36px;
    min-width: 36px;
    flex-basis: 36px;
  }

  .navbar-menu {
    left: 0.45rem;
    right: 0.45rem;
    max-height: calc(100dvh - 66px);
    padding: 0.6rem;
  }

  .navbar-actions {
    gap: 0.35rem 0.45rem;
  }

  .nav-link-btn,
  .nav-links .nav-text-link {
    min-height: 42px;
    padding-inline: 0.4rem;
    font-size: var(--bfp-font-meta, 0.8125rem);
  }
}

@media (max-width: 340px) {
  .logo-text {
    max-width: 104px;
    font-size: 0.92rem;
  }

  .brand-logo {
    width: 26px;
    height: 26px;
    flex-basis: 26px;
  }

  .navbar-actions {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .navbar *,
  .navbar *::before,
  .navbar *::after {
    scroll-behavior: auto !important;
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
