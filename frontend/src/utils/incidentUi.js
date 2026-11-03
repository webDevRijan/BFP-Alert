export function formatDateTime(
  value,
  locale = "en-PH",
  unavailable = "Not available",
) {
  if (!value) return unavailable;

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return unavailable;

  const datePart = new Intl.DateTimeFormat(locale, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date);

  const timePart = new Intl.DateTimeFormat(locale, {
    hour: "numeric",
    minute: "2-digit",
  }).format(date);

  return `${datePart}, ${timePart}`;
}

export function formatIncidentType(value) {
  return {
    fire: "Fire",
    smoke: "Smoke",
    chemical: "Chemical Incident",
    other: "Other Emergency",
  }[value] || value || "Unknown";
}

export function firstApiError(error, fallback) {
  const errors = error?.response?.data?.errors;

  if (errors) {
    const message = Object.values(errors).flat()[0];
    if (message) return message;
  }

  return error?.response?.data?.message || fallback;
}
