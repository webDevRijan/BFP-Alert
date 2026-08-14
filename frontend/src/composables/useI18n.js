import { computed } from "vue";
import { useTheme } from "./useTheme";

const commonMessages = {
  en: {
    "common.previous": "Previous",
    "common.next": "Next",
    "common.page": "Page",
    "common.of": "of",
    "common.showing": "Showing",
    "common.retry": "Retry",
    "common.viewAll": "View all",
    "common.report": "Report",
    "common.incidentReport": "Incident report",
    "common.loading": "Loading",
    "status.draft": "Draft",
    "status.pending": "Pending",
    "status.under_review": "Under review",
    "status.needs_information": "Needs information",
    "status.verified": "Verified",
    "status.rejected": "Rejected",
    "status.duplicate": "Duplicate",
    "status.assigned": "Assigned",
    "status.responding": "Responding",
    "status.on_scene": "On scene",
    "status.contained": "Contained",
    "status.resolved": "Resolved",
    "status.cancelled": "Cancelled",
  },
  fil: {
    "common.previous": "Nakaraan",
    "common.next": "Susunod",
    "common.page": "Pahina",
    "common.of": "ng",
    "common.showing": "Ipinapakita",
    "common.retry": "Subukan muli",
    "common.viewAll": "Tingnan lahat",
    "common.report": "Ulat",
    "common.incidentReport": "Ulat ng insidente",
    "common.loading": "Naglo-load",
    "status.draft": "Burador",
    "status.pending": "Naghihintay",
    "status.under_review": "Sinusuri",
    "status.needs_information": "Kailangan ng impormasyon",
    "status.verified": "Beripikado",
    "status.rejected": "Tinanggihan",
    "status.duplicate": "Kaparehong ulat",
    "status.assigned": "Naitalaga",
    "status.responding": "Tumutugon",
    "status.on_scene": "Nasa lugar",
    "status.contained": "Nakontrol",
    "status.resolved": "Nalutas",
    "status.cancelled": "Kinansela",
  },
};

function interpolate(value, params = {}) {
  return Object.entries(params).reduce(
    (output, [key, replacement]) =>
      output.replaceAll(`{${key}}`, String(replacement)),
    String(value),
  );
}

export function useI18n(messages = {}) {
  const { language } = useTheme();

  const locale = computed(() =>
    language.value === "fil" ? "fil-PH" : "en-PH",
  );

  const isFilipino = computed(() => language.value === "fil");

  function t(key, params = {}) {
    const selected = language.value === "fil" ? "fil" : "en";

    const value =
      messages[selected]?.[key] ??
      commonMessages[selected]?.[key] ??
      messages.en?.[key] ??
      commonMessages.en?.[key] ??
      key;

    return interpolate(value, params);
  }

  return {
    language,
    locale,
    isFilipino,
    t,
  };
}
