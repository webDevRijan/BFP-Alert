<template>
  <nav class="navbar">
    <div class="navbar-container">
      <div class="navbar-brand">
        <router-link to="/" class="logo">
          <Flame class="logo-icon animate-pulse" />
          <span class="logo-text">BFP-Alert</span>
        </router-link>
      </div>

      <div class="navbar-menu" :class="{ active: mobileMenuOpen }">
        <ul class="nav-links">
          <li v-if="isAuthenticated && userRole === 'bfp_personnel'">
            <router-link to="/admin/dashboard" active-class="active">
              Admin
            </router-link>
          </li>
        </ul>

        <div class="navbar-actions">
          <!-- main page links - hidden when authenticated -->
          <router-link
            v-if="!isAuthenticated"
            to="/"
            class="nav-link-btn"
            active-class="active"
          >
            Home
          </router-link>
          <router-link to="/report" class="nav-link-btn" active-class="active">
            Report Incident
          </router-link>

          <!-- auth links -->
          <router-link
            v-if="!isAuthenticated"
            to="/login"
            class="nav-link-btn"
            active-class="active"
          >
            Login
          </router-link>
          <router-link
            v-if="!isAuthenticated"
            to="/register"
            class="nav-link-btn"
            active-class="active"
          >
            Register
          </router-link>

          <!-- theme toggle -->
          <button
            class="btn-theme"
            @click="toggleTheme"
            :title="theme === 'light' ? 'Dark Mode' : 'Light Mode'"
          >
            <Moon v-if="theme === 'light'" class="icon-transition" />
            <Sun v-else class="icon-transition" />
          </button>

          <!-- user dropdown -->
          <div v-if="isAuthenticated" class="user-menu">
            <button class="user-btn" @click="toggleUserMenu">
              <span class="user-avatar">{{ userInitial }}</span>
              <span class="user-name">{{ user?.name }}</span>
            </button>
            <div
              v-if="userMenuOpen"
              class="dropdown-menu animate-slide-in-down"
            >
              <router-link
                :to="
                  userRole === 'bfp_personnel'
                    ? '/admin/profile'
                    : '/citizen/profile'
                "
                @click="toggleUserMenu"
              >
                <User class="icon-small" />
                Profile
              </router-link>
              <router-link
                v-if="userRole !== 'bfp_personnel'"
                to="/citizen/my-reports"
                @click="toggleUserMenu"
              >
                <FileText class="icon-small" />
                My Reports
              </router-link>
              <button class="logout-btn" @click="handleLogout">
                <LogOut class="icon-small" />
                Logout
              </button>
            </div>
          </div>
        </div>
      </div>

      <button
        class="hamburger"
        @click="toggleMobileMenu"
        :class="{ active: mobileMenuOpen }"
      >
        <Menu v-if="!mobileMenuOpen" />
        <X v-else />
      </button>
    </div>
  </nav>
</template>

<script setup>
import { ref, computed } from "vue";
import { useRouter } from "vue-router";
import {
  Flame,
  Moon,
  Sun,
  Menu,
  X,
  User,
  FileText,
  LogOut,
} from "lucide-vue-next";
import { useTheme } from "../composables/useTheme";
import { useAuth } from "../composables/useAuth";
import { AuthService } from "../services/auth";

const router = useRouter();
const { theme, toggleTheme } = useTheme();
const { user, isAuthenticated, userRole, logout } = useAuth();

const mobileMenuOpen = ref(false);
const userMenuOpen = ref(false);

const userInitial = computed(
  () => user.value?.name?.charAt(0).toUpperCase() || "U",
);

const toggleMobileMenu = () => {
  mobileMenuOpen.value = !mobileMenuOpen.value;
};

const toggleUserMenu = () => {
  userMenuOpen.value = !userMenuOpen.value;
};

const handleLogout = async () => {
  try {
    await AuthService.logout();
    logout();
    router.push("/");
    toggleUserMenu();
  } catch (error) {
    console.error("Logout error:", error);
  }
};
</script>

<style scoped>
.navbar {
  background-color: var(--bg-secondary);
  border-bottom: 1px solid var(--border-light);
  box-shadow: var(--shadow-sm);
  position: sticky;
  top: 0;
  z-index: 100;
  transition: all 0.3s ease;
}

.navbar-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 1rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 70px;
  /* 🔹 make it the positioning context for the dropdown */
  position: relative;
}

.navbar-brand {
  flex-shrink: 0;
}

.logo {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--primary-color);
  transition: transform 0.3s ease;
}

.logo:hover {
  transform: scale(1.05);
}

.logo-icon {
  width: 28px;
  height: 28px;
  stroke-width: 2;
}

.logo-text {
  font-size: 1.5rem;
}

.navbar-menu {
  display: flex;
  align-items: center;
  gap: 0;
  flex: 1;
  justify-content: space-between;
  margin: 0 2rem;
}

.nav-links {
  display: flex;
  list-style: none;
  gap: 2rem;
  margin: 0;
}

.nav-links a {
  color: var(--text-secondary);
  font-weight: 500;
  transition: all 0.3s ease;
  position: relative;
}

.nav-links a:hover,
.nav-links a.active {
  color: var(--primary-color);
}

.nav-links a.active::after {
  content: "";
  position: absolute;
  bottom: -8px;
  left: 0;
  right: 0;
  height: 2px;
  background-color: var(--primary-color);
  animation: slideInUp 0.3s ease-out;
}

.navbar-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
  justify-content: flex-end;
}

/* shared style for Home / Report / Login / Register links */
.nav-link-btn {
  color: var(--text-secondary);
  font-weight: 500;
  transition: all 0.3s ease;
  position: relative;
  text-decoration: none;
  padding: 0.5rem 0;
}

.nav-link-btn:hover,
.nav-link-btn.active {
  color: var(--primary-color);
}

.nav-link-btn.active::after {
  content: "";
  position: absolute;
  bottom: -8px;
  left: 0;
  right: 0;
  height: 2px;
  background-color: var(--primary-color);
  animation: slideInUp 0.3s ease-out;
}

.btn-theme {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  padding: 0.5rem;
  transition: transform 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-theme:hover {
  transform: rotate(20deg) scale(1.1);
}

.icon-transition {
  width: 20px;
  height: 20px;
  transition: all 0.3s ease;
  animation: rotateIn 0.3s ease-out;
}

.user-menu {
  position: relative;
}

.user-btn {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background: none;
  border: 2px solid var(--border-light);
  cursor: pointer;
  padding: 0.4rem 0.8rem;
  border-radius: var(--radius-md);
  transition: all 0.3s ease;
}

.user-btn:hover {
  border-color: var(--primary-color);
  box-shadow: 0 0 10px rgba(220, 38, 38, 0.2);
}

.user-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background-color: var(--primary-color);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.875rem;
}

.user-name {
  color: var(--text-primary);
  font-weight: 500;
}

.dropdown-menu {
  position: absolute;
  top: 100%;
  right: 0;
  background-color: var(--bg-primary);
  border: 1px solid var(--border-light);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-lg);
  margin-top: 0.5rem;
  min-width: 200px;
  z-index: 1000;
  overflow: hidden;
}

.dropdown-menu a,
.dropdown-menu button {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  width: 100%;
  padding: 0.75rem 1.5rem;
  text-align: left;
  border: none;
  background: none;
  color: var(--text-primary);
  cursor: pointer;
  font-size: 1rem;
  transition: all 0.2s ease;
}

.dropdown-menu a:hover,
.dropdown-menu button:hover {
  background-color: var(--bg-secondary);
  padding-left: 2rem;
}

.icon-small {
  width: 18px;
  height: 18px;
}

.logout-btn {
  color: var(--danger-color);
}

.hamburger {
  display: none;
  flex-direction: column;
  gap: 5px;
  background: none;
  border: none;
  cursor: pointer;
  padding: 0.5rem;
  width: 40px;
  height: 40px;
  align-items: center;
  justify-content: center;
}

@media (max-width: 768px) {
  .navbar-container {
    height: auto;
    flex-wrap: wrap;
  }

  .hamburger {
    display: flex;
  }

  .navbar-menu {
    position: absolute;
    /* 🔹 attach directly under the navbar container */
    top: 100%;
    left: 0;
    right: 0;
    flex-direction: column;
    gap: 0;
    margin: 0;
    background-color: var(--bg-primary);
    border-bottom: none; /* no stray line when collapsed */
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
    justify-content: flex-start;
  }

  .navbar-menu.active {
    max-height: 500px;
    border-bottom: 1px solid var(--border-light); /* only when open */
  }

  .nav-links {
    flex-direction: column;
    gap: 0;
    width: 100%;
    border-bottom: 1px solid var(--border-light);
  }

  .nav-links li {
    width: 100%;
  }

  .nav-links a {
    display: block;
    padding: 1rem;
    border-bottom: 1px solid var(--border-light);
  }

  .nav-links a.active::after {
    display: none;
  }

  .navbar-actions {
    width: 100%;
    padding: 1rem;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.5rem;
  }

  .nav-link-btn {
    flex: 1;
    min-width: 100px;
    padding: 0.5rem;
    text-align: center;
  }
}
</style>
