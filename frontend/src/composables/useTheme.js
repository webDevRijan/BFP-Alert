import { ref, watch, onMounted } from "vue";

const theme = ref("light");

export function useTheme() {
  const initTheme = () => {
    const saved = localStorage.getItem("theme") || "light";
    theme.value = saved;
    applyTheme(saved);
  };

  const applyTheme = (newTheme) => {
    document.documentElement.setAttribute("data-theme", newTheme);
    localStorage.setItem("theme", newTheme);
    theme.value = newTheme;
  };

  const toggleTheme = () => {
    const newTheme = theme.value === "light" ? "dark" : "light";
    applyTheme(newTheme);
  };

  onMounted(() => {
    initTheme();
  });

  watch(theme, (newTheme) => {
    applyTheme(newTheme);
  });

  return {
    theme,
    toggleTheme,
    applyTheme,
  };
}
