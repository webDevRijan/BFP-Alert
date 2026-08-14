import { onMounted, ref } from "vue";

const theme = ref(localStorage.getItem("theme") || "light");
const language = ref(localStorage.getItem("language") || "en");
const largerText = ref(localStorage.getItem("larger_text") === "true");
const reducedMotion = ref(localStorage.getItem("reduced_motion") === "true");
const compactLayout = ref(localStorage.getItem("compact_layout") === "true");

let initialized = false;
let mediaQuery = null;

function resolvedTheme(preference) {
  if (preference !== "system") {
    return preference;
  }

  return window.matchMedia("(prefers-color-scheme: dark)").matches
    ? "dark"
    : "light";
}

function applyTheme(preference, persist = true) {
  const allowed = ["light", "dark", "system"];
  const selected = allowed.includes(preference) ? preference : "light";

  theme.value = selected;
  document.documentElement.setAttribute(
    "data-theme",
    resolvedTheme(selected),
  );

  if (persist) {
    localStorage.setItem("theme", selected);
  }
}

function applyLanguage(preference, persist = true) {
  const allowed = ["en", "fil"];
  const selected = allowed.includes(preference) ? preference : "en";

  language.value = selected;

  document.documentElement.setAttribute(
    "lang",
    selected === "fil" ? "fil-PH" : "en-PH",
  );
  document.documentElement.setAttribute("data-language", selected);

  if (persist) {
    localStorage.setItem("language", selected);
  }
}

function applyAccessibility(settings = {}, persist = true) {
  largerText.value = Boolean(settings.larger_text);
  reducedMotion.value = Boolean(settings.reduced_motion);
  compactLayout.value = Boolean(settings.compact_layout);

  document.documentElement.classList.toggle(
    "large-text",
    largerText.value,
  );
  document.documentElement.classList.toggle(
    "reduce-motion",
    reducedMotion.value,
  );
  document.documentElement.classList.toggle(
    "compact-layout",
    compactLayout.value,
  );

  /*
    Every BFP-Alert page we improve uses rem-based typography.
    100% preserves the browser's normal default.
    112.5% increases the entire rem scale without individually changing
    dozens of labels/buttons/cards and without breaking proportions.
  */
  document.documentElement.style.fontSize = largerText.value
    ? "112.5%"
    : "100%";

  if (persist) {
    localStorage.setItem("larger_text", String(largerText.value));
    localStorage.setItem("reduced_motion", String(reducedMotion.value));
    localStorage.setItem("compact_layout", String(compactLayout.value));
  }
}

function applyPreferences(settings = {}, persist = true) {
  applyTheme(settings.theme ?? theme.value, persist);
  applyLanguage(settings.language ?? language.value, persist);
  applyAccessibility(settings, persist);
}

function initTheme() {
  applyTheme(localStorage.getItem("theme") || "light", false);
  applyLanguage(localStorage.getItem("language") || "en", false);

  applyAccessibility(
    {
      larger_text: localStorage.getItem("larger_text") === "true",
      reduced_motion: localStorage.getItem("reduced_motion") === "true",
      compact_layout: localStorage.getItem("compact_layout") === "true",
    },
    false,
  );

  if (!mediaQuery) {
    mediaQuery = window.matchMedia("(prefers-color-scheme: dark)");
    mediaQuery.addEventListener("change", () => {
      if (theme.value === "system") {
        applyTheme("system", false);
      }
    });
  }
}

export function useTheme() {
  onMounted(() => {
    if (!initialized) {
      initialized = true;
      initTheme();
    }
  });

  const toggleTheme = () => {
    const current = document.documentElement.getAttribute("data-theme");
    applyTheme(current === "dark" ? "light" : "dark");
  };

  return {
    theme,
    language,
    largerText,
    reducedMotion,
    compactLayout,
    toggleTheme,
    applyTheme,
    applyLanguage,
    applyAccessibility,
    applyPreferences,
  };
}
