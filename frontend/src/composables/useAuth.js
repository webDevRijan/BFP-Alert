import { ref, computed } from "vue";

const user = ref(null);
const isAuthenticated = computed(() => !!user.value);
const userRole = computed(() => user.value?.role || "guest");

// Initialize user immediately from localStorage
const initAuth = () => {
  const saved = localStorage.getItem("user");
  if (saved) {
    try {
      user.value = JSON.parse(saved);
    } catch (e) {
      localStorage.removeItem("user");
    }
  }
};

// Run initialization immediately
initAuth();

export function useAuth() {
  const login = (userData) => {
    user.value = userData;
    localStorage.setItem("user", JSON.stringify(userData));
  };

  const logout = () => {
    user.value = null;
    localStorage.removeItem("user");
  };

  const setUser = (userData) => {
    user.value = userData;
    if (userData) {
      localStorage.setItem("user", JSON.stringify(userData));
    } else {
      localStorage.removeItem("user");
    }
  };

  return {
    user,
    isAuthenticated,
    userRole,
    login,
    logout,
    setUser,
  };
}
